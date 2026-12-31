/* WBW Product Badges: puts the badges where the picture really is and follows the chosen variation. */
(function ($) {
	'use strict';
	var S = window.WBWPB;
	if (!S) { return; }
	function all(q, r) { return Array.prototype.slice.call((r || document).querySelectorAll(q)); }

	/* ---- place */
	var main = null, scope = null;
	/* Other plugins replace the whole gallery for a variation: the badges come back into the new one. */
	function keep() {
		var here = document.querySelector('.wbwpb-main');
		if (here && here !== main) { main = here; scope = here.closest('div.product') || document.body; }
		if (!main || main.isConnected) { return; }
		var g = scope.querySelector('.woocommerce-product-gallery, .wp-block-woocommerce-product-gallery');
		if (g && main.querySelector('.wbwpb-b')) { g.appendChild(main); }
	}
	function picture(over) {
		if (over.classList.contains('wbwpb-main')) {
			var g = over.closest('.woocommerce-product-gallery, .wp-block-woocommerce-product-gallery') || over.parentNode;
			/* Not one of the slides: the badges stay while the pictures change. */
			if (over.parentNode !== g) { g.appendChild(over); }
			if (getComputedStyle(g).position === 'static') { g.style.position = 'relative'; }
			return g.querySelector('.flex-viewport, .wc-block-product-gallery-large-image, .wp-block-woocommerce-product-gallery-large-image') || all('img', g).filter(function (i) { return i.offsetWidth > 40 && !over.contains(i); })[0];
		}
		var card = over.closest('.wbwpb-pic, li.product, .wc-block-grid__product, .product') || over.parentNode;
		return all('img', card).filter(function (i) { return i.offsetWidth > 40 && !i.closest('.wbwpb'); })[0];
	}
	var hover = window.matchMedia('(hover:hover)');
	function hits(a, b) { return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top; }
	function place(over) {
		var img = picture(over), base = over.offsetParent;
		if (!img || !base) { return; }
		var a = img.getBoundingClientRect(), b = base.getBoundingClientRect(), s = over.style;
		s.left = (a.left - b.left - base.clientLeft) + 'px'; s.top = (a.top - b.top - base.clientTop) + 'px'; s.width = a.width + 'px'; s.height = a.height + 'px';
		/* Beside a heart, a quick view button or the zoom sign in the same corner. */
		var others = all('.wbwwl-btn, .wbwqv-btn, .woocommerce-product-gallery__trigger, .onsale, .ast-on-card-button, .wc-block-components-product-sale-badge', over.closest('li') || over.closest('.wbwqv-pic, .wbwpb-pic') || over.parentNode).filter(function (o) { return !(hover.matches && o.closest('.wbwqv-rv-hover')); }).map(function (o) { return o.getBoundingClientRect(); }).filter(function (r) { return r.width && r.height; });
		function clash(at) { return all('.wbwpb-b', at).some(function (x) { var r = x.getBoundingClientRect(); return r.width && others.some(function (o) { return hits(r, o); }); }); }
		all('.wbwpb-at', over).forEach(function (at) {
			at.style.marginTop = at.style.marginBottom = '';
			if (at.querySelector('.wbwpb-s-ribbon')) {
				/* A ribbon belongs in a corner, so it goes to a free one. */
				var home = at.wbwpbHome = at.wbwpbHome || at.className;
				at.className = home;
				if (clash(at)) {
					['tl', 'tr', 'br', 'bl'].some(function (c) {
						if (all('.wbwpb-' + c, over).some(function (o) { return o !== at; })) { return false; }
						at.className = 'wbwpb-at wbwpb-' + c;
						return !clash(at);
					}) || (at.className = home);
				}
				return;
			}
			var mid = at.classList.contains('wbwpb-cc'), low = mid || /wbwpb-b[lcr]/.test(at.className), move = 0;
			all('.wbwpb-b', at).forEach(function (x) {
				var r = x.getBoundingClientRect();
				others.forEach(function (o) {
					if (r.width && hits(r, o)) { move = Math.max(move, low ? r.bottom - o.top + 6 : o.bottom - r.top + 6); }
				});
			});
			if (move && move < a.height / 2) { at.style[low ? 'marginBottom' : 'marginTop'] = move * (mid ? 2 : 1) + 'px'; }
			/* No room between two buttons on a very small picture: rather under the one that only shows on hover. */
			if (move && mid && clash(at)) { at.style.marginBottom = ''; }
		});
		over.classList.add('is-set');
		if (window.ResizeObserver && over.wbwpbImg !== img) {
			if (over.wbwpbSeen) { over.wbwpbSeen.disconnect(); }
			over.wbwpbImg = img;
			over.wbwpbSeen = new ResizeObserver(function () {
				place(over);
				clearTimeout(over.wbwpbDue);
				over.wbwpbDue = setTimeout(function () { place(over); }, 150); /* Once more when the other buttons have moved too. */
			});
			over.wbwpbSeen.observe(img); over.wbwpbSeen.observe(base);
		}
	}

	/* ---- end dates, also in pages from a cache */
	function ends() {
		all('.wbwpb-b[data-end]').forEach(function (b) {
			if (b.getAttribute('data-end') * 1000 > Date.now()) { return; }
			var over = b.closest('.wbwpb');
			b.remove();
			if (over && !over.querySelector('.wbwpb-b')) { over.remove(); }
		});
	}

	/* ---- the chosen variation */
	function money(n) {
		var whole = Math.abs(n - Math.round(n)) < 0.005, p = n.toFixed(whole ? 0 : S.places).split('.');
		p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, S.comma);
		return S.format.replace('%1$s', S.symbol).replace('%2$s', p.join(S.point));
	}
	function follow(form, v) {
		keep();
		var box = form.closest('.wbwqv-product, .single-product div.product') || document.body;
		all('.wbwpb-b[data-t]', box).forEach(function (b) {
			if (b.closest('li')) { return; }
			var x = b.querySelector('.wbwpb-x'), img = b.querySelector('img'), was = b.wbwpbText;
			if (was === undefined) { was = b.wbwpbText = x ? x.textContent : img.alt; }
			var text = was, off = false;
			if (v) {
				var full = +v.display_regular_price, now = +v.display_price, exact = full > 0 ? (full - now) / full * 100 : 0, whole = S.round === 'floor' ? Math.floor(exact + 0.0001) : Math.round(exact);
				text = b.getAttribute('data-t');
				off = !(full > now) || (whole < 1 && text.indexOf('[[p]]') >= 0);
				text = text.replace('[[p]]', exact < 100 ? Math.min(99, whole) : 100).replace('[[a]]', money(full - now));
			}
			b.classList.toggle('is-off', off);
			if (x) { x.textContent = text; } else { img.alt = text; }
		});
	}
	$(document.body).on('found_variation', 'form.variations_form', function (e, v) { follow(this, v); }).on('reset_data', 'form.variations_form', function () { follow(this, null); });

	/* ---- start, and lists that change later */
	function refresh() { keep(); ends(); all('.wbwpb-over').forEach(place); }
	var due;
	function later() { clearTimeout(due); due = setTimeout(refresh, 60); }
	function start() {
		refresh();
		window.addEventListener('load', refresh);
		setTimeout(refresh, 500); /* After other plugins have placed their buttons. */
		window.addEventListener('resize', later);
		setInterval(ends, 30000);
		if (window.MutationObserver) {
			new MutationObserver(function (l) {
				if ((main && !main.isConnected) || l.some(function (m) { return Array.prototype.some.call(m.addedNodes, function (n) { return n.nodeType === 1 && ((n.matches('.wbwpb-over') && !n.wbwpbImg) || n.matches('.wbwwl, .wbwqv, .flex-viewport') || n.querySelector('.wbwpb')); }); })) { later(); }
			}).observe(document.body, { childList: true, subtree: true });
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	window.wbwpbRefresh = refresh;
})(jQuery);
