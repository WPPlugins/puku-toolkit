/* Erinay Mail modülü: hazır ayarlar, alan gizleme, sekmeler, onay kutuları. */
(function () {
	'use strict';
	var $ = function (s, k) { return (k || document).querySelector(s); };
	var $$ = function (s, k) { return Array.prototype.slice.call((k || document).querySelectorAll(s)); };

	// Gönderim yolu: SMTP seçili değilse SMTP kartı gizlenir.
	var smtpKart = $('.ml-smtp');
	function yolGuncelle() {
		var secili = $('input[name="yontem"]:checked');
		if (smtpKart) { smtpKart.classList.toggle('ml-gizli', !secili || secili.value !== 'smtp'); }
	}
	$$('input[name="yontem"]').forEach(function (r) { r.addEventListener('change', yolGuncelle); });
	yolGuncelle();

	// Hazır ayar: sunucu, port ve şifrelemeyi doldurur, ipucunu değiştirir.
	$$('input[name="saglayici"]').forEach(function (r) {
		r.addEventListener('change', function () {
			var d = r.dataset;
			var host = $('#ml-host'), port = $('#ml-port'), kul = $('#ml-kullanici'), not = $('#ml-not');
			if (host) { host.value = d.host; }
			if (port) { port.value = d.port; }
			var sif = $('input[name="sifreleme"][value="' + d.sifreleme + '"]');
			if (sif) { sif.checked = true; }
			if (kul) { kul.placeholder = d.kullanici || ''; }
			if (not) { not.textContent = d.not; }
			if (host && !d.host) { host.focus(); }
		});
	});

	// Port değişince şifrelemeyi öner (465 = SSL, 587/2525 = TLS).
	var port = $('#ml-port');
	if (port) {
		port.addEventListener('change', function () {
			var v = parseInt(port.value, 10), hedef = v === 465 ? 'ssl' : ((v === 587 || v === 2525) ? 'tls' : null);
			if (hedef) { var s = $('input[name="sifreleme"][value="' + hedef + '"]'); if (s) { s.checked = true; } }
		});
	}

	// Kimlik doğrulama kapalıysa kullanıcı adı ve şifre gizlenir.
	var dog = $('#ml-dogrulama');
	function dogGuncelle() { $$('.ml-dogrulama-alan').forEach(function (a) { a.classList.toggle('ml-gizli', dog && !dog.checked); }); }
	if (dog) { dog.addEventListener('change', dogGuncelle); dogGuncelle(); }

	// Ayrıntı sekmeleri.
	$$('.ml-goster-sekme button').forEach(function (b) {
		b.addEventListener('click', function () {
			$$('.ml-goster-sekme button').forEach(function (x) { x.classList.toggle('aktif', x === b); });
			$$('.ml-panel').forEach(function (p) { p.classList.toggle('aktif', p.dataset.panel === b.dataset.panel); });
		});
	});

	// Silme ve yeniden gönderme öncesi onay.
	$$('form[data-onay]').forEach(function (f) {
		f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.onay)) { e.preventDefault(); } });
	});
})();
