/* How much car fits the budget. */
(function () {
	'use strict';
	var W = window.WBWAF, T = W.text;
	W.calc(function (v, u) {
		var left = v.income - v.expenses - v.loans, cap = v.income * v.share / 100, running = v.insurance + v.maintenance + v.fuel;
		var budget = Math.max(0, Math.min(left, cap)), room = Math.max(0, budget - running);
		var pay = v.has.payment ? Math.min(v.payment, room) : room, r = v.rate / 1200, n = v.months;
		var loan = r ? pay * (1 - Math.pow(1 + r, -n)) / r : pay * n;
		var price = (loan + v.down) / (1 + v.fees / 100), total = pay + running, nodes = [];
		if (room <= 0) {
			return { nodes: [u.say(T.none, 'bad'), u.lines([[T.budget, u.money(budget)], [T.running, u.money(running)]])], text: T.none };
		}
		var why = v.has.payment && v.payment <= room ? T.by_want : (left < cap ? T.by_left : T.by_share);
		nodes.push(u.big(T.price, u.money(price), why));
		if (v.has.payment && v.payment > room + 0.005) { nodes.push(u.say(u.fill(T.less, { want: u.money(v.payment), payment: u.money(pay) }), 'bad')); }
		nodes.push(u.h('h3', '', T.purchase), u.lines([[T.loan, u.money(loan)], [T.down, u.money(v.down)], v.fees ? [T.fees, u.money(price * v.fees / 100)] : null, [T.interest, u.money(pay * n - loan)]]));
		nodes.push(u.h('h3', '', T.monthly), u.lines([[T.budget, u.money(budget)], [T.payment, u.money(pay)], [T.running, u.money(running)], [T.total, u.money(total), true], [T.left, u.money(left - total)]]));
		nodes.push(u.h('p', 'wbwaf-note', u.fill(T.uses, { share: u.format(v.income ? total / v.income * 100 : 0, 1) })));
		return { nodes: nodes, text: T.price + ': ' + u.money(price) };
	});
})();
