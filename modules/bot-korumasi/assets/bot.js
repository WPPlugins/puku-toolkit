/* Bot koruması: dar formlarda kutuyu sığdırma, reCAPTCHA v3 jetonu, ayar sayfasında anahtar denemesi. */
(function () {
	'use strict';
	var M = window.erinayBotMetin || {};

	/* Kutu formdan genişse (giriş formu ~270 px) küçültülür. */
	function olcekle() {
		Array.prototype.forEach.call(document.querySelectorAll('.erinay-bot'), function (el) {
			var dogal = el.classList.contains('g-recaptcha') ? 304 : 300;
			var boy = el.classList.contains('g-recaptcha') ? 78 : 65;
			var w = el.parentNode ? el.parentNode.clientWidth : 0;
			if (!w || w >= dogal) { el.style.transform = ''; el.style.height = ''; el.style.width = ''; return; }
			var s = w / dogal;
			el.style.width = dogal + 'px';
			el.style.transformOrigin = '0 0';
			el.style.transform = 'scale(' + s.toFixed(3) + ')';
			el.style.height = Math.ceil(boy * s) + 'px';
		});
	}
	olcekle();
	window.addEventListener('resize', olcekle);
	window.addEventListener('load', olcekle);

	/* reCAPTCHA v3: form gönderilirken jeton alınır (jeton 2 dakikada eskir). */
	function v3Jeton(site, eylem) {
		return new Promise(function (tamam, hata) {
			if (!window.grecaptcha) { hata(new Error(M.yuklenmedi)); return; }
			window.grecaptcha.ready(function () {
				window.grecaptcha.execute(site, { action: eylem }).then(tamam, hata);
			});
		});
	}

	Array.prototype.forEach.call(document.querySelectorAll('input.erinay-bot-v3'), function (inp) {
		var f = inp.form;
		if (!f) { return; }
		f.addEventListener('submit', function (e) {
			if (f.getAttribute('data-erinay-bot') === 'hazir') { return; }
			e.preventDefault();
			var gonderen = e.submitter;
			v3Jeton(inp.getAttribute('data-site'), inp.getAttribute('data-eylem') || 'form').then(function (t) {
				inp.value = t;
			}).catch(function () { /* sunucu karar verir */ }).then(function () {
				// form.submit() düğmenin adını göndermez (WooCommerce "login" bekler); gizli alanla eklenir.
				if (gonderen && gonderen.name) {
					var h = document.createElement('input');
					h.type = 'hidden';
					h.name = gonderen.name;
					h.value = gonderen.value;
					f.appendChild(h);
				}
				f.setAttribute('data-erinay-bot', 'hazir');
				f.submit();
			});
		});
	});

	/* Ayar sayfası: anahtarları dene. */
	var dene = document.querySelector('[data-erinay-bot-dene]');
	if (dene) {
		var kutu = document.getElementById('erinay-bot-deneme');
		var durum = document.getElementById('erinay-bot-sonuc');
		dene.addEventListener('click', function () {
			var sag = kutu.getAttribute('data-saglayici');
			var jetonAl;
			if (sag === 'turnstile') {
				var t = kutu.querySelector('[name="cf-turnstile-response"]');
				jetonAl = Promise.resolve(t ? t.value : '');
			} else if (sag === 'recaptcha') {
				jetonAl = Promise.resolve(window.grecaptcha && window.grecaptcha.getResponse ? window.grecaptcha.getResponse() : '');
			} else {
				jetonAl = v3Jeton(kutu.getAttribute('data-site'), 'deneme').catch(function () { return ''; });
			}
			dene.disabled = true;
			durum.className = 'erinay-bot-sonuc';
			durum.textContent = M.deneniyor;
			jetonAl.then(function (jeton) {
				if (!jeton) {
					dene.disabled = false;
					durum.className = 'erinay-bot-sonuc is-hata';
					durum.textContent = sag === 'recaptcha3' ? M.jetonYok : M.kutuyuGec;
					return;
				}
				var v = new FormData();
				v.append('action', 'erinay_bot_dene');
				v.append('nonce', kutu.getAttribute('data-nonce'));
				v.append('jeton', jeton);
				fetch(kutu.getAttribute('data-ajax'), { method: 'POST', credentials: 'same-origin', body: v })
					.then(function (r) { return r.json(); })
					.then(function (j) {
						dene.disabled = false;
						durum.className = 'erinay-bot-sonuc ' + (j.success ? 'is-tamam' : 'is-hata');
						durum.textContent = (j.data && j.data.mesaj) || (j.success ? M.calisiyor : M.olmadi);
						if (j.success) { setTimeout(function () { location.reload(); }, 1200); }
					})
					.catch(function () {
						dene.disabled = false;
						durum.className = 'erinay-bot-sonuc is-hata';
						durum.textContent = M.baglanti;
					});
			});
		});
	}
})();
