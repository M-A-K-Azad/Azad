/* WBW Variation Swatches: works on top of WooCommerce's own variation form, which stays in charge. */
(function ($) {
	'use strict';
	var S = window.WBWSW, $doc = $(document), HOLD = 'wbwswGallery';
	document.documentElement.classList.add('wbwsw-js');

	/* ---------------------------------------------------------------- shared */

	/** ok, oos (every match is sold out) or none (no such combination). */
	function state(list, name, value, chosen) {
		var found = false, stock = false;
		list.forEach(function (v) {
			if (v.a[name] && v.a[name] !== value) { return; }
			for (var key in chosen) {
				if (key !== name && chosen[key] && v.a[key] && v.a[key] !== chosen[key]) { return; }
			}
			found = true;
			stock = stock || v.stock;
		});
		return found ? (stock ? 'ok' : 'oos') : 'none';
	}

	function paint(item, on, st) {
		var off = !on && (st === 'none' || (st === 'oos' && !S.oosClick)), name = item.getAttribute('data-name');
		item.classList.toggle('is-on', on);
		item.classList.toggle('is-oos', st === 'oos');
		item.classList.toggle('is-none', st === 'none');
		item.classList.toggle('is-off', off);
		item.setAttribute('aria-checked', on ? 'true' : 'false');
		if (off) { item.setAttribute('aria-disabled', 'true'); } else { item.removeAttribute('aria-disabled'); }
		item.setAttribute('aria-label', name + (st === 'ok' ? '' : ', ' + S.text[st]));
	}

	/** One swatch of a group can be reached with Tab: the chosen one, else the first that can be used. */
	function tabStop(list) {
		var items = $(list).children('[role=radio]'), stop = items.filter('.is-on')[0] || items.not('.is-off').filter(':visible')[0] || items[0];
		items.each(function () { this.tabIndex = this === stop ? 0 : -1; });
	}

	/* ---------------------------------------------------------------- product page */

	function sync(form) {
		var $form = $(form), data = $form.data('product_variations'), chosen = {}, list = null;
		var $sets = $form.find('.wbwsw').not('.wbwsw-loop');
		if (!$sets.length) { return; }
		if (Array.isArray(data)) {
			list = data.filter(function (v) { return v.variation_is_visible !== false; }).map(function (v) {
				return { a: v.attributes, stock: v.is_in_stock };
			});
		}
		$form.find('.variations select').each(function () { chosen[$(this).data('attribute_name') || this.name] = this.value; });
		$sets.each(function () {
			var select = $(this).children('select')[0] || $(this).find('select')[0], box = $(this).children('.wbwsw-list')[0], text = '';
			if (!select || !box) { return; }
			var name = $(select).data('attribute_name') || select.name;
			$(box).children('.wbwsw-i').each(function () {
				var value = this.getAttribute('data-value'), on = select.value !== '' && select.value === value;
				var has = Array.prototype.some.call(select.options, function (o) { return o.value === value && !o.disabled; });
				paint(this, on, list ? state(list, name, value, chosen) : (has ? 'ok' : 'none'));
				if (on) { text = this.getAttribute('data-name'); this.classList.remove('is-extra'); }
			});
			tabStop(box);
			if (S.chosen && select.id) {
				var $label = $form.find('label').filter(function () { return this.htmlFor === select.id; }).first(), $out = $label.children('.wbwsw-chosen');
				if (!$out.length) { $out = $('<span class="wbwsw-chosen" aria-live="polite"></span>').appendTo($label); }
				text = text ? ': ' + text : '';
				if ($out.text() !== text) { $out.text(text); }
			}
		});
	}

	function pick(item) {
		var $set = $(item).closest('.wbwsw'), select = $set.find('select')[0], value = item.getAttribute('data-value');
		if (!select || item.classList.contains('is-off')) { return; }
		if (select.value === value) {
			if (!S.clear) { return; }
			value = '';
		}
		/* WooCommerce refreshes the list of values when a dropdown gets the focus. */
		$(select).trigger('focusin').val(value).trigger('change');
		var form = $set.closest('.variations_form')[0];
		if (form) { sync(form); }
	}

	$doc.on('wc_variation_form woocommerce_update_variation_values check_variations reset_data', '.variations_form', function () { sync(this); });
	$doc.on('change', '.variations_form .variations select', function () { sync($(this).closest('.variations_form')[0]); });
	$(function () { $('.variations_form').each(function () { sync(this); }); });

	/* Variation gallery: the original gallery is put aside, and comes back when it is needed. */
	function gallery(form) {
		return $(form).closest('.product').find('.woocommerce-product-gallery').first();
	}
	function restore(form, variation) {
		var $old = $(form).data(HOLD);
		if (!$old) { return; }
		gallery(form).replaceWith($old);
		$(form).removeData(HOLD).removeData(HOLD + 'Html');
		if ($.fn.wc_variations_image_update) { $(form).wc_variations_image_update(variation || false); }
	}
	$doc.on('found_variation', '.variations_form', function (e, v) {
		var $now = gallery(this), $form = $(this);
		if (!v || !v.wbwsw_gallery) { restore(this, v); return; }
		if (!$now.length || !$.fn.wc_product_gallery || $form.data(HOLD + 'Html') === v.wbwsw_gallery) { return; }
		var $base = $form.data(HOLD) || $now, tag = ($base.find('.woocommerce-product-gallery__wrapper')[0] || document.createElement('div')).tagName;
		var $new = $('<div>').attr({ 'class': $base.attr('class').replace('--without-images', '--with-images'), 'data-columns': $base.attr('data-columns') || 4 }).css('opacity', 0);
		$new.append($(document.createElement(tag)).addClass('woocommerce-product-gallery__wrapper').html(v.wbwsw_gallery));
		if ($form.data(HOLD)) { $now.replaceWith($new); } else { $now.after($new); $form.data(HOLD, $now.detach()); }
		$form.data(HOLD + 'Html', v.wbwsw_gallery);
		$new.trigger('wc-product-gallery-before-init', [$new[0], window.wc_single_product_params]);
		$new.wc_product_gallery(window.wc_single_product_params);
		$new.trigger('wc-product-gallery-after-init', [$new[0], window.wc_single_product_params]);
		window.setTimeout(function () { $new.css('opacity', 1); }, 600); /* also when a theme has no slider */
	});
	$doc.on('reset_image reset_data', '.variations_form', function () { restore(this, false); });

	/* ---------------------------------------------------------------- product lists */

	function loop(box) {
		var d = $(box).data('wbwsw');
		if (!d) {
			d = { list: $(box).data('variations') || [], names: $(box).data('attributes') || [], chosen: {}, url: $(box).data('url') };
			var $card = $(box).closest('li.product, .wc-block-product, .e-loop-item, .product');
			/* The shortcode inside a product page must not change that page's own picture and price. */
			d.card = $card.find('.variations_form').length ? $() : $card;
			d.img = d.card.find('img').not('.wbwsw img').first();
			d.imgWas = { src: d.img.attr('src'), srcset: d.img.attr('srcset') };
			d.price = d.card.find('.price, .wc-block-components-product-price').not('.wbwsw *').first();
			d.priceWas = d.price.html();
			d.button = d.card.find('a.product_type_variable, a.add_to_cart_button').not('.ast-on-card-button').first(); /* not Astra's small icon */
			d.buttonWas = { html: d.button.html(), href: d.button.attr('href'), label: d.button.attr('aria-label') };
			$(box).data('wbwsw', d);
		}
		return d;
	}

	function address(url, args) {
		var u = new URL(url, location.href);
		$.each(args, function (k, v) { if (v) { u.searchParams.set(k, v); } });
		return u.href;
	}

	function fits(v, chosen) {
		return Object.keys(chosen).every(function (k) { return !chosen[k] || !v.a[k] || v.a[k] === chosen[k]; });
	}

	function setImage($img, src, srcset) {
		$img.attr('src', src);
		if (srcset) { $img.attr('srcset', srcset); } else { $img.removeAttr('srcset'); }
	}

	function refresh(box) {
		var d = loop(box), any = d.names.some(function (n) { return d.chosen[n]; }), all = d.names.length && d.names.every(function (n) { return d.chosen[n]; });
		var match = d.list.filter(function (v) { return any && fits(v, d.chosen); }), v = all ? match[0] : null, pic = match.filter(function (m) { return m.img; })[0];
		$(box).find('.wbwsw-g').each(function () {
			var name = this.getAttribute('data-attribute');
			$(this).find('.wbwsw-i').each(function () {
				var value = this.getAttribute('data-value');
				paint(this, d.chosen[name] === value, state(d.list, name, value, d.chosen));
			});
			tabStop($(this).children('.wbwsw-list')[0]);
		});
		$(box).children('.wbwsw-msg').removeClass('is-good').text(v && !v.stock ? S.text.oos.charAt(0).toUpperCase() + S.text.oos.slice(1) : '');
		if (d.img.length) {
			if (pic) { setImage(d.img, pic.img[0], pic.img[1]); } else { setImage(d.img, d.imgWas.src, d.imgWas.srcset); }
		}
		if (d.price.length) { d.price.html(v && v.price ? v.price : d.priceWas); }
		if (d.button.length) {
			var buy = v && v.buy && S.cart;
			d.button.toggleClass('wbwsw-cart', !!buy).removeClass('added').data('wbwswBox', box);
			d.card.find('.added_to_cart').remove();
			if (buy) {
				d.button.text(S.text.add).attr('aria-label', S.text.add).attr('href', address(d.url, $.extend({ 'add-to-cart': box.getAttribute('data-product'), variation_id: v.id }, d.chosen)));
			} else {
				d.button.html(d.buttonWas.html).attr('href', any ? address(d.url, d.chosen) : d.buttonWas.href);
				if (d.buttonWas.label) { d.button.attr('aria-label', d.buttonWas.label); } else { d.button.removeAttr('aria-label'); }
			}
		}
		d.now = v;
	}

	$(function () { $('.wbwsw-loop[data-variations]').each(function () { refresh(this); }); });

	$doc.on('click', 'a.wbwsw-cart', function (e) {
		var $b = $(this), box = $b.data('wbwswBox'), d = box && loop(box);
		if (!d || !d.now || !S.ajax) { return; } /* the link adds it too */
		e.preventDefault();
		if ($b.hasClass('loading')) { return; }
		$b.addClass('loading').removeClass('added');
		$(document.body).trigger('adding_to_cart', [$b, { product_id: d.now.id, quantity: 1 }]);
		$.post(S.ajax, { variation_id: d.now.id, attributes: d.chosen }).done(function (r) {
			if (!r || r.error) { $(box).children('.wbwsw-msg').removeClass('is-good').text((r && r.message) || S.text.failed); return; }
			if (S.redirect) { window.location = S.redirect; return; }
			$(document.body).trigger('added_to_cart', [r.fragments, r.cart_hash, $b]);
			if (!window.wc_add_to_cart_params) {
				/* Block themes do not load the script that shows "View cart" and refreshes the cart. */
				document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true, detail: { preserveCartData: false } }));
				$(box).children('.wbwsw-msg').addClass('is-good').text(S.text.added + ' ').append($('<a></a>').attr('href', S.cartUrl).text(S.text.view));
			}
		}).fail(function () { $(box).children('.wbwsw-msg').text(S.text.failed); }).always(function () { $b.removeClass('loading'); });
	});

	/* ---------------------------------------------------------------- clicks and keys */

	function press(item) {
		var box = $(item).closest('.wbwsw-loop')[0];
		if (!box) { pick(item); return; }
		if (item.classList.contains('is-off')) { return; }
		var d = loop(box), name = $(item).closest('.wbwsw-g').attr('data-attribute'), value = item.getAttribute('data-value');
		if (d.chosen[name] === value) {
			if (!S.clear) { return; }
			value = '';
		}
		d.chosen[name] = value;
		refresh(box);
	}
	$doc.on('click', '.wbwsw .wbwsw-i[role=radio]', function (e) { e.preventDefault(); press(this); });
	$doc.on('keydown', '.wbwsw .wbwsw-i[role=radio]', function (e) {
		var step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
		if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); press(this); return; }
		if (!step) { return; }
		e.preventDefault();
		if (getComputedStyle(this).direction === 'rtl' && /Left|Right/.test(e.key)) { step = -step; }
		var $all = $(this).siblings('[role=radio]').addBack().not('.is-off').filter(':visible'), next = $all[($all.index(this) + step + $all.length) % $all.length];
		if (next) { this.tabIndex = -1; next.tabIndex = 0; next.focus(); }
	});
	$doc.on('click', '.wbwsw button.wbwsw-more', function () {
		var $list = $(this).parent().addClass('is-open'), first = $list.children('.is-extra')[0];
		$(this).remove();
		if (first) { first.tabIndex = 0; first.focus(); }
	});

	/* ---------------------------------------------------------------- tooltip */

	if (S.tip) {
		var $tip = null, hover = window.matchMedia('(hover: hover)');
		var hide = function () { if ($tip) { $tip.remove(); $tip = null; } };
		var show = function (item) {
			hide();
			var text = item.getAttribute('data-tip'), img = item.getAttribute('data-img'), st = item.classList.contains('is-none') ? 'none' : (item.classList.contains('is-oos') ? 'oos' : '');
			if (item.classList.contains('wbwsw-t-label') && !img && !st && text === item.getAttribute('data-name')) { return; } /* it would only repeat the label */
			$tip = $('<div class="wbwsw-tip" aria-hidden="true"></div>');
			if (img) { $('<img alt="">').attr('src', img).appendTo($tip); }
			$('<span></span>').text(text + (st ? ' – ' + S.text[st] : '')).appendTo($tip);
			$tip.appendTo(document.body);
			var r = item.querySelector('.wbwsw-b').getBoundingClientRect(), w = $tip.outerWidth(), h = $tip.outerHeight(), top = r.top - h - 9;
			if ((S.tipPos === 'bottom' && r.bottom + h + 9 < window.innerHeight) || top < 4) { top = r.bottom + 9; }
			$tip.css({ top: top, left: Math.max(6, Math.min(window.innerWidth - w - 6, r.left + r.width / 2 - w / 2)) }).addClass('is-in');
		};
		$doc.on('mouseenter', '.wbwsw .wbwsw-i', function () { if (hover.matches) { show(this); } });
		$doc.on('focusin', '.wbwsw .wbwsw-i', function () { if (this.matches(':focus-visible')) { show(this); } });
		$doc.on('mouseleave focusout click', '.wbwsw .wbwsw-i', hide);
		$doc.on('keydown', function (e) { if (e.key === 'Escape') { hide(); } });
		window.addEventListener('scroll', hide, { passive: true, capture: true });
	}

	/* For lists that are loaded later, such as endless scrolling or product filters. */
	window.wbwswRefresh = function () {
		$('.variations_form').each(function () { sync(this); });
		$('.wbwsw-loop[data-variations]').each(function () { refresh(this); });
	};
})(jQuery);
