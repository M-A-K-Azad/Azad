/* WBW Car Depreciation Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var KM = 1.609344;

	/**
	 * Value after the time from age a to age b. Each year of the car's life has its own rate; the last rate goes on.
	 * Declining balance takes the rate from the value at the start of the year, straight line from the purchase price.
	 */
	function project(v, worth, a, b) {
		while (b - a > 1e-9) {
			var year = Math.floor(a + 1e-9), end = Math.min(b, year + 1), rate = v.rates[Math.min(year, v.rates.length - 1)] / 100;
			worth = v.method === 'straight' ? Math.max(0, worth - v.price * rate * (end - a)) : worth * Math.pow(1 - rate, end - a);
			a = end;
		}
		return worth;
	}

	/** v = { price, age, years, method, rates in % [year 1, year 2 … later], value now or null, distance km a year or null } */
	function calculate(v) {
		var known = v.value !== null, now = known ? v.value : project(v, v.price, 0, v.age), end = v.age + v.years, r = {};
		/* Value at any age. With a known value now, the past is the even path from the purchase price to that value. */
		r.at = function (age) {
			if (age >= v.age) { return project(v, now, v.age, age); }
			if (!known) { return project(v, v.price, 0, age); }
			return v.method === 'straight' ? v.price + (now - v.price) * age / v.age : v.price * Math.pow(now / v.price, age / v.age);
		};
		r.now = now;
		r.future = r.at(end);
		r.lost = now - r.future;
		r.yearly = r.lost / v.years;
		r.monthly = r.yearly / 12;
		r.total = v.price - r.future;
		r.percent = r.total / v.price * 100;
		r.each = v.distance ? r.lost / (v.distance * v.years) : null;
		/* Average rate behind a known value; nothing to say for a new car or one that gained value. */
		r.implied = known && v.age > 0 && now < v.price ? 100 * (v.method === 'straight' ? (1 - now / v.price) / v.age : 1 - Math.pow(now / v.price, 1 / v.age)) : null;
		r.zeroAt = null;
		if (r.future <= v.price * 1e-9) {
			var lo = known ? v.age : 0, hi = end, i, mid;
			for (i = 0; i < 60; i++) { mid = (lo + hi) / 2; if (r.at(mid) <= v.price * 1e-9) { hi = mid; } else { lo = mid; } }
			r.zeroAt = hi;
		}
		return r;
	}

	/** Round axis steps: 0, 5,000, 10,000 … up to the first one that covers max. */
	function ticks(max, count) {
		var raw = max / count, p = Math.pow(10, Math.floor(Math.log(raw) / Math.LN10)), step = [1, 2, 2.5, 5, 10].filter(function (m) { return m * p >= raw * 0.999999; })[0] * p, out = [], i;
		for (i = 0; i === 0 || out[i - 1] < max * 0.999999; i++) { out.push(i * step); }
		return out;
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
	/** Axis labels: 5,000 in full, then 10K, 2.5M, or 2.5L and 1Cr with lakh / crore. One style for the whole axis. */
	function compact(n, max, cur) {
		var unit = [1, ''];
		(cur[2] === 'indian' ? [[1e5, 'L'], [1e7, 'Cr']] : [[1e3, 'K'], [1e6, 'M'], [1e9, 'B'], [1e12, 'T']]).forEach(function (u) {
			if (max >= u[0] && max >= 1e4) { unit = u; }
		});
		var s = unit[1] ? short(n / unit[0]) + (n ? unit[1] : '') : max < 10 ? short(n) : group(n, cur[2], 0);
		return cur[1] === 'after' ? s + cur[0] : cur[0] + s;
	}
	/** Up to three decimals, without trailing zeros. */
	function short(n) { return String(Math.round(n * 1000) / 1000); }
	/** Percent with one decimal: 14.2% */
	function percent(n) { return (n < -0.05 ? '−' : '') + Math.round(Math.abs(n) * 10) / 10 + '%'; }

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { project: project, calculate: calculate, ticks: ticks, parse: parse, group: group, money: money, compact: compact, short: short, percent: percent };
		return;
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWCD_I18N || {};
	var RATES = ['r1', 'r2', 'r3', 'r4', 'r5', 'r6'];
	var NUMBERS = ['price', 'age', 'years', 'value', 'distance', 'rate'].concat(RATES);

	var ROWS = { now: 1, lostNow: 1, yearly: 1, monthly: 1, each: 1, total: 1, percent: 1 };

	function fill(text) {
		var args = arguments;
		return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
	}
	function years(n) { return fill(n === 1 ? T.year1 : T.yearN, n); }
	function svg(parent, tag, attrs, text) {
		var x = document.createElementNS('http://www.w3.org/2000/svg', tag);
		Object.keys(attrs).forEach(function (k) { x.setAttribute(k, attrs[k]); });
		if (text != null) { x.textContent = text; }
		parent.appendChild(x);
		return x;
	}

	function setup(root) {
		if (root.wbwcdReady) { return; }
		root.wbwcdReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwcd'));
		var f = {}, o = {}, e = {}, exact = {}, unitWas, last = null, input = null, chart = null, at = -1, width = 0, timer;
		root.querySelectorAll('[data-k]').forEach(function (x) { f[x.getAttribute('data-k')] = x; });
		root.querySelectorAll('[data-o]').forEach(function (x) { o[x.getAttribute('data-o')] = x; });
		root.querySelectorAll('[data-e]').forEach(function (x) { e[x.getAttribute('data-e')] = x; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var currency = function () { return cfg.currencies[f.currency.value]; };
		/* Small totals keep their decimals; from 100 up they would only be noise. */
		var amount = function (n) { return money(n, currency(), input.price >= 100 ? 0 : undefined); };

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
			var v = {}, bad = {}, cur = currency(), schedule = f.mode.value === 'schedule', straight = f.method.value === 'straight';
			root.querySelectorAll('[data-symbol]').forEach(function (x) { x.textContent = cur[0].trim(); });
			o.same.hidden = schedule;
			o.schedule.hidden = !schedule;
			o.basis.textContent = straight ? T.ofPrice : T.ofValue;
			NUMBERS.forEach(function (k) { v[k] = get(k); });
			/* Optional fields. */
			['value', 'distance'].forEach(function (k) {
				if (f[k].value.trim() === '') { v[k] = null; } else if (!(v[k] > 0 && v[k] <= 1e12)) { bad[k] = 1; }
			});
			if (!(v.price > 0 && v.price <= 1e12)) { bad.price = 1; }
			if (!(v.age >= 0 && v.age <= 60)) { bad.age = 1; }
			if (!(v.years >= 1 && v.years <= 30 && v.years % 1 === 0)) { bad.years = 1; }
			/* The rates that are hidden are not used, so they are not checked. */
			(schedule ? RATES : ['rate']).forEach(function (k) { if (!(v[k] >= 0 && v[k] <= 100)) { bad[k] = 1; } });
			NUMBERS.forEach(function (k) {
				e[k].textContent = bad[k] ? T[k] || T.percent : '';
				e[k].hidden = !bad[k];
				if (bad[k]) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
			});

			last = null;
			hover(-1);
			if (!Object.keys(bad).length) {
				v.method = f.method.value;
				v.rates = schedule ? RATES.map(function (k) { return v[k]; }) : [v.rate];
				if (v.distance && f.distanceUnit.value === 'mi') { v.distance *= KM; }
				input = v;
				last = calculate(v);
			}
			root.classList.toggle('is-empty', !last);
			if (act('print')) { act('print').disabled = !last; }
			var row = function (k, value, label) {
				var tr = o.summary.querySelector('[data-row=' + k + ']');
				tr.cells[1].textContent = last ? value : '—';
				if (label) { tr.cells[0].textContent = label; }
				return tr;
			};
			if (!last) {
				Object.keys(ROWS).forEach(function (k) { row(k); });
				o.label.textContent = '';
				o.total.textContent = '—';
				show('verdict', '');
				show('note', T.fix);
				say(T.fix);
				return;
			}
			var soFar = v.price - last.now, mile = f.distanceUnit.value === 'mi', each = last.each * (mile ? KM : 1);
			row('now', amount(last.now), v.value === null ? T.nowGuess : T.nowGiven);
			row('lostNow', amount(Math.abs(soFar)), soFar < 0 ? T.wonSoFar : T.lostSoFar);
			row('yearly', amount(last.yearly));
			row('monthly', amount(last.monthly));
			row('each', money(each, cur, each >= 100 ? 0 : each >= 1 ? 2 : 3), mile ? T.perMile : T.perKm).hidden = !last.each;
			row('total', amount(Math.abs(last.total)), last.total < 0 ? T.wonTotal : T.lostTotal);
			row('percent', percent(last.percent)).hidden = last.total < 0;
			o.label.textContent = fill(T.headline, years(v.years));
			o.total.textContent = amount(last.future);
			show('verdict', fill(T.loses, amount(last.lost), years(v.years)));
			show('note', last.zeroAt !== null ? fill(T.zero, Math.round(last.zeroAt * 10) / 10) : last.implied !== null ? fill(T.implied, percent(last.implied)) : '');
			table();
			draw();
			say(o.label.textContent + ': ' + o.total.textContent + '. ' + o.verdict.textContent + ' ' + o.note.textContent);
		}

		function table() {
			if (!o.years) { return; }
			var body = document.createElement('tbody');
			for (var y = 0; y <= input.years; y++) {
				var tr = body.insertRow(), th = document.createElement('th'), worth = last.at(input.age + y);
				th.scope = 'row';
				th.textContent = y ? fill(T.yearNo, y) : T.today;
				tr.appendChild(th);
				[amount(worth), y ? amount(last.at(input.age + y - 1) - worth) : '—', percent((1 - worth / input.price) * 100)].forEach(function (s) { tr.insertCell().textContent = s; });
			}
			o.years.replaceChild(body, o.years.tBodies[0]);
		}

		/* ------------------------------------------------------------ chart */

		function draw() {
			width = o.plot ? o.plot.clientWidth : 0;
			if (!width || !last) { return; }
			var cur = currency(), end = input.age + input.years, H = width > 460 ? 320 : 260;
			var marks = ticks(Math.max(input.price, last.now), 5), top = marks[marks.length - 1];
			var labels = marks.map(function (m) { return compact(m, top, cur); });
			var L = 14 + 7.6 * Math.max.apply(null, labels.map(function (s) { return s.length; })), R = 16;
			var x = function (age) { return L + (width - L - R) * age / end; }, y = function (value) { return H - 44 - (H - 66) * value / top; };
			var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
			s.setAttribute('viewBox', '0 0 ' + width + ' ' + H);
			s.setAttribute('aria-hidden', 'true');
			marks.forEach(function (m, i) {
				svg(s, 'line', { x1: L, x2: width - R, y1: y(m), y2: y(m), stroke: i ? 'var(--line)' : 'var(--field)' });
				svg(s, 'text', { x: L - 8, y: y(m) + 4, 'text-anchor': 'end' }, labels[i]);
			});
			var room = Math.max(1, Math.floor((width - L - R) / 34)), step = [1, 2, 5, 10, 20].filter(function (n) { return end / n <= room; })[0] || 30;
			for (var i = 0; i <= end + 1e-9; i += step) {
				svg(s, 'text', { x: x(i), y: H - 25, 'text-anchor': 'middle' }, i);
			}
			svg(s, 'text', { x: (L + width - R) / 2, y: H - 5, 'text-anchor': 'middle' }, T.axis);
			/* One point every tenth of a year, plus both ends: the curve bends inside a year. */
			var path = function (a, b) {
				var n = Math.max(1, Math.ceil((b - a) * 10)), d = [];
				for (var k = 0; k <= n; k++) { var age = a + (b - a) * k / n; d.push(x(age).toFixed(1) + ' ' + y(last.at(age)).toFixed(1)); }
				return 'M' + d.join('L');
			};
			svg(s, 'path', { d: path(input.age, end) + 'L' + x(end) + ' ' + y(0) + 'L' + x(input.age) + ' ' + y(0) + 'Z', fill: 'var(--wbwcd-a)', 'fill-opacity': 0.1 });
			if (input.age > 0) {
				svg(s, 'path', { d: path(0, input.age), fill: 'none', stroke: 'var(--wbwcd-a)', 'stroke-width': 2.5, 'stroke-dasharray': '6 5' });
			}
			svg(s, 'path', { d: path(input.age, end), fill: 'none', stroke: 'var(--wbwcd-a)', 'stroke-width': 2.5, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' });
			var cross = svg(s, 'line', { y1: y(top), y2: y(0), stroke: 'var(--field)', visibility: 'hidden' });
			var tx = x(input.age), ty = y(last.now);
			svg(s, 'circle', { cx: tx, cy: ty, r: 6, fill: 'var(--wbwcd-bg)', stroke: 'var(--wbwcd-t)', 'stroke-width': 2.5 });
			/* A falling line leaves the space above it on the right free. */
			var late = width - tx < 120;
			svg(s, 'text', { x: late ? width - R : tx + 8, y: ty - 12, 'text-anchor': late ? 'end' : 'start', 'class': 'is-strong' }, T.today);
			svg(s, 'circle', { cx: x(end), cy: y(last.future), r: 4.5, fill: 'var(--wbwcd-a)', stroke: 'var(--wbwcd-bg)', 'stroke-width': 2 });
			var dot = svg(s, 'circle', { r: 5, fill: 'var(--wbwcd-a)', stroke: 'var(--wbwcd-bg)', 'stroke-width': 2, visibility: 'hidden' });
			/* Stops for the pointer and the arrow keys: every birthday of the car until today, today, then every year from today. */
			var stops = [];
			for (i = 0; i < input.age - 1e-9; i++) { stops.push(i); }
			for (i = 0; i <= input.years; i++) { stops.push(input.age + i); }
			o.plot.textContent = '';
			o.plot.appendChild(s);
			o.plot.setAttribute('aria-label', o.label.textContent + ': ' + o.total.textContent + '. ' + o.verdict.textContent);
			chart = { x: x, y: y, cross: cross, dot: dot, tip: null, stops: stops };
		}

		/** Shows the value at one stop; -1 hides the box. */
		function hover(stop) {
			at = stop;
			if (!chart) { return; }
			var on = stop >= 0 && last;
			chart.cross.setAttribute('visibility', on ? 'visible' : 'hidden');
			chart.dot.setAttribute('visibility', on ? 'visible' : 'hidden');
			if (chart.tip) { chart.tip.remove(); chart.tip = null; }
			if (!on) { return; }
			var age = chart.stops[stop], worth = last.at(age), px = chart.x(age), tip = chart.tip = document.createElement('div'), head = document.createElement('b');
			chart.cross.setAttribute('x1', px);
			chart.cross.setAttribute('x2', px);
			chart.dot.setAttribute('cx', px);
			chart.dot.setAttribute('cy', chart.y(worth));
			tip.className = 'wbwcd-tip';
			head.textContent = age === input.age ? T.today : age ? fill(T.ageNo, short(age)) : T.new;
			tip.appendChild(head);
			[[T.worth, amount(worth)], [T.lost, percent((1 - worth / input.price) * 100)]].forEach(function (r) {
				var row = document.createElement('span'), value = document.createElement('strong');
				row.appendChild(document.createTextNode(r[0]));
				value.textContent = r[1];
				row.appendChild(value);
				tip.appendChild(row);
			});
			o.plot.appendChild(tip);
			var w = tip.offsetWidth, left = px + 14 + w > width ? px - 14 - w : px + 14;
			tip.style.left = Math.max(0, Math.min(width - w, left)) + 'px';
		}

		if (o.plot) {
			var point = function (ev) {
				if (!chart || !last) { return; }
				var px = ev.clientX - o.plot.getBoundingClientRect().left, near = 0;
				chart.stops.forEach(function (age, n) { if (Math.abs(chart.x(age) - px) < Math.abs(chart.x(chart.stops[near]) - px)) { near = n; } });
				if (near !== at) { hover(near); }
			};
			o.plot.addEventListener('pointermove', point);
			o.plot.addEventListener('pointerdown', point);
			o.plot.addEventListener('pointerleave', function () { hover(-1); });
			o.plot.addEventListener('blur', function () { hover(-1); });
			o.plot.addEventListener('keydown', function (ev) {
				var move = { ArrowLeft: -1, ArrowRight: 1 }[ev.key];
				if (ev.key === 'Escape') { hover(-1); }
				if (!move || !last) { return; }
				ev.preventDefault();
				var end = chart.stops.length - 1;
				hover(at < 0 ? (move > 0 ? 0 : end) : Math.max(0, Math.min(end, at + move)));
				say(Array.prototype.map.call(chart.tip.children, function (c) { return c === chart.tip.firstChild ? c.textContent : c.firstChild.textContent + ' ' + c.lastChild.textContent; }).join(', '));
			});
			if (window.ResizeObserver) {
				new ResizeObserver(function () { if (o.plot.clientWidth !== width) { hover(-1); draw(); } }).observe(o.plot);
			}
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (tag, text, parent) { var x = doc.createElement(tag); if (text != null) { x.textContent = text; } (parent || doc.body).appendChild(x); return x; };
			var chosen = function (k) { return f[k].options[f[k].selectedIndex].text; };
			var h = root.querySelector('.wbwcd-title'), name = h ? h.textContent : o.label.textContent, look = window.getComputedStyle(root);
			hover(-1);
			add('style', ':root{--wbwcd-a:' + look.getPropertyValue('--wbwcd-a') + ';--wbwcd-bg:#fff;--wbwcd-t:#111;--line:#ddd;--field:#888}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}h2{font-size:16px;margin:0 0 6px;break-after:avoid}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}tr,svg{break-inside:avoid}th,td{padding:5px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:500}tr>:first-child{text-align:left}svg{display:block;width:100%;height:auto;margin:0 0 18px}svg text{font:13px system-ui,sans-serif;fill:#444}svg .is-strong{fill:#111;font-weight:600}.big{font-size:24px;font-weight:700;margin:12px 0 0}', doc.head);
			doc.title = name;
			add('h1', name);
			add('p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add('p', o.label.textContent + ': ' + o.total.textContent).className = 'big';
			add('p', o.verdict.textContent + ' ' + o.note.textContent);
			o.summary.querySelectorAll('tr:not([hidden])').forEach(function (tr) { (doc.querySelector('table') || add('table')).appendChild(doc.importNode(tr, true)); });
			if (chart) {
				add('h2', root.querySelector('.wbwcd-more-head h4').textContent);
				doc.body.appendChild(doc.importNode(o.plot.querySelector('svg'), true));
			}
			if (o.years) {
				add('h2', o.years.closest('.wbwcd-more').querySelector('h4').textContent);
				doc.body.appendChild(doc.importNode(o.years, true));
			}
			add('h2', T.inputs);
			var list = add('table');
			['price', 'age', 'value', 'years', 'distance', 'method'].concat(f.mode.value === 'schedule' ? RATES : ['rate']).forEach(function (k) {
				if (!f[k].value.trim()) { return; }
				var box = f[k].parentNode, unit = box.querySelector('input + .wbwcd-unit'), cost = box.querySelector('[data-symbol]'), tr = add('tr', null, list);
				add('th', root.querySelector('label[for="' + f[k].id + '"]').textContent, tr);
				add('td', k === 'method' ? chosen(k) : (cost ? money(get(k), currency(), Math.min(3, (short(get(k)).split('.')[1] || '').length)) : f[k].value) + (f[k + 'Unit'] ? ' ' + chosen(k + 'Unit') : unit ? (unit.textContent === '%' ? '' : ' ') + unit.textContent : ''), tr);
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

		/* A change of unit keeps the meaning: 15000 km becomes 9320.568 miles. */
		f.distanceUnit.addEventListener('change', function () {
			var n = get('distance');
			if (n > 0 && unitWas !== this.value) { set('distance', this.value === 'mi' ? n / KM : n * KM); }
			unitWas = this.value;
			update();
		});
		f.method.addEventListener('change', update);
		f.mode.addEventListener('change', update);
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
			Object.keys(cfg.numbers).forEach(function (k) { if (cfg.numbers[k] === null) { f[k].value = ''; } else { set(k, cfg.numbers[k]); } });
			RATES.forEach(function (k, i) { set(k, cfg.rates[i]); });
			f.distanceUnit.value = unitWas = d[2];
			if (d[0]) { set('distance', d[1] === d[2] ? d[0] : d[2] === 'mi' ? d[0] / KM : d[0] * KM); } else { f.distance.value = ''; }
			update();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwcd]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwcd:refresh')). */
	document.addEventListener('wbwcd:refresh', boot);
})();
