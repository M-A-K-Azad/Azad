/* WBW Saved Properties block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	wp.blocks.registerBlockType('wbw/property-favorites', {
		title: __('WBW Saved Properties', 'wbw-property-favorites'),
		description: __('The visitor\'s saved (favorite) properties.', 'wbw-property-favorites'),
		icon: 'heart', category: 'widgets', keywords: ['favorites', 'wishlist', 'saved', 'property', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Saved properties', 'wbw-property-favorites') },
						el(C.TextControl, { label: __('Heading (empty = from settings)', 'wbw-property-favorites'), value: a.title, onChange: function (v) { p.setAttributes({ title: v }); } }),
						el(C.RangeControl, { label: __('Columns', 'wbw-property-favorites'), min: 1, max: 4, value: a.columns, onChange: function (v) { p.setAttributes({ columns: v }); } })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/property-favorites', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
