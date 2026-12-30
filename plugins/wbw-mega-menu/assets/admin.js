/* WBW Mega Menu: dashboard */
(function () {
	'use strict';
	var box = document.querySelector('.wbwmm-admin'), links = box.querySelectorAll('.wbwmm-navtabs a');
	function show() {
		var key = location.hash.slice(1), hit = box.querySelector('[data-panel="' + key.replace(/[^\w-]/g, '') + '"]') ? key : box.querySelector('[data-panel]').dataset.panel;
		box.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== hit; });
		links.forEach(function (a) { var on = a.hash === '#' + hit; a.classList.toggle('is-active', on); if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); } });
	}
	window.addEventListener('hashchange', function () { show(); window.scrollTo(0, 0); });
	show();
	box.addEventListener('click', function (e) {
		var a = e.target.closest('[data-all]');
		if (a) { box.querySelectorAll('[name="on[]"]').forEach(function (c) { c.checked = !!a.dataset.all; }); }
	});
})();
