/** What moves on the inner pages, one block per piece. Every piece works as plain content if this file never runs. */
(function () {
	var d = document, $ = function (s, r) { return (r || d).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || d).querySelectorAll(s)); };
	var root = getComputedStyle(d.documentElement); function hue(n) { return root.getPropertyValue('--' + n).trim() || '#FF9528'; } // Brand colours, as set in the admin
	var said = {}; try { said = JSON.parse(d.getElementById('site-words').textContent); } catch (x) {} // Staff's own button words
	function T(s) { var a = arguments, i = 1; return (said[s] || s).replace(/%s/g, function () { return a[i++]; }); }
	var calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
	function each(sel, fn) { $$(sel).forEach(function (el) { try { fn(el); } catch (x) { if (window.console) console.error(x); } }); }
	function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
	function onSeen(el, fn, how) { if (!('IntersectionObserver' in window)) { fn(true); return; } new IntersectionObserver(function (en) { fn(en[en.length - 1].isIntersecting); }, { threshold: how || .2 }).observe(el); }

	/* A thin line under the header shows how far down the page you are */
	each('.site-head', function (head) {
		var bar = d.createElement('i'); bar.className = 'read-line'; bar.setAttribute('aria-hidden', 'true'); head.appendChild(bar);
		var go = function () { var all = d.documentElement.scrollHeight - innerHeight; bar.style.transform = 'scaleX(' + (all > 200 ? clamp(scrollY / all, 0, 1) : 0).toFixed(4) + ')'; };
		addEventListener('scroll', go, { passive: true }); addEventListener('resize', go); go();
	});
	/* The menu marker glides to whichever heading is pointed at, and home again */
	each('.nav', function (nav) {
		var ink = d.createElement('li'); ink.className = 'nav-ink'; ink.setAttribute('aria-hidden', 'true'); ink.setAttribute('role', 'presentation'); nav.appendChild(ink); nav.classList.add('has-ink');
		var home = $('[aria-current]', nav);
		function to(a) { if (!a || !nav.offsetWidth) { ink.style.opacity = 0; return; } var r = a.getBoundingClientRect(), n = nav.getBoundingClientRect(); ink.style.opacity = 1; ink.style.width = r.width + 'px'; ink.style.transform = 'translateX(' + (r.left - n.left) + 'px)'; }
		$$('.nav>li>a', nav.parentNode).forEach(function (a) { a.addEventListener('pointerenter', function () { to(a); }); a.addEventListener('focus', function () { to(a); }); });
		nav.addEventListener('pointerleave', function () { to(home); }); nav.addEventListener('focusout', function () { to(home); }); addEventListener('resize', function () { to(home); }); (d.fonts ? d.fonts.ready : Promise.resolve()).then(function () { to(home); });
	});

	/* Page openings: the land warms around the pointer, like a lamp carried over a map */
	each('[data-lamp]', function (box) {
		var x = .72, y = .55, tx = x, ty = y, raf = 0, last = 0;
		function draw() { box.style.setProperty('--mx', (x * 100).toFixed(2) + '%'); box.style.setProperty('--my', (y * 100).toFixed(2) + '%'); }
		function frame(t) { raf = 0; var k = 1 - Math.exp(-Math.min(.05, last ? (t - last) / 1000 : .016) * 6); last = t; x += (tx - x) * k; y += (ty - y) * k; draw(); if (Math.abs(tx - x) + Math.abs(ty - y) > .001) raf = requestAnimationFrame(frame); }
		draw(); if (calm) return;
		x = .05; y = .8; draw(); raf = requestAnimationFrame(frame);
		box.addEventListener('pointermove', function (e) { var r = box.getBoundingClientRect(); tx = (e.clientX - r.left) / r.width; ty = (e.clientY - r.top) / r.height; if (!raf) { last = 0; raf = requestAnimationFrame(frame); } });
	});

	/* Newsletter: the sun comes up as the address is typed */
	each('.news-band', function (band) {
		var f = $('input[type=email]', band); if (!f) return;
		function rise() { var v = f.value.trim(), ok = v && f.checkValidity(); band.style.setProperty('--rise', ok ? 1 : Math.min(.7, v.length * .045)); band.classList.toggle('is-up', !!ok); }
		f.addEventListener('input', rise); rise();
	});

	/* Figures that open to show what they count */
	each('[data-tally]', function (box) {
		var all = $$('.tally>li', box.parentNode), fine = matchMedia('(hover:hover) and (min-width:900px)');
		function open(i) { all.forEach(function (li, k) { li.classList.toggle('is-on', k === i); $('button', li).setAttribute('aria-expanded', k === i); }); }
		all.forEach(function (li, i) { $('button', li).addEventListener('click', function () { open(li.classList.contains('is-on') && !fine.matches ? -1 : i); }); li.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse' && fine.matches) open(i); }); $('button', li).addEventListener('focus', function () { if (fine.matches) open(i); }); });
		open(1);
	});

	/* ROOTED: the letters put down roots, which lean towards the pointer */
	each('[data-roots]', function (box) {
		var word = $('.rooted-word', box); if (!word) return; box.classList.add('has-roots');
		var cv = d.createElement('canvas'); cv.className = 'root-cv'; cv.setAttribute('aria-hidden', 'true'); $('.wrap', box).before(cv);
		var ctx = cv.getContext('2d'), W, H, base, xs = [], tips = [], raf = 0, seen = false, made = 0, px = null, py = 0, seed = 7, wait = 0, then = 0;
		function rnd() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }
		function sprout(x, y, w, life, a) { tips.push({ x: x, y: y, w: w, life: life, all: life, a: a === undefined ? Math.PI / 2 + (rnd() - .5) * .7 : a, turn: (rnd() - .5) * .05 }); }
		function size() {
			var r = box.getBoundingClientRect(), wr, dpr = Math.min(2, devicePixelRatio || 1); W = r.width; H = r.height; cv.width = W * dpr; cv.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.lineCap = 'round'; tips = []; made = 0; seed = 7; xs = [];
			var tn = word.firstChild, range = d.createRange(), n = tn.textContent.length, fs = parseFloat(getComputedStyle(word).fontSize); wr = word.getBoundingClientRect();
			for (var i = 0; i < n; i++) { range.setStart(tn, i); range.setEnd(tn, i + 1); var q = range.getBoundingClientRect(); if (tn.textContent[i] === '.') continue; xs.push([q.left - r.left + q.width * .3, q.width * .4]); }
			/* The foot of the capitals: the baseline sits the same distance down the line box at any size */
			base = wr.top - r.top + wr.height / 2 + fs * .335;
			xs.forEach(function (l) { for (var k = 0; k < 3; k++) sprout(l[0] + l[1] * k / 2, base, Math.max(2.2, fs * .02) * (.7 + rnd() * .6), 130 + rnd() * 130); });
			if (calm) { for (var s = 0; s < 400; s++) grow(); }
		}
		function grow() {
			for (var i = tips.length - 1; i >= 0; i--) {
				var t = tips[i], age = t.life / t.all, len = 2.1; t.turn += (rnd() - .5) * .035; t.turn *= .94; t.a += t.turn; t.a += (Math.PI / 2 - t.a) * .012;
				if (px !== null) { var to = Math.atan2(py - t.y, px - t.x), far = Math.hypot(px - t.x, py - t.y), df = Math.atan2(Math.sin(to - t.a), Math.cos(to - t.a)); if (far < 380) t.a += df * .035 * (1 - far / 380); }
				var nx = t.x + Math.cos(t.a) * len, ny = t.y + Math.max(.2, Math.sin(t.a)) * len; ctx.strokeStyle = 'rgba(255,246,234,' + (clamp(1 - (ny - base) / Math.max(110, W * .13), .13, 1) * .92).toFixed(3) + ')'; ctx.lineWidth = Math.max(.7, t.w * (.25 + .75 * age)); ctx.beginPath(); ctx.moveTo(t.x, t.y); ctx.lineTo(nx, ny); ctx.stroke(); t.x = nx; t.y = ny; t.life--;
				if (tips.length < 150 && age > .15 && rnd() < .022) sprout(nx, ny, t.w * .62, t.life * .7, t.a + (rnd() < .5 ? -1 : 1) * (.35 + rnd() * .5));
				if (t.life <= 0 || ny > H) tips.splice(i, 1);
			}
		}
		function frame(t) { raf = 0; var n = clamp(Math.round((then ? t - then : 16) / 16), then && t - then < 12 ? 0 : 1, 30); if (n) { then = t; while (n--) grow(); } if (tips.length && seen) raf = requestAnimationFrame(frame); else then = 0; }
		function wake() { if (!raf && seen && !calm && tips.length) raf = requestAnimationFrame(frame); }
		(d.fonts ? d.fonts.ready : Promise.resolve()).then(function () { size(); onSeen(word, function (s) { seen = s; wake(); }, .4); });
		box.addEventListener('pointermove', function (e) { if (calm || !W) return; var r = box.getBoundingClientRect(); px = e.clientX - r.left; py = e.clientY - r.top; wait += Math.abs(e.movementX) + Math.abs(e.movementY); if (wait > 46 && made < 70 && py > base - 30) { wait = 0; made++; var near = xs.reduce(function (a, b) { return Math.abs(b[0] - px) < Math.abs(a[0] - px) ? b : a; }); sprout(near[0] + near[1] * rnd(), base, 2.4 + rnd() * 1.6, 90 + rnd() * 100); } wake(); });
		box.addEventListener('pointerleave', function () { px = null; });
		var was = innerWidth; addEventListener('resize', function () { if (innerWidth !== was) { was = innerWidth; size(); wake(); } });
	});

	/* The bookshelf: spines in a row; the chosen book is pulled out and turned to face you */
	each('[data-shelf]', function (box) {
		var vols = $$('.vol', box), say = $('.shelf-say', box), now = -1; if (!vols.length) return; box.classList.add('is-shelf'); say.hidden = false;
		function pull(i) {
			if (i === now) return; now = i; vols.forEach(function (v, k) { v.classList.toggle('is-out', k === i); $('a', v).setAttribute('aria-expanded', k === i); });
			var a = $('a', vols[i]), info = $('.vol-info', a), h = d.createElement('div'); h.className = 'say-in'; h.innerHTML = '<strong></strong><span></span><p></p><p class="book-access"></p><p><a class="btn" href=""></a></p>';
			$('strong', h).textContent = $('strong', info).textContent; $('span', h).textContent = $('strong+span', info).textContent; $$('p', h)[0].textContent = $('.vol-more', info).textContent; $('.book-access', h).textContent = $('.book-access', info).textContent; var b = $('.btn', h); b.href = a.href; b.textContent = T('Open this book'); var doing = $('.vol-do', vols[i]); if (doing) { b.className = 'link'; b.textContent = T('About this book'); var row = d.createElement('p'); row.className = 'btns'; row.innerHTML = doing.innerHTML; b.parentNode.before(row); } say.textContent = ''; say.appendChild(h);
		}
		vols.forEach(function (v, i) { var a = $('a', v); a.setAttribute('role', 'button'); a.addEventListener('click', function (e) { if (now !== i && !e.ctrlKey && !e.metaKey) { e.preventDefault(); pull(i); } }); a.addEventListener('keydown', function (e) { if (e.key === ' ') { e.preventDefault(); a.click(); } if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { var n = vols[i + (e.key === 'ArrowRight' ? 1 : -1)]; if (n) { e.preventDefault(); $('a', n).focus(); pull(vols.indexOf(n)); } } }); });
		pull(0);
	});

	/* The hand of covers: the one you choose comes to the front, with its title and buttons beneath */
	each('[data-fan]', function (box) {
		var li = $$('.fan>li', box), say = $('.fan-say', box), now = -1; if (!li.length) return; box.classList.add('is-ready'); say.hidden = false;
		function pull(i) { if (i === now) return; now = i; li.forEach(function (l, k) { l.classList.toggle('is-front', k === i); l.style.zIndex = 9 - Math.abs(k - i); $('a', l).setAttribute('aria-expanded', k === i); }); say.innerHTML = $('.fan-info', li[i]).innerHTML; }
		li.forEach(function (l, i) { var a = $('a', l); a.setAttribute('role', 'button'); a.addEventListener('click', function (e) { if (now !== i && !e.ctrlKey && !e.metaKey) { e.preventDefault(); pull(i); } }); a.addEventListener('keydown', function (e) { var m = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (e.key === ' ') { e.preventDefault(); a.click(); } if (m && li[i + m]) { e.preventDefault(); $('a', li[i + m]).focus(); pull(i + m); } }); });
		pull(Math.floor(li.length / 2));
	});
	/* A long library starts with three rows */
	each('[data-lib]', function (u) {
		var li = $$('li', u), n = matchMedia('(min-width:700px)').matches ? 18 : 8; if (li.length <= n + 4) return; li.slice(n).forEach(function (l) { l.hidden = true; });
		var b = d.createElement('button'); b.type = 'button'; b.className = 'btn btn--line lib-all'; b.textContent = T('Show all %s books', li.length); u.after(b); b.addEventListener('click', function () { li.forEach(function (l) { l.hidden = false; }); b.remove(); $('h3 a', li[n]).focus(); });
	});
	/* Reading a PDF over the page. Phones, and browsers that cannot show one, open the file itself */
	d.addEventListener('click', function (e) {
		var l = e.target.closest && e.target.closest('[data-pdf]'); if (!l || e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement || navigator.pdfViewerEnabled === false || !matchMedia('(min-width:800px) and (pointer:fine)').matches) return; e.preventDefault();
		var g = d.createElement('dialog'), top = d.createElement('div'), t = d.createElement('p'), x = d.createElement('button'), save = d.createElement('a'), f = d.createElement('iframe'); g.className = 'pview reader'; g.setAttribute('aria-label', l.dataset.pdf); top.className = 'pview-top'; t.textContent = l.dataset.pdf; save.className = 'btn'; save.href = l.href; save.setAttribute('download', ''); save.textContent = T('Download'); x.type = 'button'; x.setAttribute('aria-label', T('Close')); x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>'; f.title = l.dataset.pdf; f.src = l.getAttribute('href') + '#view=Fit&navpanes=0';
		top.appendChild(t); top.appendChild(save); top.appendChild(x); g.appendChild(top); g.appendChild(f); d.body.appendChild(g); x.addEventListener('click', function () { g.close(); }); g.addEventListener('close', function () { g.remove(); d.documentElement.style.overflow = ''; l.focus(); }); g.showModal(); d.documentElement.style.overflow = 'hidden';
	});

	/* The partner wall: blocks drop into place when the section is reached */
	each('[data-build]', function (box) { if (calm) return; box.classList.add('is-waiting'); onSeen($('.wall', box), function (s) { if (s) box.classList.remove('is-waiting'); }, .35); });

	/* Filters: short lists of choices become buttons */
	each('.filters select', function (sel) {
		if (sel.options.length > 9) return; var p = sel.parentNode, lab = $('label', p), row = d.createElement('div'); row.className = 'pick'; row.setAttribute('role', 'group'); row.setAttribute('aria-label', lab.textContent); p.classList.add('has-pick'); sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true');
		$$('option', sel).forEach(function (o) { var b = d.createElement('button'); b.type = 'button'; b.textContent = o.textContent; b.addEventListener('click', function () { sel.value = o.value; mark(); sel.dispatchEvent(new Event('input', { bubbles: true })); sel.dispatchEvent(new Event('change', { bubbles: true })); }); b._v = o.value; row.appendChild(b); });
		function mark() { $$('button', row).forEach(function (b) { b.setAttribute('aria-pressed', b._v === sel.value); }); } mark(); p.appendChild(row); sel.closest('.filters').classList.add('has-picks');
	});

	/* A map that moves in on one place. view: x y width height */
	function camera(svg) {
		var now = svg.getAttribute('viewBox').split(/\s+/).map(Number), raf = 0;
		return function (to, ms) { cancelAnimationFrame(raf); to[1] = clamp(to[1], 381, Math.max(381, 799 - to[3])); var from = now.slice(), t0 = 0; if (calm) ms = 0; (function step(t) { if (t && !t0) t0 = t; var k = ms ? clamp(t0 ? (t - t0) / ms : 0, 0, 1) : 1, e = 1 - Math.pow(1 - k, 3); now = from.map(function (v, i) { return v + (to[i] - v) * e; }); svg.setAttribute('viewBox', now.map(function (v) { return v.toFixed(2); }).join(' ')); if (k < 1) raf = requestAnimationFrame(step); })(); };
	}
	each('[data-fly]', function (box) {
		var svg = $('svg.map', box), base = svg.getAttribute('viewBox').split(/\s+/).map(Number), cam = camera(svg), list = $('.commons'), wide = matchMedia('(min-width:1000px)'), timer = 0;
		function at(id) { clearTimeout(timer); var c = id && $('.map-point[data-id="' + id + '"] circle', svg); timer = setTimeout(function () { if (!c) { cam(base.slice(), 700); return; } var w = base[2] * .56, h = base[3] * .56; cam([c.getAttribute('cx') - w / 2, c.getAttribute('cy') - h / 2, w, h], 800); }, id ? 90 : 260); }
		$$('li', list).forEach(function (li) { li.addEventListener('pointerenter', function (e) { if (wide.matches && e.pointerType === 'mouse') at(li.dataset.id); }); $('a', li).addEventListener('focus', function () { if (wide.matches) at(li.dataset.id); }); }); list.addEventListener('pointerleave', function () { at(0); });
	});
	each('[data-zoom]', function (box) {
		var svg = $('svg.map', box), v = svg.getAttribute('viewBox').split(/\s+/).map(Number), cx = v[0] + v[2] / 2, cy = v[1] + v[3] / 2, cam = camera(svg), lab = d.createElement('label'); lab.className = 'zoomer'; lab.innerHTML = '<span>' + T('Closer') + '</span><input type="range" min="0" max="100" value="55" aria-label="' + T('Zoom the map') + '"><span>' + T('Further') + '</span>'; box.appendChild(lab);
		var r = $('input', lab); function go(ms) { var k = .55 + r.value / 100 * 1.25, w = v[2] * k, h = v[3] * k; cam([clamp(cx - w / 2, -110, 510 - w), cy - h / 2, w, h], ms); } r.addEventListener('input', function () { go(160); });
		if (!calm) onSeen(box, function (s) { if (s && !box._in) { box._in = 1; r.value = 100; go(0); setTimeout(function () { r.value = 30; go(1500); }, 250); } }, .4);
	});

	/* The language tree grows, then lights the way from any language back to the trunk */
	each('[data-tree]', function (box) {
		if (!calm) { box.classList.add('is-bare'); onSeen(box, function (s) { if (s) box.classList.remove('is-bare'); }, .35); }
		$$('.leaf', box).forEach(function (l) { var b = l.closest('.bough'); function on() { box.classList.add('has-path'); l.classList.add('is-on'); b.classList.add('is-on'); } function off() { box.classList.remove('has-path'); l.classList.remove('is-on'); b.classList.remove('is-on'); } l.addEventListener('pointerenter', on); l.addEventListener('pointerleave', off); l.addEventListener('focus', on); l.addEventListener('blur', off); });
	});

	/* A greeting whose letters lift under the pointer */
	each('[data-wave]', function (p) {
		if (calm) return; var t = p.textContent, sr = d.createElement('span'), show = d.createElement('span'); sr.className = 'sr'; sr.textContent = t; show.setAttribute('aria-hidden', 'true'); p.textContent = ''; p.appendChild(sr); p.appendChild(show);
		t.split(' ').forEach(function (w, i) { if (i) show.appendChild(d.createTextNode(' ')); var s = d.createElement('span'); s.className = 'wave-w'; Array.from(w).forEach(function (c) { var l = d.createElement('span'); l.textContent = c; s.appendChild(l); }); show.appendChild(s); });
		var ls = $$('.wave-w>span', show), tx = null, raf = 0, pos = ls.map(function () { return { y: 0, v: 0 }; }), last = 0;
		function frame(t) { raf = 0; var dt = Math.min(.03, last ? (t - last) / 1000 : .016), busy = tx !== null; last = t; ls.forEach(function (l, i) { var want = 0; if (tx !== null) { var m = l._x - tx; want = -Math.exp(-m * m / 9000) * 34; } var o = pos[i]; o.v += ((want - o.y) * 190 - o.v * 15) * dt; o.y += o.v * dt; if (Math.abs(o.v) > 1 || Math.abs(o.y - want) > .3) busy = true; l.style.transform = 'translateY(' + o.y.toFixed(1) + 'px) rotate(' + (o.y * .12).toFixed(2) + 'deg)'; }); if (busy) raf = requestAnimationFrame(frame); }
		function go() { if (!raf) { last = 0; raf = requestAnimationFrame(frame); } }
		function lay() { ls.forEach(function (l) { l._x = l.offsetLeft + l.offsetWidth / 2; }); } lay(); addEventListener('resize', lay); if (d.fonts) d.fonts.ready.then(lay);
		var zone = p.closest('section') || p; zone.addEventListener('pointermove', function (e) { tx = e.clientX - p.getBoundingClientRect().left; go(); }); zone.addEventListener('pointerleave', function () { tx = null; go(); });
		onSeen(p, function (s) { if (s && !p._in) { p._in = 1; pos.forEach(function (o, i) { setTimeout(function () { o.v = -330; go(); }, i * 55); }); } }, .7);
	});

	/* The programmes: a player. It moves on by itself until someone takes over; the rays show how far along it is */
	each('[data-prog]', function (box) {
		var stage = $('.prog-stage', box), li = $$('.prog-one', box), sun = $('.prog-sun', box), spin = $('.rays', sun), n = li.length, LONG = 6500; if (!n) return;
		var rays = $$('.ray', sun).sort(function (a, b) { return ((+a.dataset.a + 90) % 360) - ((+b.dataset.a + 90) % 360); }), at = -1, p = 0, playing = !calm && n > 1, seen = false, rest = false, raf = 0, last = 0, turn = 0, grab = null, skip = false;
		box.classList.add('is-player'); var wash = d.createElement('div'); wash.className = 'prog-wash'; stage.prepend(wash);
		var bar = d.createElement('div'); bar.className = 'prog-bar'; bar.innerHTML = '<button type="button" class="prog-play"></button><div class="prog-line" role="group" aria-label="Programmes"></div>'; box.appendChild(bar);
		var play = $('.prog-play', bar), line = $('.prog-line', bar);
		var segs = li.map(function (l, i) { var a = $('h2 a', l), g = d.createElement('a'), b = d.createElement('button'), t = d.createElement('span'); g.className = 'prog-go'; g.href = a.href; g.textContent = T('Go to %s', a.textContent); $('.prog-text', l).appendChild(g); b.type = 'button'; t.textContent = a.textContent; b.appendChild(t); b.appendChild(d.createElement('i')); line.appendChild(b); b.addEventListener('click', function () { if (skip) return; show(i); hold(); }); return b; });
		if (n < 2) bar.hidden = true;
		function paint() { segs[at].style.setProperty('--p', p.toFixed(4)); var lit = Math.round((calm ? 1 : p) * rays.length); rays.forEach(function (r, k) { r.classList.toggle('is-lit', k < lit); }); }
		function show(i, from) {
			i = (i + n) % n; p = from || 0; if (i === at) { paint(); return; } var first = at < 0, was = at; at = i;
			li.forEach(function (l, k) { l.classList.toggle('is-on', k === i); }); segs.forEach(function (b, k) { if (k === i) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); b.style.setProperty('--p', k < i ? 1 : 0); });
			var tone = 'tone-' + i % 6; sun.setAttribute('class', 'prog-sun ' + tone); if (!first) { turn += (i > was || (was === n - 1 && !i)) && !(i === n - 1 && !was) ? 40 : -40; spin.style.transform = 'rotate(' + turn + 'deg)'; }
			var old = stage.className; if (first || calm || !wash.animate) stage.className = 'prog-stage ' + tone;
			else { wash.getAnimations().forEach(function (a) { a.cancel(); }); if (stage._next) stage.className = 'prog-stage ' + stage._next; stage._next = tone; wash.className = 'prog-wash ' + tone; var c = innerWidth > 760 ? 'var(--cx) 50%' : '50% ' + (28 + sun.clientHeight / 2) + 'px', a = wash.animate([{ clipPath: 'circle(0px at ' + c + ')' }, { clipPath: 'circle(' + Math.hypot(stage.clientWidth, stage.clientHeight) + 'px at ' + c + ')' }], { duration: 750, easing: 'cubic-bezier(.5,0,.3,1)' }); a.onfinish = function () { stage.className = 'prog-stage ' + tone; stage._next = null; }; }
			paint();
		}
		function icon() { play.innerHTML = playing ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h5v18H5zM14 3h5v18h-5z"/></svg>' : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3l15 9-15 9z"/></svg>'; play.setAttribute('aria-label', playing ? T('Pause') : T('Play')); stage.setAttribute('aria-live', playing ? 'off' : 'polite'); }
		function tick(t) { raf = 0; if (!playing || !seen || rest || grab) return; var dt = last ? Math.min(100, t - last) : 0; last = t; p += dt / LONG; if (p >= 1) show(at + 1); else paint(); go(); }
		function go() { if (playing && seen && !rest && !grab && !raf) raf = requestAnimationFrame(tick); }
		function wake() { last = 0; go(); }
		/* Choosing by hand stops the clock */
		function hold() { playing = false; p = 1; paint(); icon(); }
		play.addEventListener('click', function () { playing = !playing; if (playing && p >= 1) show(at + 1); icon(); wake(); });
		segs.forEach(function (b, i) { b.addEventListener('keydown', function (e) { var k = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (!k) return; e.preventDefault(); show(i + k); hold(); segs[at].focus(); }); });
		/* Drag along the timeline, or swipe the stage */
		function scrub(x) { var i = 0, r; segs.forEach(function (b, k) { if (x >= b.getBoundingClientRect().left) i = k; }); r = segs[i].getBoundingClientRect(); show(i, clamp((x - r.left) / r.width, .001, 1)); }
		line.addEventListener('pointerdown', function (e) { if (e.button) return; grab = { x: e.clientX, line: true, id: e.pointerId }; });
		stage.addEventListener('pointerdown', function (e) { if (e.button) return; grab = { x: e.clientX, id: e.pointerId }; });
		stage.addEventListener('dragstart', function (e) { e.preventDefault(); }); stage.addEventListener('click', function (e) { if (skip) e.preventDefault(); }, true);
		addEventListener('pointermove', function (e) { if (!grab || e.pointerId !== grab.id) return; if (!grab.moved && Math.abs(e.clientX - grab.x) < 6) return; grab.moved = true; if (grab.line) { e.preventDefault(); scrub(e.clientX); } });
		addEventListener('pointerup', function (e) { if (!grab || e.pointerId !== grab.id) return; var g = grab, dx = e.clientX - g.x; grab = null; if (g.moved) { if (g.line) { playing = false; icon(); } else if (Math.abs(dx) > 45) { show(at + (dx < 0 ? 1 : -1)); hold(); } skip = true; setTimeout(function () { skip = false; }, 60); } wake(); });
		addEventListener('pointercancel', function () { grab = null; wake(); });
		stage.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') rest = true; }); stage.addEventListener('pointerleave', function () { rest = false; wake(); });
		box.addEventListener('focusin', function (e) { if (e.target.matches(':focus-visible')) rest = true; }); box.addEventListener('focusout', function () { rest = false; wake(); });
		stage.addEventListener('selectstart', function (e) { if (grab) e.preventDefault(); });
		show(0); icon(); onSeen(stage, function (s) { seen = s; wake(); }, .35);
	});

	/* The date dial: a ruler of days. Turn it and the event nearest the needle comes forward */
	each('[data-dial]', function (box) {
		var ev = $$('.pass[data-day]', box).map(function (li) { var q = li.dataset.day.split('-'); return { li: li, t: Date.UTC(q[0], q[1] - 1, q[2]) / 864e5, name: $('h3', li).textContent.trim() }; }); if (ev.length < 2) return;
		ev.sort(function (a, b) { return a.t - b.t; }); var n = new Date(), day0 = Math.min(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()) / 864e5, ev[0].t) - 6, end = ev[ev.length - 1].t + 50; if (end - day0 > 460) return;
		var P = 17, at = 0, v = 0, held = null, raf = 0, last = 0, goal = null, on = null, fmt = function (t, o) { o.timeZone = 'UTC'; return new Date(t * 864e5).toLocaleDateString('en-GB', o); };
		var el = d.createElement('div'); el.className = 'dial'; el.innerHTML = '<p class="dial-read" aria-live="polite"><b></b><span></span></p><div class="dial-view" role="slider" tabindex="0" aria-label="Date"><div class="dial-strip"></div><i class="dial-needle"></i></div>'; box.insertBefore(el, box.firstChild);
		var view = $('.dial-view', el), strip = $('.dial-strip', el), out = '', W = 0; strip.style.width = (end - day0 + 1) * P + 'px'; view.setAttribute('aria-valuemin', 0); view.setAttribute('aria-valuemax', ev.length - 1);
		for (var t = day0; t <= end; t++) { var dd = new Date(t * 864e5); if (dd.getUTCDate() === 1 || t === day0) out += '<b class="dial-month" style="left:' + (t - day0) * P + 'px">' + (t === day0 && dd.getUTCDate() > 21 ? '' : fmt(t, { month: 'long' })) + '</b>'; if (dd.getUTCDate() === 1) out += '<i class="dial-first" style="left:' + (t - day0) * P + 'px"></i>'; }
		ev.forEach(function (x, i) { out += '<button type="button" tabindex="-1" class="dial-pin" data-i="' + i + '" style="left:' + (x.t - day0) * P + 'px" aria-label="' + fmt(x.t, { day: 'numeric', month: 'long' }) + '"><span>' + fmt(x.t, { day: 'numeric' }) + '</span></button>'; }); strip.innerHTML = out;
		function pos(x) { return (x.t - day0) * P; }
		function draw() {
			strip.style.transform = 'translateX(' + (W / 2 - at).toFixed(1) + 'px)'; var near = ev.reduce(function (a, b) { return Math.abs(pos(b) - at) < Math.abs(pos(a) - at) ? b : a; });
			if (near !== on) { on = near; ev.forEach(function (x, i) { x.li.classList.toggle('is-near', x === near); strip.querySelectorAll('.dial-pin')[i].classList.toggle('is-on', x === near); }); $('b', el).textContent = fmt(near.t, { weekday: 'long', day: 'numeric', month: 'long' }); $('.dial-read span', el).textContent = near.name; view.setAttribute('aria-valuenow', ev.indexOf(near)); view.setAttribute('aria-valuetext', fmt(near.t, { day: 'numeric', month: 'long' }) + ', ' + near.name); }
		}
		function frame(t) { raf = 0; var dt = Math.min(.03, last ? (t - last) / 1000 : .016); last = t; if (goal !== null) { v += ((goal - at) * 120 - v * 20) * dt; at += v * dt; } draw(); if (goal !== null && (Math.abs(goal - at) > .3 || Math.abs(v) > 4)) raf = requestAnimationFrame(frame); else last = 0; }
		function go(x) { goal = pos(x); if (calm) { at = goal; draw(); return; } if (!raf) { last = 0; raf = requestAnimationFrame(frame); } }
		function nearest(p) { return ev.reduce(function (a, b) { return Math.abs(pos(b) - p) < Math.abs(pos(a) - p) ? b : a; }); }
		view.addEventListener('pointerdown', function (e) { if (e.button) return; held = { x: e.clientX, at: at, l: e.clientX, v: 0, t: e.timeStamp, pin: e.target.closest('.dial-pin'), moved: false }; view.setPointerCapture(e.pointerId); goal = null; });
		view.addEventListener('pointermove', function (e) { if (!held) return; var dx = e.clientX - held.x; if (Math.abs(dx) > 4) held.moved = true; held.v = (e.clientX - held.l) / Math.max(1, e.timeStamp - held.t) * 1000; held.l = e.clientX; held.t = e.timeStamp; at = clamp(held.at - dx, 0, (end - day0) * P); draw(); });
		['pointerup', 'pointercancel'].forEach(function (q) { view.addEventListener(q, function () { if (!held) return; var h = held; held = null; v = -h.v; go(!h.moved && h.pin ? ev[+h.pin.dataset.i] : nearest(at - h.v * .22)); }); });
		view.addEventListener('keydown', function (e) { var k = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (k) { e.preventDefault(); go(ev[clamp(ev.indexOf(on) + k, 0, ev.length - 1)]); } });
		ev.forEach(function (x) { x.li.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse' && !held) go(x); }); });
		function size() { W = view.clientWidth; draw(); } at = pos(ev[0]) - (calm ? 0 : 240); size(); addEventListener('resize', size); at = Math.max(0, at); go(ev[0]);
	});

	/* Booking: the ticket fills itself in as the form is completed */
	each('[data-preview]', function (box) {
		var f = box.nextElementSibling; if (!f || !f.elements) return; box.className = 'mini'; box.setAttribute('aria-hidden', 'true'); box.innerHTML = '<div><span class="mini-when"></span><b class="mini-title"></b><span class="mini-name"></span></div><div><b class="mini-n"></b><span class="mini-type"></span></div>';
		$('.mini-title', box).textContent = box.dataset.title; $('.mini-when', box).textContent = box.dataset.when; var was = '';
		function fill() { var o = $('input[name=offer]:checked', f), q = f.elements.qty, nm = f.elements.name; $('.mini-name', box).textContent = nm.value.trim() || T('Your name'); box.classList.toggle('has-name', !!nm.value.trim()); $('.mini-type', box).textContent = o ? $('b', o.closest('label')).textContent : ''; var s = q.value + '|' + (o && o.value); $('.mini-n', box).textContent = q.value; if (was && was !== s && !calm) { box.classList.remove('is-stamp'); void box.offsetWidth; box.classList.add('is-stamp'); } was = s; }
		f.addEventListener('input', fill); f.addEventListener('change', fill); fill();
	});

	/* A line that lights up word by word as it is read down the page */
	each('[data-read]', function (p) {
		if (calm) return; var ws = p.textContent.trim().split(/\s+/); p.textContent = ''; ws = ws.map(function (w, i) { var s = d.createElement('span'); s.textContent = w; if (i) p.appendChild(d.createTextNode(' ')); p.appendChild(s); return s; });
		function go() { var r = p.getBoundingClientRect(), k = clamp((innerHeight * .92 - r.top) / (innerHeight * (p.dataset.read === 'soon' ? .22 : .5) + r.height * .5), 0, 1), n = k * (ws.length + 6); ws.forEach(function (w, i) { w.style.opacity = clamp(.2 + (n - i) / 5, .2, 1).toFixed(2); }); } addEventListener('scroll', go, { passive: true }); go();
	});

	/* A book whose cover lifts */
	each('[data-opens]', function (box) {
		var lid = $('.lid', box), b = d.createElement('button'); b.type = 'button'; b.className = 'lid-btn'; b.setAttribute('aria-pressed', 'false'); b.setAttribute('aria-label', T('Open the cover')); lid.appendChild(b); box.classList.add('can-open');
		b.addEventListener('click', function () { var on = box.classList.toggle('is-open'); b.setAttribute('aria-pressed', on); });
	});

	/* Look closely at a product */
	each('[data-lens]', function (box) { var im = $('img', box); if (!im) return; box.addEventListener('pointermove', function (e) { if (e.pointerType !== 'mouse') return; var r = box.getBoundingClientRect(); im.style.transformOrigin = ((e.clientX - r.left) / r.width * 100).toFixed(1) + '% ' + ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%'; box.classList.add('is-close'); }); box.addEventListener('pointerleave', function () { box.classList.remove('is-close'); }); });

	/* Plus and minus beside every quantity, and a basket that adds up as you go */
	each('.buy input[type=number], .basket input[type=number]', function (n) {
		var lab = n.closest('label'); if (lab && !lab.htmlFor) { n.id = n.id || 'n-' + n.name.replace(/\W+/g, ''); lab.htmlFor = n.id; } var w = d.createElement('span'); w.className = 'stepper'; n.parentNode.insertBefore(w, n); [['−', -1, T('One fewer')], ['+', 1, T('One more')]].forEach(function (q, i) { var b = d.createElement('button'); b.type = 'button'; b.textContent = q[0]; b.setAttribute('aria-label', q[2]); b.addEventListener('click', function (e) { e.preventDefault(); n.value = clamp((+n.value || 0) + q[1], +n.min || 0, n.max === '' ? 999 : +n.max); n.dispatchEvent(new Event('input', { bubbles: true })); }); if (!i) { w.appendChild(b); w.appendChild(n); } else w.appendChild(b); });
	});
	/* The number beside the bag in the header */
	function badge(n) { var tool = $('.tool[href*="/basket/"]'), b = tool && $('b', tool); if (!tool) return; if (!n) { if (b) b.remove(); return; } if (!b) { b = d.createElement('b'); tool.appendChild(b); } b.textContent = n; }
	/* The basket saves itself. Taking something out leaves a line with Undo */
	each('[data-cart]', function (box) {
		var form = $('.cart-form', box), art = $('.bag-art', box); if (!form) return;
		var ul = $('[data-basket]', box), li = $$('li', ul), tot = $('.total', box), head = $('.cart-count', box), next = $('[name=next]', form), save = $('.cart-save', form), timer = 0, turn = 0, note = d.createElement('p');
		note.className = 'cart-note'; note.setAttribute('role', 'alert'); note.hidden = true; ul.after(note); save.hidden = true; box.classList.add('is-live');
		function money(x) { return x ? T('UGX %s', x.toLocaleString('en-US')) : T('Free'); }
		function say(t) { note.textContent = t; note.hidden = !t; }
		function sum() {
			var all = 0, n = 0; li.forEach(function (l) { var gone = l.classList.contains('is-gone'), q = gone ? 0 : +l._q.value || 0; n += q; all += q * +l.dataset.price; $(':scope>b', l).textContent = money(q * +l.dataset.price); $('.stepper button', l).disabled = q < 2; $$('.stepper button', l)[1].disabled = q >= +l._q.max; });
			tot.textContent = n ? T('Total: %s', money(all)) : ''; head.textContent = n ? T(n === 1 ? '%s item in your basket' : '%s items in your basket', n) : T('Your basket is empty'); next.hidden = !n; badge(n);
			var t = $('.bag-things', art); t.textContent = ''; li.filter(function (l) { return !l.classList.contains('is-gone'); }).slice(-4).forEach(function (l) { var m = $('.cart-pic img', l), s = d.createElement('span'); if (m) { m = m.cloneNode(); m.removeAttribute('loading'); s.appendChild(m); } t.appendChild(s); });
		}
		function gulp() { art.classList.remove('is-full'); void art.offsetWidth; art.classList.add('is-full'); }
		function post(to, data, then) {
			var my = ++turn; fetch(to, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.text(); }).then(function (t) {
				var p = new DOMParser().parseFromString(t, 'text/html'), bad = $('.msg--error', p); if (!$('[data-cart]', p) || bad) throw bad ? bad.textContent : 0; if (my === turn) then(p);
			}).catch(function (x) { save.hidden = false; say(typeof x === 'string' ? x : T('Your change could not be saved. Check your connection, then press Update basket.')); });
		}
		function keep() { post(form.action, new FormData(form), function (p) { var less = false; li.forEach(function (l) { if (l.classList.contains('is-gone')) return; var now = $('[data-id="' + l.dataset.id + '"] input[type=number]', p), q = now ? +now.value : 0; if (now) l._q.max = now.max; if (q < +l._q.value) { less = true; if (q) l._q.value = q; else drop(l, true); } }); save.hidden = true; say(less ? T('That is all we have.') : ''); sum(); }); }
		function drop(l, sold) {
			var name = $('.cart-what a', l).textContent, old = $('.msg--ok', box); if (old) old.remove(); l.classList.add('is-gone'); l._q.disabled = true; var p = d.createElement('p'); p.className = 'cart-gone'; p.textContent = T(sold ? '%s has just sold out.' : '%s is out of your basket.', name); l._p = p; l.appendChild(p);
			if (!sold) { var b = d.createElement('button'); b.type = 'button'; b.className = 'plain'; b.textContent = T('Undo'); p.appendChild(b); b.addEventListener('click', function () { back(l); }); b.focus(); }
		}
		function back(l) {
			var f = new FormData(); f.append('csrf', form.elements.csrf.value); f.append('offer', l.dataset.id); f.append('qty', l._q.value); clearTimeout(timer);
			post(box.dataset.add, f, function (p) { var now = $('[data-id="' + l.dataset.id + '"] input[type=number]', p); if (!now) { l._p.textContent = T('%s has just sold out.', $('.cart-what a', l).textContent); return; } l._q.disabled = false; l._q.value = now.value; l._p.remove(); l.classList.remove('is-gone'); sum(); gulp(); $('.plain', l).focus(); });
		}
		li.forEach(function (l) {
			l._q = $('input[type=number]', l); l._q.min = 1;
			l._q.addEventListener('input', function () { if (l._q.value === '') return; l._q.value = clamp(Math.round(+l._q.value) || 1, 1, +l._q.max); sum(); gulp(); clearTimeout(timer); timer = setTimeout(keep, 450); }); l._q.addEventListener('blur', function () { if (l._q.value === '') { l._q.value = 1; sum(); keep(); } });
			l._q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); l._q.blur(); } });
			$('button.plain', l).addEventListener('click', function (e) { e.preventDefault(); clearTimeout(timer); var data = new FormData(form); data.set('qty[' + l.dataset.id + ']', 0); drop(l); sum(); post(form.action, data, function () { save.hidden = true; say(''); }); });
		});
		addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); }); sum();
	});


	/* Partners: pressing a block writes it into the letter */
	/* Ways to work with us: one tile glides to the way pointed at; choosing it starts the letter below */
	each('[data-wayf]', function (box) {
		var ul = $('ul', box), as = $$('[data-way]', ul), sel = $('#p-int'), form = $('#partner'), tile = d.createElement('li'), at = null, picked = null; tile.className = 'wayf-tile'; tile.setAttribute('role', 'presentation'); tile.style.border = '0'; ul.appendChild(tile);
		function lay() { var l = at.parentNode; tile.style.width = l.offsetWidth + 'px'; tile.style.height = l.offsetHeight + 'px'; tile.style.transform = 'translate(' + l.offsetLeft + 'px,' + l.offsetTop + 'px)'; }
		function to(a) { if (a === at) return; at = a; as.forEach(function (x) { x.classList.toggle('is-on', x === a); }); lay(); }
		as.forEach(function (a) {
			a.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') to(a); }); a.addEventListener('focus', function () { to(a); });
			if (sel) a.addEventListener('click', function (e) { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); picked = a; to(a); sel.value = a.dataset.way; sel.dispatchEvent(new Event('change', { bubbles: true })); form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); var f = $('#p-name', form); if (f) f.focus({ preventScroll: true }); });
		});
		ul.addEventListener('pointerleave', function () { if (picked) to(picked); });
		if (sel) sel.addEventListener('change', function () { var a = as.filter(function (x) { return x.dataset.way === sel.value; })[0]; if (a) { picked = a; to(a); } });
		if (sel && /interest=/.test(location.search)) picked = as.filter(function (a) { return a.dataset.way === sel.value; })[0] || null;
		to(picked || as[0]); void tile.offsetWidth; tile.classList.add('is-set'); addEventListener('resize', lay); if (d.fonts) d.fonts.ready.then(lay);
		if (!calm) { box.classList.add('is-wait'); onSeen(ul, function (s) { if (s && box.classList.contains('is-wait')) { box.classList.remove('is-wait'); box.classList.add('is-in'); } }, .2); }
	});

	/* Start a conversation: an ordinary form; each answer lights part of the sun */
	each('[data-talk]', function (box) {
		var said = $('.msg', box), ok = said && said.classList.contains('msg--ok'), form = $('.talk-form', box), asks = $$('.ask', form), send = $('[data-send]', form), sel = $('#p-int', form), word = $('.talk-sun text', box), KEY = 'nilotes-letter', going = false, topic = 'known' in sel.closest('.ask').dataset;
		var must = asks.filter(function (a) { return a.dataset.ask !== 'org'; }), msg = $('#p-msg', form);
		function field(a) { return $('input,select,textarea', a); }
		/* If the server could not take the message, put back what was written */
		try { var kept = sessionStorage.getItem(KEY); sessionStorage.removeItem(KEY); if (kept && said && !ok) { kept = JSON.parse(kept); asks.forEach(function (a) { var f = field(a); if (kept[f.name]) f.value = kept[f.name]; }); topic = true; } } catch (x) {}
		var row = d.createElement('div'); row.className = 'choose'; row.setAttribute('role', 'group'); row.setAttribute('aria-label', $('label[for=p-int]', form).textContent); sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true');
		$$('option', sel).forEach(function (o) { var b = d.createElement('button'); b.type = 'button'; b.textContent = o.textContent; b.addEventListener('click', function () { sel.value = o.value; sel.dispatchEvent(new Event('change', { bubbles: true })); }); row.appendChild(b); }); sel.after(row);
		asks.forEach(function (a) { var p = d.createElement('p'); p.className = 'ask-no'; p.id = field(a).id + '-no'; p.setAttribute('role', 'alert'); p.hidden = true; a.appendChild(p); a._no = p; });
		var rays = $$('.talk-sun .ray', box).filter(function (r) { r._a = +r.dataset.a || 360; return r._a > 175; }).sort(function (a, b) { return a._a - b._a; });
		function wrong(a) {
			var f = field(a), v = f.value.trim(); if (f === sel) return topic ? '' : T('Choose the one that fits best, or “Something else”.');
			if (f.required && !v) return { name: T('Please tell us your name.'), message: T('Write a line or two so that we know how to help.'), email: T('We need an email address to reply to.') }[f.name];
			if (f.name === 'email' && (!f.checkValidity() || !/^\S+@\S+\.\S{2,}$/.test(v))) return T('That address does not look complete. Try something like name@example.com.'); return '';
		}
		function show(a) { var w = wrong(a), f = field(a); if (a._no.textContent !== w) a._no.textContent = w; a._no.hidden = !w; if (w) { f.setAttribute('aria-invalid', 'true'); f.setAttribute('aria-errormessage', a._no.id); } else { f.removeAttribute('aria-invalid'); f.removeAttribute('aria-errormessage'); } }
		function draw() {
			var n = 0; asks.forEach(function (a) { var done = a.dataset.ask === 'org' ? !!field(a).value.trim() : !wrong(a); a.classList.toggle('is-done', done); if (done && a.dataset.ask !== 'org') n++; if (!a._no.hidden) show(a); });
			if (ok) n = must.length; var lit = Math.round(n / must.length * rays.length); rays.forEach(function (r, i) { r.classList.toggle('is-lit', i < lit); }); box.classList.toggle('is-ready', n === must.length); word.textContent = ok ? T('Sent') : n === must.length ? T('Ready') : T('%s of %s', n, must.length);
			$$('button', row).forEach(function (b) { b.setAttribute('aria-pressed', topic && b.textContent === sel.value); });
			msg.style.height = 'auto'; msg.style.height = Math.min(420, msg.scrollHeight + 2) + 'px'; msg.style.overflowY = msg.scrollHeight > 420 ? 'auto' : 'hidden';
		}
		form.addEventListener('input', draw); form.addEventListener('change', function (e) { if (e.target === sel) topic = true; draw(); });
		asks.forEach(function (a) { var f = field(a); if (f !== sel) f.addEventListener('blur', function () { if (f.value.trim() && f.name === 'email') show(a); }); });
		form.noValidate = true;
		form.addEventListener('submit', function (e) {
			if (going) { e.preventDefault(); return; } var bad = asks.filter(function (a) { show(a); return wrong(a); })[0];
			if (bad) { e.preventDefault(); (field(bad) === sel ? $('button', row) : field(bad)).focus(); return; }
			going = true; send.dataset.was = send.textContent; send.textContent = T('Sending'); try { var keep = {}; asks.forEach(function (a) { keep[field(a).name] = field(a).value; }); sessionStorage.setItem(KEY, JSON.stringify(keep)); } catch (x) {}
		});
		addEventListener('pageshow', function (e) { if (e.persisted) { going = false; send.textContent = send.dataset.was || T('Send message'); draw(); } }); addEventListener('resize', draw);
		if (ok) { box.classList.add('is-sent'); var again = d.createElement('button'); again.type = 'button'; again.className = 'btn'; again.textContent = T('Write another message'); said.after(again); again.addEventListener('click', function () { ok = false; box.classList.remove('is-sent'); said.remove(); again.remove(); draw(); $('#p-name', form).focus(); }); }
		box.classList.add('is-live'); draw(); if (d.fonts) d.fonts.ready.then(draw);
	});


	/* Search as you type */
	each('[data-live]', function (f) {
		var q = $('input[type=search]', f), out = $('[data-results]'), timer = 0, ask = 0; if (!window.fetch || !out) return;
		q.addEventListener('input', function () { clearTimeout(timer); var w = q.value.trim(), me = ++ask; timer = setTimeout(function () { if (w.length < 2) { out.textContent = ''; return; } fetch(location.pathname + '?q=' + encodeURIComponent(w), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { if (me !== ask) return; var got = $('[data-results]', new DOMParser().parseFromString(t, 'text/html')); if (got) { out.innerHTML = got.innerHTML; history.replaceState(null, '', location.pathname + '?q=' + encodeURIComponent(w)); } }).catch(function () {}); }, 180); });
	});

	/* Lost: the needle looks for the pointer, and rests on the way home */
	each('[data-compass]', function (box) {
		var c = $('.compass', box), n = $('.needle', c), a = -200, v = 0, to = 90, raf = 0, last = 0; function face(x, y) { var r = c.getBoundingClientRect(), g = Math.atan2(y - r.top - r.height / 2, x - r.left - r.width / 2) * 180 / Math.PI + 90; to = a + ((g - a) % 360 + 540) % 360 - 180; if (calm) { a = to; n.setAttribute('transform', 'rotate(' + a + ')'); } else if (!raf) { last = 0; raf = requestAnimationFrame(frame); } }
		function frame(t) { raf = 0; var dt = Math.min(.03, last ? (t - last) / 1000 : .016); last = t; v += ((to - a) * 42 - v * 5) * dt; a += v * dt; n.setAttribute('transform', 'rotate(' + a.toFixed(2) + ')'); if (Math.abs(to - a) > .1 || Math.abs(v) > .5) raf = requestAnimationFrame(frame); }
		function home() { var r = $('.btn', box).getBoundingClientRect(); face(r.left + r.width / 2, r.top + r.height / 2); } home(); d.addEventListener('pointermove', function (e) { face(e.clientX, e.clientY); }); d.documentElement.addEventListener('pointerleave', home);
	});

	/* The festival crowd. Every dot is a person: five groups that can be called to the stage, walked through, or brought together */
	each('[data-crowd]', function (box) {
		var ground = $('.crowd-ground', box), cv = $('canvas', ground), ctx = cv.getContext('2d'), parts = $$('[data-part]', box), tones = [hue('orange'), '#FFF6EA', hue('leaf'), '#E8621A', '#E9C08F'], small = matchMedia('(max-width:899px)').matches, EACH = small ? 95 : 165, ALL = EACH * 5, folk = [], W = 0, H = 0, R = 4, mode = '', px = null, py = 0, raf = 0, last = 0, seen = false, met = false, waves = [], i;
		/* Each sign is drawn once, solid, in a box of 100, then people are stood on it in rows */
		function round(c, x, y, w, h, r) { c.moveTo(x + r, y); c.arcTo(x + w, y, x + w, y + h, r); c.arcTo(x + w, y + h, x, y + h, r); c.arcTo(x, y + h, x, y, r); c.arcTo(x, y, x + w, y, r); c.closePath(); }
		var draw = {
			music: function (c) { c.beginPath(); c.ellipse(24, 80, 17, 13, -.35, 0, 7); c.fill(); c.beginPath(); c.ellipse(74, 71, 17, 13, -.35, 0, 7); c.fill(); c.fillRect(31, 16, 10, 64); c.fillRect(81, 7, 10, 64); c.beginPath(); c.moveTo(31, 16); c.lineTo(91, 5); c.lineTo(91, 25); c.lineTo(31, 36); c.fill(); },
			fashion: function (c) { c.beginPath(); c.moveTo(36, 5); c.quadraticCurveTo(50, 24, 64, 5); c.lineTo(76, 9); c.lineTo(94, 34); c.lineTo(80, 43); c.lineTo(68, 31); c.quadraticCurveTo(67, 44, 62, 53); c.quadraticCurveTo(72, 76, 88, 94); c.quadraticCurveTo(50, 103, 12, 94); c.quadraticCurveTo(28, 76, 38, 53); c.quadraticCurveTo(33, 44, 32, 31); c.lineTo(20, 43); c.lineTo(6, 34); c.lineTo(24, 9); c.closePath(); c.fill(); },
			food: function (c) { c.beginPath(); c.moveTo(4, 50); c.lineTo(96, 50); c.bezierCurveTo(95, 74, 78, 88, 66, 90); c.lineTo(66, 97); c.lineTo(34, 97); c.lineTo(34, 90); c.bezierCurveTo(22, 88, 5, 74, 4, 50); c.fill(); c.lineWidth = 8; c.lineCap = 'round'; [28, 50, 72].forEach(function (x) { c.beginPath(); c.moveTo(x, 38); c.bezierCurveTo(x - 11, 28, x + 11, 18, x, 6); c.stroke(); }); },
			film: function (c) { c.beginPath(); round(c, 4, 44, 64, 48, 7); c.fill(); c.beginPath(); c.moveTo(73, 60); c.lineTo(97, 45); c.lineTo(97, 91); c.lineTo(73, 76); c.fill(); [[21, 23, 17], [54, 21, 19]].forEach(function (q) { c.beginPath(); c.arc(q[0], q[1], q[2], 0, 7); c.arc(q[0], q[1], 6, 0, 7, true); c.fill('evenodd'); }); },
			memory: function (c) { [[50, 26, 25], [27, 40, 20], [73, 40, 20], [50, 47, 20]].forEach(function (q) { c.beginPath(); c.arc(q[0], q[1], q[2], 0, 7); c.fill(); }); c.beginPath(); c.moveTo(44, 56); c.lineTo(56, 56); c.quadraticCurveTo(56, 82, 74, 97); c.lineTo(26, 97); c.quadraticCurveTo(44, 82, 44, 56); c.fill(); }
		}, stand = {};
		/* Your sun: people two abreast along eighteen rays, and in a sunflower spiral at the centre */
		function sunrise(n) {
			var g = 2.62 * Math.sqrt(825 / n), out = [], along = Math.max(3, Math.round(14.5 / g)), k, i, a = Math.PI / 180; function at(r, t) { return [r * Math.cos(t), r * Math.sin(t)]; }
			for (k = 0; k < 18; k++) { var mid = (k * 20 + 10) * a, up = k % 2; [-1, 1].forEach(function (z) { var foot = at(up ? 34 : 48, mid + z * (up ? 8.2 : 7.2) * a), tip = at(up ? 48 : 34, mid + z * g * (up ? 1.28 : 1.75) * a), l = Math.hypot(tip[0] - foot[0], tip[1] - foot[1]), nx = -(tip[1] - foot[1]) / l * g * .5, ny = (tip[0] - foot[0]) / l * g * .5; for (i = 0; i < along; i++) [-1, 1].forEach(function (y) { var q = i / (along - 1); out.push([foot[0] + (tip[0] - foot[0]) * q + nx * y, foot[1] + (tip[1] - foot[1]) * q + ny * y]); }); }); }
			var m = n - out.length; for (i = 0; i < m; i++) out.push(at(28 * Math.sqrt((i + .5) / m), i * 2.39996)); out.gap = Math.min(g, 28 * 1.72 / Math.sqrt(m)); return out;
		}
		function rows(name, n) {
			var key = name + n; if (stand[key]) return stand[key]; if (name === 'sun') return stand[key] = sunrise(n); var Q = 300, o = d.createElement('canvas'); o.width = o.height = Q; var c = o.getContext('2d', { willReadFrequently: true }); c.scale(Q / 100, Q / 100); c.fillStyle = c.strokeStyle = '#000'; draw[name](c); var a = c.getImageData(0, 0, Q, Q).data;
			function at(g) { var out = [], odd = 0; for (var y = g / 2; y < 100; y += g * .87, odd ^= 1) for (var x = g / 2 + odd * g / 2; x < 100; x += g) if (a[(Math.floor(y * Q / 100) * Q + Math.floor(x * Q / 100)) * 4 + 3] > 120) out.push([x - 50, y - 50]); return out; }
			var lo = .8, hi = 20; for (var k = 0; k < 18; k++) { var m = (lo + hi) / 2; if (at(m).length >= n) lo = m; else hi = m; } var p = at(lo); p.sort(function (a, b) { return a[0] * a[0] + a[1] * a[1] - b[0] * b[0] - b[1] * b[1]; }); p.length = Math.min(p.length, n); while (p.length < n) p.push(p[p.length % 7]); p.gap = lo; return stand[key] = p;
		}
		for (i = 0; i < ALL; i++) folk.push({ g: Math.floor(i / EACH), x: 0, y: 0, vx: 0, vy: 0, tx: 0, ty: 0, r: 4, tr: 4, wait: 0, hop: 0, vh: 0, mix: Math.random() });
		function place(now) {
			var k, p, s, one = draw[mode] || mode === 'sun' ? mode : '';
			if (one) { /* Everybody makes one sign. The nearest free place goes to whoever is already on that side */
				s = Math.min(H * .94, W * .9) / 100; var all0 = rows(one, ALL); p = all0.slice().sort(function (a, b) { return a[0] - b[0]; }); var line = folk.slice().sort(function (a, b) { return a.x + a.mix * 160 - b.x - b.mix * 160; });
				var r = all0.gap * s * .4; line.forEach(function (f, n) { f.tx = W / 2 + p[n][0] * s; f.ty = H / 2 + p[n][1] * s; f.tr = r; });
			} else { var cols = small ? 3 : 5, cw = small ? W / 3 : Math.min(W, 1360 - 112) / 5, lead = parts.length ? parts.map(function (b) { var q = b.getBoundingClientRect(), g = ground.getBoundingClientRect(); return q.left + q.width / 2 - g.left; }) : [];
				parts.forEach(function (b, g) { var top = g < 3, x = small ? (top ? (g + .5) * W / 3 : W * (g === 3 ? .31 : .69)) : lead[g], y = small ? (top ? H * .27 : H * .76) : H * .52; s = (small ? Math.min(cw * .82, H * .42) : Math.min(cw * .86, H * .66)) / 100; p = rows(b.dataset.part, EACH); for (k = 0; k < EACH; k++) { var f = folk[g * EACH + k]; f.tx = x + p[k][0] * s; f.ty = y + p[k][1] * s; f.tr = p.gap * s * .4; } }); }
			folk.forEach(function (f) { f.wait = now ? 0 : f.mix * .45; if (now) { f.x = f.tx; f.y = f.ty; f.vx = f.vy = 0; f.r = f.tr; } });
		}
		function paint() { ctx.clearRect(0, 0, W, H); for (var g = 0; g < 5; g++) { ctx.fillStyle = tones[g]; ctx.beginPath(); for (var k = 0; k < EACH; k++) { var f = folk[g * EACH + k], r = f.r * (1 + f.hop * .035), y = f.y - f.hop; ctx.moveTo(f.x + r, y); ctx.arc(f.x, y, Math.max(.5, r), 0, 6.3); } ctx.fill(); } }
		function frame(t) {
			raf = 0; var gone = Math.min(.3, last ? (t - last) / 1000 : .016), turns = Math.max(1, Math.ceil(gone / .034)), busy = false; last = t;
			/* A slow screen takes several steps at once, so the walk lasts as long everywhere */
			while (turns--) busy = step(gone / Math.max(1, Math.ceil(gone / .034)));
			paint(); if ((busy || waves.length) && seen) raf = requestAnimationFrame(frame); else last = 0;
		}
		function step(dt) {
			var busy = false, reach = small ? 46 : 78;
			waves = waves.filter(function (w) { w.r += 620 * dt; return w.r < W + H; });
			folk.forEach(function (f) {
				if (f.wait > 0) { f.wait -= dt; busy = true; f.vx *= .9; f.vy *= .9; } else { f.vx += ((f.tx - f.x) * 34 - f.vx * (8.4 + f.mix * 2.5)) * dt; f.vy += ((f.ty - f.y) * 34 - f.vy * (8.4 + f.mix * 2.5)) * dt; f.r += (f.tr - f.r) * Math.min(1, dt * 5); }
				/* People step aside for whoever walks through */
				if (px !== null) { var dx = f.x - px, dy = f.y - py, far = Math.sqrt(dx * dx + dy * dy) || 1; if (far < reach) { var push = (1 - far / reach) * 5200 * dt; f.vx += dx / far * push; f.vy += dy / far * push; } }
				waves.forEach(function (w) { var a = Math.hypot(f.x - w.x, f.y - w.y); if (a < w.r && a > w.r - 620 * dt - 1) f.vh = 170 * Math.max(.25, 1 - a / (W * .7)); });
				f.hop += f.vh * dt; f.vh -= 720 * dt; if (f.hop <= 0) { f.hop = 0; if (f.vh < 0) f.vh = 0; } else busy = true;
				f.x += f.vx * dt; f.y += f.vy * dt; if (Math.abs(f.vx) + Math.abs(f.vy) > 1.5 || Math.abs(f.tx - f.x) + Math.abs(f.ty - f.y) > .6 && px === null) busy = true;
			});
			return busy;
		}
		function wake() { if (!raf && seen && !calm) { last = 0; raf = requestAnimationFrame(frame); } }
		function call(m) { mode = m; btns.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.part === m); }); all.setAttribute('aria-pressed', m === 'sun'); all.textContent = m === 'sun' ? T('Back to five groups') : T('Bring everyone together'); place(calm); if (calm) paint(); wake(); }
		function cheer(x, y) { if (calm) return; waves.push({ x: x, y: y, r: 0 }); wake(); }
		function size(now) { var r = ground.getBoundingClientRect(), k = Math.min(2, devicePixelRatio || 1); W = r.width; H = r.height; cv.width = W * k; cv.height = H * k; ctx.setTransform(k, 0, 0, k, 0, 0); place(now); paint(); }
		parts = parts.map(function (s, g) { var b = d.createElement('button'); b.type = 'button'; b.dataset.part = s.dataset.part; b.textContent = s.textContent; b.style.setProperty('--k', tones[g]); b.setAttribute('aria-pressed', 'false'); s.parentNode.replaceChild(b, s); return b; });
		var btns = parts, all = d.createElement('button'); all.type = 'button'; all.className = 'crowd-all'; $('.crowd-foot', box).appendChild(all);
		btns.forEach(function (b, g) { b.addEventListener('click', function () { call(mode === b.dataset.part ? '' : b.dataset.part); }); b.addEventListener('pointerenter', function (e) { if (e.pointerType !== 'mouse' || calm) return; for (var k = 0; k < EACH; k++) { var f = folk[g * EACH + k]; if (!f.hop) f.vh = 90 + f.mix * 130; } wake(); }); });
		all.addEventListener('click', function () { call(mode === 'sun' ? '' : 'sun'); if (mode === 'sun') setTimeout(function () { if (mode === 'sun') cheer(W / 2, H / 2); }, 1700); });
		cv.addEventListener('pointermove', function (e) { if (calm) return; var r = cv.getBoundingClientRect(); px = e.clientX - r.left; py = e.clientY - r.top; wake(); });
		['pointerleave', 'pointercancel'].forEach(function (n) { cv.addEventListener(n, function () { px = null; wake(); }); }); cv.addEventListener('pointerup', function (e) { if (e.pointerType !== 'mouse') px = null; });
		cv.addEventListener('click', function (e) { var r = cv.getBoundingClientRect(); cheer(e.clientX - r.left, e.clientY - r.top); });
		(d.fonts ? d.fonts.ready : Promise.resolve()).then(function () {
			call(''); size(true); var was = innerWidth; addEventListener('resize', function () { if (innerWidth !== was) { was = innerWidth; size(true); } });
			/* They arrive from all sides the first time the ground is seen */
			if (!calm) { folk.forEach(function (f) { var a = f.mix * 40, far = Math.max(W, H) * (.45 + ((f.mix * 7) % 1) * .3); f.x = W / 2 + Math.cos(a) * far; f.y = H / 2 + Math.sin(a) * far; }); paint(); }
			onSeen(ground, function (s) { seen = s; if (!s) { cancelAnimationFrame(raf); raf = 0; return; } if (!met) { met = true; folk.forEach(function (f) { f.wait = f.mix * .9; }); } wake(); }, .3);
		});
	});

	/* The shop floor: pick a size, then drag the thing into the bag or press the button. The basket itself stays on the server */
	each('[data-floor]', function (box) {
		var bag = $('[data-bag]', box), stalls = $$('.stall', box); if (!bag) return; box.classList.add('is-floor');
		var things = $('.bag-things', bag), say = $('.bag-say', bag), go = $('.btn', bag), count = +bag.dataset.n, held = null, skip = false, was = ['', ''];
		if (!count && matchMedia('(hover:none)').matches) $('span', say).textContent = T('Press Add to basket and it goes in here.');
		var form = $('[data-cats]', box);
		if (form) { form.classList.add('is-auto'); form.addEventListener('change', function () { var v = form.elements.category.value; stalls.forEach(function (s) { s.hidden = !!v && s.dataset.cat !== v; if (!s.hidden && !calm && s.animate) s.animate([{ opacity: 0, transform: 'translateY(26px)' }, { opacity: 1, transform: 'none' }], { duration: 380, easing: 'cubic-bezier(.2,.8,.3,1)' }); }); history.replaceState(null, '', location.pathname + (v ? '?category=' + encodeURIComponent(v) : '')); }); }
		function tell(b, t) { $('b', say).textContent = b; $('span', say).textContent = t; }
		/* Arc from where the thing is to the mouth of the bag */
		function fly(pic, from, done) {
			if (calm || !pic.animate) { done(); return; } var c = pic.cloneNode(true), r = from, m = $('.bag-art', bag).getBoundingClientRect(), dx = m.left + m.width / 2 - r.left - r.width / 2, dy = m.top + m.height * .2 - r.top - r.height / 2, k = Math.max(.12, 62 / r.width), lift = Math.min(170, Math.abs(dx) * .22 + 60);
			c.className = 'carry'; c.removeAttribute('loading'); c.style.width = r.width + 'px'; c.style.height = r.height + 'px'; d.body.appendChild(c); var steps = []; for (var i = 0; i <= 12; i++) { var t = i / 12; steps.push({ transform: 'translate(' + (r.left + dx * t).toFixed(1) + 'px,' + (r.top + dy * t * t - lift * 4 * t * (1 - t) * .7).toFixed(1) + 'px) rotate(' + (Math.sin(t * 3.1) * -14).toFixed(1) + 'deg) scale(' + (1 + (k - 1) * t).toFixed(3) + ')' }); }
			c.animate(steps, { duration: 620, easing: 'cubic-bezier(.4,.1,.7,1)' }).onfinish = function () { c.remove(); done(); };
		}
		function add(stall, from) {
			var f = $('form', stall), pic = $('.stall-pic>*', stall), btn = f && $('.btn', f); if (!f || f._busy) return; f._busy = true; btn.setAttribute('aria-disabled', 'true'); var flown = false, got = null;
			fly(pic, from || pic.getBoundingClientRect(), function () { flown = true; land(); });
			fetch(f.action, { method: 'POST', body: new FormData(f), credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.text(); }).then(function (t) {
				var p = new DOMParser().parseFromString(t, 'text/html'), list = $('[data-basket]', p), msg = $('.msg', p); if (!list && !msg) throw 0; var n = 0; if (list) $$('input[type=number]', list).forEach(function (q) { n += +q.value; });
				got = { n: n, total: ($('.total', p) || {}).textContent || '', bad: msg && msg.classList.contains('msg--error') ? msg.textContent : '' }; land();
			}).catch(function () { f.submit(); });
			function land() {
				if (!flown || !got) return; f._busy = false; btn.removeAttribute('aria-disabled'); if (got.bad) { tell(T('Sorry, that did not go in'), got.bad); return; }
				if (got.n <= count) { tell(T('That is all we have'), T('You already have every one we can send of this.')); return; }
				count = got.n; var s = d.createElement('span'), im = pic.cloneNode(true); im.removeAttribute('loading'); im.removeAttribute('style'); s.appendChild(im); things.appendChild(s); while (things.children.length > 4) things.firstElementChild.remove();
				tell(T(count === 1 ? '%s item in your basket' : '%s items in your basket', count), got.total); go.hidden = false; bag.classList.remove('is-full'); void bag.offsetWidth; bag.classList.add('is-full');
				badge(count);
			}
		}
		stalls.forEach(function (stall) {
			var a = $('.stall-pic', stall), pic = a.firstElementChild, f = $('form', stall), photo = stall.classList.contains('stall--photo');
			if (f) { f.addEventListener('submit', function (e) { e.preventDefault(); add(stall); }); f.addEventListener('change', function (e) { var p = e.target.dataset.price; if (p) $('.stall-price', f).textContent = p; }); }
			stall.addEventListener('pointermove', function (e) { if (calm || photo || e.pointerType !== 'mouse' || held) return; var r = a.getBoundingClientRect(); pic.style.setProperty('--rx', clamp((e.clientX - r.left) / r.width * 2 - 1, -1, 1).toFixed(2)); pic.style.setProperty('--ry', clamp((e.clientY - r.top) / r.height * 2 - 1, -1, 1).toFixed(2)); });
			stall.addEventListener('pointerleave', function () { pic.style.removeProperty('--rx'); pic.style.removeProperty('--ry'); });
			a.addEventListener('dragstart', function (e) { e.preventDefault(); });
			a.addEventListener('pointerdown', function (e) { skip = false; if (!f || e.pointerType !== 'mouse' || e.button || e.ctrlKey || e.metaKey) return; e.preventDefault(); held = { stall: stall, pic: pic, x: e.clientX, y: e.clientY, r: pic.getBoundingClientRect(), moved: false, l: e.clientX, a: 0 }; });
			a.addEventListener('click', function (e) { if (skip) { e.preventDefault(); skip = false; } });
		});
		function over(x, y) { var r = bag.getBoundingClientRect(); return y > r.top - 50 && y < r.bottom + 10; }
		addEventListener('pointermove', function (e) {
			if (!held) return; var h = held, dx = e.clientX - h.x, dy = e.clientY - h.y; if (!h.moved) { if (Math.hypot(dx, dy) < 7) return; h.moved = true; var c = h.c = h.pic.cloneNode(true); c.className = 'carry'; c.removeAttribute('loading'); c.style.width = h.r.width + 'px'; c.style.height = h.r.height + 'px'; d.body.appendChild(c); h.stall.classList.add('is-out'); d.documentElement.style.cursor = 'grabbing'; was = [$('b', say).textContent, $('span', say).textContent]; tell(T('Drop it in the bag'), $('h2', h.stall).textContent.trim()); }
			h.a += (clamp((e.clientX - h.l) * 1.6, -26, 26) - h.a) * .3; h.l = e.clientX; h.over = over(e.clientX, e.clientY); bag.classList.toggle('is-open', h.over); h.c.style.transformOrigin = (h.x - h.r.left) + 'px ' + (h.y - h.r.top) + 'px'; h.c.style.transform = 'translate(' + (h.r.left + dx) + 'px,' + (h.r.top + dy) + 'px) rotate(' + h.a.toFixed(1) + 'deg) scale(.62)';
		});
		function drop(e) {
			if (!held) return; var h = held; held = null; if (!h.moved) return; skip = true; setTimeout(function () { skip = false; }, 80); d.documentElement.style.cursor = ''; bag.classList.remove('is-open'); h.stall.classList.remove('is-out'); var r = h.c.getBoundingClientRect();
			if (e.type === 'pointerup' && h.over) { h.c.remove(); add(h.stall, r); return; }
			tell(was[0], was[1]);
			if (calm || !h.c.animate) { h.c.remove(); return; } h.c.animate([{ transform: h.c.style.transform }, { transform: 'translate(' + h.r.left + 'px,' + h.r.top + 'px)' }], { duration: 320, easing: 'cubic-bezier(.2,.9,.3,1)' }).onfinish = function () { h.c.remove(); };
		}
		addEventListener('pointerup', drop); addEventListener('pointercancel', drop); addEventListener('keydown', function (e) { if (e.key === 'Escape' && held && held.moved) drop(e); });
		/* Back from the basket page, the bag may be out of date */
		addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
	});

