/* Yerel işletme ayar sayfası: fotoğraf seçici, saat satırları. */
( function () {
	'use strict';
	var M = window.erinayYerelMetin || {};

	function el( id ) {
		return document.getElementById( id );
	}

	/* Fotoğraf seçici */
	var sec = el( 'ey-gorsel-sec' );
	if ( sec && window.wp && wp.media ) {
		sec.addEventListener( 'click', function () {
			var m = wp.media( { title: M.foto, library: { type: 'image' }, multiple: false, button: { text: M.sec } } );
			m.on( 'select', function () {
				var g = m.state().get( 'selection' ).first().toJSON();
				el( 'ey-gorsel-id' ).value = g.id;
				var k = el( 'ey-gorsel-onizleme' );
				k.style.backgroundImage = 'url(' + ( g.sizes && g.sizes.medium ? g.sizes.medium.url : g.url ) + ')';
				k.innerHTML = '';
				el( 'ey-gorsel-kaldir' ).hidden = false;
			} );
			m.open();
		} );
		el( 'ey-gorsel-kaldir' ).addEventListener( 'click', function () {
			el( 'ey-gorsel-id' ).value = '0';
			var k = el( 'ey-gorsel-onizleme' );
			k.style.backgroundImage = '';
			k.innerHTML = '<em></em>';
			k.firstChild.textContent = M.yok;
			this.hidden = true;
		} );
	}

	/* Saatler */
	var tablo = el( 'ey-saatler' );
	var ekle = el( 'ey-saat-ekle' );
	if ( ! tablo ) {
		return;
	}
	function pasif() {
		tablo.classList.toggle( 'ey-pasif', ! ekle.checked );
	}
	ekle.addEventListener( 'change', pasif );
	pasif();

	tablo.addEventListener( 'change', function ( e ) {
		if ( e.target.tagName === 'SELECT' ) {
			e.target.closest( 'tr' ).setAttribute( 'data-durum', e.target.value );
		}
	} );

	el( 'ey-saat-kopyala' ).addEventListener( 'click', function () {
		var satir = tablo.querySelectorAll( 'tr' );
		var ilk = satir[ 0 ].querySelectorAll( 'select, input' );
		for ( var i = 1; i < 5; i++ ) {
			var h = satir[ i ].querySelectorAll( 'select, input' );
			for ( var j = 0; j < h.length; j++ ) {
				h[ j ].value = ilk[ j ].value;
			}
			satir[ i ].setAttribute( 'data-durum', ilk[ 0 ].value );
		}
	} );
} )();
