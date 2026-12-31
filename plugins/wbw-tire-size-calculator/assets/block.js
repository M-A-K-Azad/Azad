/* "WBW Tire Size Calculator" block: the settings page holds the defaults, the block can override three of them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-tire-size-calculator';
	blocks.registerBlockType('wbw/tire-size-calculator', {
		title: __('WBW Tire Size Calculator', D),
		description: __('Tire diameter, sidewall height, circumference and revolutions from a size such as 225/45R17.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['tire', 'tyre', 'wheel'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					h(comp.TextControl, { label: __('Tire size', D), help: __('For example 225/45R17.', D), value: p.attributes.size, onChange: set('size') }),
					h(comp.SelectControl, { label: __('Show results in', D), value: p.attributes.unit, onChange: set('unit'), options: [
						{ value: '', label: __('Use your settings', D) }, { value: 'mm', label: __('Millimeters', D) }, { value: 'in', label: __('Inches', D) }
					] })
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Tire Size Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting size in Settings → Tire Size Calculator, or change it for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
