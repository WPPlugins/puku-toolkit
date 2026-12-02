/* Puku iletişim formu: sayfa yenilenmeden gönderir, hataları alanın altında gösterir. */
(function () {
	'use strict';
	var v = window.erinayForm || {};
	var acilis = Date.now();

	function hatalariSil(f) {
		Array.prototype.forEach.call(f.querySelectorAll('.pkf-hatali'), function (x) { x.classList.remove('pkf-hatali'); });
		Array.prototype.forEach.call(f.querySelectorAll('.pkf-hata-m, .pkf-hata'), function (x) { x.parentNode.removeChild(x); });
	}

	function genelHata(f, metin) {
		var p = document.createElement('p');
		p.className = 'pkf-hata';
		p.setAttribute('role', 'alert');
		p.textContent = metin;
		var alt = f.querySelector('.pkf-alt');
		alt.parentNode.insertBefore(p, alt);
	}

	function hataGoster(f, j) {
		var ilk = null;
		var alanlar = (j && j.alanlar) || {};
		Object.keys(alanlar).forEach(function (k) {
			var ad = k === 'pk_kvkk' ? 'pk_kvkk' : 'pk[' + k + ']';
			var el = f.querySelector('[name="' + ad + '"]');
			if (!el) { return; }
			var kap = el.closest('.pkf-alan, .pkf-cumle') || el.parentNode;
			kap.classList.add('pkf-hatali');
			var m = document.createElement('span');
			m.className = 'pkf-hata-m';
			m.textContent = alanlar[k];
			kap.appendChild(m);
			if (!ilk) { ilk = el; }
		});
		genelHata(f, (j && j.mesaj) || v.baglanti);
		if (ilk) { ilk.focus(); }
	}

	function basari(f, metin) {
		var m = f.querySelector('.pkf-sonuc-metin');
		if (metin) { m.textContent = metin; }
		f.classList.add('pkf-tamam');
		var r = f.getBoundingClientRect();
		if (r.top < 0 || r.top > window.innerHeight) { f.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
	}

	/* reCAPTCHA v3 kullanılıyorsa jetonu gönderimden hemen önce al. */
	function jetonAl(f) {
		var inp = f.querySelector('input.erinay-bot-v3');
		if (!inp || !window.grecaptcha) { return Promise.resolve(); }
		return new Promise(function (tamam) {
			window.grecaptcha.ready(function () {
				window.grecaptcha.execute(inp.getAttribute('data-site'), { action: inp.getAttribute('data-eylem') || 'iletisim' })
					.then(function (t) { inp.value = t; tamam(); }, function () { tamam(); });
			});
		});
	}

	function botSifirla(f) {
		try {
			var ts = f.querySelector('.cf-turnstile');
			if (ts && window.turnstile) { window.turnstile.reset(ts); }
			if (f.querySelector('.g-recaptcha') && window.grecaptcha && window.grecaptcha.reset) { window.grecaptcha.reset(); }
		} catch (e) { /* kutu yoksa önemli değil */ }
	}

	function kur(f) {
		// Bot koruması betiği v3 jetonu için formu kendisi göndermesin; burada alınıyor.
		if (f.querySelector('input.erinay-bot-v3')) { f.setAttribute('data-erinay-bot', 'hazir'); }

		var yeni = f.querySelector('.pkf-yeni');
		if (yeni) {
			yeni.addEventListener('click', function () {
				f.classList.remove('pkf-tamam');
				var ilk = f.querySelector('.pkf-govde input:not([type=hidden]):not([tabindex="-1"]), .pkf-govde textarea, .pkf-govde select');
				if (ilk) { ilk.focus(); }
			});
		}

		f.addEventListener('submit', function (e) {
			e.preventDefault();
			if (f.getAttribute('data-gidiyor')) { return; }
			hatalariSil(f);
			var t = f.querySelector('[name="pk_t"]');
			if (t) { t.value = String(Date.now() - acilis); }
			if (String(v.onizleme) === '1') {
				basari(f);
				return;
			}
			var d = f.querySelector('.pkf-dugme');
			var yazi = d.textContent;
			d.disabled = true;
			d.textContent = v.gonderiliyor || '…';
			f.setAttribute('data-gidiyor', '1');
			jetonAl(f).then(function () {
				return fetch(v.rest, { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { Accept: 'application/json' } });
			}).then(function (r) {
				return r.json();
			}).then(function (j) {
				if (j && j.ok) {
					basari(f, j.mesaj);
					f.reset();
					botSifirla(f);
					f.dispatchEvent(new CustomEvent('erinay:form-gonderildi', { bubbles: true, detail: { form: f.getAttribute('data-form') } }));
				} else {
					hataGoster(f, j);
					botSifirla(f);
				}
			}).catch(function () {
				genelHata(f, v.baglanti);
			}).then(function () {
				d.disabled = false;
				d.textContent = yazi;
				f.removeAttribute('data-gidiyor');
			});
		});

		// Ziyaretçi düzeltmeye başlayınca alanın hata yazısı kalksın.
		f.addEventListener('input', function (e) {
			var kap = e.target.closest && e.target.closest('.pkf-hatali');
			if (!kap) { return; }
			kap.classList.remove('pkf-hatali');
			var m = kap.querySelector('.pkf-hata-m');
			if (m) { m.parentNode.removeChild(m); }
		});
	}

	function basla() {
		Array.prototype.forEach.call(document.querySelectorAll('form.pkf'), kur);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', basla);
	} else {
		basla();
	}
})();
