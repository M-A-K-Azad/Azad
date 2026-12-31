/* WBW Real Estate Reviews: star picker words, confirm dialogs, auto sort, carousels. */
(function () {
	'use strict';
	var cfg = window.WBWRV || { i18n: {} };
	var t = cfg.i18n || {};

	function each(sel, fn, root) {
		Array.prototype.forEach.call((root || document).querySelectorAll(sel), fn);
	}

	// Star picker: say the word for the chosen rating.
	each('.wbwrv-rate', function (fs) {
		var out = fs.querySelector('.wbwrv-rate-word');
		function show(v) {
			if (out) {
				out.textContent = v && t.stars ? t.stars[v] || '' : '';
			}
		}
		fs.addEventListener('change', function (e) {
			if (e.target.name === 'rating') {
				show(+e.target.value);
			}
		});
		var on = fs.querySelector('input:checked');
		show(on ? +on.value : 0);
	});

	// Client-side check before sending, so errors show without a page load.
	each('.wbwrv-form', function (f) {
		f.addEventListener('submit', function (e) {
			var bad = null;
			if (!f.querySelector('input[name=rating]:checked')) {
				bad = f.querySelector('.wbwrv-rate input');
			}
			each('[required]', function (el) {
				if (!bad && el.type !== 'radio' && !el.checkValidity()) {
					bad = el;
				}
			}, f);
			if (bad) {
				e.preventDefault();
				var fs = bad.closest('.wbwrv-rate');
				if (fs) {
					fs.scrollIntoView({ block: 'center', behavior: 'smooth' });
					bad.focus();
					fs.animate && fs.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(6px)' }, { transform: 'translateX(0)' }], { duration: 260 });
				} else {
					bad.reportValidity();
				}
				return;
			}
			var b = f.querySelector('button[type=submit]');
			if (b) {
				b.disabled = true;
				b.style.opacity = '.7';
			}
		});
	});

	each('.wbwrv-report', function (f) {
		f.addEventListener('submit', function (e) {
			if (!window.confirm(t.report || 'Report this review?')) {
				e.preventDefault();
			}
		});
	});
	each('.wbwrv-del', function (f) {
		f.addEventListener('submit', function (e) {
			if (!window.confirm(t['delete'] || 'Delete your review?')) {
				e.preventDefault();
			}
		});
	});

	each('.wbwrv-sort-select', function (s) {
		s.addEventListener('change', function () {
			s.form.submit();
		});
	});

	// Carousels.
	each('.wbwrv-slider:not(.is-grid)', function (sl) {
		var tr = sl.querySelector('.wbwrv-track');
		var prev = sl.querySelector('.is-prev');
		var next = sl.querySelector('.is-next');
		if (!tr || !prev || !next) {
			return;
		}
		function step() {
			var c = tr.firstElementChild;
			return c ? c.getBoundingClientRect().width + 16 : tr.clientWidth;
		}
		function upd() {
			prev.disabled = tr.scrollLeft < 4;
			next.disabled = tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 4;
		}
		prev.addEventListener('click', function () {
			tr.scrollBy({ left: -step(), behavior: 'smooth' });
		});
		next.addEventListener('click', function () {
			tr.scrollBy({ left: step(), behavior: 'smooth' });
		});
		tr.addEventListener('scroll', upd, { passive: true });
		tr.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') {
				e.preventDefault();
				next.click();
			} else if (e.key === 'ArrowLeft') {
				e.preventDefault();
				prev.click();
			}
		});
		window.addEventListener('resize', upd);
		upd();
	});
})();
