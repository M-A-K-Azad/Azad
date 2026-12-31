/* When each part is due: by distance, by time, whichever comes first. */
(function () {
	'use strict';
	var W = window.WBWMS, T = W.text, DAY = 864e5;
	function day(s) { var m = /^(\d{4})-(\d\d)-(\d\d)$/.exec(s); return m ? Date.UTC(+m[1], m[2] - 1, +m[3]) : NaN; }
	function months(t, n) {
		var d = new Date(t), y = d.getUTCFullYear(), m = d.getUTCMonth() + n, last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
		return Date.UTC(y, m, Math.min(d.getUTCDate(), last));
	}
	function show(t) {
		try { return new Intl.DateTimeFormat(W.locale, { dateStyle: 'medium', timeZone: 'UTC' }).format(t); } catch (e) { return new Date(t).toISOString().slice(0, 10); }
	}
	W.calc(function (v, u, box, data) {
		var n = new Date(), today = Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()), wrong = {}, last = day(v.date);
		if (v.service > v.mileage) { wrong.mileage = T.more; }
		if (isNaN(last)) { wrong.date = T.date; } else if (last > today) { wrong.date = T.future; }
		Object.keys(data.parts).forEach(function (k) {
			if (v.has[k + '_at'] && v[k + '_at'] > v.mileage) { wrong[k + '_at'] = T.above; }
			if (day(v[k + '_on']) > today) { wrong[k + '_on'] = T.future; }
		});
		if (Object.keys(wrong).length) { return { wrong: wrong }; }
		var perDay = v.yearly / 365.25, km = function (x) { return u.format(x, 0) + ' ' + T.unit; };
		var when = function (x) { return perDay ? today + Math.max(0, x - v.mileage) / perDay * DAY : NaN; };
		var list = [], stops = {};
		Object.keys(data.parts).forEach(function (k) {
			var ek = v.has[k + '_km'] ? v[k + '_km'] : 0, em = v.has[k + '_mo'] ? v[k + '_mo'] : 0;
			if (!ek && !em) { return; }
			var from = v.has[k + '_at'] ? v[k + '_at'] : v.service, on = v[k + '_on'] ? day(v[k + '_on']) : last;
			var at = ek ? from + ek : 0, by = em ? months(on, em) : NaN, guess = ek ? when(at) : NaN;
			var first = isNaN(by) ? guess : (isNaN(guess) ? by : Math.min(by, guess));
			var due = (ek && at <= v.mileage) || by <= today, soon = !due && ((ek && at - v.mileage <= T.soonKm) || first - today <= T.soonDays * DAY);
			list.push({ name: data.parts[k], at: at, first: first, state: due ? 0 : (soon ? 1 : 2) });
			if (ek) {
				for (var x = Math.max(at, v.mileage), i = 0; i < 6; i++, x += ek) { (stops[x] = stops[x] || []).push(data.parts[k]); }
			}
		});
		if (!list.length) { return { nodes: [u.say(T.nothing, 'bad'), u.say(T.manual)], text: T.nothing }; }
		var far = function (a) { return isNaN(a.first) ? Infinity : a.first; };
		list.sort(function (a, b) { return a.state - b.state || (far(a) === far(b) ? 0 : far(a) - far(b)); });
		var head = list[0], late = head.state === 0;
		var names = list.filter(function (r) { return late ? r.state === 0 : (r.first === head.first && r.at === head.at); }).map(function (r) { return r.name; }).join(', ');
		var big = late ? u.format(list.filter(function (r) { return r.state === 0; }).length, 0) : (isNaN(head.first) ? km(head.at) : show(head.first));
		var tone = ['bad', 'warn', 'plain'], word = [T.due, T.soon, T.ok];
		var rows = list.map(function (r) { return [r.name, r.at ? km(r.at) : '–', isNaN(r.first) ? '–' : show(r.first), u.h('span', 'wbwms-badge is-' + tone[r.state], word[r.state])]; });
		var miles = Object.keys(stops).map(Number).sort(function (a, b) { return a - b; }).slice(0, 6);
		return {
			nodes: [
				u.big(late ? T.late : T.next, big, names + (!late && head.at ? ' · ' + km(head.at) : '')),
				u.table([T.part, T.at, T.by, T.state], rows),
				miles.length ? u.h('h3', '', T.miles) : null,
				miles.length ? u.h('ol', 'wbwms-stops', miles.map(function (x) {
					return u.h('li', '', [u.h('strong', '', km(x)), u.h('span', '', x <= v.mileage ? T.now : (perDay ? u.fill(T.around, { date: show(when(x)) }) : '')), u.h('span', 'wbwms-what', stops[x].join(', '))]);
				})) : null,
				u.say(T.manual)
			],
			text: (late ? T.late : T.next) + ': ' + (late ? '' : big + ', ') + names
		};
	});
})();
