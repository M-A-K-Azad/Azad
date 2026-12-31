/* WBW Agents and WBW Agencies blocks. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/agents', {
		title: __('WBW Agents', 'wbw-agent-manager'),
		description: __('Agent directory with search.', 'wbw-agent-manager'),
		icon: 'businessperson', category: 'widgets', keywords: ['agent', 'realtor', 'directory', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {},
					el(C.PanelBody, { title: __('Agents', 'wbw-agent-manager') },
						el(C.RangeControl, { label: __('Columns (0 = from settings)', 'wbw-agent-manager'), min: 0, max: 4, value: a.columns, onChange: function (v) { p.setAttributes({ columns: v }); } }),
						el(C.RangeControl, { label: __('Agents per page (0 = from settings)', 'wbw-agent-manager'), min: 0, max: 60, value: a.per_page, onChange: function (v) { p.setAttributes({ per_page: v }); } }),
						el(C.TextControl, { label: __('Only this agency (ID or slug)', 'wbw-agent-manager'), value: a.agency, onChange: function (v) { p.setAttributes({ agency: v }); } }),
						el(C.ToggleControl, { label: __('Verified agents only', 'wbw-agent-manager'), checked: a.verified, onChange: function (v) { p.setAttributes({ verified: v }); } }),
						el(C.ToggleControl, { label: __('Search box', 'wbw-agent-manager'), checked: a.search, onChange: function (v) { p.setAttributes({ search: v }); } })
					)
				),
				el(SSR, { block: 'wbw/agents', attributes: a })
			);
		},
		save: function () { return null; }
	});
	wp.blocks.registerBlockType('wbw/agencies', {
		title: __('WBW Agencies', 'wbw-agent-manager'),
		description: __('All agencies with logo and contact.', 'wbw-agent-manager'),
		icon: 'building', category: 'widgets', keywords: ['agency', 'realtor', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {},
					el(C.PanelBody, { title: __('Agencies', 'wbw-agent-manager') },
						el(C.RangeControl, { label: __('Columns (0 = from settings)', 'wbw-agent-manager'), min: 0, max: 4, value: a.columns, onChange: function (v) { p.setAttributes({ columns: v }); } }),
						el(C.RangeControl, { label: __('Per page (0 = from settings)', 'wbw-agent-manager'), min: 0, max: 60, value: a.per_page, onChange: function (v) { p.setAttributes({ per_page: v }); } })
					)
				),
				el(SSR, { block: 'wbw/agencies', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
