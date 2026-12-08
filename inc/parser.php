<?php
/**
 * Nginx 日志解析器与增量采集
 * 支持：
 *  1) 标准 combined + 可选第 9 个引号字段（Cookie）
 *  2) wwwlogs: '$remote_addr – $remote_user [$time_local] "$request" '
 *              '$status $body_bytes_sent "$http_referer" "$http_user_agent" $http_x_forwarded_for'
 *     （末尾 X-Forwarded-For 无引号，分隔符可为 - 或 –）
 */

if (!function_exists('wm_unescape_log')) {
    function wm_unescape_log($str)
    {
        return str_replace(array('\\"', '\\\\'), array('"', '\\'), (string)$str);
    }
}

if (!function_exists('wm_parse_log_time')) {
    function wm_parse_log_time($value)
    {
        $value = trim((string)$value);
        if (function_exists('date_create_from_format')) {
            $dt = date_create_from_format('d/M/Y:H:i:s O', $value);
            if ($dt) {
                return $dt->getTimestamp();
            }
        }
        return strtotime(str_replace('/', '-', $value));
    }
}

if (!function_exists('wm_parse_access_line')) {
    /**
     * 返回 array(ts, ip, method, uri, status, bytes, referer, ua, host, cookie, xff, remote)
     * ip 为统计用客户端 IP：信任 XFF 时取 XFF 首个 IP，否则取 remote_addr
     */
    function wm_parse_access_line($line)
    {
        // 第 9~12 组：最多两个附加字段，每个可为引号包裹或裸值（Cookie / XFF，顺序不限）
        $pattern = '~^(\S+)\s+\S+\s+(\S+)\s+\[([^\]]+)\]\s+"((?:[^"\\\\]|\\\\.)*)"\s+(\d{3})\s+(\d+|-)\s+"((?:[^"\\\\]|\\\\.)*)"\s+"((?:[^"\\\\]|\\\\.)*)"(?:\s+(?:"((?:[^"\\\\]|\\\\.)*)"|(\S+)))?(?:\s+(?:"((?:[^"\\\\]|\\\\.)*)"|(\S+)))?~';
        if (!preg_match($pattern, $line, $m)) {
            return null;
        }
        $ts = wm_parse_log_time($m[3]);
        if (!$ts) {
            return null;
        }
        $request = wm_unescape_log($m[4]);
        $parts = preg_split('/\s+/', $request);
        $method = isset($parts[0]) ? $parts[0] : '-';
        $uri = isset($parts[1]) ? $parts[1] : '-';
        if (strpos($method, 'HTTP/') === 0) {
            $method = '-';
        }
        $status = (int)$m[5];
        $bytes = ($m[6] === '-') ? 0 : (int)$m[6];
        $referer = wm_unescape_log($m[7]);
        $ua = wm_unescape_log($m[8]);

        $cookieName = (string)wm_setting('uv_cookie', '__wmu');
        $extras = array();
        for ($i = 9; $i <= 12; $i += 2) {
            if (isset($m[$i]) && $m[$i] !== '') {
                $extras[] = wm_unescape_log($m[$i]);
            }
            if (isset($m[$i + 1]) && trim($m[$i + 1]) !== '') {
                $extras[] = trim($m[$i + 1]);
            }
        }
        $cookie = '';
        $xff = '';
        foreach ($extras as $extra) {
            if ($extra === '-') {
                continue;
            }
            if ($cookie === '' && (stripos($extra, '__wmu') !== false || ($cookieName !== '' && stripos($extra, $cookieName) !== false))) {
                $cookie = $extra;
                continue;
            }
            $parts = preg_split('/[\s,]+/', trim($extra));
            $candidate = isset($parts[0]) ? $parts[0] : '';
            if ($xff === '' && $candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP)) {
                $xff = $candidate; // 多层代理只取第一个（最靠近客户端）IP
            }
        }
        $remote = $m[1];
        $ip = ($xff !== '' && (string)wm_setting('trust_xff', '1') === '1') ? $xff : $remote;

        $host = '';
        if (preg_match('/\bhost:\s*"?([^",\s]+)/i', $line, $hm)) {
            $host = $hm[1];
        }
        return array($ts, $ip, $method, $uri, $status, $bytes, $referer, $ua, $host, $cookie, $xff, $remote);
    }
}

if (!function_exists('wm_parse_error_line')) {
    /**
     * 返回 array(ts, level, ip, uri, message, host)
     */
    function wm_parse_error_line($line)
    {
        if (!preg_match('~^(\d{4}/\d{2}/\d{2} \d{2}:\d{2}:\d{2})\s+\[([^\]]+)\]~', $line, $m)) {
            return null;
        }
        $ts = strtotime(str_replace('/', '-', $m[1]));
        if (!$ts) {
            return null;
        }
        $body = substr($line, strlen($m[0]));
        $ip = '';
        $uri = '';
        $host = '';
        if (preg_match('/client:\s*([^,]+)/i', $body, $pm)) {
            $ip = trim($pm[1]);
        }
        if (preg_match('/request:\s*"([^"]*)"/i', $body, $pm)) {
            $parts = preg_split('/\s+/', trim($pm[1]));
            $uri = isset($parts[1]) ? $parts[1] : '';
        }
        if (preg_match('/host:\s*"([^"]*)"/i', $body, $pm)) {
            $host = $pm[1];
        }
        $message = trim($body);
        if (strlen($message) > 600) {
            $message = substr($message, 0, 600) . '...';
        }
        return array($ts, $m[2], $ip, $uri, $message, $host);
    }
}

