/* The estimate while the customer chooses. The website works it out again when the form is sent. */
(function () {
	'use strict';
	var W = window.WBWQQ, T = W.text;
	function h(tag, cls, kids) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		[].concat(kids == null ? [] : kids).forEach(function (k) { e.appendChild(k.nodeType ? k : document.createTextNode(String(k))); });
		return e;
	}
	function span(a, b) { a = W.money(a); b = W.money(b); return a === b ? a : a + ' – ' + b; }
	W.on('.wbwqq-est', function (box) {
		var data = JSON.parse(box.getAttribute('data-est')), out = box.querySelector('[data-out]'), live = box.querySelector('.wbwqq-result [role=status]');
		var vehicle = box.querySelector('[data-field="vehicle"] select'), cat = box.querySelector('[data-cat]'), timer;
		if (!out) { return; }
		function run() {
			var k = data.k[vehicle.value], rows = [], low = 0, high = 0, hours = 0;
			[].forEach.call(box.querySelectorAll('.wbwqq-service'), function (d) {
				var only = d.getAttribute('data-only'), c = d.querySelector('input'), off = only && only.split(' ').indexOf(vehicle.value) < 0;
				d.hidden = !!off;
				if (off) { c.checked = false; }
				if (!c.checked) { return; }
				var s = data.s[c.value], l = s.l * k, a = s.a * k, b = s.b * k;
				rows.push([s.n, W.money(l), span(a, b), span(l + a, l + b)]);
				low += l + a; high += l + b; hours += s.h;
			});
			[].forEach.call(box.querySelectorAll('[data-in]'), function (g) {
				g.hidden = (cat && cat.value && g.getAttribute('data-in') !== cat.value && !g.querySelector(':checked')) || !g.querySelector('.wbwqq-service:not([hidden])');
			});
			out.textContent = '';
			var text = T.choose;
			if (!rows.length) {
				out.appendChild(h('p', 'wbwqq-say', T.choose));
			} else {
				if (data.tax) { rows.push([T.tax + ' (' + data.tax + '%)', '', '', span(low * data.tax / 100, high * data.tax / 100)]); low *= 1 + data.tax / 100; high *= 1 + data.tax / 100; }
				text = T.total + ': ' + span(low, high);
				out.appendChild(h('div', 'wbwqq-big', [h('p', '', T.total), h('strong', '', span(low, high)), h('p', '', hours ? T.hours.replace('{hours}', W.format(hours, hours % 1 ? 1 : 0)) : '')]));
				var heads = [T.service, T.labour, T.parts, T.both], row = function (cells, tag) { return h('tr', '', cells.map(function (c, i) { var e = h(i ? tag : 'th', '', c); e.setAttribute('scope', tag === 'th' ? 'col' : 'row'); if (i && tag === 'td') { e.removeAttribute('scope'); e.setAttribute('data-label', heads[i]); } return e; })); };
				out.appendChild(h('div', 'wbwqq-scroll', h('table', '', [h('thead', '', row(heads, 'th')), h('tbody', '', rows.map(function (r) { return row(r, 'td'); }))])));
				var err = box.querySelector('[data-field="services"] .wbwqq-err');
				err.hidden = true;
			}
			clearTimeout(timer);
			timer = setTimeout(function () { live.textContent = text; }, 900);
		}
		box.querySelector('.wbwqq-choose').addEventListener('change', run);
		run();
		clearTimeout(timer);
	});
})();
