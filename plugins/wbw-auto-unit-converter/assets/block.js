/* "WBW Automotive Unit Converter" block: the settings page holds the defaults, the block can override them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-auto-unit-converter';
	blocks.registerBlockType('wbw/auto-unit-converter', {
		title: __('WBW Automotive Unit Converter', D),
		description: __('Convert pressure, torque, power, distance, volume, weight, length and temperature.', D),
		icon: 'performance',
		category: 'widgets',
		keywords: ['unit', 'converter', 'psi', 'torque'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Converter', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					h(comp.SelectControl, {
						label: __('Conversion', D),
						value: p.attributes.from ? p.attributes.from + '>' + p.attributes.to : '',
						onChange: function (v) { v = v.split('>'); p.setAttributes({ from: v[0], to: v[1] || '' }); },
						options: [{ value: '', label: __('Use your settings', D) }].concat(Object.keys(window.WBWUC_PAIRS).map(function (k) { return { value: k, label: window.WBWUC_PAIRS[k] }; }))
					}),
					h(comp.TextControl, { label: __('Value', D), help: __('Leave empty to use your settings.', D), value: p.attributes.value, onChange: set('value') }),
					h(comp.SelectControl, { label: __('Decimals', D), value: p.attributes.decimals, onChange: set('decimals'), options: [{ value: '', label: __('Use your settings', D) }].concat(['0', '1', '2', '3', '4', '5', '6'].map(function (n) { return { value: n, label: n }; })) })
				)),
				h(comp.Placeholder, {
					icon: 'performance',
					label: __('WBW Automotive Unit Converter', D),
					instructions: __('The converter appears here on your page. Set the starting conversion in Settings → Automotive Unit Converter, or change it for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
