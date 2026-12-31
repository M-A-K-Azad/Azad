(function () {
	var b = document.createElement('button');
	b.className = 'wbwtoc-top';
	b.type = 'button';
	b.setAttribute('aria-label', 'Back to top');
	b.textContent = '↑';
	b.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
	document.body.appendChild(b);
	var onScroll = function () { b.classList.toggle('is-visible', window.scrollY > 600); };
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();
})();
