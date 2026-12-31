/* WBW Fuel Cost Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var KM = 1.609344, LITRES = { l: 1, gal_us: 3.785411784, gal_uk: 4.54609, unit: 1 };

	/** Fuel economy → km per base unit (litre, kg or m³), and back. L/100 km is its own inverse. */
	function toKm(value, unit) {
		return unit === 'l100' ? 100 / value : value * factor(unit);
	}
	function fromKm(km, unit) {
		return unit === 'l100' ? 100 / km : km / factor(unit);
	}
	function factor(unit) {
		return { kml: 1, mi: KM, mpg_us: KM / LITRES.gal_us, mpg_uk: KM / LITRES.gal_uk }[unit];
	}

	/** v = { distance in km, period, days a week, km per base unit, price per base unit }. A year is 52 weeks or 12 months. */
	function calculate(v) {
		var year = v.period === 'month' ? v.distance * 12 : v.distance * 52 * (v.period === 'day' ? v.days : 1);
		var row = function (km) { return { km: km, fuel: km / v.km, cost: km / v.km * v.price }; };
		return { day: row(year / 52 / v.days), week: row(year / 52), month: row(year / 12), year: row(year), perKm: v.price / v.km };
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
		return cur[1] === 'after' ? s + cur[0] : cur[0] + s;
	}
	/** Up to three decimals, without trailing zeros. */
	function short(n) { return String(Math.round(n * 1000) / 1000); }

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { toKm: toKm, fromKm: fromKm, calculate: calculate, parse: parse, group: group, money: money, short: short, LITRES: LITRES };
		return;
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWFC_I18N || {};
	var NUMBERS = ['distance', 'economy', 'price'], PERIODS = ['day', 'week', 'month', 'year'];

	function setup(root) {
		if (root.wbwfcReady) { return; }
		root.wbwfcReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwfc'));
		var f = {}, o = {}, e = {}, exact = {}, last = null, timer, edited = false;
		root.querySelectorAll('[data-k]').forEach(function (x) { f[x.getAttribute('data-k')] = x; });
		root.querySelectorAll('[data-o]').forEach(function (x) { o[x.getAttribute('data-o')] = x; });
		root.querySelectorAll('[data-e]').forEach(function (x) { e[x.getAttribute('data-e')] = x; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var currency = function () { return cfg.currencies[f.currency.value]; };
		var fuel = function () { return cfg.fuels[f.fuel.value]; };
		var base = function () { return { kg: 'kg', m3: 'm³' }[fuel().kind] || 'L'; };
		var miles = function () { return f.distanceUnit.value === 'mi'; };

		/* A field shows a rounded number. Until the visitor edits it, the exact one behind it is used. */
		function set(k, n) {
			f[k].value = short(n);
			exact[k] = { text: f[k].value, n: n };
		}
		function get(k) { return exact[k] && exact[k].text === f[k].value ? exact[k].n : parse(f[k].value); }

		function options(select, list, value) {
			select.textContent = '';
			list.forEach(function (x) { select.add(new Option(x[1], x[0])); });
			select.value = value;
			if (select.selectedIndex < 0) { select.selectedIndex = 0; }
			select.disabled = list.length < 2;
		}
		/** Gas is sold by weight or volume of gas, so it has no gallons and no MPG. */
		function units(economy, price) {
			var u = base(), liquid = u === 'L', list = [['kml', 'km/' + u], ['l100', u + '/100 km']];
			options(f.economyUnit, liquid ? list.concat([['mpg_us', T.mpgUs], ['mpg_uk', T.mpgUk]]) : list.concat([['mi', 'mi/' + u]]),
				liquid && economy === 'mi' ? 'mpg_us' : !liquid && /^mpg/.test(economy) ? 'mi' : economy);
			options(f.priceUnit, liquid ? Object.keys(T.units).map(function (k) { return [k, T.per.replace('%s', T.units[k])]; }) : [['unit', T.per.replace('%s', u)]], price);
			unitWas = { economy: f.economyUnit.value, price: f.priceUnit.value };
		}
		var unitWas = {}, liquidUnits = {};

		function put(name, text) { if (o[name]) { o[name].textContent = text; } }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { put('live', text); }, 700);
		}
		/** Small amounts, such as the cost of one km, need more decimals than the currency has. */
		function rate(n) { return money(n, currency(), Math.max(currency()[3], n < 1 ? 3 : 2)); }
		function amount(n, unit) { return group(n, currency()[2], n < 100 ? 1 : 0) + ' ' + unit; }

		function rows() {
			var perUnit = LITRES[f.priceUnit.value], unit = perUnit === 1 ? base() : T.gal;
			return PERIODS.map(function (p) {
				var r = last[p];
				return [amount(miles() ? r.km / KM : r.km, miles() ? 'mi' : 'km'), amount(r.fuel / perUnit, unit), money(r.cost, currency())];
			});
		}

		function update() {
			var bad = {}, v = {};
			root.querySelectorAll('[data-symbol]').forEach(function (x) { x.textContent = currency()[0].trim(); });
			NUMBERS.forEach(function (k) {
				v[k] = get(k);
				if (!(v[k] > 0 && v[k] < 1e9)) { bad[k] = T[k]; }
				e[k].textContent = bad[k] || '';
				e[k].hidden = !bad[k];
				if (bad[k]) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
			});
			last = Object.keys(bad).length ? null : calculate({
				distance: v.distance * (miles() ? KM : 1), period: f.period.value, days: +f.days.value,
				km: toKm(v.economy, f.economyUnit.value), price: v.price / LITRES[f.priceUnit.value]
			});
			root.classList.toggle('is-empty', !last);
			o.note.hidden = !!last;
			o.note.textContent = last ? '' : T.fix;
			if (act('print')) { act('print').disabled = !last; }
			put('perLabel', miles() ? T.perMile : T.perKm);
			put('per100Label', miles() ? T.per100mi : T.per100km);
			var one = last && last.perKm * (miles() ? KM : 1), table = last && rows();
			put('month', last ? money(last.month.cost, currency()) : '—');
			put('year', last ? T.yearly.replace('%s', function () { return money(last.year.cost, currency()); }) : '');
			put('per', last ? rate(one) : '—');
			put('per100', last ? money(one * 100, currency()) : '—');
			PERIODS.forEach(function (p, i) {
				root.querySelectorAll('[data-row="' + p + '"] td').forEach(function (td, j) { td.textContent = last ? table[i][j] : '—'; });
			});
			say(last ? T.monthly + ': ' + o.month.textContent : T.fix);
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (parent, tag, text) { var x = doc.createElement(tag); if (text != null) { x.textContent = text; } parent.appendChild(x); return x; };
			var line = function (table, cells) { var tr = add(table, 'tr'); cells.forEach(function (c, i) { add(tr, i ? 'td' : 'th', c); }); };
			var label = function (k) { return root.querySelector('label[for="' + f[k].id + '"]').textContent; };
			var chosen = function (k) { return f[k].options[f[k].selectedIndex].text; };
			var h = root.querySelector('.wbwfc-title'), name = h ? h.textContent : T.monthly;
			add(doc.head, 'style', 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}h2{font-size:16px;margin:22px 0 6px}p{margin:0 0 12px}table{width:100%;border-collapse:collapse}th,td{padding:6px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:500}th:first-child{text-align:left}.big{font-size:26px;font-weight:700;margin:12px 0}');
			doc.title = name;
			add(doc.body, 'h1', name);
			add(doc.body, 'p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add(doc.body, 'p', T.monthly + ': ' + o.month.textContent).className = 'big';
			var sum = add(doc.body, 'table');
			line(sum, [label('fuel'), chosen('fuel')]);
			line(sum, [label('distance'), f.distance.value + ' ' + chosen('distanceUnit') + ', ' + chosen('period').toLowerCase()]);
			line(sum, [label('days'), f.days.value]);
			line(sum, [label('economy'), f.economy.value + ' ' + chosen('economyUnit')]);
			line(sum, [label('price'), money(get('price'), currency(), Math.max(2, (f.price.value.split('.')[1] || '').length)) + ' ' + chosen('priceUnit')]);
			line(sum, [o.perLabel.textContent, o.per.textContent]);
			line(sum, [o.per100Label.textContent, o.per100.textContent]);
			add(doc.body, 'h2', T.breakdown);
			var table = add(doc.body, 'table');
			rows().forEach(function (r, i) { line(table, [T.rows[i]].concat(r)); });
			if (o.disclaimer) { add(doc.body, 'p', o.disclaimer.textContent).style.marginTop = '16px'; }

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

		/* A change of unit keeps the meaning: 40 km becomes 24.855 miles, 15 km/L becomes 6.667 L/100 km. */
		f.distanceUnit.addEventListener('change', function () {
			var n = get('distance');
			if (n > 0) { set('distance', miles() ? n / KM : n * KM); }
			update();
		});
		f.economyUnit.addEventListener('change', function () {
			var n = get('economy');
			if (n > 0) { set('economy', fromKm(toKm(n, unitWas.economy), this.value)); }
			unitWas.economy = this.value;
			update();
		});
		f.priceUnit.addEventListener('change', function () {
			var n = get('price');
			if (n > 0) { set('price', n / LITRES[unitWas.price] * LITRES[this.value]); }
			unitWas.price = this.value;
			update();
		});
		/* Another fuel brings its own price. The economy stays if the visitor typed it, unless the new fuel is measured differently. */
		f.fuel.addEventListener('change', function () {
			var was = kindNow, next = fuel();
			if (was === 'liquid') { liquidUnits = { economy: f.economyUnit.value, price: f.priceUnit.value }; }
			units(was !== 'liquid' && next.kind === 'liquid' ? liquidUnits.economy : f.economyUnit.value, next.kind === 'liquid' ? liquidUnits.price : 'unit');
			if (was !== next.kind) { edited = false; }
			kindNow = next.kind;
			if (!edited) { set('economy', fromKm(next.km, f.economyUnit.value)); }
			set('price', next.price * LITRES[f.priceUnit.value]);
			update();
		});
		var kindNow;
		['period', 'days', 'currency'].forEach(function (k) { f[k].addEventListener('change', update); });
		NUMBERS.forEach(function (k) { f[k].addEventListener('input', function () { if (k === 'economy') { edited = true; } update(); }); });
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			update();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});

		function restore() {
			var s = cfg.start;
			['fuel', 'distanceUnit', 'period', 'days', 'currency'].forEach(function (k) { f[k].value = s[k]; });
			liquidUnits = { economy: s.economyUnit, price: s.priceUnit };
			kindNow = fuel().kind;
			edited = false;
			units(s.economyUnit, s.priceUnit);
			set('distance', s.distance);
			set('economy', fromKm(s.km, f.economyUnit.value));
			set('price', s.price * LITRES[f.priceUnit.value]);
			update();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwfc]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwfc:refresh')). */
	document.addEventListener('wbwfc:refresh', boot);
})();
