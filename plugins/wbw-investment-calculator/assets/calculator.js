/* WBW Property Investment Calculator – live results, charts, yearly table and print report. */
(function () {
	'use strict';
	var G = window.WBWIC;
	if (!G) { return; }
	var M = G.money, T = G.i18n;

	function group(intStr) {
		var sep = M.sep === '.' ? '.' : (M.sep || ',');
		if (M.grp === 'indian' && intStr.length > 3) {
			var last = intStr.slice(-3), rest = intStr.slice(0, -3);
			return rest.replace(/\B(?=(\d{2})+(?!\d))/g, sep) + sep + last;
		}
		return intStr.replace(/\B(?=(\d{3})+(?!\d))/g, sep);
	}
	function num(n) { var neg = n < 0; n = Math.round(Math.abs(n)); return (neg ? '-' : '') + group(String(n)); }
	function cur(s) { return M.pos === 'after' ? s + ' ' + M.cur : M.cur + ' ' + s; }
	function money(n) { var neg = n < -0.5; var s = cur(num(Math.abs(n))); return neg ? '−' + s : s; }
	function short(n) {
		var a = Math.abs(n), s = n < 0 ? '−' : '', r = function (x) { return (Math.round(x * 10) / 10).toString(); };
		if (M.grp === 'indian') {
			if (a >= 1e7) { return s + r(a / 1e7) + ' Cr'; }
			if (a >= 1e5) { return s + r(a / 1e5) + ' L'; }
		} else {
			if (a >= 1e9) { return s + r(a / 1e9) + 'B'; }
			if (a >= 1e6) { return s + r(a / 1e6) + 'M'; }
		}
		if (a >= 1e3) { return s + r(a / 1e3) + 'k'; }
		return s + Math.round(a);
	}
	function pct(x, d) { return isFinite(x) ? (Math.round(x * Math.pow(10, d === undefined ? 1 : d) * 100) / Math.pow(10, d === undefined ? 1 : d)).toString() + '%' : '—'; }
	function parse(v) {
		var s = String(v == null ? '' : v).trim();
		if (M.sep === '.') { s = s.replace(/\./g, '').replace(',', '.'); } else { s = s.split(M.sep || ',').join(''); }
		s = s.replace(/[^0-9.\-]/g, '');
		var n = parseFloat(s);
		return isFinite(n) ? n : 0;
	}
	function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

	/** The whole projection: year-1 figures and one row per year (up to 30). */
	function model(v) {
		var P = Math.max(0, v.price), loanOn = v.loan, d = loanOn ? Math.min(100, Math.max(0, v.down)) : 100;
		var downAmt = P * d / 100, closing = P * Math.max(0, v.closing) / 100, cashIn = downAmt + closing;
		var L = Math.max(0, P - downAmt), n = Math.max(1, Math.round(v.years)) * 12, r = Math.max(0, v.rate) / 1200;
		var emi = L <= 0 ? 0 : (r === 0 ? L / n : L * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1));
		var vac = Math.min(100, Math.max(0, v.vacancy)) / 100, mt = Math.max(0, v.maint) / 100, mg = Math.max(0, v.mgmt) / 100;
		var a = v.appr / 100, g = v.rentg / 100, hold = Math.max(1, Math.min(30, Math.round(v.hold)));
		var bal = L, cum = 0, rows = [], payback = null, month = 0;
		for (var y = 1; y <= 30; y++) {
			var rentY = v.rent * 12 * Math.pow(1 + g, y - 1);
			var vacY = rentY * vac, coll = rentY - vacY;
			var opexY = Math.max(0, v.opex) * Math.pow(1 + g, y - 1), maintY = rentY * mt, mgmtY = coll * mg;
			var noi = coll - opexY - maintY - mgmtY, debt = 0;
			for (var m = 0; m < 12 && bal > 0.005 && month < n; m++, month++) {
				var ip = bal * r, pp = Math.min(bal, emi - ip);
				bal -= pp; debt += pp + ip;
			}
			var cf = noi - debt, before = cum;
			cum += cf;
			if (payback === null && cashIn > 0 && cum >= cashIn && cf > 0) { payback = y - 1 + (cashIn - before) / cf; }
			var val = P * Math.pow(1 + a, y);
			rows.push({ y: y, rent: rentY, vac: vacY, opex: opexY, maint: maintY, mgmt: mgmtY, exp: opexY + maintY + mgmtY, noi: noi, debt: debt, cf: cf, cum: cum, val: val, bal: Math.max(0, bal), eq: val - Math.max(0, bal) });
		}
		var y1 = rows[0], h = rows[hold - 1];
		var end = h.cum + h.eq; // cash received + what you would own after the loan, if sold at that value
		return {
			P: P, cashIn: cashIn, emi: emi, L: L, hold: hold, rows: rows, y1: y1, h: h, payback: payback,
			gy: P > 0 ? y1.rent / P : NaN, ny: P > 0 ? y1.noi / P : NaN,
			coc: cashIn > 0 ? y1.cf / cashIn : NaN,
			beo: y1.rent > 0 ? (y1.opex + y1.maint + y1.debt) / (y1.rent * (1 - mg)) : NaN,
			roi: cashIn > 0 ? (end - cashIn) / cashIn : NaN,
			irr: cashIn > 0 && end > 0 ? Math.pow(end / cashIn, 1 / hold) - 1 : NaN
		};
	}

	function svgChart(res) {
		var rows = res.rows.slice(0, res.hold), W = 640, H = 230, pl = 54, pr = 10, pt = 10, pb = 26;
		var pts = [{ y: 0, val: res.P, eq: res.P - res.L, cum: 0 }].concat(rows);
		var max = 0, min = 0;
		pts.forEach(function (p) { max = Math.max(max, p.val, p.eq, p.cum); min = Math.min(min, p.eq, p.cum); });
		if (max <= min) { max = min + 1; }
		var X = function (i) { return pl + (W - pl - pr) * i / Math.max(1, pts.length - 1); };
		var Y = function (v) { return pt + (H - pt - pb) * (1 - (v - min) / (max - min)); };
		var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(T.chartAria) + '" preserveAspectRatio="none">';
		for (var i = 0; i <= 4; i++) {
			var v = min + (max - min) * i / 4, yy = Y(v);
			s += '<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + yy.toFixed(1) + '" y2="' + yy.toFixed(1) + '" class="g"/><text x="' + (pl - 6) + '" y="' + (yy + 4).toFixed(1) + '" text-anchor="end">' + esc(short(v)) + '</text>';
		}
		if (min < 0) { s += '<line x1="' + pl + '" x2="' + (W - pr) + '" y1="' + Y(0).toFixed(1) + '" y2="' + Y(0).toFixed(1) + '" class="z"/>'; }
		var step = pts.length > 16 ? 5 : (pts.length > 11 ? 2 : 1);
		pts.forEach(function (p, i) { if (i % step === 0 || i === pts.length - 1) { s += '<text x="' + X(i).toFixed(1) + '" y="' + (H - 6) + '" text-anchor="middle">' + (i === 0 ? '0' : p.y) + '</text>'; } });
		[['val', 'k1'], ['eq', 'k2'], ['cum', 'k3']].forEach(function (k) {
			var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(p[k[0]]).toFixed(1); }).join('');
			s += '<path d="' + d + '" class="' + k[1] + '"/>';
			var last = pts[pts.length - 1];
			s += '<circle cx="' + X(pts.length - 1).toFixed(1) + '" cy="' + Y(last[k[0]]).toFixed(1) + '" r="3.5" class="' + k[1] + 'd"/>';
		});
		return s + '</svg>';
	}

	function Calc(root) {
		var self = this;
		this.root = root; this.f = {}; this.o = {};
		root.querySelectorAll('[data-k]').forEach(function (inp) {
			var k = inp.getAttribute('data-k');
			(self.f[k] = self.f[k] || []).push(inp);
			inp.addEventListener(inp.type === 'checkbox' ? 'change' : 'input', function () {
				if (inp.type !== 'text' && inp.type !== 'checkbox') { (self.f[k] || []).forEach(function (el) { if (el !== inp) { el.value = inp.value; } }); }
				self.calc();
			});
			if (inp.type === 'text') {
				inp.value = num(parse(inp.value));
				inp.addEventListener('blur', function () { inp.value = num(parse(inp.value)); });
				inp.addEventListener('focus', function () { var v = parse(inp.value); inp.value = v ? String(v) : ''; });
			}
		});
		root.querySelectorAll('[data-o]').forEach(function (el) { self.o[el.getAttribute('data-o')] = el; });
		var tb = root.querySelector('[data-table]');
		if (tb) {
			tb.addEventListener('click', function () {
				var box = root.querySelector('.wbwic-tbl'), open = box.hidden;
				box.hidden = !open;
				tb.setAttribute('aria-expanded', open ? 'true' : 'false');
				tb.textContent = open ? T.hide : T.show;
			});
		}
		var pb = root.querySelector('[data-print]');
		if (pb) { pb.addEventListener('click', function () { self.print(); }); }
		this.calc();
	}

	Calc.prototype.val = function (k) {
		var el = (this.f[k] || [])[0];
		if (!el) { return 0; }
		if (el.type === 'checkbox') { return el.checked; }
		return el.type === 'text' ? parse(el.value) : (parseFloat(el.value) || 0);
	};

	Calc.prototype.calc = function () {
		var self = this, v = {};
		['price', 'down', 'closing', 'rate', 'years', 'rent', 'vacancy', 'opex', 'maint', 'mgmt', 'appr', 'rentg', 'hold'].forEach(function (k) { v[k] = self.val(k); });
		v.loan = this.f.loan ? this.val('loan') : true;
		var lw = this.root.querySelector('[data-loan]');
		if (lw) { lw.hidden = !v.loan; }
		var R = model(v), o = this.o, y1 = R.y1;
		this.res = R;
		o.warn.hidden = v.rent > 0;
		o.warn.textContent = T.noRent;
		o.cfm.textContent = money(y1.cf / 12);
		o.cfm.className = y1.cf < 0 ? 'is-neg' : '';
		o.flag.textContent = y1.cf < 0 ? T.negative : T.positive;
		o.flag.className = 'wbwic-flag ' + (y1.cf < 0 ? 'is-neg' : 'is-pos');
		o.coc.textContent = pct(R.coc);
		o.coc.className = R.coc < 0 ? 'is-neg' : '';
		o.gy.textContent = pct(R.gy, 2);
		o.ny.textContent = pct(R.ny, 2);
		o.gross.textContent = money(y1.rent);
		o.noi.textContent = money(y1.noi);
		o.exp.textContent = money(y1.exp);
		o.emi.textContent = money(R.emi);
		o.cash.textContent = money(R.cashIn);
		o.beo.textContent = isFinite(R.beo) ? pct(Math.min(R.beo, 9.99), 0) : '—';
		o.payback.textContent = R.payback === null ? T.never : (Math.round(R.payback * 10) / 10) + ' ' + T.yrs;
		o.holdL.textContent = o.holdL.textContent.replace(/\d+/, R.hold);
		o.roiL.textContent = o.roiL.textContent.replace(/\d+/, R.hold);
		o.fv.textContent = money(R.h.val);
		o.roi.textContent = isFinite(R.roi) ? pct(R.roi, 0) + ' (' + money(R.cashIn * R.roi) + ')' : '—';
		o.irr.textContent = pct(R.irr);

		// Donut: where one year's rent goes.
		var parts = [[T.vacancy, y1.vac, '#94a3b8'], [T.opex, y1.opex, '#8b5cf6'], [T.maint, y1.maint, '#ec4899'], [T.mgmt, y1.mgmt, '#06b6d4'], [T.loanPay, y1.debt, 'var(--wbwic-2,#f59e0b)']];
		if (y1.cf > 0) { parts.push([T.cashflow, y1.cf, 'var(--a)']); }
		var tot = parts.reduce(function (s, p) { return s + p[1]; }, 0), at = 0, grad = [], leg = '';
		parts.forEach(function (p) {
			if (p[1] <= 0 || tot <= 0) { return; }
			var w = p[1] / tot * 100;
			grad.push(p[2] + ' ' + at.toFixed(2) + '% ' + (at + w).toFixed(2) + '%');
			at += w;
			leg += '<li><i style="background:' + p[2] + '"></i>' + esc(p[0]) + ' <b>' + esc(money(p[1] / 12)) + '</b><span>' + Math.round(w) + '%</span></li>';
		});
		o.donut.style.background = grad.length ? 'conic-gradient(' + grad.join(',') + ')' : '#eef2f6';
		o.legend.innerHTML = leg;
		o.chart.innerHTML = svgChart(R);

		if (o.rows) {
			o.rows.innerHTML = R.rows.slice(0, R.hold).map(function (r) {
				return '<tr><th scope="row">' + r.y + '</th><td>' + money(r.rent - r.vac) + '</td><td>' + money(r.exp) + '</td><td>' + money(r.debt) + '</td><td class="' + (r.cf < 0 ? 'is-neg' : '') + '">' + money(r.cf) + '</td><td>' + money(r.val) + '</td><td>' + money(r.bal) + '</td><td>' + money(r.eq) + '</td></tr>';
			}).join('');
		}
	};

	Calc.prototype.print = function () {
		var root = this.root, html = document.documentElement, head = root.querySelector('.wbwic-printhead');
		var name = root.getAttribute('data-name');
		if (head) { head.textContent = T.reportFor + (name ? ' – ' + name : '') + ' · ' + new Date().toLocaleDateString(html.lang || undefined, { year: 'numeric', month: 'long', day: 'numeric' }); }
		html.classList.add('wbwic-printing');
		root.classList.add('is-print');
		var done = function () { html.classList.remove('wbwic-printing'); root.classList.remove('is-print'); window.removeEventListener('afterprint', done); };
		window.addEventListener('afterprint', done);
		window.print();
	};

	function start() {
		document.querySelectorAll('[data-wbwic]').forEach(function (el) { if (!el.__wbwic) { el.__wbwic = new Calc(el); } });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.WBWIC.model = model;
})();
