<?php
/**
 * Module Name: Insert Code
 * Description: Adds Google Analytics, Tag Manager, Meta Pixel, Clarity and Search Console verification to your site by entering just the ID. Choose the position, pages and device. Analytics and advertising codes run only after the visitor consents in the cookie banner.
 * Version: 0.1.0
 * Icon: dashicons-editor-code
 * Category: araclar
 * Replaces: WPCode, Insert Headers and Footers, Header Footer Code Manager
 * Settings: erinay-kod
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Kod {

	const SECENEK = 'erinay_kod';

	/** Bu istekte çalışacak kodlar (yer => liste), ilk çağrıda hesaplanır. */
	private static $plan = null;

	public static function baslat() {
		add_action( 'wp_head', array( __CLASS__, 'bas' ), 5 );
		add_action( 'wp_body_open', array( __CLASS__, 'govde' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'son' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'icerik' ), 20 );
		add_shortcode( 'erinay_kod', array( __CLASS__, 'kisakod' ) );
		Erinay_Kod_Sayfa::baslat();
	}

	/* ---------- Tanımlar ---------- */

	public static function yerler() {
		return array(
			'head'         => array( __( 'Page head (head)', 'puku-toolkit' ), __( 'For Analytics, Pixel and verification codes.', 'puku-toolkit' ) ),
			'govde'        => array( __( 'Body start (body opening)', 'puku-toolkit' ), __( 'For codes such as the second part of Tag Manager. Does not work if the theme does not support it.', 'puku-toolkit' ) ),
			'son'          => array( __( 'Page end (footer)', 'puku-toolkit' ), __( 'For live support, chat and codes that should not slow down the page.', 'puku-toolkit' ) ),
			'icerik_once'  => array( __( 'Before the post content', 'puku-toolkit' ), __( 'Only on single post / page views.', 'puku-toolkit' ) ),
			'icerik_sonra' => array( __( 'After the post content', 'puku-toolkit' ), __( 'Only on single post / page views.', 'puku-toolkit' ) ),
			'kisakod'      => array( __( 'Shortcode only', 'puku-toolkit' ), __( 'The code appears where the shortcode is placed.', 'puku-toolkit' ) ),
		);
	}

	/** Çerez bandı kategorileriyle aynı adlar. */
	public static function kategoriler() {
		return array(
			'zorunlu'  => __( 'Necessary', 'puku-toolkit' ),
			'analiz'   => __( 'Analytics', 'puku-toolkit' ),
			'reklam'   => __( 'Advertising', 'puku-toolkit' ),
			'islevsel' => __( 'Functional', 'puku-toolkit' ),
		);
	}

	/**
	 * Hazır şablonlar: kimlik girilir, kod buradan üretilir.
	 * desen: kimlik doğrulama, yer/kat: varsayılanlar.
	 */
	public static function sablonlar() {
		return array(
			'ga4'     => array( 'ad' => 'Google Analytics 4', 'kisa' => 'Analytics', 'ikon' => 'dashicons-chart-bar', 'etiket' => __( 'Measurement ID', 'puku-toolkit' ), 'ornek' => 'G-ABC123XYZ9', 'desen' => '/^G-[A-Z0-9]{4,20}$/', 'yer' => 'head', 'kat' => 'analiz' ),
			'gtm'     => array( 'ad' => 'Google Tag Manager', 'kisa' => 'Tag Manager', 'ikon' => 'dashicons-tag', 'etiket' => __( 'Container ID', 'puku-toolkit' ), 'ornek' => 'GTM-ABC1234', 'desen' => '/^GTM-[A-Z0-9]{4,12}$/', 'yer' => 'head', 'kat' => 'analiz' ),
			'meta'    => array( 'ad' => 'Meta Pixel', 'kisa' => 'Meta Pixel', 'ikon' => 'dashicons-facebook-alt', 'etiket' => __( 'Pixel ID', 'puku-toolkit' ), 'ornek' => '123456789012345', 'desen' => '/^[0-9]{6,20}$/', 'yer' => 'head', 'kat' => 'reklam' ),
			'clarity' => array( 'ad' => 'Microsoft Clarity', 'kisa' => 'Clarity', 'ikon' => 'dashicons-visibility', 'etiket' => __( 'Project ID', 'puku-toolkit' ), 'ornek' => 'abc1de2fgh', 'desen' => '/^[a-z0-9]{6,20}$/', 'yer' => 'head', 'kat' => 'analiz' ),
			'gsc'     => array( 'ad' => __( 'Search Console verification', 'puku-toolkit' ), 'kisa' => 'Search Console', 'ikon' => 'dashicons-search', 'etiket' => __( 'Verification code', 'puku-toolkit' ), 'ornek' => __( 'the whole meta tag or its content value', 'puku-toolkit' ), 'desen' => '/^[A-Za-z0-9_-]{10,100}$/', 'yer' => 'head', 'kat' => 'zorunlu' ),
		);
	}

	/** Şablon kimliğini temizler; geçersizse boş döner. Search Console'da meta etiketinin tamamı da kabul edilir. */
	public static function kimlik_temizle( $sablon, $deger ) {
		$s = self::sablonlar();
		if ( ! isset( $s[ $sablon ] ) ) {
			return '';
		}
		$deger = trim( (string) $deger );
		if ( 'gsc' === $sablon && preg_match( '#content\s*=\s*["\']([^"\']+)#i', $deger, $m ) ) {
			$deger = $m[1];
		}
		if ( in_array( $sablon, array( 'ga4', 'gtm' ), true ) ) {
			$deger = strtoupper( $deger );
		}
		if ( 'clarity' === $sablon ) {
			$deger = strtolower( $deger );
		}
		return preg_match( $s[ $sablon ]['desen'], $deger ) ? $deger : '';
	}

	/**
	 * Bu kod türünü başka bir eklenti (ör. Puku Pro) mi ekliyor? Puku yalnızca yukarıdaki hazır şablonları bilir;
	 * başka türlerin kaydı ve çıktısı `erinay_kod_kaydet_{tür}` ve `erinay_kod_icerik` kancalarıyla o eklentidedir.
	 */
	public static function ek_tur( $sablon ) {
		return '' !== (string) $sablon && ! isset( self::sablonlar()[ $sablon ] ) && has_filter( 'erinay_kod_kaydet_' . $sablon );
	}

	/**
	 * Şablondan kod üretir. Modülün işi, sitenin sahibinin seçtiği izleme kodlarını (Google, Meta, Microsoft) sayfaya
	 * yerleştirmektir; kodlar yalnızca site sahibi bir şablon seçip kimliğini girdiğinde ve çerez onayına göre basılır.
	 */
	// Etiketler çekirdeğin wp_get_script_tag() / wp_get_inline_script_tag() işlevleriyle üretilir; çerez onayı beklenirken beklet() bunları text/plain yapar.
	public static function sablon_kodu( $sablon, $id ) {
		$js = esc_js( $id );
		switch ( $sablon ) {
			case 'ga4':
				return wp_get_script_tag( array( 'async' => true, 'src' => 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $id ) ) )
					. wp_get_inline_script_tag( "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$js}');" );
			case 'gtm':
				return wp_get_inline_script_tag( "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$js}');" );
			case 'meta':
				return wp_get_inline_script_tag( "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{$js}');fbq('track','PageView');" );
			case 'clarity':
				return wp_get_inline_script_tag( "(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src=\"https://www.clarity.ms/tag/\"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,\"clarity\",\"script\",\"{$js}\");" );
			case 'gsc':
				return '<meta name="google-site-verification" content="' . esc_attr( $id ) . '">';
		}
		return '';
	}

	/* ---------- Kayıt ---------- */

	public static function veri() {
		$v = get_option( self::SECENEK, array() );
		$v = is_array( $v ) ? $v : array();
		return wp_parse_args( $v, array( 'kodlar' => array(), 'son_id' => 0 ) );
	}

	public static function kodlar() {
		return (array) self::veri()['kodlar'];
	}

	public static function bul( $id ) {
		$k = self::kodlar();
		return isset( $k[ (int) $id ] ) ? $k[ (int) $id ] : null;
	}

	public static function bos() {
		return array(
			'id'       => 0,
			'ad'       => '',
			'sablon'   => '',
			'deger'    => '',
			'kod'      => '',
			'yer'      => 'head',
			'kat'      => 'zorunlu',
			'kapsam'   => 'tum',  // tum | sadece | haric
			'adresler' => array(),
			'cihaz'    => 'hepsi', // hepsi | mobil | masaustu
			'gizle'    => 1,       // giriş yapmış yönetici/editörde çalışmasın
			'acik'     => 1,
			'not'      => '',
			'zaman'    => '',
		);
	}

	public static function kaydet( $kod ) {
		$v  = self::veri();
		$id = (int) $kod['id'];
		if ( ! $id ) {
			$id             = (int) $v['son_id'] + 1;
			$v['son_id']    = $id;
			$kod['id']      = $id;
		}
		$kod['zaman']         = current_time( 'mysql' );
		$v['kodlar'][ $id ]   = wp_parse_args( $kod, self::bos() );
		update_option( self::SECENEK, $v, true );
		self::$plan = null;
		return $id;
	}

	public static function sil( $id ) {
		$v = self::veri();
		unset( $v['kodlar'][ (int) $id ] );
		update_option( self::SECENEK, $v, true );
		self::$plan = null;
	}

	/* ---------- Sitede çıktı ---------- */

	/** Kodun sayfaya basılacak hali: hazır şablondan üretilir. Başka bir eklentinin eklediği türün çıktısını o eklenti verir. */
	public static function icerigi( $k ) {
		if ( isset( self::sablonlar()[ $k['sablon'] ] ) ) {
			return self::sablon_kodu( $k['sablon'], $k['deger'] );
		}
		return (string) apply_filters( 'erinay_kod_icerik', '', $k );
	}

	/** Bu sayfa için koşullar tutuyor mu. */
	public static function kosul( $k ) {
		if ( ! empty( $k['gizle'] ) && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
			return false;
		}
		if ( 'mobil' === $k['cihaz'] && ! wp_is_mobile() ) {
			return false;
		}
		if ( 'masaustu' === $k['cihaz'] && wp_is_mobile() ) {
			return false;
		}
		if ( 'tum' === $k['kapsam'] || ! $k['adresler'] ) {
			return true;
		}
		$tutar = self::adres_tutar( (array) $k['adresler'] );
		return 'sadece' === $k['kapsam'] ? $tutar : ! $tutar;
	}

	/** Şu anki adres, listedeki kalıplardan birine uyuyor mu. "*" her şey demektir. */
	public static function adres_tutar( $kaliplar, $yol = null ) {
		if ( null === $yol ) {
			$yol = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '/';
			$kok = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
			if ( '/' !== $kok && 0 === strpos( $yol, rtrim( $kok, '/' ) ) ) {
				$yol = substr( $yol, strlen( rtrim( $kok, '/' ) ) );
			}
		}
		$yol = '/' . trim( rawurldecode( $yol ), '/' );
		foreach ( $kaliplar as $k ) {
			$k = '/' . trim( (string) $k, '/ ' );
			// "/urun/*" hem "/urun" hem altındaki her şey.
			$r = '#^' . str_replace( array( '/\*', '\*' ), array( '(?:/.*)?', '.*' ), preg_quote( $k, '#' ) ) . '/?$#iu';
			if ( preg_match( $r, $yol ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Kodun çerez kategorisi. Hazır şablonların kategorisi sabittir ve değiştirilemez (Analytics, Tag Manager,
	 * Clarity = analiz; Meta Pixel = reklam; yalnız Search Console doğrulaması zorunlu): izleme kodu "Gerekli"
	 * sayılıp onaysız çalışamaz. Eski kayıtlarda farklı bir kategori kalmış olsa da şablonun kategorisi geçerlidir.
	 */
	public static function kategori( $k ) {
		$s = self::sablonlar();
		if ( isset( $k['sablon'], $s[ $k['sablon'] ] ) ) {
			return $s[ $k['sablon'] ]['kat'];
		}
		$kat = isset( $k['kat'] ) ? (string) $k['kat'] : 'zorunlu';
		return isset( self::kategoriler()[ $kat ] ) ? $kat : 'zorunlu';
	}

	/** Zorunlu olmayan (analiz, reklam, işlevsel) her kod ziyaretçinin onayını bekler. */
	public static function bekleyecek_mi( $k ) {
		return 'zorunlu' !== self::kategori( $k );
	}

	/**
	 * Onay toplanabiliyor mu: KVKK Çerez Bandı açık ve bu sayfada çıkıyor.
	 * Değilse zorunlu olmayan kodlar hiç basılmaz (ziyaretçi onayı olmadan izleme yapılmaz).
	 */
	public static function onay_var_mi() {
		return class_exists( 'Erinay_Cerez' ) && Erinay_Cerez::sitede_mi();
	}

	/** Kodu bekletilecek hale getirir: script'ler çalışmaz olur, noscript (onaysız izleme) kalkar. */
	public static function beklet( $html, $kat ) {
		$html = preg_replace( '#<noscript\b[^>]*>.*?</noscript>#is', '', $html );
		return (string) preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script>#is',
			function ( $m ) use ( $kat ) {
				$attr = $m[1];
				if ( preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $attr, $t ) && ! preg_match( '#^(text/javascript|application/javascript|module)$#i', $t[1] ) ) {
					return $m[0];
				}
				$tur  = ( isset( $t[1] ) && 'module' === strtolower( $t[1] ) ) ? ' data-erinay-tur="module"' : '';
				$attr = preg_replace( '#\btype\s*=\s*["\']?[^"\'\s>]+["\']?#i', '', $attr );
				return '<script type="text/plain" data-erinay-cerez="' . esc_attr( $kat ) . '"' . $tur . $attr . '>' . $m[2] . '</script>';
			},
			$html
		);
	}

	public static function hazirla( $k ) {
		$html = self::icerigi( $k );
		if ( '' === trim( $html ) ) {
			return '';
		}
		if ( self::bekleyecek_mi( $k ) ) {
			if ( ! self::onay_var_mi() ) {
				return '';
			}
			$html = self::beklet( $html, self::kategori( $k ) );
		}
		return "\n<!-- Puku kod #" . (int) $k['id'] . " -->\n" . $html . "\n";
	}

	private static function plan() {
		if ( null !== self::$plan ) {
			return self::$plan;
		}
		self::$plan = array();
		if ( is_admin() || is_feed() || is_embed() || is_robots() ) {
			return self::$plan;
		}
		foreach ( self::kodlar() as $k ) {
			$k = wp_parse_args( $k, self::bos() );
			if ( $k['acik'] && self::kosul( $k ) ) {
				self::$plan[ $k['yer'] ][] = $k;
			}
		}
		return self::$plan;
	}

	private static function yaz( $yer ) {
		$p = self::plan();
		if ( empty( $p[ $yer ] ) ) {
			return '';
		}
		$o = '';
		foreach ( $p[ $yer ] as $k ) {
			$o .= self::hazirla( $k );
		}
		return $o;
	}

	/*
	 * Sayfaya basılan izleme kodları. Hazır şablonların kodu yaz() → hazirla() → icerigi() içinde WordPress'in
	 * wp_get_script_tag() / wp_get_inline_script_tag() işlevleriyle üretilir; kullanıcıdan gelen tek değer (ölçüm kimliği)
	 * kaydederken şablonun desenine göre doğrulanmış ve esc_attr / esc_js / rawurlencode ile kaçışlanmıştır. Başka bir
	 * eklentinin eklediği kod türünün içeriği yalnız unfiltered_html yetkili kullanıcıdan gelir (WordPress'in Özel HTML
	 * kuralı). Betik etiketleri wp_kses'ten geçirilemez (JavaScript bozulur); bu yüzden çıktı burada olduğu gibi basılır.
	 */
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- yukarıdaki açıklama
	public static function bas() {
		echo self::yaz( 'head' );
	}

	public static function govde() {
		echo self::yaz( 'govde' );
	}

	public static function son() {
		echo self::yaz( 'son' );
	}
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

	public static function icerik( $c ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $c;
		}
		return self::yaz( 'icerik_once' ) . $c . self::yaz( 'icerik_sonra' );
	}

	public static function kisakod( $a ) {
		$a = shortcode_atts( array( 'id' => 0 ), $a, 'erinay_kod' );
		$k = self::bul( $a['id'] );
		if ( ! $k ) {
			return '';
		}
		$k = wp_parse_args( $k, self::bos() );
		if ( ! $k['acik'] || 'kisakod' !== $k['yer'] || ! self::kosul( $k ) ) {
			return '';
		}
		return self::hazirla( $k );
	}

	/** Kod eklenmiş başka eklenti açık mı (uyarı için). */
	public static function diger_eklenti() {
		$l = array(
			'insert-headers-and-footers/ihaf.php'                       => 'WPCode',
			'wpcode-premium/wpcode.php'                                  => 'WPCode Pro',
			'header-footer-code-manager/99robots-header-footer-code-manager.php' => 'Header Footer Code Manager',
			'head-footer-code/head-footer-code.php'                      => 'Head & Footer Code',
		);
		$acik = array();
		foreach ( $l as $dosya => $ad ) {
			if ( is_plugin_active( $dosya ) ) {
				$acik[] = $ad;
			}
		}
		return $acik;
	}

	/* ---------- İşlem kaydı ---------- */

	public static function islem( $eylem, $k, $mesaj ) {
		if ( class_exists( 'Erinay_Islem' ) ) {
			Erinay_Islem::kaydet( array( 'tur' => 'erinay', 'eylem' => $eylem, 'nesne_tur' => 'kod', 'nesne_id' => (int) $k['id'], 'nesne' => $k['ad'], 'mesaj' => $mesaj, 'onem' => 1 ) );
		}
	}
}

Erinay_Kod::baslat();
