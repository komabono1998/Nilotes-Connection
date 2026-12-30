/* For signed-in staff: an Edit button on every section that has its own editor. */
(function () {
	var d = document, bar = d.querySelector('[data-staff]'); if (!bar) return;
	if (window.top !== window.self) { bar.hidden = true; bar.style.display = 'none'; d.documentElement.classList.add('is-previewed'); return; }
	d.querySelectorAll('[data-sec]').forEach(function (s) {
		var k = s.dataset.sec.split('.'), a = d.createElement('a'); a.className = 'staff-edit'; a.href = bar.dataset.base + k[0] + '#' + k[1]; a.textContent = 'Edit';
		var h = s.querySelector('h1,h2'); if (h) a.setAttribute('aria-label', 'Edit the section “' + h.textContent.trim() + '”');
		if (getComputedStyle(s).position === 'static') s.style.position = 'relative'; s.appendChild(a);
	});
})();
