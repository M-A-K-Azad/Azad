/* WBW My Account and WBW Account Link blocks. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/account', {
		title: __('WBW My Account', 'wbw-user-accounts'),
		description: __('Log in, sign up and forgot password for visitors; the My Account dashboard for members.', 'wbw-user-accounts'),
		icon: 'admin-users', category: 'widgets', keywords: ['login', 'register', 'account', 'dashboard', 'wbw'],
		edit: function (p) {
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Start with', 'wbw-user-accounts') },
					el(C.SelectControl, { value: p.attributes.view, options: [
						{ label: __('Log in', 'wbw-user-accounts'), value: '' },
						{ label: __('Sign up', 'wbw-user-accounts'), value: 'register' }
					], onChange: function (v) { p.setAttributes({ view: v }); } })
				)),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/account', attributes: p.attributes }))
			);
		},
		save: function () { return null; }
	});
	wp.blocks.registerBlockType('wbw/account-link', {
		title: __('WBW Account Link', 'wbw-user-accounts'),
		description: __('"Log in · Register" for visitors, the photo and name for members. Made for headers.', 'wbw-user-accounts'),
		icon: 'admin-users', category: 'widgets', keywords: ['login', 'account', 'header', 'wbw'],
		edit: function (p) {
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Link', 'wbw-user-accounts') },
					el(C.ToggleControl, { label: __('Show "Register"', 'wbw-user-accounts'), checked: !!p.attributes.register, onChange: function (v) { p.setAttributes({ register: v }); } })
				)),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/account-link', attributes: p.attributes }))
			);
		},
		save: function () { return null; }
	});
})(window.wp);
