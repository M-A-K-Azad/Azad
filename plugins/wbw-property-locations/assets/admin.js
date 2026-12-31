/* WBW Property Locations – admin: photo picker, level presets, ready-made import lists. */
jQuery(function ($) {
	'use strict';
	var cfg = window.wbwlocAdmin || {};

	$(document).on('click', '.wbwloc-pick', function (e) {
		e.preventDefault();
		var box = $(this).closest('.wbwloc-imgfield');
		if (!window.wp || !wp.media) { return; }
		var frame = wp.media({ title: cfg.choose, button: { text: cfg.use }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && (a.sizes.medium || a.sizes.thumbnail) || a).url;
			box.find('input').val(a.id);
			box.find('.wbwloc-imgprev').html($('<img alt="">').attr('src', url));
			box.find('.wbwloc-unpick').prop('hidden', false);
		});
		frame.open();
	});
	$(document).on('click', '.wbwloc-unpick', function (e) {
		e.preventDefault();
		var box = $(this).closest('.wbwloc-imgfield');
		box.find('input').val('');
		box.find('.wbwloc-imgprev').empty();
		$(this).prop('hidden', true);
	});
	// After "Add New Location" (AJAX), clear the photo.
	$(document).ajaxComplete(function (ev, xhr, s) {
		if (s && s.data && String(s.data).indexOf('action=add-tag') > -1) {
			$('#addtag .wbwloc-imgfield input').val('');
			$('#addtag .wbwloc-imgprev').empty();
			$('#addtag .wbwloc-unpick').prop('hidden', true);
		}
	});

	$('#wbwloc-preset').on('change', function () {
		var labels = (cfg.presets || {})[this.value];
		if (!labels) { return; }
		$('.wbwloc-labels input').each(function (i) { $(this).val(labels[i] || ''); });
	});

	$('.wbwloc-preset').on('click', function () {
		var text = (cfg.imports || {})[$(this).data('preset')];
		var area = $('#wbwloc-lines');
		if (!text) { return; }
		area.val((area.val().trim() ? area.val().trim() + '\n' : '') + text).trigger('focus');
	});
});
