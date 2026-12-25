/* Runs just before Borno Smart Cart: Bangla labels, one solid and one outlined button. */
(function () {
	var c = window.BSC;
	if (!c || !Element.prototype.attachShadow) return;
	c.labels = Object.assign({}, c.labels, { cart: 'কার্টে যোগ করুন', buy: 'এখনই কিনুন', added: 'যোগ হয়েছে', select: 'অপশন বেছে নিন', view: 'পণ্য দেখুন' });
	c.i18n = Object.assign({}, c.i18n, {
		inc: 'পরিমাণ বাড়ান', dec: 'পরিমাণ কমান', qty: 'পরিমাণ', max: 'সর্বোচ্চ %sটি নেওয়া যাবে।', min: 'কমপক্ষে %sটি নিতে হবে।',
		error: 'পণ্যটি যোগ করা যায়নি। আবার চেষ্টা করুন।', added_msg: 'কার্টে যোগ হয়েছে।', view_cart: 'কার্ট দেখুন',
		select_option: 'আগে পণ্যের অপশন বেছে নিন।', unavailable: 'এই অপশনটি এখন নেই।', oos: 'স্টকে নেই', external: 'পণ্যটি কিনুন'
	});
	var css = '.box{gap:8px}.actions:not(.one){grid-template-columns:1.35fr 1fr}.lbl{overflow:visible}' +
		'.qty{height:44px;padding:0;gap:0;border:1px solid #c5cfe0;border-radius:8px;overflow:hidden}' +
		'.qty:focus-within{border-color:#12419b;box-shadow:0 0 0 3px rgba(18,65,155,.18)}' +
		'.q,.single .q{width:44px;height:100%;border-radius:0;background:#f2f6fc;color:#0b2a66;box-shadow:none}' +
		'.q:hover:not(:disabled){transform:none;background:#dfe8f6}' +
		'.q:active:not(:disabled){transform:none}' +
		'.q:disabled{opacity:1;color:#8c97ab}' +
		'.num{font-weight:600;font-size:17px}' +
		'.btn{min-height:46px;padding:0 10px;border-radius:8px;font-weight:600;font-size:16px;box-shadow:none;background-image:none;transition:background-color .15s}' +
		'.btn::after{display:none}' +
		'.btn:hover:not(:disabled),.btn:active:not(:disabled){transform:none}' +
		'.btn .ic{display:none}.btn.done .ic{display:grid}' +
		'.add{background-color:#12419b;border:1px solid #12419b}.add:hover:not(:disabled){background-color:#0b2a66}' +
		'.buy{background-color:#fff;color:#12419b;border:1px solid #12419b}.buy:hover:not(:disabled){background-color:#e8effa}' +
		'.btn.done,.btn.done:hover:not(:disabled){background-color:#0f7a48;border-color:#0f7a48;box-shadow:none}' +
		'.buy.loading::before{border-color:rgba(18,65,155,.25);border-top-color:#12419b}' +
		'.btn.off,.btn:disabled.off{background:#eef1f6;color:#525e75;border:0}' +
		'.msg{font-size:15px;line-height:1.5}.msg.ok{color:#0f7a48}.msg.err{color:#b3261e}.msg a{color:#12419b;font-weight:600}' +
		'.rip{display:none}' +
		'.single .qty{width:148px;height:52px}.single .btn{min-height:52px;font-size:17px}' +
		'@container (max-width:340px){.btn{padding:0 4px;font-size:15px}}' +
		'@container (max-width:240px){.actions:not(.one){grid-template-columns:1fr}.btn{min-height:44px;font-size:15px}.qty{height:42px}}' +
		'@container (max-width:170px){.btn{font-size:15px;padding:0 4px}.q{width:40px;height:100%}}';
	var attach = Element.prototype.attachShadow;
	Element.prototype.attachShadow = function (options) {
		var shadow = attach.call(this, options);
		if ('bsc-box' === this.localName) {
			// After Smart Cart has added its own styles and markup.
			queueMicrotask(function () {
				var style = document.createElement('style');
				style.textContent = css;
				if (shadow.adoptedStyleSheets && shadow.adoptedStyleSheets.length) {
					var sheet = new CSSStyleSheet();
					sheet.replaceSync(css);
					shadow.adoptedStyleSheets = Array.from(shadow.adoptedStyleSheets).concat(sheet);
				} else {
					shadow.appendChild(style);
				}
			});
		}
		return shadow;
	};
})();
