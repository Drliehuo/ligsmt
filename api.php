<?php
/**
 * 网站监控报表 - JSON API
 * 所有页面数据均通过此文件读取，便于前端异步刷新。
 */
require_once __DIR__ . '/config.php';
require_once WM_ROOT . '/inc/store.php';
require_once WM_ROOT . '/inc/parser.php';
require_once WM_ROOT . '/inc/stats.php';
require_once WM_ROOT . '/inc/auth.php';

$r = wm_get('r', 'overview');

if (!wm_is_authed()) {
    wm_send_json(array('error' => 'unauthorized', 'message' => '请先登录'));
}

$siteParam = wm_get('site', '');
$siteId = $siteParam;
$site = wm_get_site($siteId);
$siteId = $site ? $site['id'] : '';
$range = wm_get('range', 'today');
$start = wm_get('start', '');
$end = wm_get('end', '');
$compare = wm_get('compare', 'prevday');
$metric = wm_get('metric', 'pv');
$group = wm_get('group', '');

function wm_api_params()
{
    global $siteId, $range, $start, $end, $compare;
    list($s, $e, $ps, $pe, $g) = wm_date_range($range, $start, $end, $compare);
    return array($s, $e, $ps, $pe, $g);
}

function wm_api_csv($filename, $header, $rows)
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

