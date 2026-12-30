(function () {
	var d = document, base = d.body.dataset.base, csrf = d.body.dataset.csrf;
	var m = d.querySelector('.menu'), side = d.getElementById('side');
	if (m) m.addEventListener('click', function () { var o = side.classList.toggle('is-open'); m.setAttribute('aria-expanded', o); d.body.style.overflow = o ? 'hidden' : ''; });
	var dirty = false, form = d.querySelector('form.edit,form.pedit');
	if (form) {
		form.addEventListener('input', function () { dirty = true; }); form.addEventListener('submit', function () { dirty = false; });
		window.addEventListener('beforeunload', function (e) { if (dirty) e.preventDefault(); });
	}
	d.addEventListener('click', function (e) {
		var t = e.target.closest('button'); if (!t) return;
		if (t.dataset.confirm && !confirm(t.dataset.confirm)) { e.preventDefault(); return; }
		if ('add' in t.dataset) {
			var body = t.previousElementSibling.querySelector('tbody'), tpl = body.querySelector('.tpl'), r = tpl.cloneNode(true), n = 'n' + Date.now();
			r.hidden = false; r.classList.remove('tpl'); r.querySelectorAll('input').forEach(function (i) { i.disabled = false; i.name = i.name.replace('[NEW]', '[' + n + ']'); });
			body.insertBefore(r, tpl); r.querySelector('input[type=text]').focus(); dirty = true;
		}
		if ('del' in t.dataset) { t.closest('tr').remove(); dirty = true; }
		if ('clear' in t.dataset) { var b = t.closest('.pick'); b.querySelector('input').value = ''; b.querySelector('.pick-list').textContent = ''; dirty = true; changed(b); }
		if ('pick' in t.dataset) choose(t.closest('.pick'));
	});
	function changed(el) { el.dispatchEvent(new Event('input', { bubbles: true })); }
	function choose(box) {
		var many = box.dataset.kind === 'gallery', priv = box.dataset.kind === 'private', input = box.querySelector('input'), picked = many && input.value ? input.value.split(',') : [], known = {};
		var dlg = d.createElement('dialog');
		dlg.innerHTML = '<h2>Choose a file</h2><p><label for="up">Upload a new one</label><input type="file" id="up"></p>' + (priv ? '' : '<p><label for="up-alt">What the picture shows, for people who cannot see it</label><input id="up-alt"></p><p><label for="up-cap">Caption: names, community and photographer</label><input id="up-cap"></p>') + '<p><button type="button" class="btn btn--line" id="up-go">Upload</button> <span role="alert" id="up-msg"></span></p><div class="choices"></div><p><button type="button" class="btn" id="use">Use this</button> <button type="button" class="plain" id="no">Close</button></p>';
		d.body.appendChild(dlg); dlg.showModal();
		var list = dlg.querySelector('.choices'), say = dlg.querySelector('#up-msg');
		function add(x, first) {
			known[x.id] = x; var b = d.createElement('button'); b.type = 'button'; b.setAttribute('aria-pressed', picked.indexOf(String(x.id)) > -1); b.title = x.title;
			if (x.image) { var i = d.createElement('img'); i.src = x.image; i.alt = x.title; b.appendChild(i); } else b.textContent = x.title;
			b.addEventListener('click', function () {
				var id = String(x.id), at = picked.indexOf(id);
				if (many) { at > -1 ? picked.splice(at, 1) : picked.push(id); b.setAttribute('aria-pressed', at < 0); }
				else { picked = [id]; list.querySelectorAll('button').forEach(function (o) { o.setAttribute('aria-pressed', o === b); }); }
			});
			first ? list.prepend(b) : list.appendChild(b); return b;
		}
		fetch(base + '/admin/media?as=json' + (priv ? '&private=1' : '')).then(function (r) { return r.json(); }).then(function (a) { a.forEach(function (x) { add(x); }); });
		dlg.querySelector('#up-go').addEventListener('click', function () {
			var f = dlg.querySelector('#up').files[0]; if (!f) { say.textContent = 'Choose a file first.'; return; }
			var fd = new FormData(); fd.append('file', f); fd.append('csrf', csrf); if (priv) fd.append('private', 1); else { fd.append('alt', dlg.querySelector('#up-alt').value); fd.append('caption', dlg.querySelector('#up-cap').value); }
			say.textContent = 'Uploading…';
			fetch(base + '/admin/media?as=json', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (x) { if (x.error) { say.textContent = x.error; return; } say.textContent = 'Uploaded.'; add(x, true).click(); }).catch(function () { say.textContent = 'The upload did not finish. The file may be too large.'; });
		});
		dlg.querySelector('#use').addEventListener('click', function () {
			if (picked.length) {
				input.value = picked.join(','); var out = box.querySelector('.pick-list'); out.textContent = '';
				picked.forEach(function (id) { var x = known[id]; if (!x) return; var s = d.createElement('span'); if (x.image) { var i = d.createElement('img'); i.src = x.image; i.alt = x.title; s.appendChild(i); } else s.textContent = x.title; out.appendChild(s); }); dirty = true; changed(box);
			}
			dlg.close();
		});
		dlg.querySelector('#no').addEventListener('click', function () { dlg.close(); });
		dlg.addEventListener('close', function () { dlg.remove(); });
	}

	/* Signing in: the sun lights as the form is filled in */
	var door = d.querySelector('[data-door]');
	if (door) (function () {
		var ins = Array.prototype.slice.call(door.querySelectorAll('.door-field input')), rays = Array.prototype.slice.call(door.querySelectorAll('.door-sun .ray')).filter(function (r) { r._a = +r.dataset.a || 360; return r._a > 175; }).sort(function (a, b) { return a._a - b._a; }), pass = d.getElementById('p'), caps = d.getElementById('caps');
		function part(i) { var v = i.value; if (!v) return i.matches(':autofill') ? 1 : 0; return i.type === 'email' ? (/^\S+@\S+\.\S{2,}$/.test(v) ? 1 : Math.min(.8, v.length / 24)) : i.id === 'c' ? Math.min(1, v.replace(/\D/g, '').length / 6) : Math.min(1, v.length / 8); }
		function draw() { var n = 0; ins.forEach(function (i) { try { n += part(i); } catch (x) { n += i.value ? 1 : 0; } }); n /= ins.length; rays.forEach(function (r, i) { r.classList.toggle('is-lit', i < Math.round(n * rays.length)); }); door.classList.toggle('is-ready', n > .99); }
		door.addEventListener('input', draw); door.addEventListener('change', draw); draw(); [200, 700, 1500].forEach(function (t) { setTimeout(draw, t); });
		if (pass) {
			pass.dataset.pass = ''; var eye = d.createElement('button'); eye.type = 'button'; eye.className = 'door-eye'; eye.textContent = 'Show'; eye.setAttribute('aria-label', 'Show the password'); pass.after(eye);
			eye.addEventListener('click', function () { var on = pass.type === 'password'; pass.type = on ? 'text' : 'password'; eye.textContent = on ? 'Hide' : 'Show'; eye.setAttribute('aria-label', on ? 'Hide the password' : 'Show the password'); pass.focus(); });
			['keydown', 'keyup'].forEach(function (k) { pass.addEventListener(k, function (e) { if (e.getModifierState) caps.hidden = !e.getModifierState('CapsLock'); }); }); pass.addEventListener('blur', function () { caps.hidden = true; });
		}
		door.querySelector('form').addEventListener('submit', function () { if (pass) pass.type = 'password'; var b = door.querySelector('.btn--wide'); b.textContent = 'Signing in…'; });
		window.addEventListener('pageshow', function (e) { if (e.persisted) door.querySelector('.btn--wide').textContent = 'Sign in'; });
		if (door.querySelector('.msg--error')) door.classList.add('is-wrong');
	})();

	/* The page editor */
	var ed = d.querySelector('form.pedit');
	if (ed) (function () {
		var box = ed.querySelector('.psecs'), frame = ed.querySelector('.frame'), view = ed.querySelector('iframe'), state = ed.querySelector('.state'), order = ed.elements.order, at = ed.elements.at, wide = 1280, timer = 0, busy = false, again = false, now = '', home = view.getAttribute('src');
		function secs() { return Array.prototype.slice.call(box.children); }
		function open(s, on, quiet) { if (!s) return; var b = s.querySelector('.psec-name'), p = s.querySelector('.psec-in'); if (on) secs().forEach(function (o) { if (o !== s) open(o, false, true); }); b.setAttribute('aria-expanded', on); p.hidden = !on; if (on) { at.value = s.dataset.sec; if (!quiet) look(s.dataset.sec); } }
		/* On a wide screen the list of sections scrolls by itself; the page stays still */
		function reach(s) { var side = ed.querySelector('.pedit-side'); if (window.matchMedia('(min-width:1180px)').matches) { window.scrollTo(0, 0); side.scrollTop += s.getBoundingClientRect().top - side.getBoundingClientRect().top - 6; } else s.scrollIntoView({ block: 'start' }); }
		function rank() { var l = secs(); order.value = l.map(function (s) { return s.dataset.sec; }).join(','); l.forEach(function (s, i) { var u = s.querySelector(':scope>header [data-secup]'), n = s.querySelector(':scope>header [data-secdown]'); if (u) u.disabled = i === 0 || l[i - 1].classList.contains('is-pinned'); if (n) n.disabled = i === l.length - 1; var c = s.querySelector(':scope>header [data-show]'); s.classList.toggle('is-off', !!c && !c.checked); }); }
		function lists() { ed.querySelectorAll('.plist').forEach(function (l) { var k = l.querySelector('.pitems').children, more = l.querySelector('[data-more]'); Array.prototype.forEach.call(k, function (i, n) { i.querySelector('[data-up]').disabled = !n; i.querySelector('[data-down]').disabled = n === k.length - 1; var g = i.querySelector('[data-gone]'); if (g) g.disabled = k.length <= +l.dataset.min && !!+l.dataset.min && l.dataset.min !== '1'; }); if (more) more.disabled = k.length >= +l.dataset.max; }); }
		function data() { rank(); var f = new FormData(ed); secs().forEach(function (s) { if (s.classList.contains('is-off')) f.append('off[]', s.dataset.sec); }); return f; }
		/* The preview: send the draft, then load the page with it */
		function touch() { dirty = true; state.textContent = 'Not saved yet'; state.classList.add('is-new'); clearTimeout(timer); timer = setTimeout(draft, 650); }
		function draft() {
			if (busy) { again = true; return; } busy = true; var f = data(); f.append('do', 'draft');
			fetch(ed.action, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { if (r.status !== 204) throw 0; now = at.value || now; view.src = home.replace(/[?].*$/, '') + '?preview=1&n=' + Date.now(); }).catch(function () { state.textContent = 'The preview could not update. Your changes are still here.'; }).then(function () { busy = false; if (again) { again = false; draft(); } });
		}
		function look(name) { now = name; try { var doc = view.contentDocument, t = doc && doc.querySelector('[data-sec$=".' + name + '"]'); if (!t && /^x/.test(name)) t = doc.getElementById(name); if (t) { t.scrollIntoView({ block: 'start', behavior: 'instant' }); view.contentWindow.scrollBy(0, -84); } } catch (x) {} }
		view.addEventListener('load', function () { try { var w = view.contentWindow, doc = view.contentDocument; if (now) { look(now); setTimeout(function () { look(now); }, 350); } doc.addEventListener('click', function (e) { var a = e.target.closest('a,button[type=submit],form button:not([type=button])'); if (a) e.preventDefault(); var t = e.target.closest('[data-sec]'), s = t && d.getElementById(t.dataset.sec.split('.')[1]); if (s && t.dataset.sec.split('.')[0] === ed.action.split('/').pop()) { open(s, true, true); reach(s); } }, true); doc.addEventListener('submit', function (e) { e.preventDefault(); }, true); } catch (x) {} });
		function size() { var W = frame.clientWidth, H = frame.clientHeight, k = Math.min(1, W / wide), x = wide * k < W ? (W - wide * k) / 2 : 0; view.style.width = wide + 'px'; view.style.height = H / k + 'px'; view.style.transform = 'translateX(' + x + 'px) scale(' + k + ')'; }
		ed.querySelectorAll('[data-size]').forEach(function (b) { b.addEventListener('click', function () { wide = +b.dataset.size; ed.querySelectorAll('[data-size]').forEach(function (o) { o.setAttribute('aria-pressed', o === b); }); size(); setTimeout(function () { look(now); }, 200); }); }); window.addEventListener('resize', size); size(); if (frame.clientWidth < 600) ed.querySelector('[data-size="390"]').click();
		/* Original wording, and colours that are hard to read */
		function orig(p) { if (!p || !('orig' in p.dataset)) return; var i = p.querySelector('[name]'), b = p.querySelector('[data-back]'); b.hidden = i.value.trim().toLowerCase() === p.dataset.orig.trim().toLowerCase(); }
		function lum(h) { var c = [1, 3, 5].map(function (i) { var v = parseInt(h.substr(i, 2), 16) / 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; }
		function hues() { ed.querySelectorAll('.hue').forEach(function (h) { var v = h.querySelector('[type=text]').value, on = h.dataset.on, o = on === 'white' ? '#FFFFFF' : (ed.querySelector('[name$="[' + on + ']"]') || {}).value || '#24130C', say = h.parentNode.querySelector('.hue-say'), ok = /^#[0-9a-f]{6}$/i.test(v); if (ok && /^#[0-9a-f]{6}$/i.test(o)) { var a = lum(v), b = lum(o), r = (Math.max(a, b) + .05) / (Math.min(a, b) + .05); say.hidden = r >= 4.5; say.textContent = 'Words will be hard to read with this colour. Choose a ' + (on === 'white' ? 'darker' : 'lighter') + ' one.'; } else { say.hidden = false; say.textContent = 'Enter a colour code such as #FF9528.'; } }); }
		ed.addEventListener('input', function (e) {
			var t = e.target, h = t.closest('.hue'); if (h) { if (t.type === 'color') h.querySelector('[type=text]').value = t.value.toUpperCase(); else if (/^#[0-9a-f]{6}$/i.test(t.value)) h.querySelector('[type=color]').value = t.value; hues(); }
			if (t.dataset.col) { var it = t.closest('details.pitem'); if (it && it.dataset.label === t.dataset.col) it.querySelector('summary b').textContent = t.value || 'Untitled'; }
			if (/^x\[\w+\]\[title\]$/.test(t.name || '')) t.closest('.psec').querySelector('.psec-name b').textContent = t.value || 'Your own section';
			orig(t.closest('.pf')); if (t.matches('[data-show]')) rank(); touch();
		});
		ed.addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (!b) return; var s = b.closest('.psec'), it = b.closest('.pitem'), l = b.closest('.plist');
			if (b.classList.contains('psec-name')) { open(s, b.getAttribute('aria-expanded') !== 'true'); return; }
			if ('up' in b.dataset || 'down' in b.dataset) { e.preventDefault(); if ('up' in b.dataset) it.previousElementSibling.before(it); else it.nextElementSibling.after(it); lists(); b.focus(); touch(); }
			if ('gone' in b.dataset) { e.preventDefault(); it.remove(); lists(); touch(); }
			if ('more' in b.dataset) { var n = l.querySelector('template').content.firstElementChild.cloneNode(true), k = Date.now(); n.querySelectorAll('[name]').forEach(function (i) { i.name = i.name.replace('[NEW]', '[' + k + ']'); }); l.querySelector('.pitems').appendChild(n); lists(); n.querySelector('input,textarea').focus(); }
			if ('back' in b.dataset) { var p = b.closest('.pf'), i = p.querySelector('[name]'); i.value = p.dataset.orig; var c = p.querySelector('[type=color]'); if (c) { c.value = i.value; } changed(i); i.focus(); }
			if ('secup' in b.dataset) { s.previousElementSibling.before(s); now = s.dataset.sec; rank(); b.focus(); touch(); }
			if ('secdown' in b.dataset) { s.nextElementSibling.after(s); now = s.dataset.sec; rank(); b.focus(); touch(); }
			if ('secgone' in b.dataset && confirm('Remove this section?')) { s.remove(); rank(); touch(); }
			if ('addsec' in b.dataset) { var id = 'x' + Math.random().toString(36).slice(2, 8), t = d.createElement('div'); t.innerHTML = ed.querySelector('[data-newsec]').innerHTML.replace(/NEWSEC/g, id); var x = t.firstElementChild; box.appendChild(x); rank(); open(x, true, true); now = id; x.querySelector('.psec-in input').focus(); }
		});
		ed.addEventListener('submit', function (e) { rank(); secs().forEach(function (s) { if (s.classList.contains('is-off')) { var i = d.createElement('input'); i.type = 'hidden'; i.name = 'off[]'; i.value = s.dataset.sec; ed.appendChild(i); } }); state.textContent = 'Saving…'; dirty = false; });
		ed.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
		ed.querySelectorAll('[data-orig]').forEach(orig); hues(); rank(); lists();
		var first = d.getElementById(location.hash.slice(1)); if (first && first.classList.contains('psec')) { open(first, true, true); now = first.dataset.sec; setTimeout(function () { reach(first); }, 60); window.addEventListener('load', function () { reach(first); }); } else open(secs()[0], true, true);
		if (d.querySelector('.msg--ok')) state.textContent = 'Saved';
	})();
})();
