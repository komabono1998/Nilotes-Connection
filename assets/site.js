(function () {
	var d = document, $ = function (s, r) { return (r || d).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || d).querySelectorAll(s)); };
	var root = getComputedStyle(d.documentElement); function hue(n) { return root.getPropertyValue('--' + n).trim() || '#FF9528'; } // Brand colours, as set in the admin
	var said = {}; try { said = JSON.parse(d.getElementById('site-words').textContent); } catch (x) {} // Staff's own button words
	function T(s) { var a = arguments, i = 1; return (said[s] || s).replace(/%s/g, function () { return a[i++]; }); }
	d.documentElement.classList.add('js');

	/* Menu */
	var b = $('.menu-btn'), nav = $('#site-nav');
	function menu(open) { b.setAttribute('aria-expanded', open); nav.classList.toggle('is-open', open); d.body.classList.toggle('menu-open', open); b.textContent = open ? T('Close') : T('Menu'); }
	if (b) {
		b.addEventListener('click', function () { menu(b.getAttribute('aria-expanded') !== 'true'); });
		d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav.classList.contains('is-open')) { menu(false); b.focus(); } });
	}

	$$('.sub-btn').forEach(function (x) {
		x.addEventListener('click', function () { var li = x.parentNode, on = !li.classList.contains('is-open'); $$('.has-sub.is-open').forEach(function (o) { o.classList.remove('is-open'); $('.sub-btn', o).setAttribute('aria-expanded', false); }); li.classList.toggle('is-open', on); x.setAttribute('aria-expanded', on); });
	});
	d.addEventListener('click', function (e) { if (!e.target.closest('.has-sub')) shut(); });
	d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { var o = $('.has-sub.is-open .sub-btn'); shut(); if (o) o.focus(); } });
	function shut() { $$('.has-sub.is-open').forEach(function (o) { o.classList.remove('is-open'); $('.sub-btn', o).setAttribute('aria-expanded', false); }); }
	/* On a phone, a menu link to a place on this same page should close the menu */
	if (nav) nav.addEventListener('click', function (e) { if (e.target.closest('a[href*="#"]')) { menu(false); shut(); } });

	/* Book shelf buttons appear only when there is more to see */
	$$('[data-rail]').forEach(function (r) {
		var list = $('ul', r), box = d.createElement('div'); box.className = 'rail-btns';
		[[T('Previous books'), 'M15 5l-7 7 7 7', -1], [T('More books'), 'M9 5l7 7-7 7', 1]].forEach(function (x) { var b = d.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', x[0]); b.innerHTML = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' + x[1] + '"/></svg>'; b.addEventListener('click', function () { list.scrollBy({ left: x[2] * list.clientWidth * .8, behavior: 'smooth' }); }); box.appendChild(b); });
		r.appendChild(box);
		var upd = function () { var m = list.scrollWidth - list.clientWidth; box.hidden = m < 8; box.children[0].disabled = list.scrollLeft < 8; box.children[1].disabled = list.scrollLeft > m - 8; };
		list.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd); upd();
	});

	/* The logo's sun and the big homepage sun: rays reach towards the pointer, ripple once on arrival and on tap */
	var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (!calm) $$('svg[data-sun]').forEach(function (sun) {
		var rays = $$('.ray', sun), zone = sun.closest('.mark') || sun.closest('.hero') || sun.closest('.vmx-p') || sun, big = !sun.closest('.mark'), raf = 0, busy = false;
		var set = function (fn) { rays.forEach(function (r) { r.style.setProperty('--p', fn(+r.dataset.a).toFixed(3)); }); };
		var rest = function () { if (!busy) set(function () { return 0; }); };
		var ripple = function () {
			if (busy) return; busy = true; var t0 = performance.now();
			requestAnimationFrame(function step(t) { var k = (t - t0) / 950; set(function (a) { var x = ((a + 180) % 360) / 180, d = (k * 1.5 - .25) - x; return k > 1 ? 0 : Math.max(0, 1 - Math.abs(d) * 4.5); }); if (k <= 1) requestAnimationFrame(step); else busy = false; });
		};
		zone.addEventListener('pointermove', function (e) {
			if (busy || raf || e.pointerType === 'touch') return;
			raf = requestAnimationFrame(function () {
				raf = 0; var m = sun.getScreenCTM(); if (!m) return;
				var x = (e.clientX - m.e) / m.a, y = (e.clientY - m.f) / m.d, far = Math.hypot(x, y), near = big ? Math.max(0, 1 - Math.max(0, far - 520) / 260) * Math.min(1, far / 120) : 1, ang = (Math.atan2(y, x) * 180 / Math.PI + 360) % 360;
				set(function (a) { var d = Math.abs(a - ang); d = Math.min(d, 360 - d); return near * Math.max(0, 1 - d / 46); });
			});
		});
		zone.addEventListener('pointerleave', rest);
		sun.addEventListener('ripple', ripple);
		if (big) sun.addEventListener('click', function (e) { if (!e.target.closest('a')) ripple(); });
		else { zone.addEventListener('focus', function () { if (zone.matches(':focus-visible')) ripple(); }); zone.addEventListener('pointerdown', ripple); }
		if (!sun.closest('.foot, .vmx')) setTimeout(ripple, big ? 700 : 350);
	});
	/* Once the page moves, the logo tucks into the bar */
	var head = $('.site-head');
	if (head) { var tuck = function () { head.classList.toggle('is-scrolled', window.scrollY > 40); }; window.addEventListener('scroll', tuck, { passive: true }); tuck(); }

	/* Our Story headline: letters thicken and warm around the pointer, and past, present and future follow it */
	$$('[data-gen]').forEach(function (box) {
		if (calm) return;
		var h = $('h1', box), words = h.textContent.trim(), cols = $$('.gen-time li', box), letters = [], x = -.3, y = .5, tx = 0, ty = .5, at = -.3, raf = 0, last = 0, auto = 0, W = 1, rect, left = 0, wide = 1, span = 1;
		function build() {
			h.innerHTML = '<span class="sr"></span><span aria-hidden="true"></span>'; h.firstChild.textContent = words; var out = h.lastChild; letters = [];
			/* Find the line breaks at the heaviest weight, then hold them, so that no word jumps to another line */
			var ws = words.split(' ').map(function (t) { var s = d.createElement('span'); s.className = 'gen-w'; s.style.fontWeight = 900; s.textContent = t; out.appendChild(s); out.appendChild(d.createTextNode(' ')); return s; });
			var tops = ws.map(function (s) { return s.offsetTop; }), row = null, line = null; out.textContent = '';
			ws.forEach(function (s, i) {
				if (tops[i] !== line) { row = d.createElement('span'); row.className = 'gen-row'; out.appendChild(row); line = tops[i]; } else row.appendChild(d.createTextNode(' '));
				var t = s.textContent; s.textContent = ''; s.removeAttribute('style'); t.split('').forEach(function (c) { var l = d.createElement('span'); l.textContent = c; s.appendChild(l); letters.push({ el: l, v: -1 }); }); row.appendChild(s);
			});
			rect = box.getBoundingClientRect(); W = rect.width; var hr = h.getBoundingClientRect();
			letters.forEach(function (l) { var r = l.el.getBoundingClientRect(); l.x = (r.left + r.width / 2 - rect.left) / W; l.y = (r.top + r.height / 2 - hr.top) / hr.height; });
			left = (hr.left - rect.left) / W; wide = $('.gen-time', box).offsetWidth / W; span = Math.max.apply(null, letters.map(function (l) { return l.x; })) - left;
			cols.forEach(function (c) { var r = c.getBoundingClientRect(); c._l = (r.left - rect.left) / W; c._r = (r.right - rect.left) / W; });
			draw();
		}
		/* Below the headline, the page width maps onto the width of the words: past, present, future */
		function map(v) { return left + (v - left) / wide * span; }
		function draw() {
			letters.forEach(function (l) { var dx = (l.x - x) / .2, dy = (l.y - y) * .75, p = Math.exp(-(dx * dx + dy * dy)); if (Math.abs(p - l.v) < .004) return; l.v = p; l.el.style.setProperty('--p', p.toFixed(3)); });
			var side = cols.length && cols[0]._l !== cols[1]._l; cols.forEach(function (c, i) { c.classList.toggle('is-lit', !!side && (at >= c._l || !i && at > 0) && (at < c._r + .03 || i === cols.length - 1)); });
		}
		function frame(t) {
			var dt = Math.min(.05, last ? (t - last) / 1000 : .016); last = t; raf = 0;
			if (auto) { auto += dt; at = -.15 + auto * .45; tx = map(at); ty = .5; if (at > .82) auto = 0; }
			var k = 1 - Math.exp(-dt * 9); x += (tx - x) * k; y += (ty - y) * k; draw();
			if (auto || Math.abs(tx - x) + Math.abs(ty - y) > .001) raf = requestAnimationFrame(frame);
		}
		function go() { if (!raf) { last = 0; raf = requestAnimationFrame(frame); } }
		function aim(e) { auto = 0; var r = box.getBoundingClientRect(), hr = h.getBoundingClientRect(); at = (e.clientX - r.left) / W; tx = e.clientY > hr.bottom ? map(at) : at; ty = Math.max(0, Math.min(1, (e.clientY - hr.top) / hr.height)); go(); }
		box.addEventListener('pointermove', aim); box.addEventListener('pointerdown', aim);
		var was = window.innerWidth; window.addEventListener('resize', function () { if (window.innerWidth !== was) { was = window.innerWidth; build(); } });
		/* Once, on arrival, the warmth crosses from past to future */
		(d.fonts ? d.fonts.ready : Promise.resolve()).then(function () { build(); auto = .001; go(); });
	});

	/* The people: a map that travels to whichever community is chosen */
	$$('[data-trek]').forEach(function (box) {
		var view = $('.trek-map', box), img = $('img', view), g = $('g', $('svg', view)), sun = $('.trek-sun', view), all = $('.trek-all', box), now = '', W, H, big, cam = null, from, to, t0 = 0, raf = 0, drag = null, wide = matchMedia('(min-width:1000px)');
		var pins = $$('.trek-pin', view).map(function (el) { return { el: el, id: el.dataset.pin, x: +el.dataset.x, y: +el.dataset.y }; }), lands = $$('.trek-land-name', view), copy = $('.trek-panels', box), edge = 0, panels = $$('[data-story]', box), keys = $$('[data-go]', box);
		function pin(id) { return pins.filter(function (p) { return p.id === id; })[0]; }
		/* Where the camera looks: a place on the map, how close, and where on the stage that place should sit */
		function aim(id) {
			var p = pin(id), left = big ? .5 : 0, fit = Math.min(W * (1 - left) / 215, (H - 40) / 318), c;
			if (p) c = { x: p.x, y: p.y, s: Math.max(fit * 1.9, big ? 4.4 : 2.6) }; else c = { x: 262, y: 612, s: fit };
			c.fx = W * (big ? (p ? .72 : .745) : .5); c.fy = H * .5; return hold(c);
		}
		/* Never look past the edge of the drawn land */
		function hold(c) { c.s = Math.max(c.s, H / 418); c.y = Math.max(381 + c.fy / c.s, Math.min(799 - (H - c.fy) / c.s, c.y)); c.x = Math.min(c.x, 519 - (W - c.fx) / c.s); if (!big) c.x = Math.max(c.x, -119 + c.fx / c.s); return c; }
		function draw() {
			var ox = cam.fx - cam.x * cam.s, oy = cam.fy - cam.y * cam.s, s = cam.s;
			img.style.transform = 'translate(' + (ox - 120 * s).toFixed(2) + 'px,' + (oy + 380 * s).toFixed(2) + 'px) scale(' + (s * 640 / 2240).toFixed(5) + ')';
			g.setAttribute('transform', 'translate(' + ox.toFixed(2) + ' ' + oy.toFixed(2) + ') scale(' + s.toFixed(4) + ')');
			pins.forEach(function (p) { var at = 'translate(' + (ox + p.x * s).toFixed(1) + 'px,' + (oy + p.y * s).toFixed(1) + 'px)'; p.el.style.transform = at; if (p.id === now) sun.style.transform = at; hide(p.el, ox + p.x * s - (p.left && !p.el.classList.contains('is-mute') ? p.w : 12)); });
			lands.forEach(function (l) { var x = ox + l.dataset.x * s; l.style.transform = 'translate(' + x.toFixed(1) + 'px,' + (oy + l.dataset.y * s).toFixed(1) + 'px) translate(-50%,-50%)'; hide(l, x - 60); });
		}
		/* Homelands that sit close together: a name shows only where there is room, the chosen one first */
		function tidy() {
			var ox = cam.fx - cam.x * cam.s, oy = cam.fy - cam.y * cam.s, took = pins.map(function (p) { var x = ox + p.x * cam.s, y = oy + p.y * cam.s; var r = p.id === now ? (big ? 46 : 34) : 8; return { p: p, a: x - r, b: x + r, c: y - r, d: y + r }; });
			pins.forEach(function (p) {
				var x = ox + p.x * cam.s, y = oy + p.y * cam.s, ok = false;
				[p.first, !p.first].forEach(function (left) { if (ok) return; var r = { p: p, a: left ? x - p.w : x + 8, b: left ? x - 8 : x + p.w, c: y - 10, d: y + 10 }; if (r.b > W - 4 || r.a < edge || took.some(function (o) { return o.p !== p && r.a < o.b && r.b > o.a && r.c < o.d && r.d > o.c; })) return; ok = true; p.left = left; took.push(r); });
				if (!ok) p.left = p.first; p.el.classList.toggle('is-left', p.left); p.el.classList.toggle('is-mute', !ok);
			});
		}
		/* A place that has slid behind the words is put away */
		function hide(el, x) { el.classList.toggle('is-under', x < edge); }
		function fly(t) {
			var k = Math.min(1, (t - t0) / to.ms), e = k < .5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2; raf = 0;
			['x', 'y', 'fx', 'fy'].forEach(function (n) { cam[n] = from[n] + (to[n] - from[n]) * e; });
			/* On a long journey the camera lifts, then comes down again */
			cam.s = from.s * Math.pow(to.s / from.s, e) * (1 - to.lift * Math.sin(Math.PI * e)); if (k >= 1) tidy(); draw(); if (k < 1) raf = requestAnimationFrame(fly);
		}
		function travel(jump) {
			var c = aim(now); cancelAnimationFrame(raf); raf = 0; if (jump || calm || !cam) { cam = c; tidy(); draw(); return; }
			from = { x: cam.x, y: cam.y, s: cam.s, fx: cam.fx, fy: cam.fy }; to = c; var far = Math.hypot(c.x - from.x, c.y - from.y);
			to.lift = Math.min(.3, far / 500) * (Math.abs(to.s / from.s - 1) < .3 ? 1 : 0); to.ms = 750 + Math.min(700, far * 5); t0 = performance.now(); raf = requestAnimationFrame(fly);
		}
		function choose(id) {
			now = id; box.classList.toggle('is-away', !!id); all.hidden = !id;
			panels.forEach(function (p) { p.classList.toggle('is-on', p.dataset.story === id); }); keys.forEach(function (k) { k.setAttribute('aria-pressed', k.dataset.go === id); }); pins.forEach(function (p) { p.el.classList.toggle('is-on', p.id === id); });
			sun.classList.remove('is-on'); if (pin(id)) { void sun.getBoundingClientRect(); sun.classList.add('is-on'); } travel();
			if (!big && id) view.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' });
		}
		function size() { var r = view.getBoundingClientRect(); W = r.width; H = r.height; big = wide.matches; edge = big ? copy.getBoundingClientRect().right - r.left + 16 : -1e4; pins.forEach(function (p) { if (p.first === undefined) p.first = p.el.classList.contains('is-left'); p.left = p.first; p.w = $('b', p.el).offsetWidth; }); travel(true); }
		keys.forEach(function (k) {
			k.addEventListener('click', function () { choose(k.dataset.go === now ? '' : k.dataset.go); });
			['pointerenter', 'pointerleave', 'focus', 'blur'].forEach(function (n) { k.addEventListener(n, function () { var p = pin(k.dataset.go); if (p) p.el.classList.toggle('is-near', n === 'pointerenter' || n === 'focus'); }); });
		});
		pins.forEach(function (p) { p.el.addEventListener('click', function () { if (!drag || !drag.moved) choose(p.id); }); });
		all.addEventListener('click', function () { var k = keys.filter(function (x) { return x.dataset.go === now; })[0]; choose(''); if (k) k.focus({ preventScroll: true }); });
		/* With a mouse the map can also be pushed around by hand */
		view.addEventListener('pointerdown', function (e) { drag = null; if (e.pointerType !== 'mouse' || e.button) return; e.preventDefault(); cancelAnimationFrame(raf); drag = { x: e.clientX, y: e.clientY, cx: cam.x, cy: cam.y, moved: false, down: true }; });
		window.addEventListener('pointermove', function (e) { if (!drag || !drag.down) return; if (!drag.moved && Math.hypot(e.clientX - drag.x, e.clientY - drag.y) < 5) return; drag.moved = true; view.classList.add('is-held'); cam.x = drag.cx - (e.clientX - drag.x) / cam.s; cam.y = drag.cy - (e.clientY - drag.y) / cam.s; if (big) cam.x = Math.max(60, cam.x); hold(cam); draw(); });
		window.addEventListener('pointerup', function () { if (drag) { if (drag.down && drag.moved) { tidy(); draw(); } drag.down = false; view.classList.remove('is-held'); } });
		size(); if ('ResizeObserver' in window) new ResizeObserver(function () { var r = view.getBoundingClientRect(); if (Math.abs(r.width - W) > 1 || Math.abs(r.height - H) > 1) size(); }).observe(view); else window.addEventListener('resize', size);
	});

	/* Productions: one unbroken line that redraws itself as each programme's sign, and can be plucked */
	$$('[data-voice]').forEach(function (box) {
		var stage = $('.voice-stage', box), cv = $('canvas', stage), ctx = cv.getContext('2d'), say = $('.voice-say', box), items = $$('.voice-list li', box), photos = items.map(function (li) { var x = $('.voice-photo', li); if (x) stage.insertBefore(x, say); return x; }), N = 760, on = -1, W, H, S, cx, cy, E = 1.25, pts = [], dots = [], t0 = 0, last = 0, raf = 0, seen = false, life = 0, clock = 0, px = null, py = null, busy = false, sign = '';
		for (var i = 0; i < N; i++) pts.push({ x: 0, y: 0, h: 1, ox: 0, oy: 0, vx: 0, vy: 0 });
		for (i = 0; i < 7; i++) dots.push({ x: 0, y: 0, r: 0 });
		/* A pen with straight lines, arcs and curves, in a box about two wide and one and a half high */
		function pen() {
			var a = [], o = { a: a, d: [], up: 0 };
			function put(x, y) { a.push([x, y, o.up ? 0 : 1]); }
			o.to = function (x, y) { var l = a[a.length - 1]; if (!l) { put(x, y); return o; } var n = Math.max(2, Math.ceil(Math.hypot(x - l[0], y - l[1]) / .02)); for (var k = 1; k <= n; k++) put(l[0] + (x - l[0]) * k / n, l[1] + (y - l[1]) * k / n); return o; };
			o.arc = function (x, y, rx, ry, from, to) { var n = Math.ceil(Math.abs(to - from) / 3); for (var k = 0; k <= n; k++) { var q = (from + (to - from) * k / n) * Math.PI / 180; put(x + rx * Math.cos(q), y + ry * Math.sin(q)); } return o; };
			o.curve = function (x1, y1, x2, y2, x3, y3) { var l = a[a.length - 1]; for (var k = 1; k <= 40; k++) { var t = k / 40, u = 1 - t; put(u * u * u * l[0] + 3 * u * u * t * x1 + 3 * u * t * t * x2 + t * t * t * x3, u * u * u * l[1] + 3 * u * u * t * y1 + 3 * u * t * t * y2 + t * t * t * y3); } return o; };
			o.hop = function (x, y) { o.up = 1; put(x, y); o.up = 0; return o; };
			o.dot = function (x, y, r) { o.d.push([x, y, r]); return o; };
			return o;
		}
		function drop(o, x, tip, r) { var y = tip - r * 2.05; return o.curve(x - r * .25, tip - r * .55, x - r, y + r * .75, x - r, y).arc(x, y, r, r, 180, 360).curve(x + r, y + r * .75, x + r * .25, tip - r * .55, x, tip); }
		var signs = {
			sound: function () { var o = pen().to(-E, 0).to(-1, 0); for (var k = 1; k < 420; k++) { var x = -1 + k / 210, env = Math.pow(Math.cos(x * Math.PI / 2), .8) * (.5 + .5 * Math.abs(Math.sin(x * 5.3 + .7))); o.a.push([x, -Math.sin((x + 1) * Math.PI * 11) * env * .74, 1]); } return o.to(1, 0).to(E, 0); },
			spotlight: function () { return pen().to(-E, .68).to(-.62, .68).curve(-.62, .3, -.36, .14, -.1, .12).curve(-.03, .11, -.04, .07, -.08, .02).arc(0, -.31, .31, .345, 105, 435).curve(.04, .07, .03, .11, .1, .12).curve(.36, .14, .62, .3, .62, .68).to(E, .68); },
			journey: function () { var o = pen().to(-E, .6).curve(-.9, .6, -.85, .1, -.55, .12).curve(-.2, .15, -.1, .7, -.38, .7).curve(-.68, .7, -.4, -.35, .02, -.3).curve(.4, -.25, .1, .42, .62, .36); drop(o, .62, .36, .27); o.hop(.62 + .1, .36 - .27 * 2.05).arc(.62, .36 - .27 * 2.05, .1, .1, 0, 360); return o.hop(.62, .36).curve(.85, .33, 1, .5, E, .5).dot(-.55, .12, .04).dot(-.38, .7, .04).dot(.02, -.3, .04); },
			lineage: function () { var o = pen().to(0, .8).to(0, .42), l = [[-.52, 0, [[-.84, -.6], [-.24, -.6]]], [.52, 0, [[.24, -.6], [.84, -.6]]]]; l.forEach(function (n) { o.curve(0, .16, n[0], .26, n[0], n[1]); n[2].forEach(function (q) { o.curve(n[0], -.28, q[0], -.26, q[0], q[1]).curve(q[0], -.26, n[0], -.28, n[0], n[1]).dot(q[0], q[1], .055); }); o.dot(n[0], n[1], .055).curve(n[0], .26, 0, .16, 0, .42); }); return o.dot(0, .42, .07); },
			echo: function () { var o = pen(); for (var k = 0; k <= 900; k++) { var q = k / 900, r = .1 + q * .7, w = q * Math.PI * 2 * 5; o.a.push([r * Math.cos(w), r * Math.sin(w), 1]); } return o.dot(0, 0, .055); },
			place: function () { var o = pen().to(-E, .78).to(0, .78); drop(o, 0, .78, .5); var y = .78 - .5 * 2.05; return o.hop(.19, y).arc(0, y, .19, .19, 0, 360).hop(0, .78).to(E, .78); }
		};
		/* Spread the points evenly along a drawing */
		function shape(name) {
			var o = (signs[name] || signs.sound)(), a = o.a, len = [0], k, out = [], z = 0; for (k = 1; k < a.length; k++) len.push(len[k - 1] + (a[k][2] ? Math.hypot(a[k][0] - a[k - 1][0], a[k][1] - a[k - 1][1]) : .0001));
			var all = len[len.length - 1]; for (k = 0; k < N; k++) { var want = all * k / (N - 1); while (z < a.length - 2 && len[z + 1] < want) z++; var f = Math.min(1, (want - len[z]) / (len[z + 1] - len[z] || 1)), p = a[z], q = a[z + 1]; if (!q[2]) f = f < .5 ? 0 : 1; out.push([p[0] + (q[0] - p[0]) * f, p[1] + (q[1] - p[1]) * f]); }
			/* Lift the pen wherever the next point is a jump */
			for (k = 0; k < N; k++) out[k][2] = k && Math.hypot(out[k][0] - out[k - 1][0], out[k][1] - out[k - 1][1]) > all / N * 2.6 ? 0 : 1; return { p: out, d: o.d };
		}
		function size() {
			var r = stage.getBoundingClientRect(), dpr = Math.min(2, window.devicePixelRatio || 1); W = cv.clientWidth; H = cv.clientHeight; if (!W) return; cv.width = W * dpr; cv.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			S = Math.min(W / 2.25, H / 1.8); cx = Math.min(W / 2, S * 1.12); cy = H / 2; E = Math.max(1.1, (W - cx) / S + .05); if (on > -1) { aim(sign); land(); draw(); }
		}
		function aim(name) { sign = name; var s = shape(name); pts.forEach(function (p, i) { p.fx = p.x; p.fy = p.y; p.tx = s.p[i][0]; p.ty = s.p[i][1]; p.th = s.p[i][2]; }); dots.forEach(function (q, i) { var n = s.d[i] || [s.p[Math.round((i + 1) * N / 8)][0], s.p[Math.round((i + 1) * N / 8)][1], 0]; q.fx = q.x; q.fy = q.y; q.fr = q.r; q.tx = n[0]; q.ty = n[1]; q.tr = n[2]; }); busy = true; clock = 0; }
		function land() { pts.forEach(function (p) { p.x = p.tx; p.y = p.ty; p.h = p.th; }); dots.forEach(function (q) { q.x = q.tx; q.y = q.ty; q.r = q.tr; }); busy = false; }
		function ease(k) { return k < .5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2; }
		function draw() {
			ctx.clearRect(0, 0, W, H); ctx.beginPath(); var wave = life * (busy ? 0 : 1);
			for (var i = 0; i < N; i++) {
				var p = pts[i], x = p.x, y = p.y;
				if (wave > .004) { if (sign === 'sound') y *= 1 - wave * .55 * (.5 + .5 * Math.sin(last / 130 + x * 7)); else if (sign === 'echo') { var r = Math.hypot(x, y) || 1, g = 1 + wave * .06 * Math.sin(r * 15 - last / 130) / r * .8; x *= g; y *= g; } else y += wave * .012 * Math.sin(i / 34 - last / 170); }
				x = cx + x * S + p.ox; y = cy + y * S + p.oy; if (!i || p.h < .5) ctx.moveTo(x, y); else ctx.lineTo(x, y);
			}
			ctx.lineWidth = Math.max(4, S * .021); ctx.lineJoin = ctx.lineCap = 'round'; ctx.strokeStyle = hue('orange'); ctx.stroke(); ctx.fillStyle = '#FFF6EA';
			dots.forEach(function (q) { if (q.r > .003) { ctx.beginPath(); ctx.arc(cx + q.x * S, cy + q.y * S, q.r * S, 0, 7); ctx.fill(); } });
		}
		function frame(t) {
			var dt = Math.min(.034, last ? (t - last) / 1000 : .016), move = 0; last = t; raf = 0;
			if (busy) { clock += dt; var k = clock / 1.05; pts.forEach(function (p, i) { var e = ease(Math.max(0, Math.min(1, k * 1.45 - i / N * .45))); p.x = p.fx + (p.tx - p.fx) * e; p.y = p.fy + (p.ty - p.fy) * e; p.h = e > .96 ? p.th : 1; }); dots.forEach(function (q) { var e = ease(Math.min(1, k)); q.x = q.fx + (q.tx - q.fx) * e; q.y = q.fy + (q.ty - q.fy) * e; q.r = q.fr + (q.tr - q.fr) * e; }); if (k >= 1) { land(); } }
			life *= Math.exp(-dt / (busy ? 40 : 1.1));
			var h = dt / 2, q = Math.exp(-4 * h), n, i, p, a, b;
			for (n = 0; n < 2; n++) {
				/* All the pulls first, then all the movement, so that the line always comes to rest */
				for (i = 0; i < N; i++) { p = pts[i]; a = pts[i - 1] || p; b = pts[i + 1] || p; p.vx = (p.vx + (-150 * p.ox + 900 * ((a.ox + b.ox) / 2 - p.ox)) * h) * q; p.vy = (p.vy + (-150 * p.oy + 900 * ((a.oy + b.oy) / 2 - p.oy)) * h) * q; }
				for (i = 0; i < N; i++) { p = pts[i]; p.ox += p.vx * h; p.oy += p.vy * h; move = Math.max(move, Math.abs(p.ox) + Math.abs(p.oy), (Math.abs(p.vx) + Math.abs(p.vy)) / 12); }
			}
			draw(); if (seen && (busy || life > .008 || move > .12)) raf = requestAnimationFrame(frame); else last = 0;
		}
		function wake() { if (!raf && seen && !calm && W) { last = 0; raf = requestAnimationFrame(frame); } }
		function pick(i) {
			if (i === on) return; var first = on < 0, li = items[i], a = $('a', li); on = i; items.forEach(function (x, k) { x.classList.toggle('is-on', k === i); }); box.dataset.tone = i % 3;
			$('p', say).textContent = $('p', li).textContent; var go = $('a', say); go.href = a.href; go.textContent = T('Go to %s', a.textContent); go.style.visibility = a.href === location.href.split('#')[0] ? 'hidden' : ''; stage.classList.toggle('has-photo', !!photos[i]); photos.forEach(function (x, k) { if (x) x.classList.toggle('is-on', k === i); });
			aim(li.dataset.sign); life = calm ? 0 : 1; if (first || calm || !seen) { land(); if (W) draw(); } wake();
		}
		items.forEach(function (li, i) {
			var a = $('a', li), was = false;
			li.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') pick(i); });
			/* On a touch screen the first tap shows the programme, the second opens it */
			a.addEventListener('pointerdown', function (e) { was = e.pointerType === 'mouse' || on === i; a._touch = e.pointerType !== 'mouse'; });
			a.addEventListener('focus', function () { pick(i); });
			a.addEventListener('click', function (e) { if (a._touch && !was) { e.preventDefault(); pick(i); if (stage.getBoundingClientRect().top < 70) stage.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); } a._touch = false; });
		});
		cv.addEventListener('pointermove', function (e) {
			if (calm || !W) return; var r = cv.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, dx = px === null ? 0 : x - px, dy = px === null ? 0 : y - py, R = S * .2; px = x; py = y; if (!dx && !dy) return;
			dx = Math.max(-40, Math.min(40, dx)); dy = Math.max(-40, Math.min(40, dy)); pts.forEach(function (p) { var ax = cx + p.x * S + p.ox - x, ay = cy + p.y * S + p.oy - y, f = 1 - Math.sqrt(ax * ax + ay * ay) / R; if (f > 0) { p.vx += dx * f * 11; p.vy += dy * f * 11; } }); life = Math.max(life, .7); wake();
		});
		cv.addEventListener('pointerleave', function () { px = py = null; });
		pick(Math.min(items.length - 1, +box.dataset.start || 0)); size(); if ('ResizeObserver' in window) new ResizeObserver(function () { if (cv.clientWidth !== W || cv.clientHeight !== H) size(); }).observe(stage); else window.addEventListener('resize', size);
		new IntersectionObserver(function (en) { seen = en[0].isIntersecting; if (seen) wake(); else { cancelAnimationFrame(raf); raf = 0; } }).observe(stage);
	});

	/* Event tickets: pull the stub and it tears off, then the booking form opens */
	$$('[data-tear]').forEach(function (stub) {
		var pass = stub.closest('.pass'), main = $('.pass-main', pass), row = matchMedia('(min-width:800px)'), held = null, pull = 0, raf = 0, gone = false, skip = false;
		if (calm) return;
		/* The paper gives a little, then more, turning about the last hole that still holds */
		function set(v) { pull = v; stub.style.transform = row.matches ? 'translate(' + (v * .16).toFixed(1) + 'px,' + (v * .05).toFixed(1) + 'px) rotate(' + (v * .13).toFixed(2) + 'deg)' : 'translateY(' + (v * .3).toFixed(1) + 'px) rotate(' + (v * .05).toFixed(2) + 'deg)'; main.style.transform = 'rotate(' + (-v * .008).toFixed(3) + 'deg)'; }
		function back() { var v = 0, last = 0; cancelAnimationFrame(raf); (function step(t) { var dt = Math.min(.03, last && t ? (t - last) / 1000 : .016); last = t; v += (-320 * pull - 15 * v) * dt; set(pull + v * dt); if (Math.abs(pull) + Math.abs(v) / 20 > .2) raf = requestAnimationFrame(step); else reset(); })(); }
		function reset() { stub.style.transform = main.style.transform = stub.style.opacity = ''; pass.classList.remove('is-torn', 'is-held'); pull = 0; gone = false; }
		function tear(vx, vy) {
			if (gone) return; gone = true; pass.classList.add('is-torn'); pass.classList.remove('is-held'); cancelAnimationFrame(raf); main.style.transform = '';
			var wide = row.matches, x = wide ? pull * .16 : 0, y = wide ? pull * .05 : pull * .3, a = wide ? pull * .13 : pull * .05, last = 0, all = 0;
			(function step(t) { var dt = Math.min(.03, last && t ? (t - last) / 1000 : .016); last = t; all += dt; vy += 2300 * dt; x += vx * dt; y += vy * dt; a += (wide ? 95 : 40) * dt; stub.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px) rotate(' + a.toFixed(1) + 'deg)'; stub.style.opacity = Math.max(0, 1 - Math.max(0, all - .32) / .28); if (all < .6) raf = requestAnimationFrame(step); })();
			setTimeout(function () { location.href = stub.href; }, 520);
		}
		stub.addEventListener('dragstart', function (e) { e.preventDefault(); });
		stub.addEventListener('pointerdown', function (e) { skip = false; if (e.button || gone || !row.matches || e.ctrlKey || e.metaKey || e.shiftKey) return; cancelAnimationFrame(raf); held = { x: e.clientX, y: e.clientY, id: e.pointerId, moved: false, lx: e.clientX, v: 0, t: e.timeStamp }; });
		stub.addEventListener('pointermove', function (e) {
			if (!held || gone) return; var dx = e.clientX - held.x, dy = e.clientY - held.y; if (!held.moved && Math.hypot(dx, dy) < 6) return;
			if (!held.moved) { held.moved = true; stub.setPointerCapture(held.id); pass.classList.add('is-held'); }
			held.v = (e.clientX - held.lx) / Math.max(1, e.timeStamp - held.t) * 1000; held.lx = e.clientX; held.t = e.timeStamp; var far = Math.max(-14, dx + Math.max(0, dy) * .5); set(far);
			if (far > 135) { skip = true; held = null; tear(Math.max(160, Math.min(700, 200 + dx)), -160); }
		});
		function drop() { if (!held) return; var h = held; held = null; pass.classList.remove('is-held'); if (h.moved) { skip = true; back(); } }
		stub.addEventListener('pointerup', drop); stub.addEventListener('pointercancel', drop);
		stub.addEventListener('click', function (e) {
			if (skip || gone) { e.preventDefault(); skip = false; return; } if (e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
			e.preventDefault(); var t0 = 0; (function step(t) { if (t && !t0) t0 = t; var k = t0 ? Math.min(1, (t - t0) / 190) : 0; set(110 * k * k); if (k < 1) raf = requestAnimationFrame(step); else tear(row.matches ? 230 : 40, -190); })();
		});
		/* Coming back with the browser's Back button finds the ticket whole again */
		window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); });
	});

	/* Merchandise: things on a shop rail that slide, bump and swing. On a small screen the whole rail scrolls instead */
	$$('[data-shoprail]').forEach(function (box) {
		if (calm) return;
		var view = $('.hang-view', box), wide = matchMedia('(min-width:900px)'), W = 0, held = null, raf = 0, last = 0, seen = false, met = false, lastS = 0, skip = false;
		var things = $$('.hang', box).map(function (el) { return { el: el, li: el.parentNode, tag: $('.hang-tag', el), x: 0, v: 0, a: 0, w: 0, t: 0, u: 0, home: 0, half: 0 }; });
		function size() { W = view.clientWidth; things.forEach(function (o) { o.x = o.v = 0; o.home = o.li.offsetLeft + o.li.offsetWidth / 2; o.half = o.li.offsetWidth * .4; });
			/* How far each can go and still leave room for the others beyond it */
			things.forEach(function (o, i) { var edge = o.li.offsetWidth * .5, before = 0, after = 0; things.forEach(function (q, k) { if (k < i) before += q.half * 2; if (k > i) after += q.half * 2; }); o.lo = edge + before - o.home; o.hi = W - edge - after - o.home; if (o.lo > o.hi) o.lo = o.hi = 0; }); draw(); }
		function draw() { things.forEach(function (o) { o.el.style.transform = 'translateX(' + o.x.toFixed(1) + 'px)'; $('.hang-item', o.el).style.transform = 'rotate(' + o.a.toFixed(2) + 'deg)'; o.tag.style.transform = 'rotate(' + (o.t - o.a).toFixed(2) + 'deg)'; }); }
		function step(dt) {
			var i, k, a, b, o, gap;
			things.forEach(function (o) {
				var was = o.v; if (o === held) o.v += ((o.want - o.x) * 22 - o.v) * Math.min(1, dt * 30); else o.v *= Math.exp(-3.2 * dt);
				o.x += o.v * dt; var lo = o.lo, hi = o.hi; if (o.x < lo) { o.x = lo; o.v *= -.3; } if (o.x > hi) { o.x = hi; o.v *= -.3; } o.was = was;
			});
			/* Neighbours push each other along and never pass */
			for (k = 0; k < 4; k++) for (i = 1; i < things.length; i++) { a = things[i - 1]; b = things[i]; gap = (b.home + b.x) - (a.home + a.x) - (a.half + b.half); if (gap < 0) { if (a === held) b.x -= gap; else if (b === held) a.x += gap; else { a.x += gap / 2; b.x -= gap / 2; } var va = a.v, vb = b.v; if (va > vb) { if (a !== held) a.v = vb * .8 + va * .2; if (b !== held) b.v = va * .8 + vb * .2; if (!k) { a.w += (va - vb) * .1; b.w -= (va - vb) * .1; } } } }
			things.forEach(function (o) {
				/* A pendulum: when the hook speeds up, the cloth lags behind. The tag swings on its own, lighter string */
				var pull = (o.v - o.was) / dt; pull = Math.max(-9000, Math.min(9000, pull)); o.w += (-34 * o.a + pull * .055 - 1.9 * o.w) * dt; o.a += o.w * dt; o.a = Math.max(-24, Math.min(24, o.a));
				o.u += (-70 * o.t + pull * .05 + o.w * 1.6 - 1.7 * o.u) * dt; o.t += o.u * dt; o.t = Math.max(-34, Math.min(34, o.t));
			});
		}
		function frame(t) {
			raf = 0; var dt = Math.min(.034, last ? (t - last) / 1000 : .016); last = t; for (var n = 0; n < 4; n++) step(dt / 4); draw();
			var busy = held || things.some(function (o) { return Math.abs(o.v) > 2 || Math.abs(o.a) + Math.abs(o.t) > .06 || Math.abs(o.w) + Math.abs(o.u) > .4; }); if (busy && seen) raf = requestAnimationFrame(frame); else last = 0;
		}
		function wake() { if (!raf && seen) { last = 0; raf = requestAnimationFrame(frame); } }
		things.forEach(function (o) {
			var px = null, el = o.el;
			el.addEventListener('dragstart', function (e) { e.preventDefault(); });
			el.addEventListener('pointerdown', function (e) { skip = false; if (e.button || !wide.matches || e.ctrlKey || e.metaKey || e.shiftKey) return; o.grab = { x: e.clientX, from: o.x, id: e.pointerId }; });
			el.addEventListener('pointermove', function (e) {
				if (o.grab) { var dx = e.clientX - o.grab.x; if (!held && Math.abs(dx) > 6) { held = o; el.setPointerCapture(o.grab.id); box.classList.add('is-held'); } if (held === o) { o.want = o.grab.from + dx; wake(); } return; }
				/* Brushing past sets a thing swinging */
				if (e.pointerType === 'mouse' && px !== null) { var m = Math.max(-40, Math.min(40, e.clientX - px)); o.w += m * .5; o.u += m * 1.1; wake(); } px = e.clientX;
			});
			el.addEventListener('pointerleave', function () { px = null; if (held !== o) o.grab = null; });
			['pointerup', 'pointercancel'].forEach(function (n) { el.addEventListener(n, function () { if (held === o) { held = null; skip = true; box.classList.remove('is-held'); wake(); } o.grab = null; }); });
			el.addEventListener('click', function (e) { if (skip) { e.preventDefault(); skip = false; } });
			el.addEventListener('focus', function () { if (el.matches(':focus-visible')) { o.w += 45; o.u -= 60; wake(); } });
		});
		view.addEventListener('scroll', function () { var d = view.scrollLeft - lastS; lastS = view.scrollLeft; if (wide.matches) return; d = Math.max(-40, Math.min(40, d)); things.forEach(function (o) { o.w -= d * .9; o.u -= d * 1.5; }); wake(); }, { passive: true });
		size(); var was = window.innerWidth; window.addEventListener('resize', function () { if (window.innerWidth !== was) { was = window.innerWidth; size(); } });
		new IntersectionObserver(function (en) {
			seen = en[0].isIntersecting; if (!seen) { cancelAnimationFrame(raf); raf = 0; return; }
			/* One small sway on first sight, as if someone had just walked past */
			if (!met) { met = true; things.forEach(function (o, i) { setTimeout(function () { o.w += 34; o.u += 60; wake(); }, i * 130); }); } else wake();
		}, { threshold: .25 }).observe(view);
	});

	/* Vision and mission: one stage, a sun to slide between the two */
	$$('[data-vmx]').forEach(function (v) {
		var bar = $('.vmx-bar', v), tabs = $$('[data-side]', v), side = '', held = null, verbs = $$('[data-verb]', v), turn = 0, near = false, timer = 0;
		var stage = matchMedia('(min-width:900px)');
		function open(s) {
			var was = side; side = s; v.classList.toggle('is-vision', s === 'vision'); v.classList.toggle('is-mission', s === 'mission'); v.style.removeProperty('--s');
			tabs.forEach(function (t) { t.setAttribute('aria-expanded', t.dataset.side === s); });
			if (was && was !== s) { var sun = $(s === 'vision' ? '.vmx-v [data-sun]' : '.vmx-m [data-sun]', v); setTimeout(function () { sun.dispatchEvent(new Event('ripple')); }, calm ? 0 : 420); }
		}
		tabs.forEach(function (t) { t.addEventListener('click', function () { open(t.dataset.side); }); });
		/* The closed side opens wherever it is pressed */
		$$('.vmx-p', v).forEach(function (p) { p.addEventListener('click', function (e) { var s = p.classList.contains('vmx-v') ? 'vision' : 'mission'; if (s !== side && !e.target.closest('button')) open(s); }); });
		bar.addEventListener('pointerdown', function (e) { if (e.button || !stage.matches) return; e.preventDefault(); held = { x: e.clientX, moved: false }; bar.setPointerCapture(e.pointerId); });
		bar.addEventListener('pointermove', function (e) {
			if (!held) return; if (!held.moved && Math.abs(e.clientX - held.x) < 5) return;
			held.moved = true; v.classList.add('is-held'); var r = v.getBoundingClientRect(), s = Math.max(14, Math.min(86, (e.clientX - r.left) / r.width * 100));
			v.style.setProperty('--s', s.toFixed(2)); v.classList.toggle('is-vision', s >= 50); v.classList.toggle('is-mission', s < 50); held.s = s;
		});
		var drop = function (e) {
			if (!held) return; var h = held; held = null; v.classList.remove('is-held');
			if (!h.moved) { if (e.type === 'pointerup') open(side === 'vision' ? 'mission' : 'vision'); return; }
			/* Letting go settles on the side the sun was pulled towards */
			var pulled = Math.abs(e.clientX - h.x) > 70; open(pulled ? (e.clientX > h.x ? 'vision' : 'mission') : side);
		};
		bar.addEventListener('pointerup', drop); bar.addEventListener('pointercancel', drop);
		/* The five verbs of the mission light up one after another, or under the pointer */
		function lit(i) { turn = i; verbs.forEach(function (x, k) { x.classList.toggle('is-lit', k === i); }); }
		verbs.forEach(function (x, i) { x.addEventListener('pointermove', function (e) { if (near || !(e.movementX || e.movementY)) return; near = true; lit(i); }); x.addEventListener('pointerleave', function () { near = false; }); x.addEventListener('click', function () { lit(i); }); });
		if (!calm && 'IntersectionObserver' in window) new IntersectionObserver(function (en) { clearInterval(timer); if (en[0].isIntersecting) timer = setInterval(function () { if (!near && side === 'mission' && turn < verbs.length) { turn + 1 < verbs.length ? lit(turn + 1) : (lit(verbs.length)); } }, 1100); }, { threshold: .3 }).observe(v);
		var o = open; open = function (s) { o(s); if (s === 'mission') lit(0); };
		o('vision');
		if (location.hash === '#mission') open('mission');
	});

	/* The values: six beads on a hanging strand that can be picked, pulled and brushed */
	$$('[data-strand]').forEach(function (box) {
		var stage = $('.strand-stage', box), svg = $('.strand-line', box), line = $('path', svg), group = $('g', svg), wide = matchMedia('(min-width:1000px)');
		var beads = $$('li', box).map(function (li) { return { li: li, b: $('button', li), p: $('p', li) }; }), on = -1, pts = [], W = 0, H = 0, D = 0, held = null, raf = 0, last = 0, bank = 0, still = 0, seen = false;
		var top = 26, STEP = 1 / 120, tones = [hue('orange'), hue('night'), hue('terracotta'), hue('sand'), hue('night'), hue('leaf'), hue('terracotta')];

		function pick(i) {
			on = i; beads.forEach(function (x, k) { x.li.classList.toggle('is-on', k === i); x.b.setAttribute('aria-expanded', k === i); });
			pts.forEach(function (q) { if (q.bead) { q.w = q.i === i ? .16 : 1; q.goal = D / 2 * (q.i === i ? 1.2 : 1); } });
			if (calm && pts.length) { settle(); draw(); } else wake();
		}
		function settle() { for (var n = 0; n < 900; n++) step(); }
		/* Lay the strand out for this width: every bead touches the next, a little longer than the gap it hangs across */
		function build() {
			pts = []; group.textContent = ''; line.removeAttribute('d'); stage.style.height = '';
			if (!wide.matches) { W = 0; return; }
			W = stage.clientWidth; D = Math.max(112, Math.min(168, W * .108));
			var small = D * .15, n = Math.max(2, Math.round((W * 1.075 - 6.2 * D) / 7 / small)), k = 0;
			function add(r, bead) { var q = { r: r, goal: r, w: bead ? 1 : 5, bead: bead || null, i: bead ? beads.indexOf(bead) : -1 }; if (!bead) { q.el = document.createElementNS('http://www.w3.org/2000/svg', 'circle'); q.el.setAttribute('r', r - .6); q.el.setAttribute('fill', tones[k++ % tones.length]); group.appendChild(q.el); } pts.push(q); }
			beads.concat(null).forEach(function (x) { for (var s = 0; s < n; s++) add(small / 2 * (s % 2 ? .78 : 1.12)); if (x) { add(D / 2, x); x.b.style.width = x.b.style.height = D + 'px'; } });
			pts.forEach(function (q, i) { var t = i / (pts.length - 1); q.x = q.px = t * W; q.y = q.py = top + Math.sin(t * Math.PI) * W * .13; });
			pts[0].w = pts[pts.length - 1].w = 0; pts[0].y = pts[pts.length - 1].y = top;
			/* Hang the heaviest case, a middle bead, to find how much room the strand needs */
			var now = on; H = 0; on = -1; pts.forEach(function (q) { if (q.bead) { q.w = q.i === 2 ? .16 : 1; q.goal = D / 2 * (q.i === 2 ? 1.2 : 1); } }); settle(); pts.forEach(function (q) { H = Math.max(H, q.y + q.r); }); H = Math.round(H + 26); on = now;
			svg.setAttribute('width', W); svg.setAttribute('height', H);
			var talk = 0; stage.style.setProperty('--h', H + 'px'); beads.forEach(function (x) { talk = Math.max(talk, x.p.offsetHeight); }); stage.style.height = H + talk + 'px';
			if (on > -1) { pick(on); settle(); draw(); }
		}
		/* Air drag, and a top speed so that a hard pull never whips the strand over the heading */
		function slow(v) { return Math.max(-5, Math.min(5, v * .986)); }
		function step() {
			var i, k, a, b, dx, dy, len, w, g = 2600 * STEP * STEP, n = pts.length;
			for (i = 0; i < n; i++) { a = pts[i]; a.r += (a.goal - a.r) * .06; if (!a.w || a === held) continue; dx = slow(a.x - a.px); dy = slow(a.y - a.py); a.px = a.x; a.py = a.y; a.x += dx; a.y += dy + g; }
			if (held) { held.px = held.x; held.py = held.y; held.x += (held.tx - held.x) * .22; held.y += (held.ty - held.y) * .22; }
			for (k = 0; k < 36; k++) for (var z = 0; z < n - 1; z++) {
				i = k % 2 ? n - 2 - z : z; a = pts[i]; b = pts[i + 1]; dx = b.x - a.x; dy = b.y - a.y; len = Math.sqrt(dx * dx + dy * dy) || 1;
				var wa = a === held ? .02 : a.w, wb = b === held ? .02 : b.w; w = wa + wb; if (!w) continue; len = (len - a.r - b.r) / len / w; a.x += dx * len * wa; a.y += dy * len * wa; b.x -= dx * len * wb; b.y -= dy * len * wb;
			}
		}
		function draw() {
			var path = '';
			pts.forEach(function (q, i) {
				path += (i ? 'L' : 'M') + q.x.toFixed(1) + ' ' + q.y.toFixed(1);
				if (q.el) q.el.setAttribute('transform', 'translate(' + q.x.toFixed(2) + ' ' + q.y.toFixed(2) + ')');
				else {
					q.bead.b.style.transform = 'translate(' + (q.x - D / 2).toFixed(2) + 'px,' + (q.y - D / 2).toFixed(2) + 'px) scale(' + (q.r * 2 / D).toFixed(4) + ')';
					/* The words keep under their bead, but never leave the page */
					if (q.i === on) { var half = q.bead.p.offsetWidth / 2, x = Math.max(half + 48, Math.min(W - half - 48, q.x)); q.bead.p.style.transform = 'translateX(' + (x - half).toFixed(1) + 'px)'; }
				}
			});
			line.setAttribute('d', path);
		}
		function frame(t) {
			raf = 0; bank = Math.min(bank + (last ? (t - last) / 1000 : STEP), .05); last = t; var most = 0;
			while (bank >= STEP) { step(); bank -= STEP; }
			pts.forEach(function (q) { most = Math.max(most, Math.abs(q.x - q.px), Math.abs(q.y - q.py), Math.abs(q.goal - q.r)); }); draw();
			still = most < .035 && !held ? still + 1 : 0; if (still < 20 && seen) raf = requestAnimationFrame(frame);
		}
		function wake() { still = 0; if (!raf && seen && pts.length && !calm) { last = 0; raf = requestAnimationFrame(frame); } }

		beads.forEach(function (x, i) {
			x.b.addEventListener('click', function () { if (W || on !== i) pick(i); else pick(-1); });
			x.b.addEventListener('pointerdown', function (e) {
				if (!W || e.button) return; if (on !== i) pick(i); if (calm) return;
				var q = pts.filter(function (z) { return z.bead === x; })[0], r = stage.getBoundingClientRect(); held = q; q.ox = q.x - (e.clientX - r.left); q.oy = q.y - (e.clientY - r.top); q.tx = q.x; q.ty = q.y; x.b.setPointerCapture(e.pointerId); box.classList.add('is-held'); wake();
			});
			x.b.addEventListener('pointermove', function (e) { if (!held || held.bead !== x) return; var r = stage.getBoundingClientRect(); held.tx = Math.max(D / 2, Math.min(W - D / 2, e.clientX - r.left + held.ox)); held.ty = Math.max(D * .3, Math.min(H - D * .5, e.clientY - r.top + held.oy));
				/* No further than the strand can reach from either end */
				var at = pts.indexOf(held), reach = [0, 0]; pts.forEach(function (q, k) { reach[k < at ? 0 : 1] += k === at ? 0 : q.goal * 2; });
				for (var k = 0; k < 6; k++) [0, W].forEach(function (ex, z) { var dx = held.tx - ex, dy = held.ty - top, len = Math.hypot(dx, dy), max = (reach[z] + held.goal) * .985; if (len > max) { held.tx = ex + dx / len * max; held.ty = top + dy / len * max; } });
				wake(); });
			['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (n) { x.b.addEventListener(n, function () { if (held && held.bead === x) { held = null; box.classList.remove('is-held'); wake(); } }); });
		});
		/* A pointer passing over the strand sets it swinging */
		stage.addEventListener('pointermove', function (e) {
			if (!W || held || calm || e.pointerType !== 'mouse') return; var r = stage.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top, hit = false;
			pts.forEach(function (q) { if (!q.w) return; var far = Math.hypot(q.x - x, q.y - y); if (far < q.r + 14) { hit = true; var push = q.bead ? .035 : .07; q.px -= Math.max(-30, Math.min(30, e.movementX)) * push; q.py -= Math.max(-30, Math.min(30, e.movementY)) * push; } });
			if (hit) wake();
		});
		new IntersectionObserver(function (en) { seen = en[0].isIntersecting; if (seen) wake(); else { cancelAnimationFrame(raf); raf = 0; } }).observe(stage);
		var wasW = 0; window.addEventListener('resize', function () { if (window.innerWidth !== wasW) { wasW = window.innerWidth; build(); } });
		on = 0; pick(0); build(); if (document.fonts) document.fonts.ready.then(build);
	});

	/* The wheel of pillars */
	$$('[data-wheel]').forEach(function (w) {
		var svg = $('.wheel', w), spin = $('[data-spin]', w), rays = $('[data-rays]', w), big = $('[data-big]', w), mark = $('[data-mark]', w), autoBtn = $('[data-auto-spin]', w);
		var segs = $$('.seg', w), tabs = $$('.seg-tab', w), pils = $$('.pil', w), N = segs.length, step = 360 / N;
		var wide = matchMedia('(min-width:900px)'), at = function () { return wide.matches ? 0 : 90; };
		var ang = at(), goal = ang, vel = 0, on = 0, raf = 0, last = 0, held = null, auto = !calm, near = false, seen = false, timer = 0;
		function draw() {
			spin.setAttribute('transform', 'rotate(' + ang.toFixed(2) + ')');
			rays.setAttribute('transform', 'rotate(' + (-ang * .6).toFixed(2) + ')');
			tabs.forEach(function (t, i) { var a = (ang + i * step) * Math.PI / 180; t.setAttribute('transform', 'translate(' + (352 * Math.cos(a)).toFixed(1) + ' ' + (352 * Math.sin(a)).toFixed(1) + ')'); });
		}
		function show(i) {
			if (i === on && pils[i].classList.contains('is-on') && segs[i].classList.contains('is-on')) return; on = i;
			segs.forEach(function (s, k) { s.classList.toggle('is-on', k === i); });
			tabs.forEach(function (t, k) { t.setAttribute('aria-selected', k === i); t.setAttribute('tabindex', k === i ? 0 : -1); });
			pils.forEach(function (x, k) { x.classList.toggle('is-on', k === i); });
			big.setAttribute('d', $('.seg-icon', tabs[i]).getAttribute('d'));
		}
		/* A spring carries the wheel to its goal; everything rests once it arrives */
		function run() { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } }
		function tick(t) {
			var gone = Math.min(.5, (t - last) / 1000), dt; last = t; raf = 0; /* small steps, so a slow phone finishes as fast as a quick one */
			for (; gone > 0; gone -= .016) { dt = Math.min(.016, gone); vel += ((goal - ang) * 38 - vel * 9.5) * dt; ang += vel * dt; }
			if (Math.abs(goal - ang) < .05 && Math.abs(vel) < .5) { ang = goal; vel = 0; draw(); return; }
			draw(); raf = requestAnimationFrame(tick);
		}
		function go(i, turns) {
			i = (i % N + N) % N; var g = at() - i * step;
			g += Math.round((ang - g) / 360) * 360; if (turns) g += 360 * turns; goal = g; show(i);
			if (calm) { ang = goal; draw(); } else run();
		}
		function nearest(a) { return ((Math.round((at() - a) / step) % N) + N) % N; }
		function stop() { auto = false; autoBtn.textContent = T('Play'); }
		var turn = function (e) { var r = svg.getBoundingClientRect(); return Math.atan2(e.clientY - r.top - r.height / 2, e.clientX - r.left - r.width / 2) * 180 / Math.PI; };
		svg.addEventListener('pointerdown', function (e) {
			if (e.button) return; held = { a: turn(e), x: e.clientX, y: e.clientY, moved: 0, v: 0, t: e.timeStamp, seg: e.target.closest('.seg') };
			try { svg.setPointerCapture(e.pointerId); } catch (x) {}
		});
		svg.addEventListener('pointermove', function (e) {
			if (!held) { var h = e.target.closest('.seg'); segs.forEach(function (s) { s.classList.toggle('is-hot', s === h); }); svg.style.cursor = h && !h.classList.contains('is-on') ? 'pointer' : ''; return; }
			var a = turn(e), d = a - held.a; d -= Math.round(d / 360) * 360; held.a = a; held.moved = Math.max(held.moved, Math.hypot(e.clientX - held.x, e.clientY - held.y));
			if (held.moved < 6) return;
			if (raf) { cancelAnimationFrame(raf); raf = 0; } svg.classList.add('is-held'); svg.style.cursor = '';
			var dt = Math.max(1, e.timeStamp - held.t) / 1000; held.v = held.v * .6 + d / dt * .4; held.t = e.timeStamp;
			ang += d; goal = ang; vel = 0; draw(); show(nearest(ang));
		});
		var drop = function (e) {
			if (!held) return; var h = held; held = null; svg.classList.remove('is-held');
			if (h.moved < 6) { if (h.seg && e.type === 'pointerup') { stop(); go(+h.seg.dataset.i); } else if (e.type === 'pointerup' && !h.seg) { stop(); go(on + 1); } return; }
			stop(); var flung = e.timeStamp - h.t > 90 ? 0 : Math.max(-900, Math.min(900, h.v)); /* a flick keeps turning, then settles on a pillar */
			var end = ang + flung * .55, i = nearest(end), g = at() - i * step; g += Math.round((end - g) / 360) * 360; goal = g; vel = calm ? 0 : flung; show(i); if (calm) { ang = goal; draw(); } else run();
		};
		svg.addEventListener('pointerup', drop); svg.addEventListener('pointercancel', drop);
		svg.addEventListener('pointerleave', function () { segs.forEach(function (s) { s.classList.remove('is-hot'); }); });
		svg.addEventListener('keydown', function (e) {
			var k = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key], i = k ? on + k : e.key === 'Home' ? 0 : e.key === 'End' ? N - 1 : null;
			if (i === null) return; e.preventDefault(); stop(); go(i); tabs[on].focus({ preventScroll: true });
		});
		$$('[data-go]', w).forEach(function (b) { b.addEventListener('click', function () { stop(); go(on + +b.dataset.go); }); });
		autoBtn.addEventListener('click', function () { auto = !auto; autoBtn.textContent = auto ? T('Pause') : T('Play'); if (auto) go(on + 1); });
		w.addEventListener('pointerenter', function (e) { near = e.pointerType !== 'touch'; }); w.addEventListener('pointerleave', function () { near = false; });
		wide.addEventListener('change', function () { place(); go(on); });
		function place() { mark.setAttribute('transform', 'rotate(' + at() + ')'); }
		if (calm) autoBtn.hidden = true;
		place(); draw(); segs[0].classList.add('is-on');
		if ('IntersectionObserver' in window) new IntersectionObserver(function (en) {
			var v = en[0].isIntersecting; clearInterval(timer);
			if (v && !seen) { seen = true; if (!calm) go(0, -1); }
			if (v && !calm) timer = setInterval(function () { if (auto && !near && !held && !w.contains(d.activeElement)) go(on + 1); }, 5000);
		}, { threshold: .35 }).observe(svg);
	});

	/* Opening film can always be paused, and stays still for people who prefer less motion */
	var film = $('video.hero-media'), pause = $('.hero-pause');
	if (film && pause) {
		var label = function () { pause.textContent = film.paused ? T('Play film') : T('Pause film'); };
		film.addEventListener('play', label); film.addEventListener('pause', label);
		if (matchMedia('(prefers-reduced-motion: reduce)').matches) film.pause();
		pause.addEventListener('click', function () { film.paused ? film.play() : film.pause(); });
	}

	/* Films load only when tapped */
	$$('[data-embed]').forEach(function (a) {
		a.addEventListener('click', function (e) {
			e.preventDefault();
			var f = d.createElement('iframe'); f.src = a.dataset.embed; f.title = a.dataset.title; f.allow = 'autoplay; fullscreen; picture-in-picture'; f.allowFullscreen = true; a.replaceWith(f); f.focus();
		});
	});

	/* Filters that apply as soon as they change */
	$$('form[data-auto]').forEach(function (f) { f.classList.add('is-auto'); f.addEventListener('change', function () { f.submit(); }); });

	/* The people directory */
	var pf = $('[data-filter]');
	if (pf) {
		pf.addEventListener('submit', function (e) { e.preventDefault(); });
		var plain = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ŋ/g, 'n').replace(/ɔ/g, 'o').replace(/ɛ/g, 'e'); };
		var items = $$('.commons li'), run = function () {
			var q = plain($('#f-q').value.trim()), c = $('#f-c').value, br = $('#f-b').value, n = 0;
			items.forEach(function (li) {
				var ok = (!q || plain(li.dataset.s).indexOf(q) > -1) && (!c || li.dataset.c.split('|').indexOf(c) > -1) && (!br || li.dataset.b.split('|').indexOf(br) > -1);
				li.hidden = !ok; if (ok) n++;
				var p = $('.map-point[data-id="' + li.dataset.id + '"]'); if (p) p.classList.toggle('is-other', !ok);
			});
			$('[data-count]').textContent = T(n === 1 ? '%s community' : '%s communities', n); $('[data-none]').hidden = n > 0;
		};
		pf.addEventListener('input', run); run();
	}
	/* Pointing at a name lights up its place on the map, and the other way round */
	$$('.people-in, [data-pair]').forEach(function (area) {
		var pair = function (e) {
			var t = e.target.closest('[data-id]'); $$('.is-on', area).forEach(function (x) { x.classList.remove('is-on'); });
			if (t && e.type !== 'mouseout') $$('[data-id="' + t.dataset.id + '"]', area).forEach(function (x) { x.classList.add('is-on'); });
		};
		['mouseover', 'mouseout', 'focusin'].forEach(function (ev) { area.addEventListener(ev, pair); });
	});

	/* Booking total */
	var book = $('[data-book]');
	if (book) {
		var form = book.form, qty = form.elements.qty, total = $('[data-total]');
		var sum = function () {
			var t = $('input[name=offer]:checked', form); if (!t) return;
			var max = +t.dataset.max; $$('option', qty).forEach(function (o) { o.disabled = o.hidden = +o.value > max; }); if (+qty.value > max) qty.value = max;
			var v = t.dataset.price * qty.value; total.textContent = T('Total: %s', v ? T('UGX %s', v.toLocaleString('en-UG')) : T('free')); book.textContent = v ? book.dataset.paid : book.dataset.free;
		};
		form.addEventListener('change', sum); sum();
		form.addEventListener('submit', function () { setTimeout(function () { book.disabled = true; }, 0); });
		window.addEventListener('pageshow', function () { book.disabled = false; });
	}

	/* Checkout: total with delivery, address only when needed, one click only */
	var sumEl = $('[data-sum]'), box = $('[data-address-box]');
	if (sumEl && box) {
		var dl = function () { var o = $('input[name=delivery]:checked'), v = +sumEl.dataset.sum + +o.dataset.fee; box.hidden = o.dataset.address !== '1'; sumEl.textContent = T('Total: %s', v ? T('UGX %s', v.toLocaleString('en-UG')) : T('free')); };
		$$('input[name=delivery]').forEach(function (i) { i.addEventListener('change', dl); }); dl();
	}
	var once = $('[data-once]');
	if (once) once.form.addEventListener('submit', function () { setTimeout(function () { once.disabled = true; }, 0); });
	var pr = $('[data-print]'); if (pr) pr.addEventListener('click', function () { print(); });

	var sh = $('[data-share]');
	if (sh && navigator.share) { sh.hidden = false; sh.addEventListener('click', function () { navigator.share({ title: d.title, url: location.href }).catch(function () {}); }); }

	/* Quick links on a cord: it hangs from the logo, sways when the pointer brushes past, and settles */
	$$('[data-beads]').forEach(function (box) {
		var li = $$('li', box), NS = 'http://www.w3.org/2000/svg', svg = d.createElementNS(NS, 'svg'), line = d.createElementNS(NS, 'path'), small = [], n = li.length, o = [], v = [], ys = [], X = 34, H = 0, run = 0, last = null, still = matchMedia('(prefers-reduced-motion:reduce)').matches; if (!n) return;
		svg.setAttribute('class', 'cord'); svg.setAttribute('aria-hidden', 'true'); svg.appendChild(line); for (var i = 0; i <= n; i++) { o[i] = v[i] = 0; } /* The last one is the loose end. */
		for (i = 0; i < (n - 1) * 3 + 3; i++) { var c = d.createElementNS(NS, 'circle'); c.setAttribute('r', i % 3 === 1 ? 4.5 : 3.2); c.setAttribute('fill', [hue('ivory'), hue('terracotta'), hue('orange')][(i + (i / 3 | 0)) % 3]); svg.appendChild(c); small.push(c); }
		box.prepend(svg); box.classList.add('is-live');
		function measure() { var b = box.getBoundingClientRect(); H = b.height; X = parseFloat(getComputedStyle(box).getPropertyValue('--bx')) || 34; ys = li.map(function (l) { var r = l.getBoundingClientRect(); return r.top - b.top + r.height / 2; }); ys.push(H); draw(); }
		function draw() {
			if (!H) return; var px = X, py = 0, p = 'M' + X + ' 0', k = 0;
			ys.forEach(function (y, i) {
				var x = X + o[i], m = (py + y) / 2; p += 'C' + px.toFixed(1) + ' ' + m.toFixed(1) + ' ' + x.toFixed(1) + ' ' + m.toFixed(1) + ' ' + x.toFixed(1) + ' ' + y.toFixed(1);
				if (i < n) { $('.bead', li[i]).style.transform = 'translateX(' + o[i].toFixed(1) + 'px)'; for (var j = -1; j < 2; j++) { var gap = y - py, yy = i ? m + j * 10 : y - 34 + j * 10, t = Math.max(0, Math.min(1, (yy - py) / gap)), s = t * t * (3 - 2 * t), e = small[k++]; e.setAttribute('cx', (px + (x - px) * s).toFixed(1)); e.setAttribute('cy', yy.toFixed(1)); e.style.display = i && gap < 58 && j ? 'none' : ''; } }
				px = x; py = y;
			}); line.setAttribute('d', p);
		}
		function tick() {
			var live = false; for (var i = 0; i <= n; i++) { var up = i ? o[i - 1] : 0, down = i < n ? o[i + 1] : o[i]; v[i] = (v[i] + (up + down - 2 * o[i]) * .16 - o[i] * .022) * .935; } for (i = 0; i <= n; i++) { o[i] = Math.max(-15, Math.min(15, o[i] + v[i])); if (Math.abs(o[i]) > .08 || Math.abs(v[i]) > .04) live = true; }
			if (!live) { for (i = 0; i <= n; i++) o[i] = v[i] = 0; } draw(); run = live ? requestAnimationFrame(tick) : 0;
		}
		function push(y, f) { if (still) return; ys.forEach(function (q, i) { var g = (q - y) / 70; v[i] += f * Math.exp(-g * g); }); if (!run) run = requestAnimationFrame(tick); }
		measure(); addEventListener('resize', measure); addEventListener('load', measure); if (d.fonts) d.fonts.ready.then(measure);
		box.addEventListener('pointermove', function (e) { if (last !== null && !e.target.closest('.bead-peek')) push(e.clientY - box.getBoundingClientRect().top, Math.max(-3, Math.min(3, (e.clientX - last) * .16))); last = e.clientX; }); box.addEventListener('pointerleave', function () { last = null; });
		li.forEach(function (l, i) { l.addEventListener('focusin', function () { push(ys[i], 2); }); });
	});
})();
