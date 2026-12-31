/* "WBW Vehicle Dimension Converter" block: the settings page holds the defaults, the block can override them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var B = window.WBWVD_BLOCK, h = el.createElement, __ = i18n.__, D = 'wbw-vehicle-dimension-converter';
	blocks.registerBlockType('wbw/vehicle-dimension-converter', {
		title: __('WBW Vehicle Dimension Converter', D),
		description: __('Convert the size of a vehicle into every common unit, and compare two vehicles.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['car', 'dimensions', 'wheelbase', 'converter'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			var pick = function (key, label) {
				return h(comp.SelectControl, { label: label, value: p.attributes[key], onChange: set(key), options: [{ value: '', label: __('Use your settings', D) }].concat(Object.keys(B[key]).map(function (k) { return { value: k, label: B[key][k] }; })) });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Converter', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					h(comp.TextControl, { label: __('Vehicle name', D), value: p.attributes.name, onChange: set('name') }),
					pick('unit', __('Sizes in', D)),
					pick('volume', __('Cargo volume in', D)),
					pick('compare', __('Comparison with a second vehicle', D)),
					h('p', null, __('Sizes of this vehicle. Leave all of them empty to use your settings.', D)),
					Object.keys(B.fields).map(function (k) { return h(comp.TextControl, { key: k, label: B.fields[k], value: p.attributes[k], onChange: set(k) }); })
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Vehicle Dimension Converter', D),
					instructions: __('The converter appears here on your page. Set the starting sizes in Settings → Vehicle Dimension Converter, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
