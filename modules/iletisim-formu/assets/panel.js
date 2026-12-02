/* İletişim formu paneli: alan ekle/sil/taşı, kısa kod kopyala, toplu işlem onayı. */
(function () {
	'use strict';
	var M = window.erinayFormPanel || {};

	function degisti(el) {
		el.dispatchEvent(new Event('change', { bubbles: true }));
	}

	/* Kısa kod kopyalama */
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-kopyala]');
		if (!b) { return; }
		var yazi = b.getAttribute('data-kopyala');
		var bitti = function () { var e2 = b.textContent; b.textContent = M.kopyalandi; setTimeout(function () { b.textContent = e2; }, 1400); };
		if (navigator.clipboard) {
			navigator.clipboard.writeText(yazi).then(bitti, function () { window.prompt(M.kopyalayin, yazi); });
		} else {
			window.prompt(M.kopyalayin, yazi);
		}
	});

	/* Gelen mesajlar: hepsini seç ve silmeden önce sor */
	var toplu = document.getElementById('pkf-toplu');
	if (toplu) {
		var hepsi = toplu.querySelector('.pkf-p-hepsi');
		if (hepsi) {
			hepsi.addEventListener('change', function () {
				Array.prototype.forEach.call(toplu.querySelectorAll('input[name="m[]"]'), function (c) { c.checked = hepsi.checked; });
			});
		}
		toplu.addEventListener('submit', function (e) {
			var is = toplu.querySelector('[name="islem"]').value;
			var b = toplu.querySelector('[data-onay-sil]');
			if (is === 'sil' && b && !window.confirm(b.getAttribute('data-onay-sil'))) { e.preventDefault(); }
		});
	}

	/* Form düzenleyici */
	var form = document.getElementById('erinay-ge-form');
	var liste = form ? form.querySelector('.pkf-p-alanlar') : null;
	if (!liste) { return; }
	var sablon = document.getElementById('pkf-p-sablon');
	var tipler = {};
	try { tipler = JSON.parse(liste.getAttribute('data-tipler')) || {}; } catch (e) { /* yok */ }
	var ENCOK = 20;

	function satirlar() { return Array.prototype.slice.call(liste.querySelectorAll('.pkf-p-alan')); }

	/* Adları sıraya göre yeniden numaralar: alan[0][..], alan[1][..] */
	function numarala() {
		satirlar().forEach(function (s, i) {
			Array.prototype.forEach.call(s.querySelectorAll('[name^="alan["]'), function (x) {
				x.name = x.name.replace(/^alan\[[^\]]*\]/, 'alan[' + i + ']');
			});
		});
		var ekle = form.querySelector('.pkf-p-ekle');
		if (ekle) { ekle.disabled = satirlar().length >= ENCOK; }
	}

	function yeniId() { return 'a' + Math.random().toString(36).slice(2, 8); }

	form.querySelector('.pkf-p-ekle').addEventListener('click', function () {
		if (satirlar().length >= ENCOK) { return; }
		var parca = sablon.content.cloneNode(true);
		var s = parca.querySelector('.pkf-p-alan');
		s.querySelector('[name$="[id]"]').value = yeniId();
		liste.appendChild(parca);
		numarala();
		s = satirlar().pop();
		ayrinti(s, true);
		s.querySelector('.pkf-p-etiket').focus();
		s.querySelector('.pkf-p-etiket').select();
		degisti(s.querySelector('.pkf-p-tip'));
	});

	function ayrinti(s, ac) {
		var alt = s.querySelector('.pkf-p-alan-alt');
		var b = s.querySelector('.pkf-p-ac');
		alt.hidden = !ac;
		b.setAttribute('aria-expanded', ac ? 'true' : 'false');
		s.classList.toggle('acik', ac);
	}

	liste.addEventListener('click', function (e) {
		var b = e.target.closest('button');
		if (!b) { return; }
		var s = b.closest('.pkf-p-alan');
		if (b.classList.contains('pkf-p-ac')) {
			ayrinti(s, s.querySelector('.pkf-p-alan-alt').hidden);
			return;
		}
		if (b.classList.contains('pkf-p-sil')) {
			if (satirlar().length <= 1) { window.alert(M.enAz); return; }
			s.parentNode.removeChild(s);
		} else if (b.classList.contains('pkf-p-yukari') && s.previousElementSibling) {
			liste.insertBefore(s, s.previousElementSibling);
		} else if (b.classList.contains('pkf-p-asagi') && s.nextElementSibling) {
			liste.insertBefore(s.nextElementSibling, s);
		} else {
			return;
		}
		numarala();
		degisti(form.querySelector('[name="ad"]'));
		if (s.parentNode) { b.focus(); }
	});

	/* Tür değişince etiket/ipucu/cümle hâlâ eski türün varsayılanıysa yenisiyle değiştir. */
	liste.addEventListener('focusin', function (e) {
		if (e.target.classList.contains('pkf-p-tip')) { e.target.setAttribute('data-eski', e.target.value); }
	});
	liste.addEventListener('change', function (e) {
		if (!e.target.classList.contains('pkf-p-tip')) { return; }
		var s = e.target.closest('.pkf-p-alan');
		var eski = tipler[e.target.getAttribute('data-eski') || s.getAttribute('data-tip')] || {};
		var yeni = tipler[e.target.value] || {};
		[['etiket', '.pkf-p-etiket'], ['yer', '[name$="[yer]"]'], ['cumle', '[name$="[cumle]"]']].forEach(function (x) {
			var inp = s.querySelector(x[1]);
			if (inp && (inp.value === '' || inp.value === eski[x[0]])) { inp.value = yeni[x[0]] || ''; }
		});
		s.setAttribute('data-tip', e.target.value);
		e.target.setAttribute('data-eski', e.target.value);
		if (e.target.value === 'liste') { ayrinti(s, true); }
	});

	/* Cümle tasarımında "cümle" kutuları görünsün. */
	form.addEventListener('change', function (e) {
		if (e.target.name === 'sablon') { form.classList.toggle('pkf-p-cumle-acik', e.target.value === 'cumle'); }
		if (e.target.classList && e.target.classList.contains('pkf-p-oto')) { otomatik(); }
	});
	function otomatik() {
		var c = form.querySelector('.pkf-p-oto');
		var a = form.querySelector('.pkf-p-oto-alan');
		if (c && a) { a.hidden = !c.checked; }
	}
	otomatik();
	numarala();
})();
