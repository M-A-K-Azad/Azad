/* Edit screen: the picture gallery. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWLD_EDIT, $box = $('#wbwld-gallery'), $list = $box.find('.wbwld-thumbs'), $value = $box.find('input[name=wbwld_gallery]');

	function sync() {
		$value.val($list.children().map(function () { return this.getAttribute('data-id'); }).get().join(','));
	}
	function buttons(li) {
		$('<button type="button" class="button button-small wbwld-left">←</button>').attr('aria-label', T.left).appendTo(li);
		$('<button type="button" class="button button-small wbwld-x">×</button>').attr('aria-label', T.remove).appendTo(li);
	}
	$list.children().each(function () { buttons(this); });
	$list.sortable({ update: sync, cancel: 'button' });

	$box.on('click', '.wbwld-x', function () { $(this).closest('li').remove(); sync(); $box.find('.wbwld-pick').trigger('focus'); });
	$box.on('click', '.wbwld-left', function () {
		var $li = $(this).closest('li');
		$li.prev().before($li);
		sync();
		this.focus();
	});
	$box.on('click', '.wbwld-pick', function () {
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
