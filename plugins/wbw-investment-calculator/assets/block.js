/* WBW Property Investment Calculator block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components;
	wp.blocks.registerBlockType('wbw/investment-calculator', {
		title: __('WBW Investment Calculator', 'wbw-investment-calculator'),
		description: __('Rental yield, cash flow, ROI and break-even with charts and a printable report.', 'wbw-investment-calculator'),
		icon: 'chart-line', category: 'widgets', keywords: ['investment', 'roi', 'rental yield', 'cash flow', 'calculator', 'wbw'],
		edit: function (p) {
			var a = p.attributes, set = function (k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; };
			return el('div', {},
				el(wp.blockEditor.InspectorControls, {},
					el(C.PanelBody, { title: __('Starting values (empty = from settings)', 'wbw-investment-calculator') },
						el(C.TextControl, { label: __('Heading', 'wbw-investment-calculator'), value: a.title, onChange: set('title') }),
						el(C.TextControl, { label: __('Purchase price', 'wbw-investment-calculator'), type: 'number', value: a.price, onChange: set('price') }),
						el(C.TextControl, { label: __('Monthly rent', 'wbw-investment-calculator'), type: 'number', value: a.rent, onChange: set('rent') }),
						el(C.TextControl, { label: __('Down payment %', 'wbw-investment-calculator'), type: 'number', value: a.down, onChange: set('down') }),
						el(C.TextControl, { label: __('Loan interest %', 'wbw-investment-calculator'), type: 'number', value: a.rate, onChange: set('rate') }),
						el(C.TextControl, { label: __('Property ID (uses its price and rent)', 'wbw-investment-calculator'), type: 'number', value: a.property, onChange: set('property') }),
						el(C.ToggleControl, { label: __('Compact (no card frame)', 'wbw-investment-calculator'), checked: a.compact, onChange: set('compact') })
					)
				),
				el(wp.serverSideRender, { block: 'wbw/investment-calculator', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
