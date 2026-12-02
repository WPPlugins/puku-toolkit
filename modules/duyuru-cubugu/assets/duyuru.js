/* Puku duyuru çubuğu: yer, geri sayım, kapatma, kayan yazı. */
( function () {
	'use strict';

	var b = document.getElementById( 'pk-duyuru' );
	if ( ! b ) {
		return;
	}
	var d = b.dataset;
	var kok = document.documentElement;
	var onz = !! d.onz;

	/* wp_body_open çalıştırmayan temada üst çubuk alttan basılır; yerine taşı. */
	if ( d.konum === 'ust' && document.body.firstElementChild !== b && b.parentNode !== document.body ) {
		document.body.insertBefore( b, document.body.firstChild );
	}

	function olc() {
		var h = b.isConnected ? b.offsetHeight : 0;
		kok.style.setProperty( '--pk-duyuru-h', h + 'px' );
		if ( d.konum === 'alt' && b.classList.contains( 'pkd-sabit' ) ) {
			document.body.style.paddingBottom = h ? h + 'px' : '';
			document.body.classList.toggle( 'pkd-altta', !! h );
		}
	}

	function kaldir() {
		b.remove();
		olc();
	}

	/* Geri sayım */
	var sayac = b.querySelector( '[data-bitis]' );
	if ( sayac ) {
		var hedef = +sayac.getAttribute( 'data-bitis' );
		var kutu = {};
		[ 'g', 's', 'd' ].forEach( function ( k ) {
			kutu[ k ] = sayac.querySelector( '[data-b="' + k + '"]' );
		} );
		var iki = function ( n ) {
			return ( n < 10 ? '0' : '' ) + n;
		};
		var tik = function () {
			var k = Math.max( 0, Math.floor( ( hedef - Date.now() ) / 1000 ) );
			kutu.g.textContent = iki( Math.floor( k / 86400 ) );
			kutu.s.textContent = iki( Math.floor( ( k % 86400 ) / 3600 ) );
			kutu.d.textContent = iki( Math.floor( ( k % 3600 ) / 60 ) );
			if ( ! k ) {
				clearInterval( zaman );
				if ( ! onz && d.son && Date.now() > +d.son ) {
					kaldir();
				}
			}
		};
		var zaman = setInterval( tik, 1000 );
		tik();
	}

	/* Kapatma: seçilen gün kadar (0 = tarayıcı kapanana kadar) gizli kalır. */
	var kapat = b.querySelector( '.pkd-kapat' );
	if ( kapat ) {
		kapat.addEventListener( 'click', function () {
			if ( ! onz ) {
				var gun = +d.gun;
				try {
					( gun ? localStorage : sessionStorage ).setItem( 'pkDuyuru', d.anahtar + '|' + ( gun ? Date.now() + gun * 864e5 : 9e15 ) );
				} catch ( e ) {}
			}
			kaldir();
		} );
	}

	/* Bitiş saati sayfa açıkken gelirse */
	if ( ! onz && d.son ) {
		var kalan = +d.son - Date.now();
		if ( kalan > 0 && kalan < 864e5 ) {
			setTimeout( kaldir, kalan );
		}
	}

	/* Kayan yazı: grup ekranı doldurana kadar çoğaltılır, süre genişliğe göre ayarlanır. */
	var serit = b.querySelector( '.pkd-serit' );
	if ( serit ) {
		var gruplar = serit.querySelectorAll( '.pkd-grup' );
		var asil = gruplar[ 0 ].innerHTML;
		var kur = function () {
			var g = gruplar[ 0 ];
			g.innerHTML = asil;
			var tur = 0;
			while ( g.scrollWidth < b.clientWidth && tur < 20 ) {
				g.insertAdjacentHTML( 'beforeend', asil );
				tur++;
			}
			gruplar[ 1 ].innerHTML = g.innerHTML;
			serit.style.setProperty( '--pkd-sure', Math.max( 8, g.scrollWidth / ( +d.hiz || 70 ) ) + 's' );
		};
		kur();
		var genislik = b.clientWidth;
		window.addEventListener( 'resize', function () {
			if ( Math.abs( b.clientWidth - genislik ) > 40 ) {
				genislik = b.clientWidth;
				kur();
			}
		} );
	}

	olc();
	window.addEventListener( 'resize', olc );
	window.addEventListener( 'load', olc );
} )();
