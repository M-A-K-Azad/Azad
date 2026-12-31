/* "WBW Engine Displacement Converter" block: the settings page holds the defaults, the block can override them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var B = window.WBWED_BLOCK, h = el.createElement, __ = i18n.__, D = 'wbw-engine-displacement-converter';
	blocks.registerBlockType('wbw/engine-displacement-converter', {
		title: __('WBW Engine Displacement Converter', D),
		description: __('Convert between cc, liters and cubic inches, or calculate the displacement from bore and stroke.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['engine', 'displacement', 'cc', 'liters'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			var text = function (key, label) { return h(comp.TextControl, { label: label, value: p.attributes[key], onChange: set(key) }); };
			var pick = function (key, label) {
				return h(comp.SelectControl, { label: label, value: p.attributes[key], onChange: set(key), options: [{ value: '', label: __('Use your settings', D) }].concat(Object.keys(B[key]).map(function (k) { return { value: k, label: B[key][k] }; })) });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Converter', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					pick('calculator', __('Offer', D)),
					pick('start', __('Open first', D)),
					text('value', __('Engine displacement', D)),
					pick('unit', __('Unit', D)),
					text('bore', __('Bore', D)),
					text('stroke', __('Stroke', D)),
					pick('size_unit', __('Bore and stroke in', D)),
					text('cylinders', __('Cylinders', D)),
					pick('table', __('Table of common engine capacities', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Engine Displacement Converter', D),
					instructions: __('The converter appears here on your page. Set the starting values in Settings → Engine Displacement Converter, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