if (!function_exists('wm_import_site')) {
    /**
     * 增量采集一个站点的 access / error 日志
     * @return array('access'=>n,'error'=>n,'message'=>string)
     */
    function wm_import_site($site, $limit = 300000)
    {
        $result = array('access' => 0, 'error' => 0, 'message' => '', 'skipped' => 0);
        $limit = max(1, min(1000000, (int)$limit));
        foreach (array('access', 'error') as $kind) {
            $key = $kind === 'access' ? 'access_log' : 'error_log';
            $path = isset($site[$key]) ? trim($site[$key]) : '';
            if ($path === '') {
                continue;
            }
            if (!file_exists($path) || !is_readable($path)) {
                $result['message'] .= ($result['message'] ? '；' : '') . $kind . ' 日志不可读：' . $path;
                continue;
            }
            $stateFile = WM_DATA . '/offsets/' . $site['id'] . '_' . $kind . '.json';
            $state = wm_json_read($stateFile, array('offset' => 0, 'inode' => 0, 'last_ts' => 0));

            // 数据文件被删除但断点还在时自动重置，否则会一直认为"已采完"而不再生成数据
            $hasData = (bool)@glob(WM_DATA . '/records/' . $site['id'] . '/*.jsonl')
                || (bool)@glob(WM_DATA . '/errors/' . $site['id'] . '/*.jsonl');
            if (!$hasData && (int)$state['offset'] > 0) {
                $state = array('offset' => 0, 'inode' => 0, 'last_ts' => 0);
                @unlink($stateFile);
                $result['message'] .= ($result['message'] ? '；' : '') . '检测到统计数据缺失，已重置 ' . $kind . ' 采集位置';
            }
            clearstatcache(true, $path);
            $inode = function_exists('fileinode') ? (int)@fileinode($path) : 0;
            $size = (int)@filesize($path);

            // 日志切割/清空处理
            if (($inode && $state['inode'] && $inode !== (int)$state['inode']) || $size < (int)$state['offset']) {
                $state['offset'] = 0;
                $state['last_ts'] = 0;
            }

            $fp = @fopen($path, 'rb');
            if (!$fp) {
                $result['message'] .= ($result['message'] ? '；' : '') . '无法打开：' . $path;
                continue;
            }
            @fseek($fp, (int)$state['offset']);
            $buckets = array();
            $count = 0;
            $lastTs = (int)$state['last_ts'];
            $committedOffset = (int)$state['offset'];
            while (!feof($fp) && $count < $limit) {
                $line = fgets($fp);
                if ($line === false) {
                    break;
                }
                $next = ftell($fp);
                if (substr($line, -1) !== "\n") {
                    break; // 跳过尚未写完的半行，下次再读
                }
                $committedOffset = $next;
                if (trim($line) === '') {
                    continue;
                }
                $row = $kind === 'access' ? wm_parse_access_line($line) : wm_parse_error_line($line);
                if (!$row) {
                    $result['skipped']++;
                    continue;
                }
                // 日志轮转后跳过已导入过的旧记录，避免重复统计
                if ($lastTs && (int)$row[0] < $lastTs - 2) {
                    continue;
                }
                $date = date('Y-m-d', (int)$row[0]);
                if (!isset($buckets[$date])) {
                    $buckets[$date] = array();
                }
                $buckets[$date][] = $row;
                $lastTs = max($lastTs, (int)$row[0]);
                $count++;
            }
            fclose($fp);
            $writeFailed = false;
            foreach ($buckets as $date => $rows) {
                $ok = wm_append_rows($kind === 'access' ? 'records' : 'errors', $site['id'], $date, $rows);
                if ($ok === false) {
                    $writeFailed = true;
                    $result['message'] .= ($result['message'] ? '；' : '') .
                        '无法写入统计文件 ' . ($kind === 'access' ? 'records' : 'errors') . '/' . $site['id'] . '/' . $date . '.jsonl（请检查 data 目录权限）';
                }
            }
            if ($writeFailed) {
                // 写入失败时不推进断点，下次采集重试，避免数据永久丢失
                $result[$kind] = 0;
                continue;
            }
            $state['offset'] = $committedOffset;
            $state['inode'] = $inode;
            $state['last_ts'] = $lastTs;
            wm_json_write($stateFile, $state);
            $result[$kind] = $count;
        }
        if ($result['access'] || $result['error']) {
            wm_clear_cache();
        }
        return $result;
    }
}

if (!function_exists('wm_import_all')) {
    function wm_import_all($limitPerSite = 200000)
    {
        $out = array();
        foreach (wm_sites() as $site) {
            if (!empty($site['enabled'])) {
                $out[$site['id']] = wm_import_site($site, $limitPerSite);
            }
        }
        return $out;
    }
}

if (!function_exists('wm_reset_site_offsets')) {
    /** 重置站点采集断点，下次采集将从日志文件头重新读取 */
    function wm_reset_site_offsets($siteId)
    {
        foreach (array('access', 'error') as $kind) {
            $file = WM_DATA . '/offsets/' . $siteId . '_' . $kind . '.json';
            if (file_exists($file)) {
                @unlink($file);
            }
        }
        wm_clear_cache();
        return true;
    }
}
