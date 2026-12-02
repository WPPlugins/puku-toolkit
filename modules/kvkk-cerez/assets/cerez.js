/* Erinay KVKK çerez bandı: seçimi saklar, bekletilen kodları onaya göre çalıştırır, Google'a sinyal gönderir. */
(function () {
	'use strict';
	var A = window.erinayCerez || {};
	// wp_localize_script değerleri metin olarak gelir ("0" doğru sayılmasın).
	A.onizleme = String(A.onizleme) === '1';
	var bant = document.getElementById('erinay-cerez');
	var simge = document.getElementById('erinay-cerez-simge');
	if (!bant) { return; }
	var kutu = bant.querySelector('.eck-kutu');
	var KAT = ['analiz', 'reklam', 'islevsel'];
	var oncekiOdak = null;

	function oku() {
		var m = document.cookie.match(new RegExp('(?:^|; )' + A.cerez + '=([^;]*)'));
		if (!m) { return null; }
		var o = {};
		decodeURIComponent(m[1]).split('|').forEach(function (p) { var x = p.split(':'); o[x[0]] = x[1]; });
		return +o.s === +A.surum ? o : null;
	}

	function yaz(s) {
		var deger = ['s:' + A.surum, 'a:' + (s.analiz ? 1 : 0), 'r:' + (s.reklam ? 1 : 0), 'f:' + (s.islevsel ? 1 : 0), 'k:' + s.kimlik, 't:' + Math.floor(Date.now() / 1000)].join('|');
		var bitis = new Date(Date.now() + (A.gun || 180) * 864e5).toUTCString();
		document.cookie = A.cerez + '=' + encodeURIComponent(deger) + '; expires=' + bitis + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
	}

	function kimlik() {
		var o = oku();
		if (o && o.k && o.k.length === 16) { return o.k; }
		var h = '';
		for (var i = 0; i < 16; i++) { h += Math.floor(Math.random() * 36).toString(36); }
		return h;
	}

	// Google Consent Mode sinyali.
	function google(s) {
		if (typeof window.gtag !== 'function') { return; }
		var r = s.reklam ? 'granted' : 'denied';
		window.gtag('consent', 'update', { analytics_storage: s.analiz ? 'granted' : 'denied', ad_storage: r, ad_user_data: r, ad_personalization: r });
		(window.dataLayer = window.dataLayer || []).push({ event: 'erinay_cerez_guncellendi' });
	}

	// Bekletilen kodları, izin verilen kategorideyse sırasıyla çalıştırır.
	function kodlariCalistir(s) {
		Array.prototype.slice.call(document.querySelectorAll('script[type="text/plain"][data-erinay-cerez]')).forEach(function (eski) {
			var kat = eski.getAttribute('data-erinay-cerez');
			if (!s[kat]) { return; }
			var yeni = document.createElement('script');
			Array.prototype.slice.call(eski.attributes).forEach(function (at) {
				if (at.name !== 'type' && at.name !== 'data-erinay-cerez' && at.name !== 'data-erinay-tur') { yeni.setAttribute(at.name, at.value); }
			});
			if (eski.getAttribute('data-erinay-tur') === 'module') { yeni.type = 'module'; }
			if (eski.src) { yeni.async = false; } else { yeni.text = eski.text; }
			eski.parentNode.replaceChild(yeni, eski);
		});
	}

	function kaydetSunucuya(s) {
		if (!A.kayit || A.onizleme) { return; }
		var v = new FormData();
		v.append('kimlik', s.kimlik);
		KAT.forEach(function (k) { v.append(k, s[k] ? '1' : '0'); });
		v.append('adres', location.pathname);
		try {
			if (navigator.sendBeacon) { navigator.sendBeacon(A.kayit, v); } else { fetch(A.kayit, { method: 'POST', body: v, credentials: 'omit', keepalive: true }); }
		} catch (e) { /* kayıt gönderilemezse seçim yine geçerli */ }
	}

	function anahtarlar() { return Array.prototype.slice.call(bant.querySelectorAll('.eck-anahtar')); }

	// Çerezdeki kısa adlar (a, r, f) kategori adlarına çevrilir.
	function cevir(o) {
		return o ? { analiz: o.a === '1', reklam: o.r === '1', islevsel: o.f === '1' } : null;
	}

	function anahtarlariDoldur(s) {
		anahtarlar().forEach(function (a) { a.checked = !!(s && s[a.getAttribute('data-kat')]); });
	}

	function sec(tur) {
		var s = { kimlik: kimlik() };
		KAT.forEach(function (k) { s[k] = tur === 'kabul'; });
		if (tur === 'kaydet') {
			// Görünen listedeki anahtarlar okunur (pencerede ana liste, diğerlerinde tercih ekranı).
			var gorunen = bant.querySelector('.eck-tercih:not([hidden])') || bant.querySelector('.eck-ana');
			Array.prototype.slice.call(gorunen.querySelectorAll('.eck-anahtar')).forEach(function (a) { s[a.getAttribute('data-kat')] = a.checked; });
		}
		var once = cevir(oku());
		if (!A.onizleme) { yaz(s); }
		google(s);
		kaydetSunucuya(s);
		// Daha önce verilen bir izin geri çekildiyse çalışmış kodlar ancak sayfa yenilenince durur.
		var geriCekildi = once && KAT.some(function (k) { return once[k] && !s[k]; });
		if (geriCekildi && !A.onizleme) {
			setTimeout(function () { location.reload(); }, 150);
			return;
		}
		kodlariCalistir(s);
		kapat();
	}

	function tercihEkrani(ac) {
		bant.classList.toggle('eck-tercihte', ac);
		bant.querySelector('.eck-tercih').hidden = !ac;
		if (bant.classList.contains('eck-pencere')) { return; }
		bant.querySelector('.eck-ana').hidden = ac;
		if (ac) { var ilk = bant.querySelector('.eck-tercih .eck-anahtar'); if (ilk) { ilk.focus(); } }
	}

	/*
	 * Köşedeki başka öğeler (WhatsApp butonu gibi) bant ve çerez simgesinin arkasında kalmasın diye
	 * kapladıkları yüksekliği CSS değişkenleriyle bildirir:
	 * --erinay-cerez-sol / --erinay-cerez-sag: o köşede bant veya simgenin kapladığı yükseklik
	 * --erinay-cerez-bant: yalnızca bandın kapladığı yükseklik (tam genişlik alt çubuklar için)
	 * Ortada pencerede sayfa zaten karartıldığı için yer ayrılmaz.
	 */
	function yerAyir() {
		var sol = 0, sag = 0, yalnizBant = 0, w = window.innerWidth, h = window.innerHeight;
		function olc(el, bantMi) {
			var r = el.getBoundingClientRect();
			if (!r.height) { return; }
			var y = Math.max(0, Math.round(h - r.top + 8));
			if (r.left < w / 2) { sol = Math.max(sol, y); }
			if (r.right > w / 2) { sag = Math.max(sag, y); }
			if (bantMi) { yalnizBant = Math.max(yalnizBant, y); }
		}
		if (!bant.hidden && !bant.classList.contains('eck-pencere')) { olc(kutu, true); }
		if (simge && !simge.hidden) { olc(simge, false); }
		var s = document.documentElement.style;
		s.setProperty('--erinay-cerez-sol', sol + 'px');
		s.setProperty('--erinay-cerez-sag', sag + 'px');
		s.setProperty('--erinay-cerez-bant', yalnizBant + 'px');
	}
	function yerAyirSonra() {
		requestAnimationFrame(yerAyir);
		setTimeout(yerAyir, 260); // açılış geçişi bitince yeniden ölç
	}
	var yerBekle = 0;
	window.addEventListener('resize', function () {
		cancelAnimationFrame(yerBekle);
		yerBekle = requestAnimationFrame(yerAyir);
	});
	if (window.ResizeObserver) { new ResizeObserver(function () { yerAyir(); }).observe(kutu); }

	function ac(tercih) {
		anahtarlariDoldur(cevir(oku()));
		bant.hidden = false;
		if (simge) { simge.hidden = true; }
		tercihEkrani(!!tercih && !bant.classList.contains('eck-pencere'));
		requestAnimationFrame(function () { bant.classList.add('eck-gorunur'); });
		if (bant.classList.contains('eck-pencere') || tercih) {
			oncekiOdak = document.activeElement;
			var d = bant.querySelector(tercih && !bant.classList.contains('eck-pencere') ? '.eck-tercih .eck-anahtar' : '.eck-d');
			if (d) { d.focus({ preventScroll: true }); }
		}
		yerAyirSonra();
	}

	function kapat() {
		bant.classList.remove('eck-gorunur');
		bant.hidden = true;
		tercihEkrani(false);
		if (simge) { simge.hidden = false; }
		if (oncekiOdak && oncekiOdak.focus) { oncekiOdak.focus({ preventScroll: true }); oncekiOdak = null; }
		yerAyirSonra();
	}

	bant.addEventListener('click', function (e) {
		var d = e.target.closest('[data-eck]');
		if (!d) { return; }
		var eylem = d.getAttribute('data-eck');
		if (eylem === 'tercih') { tercihEkrani(true); } else { sec(eylem); }
	});

	// Ortada pencerede Tab tuşu pencerenin içinde döner. Seçim yapılmadan Esc ile kapanmaz (onay zorunlu).
	bant.addEventListener('keydown', function (e) {
		if (e.key !== 'Tab' || !bant.classList.contains('eck-pencere')) { return; }
		var o = Array.prototype.slice.call(kutu.querySelectorAll('button, a[href], input')).filter(function (x) { return x.offsetParent !== null; });
		if (!o.length) { return; }
		if (e.shiftKey && document.activeElement === o[0]) { e.preventDefault(); o[o.length - 1].focus(); }
		else if (!e.shiftKey && document.activeElement === o[o.length - 1]) { e.preventDefault(); o[0].focus(); }
	});

	if (simge) { simge.addEventListener('click', function () { ac(true); }); }
	// Sayfadaki herhangi bir bağlantı tercihleri açabilir: <a href="#cerez-tercihleri">.
	document.addEventListener('click', function (e) {
		var l = e.target.closest('a[href="#cerez-tercihleri"]');
		if (l) { e.preventDefault(); ac(true); }
	});
	window.erinayCerezAc = function () { ac(true); };

	var kayitli = A.onizleme ? null : oku();
	if (kayitli) {
		kodlariCalistir(cevir(kayitli));
		if (simge) { simge.hidden = false; }
		yerAyirSonra();
	} else {
		ac(false);
	}
})();
