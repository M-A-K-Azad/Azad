/* WBW Vehicle Dimension Converter. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	/** "1,609.5" or "1609,5" → number, else NaN. Keep in step with WBWVD_Core::number(). */
	function parse(text) {
		var t = String(text).replace(/\s+/g, '');
		t = /^[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/.test(t) ? t.replace(/,/g, '') : t.replace(',', '.');
		return /^(\d+\.?\d*|\.\d+)$/.test(t) ? parseFloat(t) : NaN;
	}

	/** 4572.04 → "4,572": rounded, no zeros at the end. */
	function format(n, decimals) {
		var t = (n * (1 + 1e-15)).toFixed(decimals).split('.'), part = (t[1] || '').replace(/0+$/, '');
		return t[0].replace(/\B(?=(\d{3})+$)/g, ',') + (part ? '.' + part : '');
	}

	/** A base value (mm or liters) in a unit: [name, symbol, factor, decimals]. Tiny sizes keep two digits instead of becoming 0. */
	function show(base, unit) {
		var n = base / unit[2], text = format(n, unit[3]);
		return text === '0' ? format(+n.toPrecision(2), 12) : text;
	}

	/** Second minus first: { text: "+200", percent: "+4.4%" }, or null when both look the same. */
	function difference(a, b, unit) {
		var d = b - a, text = format(Math.abs(d) / unit[2], unit[3]), sign = d < 0 ? '−' : '+';
		if (text === '0') { return null; }
		return { text: sign + text, percent: sign + format(Math.abs(d) / a * 100, 1) + '%' };
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { parse: parse, format: format, show: show, difference: difference };
		return;
	}

	/* ---------------------------------------------------------------- converter */

	var T = window.WBWVD_I18N || {}, DATA = window.WBWVD_DATA || {}, UNITS = DATA.units, FIELDS = DATA.fields;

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

	/** Roles are set because phones show the rows as boxes, and that would hide the table from screen readers. */
	function table(parent, caption, heads, rows) {
		var t = add(parent, 'table', '', 'wbwvd-table'), tr;
		t.setAttribute('role', 'table');
		if (caption) { add(t, 'caption', caption); }
		var head = add(t, 'thead'), body = add(t, 'tbody');
		head.setAttribute('role', 'rowgroup');
		body.setAttribute('role', 'rowgroup');
		tr = add(head, 'tr');
		tr.setAttribute('role', 'row');
		heads.forEach(function (text) {
			var th = add(tr, 'th', text);
			th.scope = 'col';
			th.setAttribute('role', 'columnheader');
		});
		rows.forEach(function (row) {
			tr = add(body, 'tr');
			tr.setAttribute('role', 'row');
			row.forEach(function (cell, i) {
				cell = typeof cell === 'string' ? { text: cell } : cell;
				var n = add(tr, i ? 'td' : 'th', cell.text, cell.cls);
				n.setAttribute('role', i ? 'cell' : 'rowheader');
				if (i) { n.setAttribute('data-l', heads[i]); } else { n.scope = 'row'; }
				if (cell.small) { add(n, 'small', cell.small); }
			});
		});
	}

	function setup(root) {
		if (root.wbwvdReady) { return; }
		root.wbwvdReady = true;

		var start = JSON.parse(root.getAttribute('data-wbwvd')), o = {}, cars = {}, timer;
		var box = root.querySelector('[data-act=compare]');
		root.querySelectorAll('[data-o]').forEach(function (n) { o[n.getAttribute('data-o')] = n; });
		root.querySelectorAll('[data-v]').forEach(function (n) {
			var car = cars[n.getAttribute('data-v')] = { box: n, k: {}, u: {}, base: {} };
			n.querySelectorAll('[data-k]').forEach(function (i) { car.k[i.getAttribute('data-k')] = i; });
			n.querySelectorAll('[data-u]').forEach(function (i) { car.u[i.getAttribute('data-u')] = i; });
		});
		var keys = Object.keys(FIELDS).filter(function (key) { return cars.a.k[key]; });

		function kind(key) { return FIELDS[key][1]; }
		function unit(car, key) { return UNITS[kind(key)][car.u[kind(key)].value]; }
		function name(id) { return cars[id].k.name.value.trim() || start.start[id].name; }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { o.live.textContent = text; }, 700);
		}

		/** Reads one field into car.base (mm or liters); undefined when empty or wrong. */
		function read(car, key) {
			var input = car.k[key], u = unit(car, key), max = DATA.max[kind(key)], n = parse(input.value);
			var empty = !input.value.trim(), ok = n > 0 && n * u[2] <= max;
			var err = input.parentNode.nextElementSibling;
			car.base[key] = ok ? n * u[2] : undefined;
			err.textContent = ok || empty ? '' : fill(T.range, format(Math.floor(max / u[2]), 0), u[1]);
			err.hidden = ok || empty;
			if (ok || empty) { input.removeAttribute('aria-invalid'); } else { input.setAttribute('aria-invalid', 'true'); }
		}

		/** Writes the unit symbols, and with sizes the numbers in the chosen units. */
		function write(car, sizes) {
			keys.forEach(function (key) {
				var u = unit(car, key);
				car.k[key].nextElementSibling.textContent = u[1];
				if (sizes && car.base[key] !== undefined) { car.k[key].value = show(car.base[key], u).replace(/,/g, ''); }
			});
		}

		function converted(id) {
			var car = cars[id], out = o[id];
			['length', 'volume'].forEach(function (type) {
				var units = UNITS[type], ids = Object.keys(units);
				var rows = keys.filter(function (key) { return kind(key) === type && car.base[key] !== undefined; }).map(function (key) {
					return [FIELDS[key][0]].concat(ids.map(function (u) {
						return { text: show(car.base[key], units[u]) + ' ' + units[u][1], cls: u === car.u[type].value ? 'is-typed' : '' };
					}));
				});
				if (rows.length) {
					table(out, fill(type === 'length' ? T.sizes : T.cargo, name(id)), [T.measurement].concat(ids.map(function (u) { return units[u][0]; })), rows);
				}
			});
			if (!out.firstChild) { add(out, 'p', T.empty, 'wbwvd-empty'); }
		}

		function versus() {
			var a = cars.a, b = cars.b, rows = keys.filter(function (key) { return a.base[key] !== undefined && b.base[key] !== undefined; }).map(function (key) {
				var u = unit(a, key), d = difference(a.base[key], b.base[key], u);
				return [FIELDS[key][0], show(a.base[key], u) + ' ' + u[1], show(b.base[key], u) + ' ' + u[1],
					d ? { text: d.text + ' ' + u[1], small: d.percent, cls: 'is-diff' } : T.same];
			});
			if (rows.length) {
				table(o.versus, fill(T.versus, name('a'), name('b')), [T.measurement, name('a'), name('b'), T.difference], rows);
			} else {
				add(o.versus, 'p', T.emptyBoth, 'wbwvd-empty');
			}
		}

		function render() {
			var two = !!(box && box.checked);
			['warn', 'versus', 'a', 'b'].forEach(function (id) { o[id].textContent = ''; });
			if (cars.b) {
				cars.b.box.hidden = !two;
				cars.b.box.parentNode.classList.toggle('is-two', two);
			}
			(two ? ['a', 'b'] : ['a']).forEach(function (id) {
				var x = cars[id].base;
				if (x.wheelbase >= x.length) { add(o.warn, 'p', fill(T.wheelbase, name(id)), 'wbwvd-warn'); }
				if (x.clearance >= x.height) { add(o.warn, 'p', fill(T.clearance, name(id)), 'wbwvd-warn'); }
				converted(id);
			});
			if (two) { versus(); }
		}

		function announce(car, key) {
			if (car.base[key] === undefined) { return say(car.k[key].parentNode.nextElementSibling.textContent); }
			var units = UNITS[kind(key)];
			say(FIELDS[key][0] + ': ' + Object.keys(units).map(function (u) { return show(car.base[key], units[u]) + ' ' + units[u][1]; }).join(', '));
		}

		function reset() {
			Object.keys(cars).forEach(function (id) {
				var car = cars[id], first = start.start[id];
				Object.keys(car.u).forEach(function (type) { car.u[type].value = start.unit[type]; });
				car.k.name.value = first.name;
				keys.forEach(function (key) {
					car.k[key].value = first[key];
					read(car, key);
				});
				write(car);
			});
			if (box) { box.checked = start.compare; }
			render();
		}

		Object.keys(cars).forEach(function (id) {
			var car = cars[id];
			car.k.name.addEventListener('input', render);
			keys.forEach(function (key) {
				car.k[key].addEventListener('input', function () { read(car, key); render(); announce(car, key); });
			});
			/* Another unit: the vehicle stays the same size, so the numbers are converted. */
			Object.keys(car.u).forEach(function (type) {
				car.u[type].addEventListener('change', function () {
					var exact = {};
					write(car, true);
					keys.forEach(function (key) {
						exact[key] = car.base[key];
						read(car, key);
						if (exact[key] !== undefined && car.base[key] !== undefined) { car.base[key] = exact[key]; }
					});
					render();
				});
			});
		});
		if (box) { box.addEventListener('change', render); }
		root.querySelector('[data-act=reset]').addEventListener('click', reset);
		/* A form without a submit button ignores Enter, so it is handled here. */
		root.querySelector('form').addEventListener('keydown', function (ev) {
			if (ev.key !== 'Enter' || ev.target.type !== 'text') { return; }
			ev.preventDefault();
			(root.querySelector('[data-v]:not([hidden]) [aria-invalid]') || o.out).focus();
		});
		reset();
	}

	function boot() { document.querySelectorAll('[data-wbwvd]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the converter later: document.dispatchEvent(new Event('wbwvd:refresh')). */
	document.addEventListener('wbwvd:refresh', boot);
})();
