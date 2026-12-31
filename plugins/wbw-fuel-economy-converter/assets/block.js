/* "WBW Fuel Economy Converter" block: the settings page holds the defaults, the block can override them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var B = window.WBWMPG_BLOCK, h = el.createElement, __ = i18n.__, D = 'wbw-fuel-economy-converter';
	blocks.registerBlockType('wbw/fuel-economy-converter', {
		title: __('WBW Fuel Economy Converter', D),
		description: __('Convert between km/L, L/100 km, US MPG and UK MPG.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['mpg', 'fuel', 'economy', 'converter'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			var text = function (key, label) { return h(comp.TextControl, { label: label, value: p.attributes[key], onChange: set(key) }); };
			var pick = function (key, label) {
				return h(comp.SelectControl, { label: label, value: p.attributes[key], onChange: set(key), options: [{ value: '', label: __('Use your settings', D) }].concat(Object.keys(B[key]).map(function (k) { return { value: k, label: B[key][k] }; })) });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Converter', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					text('value', __('Fuel economy', D)),
					pick('from', __('From', D)),
					pick('to', __('To', D)),
					pick('table', __('Conversion examples', D)),
					pick('gallons', __('Difference between US and UK gallons', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Fuel Economy Converter', D),
					instructions: __('The converter appears here on your page. Set the starting values in Settings → Fuel Economy Converter, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
