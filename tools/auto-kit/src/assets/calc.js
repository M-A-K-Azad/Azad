/* Reads the fields of a calculator, checks them and shows the result. Nothing is sent anywhere. */
(function () {
	'use strict';
	var W = window.WBWQQ;
	function h(tag, cls, kids) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		[].concat(kids == null ? [] : kids).forEach(function (k) { if (k != null && k !== '') { e.appendChild(k.nodeType ? k : document.createTextNode(String(k))); } });
		return e;
	}
	function fill(s, words) { return String(s).replace(/\{(\w+)\}/g, function (m, k) { return words[k] == null ? m : words[k]; }); }
	/* Parts of a result. */
	function kit(box) {
		var u = {
			h: h, fill: fill, format: W.format,
			money: function (n, places) {
				var was = W.currency;
				W.currency = box.wbwqqCur;
				var s = W.money(n, places);
				W.currency = was;
				return s;
			},
			big: function (label, value, note) { return h('div', 'wbwqq-big', [h('p', '', label), h('strong', '', value), note ? h('p', '', note) : null]); },
			lines: function (rows) {
				return h('ul', 'wbwqq-lines', rows.filter(Boolean).map(function (r) { return h('li', r[2] ? 'is-sum' : '', [h('span', '', r[0]), h('span', '', r[1])]); }));
			},
			say: function (text, tone) { return h('p', 'wbwqq-say' + (tone ? ' is-' + tone : ''), text); },
			/* Bars with their value beside them; the length is the share of the largest. */
			bars: function (title, rows) {
				var top = Math.max.apply(null, rows.map(function (r) { return Math.abs(r[1]); })) || 1;
				return h('div', 'wbwqq-bars', [h('h3', '', title)].concat(rows.map(function (r) {
					var bar = h('i', ''), wide = Math.max(0, r[1]) / top * 100;
					bar.style.width = wide.toFixed(2) + '%';
					bar.setAttribute('aria-hidden', 'true');
					return h('div', 'wbwqq-bar-row' + (r[3] ? ' is-best' : ''), [h('span', '', r[0]), h('span', 'wbwqq-track', bar), h('b', '', r[2])]);
				})));
			},
			table: function (heads, rows) {
				var tr = function (cells, tag) { return h('tr', '', cells.map(function (c, i) { var e = h(i ? tag : 'th', '', c); e.scope = tag === 'th' ? 'col' : 'row'; if (tag === 'td' && i) { e.removeAttribute('scope'); e.setAttribute('data-label', heads[i]); } return e; })); };
				var t = h('table', '', [h('thead', '', tr(heads, 'th')), h('tbody', '', rows.map(function (r) { return tr(r, 'td'); }))]);
				var s = h('div', 'wbwqq-scroll', t);
				s.tabIndex = 0;
				s.setAttribute('role', 'region');
				s.setAttribute('aria-label', heads[0]);
				return s;
			}
		};
		return u;
	}
	W.calcError = function (field, text) {
		var part = text && field.closest('details');
		if (part) { part.open = true; }
		var p = field.querySelector('.wbwqq-err'), c = field.querySelector('input,select');
		if (p) { p.textContent = text; p.hidden = !text; }
		if (c) { if (text) { c.setAttribute('aria-invalid', 'true'); } else { c.removeAttribute('aria-invalid'); } }
	};
	/* One field: { v: value, wrong: text } */
	W.calcRead = function (c, spec, text) {
		if (c.type === 'checkbox') { return { v: c.checked }; }
		var raw = String(c.value).trim();
		if (['number', 'whole', 'money'].indexOf(spec.type) < 0) { return { v: raw }; }
		if (raw === '') { return spec.need ? { v: 0, wrong: text.need } : { v: 0, empty: true }; }
		var n = W.number(raw);
		if (isNaN(n)) { return { v: 0, wrong: text.number }; }
		if (n < spec.min || n > spec.max) { return { v: 0, wrong: text.range.replace('%1$s', W.format(spec.min, spec.min % 1 ? 2 : 0)).replace('%2$s', W.format(spec.max, 0)) }; }
		return { v: spec.type === 'whole' ? Math.round(n) : n };
	};
	/* sum(values, parts, box, data) returns { nodes: [...], text: 'for screen readers', wrong: { key: text } } */
	W.calc = function (sum) {
		W.on('.wbwqq-calc', function (box) {
			var data = JSON.parse(box.getAttribute('data-calc')), out = box.querySelector('[data-out]'), live = box.querySelector('.wbwqq-result [role=status]'), form = box.querySelector('form'), cur = box.querySelector('[data-currency]'), timer;
			box.wbwqqCur = cur ? cur.value : W.currency;
			var u = kit(box);
			function run() {
				var v = { has: {} }, bad = false;
				Object.keys(data.fields).forEach(function (key) {
					var f = form.querySelector('[data-field="' + key + '"]'), c = f && f.querySelector('input,select');
					if (!c) { return; }
					var r = W.calcRead(c, data.fields[key], data.text);
					v[key] = r.v;
					v.has[key] = !r.empty && !r.wrong;
					W.calcError(f, r.wrong || '');
					bad = bad || !!r.wrong;
				});
				var r = bad ? null : sum(v, u, box, data);
				if (r && r.wrong) {
					Object.keys(r.wrong).forEach(function (key) { W.calcError(form.querySelector('[data-field="' + key + '"]'), r.wrong[key]); });
					r = null;
				}
				out.textContent = '';
				(r ? r.nodes : [u.say(data.text.fix, 'bad')]).forEach(function (n) { if (n) { out.appendChild(n); } });
				clearTimeout(timer);
				timer = setTimeout(function () { live.textContent = r ? r.text : data.text.fix; }, 900);
			}
			box.wbwqqRun = run;
			if (cur) {
				cur.addEventListener('change', function () {
					box.wbwqqCur = cur.value;
					[].forEach.call(box.querySelectorAll('.wbwqq-cur'), function (s) { s.textContent = cur.value; });
					run();
				});
			}
			form.addEventListener('input', run);
			form.addEventListener('change', run);
			form.addEventListener('submit', function (e) { e.preventDefault(); run(); });
			form.addEventListener('reset', function () { setTimeout(function () { box.dispatchEvent(new CustomEvent('wbwqq:reset')); run(); }, 0); });
			run();
			setTimeout(function () { live.textContent = ''; clearTimeout(timer); }, 0);
		});
	};
	W.calcKit = kit;
})();
