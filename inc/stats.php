<?php
/**
 * 统计聚合层：指标计算、趋势序列、明细分组与报表
 */

if (!function_exists('wm_visitor_id')) {
    function wm_visitor_id($rec)
    {
        $cookieName = (string)wm_setting('uv_cookie', '__wmu');
        $cookie = isset($rec['cookie']) ? $rec['cookie'] : '';
        if ($cookieName !== '' && $cookie !== '' && preg_match('/(?:^|[;\s])' . preg_quote($cookieName, '/') . '=([^;\s]+)/', $cookie, $m)) {
            return 'c:' . $m[1];
        }
        return 'i:' . md5($rec['ip'] . '|' . $rec['ua']);
    }
}

if (!function_exists('wm_filter_records')) {
    function wm_filter_records($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $r = wm_norm_record($row);
            if (wm_ip_excluded($r['ip']) || wm_path_excluded($r['uri'])) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }
}

if (!function_exists('wm_metrics')) {
    function wm_metrics($records)
    {
        $pv = 0;
        $requests = 0;
        $bytes = 0;
        $ips = array();
        $visitors = array();
        $status = array();
        foreach ($records as $r) {
            $requests++;
            $bytes += $r['bytes'];
            $ips[$r['ip']] = 1;
            $visitors[wm_visitor_id($r)] = 1;
            $code = (string)$r['status'];
            if (!isset($status[$code])) {
                $status[$code] = 0;
            }
            $status[$code]++;
            if (wm_is_page_uri($r['uri']) && $r['status'] < 400) {
                $pv++;
            }
        }
        ksort($status);
        return array(
            'pv' => $pv,
            'uv' => count($visitors),
            'ip' => count($ips),
            'bytes' => $bytes,
            'requests' => $requests,
            'status' => $status,
        );
    }
}

if (!function_exists('wm_realtime_metrics')) {
    function wm_realtime_metrics($records, $now)
    {
        $traffic = 0;
        $recent = 0;
        foreach ($records as $r) {
            if ($r['ts'] >= $now - 300) {
                $traffic += $r['bytes'];
            }
            if ($r['ts'] >= $now - 60) {
                $recent++;
            }
        }
        return array('traffic' => $traffic, 'rps' => round($recent / 60, 2));
    }
}

if (!function_exists('wm_series_keys')) {
    function wm_series_keys($start, $end, $group)
    {
        $keys = array();
        if ($group === 'hour') {
            for ($i = 0; $i < 24; $i++) {
                $keys[sprintf('%02d:00', $i)] = 0;
            }
        } else {
            $d = date('Y-m-d', $start);
            $last = date('Y-m-d', $end);
            while ($d <= $last) {
                $keys[$d] = 0;
                $d = date('Y-m-d', strtotime($d . ' +1 day'));
            }
        }
        return $keys;
    }
}

if (!function_exists('wm_series')) {
    /**
     * 生成趋势数据 array(labels=>[], values=>[])
     */
    function wm_series($records, $start, $end, $group, $metric)
    {
        $keys = wm_series_keys($start, $end, $group);
        $sets = array();
        foreach ($keys as $k => $v) {
            $sets[$k] = array();
        }
        foreach ($records as $r) {
            $k = $group === 'hour' ? date('H:00', $r['ts']) : date('Y-m-d', $r['ts']);
            if (!array_key_exists($k, $keys)) {
                continue;
            }
            switch ($metric) {
                case 'uv':
                    $sets[$k][wm_visitor_id($r)] = 1;
                    break;
                case 'ip':
                    $sets[$k][$r['ip']] = 1;
                    break;
                case 'bytes':
                case 'realtime':
                    $keys[$k] += $r['bytes'];
                    break;
                case 'requests':
                    $keys[$k] += 1;
                    break;
                case 'rps':
                    $keys[$k] += 1;
                    break;
                case 'pv':
                default:
                    if (wm_is_page_uri($r['uri']) && $r['status'] < 400) {
                        $keys[$k] += 1;
                    }
                    break;
            }
        }
        $labels = array();
        $values = array();
        $bucketSeconds = ($group === 'hour') ? 3600 : 86400;
        foreach ($keys as $k => $v) {
            $labels[] = $k;
            if ($metric === 'uv' || $metric === 'ip') {
                $values[] = count($sets[$k]);
            } elseif ($metric === 'rps') {
                $values[] = round($v / $bucketSeconds, 2);
            } else {
                $values[] = $v;
            }
        }
        return array('labels' => $labels, 'values' => $values);
    }
}

