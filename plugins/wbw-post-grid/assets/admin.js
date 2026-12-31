/* WBW Post Grid: dashboard */
(function () {
	'use strict';
	var box = document.querySelector('.wbwbw-admin'), links = box.querySelectorAll('.wbwbw-navtabs a'), rows = box.querySelector('.wbwbw-rows'), n = 1000;
	function show() {
		var key = location.hash.slice(1), hit = box.querySelector('[data-panel="' + key.replace(/[^\w-]/g, '') + '"]') ? key : 'widgets';
		box.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== hit; });
		links.forEach(function (a) { var on = a.hash === '#' + hit; a.classList.toggle('is-active', on); if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); } });
	}
	window.addEventListener('hashchange', function () { show(); window.scrollTo(0, 0); });
	show();
	box.addEventListener('click', function (e) {
		var a = e.target.closest('[data-all]'), d = e.target.closest('[data-del]');
		if (a) { box.querySelectorAll('[name="on[]"]').forEach(function (c) { c.checked = !!a.dataset.all; }); }
		if (d) { d.closest('li').remove(); }
	});
	box.addEventListener('change', function (e) {
		if (e.target.matches('[data-type]')) { e.target.closest('li').querySelector('.wbwbw-cats').hidden = e.target.value !== 'post'; }
	});
	document.getElementById('wbwbw-add').addEventListener('click', function () {
		rows.insertAdjacentHTML('beforeend', document.getElementById('wbwbw-row').innerHTML.replace(/__i__/g, n++));
		rows.lastElementChild.querySelector('select').focus();
	});
})();
