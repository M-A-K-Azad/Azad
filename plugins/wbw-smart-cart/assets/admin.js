/* WBW Smart Cart – settings page: tabs, colour pickers, presets and live preview. */
(function ($) {
	'use strict';
	var A = window.WBWSC_ADMIN || {};
	var $pv = $('#wbwsc-preview');

	/* ---------- tabs ---------- */
	function showTab(id) {
		var $t = $('.wbwsc-tabs a[href="#' + id + '"]');
		if (!$t.length) { return; }
		$('.wbwsc-tabs a').removeClass('is-active');
		$t.addClass('is-active');
		$('.wbwsc-panel').removeClass('is-active').filter('[data-panel="' + id + '"]').addClass('is-active');
		$('.wbwsc-save').toggle(id !== 'how-to');
	}
	$('.wbwsc-tabs a').on('click', function (e) {
		e.preventDefault();
		var id = this.getAttribute('href').slice(1);
		showTab(id);
		history.replaceState(null, '', '#' + id);
	});
	if (location.hash) { showTab(location.hash.slice(1)); }

	/* ---------- preview ---------- */
	function shade(hex, pct) {
		var m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
		if (!m) { return hex; }
		var n = parseInt(m[1], 16), f = (100 + pct) / 100;
		var c = [n >> 16, (n >> 8) & 255, n & 255].map(function (v) {
			return ('0' + Math.max(0, Math.min(255, Math.round(v * f))).toString(16)).slice(-2);
		});
		return '#' + c.join('');
	}
	function val(key) {
		return $('.wbwsc-color[data-key="' + key + '"]').val();
	}
	function isSolid(group) {
		return $('input[data-style="' + group + '"]:checked').val() === 'solid';
	}
	function paint() {
		if (!$pv.length) { return; }
		var el = $pv[0];
		$('.wbwsc-color').each(function () {
			el.style.setProperty(this.getAttribute('data-var'), this.value);
		});
		el.style.setProperty('--wbwsc-c2', isSolid('cart') ? val('color_cart_1') : val('color_cart_2'));
		el.style.setProperty('--wbwsc-b2', isSolid('buy') ? val('color_buy_1') : val('color_buy_2'));
		el.style.setProperty('--wbwsc-mb', 'linear-gradient(135deg,' + val('color_minus_bg') + ',' + shade(val('color_minus_bg'), -18) + ')');
		el.style.setProperty('--wbwsc-pb', 'linear-gradient(135deg,' + val('color_plus_bg') + ',' + shade(val('color_plus_bg'), -18) + ')');
		el.style.setProperty('--wbwsc-r', $('#wbwsc-radius').val() + 'px');
		$('.wbwsc-group-cart').toggleClass('is-solid', isSolid('cart'));
		$('.wbwsc-group-buy').toggleClass('is-solid', isSolid('buy'));
	}

	$('.wbwsc-color').wpColorPicker({
		change: function (e, ui) {
			this.value = ui.color.toString();
			paint();
		},
		clear: function () { setTimeout(paint, 0); }
	});
	$('input[data-style]').on('change', paint);
	$('#wbwsc-radius').on('input', function () {
		$(this).next('output').text(this.value);
		paint();
	});
	$('[data-preview-text]').on('input', function () {
		$pv.find('[data-label="' + this.getAttribute('data-preview-text') + '"]').text(this.value);
	});

	/* ---------- presets ---------- */
	$('.wbwsc-preset').on('click', function () {
		var p = A.presets && A.presets[this.getAttribute('data-preset')];
		if (!p) { return; }
		(A.keys || []).forEach(function (k, i) {
			$('.wbwsc-color[data-key="' + k + '"]').wpColorPicker('color', p[1][i]);
		});
		paint();
	});

	paint();
})(jQuery);
