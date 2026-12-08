<?php
/**
 * 公共函数库
 */

if (!function_exists('wm_json_read')) {
    function wm_json_read($file, $default = array())
    {
        if (!file_exists($file)) {
            return $default;
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return $default;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : $default;
    }
}

if (!function_exists('wm_json_write')) {
    function wm_json_write($file, $data)
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $raw = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp = $file . '.tmp.' . getmypid();
        file_put_contents($tmp, $raw, LOCK_EX);
        @rename($tmp, $file);
        return true;
    }
}

if (!function_exists('wm_setting')) {
    function wm_setting($key = null, $default = null)
    {
        static $settings = null;
        if ($settings === null) {
            $file = WM_DATA . '/settings.json';
            $base = array(
                'timezone' => 'Asia/Shanghai',
                'retention' => 90,
                'page_size' => 20,
                'password' => '',
                'exclude_ips' => '',
                'exclude_exts' => '',
                'uv_cookie' => '__wmu',
                'trust_xff' => '1',
                'site_name' => '网站监控报表',
            );
            $saved = wm_json_read($file, array());
            $settings = array_merge($base, $saved);
        }
        if ($key === null) {
            return $settings;
        }
        return array_key_exists($key, $settings) ? $settings[$key] : $default;
    }
}

if (!function_exists('wm_save_settings')) {
    function wm_save_settings($values)
    {
        $all = wm_setting();
        $all = array_merge($all, $values);
        wm_json_write(WM_DATA . '/settings.json', $all);
        return $all;
    }
}

if (!function_exists('wm_sites')) {
    function wm_sites()
    {
        static $sites = null;
        if ($sites === null) {
            $sites = wm_json_read(WM_DATA . '/sites.json', array());
            if (!is_array($sites) || empty($sites)) {
                $sites = array(array(
                    'id' => 'demo',
                    'name' => 'download.bt.cn',
                    'access_log' => '/www/wwwlogs/download.bt.cn.log',
                    'error_log' => '/www/wwwlogs/download.bt.cn.error.log',
                    'enabled' => true,
                ));
                wm_save_sites($sites);
            }
        }
        return $sites;
    }
}

if (!function_exists('wm_save_sites')) {
    function wm_save_sites($sites)
    {
        wm_json_write(WM_DATA . '/sites.json', $sites);
    }
}

if (!function_exists('wm_get_site')) {
    function wm_get_site($id)
    {
        foreach (wm_sites() as $site) {
            if ($site['id'] === $id) {
                return $site;
            }
        }
        $sites = wm_sites();
        return isset($sites[0]) ? $sites[0] : null;
    }
}

if (!function_exists('wm_human_bytes')) {
    function wm_human_bytes($bytes)
    {
        $bytes = (float)$bytes;
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return round($bytes) . ' B';
    }
}

if (!function_exists('wm_num')) {
    function wm_num($num)
    {
        return number_format((int)$num);
    }
}

