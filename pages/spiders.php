<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div style="display:flex;gap:8px;margin-bottom:12px;align-items:center">
    <span class="wm-subtle" id="spiderSummary"></span>
</div>
<div class="wm-card wm-table-overflow">
    <table class="wm-table">
        <thead><tr><th>蜘蛛名称</th><th class="num">抓取次数</th><th style="width:180px">占比</th><th class="num">独立IP</th><th class="num">流量</th><th class="num">错误</th><th>最近抓取</th></tr></thead>
        <tbody id="spiderRows"><tr><td colspan="7" class="wm-empty">加载中...</td></tr></tbody>
    </table>
</div>
<div class="wm-note">• 蜘蛛识别基于 User-Agent 特征；可在「全局设置」中排除指定 IP。</div>
