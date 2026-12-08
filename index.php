<?php
/**
 * 网站监控报表 - 入口
 */
require_once __DIR__ . '/config.php';
require_once WM_ROOT . '/inc/store.php';
require_once WM_ROOT . '/inc/stats.php';
require_once WM_ROOT . '/inc/auth.php';
require_once WM_ROOT . '/inc/ui.php';

wm_auth_start();
$loginError = '';
if (isset($_POST['wm_login'])) {
    if (wm_login(wm_post('password', ''))) {
        header('Location: index.php');
        exit;
    }
    $loginError = '密码错误，请重试';
}
if (wm_get('logout') === '1') {
    wm_logout();
    header('Location: index.php');
    exit;
}
if (!wm_is_authed()) {
    ?>
    <!doctype html>
    <html lang="zh-CN">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>登录 - 网站监控报表</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <form class="wm-login" method="post" action="index.php">
        <h2>网站监控报表</h2>
        <div class="wm-field">
            <label>密码</label>
            <div class="wm-control"><input class="wm-input" type="password" name="password" autofocus required></div>
        </div>
        <?php if ($loginError !== ''): ?><div style="color:#ff4d4f;text-align:center;margin-bottom:12px"><?php echo wm_e($loginError); ?></div><?php endif; ?>
        <div class="wm-form-actions"><button class="btn btn-blue" type="submit" name="wm_login" value="1">登录</button></div>
    </form>
    </body>
    </html>
    <?php
    exit;
}

$nav = wm_nav_items();
$page = wm_get('p', 'overview');
if (!isset($nav[$page]) || !is_file(WM_ROOT . '/pages/' . $page . '.php')) {
    $page = 'overview';
}
$sites = wm_sites();
$siteName = wm_setting('site_name', '网站监控报表');
include WM_ROOT . '/pages/header.php';
include WM_ROOT . '/pages/' . $page . '.php';
include WM_ROOT . '/pages/footer.php';
