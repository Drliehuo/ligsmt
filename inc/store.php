<?php
/**
 * 数据存储层：按站点、按日期存放 JSONL 日志，读取时按需聚合。
 * 每行是一条日志的紧凑数组，避免数据库依赖，适合宝塔 PHP 7.x 环境。
 */

if (!function_exists('wm_store_file')) {
    function wm_store_file($kind, $siteId, $date)
    {
        $dir = WM_DATA . '/' . ($kind === 'errors' ? 'errors' : 'records') . '/' . $siteId;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/' . $date . '.jsonl';
    }
}

if (!function_exists('wm_append_rows')) {
    function wm_append_rows($kind, $siteId, $date, $rows)
    {
        if (empty($rows)) {
            return 0;
        }
        $file = wm_store_file($kind, $siteId, $date);
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        if (!is_writable($dir)) {
            return false;
        }
        $lines = array();
        foreach ($rows as $row) {
            $lines[] = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $written = @file_put_contents($file, implode("\n", $lines) . "\n", FILE_APPEND | LOCK_EX);
        if ($written === false) {
            return false;
        }
        return count($rows);
    }
}

if (!function_exists('wm_read_rows')) {
    function wm_read_rows($kind, $siteId, $startTs, $endTs)
    {
        static $cache = array();
        $key = $kind . '|' . $siteId . '|' . $startTs . '|' . $endTs;
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $out = array();
        if ($startTs <= 0 || $endTs <= 0) {
            return $out;
        }
        $d = date('Y-m-d', $startTs);
        $last = date('Y-m-d', $endTs);
        while ($d <= $last) {
            $file = wm_store_file($kind, $siteId, $d);
            if (file_exists($file)) {
                $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if ($lines) {
                    foreach ($lines as $line) {
                        $row = json_decode($line, true);
                        if (!is_array($row) || !isset($row[0])) {
                            continue;
                        }
                        $ts = (int)$row[0];
                        if ($ts >= $startTs && $ts <= $endTs) {
                            $out[] = $row;
                        }
                    }
                }
            }
            $d = date('Y-m-d', strtotime($d . ' +1 day'));
        }
        $cache[$key] = $out;
        return $out;
    }
}

if (!function_exists('wm_norm_record')) {
    function wm_norm_record($row)
    {
        return array(
            'ts' => isset($row[0]) ? (int)$row[0] : 0,
            'ip' => isset($row[1]) ? $row[1] : '',
            'method' => isset($row[2]) ? $row[2] : '',
            'uri' => isset($row[3]) ? $row[3] : '',
            'status' => isset($row[4]) ? (int)$row[4] : 0,
            'bytes' => isset($row[5]) ? (int)$row[5] : 0,
            'referer' => isset($row[6]) ? $row[6] : '',
            'ua' => isset($row[7]) ? $row[7] : '',
            'host' => isset($row[8]) ? $row[8] : '',
            'cookie' => isset($row[9]) ? $row[9] : '',
            'xff' => isset($row[10]) ? $row[10] : '',
            'remote' => isset($row[11]) ? $row[11] : (isset($row[1]) ? $row[1] : ''),
        );
    }
}

if (!function_exists('wm_norm_error')) {
    function wm_norm_error($row)
    {
        return array(
            'ts' => isset($row[0]) ? (int)$row[0] : 0,
            'level' => isset($row[1]) ? $row[1] : '',
            'ip' => isset($row[2]) ? $row[2] : '',
            'uri' => isset($row[3]) ? $row[3] : '',
            'message' => isset($row[4]) ? $row[4] : '',
            'host' => isset($row[5]) ? $row[5] : '',
        );
    }
}

if (!function_exists('wm_clear_cache')) {
    function wm_clear_cache()
    {
        $dir = WM_DATA . '/cache';
        $items = @glob($dir . '/*');
        if ($items) {
            foreach ($items as $item) {
                if (is_file($item)) {
                    @unlink($item);
                }
            }
        }
    }
}

if (!function_exists('wm_retention_cleanup')) {
    function wm_retention_cleanup($days)
    {
        $days = max(1, (int)$days);
        $before = date('Y-m-d', time() - $days * 86400);
        $removed = 0;
        foreach (array('records', 'errors') as $kind) {
            foreach (@glob(WM_DATA . '/' . $kind . '/*') as $dir) {
                if (!is_dir($dir)) {
                    continue;
                }
                foreach (@glob($dir . '/*.jsonl') as $file) {
                    $date = basename($file, '.jsonl');
                    if ($date < $before) {
                        @unlink($file);
                        $removed++;
                    }
                }
            }
        }
        wm_clear_cache();
        return $removed;
    }
}

if (!function_exists('wm_data_stats')) {
    function wm_data_stats()
    {
        $files = 0;
        $size = 0;
        foreach (array('records', 'errors') as $kind) {
            foreach (@glob(WM_DATA . '/' . $kind . '/*/*.jsonl') as $file) {
                $files++;
                $size += filesize($file);
            }
        }
        return array('files' => $files, 'size' => $size);
    }
}
