/* "WBW Auto Loan Calculator" block: the settings page holds the defaults, the block can override three of them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-auto-loan-calculator';
	blocks.registerBlockType('wbw/auto-loan-calculator', {
		title: __('WBW Auto Loan Calculator', D),
		description: __('Car loan / EMI calculator with monthly installment, total interest and a monthly schedule.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['emi', 'loan', 'car'],
		edit: function (p) {
			var field = function (key, label, help) {
				return h(comp.TextControl, { key: key, label: label, help: help, value: p.attributes[key], onChange: function (v) { var a = {}; a[key] = v; p.setAttributes(a); } });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					field('title', __('Title', D), __('Leave empty to use your settings. Type none to hide it.', D)),
					field('price', __('Vehicle price', D), __('Numbers only, for example 32000.', D)),
					field('rate', __('Interest rate per year (%)', D), '')
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Auto Loan Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting values in Settings → Auto Loan Calculator, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
