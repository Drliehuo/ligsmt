<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div class="wm-stat-grid" id="clientStats"></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px">
    <div class="wm-card">
        <table class="wm-table"><thead><tr><th>浏览器</th><th class="num">访问量</th><th style="width:100px">占比</th></tr></thead><tbody id="browserRows"></tbody></table>
    </div>
    <div class="wm-card">
        <table class="wm-table"><thead><tr><th>操作系统</th><th class="num">访问量</th><th style="width:100px">占比</th></tr></thead><tbody id="osRows"></tbody></table>
    </div>
    <div class="wm-card">
        <table class="wm-table"><thead><tr><th>设备类型</th><th class="num">访问量</th><th style="width:100px">占比</th></tr></thead><tbody id="deviceRows"></tbody></table>
    </div>
</div>