/* Photographs. The strip: the slice you point at, tap or reach with Tab opens */
	Array.prototype.forEach.call(document.querySelectorAll('[data-pstrip]'), function (u) {
		var li = Array.prototype.slice.call(u.children), wide = matchMedia('(min-width:800px)');
		function open(x) { li.forEach(function (l) { l.classList.toggle('is-open', l === x); }); }
		li.forEach(function (l) {
			l.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') open(l); }); l.addEventListener('focusin', function () { if (l.querySelector(':focus-visible')) open(l); });
			l.addEventListener('click', function (e) { if (wide.matches && !l.classList.contains('is-open')) { e.preventDefault(); open(l); } });
		});
	});
	/* One large photograph and small ones that trade places with it. This runs before the wall, so only the large one opens full screen */
	each('[data-swap]', function (box) {
		var li = $$('li', box), say = $('.swap-foot p', box), nav = $('.swap-foot div', box), n = li.length, sx = null, skip = false; if (n < 2) return; if (nav) nav.hidden = false;
		function front() { return li.filter(function (l) { return l.dataset.at === '0'; })[0]; }
		function swap(to) {
			var was = front(); if (to === was) return; var pair = [to, was], from = pair.map(function (l) { return l.getBoundingClientRect(); }), k = to.dataset.at; to.dataset.at = '0'; was.dataset.at = k; say.textContent = $('a', to).dataset.words;
			if (calm || !to.animate) return;
			pair.forEach(function (l, i) { var r = l.getBoundingClientRect(), f = from[i]; l.style.zIndex = i ? 1 : 2; l.style.transformOrigin = '0 0'; l.animate([{ transform: 'translate(' + (f.left - r.left) + 'px,' + (f.top - r.top) + 'px) scale(' + f.width / r.width + ',' + f.height / r.height + ')' }, { transform: 'none' }], { duration: 560, easing: 'cubic-bezier(.3,.9,.25,1)' }).onfinish = function () { l.style.zIndex = ''; }; });
			say.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 400, delay: 120, fill: 'backwards' });
		}
		function step(d) { swap(li[(li.indexOf(front()) + d + n) % n]); }
		box.addEventListener('click', function (e) { var b = e.target.closest('[data-step]'), l = e.target.closest('li'); if (b) { step(+b.dataset.step); return; } if (!l || e.ctrlKey || e.metaKey || e.shiftKey) return; if (skip || l.dataset.at !== '0') { e.preventDefault(); e.stopImmediatePropagation(); if (!skip) swap(l); skip = false; } });
		box.addEventListener('keydown', function (e) { var d = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (d) { e.preventDefault(); step(d); } });
		box.addEventListener('dragstart', function (e) { e.preventDefault(); });
		box.addEventListener('pointerdown', function (e) { var l = e.target.closest('li'); skip = false; sx = l && l.dataset.at === '0' && e.isPrimary ? e.clientX : null; }); addEventListener('pointerup', function (e) { if (sx === null) return; var m = e.clientX - sx; sx = null; if (Math.abs(m) > 45) { skip = true; step(m < 0 ? 1 : -1); setTimeout(function () { skip = false; }, 60); } }); addEventListener('pointercancel', function () { sx = null; });
	});
	/* The wall: albums, and one photograph at a time full screen, by button, arrow key or swipe */
	Array.prototype.forEach.call(document.querySelectorAll('[data-wall]'), function (wall) {
		var d = document, li = Array.prototype.slice.call(wall.querySelectorAll('li')), pick = wall.querySelector('.pwall-pick'), dlg = null, img, words, count, at = 0, set = [];
		if (pick) { pick.hidden = false; pick.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; Array.prototype.forEach.call(pick.children, function (o) { o.setAttribute('aria-pressed', o === b); }); li.forEach(function (l) { l.hidden = !!b.dataset.album && l.dataset.album !== b.dataset.album; }); }); }
		function sign(b, p, label) { b.type = 'button'; b.setAttribute('aria-label', label); b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + p + '"/></svg>'; return b; }
		function make() {
			dlg = d.createElement('dialog'); dlg.className = 'pview'; dlg.setAttribute('aria-label', T('Photographs')); var top = d.createElement('div'), stage = d.createElement('div'), foot = d.createElement('div'); top.className = 'pview-top'; stage.className = 'pview-stage'; foot.className = 'pview-foot';
			count = d.createElement('p'); words = d.createElement('p'); words.setAttribute('aria-live', 'polite'); img = d.createElement('img'); img.draggable = false;
			var x = sign(d.createElement('button'), 'M5 5l14 14M19 5L5 19', T('Close')), a = sign(d.createElement('button'), 'M15 5l-7 7 7 7', T('Previous photograph')), b = sign(d.createElement('button'), 'M9 5l7 7-7 7', T('Next photograph'));
			top.appendChild(count); top.appendChild(x); stage.appendChild(img); foot.appendChild(a); foot.appendChild(words); foot.appendChild(b); dlg.appendChild(top); dlg.appendChild(stage); dlg.appendChild(foot); d.body.appendChild(dlg);
			x.addEventListener('click', function () { dlg.close(); }); a.addEventListener('click', function () { show(at - 1); }); b.addEventListener('click', function () { show(at + 1); }); stage.addEventListener('click', function (e) { if (e.target === stage) dlg.close(); });
			d.addEventListener('keydown', function (e) { if (!dlg.open) return; if (e.key === 'ArrowLeft') show(at - 1); if (e.key === 'ArrowRight') show(at + 1); });
			var sx = null; stage.addEventListener('pointerdown', function (e) { sx = e.isPrimary ? e.clientX : null; }); stage.addEventListener('pointerup', function (e) { if (sx === null) return; var m = e.clientX - sx; sx = null; if (Math.abs(m) > 45) show(at + (m < 0 ? 1 : -1)); }); stage.addEventListener('pointercancel', function () { sx = null; });
			dlg.addEventListener('close', function () { d.documentElement.style.overflow = ''; var l = set[at]; if (l) l.focus(); if (location.hash.indexOf('#photo-') === 0) history.replaceState(null, '', location.pathname + location.search); });
		}
		function show(i) { at = (i + set.length) % set.length; var l = set[at]; img.src = l.dataset.full; img.alt = l.querySelector('img').alt; words.textContent = l.dataset.words; count.textContent = (at + 1) + ' of ' + set.length; [1, -1].forEach(function (n) { new Image().src = set[(at + n + set.length) % set.length].dataset.full; }); }
		function open(link) { if (!dlg) make(); set = li.filter(function (l) { return !l.hidden; }).map(function (l) { return l.querySelector('a'); }); show(set.indexOf(link)); dlg.showModal(); d.documentElement.style.overflow = 'hidden'; }
		wall.addEventListener('click', function (e) { var l = e.target.closest('li a'); if (!l || e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement) return; e.preventDefault(); open(l); });
		function from() { var l = /^#photo-\d+$/.test(location.hash) && wall.querySelector(location.hash); if (l && window.HTMLDialogElement) open(l); } from(); addEventListener('hashchange', from);
	});

