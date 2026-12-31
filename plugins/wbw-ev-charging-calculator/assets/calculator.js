/* WBW EV Charging Cost Calculator. No libraries, no requests: everything runs in the visitor's browser. */
(function () {
	'use strict';

	/* ---------------------------------------------------------------- maths */

	var KM = 1.609344;

	/** Vehicle consumption → kWh per 100 km, and back. */
	function toBase(v, unit) {
		return unit === 'kmkwh' ? 100 / v : unit === 'kwh100mi' ? v / KM : unit === 'mikwh' ? 100 / (v * KM) : v;
	}
	function fromBase(v, unit) {
		return unit === 'kmkwh' ? 100 / v : unit === 'kwh100mi' ? v * KM : unit === 'mikwh' ? 100 / (v * KM) : v;
	}

	/**
	 * v = { battery kWh, from %, to %, efficiency %, price per kWh, power kW or 0, duration in hours or 0, consumption kWh/100 km }
	 * Power is what the charger draws or delivers, so the losses count in the charging time too.
	 */
	function calculate(v) {
		var share = v.efficiency / 100, need = v.battery * (v.to - v.from) / 100, grid = need / share;
		var r = {
			need: need, grid: grid, lost: grid - need, cost: grid * v.price,
			hours: v.power ? grid / v.power : null,
			rangeKm: need / v.consumption * 100,
			per100km: v.consumption / share * v.price,
			session: null
		};
		if (v.duration && v.power) {
			var used = Math.min(grid, v.power * v.duration);
			r.session = { enough: v.power * v.duration >= grid - 1e-9, level: v.from + used * share / v.battery * 100, cost: used * v.price };
		} else if (v.duration) {
			r.session = { needPower: grid / v.duration };
		}
		return r;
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
	/** 5.4 → "5 h 24 min" */
	function time(hours, h, min) {
		var m = Math.max(1, Math.round(hours * 60)), full = Math.floor(m / 60);
		return (full ? group(full, 'western', 0) + ' ' + h : '') + (full && m % 60 ? ' ' : '') + (m % 60 ? m % 60 + ' ' + min : '');
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { toBase: toBase, fromBase: fromBase, calculate: calculate, parse: parse, group: group, money: money, short: short, time: time };
		return;
	}

	/* ---------------------------------------------------------------- calculator */

	var T = window.WBWEV_I18N || {};
	var NUMBERS = ['battery', 'from', 'to', 'price', 'efficiency', 'power', 'duration', 'consumption'];

	function setup(root) {
		if (root.wbwevReady) { return; }
		root.wbwevReady = true;

		var cfg = JSON.parse(root.getAttribute('data-wbwev'));
		var f = {}, o = {}, e = {}, exact = {}, unitWas = {}, last = null, timer;
		root.querySelectorAll('[data-k]').forEach(function (x) { f[x.getAttribute('data-k')] = x; });
		root.querySelectorAll('[data-o]').forEach(function (x) { o[x.getAttribute('data-o')] = x; });
		root.querySelectorAll('[data-e]').forEach(function (x) { e[x.getAttribute('data-e')] = x; });
		var act = function (name) { return root.querySelector('[data-act="' + name + '"]'); };
		var form = root.querySelector('form');
		var currency = function () { return cfg.currencies[f.currency.value]; };
		var miles = function () { return /mi/.test(f.consumptionUnit.value); };
		var span = function (hours) { return time(hours, T.hour, T.minute); };
		var fill = function (text) {
			var args = arguments;
			return text.replace(/%(\d)\$s/g, function (all, i) { return args[i]; });
		};

		/* A field shows a rounded number. Until the visitor edits it, the exact one behind it is used. */
		function set(k, n) {
			f[k].value = n ? short(n) : /^(power|duration)$/.test(k) ? '' : '0';
			exact[k] = { text: f[k].value, n: n };
		}
		function get(k) { return exact[k] && exact[k].text === f[k].value ? exact[k].n : parse(f[k].value); }

		function put(name, text) { if (o[name]) { o[name].textContent = text; } }
		function show(name, text) { o[name].textContent = text; o[name].hidden = !text; }
		function say(text) {
			clearTimeout(timer);
			timer = setTimeout(function () { put('live', text); }, 700);
		}
		function kwh(n) { return group(n, currency()[2], n < 100 ? 1 : 0) + ' kWh'; }
		function percent(n) { return short(Math.round(n * 10) / 10) + '%'; }

		function update() {
			var v = {}, bad = {}, cur = currency();
			root.querySelectorAll('[data-symbol]').forEach(function (x) { x.textContent = cur[0].trim(); });
			NUMBERS.forEach(function (k) { v[k] = get(k); });
			['power', 'duration'].forEach(function (k) { if (f[k].value.trim() === '') { v[k] = 0; } else if (!(v[k] > 0 && v[k] < 1e6)) { bad[k] = 1; } });
			['battery', 'consumption'].forEach(function (k) { if (!(v[k] > 0 && v[k] < 1e6)) { bad[k] = 1; } });
			if (!(v.price >= 0 && v.price < 1e9)) { bad.price = 1; }
			if (!(v.efficiency > 0 && v.efficiency <= 100)) { bad.efficiency = 1; }
			if (!(v.from >= 0 && v.from <= 100)) { bad.from = 1; }
			if (!(v.to > (bad.from ? 0 : v.from) && v.to <= 100)) { bad.to = 1; }
			NUMBERS.forEach(function (k) {
				e[k].textContent = bad[k] ? T[k] : '';
				e[k].hidden = !bad[k];
				if (bad[k]) { f[k].setAttribute('aria-invalid', 'true'); } else { f[k].removeAttribute('aria-invalid'); }
			});

			last = null;
			if (!Object.keys(bad).length) {
				v.duration = f.durationUnit.value === 'min' ? v.duration / 60 : v.duration;
				v.consumption = toBase(v.consumption, f.consumptionUnit.value);
				last = calculate(v);
			}
			root.classList.toggle('is-empty', !last);
			show('note', last ? '' : T.fix);
			if (act('print')) { act('print').disabled = !last; }
			put('per100Label', miles() ? T.per100mi : T.per100km);
			o.barFrom.style.width = (last ? v.from : 0) + '%';
			o.barTo.style.width = (last ? v.to - v.from : 0) + '%';
			put('levels', last ? percent(v.from) + ' → ' + percent(v.to) : '');
			if (!last) {
				['cost', 'per100', 'range', 'need', 'grid', 'lost', 'time'].forEach(function (k) { put(k, '—'); });
				put('about', '');
				show('session', '');
				say(T.fix);
				return;
			}
			var range = last.rangeKm / (miles() ? KM : 1), s = last.session;
			put('cost', money(last.cost, cur));
			put('about', last.hours ? fill(T.about, span(last.hours), short(v.power) + ' kW') : T.noPower);
			put('per100', money(last.per100km * (miles() ? KM : 1), cur));
			put('range', group(range, cur[2], range < 10 ? 1 : 0) + ' ' + (miles() ? T.miles : 'km'));
			put('need', kwh(last.need));
			put('grid', kwh(last.grid));
			put('lost', kwh(last.lost));
			put('time', last.hours ? span(last.hours) : '—');
			show('session', !s ? '' : s.needPower ? fill(T.need, short(Math.ceil(s.needPower * 10 - 1e-9) / 10) + ' kW', percent(v.to), span(v.duration)) :
				s.enough ? fill(T.enough, span(v.duration), percent(v.to)) : fill(T.short, span(v.duration), percent(s.level), money(s.cost, cur)));
			say(T.cost + ': ' + o.cost.textContent + ', ' + o.about.textContent + (s ? '. ' + o.session.textContent : ''));
		}

		/** Prints only the calculator's result, in its own document, so the theme cannot get in the way. */
		function print() {
			var doc = document.implementation.createHTMLDocument('');
			var add = function (parent, tag, text) { var x = doc.createElement(tag); if (text != null) { x.textContent = text; } parent.appendChild(x); return x; };
			var line = function (table, label, value) { var tr = add(table, 'tr'); add(tr, 'th', label); add(tr, 'td', value); };
			var chosen = function (k) { return f[k].options[f[k].selectedIndex].text; };
			var h = root.querySelector('.wbwev-title'), name = h ? h.textContent : T.cost;
			add(doc.head, 'style', 'body{font:14px/1.45 system-ui,sans-serif;color:#111;margin:24px}h1{font-size:21px;margin:0 0 2px}p{margin:0 0 12px}table{width:100%;margin:0 0 20px;border-collapse:collapse}th,td{padding:6px 8px;border-bottom:1px solid #ccc;text-align:right;font-variant-numeric:tabular-nums}th{font-weight:500;text-align:left}.big{font-size:26px;font-weight:700;margin:12px 0 0}');
			doc.title = name;
			add(doc.body, 'h1', name);
			add(doc.body, 'p', window.location.hostname + ' · ' + new Date().toLocaleDateString());
			add(doc.body, 'p', T.cost + ': ' + o.cost.textContent).className = 'big';
			add(doc.body, 'p', o.about.textContent);
			if (!o.session.hidden) { add(doc.body, 'p', o.session.textContent); }
			var table = add(doc.body, 'table');
			root.querySelectorAll('.wbwev-tiles > div, .wbwev-sum > div').forEach(function (d) { line(table, d.querySelector('dt').textContent, d.querySelector('dd').textContent); });
			table = add(doc.body, 'table');
			['charger'].concat(NUMBERS).forEach(function (k) {
				if (f[k].value.trim() === '') { return; }
				var unit = f[k].parentNode.querySelector('input + .wbwev-unit'), text = k === 'charger' ? chosen(k) :
					k === 'price' ? money(get(k), currency(), Math.max(2, (f[k].value.split('.')[1] || '').length)) :
					f[k].value + ' ' + (f[k + 'Unit'] ? chosen(k + 'Unit') : unit.textContent);
				line(table, root.querySelector('label[for="' + f[k].id + '"]').firstChild.textContent, text);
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

		/* A change of unit keeps the meaning: 16 kWh/100 km becomes 6.25 km/kWh, 1.5 hours become 90 minutes. */
		f.consumptionUnit.addEventListener('change', function () {
			var n = get('consumption');
			if (n > 0) { set('consumption', fromBase(toBase(n, unitWas.consumption), this.value)); }
			unitWas.consumption = this.value;
			update();
		});
		f.durationUnit.addEventListener('change', function () {
			var n = get('duration');
			if (n > 0) { set('duration', this.value === 'min' ? n * 60 : n / 60); }
			update();
		});
		f.charger.addEventListener('change', function () {
			var c = cfg.chargers[this.value];
			['price', 'power', 'efficiency'].forEach(function (k) { set(k, c[k]); });
			update();
		});
		f.currency.addEventListener('change', update);
		NUMBERS.forEach(function (k) { f[k].addEventListener('input', update); });
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			update();
			(form.querySelector('[aria-invalid]') || o.out).focus();
		});

		function restore() {
			var s = cfg.start;
			['charger', 'currency', 'consumptionUnit'].forEach(function (k) { f[k].value = s[k]; });
			f.durationUnit.value = s.duration && s.duration < 1 ? 'min' : 'h';
			unitWas.consumption = s.consumptionUnit;
			NUMBERS.forEach(function (k) { set(k, s[k]); });
			set('consumption', fromBase(s.consumption, s.consumptionUnit));
			set('duration', s.duration * (f.durationUnit.value === 'min' ? 60 : 1));
			update();
		}
		act('reset').addEventListener('click', restore);
		if (act('print')) { act('print').addEventListener('click', print); }
		restore();
	}

	function boot() { document.querySelectorAll('[data-wbwev]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	/* For popups and tabs that add the calculator later: document.dispatchEvent(new Event('wbwev:refresh')). */
	document.addEventListener('wbwev:refresh', boot);
})();
