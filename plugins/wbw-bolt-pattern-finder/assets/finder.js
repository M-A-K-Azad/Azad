/* WBW Bolt Pattern Finder. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var INCH = 25.4;

	/** Distance between two neighbouring bolts ÷ bolt circle diameter. */
	function ratio(lugs) { return Math.sin(Math.PI / lugs); }

	/** Bolt count and bolt circle diameter (mm) → distances between bolt centres in mm. */
	function calculate(lugs, bcd) {
		return { next: bcd * ratio(lugs), far: lugs % 2 ? bcd * Math.cos(Math.PI / (2 * lugs)) : bcd };
	}

	/** "5x114.3", "5 × 114,3 mm" or "5x4.5" → [5, 114.3]; anything else → null. Up to 20 without a unit is inches. Keep in step with WBWBP_Core::parse(). */
	function parse(text) {
		var m = /^\s*([34568])\s*[x×*]\s*(\d{1,3}(?:\.\d+)?)\s*(mm|in|")?\s*$/i.exec(String(text).replace(/,/g, '.'));
		if (!m) { return null; }
		var n = parseFloat(m[2]), unit = (m[3] || '').toLowerCase();
		if (unit ? unit !== 'mm' : n <= 20) { n *= INCH; }
		n = Math.floor(n * 100 + 0.5 + 1e-6) / 100;
		return n >= 50 && n <= 400 ? [+m[1], n] : null;
	}

	/** 114.30 → "114.3" */
	function number(n, decimals) {
		return (n + 1e-9).toFixed(decimals).replace(/\.?0+$/, '');
	}

	/** Search text in one spelling: "5 × 114,3" and "5X114.3" are the same. */
	function plain(text) {
		return String(text).toLowerCase().replace(/(\d),(?=\d)/g, '$1.').replace(/(\d)\s*[x×*]\s*(?=\d)/g, '$1x').replace(/\s+/g, ' ').trim();
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { calculate: calculate, ratio: ratio, parse: parse, number: number, plain: plain };
		return;
	}
	window.WBWBP = { parse: parse, number: number, plain: plain };

	/* ---------------------------------------------------------------- drawing */

	/** The bolt holes seen from the front, one hole at the top. Numbers only: no visitor text goes into the markup. */
	function draw(lugs, bcd) {
		var S = 320, k = (S / 2 - 12) / (bcd / 2 + 24), c = S / 2, r = bcd / 2 * k, holes = '', i;
		var n = function (x) { return Math.round(x * 10) / 10; };
		var at = function (i) { var a = 2 * Math.PI * i / lugs - Math.PI / 2; return [n(c + r * Math.cos(a)), n(c + r * Math.sin(a))]; };
		var ring = function (radius, cls) { return '<circle class="' + cls + '" cx="' + c + '" cy="' + c + '" r="' + n(radius) + '"/>'; };
		var line = function (a, b, cls) { return '<line class="' + cls + '" x1="' + a[0] + '" y1="' + a[1] + '" x2="' + b[0] + '" y2="' + b[1] + '"/>'; };
		for (i = 0; i < lugs; i++) { holes += '<circle class="hole" cx="' + at(i)[0] + '" cy="' + at(i)[1] + '" r="' + n(7 * k) + '"/>'; }
		return '<svg viewBox="0 0 ' + S + ' ' + S + '" aria-hidden="true" focusable="false">' +
			ring(r + 24 * k, 'plate') + ring(r * 0.5, 'bore') + ring(r, 'circle') + holes +
			line([c, n(c - r)], [c, n(c + r)], 'bcd') + line(at(0), at(1), 'next') + '</svg>';
	}

	/* ---------------------------------------------------------------- finder */

	var T = window.WBWBP_I18N || {}, STEP = 10;

	function setup(root) {
		if (root.wbwbpReady) { return; }
		root.wbwbpReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwbp'));
		var f = {}, o = {}, timer, bcd = cfg.start.bcd;
		root.querySelectorAll('[data-k]').forEach(function (n) { f[n.getAttribute('data-k')] = n; });
		root.querySelectorAll('[data-o]').forEach(function (n) { o[n.getAttribute('data-o')] = n; });
		var radios = [].slice.call(root.querySelectorAll('input[type=radio]'));
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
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
		function lugs() { return +radios.filter(function (r) { return r.checked; })[0].value; }
		function inch() { return f.unit.value === 'in'; }
		function between() { return f.mode.value === 'next'; }
		/** What the field holds ÷ bolt circle diameter in mm. */
		function factor() { return (between() ? ratio(lugs()) : 1) / (inch() ? INCH : 1); }
		/* A pattern worked out from a measurement is not known to a hundredth of a millimeter. */
		function mm(n) { return number(n, between() ? 1 : 2); }
		function lengths(n, decimals) {
			var a = number(n, decimals) + ' mm', b = number(n / INCH, 2) + ' ' + T.in;
			return inch() ? [b, a] : [a, b];
		}

		function write() { f.size.value = number(bcd * factor(), inch() ? 3 : 2); }
		function read() {
			var t = f.size.value.replace(',', '.').trim();
			bcd = /^(\d+\.?\d*|\.\d+)$/.test(t) ? parseFloat(t) / factor() : NaN;
			/* Undo the rounding of the inch and centre-to-centre values shown in the field. */
			if (cfg.sizes[lugs()]) {
				cfg.sizes[lugs()].forEach(function (s) { if (number(s * factor(), inch() ? 3 : 2) === t) { bcd = s; } });
			}
		}

		function common() {
			if (!f.common) { return; }
			var list = cfg.sizes[lugs()] || [], n = lugs();
			while (f.common.options.length > 1) { f.common.remove(1); }
			list.forEach(function (s) {
				f.common.add(new Option(n + 'x' + number(s, 2) + ' (' + n + 'x' + number(s / INCH, 2) + ' ' + T.in + ')', s));
			});
			f.common.disabled = !list.length;
		}

		function update() {
			var ok = bcd >= 50 - 1e-6 && bcd <= 400 + 1e-6, n = lugs(), k = factor(), p = inch() ? 100 : 10;
			o.sizeError.textContent = ok ? '' : fill(T.value, Math.ceil(50 * k * p - 1e-6) / p, Math.floor(400 * k * p + 1e-6) / p, inch() ? T.in : 'mm');
			o.sizeError.hidden = ok;
			if (ok) { f.size.removeAttribute('aria-invalid'); } else { f.size.setAttribute('aria-invalid', 'true'); }
			root.classList.toggle('is-empty', !ok);
			if (act('print')) { act('print').disabled = !ok; }
			if (f.common) { f.common.value = ''; }
			put('unit', inch() ? T.in : 'mm');
			if (!ok) {
				['pattern', 'bcd', 'next', 'far'].forEach(function (x) { put(x, '—'); });
				['other', 'bcdOther', 'nextOther', 'farOther', 'drawBcd', 'drawNext'].forEach(function (x) { put(x, ''); });
				if (o.drawing) { o.drawing.innerHTML = ''; }
				show('note', '');
				say(o.sizeError.textContent);
				return;
			}
			var d = calculate(n, bcd), metric = n + 'x' + mm(bcd), imperial = n + 'x' + number(bcd / INCH, 2);
			var B = lengths(bcd, between() ? 1 : 2), N = lengths(d.next, 1), F = lengths(d.far, 1);
			put('pattern', inch() ? imperial : metric);
			put('other', inch() ? fill(T.metric, metric) : fill(T.imperial, imperial));
			put('bcd', B[0]); put('bcdOther', B[1]);
			put('next', N[0]); put('nextOther', N[1]);
			put('far', F[0]); put('farOther', F[1]);
			put('farLabel', n % 2 ? T.furthest : T.opposite);
			if (o.drawing) { o.drawing.innerHTML = draw(n, bcd); }
			put('drawBcd', B[0]); put('drawNext', N[0]);

			var near = [], exact = false;
			(cfg.sizes[n] || []).forEach(function (s) {
				if (Math.abs(s - bcd) < 0.005) { exact = true; if (f.common) { f.common.value = s; } } else if (Math.abs(s - bcd) <= 3) { near.push(s); }
			});
			near.sort(function (a, b) { return Math.abs(a - bcd) - Math.abs(b - bcd); });
			show('note', near.length ? fill(exact ? T.similar : T.nearest, near.slice(0, 4).map(function (s) { return n + 'x' + number(s, 2); }).join(', ')) : '');
			say(T.headline + ' ' + o.pattern.textContent + '. ' + o.other.textContent);
		}

		function set(count, size) {
			radios.forEach(function (r) { r.checked = +r.value === count; });
			common();
			bcd = size;
			write();
			update();
		}

		/** Prints only the result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (tag, text) { var n = doc.createElement(tag); n.textContent = text; doc.body.appendChild(n); return n; };
			var h = root.querySelector('.wbwbp-title'), name = h ? h.textContent : T.headline;
			var style = doc.createElement('style');
			style.textContent = 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}p{margin:0 0 10px}.big{font-size:26px;font-weight:700;margin:14px 0 0}';
			doc.head.appendChild(style);
			doc.title = name;
			add('h1', name);
			add('p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add('p', T.headline + ': ' + o.pattern.textContent).className = 'big';
			add('p', o.other.textContent);
			root.querySelectorAll('.wbwbp-tiles>div').forEach(function (t) {
				add('p', t.querySelector('dt').textContent + ': ' + t.querySelector('b').textContent + ' (' + t.querySelector('small').textContent + ')');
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

		/* The reference list: the server prints every entry, this only searches and shortens it. */
		function reference() {
			var rows = [].map.call(root.querySelectorAll('.wbwbp-table tbody tr'), function (tr) {
				var p = parse(tr.getAttribute('data-p'));
				return { tr: tr, text: plain([].map.call(tr.cells, function (c) { return c.textContent; }).join(' ') + ' ' + p[0] + 'x' + number(p[1] / INCH, 2)) };
			}), max = STEP;
			function list() {
				var words = plain(f.search.value).split(' '), found = 0;
				rows.forEach(function (r) {
					var hit = words.every(function (w) { return r.text.indexOf(w) > -1; });
					found += hit ? 1 : 0;
					r.tr.hidden = !hit || found > max;
				});
				put('found', found ? fill(T.found, Math.min(found, max), found) : T.none);
				root.querySelector('.wbwbp-table').hidden = !found;
				act('more').hidden = found <= max;
			}
			f.search.addEventListener('input', function () { max = STEP; list(); });
			f.search.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); } });
			act('more').addEventListener('click', function () { max += STEP * 2; list(); });
			root.querySelector('.wbwbp-table').addEventListener('click', function (ev) {
				var b = ev.target.closest('button'), p = b && parse(b.closest('tr').getAttribute('data-p'));
				if (p) { set(p[0], p[1]); o.out.focus(); o.out.scrollIntoView({ block: 'nearest' }); }
			});
			list();
			root.querySelector('.wbwbp-table').classList.add('is-on');
		}

		function restore() {
			f.unit.value = cfg.start.unit;
			f.mode.value = 'bcd';
			set(cfg.start.lugs, cfg.start.bcd);
		}
		radios.forEach(function (r) {
			r.addEventListener('change', function () {
				common();
				if (between()) { read(); }
				update();
			});
		});
		f.size.addEventListener('input', function () { read(); update(); });
		[f.unit, f.mode].forEach(function (n) {
			n.addEventListener('change', function () { if (bcd >= 50 && bcd <= 400) { write(); } else { read(); } update(); });
		});
		if (f.common) { f.common.addEventListener('change', function () { if (f.common.value) { set(lugs(), +f.common.value); } }); }
		root.querySelector('form').addEventListener('submit', function (ev) {
			ev.preventDefault();
			(f.size.hasAttribute('aria-invalid') ? f.size : o.out).focus();
		});
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		if (f.search) { reference(); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwbp]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the finder later: document.dispatchEvent(new Event('wbwbp:refresh')). */
	document.addEventListener('wbwbp:refresh', boot);
})();
