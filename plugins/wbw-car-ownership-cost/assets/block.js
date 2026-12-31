/* "WBW Total Car Ownership Cost Calculator" block: the settings page holds the defaults, the block can override five settings. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-car-ownership-cost';
	blocks.registerBlockType('wbw/car-ownership-cost', {
		title: __('WBW Total Car Ownership Cost Calculator', D),
		description: __('Show what a car really costs per month, per year and per km or mile, with a cost breakdown.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['car cost', 'ownership', 'running costs'],
		edit: function (p) {
			var field = function (key, label, help) {
				return h(comp.TextControl, { key: key, label: label, help: help, value: p.attributes[key], onChange: function (v) { var a = {}; a[key] = v; p.setAttributes(a); } });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					field('title', __('Title', D), __('Leave empty to use your settings. Type none to hide it.', D)),
					field('price', __('Purchase price', D), __('Numbers only, without a currency symbol.', D)),
					field('resale', __('Resale value at the end', D)),
					field('years', __('Years to keep the car', D), __('1 to 30', D)),
					field('distance', __('Distance per year', D), __('In the unit from your settings.', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Total Car Ownership Cost Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting values in Settings → Car Ownership Cost, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
