/* "WBW Wheel Offset Calculator" block: the settings page holds the defaults, the block can override them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-wheel-offset-calculator';
	blocks.registerBlockType('wbw/wheel-offset-calculator', {
		title: __('WBW Wheel Offset Calculator', D),
		description: __('Compare the width and offset (ET) of two wheels, with a drawing.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['wheel', 'offset', 'ET', 'rim'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					h(comp.TextControl, { label: __('Original width (inches)', D), value: p.attributes.original_width, onChange: set('original_width') }),
					h(comp.TextControl, { label: __('Original offset (ET, mm)', D), value: p.attributes.original_offset, onChange: set('original_offset') }),
					h(comp.TextControl, { label: __('New width (inches)', D), value: p.attributes.new_width, onChange: set('new_width') }),
					h(comp.TextControl, { label: __('New offset (ET, mm)', D), value: p.attributes.new_offset, onChange: set('new_offset') }),
					h(comp.TextControl, { label: __('Rim diameter (inches)', D), value: p.attributes.rim, onChange: set('rim') }),
					h(comp.SelectControl, { label: __('Show results in', D), value: p.attributes.unit, onChange: set('unit'), options: [
						{ value: '', label: __('Use your settings', D) }, { value: 'mm', label: __('Millimeters', D) }, { value: 'in', label: __('Inches', D) }
					] })
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Wheel Offset Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting wheels in Settings → Wheel Offset Calculator, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
