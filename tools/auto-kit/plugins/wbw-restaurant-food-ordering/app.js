/* The live total, the + and − buttons, and the delivery fields only for delivery.
   Without JavaScript the quantities are typed, and the total is worked out when the order is sent. */
(function () {
	'use strict';
	var W = window.WBWQQ, T = W.text || {};
	var each = function (list, f) { [].forEach.call(list, f); };
	W.on('form.wbwqq-order', function (form) {
		var sum = form.querySelector('.wbwqq-sum');
		if (!sum) { return; }
		var terms = JSON.parse(sum.getAttribute('data-terms') || '{}');
		var inputs = form.querySelectorAll('input[data-price]');
		var list = sum.querySelector('.wbwqq-sum-list');
		var cell = function (k) { return sum.querySelector('[data-s="' + k + '"]'); };
		var how = function () { var c = form.querySelector('input[name="wbwqq[how]"]:checked'); return c ? c.value : ''; };
		var zone = form.querySelector('[name="wbwqq[zone]"]');
		var only = ['zone', 'address'].map(function (k) { return form.querySelector('[data-field="' + k + '"]'); }).filter(Boolean);
		sum.hidden = false;
		each(form.querySelectorAll('.wbwqq-step'), function (b) {
			b.hidden = false;
			b.addEventListener('click', function () {
				var c = b.parentNode.querySelector('input');
				c.value = Math.max(0, Math.min(Number(c.max) || 50, (parseInt(c.value, 10) || 0) + Number(b.getAttribute('data-d'))));
				c.dispatchEvent(new Event('input', { bubbles: true }));
			});
		});
		function update() {
			var total = 0, count = 0;
			list.textContent = '';
			each(inputs, function (c) {
				var n = Math.max(0, parseInt(c.value, 10) || 0);
				c.closest('.wbwqq-opt').classList.toggle('is-on', n > 0);
				if (!n) { return; }
				var p = Number(c.getAttribute('data-price')) * n, li = document.createElement('li');
				total += p;
				count += n;
				li.textContent = n + ' × ' + c.getAttribute('data-name');
				var b = document.createElement('b');
				b.textContent = W.money(p);
				li.append(' ', b);
				list.append(li);
			});
			if (!count) { var none = document.createElement('li'); none.className = 'is-empty'; none.textContent = T.empty; list.append(none); }
			var way = how(), fee = 0, min = Number(terms.pmin) || 0, z = zone && zone.value;
			if (way === 'delivery') {
				fee = Number(terms.fee) || 0;
				min = Number(terms.min) || 0;
				if (zone) { var t = terms.zones[z]; fee = t ? t[0] : 0; min = t ? t[1] : 0; }
				if (terms.free > 0 && total >= terms.free) { fee = 0; }
			}
			only.forEach(function (box) { box.hidden = way !== 'delivery'; });
			cell('feeline').hidden = way !== 'delivery';
			cell('sub').textContent = W.money(total);
			cell('fee').textContent = way === 'delivery' && zone && !z ? T.zone : (fee > 0 ? W.money(fee) : T.free);
			cell('total').textContent = W.money(total + fee);
			cell('note').textContent = count && min > total && !(way === 'delivery' && zone && !z) ? T.min.replace('%s', W.money(min - total)) : '';
			sum.classList.toggle('has-items', count > 0);
			var badge = sum.querySelector('h4');
			badge.setAttribute('data-count', count === 1 ? T.one : (count ? T.count.replace('%s', count) : ''));
		}
		form.addEventListener('input', update);
		form.addEventListener('change', update);
		update();
	});
})();
