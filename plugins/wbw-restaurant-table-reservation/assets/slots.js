/* A calendar with free days and times in place of the plain date fields. The website checks everything again. */
(function () {
	'use strict';
	var W = window.WBWTA, T = window.WBWTA_SLOTS;
	if (!W || !T || !window.fetch || !window.Promise) { return; }
	var el = function (tag, attrs, text) {
		var e = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) { e.setAttribute(k, attrs[k]); });
		if (text != null) { e.textContent = text; }
		return e;
	};
	var pad = function (n) { return (n < 10 ? '0' : '') + n; };
	var utc = function (d) { return new Date(d + 'T12:00:00Z'); };
	var say = function (d, how) {
		how.timeZone = 'UTC';
		try { return new Intl.DateTimeFormat(W.locale, how).format(utc(d)); } catch (e) { return d; }
	};
	var full = function (d) { return say(d, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); };

	W.on('[data-wbwta-when]', function (box) {
		var form = box.closest('form'), range = box.getAttribute('data-wbwta-when') === 'range', second = range ? 'until' : 'time';
		var from = box.getAttribute('data-from'), to = box.getAttribute('data-to'), week = Number(box.getAttribute('data-week')) || 0, plain = box.querySelector('[data-plain]');
		var old = { a: plain.querySelector('[name="wbwta[date]"]').value, b: plain.querySelector('[name="wbwta[' + second + ']"]').value };
		var a = el('input', { type: 'hidden', name: 'wbwta[date]' }), b = el('input', { type: 'hidden', name: 'wbwta[' + second + ']' });
		var month = (old.a && old.a >= from && old.a <= to ? old.a : box.getAttribute('data-month') || from).slice(0, 7), known = {}, turn = 0, looked = 0;
		if (month < from.slice(0, 7) || month > to.slice(0, 7)) { month = from.slice(0, 7); }
		a.value = old.a;
		b.value = old.b;
		plain.remove();
		var ui = el('div', { 'class': 'wbwta-pickday' + (range ? ' is-range' : '') }), left = el('div'), side = el('div', { 'class': 'wbwta-side' });
		var bar = el('div', { 'class': 'wbwta-monthbar' }), prev = el('button', { type: 'button', 'aria-label': T.prev }, '\u2039'), next = el('button', { type: 'button', 'aria-label': T.next }, '\u203a'), name = el('strong', { 'aria-live': 'polite' });
		var table = el('table', { 'class': 'wbwta-days' }), state = el('p', { 'class': 'wbwta-pick-state', role: 'status' });
		bar.append(prev, name, next);
		left.append(bar, table);
		ui.append(left, side);
		box.prepend(a, b, ui);
		if (range) { left.append(state); side.remove(); } else { box.insertBefore(state, box.querySelector('.wbwta-err')); }

		function query(more) {
			var q = new URLSearchParams({ action: 'wbwta_slots', key: box.getAttribute('data-key') || '', t: Date.now() });
			[].forEach.call(form.querySelectorAll('[data-k]'), function (c) {
				var m = /\[([a-z_]+)\]$/.exec(c.name);
				if (m && (c.type !== 'radio' || c.checked)) { q.set('what[' + m[1] + ']', c.value); }
			});
			Object.keys(more).forEach(function (k) { q.set(k, more[k]); });
			return fetch(W.ajax + '?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
		}
		function tell() {
			state.textContent = range ? (a.value && b.value ? T.range.replace('{a}', full(a.value)).replace('{b}', full(b.value)) : (a.value ? T.end : T.start))
				: (a.value && b.value ? T.chosen.replace('{day}', full(a.value)).replace('{time}', timeName()) : '');
		}
		function timeName() {
			var list = (known[a.value.slice(0, 7)] || {})[a.value] || [], hit = list.filter(function (t) { return t[0] === b.value; })[0];
			return hit ? hit[1] : b.value;
		}
		function wrong(off) { var p = box.querySelector('.wbwta-err'); p.textContent = off || ''; p.hidden = !off; }
		function free(d) { return (known[d.slice(0, 7)] || {})[d]; }
		function after(d) { var x = utc(d); x.setUTCDate(x.getUTCDate() + 1); return x.toISOString().slice(0, 10); }

		function times() {
			side.textContent = '';
			if (range) { return; }
			var list = a.value ? free(a.value) : null;
			if (!list) { side.append(el('p', {}, T.day)); return; }
			side.append(el('p', {}, T.times.replace('{day}', full(a.value))));
			var set = el('div', { 'class': 'wbwta-times' });
			list.forEach(function (t) {
				var x = el('button', { type: 'button', 'aria-pressed': t[0] === b.value ? 'true' : 'false' }, t[1]);
				x.addEventListener('click', function () {
					b.value = t[0];
					[].forEach.call(set.children, function (y) { y.setAttribute('aria-pressed', y === x ? 'true' : 'false'); });
					wrong();
					tell();
				});
				set.append(x);
			});
			side.append(set);
		}
		function quote() {
			var out = form.querySelector('[data-wbwta-quote]'), my = ++looked;
			if (!out) { return; }
			if (!a.value || !b.value) { out.textContent = ''; return; }
			query({ quote: 1, from: a.value, to: b.value }).then(function (r) {
				/* Made and escaped by the plugin on this website. */
				if (my === looked) { out.innerHTML = r.ok ? r.html : ''; if (!r.ok) { wrong(r.message); } }
			}).catch(function () { wrong(T.failed); });
		}
		function pick(d) {
			wrong();
			if (!range) { a.value = d; b.value = ''; }
			else if (!a.value || b.value || d < a.value) {
				if (free(d) !== 1) { return; }
				a.value = d; b.value = '';
			} else {
				/* 1: free, 2: only for the return, 3: only between pickup and return */
				var ok = d === a.value || free(d) === 1 || free(d) === 2, x = a.value;
				while (ok && x < d) { ok = free(x) === 1 || free(x) === 3; x = after(x); }
				if (ok) { b.value = d; } else { a.value = ''; wrong(T.gap); }
			}
			draw(d);
			times();
			tell();
			quote();
		}
		function draw(focus) {
			var y = Number(month.slice(0, 4)), m = Number(month.slice(5)), n = new Date(Date.UTC(y, m, 0)).getUTCDate(), lead = (new Date(Date.UTC(y, m - 1, 1)).getUTCDay() - week + 7) % 7;
			var head = el('tr'), body = el('tbody'), row = el('tr'), i, days = known[month] || {}, th = el('thead');
			name.textContent = say(month + '-01', { month: 'long', year: 'numeric' });
			prev.disabled = month <= from.slice(0, 7);
			next.disabled = month >= to.slice(0, 7);
			for (i = 0; i < 7; i++) { var d0 = '2024-09-' + pad(1 + (week + i) % 7), h = el('th', { scope: 'col', 'aria-label': say(d0, { weekday: 'long' }) }, say(d0, { weekday: 'short' })); head.append(h); }
			for (i = 0; i < lead; i++) { row.append(el('td')); }
			for (i = 1; i <= n; i++) {
				if (row.children.length === 7) { body.append(row); row = el('tr'); }
				(function (d) {
					var on = !!days[d] && days[d] !== 3, hit = d === a.value || (range && d === b.value), c = el('td');
					var x = el('button', { type: 'button', 'aria-label': full(d) + (on ? (days[d] === 2 ? ', ' + T.back : '') : ', ' + T.busy), 'aria-pressed': hit ? 'true' : 'false' }, String(i));
					if (!on) { x.setAttribute('aria-disabled', 'true'); x.tabIndex = -1; } else { x.addEventListener('click', function () { pick(d); }); }
					if (days[d] === 2) { x.className = 'is-back'; }
					if (range && a.value && b.value && d > a.value && d < b.value) { x.className = 'is-between'; }
					x.setAttribute('data-d', d);
					c.append(x);
					row.append(c);
				})(month + '-' + pad(i));
			}
			while (row.children.length < 7) { row.append(el('td')); }
			body.append(row);
			th.append(head);
			table.replaceChildren(th, body);
			if (focus) { var at = table.querySelector('[data-d="' + focus + '"]'); if (at) { at.focus(); } }
		}
		function load(first) {
			var my = ++turn, at = month;
			if (known[at]) { draw(); times(); tell(); return; }
			draw();
			ui.setAttribute('aria-busy', 'true');
			state.textContent = T.loading;
			query({ month: at }).then(function (r) {
				if (my !== turn) { return; }
				ui.removeAttribute('aria-busy');
				if (!r.ok) { known = {}; draw(); times(); state.textContent = r.message; return; }
				known[at] = Array.isArray(r.days) ? {} : r.days;
				var any = Object.keys(known[at]).length;
				/* When nothing is left in this month, the next one is shown at once. */
				if (!any && first && at < to.slice(0, 7)) { step(1, first - 1); return; }
				if (!range && a.value.slice(0, 7) === at && !free(a.value)) { a.value = ''; b.value = ''; }
				if (!range && b.value && a.value.slice(0, 7) === at && !free(a.value).some(function (t) { return t[0] === b.value; })) { b.value = ''; }
				draw();
				times();
				tell();
				if (!any) { state.textContent = T.none; }
				if (range) { quote(); }
			}).catch(function () { if (my === turn) { ui.removeAttribute('aria-busy'); state.textContent = ''; wrong(T.failed); } });
		}
		function step(by, first) {
			var x = utc(month + '-01');
			x.setUTCMonth(x.getUTCMonth() + by);
			month = x.toISOString().slice(0, 7);
			load(first || 0);
		}
		prev.addEventListener('click', function () { step(-1); });
		next.addEventListener('click', function () { step(1); });
		form.addEventListener('change', function (e) {
			if (e.target.hasAttribute && e.target.hasAttribute('data-k')) {
				/* An empty choice has no free times to show. */
				known = {};
				wrong();
				if (range) { quote(); }
				load(0);
			}
		});
		load(3);
	});
})();
