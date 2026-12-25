(function () {
	var b = document.createElement('button');
	b.className = 'bornobd-top';
	b.type = 'button';
	b.setAttribute('aria-label', 'উপরে যান');
	b.textContent = '↑';
	b.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
	document.body.appendChild(b);
	var f = function () { b.classList.toggle('is-visible', window.scrollY > 600); };
	window.addEventListener('scroll', f, { passive: true });
	f();
})();
