/* WBW Tire and Wheel Comparison Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var INCH = 25.4, MILE = 1609344;

	/** Width in mm, aspect ratio in percent, rim diameter in inches → every length in mm. */
	function calculate(width, ratio, rim) {
		var sidewall = width * ratio / 100, rimMm = rim * INCH, diameter = rimMm + 2 * sidewall, around = Math.PI * diameter;
		return { width: width, sidewall: sidewall, rim: rimMm, diameter: diameter, circumference: around, perKm: 1e6 / around, perMile: MILE / around };
	}

	/** Two results of calculate(): original and new. Lengths in mm, percent of the original diameter. */
	function compare(a, b) {
		var d = b.diameter - a.diameter;
		return { diameter: d, percent: d / a.diameter * 100, circumference: b.circumference - a.circumference, clearance: d / 2, speed: b.diameter / a.diameter };
	}

	/**
	 * "P225/45ZR17 91W" → { width: 225, ratio: 45, rim: 17 }.
	 * Anything else → { error: 'size' | 'inchSize' | 'noRatio' }. Keep in step with WBWTC_Core::parse_size().
	 */
	function parseSize(text) {
		var s = String(text).replace(/,/g, '.').trim().toUpperCase();
		var m = /^(?:P|LT|ST|T)?\s*(\d{2,3})\s*[\/\-\s]\s*(\d{2,3})\s*(?:[\/\-\s]|(?:[ZHVS]?R|D|B)F?)\s*(\d{1,2}(?:\.\d{1,2})?)(?:C|LT)?(?:\s.{0,40})?$/.exec(s);
		if (m) { return { width: +m[1], ratio: +m[2], rim: +m[3] }; }
		if (/^\d{2}(\.\d+)?\s*[X×*]\s*\d/.test(s)) { return { error: 'inchSize' }; }
		if (/^(?:P|LT)?\s*\d{3}\s*[ZHVS]?R\s*\d{2}(?:\D|$)/.test(s)) { return { error: 'noRatio' }; }
		return { error: 'size' };
	}

	/** "22.5" or "22,5" → 22.5. Anything that is not a plain number → NaN. */
	function parse(text) {
		var s = String(text).trim().replace(',', '.');
		return /^\d*\.?\d+$|^\d+\.$/.test(s) ? parseFloat(s) : NaN;
	}

	/** 1992.68 → "1,992.7" */
	function number(n, decimals) {
		var p = n.toFixed(decimals).split('.');
		return p[0].replace(/\B(?=(\d{3})+$)/g, ',') + (p[1] && +p[1] ? '.' + p[1].replace(/0+$/, '') : '');
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { calculate: calculate, compare: compare, parseSize: parseSize, parse: parse, number: number };
		return;
	}

	/* ---------------------------------------------------------------- drawing */

	/** Both tires on one ground line at one scale. Numbers only: no visitor text goes into the markup. */
	function draw(a, b) {
		var k = Math.min(132 / Math.max(a.diameter, b.diameter), 52 / Math.max(a.width, b.width)), ground = 150;
		var n = function (x) { return Math.round(x * 10) / 10; };
		function tire(r, x, c) {
			var R = r.diameter * k / 2, q = r.rim * k / 2, w = r.width * k, y = ground - R, cx = x + 66, fx = x + 140, i, t, s = '<g class="' + c + '">';
			s += '<circle cx="' + cx + '" cy="' + n(y) + '" r="' + n(R) + '" class="rubber"/><circle cx="' + cx + '" cy="' + n(y) + '" r="' + n(q) + '" class="rim"/>';
			for (i = 0; i < 5; i++) {
				t = (i * 72 + 54) * Math.PI / 180;
				s += '<line x1="' + cx + '" y1="' + n(y) + '" x2="' + n(cx + Math.cos(t) * q * 0.94) + '" y2="' + n(y + Math.sin(t) * q * 0.94) + '" class="spoke" stroke-width="' + n(q * 0.17) + '"/>';
			}
			s += '<circle cx="' + cx + '" cy="' + n(y) + '" r="' + n(q * 0.2) + '" class="hub"/>';
			s += '<rect x="' + fx + '" y="' + n(ground - 2 * R) + '" width="' + n(w) + '" height="' + n(2 * R) + '" rx="' + n(Math.min(w / 4, R / 3, 9)) + '" class="rubber"/>';
			for (i = 1; i < 4; i++) { s += '<line x1="' + n(fx + w * i / 4) + '" y1="' + n(ground - 2 * R + 4) + '" x2="' + n(fx + w * i / 4) + '" y2="' + (ground - 4) + '" class="groove"/>'; }
			return s + '</g>';
		}
		var top = n(ground - a.diameter * k);
		return '<svg viewBox="0 0 420 158" aria-hidden="true" focusable="false">' + tire(a, 6, 'a') + tire(b, 222, 'b') +
			'<line x1="0" y1="' + top + '" x2="420" y2="' + top + '" class="guide"/><line x1="0" y1="' + (ground + 1) + '" x2="420" y2="' + (ground + 1) + '" class="ground"/></svg>';
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWTC_I18N || {};
	var PARTS = ['width', 'ratio', 'rim'], SETS = ['a', 'b'];

	function setup(root) {
		if (root.wbwtcReady) { return; }
		root.wbwtcReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwtc'));
		var f = {}, o = {}, e = {}, rows = {}, sizeError = { a: '', b: '' }, ready = false, timer;
		root.querySelectorAll('[data-k]').forEach(function (n) { f[n.getAttribute('data-k')] = n; });
		root.querySelectorAll('[data-o]').forEach(function (n) { o[n.getAttribute('data-o')] = n; });
		root.querySelectorAll('[data-e]').forEach(function (n) { e[n.getAttribute('data-e')] = n; });
		root.querySelectorAll('[data-row]').forEach(function (n) { rows[n.getAttribute('data-row')] = n; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var fill = function (text) {
			var args = arguments;
			return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
		};

		function put(name, text) { if (o[name]) { o[name].textContent = text; } }
		function show(name, text) { o[name].textContent = text; o[name].hidden = !text; }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { put('live', text); }, 700);
		}
		function mm(n) { return number(n, 1) + ' mm'; }
		function inches(n) { return number(n / INCH, 2) + ' ' + T.in; }
		/** [length in the chosen unit, length in the other unit] */
		function both(n) { return f.unit.value === 'in' ? [inches(n), mm(n)] : [mm(n), inches(n)]; }
		/** A difference with its sign. What rounds to zero has none. */
		function signed(n, format) {
			var text = format(Math.abs(n));
			return (/[1-9]/.test(text) ? n < 0 ? '−' : '+' : '') + text;
		}
		function percent(n) { return number(n, 2) + '%'; }
		function speed(n) { return number(n, 1) + ' ' + f.speedUnit.options[f.speedUnit.selectedIndex].text; }

		function mark(k, text) {
			e[k].textContent = text;
			e[k].hidden = !text;
			if (text) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
		}

		/* A size and its three numbers follow each other: the one the visitor types in leads. */
		function fromSize(set) {
			var s = parseSize(f[set + 'size'].value);
			sizeError[set] = s.error || '';
			PARTS.forEach(function (k) { f[set + k].value = s.error ? '' : String(s[k]); });
		}
		function fromParts(set) {
			var v = PARTS.map(function (k) { return parse(f[set + k].value); });
			sizeError[set] = '';
			f[set + 'size'].value = v.every(function (n) { return n > 0; }) ? v[0] + '/' + v[1] + 'R' + v[2] : '';
		}

		/** Checks one tire. Returns its measurements, or null. */
		function read(set) {
			var v = {}, bad = !!sizeError[set];
			PARTS.forEach(function (k) {
				var limit = cfg.limits[k], wrong;
				v[k] = parse(f[set + k].value);
				wrong = !sizeError[set] && !(v[k] >= limit[0] && v[k] <= limit[1]);
				mark(set + k, wrong ? fill(T[k], limit[0], limit[1]) : '');
				bad = bad || wrong;
			});
			mark(set + 'size', sizeError[set] ? T[sizeError[set]] : '');
			if (bad) { return null; }
			var r = calculate(v.width, v.ratio, v.rim);
			r.unusual = v.width % 5 || v.ratio % 5;
			r.name = v.width + '/' + v.ratio + 'R' + v.rim;
			return r;
		}

		function row(key, values) {
			[].forEach.call(rows[key].cells, function (cell, i) { if (i) { cell.textContent = values ? values[i - 1] : '—'; } });
		}

		function update() {
			var a = read('a'), b = read('b'), limit = cfg.limits.speed, v = parse(f.speed.value), fast = v >= limit[0] && v <= limit[1];
			var mph = f.speedUnit.value === 'mph', revs = mph ? 'perMile' : 'perKm';
			mark('speed', fast ? '' : fill(T.speed, limit[0], limit[1]));
			ready = !!(a && b && fast);
			root.classList.toggle('is-empty', !ready);
			if (act('print')) { act('print').disabled = !ready; }
			rows.revs.cells[0].textContent = T[revs];
			o.verdict.classList.remove('is-over');
			if (!ready) {
				['percent', 'real', 'clearance'].forEach(function (k) { put(k, '—'); });
				['summary', 'realText', 'clearance2', 'aname', 'bname'].forEach(function (k) { put(k, ''); });
				Object.keys(rows).forEach(function (k) { row(k, null); });
				if (o.drawing) { o.drawing.innerHTML = ''; }
				show('verdict', '');
				show('note', T.fix);
				say(T.fix);
				return;
			}
			var d = compare(a, b), diff = v * d.speed - v, first = function (n) { return both(n)[0]; }, second = function (n) { return both(n)[1]; };
			var over = Math.abs(d.percent) > cfg.limit + 1e-9, sum = both(Math.abs(d.diameter)), move = /[1-9]/.test(mm(Math.abs(d.diameter)));
			put('percent', signed(d.percent, percent));
			put('summary', move ? fill(d.diameter > 0 ? T.taller : T.shorter, sum[0] + ' (' + sum[1] + ')') : T.same);
			show('verdict', fill(over ? T.over : T.within, percent(cfg.limit)));
			o.verdict.classList.toggle('is-over', over);
			show('note', a.unusual || b.unusual ? T.unusual : '');
			put('real', speed(v * d.speed));
			put('realText', fill(T.real, speed(v), speed(v * d.speed)) + ' ' + (/[1-9]/.test(speed(Math.abs(diff))) ? fill(diff > 0 ? T.faster : T.slower, speed(Math.abs(diff))) : T.exact));
			put('clearance', signed(d.clearance, first));
			put('clearance2', signed(d.clearance, second));
			put('aname', a.name);
			put('bname', b.name);
			if (o.drawing) { o.drawing.innerHTML = draw(a, b); }
			row('diameter', [first(a.diameter), first(b.diameter), signed(d.diameter, first) + ' (' + signed(d.percent, percent) + ')']);
			row('circumference', [first(a.circumference), first(b.circumference), signed(d.circumference, first) + ' (' + signed(d.percent, percent) + ')']);
			row('sidewall', [first(a.sidewall), first(b.sidewall), signed(b.sidewall - a.sidewall, first)]);
			row('width', [first(a.width), first(b.width), signed(b.width - a.width, first)]);
			row('rim', [inches(a.rim), inches(b.rim), signed(b.rim - a.rim, inches)]);
			row('revs', [number(a[revs], 1), number(b[revs], 1), signed(b[revs] - a[revs], function (n) { return number(n, 1); })]);
			say(T.headline + ': ' + o.percent.textContent + '. ' + o.summary.textContent + ' ' + o.verdict.textContent);
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (parent, tag, text) { var n = doc.createElement(tag); if (text != null) { n.textContent = text; } parent.appendChild(n); return n; };
			var h = root.querySelector('.wbwtc-title'), name = h ? h.textContent : T.headline;
			add(doc.head, 'style', 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}th,td{padding:6px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:600}tr>:first-child{text-align:left}caption{display:none}.big{font-size:24px;font-weight:700;margin:12px 0 0}');
			doc.title = name;
			add(doc.body, 'h1', name);
			add(doc.body, 'p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add(doc.body, 'p', T.headline + ': ' + o.percent.textContent).className = 'big';
			add(doc.body, 'p', o.summary.textContent);
			add(doc.body, 'p', o.verdict.textContent);
			var table = root.querySelector('.wbwtc-table').cloneNode(true);
			var sizes = add(table.tBodies[0], 'tr');
			table.tBodies[0].insertBefore(sizes, table.tBodies[0].firstChild);
			add(sizes, 'th', root.querySelector('label[for="' + f.asize.id + '"]').textContent);
			add(sizes, 'td', f.asize.value);
			add(sizes, 'td', f.bsize.value);
			add(sizes, 'td', '');
			doc.body.appendChild(table);
			add(doc.body, 'p', o.realText.textContent);
			add(doc.body, 'p', root.querySelectorAll('.wbwtc-tiles dt')[1].textContent + ': ' + o.clearance.textContent + ' (' + o.clearance2.textContent + ')');
			if (o.disclaimer) { add(doc.body, 'p', o.disclaimer.textContent); }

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

		SETS.forEach(function (set) {
			f[set + 'size'].addEventListener('input', function () { fromSize(set); update(); });
			PARTS.forEach(function (k) { f[set + k].addEventListener('input', function () { fromParts(set); update(); }); });
		});
		f.speed.addEventListener('input', update);
		f.unit.addEventListener('change', update);
		f.speedUnit.addEventListener('change', update);
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});

		function restore() {
			var s = cfg.start;
			f.unit.value = s.unit;
			f.speedUnit.value = s.speedUnit;
			f.speed.value = String(s.speed);
			SETS.forEach(function (set) {
				PARTS.forEach(function (k) { f[set + k].value = String(s[set][k]); });
				fromParts(set);
			});
			update();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwtc]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwtc:refresh')). */
	document.addEventListener('wbwtc:refresh', boot);
})();
