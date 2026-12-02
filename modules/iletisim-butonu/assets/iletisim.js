/* Erinay WhatsApp ve arama butonu. Önbellekli sayfalarda da doğru çalışsın diye mesai ve mesaj tarayıcıda hesaplanır. */
(function () {
	'use strict';
	var kok = document.getElementById('erinay-iletisim');
	if (!kok) { return; }
	var v;
	try { v = JSON.parse(kok.getAttribute('data-eri')); } catch (e) { return; }

	/* Mesai: sitenin saat dilimine göre */
	function dakika(s) { var p = String(s).split(':'); return parseInt(p[0], 10) * 60 + parseInt(p[1], 10); }
	function acikMi() {
		if (!v.saat) { return true; }
		var d = new Date(Date.now() + v.ofset * 1000);
		var gun = (d.getUTCDay() + 6) % 7; // 0 = Pazartesi
		var simdi = d.getUTCHours() * 60 + d.getUTCMinutes();
		var g = v.gunler[gun];
		if (!g || !g.acik) { return false; }
		var bas = dakika(g.bas), bit = dakika(g.bit);
		return bas <= bit ? (simdi >= bas && simdi < bit) : (simdi >= bas || simdi < bit);
	}

	var acik = acikMi();
	if (!acik) {
		if (v.disi === 'gizle' && !v.onizleme) { return; }
		kok.classList.add('eri-kapali');
		Array.prototype.forEach.call(kok.querySelectorAll('[data-eri-durum] span'), function (s) {
			s.textContent = s.getAttribute('data-kapali');
		});
	}

	/* Hazır mesaj */
	function mesaj() {
		var baslik = document.title || '';
		return String(v.mesaj || '')
			.replace(/\{sayfa\}/g, baslik)
			.replace(/\{url\}/g, location.href.split('#')[0])
			.replace(/\{site\}/g, v.site || '')
			.replace(/\s+$/, '');
	}
	function waAdresi(no) {
		var m = mesaj();
		return 'https://wa.me/' + no + (m ? '?text=' + encodeURIComponent(m) : '');
	}
	Array.prototype.forEach.call(kok.querySelectorAll('[data-eri-no]'), function (a) {
		a.href = waAdresi(a.getAttribute('data-eri-no'));
	});

	/* Panel aç/kapa */
	var panel = kok.querySelector('.eri-panel');
	var acDugme = kok.querySelector('.eri-ac');
	function panelAyarla(ac, klavye) {
		if (!panel || !acDugme) { return; }
		panel.hidden = !ac;
		acDugme.setAttribute('aria-expanded', ac ? 'true' : 'false');
		if (ac && klavye) {
			var ilk = panel.querySelector('a');
			if (ilk) { ilk.focus({ preventScroll: true }); }
		}
	}
	if (acDugme) {
		// Klavyeyle açılınca (detail 0) odak ilk bağlantıya geçer; fareyle açılınca odak halkası çıkmaz.
		acDugme.addEventListener('click', function (e) { panelAyarla(panel.hidden, e.detail === 0); });
	}
	var kapat = kok.querySelector('.eri-kapat');
	if (kapat) { kapat.addEventListener('click', function () { panelAyarla(false); acDugme.focus(); }); }
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && panel && !panel.hidden) { panelAyarla(false); acDugme.focus(); }
	});
	document.addEventListener('click', function (e) {
		if (panel && !panel.hidden && !kok.contains(e.target)) { panelAyarla(false); }
	});

	/* Tıklama sayısı (panelde ve varsa Google Analytics'te) */
	kok.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('[data-eri-tur]') : null;
		if (!a) { return; }
		var tur = a.getAttribute('data-eri-tur');
		if (a.hasAttribute('data-eri-no')) { a.href = waAdresi(a.getAttribute('data-eri-no')); }
		if (v.onizleme) { e.preventDefault(); return; }
		if (v.ajax && navigator.sendBeacon) {
			var f = new FormData();
			f.append('action', 'erinay_iletisim_tik');
			f.append('tur', tur);
			navigator.sendBeacon(v.ajax, f);
		}
		if (typeof window.gtag === 'function') {
			window.gtag('event', 'erinay_iletisim', { iletisim_turu: tur === 'ara' ? 'telefon' : 'whatsapp' });
		} else if (window.dataLayer && window.dataLayer.push) {
			window.dataLayer.push({ event: 'erinay_iletisim', iletisim_turu: tur === 'ara' ? 'telefon' : 'whatsapp' });
		}
	});

	/* Görünme */
	function goster() {
		kok.classList.add('eri-gorunur');
		if (kok.querySelector('.eri-cubuk a')) { document.body.classList.add('eri-cubuk-var'); }
		if (kok.classList.contains('eri-dikkat')) {
			setTimeout(function () { kok.classList.add('eri-titre'); }, 900);
		}
	}
	setTimeout(goster, Math.max(0, v.gecikme) * 1000);
})();
