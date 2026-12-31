/* WBW Engine Displacement Converter. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	/** "1,998.5" or "1998,5" → number, else NaN. Keep in step with WBWED_Core::number(). */
	function parse(text) {
		var t = String(text).replace(/\s+/g, '');
		t = /^[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/.test(t) ? t.replace(/,/g, '') : t.replace(',', '.');
		return /^(\d+\.?\d*|\.\d+)$/.test(t) ? parseFloat(t) : NaN;
	}

	/** 1998.23 → "1,998.2": rounded, no zeros at the end unless keep is set. */
	function format(n, decimals, keep) {
		var t = (n * (1 + 1e-15)).toFixed(decimals).split('.'), part = keep ? t[1] || '' : (t[1] || '').replace(/0+$/, '');
		return t[0].replace(/\B(?=(\d{3})+$)/g, ',') + (part ? '.' + part : '');
	}

	/** A base value (cc or mm) in a unit: [name, symbol, factor, decimals]. Tiny values keep two digits instead of becoming 0. */
	function show(base, unit) {
		var n = base / unit[2], text = format(n, unit[3]);
		return text === '0' ? format(+n.toPrecision(2), 12) : text;
	}

	/** Bore and stroke in mm → cc. */
	function displacement(bore, stroke, cylinders) { return Math.PI / 4 * bore * bore * stroke * cylinders / 1000; }

	/** The short name of an engine: 1998 cc → "2.0 L", and below 950 cc in whole cc: 124.7 → "125 cc". */
	function rounded(cc) {
		if (cc >= 950) { return format(cc / 1000, 1, true) + ' L'; }
		return show(cc, ['', '', 1, 0]) + ' cc';
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { parse: parse, format: format, show: show, displacement: displacement, rounded: rounded };
		return;
	}

	/* ---------------------------------------------------------------- converter */

	var T = window.WBWED_I18N || {}, DATA = window.WBWED_DATA || {}, VOLUME, LENGTH;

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
	function pair(parent, name, text, cls) {
		var box = add(parent, 'div', '', cls);
		add(box, 'dt', name);
		return add(box, 'dd', text);
	}

	function setup(root) {
		if (root.wbwedReady) { return; }
		root.wbwedReady = true;
		VOLUME = DATA.units.volume;
		LENGTH = DATA.units.length;

		var start = JSON.parse(root.getAttribute('data-wbwed')), k = {}, base = {}, mode, timer;
		var out = root.querySelector('[data-o=out]'), live = root.querySelector('[data-o=live]');
		root.querySelectorAll('[data-k]').forEach(function (n) { k[n.getAttribute('data-k')] = n; });

		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { live.textContent = text; }, 700);
		}
		function unit(key) { return key === 'value' ? VOLUME[k.unit.value] : LENGTH[k.sizes.value]; }

		/** Reads one field into base (cc, mm or cylinders); undefined when empty or wrong. */
		function read(key) {
			var input = k[key], n = parse(input.value), empty = !input.value.trim(), u, max, ok, text;
			if (key === 'cylinders') {
				ok = n >= 1 && n <= DATA.cylinders && n === Math.floor(n);
				text = fill(T.whole, DATA.cylinders);
				base[key] = ok ? n : undefined;
			} else {
				u = unit(key);
				max = DATA.max[key === 'value' ? 'volume' : 'length'];
				ok = n > 0 && n * u[2] <= max;
				text = fill(T.range, format(Math.floor(max / u[2]), 0), u[1]);
				base[key] = ok ? n * u[2] : undefined;
				input.nextElementSibling.textContent = u[1];
			}
			var err = input.parentNode.nextElementSibling;
			err.textContent = ok || empty ? '' : text;
			err.hidden = ok || empty;
			if (ok || empty) { input.removeAttribute('aria-invalid'); } else { input.setAttribute('aria-invalid', 'true'); }
		}

		function render() {
			var bore = mode === 'bore', cc, name;
			root.querySelectorAll('[data-p]').forEach(function (n) { n.hidden = n.getAttribute('data-p') !== mode; });
			if (bore) {
				cc = base.bore && base.stroke && base.cylinders ? displacement(base.bore, base.stroke, base.cylinders) : undefined;
			} else {
				cc = base.value;
			}
			out.textContent = '';
			name = cc === undefined ? '' : rounded(cc);
			root.querySelectorAll('tr[data-l]').forEach(function (row) {
				var now = name === row.getAttribute('data-l') + ' L';
				row.classList.toggle('is-now', now);
				if (now) { row.setAttribute('aria-current', 'true'); } else { row.removeAttribute('aria-current'); }
			});
			if (cc === undefined) {
				add(out, 'p', bore ? T.emptyBore : T.empty, 'wbwed-empty');
				return '';
			}

			add(out, 'h4', bore ? T.calculated : T.converted);
			var tiles = add(out, 'dl', '', 'wbwed-tiles'), more, ratio, main = pair(tiles, T.rounded, name, 'is-main'), text = [];
			if (cc < 950) { add(main, 'small', T.small); }
			Object.keys(VOLUME).forEach(function (id) {
				var value = show(cc, VOLUME[id]) + ' ' + VOLUME[id][1];
				pair(tiles, VOLUME[id][0], value);
				text.push(value);
			});
			if (bore) {
				more = add(out, 'dl', '', 'wbwed-more');
				ratio = base.bore / base.stroke;
				pair(more, T.perCylinder, show(cc / base.cylinders, VOLUME.cc) + ' cc');
				pair(more, T.ratio, show(ratio, ['', '', 1, 2]) + ' – ' + (Math.abs(ratio - 1) < 1e-9 ? T.square : ratio > 1 ? T.oversquare : T.undersquare));
				var cm = ['', '', 10, 3];
				pair(more, T.formula, 'π ÷ 4 × (' + show(base.bore, cm) + ' cm)² × ' + show(base.stroke, cm) + ' cm × ' + base.cylinders + ' = ' + text[0], 'is-formula');
			}
			add(out, 'p', bore ? T.aboutBore : T.aboutConvert, 'wbwed-about');
			return (bore ? T.calculated : T.converted) + ': ' + text.join(', ') + '. ' + T.rounded + ': ' + name;
		}

		function update(key) {
			read(key);
			var text = render();
			say(k[key].hasAttribute('aria-invalid') ? k[key].parentNode.nextElementSibling.textContent : text);
		}

		function reset() {
			mode = start.mode;
			root.querySelectorAll('[data-mode]').forEach(function (n) { n.checked = n.value === mode; });
			Object.keys(k).forEach(function (key) { k[key].value = start[key]; });
			fields.forEach(read);
			render();
		}

		var fields = Object.keys(k).filter(function (key) { return key !== 'unit' && key !== 'sizes'; });
		fields.forEach(function (key) { k[key].addEventListener('input', function () { update(key); }); });
		/* The number stays: people type 350 first and then choose cubic inches. */
		if (k.unit) { k.unit.addEventListener('change', function () { update('value'); }); }
		/* The engine stays the same size, so bore and stroke are converted. */
		if (k.sizes) {
			k.sizes.addEventListener('change', function () {
				['bore', 'stroke'].forEach(function (key) {
					var exact = base[key];
					if (exact !== undefined) { k[key].value = show(exact, unit(key)).replace(/,/g, ''); }
					read(key);
					if (exact !== undefined && base[key] !== undefined) { base[key] = exact; }
				});
				say(render());
			});
		}
		root.querySelectorAll('[data-mode]').forEach(function (n) {
			n.addEventListener('change', function () {
				mode = n.value;
				say(render());
			});
		});
		root.querySelector('[data-act=reset]').addEventListener('click', reset);
		/* A form without a submit button ignores Enter, so it is handled here. */
		root.querySelector('form').addEventListener('keydown', function (ev) {
			if (ev.key !== 'Enter' || ev.target.type !== 'text') { return; }
			ev.preventDefault();
			(root.querySelector('[data-p]:not([hidden]) [aria-invalid]') || out).focus();
		});
		root.querySelector('form').addEventListener('submit', function (ev) { ev.preventDefault(); });
		reset();
	}

	function boot() { document.querySelectorAll('[data-wbwed]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the converter later: document.dispatchEvent(new Event('wbwed:refresh')). */
	document.addEventListener('wbwed:refresh', boot);
})();