if (!function_exists('wm_e')) {
    function wm_e($str)
    {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('wm_is_bot')) {
    /**
     * 识别搜索引擎蜘蛛，返回蜘蛛名称，普通访客返回空字符串
     */
    function wm_is_bot($ua)
    {
        $ua = (string)$ua;
        $rules = array(
            'Baiduspider' => '百度蜘蛛',
            'Googlebot' => 'Googlebot',
            'bingbot' => '必应蜘蛛',
            '360Spider' => '360蜘蛛',
            'Sogou' => '搜狗蜘蛛',
            'YisouSpider' => '神马蜘蛛',
            'Bytespider' => '字节蜘蛛',
            'YandexBot' => 'Yandex蜘蛛',
            'DuckDuckBot' => 'DuckDuckGo',
            'Applebot' => 'Applebot',
            'Twitterbot' => 'Twitterbot',
            'facebookexternalhit' => 'Facebook',
            'SemrushBot' => 'Semrush',
            'AhrefsBot' => 'Ahrefs',
            'MJ12bot' => 'MJ12bot',
            'Spider' => '其他蜘蛛',
            'bot' => '其他爬虫',
            'curl' => '命令行',
            'python' => '脚本程序',
        );
        foreach ($rules as $needle => $name) {
            if (stripos($ua, $needle) !== false) {
                return $name;
            }
        }
        return '';
    }
}

if (!function_exists('wm_client_info')) {
    /**
     * 根据 UA 识别浏览器 / 操作系统 / 设备类型
     */
    function wm_client_info($ua)
    {
        $ua = (string)$ua;
        $browser = '其他';
        $os = '其他';
        $device = 'PC';

        if (stripos($ua, 'MicroMessenger') !== false) {
            $browser = '微信';
        } elseif (stripos($ua, 'MicroMessenger') === false && stripos($ua, 'AlipayClient') !== false) {
            $browser = '支付宝';
        } elseif (stripos($ua, 'Edg/') !== false || stripos($ua, 'Edge/') !== false) {
            $browser = 'Edge';
        } elseif (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) {
            $browser = 'Opera';
        } elseif (stripos($ua, 'Firefox/') !== false) {
            $browser = 'Firefox';
        } elseif (stripos($ua, 'Chrome/') !== false) {
            $browser = 'Chrome';
        } elseif (stripos($ua, 'MSIE') !== false || stripos($ua, 'Trident/') !== false) {
            $browser = 'IE';
        } elseif (stripos($ua, 'Safari/') !== false) {
            $browser = 'Safari';
        } elseif (stripos($ua, 'curl/') !== false) {
            $browser = 'curl';
        }

        if (stripos($ua, 'Windows NT 10') !== false) {
            $os = 'Windows 10/11';
        } elseif (stripos($ua, 'Windows NT 6.3') !== false) {
            $os = 'Windows 8.1';
        } elseif (stripos($ua, 'Windows NT 6.1') !== false) {
            $os = 'Windows 7';
        } elseif (stripos($ua, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($ua, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            $os = 'iOS';
        } elseif (stripos($ua, 'Mac OS X') !== false) {
            $os = 'macOS';
        } elseif (stripos($ua, 'Linux') !== false) {
            $os = 'Linux';
        }

        if (stripos($ua, 'Android') !== false || stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false || stripos($ua, 'Mobile') !== false) {
            $device = '移动端';
        } elseif (stripos($ua, 'Windows') !== false || stripos($ua, 'Mac OS X') !== false) {
            $device = 'PC';
        } else {
            $device = '其他';
        }

        return array($browser, $os, $device);
    }
}

if (!function_exists('wm_is_page_uri')) {
    function wm_is_page_uri($uri)
    {
        $path = strtok((string)$uri, '?');
        $path = strtok($path, '#');
        $ext = strtolower(pathinfo((string)$path, PATHINFO_EXTENSION));
        $static = array('js', 'css', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp', 'bmp',
            'woff', 'woff2', 'ttf', 'otf', 'eot', 'map', 'json', 'xml', 'txt', 'pdf',
            'zip', 'rar', 'gz', 'mp3', 'mp4', 'avi', 'webm', 'flv');
        if (in_array($ext, $static, true)) {
            return false;
        }
        return true;
    }
}

if (!function_exists('wm_path_excluded')) {
    function wm_path_excluded($uri)
    {
        $exts = trim((string)wm_setting('exclude_exts', ''));
        if ($exts === '') {
            return false;
        }
        $path = strtok((string)$uri, '?');
        $ext = strtolower(pathinfo((string)$path, PATHINFO_EXTENSION));
        foreach (preg_split('/[,\s]+/', $exts) as $item) {
            if ($item !== '' && $ext === strtolower($item)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('wm_ip_excluded')) {
    function wm_ip_excluded($ip)
    {
        $rules = trim((string)wm_setting('exclude_ips', ''));
        if ($rules === '') {
            return false;
        }
        foreach (preg_split('/[,\s]+/', $rules) as $rule) {
            if ($rule === '') {
                continue;
            }
            if (strpos($rule, '*') !== false) {
                $regex = '/^' . str_replace('\*', '\d+', preg_quote($rule, '/')) . '$/';
                if (preg_match($regex, $ip)) {
                    return true;
                }
            } elseif ($ip === $rule) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('wm_date_range')) {
    /**
     * 返回 array(startTs, endTs, prevStart, prevEnd, group)
     */
    function wm_date_range($range, $start, $end, $compare)
    {
        $today = strtotime(date('Y-m-d 00:00:00'));
        $day = 86400;
        switch ($range) {
            case 'yesterday':
                $s = $today - $day;
                $e = $today - 1;
                break;
            case '7d':
                $s = $today - 6 * $day;
                $e = strtotime(date('Y-m-d 23:59:59'));
                break;
            case '30d':
                $s = $today - 29 * $day;
                $e = strtotime(date('Y-m-d 23:59:59'));
                break;
            case 'custom':
                $s = $start ? strtotime($start . ' 00:00:00') : $today;
                $e = $end ? strtotime($end . ' 23:59:59') : strtotime(date('Y-m-d 23:59:59'));
                break;
            case 'today':
            default:
                $s = $today;
                $e = strtotime(date('Y-m-d 23:59:59'));
                break;
        }
        if (!$s || !$e || $e < $s) {
            $s = $today;
            $e = strtotime(date('Y-m-d 23:59:59'));
        }
        $span = ($compare === 'prevweek') ? 7 * $day : $day;
        if ($compare === 'none') {
            $ps = $pe = 0;
        } else {
            $ps = $s - $span;
            $pe = $e - $span;
        }
        $group = ($e - $s <= $day + 60) ? 'hour' : 'day';
        return array($s, $e, $ps, $pe, $group);
    }
}

if (!function_exists('wm_send_json')) {
    function wm_send_json($data)
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('wm_post')) {
    function wm_post($key, $default = '')
    {
        return isset($_POST[$key]) ? $_POST[$key] : $default;
    }
}

if (!function_exists('wm_get')) {
    function wm_get($key, $default = '')
    {
        return isset($_GET[$key]) ? $_GET[$key] : $default;
    }
}
