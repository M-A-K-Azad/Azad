/* WBW Auto Loan and EMI Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	/** Standard amortisation. All amounts in the same currency, rate in % per year. */
	function calculate(v) {
		var down = v.downType === 'percent' ? v.price * v.down / 100 : v.down;
		var principal = v.price - down + (v.feesLoan ? v.fees : 0);
		var r = v.rate / 1200;
		var emi = r ? principal * r / (1 - Math.pow(1 + r, -v.months)) : principal / v.months;
		var repay = emi * v.months;
		return {
			down: down, principal: principal, months: v.months, r: r, emi: emi, repay: repay,
			interest: Math.max(0, repay - principal),
			cost: down + repay + (v.feesLoan ? 0 : v.fees)
		};
	}

	function schedule(c) {
		var rows = [], balance = c.principal;
		for (var m = 1; m <= c.months; m++) {
			var interest = balance * c.r, principal = c.emi - interest;
			balance = m === c.months ? 0 : balance - principal;
			rows.push({ month: m, principal: principal, interest: interest, balance: balance });
		}
		return rows;
	}

	/** "1,25,000.50" → 125000.5. Anything that is not a plain number → NaN. */
	function parse(text) {
		var s = String(text).replace(/[\s,]/g, '');
		return /^\d*\.?\d+$|^\d+\.$/.test(s) ? parseFloat(s) : NaN;
	}

	/** cur = [symbol, 'before'|'after', 'western'|'indian', decimals] */
	function group(n, cur, decimals) {
		var parts = Math.abs(n).toFixed(decimals).split('.'), i = parts[0];
		if (cur[2] === 'indian' && i.length > 3) {
			i = i.slice(0, -3).replace(/\B(?=(\d{2})+$)/g, ',') + ',' + i.slice(-3);
		} else {
			i = i.replace(/\B(?=(\d{3})+$)/g, ',');
		}
		return i + (parts[1] ? '.' + parts[1] : '');
	}
	function money(n, cur) {
		var s = group(n, cur, cur[3]);
		return cur[1] === 'after' ? s + cur[0] : cur[0] + s;
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { calculate: calculate, schedule: schedule, parse: parse, group: group, money: money };
		return;
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWLN_I18N || {};
	var MONEY = ['price', 'fees'];

	function setup(root) {
		if (root.wbwlnReady) { return; }
		root.wbwlnReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwln'));
		var f = {}, o = {}, e = {}, last = null, timer;
		root.querySelectorAll('[data-k]').forEach(function (x) { f[x.getAttribute('data-k')] = x; });
		root.querySelectorAll('[data-o]').forEach(function (x) { o[x.getAttribute('data-o')] = x; });
		root.querySelectorAll('[data-e]').forEach(function (x) { e[x.getAttribute('data-e')] = x; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form'), sched = root.querySelector('.wbwln-sched');
		var currency = function () { return cfg.currencies[f.currency.value]; };

		function put(name, text) { if (o[name]) { o[name].textContent = text; } }

		function read() {
			var v = {
				price: parse(f.price.value), down: parse(f.down.value), rate: parse(f.rate.value), term: parse(f.term.value),
				fees: f.fees && f.fees.value.trim() !== '' ? parse(f.fees.value) : 0,
				downType: f.downType.value, feesLoan: !!(f.feesLoan && f.feesLoan.checked)
			};
			if (f.down.value.trim() === '') { v.down = 0; }
			var years = f.termUnit.value === 'years', bad = {};
			v.months = years ? Math.round(v.term * 12) : v.term;
			if (!(v.price > 0)) { bad.price = T.price; }
			if (isNaN(v.down)) { bad.down = T.down; } else if (v.downType === 'percent' ? v.down > 100 : v.down > v.price) { bad.down = T.downHigh; }
			if (!(v.rate <= cfg.maxRate)) { bad.rate = T.rate.replace('%s', cfg.maxRate); }
			if (!(v.months >= 1 && v.months <= cfg.maxMonths && v.months % 1 === 0)) {
				bad.term = years ? T.years.replace('%s', cfg.maxMonths / 12) : T.months.replace('%s', cfg.maxMonths);
			}
			if (isNaN(v.fees)) { bad.fees = T.fees; }
			return { values: v, bad: bad };
		}

		function drawRows() {
			if (!sched || sched.hidden || !last) { return; }
			var cur = currency(), body = document.createDocumentFragment();
			schedule(last).forEach(function (row) {
				var tr = document.createElement('tr');
				[String(row.month), money(row.principal, cur), money(row.interest, cur), money(row.balance, cur)].forEach(function (text, i) {
					var cell = document.createElement(i ? 'td' : 'th');
					if (!i) { cell.scope = 'row'; }
					cell.textContent = text;
					tr.appendChild(cell);
				});
				body.appendChild(tr);
			});
			o.rows.textContent = '';
			o.rows.appendChild(body);
		}

		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { put('live', text); }, 700);
		}

		function update() {
			var cur = currency(), input = read(), ok = !Object.keys(input.bad).length;
			root.querySelectorAll('[data-symbol]').forEach(function (x) { x.textContent = cur[0].trim(); });
			Object.keys(e).forEach(function (k) {
				e[k].textContent = input.bad[k] || '';
				e[k].hidden = !input.bad[k];
				if (input.bad[k]) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
			});
			last = ok ? calculate(input.values) : null;
			if (last && !(last.principal > 0)) { last = null; }
			['schedule', 'print'].forEach(function (n) { if (act(n)) { act(n).disabled = !last; } });

			var free = ok && !last, note = !ok ? T.fix : free ? T.noLoan : '';
			o.note.textContent = note;
			o.note.hidden = !note;
			if (!last) {
				['principal', 'interest', 'repay', 'downAmt', 'feesAmt', 'cost', 'emi'].forEach(function (n) { put(n, free && n !== 'downAmt' && n !== 'feesAmt' && n !== 'cost' ? money(0, cur) : '—'); });
				if (free) {
					put('downAmt', money(input.values.price, cur));
					put('feesAmt', money(input.values.fees, cur));
					put('cost', money(input.values.price + input.values.fees, cur));
				}
				put('months', ''); put('share', '');
				o.arc.setAttribute('stroke-dasharray', '0 200');
				root.classList.add('is-empty');
				if (sched) { toggle(false); }
				say(note);
				return;
			}
			root.classList.remove('is-empty');
			var share = last.interest / last.repay * 100;
			put('emi', money(last.emi, cur));
			put('months', T.forMonths.replace('%s', last.months));
			put('share', T.share.replace('%s', share.toFixed(1)));
			put('principal', money(last.principal, cur));
			put('interest', money(last.interest, cur));
			put('repay', money(last.repay, cur));
			put('downAmt', money(last.down, cur));
			put('feesAmt', money(input.values.fees, cur));
			put('cost', money(last.cost, cur));
			o.arc.setAttribute('stroke-dasharray', share.toFixed(2) + ' 200');
			drawRows();
			say(T.emi + ': ' + o.emi.textContent);
		}

		function pretty(k) {
			var n = parse(f[k].value);
			if (!isNaN(n)) { f[k].value = group(n, currency(), n % 1 ? 2 : 0); }
		}
		function prettyAll() {
			MONEY.forEach(function (k) { if (f[k]) { pretty(k); } });
			if (f.downType.value === 'amount') { pretty('down'); }
		}

		function toggle(open) {
			sched.hidden = !open;
			act('schedule').setAttribute('aria-expanded', String(open));
			act('schedule').textContent = open ? T.hide : T.show;
			drawRows();
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var cur = currency(), doc = document.implementation.createHTMLDocument('');
			var add = function (parent, tag, text) { var x = doc.createElement(tag); if (text != null) { x.textContent = text; } parent.appendChild(x); return x; };
			var line = function (table, label, value) { var tr = add(table, 'tr'); add(tr, 'th', label); add(tr, 'td', value); };
			var h = root.querySelector('.wbwln-title'), name = h ? h.textContent : T.emi;
			add(doc.head, 'style', 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}h2{font-size:16px;margin:22px 0 6px}p{margin:0 0 12px}table{width:100%;border-collapse:collapse}th,td{padding:5px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th:first-child{text-align:left}th{font-weight:500}thead{display:table-header-group}thead th{font-weight:700}tr{break-inside:avoid}.big{font-size:26px;font-weight:700;margin:12px 0}');
			doc.title = name;
			add(doc.body, 'h1', name);
			add(doc.body, 'p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add(doc.body, 'p', T.emi + ': ' + o.emi.textContent + ' ' + o.months.textContent).className = 'big';
			var sum = add(doc.body, 'table');
			line(sum, root.querySelector('label[for="' + f.price.id + '"]').textContent, money(parse(f.price.value), cur));
			line(sum, root.querySelector('label[for="' + f.rate.id + '"]').textContent, parse(f.rate.value) + '%');
			root.querySelectorAll('.wbwln-sum > div').forEach(function (d) { line(sum, d.querySelector('dt').textContent, d.querySelector('dd').textContent); });
			if (sched) {
				add(doc.body, 'h2', T.schedule);
				var table = add(doc.body, 'table'), body;
				table.appendChild(doc.importNode(sched.querySelector('thead'), true));
				body = add(table, 'tbody');
				schedule(last).forEach(function (row) {
					var tr = add(body, 'tr');
					add(tr, 'th', row.month);
					[row.principal, row.interest, row.balance].forEach(function (n) { add(tr, 'td', money(n, cur)); });
				});
			}
			if (o.disclaimer) { add(doc.body, 'p', o.disclaimer.textContent).style.marginTop = '16px'; }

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

		/* A change of unit keeps the meaning: 20% of 25,000 becomes 5,000, and 5 years become 60 months. */
		f.downType.addEventListener('change', function () {
			var price = parse(f.price.value), down = parse(f.down.value);
			if (price > 0 && !isNaN(down)) {
				var n = this.value === 'amount' ? price * down / 100 : down / price * 100;
				f.down.value = String(Math.round(n * 100) / 100);
			}
			prettyAll(); update();
		});
		f.termUnit.addEventListener('change', function () {
			var n = parse(f.term.value);
			if (!isNaN(n)) { f.term.value = String(this.value === 'months' ? Math.round(n * 12) : Math.round(n / 12 * 100) / 100); }
			update();
		});
		f.currency.addEventListener('change', function () { prettyAll(); update(); });
		if (f.feesLoan) { f.feesLoan.addEventListener('change', update); }
		['price', 'down', 'rate', 'term', 'fees'].forEach(function (k) {
			if (!f[k]) { return; }
			f[k].addEventListener('input', update);
			f[k].addEventListener('blur', prettyAll);
		});
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			prettyAll(); update();
			var wrong = form.querySelector('[aria-invalid]');
			(wrong || o.out).focus();
		});

		var start = {};
		Object.keys(f).forEach(function (k) { start[k] = f[k].type === 'checkbox' ? f[k].defaultChecked : f[k].tagName === 'SELECT' ? (f[k].querySelector('[selected]') || f[k].options[0]).value : f[k].defaultValue; });
		function restore() {
			Object.keys(f).forEach(function (k) { if (f[k].type === 'checkbox') { f[k].checked = start[k]; } else { f[k].value = start[k]; } });
			prettyAll(); update();
		}
		act('reset').addEventListener('click', restore);
		if (sched) { act('schedule').addEventListener('click', function () { toggle(sched.hidden); }); }
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwln]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwln:refresh')). */
	document.addEventListener('wbwln:refresh', boot);
	/* The name used by version 1.0.0. */
	document.addEventListener('wbwal:refresh', boot);
})();
