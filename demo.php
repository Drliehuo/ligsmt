<?php
/**
 * 演示数据生成器（仅用于本地体验，正式环境请勿运行）
 * 用法：php demo.php
 */
if (PHP_SAPI !== 'cli') {
    die("CLI only\n");
}
require_once __DIR__ . '/config.php';
require_once WM_ROOT . '/inc/store.php';

$site = wm_sites();
$site = $site[0];
$id = $site['id'];

// 清空旧的演示数据
foreach (array('records', 'errors') as $kind) {
    foreach (@glob(WM_DATA . '/' . $kind . '/' . $id . '/*.jsonl') as $f) {
        @unlink($f);
    }
}
foreach (@glob(WM_DATA . '/offsets/' . $id . '_*.json') as $f) {
    @unlink($f);
}
wm_clear_cache();

mt_srand(20261207);
$hourly = array(24, 15, 42, 3, 5, 7, 9, 5, 8, 33, 62, 58, 52, 62, 20, 2, 81, 50, 45, 77, 45, 48, 62, 41);
$uris = array('/', '/index.html', '/download/bt-cn-linux-x64.tar.gz', '/docs/install', '/api/check',
    '/products', '/about', '/static/app.js', '/static/style.css', '/images/logo.png', '/favicon.ico',
    '/download/websites', '/news/2026', '/robots.txt');
$u_a = array(
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
    'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
    'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 Chrome/119.0 Mobile Safari/537.36',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Edg/120.0.0.0',
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Safari/605.1.15',
    'Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)',
    'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
    'curl/7.68.0',
);
$ips = array();
for ($i = 0; $i < 180; $i++) {
    $ips[] = (mt_rand(1, 220) . '.' . mt_rand(0, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(1, 254));
}
$ips[] = '127.0.0.1';

$total = 0;
for ($dayOffset = -8; $dayOffset <= 0; $dayOffset++) {
    $date = date('Y-m-d', strtotime($dayOffset . ' day'));
    $records = array();
    $errors = array();
    $dayStart = strtotime($date . ' 00:00:00');
    $nowHour = (int)date('G');
    for ($hour = 0; $hour < 24; $hour++) {
        if ($dayOffset === 0 && $hour > $nowHour) {
            break;
        }
        $factor = $dayOffset === -1 ? 1.55 : ($dayOffset === 0 ? 1 : 0.75 + mt_rand(0, 30) / 100);
        $pv = max(1, (int)round($hourly[$hour] * $factor));
        $requests = $pv * (2 + mt_rand(0, 2));
        for ($j = 0; $j < $requests; $j++) {
            $uri = $uris[mt_rand(0, count($uris) - 1)];
            $status = 200;
            $r = mt_rand(1, 100);
            if ($r <= 2) $status = 404;
            elseif ($r <= 5) $status = 301;
            elseif ($r <= 6) $status = 500;
            elseif ($r <= 9) $status = 304;
            $ua = $u_a[mt_rand(0, count($u_a) - 1)];
            $cookie = (mt_rand(1, 10) > 3) ? '__wmu=visitor' . mt_rand(1, 90) : '';
            $ts = $dayStart + $hour * 3600 + mt_rand(0, 3599);
            if ($ts > time()) $ts = time() - mt_rand(0, 60);
            $bytes = $status === 304 ? 0 : mt_rand(800, 2400000);
            $remote = $ips[mt_rand(0, count($ips) - 1)];
            // 模拟 wwwlogs 格式中的 X-Forwarded-For：约 1/4 请求经过代理
            $xff = (mt_rand(1, 4) === 1) ? $ips[mt_rand(0, count($ips) - 1)] : '';
            $clientIp = $xff !== '' ? $xff : $remote;
            $records[] = array($ts, $clientIp, 'GET', $uri, $status, $bytes,
                mt_rand(1, 5) === 1 ? 'https://www.baidu.com/' : '-', $ua, $site['name'], $cookie, $xff, $remote);
            $total++;
        }
    }
    // 错误日志
    for ($k = 0; $k < 3; $k++) {
        $ts = $dayStart + mt_rand(8, 20) * 3600 + mt_rand(0, 3599);
        if ($ts > time()) $ts = time() - 60;
        $errors[] = array($ts, 'error', $ips[mt_rand(0, count($ips) - 1)], '/missing-' . mt_rand(100, 999) . '.html',
            'open() "/www/wwwroot/' . $site['name'] . '/missing.html" failed (2: No such file or directory), client: ' . $ips[0],
            $site['name']);
    }
    usort($records, function ($a, $b) { return $a[0] - $b[0]; });
    usort($errors, function ($a, $b) { return $a[0] - $b[0]; });
    wm_append_rows('records', $id, $date, $records);
    wm_append_rows('errors', $id, $date, $errors);
    echo "生成 " . $date . "：" . count($records) . " 条访问日志，" . count($errors) . " 条错误日志\n";
}
echo "完成，共 " . $total . " 条记录。现在可访问 index.php 查看效果。\n";
