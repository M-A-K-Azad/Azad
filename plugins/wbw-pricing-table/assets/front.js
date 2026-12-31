/* WBW Pricing Table: billing periods, explanations, comparison, coming into view */
(function () {
	'use strict';
	var T = (window.wbwptData || {}), $ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

	/* All tables and switches of a group show the same period. An empty group is the group of the page. */
	function boxes(group) { return $('.wbwpt[data-wbwpt]').filter(function (b) { return b.dataset.wbwpt === group; }); }
	function set(group, n, say) {
		boxes(group).forEach(function (b) {
			var max = Math.max.apply(null, $('[data-p]', b).map(function (e) { return +e.dataset.p; }).concat($('.wbwpt-opt input', b).map(function (e) { return +e.value; })).concat(1)), now = Math.min(n, max);
			$('[data-p]', b).forEach(function (e) {
				var on = +e.dataset.p === now;
				e.classList.toggle('is-new', on && e.hidden);
				e.hidden = !on;
			});
			$('.wbwpt-opt input', b).forEach(function (r) { r.checked = +r.value === now; });
			b.dataset.now = now;
		});
		if (say) {
			var s = say.closest('.wbwpt').querySelector('[data-say]');
			if (s && T.now) { s.textContent = T.now.replace('%s', say.parentNode.querySelector('span').textContent); }
		}
	}
	document.addEventListener('change', function (e) {
		var t = e.target, b = t.closest && t.closest('.wbwpt');
		if (!b) { return; }
		if (t.matches('.wbwpt-opt input')) { set(b.dataset.wbwpt, +t.value, t); }
		if (t.matches('[data-pick]')) { pick(b, t); }
		if (t.matches('[data-diff]')) { b.classList.toggle('is-diff', t.checked); }
	});

	/* Comparison on phones: the chosen plan, or two different ones. */
	function pick(b, t) {
		var all = $('[data-pick]', b), n = t.options.length;
		all.forEach(function (o) { if (o !== t && o.value === t.value) { o.value = String((+t.value + 1) % n); } });
		var v = all.map(function (o) { return o.value; });
		$('[data-col]', b).forEach(function (c) { c.classList.toggle('is-cur', v.indexOf(c.dataset.col) > -1); });
	}

	/* Explanations stay inside the screen. */
	function place(tip) {
		var box = tip.querySelector('[role=tooltip]'), clip = tip.closest('.is-swipe'), r, a = 8, z = document.documentElement.clientWidth - 8, x = 0;
		box.style.setProperty('--x', '0px');
		tip.classList.remove('is-below');
		r = box.getBoundingClientRect();
		if (clip) { a = Math.max(a, clip.getBoundingClientRect().left + 4); z = Math.min(z, clip.getBoundingClientRect().right - 4); }
		if (r.left < a) { x = a - r.left; } else if (r.right > z) { x = z - r.right; }
		box.style.setProperty('--x', x + 'px');
		tip.classList.toggle('is-below', tip.getBoundingClientRect().top - r.height < 12);
	}
	['mouseover', 'focusin'].forEach(function (n) {
		document.addEventListener(n, function (e) {
			var tip = e.target.closest && e.target.closest('.wbwpt-tip');
			if (tip && !(e.relatedTarget && tip.contains(e.relatedTarget))) { tip.classList.remove('is-shut'); place(tip); }
		});
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { $('.wbwpt-tip').forEach(function (t) { if (t.matches(':hover,:focus-within,.is-open')) { t.classList.add('is-shut'); t.classList.remove('is-open'); } }); }
	});
	document.addEventListener('click', function (e) {
		var c = e.target.closest ? e.target : null, tip = c && c.closest('.wbwpt-tip'), more = c && c.closest('.wbwpt-more'), flip = c && c.closest('[data-flip]');
		$('.wbwpt-tip.is-open').forEach(function (t) { if (t !== tip) { t.classList.remove('is-open'); } });
		if (tip && c.closest('button')) { tip.classList.remove('is-shut'); tip.classList.add('is-open'); place(tip); }
		if (more) {
			var open = more.getAttribute('aria-expanded') !== 'true', label = more.querySelector('span'), old = label.textContent, first;
			$('.is-fold', document.getElementById(more.getAttribute('aria-controls'))).forEach(function (l) { l.hidden = !open; first = first || l; });
			more.setAttribute('aria-expanded', open);
			label.textContent = more.dataset.less || old;
			more.dataset.less = old;
		}
		if (flip) {
			var r = $('.wbwpt-opt input', flip.parentNode), other = r.filter(function (i) { return !i.checked; })[0];
			if (other) { other.checked = true; other.focus({ preventScroll: true }); other.dispatchEvent(new Event('change', { bubbles: true })); }
		}
	});

	var eye = 'IntersectionObserver' in window ? new IntersectionObserver(function (l) {
		l.forEach(function (x) { if (x.isIntersecting) { eye.unobserve(x.target); x.target.classList.remove('is-wait'); x.target.classList.add('is-in'); } });
	}, { threshold: 0.12 }) : null;

	function init(root) {
		var groups = [];
		$('.wbwpt', root).forEach(function (b) {
			if (b.dataset.ready) { return; }
			b.dataset.ready = '1';
			b.classList.add('is-js');
			if (b.dataset.wbwpt !== undefined && groups.indexOf(b.dataset.wbwpt) < 0) { groups.push(b.dataset.wbwpt); }
			$('tbody', b).forEach(function (t) { t.classList.toggle('is-gone', !t.querySelector('tr:not(.is-same):not(.wbwpt-sec)')); });
			$('[data-pick]', b).slice(0, 1).forEach(function (s) { pick(b, s); });
			$('.wbwpt-plans.is-swipe', b).forEach(function (s) {
				var top = s.querySelector('.is-top');
				if (top && s.scrollWidth > s.clientWidth) { s.scrollLeft += top.getBoundingClientRect().left - s.getBoundingClientRect().left - (s.clientWidth - top.offsetWidth) / 2; }
			});
			if (b.dataset.enter !== undefined && eye && !document.body.classList.contains('elementor-editor-active')) {
				$('.wbwpt-plan', b).forEach(function (p, i) { p.style.setProperty('--d', i * b.dataset.enter + 'ms'); });
				b.classList.add('is-wait');
				eye.observe(b);
			}
		});
		groups.forEach(function (g) { // The first switch of the group decides, also after "back".
			var r = null;
			boxes(g).some(function (b) { r = b.querySelector('.wbwpt-opt input:checked'); return !!r; });
			if (r) { set(g, +r.value); }
		});
	}
	function start() { init(document); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.addEventListener('pageshow', function (e) { if (e.persisted) { $('.wbwpt').forEach(function (b) { delete b.dataset.ready; }); start(); } });
	window.addEventListener('elementor/frontend/init', function () {
		['table', 'single', 'compare', 'switch', 'list'].forEach(function (k) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/wbwpt_' + k + '.default', function (el) { init(el[0] || el); });
		});
	});
})();
