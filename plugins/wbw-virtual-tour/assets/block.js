/* WBW Virtual Property Tour block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/virtual-tour', {
		title: __('WBW Virtual Tour', 'wbw-virtual-tour'), icon: 'visibility', category: 'media',
		description: __('The 360° virtual tour of a property.', 'wbw-virtual-tour'),
		keywords: ['360', 'tour', 'panorama', 'matterport', 'property', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Tour', 'wbw-virtual-tour') },
					el(C.TextControl, { type: 'number', label: __('Property ID (empty = this property)', 'wbw-virtual-tour'), value: a.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } }),
					el(C.RangeControl, { label: __('Height in px (0 = from the settings)', 'wbw-virtual-tour'), min: 0, max: 1000, step: 20, value: a.height, onChange: function (v) { p.setAttributes({ height: v || 0 }); } }),
					el(C.TextControl, { label: __('First room ID (optional)', 'wbw-virtual-tour'), value: a.scene, onChange: function (v) { p.setAttributes({ scene: v }); } }))),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/virtual-tour', attributes: a })));
		},
		save: function () { return null; }
	});
})(window.wp);
