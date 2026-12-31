/* Shows the questions that belong to the chosen kind of inquiry. */
(function () {
	'use strict';
	window.WBWQQ.on('.wbwqq-ask form', function (f) {
		var kind = f.querySelector('[data-field="kind"] select');
		if (!kind) { return; }
		function run() {
			[['down', 'financing'], ['months', 'financing'], ['when', 'callback']].forEach(function (p) {
				var box = f.querySelector('[data-field="' + p[0] + '"]');
				if (box) { box.hidden = kind.value !== p[1]; }
			});
		}
		kind.addEventListener('change', run);
		run();
	});
})();