if (!function_exists('wm_breakdown')) {
    function wm_breakdown($records, $type, $limit = 10)
    {
        $groups = array();
        foreach ($records as $r) {
            switch ($type) {
                case 'spider':
                    $name = wm_is_bot($r['ua']);
                    if ($name === '') {
                        continue 2;
                    }
                    break;
                case 'browser':
                    $info = wm_client_info($r['ua']);
                    $name = $info[0];
                    break;
                case 'os':
                    $info = wm_client_info($r['ua']);
                    $name = $info[1];
                    break;
                case 'device':
                    $info = wm_client_info($r['ua']);
                    $name = $info[2];
                    break;
                case 'ip':
                    $name = $r['ip'];
                    break;
                case 'uri':
                    $name = strtok($r['uri'], '?');
                    if ($name === '' || $name === false) {
                        $name = '/';
                    }
                    break;
                case 'status':
                    $name = (string)$r['status'];
                    break;
                case 'referer':
                    $name = $r['referer'] !== '' ? $r['referer'] : '直接访问';
                    break;
                default:
                    $name = '全部';
                    break;
            }
            if (!isset($groups[$name])) {
                $groups[$name] = array('name' => $name, 'count' => 0, 'bytes' => 0, 'ips' => array(), 'last' => 0, 'error' => 0, 'pv' => 0);
            }
            $g =& $groups[$name];
            $g['count']++;
            $g['bytes'] += $r['bytes'];
            $g['ips'][$r['ip']] = 1;
            $g['last'] = max($g['last'], $r['ts']);
            if ($r['status'] >= 400) {
                $g['error']++;
            }
            if (wm_is_page_uri($r['uri']) && $r['status'] < 400) {
                $g['pv']++;
            }
            unset($g);
        }
        $out = array();
        foreach ($groups as $g) {
            $g['ip_count'] = count($g['ips']);
            unset($g['ips']);
            $out[] = $g;
        }
        usort($out, function ($a, $b) {
            return $b['count'] - $a['count'];
        });
        return array_slice($out, 0, $limit);
    }
}

if (!function_exists('wm_overview_data')) {
    function wm_overview_data($siteId, $range, $start, $end, $compare, $metric, $groupOverride)
    {
        list($s, $e, $ps, $pe, $group) = wm_date_range($range, $start, $end, $compare);
        if ($groupOverride === 'hour' || $groupOverride === 'day') {
            $group = $groupOverride;
        }
        $rows = wm_filter_records(wm_read_rows('records', $siteId, $s, $e));
        $prevRows = $compare === 'none' ? array() : wm_filter_records(wm_read_rows('records', $siteId, $ps, $pe));

        $m = wm_metrics($rows);
        $pm = wm_metrics($prevRows);
        // 实时流量/每秒请求固定取最近 5 分钟数据，不受所选日期范围影响
        $todayStart = strtotime(date('Y-m-d 00:00:00'));
        $realtimeRows = wm_filter_records(wm_read_rows('records', $siteId, $todayStart, time()));
        $rt = wm_realtime_metrics($realtimeRows, time());
        $series = wm_series($rows, $s, $e, $group, $metric);
        $prevSeries = $compare === 'none' ? array('labels' => array(), 'values' => array()) : wm_series($prevRows, $ps, $pe, $group, $metric);

        return array(
            'site' => $siteId,
            'range' => $range,
            'start' => date('Y-m-d', $s),
            'end' => date('Y-m-d', $e),
            'group' => $group,
            'metric' => $metric,
            'current' => array(
                'pv' => $m['pv'], 'uv' => $m['uv'], 'ip' => $m['ip'],
                'bytes' => $m['bytes'], 'requests' => $m['requests'],
                'traffic' => $rt['traffic'], 'rps' => $rt['rps'],
                'status' => $m['status'],
            ),
            'previous' => array(
                'pv' => $pm['pv'], 'uv' => $pm['uv'], 'ip' => $pm['ip'],
                'bytes' => $pm['bytes'], 'requests' => $pm['requests'],
                'traffic' => 0, 'rps' => 0,
                'status' => $pm['status'],
            ),
            'series' => $series,
            'prevSeries' => $prevSeries,
            'count' => count($rows),
        );
    }
}

