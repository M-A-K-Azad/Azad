/* WBW Property Floor Plans – "Floor plans" box: floors, rooms and file pickers. */
(function ($) {
	'use strict';
	var L = window.WBWFPA || {};
	$(function () {
		var $box = $('.wbwfp-a');
		if (!$box.length) { return; }
		$box.on('click', '.wbwfp-a-add', function (e) {
			e.preventDefault();
			var n = parseInt($box.attr('data-next'), 10) || 0;
			$box.find('.wbwfp-a-list').append($box.find('> .wbwfp-a-tmpl-floor').html().replace(/__f__/g, n));
			$box.attr('data-next', n + 1);
			$box.find('.wbwfp-a-hint').remove();
			$box.find('.wbwfp-a-floor').last().find('.wbwfp-a-name').trigger('focus');
		});
		$box.on('click', '.wbwfp-a-del', function (e) { e.preventDefault(); if (window.confirm(L.confirm)) { $(this).closest('.wbwfp-a-floor').remove(); } });
		$box.on('click', '.wbwfp-a-up', function (e) { e.preventDefault(); var $f = $(this).closest('.wbwfp-a-floor'); $f.prev('.wbwfp-a-floor').before($f); });
		$box.on('click', '.wbwfp-a-add-room', function (e) {
			e.preventDefault();
			var $f = $(this).closest('.wbwfp-a-floor'), $t = $f.find('.wbwfp-a-rooms'), n = parseInt($t.attr('data-next'), 10) || 0;
			$t.find('tbody').append($box.find('> .wbwfp-a-tmpl-room').html().replace(/__f__/g, $f.attr('data-f')).replace(/__r__/g, n));
			$t.attr('data-next', n + 1);
			$t.find('tbody tr').last().find('input').first().trigger('focus');
		});
		$box.on('click', '.wbwfp-a-del-room', function (e) { e.preventDefault(); $(this).closest('tr').remove(); });
		$box.on('click', '.wbwfp-a-clear', function (e) { e.preventDefault(); var $w = $(this).closest('.wbwfp-a-file'); $w.find('input').val(''); $w.find('.wbwfp-a-prev').empty(); });
		$box.on('click', '.wbwfp-a-pick', function (e) {
			e.preventDefault();
			var $w = $(this).closest('.wbwfp-a-file');
			var frame = wp.media({ title: $w.data('kind') === 'pdf' ? L.pickPdf : L.pick, button: { text: L.use }, library: { type: ['image', 'application/pdf'] }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				if (a.type !== 'image' && a.mime !== 'application/pdf') { window.alert(L.bad); return; }
				$w.find('input').val(a.id);
				if (a.type === 'image') {
					$w.find('.wbwfp-a-prev').html($('<img alt="">').attr('src', (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail : a).url));
				} else {
					$w.find('.wbwfp-a-prev').html('<span class="wbwfp-a-pdf">PDF</span> ').append(document.createTextNode(a.filename || a.title));
				}
			});
			frame.open();
		});
	});
})(jQuery);
