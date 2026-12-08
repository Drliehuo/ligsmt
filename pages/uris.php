<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div class="wm-filter">
    <input class="wm-input" id="uriFilter" placeholder="搜索 URI">
    <button type="button" class="btn" id="btnUriSearch">查询</button>
    <span class="wm-subtle" id="uriSummary"></span>
    <button type="button" class="btn" id="btnUriExport" style="margin-left:auto">导出当前明细 CSV</button>
</div>
<div class="wm-card wm-table-overflow">
    <table class="wm-table">
        <thead><tr><th>URI</th><th class="num">请求数</th><th style="width:160px">占比</th><th class="num">独立IP</th><th class="num">流量</th><th class="num">错误</th><th>最近访问</th></tr></thead>
        <tbody id="uriRows"><tr><td colspan="7" class="wm-empty">加载中...</td></tr></tbody>
    </table>
</div>