switch ($r) {

    case 'overview':
        wm_send_json(wm_overview_data($siteId, $range, $start, $end, $compare, $metric, $group));

    case 'table':
        list($s, $e) = wm_api_params();
        $type = wm_get('type', 'ip');
        $records = wm_filter_records(wm_read_rows('records', $siteId, $s, $e));
        $rows = wm_breakdown($records, $type, 50);
        $total = 0;
        foreach ($rows as $row) {
            $total += $row['count'];
        }
        wm_send_json(array('type' => $type, 'rows' => $rows, 'total' => $total, 'count' => count($records)));

    case 'logs':
        list($s, $e) = wm_api_params();
        $records = wm_filter_records(wm_read_rows('records', $siteId, $s, $e));
        $page = max(1, (int)wm_get('page', 1));
        $size = min(200, max(5, (int)wm_get('size', wm_setting('page_size', 20))));
        $filters = array('ip' => wm_get('ip'), 'uri' => wm_get('uri'),
            'status' => wm_get('status'), 'keyword' => wm_get('keyword'));
        $result = wm_filtered_logs($records, $filters, ($page - 1) * $size, $size);
        $out = array();
        foreach ($result['rows'] as $rec) {
            $info = wm_client_info($rec['ua']);
            $out[] = array(
                'time' => date('Y-m-d H:i:s', $rec['ts']),
                'ip' => $rec['ip'], 'method' => $rec['method'], 'uri' => $rec['uri'],
                'status' => $rec['status'], 'bytes' => wm_human_bytes($rec['bytes']),
                'referer' => $rec['referer'], 'ua' => $rec['ua'],
                'browser' => $info[0], 'os' => $info[1], 'device' => $info[2],
                'bot' => wm_is_bot($rec['ua']),
            );
        }
        wm_send_json(array('total' => $result['total'], 'page' => $page, 'size' => $size, 'rows' => $out));

    case 'errors':
        list($s, $e) = wm_api_params();
        $raw = wm_read_rows('errors', $siteId, $s, $e);
        $page = max(1, (int)wm_get('page', 1));
        $size = min(200, max(5, (int)wm_get('size', wm_setting('page_size', 20))));
        $filters = array('level' => wm_get('level'), 'ip' => wm_get('ip'), 'keyword' => wm_get('keyword'));
        $result = wm_filtered_errors($raw, $filters, ($page - 1) * $size, $size);
        $out = array();
        foreach ($result['rows'] as $rec) {
            $rec['time'] = date('Y-m-d H:i:s', $rec['ts']);
            $out[] = $rec;
        }
        wm_send_json(array('total' => $result['total'], 'page' => $page, 'size' => $size, 'rows' => $out));

    case 'sites':
        list($s, $e) = wm_api_params();
        $out = array();
        foreach (wm_sites() as $one) {
            $records = wm_filter_records(wm_read_rows('records', $one['id'], $s, $e));
            $m = wm_metrics($records);
            $stateFile = WM_DATA . '/offsets/' . $one['id'] . '_access.json';
            $state = wm_json_read($stateFile, array('last_ts' => 0));
            $out[] = array(
                'id' => $one['id'], 'name' => $one['name'],
                'access_log' => $one['access_log'], 'error_log' => $one['error_log'],
                'enabled' => !empty($one['enabled']),
                'pv' => $m['pv'], 'ip' => $m['ip'], 'bytes' => $m['bytes'], 'requests' => $m['requests'],
                'last_import' => $state['last_ts'] ? date('Y-m-d H:i:s', $state['last_ts']) : '-',
            );
        }
        wm_send_json(array('rows' => $out));

    case 'site_save':
        $id = trim(wm_post('id', ''));
        $name = trim(wm_post('name', ''));
        if ($name === '') {
            wm_send_json(array('ok' => false, 'message' => '站点名称不能为空'));
        }
        $item = array(
            'id' => $id !== '' ? $id : 's' . substr(md5(uniqid('', true)), 0, 8),
            'name' => $name,
            'access_log' => trim(wm_post('access_log', '')),
            'error_log' => trim(wm_post('error_log', '')),
            'enabled' => wm_post('enabled', '0') === '1' ? true : false,
        );
        $sites = wm_sites();
        $found = false;
        foreach ($sites as $i => $one) {
            if ($one['id'] === $item['id']) {
                $sites[$i] = $item;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $sites[] = $item;
        }
        wm_save_sites($sites);
        wm_send_json(array('ok' => true, 'message' => '已保存', 'id' => $item['id']));

    case 'site_delete':
        $id = wm_post('id', '');
        $sites = array();
        foreach (wm_sites() as $one) {
            if ($one['id'] !== $id) {
                $sites[] = $one;
            }
        }
        if (empty($sites)) {
            wm_send_json(array('ok' => false, 'message' => '至少保留一个站点'));
        }
        wm_save_sites($sites);
        wm_send_json(array('ok' => true, 'message' => '已删除'));

    case 'settings':
        if (isset($_POST['save']) || wm_get('save', '') !== '') {
            $allowed = array('timezone', 'retention', 'page_size', 'password', 'exclude_ips', 'exclude_exts', 'uv_cookie', 'trust_xff', 'site_name');
            $values = array();
            foreach ($allowed as $key) {
                if (isset($_POST[$key])) {
                    $values[$key] = trim($_POST[$key]);
                }
            }
            if (!isset($values['timezone']) || $values['timezone'] === '') {
                $values['timezone'] = 'Asia/Shanghai';
            }
            $values['retention'] = max(1, (int)(isset($values['retention']) ? $values['retention'] : 90));
            $values['page_size'] = min(200, max(5, (int)(isset($values['page_size']) ? $values['page_size'] : 20)));
            wm_save_settings($values);
            wm_send_json(array('ok' => true, 'message' => '设置已保存'));
        }
        $data = wm_setting();
        $data['password_set'] = $data['password'] !== '';
        $data['password'] = ''; // 不回传明文密码
        $data['data'] = wm_data_stats();
        wm_send_json(array('settings' => $data));

    case 'rebuild':
        $id = wm_post('id', '');
        $target = null;
        foreach (wm_sites() as $one) {
            if ($one['id'] === $id) {
                $target = $one;
                break;
            }
        }
        if (!$target) {
            wm_send_json(array('ok' => false, 'message' => '站点不存在'));
        }
        wm_reset_site_offsets($id);
        foreach (array('records', 'errors') as $kind) {
            foreach (@glob(WM_DATA . '/' . $kind . '/' . $id . '/*.jsonl') as $file) {
                @unlink($file);
            }
        }
        wm_clear_cache();
        $res = wm_import_site($target, 300000);
        wm_send_json(array('ok' => true, 'message' => '已重建，请刷新页面', 'result' => $res));

    case 'reset_offset':
        $id = wm_post('id', '');
        $found = false;
        foreach (wm_sites() as $one) {
            if ($one['id'] === $id) {
                wm_reset_site_offsets($id);
                $found = true;
                break;
            }
        }
        wm_send_json(array('ok' => $found, 'message' => $found ? '已重置采集位置，请重新点击采集' : '站点不存在'));

    case 'diagnose':
        $out = array();
        foreach (wm_sites() as $one) {
            $item = array('site' => $one['name'], 'id' => $one['id'], 'enabled' => !empty($one['enabled']));
            // id 同时回传，便于确认是否沿用了 demo 的 id
            foreach (array('access_log', 'error_log') as $key) {
                $path = trim(isset($one[$key]) ? $one[$key] : '');
                $info = array('path' => $path, 'exists' => false, 'readable' => false,
                    'size' => 0, 'sample' => '', 'parsed' => false);
                if ($path !== '') {
                    clearstatcache(true, $path);
                    $info['exists'] = file_exists($path);
                    $info['readable'] = $info['exists'] && is_readable($path);
                    if ($info['exists']) {
                        $info['size'] = (int)@filesize($path);
                    }
                    if ($info['readable']) {
                        $fp = @fopen($path, 'rb');
                        if ($fp) {
                            $line = fgets($fp);
                            fclose($fp);
                            if ($line !== false) {
                                $info['sample'] = substr(trim($line), 0, 320);
                                $parsed = $key === 'access_log' ? wm_parse_access_line($line) : wm_parse_error_line($line);
                                $info['parsed'] = $parsed ? true : false;
                            }
                        }
                    }
                }
                $item[$key] = $info;
            }
            $stateFile = WM_DATA . '/offsets/' . $one['id'] . '_access.json';
            $state = wm_json_read($stateFile, array('offset' => 0, 'last_ts' => 0));
            $item['offset'] = (int)$state['offset'];
            $item['last_ts'] = $state['last_ts'] ? date('Y-m-d H:i:s', $state['last_ts']) : '-';
            $dataDir = WM_DATA . '/records/' . $one['id'];
            $files = @glob($dataDir . '/*.jsonl');
            $item['data_files'] = $files ? count($files) : 0;
            $item['data_dir'] = $dataDir;
            $item['data_writable'] = is_dir($dataDir) ? is_writable($dataDir) : is_writable(dirname($dataDir));
            $out[] = $item;
        }
        wm_send_json(array('rows' => $out));

    case 'import':
        $target = wm_post('site', '');
        $out = array();
        foreach (wm_sites() as $one) {
            if (($target === '' || $target === $one['id']) && !empty($one['enabled'])) {
                $out[$one['name']] = wm_import_site($one, 300000);
            }
        }
        wm_send_json(array('ok' => true, 'message' => '采集完成', 'result' => $out));

    case 'cleanup':
        $removed = wm_retention_cleanup((int)wm_setting('retention', 90));
        wm_send_json(array('ok' => true, 'message' => '已清理 ' . $removed . ' 个过期数据文件'));

    case 'report':
        list($s, $e) = wm_api_params();
        $out = array();
        $allSites = ($siteParam === 'all' || $siteParam === '');
        foreach (wm_sites() as $one) {
            if (!$allSites && $one['id'] !== $siteId) {
                continue;
            }
            $out[] = array('site' => $one['name'], 'id' => $one['id'], 'days' => wm_daily_report($one['id'], $s, $e));
        }
        wm_send_json(array('start' => date('Y-m-d', $s), 'end' => date('Y-m-d', $e), 'rows' => $out, 'all' => $allSites));

    case 'export':
        $type = wm_get('type', 'report');
        list($s, $e) = wm_api_params();
        if ($type === 'report') {
            $header = array('站点', '日期', '浏览量(PV)', '访客量(UV)', 'IP数', '流量(字节)', '请求数');
            $rows = array();
            $allSites = ($siteParam === 'all' || $siteParam === '');
            foreach (wm_sites() as $one) {
                if (!$allSites && $one['id'] !== $siteId) {
                    continue;
                }
                foreach (wm_daily_report($one['id'], $s, $e) as $d) {
                    $rows[] = array($one['name'], $d['date'], $d['pv'], $d['uv'], $d['ip'], $d['bytes'], $d['requests']);
                }
            }
            wm_api_csv('monitor_report_' . date('Ymd', $s) . '_' . date('Ymd', $e) . '.csv', $header, $rows);
        }
        if ($type === 'logs') {
            $records = wm_filter_records(wm_read_rows('records', $siteId, $s, $e));
            usort($records, function ($a, $b) {
                return $b['ts'] - $a['ts'];
            });
            $rows = array();
            foreach ($records as $rec) {
                $rows[] = array(date('Y-m-d H:i:s', $rec['ts']), $rec['ip'], $rec['method'], $rec['uri'],
                    $rec['status'], $rec['bytes'], $rec['referer'], $rec['ua']);
            }
            wm_api_csv('access_logs_' . date('Ymd', $s) . '.csv', array('时间', 'IP', '方法', 'URI', '状态码', '字节', '来源', 'UA'), $rows);
        }
        if ($type === 'errors') {
            $rows = array();
            foreach (wm_read_rows('errors', $siteId, $s, $e) as $row) {
                $err = wm_norm_error($row);
                $rows[] = array(date('Y-m-d H:i:s', $err['ts']), $err['level'], $err['ip'], $err['uri'], $err['message']);
            }
            wm_api_csv('error_logs_' . date('Ymd', $s) . '.csv', array('时间', '级别', 'IP', 'URI', '内容'), $rows);
        }
        wm_send_json(array('error' => 'unknown export type'));

    default:
        wm_send_json(array('error' => 'unknown action', 'action' => $r));
}
