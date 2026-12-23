/* WBW Property Floor Plans block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/floor-plans', {
		title: __('WBW Floor Plans', 'wbw-floor-plans'), icon: 'layout', category: 'media',
		description: __('The floor plans of a property with room sizes, zoom and downloads.', 'wbw-floor-plans'),
		keywords: ['floor plan', 'plans', 'rooms', 'property', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Floor plans', 'wbw-floor-plans') },
					el(C.TextControl, { type: 'number', label: __('Property ID (empty = this property)', 'wbw-floor-plans'), value: a.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } }),
					el(C.SelectControl, { label: __('Layout', 'wbw-floor-plans'), value: a.layout, onChange: function (v) { p.setAttributes({ layout: v }); }, options: [
						{ value: '', label: __('From the settings', 'wbw-floor-plans') }, { value: 'tabs', label: __('Tabs', 'wbw-floor-plans') },
						{ value: 'accordion', label: __('Accordion', 'wbw-floor-plans') }, { value: 'thumbs', label: __('Thumbnails', 'wbw-floor-plans') }, { value: 'stack', label: __('All floors', 'wbw-floor-plans') }] }))),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/floor-plans', attributes: a })));
		},
		save: function () { return null; }
	});
})(window.wp);
