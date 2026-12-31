/* The estimate while the customer fills in the form. The website works it out. */
(function () {
	'use strict';
	var W = window.WBWTV;
	W.on('.wbwtv-worth', function (box) {
		var form = box.closest('form'), timer, turn = 0, last = '';
		function get(k) { var c = form.querySelector('[data-k="' + k + '"]'); return c ? c.value.trim() : ''; }
		function wait() { box.textContent = ''; var p = document.createElement('p'); p.className = 'wbwtv-say'; p.textContent = box.getAttribute('data-wait'); box.appendChild(p); }
		function run() {
			var q = new URLSearchParams({ action: 'wbwtv_value' });
			[].forEach.call(form.querySelectorAll('[data-k]'), function (c) { q.set('car[' + c.getAttribute('data-k') + ']', c.value); });
			if (!/^\d{4}$/.test(get('year')) || !get('mileage') || !get('category') || !get('condition')) { turn++; last = ''; wait(); return; }
			if (q.toString() === last) { return; }
			last = q.toString();
			var my = ++turn;
			fetch(W.ajax + '?' + last, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				/* Made and escaped by the plugin on this website. */
				if (my === turn && r.ok) { box.innerHTML = r.html; }
			}).catch(function () { last = ''; });
		}
		function soon() { clearTimeout(timer); timer = setTimeout(run, 500); }
		form.addEventListener('input', soon);
		form.addEventListener('change', soon);
		run();
	});
})();
