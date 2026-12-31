/* WBW Featured Property Manager – featured properties block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	wp.blocks.registerBlockType('wbw/featured-properties', {
		title: __('WBW Featured Properties', 'wbw-featured-properties'),
		description: __('Featured properties as a carousel or grid.', 'wbw-featured-properties'),
		icon: 'star-filled', category: 'widgets', keywords: ['featured', 'properties', 'carousel', 'wbw'],
		attributes: { layout: { type: 'string', default: 'carousel' }, count: { type: 'number', default: 8 }, columns: { type: 'number', default: 4 }, title: { type: 'string', default: '' } },
		edit: function (p) {
			var a = p.attributes, set = function (k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; };
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Settings', 'wbw-featured-properties') },
						el(C.TextControl, { label: __('Heading', 'wbw-featured-properties'), value: a.title, onChange: set('title') }),
						el(C.SelectControl, { label: __('Layout', 'wbw-featured-properties'), value: a.layout, options: ['carousel', 'grid', 'featured', 'list', 'masonry', 'compact'].map(function (v) { return { label: v, value: v }; }), onChange: set('layout') }),
						el(C.RangeControl, { label: __('How many', 'wbw-featured-properties'), value: a.count, min: 1, max: 24, onChange: set('count') }),
						el(C.RangeControl, { label: __('Columns', 'wbw-featured-properties'), value: a.columns, min: 1, max: 4, onChange: set('columns') })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/featured-properties', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
