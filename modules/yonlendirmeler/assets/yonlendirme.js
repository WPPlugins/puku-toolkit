/* Erinay Yönlendirmeler: silme onayı, tür seçimine göre yeni adres kutusu, aynı anda tek açık satır. */
(function () {
	'use strict';
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (f && f.getAttribute && f.getAttribute('data-onay') && !window.confirm(f.getAttribute('data-onay'))) {
			e.preventDefault();
		}
	});

	// 410 seçilince yeni adres gerekmez.
	function kodGuncelle(sec) {
		var form = sec.form;
		if (!form) { return; }
		var hedef = form.querySelector('input[name="hedef"]');
		if (!hedef) { return; }
		var silindi = sec.value === '410';
		hedef.disabled = silindi;
		hedef.required = !silindi && !!form.querySelector('input[name="donus"]');
		var M = window.erinayYonMetin || {};
		hedef.placeholder = silindi ? (M.gerekmez || '') : (M.yeni || '');
	}
	Array.prototype.forEach.call(document.querySelectorAll('.erinay-yn select.yn-kod'), function (s) {
		kodGuncelle(s);
		s.addEventListener('change', function () { kodGuncelle(s); });
	});

	// Kırık bağlantılarda bir satır açılınca diğerleri kapansın, kutuya odaklansın.
	var satirlar = document.querySelectorAll('.erinay-yn details.yn-kirik');
	Array.prototype.forEach.call(satirlar, function (d) {
		d.addEventListener('toggle', function () {
			if (!d.open) { return; }
			Array.prototype.forEach.call(satirlar, function (x) { if (x !== d) { x.open = false; } });
			var i = d.querySelector('input[name="hedef"]');
			if (i) { i.focus({ preventScroll: true }); }
		});
	});
})();
