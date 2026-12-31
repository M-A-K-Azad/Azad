/* Fuel cost of up to four vehicles. */
(function () {
	'use strict';
	var W = window.WBWQQ, T = W.text, MAX = 4, MILE = 1.609344, GAL = { l: 1, us: 3.785411784, uk: 4.54609 };
	var LIQUID = ['l100', 'kml', 'mpgus', 'mpguk'];
	/* Litres or kWh for one kilometre. */
	var USE = {
		l100: function (x) { return x / 100; }, kml: function (x) { return 1 / x; }, mpgus: function (x) { return GAL.us / (x * MILE); }, mpguk: function (x) { return GAL.uk / (x * MILE); },
		k100: function (x) { return x / 100; }, kmk: function (x) { return 1 / x; }, mik: function (x) { return 1 / (x * MILE); }, k100mi: function (x) { return x / (100 * MILE); }
	};
	function field(box, key) { return box.querySelector('[data-field="' + key + '"]'); }

	/* Add and remove vehicles; electric cars get kWh units. */
	W.on('.wbwqq-calc', function (box) {
		var form = box.querySelector('form'), sets = [].slice.call(box.querySelectorAll('.wbwqq-set')), first = sets.map(function (s) { return s.hidden; });
		var add = document.createElement('button');
		add.type = 'button';
		add.className = 'wbwqq-btn is-quiet';
		add.textContent = T.add;
		var acts = document.createElement('p');
		acts.className = 'wbwqq-acts wbwqq-noprint';
		acts.appendChild(add);
		sets[sets.length - 1].after(acts);
		function tidy() {
			var open = sets.filter(function (s) { return !s.hidden; });
			acts.hidden = open.length >= MAX;
			sets.forEach(function (s) { s.querySelector('.wbwqq-less').hidden = open.length < 3; });
		}
		sets.forEach(function (s) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'wbwqq-btn is-quiet is-small wbwqq-less wbwqq-noprint';
			b.textContent = T.remove;
			b.setAttribute('aria-label', T.remove + ': ' + s.querySelector('legend').textContent);
			b.addEventListener('click', function () {
				s.hidden = true;
				[].forEach.call(s.querySelectorAll('input'), function (i) { i.value = ''; });
				tidy();
				box.wbwqqRun();
				add.focus();
			});
			s.appendChild(b);
		});
		add.addEventListener('click', function () {
			var s = sets.filter(function (x) { return x.hidden; })[0];
			s.hidden = false;
			tidy();
			box.wbwqqRun();
			s.querySelector('input').focus();
		});
		function units() {
			for (var i = 1; i <= MAX; i++) {
				var electric = field(box, 'fuel' + i).querySelector('select').value === 'electric', u = field(box, 'unit' + i).querySelector('select');
				[].forEach.call(u.options, function (o) { o.hidden = o.disabled = (LIQUID.indexOf(o.value) < 0) !== electric; });
				if (u.selectedOptions[0].disabled) {
					var miles = field(box, 'dunit').querySelector('select').value === 'mi';
					u.value = electric ? (miles ? 'mik' : 'k100') : (miles ? (field(box, 'volume').querySelector('select').value === 'uk' ? 'mpguk' : 'mpgus') : 'l100');
				}
				field(box, 'price' + i).querySelector('.wbwqq-unit').textContent = '(' + T[electric ? 'kwh' : field(box, 'volume').querySelector('select').value] + ')';
			}
		}
		form.addEventListener('change', units);
		box.addEventListener('wbwqq:reset', function () { sets.forEach(function (s, i) { s.hidden = first[i]; }); units(); tidy(); });
		units();
		tidy();
	});

	W.calc(function (v, u, box) {
		var list = [], km = v.distance * (v.dunit === 'mi' ? MILE : 1), i;
		for (i = 1; i <= MAX; i++) {
			if (box.querySelector('[data-set="' + i + '"]').hidden || !v.has['eff' + i] || !v.has['price' + i]) { continue; }
			var electric = v['fuel' + i] === 'electric', unit = field(box, 'unit' + i).querySelector('select').value;
			if ((LIQUID.indexOf(unit) < 0) !== electric) { continue; }
			var amount = USE[unit](v['eff' + i]) * km / (electric ? 1 : GAL[v.volume]);
			list.push({ name: v['name' + i] || u.fill(T.number, { n: i }), amount: amount, kind: electric ? 'kwh' : v.volume, cost: amount * v['price' + i] });
		}
		if (list.length < 2) { return { nodes: [u.say(T.need)], text: T.need }; }
		var low = list.reduce(function (a, b) { return b.cost < a.cost ? b : a; }), high = list.reduce(function (a, b) { return b.cost > a.cost ? b : a; }), same = high.cost - low.cost < 0.005;
		var best = function (c) { return !same && c.cost - low.cost < 0.005; };
		var head = same ? T.same : u.fill(T.saves, { name: low.name }), less = same ? '' : u.fill(T.less, { amount: u.money(high.cost - low.cost), name: high.name });
		return {
			nodes: [
				u.big(head, u.money(low.cost), less || T.cost),
				u.bars(T.chart, list.map(function (c) { return [c.name, c.cost, u.money(c.cost), best(c)]; })),
				u.bars(u.fill(T.chart2, { unit: v.dunit }), list.map(function (c) { var x = c.cost / v.distance * 100; return [c.name, x, u.money(x, 2), best(c)]; })),
				u.table([T.vehicle, T.fuel, T.cost, u.fill(T.per, { unit: v.dunit }), T.more, T.years], list.map(function (c) {
					var x = c.cost - low.cost, lead = x < 0.005 ? T.lowest : null;
					return [c.name, u.format(c.amount, 0) + ' ' + T['u_' + c.kind], u.money(c.cost), u.money(c.cost / v.distance, 3), lead || u.money(x), lead || u.money(x * 5)];
				}))
			],
			text: head + '. ' + less
		};
	});
})();
