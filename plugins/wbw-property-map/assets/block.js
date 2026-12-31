/* WBW Property Map block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	var T = (window.WBWMAP_BLOCK && window.WBWMAP_BLOCK.terms) || {};
	function opts(list) { return [{ label: __('All', 'wbw-property-map'), value: '' }].concat(list || []); }
	wp.blocks.registerBlockType('wbw/property-map', {
		title: __('WBW Property Map', 'wbw-property-map'),
		description: __('Interactive map of your properties with price markers.', 'wbw-property-map'),
		icon: 'location-alt', category: 'widgets', keywords: ['map', 'property', 'real estate', 'location', 'wbw'],
		edit: function (p) {
			var a = p.attributes, set = function (k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; };
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Map', 'wbw-property-map') },
						el(C.SelectControl, { label: __('Layout', 'wbw-property-map'), value: a.layout, options: [{ label: __('From settings', 'wbw-property-map'), value: '' }, { label: __('List + map', 'wbw-property-map'), value: 'split' }, { label: __('Map only', 'wbw-property-map'), value: 'map' }], onChange: set('layout') }),
						el(C.RangeControl, { label: __('Height (0 = from settings)', 'wbw-property-map'), min: 0, max: 1000, step: 20, value: a.height, onChange: set('height') })
					),
					el(C.PanelBody, { title: __('Which properties', 'wbw-property-map'), initialOpen: false },
						el(C.SelectControl, { label: __('Purpose', 'wbw-property-map'), value: a.purpose, options: opts(T.purpose), onChange: set('purpose') }),
						el(C.SelectControl, { label: __('Type', 'wbw-property-map'), value: a.type, options: opts(T.type), onChange: set('type') }),
						el(C.SelectControl, { label: __('Location', 'wbw-property-map'), value: a.location, options: opts(T.location), onChange: set('location') }),
						el(C.ToggleControl, { label: __('Only featured', 'wbw-property-map'), checked: a.featured, onChange: set('featured') })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/property-map', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
