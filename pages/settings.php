<div class="wm-page-title">全局设置</div>
<div class="wm-card" style="padding:20px;max-width:860px">
    <form id="settingsForm" class="wm-form">
        <div class="wm-field"><label>系统名称</label><div class="wm-control"><input class="wm-input" name="site_name" id="setSiteName"></div></div>
        <div class="wm-field"><label>时区</label><div class="wm-control">
            <select class="wm-select" name="timezone" id="setTimezone">
                <option value="Asia/Shanghai">Asia/Shanghai (北京时间)</option>
                <option value="Asia/Hong_Kong">Asia/Hong_Kong (中国香港)</option>
                <option value="Asia/Taipei">Asia/Taipei (中国台北)</option>
                <option value="UTC">UTC</option>
                <option value="America/New_York">America/New_York</option>
            </select>
        </div></div>
        <div class="wm-field"><label>访问密码</label><div class="wm-control"><input class="wm-input" type="password" name="password" id="setPassword" placeholder="留空表示不修改，保持空白则无需登录"><div class="hint" id="pwdHint"></div></div></div>
        <div class="wm-field"><label>数据保留天数</label><div class="wm-control"><input class="wm-input" type="number" name="retention" id="setRetention" min="1" max="3650"><div class="hint">超过天数的日数据文件可在下方手动清理</div></div></div>
        <div class="wm-field"><label>每页显示条数</label><div class="wm-control"><input class="wm-input" type="number" name="page_size" id="setPageSize" min="5" max="200"></div></div>
        <div class="wm-field"><label>UV Cookie 名称</label><div class="wm-control"><input class="wm-input" name="uv_cookie" id="setUvCookie"><div class="hint">若 Nginx 日志记录了 Cookie（第 9 个字段），优先以此 Cookie 作为访客标识；否则使用 IP+UA 指纹</div></div></div>
        <div class="wm-field"><label>信任 XFF</label><div class="wm-control">
            <select class="wm-select" name="trust_xff" id="setTrustXff">
                <option value="1">是 - 优先使用 X-Forwarded-For 首个 IP（适用于 CDN/反代）</option>
                <option value="0">否 - 始终使用 remote_addr（直连 Nginx，防伪造）</option>
            </select>
            <div class="hint">适配 wwwlogs 日志末尾的 $http_x_forwarded_for 字段</div>
        </div></div>
        <div class="wm-field"><label>排除 IP</label><div class="wm-control"><input class="wm-input" name="exclude_ips" id="setExcludeIps" placeholder="127.0.0.1,192.168.1.*"><div class="hint">逗号分隔，支持 * 通配符；用于过滤本机与内网访问</div></div></div>
        <div class="wm-field"><label>排除扩展名</label><div class="wm-control"><input class="wm-input" name="exclude_exts" id="setExcludeExts" placeholder="js,css,png,ico"><div class="hint">逗号分隔，这些静态资源不计入统计</div></div></div>
        <div class="wm-form-actions">
            <button type="submit" class="btn btn-blue">保存设置</button>
            <button type="button" class="btn" id="btnCleanup">清理过期数据</button>
        </div>
    </form>
</div>
<div class="wm-card" style="padding:20px;max-width:860px;margin-top:16px">
    <div class="wm-page-title" style="font-size:14px">数据采集状态</div>
    <div class="wm-subtle" id="dataStatus">读取中...</div>
</div>
