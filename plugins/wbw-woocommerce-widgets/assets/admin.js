/* WBW WooCommerce Widgets: dashboard */
(function ($) {
	'use strict';
	var box = document.querySelector('.wbwew-admin'), links = box.querySelectorAll('.wbwew-navtabs a'), rows = box.querySelector('.wbwew-rows'), n = 1000;
	function show() {
		var key = location.hash.slice(1), hit = box.querySelector('[data-panel="' + key.replace(/[^\w-]/g, '') + '"]') ? key : 'widgets';
		box.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== hit; });
		links.forEach(function (a) { var on = a.hash === '#' + hit; a.classList.toggle('is-active', on); if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); } });
		$(document.body).trigger('wc-enhanced-select-init');
	}
	window.addEventListener('hashchange', function () { show(); window.scrollTo(0, 0); });
	show();
	box.addEventListener('click', function (e) {
		var a = e.target.closest('[data-all]'), d = e.target.closest('[data-del]');
		if (a) { box.querySelectorAll('[name="on[]"]').forEach(function (c) { c.checked = !!a.dataset.all; }); }
		if (d) { d.closest('li').remove(); }
	});
	document.getElementById('wbwew-add').addEventListener('click', function () {
		rows.insertAdjacentHTML('beforeend', document.getElementById('wbwew-row').innerHTML.replace(/__i__/g, n++));
		$(document.body).trigger('wc-enhanced-select-init');
		rows.lastElementChild.querySelector('select').focus();
	});
})(jQuery);
