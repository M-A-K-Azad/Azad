/* WBW Real Estate Core – admin: open the tab from the menu, plugin filter, copy report, design preview. */
jQuery(function ($) {
	'use strict';
	var tab = new URLSearchParams(location.search).get('tab');
	if (tab && !location.hash) { $('.wbwre-tabs a[href="#' + tab + '"]').trigger('click'); }

	function filter() {
		var q = ($('#wbwcore-q').val() || '').toLowerCase().trim(), missing = $('#wbwcore-missing').is(':checked');
		$('.wbwcore-card[data-name]').each(function () {
			var ok = (!q || this.getAttribute('data-name').indexOf(q) > -1) && (!missing || this.getAttribute('data-have') === '0');
			$(this).toggle(ok);
		});
		$('.wbwcore-grid').each(function () {
			var any = $(this).children(':visible').length > 0;
			$(this).toggle(any).prev('.wbwcore-group').toggle(any);
		});
	}
	$('#wbwcore-q').on('input', filter);
	$('#wbwcore-missing').on('change', filter);

	$(document).on('click', '[data-copy]', function () {
		var el = $($(this).data('copy'))[0], btn = $(this), old = btn.text();
		if (!el) { return; }
		el.select();
		(navigator.clipboard ? navigator.clipboard.writeText(el.value) : Promise.resolve(document.execCommand('copy'))).then(function () {
			btn.text('✓'); setTimeout(function () { btn.text(old); }, 1500);
		});
	});

	var prev = $('.wbwcore-preview');
	$('#wbwcore-brand_color').on('wbwre:change change', function () { prev.css('--c', $(this).val()); });
	$('#wbwcore-brand_radius').on('input', function () { prev.css('--r', (parseInt(this.value, 10) || 0) + 'px'); });
});
