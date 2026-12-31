/* WBW Real Estate SEO – image picker, character counters and live search preview. */
(function ($) {
	'use strict';
	$(document).on('click', '[data-img-pick]', function (e) {
		e.preventDefault();
		var $w = $(this).closest('[data-img]');
		var frame = wp.media({ title: wbwseoAdmin.choose, button: { text: wbwseoAdmin.use }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
			$w.find('input').val(a.id).trigger('change');
			$w.find('img').attr('src', url).prop('hidden', false);
		});
		frame.open();
	});
	$(document).on('click', '[data-img-clear]', function (e) {
		e.preventDefault();
		var $w = $(this).closest('[data-img]');
		$w.find('input').val('0').trigger('change');
		$w.find('img').attr('src', '').prop('hidden', true);
	});
	$(function () {
		var $box = $('[data-seo-box]');
		if (!$box.length) { return; }
		var $t = $box.find('[data-seo-t]'), $d = $box.find('[data-seo-d]');
		function count($in, $out, max) {
			var v = $in.val() || $in.attr('placeholder') || '', n = v.length;
			$out.text(n + ' / ' + max).toggleClass('over', n > max).toggleClass('ok', n >= max * 0.6 && n <= max);
		}
		function upd() {
			count($t, $box.find('[data-count="60"]'), 60);
			count($d, $box.find('[data-count="158"]'), 158);
			if ($t.val()) { $box.find('[data-serp-t]').text($t.val()); } else { $box.find('[data-serp-t]').text($t.attr('placeholder')); }
			var d = $d.val() || $d.attr('placeholder') || '';
			$box.find('[data-serp-d]').text(d.length > 160 ? d.slice(0, 157) + '…' : d);
		}
		$t.add($d).on('input', upd);
		upd();
	});
})(jQuery);
