/* Efektler ayar sayfası: sezon süsünü önizlemede zorla göster, sınıf adını kopyala. */
(function () {
	'use strict';
	var zorla = document.getElementById('ef-zorla');
	var bilgi = document.getElementById('ef-zorla-bilgi');
	if (!zorla) { return; }

	/* Şerit önizlemeyle birlikte kaysın: yapışkan önizleme sütununun içine, çerçevenin hemen altına taşı. */
	var cerceve = document.querySelector('.erinay-ge-onizleme .erinay-ge-cerceve');
	if (bilgi && cerceve) { cerceve.parentNode.insertBefore(bilgi, cerceve.nextSibling); }

	function ayarla(deger, ad) {
		zorla.value = deger;
		if (bilgi) {
			bilgi.hidden = !deger;
			bilgi.querySelector('strong').textContent = ad || '';
		}
		zorla.dispatchEvent(new Event('change', { bubbles: true }));
	}

	document.addEventListener('click', function (e) {
		var d = e.target.closest('.ef-dene');
		if (d) {
			var kart = d.closest('.ef-kart');
			var ad = d.getAttribute('data-ad') ? d.getAttribute('data-ad')
				: (kart ? kart.querySelector('.ef-kart-yazi strong').textContent
					: (d.previousElementSibling ? d.previousElementSibling.textContent.trim() : ''));
			ayarla(d.getAttribute('data-zorla'), ad);
			var on = document.querySelector('.erinay-ge-onizleme');
			// Önizleme ekranda değilse (telefonda sayfanın en altında kalır) ona kaydır.
			if (on) {
				var r = on.getBoundingClientRect();
				if (r.top < 0 || r.top > window.innerHeight * 0.4) { on.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
			}
			return;
		}
		if (e.target.closest('#ef-zorla-kapat')) {
			ayarla('', '');
			return;
		}
		var k = e.target.closest('[data-kopyala]');
		if (k) {
			e.preventDefault();
			var t = k.getAttribute('data-kopyala');
			var bitti = function () {
				k.classList.add('is-kopyalandi');
				setTimeout(function () { k.classList.remove('is-kopyalandi'); }, 1500);
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(t).then(bitti);
			} else {
				var a = document.createElement('textarea');
				a.value = t;
				document.body.appendChild(a);
				a.select();
				try { document.execCommand('copy'); bitti(); } catch (x) { /* yok */ }
				document.body.removeChild(a);
			}
		}
	});
})();
