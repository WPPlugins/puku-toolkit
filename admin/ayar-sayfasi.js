/*
 * Erinay ortak ayar sayfası betiği (giriş ekranı, bakım modu ...).
 * Sayfa şunları verir: form#erinay-ge-form, iframe#erinay-ge-iframe, .erinay-ge-cerceve
 * ve window.erinayAyar = { onizlemeUrl, nonce }.
 * Formdaki her alan önizleme adresine parametre olarak eklenir (onay kutuları 1/0).
 */
( function () {
	'use strict';

	var form = document.getElementById( 'erinay-ge-form' );
	if ( ! form || ! window.erinayAyar ) {
		return;
	}
	var iframe = document.getElementById( 'erinay-ge-iframe' );
	var cerceve = form.querySelector( '.erinay-ge-cerceve' );
	var CIHAZ = { masaustu: 1280, telefon: 390 };
	var ATLA = [ 'action', '_wpnonce', '_wp_http_referer' ];
	var zamanlayici;

	function el( id ) {
		return document.getElementById( id );
	}

	function secili( ad ) {
		var x = form.querySelector( '[name="' + ad + '"]:checked' );
		return x ? x.value : '';
	}

	/* Seçilen şablonu ilgilendirmeyen bölümleri gizle. */
	function alanlari_goster() {
		var sablon = secili( 'sablon' );
		form.querySelectorAll( '[data-goster]' ).forEach( function ( b ) {
			b.hidden = b.getAttribute( 'data-goster' ).split( ' ' ).indexOf( sablon ) === -1;
		} );
	}

	function olcekle() {
		if ( ! cerceve ) {
			return;
		}
		var genislik = CIHAZ[ cerceve.getAttribute( 'data-cihaz' ) ];
		var olcek = cerceve.clientWidth / genislik;
		iframe.style.width = genislik + 'px';
		iframe.style.height = Math.ceil( cerceve.clientHeight / olcek ) + 'px';
		iframe.style.transform = 'scale(' + olcek + ')';
	}

	function onizle() {
		if ( ! iframe ) {
			return;
		}
		var p = new URLSearchParams();
		p.set( 'erinay_onizleme', '1' );
		p.set( '_onz', erinayAyar.nonce );
		Array.prototype.forEach.call( form.elements, function ( a ) {
			if ( ! a.name || ATLA.indexOf( a.name ) !== -1 || a.type === 'submit' || a.type === 'button' ) {
				return;
			}
			if ( a.type === 'radio' ) {
				if ( a.checked ) {
					p.set( a.name, a.value );
				}
			} else if ( a.type === 'checkbox' ) {
				p.set( a.name, a.checked ? '1' : '0' );
			} else {
				p.set( a.name, a.value );
			}
		} );
		var url = erinayAyar.onizlemeUrl;
		iframe.src = url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + p.toString();
	}

	function gecikmeli_onizle() {
		clearTimeout( zamanlayici );
		zamanlayici = setTimeout( onizle, 350 );
	}

	function renkleri_isaretle() {
		var r = el( 'erinay-renk' );
		if ( ! r ) {
			return;
		}
		form.querySelectorAll( '.erinay-ge-renk' ).forEach( function ( b ) {
			b.classList.toggle( 'is-secili', b.getAttribute( 'data-renk' ).toLowerCase() === r.value.toLowerCase() );
		} );
	}

	function medya_sec( baslik, tamam ) {
		var m = wp.media( { title: baslik, library: { type: 'image' }, multiple: false, button: { text: erinayAyar.sec } } );
		m.on( 'select', function () {
			var g = m.state().get( 'selection' ).first().toJSON();
			tamam( g, ( g.sizes && g.sizes.medium ) ? g.sizes.medium.url : g.url );
		} );
		m.open();
	}

	form.addEventListener( 'change', function ( e ) {
		if ( e.target.name === 'sablon' ) {
			alanlari_goster();
		}
		if ( e.target.id === 'erinay-renk' ) {
			renkleri_isaretle();
		}
		gecikmeli_onizle();
	} );
	/* Kaydırma çubuğunun yanındaki değer yazısı. */
	function cikti_yaz( r ) {
		var c = r.getAttribute( 'data-cikti' ) ? el( r.getAttribute( 'data-cikti' ) ) : null;
		if ( c ) {
			c.textContent = r.value + ' px';
		}
	}

	form.addEventListener( 'input', function ( e ) {
		if ( e.target.type === 'range' ) {
			cikti_yaz( e.target );
		}
		if ( [ 'text', 'color', 'textarea', 'email', 'tel', 'url', 'datetime-local', 'range' ].indexOf( e.target.type ) !== -1 ) {
			gecikmeli_onizle();
		}
	} );

	form.querySelectorAll( '[data-sifirla]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var r = el( b.getAttribute( 'data-sifirla' ) );
			r.value = b.getAttribute( 'data-deger' );
			cikti_yaz( r );
			gecikmeli_onizle();
		} );
	} );

	form.querySelectorAll( '.erinay-ge-renk' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			el( 'erinay-renk' ).value = b.getAttribute( 'data-renk' );
			renkleri_isaretle();
			gecikmeli_onizle();
		} );
	} );

	if ( el( 'erinay-logo-sec' ) ) {
		el( 'erinay-logo-sec' ).addEventListener( 'click', function () {
			medya_sec( erinayAyar.logoSec, function ( g, url ) {
				el( 'erinay-logo-id' ).value = g.id;
				var kutu = el( 'erinay-logo-onizleme' );
				kutu.style.backgroundImage = 'url(' + url + ')';
				kutu.innerHTML = '';
				el( 'erinay-logo-kaldir' ).hidden = false;
				gecikmeli_onizle();
			} );
		} );
		el( 'erinay-logo-kaldir' ).addEventListener( 'click', function () {
			el( 'erinay-logo-id' ).value = '0';
			var kutu = el( 'erinay-logo-onizleme' );
			kutu.style.backgroundImage = '';
			kutu.innerHTML = '<em>Logo yok</em>';
			this.hidden = true;
			gecikmeli_onizle();
		} );
	}

	var ozel = form.querySelector( '.erinay-ge-arka-ozel' );
	if ( ozel ) {
		ozel.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			medya_sec( erinayAyar.arkaSec, function ( g, url ) {
				el( 'erinay-arka-id' ).value = g.id;
				ozel.querySelector( '.erinay-ge-ozel-onizleme' ).style.backgroundImage = 'url(' + url + ')';
				ozel.querySelector( 'input' ).checked = true;
				gecikmeli_onizle();
			} );
		} );
	}

	form.querySelectorAll( '.erinay-ge-cihaz button' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			form.querySelectorAll( '.erinay-ge-cihaz button' ).forEach( function ( x ) {
				x.classList.toggle( 'is-secili', x === b );
			} );
			cerceve.setAttribute( 'data-cihaz', b.getAttribute( 'data-cihaz' ) );
			olcekle();
		} );
	} );

	window.addEventListener( 'resize', olcekle );
	alanlari_goster();
	renkleri_isaretle();
	olcekle();
	onizle();
} )();
