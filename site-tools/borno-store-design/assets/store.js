/* Borno Store Design: phone menu, and the search bar's place in the header. */
(function () {
	var button = document.querySelector('.bsd-menu-button');
	var menu = document.getElementById('bsd-menu');
	if (button && menu) {
		var row = menu.closest('.bsd-nav-row') || menu;
		var set = function (open) {
			row.classList.toggle('is-open', open);
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		};
		button.addEventListener('click', function () { set(!row.classList.contains('is-open')); });
		document.addEventListener('keydown', function (e) {
			if ('Escape' === e.key && row.classList.contains('is-open')) { set(false); button.focus(); }
		});
	}

	// Borno Orbit Search has moved into the header by now. If it is not there, the plain form stays.
	function search() {
		var bar = document.getElementById('bsoSearch');
		var slot = document.querySelector('.bsd-search');
		if (!bar || !slot) return;
		if (bar.parentNode !== slot) slot.appendChild(bar);
		bar.classList.add('bso-ready');
		// One steady hint instead of the typed-out ones.
		var field = bar.querySelector('.bso-input');
		if (field) {
			field.placeholder = 'খাতা, কলম, কাগজ খুঁজুন';
			Object.defineProperty(field, 'placeholder', { configurable: true, get: function () { return field.getAttribute('placeholder'); }, set: function () {} });
		}
		slot.classList.add('has-orbit');
	}
	search();
	window.addEventListener('load', search);
})();
