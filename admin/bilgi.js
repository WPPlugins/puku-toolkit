/* Puku bilgi çekmecesi ve destek formu. İçerikler sayfanın sonunda <template> olarak gelir.
 * Metinler PHP'den çevrilmiş olarak gelir (erinayBilgiMetin, class-erinay-bilgi.php). */
(function () {
	'use strict';
	var cek = document.getElementById('erinay-bilgi');
	if (!cek) { return; }
	var M = window.erinayBilgiMetin || {};
	var baslik = cek.querySelector('#erinay-bilgi-baslik');
	var govde = cek.querySelector('.erinay-bilgi-govde');
	var alt = cek.querySelector('.erinay-bilgi-alt');
	var acan = null, acik = '', sonKonu = '';

	function sablon(k) { return document.querySelector('template[data-erinay-bilgi-icerik="' + k + '"]'); }

	function goster(ad, icerik, anahtar, dugme) {
		baslik.textContent = ad;
		govde.innerHTML = '';
		govde.appendChild(icerik);
		govde.scrollTop = 0;
		if (acan) { acan.setAttribute('aria-expanded', 'false'); }
		acan = dugme || acan;
		if (dugme) { dugme.setAttribute('aria-expanded', 'true'); }
		acik = anahtar;
		cek.hidden = false;
		govde.focus({ preventScroll: true });
	}

	function ac(k, dugme) {
		var t = sablon(k);
		if (!t) { return; }
		if (acik === k && !cek.hidden) { kapat(); return; }
		sonKonu = t.getAttribute('data-ad');
		alt.hidden = false;
		goster(sonKonu, t.content.cloneNode(true), k, dugme);
	}

	function kapat() {
		cek.hidden = true;
		acik = '';
		if (acan) { acan.setAttribute('aria-expanded', 'false'); acan.focus(); acan = null; }
	}

	/* Modül sayfası: başlığın yanına "Nasıl kullanılır" düğmesi */
	var bu = document.querySelector('template[data-bu-sayfa]');
	if (bu) {
		sonKonu = bu.getAttribute('data-ad');
		var h1 = document.querySelector('#wpbody-content .wrap h1:not(.screen-reader-text)');
		if (h1) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'erinay-bilgi-dugme';
			b.setAttribute('data-erinay-bilgi', bu.getAttribute('data-erinay-bilgi-icerik'));
			b.setAttribute('aria-expanded', 'false');
			b.setAttribute('aria-controls', 'erinay-bilgi');
			b.innerHTML = '<span class="dashicons dashicons-editor-help" aria-hidden="true"></span>';
			b.appendChild(document.createTextNode(M.nasil));
			if (h1.parentNode.classList.contains('wrap')) { h1.classList.add('erinay-bilgi-h1'); }
			h1.insertAdjacentElement('afterend', b);
		}
	}

	/* ---------- Destek formu ---------- */

	var formSablon = document.getElementById('erinay-destek-form');
	var gorseller = [];
	var ENCOK = 3, BOYUT = 5 * 1024 * 1024;

	function destekAc(dugme) {
		if (!formSablon) { return false; }
		if (acik === 'destek' && !cek.hidden) { kapat(); return true; }
		gorseller = [];
		var parca = formSablon.content.cloneNode(true);
		var f = parca.querySelector('form');
		var konu = f.elements.konu;
		var secili = sonKonu || formSablon.getAttribute('data-secili');
		if (secili) {
			for (var i = 0; i < konu.options.length; i++) {
				if (konu.options[i].value === secili) { konu.selectedIndex = i; }
			}
		}
		alt.hidden = true;
		goster(M.destekIste, parca, 'destek', dugme);
		formBagla(govde.querySelector('form'));
		return true;
	}

	function sayfaAdi() {
		var h = document.querySelector('#wpbody-content .wrap h1');
		return (h ? h.textContent.replace(M.nasil, '').trim() + ' · ' : '') + location.pathname + location.search.replace(/([?&])(_wpnonce|eb_mesaj)=[^&]*/g, '$1');
	}
	function tarayici() { return navigator.userAgent + ' · screen ' + screen.width + '×' + screen.height + ' · window ' + innerWidth + '×' + innerHeight; }

	function durum(f, metin, tur) {
		var d = f.querySelector('.erinay-destek-durum');
		d.hidden = !metin;
		d.textContent = metin || '';
		d.className = 'erinay-destek-durum' + (tur ? ' is-' + tur : '');
	}

	function gorselCiz(f) {
		var k = f.querySelector('.erinay-destek-gorseller');
		k.innerHTML = '';
		gorseller.forEach(function (g, i) {
			var s = document.createElement('span');
			s.className = 'erinay-destek-kucuk';
			var img = document.createElement('img');
			img.src = URL.createObjectURL(g);
			img.alt = '';
			var x = document.createElement('button');
			x.type = 'button';
			x.setAttribute('aria-label', M.gorselKaldir);
			x.innerHTML = '<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>';
			x.addEventListener('click', function () { gorseller.splice(i, 1); gorselCiz(f); });
			s.appendChild(img);
			s.appendChild(x);
			k.appendChild(s);
		});
		f.querySelector('.erinay-destek-yukle').hidden = gorseller.length >= ENCOK;
	}

	function gorselEkle(f, liste) {
		var hata = '';
		Array.prototype.forEach.call(liste, function (d) {
			if (!/^image\/(png|jpeg|gif|webp)$/.test(d.type)) { hata = M.gorselTur; return; }
			if (d.size > BOYUT) { hata = M.gorselBoyut; return; }
			if (gorseller.length >= ENCOK) { hata = M.gorselSayi; return; }
			if (!d.name || d.name === 'image.png') {
				d = new File([d], 'screenshot-' + (gorseller.length + 1) + '.' + d.type.split('/')[1], { type: d.type });
			}
			gorseller.push(d);
		});
		durum(f, hata, hata ? 'hata' : '');
		gorselCiz(f);
	}

	function formBagla(f) {
		var ajax = formSablon.getAttribute('data-ajax');
		var nonce = formSablon.getAttribute('data-nonce');
		var yukle = f.querySelector('.erinay-destek-yukle');
		var sec = f.querySelector('input[name="gorsel_sec"]');

		yukle.addEventListener('click', function () { sec.click(); });
		yukle.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); sec.click(); } });
		sec.addEventListener('change', function () { gorselEkle(f, sec.files); sec.value = ''; });
		f.addEventListener('paste', function (e) {
			var ds = e.clipboardData && e.clipboardData.files;
			if (ds && ds.length) { e.preventDefault(); gorselEkle(f, ds); }
		});
		['dragover', 'drop'].forEach(function (t) {
			yukle.addEventListener(t, function (e) {
				e.preventDefault();
				if (t === 'drop' && e.dataTransfer) { gorselEkle(f, e.dataTransfer.files); }
			});
		});

		f.querySelector('.erinay-destek-goster').addEventListener('click', function () {
			var on = f.querySelector('.erinay-destek-onizleme');
			if (!on.hidden) { on.hidden = true; return; }
			var v = new FormData();
			v.append('action', 'erinay_destek_onizle');
			v.append('nonce', nonce);
			v.append('sayfa', sayfaAdi());
			v.append('tarayici', tarayici());
			on.hidden = false;
			on.textContent = M.hazirlaniyor;
			fetch(ajax, { method: 'POST', credentials: 'same-origin', body: v }).then(function (r) { return r.json(); }).then(function (j) {
				if (!j.success) { on.textContent = M.alinamadi; return; }
				var p = [];
				if (f.elements.site_bilgi.checked) { p.push('— ' + M.siteBilgi + ' —\n' + j.data.bilgi); }
				if (f.elements.log.checked) { p.push('— ' + M.hataKaydi + ' —\n' + j.data.log); }
				on.textContent = p.length ? p.join('\n\n') : M.ekYok;
			}).catch(function () { on.textContent = M.alinamadi; });
		});

		f.querySelector('.erinay-destek-geri').addEventListener('click', kapat);

		f.querySelector('.erinay-destek-kopyala').addEventListener('click', function () {
			var t = f.querySelector('.erinay-destek-rapor textarea');
			t.select();
			if (navigator.clipboard) { navigator.clipboard.writeText(t.value); } else { document.execCommand('copy'); }
			this.textContent = M.kopyalandi;
		});

		f.addEventListener('input', function (e) { e.target.removeAttribute('aria-invalid'); });

		f.addEventListener('submit', function (e) {
			e.preventDefault();
			var a = f.elements.aciklama, ep = f.elements.eposta;
			if (a.value.trim().length < 10) { a.setAttribute('aria-invalid', 'true'); durum(f, M.kisa, 'hata'); a.focus(); return; }
			if (!ep.checkValidity() || !ep.value) { ep.setAttribute('aria-invalid', 'true'); durum(f, M.eposta, 'hata'); ep.focus(); return; }
			var on = f.elements.onay;
			if (!on.checked) { on.setAttribute('aria-invalid', 'true'); durum(f, M.onay, 'hata'); on.focus(); return; }
			var v = new FormData();
			v.append('action', 'erinay_destek_gonder');
			v.append('nonce', nonce);
			['konu', 'aciklama', 'eposta', 'link'].forEach(function (k) { v.append(k, f.elements[k].value); });
			v.append('onay', '1');
			if (f.elements.site_bilgi.checked) { v.append('site_bilgi', '1'); }
			if (f.elements.log.checked) { v.append('log', '1'); }
			v.append('sayfa', sayfaAdi());
			v.append('tarayici', tarayici());
			gorseller.forEach(function (g) { v.append('gorsel[]', g, g.name); });
			var gonder = f.querySelector('button[type="submit"]');
			gonder.disabled = true;
			gonder.textContent = M.gonderiliyor;
			durum(f, '', '');
			fetch(ajax, { method: 'POST', credentials: 'same-origin', body: v }).then(function (r) { return r.json(); }).then(function (j) {
				gonder.disabled = false;
				gonder.textContent = M.gonder;
				if (j.success) {
					f.innerHTML = '<div class="erinay-destek-tamam"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><p></p><button type="button" class="button"></button></div>';
					f.querySelector('button').textContent = M.kapat;
					f.querySelector('p').textContent = j.data.mesaj;
					f.querySelector('button').addEventListener('click', kapat);
					return;
				}
				var d = j.data || {};
				durum(f, d.mesaj || M.gonderilemedi, 'hata');
				if (d.alan && f.elements[d.alan]) { f.elements[d.alan].setAttribute('aria-invalid', 'true'); }
				if (d.rapor) {
					var r = f.querySelector('.erinay-destek-rapor');
					r.hidden = false;
					r.querySelector('textarea').value = M.kime + ': ' + d.adres + '\n\n' + d.rapor;
				}
			}).catch(function () {
				gonder.disabled = false;
				gonder.textContent = M.gonder;
				durum(f, M.baglanti, 'hata');
			});
		});
	}

	document.addEventListener('click', function (e) {
		var ds = e.target.closest('[data-erinay-destek]');
		if (ds && destekAc(ds)) { e.preventDefault(); return; }
		var d = e.target.closest('[data-erinay-bilgi]');
		if (d) { e.preventDefault(); ac(d.getAttribute('data-erinay-bilgi'), d); return; }
		if (e.target.closest('.erinay-bilgi-kapat')) { kapat(); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !cek.hidden) { kapat(); }
	});
})();
