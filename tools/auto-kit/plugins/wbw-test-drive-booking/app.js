/* Shows only the chosen vehicle. */
(function () {
	'use strict';
	window.WBWQQ.on('.wbwqq-chosen', function (list) {
		var s = list.closest('form').querySelector('[data-k="vehicle"]');
		var go = function () { [].forEach.call(list.children, function (li) { li.hidden = li.getAttribute('data-for') !== s.value; }); };
		s.addEventListener('change', go);
		go();
	});
})();
