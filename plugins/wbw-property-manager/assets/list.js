/* WBW Property Manager – one-click featured star in the property list. */
(function ($) {
	'use strict';
	$(document).on('click', '.wbwpm-star', function (e) {
		e.preventDefault();
		var $a = $(this);
		$.post(ajaxurl, { action: 'wbwpm_toggle_featured', id: $a.data('id'), nonce: WBWPM.nonce }, function (r) {
			if (r && r.success) {
				$a.toggleClass('is-on', r.data.on).find('.dashicons')
					.toggleClass('dashicons-star-filled', r.data.on).toggleClass('dashicons-star-empty', !r.data.on);
			}
		});
	});
})(jQuery);
