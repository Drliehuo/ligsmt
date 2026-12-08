<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div class="wm-filter">
    <input class="wm-input" id="errKeyword" placeholder="搜索错误信息">
    <input class="wm-input" id="errIp" placeholder="客户端 IP">
    <select class="wm-select" id="errLevel" style="min-width:100px">
        <option value="">全部级别</option>
        <option value="error">error</option>
        <option value="crit">crit</option>
        <option value="alert">alert</option>
        <option value="warn">warn</option>
        <option value="notice">notice</option>
    </select>
    <button type="button" class="btn" id="btnErrSearch">查询</button>
    <button type="button" class="btn" id="btnErrExport" style="margin-left:auto">导出 CSV</button>
</div>
<div class="wm-card wm-table-overflow">
    <table class="wm-table">
        <thead><tr><th style="width:150px">时间</th><th style="width:70px">级别</th><th style="width:120px">客户端</th><th style="width:180px">请求</th><th>错误内容</th></tr></thead>
        <tbody id="errRows"><tr><td colspan="5" class="wm-empty">加载中...</td></tr></tbody>
    </table>
</div>
<div id="errPager" class="wm-pager"></div>
