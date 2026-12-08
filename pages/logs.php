<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div class="wm-filter">
    <input class="wm-input" id="logIp" placeholder="IP">
    <input class="wm-input" id="logUri" placeholder="URI">
    <select class="wm-select" id="logStatus" style="min-width:110px">
        <option value="">全部状态码</option>
        <option value="2">2xx 成功</option>
        <option value="3">3xx 跳转</option>
        <option value="4">4xx 客户端错误</option>
        <option value="5">5xx 服务端错误</option>
    </select>
    <input class="wm-input" id="logKeyword" placeholder="UA / 来源关键字">
    <button type="button" class="btn" id="btnLogSearch">查询</button>
    <button type="button" class="btn" id="btnLogExport" style="margin-left:auto">导出 CSV</button>
</div>
<div class="wm-card wm-table-overflow">
    <table class="wm-table">
        <thead><tr><th style="width:145px">时间</th><th style="width:115px">IP</th><th style="width:55px">方法</th><th>URI</th><th style="width:60px">状态</th><th style="width:80px">大小</th><th style="width:130px">客户端</th><th>来源</th></tr></thead>
        <tbody id="logRows"><tr><td colspan="8" class="wm-empty">加载中...</td></tr></tbody>
    </table>
</div>
<div id="logPager" class="wm-pager"></div>
