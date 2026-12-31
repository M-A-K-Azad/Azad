/* Suggests the intervals of the chosen task. The website fills them in too when they stay empty. */
(function () {
	'use strict';
	var W = window.WBWQQ;
	W.on('form [data-k="task"]', function (c) {
		var f = c.form, id = f.querySelector('[name="wbwqq[id]"]'), m = f.querySelector('[data-k="m"]'), k = f.querySelector('[data-k="k"]'), mine = ['', ''];
		if (id || !m || !k) { return; }
		c.addEventListener('change', function () {
			var e = W.text.every[c.value] || ['', ''];
			if (m.value === mine[0]) { m.value = e[0]; }
			if (k.value === mine[1]) { k.value = e[1]; }
			mine = e;
		});
	});
})();
