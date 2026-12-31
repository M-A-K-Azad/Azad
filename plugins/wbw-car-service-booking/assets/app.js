/* Shows only the description of the chosen service. */
(function () {
	'use strict';
	window.WBWSB.on('.wbwsb-about', function (list) {
		var s = list.closest('form').querySelector('[data-k="service"]');
		var go = function () { [].forEach.call(list.children, function (li) { li.hidden = li.getAttribute('data-for') !== s.value; }); };
		s.addEventListener('change', go);
		go();
	});
})();
