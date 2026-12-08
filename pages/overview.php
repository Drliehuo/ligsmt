<?php wm_toolbar(); ?>
<div class="wm-card wm-kpis" id="kpiBox">
    <div class="wm-loading">数据加载中...</div>
</div>

<div class="wm-card" style="padding:14px 16px 16px">
    <div class="wm-chart-header">
        <span class="wm-subtle">趋势指标:</span>
        <div class="radio-group" id="metricGroup">
            <?php
            $metrics = array('pv' => '浏览量(PV)', 'uv' => '访客量(UV)', 'ip' => 'IP数',
                'bytes' => '流量', 'requests' => '请求', 'realtime' => '实时流量', 'rps' => '每秒请求');
            $first = true;
            foreach ($metrics as $key => $label) {
                echo '<label class="radio-item"><input type="radio" name="metric" value="' . $key . '"' . ($first ? ' checked' : '') . '>' . $label . '</label>';
                $first = false;
            }
            ?>
        </div>
    </div>
    <div class="chart-wrap">
        <canvas id="trendChart"></canvas>
        <div class="chart-tip" id="chartTip"></div>
    </div>
    <div class="chart-footer">
        <div class="legend">
            <span class="legend-item"><i class="legend-line"></i>今日</span>
            <span class="legend-item"><i class="legend-line light"></i>前一天</span>
        </div>
        <div>
            对比:
            <label class="check-inline" style="margin-left:8px"><input type="checkbox" id="chkPrevDay" checked>前一天</label>
            <label class="check-inline" style="margin-left:12px"><input type="checkbox" id="chkPrevWeek">上同期</label>
        </div>
    </div>
    <div class="wm-note">• 趋势指标：网站数据在每个时间段内的汇总。【实时流量/每秒请求 不支持时间对比以及日期选择】，数据由定时采集任务从 Nginx 日志写入。</div>
</div>
