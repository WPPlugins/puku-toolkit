/* Erinay İşlem kaydı: filtre formu, onay kutuları, mail ayarı. */
(function () {
	'use strict';
	var $$ = function (s, k) { return Array.prototype.slice.call((k || document).querySelectorAll(s)); };

	// Kişi ve tarih seçilince liste hemen süzülür.
	var form = document.getElementById('ik-filtre-form');
	if (form) {
		$$('select', form).forEach(function (s) {
			s.addEventListener('change', function () { form.submit(); });
		});
	}

	// Geri alma ve silme öncesi onay.
	$$('form[data-onay]').forEach(function (f) {
		f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.onay)) { e.preventDefault(); } });
	});

	// Uyarı maili kapalıyken alt ayarlar soluk durur.
	$$('input[data-ac]').forEach(function (k) {
		var hedef = document.querySelector(k.dataset.ac);
		if (!hedef) { return; }
		var guncelle = function () { hedef.classList.toggle('ik-kapali', !k.checked); };
		k.addEventListener('change', guncelle);
		guncelle();
	});
})();
