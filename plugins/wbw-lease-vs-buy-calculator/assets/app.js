/* Leasing and buying over the same time. */
(function () {
	'use strict';
	var W = window.WBWLB, T = W.text;
	W.calc(function (v, u) {
		if (v.buy_down > v.price) { return { wrong: { buy_down: T.toomuch } }; }
		var n = v.lease_months, years = n / 12;
		var far = v.has.allowed ? Math.max(0, v.distance - v.allowed) * years * v.extra : 0;
		var lp = v.lease_pay * n, lr = (v.lease_run + v.lease_ins) * n, lease = v.lease_down + lp + v.lease_fees + far + lr;
		var loan = v.price - v.buy_down, r = v.rate / 1200, m = v.loan_months, k = Math.min(n, m);
		var pay = r ? loan * r / (1 - Math.pow(1 + r, -m)) : loan / m;
		var owed = k >= m ? 0 : (r ? loan * Math.pow(1 + r, k) - pay * (Math.pow(1 + r, k) - 1) / r : loan - pay * k);
		var bp = pay * k, br = (v.buy_run + v.buy_ins) * n, buy = v.buy_down + bp + v.buy_fees + br, equity = v.resale - owed, net = buy - equity;
		var diff = Math.abs(lease - net), same = diff < 0.5, leaseWins = lease < net, all = v.distance * years;
		var head = same ? T.same : (leaseWins ? T.wins_l : T.wins_b), none = '–';
		var minus = function (x) { return u.money(-x); };
		var rows = [
			[T.down, u.money(v.lease_down), u.money(v.buy_down)], [T.pays, u.money(lp), u.money(bp)], [T.fees, u.money(v.lease_fees), u.money(v.buy_fees)],
			far ? [T.extra, u.money(far), none] : null, [T.run, u.money(lr), u.money(br)], [T.paid, u.money(lease), u.money(buy)],
			[T.resale, none, u.money(v.resale)], [T.owed, none, minus(owed)], [T.equity, none, u.money(equity)],
			[T.net, u.money(lease), u.money(net)], [T.month, u.money(lease / n), u.money(net / n)],
			all ? [u.fill(T.per, { unit: T.unit }), u.money(lease / all, 2), u.money(net / all, 2)] : null
		].filter(Boolean);
		return {
			nodes: [
				u.big(head, same ? u.money(net) : u.money(diff), u.fill(T.over, { months: n })),
				u.bars(T.chart, [[T.lease, lease, u.money(lease), leaseWins && !same], [T.buy, net, u.money(net), !leaseWins && !same]]),
				u.bars(T.chart2, [[T.lease, lease, u.money(lease)], [T.buy, buy, u.money(buy)]]),
				u.table([T.cost, T.lease, T.buy], rows),
				u.h('p', 'wbwlb-note', u.fill(T.loan, { payment: u.money(pay, 2), months: m })),
				equity < 0 ? u.say(T.under, 'bad') : null
			],
			text: head + (same ? '' : ' ' + u.money(diff))
		};
	});
})();
