/* Settings tabs, colour presets with live preview, and the reset question. */
jQuery(function ($) {
	'use strict';
	var $tabs = $('.wbwmpg-tabs a'), $panels = $('[data-panel]'), preview = document.querySelector('.wbwmpg-preview .wbwmpg');

	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'start'; }
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		$('.wbwmpg-save').prop('hidden', id === 'how-to');
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwmpg-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwmpg_reset=1/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		show(this.hash.slice(1));
	});
	show(location.hash.slice(1));

	function light(hex) {
		return [0.2126, 0.7152, 0.0722].reduce(function (sum, w, i) {
			var c = parseInt(hex.substr(1 + i * 2, 2), 16) / 255;
			return sum + w * (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
		}, 0);
	}
	function ratio(a, b) { a = light(a); b = light(b); return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05); }

	function paint(input, colour) {
		var key = input.getAttribute('data-var');
		preview.style.setProperty(key, colour);
		if (key === '--wbwmpg-a') { preview.style.setProperty('--wbwmpg-ai', ratio(colour, '#ffffff') >= ratio(colour, '#000000') ? '#ffffff' : '#000000'); }
		var bg = key === '--wbwmpg-bg' ? colour : $('#wbwmpg_background').val(), text = key === '--wbwmpg-t' ? colour : $('#wbwmpg_text').val();
		$('.wbwmpg-contrast').prop('hidden', ratio(bg, text) >= 4.5);
	}
	$('.wbwmpg-color').wpColorPicker({
		change: function (e, ui) { paint(e.target, ui.color.toString()); }
	});
	$('[data-preset]').on('click', function () {
		var colours = this.getAttribute('data-preset').split(',');
		$('.wbwmpg-color').each(function (i) { $(this).wpColorPicker('color', colours[i]); });
		$('.wbwmpg-color').each(function (i) { paint(this, colours[i]); });
	});

	$('#wbwmpg-reset').on('submit', function () { return window.confirm(window.WBWMPG_ADMIN.reset); });
});
