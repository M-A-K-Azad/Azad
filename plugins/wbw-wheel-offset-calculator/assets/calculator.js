/* WBW Wheel Offset Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var INCH = 25.4;

	/**
	 * Width in inches, offset in mm → lengths in mm, measured from the mounting face.
	 * A positive offset puts the mounting face on the outer side of the wheel's centre line.
	 */
	function calculate(width, offset) {
		var half = width * INCH / 2;
		return { width: width * INCH, offset: offset, inner: half + offset, outer: half - offset };
	}

	/** Original and new wheel. outer and position: + is outward. clearance: + is more room inside. */
	function compare(a, b) {
		return { outer: b.outer - a.outer, clearance: a.inner - b.inner, position: a.offset - b.offset, width: b.width - a.width };
	}

	/** "8.5", "8,5J", "ET35" or "−12" → number. Anything else → NaN. Keep in step with WBWWO_Core::number(). */
	function parse(text) {
		var m = /^\s*(?:ET)?\s*([+-]?(?:\d+\.?\d*|\.\d+))\s*(?:JJ?)?\s*$/i.exec(String(text).replace(/,/g, '.').replace(/[−–]/g, '-'));
		return m ? parseFloat(m[1]) : NaN;
	}

	/** 1992.68 → "1,992.7" */
	function number(n, decimals) {
		var p = (n + 1e-9).toFixed(decimals).split('.'); /* 142.95 is stored as 142.9499…: round it up like on paper. */
		return p[0].replace(/\B(?=(\d{3})+$)/g, ',') + (p[1] && +p[1] ? '.' + p[1].replace(/0+$/, '') : '');
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { calculate: calculate, compare: compare, parse: parse, number: number };
		return;
	}

	/* ---------------------------------------------------------------- drawing */

	/**
	 * A cut through both wheels, bolted to the same hub: the original is the upper half, the new one the lower half.
	 * Left is the suspension side. Numbers only: no visitor text goes into the markup.
	 */
	function draw(a, b, rim) {
		var R = rim * INCH / 2, lip = 16, pad = 14, W = 420, H = 300;
		var left = Math.max(a.inner, b.inner, 45), right = Math.max(a.outer, b.outer, 30);
		var k = Math.min((W - 2 * pad) / (left + right), (H / 2 - pad) / (R + lip));
		var face = (W - (left + right) * k) / 2 + left * k, axis = H / 2;
		var hubR = Math.min(72, R * 0.45);
		var n = function (x) { return Math.round(x * 10) / 10; };
		var X = function (x) { return n(face + x * k); };
		/** up: 1 for the upper half, -1 for the lower half. x is measured from the mounting face, + is outward. */
		function half(w, up, c) {
			var Y = function (y) { return n(axis - up * y * k); };
			var shape = function (points, cls) { return '<path class="' + cls + '" d="M' + points.map(function (p) { return X(p[0]) + ' ' + Y(p[1]); }).join('L') + 'Z"/>'; };
			var i = -w.inner, o = w.outer, t = Math.min(13, R * 0.12), span = o - i, end = Math.max(i + 14, o - Math.min(16, span * 0.15)), thick = Math.min(26, span * 0.3);
			return '<g class="' + c + '">' +
				shape([[i, R + lip], [i + 7, R + lip], [i + 7, R], [o - 7, R], [o - 7, R + lip], [o, R + lip], [o, R - t], [i, R - t]], 'metal') +
				shape([[end - thick * 0.7, R - t], [end, R - t], [thick, hubR * 0.8], [0, hubR]], 'metal') +
				shape([[0, 0], [thick, 0], [thick, hubR * 0.8], [0, hubR]], 'metal') + '</g>';
		}
		function edge(from, to) {
			var x = Math.min(from, to), w = n(Math.abs(to - from) * k);
			return w > 0.2 ? '<rect class="move" x="' + X(x) + '" y="' + axis + '" width="' + w + '" height="' + n((R + lip) * k) + '"/>' : '';
		}
		function line(x, y1, y2, c) { return '<line class="' + c + '" x1="' + X(x) + '" x2="' + X(x) + '" y1="' + n(y1) + '" y2="' + n(y2) + '"/>'; }
		var tall = (R + lip) * k;
		return '<svg viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true" focusable="false">' +
			edge(-a.inner, -b.inner) + edge(a.outer, b.outer) +
			'<rect class="hub" x="' + X(-32) + '" y="' + n(axis - hubR * k) + '" width="' + n(32 * k) + '" height="' + n(2 * hubR * k) + '"/>' +
			half(a, 1, 'a') + half(b, -1, 'b') +
			line(-a.inner, axis - tall, axis + tall, 'guide') + line(a.outer, axis - tall, axis + tall, 'guide') +
			line(0, 4, H - 4, 'face') + '<line class="axis" x1="0" x2="' + W + '" y1="' + axis + '" y2="' + axis + '"/></svg>';
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWWO_I18N || {};
	var FIELDS = { awidth: 'width', aoffset: 'offset', bwidth: 'width', boffset: 'offset', rim: 'rim' };

	function setup(root) {
		if (root.wbwwoReady) { return; }
		root.wbwwoReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwwo'));
		var f = {}, o = {}, e = {}, rows = {}, timer;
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
		function real(text) { return /[1-9]/.test(text); }
		/** A length with the minus sign that belongs to it. What rounds to zero has none. */
		function minus(n, format) { var t = format(Math.abs(n)); return (n < 0 && real(t) ? '−' : '') + t; }
		function mm(n) { return minus(n, function (x) { return number(x, 1) + ' mm'; }); }
		function inches(n) { return minus(n, function (x) { return number(x / INCH, 2) + ' ' + T.in; }); }
		/** [length in the chosen unit, length in the other unit] */
		function both(n) { return f.unit.value === 'in' ? [inches(n), mm(n)] : [mm(n), inches(n)]; }
		function plus(n, text) { return (n > 0 && real(text) ? '+' : '') + text; }
		function signed(n) { return plus(n, both(n)[0]); }
		function pair(n) { var b = both(Math.abs(n)); return b[0] + ' (' + b[1] + ')'; }
		/** One of three texts: positive, negative or no visible change. */
		function pick(n, up, down, none) { return real(mm(n)) ? fill(n > 0 ? up : down, pair(n)) : none; }

		function mark(k, text) {
			e[k].textContent = text;
			e[k].hidden = !text;
			if (text) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
		}

		function row(key, values) {
			[].forEach.call(rows[key].cells, function (cell, i) { if (i) { cell.textContent = values ? values[i - 1] : '—'; } });
		}

		function update() {
			var v = {}, ready = true;
			Object.keys(FIELDS).forEach(function (k) {
				var limit = cfg.limits[FIELDS[k]], good;
				v[k] = parse(f[k].value);
				good = v[k] >= limit[0] && v[k] <= limit[1];
				mark(k, good ? '' : fill(T[FIELDS[k]], limit[0], limit[1]));
				ready = ready && good;
			});
			root.classList.toggle('is-empty', !ready);
			if (act('print')) { act('print').disabled = !ready; }
			if (!ready) {
				['outer', 'inner', 'position', 'width'].forEach(function (k) { put(k, '—'); put(k + 'Text', ''); });
				put('aname', '');
				put('bname', '');
				Object.keys(rows).forEach(function (k) { row(k, null); });
				if (o.drawing) { o.drawing.innerHTML = ''; }
				show('note', T.fix);
				say(T.fix);
				return;
			}
			var a = calculate(v.awidth, v.aoffset), b = calculate(v.bwidth, v.boffset), d = compare(a, b);
			var name = function (w, et) { return number(w, 2) + ' × ' + number(v.rim, 2) + ' ET' + minus(et, function (x) { return number(x, 1); }); };
			put('outer', signed(d.outer));
			put('outerText', pick(d.outer, T.out, T.inward, T.same));
			put('inner', signed(d.clearance));
			put('innerText', pick(d.clearance, T.more, T.less, T.sameIn));
			put('position', signed(d.position));
			put('positionText', pick(d.position, T.moveOut, T.moveIn, T.moveNot));
			put('width', signed(d.width));
			put('widthText', pick(d.width, T.wider, T.narrower, T.equal));
			show('note', a.inner < 0 || a.outer < 0 || b.inner < 0 || b.outer < 0 ? T.unusual : '');
			put('aname', name(v.awidth, v.aoffset));
			put('bname', name(v.bwidth, v.boffset));
			if (o.drawing) { o.drawing.innerHTML = draw(a, b, v.rim); }
			/* Wheels are sold by width in inches and offset in mm, so these two rows keep those units. */
			row('width', [inches(a.width), inches(b.width), plus(d.width, inches(d.width))]);
			row('offset', [mm(a.offset), mm(b.offset), plus(-d.position, mm(-d.position))]);
			row('inner', [both(a.inner)[0], both(b.inner)[0], signed(-d.clearance)]);
			row('outer', [both(a.outer)[0], both(b.outer)[0], signed(d.outer)]);
			say(o.outerText.textContent + ' ' + o.innerText.textContent);
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (parent, tag, text) { var n = doc.createElement(tag); if (text != null) { n.textContent = text; } parent.appendChild(n); return n; };
			var h = root.querySelector('.wbwwo-title'), name = h ? h.textContent : T.headline;
			add(doc.head, 'style', 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}th,td{padding:6px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:600}tr>:first-child{text-align:left}caption{display:none}.big{font-size:24px;font-weight:700;margin:12px 0 0}');
			doc.title = name;
			add(doc.body, 'h1', name);
			add(doc.body, 'p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add(doc.body, 'p', T.headline + ': ' + o.outer.textContent).className = 'big';
			add(doc.body, 'p', o.outerText.textContent);
			['inner', 'position', 'width'].forEach(function (k) {
				add(doc.body, 'p', o[k].parentNode.parentNode.querySelector('dt').textContent + ': ' + o[k].textContent + '. ' + o[k + 'Text'].textContent);
			});
			doc.body.appendChild(root.querySelector('.wbwwo-table').cloneNode(true));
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

		function restore() {
			Object.keys(cfg.start).forEach(function (k) { f[k].value = String(cfg.start[k]); });
			update();
		}
		Object.keys(FIELDS).forEach(function (k) { f[k].addEventListener('input', update); });
		f.unit.addEventListener('change', update);
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwwo]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwwo:refresh')). */
	document.addEventListener('wbwwo:refresh', boot);
})();
