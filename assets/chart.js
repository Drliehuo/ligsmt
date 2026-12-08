/* 轻量 Canvas 折线/面积图，无外部依赖 */
(function (global) {
    'use strict';

    function niceCeil(v) {
        if (!isFinite(v) || v <= 0) return 10;
        var exp = Math.floor(Math.log(v) / Math.LN10);
        var base = Math.pow(10, exp);
        var n = v / base;
        var mult = n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10;
        return mult * base;
    }

    function fmt(v, metric) {
        if (metric === 'bytes' || metric === 'realtime') {
            if (v >= 1073741824) return (v / 1073741824).toFixed(2) + ' GB';
            if (v >= 1048576) return (v / 1048576).toFixed(1) + ' MB';
            if (v >= 1024) return (v / 1024).toFixed(1) + ' KB';
            return Math.round(v) + ' B';
        }
        if (v >= 1000000) return (v / 1000000).toFixed(1) + 'M';
        if (v >= 10000) return (v / 1000).toFixed(1) + 'k';
        if (metric === 'rps') return v.toFixed(1);
        return String(Math.round(v * 100) / 100);
    }

    function WMChart(canvas, tip) {
        this.canvas = canvas;
        this.tip = tip;
        this.ctx = canvas.getContext('2d');
        this.labels = [];
        this.current = [];
        this.previous = [];
        this.metric = 'pv';
        this.prevName = '前一天';
        this.showPrev = true;
        this.hover = -1;
        this.pad = { l: 50, r: 16, t: 16, b: 28 };
        var self = this;
        canvas.addEventListener('mousemove', function (e) { self.onMove(e); });
        canvas.addEventListener('mouseleave', function () { self.onLeave(); });
        global.addEventListener('resize', function () { self.draw(); });
    }

    WMChart.prototype.setData = function (labels, current, previous, metric, prevName) {
        this.labels = labels || [];
        this.current = current || [];
        this.previous = previous || [];
        this.metric = metric || 'pv';
        if (prevName) this.prevName = prevName;
        this.hover = -1;
        if (this.tip) this.tip.style.display = 'none';
        this.draw();
    };

    WMChart.prototype.setCompare = function (show) {
        this.showPrev = !!show;
        this.draw();
    };

    WMChart.prototype.geometry = function () {
        var w = this.canvas.clientWidth || this.canvas.parentNode.clientWidth;
        var h = this.canvas.clientHeight || 300;
        var dpr = global.devicePixelRatio || 1;
        if (this.canvas.width !== Math.round(w * dpr) || this.canvas.height !== Math.round(h * dpr)) {
            this.canvas.width = Math.round(w * dpr);
            this.canvas.height = Math.round(h * dpr);
        }
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        this.w = w;
        this.h = h;
        var p = this.pad;
        this.plotW = Math.max(10, w - p.l - p.r);
        this.plotH = Math.max(10, h - p.t - p.b);
        var peak = 0;
        for (var i = 0; i < this.current.length; i++) peak = Math.max(peak, this.current[i] || 0);
        if (this.showPrev) {
            for (var j = 0; j < this.previous.length; j++) peak = Math.max(peak, this.previous[j] || 0);
        }
        this.max = niceCeil(peak);
        var self = this;
        this.xAt = function (i) {
            var n = Math.max(1, self.labels.length - 1);
            return self.pad.l + (self.labels.length === 1 ? self.plotW / 2 : i * self.plotW / n);
        };
        this.yAt = function (v) {
            return self.pad.t + self.plotH - (v / self.max) * self.plotH;
        };
    };

    WMChart.prototype.draw = function () {
        if (!this.ctx) return;
        this.geometry();
        var ctx = this.ctx;
        var p = this.pad;
        ctx.clearRect(0, 0, this.w, this.h);

        // 网格与纵轴刻度
        ctx.font = '11px -apple-system, "Microsoft YaHei", sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (var t = 0; t <= 4; t++) {
            var val = this.max * t / 4;
            var y = this.yAt(val);
            ctx.strokeStyle = '#ededed';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(p.l, Math.round(y) + 0.5);
            ctx.lineTo(p.l + this.plotW, Math.round(y) + 0.5);
            ctx.stroke();
            ctx.fillStyle = '#999';
            ctx.fillText(fmt(val, this.metric), p.l - 8, y);
        }

        // 横轴标签
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        var n = this.labels.length;
        var skip = Math.max(1, Math.ceil(n / 14));
        for (var i = 0; i < n; i++) {
            if (i % skip !== 0 && i !== n - 1) continue;
            ctx.fillStyle = '#999';
            ctx.fillText(this.labels[i], this.xAt(i), p.t + this.plotH + 8);
        }

        if (this.showPrev && this.previous.length) {
            this.drawSeries(this.previous, '#9ed0f7', 'rgba(158,208,247,0.16)', false);
        }
        this.drawSeries(this.current, '#1677ff', 'rgba(22,119,255,0.22)', true);

        if (this.hover >= 0 && this.hover < n) {
            var hx = this.xAt(this.hover);
            ctx.strokeStyle = '#bbb';
            ctx.setLineDash([4, 3]);
            ctx.beginPath();
            ctx.moveTo(hx, p.t);
            ctx.lineTo(hx, p.t + this.plotH);
            ctx.stroke();
            ctx.setLineDash([]);
            var hv = this.current[this.hover] || 0;
            ctx.beginPath();
            ctx.arc(hx, this.yAt(hv), 4, 0, Math.PI * 2);
            ctx.fillStyle = '#fff';
            ctx.fill();
            ctx.strokeStyle = '#1677ff';
            ctx.lineWidth = 2;
            ctx.stroke();
        }
    };

    WMChart.prototype.drawSeries = function (data, color, fillColor, dots) {
        if (!data.length) return;
        var ctx = this.ctx;
        var pts = [];
        for (var i = 0; i < data.length; i++) {
            pts.push({ x: this.xAt(i), y: this.yAt(data[i] || 0) });
        }
        var trace = function () {
            ctx.moveTo(pts[0].x, pts[0].y);
            for (var k = 1; k < pts.length; k++) {
                var a = pts[k - 1], b = pts[k], mid = (a.x + b.x) / 2;
                ctx.bezierCurveTo(mid, a.y, mid, b.y, b.x, b.y);
            }
        };
        ctx.beginPath();
        trace();
        ctx.lineTo(pts[pts.length - 1].x, this.pad.t + this.plotH);
        ctx.lineTo(pts[0].x, this.pad.t + this.plotH);
        ctx.closePath();
        var grad = ctx.createLinearGradient(0, this.pad.t, 0, this.pad.t + this.plotH);
        grad.addColorStop(0, fillColor);
        grad.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = grad;
        ctx.fill();

        ctx.beginPath();
        trace();
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        ctx.stroke();

        if (dots && pts.length <= 40) {
            for (var d = 0; d < pts.length; d++) {
                ctx.beginPath();
                ctx.arc(pts[d].x, pts[d].y, 2.5, 0, Math.PI * 2);
                ctx.fillStyle = '#fff';
                ctx.fill();
                ctx.strokeStyle = color;
                ctx.lineWidth = 1.5;
                ctx.stroke();
            }
        }
    };

    WMChart.prototype.onMove = function (e) {
        var rect = this.canvas.getBoundingClientRect();
        var x = e.clientX - rect.left;
        var y = e.clientY - rect.top;
        if (x < this.pad.l - 8 || x > this.pad.l + this.plotW + 8 || y < 0 || y > this.h) {
            this.onLeave();
            return;
        }
        var n = this.labels.length;
        if (!n) return;
        var idx = Math.round((x - this.pad.l) / (this.plotW / Math.max(1, n - 1)));
        idx = Math.max(0, Math.min(n - 1, idx));
        if (idx !== this.hover) {
            this.hover = idx;
            this.draw();
        }
        if (!this.tip) return;
        var metricName = { pv: '浏览量(PV)', uv: '访客量(UV)', ip: 'IP数', bytes: '流量', realtime: '实时流量', requests: '请求', rps: '每秒请求' }[this.metric] || this.metric;
        var label = this.labels[idx];
        var rangeText = /^\d{2}:00$/.test(label)
            ? label + ' - ' + (parseInt(label, 10) + 1) + ':59'
            : label;
        var html = '<div class="tip-title">' + rangeText + ' &nbsp;&nbsp; ' + metricName + '</div>';
        html += '<div class="tip-row"><i class="dot dot-blue"></i>今日 <b>' + fmt(this.current[idx] || 0, this.metric) + '</b></div>';
        if (this.showPrev) {
            html += '<div class="tip-row"><i class="dot dot-light"></i>' + this.prevName + ' <b>' + fmt(this.previous[idx] || 0, this.metric) + '</b></div>';
        }
        this.tip.innerHTML = html;
        this.tip.style.display = 'block';
        var tw = this.tip.offsetWidth;
        var left = Math.min(Math.max(8, this.xAt(idx) + 14), this.w - tw - 8);
        this.tip.style.left = left + 'px';
        this.tip.style.top = Math.max(6, Math.min(this.h - 90, y - 30)) + 'px';
    };

    WMChart.prototype.onLeave = function () {
        if (this.hover !== -1) {
            this.hover = -1;
            this.draw();
        }
        if (this.tip) this.tip.style.display = 'none';
    };

    global.WMChart = WMChart;
})(window);
