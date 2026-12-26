/* Settings tabs with live preview. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWQV_ADMIN, root = document.documentElement, form = document.getElementById('wbwqv-form');
	if (!form) { return; }
	var pop = document.querySelector('.wbwqv-stagein .wbwqv-root'), box = document.querySelector('.wbwqv-stagebox'), btn = document.querySelector('.wbwqv-demo .wbwqv'), open = 'general';
	pop.classList.add('is-in');

	function field(key) { return form.querySelector('[data-key="' + key + '"]'); }
	function swap(el, prefix, value) { el.className = el.className.split(' ').filter(function (c) { return c.indexOf(prefix) !== 0; }).concat(prefix + value).join(' '); }

	function colour(input, value) {
		var v = input.getAttribute('data-var'), key = input.getAttribute('data-key');
		value = value || input.getAttribute('data-default-color');
		if (v) { root.style.setProperty(v, value); }
		if (key === 'c_cart' || key === 'c_cart_t') { pop.querySelector('.single_add_to_cart_button').style.setProperty(key === 'c_cart' ? 'background' : 'color', value || '', 'important'); }
	}
	$('.wbwqv-color').wpColorPicker({
		change: function (e, ui) { colour(e.target, ui.color.toString()); },
		clear: function (e) { var input = $(e.target).closest('.wp-picker-container').find('.wp-color-picker')[0]; if (input) { colour(input, ''); } }
	});

	/* ---- tabs */
	var $tabs = $('.wbwqv-navtabs a'), $panels = $('[data-panel]');
	function fit() {
		var phone = open === 'mobile';
		box.classList.toggle('is-phone', phone);
		pop.classList.toggle('is-phone', phone);
		box.style.setProperty('--s', box.clientWidth / 1240);
	}
	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'general'; }
		open = id;
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		var kind = { button: 'button', popup: 'popup', content: 'popup', motion: 'popup', mobile: 'popup' }[id];
		$('.wbwqv-save').prop('hidden', id === 'how-to');
		$('.wbwqv-preview').prop('hidden', !kind);
		$('.wbwqv-body').toggleClass('is-wide', !kind);
		$('[data-show]').each(function () { var s = this.getAttribute('data-show'); this.hidden = s !== kind && s !== id; });
		fit();
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwqv-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwqv_note=\w+/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		show(this.hash.slice(1));
	});
	show(location.hash.slice(1));
	$(window).on('resize', fit);

	/* ---- preview */
	function play() {
		pop.classList.remove('is-in');
		setTimeout(function () { pop.classList.add('is-in'); }, +field('speed').value + 120);
	}
	function icon() {
		var img = $('.wbwqv-pickimg img')[0], $old = $(btn).find('.wbwqv-ic');
		$old.replaceWith(+field('icon_img').value && img.src ? $('<img class="wbwqv-ic" alt="">').attr('src', img.src) : $('<svg class="wbwqv-ic" viewBox="0 0 24 24"><path d="' + T.icons[field('icon').value] + '"/></svg>'));
	}
	var classes = { layout: 'wbwqv-l-', m_layout: 'wbwqv-m-', anim: 'wbwqv-a-' };
	$(form).on('input change', '[data-key]', function () {
		var key = this.getAttribute('data-key'), v = this.getAttribute('data-var'), value = this.value, part = pop.querySelector('[data-part="' + key + '"]');
		if (classes[key]) {
			swap(pop, classes[key], value);
			if (key === 'anim') { play(); }
		} else if (key === 'style') { swap(btn, 'wbwqv-st-', value);
		} else if (key === 'place') { if (!/before|after|none/.test(value)) { swap(btn, 'wbwqv-p-', value); }
		} else if (key === 'icon' || key === 'icon_img') { icon();
		} else if (key === 't_button') { btn.querySelector('.wbwqv-tx').textContent = value || this.placeholder;
		} else if (key === 't_link') { pop.querySelector('.wbwqv-link a').textContent = (value || this.placeholder) + ' →';
		} else if (key === 's_qty') { pop.classList.toggle('wbwqv-noqty', !this.checked);
		} else if (part) {
			part.hidden = !this.checked;
			if (key === 's_image') { pop.querySelector('.wbwqv-product').classList.toggle('wbwqv-nopic', !this.checked); }
		} else if (v && value !== '' && !this.classList.contains('wbwqv-color')) { root.style.setProperty(v, value + (this.getAttribute('data-unit') || '')); }
	});
	if (!field('s_image').checked) { pop.querySelector('.wbwqv-product').classList.add('wbwqv-nopic'); }
	$('.wbwqv-play').on('click', play);
	$(btn).on('click', 'a', function (e) { e.preventDefault(); });

	/* ---- own icon */
	$('.wbwqv-pick').on('click', function () {
		var frame = wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			$('.wbwqv-pickimg img').attr('src', a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url).prop('hidden', false);
			$('.wbwqv-unpick').prop('hidden', false);
			$(field('icon_img')).val(a.id).trigger('change');
		});
		frame.open();
	});
	$('.wbwqv-unpick').on('click', function () {
		$('.wbwqv-pickimg img').prop('hidden', true);
		$(this).prop('hidden', true);
		$(field('icon_img')).val(0).trigger('change');
	});
	$('#wbwqv-reset').on('submit', function () { return window.confirm(T.reset); });
});
