/* İki adımlı doğrulama: altı haneli kod kutuları, QR, yedek kodları indir / yazdır / kopyala. */
(function () {
	'use strict';
	var M = window.erinayIkiAdim || {};
	document.documentElement.classList.add('eia-js');

	Array.prototype.forEach.call(document.querySelectorAll('[data-eia-kutular]'), function (k) {
		var inp = k.querySelector('input');
		var haneler = k.querySelectorAll('.eia-haneler span');
		var f = inp.form;
		var gitti = false;
		function ciz() {
			var v = inp.value.replace(/\D/g, '').slice(0, 6);
			if (v !== inp.value) { inp.value = v; }
			var odak = document.activeElement === inp;
			Array.prototype.forEach.call(haneler, function (s, i) {
				s.textContent = v.charAt(i);
				s.classList.toggle('is-aktif', odak && (i === v.length || (v.length === 6 && i === 5)));
			});
			k.classList.remove('is-hata');
			if (v.length < 6) { gitti = false; return; }
			if (k.hasAttribute('data-otomatik') && !gitti && f) {
				gitti = true;
				var b = f.querySelector('button[type="submit"][value="kod"], button[type="submit"][value="kur"], button[type="submit"][value="kur_eposta"]');
				if (f.requestSubmit) { f.requestSubmit(b || undefined); } else if (b) { b.click(); } else { f.submit(); }
			}
		}
		['input', 'focus', 'blur', 'keyup', 'click'].forEach(function (e) { inp.addEventListener(e, ciz); });
		ciz();
		if (document.getElementById('login_error')) { k.classList.add('is-hata'); }
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-eia-qr]'), function (el) {
		if (!window.QRCodeStyling) { return; }
		new window.QRCodeStyling({
			width: 180,
			height: 180,
			type: 'svg',
			margin: 0,
			data: el.getAttribute('data-eia-qr'),
			qrOptions: { errorCorrectionLevel: 'M' },
			dotsOptions: { type: 'square', color: '#111111' },
			cornersSquareOptions: { type: 'square', color: '#111111' },
			cornersDotOptions: { type: 'square', color: '#111111' },
			backgroundOptions: { color: '#ffffff' }
		}).append(el);
	});

	function bildir(b, metin) {
		var eski = b.getAttribute('data-eski') || b.innerHTML;
		b.setAttribute('data-eski', eski);
		b.textContent = metin;
		setTimeout(function () { b.innerHTML = eski; }, 1800);
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-eia-kopyala], [data-eia-indir], [data-eia-yazdir]');
		if (!b) { return; }
		e.preventDefault();
		if (b.hasAttribute('data-eia-kopyala')) {
			var t = b.getAttribute('data-eia-kopyala');
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(t).then(function () { bildir(b, M.kopyalandi); });
			} else {
				var a = document.createElement('textarea');
				a.value = t;
				document.body.appendChild(a);
				a.select();
				try { document.execCommand('copy'); bildir(b, M.kopyalandi); } catch (x) { /* yok */ }
				document.body.removeChild(a);
			}
		} else if (b.hasAttribute('data-eia-indir')) {
			var blob = new Blob([b.getAttribute('data-eia-indir')], { type: 'text/plain;charset=utf-8' });
			var l = document.createElement('a');
			l.href = URL.createObjectURL(blob);
			l.download = b.getAttribute('data-ad') || 'backup-codes.txt';
			document.body.appendChild(l);
			l.click();
			document.body.removeChild(l);
			bildir(b, M.indirildi);
		} else {
			window.print();
		}
	});
})();
