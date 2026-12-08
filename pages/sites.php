<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div style="display:flex;gap:8px;margin-bottom:12px">
    <button type="button" class="btn btn-blue" id="btnAddSite">+ 添加站点</button>
    <button type="button" class="btn" id="btnImport">采集全部站点</button>
    <button type="button" class="btn" id="btnDiag">诊断日志</button>
    <span class="wm-subtle" style="align-self:center">修改日志文件路径后，请确认 Nginx 以 www 用户可读取日志。</span>
</div>
<pre id="diagBox" style="display:none;white-space:pre-wrap;word-break:break-all;background:#fafafa;border:1px solid #eee;border-radius:3px;padding:14px;margin-bottom:12px;line-height:20px"></pre>
<div class="wm-card wm-table-overflow">
    <table class="wm-table">
        <thead><tr>
            <th>站点名称</th><th>访问日志路径</th><th>错误日志路径</th><th>状态</th>
            <th class="num">PV</th><th class="num">IP</th><th class="num">流量</th><th>最近采集</th><th class="center">操作</th>
        </tr></thead>
        <tbody id="siteRows"><tr><td colspan="9" class="wm-empty">加载中...</td></tr></tbody>
    </table>
</div>

<div class="wm-modal-mask" id="siteModal">
    <div class="wm-modal">
        <h3 id="siteModalTitle">添加站点</h3>
        <form id="siteForm" class="wm-form">
            <input type="hidden" name="id" id="siteId">
            <div class="wm-field"><label>站点名称</label><div class="wm-control"><input class="wm-input" name="name" required placeholder="例如 download.bt.cn"></div></div>
            <div class="wm-field"><label>访问日志</label><div class="wm-control"><input class="wm-input" name="access_log" placeholder="/www/wwwlogs/xxx.log"><div class="hint">Nginx access_log 完整路径</div></div></div>
            <div class="wm-field"><label>错误日志</label><div class="wm-control"><input class="wm-input" name="error_log" placeholder="/www/wwwlogs/xxx.error.log"><div class="hint">Nginx error_log 完整路径，可留空</div></div></div>
            <div class="wm-field"><label>启用</label><div class="wm-control"><label class="check-inline"><input type="checkbox" name="enabled" id="siteEnabled" checked>参与定时采集</label></div></div>
            <div class="wm-modal-actions">
                <button type="button" class="btn" id="siteCancel">取消</button>
                <button type="submit" class="btn btn-blue">保存</button>
            </div>
        </form>
    </div>
</div>
