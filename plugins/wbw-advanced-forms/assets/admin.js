/* WBW Advanced Forms: dashboard */
(function () {
	'use strict';
	var box = document.querySelector('.wbwaf-admin'), links = box.querySelectorAll('.wbwaf-navtabs a');
	function show() {
		var key = location.hash.slice(1), hit = box.querySelector('[data-panel="' + key.replace(/[^\w-]/g, '') + '"]') ? key : box.querySelector('[data-panel]').dataset.panel;
		box.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== hit; });
		links.forEach(function (a) { var on = a.hash === '#' + hit; a.classList.toggle('is-active', on); if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); } });
	}
	window.addEventListener('hashchange', function () { show(); window.scrollTo(0, 0); });
	show();
	box.addEventListener('submit', function (e) {
		var b = e.submitter, d = b && b.name === 'do' ? b.value : (e.target.elements.do && e.target.elements.do.value);
		if (d === 'delete' && !(b && b.name === 'sep') && !window.confirm(box.dataset.sure)) { e.preventDefault(); }
	});
	box.addEventListener('click', function (e) {
		var a = e.target.closest('[data-all]');
		if (e.target.matches('[data-tick]')) { box.querySelectorAll('[name="ids[]"]').forEach(function (c) { c.checked = e.target.checked; }); }
		if (e.target.matches('.wbwaf-script')) { e.target.select(); }
		if (a) { box.querySelectorAll('[name="on[]"]').forEach(function (c) { c.checked = !!a.dataset.all; }); }
	});
})();
