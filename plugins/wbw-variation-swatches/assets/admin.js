/* Settings tabs with live preview, colour and picture fields, and variation galleries. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWSW_ADMIN, demo = document.querySelector('.wbwsw-demo'), root = document.documentElement;

	/* ---- colour fields, also on terms and products */
	function colour(input, value) {
		var v = input.getAttribute('data-var');
		if (v && demo) { root.style.setProperty(v, value || input.getAttribute('data-default-color')); }
		$(input).closest('form').trigger('change');
	}
	function colours(scope) {
		$(scope).find('.wbwsw-color').not('.wp-color-picker').wpColorPicker({
			change: function (e, ui) { colour(e.target, ui.color.toString()); },
			clear: function (e) { var input = $(e.target).closest('.wp-picker-container').find('.wp-color-picker')[0]; if (input) { colour(input, ''); } }
		});
	}
	colours(document);

	/* ---- pictures */
	function choose(multiple, done) {
		var frame = wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: multiple });
		frame.on('select', function () { done(frame.state().get('selection').toJSON()); });
		frame.open();
	}
	function thumb(a) { return $('<img alt="">').attr('src', a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url); }

	$(document).on('click', '.wbwsw-pic-add', function () {
		var $p = $(this).closest('.wbwsw-pic');
		choose(false, function (list) {
			$p.find('input').val(list[0].id).trigger('change');
			$p.find('.wbwsw-pic-v').empty().append(thumb(list[0]));
			$p.find('.wbwsw-pic-x').prop('hidden', false);
		});
	}).on('click', '.wbwsw-pic-x', function () {
		var $p = $(this).closest('.wbwsw-pic');
		$p.find('input').val('').trigger('change');
		$p.find('.wbwsw-pic-v').empty();
		this.hidden = true;
	});
	/* WordPress adds terms without loading the page again: empty the fields for the next one. */
	$(document).ajaxSuccess(function (e, xhr, o) {
		if (typeof o.data === 'string' && o.data.indexOf('action=add-tag') > -1 && xhr.responseText.indexOf('wp_error') < 0) {
			$('#addtag .wp-picker-clear, #addtag .wbwsw-pic-x').trigger('click');
		}
	});

	/* ---- variation galleries */
	function store($g) {
		$g.find('input').val($g.find('li').map(function () { return this.getAttribute('data-id'); }).get().join(',')).trigger('change');
		$g.closest('.woocommerce_variation').addClass('variation-needs-update');
		$('button.cancel-variation-changes, button.save-variation-changes').prop('disabled', false);
		$('#variable_product_options').trigger('woocommerce_variations_input_changed');
	}
	$(document).on('click', '.wbwsw-gal-add', function () {
		var $g = $(this).closest('.wbwsw-gal');
		choose(true, function (list) {
			list.forEach(function (a) {
				if ($g.find('li[data-id="' + a.id + '"]').length) { return; }
				$('<li>').attr('data-id', a.id).append(thumb(a), $('<button type="button" class="wbwsw-gal-x">×</button>').attr('aria-label', T.remove)).appendTo($g.find('ul'));
			});
			store($g);
		});
	}).on('click', '.wbwsw-gal-x', function () {
		var $g = $(this).closest('.wbwsw-gal');
		$(this).parent().remove();
		store($g);
	});

	/* ---- settings page */
	if (!demo) { return; }
	var $tabs = $('.wbwsw-tabs a'), $panels = $('[data-panel]');
	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'general'; }
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		$('.wbwsw-save').prop('hidden', id === 'how-to');
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwsw-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwsw_note=\w+/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		show(this.hash.slice(1));
	});
	show(location.hash.slice(1));

	var classes = { shape: 'wbwsw-s-', mark: 'wbwsw-m-', motion: 'wbwsw-a-', oos: 'wbwsw-o-', none: 'wbwsw-n-' };
	$(demo).find('.wbwsw-list').each(function (i) { $(this).children().last().addClass(['is-oos', 'is-none', ''][i]); });
	$('#wbwsw-form').on('input change', '[data-key]', function () {
		var key = this.getAttribute('data-key'), v = this.getAttribute('data-var');
		if (classes[key]) {
			demo.className = demo.className.split(' ').filter(function (c) { return c.indexOf(classes[key]) !== 0; }).concat(classes[key] + this.value).join(' ');
		} else if (key === 'names') {
			demo.classList.toggle('wbwsw-names', this.checked);
		} else if (key === 'align') {
			root.style.setProperty('--wbwsw-al', this.value);
		} else if (key === 'tip') {
			$('.wbwsw-tip-demo').prop('hidden', !this.checked);
		} else if (v && this.type === 'number' && this.value !== '') {
			root.style.setProperty(v, this.value + this.getAttribute('data-unit'));
		}
	});
	$(demo).on('click', '.wbwsw-i', function () { $(this).addClass('is-on').siblings().removeClass('is-on'); });
	$('.wbwsw-tip-demo').prop('hidden', !$('#wbwsw_tip').prop('checked'));
	$('#wbwsw-reset').on('submit', function () { return window.confirm(T.reset); });
});
