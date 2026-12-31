/* WBW Real Estate Membership – plans block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__;
	wp.blocks.registerBlockType('wbw/membership-plans', {
		title: __('WBW Membership Plans', 'wbw-membership'),
		description: __('Your membership plans as cards with prices, limits and buy buttons.', 'wbw-membership'),
		icon: 'id-alt', category: 'widgets', keywords: ['membership', 'plans', 'pricing', 'wbw'],
		edit: function () { return el(wp.serverSideRender, { block: 'wbw/membership-plans' }); },
		save: function () { return null; }
	});
})(window.wp);
