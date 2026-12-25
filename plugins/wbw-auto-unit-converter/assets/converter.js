/* WBW Automotive Unit Converter. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	/* A unit is [name, symbol, factor, common values, shift]: see WBWUC_Core::categories(). */
	function convert(value, from, to) {
		return (value * from[2] + (from[4] || 0) - (to[4] || 0)) / to[2];
	}

	/** "1,609.34", "1609,34" or "−5" → number, else NaN. Keep in step with WBWUC_Core::number(). */
	function parse(text) {
		var t = String(text).replace(/\s+/g, '').replace(/−/g, '-');
		t = /^-?[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/.test(t) ? t.replace(/,/g, '') : t.replace(',', '.');
		return /^-?(\d+\.?\d*|\.\d+)$/.test(t) ? parseFloat(t) : NaN;
	}

	/** 1609.344 → "1,609.34": rounded, no zeros at the end, a real minus sign. */
	function format(n, decimals) {
		/* Computers keep about 15 digits: more decimals than that would be made up. */
		var x = Math.abs(n) * (1 + 1e-15), t = x.toFixed(Math.min(decimals, Math.max(0, 15 - String(Math.floor(x)).length))).split('.');
		var part = (t[1] || '').replace(/0+$/, ''), whole = t[0].replace(/\B(?=(\d{3})+$)/g, ',');
		return (n < 0 && (part || t[0] !== '0') ? '−' : '') + whole + (part ? '.' + part : '');
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { convert: convert, parse: parse, format: format };
		return;
	}

	/* ---------------------------------------------------------------- converter */

	var T = window.WBWUC_I18N || {}, UNITS = window.WBWUC_UNITS || {}, MAX = 1e9;

	function fill(text) {
		var args = arguments;
		return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
	}

	function setup(root) {
		if (root.wbwucReady) { return; }
		root.wbwucReady = true;

		var start = JSON.parse(root.getAttribute('data-wbwuc'));
		var f = {}, o = {}, timer, category = start.category, last = {};
		root.querySelectorAll('[data-k]').forEach(function (n) { f[n.getAttribute('data-k')] = n; });
		root.querySelectorAll('[data-o]').forEach(function (n) { o[n.getAttribute('data-o')] = n; });
		var radios = [].slice.call(root.querySelectorAll('input[type=radio]'));

		function units() { return UNITS[category].units; }
		function decimals() { return f.decimals ? +f.decimals.value : start.decimals; }
		function show(name, text) { o[name].textContent = text; o[name].hidden = !text; }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { o.live.textContent = text; }, 700);
		}
		function add(parent, tag, text) {
			var n = document.createElement(tag);
			n.textContent = text;
			return parent.appendChild(n);
		}
		function amount(n, unit) { return n + ' ' + unit[1]; }
		/* The typed number is shown in full, whatever the precision of the result. */
		function typed(n) { return format(n, 10); }

		/** "1 mi = 1.609344 km", or the formula for temperatures. */
		function rate(from, to) {
			if (category === 'temperature') {
				return to[4] ? '°F = °C × 1.8 + 32' : '°C = (°F − 32) ÷ 1.8';
			}
			var exact = convert(1, from, to), short = parseFloat(exact.toPrecision(7));
			return amount('1', from) + (Math.abs(short - exact) < exact * 1e-12 ? ' = ' : ' ≈ ') + amount(format(short, 10), to);
		}

		function update() {
			var from = units()[f.from.value], to = units()[f.to.value], value = parse(f.value.value);
			var low = category === 'temperature' ? (from[4] ? -459.67 : -273.15) : 0, ok = value >= low && value <= MAX;
			last = { from: f.from.value, to: f.to.value };
			show('error', ok ? '' : fill(T.range, format(low, 2), format(MAX, 0)));
			if (ok) { f.value.removeAttribute('aria-invalid'); } else { f.value.setAttribute('aria-invalid', 'true'); }
			o.unit.textContent = from[1];
			o.rate.textContent = rate(from, to);
			o.also.textContent = '';
			o.input.textContent = ok ? amount(typed(value), from) + ' =' : '';

			if (o.common) {
				o.commonTitle.textContent = fill(T.table, from[0], to[0]);
				o.commonList.textContent = '';
				from[3].forEach(function (n) {
					var li = add(o.commonList, 'li', amount(format(n, 2), from) + ' = ');
					add(li, 'b', amount(format(convert(n, from, to), decimals()), to));
				});
			}
			if (!ok) {
				o.result.textContent = '—';
				show('small', '');
				say(o.error.textContent);
				return;
			}
			var exact = convert(value, from, to), result = format(exact, decimals());
			o.result.textContent = amount(result, to);
			show('small', result === '0' && Math.abs(exact) > 1e-9 ? T.small : '');
			Object.keys(units()).forEach(function (id) {
				if (id === f.from.value || id === f.to.value) { return; }
				var u = units()[id], box = add(o.also, 'div', '');
				add(box, 'dt', u[0]);
				add(add(box, 'dd', ''), 'b', amount(format(convert(value, from, u), decimals()), u));
			});
			say(o.input.textContent + ' ' + o.result.textContent);
		}

		/** Shows a category with the two units; without units, the first two of the category. */
		function open(id, from, to) {
			category = id;
			var list = units(), ids = Object.keys(list);
			radios.forEach(function (r) { r.checked = r.value === id; });
			[f.from, f.to].forEach(function (s) {
				s.textContent = '';
				ids.forEach(function (u) { s.add(new Option(list[u][0] + (list[u][0].toLowerCase() === list[u][1].toLowerCase() ? '' : ' (' + list[u][1] + ')'), u)); });
			});
			f.from.value = from || ids[0];
			f.to.value = to || ids[1];
			/* Number keypads on phones often have no minus. */
			f.value.setAttribute('inputmode', id === 'temperature' ? 'text' : 'decimal');
			update();
		}

		function reset() {
			f.value.value = String(start.value);
			if (f.decimals) { f.decimals.value = start.decimals; }
			open(start.category, start.from, start.to);
		}

		radios.forEach(function (r) { r.addEventListener('change', function () { open(r.value); }); });
		f.value.addEventListener('input', update);
		if (f.decimals) { f.decimals.addEventListener('change', update); }
		/* The same unit on both sides: the other side takes the unit that was here. */
		f.from.addEventListener('change', function () { if (f.from.value === f.to.value) { f.to.value = last.from; } update(); });
		f.to.addEventListener('change', function () { if (f.from.value === f.to.value) { f.from.value = last.to; } update(); });
		root.querySelector('[data-act=swap]').addEventListener('click', function () {
			f.from.value = last.to;
			f.to.value = last.from;
			update();
		});
		root.querySelector('[data-act=reset]').addEventListener('click', reset);
		root.querySelector('form').addEventListener('submit', function (ev) {
			ev.preventDefault();
			(f.value.hasAttribute('aria-invalid') ? f.value : o.out).focus();
		});
		reset();
	}

	function boot() { document.querySelectorAll('[data-wbwuc]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the converter later: document.dispatchEvent(new Event('wbwuc:refresh')). */
	document.addEventListener('wbwuc:refresh', boot);
})();