/* Who we are: the heading and the sun come up together, once */
	(function () { var t = document.querySelector('.who-text'); if (!t) return; if (!window.IntersectionObserver) { t.classList.add('is-up'); return; } var o = new IntersectionObserver(function (l) { if (l[0].isIntersecting) { t.classList.add('is-up'); o.disconnect(); } }, { threshold: matchMedia('(min-width:900px)').matches ? .3 : .12 }); o.observe(t); })();
	/* The rays light one after another; when all are lit the sun turns and the next photograph rises. Stops when pointed at, paused or out of sight */
	Array.prototype.forEach.call(document.querySelectorAll('[data-dawn]'), function (box) {
		var d = document, pic = Array.prototype.slice.call(box.querySelectorAll('.dawn-disc>div')), ring = box.querySelector('.rays'), rays = Array.prototype.slice.call(box.querySelectorAll('.ray')), next = box.querySelector('.dawn-next'), stop = box.querySelector('.dawn-stop'), n = pic.length, at = 0, turn = 0, t = 0, prev = 0, seen = false, held = false, off = false, lit = -1, STEP = 7000, still = matchMedia('(prefers-reduced-motion:reduce)').matches, order = [];
		if (n < 2) return; next.hidden = false;
		function top() { order = rays.map(function (r) { return { r: r, a: ((+r.dataset.a + turn) % 360 + 360) % 360 }; }).filter(function (x) { return x.a > 178 || x.a < 2; }).sort(function (x, y) { return (x.a < 2 ? x.a + 360 : x.a) - (y.a < 2 ? y.a + 360 : y.a); }).map(function (x) { return x.r; }); }
		function light(k) { if (k === lit) return; lit = k; rays.forEach(function (r) { r.classList.remove('is-lit'); }); order.slice(0, k).forEach(function (r) { r.classList.add('is-lit'); }); }
		function go() { pic[at].classList.remove('is-on', 'is-next'); at = (at + 1) % n; pic[at].classList.add('is-on', 'is-next'); t = 0; if (still) return; turn += 40; ring.style.transform = 'rotate(' + turn + 'deg)'; top(); lit = -1; light(0); }
		next.addEventListener('click', go); if (still) return;
		ring.style.transformOrigin = '0 0'; box.classList.add('is-live'); stop.hidden = false; top(); light(0);
		function face() { stop.setAttribute('aria-label', off ? T('Play the photographs') : T('Pause the photographs')); stop.querySelector('path').setAttribute('d', off ? 'M7 4l13 8-13 8z' : 'M6 4h4v16H6zM14 4h4v16h-4z'); }
		face(); stop.addEventListener('click', function () { off = !off; face(); hold(); });
		function hold() { box.classList.toggle('is-held', off || held); }
		next.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') { held = true; hold(); } }); next.addEventListener('pointerleave', function () { held = false; hold(); });
		function tick(now) { if (!seen) { prev = 0; return; } if (prev && !off && !held && !d.hidden) { t += Math.min(1200, now - prev); if (t > 1300) light(Math.min(order.length, 1 + Math.floor((t - 1300) / (STEP - 1300) * order.length))); if (t > STEP + 500) go(); } prev = now; requestAnimationFrame(tick); }
		new IntersectionObserver(function (l) { var s = l[0].isIntersecting; if (s && !seen) { seen = true; requestAnimationFrame(tick); } else seen = s; }, { threshold: .2 }).observe(box);
	});

/* MORE */
})();
