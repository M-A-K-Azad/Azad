/* WBW Tire Size Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var INCH = 25.4, MILE = 1609344;

	/** Width in mm, aspect ratio in percent, rim diameter in inches → every length in mm. */
	function calculate(width, ratio, rim) {
		var sidewall = width * ratio / 100, rimMm = rim * INCH, diameter = rimMm + 2 * sidewall, around = Math.PI * diameter;
		return { width: width, sidewall: sidewall, rim: rimMm, diameter: diameter, circumference: around, perKm: 1e6 / around, perMile: MILE / around };
	}

	/**
	 * "P225/45ZR17 91W" → { width: 225, ratio: 45, rim: 17 }.
	 * Anything else → { error: 'size' | 'inchSize' | 'noRatio' }. Keep in step with WBWTS_Core::parse_size().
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
		module.exports = { calculate: calculate, parseSize: parseSize, parse: parse, number: number };
		return;
	}

	/* ---------------------------------------------------------------- drawing */

	/** Side view and front view at the same scale. Numbers only: no visitor text goes into the markup. */
	function draw(r) {
		var k = Math.min(200 / r.diameter, 118 / r.width), R = r.diameter * k / 2, q = r.rim * k / 2, w = r.width * k, cx = 148, cy = 112, fx = 340, i, a;
		var n = function (x) { return Math.round(x * 10) / 10; };
		var line = function (x1, y1, x2, y2, c) { return '<line x1="' + n(x1) + '" y1="' + n(y1) + '" x2="' + n(x2) + '" y2="' + n(y2) + '" class="' + c + '"/>'; };
		var tag = function (x, y, t) { return '<circle cx="' + n(x) + '" cy="' + n(y) + '" r="13" class="t"/><text x="' + n(x) + '" y="' + n(y + 6) + '">' + t + '</text>'; };
		var s = '<svg viewBox="0 0 412 254" aria-hidden="true" focusable="false">';
		s += '<circle cx="' + cx + '" cy="' + cy + '" r="' + n(R) + '" class="rubber"/><circle cx="' + cx + '" cy="' + cy + '" r="' + n(q) + '" class="rim"/>';
		for (i = 0; i < 5; i++) {
			a = (i * 72 + 54) * Math.PI / 180;
			s += '<line x1="' + cx + '" y1="' + cy + '" x2="' + n(cx + Math.cos(a) * q * 0.94) + '" y2="' + n(cy + Math.sin(a) * q * 0.94) + '" class="spoke" stroke-width="' + n(q * 0.17) + '"/>';
		}
		s += '<circle cx="' + cx + '" cy="' + cy + '" r="' + n(q * 0.2) + '" class="hub"/>';
		/* Front view */
		s += '<rect x="' + n(fx - w / 2) + '" y="' + n(cy - R) + '" width="' + n(w) + '" height="' + n(2 * R) + '" rx="' + n(Math.min(w / 4, R / 3, 16)) + '" class="rubber"/>';
		for (i = 1; i < 5; i++) { s += line(fx - w / 2 + w * i / 5, cy - R + 5, fx - w / 2 + w * i / 5, cy + R - 5, 'groove'); }
		/* D: overall diameter, left of the side view */
		s += line(16, cy - R, cx, cy - R, 'guide') + line(16, cy + R, cx, cy + R, 'guide') + line(22, cy - R, 22, cy + R, 'dim') + tag(22, cy, 'D');
		/* C: rim diameter, below */
		s += line(cx - q, cy, cx - q, 240, 'guide') + line(cx + q, cy, cx + q, 240, 'guide') + line(cx - q, 236, cx + q, 236, 'dim') + tag(cx, 236, 'C');
		/* B: sidewall, right of the side view */
		s += line(cx, cy - R, cx + 112, cy - R, 'guide') + line(cx, cy - q, cx + 112, cy - q, 'guide') + line(cx + 108, cy - R, cx + 108, cy - q, 'dim') + tag(cx + 108, Math.max(cy - q + 16, cy - R + 32), 'B');
		/* A: width, below the front view */
		s += line(fx - w / 2, cy, fx - w / 2, 240, 'guide') + line(fx + w / 2, cy, fx + w / 2, 240, 'guide') + line(fx - w / 2, 236, fx + w / 2, 236, 'dim') + tag(fx, 236, 'A');
		return s + '</svg>';
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWTS_I18N || {};
	var NUMBERS = ['width', 'ratio', 'rim'], LENGTHS = ['diameter', 'sidewall', 'circumference'];

	function setup(root) {
		if (root.wbwtsReady) { return; }
		root.wbwtsReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwts'));
		var f = {}, o = {}, e = {}, x = {}, last = null, timer;
		root.querySelectorAll('[data-k]').forEach(function (n) { f[n.getAttribute('data-k')] = n; });
		root.querySelectorAll('[data-o]').forEach(function (n) { o[n.getAttribute('data-o')] = n; });
		root.querySelectorAll('[data-e]').forEach(function (n) { e[n.getAttribute('data-e')] = n; });
		root.querySelectorAll('[data-x]').forEach(function (n) { x[n.getAttribute('data-x')] = n; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var fill = function (text) {
			var args = arguments;
			return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
		};

		function put(name, text) { if (o[name]) { o[name].textContent = text; } }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { put('live', text); }, 700);
		}
		function mm(n) { return number(n, 1) + ' mm'; }
		function inches(n) { return number(n / INCH, 2) + ' ' + T.in; }
		function both(n) { return f.unit.value === 'in' ? [inches(n), mm(n)] : [mm(n), inches(n)]; }

		function mark(k, text) {
			e[k].textContent = text;
			e[k].hidden = !text;
			if (text) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
		}

		/* The size and the three numbers follow each other: the one the visitor types in leads. */
		function fromSize() {
			var s = parseSize(f.size.value);
			NUMBERS.forEach(function (k) { f[k].value = s.error ? '' : String(s[k]); });
			update(s.error);
		}
		function fromNumbers() {
			var ok = NUMBERS.every(function (k) { return parse(f[k].value) > 0; });
			f.size.value = ok ? parse(f.width.value) + '/' + parse(f.ratio.value) + 'R' + parse(f.rim.value) : '';
			update('');
		}

		function update(sizeError) {
			var v = {}, bad = false;
			NUMBERS.forEach(function (k) {
				var limit = cfg.limits[k];
				v[k] = parse(f[k].value);
				var wrong = !sizeError && !(v[k] >= limit[0] && v[k] <= limit[1]);
				mark(k, wrong ? fill(T[k], limit[0], limit[1]) : '');
				bad = bad || wrong;
			});
			mark('size', sizeError ? T[sizeError] : '');
			last = bad || sizeError ? null : calculate(v.width, v.ratio, v.rim);
			show(v);
		}

		function show(v) {
			var note = !last ? T.fix : v.width % 5 || v.ratio % 5 ? T.unusual : '';
			root.classList.toggle('is-empty', !last);
			put('note', note);
			o.note.hidden = !note;
			if (act('print')) { act('print').disabled = !last; }
			LENGTHS.forEach(function (k) {
				var t = last ? both(last[k]) : ['—', ''];
				put(k, t[0]);
				put(k + '2', t[1]);
			});
			put('perKm', last ? number(last.perKm, 1) : '—');
			put('perMile', last ? number(last.perMile, 1) : '—');
			if (o.drawing) { o.drawing.innerHTML = last ? draw(last) : ''; }
			Object.keys(x).forEach(function (k) {
				x[k].textContent = !last ? '' : k === 'revs' ? number(last.perKm, 1) + ' / km, ' + number(last.perMile, 1) + ' / mi' : k === 'rim' ? inches(last.rim) + ' (' + mm(last.rim) + ')' : both(last[k]).join(' (') + ')';
			});
			say(last ? T.diameter + ': ' + o.diameter.textContent : T.fix);
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (parent, tag, text) { var n = doc.createElement(tag); if (text != null) { n.textContent = text; } parent.appendChild(n); return n; };
			var line = function (table, label, value) { var tr = add(table, 'tr'); add(tr, 'th', label); add(tr, 'td', value); };
			var h = root.querySelector('.wbwts-title'), name = h ? h.textContent : T.printed;
			add(doc.head, 'style', 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}th,td{padding:6px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:500;text-align:left}.big{font-size:26px;font-weight:700;margin:12px 0 0}');
			doc.title = name;
			add(doc.body, 'h1', name);
			add(doc.body, 'p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add(doc.body, 'p', T.printed + ': ' + f.size.value).className = 'big';
			var table = add(doc.body, 'table');
			line(table, T.diameter, o.diameter.textContent + ' (' + o.diameter2.textContent + ')');
			root.querySelectorAll('.wbwts-tiles > div').forEach(function (d) {
				var small = d.querySelector('small');
				line(table, d.querySelector('dt').textContent, d.querySelector('b').textContent + (small ? ' (' + small.textContent + ')' : ''));
			});
			NUMBERS.forEach(function (k) {
				line(table, root.querySelector('label[for="' + f[k].id + '"]').textContent, f[k].value + ' ' + f[k].nextElementSibling.textContent);
			});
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

		f.size.addEventListener('input', fromSize);
		NUMBERS.forEach(function (k) { f[k].addEventListener('input', fromNumbers); });
		f.unit.addEventListener('change', function () { show({ width: parse(f.width.value), ratio: parse(f.ratio.value) }); });
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});

		function restore() {
			f.unit.value = cfg.start.unit;
			NUMBERS.forEach(function (k) { f[k].value = String(cfg.start[k]); });
			fromNumbers();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwts]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwts:refresh')). */
	document.addEventListener('wbwts:refresh', boot);
})();
