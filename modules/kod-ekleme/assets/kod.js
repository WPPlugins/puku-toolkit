/* Erinay Kod Ekleme: şablon kutuları ve düzenleme penceresi */
(function () {
	'use strict';
	var pencere = document.querySelector('.ekd-pencere');
	if (!pencere) { return; }
	var form = pencere.querySelector('form');
	var sablonlar = (window.erinayKod && erinayKod.sablonlar) || {};
	var kodAlani = form.querySelector('textarea[name="kod"]');
	var editor = null;
	var M = (window.erinayKod && erinayKod.metin) || {};
	function yaz(s) { var a = arguments, i = 0; return String(s || '').replace(/%(\d+\$)?s/g, function (x, n) { return a[n ? parseInt(n, 10) : ++i]; }); }

	function alan(ad) { return form.querySelector('[name="' + ad + '"]'); }
	function bolum(ad) { return form.querySelector('[data-bolum="' + ad + '"]'); }
	function radyo(ad, deger) {
		form.querySelectorAll('input[name="' + ad + '"]').forEach(function (r) { r.checked = r.value === deger; });
	}

	function adresGoster() {
		var k = form.querySelector('input[name="kapsam"]:checked');
		bolum('adresler').hidden = !k || k.value === 'tum';
	}

	// Kod kutusu (data-bolum="kod") ve düzenleyici ayarı yalnızca kod türü ekleyen bir eklenti (ör. Puku Pro) varsa gelir.
	function editorKur() {
		if (editor || !kodAlani || !window.wp || !wp.codeEditor || !window.erinayKod || !erinayKod.editor) { return; }
		editor = wp.codeEditor.initialize(kodAlani, erinayKod.editor).codemirror;
	}

	function ac(v) {
		var s = sablonlar[v.sablon] || { ad: '', yer: 'head', kat: 'zorunlu' };
		var ozel = !s.desen; // kimliksiz tür: içerik kod kutusundan gelir
		var kodBolum = bolum('kod');
		form.reset();
		alan('id').value = v.id || 0;
		alan('sablon').value = v.sablon;
		alan('ad').value = v.ad || '';
		alan('ad').placeholder = s.ad;
		alan('deger').value = v.deger || '';
		if (kodAlani) { kodAlani.value = v.kod || ''; }
		alan('yer').value = v.yer || s.yer;
		// Hazır şablonun çerez kategorisi sabittir (sunucu da şablonun kategorisini kullanır).
		alan('kat').value = ozel ? (v.kat || s.kat) : s.kat;
		alan('kat').disabled = !ozel;
		if (bolum('kat-sabit')) { bolum('kat-sabit').hidden = ozel || s.kat === 'zorunlu'; }
		radyo('kapsam', v.kapsam || 'tum');
		alan('adresler').value = v.adresler || '';
		alan('cihaz').value = v.cihaz || 'hepsi';
		alan('gizle').checked = v.gizle === undefined ? true : !!v.gizle;
		alan('acik').checked = v.acik === undefined ? true : !!v.acik;

		bolum('kimlik').hidden = ozel;
		if (kodBolum) { kodBolum.hidden = !ozel; }
		alan('deger').required = !ozel;
		if (!ozel) {
			form.querySelector('[data-ekd="etiket"]').textContent = s.etiket;
			alan('deger').placeholder = s.ornek;
			form.querySelector('[data-ekd="ornek"]').textContent = yaz(M.ornek, s.ornek);
		}
		document.getElementById('ekd-pencere-baslik').textContent = yaz(v.id ? M.duzenle : M.yeni, s.ad);
		adresGoster();
		pencere.showModal();
		if (ozel && kodAlani) {
			editorKur();
			if (editor) { editor.setValue(kodAlani.value); setTimeout(function () { editor.refresh(); editor.focus(); }, 20); } else { kodAlani.focus(); }
		} else {
			alan('deger').focus();
		}
	}

	document.addEventListener('click', function (e) {
		var y = e.target.closest('[data-yeni]');
		if (y && !y.disabled) { ac({ sablon: y.getAttribute('data-yeni') }); return; }
		var d = e.target.closest('[data-duzenle]');
		if (d && !d.disabled) { ac(JSON.parse(d.getAttribute('data-duzenle'))); return; }
		if (e.target.closest('[data-kapat]')) { pencere.close(); }
	});

	form.addEventListener('change', function (e) { if (e.target.name === 'kapsam') { adresGoster(); } });

	form.addEventListener('submit', function (e) {
		if (editor) { editor.save(); }
		var s = sablonlar[alan('sablon').value];
		if (s && s.desen) {
			var d = alan('deger').value.trim(), m = d.match(/content\s*=\s*["']([^"']+)/i);
			if (m) { d = m[1]; }
			if (/^(ga4|gtm)$/.test(alan('sablon').value)) { d = d.toUpperCase(); }
			if (alan('sablon').value === 'clarity') { d = d.toLowerCase(); }
			if (!new RegExp(s.desen).test(d)) {
				e.preventDefault();
				alan('deger').focus();
				window.alert(yaz(M.gecersiz, s.etiket, s.ornek));
				return;
			}
			alan('deger').value = d;
		}
		if (!(s && s.desen) && kodAlani && !kodAlani.value.trim()) {
			e.preventDefault();
			window.alert(M.bos);
			return;
		}
		var k = form.querySelector('input[name="kapsam"]:checked');
		if (k && k.value !== 'tum' && !alan('adresler').value.trim()) {
			e.preventDefault();
			alan('adresler').focus();
			window.alert(M.adres);
		}
	});

	// Silme onayı
	document.querySelectorAll('form[data-onay]').forEach(function (f) {
		f.addEventListener('submit', function (e) {
			if (!window.confirm(f.getAttribute('data-onay'))) { e.preventDefault(); }
		});
	});

	// Kaydedilen satıra kaydır
	var secili = document.querySelector('.ekd-satir.secili');
	if (secili) { secili.scrollIntoView({ block: 'center' }); }
})();
