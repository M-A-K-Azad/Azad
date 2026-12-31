/* WBW Real Estate – shared settings tabs, colour pickers and sortable lists. */
(function ($) {
	'use strict';
	$(function () {
		var $tabs = $('.wbwre-tabs a'), $panels = $('.wbwre-panel');
		function show(id) {
			$tabs.removeClass('is-active').filter('[href="#' + id + '"]').addClass('is-active');
			$panels.removeClass('is-active').filter('[data-panel="' + id + '"]').addClass('is-active');
			var inForm = $panels.filter('[data-panel="' + id + '"]').closest('form').length > 0;
			$('[data-save]').toggle(inForm);
			$(document).trigger('wbwre:tab', [id]);
		}
		$tabs.on('click', function (e) {
			e.preventDefault();
			var id = $(this).attr('href').slice(1);
			show(id);
			history.replaceState(null, '', '#' + id);
		});
		var h = location.hash.slice(1);
		if ($tabs.length) {
			show(h && $panels.filter('[data-panel="' + h + '"]').length ? h : $tabs.first().attr('href').slice(1));
		}
		if ($.fn.wpColorPicker) {
			$('.wbwre-color').wpColorPicker({ change: function (e, ui) { $(e.target).val(ui.color.toString()).trigger('wbwre:change'); }, clear: function (e) { $(e.target).closest('.wp-picker-container').find('.wbwre-color').trigger('wbwre:change'); } });
		}
		if ($.fn.sortable) {
			$('.wbwre-sortable').sortable({ axis: 'y', update: function () { $(this).find('input[type=hidden]').first().trigger('change'); } });
		}
	});
})(jQuery);
