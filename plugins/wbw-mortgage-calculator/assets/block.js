/* WBW Mortgage Calculator block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	wp.blocks.registerBlockType('wbw/mortgage-calculator', {
		title: __('WBW Mortgage Calculator', 'wbw-mortgage-calculator'),
		description: __('Home loan EMI calculator with chart and yearly schedule.', 'wbw-mortgage-calculator'),
		icon: 'calculator', category: 'widgets', keywords: ['mortgage', 'emi', 'loan', 'calculator', 'wbw'],
		edit: function (p) {
			var a = p.attributes, set = function (k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; };
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Starting values (empty = from settings)', 'wbw-mortgage-calculator') },
						el(C.TextControl, { label: __('Heading', 'wbw-mortgage-calculator'), value: a.title, onChange: set('title') }),
						el(C.TextControl, { label: __('Property price', 'wbw-mortgage-calculator'), type: 'number', value: a.price, onChange: set('price') }),
						el(C.TextControl, { label: __('Down payment %', 'wbw-mortgage-calculator'), type: 'number', value: a.down, onChange: set('down') }),
						el(C.TextControl, { label: __('Interest rate %', 'wbw-mortgage-calculator'), type: 'number', value: a.rate, onChange: set('rate') }),
						el(C.TextControl, { label: __('Loan term (years)', 'wbw-mortgage-calculator'), type: 'number', value: a.years, onChange: set('years') }),
						el(C.ToggleControl, { label: __('Compact (no card frame)', 'wbw-mortgage-calculator'), checked: a.compact, onChange: set('compact') })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/mortgage-calculator', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
