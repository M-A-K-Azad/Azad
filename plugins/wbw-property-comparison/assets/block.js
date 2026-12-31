/* WBW Property Compare block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	wp.blocks.registerBlockType('wbw/property-compare', {
		title: __('WBW Property Compare', 'wbw-property-comparison'),
		description: __('Side-by-side comparison of the properties a visitor picked.', 'wbw-property-comparison'),
		icon: 'columns', category: 'widgets', keywords: ['compare', 'comparison', 'property', 'real estate', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Compare', 'wbw-property-comparison') },
						el(C.TextControl, { label: __('Fixed property IDs (optional)', 'wbw-property-comparison'), help: __('Post IDs separated by commas, e.g. 12,15,18. Leave empty to show what the visitor picked.', 'wbw-property-comparison'), value: a.ids, onChange: function (v) { p.setAttributes({ ids: v }); } })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/property-compare', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
