/* 网站监控报表 - 前端交互 */
(function () {
    'use strict';

    var WM = window.WM = {};
    var $ = function (id) { return document.getElementById(id); };
    var state = WM.state = { site: '', range: 'today', start: '', end: '', compare: 'prevday', metric: 'pv', group: 'hour' };

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function humanBytes(v) {
        v = Number(v) || 0;
        if (v >= 1073741824) return (v / 1073741824).toFixed(2) + ' GB';
        if (v >= 1048576) return (v / 1048576).toFixed(2) + ' MB';
        if (v >= 1024) return (v / 1024).toFixed(2) + ' KB';
        return Math.round(v) + ' B';
    }
    function fmtTime(ts) {
        if (!ts) return '-';
        var d = new Date(ts * 1000);
        function p(n) { return n < 10 ? '0' + n : '' + n; }
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }
    function ymd(d) {
        function p(n) { return n < 10 ? '0' + n : '' + n; }
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    }
    function qs(obj) {
        var parts = [];
        for (var k in obj) {
            if (obj[k] !== '' && obj[k] !== undefined && obj[k] !== null) parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(obj[k]));
        }
        return parts.join('&');
    }
    function storeState() {
        try { localStorage.setItem('wm_state', JSON.stringify(state)); } catch (e) { /* ignore */ }
    }
    function restoreState() {
        try {
            var saved = JSON.parse(localStorage.getItem('wm_state') || '{}');
            for (var k in saved) if (state.hasOwnProperty(k)) state[k] = saved[k];
        } catch (e) { /* ignore */ }
    }
    function api(params) {
        return fetch('api.php?' + qs(params), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    function postApi(params, data) {
        var body = qs(data || {});
        return fetch('api.php?' + qs(params), {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=utf-8' },
            body: body
        }).then(function (r) { return r.json(); });
    }
    function p(extra) {
        var out = { site: state.site, range: state.range, start: state.start, end: state.end,
            compare: state.compare, metric: state.metric, group: state.group };
        for (var k in extra) out[k] = extra[k];
        return out;
    }
    function fail(err, box) {
        console.error(err);
        if (box) box.innerHTML = '<tr><td colspan="20" class="wm-empty">加载失败：' + esc(err && err.message ? err.message : err) + '</td></tr>';
    }
    function bar(value, total) {
        var pct = total > 0 ? Math.min(100, value / total * 100) : 0;
        return '<div class="wm-bar"><i style="width:' + pct.toFixed(1) + '%"></i></div>';
    }
    function statusBadge(code) {
        var c = Number(code);
        var cls = c >= 500 ? 'badge-red' : c >= 400 ? 'badge-red' : c >= 300 ? 'badge-blue' : 'badge-green';
        return '<span class="badge ' + cls + '">' + esc(code) + '</span>';
    }
    function emptyRow(cols, text) {
        return '<tr><td colspan="' + cols + '" class="wm-empty">' + esc(text || '暂无数据') + '</td></tr>';
    }
    function importResultText(res) {
        var lines = [res.message || '采集完成'];
        if (res.result) {
            Object.keys(res.result).forEach(function (name) {
                var r = res.result[name];
                lines.push(name + '：access=' + r.access + '，error=' + r.error + '，跳过=' + r.skipped + (r.message ? '；' + r.message : ''));
            });
        }
        return lines.join('\n');
    }
    function download(type, extra) {
        var params = p(extra);
        params.r = 'export';
        params.type = type;
        window.location.href = 'api.php?' + qs(params);
    }

    /* ---------- 工具栏 ---------- */
    function applyRange() {
        var now = new Date();
        var s, e;
        if (state.range === 'yesterday') {
            s = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
            e = s;
        } else if (state.range === '7d') {
            s = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6);
            e = now;
        } else if (state.range === '30d') {
            s = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 29);
            e = now;
        } else if (state.range === 'custom') {
            state.start = $('dateStart') ? $('dateStart').value : ymd(now);
            state.end = $('dateEnd') ? $('dateEnd').value : ymd(now);
            return;
        } else {
            state.range = 'today';
            s = e = now;
        }
        state.start = ymd(s);
        state.end = ymd(e);
    }
    function syncToolbar() {
        var sel = $('siteSelect');
        if (sel) {
            var found = false;
            for (var i = 0; i < sel.options.length; i++) if (sel.options[i].value === state.site) found = true;
            if (!found && sel.options.length) state.site = sel.options[0].value;
            sel.value = state.site;
        }
        applyRange();
        var rg = $('rangeGroup');
        if (rg) {
            Array.prototype.forEach.call(rg.querySelectorAll('button'), function (b) {
                b.classList.toggle('active', b.getAttribute('data-range') === state.range);
            });
        }
        if ($('dateMode')) $('dateMode').value = state.range;
        if ($('dateStart')) $('dateStart').value = state.start;
        if ($('dateEnd')) $('dateEnd').value = state.end;
        var gg = $('groupGroup');
        if (gg) {
            Array.prototype.forEach.call(gg.querySelectorAll('button'), function (b) {
                b.classList.toggle('active', b.getAttribute('data-group') === state.group);
            });
        }
        storeState();
    }
    function setupToolbar(onChange) {
        restoreState();
        syncToolbar();
        var sel = $('siteSelect');
        if (sel) sel.addEventListener('change', function () { state.site = sel.value; storeState(); onChange(); });
        var rg = $('rangeGroup');
        if (rg) {
            Array.prototype.forEach.call(rg.querySelectorAll('button'), function (b) {
                b.addEventListener('click', function () {
                    state.range = b.getAttribute('data-range');
                    syncToolbar(); onChange();
                });
            });
        }
        if ($('dateMode')) $('dateMode').addEventListener('change', function () {
            state.range = $('dateMode').value; syncToolbar(); onChange();
        });
        ['dateStart', 'dateEnd'].forEach(function (id) {
            if ($(id)) $(id).addEventListener('change', function () { state.range = 'custom'; syncToolbar(); onChange(); });
        });
        var gg = $('groupGroup');
        if (gg) {
            Array.prototype.forEach.call(gg.querySelectorAll('button'), function (b) {
                b.addEventListener('click', function () { state.group = b.getAttribute('data-group'); syncToolbar(); onChange(); });
            });
        }
        if ($('btnRefresh')) $('btnRefresh').addEventListener('click', onChange);
    }

    /* ---------- 概览 ---------- */
    function kpiCard(label, value, sub, tip) {
        return '<div class="kpi"><div class="kpi-label">' + esc(label) +
            '<span class="help-dot" title="' + esc(tip) + '">?</span></div>' +
            '<div class="kpi-value">' + value + '</div><div class="kpi-sub">' + esc(sub) + '</div></div>';
    }
    function initOverview() {
        var chart = new WMChart($('trendChart'), $('chartTip'));
        function load() {
            api(p({ r: 'overview' })).then(function (d) {
                if (d.error) throw new Error(d.message || d.error);
                var c = d.current, v = d.previous;
                var num = function (x) { return (Number(x) || 0).toLocaleString('en-US'); };
                $('kpiBox').innerHTML =
                    kpiCard('浏览量(PV)', num(c.pv), num(v.pv), '有效页面请求数（动态页面或 HTML）') +
                    kpiCard('访客量(UV)', num(c.uv), num(v.uv), '按 Cookie 或 IP+UA 指纹去重的访客数') +
                    kpiCard('IP数', num(c.ip), num(v.ip), '去重后的独立 IP 数量') +
                    kpiCard('流量', humanBytes(c.bytes), humanBytes(v.bytes), '响应字节数总和') +
                    kpiCard('请求', num(c.requests), num(v.requests), '全部请求数，包含静态资源') +
                    kpiCard('实时流量', humanBytes(c.traffic), '--', '最近 5 分钟的响应流量') +
                    kpiCard('每秒请求', (Number(c.rps) || 0).toFixed(2), '--', '最近 1 分钟平均每秒请求数');
                chart.setData(d.series.labels, d.series.values, d.prevSeries.values, d.metric,
                    d.compare === 'prevweek' ? '上同期' : '前一天');
                chart.setCompare(state.compare !== 'none');
            }).catch(function (e) { $('kpiBox').innerHTML = '<div class="wm-empty">加载失败：' + esc(e.message || e) + '</div>'; });
        }
        setupToolbar(load);
        Array.prototype.forEach.call(document.querySelectorAll('input[name=metric]'), function (input) {
            input.addEventListener('change', function () { if (input.checked) { state.metric = input.value; storeState(); load(); } });
        });
        function updateCompare() {
            if ($('chkPrevWeek').checked) { $('chkPrevDay').checked = false; state.compare = 'prevweek'; }
            else if ($('chkPrevDay').checked) state.compare = 'prevday';
            else state.compare = 'none';
            storeState(); load();
        }
        $('chkPrevDay').addEventListener('change', updateCompare);
        $('chkPrevWeek').addEventListener('change', updateCompare);
        if (state.compare === 'prevweek') { $('chkPrevWeek').checked = true; $('chkPrevDay').checked = false; }
        if (state.compare === 'none') { $('chkPrevWeek').checked = false; $('chkPrevDay').checked = false; }
        Array.prototype.forEach.call(document.querySelectorAll('input[name=metric]'), function (input) {
            input.checked = input.value === state.metric;
        });
        load();
    }

    /* ---------- 蜘蛛/客户端/IP/URI ---------- */
    function renderBreakdown(rows, tbody, summary, cols) {
        var total = 0;
        rows.forEach(function (r) { total += r.count; });
        if (summary) summary.textContent = '共 ' + total.toLocaleString('en-US') + ' 条记录，' + rows.length + ' 个分类';
        if (!rows.length) { tbody.innerHTML = emptyRow(cols); return; }
        tbody.innerHTML = rows.map(function (r) {
            var pct = total ? (r.count / total * 100) : 0;
            return '<tr><td>' + esc(r.name) + '</td><td class="num">' + r.count.toLocaleString('en-US') + '</td>' +
                '<td>' + bar(r.count, total) + '<span class="wm-subtle" style="font-size:11px">' + pct.toFixed(1) + '%</span></td>' +
                '<td class="num">' + (r.ip_count || 0).toLocaleString('en-US') + '</td>' +
                '<td class="num">' + esc(humanBytes(r.bytes)) + '</td>' +
                '<td class="num">' + (r.error ? '<span style="color:#cf1322">' + r.error + '</span>' : '0') + '</td>' +
                '<td>' + esc(fmtTime(r.last)) + '</td></tr>';
        }).join('');
    }
    function initSpiders() {
        function load() {
            api(p({ r: 'table', type: 'spider' })).then(function (d) {
                renderBreakdown(d.rows, $('spiderRows'), $('spiderSummary'), 7);
            }).catch(function (e) { fail(e, $('spiderRows')); });
        }
        setupToolbar(load); load();
    }
    function initClients() {
        function load() {
            Promise.all(['browser', 'os', 'device'].map(function (type) {
                return api(p({ r: 'table', type: type }));
            })).then(function (list) {
                var total = list[0].count;
                $('clientStats').innerHTML =
                    '<div class="wm-stat-box"><div class="t">请求总数</div><div class="v">' + total.toLocaleString('en-US') + '</div></div>' +
                    '<div class="wm-stat-box"><div class="t">浏览器类型</div><div class="v">' + list[0].rows.length + '</div></div>' +
                    '<div class="wm-stat-box"><div class="t">操作系统</div><div class="v">' + list[1].rows.length + '</div></div>' +
                    '<div class="wm-stat-box"><div class="t">移动端占比</div><div class="v">' + (function () {
                        var mob = 0, all = 0;
                        list[2].rows.forEach(function (r) { all += r.count; if (r.name === '移动端') mob += r.count; });
                        return all ? (mob / all * 100).toFixed(1) + '%' : '0%';
                    })() + '</div></div>';
                [['browser', 'browserRows'], ['os', 'osRows'], ['device', 'deviceRows']].forEach(function (pair, i) {
                    var rows = list[i].rows;
                    var max = rows.length ? rows[0].count : 0;
                    $(pair[1]).innerHTML = rows.length ? rows.map(function (r) {
                        return '<tr><td>' + esc(r.name) + '</td><td class="num">' + r.count.toLocaleString('en-US') +
                            '</td><td>' + bar(r.count, max) + '</td></tr>';
                    }).join('') : emptyRow(3);
                });
            }).catch(function (e) { console.error(e); });
        }
        setupToolbar(load); load();
    }
    function initSimpleTable(type, rowsId, summaryId, filterId, searchId, cols) {
        var cache = [];
        function render() {
            var kw = filterId ? $(filterId).value.trim().toLowerCase() : '';
            var rows = kw ? cache.filter(function (r) { return String(r.name).toLowerCase().indexOf(kw) !== -1; }) : cache;
            renderBreakdown(rows, $(rowsId), $(summaryId), cols);
        }
        function load() {
            api(p({ r: 'table', type: type })).then(function (d) { cache = d.rows; render(); })
                .catch(function (e) { fail(e, $(rowsId)); });
        }
        setupToolbar(load);
        if (searchId) $(searchId).addEventListener('click', render);
        if (filterId) $(filterId).addEventListener('keydown', function (e) { if (e.key === 'Enter') render(); });
        load();
    }

    /* ---------- 分页日志 ---------- */
    function renderPager(box, total, page, size, onChange) {
        var pages = Math.max(1, Math.ceil(total / size));
        var html = '<span class="info">共 ' + total.toLocaleString('en-US') + ' 条 / ' + pages + ' 页</span>';
        html += '<button type="button" class="btn btn-sm" data-p="1"' + (page === 1 ? ' disabled' : '') + '>首页</button>';
        html += '<button type="button" class="btn btn-sm" data-p="' + (page - 1) + '"' + (page === 1 ? ' disabled' : '') + '>上一页</button>';
        var from = Math.max(1, page - 2), to = Math.min(pages, from + 4);
        for (var i = from; i <= to; i++) {
            html += '<button type="button" class="btn btn-sm' + (i === page ? ' current' : '') + '" data-p="' + i + '">' + i + '</button>';
        }
        html += '<button type="button" class="btn btn-sm" data-p="' + (page + 1) + '"' + (page === pages ? ' disabled' : '') + '>下一页</button>';
        html += '<button type="button" class="btn btn-sm" data-p="' + pages + '"' + (page === pages ? ' disabled' : '') + '>末页</button>';
        box.innerHTML = html;
        Array.prototype.forEach.call(box.querySelectorAll('button[data-p]'), function (b) {
            b.addEventListener('click', function () {
                var n = parseInt(b.getAttribute('data-p'), 10);
                if (n >= 1 && n <= pages) { state.page = n; onChange(); }
            });
        });
    }
    function initLogs() {
        function load() {
            var params = p({ r: 'logs', page: state.page || 1, ip: $('logIp').value.trim(), uri: $('logUri').value.trim(),
                status: $('logStatus').value, keyword: $('logKeyword').value.trim() });
            api(params).then(function (d) {
                if (!d.rows.length) $('logRows').innerHTML = emptyRow(8);
                else $('logRows').innerHTML = d.rows.map(function (r) {
                    return '<tr><td>' + esc(r.time) + '</td><td>' + esc(r.ip) + '</td><td>' + esc(r.method) +
                        '</td><td style="max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(r.uri) + '">' + esc(r.uri) +
                        '</td><td>' + statusBadge(r.status) + '</td><td class="num">' + esc(r.bytes) + '</td><td title="' + esc(r.ua) + '">' + esc(r.browser) +
                        ' / ' + esc(r.os) + (r.bot ? ' <span class="badge badge-gray">' + esc(r.bot) + '</span>' : '') +
                        '</td><td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(r.referer) + '">' + esc(r.referer) + '</td></tr>';
                }).join('');
                renderPager($('logPager'), d.total, d.page, d.size, load);
            }).catch(function (e) { fail(e, $('logRows')); });
        }
        setupToolbar(function () { state.page = 1; load(); });
        $('btnLogSearch').addEventListener('click', function () { state.page = 1; load(); });
        $('btnLogExport').addEventListener('click', function () { download('logs'); });
        load();
    }
    function initErrors() {
        function load() {
            var params = p({ r: 'errors', page: state.page || 1, level: $('errLevel').value,
                ip: $('errIp').value.trim(), keyword: $('errKeyword').value.trim() });
            api(params).then(function (d) {
                if (!d.rows.length) $('errRows').innerHTML = emptyRow(5);
                else $('errRows').innerHTML = d.rows.map(function (r) {
                    return '<tr><td>' + esc(r.time) + '</td><td><span class="badge badge-red">' + esc(r.level) +
                        '</span></td><td>' + esc(r.ip) + '</td><td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(r.uri) + '">' + esc(r.uri) +
                        '</td><td style="max-width:520px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(r.message) + '">' + esc(r.message) + '</td></tr>';
                }).join('');
                renderPager($('errPager'), d.total, d.page, d.size, load);
            }).catch(function (e) { fail(e, $('errRows')); });
        }
        setupToolbar(function () { state.page = 1; load(); });
        $('btnErrSearch').addEventListener('click', function () { state.page = 1; load(); });
        $('btnErrExport').addEventListener('click', function () { download('errors'); });
        load();
    }

    /* ---------- 站点管理 ---------- */
    function initSites() {
        function load() {
            api(p({ r: 'sites' })).then(function (d) {
                if (!d.rows.length) { $('siteRows').innerHTML = emptyRow(9); return; }
                $('siteRows').innerHTML = d.rows.map(function (s) {
                    return '<tr><td><b>' + esc(s.name) + '</b></td><td class="wm-subtle">' + esc(s.access_log) +
                        '</td><td class="wm-subtle">' + esc(s.error_log) + '</td><td>' +
                        (s.enabled ? '<span class="badge badge-green">启用</span>' : '<span class="badge badge-gray">停用</span>') +
                        '</td><td class="num">' + s.pv.toLocaleString('en-US') + '</td><td class="num">' + s.ip.toLocaleString('en-US') +
                        '</td><td class="num">' + esc(humanBytes(s.bytes)) + '</td><td>' + esc(s.last_import) +
                        '</td><td class="center"><button class="btn btn-sm btn-import-one" data-id="' + esc(s.id) + '">采集</button> ' +
                        '<button class="btn btn-sm btn-reset-one" data-id="' + esc(s.id) + '" title="清空断点，从日志头重新采集">重置</button> ' +
                        '<button class="btn btn-sm btn-rebuild-one" data-id="' + esc(s.id) + '" title="删除已有统计并从日志头重建">重建</button> ' +
                        '<button class="btn btn-sm btn-edit" data-id="' + esc(s.id) + '">编辑</button> ' +
                        '<button class="btn btn-sm btn-del" data-id="' + esc(s.id) + '">删除</button></td></tr>';
                }).join('');
                Array.prototype.forEach.call(document.querySelectorAll('.btn-edit'), function (b) {
                    b.addEventListener('click', function () {
                        var s = d.rows.filter(function (x) { return x.id === b.getAttribute('data-id'); })[0];
                        $('siteId').value = s.id; $('siteForm').elements['name'].value = s.name;
                        $('siteForm').elements['access_log'].value = s.access_log; $('siteForm').elements['error_log'].value = s.error_log;
                        $('siteEnabled').checked = s.enabled;
                        $('siteModalTitle').textContent = '编辑站点';
                        $('siteModal').classList.add('show');
                    });
                });
                Array.prototype.forEach.call(document.querySelectorAll('.btn-import-one'), function (b) {
                    b.addEventListener('click', function () {
                        var id = b.getAttribute('data-id');
                        b.disabled = true; b.textContent = '采集中';
                        postApi({ r: 'import' }, { site: id }).then(function (res) {
                            b.disabled = false; b.textContent = '采集';
                            alert(importResultText(res)); load();
                        }).catch(function () { b.disabled = false; b.textContent = '采集'; });
                    });
                });
                Array.prototype.forEach.call(document.querySelectorAll('.btn-reset-one'), function (b) {
                    b.addEventListener('click', function () {
                        var id = b.getAttribute('data-id');
                        if (!confirm('重置后将从日志文件头重新采集，可能重复统计已有数据。确认继续？')) return;
                        postApi({ r: 'reset_offset' }, { id: id }).then(function (res) {
                            alert(res.message);
                            if (res.ok) {
                                b.disabled = true; b.textContent = '重采中';
                                postApi({ r: 'import' }, { site: id }).then(function (r2) {
                                    b.disabled = false; b.textContent = '重置';
                                    alert(importResultText(r2)); load();
                                });
                            }
                        });
                    });
                });
                Array.prototype.forEach.call(document.querySelectorAll('.btn-rebuild-one'), function (b) {
                    b.addEventListener('click', function () {
                        var id = b.getAttribute('data-id');
                        if (!confirm('将删除该站点已有的全部统计数据，并从日志文件头重新采集。确认继续？')) return;
                        b.disabled = true; b.textContent = '重建中';
                        postApi({ r: 'rebuild' }, { id: id }).then(function (res) {
                            b.disabled = false; b.textContent = '重建';
                            alert(importResultText(res)); load();
                        }).catch(function () { b.disabled = false; b.textContent = '重建'; });
                    });
                });
                Array.prototype.forEach.call(document.querySelectorAll('.btn-del'), function (b) {
                    b.addEventListener('click', function () {
                        if (!confirm('确认删除该站点？历史统计文件不会被删除。')) return;
                        postApi({ r: 'site_delete' }, { id: b.getAttribute('data-id') }).then(function (res) {
                            alert(res.message); if (res.ok) load();
                        });
                    });
                });
            }).catch(function (e) { fail(e, $('siteRows')); });
        }
        setupToolbar(load);
        $('btnAddSite').addEventListener('click', function () {
            $('siteForm').reset(); $('siteId').value = ''; $('siteEnabled').checked = true;
            $('siteModalTitle').textContent = '添加站点';
            $('siteModal').classList.add('show');
        });
        $('siteCancel').addEventListener('click', function () { $('siteModal').classList.remove('show'); });
        $('siteModal').addEventListener('click', function (e) { if (e.target === $('siteModal')) $('siteModal').classList.remove('show'); });
        $('siteForm').addEventListener('submit', function (e) {
            e.preventDefault();
            var form = $('siteForm');
            postApi({ r: 'site_save' }, {
                id: $('siteId').value, name: form.elements['name'].value, access_log: form.elements['access_log'].value,
                error_log: form.elements['error_log'].value, enabled: $('siteEnabled').checked ? '1' : '0'
            }).then(function (res) {
                alert(res.message);
                if (res.ok) { $('siteModal').classList.remove('show'); load(); }
            });
        });
        $('btnImport').addEventListener('click', function () {
            var btn = $('btnImport'); btn.disabled = true; btn.textContent = '采集中...';
            postApi({ r: 'import' }, {}).then(function (res) {
                btn.disabled = false; btn.textContent = '采集全部站点';
                alert(importResultText(res)); load();
            }).catch(function () { btn.disabled = false; btn.textContent = '采集全部站点'; });
        });
        $('btnDiag').addEventListener('click', function () {
            var box = $('diagBox');
            box.style.display = 'block';
            box.textContent = '诊断中...';
            api({ r: 'diagnose' }).then(function (d) {
                var lines = [];
                d.rows.forEach(function (item) {
                    lines.push('【' + item.site + '】(id=' + item.id + ')' + (item.enabled ? ' 启用' : ' 停用') +
                        '  数据文件=' + item.data_files + '  已采集位置=' + item.offset + '  最后日志时间=' + item.last_ts);
                    lines.push('  数据目录: ' + item.data_dir + '  可写=' + (item.data_writable ? '是' : '否'));
                    ['access_log', 'error_log'].forEach(function (k) {
                        var info = item[k];
                        lines.push('  ' + k + ': ' + (info.path || '未配置'));
                        if (info.path) {
                            lines.push('    存在=' + (info.exists ? '是' : '否') +
                                '  可读=' + (info.readable ? '是' : '否') +
                                '  大小=' + info.size + ' 字节  首行可解析=' + (info.parsed ? '是' : '否'));
                            if (info.sample) lines.push('    首行: ' + info.sample);
                        }
                    });
                });
                lines.push('', '若「可读=否」：SSH 执行 chown www:www /www/wwwlogs/*.log');
                lines.push('若「首行可解析=否」：检查 Nginx log_format 是否为 wwwlogs 或 combined。');
                box.textContent = lines.join('\n');
            }).catch(function (e) { box.textContent = '诊断失败：' + (e.message || e); });
        });
        load();
    }

    /* ---------- 统计报告 ---------- */
    function initReport() {
        function load() {
            var selected = $('reportAllSites').checked ? 'all' : state.site;
            api(p({ r: 'report', site: selected })).then(function (d) {
                $('reportPeriod').textContent = '统计周期：' + d.start + ' 至 ' + d.end +
                    (d.all ? '（全部站点）' : '');
                $('reportBlocks').innerHTML = d.rows.map(function (site) {
                    var total = { pv: 0, uv: 0, ip: 0, bytes: 0, requests: 0 };
                    site.days.forEach(function (day) {
                        Object.keys(total).forEach(function (k) { total[k] += Number(day[k]) || 0; });
                    });
                    var rows = site.days.map(function (day) {
                        return '<tr><td>' + esc(day.date) + '</td><td class="num">' + day.pv.toLocaleString('en-US') +
                            '</td><td class="num">' + day.uv.toLocaleString('en-US') + '</td><td class="num">' + day.ip.toLocaleString('en-US') +
                            '</td><td class="num">' + esc(humanBytes(day.bytes)) + '</td><td class="num">' + day.requests.toLocaleString('en-US') + '</td></tr>';
                    }).join('');
                    return '<div style="margin-bottom:18px"><div class="wm-page-title">' + esc(site.site) + '</div>' +
                        '<div class="wm-stat-grid">' +
                        '<div class="wm-stat-box"><div class="t">浏览量(PV)</div><div class="v">' + total.pv.toLocaleString('en-US') + '</div></div>' +
                        '<div class="wm-stat-box"><div class="t">访客量(UV)</div><div class="v">' + total.uv.toLocaleString('en-US') + '</div></div>' +
                        '<div class="wm-stat-box"><div class="t">IP数</div><div class="v">' + total.ip.toLocaleString('en-US') + '</div></div>' +
                        '<div class="wm-stat-box"><div class="t">总流量</div><div class="v">' + esc(humanBytes(total.bytes)) + '</div></div>' +
                        '<div class="wm-stat-box"><div class="t">请求数</div><div class="v">' + total.requests.toLocaleString('en-US') + '</div></div></div>' +
                        '<div class="wm-card wm-table-overflow"><table class="wm-table"><thead><tr><th>日期</th><th class="num">浏览量(PV)</th>' +
                        '<th class="num">访客量(UV)</th><th class="num">IP数</th><th class="num">流量</th><th class="num">请求数</th></tr></thead><tbody>' +
                        (rows || emptyRow(6)) + '</tbody></table></div></div>';
                }).join('');
            }).catch(function (e) { $('reportBlocks').innerHTML = '<div class="wm-empty">加载失败：' + esc(e.message || e) + '</div>'; });
        }
        setupToolbar(load);
        $('reportAllSites').addEventListener('change', load);
        $('btnReportExport').addEventListener('click', function () {
            download('report', { site: $('reportAllSites').checked ? 'all' : state.site });
        });
        load();
    }

    /* ---------- 全局设置 ---------- */
    function initSettings() {
        api({ r: 'settings' }).then(function (d) {
            var s = d.settings;
            $('setSiteName').value = s.site_name || '';
            $('setTimezone').value = s.timezone || 'Asia/Shanghai';
            $('setRetention').value = s.retention;
            $('setPageSize').value = s.page_size;
            $('setUvCookie').value = s.uv_cookie || '';
            $('setTrustXff').value = String(s.trust_xff || '1');
            $('setExcludeIps').value = s.exclude_ips || '';
            $('setExcludeExts').value = s.exclude_exts || '';
            $('pwdHint').textContent = s.password_set ? '已设置密码，留空表示不修改；如需取消密码请手动编辑 data/settings.json' : '未设置密码，任何人可访问本报表';
            $('dataStatus').textContent = '已存储 ' + d.data.files + ' 个日数据文件，占用 ' + humanBytes(d.data.size) + '。数据目录：data/';
        });
        $('settingsForm').addEventListener('submit', function (e) {
            e.preventDefault();
            var form = $('settingsForm');
            var data = {};
            Array.prototype.forEach.call(form.elements, function (el) { if (el.name) data[el.name] = el.value; });
            postApi({ r: 'settings', save: 1 }, data).then(function (res) { alert(res.message); location.reload(); });
        });
        $('btnCleanup').addEventListener('click', function () {
            if (!confirm('确认删除超过保留天数的数据文件？此操作不可恢复。')) return;
            api({ r: 'cleanup' }).then(function (res) { alert(res.message); location.reload(); });
        });
    }

    /* ---------- 路由 ---------- */
    var page = document.body.getAttribute('data-page');
    var routes = {
        overview: initOverview, sites: initSites, spiders: initSpiders, clients: initClients,
        ips: function () { initSimpleTable('ip', 'ipRows', 'ipSummary', 'ipFilter', 'btnIpSearch', 6); },
        uris: function () {
            initSimpleTable('uri', 'uriRows', 'uriSummary', 'uriFilter', 'btnUriSearch', 7);
            $('btnUriExport').addEventListener('click', function () { download('logs'); });
        },
        errors: initErrors, logs: initLogs, report: initReport, settings: initSettings
    };
    if (routes[page]) routes[page]();
})();
