/* WBW Property Search block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	wp.blocks.registerBlockType('wbw/property-search', {
		title: __('WBW Property Search', 'wbw-property-search'),
		description: __('Property search form with filters and results.', 'wbw-property-search'),
		icon: 'search', category: 'widgets', keywords: ['property', 'search', 'filter', 'real estate', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Search', 'wbw-property-search') },
						el(C.SelectControl, { label: __('Layout', 'wbw-property-search'), value: a.layout, options: [{ label: 'Horizontal (hero bar)', value: 'horizontal' }, { label: 'Sidebar + results', value: 'sidebar' }, { label: 'Compact', value: 'compact' }], onChange: function (v) { p.setAttributes({ layout: v }); } }),
						el(C.ToggleControl, { label: __('Show results on this page', 'wbw-property-search'), checked: a.results, onChange: function (v) { p.setAttributes({ results: v }); } })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/property-search', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
