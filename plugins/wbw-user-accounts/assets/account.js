/* WBW Real Estate User Accounts – show password, strength meter, photo preview. */
(function () {
	'use strict';
	var L = window.WBWUA || { show: 'Show', hide: 'Hide', levels: ['Too short', 'Weak', 'OK', 'Good', 'Strong'] };

	document.addEventListener('click', function (e) {
		var b = e.target.closest('.wbwua-eye');
		if (!b) { return; }
		var input = document.getElementById(b.getAttribute('aria-controls'));
		if (!input) { return; }
		var show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		b.textContent = show ? L.hide : L.show;
		b.setAttribute('aria-pressed', show ? 'true' : 'false');
	});

	function score(p) {
		if (p.length < 8) { return 0; }
		var s = 1;
		if (p.length >= 12) { s++; }
		if (/[a-z]/.test(p) && /[A-Z]/.test(p)) { s++; }
		if (/\d/.test(p) && /[^A-Za-z0-9]/.test(p)) { s++; }
		return Math.min(4, s);
	}
	var colors = ['#ef4444', '#f97316', '#eab308', '#22c55e', '#16a34a'];
	document.addEventListener('input', function (e) {
		if (!e.target.matches('[data-meter]')) { return; }
		var form = e.target.closest('form'), m = form && form.querySelector('.wbwua-meter');
		if (!m) { return; }
		var v = e.target.value, s = score(v);
		m.hidden = !v;
		m.querySelector('span').style.setProperty('--w', ((s + 1) * 20) + '%');
		m.querySelector('span').style.setProperty('--c', colors[s]);
		m.querySelector('em').textContent = L.levels[s];
	});

	document.addEventListener('change', function (e) {
		if (!e.target.matches('[data-preview]') || !e.target.files || !e.target.files[0]) { return; }
		var img = e.target.closest('.wbwua-photo').querySelector('img');
		if (img) {
			img.removeAttribute('srcset');
			img.src = URL.createObjectURL(e.target.files[0]);
		}
	});

	// Stop double submits.
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!f.classList || !f.classList.contains('wbwua-form')) { return; }
		var btn = f.querySelector('button[type=submit]');
		if (f.dataset.sent) { e.preventDefault(); return; }
		f.dataset.sent = '1';
		if (btn) { btn.style.opacity = '.7'; }
		setTimeout(function () { delete f.dataset.sent; if (btn) { btn.style.opacity = ''; } }, 8000);
	});
})();
