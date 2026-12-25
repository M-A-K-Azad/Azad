/* WBW Fuel Economy Converter. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	/* A unit is [symbol, name, factor, fuel per distance?]: see WBWMPG_Core::units(). */
	function toBase(value, unit) { return unit[3] ? unit[2] / value : value * unit[2]; }
	function fromBase(kml, unit) { return unit[3] ? unit[2] / kml : kml / unit[2]; }

	/** "1,609.5" or "7,8" → number, else NaN. Keep in step with WBWMPG_Core::number(). */
	function parse(text) {
		var t = String(text).replace(/\s+/g, '');
		t = /^[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/.test(t) ? t.replace(/,/g, '') : t.replace(',', '.');
		return /^(\d+\.?\d*|\.\d+)$/.test(t) ? parseFloat(t) : NaN;
	}

	/** 1998.23 → "1,998.2": rounded, no zeros at the end. */
	function format(n, decimals) {
		var t = (n * (1 + 1e-15)).toFixed(decimals).split('.'), part = (t[1] || '').replace(/0+$/, '');
		return t[0].replace(/\B(?=(\d{3})+$)/g, ',') + (part ? '.' + part : '');
	}

	/** Two decimals; below 1, three digits that count: 0.0235. */
	function show(n) { return n < 1 ? format(+n.toPrecision(3), 12) : format(n, 2); }

	/** "235.2146 ÷ 30 ≈ 7.84 L/100 km". Between a unit of fuel per distance and one of distance per fuel, the factor is divided. */
	function formula(value, from, to) {
		var divide = from[3] !== to[3];
		var factor = +fromBase(toBase(1, from), to).toPrecision(7);
		var result = fromBase(toBase(value, from), to), text = show(result);
		var sum = divide ? factor / value : value * factor;
		var left = divide ? format(factor, 12) + ' ÷ ' + format(value, 10) : format(value, 10) + ' × ' + format(factor, 12);
		return left + (Math.abs(sum - parse(text)) < 1e-9 && Math.abs(sum - result) < 1e-9 ? ' = ' : ' ≈ ') + text + ' ' + to[0];
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { parse: parse, format: format, show: show, toBase: toBase, fromBase: fromBase, formula: formula };
		return;
	}

	/* ---------------------------------------------------------------- converter */

	var T = window.WBWMPG_I18N || {}, DATA = window.WBWMPG_DATA || {};

	function fill(text) {
		var args = arguments;
		return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
	}
	function add(parent, tag, text, cls) {
		var n = document.createElement(tag);
		if (text) { n.textContent = text; }
		if (cls) { n.className = cls; }
		return parent.appendChild(n);
	}

	function setup(root) {
		if (root.wbwmpgReady) { return; }
		root.wbwmpgReady = true;

		var U = DATA.units, start = JSON.parse(root.getAttribute('data-wbwmpg')), k = {}, o = {}, timer;
		var last = {}, base; /* The fuel economy in km/L, not rounded; undefined when the field is empty or wrong. */
		root.querySelectorAll('[data-k]').forEach(function (n) { k[n.getAttribute('data-k')] = n; });
		root.querySelectorAll('[data-o]').forEach(function (n) { o[n.getAttribute('data-o')] = n; });

		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { o.live.textContent = text; }, 700);
		}

		/** The lowest and highest number of a unit, rounded to the inside of the range. */
		function limits(unit) {
			var a = fromBase(DATA.min, unit), b = fromBase(DATA.max, unit);
			return [Math.ceil(Math.min(a, b) * 100 - 1e-6) / 100, Math.floor(Math.max(a, b) + 1e-6)];
		}

		/** Reads the field. After a swap the exact value is known, and the rounded number in the field may just miss the limit. */
		function read(exact) {
			var unit = U[k.from.value], n = parse(k.value.value), empty = !k.value.value.trim(), kml = toBase(n, unit), edge = limits(unit);
			var ok = exact || n > 0 && kml >= DATA.min * (1 - 1e-12) && kml <= DATA.max * (1 + 1e-12);
			base = ok ? exact || kml : undefined;
			o.error.textContent = ok || empty ? '' : fill(T.range, format(edge[0], 2), format(edge[1], 0));
			o.error.hidden = ok || empty;
			if (ok || empty) { k.value.removeAttribute('aria-invalid'); } else { k.value.setAttribute('aria-invalid', 'true'); }
		}

		function render() {
			var from = U[k.from.value], to = U[k.to.value], list, box, more, text;
			last = { from: k.from.value, to: k.to.value };
			o.unit.textContent = from[0];
			o.out.textContent = '';
			if (base === undefined) {
				add(o.out, 'p', T.empty, 'wbwmpg-empty');
				say(o.error.textContent);
				return;
			}
			text = format(parse(k.value.value), 10) + ' ' + from[0] + ' =';
			list = add(o.out, 'dl', '', 'wbwmpg-tiles');
			box = add(list, 'div', '', 'is-main');
			add(box, 'dt', text);
			text += ' ' + add(box, 'dd', show(fromBase(base, to)) + ' ' + to[0]).textContent;
			Object.keys(U).forEach(function (id) {
				if (id === k.from.value || id === k.to.value) { return; }
				box = add(list, 'div');
				add(box, 'dt', U[id][1]);
				text += ', ' + add(box, 'dd', show(fromBase(base, U[id])) + ' ' + U[id][0]).textContent;
			});
			more = add(o.out, 'dl', '', 'wbwmpg-more');
			box = add(more, 'div');
			add(box, 'dt', T.calculation);
			add(box, 'dd', formula(parse(k.value.value), from, to));
			if (from[3] !== to[3]) { add(o.out, 'p', T.direction, 'wbwmpg-about'); }
			say(text);
		}

		function update() {
			read();
			render();
		}

		/** The result becomes the new number. The exact value stays, so swapping twice changes nothing. */
		function swap() {
			var exact = base;
			k.from.value = last.to;
			k.to.value = last.from;
			if (exact === undefined) { update(); return; }
			k.value.value = show(fromBase(exact, U[k.from.value])).replace(/,/g, '');
			read(exact);
			render();
		}

		function reset() {
			Object.keys(k).forEach(function (key) { k[key].value = start[key]; });
			update();
		}

		k.value.addEventListener('input', update);
		/* The number stays: people type 30 first and then choose its unit. */
		k.from.addEventListener('change', function () {
			if (k.from.value === k.to.value) { k.to.value = last.from; }
			update();
		});
		/* The same unit on both sides is a swap. */
		k.to.addEventListener('change', function () { if (k.from.value === k.to.value) { swap(); } else { render(); } });
		root.querySelector('[data-act=swap]').addEventListener('click', swap);
		root.querySelector('[data-act=reset]').addEventListener('click', reset);
		/* A form without a submit button ignores Enter, so it is handled here. */
		root.querySelector('form').addEventListener('keydown', function (ev) {
			if (ev.key !== 'Enter' || ev.target !== k.value) { return; }
			ev.preventDefault();
			(k.value.hasAttribute('aria-invalid') ? k.value : o.out).focus();
		});
		root.querySelector('form').addEventListener('submit', function (ev) { ev.preventDefault(); });
		reset();
	}

	function boot() { document.querySelectorAll('[data-wbwmpg]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the converter later: document.dispatchEvent(new Event('wbwmpg:refresh')). */
	document.addEventListener('wbwmpg:refresh', boot);
})();
