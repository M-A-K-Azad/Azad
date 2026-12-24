/* WBW Total Car Ownership Cost Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var KM = 1.609344;

	/** Monthly payment that pays back a loan in n months; r = interest per month, 0.01 = 1%. */
	function pay(loan, r, n) { return r ? loan * r / (1 - Math.pow(1 + r, -n)) : loan / n; }

	/** Interest per month behind a known payment. */
	function rateOf(loan, payment, n) {
		var lo = 0, hi = 0.01, i, mid;
		if (payment <= loan / n) { return 0; }
		while (pay(loan, hi, n) < payment) { hi *= 2; }
		for (i = 0; i < 100; i++) { mid = (lo + hi) / 2; if (pay(loan, mid, n) < payment) { lo = mid; } else { hi = mid; } }
		return hi;
	}

	/**
	 * v = { years, distance km a year or null, buying, price, resale, loan or null, costs: { key: amount a year } }
	 * loan = { down, months, rate in % a year } or { down, months, payment a month }
	 */
	function calculate(v) {
		var r = { items: [], interest: 0, payment: 0, left: 0, running: 0 }, kept = v.years * 12;
		if (v.buying) {
			var loan = v.loan ? v.price - v.loan.down : 0;
			if (loan > 0) {
				var n = v.loan.months, m = Math.min(kept, n);
				var i = v.loan.payment ? rateOf(loan, v.loan.payment, n) : v.loan.rate / 1200;
				r.payment = pay(loan, i, n);
				/* What is still to be paid back when the car is sold. */
				r.left = m < n ? (i ? r.payment * (1 - Math.pow(1 + i, m - n)) / i : loan * (n - m) / n) : 0;
				r.interest = i ? Math.max(0, r.payment * m - (loan - r.left)) : 0;
			}
			r.items.push({ key: 'loss', total: v.price - v.resale });
			if (v.loan) { r.items.push({ key: 'interest', total: r.interest }); }
		}
		Object.keys(v.costs).forEach(function (k) {
			r.running += v.costs[k] * v.years;
			r.items.push({ key: k, total: v.costs[k] * v.years });
		});
		r.gross = (v.buying ? v.price + r.interest : 0) + r.running;
		r.net = r.gross - (v.buying ? v.resale : 0);
		r.yearly = r.net / v.years;
		r.monthly = r.yearly / 12;
		r.each = v.distance ? r.yearly / v.distance : null;
		r.items.forEach(function (x) { x.share = r.net > 0 ? x.total / r.net * 100 : 0; });
		return r;
	}

	/** "1,250.5" → 1250.5. Anything that is not a plain number → NaN. */
	function parse(text) {
		var s = String(text).replace(/[\s,]/g, '');
		return /^\d*\.?\d+$|^\d+\.$/.test(s) ? parseFloat(s) : NaN;
	}

	/** Digit groups: 'western' 1,250,000 or 'indian' 12,50,000. */
	function group(n, style, decimals) {
		var parts = Math.abs(n).toFixed(decimals).split('.'), i = parts[0];
		if (style === 'indian' && i.length > 3) {
			i = i.slice(0, -3).replace(/\B(?=(\d{2})+$)/g, ',') + ',' + i.slice(-3);
		} else {
			i = i.replace(/\B(?=(\d{3})+$)/g, ',');
		}
		return i + (parts[1] ? '.' + parts[1] : '');
	}
	/** cur = [symbol, 'before'|'after', grouping, decimals] */
	function money(n, cur, decimals) {
		var s = group(n, cur[2], decimals === undefined ? cur[3] : decimals);
		return (n < 0 && /[1-9]/.test(s) ? '−' : '') + (cur[1] === 'after' ? s + cur[0] : cur[0] + s);
	}
	/** Up to three decimals, without trailing zeros. */
	function short(n) { return String(Math.round(n * 1000) / 1000); }
	/** Percent with one decimal: 14.2% */
	function percent(n) { return (n < -0.05 ? '−' : '') + Math.round(Math.abs(n) * 10) / 10 + '%'; }

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { pay: pay, rateOf: rateOf, calculate: calculate, parse: parse, group: group, money: money, short: short, percent: percent };
		return;
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWOC_I18N || {};
	var COSTS = ['insurance', 'fuel', 'maintenance', 'repairs', 'registration', 'parking'];
	var NUMBERS = ['years', 'distance', 'price', 'resale', 'down', 'term', 'rate', 'payment'].concat(COSTS);
	var ROWS = ['gross', 'resale', 'net', 'yearly', 'monthly', 'each', 'payment'];

	function fill(text) {
		var args = arguments;
		return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
	}
	function years(n) { return fill(n === 1 ? T.year1 : T.yearN, n); }
	function setup(root) {
		if (root.wbwocReady) { return; }
		root.wbwocReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwoc'));
		var f = {}, o = {}, e = {}, exact = {}, was = {}, last = null, input = null, timer;
		root.querySelectorAll('[data-k]').forEach(function (x) { f[x.getAttribute('data-k')] = x; });
		root.querySelectorAll('[data-o]').forEach(function (x) { o[x.getAttribute('data-o')] = x; });
		root.querySelectorAll('[data-e]').forEach(function (x) { e[x.getAttribute('data-e')] = x; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var currency = function () { return cfg.currencies[f.currency.value]; };
		/* Small totals keep their decimals; from 100 up they would only be noise. */
		var amount = function (n) { return money(n, currency(), last.net >= 100 ? 0 : undefined); };

		/* A field shows a rounded number. Until the visitor edits it, the exact one behind it is used. */
		function set(k, n) {
			f[k].value = short(n);
			exact[k] = { text: f[k].value, n: n };
		}
		function get(k) { return exact[k] && exact[k].text === f[k].value ? exact[k].n : parse(f[k].value); }

		function show(name, text) { o[name].textContent = text; o[name].hidden = !text; }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { o.live.textContent = text; }, 700);
		}

		function update() {
			var v = { costs: {}, buying: f.buying.checked, loan: null }, bad = {}, cur = currency(), way = f.pay.value, borrows = v.buying && way !== 'cash', used = ['years', 'distance'];
			root.querySelectorAll('[data-symbol]').forEach(function (x) { x.textContent = cur[0].trim(); });
			o.buy.hidden = !v.buying;
			o.loan.hidden = way === 'cash';
			f.rate.closest('.wbwoc-field').hidden = way !== 'loan';
			f.payment.closest('.wbwoc-field').hidden = way !== 'payment';
			if (v.buying) { used.push('price', 'resale'); }
			if (borrows) { used.push('down', 'term', way === 'loan' ? 'rate' : 'payment'); }
			COSTS.forEach(function (k) {
				var on = f[k + 'On'].checked;
				f[k].closest('.wbwoc-field').classList.toggle('is-off', !on);
				f[k].disabled = f[k + 'Per'].disabled = !on;
				if (on) { used.push(k); }
			});
			/* Only fields that count are checked. An empty amount is zero. */
			used.forEach(function (k) { v[k] = f[k].value.trim() === '' && (k === 'resale' || k === 'down' || COSTS.indexOf(k) >= 0) ? 0 : get(k); });
			var within = function (k, min, max) { if (!(v[k] >= min && v[k] <= max)) { bad[k] = T[k] || T.cost; } };
			within('years', 1, 30);
			if (v.years % 1) { bad.years = T.years; }
			if (f.distance.value.trim() === '') { v.distance = null; } else if (!(v.distance > 0 && v.distance <= 1e12)) { bad.distance = T.distance; }
			if (v.buying) {
				within('price', 1e-9, 1e12);
				within('resale', 0, bad.price ? 1e12 : v.price);
			}
			if (borrows) {
				var months = Math.round(v.term * 12);
				within('down', 0, bad.price ? 1e12 : v.price);
				within('term', 1e-9, 30);
				if (!(months >= 1)) { bad.term = T.term; }
				if (way === 'loan') { within('rate', 0, 100); } else { within('payment', 1e-9, 1e12); }
				if (way === 'payment' && !bad.price && !bad.down && !bad.term && !bad.payment) {
					/* A payment rounded down by less than one unit still pays back the loan. */
					var least = (v.price - v.down) / months;
					if (v.payment < least - Math.min(1, least * 0.001)) { bad.payment = fill(T.covers, money(Math.ceil(least * Math.pow(10, cur[3]) - 1e-6) / Math.pow(10, cur[3]), cur)); }
				}
				v.loan = { down: v.down, months: months, rate: v.rate, payment: way === 'payment' ? v.payment : 0 };
			}
			COSTS.forEach(function (k) {
				if (!f[k + 'On'].checked) { return; }
				within(k, 0, 1e12);
				v.costs[k] = v[k] * (f[k + 'Per'].value === 'month' ? 12 : 1);
			});
			NUMBERS.forEach(function (k) {
				e[k].textContent = bad[k] || '';
				e[k].hidden = !bad[k];
				if (bad[k]) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
			});

			var wrong = Object.keys(bad).length, nothing = !v.buying && !Object.keys(v.costs).length;
			last = null;
			if (!wrong && !nothing) {
				if (v.distance && f.distanceUnit.value === 'mi') { v.distance *= KM; }
				input = v;
				last = calculate(v);
			}
			root.classList.toggle('is-empty', !last);
			if (act('print')) { act('print').disabled = !last; }
			var row = function (k, value, visible, label) {
				var tr = o.summary.querySelector('[data-row=' + k + ']');
				tr.cells[1].textContent = value;
				tr.hidden = !visible;
				if (label) { tr.cells[0].textContent = label; }
			};
			o.average.hidden = !v.buying;
			if (!last) {
				ROWS.forEach(function (k) { row(k, '—', k === 'yearly' || k === 'monthly'); });
				o.label.textContent = '';
				o.total.textContent = '—';
				show('verdict', '');
				show('note', wrong ? T.fix : T.none);
				say(o.note.textContent);
				return;
			}
			var mile = f.distanceUnit.value === 'mi', each = last.each * (mile ? KM : 1);
			row('gross', amount(last.gross), v.buying);
			row('resale', amount(-v.resale), v.buying && v.resale > 0);
			row('net', amount(last.net), v.buying);
			row('yearly', amount(last.yearly), true);
			row('monthly', amount(last.monthly), true);
			row('each', money(each, cur, each >= 100 ? 0 : each >= 1 ? 2 : 3), last.each !== null, mile ? T.perMile : T.perKm);
			row('payment', amount(last.payment), last.payment > 0);
			o.label.textContent = fill(v.buying ? T.net : T.running, years(v.years));
			o.total.textContent = amount(last.net);
			show('verdict', fill(T.monthly, amount(last.monthly)));
			show('note', last.left > 0.5 ? fill(T.left, amount(last.left)) : '');
			bars();
			table();
			say(o.label.textContent + ': ' + o.total.textContent + '. ' + o.verdict.textContent + ' ' + o.note.textContent);
		}

		/** One bar for each cost, largest first. Every bar carries its amount and share. */
		function bars() {
			if (!o.bars) { return; }
			var list = last.items.filter(function (x) { return x.total > 0; }).sort(function (a, b) { return b.total - a.total; });
			o.bars.textContent = '';
			list.forEach(function (x) {
				var li = document.createElement('li'), name = document.createElement('span'), value = document.createElement('span'), strong = document.createElement('strong'), track = document.createElement('i'), bar = document.createElement('b');
				name.textContent = T.items[x.key];
				strong.textContent = amount(x.total);
				value.appendChild(strong);
				value.appendChild(document.createTextNode(' · ' + percent(x.share)));
				bar.style.width = x.total / list[0].total * 100 + '%';
				track.setAttribute('aria-hidden', 'true');
				track.appendChild(bar);
				[name, value, track].forEach(function (n) { li.appendChild(n); });
				o.bars.appendChild(li);
			});
		}

		function table() {
			if (!o.items) { return; }
			var body = document.createElement('tbody'), foot = o.items.tFoot.rows[0];
			var cells = function (total, share) { return [amount(total / input.years / 12), amount(total / input.years), amount(total), percent(share)]; };
			last.items.forEach(function (x) {
				var tr = body.insertRow(), th = document.createElement('th');
				th.scope = 'row';
				th.textContent = T.items[x.key];
				tr.appendChild(th);
				cells(x.total, x.share).forEach(function (s, i) { var td = tr.insertCell(); td.textContent = s; if (i === 1) { td.className = 'is-wide'; } });
			});
			cells(last.net, last.net > 0 ? 100 : 0).forEach(function (s, i) { foot.cells[i + 1].textContent = s; });
			o.items.replaceChild(body, o.items.tBodies[0]);
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (tag, text, parent) { var x = doc.createElement(tag); if (text != null) { x.textContent = text; } (parent || doc.body).appendChild(x); return x; };
			var chosen = function (k) { return f[k].options[f[k].selectedIndex].text; };
			var h = root.querySelector('.wbwoc-title'), name = h ? h.textContent : o.label.textContent, look = window.getComputedStyle(root);
			add('style', ':root{--wbwoc-a:' + look.getPropertyValue('--wbwoc-a') + '}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}h2{font-size:16px;margin:0 0 6px;break-after:avoid}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}tr{break-inside:avoid}th,td{padding:5px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:500}tr>:first-child{text-align:left}ul{margin:0 0 20px;padding:0;list-style:none}li{display:flex;flex-wrap:wrap;justify-content:space-between;margin:0 0 9px;break-inside:avoid}li i{flex:0 0 100%}li b{display:block;height:11px;border-radius:0 4px 4px 0;background:var(--wbwoc-a)}tfoot *{font-weight:700}.big{font-size:24px;font-weight:700;margin:12px 0 0}', doc.head);
			doc.title = name;
			add('h1', name);
			add('p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add('p', o.label.textContent + ': ' + o.total.textContent).className = 'big';
			add('p', o.verdict.textContent + ' ' + o.note.textContent);
			o.summary.querySelectorAll('tr:not([hidden])').forEach(function (tr) { (doc.querySelector('table') || add('table')).appendChild(doc.importNode(tr, true)); });
			if (o.bars) {
				add('h2', o.bars.parentNode.querySelector('h4').textContent);
				doc.body.appendChild(doc.importNode(o.bars, true));
			}
			if (o.items) {
				add('h2', o.items.closest('.wbwoc-more').querySelector('h4').textContent);
				doc.body.appendChild(doc.importNode(o.items, true));
			}
			add('h2', T.inputs);
			var list = add('table');
			['years', 'distance', 'price', 'resale', 'pay', 'down', 'term', 'rate', 'payment'].concat(COSTS).forEach(function (k) {
				/* Hidden and switched-off fields did not count, so they are left out. */
				if (!f[k].value.trim() || f[k].disabled || !f[k].getClientRects().length) { return; }
				var box = f[k].parentNode, unit = box.querySelector('input + span'), cost = box.querySelector('[data-symbol]'), tr = add('tr', null, list);
				add('th', (root.querySelector('label[for="' + f[k].id + '"]') || document.getElementById(f[k].id + '-l')).textContent, tr);
				add('td', k === 'pay' ? chosen(k) : (cost ? money(get(k), currency(), Math.min(2, (short(get(k)).split('.')[1] || '').length)) : f[k].value) + (f[k + 'Unit'] ? ' ' + chosen(k + 'Unit') : f[k + 'Per'] ? ' ' + chosen(k + 'Per') : unit ? (unit.textContent === '%' ? '' : ' ') + unit.textContent : ''), tr);
			});
			if (o.disclaimer) { add('p', o.disclaimer.textContent); }

			var frame = document.createElement('iframe');
			frame.title = name;
			frame.style.cssText = 'position:fixed;width:0;height:0;border:0;visibility:hidden';
			frame.onload = function () {
				frame.contentWindow.onafterprint = function () { setTimeout(function () { frame.remove(); }, 0); };
				frame.contentWindow.focus();
				frame.contentWindow.print();
			};
			frame.srcdoc = '<!doctype html>' + doc.documentElement.outerHTML;
			document.body.appendChild(frame);
		}

		/* A change of unit keeps the meaning: 15000 km becomes 9320.568 miles, 1200 / year becomes 100 / month. */
		function unit(select, k, factor) {
			f[select].addEventListener('change', function () {
				var n = get(k);
				if (n > 0 && was[select] !== this.value) { set(k, n * factor[this.value]); }
				was[select] = this.value;
				update();
			});
		}
		unit('distanceUnit', 'distance', { mi: 1 / KM, km: KM });
		COSTS.forEach(function (k) {
			unit(k + 'Per', k, { month: 1 / 12, year: 12 });
			f[k + 'On'].addEventListener('change', update);
		});
		f.buying.addEventListener('change', update);
		f.pay.addEventListener('change', update);
		f.currency.addEventListener('change', update);
		NUMBERS.forEach(function (k) { f[k].addEventListener('input', update); });
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			update();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});

		function restore() {
			var d = cfg.distance;
			Object.keys(cfg.choices).forEach(function (k) { f[k].value = cfg.choices[k]; });
			Object.keys(cfg.numbers).forEach(function (k) { set(k, cfg.numbers[k]); });
			COSTS.forEach(function (k) {
				var c = cfg.costs[k];
				set(k, c[0]);
				f[k + 'Per'].value = was[k + 'Per'] = c[1];
				f[k + 'On'].checked = c[2];
			});
			f.buying.checked = cfg.buying;
			f.distanceUnit.value = was.distanceUnit = d[2];
			if (d[0]) { set('distance', d[1] === d[2] ? d[0] : d[2] === 'mi' ? d[0] / KM : d[0] * KM); } else { f.distance.value = ''; }
			update();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwoc]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwoc:refresh')). */
	document.addEventListener('wbwoc:refresh', boot);
})();
