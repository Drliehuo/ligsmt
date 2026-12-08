<?php wm_toolbar(array('time' => true, 'group' => false)); ?>
<div style="display:flex;gap:8px;margin-bottom:14px;align-items:center">
    <button type="button" class="btn btn-blue" id="btnReportExport">导出报表 CSV</button>
    <label class="check-inline"><input type="checkbox" id="reportAllSites"> 全部站点</label>
    <span class="wm-subtle" id="reportPeriod"></span>
</div>
<div id="reportBlocks"></div>
