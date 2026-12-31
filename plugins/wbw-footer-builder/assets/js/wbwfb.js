/* WBW Footer Builder – front end: phone accordion, newsletter, back to top. No jQuery. */
(function () {
	'use strict';
	var f = document.getElementById('wbwfb');
	var C = window.WBWFB || {};

	if (f) {
		// Accordion on phones: tap a heading in the primary footer.
		f.addEventListener('click', function (e) {
			var h = e.target.closest('.wbwfb-main .wbwfb-fold > .wbwfb-h');
			if (!h || !f.classList.contains('wbwfb-acc')) { return; }
			if (getComputedStyle(h, '::after').content === 'none') { return; } // Not in phone layout.
			h.parentNode.classList.toggle('is-open');
			h.setAttribute('aria-expanded', h.parentNode.classList.contains('is-open') ? 'true' : 'false');
		});
		f.querySelectorAll('.wbwfb-main .wbwfb-fold > .wbwfb-h').forEach(function (h) {
			h.setAttribute('role', 'button');
			h.setAttribute('tabindex', '0');
			h.setAttribute('aria-expanded', 'false');
			h.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); h.click(); }
			});
		});

		// Newsletter saved on the site: send without leaving the page.
		f.querySelectorAll('form.wbwfb-nl[data-ajax]').forEach(function (form) {
			form.addEventListener('submit', function (e) {
				var msg = form.querySelector('.wbwfb-nl-msg');
				var btn = form.querySelector('button');
				var email = form.querySelector('input[type=email]');
				if (!window.fetch || !C.url) { return; }
				e.preventDefault();
				if (!email.value || !email.checkValidity()) {
					msg.textContent = C.err || '';
					msg.classList.add('is-err');
					return;
				}
				btn.disabled = true;
				fetch(C.url, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (d) {
						msg.textContent = d.msg || '';
						msg.classList.toggle('is-err', !d.ok);
						if (d.ok) { form.reset(); }
					})
					.catch(function () { form.submit(); })
					.then(function () { btn.disabled = false; });
			});
		});
	}

	// Back to top.
	var top = document.querySelector('.wbwfb-top-btn');
	if (top) {
		var onScroll = function () { top.classList.toggle('is-on', window.scrollY > 500); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
		top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
	}
})();
