/* WBW Property List block (server-side rendered). */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__;
	var IC = wp.blockEditor.InspectorControls, C = wp.components, SSR = wp.serverSideRender;
	var T = window.WBWPM_BLOCK || { terms: {}, listings: false };
	var layouts = [{ label: 'Grid', value: 'grid' }];
	if (T.listings) {
		layouts = layouts.concat([{ label: 'List', value: 'list' }, { label: 'Masonry', value: 'masonry' }, { label: 'Carousel', value: 'carousel' }, { label: 'Featured', value: 'featured' }, { label: 'Compact', value: 'compact' }]);
	}
	wp.blocks.registerBlockType('wbw/property-list', {
		title: __('WBW Property List', 'wbw-property-manager'),
		description: __('Show properties from WBW Property Manager.', 'wbw-property-manager'),
		icon: 'admin-home',
		category: 'widgets',
		keywords: ['property', 'real estate', 'listing', 'wbw'],
		edit: function (props) {
			var a = props.attributes, set = props.setAttributes;
			function sel(label, key, opts) { return el(C.SelectControl, { label: label, value: a[key], options: opts, onChange: function (v) { var o = {}; o[key] = v; set(o); } }); }
			return el('div', {},
				el(IC, {},
					el(C.PanelBody, { title: __('Properties', 'wbw-property-manager') },
						sel(__('Layout', 'wbw-property-manager'), 'layout', layouts),
						el(C.RangeControl, { label: __('Columns', 'wbw-property-manager'), min: 1, max: 4, value: a.columns, onChange: function (v) { set({ columns: v }); } }),
						el(C.RangeControl, { label: __('Number of properties', 'wbw-property-manager'), min: 1, max: 24, value: a.per_page, onChange: function (v) { set({ per_page: v }); } }),
						sel(__('Purpose', 'wbw-property-manager'), 'purpose', T.terms.purpose || []),
						sel(__('Type', 'wbw-property-manager'), 'type', T.terms.type || []),
						sel(__('Location', 'wbw-property-manager'), 'location', T.terms.location || []),
						el(C.ToggleControl, { label: __('Featured only', 'wbw-property-manager'), checked: !!a.featured, onChange: function (v) { set({ featured: v }); } }),
						sel(__('Order', 'wbw-property-manager'), 'orderby', [{ label: 'Newest', value: 'newest' }, { label: 'Price: low to high', value: 'price_asc' }, { label: 'Price: high to low', value: 'price_desc' }, { label: 'Largest', value: 'size' }, { label: 'Most viewed', value: 'popular' }, { label: 'Featured first', value: 'featured' }, { label: 'Random', value: 'rand' }]),
						sel(__('Pagination', 'wbw-property-manager'), 'pagination', [{ label: 'Page numbers', value: 'numbers' }, { label: 'Load more button', value: 'loadmore' }, { label: 'None', value: 'none' }])
					)
				),
				el(SSR, { block: 'wbw/property-list', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
