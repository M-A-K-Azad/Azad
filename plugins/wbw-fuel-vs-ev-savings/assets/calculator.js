/* WBW Fuel vs EV Savings Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var KM = 1.609344, GAL = { gal_us: 3.785411784, gal_uk: 4.54609 };

	/** Any unit → base unit: km, km per litre, price per litre, kWh per 100 km. */
	function toBase(k, v, unit) {
		switch (unit) {
			case 'mi': return v * KM;
			case 'l100': return 100 / v;
			case 'mpg_us': case 'mpg_uk': return v * KM / GAL['gal_' + unit.slice(4)];
			case 'gal_us': case 'gal_uk': return v / GAL[unit];
			case 'kmkwh': return 100 / v;
			case 'kwh100mi': return v / KM;
			case 'mikwh': return 100 / (v * KM);
		}
		return v;
	}
	/** Base unit → any unit. The units that turn the number over are their own opposite. */
	function fromBase(k, v, unit) {
		return /^(l100|kmkwh|mikwh)$/.test(unit) ? toBase(k, v, unit) : v / toBase(k, 1, unit);
	}

	/**
	 * v = { distance km a year, economy km/L, fuelPrice per L, fuelCare, consumption kWh/100 km, evPrice per kWh, evCare, extra, years }
	 * extra = EV price minus fuel car price. The dearer car starts with it.
	 */
	function calculate(v) {
		var fuel = { energy: v.distance / v.economy * v.fuelPrice, care: v.fuelCare, buy: Math.max(0, -v.extra) };
		var ev = { energy: v.distance / 100 * v.consumption * v.evPrice, care: v.evCare, buy: Math.max(0, v.extra) };
		[fuel, ev].forEach(function (c) {
			c.run = c.energy + c.care;
			c.all = c.run * v.years;
			c.sum = c.all + c.buy;
			c.at = function (year) { return c.buy + c.run * year; };
		});
		var gain = fuel.run - ev.run, even = gain && v.extra / gain > 0 ? v.extra / gain : null;
		return {
			fuel: fuel, ev: ev, gain: gain, saving: fuel.sum - ev.sum, breakEven: even,
			state: even ? (gain > 0 ? 'pays' : 'fuelWins') : !gain && !v.extra ? 'same' :
				gain >= 0 && v.extra <= 0 ? 'evAlways' : v.extra > 0 ? 'never' : 'fuelAlways'
		};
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
	/** 5.33 → [5, 4]: years and months. */
	function span(years) {
		var m = Math.max(1, Math.round(years * 12));
		return [Math.floor(m / 12), m % 12];
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { toBase: toBase, fromBase: fromBase, calculate: calculate, ticks: ticks, parse: parse, group: group, money: money, compact: compact, short: short, span: span };
		return;
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWFE_I18N || {};
	var UNITS = ['distance', 'economy', 'fuelPrice', 'consumption'];
	var NUMBERS = ['distance', 'years', 'economy', 'fuelPrice', 'fuelCare', 'consumption', 'evPrice', 'evCare', 'extra'];

	function fill(text) {
		var args = arguments;
		return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
	}
	function years(n) { return fill(n === 1 ? T.year1 : T.yearN, n); }
	function duration(n) {
		if (n > 100) { return T.long; }
		var s = span(n);
		return [s[0] ? years(s[0]) : '', s[1] ? fill(s[1] === 1 ? T.month1 : T.monthN, s[1]) : ''].join(' ').trim();
	}
	function svg(parent, tag, attrs, text) {
		var x = document.createElementNS('http://www.w3.org/2000/svg', tag);
		Object.keys(attrs).forEach(function (k) { x.setAttribute(k, attrs[k]); });
		if (text != null) { x.textContent = text; }
		parent.appendChild(x);
		return x;
	}

	function setup(root) {
		if (root.wbwfeReady) { return; }
		root.wbwfeReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwfe'));
		var f = {}, o = {}, e = {}, exact = {}, unitWas = {}, last = null, input = null, chart = null, at = -1, width = 0, timer;
		root.querySelectorAll('[data-k]').forEach(function (x) { f[x.getAttribute('data-k')] = x; });
		root.querySelectorAll('[data-o]').forEach(function (x) { o[x.getAttribute('data-o')] = x; });
		root.querySelectorAll('[data-e]').forEach(function (x) { e[x.getAttribute('data-e')] = x; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var currency = function () { return cfg.currencies[f.currency.value]; };
		/* Small totals keep their decimals; from 100 up they would only be noise. */
		var amount = function (n) { return money(n, currency(), Math.max(last.fuel.sum, last.ev.sum) >= 100 ? 0 : undefined); };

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
			var v = {}, bad = {}, cur = currency();
			root.querySelectorAll('[data-symbol]').forEach(function (x) { x.textContent = cur[0].trim(); });
			NUMBERS.forEach(function (k) { v[k] = get(k); });
			/* Left empty, a cost or the price difference counts as nothing. */
			['fuelCare', 'evCare', 'extra'].forEach(function (k) { if (f[k].value.trim() === '') { v[k] = 0; } });
			['distance', 'economy', 'consumption'].forEach(function (k) { if (!(v[k] > 0 && v[k] < 1e9)) { bad[k] = 1; } });
			['fuelPrice', 'evPrice', 'fuelCare', 'evCare'].forEach(function (k) { if (!(v[k] >= 0 && v[k] <= 1e9)) { bad[k] = 1; } });
			if (!(v.extra >= 0 && v.extra <= 1e12)) { bad.extra = 1; }
			if (!(v.years >= 1 && v.years <= 30 && v.years % 1 === 0)) { bad.years = 1; }
			NUMBERS.forEach(function (k) {
				e[k].textContent = bad[k] ? T[k] : '';
				e[k].hidden = !bad[k];
				if (bad[k]) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
			});

			last = null;
			hover(-1);
			if (!Object.keys(bad).length) {
				UNITS.forEach(function (k) { v[k] = toBase(k, v[k], f[k + 'Unit'].value); });
				if (f.extraUnit.value === 'less') { v.extra = -v.extra; }
				input = v;
				last = calculate(v);
			}
			root.classList.toggle('is-empty', !last);
			show('note', last ? '' : T.fix);
			if (act('print')) { act('print').disabled = !last; }
			['energy', 'care', 'run', 'all', 'buy', 'sum'].forEach(function (k) {
				var tr = o.yearly.querySelector('[data-row=' + k + ']');
				tr.cells[1].textContent = last ? amount(last.fuel[k]) : '—';
				tr.cells[2].textContent = last ? amount(last.ev[k]) : '—';
				if (k === 'all') { tr.cells[0].textContent = fill(T.running, last ? years(v.years) : '—'); }
				if (k === 'buy') { tr.hidden = !!last && !v.extra; }
			});
			if (!last) {
				o.label.textContent = '';
				o.total.textContent = '—';
				show('verdict', '');
				say(T.fix);
				return;
			}
			o.label.textContent = fill(last.saving < 0 ? T.extraCost : T.saving, years(v.years));
			o.total.textContent = amount(Math.abs(last.saving));
			show('verdict', fill(T[last.state], last.breakEven ? duration(last.breakEven) : ''));
			table();
			draw();
			say(o.label.textContent + ': ' + o.total.textContent + '. ' + o.verdict.textContent);
		}

		function table() {
			if (!o.years) { return; }
			var body = document.createElement('tbody');
			for (var y = 0; y <= input.years; y++) {
				if (!y && !input.extra) { continue; }
				var tr = body.insertRow(), th = document.createElement('th');
				th.scope = 'row';
				th.textContent = y ? fill(T.yearNo, y) : T.start;
				tr.appendChild(th);
				[last.fuel.at(y), last.ev.at(y), last.fuel.at(y) - last.ev.at(y)].forEach(function (n) { tr.insertCell().textContent = amount(n); });
			}
			o.years.replaceChild(body, o.years.tBodies[0]);
		}

		/* ------------------------------------------------------------ chart */

		function draw() {
			width = o.plot ? o.plot.clientWidth : 0;
			if (!width || !last) { return; }
			var cur = currency(), n = input.years, wide = width > 460, H = wide ? 320 : 260;
			var marks = ticks(Math.max(last.fuel.sum, last.ev.sum, last.fuel.buy, last.ev.buy) || 1, 5), top = marks[marks.length - 1];
			var labels = marks.map(function (m) { return compact(m, top, cur); });
			var L = 14 + 7.6 * Math.max.apply(null, labels.map(function (s) { return s.length; })), R = wide ? 72 : 12;
			var x = function (year) { return L + (width - L - R) * year / n; }, y = function (value) { return H - 44 - (H - 58) * value / top; };
			var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
			s.setAttribute('viewBox', '0 0 ' + width + ' ' + H);
			s.setAttribute('aria-hidden', 'true');
			marks.forEach(function (m, i) {
				svg(s, 'line', { x1: L, x2: width - R, y1: y(m), y2: y(m), stroke: i ? 'var(--line)' : 'var(--field)' });
				svg(s, 'text', { x: L - 8, y: y(m) + 4, 'text-anchor': 'end' }, labels[i]);
			});
			for (var i = 0, step = Math.ceil(n / Math.max(1, Math.floor((width - L - R) / 34))); i <= n; i += step) {
				svg(s, 'text', { x: x(i), y: H - 25, 'text-anchor': 'middle' }, i);
			}
			svg(s, 'text', { x: (L + width - R) / 2, y: H - 5, 'text-anchor': 'middle' }, T.axis);
			var cross = svg(s, 'line', { y1: y(top), y2: y(0), stroke: 'var(--field)', visibility: 'hidden' });
			var cars = [[last.fuel, 'var(--wbwfe-f)', T.fuelCar], [last.ev, 'var(--wbwfe-a)', T.ev]];
			var apart = Math.abs(y(last.fuel.sum) - y(last.ev.sum)) >= 16;
			cars.forEach(function (c) {
				svg(s, 'line', { x1: x(0), y1: y(c[0].buy), x2: x(n), y2: y(c[0].sum), stroke: c[1], 'stroke-width': 2.5, 'stroke-linecap': 'round' });
				svg(s, 'circle', { cx: x(n), cy: y(c[0].sum), r: 4.5, fill: c[1], stroke: 'var(--wbwfe-bg)', 'stroke-width': 2 });
				/* Names beside the line ends only where they do not collide; the legend always names both. */
				if (wide && apart) { svg(s, 'text', { x: x(n) + 10, y: y(c[0].sum) + 4, 'class': 'is-strong' }, c[2]); }
			});
			if (last.breakEven && last.breakEven <= n) {
				var bx = x(last.breakEven), by = y(last.fuel.at(last.breakEven)), left = bx - L > 78;
				svg(s, 'circle', { cx: bx, cy: by, r: 6, fill: 'var(--wbwfe-bg)', stroke: 'var(--wbwfe-t)', 'stroke-width': 2.5 });
				/* Above on the left or below on the right: the two sides the lines leave free. */
				svg(s, 'text', { x: bx + (left ? -6 : 8), y: by + (left ? -14 : 24), 'text-anchor': left ? 'end' : 'start', 'class': 'is-strong' }, T.breakEven);
			}
			var dots = cars.map(function (c) { return svg(s, 'circle', { r: 5, fill: c[1], stroke: 'var(--wbwfe-bg)', 'stroke-width': 2, visibility: 'hidden' }); });
			o.plot.textContent = '';
			o.plot.appendChild(s);
			o.plot.setAttribute('aria-label', o.label.textContent + ': ' + o.total.textContent + '. ' + o.verdict.textContent);
			chart = { x: x, y: y, cross: cross, dots: dots, tip: null, L: L, R: R };
		}

		/** Shows both cars at one year; -1 hides the box. */
		function hover(year) {
			at = year;
			if (!chart) { return; }
			var on = year >= 0 && last;
			chart.cross.setAttribute('visibility', on ? 'visible' : 'hidden');
			chart.dots.forEach(function (d) { d.setAttribute('visibility', on ? 'visible' : 'hidden'); });
			if (chart.tip) { chart.tip.remove(); chart.tip = null; }
			if (!on) { return; }
			var px = chart.x(year), tip = chart.tip = document.createElement('div'), head = document.createElement('b');
			chart.cross.setAttribute('x1', px);
			chart.cross.setAttribute('x2', px);
			tip.className = 'wbwfe-tip';
			head.textContent = year ? fill(T.yearNo, year) : T.start;
			tip.appendChild(head);
			[[T.fuelCar, last.fuel.at(year), 'wbwfe-key is-fuel'], [T.ev, last.ev.at(year), 'wbwfe-key'], [T.saved, last.fuel.at(year) - last.ev.at(year), '']].forEach(function (r, i) {
				var row = document.createElement('span'), key = document.createElement('i'), value = document.createElement('strong');
				if (r[2]) { key.className = r[2]; row.appendChild(key); chart.dots[i].setAttribute('cx', px); chart.dots[i].setAttribute('cy', chart.y(r[1])); }
				row.appendChild(document.createTextNode(r[0]));
				value.textContent = amount(r[1]);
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
				var share = (ev.clientX - o.plot.getBoundingClientRect().left - chart.L) / (width - chart.L - chart.R);
				var year = Math.max(0, Math.min(input.years, Math.round(share * input.years)));
				if (year !== at) { hover(year); }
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
				hover(at < 0 ? (move > 0 ? 0 : input.years) : Math.max(0, Math.min(input.years, at + move)));
				say(Array.prototype.map.call(chart.tip.children, function (c) { return c === chart.tip.firstChild ? c.textContent : c.childNodes[c.childNodes.length - 2].textContent + ' ' + c.lastChild.textContent; }).join(', '));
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
			var h = root.querySelector('.wbwfe-title'), name = h ? h.textContent : o.label.textContent, look = window.getComputedStyle(root);
			hover(-1);
			add('style', ':root{--wbwfe-a:' + look.getPropertyValue('--wbwfe-a') + ';--wbwfe-f:' + look.getPropertyValue('--wbwfe-f') + ';--wbwfe-bg:#fff;--wbwfe-t:#111;--line:#ddd;--field:#888}*{print-color-adjust:exact;-webkit-print-color-adjust:exact}body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}h2{font-size:16px;margin:0 0 6px;break-after:avoid}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}tr,svg{break-inside:avoid}th,td{padding:5px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:500}tr>:first-child{text-align:left}svg{display:block;width:100%;height:auto;margin:0 0 18px}svg text{font:13px system-ui,sans-serif;fill:#444}svg .is-strong{fill:#111;font-weight:600}.wbwfe-key{display:inline-block;width:18px;height:4px;margin-right:6px;background:var(--wbwfe-a);vertical-align:middle}.is-fuel{background:var(--wbwfe-f)}.big{font-size:24px;font-weight:700;margin:12px 0 0}', doc.head);
			doc.title = name;
			add('h1', name);
			add('p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add('p', o.label.textContent + ': ' + o.total.textContent).className = 'big';
			add('p', o.verdict.textContent);
			doc.body.appendChild(doc.importNode(o.yearly, true));
			if (chart) {
				add('h2', root.querySelector('.wbwfe-more-head h4').textContent);
				doc.body.appendChild(doc.importNode(o.plot.querySelector('svg'), true));
			}
			if (o.years) {
				add('h2', o.years.closest('.wbwfe-more').querySelector('h4').textContent);
				doc.body.appendChild(doc.importNode(o.years, true));
			}
			add('h2', T.inputs);
			var list = add('table');
			NUMBERS.forEach(function (k) {
				var tr = add('tr', null, list), group = f[k].closest('fieldset'), unit = f[k].parentNode.querySelector('input + .wbwfe-unit');
				var cost = f[k].parentNode.querySelector('[data-symbol]'), n = get(k) || 0;
				add('th', (group ? group.querySelector('legend').textContent + ': ' : '') + root.querySelector('label[for="' + f[k].id + '"]').textContent, tr);
				add('td', (cost ? money(n, currency(), Math.min(3, (short(n).split('.')[1] || '').length)) : f[k].value) + ' ' + (f[k + 'Unit'] ? chosen(k + 'Unit') : unit ? unit.textContent : ''), tr);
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

		/* A change of unit keeps the meaning: 15 km/L becomes 6.667 L/100 km. */
		UNITS.forEach(function (k) {
			f[k + 'Unit'].addEventListener('change', function () {
				var n = get(k);
				if (n > 0) { set(k, fromBase(k, toBase(k, n, unitWas[k]), this.value)); }
				unitWas[k] = this.value;
				update();
			});
		});
		f.extraUnit.addEventListener('change', update);
		f.currency.addEventListener('change', update);
		NUMBERS.forEach(function (k) { f[k].addEventListener('input', update); });
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			update();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});

		function restore() {
			f.currency.value = cfg.currency;
			UNITS.forEach(function (k) {
				var u = cfg.units[k];
				f[k + 'Unit'].value = unitWas[k] = u[2];
				set(k, u[1] === u[2] ? u[0] : fromBase(k, toBase(k, u[0], u[1]), u[2]));
			});
			Object.keys(cfg.plain).forEach(function (k) { set(k, Math.abs(cfg.plain[k])); });
			f.extraUnit.value = cfg.plain.extra < 0 ? 'less' : 'more';
			update();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwfe]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwfe:refresh')). */
	document.addEventListener('wbwfe:refresh', boot);
})();
