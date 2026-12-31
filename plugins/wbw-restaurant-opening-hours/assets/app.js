/* Keeps the label and the mark for today right on a page that came from a cache or stays open. The same rules are in PHP. */
(function () {
	'use strict';
	var W = window.WBWOH, T = W.text;
	W.on('.wbwoh[data-plan]', function (root) {
		var plan = JSON.parse(root.getAttribute('data-plan')), soon = Number(root.getAttribute('data-soon')) * 60, box = root.querySelector('[data-status]');
		function at(moment) {
			var k = 0;
			plan.days.forEach(function (d, i) { if (d[0] <= moment) { k = i; } });
			return k;
		}
		function state(now) {
			for (var i = 0; i < plan.open.length; i++) {
				var o = plan.open[i];
				if (o[0] <= now && o[1] > now) {
					if (o[1] >= plan.days[plan.days.length - 1][0]) { return ['open', T.open, T.always]; }
					var near = o[1] - now <= soon, more = T.closes.replace('%s', o[3]);
					if (o[5]) { more += '. ' + (o[5] > now ? T.kitchen.replace('%s', o[4]) : T.nokitchen); }
					return [near ? 'soon' : 'open', near ? T.soon : T.open, more];
				}
				if (o[0] > now) {
					var day = at(o[0]), gap = day - at(now), text = gap < 1 ? T.today : (gap === 1 ? T.tomorrow : (gap < 7 ? T.day : T.later));
					return ['closed', T.closed, text.replace('%1$s', o[2]).replace('%2$s', plan.days[day][gap < 7 ? 1 : 3])];
				}
			}
			return ['closed', T.closed, ''];
		}
		function show() {
			var now = Date.now() / 1000, last = plan.days[plan.days.length - 1][0], old = now >= last || now < plan.days[0][0];
			if (box) {
				/* A very old copy of the page knows nothing about today. */
				box.hidden = old;
				if (!old) {
					var s = state(now), text = box.children;
					box.className = 'wbwoh-status is-' + s[0];
					if (text[0].textContent !== s[1]) { text[0].textContent = s[1]; }
					if (text[1].textContent !== s[2]) { text[1].textContent = s[2]; }
				}
			}
			if (old) { return; }
			var day = plan.days[at(now)], today = String(day[2]), other = root.querySelector('[data-other]');
			if (other) { other.hidden = !day[4]; other.querySelector('span').textContent = day[4]; }
			[].forEach.call(root.querySelectorAll('tr[data-days]'), function (tr) {
				var on = tr.getAttribute('data-days').split(' ').indexOf(today) > -1;
				tr.classList.toggle('is-today', on);
				tr.querySelector('em').hidden = !on;
				if (tr.hasAttribute('data-only')) { tr.hidden = !on || !!day[4]; }
			});
		}
		show();
		setInterval(show, 20000);
	});
})();
