/* WBW Mortgage and EMI Calculator – live results, chart and yearly schedule. */
(function () {
	'use strict';
	var G = window.WBWMC;
	if (!G) { return; }
	var M = G.money;

	function group(intStr) {
		var sep = M.sep === '.' ? '.' : (M.sep || ',');
		if (M.grp === 'indian' && intStr.length > 3) {
			var last = intStr.slice(-3), rest = intStr.slice(0, -3);
			return rest.replace(/\B(?=(\d{2})+(?!\d))/g, sep) + sep + last;
		}
		return intStr.replace(/\B(?=(\d{3})+(?!\d))/g, sep);
	}
	function num(n) {
		var neg = n < 0; n = Math.round(Math.abs(n));
		return (neg ? '-' : '') + group(String(n));
	}
	function money(n) { var s = num(n); return M.pos === 'after' ? s + ' ' + M.cur : M.cur + ' ' + s; }
	function parse(v) {
		var s = String(v == null ? '' : v).trim();
		if (M.sep === '.') { s = s.replace(/\./g, '').replace(',', '.'); } else { s = s.split(M.sep || ',').join(''); }
		s = s.replace(/[^0-9.\-]/g, '');
		var n = parseFloat(s);
		return isFinite(n) ? n : 0;
	}
	function words(n) {
		if (n <= 0) { return ''; }
		var r = function (x) { return (Math.round(x * 100) / 100).toString(); };
		if (M.grp === 'indian') {
			if (n >= 1e7) { return r(n / 1e7) + ' ' + G.i18n.crore; }
			if (n >= 1e5) { return r(n / 1e5) + ' ' + G.i18n.lakh; }
			return '';
		}
		return n >= 1e6 ? r(n / 1e6) + ' ' + G.i18n.million : '';
	}

	function Calc(root) {
		this.root = root;
		this.f = {};
		var self = this;
		root.querySelectorAll('[data-k]').forEach(function (inp) {
			var k = inp.getAttribute('data-k');
			(self.f[k] = self.f[k] || []).push(inp);
			inp.addEventListener('input', function () { self.changed(k, inp); });
			if (inp.type === 'text') {
				inp.addEventListener('blur', function () { inp.value = num(parse(inp.value)); });
				inp.addEventListener('focus', function () { var v = parse(inp.value); inp.value = v ? String(v) : ''; });
			}
		});
		this.o = {};
		root.querySelectorAll('[data-o]').forEach(function (el) { self.o[el.getAttribute('data-o')] = el; });
		var btn = root.querySelector('[data-sched]');
		if (btn) {
			btn.addEventListener('click', function () {
				var box = root.querySelector('.wbwmc-sched-box');
				var open = box.hidden;
				box.hidden = !open;
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
				btn.textContent = open ? G.i18n.hide : G.i18n.show;
			});
		}
		var price = this.val('price');
		this.set('downAmt', num(price * this.val('down') / 100));
		this.set('price', num(price));
		['tax', 'ins', 'fee'].forEach(function (k) { if (self.f[k]) { self.set(k, num(self.val(k))); } });
		this.calc();
	}

	Calc.prototype.val = function (k) {
		var list = this.f[k];
		if (!list || !list.length) { return 0; }
		var el = list[0];
		return el.type === 'text' ? parse(el.value) : (parseFloat(el.value) || 0);
	};
	Calc.prototype.set = function (k, v, except) {
		(this.f[k] || []).forEach(function (el) { if (el !== except) { el.value = v; } });
	};

	Calc.prototype.changed = function (k, el) {
		var v = el.type === 'text' ? parse(el.value) : parseFloat(el.value) || 0;
		if (el.type !== 'text') { this.set(k, el.value, el); }
		var price = this.val('price');
		if (k === 'price' || k === 'down') {
			this.set('downAmt', num(price * this.val('down') / 100));
		} else if (k === 'downAmt') {
			var pct = price > 0 ? Math.min(100, Math.max(0, v / price * 100)) : 0;
			this.set('down', Math.round(pct * 10) / 10);
		}
		this.calc();
	};

	Calc.prototype.calc = function () {
		var price = Math.max(0, this.val('price'));
		var downAmt = Math.min(price, Math.max(0, price * this.val('down') / 100));
		if (this.f.downAmt) { downAmt = Math.min(price, Math.max(0, parse(this.f.downAmt[0].value))); }
		var loan = Math.max(0, price - downAmt);
		var rate = Math.max(0, this.val('rate'));
		var years = Math.max(1, Math.round(this.val('years')));
		var n = years * 12, r = rate / 1200;
		var emi = loan <= 0 ? 0 : (r === 0 ? loan / n : loan * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1));
		var total = emi * n, interest = Math.max(0, total - loan);
		var extrasM = (this.val('tax') + this.val('ins')) / 12 + this.val('fee');
		var extrasT = extrasM * n;
		var o = this.o;
		var w = this.root.querySelector('[data-words="price"]');
		if (w) { w.textContent = words(price); }

		o.monthly.textContent = money(emi + extrasM);
		o.warn.hidden = !(price > 0 && loan <= 0);
		o.warn.textContent = G.i18n.tooBig;
		o.loan.textContent = money(loan);
		o.loan2.textContent = money(loan);
		o.interest.textContent = money(interest);
		o.interest2.textContent = money(interest);
		o.downAmt.textContent = money(downAmt);
		o.total.textContent = money(total + extrasT);
		o.cost.textContent = money(total + extrasT + downAmt);
		var end = new Date(); end.setMonth(end.getMonth() + n);
		o.payoff.textContent = end.toLocaleDateString(document.documentElement.lang || undefined, { year: 'numeric', month: 'short' }) + ' (' + years + ' ' + (years === 1 ? G.i18n.yr : G.i18n.yrs) + ')';
		if (o.extrasRow) { o.extrasRow.hidden = extrasT <= 0; o.extras.textContent = money(extrasT); }

		var all = loan + interest + extrasT;
		var pP = all > 0 ? loan / all * 100 : 100, pI = all > 0 ? interest / all * 100 : 0;
		o.donut.style.setProperty('--p', pP.toFixed(2));
		o.donut.style.setProperty('--pi', (pP + pI).toFixed(2));
		o.pctInt.textContent = all > 0 ? Math.round(pI) + '%' : '';
		o.donut.setAttribute('title', Math.round(pP) + '% / ' + Math.round(pI) + '%');

		if (o.rows) {
			var bal = loan, rows = '', maxY = 0, data = [];
			for (var y = 1; y <= years; y++) {
				var pY = 0, iY = 0;
				for (var m = 0; m < 12 && bal > 0.005; m++) {
					var ip = bal * r, pp = Math.min(bal, emi - ip);
					if (r === 0) { pp = Math.min(bal, emi); ip = 0; }
					bal -= pp; pY += pp; iY += ip;
				}
				data.push([y, pY, iY, Math.max(0, bal)]);
				maxY = Math.max(maxY, pY + iY);
			}
			data.forEach(function (d) {
				var wp = maxY ? d[1] / maxY * 100 : 0, wi = maxY ? d[2] / maxY * 100 : 0;
				rows += '<tr><th scope="row">' + d[0] + '</th><td>' + money(d[1]) + '</td><td>' + money(d[2]) + '</td><td>' + money(d[3]) + '</td><td class="wbwmc-bar"><span class="is-p" style="width:' + wp.toFixed(1) + '%"></span><span class="is-i" style="width:' + wi.toFixed(1) + '%"></span></td></tr>';
			});
			o.rows.innerHTML = rows;
		}
	};

	function start() {
		document.querySelectorAll('[data-wbwmc]').forEach(function (el) { if (!el.__wbwmc) { el.__wbwmc = new Calc(el); } });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
