/* The admin panel's shared behaviour: menu areas, find box, quick links, list filters, the chart, uploads and tabs. */
(function () {
	var d = document, base = d.body.dataset.base, csrf = d.body.dataset.csrf, admin = base + '/admin/', calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function el(t, c, x) { var n = d.createElement(t); if (c) n.className = c; if (x !== undefined) n.textContent = x; return n; }
	function sign(p) { var s = d.createElementNS('http://www.w3.org/2000/svg', 'svg'), q = d.createElementNS('http://www.w3.org/2000/svg', 'path'); s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('class', 'icon'); s.setAttribute('aria-hidden', 'true'); q.setAttribute('d', p); s.appendChild(q); return s; }

	/* Buttons and small words: find one by typing any part of it */
	$$('[data-labels]').forEach(function (box) {
		var q = $('#lab-q'), only = $('[type=checkbox]', box), say = $('[role=status]', box), groups = $$('details.lab'); box.hidden = false;
		var plain = function (s) { return s.toLowerCase().replace(/[’']/g, "'"); };
		function look() {
			var v = plain(q.value.trim()), n = 0, on = v || only.checked;
			groups.forEach(function (g) { var some = 0; $$('.lab-row', g).forEach(function (r) { var i = $('input', r), ok = (!v || plain(r.textContent + ' ' + i.value).indexOf(v) > -1) && (!only.checked || i.value.trim()); r.hidden = !ok; if (ok) some++; }); g.hidden = !some; g.open = !!on && some > 0; n += some; });
			say.textContent = on ? (n ? n + (n === 1 ? ' match' : ' matches') : 'Nothing found. It may be part of a page: look under Pages, or in Settings.') : '';
		}
		q.addEventListener('input', look); only.addEventListener('change', look);
		function jump() { var g = location.hash && d.getElementById(location.hash.slice(1)); if (g && g.matches('details.lab')) { g.open = true; g.scrollIntoView(); } } jump(); addEventListener('hashchange', jump);
	});
	/* Side menu: choosing an area shows its screens beside the rail, without leaving the page. Choosing it again opens its overview */
	(function () {
		var side = $('#side'); if (!side) return;
		var rail = $('.rail ul', side), links = $$('a', rail), fold = $('.rail-fold', side), panes = $$('.pane', side), first = $('.pane.is-on', side), here = $('[aria-current]', rail), lit = null;
		function floats() { return innerWidth >= 960 && !(d.body.classList.contains('has-list') && innerWidth >= 1180); }
		function light(a) { lit = a; links.forEach(function (x) { x.classList.toggle('is-lit', x === a); }); if (a) { rail.style.setProperty('--y', a.parentNode.offsetTop + 'px'); rail.style.setProperty('--h', a.offsetHeight + 'px'); } else rail.style.setProperty('--h', '0px'); }
		function peek(on) { side.classList.toggle('is-peek', on); links.forEach(function (x) { if (x.dataset.pane) x.setAttribute('aria-expanded', x === lit && (on || !floats())); }); }
		function show(a) { panes.forEach(function (p) { var on = p.id === 'in-' + a.dataset.pane; p.classList.toggle('is-on', on); p.classList.toggle('is-new', on); if (on) $$('li', p).forEach(function (l, i) { l.style.setProperty('--i', i); }); }); light(a); $('.panes', side).scrollTop = 0; peek(floats()); }
		function back() { panes.forEach(function (p) { p.classList.toggle('is-on', p === first); p.classList.remove('is-new'); }); light(here); peek(false); }
		links.forEach(function (a) {
			if (!a.dataset.pane) return; a.setAttribute('aria-controls', 'in-' + a.dataset.pane);
			a.addEventListener('click', function (e) { if (e.ctrlKey || e.metaKey || e.shiftKey || a.getAttribute('aria-expanded') === 'true') return; e.preventDefault(); show(a); if (!e.detail) $('.pane.is-on h2', side).focus(); });
		});
		d.addEventListener('click', function (e) { if (!side.contains(e.target) && innerWidth >= 960 && (side.classList.contains('is-peek') || lit !== here)) back(); });
		side.addEventListener('keydown', function (e) { if (e.key !== 'Escape' || (!side.classList.contains('is-peek') && lit === here)) return; var a = lit; back(); if (a) a.focus(); });
		if (fold) fold.addEventListener('click', function () { var on = d.body.classList.toggle('has-list'); d.cookie = 'nc_list=' + (on ? 'more' : 'less') + ';path=' + base + '/admin;max-age=31536000;samesite=lax'; fold.setAttribute('aria-expanded', on); $('span', fold).textContent = on ? 'Hide list' : 'Show list'; fold.title = on ? 'Hide the list beside this menu' : 'Keep the list open beside this menu'; back(); dispatchEvent(new Event('resize')); });
		var wide = innerWidth; addEventListener('resize', function () { if (innerWidth !== wide) { wide = innerWidth; back(); } }); $('.menu').addEventListener('click', back);
		rail.style.setProperty('--h', '0px'); back(); rail.classList.add('is-live');
	})();
	d.addEventListener('click', function (e) { $$('.drop[open]').forEach(function (x) { if (!x.contains(e.target)) x.open = false; }); var o = e.target.closest('[data-open]'); if (o) window.open(o.dataset.open, '_blank', 'noopener'); });
	d.addEventListener('keydown', function (e) { if (e.key === 'Escape') $$('.drop[open]').forEach(function (x) { x.open = false; $('summary', x).focus(); }); });

	/* Quick links */
	function pin(to, label) { var f = new FormData(); f.append('csrf', csrf); f.append('to', to); f.append('label', label); return fetch(admin + 'pins', { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.text().then(function (t) { if (!r.ok) throw t || 'That did not save. Try again.'; return t; }); }); }
	function toast(t) { var o = $('.toast'); if (o) o.remove(); var n = el('p', 'toast', t); n.setAttribute('role', 'status'); d.body.appendChild(n); setTimeout(function () { n.remove(); }, 3200); }
	$$('.star').forEach(function (b) { b.addEventListener('click', function () { pin(b.dataset.pin, b.dataset.label).then(function (t) { b.setAttribute('aria-pressed', t === 'on'); toast(t === 'on' ? 'Added to your quick links.' : 'Removed from your quick links.'); }).catch(function (x) { toast(typeof x === 'string' ? x : 'That did not save. Try again.'); }); }); });
	var pins = $('[data-pins]');
	if (pins) {
		var edit = $('[data-pinedit]', pins); edit.addEventListener('click', function () { var on = pins.classList.toggle('is-editing'); edit.setAttribute('aria-pressed', on); edit.textContent = on ? 'Done' : 'Change'; });
		pins.addEventListener('click', function (e) { var b = e.target.closest('.unpin'); if (!b) return; pin(b.dataset.pin, b.dataset.label).then(function () { b.closest('li').remove(); }).catch(function () { toast('That did not save. Try again.'); }); });
	}

	/* Find anything */
	var all = null, dlg = null;
	function find(mode) {
		if (dlg) return; dlg = el('dialog', 'finder'); dlg.setAttribute('aria-label', mode === 'pin' ? 'Choose a quick link' : 'Find anything');
		var top = el('div', 'finder-top'), inp = el('input'), list = el('ul'), none = el('p', 'finder-none', 'Nothing matches that.'), at = 0, rows = [], timer = 0, turn = 0, more = [];
		inp.type = 'search'; inp.placeholder = mode === 'pin' ? 'Choose a screen for your quick links' : 'Type a page, person, order or setting'; inp.setAttribute('aria-label', inp.placeholder); inp.setAttribute('role', 'combobox'); inp.setAttribute('aria-expanded', 'true'); inp.setAttribute('aria-controls', 'finder-list'); list.id = 'finder-list'; list.setAttribute('role', 'listbox'); none.hidden = true;
		top.appendChild(sign('M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM16 16l5 5')); top.appendChild(inp); dlg.appendChild(top); dlg.appendChild(list); dlg.appendChild(none); d.body.appendChild(dlg); dlg.showModal();
		var had = $$('.unpin').map(function (b) { return b.dataset.pin; });
		function can(x) { return mode !== 'pin' || (/^[a-z][\w\-\/]*$/.test(x.to) && had.indexOf(x.to) < 0); }
		function draw() {
			var q = inp.value.trim().toLowerCase(), words = q.split(/\s+/), hits = (all || []).filter(can).map(function (x) { var l = x.label.toLowerCase(), t = l + ' ' + x.sub.toLowerCase(); if (!q) return x.to.indexOf('#') < 0 ? { x: x, n: 1 } : null; if (!words.every(function (w) { return t.indexOf(w) > -1; })) return null; return { x: x, n: l === q ? 9 : l.indexOf(q) === 0 ? 6 : l.indexOf(' ' + q) > -1 ? 5 : l.indexOf(q) > -1 ? 4 : 1 }; }).filter(Boolean);
			hits.sort(function (a, b) { return b.n - a.n; }); rows = hits.map(function (h) { return h.x; }).slice(0, q ? 14 : 60); if (q) rows = rows.slice(0, more.length ? 8 : 14).concat(more.filter(can));
			list.textContent = ''; at = 0; none.hidden = !!rows.length || !all; rows.forEach(function (x, i) { var li = el('li'), t = el('span'), b = el('b', '', x.label); li.id = 'fi-' + i; li.setAttribute('role', 'option'); li.appendChild(sign(x.icon)); t.appendChild(b); if (x.sub) t.appendChild(el('small', '', x.sub)); li.appendChild(t); li.addEventListener('click', function (e) { use(i, e.ctrlKey || e.metaKey); }); li.addEventListener('pointermove', function () { if (at !== i) mark(i, true); }); list.appendChild(li); }); mark(0);
		}
		function mark(i, still) { at = i; $$('li', list).forEach(function (l, k) { l.setAttribute('aria-selected', k === i); if (k === i && !still) l.scrollIntoView({ block: 'nearest' }); }); if (rows.length) inp.setAttribute('aria-activedescendant', 'fi-' + i); else inp.removeAttribute('aria-activedescendant'); }
		function use(i, tab) { var x = rows[i]; if (!x) return; if (mode === 'pin') { pin(x.to, x.label).then(function () { location.reload(); }).catch(function (t) { toast(typeof t === 'string' ? t : 'That did not save. Try again.'); dlg.close(); }); return; } if (tab) { window.open(admin + x.to, '_blank', 'noopener'); return; } dlg.close(); location.href = admin + x.to; if (x.to.split('#')[0] === location.pathname.slice(admin.length)) location.reload(); }
		inp.addEventListener('input', function () { more = []; draw(); clearTimeout(timer); var q = inp.value.trim(), my = ++turn; if (q.length > 1 && mode !== 'pin') timer = setTimeout(function () { fetch(admin + 'find?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (l) { if (my === turn) { more = l; draw(); } }).catch(function () {}); }, 180); });
		inp.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (rows.length) mark((at + (e.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length); } if (e.key === 'Enter') { e.preventDefault(); use(at, e.ctrlKey || e.metaKey); } });
		dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); }); dlg.addEventListener('close', function () { dlg.remove(); dlg = null; });
		if (all) draw(); else fetch(admin + 'find?all=1', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (l) { all = l; draw(); }).catch(function () { none.hidden = false; none.textContent = 'The list could not load. Reload the page and try again.'; });
	}
	d.addEventListener('click', function (e) { var b = e.target.closest('button[data-find]'); if (b) find(b.dataset.find); });
	d.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); find('go'); } });

	/* Filters over a list */
	$$('[data-sieve]').forEach(function (s) {
		var box = s.nextElementSibling; while (box && !box.matches('[data-rows]') && !$('[data-rows]', box)) box = box.nextElementSibling; if (!box) return;
		var rows = $$('[data-rows]>[data-find]', box.parentNode), inp = $('input', s), chips = $$('[data-chip]', s), now = (chips.filter(function (c) { return c.getAttribute('aria-pressed') === 'true'; })[0] || { dataset: { chip: '' } }).dataset.chip, none = $('.nomatch', s.parentNode);
		function draw() { var w = inp.value.trim().toLowerCase().split(/\s+/), n = 0; rows.forEach(function (r) { var ok = (!now || (' ' + r.dataset.is + ' ').indexOf(' ' + now + ' ') > -1) && w.every(function (x) { return r.dataset.find.indexOf(x) > -1; }); r.hidden = !ok; if (ok) n++; }); if (none) none.hidden = n > 0; chips.forEach(function (c) { c.setAttribute('aria-pressed', c.dataset.chip === now); }); var t = $('table', box); if (t) t.hidden = !n; }
		chips.forEach(function (c) { c.addEventListener('click', function () { now = c.dataset.chip; var u = new URL(location.href); if (now) u.searchParams.set('show', now); else u.searchParams.delete('show'); history.replaceState(null, '', u); draw(); }); });
		inp.addEventListener('input', draw); inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var r = rows.filter(function (x) { return !x.hidden; }), a = r.length === 1 && $('a', r[0]); if (a) a.click(); } });
		var back = none && $('[data-all]', none); if (back) back.addEventListener('click', function () { now = ''; inp.value = ''; draw(); inp.focus(); }); draw();
	});

	/* The chart: one measure at a time, with the numbers on pointing, by keyboard and as a table */
	$$('[data-trend]').forEach(function (box) {
		var data = JSON.parse(box.dataset.trend), set = 0, span = data.span || 30, end = data.end.split('-'), title = $('h2', box), NS = 'http://www.w3.org/2000/svg';
		var head = el('div', 'trend-head'), sum = el('p', 'trend-sum'), tools = el('div', 'trend-tools'), plot = el('div', 'trend-plot'), tip = el('p', 'trend-tip'), more = el('details', 'trend-table'); tip.hidden = true; tip.setAttribute('role', 'status'); more.innerHTML = '<summary>See the numbers</summary><div class="scroll"></div>';
		function group(names, now, pick, label) { var g = el('div', 'sizes'); g.setAttribute('role', 'group'); g.setAttribute('aria-label', label); names.forEach(function (n, i) { var b = el('button', '', n); b.type = 'button'; b.setAttribute('aria-pressed', i === now); b.addEventListener('click', function () { $$('button', g).forEach(function (o) { o.setAttribute('aria-pressed', o === b); }); pick(i); draw(); }); g.appendChild(b); }); return g; }
		if (data.sets.length > 1) tools.appendChild(group(data.sets.map(function (s) { return s.name; }), 0, function (i) { set = i; }, 'What to show')); if (!data.span) tools.appendChild(group(['7 days', '30 days', '90 days'], 1, function (i) { span = [7, 30, 90][i]; }, 'How far back'));
		head.appendChild(title); box.prepend(head); head.after(tools); tools.after(sum); box.appendChild(plot); box.appendChild(more);
		function say(n) { var s = data.sets[set]; return (s.unit ? s.unit + ' ' : '') + n.toLocaleString('en-US'); }
		function small(n) { return n >= 1e6 ? +(n / 1e6).toFixed(1) + 'm' : n >= 1e4 ? Math.round(n / 1e3) + 'k' : n.toLocaleString('en-US'); }
		function when(back, long) { return new Date(+end[0], end[1] - 1, +end[2] - back).toLocaleDateString('en-GB', long ? { weekday: 'long', day: 'numeric', month: 'long' } : { day: 'numeric', month: 'short' }); }
		function put(t, a, p) { var n = d.createElementNS(NS, t); for (var k in a) n.setAttribute(k, a[k]); p.appendChild(n); return n; }
		function draw() {
			var s = data.sets[set], v = s.days.slice(-span), total = v.reduce(function (a, b) { return a + b; }, 0), max = Math.max.apply(0, v), W = Math.max(260, plot.clientWidth), H = 210, L = 44, B = 26, T = 12;
			title.textContent = s.name; sum.textContent = ''; sum.appendChild(el('b', '', say(total))); sum.appendChild(el('span', '', ' in the last ' + span + ' days')); plot.textContent = ''; tip.hidden = true;
			var step = 1; if (max > 4) { var p = Math.pow(10, Math.floor(Math.log10(max / 4))); step = [1, 2, 2.5, 5, 10].map(function (k) { return k * p; }).filter(function (k) { return k * 4 >= max && k === Math.round(k); })[0] || 10 * p; } var hi = Math.max(step * Math.ceil(max / step), step * (max ? 1 : 4)), lines = Math.round(hi / step);
			var svg = put('svg', { viewBox: '0 0 ' + W + ' ' + H, width: W, height: H, role: 'img', 'aria-label': s.name + ', last ' + span + ' days: ' + say(total) + ' in all' }, plot), w = (W - L) / v.length, y = function (n) { return H - B - n / hi * (H - B - T); };
			for (var i = 0; i <= lines; i++) { put('line', { x1: L, x2: W, y1: y(i * step), y2: y(i * step), class: i ? 'grid' : 'grid base' }, svg); put('text', { x: L - 8, y: y(i * step) + 4, 'text-anchor': 'end' }, svg).textContent = small(i * step); }
			var bw = Math.max(1.5, Math.min(26, w - 2)), every = Math.ceil(v.length / (W < 480 ? 4 : 7)), bars = [];
			v.forEach(function (n, i) { var back = v.length - 1 - i, x = L + i * w, h = n ? Math.max(2, H - B - y(n)) : 0, r = Math.min(3, bw / 2, h), g = put('g', { class: 'day' }, svg); put('rect', { x: x, y: T, width: w, height: H - B - T, class: 'hit' }, g); if (h) put('path', { class: 'mark', d: 'M' + (x + (w - bw) / 2) + ' ' + (H - B) + 'v' + -(h - r) + 'q0 ' + -r + ' ' + r + ' ' + -r + 'h' + (bw - 2 * r) + 'q' + r + ' 0 ' + r + ' ' + r + 'v' + (h - r) + 'z' }, g); if (back % every === 0) put('text', { x: Math.min(W - 18, x + w / 2), y: H - 7, 'text-anchor': 'middle' }, svg).textContent = back ? when(back) : 'Today'; bars.push([g, x + w / 2, n, back]); });
			plot.appendChild(tip); plot.tabIndex = 0; plot.setAttribute('aria-label', 'Chart. Use the left and right arrow keys to read each day.'); var at = -1;
			function show(i) { if (at > -1) bars[at][0].classList.remove('is-on'); at = i; if (i < 0) { tip.hidden = true; return; } var b = bars[i]; b[0].classList.add('is-on'); tip.textContent = ''; tip.appendChild(el('b', '', say(b[2]))); tip.appendChild(el('span', '', when(b[3], true))); tip.hidden = false; var half = tip.offsetWidth / 2; tip.style.left = Math.max(half, Math.min(W - half, b[1])) + 'px'; tip.style.top = Math.max(0, y(b[2]) - tip.offsetHeight - 8) + 'px'; }
			svg.addEventListener('pointermove', function (e) { var r = svg.getBoundingClientRect(), i = Math.floor((e.clientX - r.left - L) / w); show(i >= 0 && i < v.length ? i : -1); }); svg.addEventListener('pointerleave', function () { show(-1); });
			plot.onkeydown = function (e) { var k = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (!k) return; e.preventDefault(); show(Math.max(0, Math.min(v.length - 1, at < 0 ? v.length - 1 : at + k))); }; plot.onblur = function () { show(-1); };
			if (!total) plot.appendChild(el('p', 'trend-none', 'Nothing in these ' + span + ' days yet. It will show here as it comes in.'));
			var t = el('table', 'tbl'), h = el('tr'); h.appendChild(el('th', '', 'Day')); h.appendChild(el('th', 'r', s.name)); t.appendChild(h); v.forEach(function (n, i) { if (!n) return; var r = el('tr'); r.appendChild(el('td', '', when(v.length - 1 - i, true))); r.appendChild(el('td', 'r', say(n))); t.appendChild(r); }); var hold = $('.scroll', more); hold.textContent = ''; hold.appendChild(t); more.hidden = !total;
		}
		draw(); var W0 = plot.clientWidth; addEventListener('resize', function () { if (plot.clientWidth !== W0) { W0 = plot.clientWidth; draw(); } }); if (d.fonts) d.fonts.ready.then(draw);
	});

	/* Settings: one group at a time. Every group is still sent when you save */
	var tabs = $('[data-tabs]');
	if (tabs) (function () {
		var links = $$('a', tabs), secs = links.map(function (a) { return d.getElementById(a.hash.slice(1)); }), form = $('form.edit');
		function show(id) { var i = Math.max(0, secs.map(function (s) { return s.id; }).indexOf(id)); secs.forEach(function (s, k) { s.hidden = k !== i; }); links.forEach(function (a, k) { if (k === i) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); }); }
		links.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); show(a.hash.slice(1)); history.replaceState(null, '', a.hash); try { sessionStorage.setItem('tab', a.hash.slice(1)); } catch (x) {} }); });
		addEventListener('hashchange', function () { show(location.hash.slice(1)); scrollTo(0, 0); });
		form.addEventListener('invalid', function (e) { var s = e.target.closest('section[id]'); if (s && s.hidden) show(s.id); }, true);
		var was = ''; try { was = $('.msg--ok') ? sessionStorage.getItem('tab') || '' : ''; } catch (x) {} show(location.hash.slice(1) || was); setTimeout(function () { scrollTo(0, 0); }, 0);
	})();

	/* Long forms: a row of links to their parts */
	var long = $('form.edit:not(.edit--one)');
	if (long) (function () { var hs = $$('.edit-main>section>h2', long); if (hs.length < 3) return; var n = el('nav', 'tabs tabs--parts'); n.setAttribute('aria-label', 'Parts of this form'); hs.forEach(function (h, i) { var s = h.parentNode; s.id = s.id || 'part-' + i; var a = el('a', '', h.textContent); a.href = '#' + s.id; n.appendChild(a); }); long.before(n); })();

	/* Photographs: drag several in at once */
	var zone = $('[data-dropzone]');
	if (zone) (function () {
		var say = $('.drop-say', zone), deep = 0;
		function files(e) { return e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1; }
		d.addEventListener('dragenter', function (e) { if (files(e)) { deep++; zone.classList.add('is-over'); } }); d.addEventListener('dragleave', function (e) { if (files(e) && --deep < 1) { deep = 0; zone.classList.remove('is-over'); } }); d.addEventListener('dragover', function (e) { if (files(e)) e.preventDefault(); });
		d.addEventListener('drop', function (e) {
			if (!files(e)) return; e.preventDefault(); deep = 0; zone.classList.remove('is-over'); var list = Array.prototype.slice.call(e.dataTransfer.files), done = 0, bad = [];
			(function next() { if (!list.length) { say.textContent = (done ? done + (done === 1 ? ' file' : ' files') + ' uploaded. ' : '') + bad.join(' '); if (done) setTimeout(function () { location.reload(); }, bad.length ? 5000 : 700); return; } var f = list.shift(), x = new FormData(); x.append('file', f); x.append('csrf', csrf); say.textContent = 'Uploading ' + f.name + '…'; fetch(admin + 'media?as=json', { method: 'POST', body: x, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { if (r.error) bad.push(f.name + ': ' + r.error); else done++; }).catch(function () { bad.push(f.name + ' did not upload. It may be too large.'); }).then(next); })();
		});
	})();
})();
