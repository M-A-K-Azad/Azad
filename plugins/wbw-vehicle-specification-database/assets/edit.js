/* Edit screen: the picture gallery. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWVS_EDIT, $box = $('#wbwvs-gallery'), $list = $box.find('.wbwvs-thumbs'), $value = $box.find('input[name=wbwvs_gallery]');

	function sync() {
		$value.val($list.children().map(function () { return this.getAttribute('data-id'); }).get().join(','));
	}
	function buttons(li) {
		$('<button type="button" class="button button-small wbwvs-left">←</button>').attr('aria-label', T.left).appendTo(li);
		$('<button type="button" class="button button-small wbwvs-x">×</button>').attr('aria-label', T.remove).appendTo(li);
	}
	$list.children().each(function () { buttons(this); });
	$list.sortable({ update: sync, cancel: 'button' });

	$box.on('click', '.wbwvs-x', function () { $(this).closest('li').remove(); sync(); $box.find('.wbwvs-pick').trigger('focus'); });
	$box.on('click', '.wbwvs-left', function () {
		var $li = $(this).closest('li');
		$li.prev().before($li);
		sync();
		this.focus();
	});
	$box.on('click', '.wbwvs-pick', function () {
		var frame = window.wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: 'add' });
		frame.on('select', function () {
			frame.state().get('selection').each(function (item) {
				var a = item.toJSON();
				if (a.type !== 'image' || $list.children('[data-id="' + a.id + '"]').length) { return; }
				var li = $('<li>').attr('data-id', a.id).append($('<img>').attr({ src: a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url, alt: a.alt || '' }));
				buttons(li);
				$list.append(li);
			});
			sync();
		});
		frame.open();
	});
});
