/* WBW Property Manager – property editor box. */
(function ($) {
	'use strict';
	$(function () {
		var $box = $('.wbwpm-box');
		$box.on('click', '.wbwpm-box-tabs a', function (e) {
			e.preventDefault();
			var t = $(this).data('tab');
			$box.find('.wbwpm-box-tabs a').removeClass('is-active');
			$(this).addClass('is-active');
			$box.find('.wbwpm-box-panel').removeClass('is-active').filter('[data-panel="' + t + '"]').addClass('is-active');
		});

		function sync($g) {
			var ids = $g.find('.wbwpm-thumbs li').map(function () { return $(this).data('id'); }).get();
			$g.find('input[type=hidden]').val(ids.join(','));
		}

		$('.wbwpm-gallery').each(function () {
			var $g = $(this);
			if ($g.data('multiple')) {
				$g.find('.wbwpm-thumbs').sortable({ update: function () { sync($g); } });
			}
		});

		$box.on('click', '.wbwpm-x', function () {
			var $g = $(this).closest('.wbwpm-gallery');
			$(this).closest('li').remove();
			sync($g);
		});

		$box.on('click', '.wbwpm-pick', function (e) {
			e.preventDefault();
			var $g = $(this).closest('.wbwpm-gallery'), multi = !!$g.data('multiple');
			var frame = wp.media({
				title: multi ? WBWPM.pick : WBWPM.pick1,
				button: { text: multi ? WBWPM.use : WBWPM.pick1 },
				library: multi ? { type: 'image' } : {},
				multiple: multi ? 'add' : false
			});
			frame.on('select', function () {
				var $ul = $g.find('.wbwpm-thumbs');
				if (!multi) { $ul.empty(); }
				frame.state().get('selection').each(function (att) {
					var a = att.toJSON();
					if ($ul.find('li[data-id="' + a.id + '"]').length) { return; }
					var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : (a.type === 'image' ? a.url : a.icon);
					var $li = $('<li/>').attr('data-id', a.id).append($('<img/>').attr({ src: src, alt: '' }));
					if (a.type !== 'image') { $li.append($('<span class="wbwpm-file"/>').text(a.filename)); }
					$li.append($('<button type="button" class="wbwpm-x">×</button>').attr('aria-label', WBWPM.remove));
					$ul.append($li);
				});
				sync($g);
			});
			frame.open();
		});
	});
})(jQuery);
