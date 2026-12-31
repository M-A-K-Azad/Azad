/* WBW Property Gallery – "Gallery extras" box: pick before / after photos. */
(function ($) {
	'use strict';
	$(function () {
		var $box = $('.wbwpg-box');
		if (!$box.length) { return; }
		$box.on('click', '.wbwpg-choose', function (e) {
			e.preventDefault();
			var $pick = $(this).closest('.wbwpg-pick');
			var frame = wp.media({ title: WBWPGM.pick, button: { text: WBWPGM.use }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				var src = (a.sizes && (a.sizes.thumbnail || a.sizes.medium) || a).url;
				$pick.find('input').val(a.id);
				$pick.find('.wbwpg-pv').html($('<img alt="">').attr('src', src));
			});
			frame.open();
		});
		$box.on('click', '.wbwpg-remove', function (e) {
			e.preventDefault();
			var $row = $(this).closest('.wbwpg-pair');
			if ($box.find('.wbwpg-pair').length > 1) { $row.remove(); } else { $row.find('input').val(''); $row.find('.wbwpg-pv').each(function (i) { $(this).text($row.find('.wbwpg-choose').eq(i).text()); }); }
		});
		$box.on('click', '.wbwpg-add-pair', function (e) {
			e.preventDefault();
			var $list = $box.find('.wbwpg-pairs'), n = parseInt($list.attr('data-next'), 10) || 0;
			$list.append($('#tmpl-wbwpg-pair').html().replace(/__i__/g, n));
			$list.attr('data-next', n + 1);
		});
	});
})(jQuery);
