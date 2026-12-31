/* WBW Property Submission blocks. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, SSR = wp.serverSideRender, D = wp.components.Disabled;
	[['wbw/submit-property', __('WBW Submit Property Form', 'wbw-property-submission'), 'plus-alt'], ['wbw/my-properties', __('WBW My Properties', 'wbw-property-submission'), 'list-view']].forEach(function (b) {
		wp.blocks.registerBlockType(b[0], {
			title: b[1], icon: b[2], category: 'widgets', keywords: ['property', 'submit', 'listing', 'dashboard', 'wbw'],
			edit: function () { return el(D, {}, el(SSR, { block: b[0] })); },
			save: function () { return null; }
		});
	});
})(window.wp);
