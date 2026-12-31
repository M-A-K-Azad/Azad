/* Edit screen: the picture lists. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWDS_EDIT;
	$('#wbwds-gallery,.wbwds-picker').each(function () {
		var $box = $(this), $list = $box.find('.wbwds-thumbs'), $value = $box.find('input[type=hidden]').first();

		function sync() {
			$value.val($list.children().map(function () { return this.getAttribute('data-id'); }).get().join(','));
		}
		function buttons(li) {
			$('<button type="button" class="button button-small wbwds-left">←</button>').attr('aria-label', T.left).appendTo(li);
			$('<button type="button" class="button button-small wbwds-x">×</button>').attr('aria-label', T.remove).appendTo(li);
		}
		$list.children().each(function () { buttons(this); });
		$list.sortable({ update: sync, cancel: 'button' });

		$box.on('click', '.wbwds-x', function () { $(this).closest('li').remove(); sync(); $box.find('.wbwds-pick').trigger('focus'); });
		$box.on('click', '.wbwds-left', function () {
			var $li = $(this).closest('li');
			$li.prev().before($li);
			sync();
			this.focus();
		});
		$box.on('click', '.wbwds-none', function () { $list.empty(); sync(); });
		$box.on('click', '.wbwds-by-name', function () {
			var name = function (li) { return li.getAttribute('data-name') || ''; };
			$list.append($list.children().get().sort(function (a, b) { return name(a).localeCompare(name(b), undefined, { numeric: true }); }));
			sync();
		});
		$box.on('click', '.wbwds-pick', function () {
			var frame = window.wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: 'add' });
			frame.on('select', function () {
				frame.state().get('selection').each(function (item) {
					var a = item.toJSON();
					if (a.type !== 'image' || $list.children('[data-id="' + a.id + '"]').length) { return; }
					var li = $('<li>').attr({ 'data-id': a.id, 'data-name': a.filename || '' }).append($('<img>').attr({ src: a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url, alt: a.alt || '' }));
					buttons(li);
					$list.append(li);
				});
				sync();
			});
			frame.open();
		});
	});
});
