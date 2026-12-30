/* Progress of the checklist, and a button that marks the rest of a part as passed. */
(function () {
	'use strict';
	var W = window.WBWQQ, T = W.text;
	W.on('.wbwqq-list', function (list) {
		var box = list.querySelector('.wbwqq-progress'), points = list.querySelectorAll('.wbwqq-point'), timer;
		function count() {
			var done = list.querySelectorAll('.wbwqq-marks :checked').length, bad = list.querySelectorAll('.is-fail :checked').length;
			var text = T.progress.replace('{done}', W.format(done)).replace('{all}', W.format(points.length)).replace('{bad}', W.format(bad));
			box.querySelector('i').style.width = (points.length ? done / points.length * 100 : 0) + '%';
			clearTimeout(timer);
			timer = setTimeout(function () { box.querySelector('p').textContent = text; }, box.hidden ? 0 : 250);
			if (done) { var e = list.querySelector('.wbwqq-err'); e.hidden = true; }
		}
		[].forEach.call(list.querySelectorAll('.wbwqq-set'), function (set) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'wbwqq-btn is-quiet is-small';
			b.textContent = T.all;
			b.setAttribute('aria-label', T.all + ': ' + set.querySelector('legend').textContent);
			b.addEventListener('click', function () {
				[].forEach.call(set.querySelectorAll('.wbwqq-point'), function (p) { if (!p.querySelector(':checked')) { p.querySelector('[value=pass]').checked = true; } });
				count();
			});
			set.appendChild(b);
		});
		list.addEventListener('change', count);
		count();
		box.hidden = false;
	});
})();
