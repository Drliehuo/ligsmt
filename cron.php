<?php
/**
 * 定时采集脚本（CLI）
 * 宝塔面板 → 计划任务 → Shell 脚本，每 5 分钟执行一次：
 * /www/server/php/74/bin/php /www/wwwroot/monitor/cron.php >> /www/wwwroot/monitor/data/cron.log 2>&1
 */
if (PHP_SAPI !== 'cli') {
    die("This script can only be run from command line.\n");
}
require_once __DIR__ . '/config.php';
require_once WM_ROOT . '/inc/store.php';
require_once WM_ROOT . '/inc/parser.php';

$lockFile = WM_DATA . '/cron.lock';
$fp = @fopen($lockFile, 'c+');
if ($fp && !flock($fp, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] 上一次采集尚未结束，跳过\n";
    exit(0);
}

$started = microtime(true);
echo "[" . date('Y-m-d H:i:s') . "] 开始采集\n";
$results = wm_import_all(200000);
foreach ($results as $siteName => $res) {
    echo '  ' . $siteName . ': access=' . $res['access'] . ', error=' . $res['error'] . ', skipped=' . $res['skipped'] . "\n";
    if ($res['message'] !== '') {
        echo '  提示: ' . $res['message'] . "\n";
    }
}
$removed = wm_retention_cleanup((int)wm_setting('retention', 90));
echo "  清理过期文件: " . $removed . "\n";
echo "[" . date('Y-m-d H:i:s') . "] 完成，用时 " . round(microtime(true) - $started, 3) . "s\n";
if ($fp) {
    flock($fp, LOCK_UN);
    fclose($fp);
}
