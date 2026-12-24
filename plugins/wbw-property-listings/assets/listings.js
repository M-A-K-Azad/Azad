/* WBW Property Listings – AJAX pages, load more, sorting, carousel, quick view, share. */
(function () {
	'use strict';
	var C = window.WBWPL || { rest: '', licensed: false, i18n: {} };

	function toast(msg) {
		var t = document.createElement('div');
		t.className = 'wbw-pl-toast'; t.textContent = msg; t.setAttribute('role', 'status');
		document.body.appendChild(t);
		setTimeout(function () { t.remove(); }, 2200);
	}

	function fetchList(box, page, orderby, append) {
		if (box._busy) { return; }
		box._busy = true;
		box.classList.add('is-loading');
		var url = C.rest + 'list?atts=' + encodeURIComponent(box.getAttribute('data-atts')) + '&page=' + page + (orderby ? '&orderby=' + encodeURIComponent(orderby) : '');
		fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
			var items = box.querySelector('.wbw-pl-items');
			if (append) { items.insertAdjacentHTML('beforeend', res.html); } else { items.innerHTML = res.html; }
			box.setAttribute('data-page', page);
			box.setAttribute('data-pages', res.pages);
			var more = box.querySelector('.wbw-pl-more-wrap');
			if (more) { more.hidden = page >= res.pages; }
			var count = box.querySelector('.wbw-pl-count');
			if (count && !append) {
				var per = JSON.parse(box.getAttribute('data-atts')).per_page, from = (page - 1) * per + 1;
				count.textContent = count.textContent.replace(/\d+\D+\d+(\D+)\d+/, from + '–' + (from + res.count - 1) + '$1' + res.found);
			}
			if (!append) { box.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}).catch(function () { toast(C.i18n.error); }).finally(function () {
			box._busy = false; box.classList.remove('is-loading');
		});
	}

	function initBox(box) {
		if (!C.licensed) { // Without the key: plain links and a reload on sort.
			var s0 = box.querySelector('.wbw-pl-sort select');
			if (s0) { s0.addEventListener('change', function () { s0.form.submit(); }); }
			return;
		}
		var sort = box.querySelector('.wbw-pl-sort select');
		if (sort) {
			sort.addEventListener('change', function () { box._orderby = sort.value; fetchList(box, 1, sort.value, false); syncPager(box); });
		}
		var more = box.querySelector('.wbw-pl-more');
		if (more) {
			more.addEventListener('click', function () { fetchList(box, parseInt(box.getAttribute('data-page'), 10) + 1, box._orderby, true); });
		}
		box.addEventListener('click', function (e) {
			var a = e.target.closest('.wbw-pl-pages a');
			if (!a) { return; }
			e.preventDefault();
			var m = a.href.match(/wbw_pl_page=(\d+)/), page = m ? parseInt(m[1], 10) : 1;
			fetchList(box, page, box._orderby, false);
			buildPager(box, page);
		});
		var track = box.querySelector('.wbw-pl-carousel .wbw-pl-items');
		if (track) {
			var step = function (dir) { var card = track.querySelector('.wbw-pl-card'); track.scrollBy({ left: dir * (card ? card.offsetWidth + 20 : 300), behavior: 'smooth' }); };
			box.querySelector('.wbw-pl-prev').addEventListener('click', function () { step(-1); });
			box.querySelector('.wbw-pl-next').addEventListener('click', function () { step(1); });
		}
	}

	function syncPager(box) { buildPager(box, 1); }
	function buildPager(box, page) {
		var nav = box.querySelector('.wbw-pl-pages');
		if (!nav) { return; }
		setTimeout(function () {
			var total = parseInt(box.getAttribute('data-pages'), 10) || 1, html = '';
			if (total < 2) { nav.innerHTML = ''; return; }
			var base = location.href.replace(/([?&])wbw_pl_page=\d+&?/, '$1').replace(/[?&]$/, '');
			var link = function (n, label) { return '<a class="page-numbers" href="' + base + (base.indexOf('?') > -1 ? '&' : '?') + 'wbw_pl_page=' + n + '">' + label + '</a>'; };
			if (page > 1) { html += link(page - 1, '‹'); }
			for (var i = 1; i <= total; i++) { html += i === page ? '<span aria-current="page" class="page-numbers current">' + i + '</span>' : link(i, i); }
			if (page < total) { html += link(page + 1, '›'); }
			nav.innerHTML = html;
		}, 350);
	}

	/* quick view */
	var modal;
	function closeModal() { if (modal) { modal.remove(); modal = null; document.documentElement.style.overflow = ''; } }
	function openQuick(id, opener) {
		closeModal();
		modal = document.createElement('div');
		modal.className = 'wbw-pl wbw-pl-modal';
		modal.innerHTML = '<div class="wbw-pl-dialog" role="dialog" aria-modal="true" tabindex="-1"><button type="button" class="wbw-pl-x" aria-label="' + C.i18n.close + '">×</button><div class="wbw-pl-qv-body" style="padding:60px;text-align:center">' + C.i18n.loading + '</div></div>';
		document.body.appendChild(modal);
		document.documentElement.style.overflow = 'hidden';
		var dlg = modal.querySelector('.wbw-pl-dialog');
		dlg.focus();
		modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('.wbw-pl-x')) { closeModal(); opener.focus(); } });
		fetch(C.rest + 'quick/' + id).then(function (r) { if (!r.ok) { throw r; } return r.json(); }).then(function (res) {
			modal.querySelector('.wbw-pl-qv-body').outerHTML = res.html;
			var figs = modal.querySelectorAll('.wbw-pl-qv-gal figure'), i = 0;
			var go = function (d) { if (!figs.length) { return; } figs[i].classList.remove('is-on'); i = (i + d + figs.length) % figs.length; figs[i].classList.add('is-on'); };
			var p = modal.querySelector('.wbw-pl-qv-prev'), n = modal.querySelector('.wbw-pl-qv-next');
			if (p) { p.addEventListener('click', function () { go(-1); }); n.addEventListener('click', function () { go(1); }); }
			modal._go = go;
		}).catch(function () { var b = modal && modal.querySelector('.wbw-pl-qv-body'); if (b) { b.textContent = C.i18n.error; } });
	}

	document.addEventListener('keydown', function (e) {
		if (!modal) { return; }
		if (e.key === 'Escape') { closeModal(); }
		if (e.key === 'ArrowRight' && modal._go) { modal._go(1); }
		if (e.key === 'ArrowLeft' && modal._go) { modal._go(-1); }
	});

	document.addEventListener('click', function (e) {
		var qv = e.target.closest('.wbw-pl-qv');
		if (qv) { e.preventDefault(); openQuick(qv.getAttribute('data-id'), qv); return; }
		var sh = e.target.closest('.wbw-pl-share');
		if (sh) {
			e.preventDefault();
			var url = sh.getAttribute('data-url'), title = sh.getAttribute('data-title');
			if (navigator.share) { navigator.share({ title: title, url: url }).catch(function () {}); }
			else if (navigator.clipboard) { navigator.clipboard.writeText(url).then(function () { toast(C.i18n.copied); }); }
			else { window.prompt('', url); }
		}
	});

	function init(root) { (root && root.querySelectorAll ? root : document).querySelectorAll('.wbw-pl').forEach(function (b) { if (!b._wbw) { b._wbw = 1; initBox(b); } }); }
	window.WBWPLInit = init;
	if (document.readyState !== 'loading') { init(); } else { document.addEventListener('DOMContentLoaded', function () { init(); }); }
})();
