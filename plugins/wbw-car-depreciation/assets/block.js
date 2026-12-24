/* "WBW Car Depreciation Calculator" block: the settings page holds the defaults, the block can override five settings. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-car-depreciation';
	blocks.registerBlockType('wbw/car-depreciation', {
		title: __('WBW Car Depreciation Calculator', D),
		description: __('Estimate how much value a car loses each year, with a chart and a yearly table.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['depreciation', 'resale', 'car value'],
		edit: function (p) {
			var field = function (key, label, help) {
				return h(comp.TextControl, { key: key, label: label, help: help, value: p.attributes[key], onChange: function (v) { var a = {}; a[key] = v; p.setAttributes(a); } });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					field('title', __('Title', D), __('Leave empty to use your settings. Type none to hide it.', D)),
					field('price', __('Purchase price when new', D), __('Numbers only, without a currency symbol.', D)),
					field('age', __('Age of the car in years', D)),
					field('current_value', __('Current value', D), __('Optional. The forecast starts from it.', D)),
					field('rate', __('Loss per year in %', D), __('One rate for every year.', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Car Depreciation Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting values in Settings → Car Depreciation, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
