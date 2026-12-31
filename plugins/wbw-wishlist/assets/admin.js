/* Settings tabs with live preview. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWWL_ADMIN, demo = document.querySelector('.wbwwl-demo'), root = document.documentElement;

	/* ---- colour fields, also on terms and products */
	function colour(input, value) {
		var v = input.getAttribute('data-var');
		if (v && demo) { root.style.setProperty(v, value || input.getAttribute('data-default-color')); }
		$(input).closest('form').trigger('change');
	}
	function colours(scope) {
		$(scope).find('.wbwwl-color').not('.wp-color-picker').wpColorPicker({
			change: function (e, ui) { colour(e.target, ui.color.toString()); },
			clear: function (e) { var input = $(e.target).closest('.wp-picker-container').find('.wp-color-picker')[0]; if (input) { colour(input, ''); } }
		});
	}
	colours(document);

	/* ---- settings page */
	if (!demo) { return; }
	var $tabs = $('.wbwwl-tabs a'), $panels = $('[data-panel]');
	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'general'; }
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		$('.wbwwl-save').prop('hidden', id === 'how-to');
		$('.wbwwl-preview').prop('hidden', id !== 'buttons');
		$('.wbwwl-body').toggleClass('is-wide', id !== 'buttons');
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwwl-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwwl_note=\w+/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		show(this.hash.slice(1));
	});
	show(location.hash.slice(1));

	/* preview */
	var classes = { design: 'wbwwl-d-', motion: 'wbwwl-a-' };
	$('#wbwwl-form').on('input change', '[data-key]', function () {
		var key = this.getAttribute('data-key'), v = this.getAttribute('data-var'), value = this.value;
		if (classes[key]) {
			$(demo).find('.wbwwl').each(function () {
				this.className = this.className.split(' ').filter(function (c) { return c.indexOf(classes[key]) !== 0; }).concat(classes[key] + value).join(' ');
			});
		} else if (key === 'icon') {
			$(demo).find('.wbwwl-ic path').attr('d', T.icons[value]);
		} else if (key === 't_add' || key === 't_added') {
			$(demo).find('.wbwwl-tx').attr(key === 't_add' ? 'data-off' : 'data-on', value || this.placeholder).each(mark);
		} else if (key === 'loop_place') {
			$(demo).find('.wbwwl-loop').toggleClass('wbwwl-p-left', value === 'left').toggleClass('wbwwl-p-right', value !== 'left');
		} else if (key === 'single_style' || key === 'loop_style') {
			style($(demo).find(key === 'loop_style' ? '.wbwwl-loop' : '.wbwwl-single'), value);
		} else if (v && this.type === 'number' && value !== '') {
			root.style.setProperty(v, value + this.getAttribute('data-unit'));
		}
	});
	function style($b, value) {
		var $btn = $b.find('.wbwwl-btn'), add = $('#wbwwl_t_add')[0], added = $('#wbwwl_t_added')[0];
		$btn.empty();
		if (value !== 'text') { $btn.append('<svg class="wbwwl-ic" viewBox="0 0 24 24"><path d="' + T.icons[$('#wbwwl_icon').val()] + '"/></svg>'); }
		if (value !== 'icon') { $('<span class="wbwwl-tx">').attr({ 'data-off': add.value || add.placeholder, 'data-on': added.value || added.placeholder }).appendTo($btn).each(mark); }
		$b.removeClass('wbwwl-st-icon wbwwl-st-both wbwwl-st-text').addClass('wbwwl-st-' + value);
	}
	function mark() { this.textContent = this.getAttribute($(this).closest('.wbwwl-btn').hasClass('is-in') ? 'data-on' : 'data-off'); }
	$(demo).on('click', '.wbwwl-btn', function () { $(this).toggleClass('is-in').find('.wbwwl-tx').each(mark); });
	$('#wbwwl-reset').on('submit', function () { return window.confirm(T.reset); });
});