if (!function_exists('wm_filtered_logs')) {
    function wm_filtered_logs($records, $filters, $offset, $limit, $desc = true)
    {
        $ip = isset($filters['ip']) ? trim($filters['ip']) : '';
        $uri = isset($filters['uri']) ? trim($filters['uri']) : '';
        $status = isset($filters['status']) ? trim($filters['status']) : '';
        $keyword = isset($filters['keyword']) ? trim($filters['keyword']) : '';
        $out = array();
        foreach ($records as $r) {
            if ($ip !== '' && stripos($r['ip'], $ip) === false) {
                continue;
            }
            if ($uri !== '' && stripos($r['uri'], $uri) === false) {
                continue;
            }
            if ($status !== '' && (string)$r['status'] !== $status && strpos($status, (string)$r['status'][0]) !== 0) {
                continue;
            }
            if ($keyword !== '' && stripos($r['ua'] . ' ' . $r['referer'] . ' ' . $r['uri'], $keyword) === false) {
                continue;
            }
            $out[] = $r;
        }
        if ($desc) {
            usort($out, function ($a, $b) {
                return $b['ts'] - $a['ts'];
            });
        }
        return array('total' => count($out), 'rows' => array_slice($out, $offset, $limit));
    }
}

if (!function_exists('wm_filtered_errors')) {
    function wm_filtered_errors($rawRows, $filters, $offset, $limit)
    {
        $level = isset($filters['level']) ? trim($filters['level']) : '';
        $keyword = isset($filters['keyword']) ? trim($filters['keyword']) : '';
        $ip = isset($filters['ip']) ? trim($filters['ip']) : '';
        $out = array();
        foreach ($rawRows as $row) {
            $r = wm_norm_error($row);
            if ($level !== '' && stripos($r['level'], $level) === false) {
                continue;
            }
            if ($ip !== '' && stripos($r['ip'], $ip) === false) {
                continue;
            }
            if ($keyword !== '' && stripos($r['message'] . ' ' . $r['uri'], $keyword) === false) {
                continue;
            }
            $out[] = $r;
        }
        usort($out, function ($a, $b) {
            return $b['ts'] - $a['ts'];
        });
        return array('total' => count($out), 'rows' => array_slice($out, $offset, $limit));
    }
}

if (!function_exists('wm_daily_report')) {
    function wm_daily_report($siteId, $s, $e)
    {
        $rows = wm_filter_records(wm_read_rows('records', $siteId, $s, $e));
        $daily = array();
        $d = date('Y-m-d', $s);
        $last = date('Y-m-d', $e);
        while ($d <= $last) {
            $daily[$d] = array();
            $d = date('Y-m-d', strtotime($d . ' +1 day'));
        }
        foreach ($rows as $r) {
            $key = date('Y-m-d', $r['ts']);
            if (isset($daily[$key])) {
                $daily[$key][] = $r;
            }
        }
        $out = array();
        foreach ($daily as $date => $items) {
            $m = wm_metrics($items);
            $out[] = array('date' => $date, 'pv' => $m['pv'], 'uv' => $m['uv'], 'ip' => $m['ip'],
                'bytes' => $m['bytes'], 'requests' => $m['requests']);
        }
        return $out;
    }
}
