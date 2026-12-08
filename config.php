<?php
/**
 * 网站监控报表 - 全局配置
 * 兼容 PHP 7.x，无 composer 依赖，数据保存在 data/ 目录。
 */
define('WM_VERSION', '1.0.0');
define('WM_ROOT', dirname(__FILE__));
define('WM_DATA', WM_ROOT . DIRECTORY_SEPARATOR . 'data');

if (!is_dir(WM_DATA)) {
    @mkdir(WM_DATA, 0755, true);
}
$folders = array('records', 'errors', 'offsets', 'cache');
foreach ($folders as $folder) {
    $path = WM_DATA . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
}

require_once WM_ROOT . '/inc/functions.php';

$wm_timezone = wm_setting('timezone', 'Asia/Shanghai');
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set($wm_timezone);
}
