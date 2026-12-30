(function () {
	var $ = function (id) { return document.getElementById(id); };
	var video = $('video'), out = $('result'), busy = false, last = '', lastAt = 0;
	var canvas = document.createElement('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
	function show(ok, title, text) {
		out.className = 'result ' + (ok === null ? '' : ok ? 'ok' : 'no');
		out.textContent = title;
		if (text) { var s = document.createElement('small'); s.textContent = text; out.appendChild(s); }
	}
	function check(code) {
		if (!$('event').value) { show(false, 'Choose the event first'); return; }
		busy = true;
		var fd = new FormData(); fd.append('csrf', document.body.dataset.csrf); fd.append('code', code); fd.append('event', $('event').value);
		fetch(document.body.dataset.base + '/admin/scan/check', { method: 'POST', body: fd })
			.then(function (r) { if (!r.ok) throw 0; return r.json(); })
			.then(function (r) { show(r.ok, r.title, r.text); if (navigator.vibrate) navigator.vibrate(r.ok ? 80 : [80, 60, 80]); })
			.catch(function () { show(false, 'Could not check this ticket', 'Check the internet connection or sign in again, then scan once more.'); last = ''; })
			.then(function () { setTimeout(function () { busy = false; }, 900); });
	}
	function tick() {
		if (video.readyState >= 2 && !busy) {
			var w = 480, h = Math.round(w * video.videoHeight / video.videoWidth);
			canvas.width = w; canvas.height = h; ctx.drawImage(video, 0, 0, w, h);
			var q = jsQR(ctx.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'dontInvert' });
			// The same code held in view is not a second scan.
			if (q && q.data && (q.data !== last || Date.now() - lastAt > 6000)) { last = q.data; lastAt = Date.now(); check(q.data); }
			else if (q) { lastAt = Date.now(); }
		}
		setTimeout(tick, 150);
	}
	$('start').addEventListener('click', function () {
		if (!navigator.mediaDevices) { show(false, 'The camera needs a secure (https) address', 'Type the code instead.'); return; }
		navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
			video.srcObject = s; video.hidden = false; video.play(); $('start').hidden = true; show(null, 'Point the camera at the QR code'); tick();
		}).catch(function () { show(false, 'No camera access', 'Allow the camera in your browser, or type the code instead.'); });
	});
	$('manual').addEventListener('submit', function (e) { e.preventDefault(); if ($('code').value.trim()) check($('code').value); $('code').value = ''; });
})();
