<?php
/**
 * 公共界面片段
 */

if (!function_exists('wm_nav_items')) {
    function wm_nav_items()
    {
        return array(
            'overview' => '概览',
            'sites' => '网站列表',
            'spiders' => '蜘蛛统计',
            'clients' => '客户端统计',
            'ips' => 'IP统计',
            'uris' => 'URI统计',
            'errors' => '错误日志',
            'logs' => '网站日志',
            'report' => '统计报告',
            'settings' => '全局设置',
        );
    }
}

if (!function_exists('wm_toolbar')) {
    /**
     * 顶部筛选工具栏
     */
    function wm_toolbar($opts = array())
    {
        $withTime = isset($opts['time']) ? $opts['time'] : true;
        $withGroup = isset($opts['group']) ? $opts['group'] : true;
        $sites = wm_sites();
        echo '<div class="wm-toolbar">';
        echo '<span class="wm-label">网站:</span>';
        echo '<select id="siteSelect" class="wm-select">';
        foreach ($sites as $site) {
            echo '<option value="' . wm_e($site['id']) . '">' . wm_e($site['name']) . '</option>';
        }
        echo '</select>';
        if ($withTime) {
            echo '<span class="wm-label" style="margin-left:6px">时间:</span>';
            echo '<div class="btn-group" id="rangeGroup">';
            $ranges = array('today' => '今日', 'yesterday' => '昨日', '7d' => '近7天', '30d' => '近30天');
            foreach ($ranges as $value => $label) {
                echo '<button type="button" class="btn' . ($value === 'today' ? ' active' : '') . '" data-range="' . $value . '">' . $label . '</button>';
            }
            echo '</div>';
            echo '<select id="dateMode" class="wm-select" style="min-width:120px">';
            echo '<option value="custom">自定义时间</option>';
            foreach ($ranges as $value => $label) {
                echo '<option value="' . $value . '">' . $label . '</option>';
            }
            echo '</select>';
            echo '<input type="date" id="dateStart" class="wm-date">';
            echo '<span class="wm-subtle">至</span>';
            echo '<input type="date" id="dateEnd" class="wm-date">';
        }
        if ($withGroup) {
            echo '<span class="wm-label" style="margin-left:6px">时段:</span>';
            echo '<div class="btn-group" id="groupGroup">';
            echo '<button type="button" class="btn active" data-group="hour">按时</button>';
            echo '<button type="button" class="btn" data-group="day">按天</button>';
            echo '</div>';
        }
        echo '<button type="button" class="btn" id="btnRefresh" style="margin-left:auto">⟳ 刷新</button>';
        echo '</div>';
    }
}
