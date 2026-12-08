<?php
/**
 * 可选登录保护：在「全局设置」中填写访问密码后生效
 */

if (!function_exists('wm_auth_start')) {
    function wm_auth_start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}

if (!function_exists('wm_is_authed')) {
    function wm_is_authed()
    {
        if ((string)wm_setting('password', '') === '') {
            return true;
        }
        wm_auth_start();
        return !empty($_SESSION['wm_auth']);
    }
}

if (!function_exists('wm_login')) {
    function wm_login($password)
    {
        $saved = (string)wm_setting('password', '');
        if ($saved === '' || hash_equals($saved, (string)$password)) {
            wm_auth_start();
            $_SESSION['wm_auth'] = 1;
            return true;
        }
        return false;
    }
}

if (!function_exists('wm_logout')) {
    function wm_logout()
    {
        wm_auth_start();
        unset($_SESSION['wm_auth']);
    }
}
