(function () {
	var nav = document.getElementById('site-navigation');
	if (!nav) { return; }
	var btn = nav.querySelector('.menu-toggle');
	if (!btn) { return; }
	btn.addEventListener('click', function () {
		var open = nav.classList.toggle('toggled');
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
})();
