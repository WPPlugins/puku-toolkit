<?php
/**
 * Module Name: Bot Protection
 * Description: Adds Cloudflare Turnstile or Google reCAPTCHA to the login, registration, lost password and comment forms. Bots cannot submit forms; people usually pass without doing anything.
 * Version: 0.1.0
 * Icon: dashicons-shield-alt
 * Category: guvenlik
 * Replaces: Simple Cloudflare Turnstile, Advanced Google reCAPTCHA
 * Conflicts: simple-cloudflare-turnstile/simple-cloudflare-turnstile.php, advanced-google-recaptcha/advanced-google-recaptcha.php, google-captcha/google-captcha.php, login-recaptcha/login-nocaptcha.php, recaptcha-in-wp-comments-form/recaptcha-in-wp-comments-form.php, wp-cerber/wp-cerber.php
 * Settings: erinay-bot
 *
 * 0.6.7'den beri ücretsiz modül (önceden Pro; karar 2026-11-17).
 * Koruma yalnız anahtarlar ayar sayfasında denenip doğrulandıktan sonra açılır; yanlış anahtarla kimse girişten kilitlenmez.
 * Cloudflare / Google'a ulaşılamazsa form engellenmez (site sahibi kendi sitesine girebilsin).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Bot {

	const SECENEK      = 'erinay_bot';
	const SAYAC        = 'erinay_bot_sayac';
	const AYAR_SAYFASI = 'erinay-bot';

	/** Formda gösterilen hata (sitenin dilinde). */
	public static function mesaj() {
		return __( '<strong>Error:</strong> Please verify that you are not a robot and try again.', 'puku-toolkit' );
	}

	private static $signon   = false;
	private static $sonuc    = null;
	private static $betik    = false;

	public static function saglayicilar() {
		return array(
			'turnstile'  => array( 'ad' => 'Cloudflare Turnstile', 'not' => __( 'Recommended. Free; most visitors pass without doing anything, and it leaves no advertising cookies.', 'puku-toolkit' ) ),
			'recaptcha'  => array( 'ad' => 'Google reCAPTCHA v2', 'not' => __( '"I\'m not a robot" checkbox; sometimes asks to pick images. Uses Google cookies (mention it in your privacy policy).', 'puku-toolkit' ) ),
			'recaptcha3' => array( 'ad' => 'Google reCAPTCHA v3', 'not' => __( 'Invisible; gives each visitor a score. Uses Google cookies (mention it in your privacy policy).', 'puku-toolkit' ) ),
		);
	}

	public static function formlar() {
		return array(
			'giris' => __( 'Login form (including the WooCommerce "My account" login)', 'puku-toolkit' ),
			'kayit' => __( 'Registration form (including WooCommerce registration)', 'puku-toolkit' ),
			'sifre' => __( 'Lost password form', 'puku-toolkit' ),
			'yorum' => __( 'Comment form (only visitors who are not logged in)', 'puku-toolkit' ),
		);
	}

	public static function varsayilan() {
		return array(
			'saglayici'  => 'turnstile',
			'site_key'   => '',
			'secret'     => '',
			'formlar'    => array( 'giris' => 1, 'kayit' => 1, 'sifre' => 1, 'yorum' => 1 ),
			'esik'       => 0.5,
			'onay_token' => '',
		);
	}

	public static function ayar( $anahtar = null ) {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		// Anahtar listesiyle doğrulanır: ayar() modül yüklenirken (init'ten önce) de çağrılır, saglayicilar() ise çeviri içerir.
		if ( ! in_array( $a['saglayici'], array( 'turnstile', 'recaptcha', 'recaptcha3' ), true ) ) {
			$a['saglayici'] = 'turnstile';
		}
		$a['formlar'] = (array) $a['formlar'];
		return null === $anahtar ? $a : $a[ $anahtar ];
	}

	/** Anahtarların parmak izi: değişince yeniden deneme gerekir. */
	public static function imza( $a ) {
		return hash( 'sha256', $a['saglayici'] . '|' . $a['site_key'] . '|' . $a['secret'] . '|' . wp_salt( 'nonce' ) );
	}

	public static function aktif() {
		$a = self::ayar();
		return '' !== $a['site_key'] && '' !== $a['secret'] && hash_equals( self::imza( $a ), (string) $a['onay_token'] );
	}

	public static function form_acik( $f ) {
		$a = self::ayar();
		return self::aktif() && ! empty( $a['formlar'][ $f ] );
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		Erinay_Bot_Sayfa::baslat();

		if ( ! self::aktif() ) {
			return;
		}
		if ( self::form_acik( 'giris' ) ) {
			add_action( 'login_form', array( __CLASS__, 'kutu' ) );
			add_action( 'woocommerce_login_form', array( __CLASS__, 'kutu' ) );
			add_action( 'wp_authenticate', array( __CLASS__, 'signon_isareti' ), 1 );
			add_filter( 'authenticate', array( __CLASS__, 'giris_kontrol' ), 90, 3 );
		}
		if ( self::form_acik( 'kayit' ) ) {
			add_action( 'register_form', array( __CLASS__, 'kutu' ) );
			add_action( 'woocommerce_register_form', array( __CLASS__, 'kutu' ) );
			add_filter( 'registration_errors', array( __CLASS__, 'hata_ekle' ), 10, 1 );
			add_filter( 'woocommerce_registration_errors', array( __CLASS__, 'woo_kayit' ), 10, 1 );
		}
		if ( self::form_acik( 'sifre' ) ) {
			add_action( 'lostpassword_form', array( __CLASS__, 'kutu' ) );
			add_action( 'woocommerce_lostpassword_form', array( __CLASS__, 'kutu' ) );
			add_action( 'lostpassword_post', array( __CLASS__, 'sifre_kontrol' ), 10, 1 );
		}
		if ( self::form_acik( 'yorum' ) ) {
			add_filter( 'comment_form_submit_field', array( __CLASS__, 'yorum_kutusu' ), 10, 1 );
			add_filter( 'preprocess_comment', array( __CLASS__, 'yorum_kontrol' ), 1 );
		}
	}

	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'saglayici'  => __( 'Bot protection provider', 'puku-toolkit' ),
			'site_key'   => __( 'Site key', 'puku-toolkit' ),
			'secret'     => __( 'Secret key', 'puku-toolkit' ),
			'formlar'    => __( 'Protected forms', 'puku-toolkit' ),
			'esik'       => __( 'reCAPTCHA v3 threshold', 'puku-toolkit' ),
			'onay_token' => __( 'Key test', 'puku-toolkit' ),
		);
		return $l;
	}

	/* ---------- Kutu ---------- */

	/** Doğrulama kutusunun HTML'i. Sağlayıcının betiği sayfanın sonuna eklenir. */
	public static function kutu_html( $eylem = 'form', $a = null ) {
		$a = $a ? $a : self::ayar();
		self::betik_ekle( $a );
		return self::kutu_ic( $a, $eylem );
	}

	/** Doğrulama kutusunda izin verilen etiketler (çıktı wp_kses ile basılır). */
	public static function kutu_izinli() {
		return array(
			'div'   => array( 'class' => true, 'data-sitekey' => true, 'data-theme' => true, 'data-language' => true, 'data-size' => true, 'data-action' => true ),
			'input' => array( 'type' => true, 'name' => true, 'class' => true, 'data-site' => true, 'data-eylem' => true, 'value' => true ),
			'p'     => array( 'class' => true ),
		);
	}

	private static function kutu_ic( $a, $eylem ) {
		$site = esc_attr( $a['site_key'] );
		if ( 'turnstile' === $a['saglayici'] ) {
			return '<div class="erinay-bot cf-turnstile" data-sitekey="' . $site . '" data-theme="auto" data-language="auto" data-size="flexible" data-action="' . esc_attr( $eylem ) . '"></div>';
		}
		if ( 'recaptcha' === $a['saglayici'] ) {
			return '<div class="erinay-bot g-recaptcha" data-sitekey="' . $site . '"></div>';
		}
		return '<input type="hidden" name="g-recaptcha-response" class="erinay-bot-v3" data-site="' . $site . '" data-eylem="' . esc_attr( $eylem ) . '" value="">'
			. '<p class="erinay-bot-not">' . esc_html__( 'This form is protected by Google reCAPTCHA.', 'puku-toolkit' ) . '</p>';
	}

	public static function kutu() {
		echo wp_kses( self::kutu_html( current_action() === 'login_form' || current_action() === 'woocommerce_login_form' ? 'giris' : 'form' ), self::kutu_izinli() );
	}

	public static function betik_ekle( $a ) {
		if ( self::$betik ) {
			return;
		}
		self::$betik = true;
		wp_enqueue_style( 'erinay-bot', plugins_url( 'assets/bot.css', __FILE__ ), array(), (string) filemtime( __DIR__ . '/assets/bot.css' ) );
		// Turnstile ve reCAPTCHA betiği sağlayıcının kendi sunucusundan yüklenmek zorundadır (kendi kopyası kullanılamaz,
		// sağlayıcı günceller). Yalnız modül açık ve site sahibi kendi anahtarlarını girmişse, korunan formlarda yüklenir;
		// readme.txt > External services bölümünde ne gönderildiği anlatılır.
		if ( 'turnstile' === $a['saglayici'] ) {
			$src = 'https://challenges.cloudflare.com/turnstile/v0/api.js'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- yukarıdaki açıklama
		} elseif ( 'recaptcha' === $a['saglayici'] ) {
			// Kutunun dili sitenin dili (ör. tr, en, de).
			$src = 'https://www.google.com/recaptcha/api.js?hl=' . rawurlencode( substr( determine_locale(), 0, 2 ) );
		} else {
			$src = 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $a['site_key'] );
		}
		wp_enqueue_script( 'erinay-bot-saglayici', $src, array(), ERINAY_SURUM, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_script( 'erinay-bot', plugins_url( 'assets/bot.js', __FILE__ ), array(), (string) filemtime( __DIR__ . '/assets/bot.js' ), true );
		self::betik_metinleri();
	}

	/** bot.js'teki metinler (sitenin dilinde). */
	public static function betik_metinleri() {
		wp_localize_script(
			'erinay-bot',
			'erinayBotMetin',
			array(
				'yuklenmedi' => __( 'reCAPTCHA did not load', 'puku-toolkit' ),
				'jetonYok'   => __( 'Could not get a token from Google. Is the site key set up for this domain?', 'puku-toolkit' ),
				'kutuyuGec'  => __( 'Pass the box above first (tick it or wait for the green check).', 'puku-toolkit' ),
				'calisiyor'  => __( 'Working.', 'puku-toolkit' ),
				'olmadi'     => __( 'Did not work.', 'puku-toolkit' ),
				'baglanti'   => __( 'Connection error, try again.', 'puku-toolkit' ),
				'deneniyor'  => __( 'Testing…', 'puku-toolkit' ),
			)
		);
	}

	/* ---------- Doğrulama ---------- */

	private static function jeton() {
		$alan = 'turnstile' === self::ayar( 'saglayici' ) ? 'cf-turnstile-response' : 'g-recaptcha-response';
		// Giriş, kayıt, şifre sıfırlama ve yorum formları ziyaretçi formlarıdır; WordPress bunlara nonce koymaz. Bu jetonun
		// kendisi doğrulamadır: sağlayıcının sunucusunda (siteverify) denetlenir, tek kullanımlıktır.
		return isset( $_POST[ $alan ] ) && is_string( $_POST[ $alan ] ) ? sanitize_text_field( wp_unslash( $_POST[ $alan ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- yukarıdaki açıklama
	}

	public static function ip() {
		if ( class_exists( 'Erinay_Temel_Guvenlik' ) ) {
			return Erinay_Temel_Guvenlik::ip();
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * Jetonu sağlayıcıya sorar.
	 *
	 * @return array ok (bool|null: null = sağlayıcıya ulaşılamadı), kodlar (hata kodları), puan
	 */
	public static function sor( $a, $jeton, $ip = '' ) {
		if ( '' === $jeton ) {
			return array( 'ok' => false, 'kodlar' => array( 'missing-input-response' ), 'puan' => null );
		}
		// Sunucudan sağlayıcının doğrulama API'sine istek (betik ya da dosya yüklemesi değil); readme > External services.
		$url  = 'turnstile' === $a['saglayici'] ? 'https://challenges.cloudflare.com/turnstile/v0/siteverify' : 'https://www.google.com/recaptcha/api/siteverify'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- yukarıdaki açıklama
		$govde = array( 'secret' => $a['secret'], 'response' => $jeton );
		if ( $ip ) {
			$govde['remoteip'] = $ip;
		}
		$r = wp_remote_post( $url, array( 'timeout' => 8, 'body' => $govde ) );
		if ( is_wp_error( $r ) || (int) wp_remote_retrieve_response_code( $r ) >= 500 ) {
			return array( 'ok' => null, 'kodlar' => array( is_wp_error( $r ) ? $r->get_error_message() : 'http-' . wp_remote_retrieve_response_code( $r ) ), 'puan' => null );
		}
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! is_array( $j ) ) {
			return array( 'ok' => null, 'kodlar' => array( 'gecersiz-yanit' ), 'puan' => null );
		}
		$ok   = ! empty( $j['success'] );
		$puan = isset( $j['score'] ) ? (float) $j['score'] : null;
		if ( $ok && 'recaptcha3' === $a['saglayici'] && null !== $puan && $puan < (float) $a['esik'] ) {
			$ok = false;
			$j['error-codes'] = array( 'dusuk-puan' );
		}
		return array( 'ok' => $ok, 'kodlar' => isset( $j['error-codes'] ) ? (array) $j['error-codes'] : array(), 'puan' => $puan );
	}

	/** Bu istekteki form doğrulamayı geçti mi? Ulaşılamazsa geçer sayılır. */
	public static function gecti_mi() {
		if ( null !== self::$sonuc ) {
			return self::$sonuc;
		}
		if ( class_exists( 'Erinay_Temel_Guvenlik' ) && Erinay_Temel_Guvenlik::guvenilir_mi( self::ip() ) ) {
			self::$sonuc = true;
			return true;
		}
		$s = self::sor( self::ayar(), self::jeton(), self::ip() );
		self::$sonuc = false !== $s['ok'];
		if ( ! self::$sonuc ) {
			self::say();
		}
		return self::$sonuc;
	}

	public static function signon_isareti() {
		self::$signon = true;
	}

	public static function giris_kontrol( $user, $username, $password ) {
		if ( ! self::$signon || '' === (string) $username ) {
			return $user;
		}
		if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $user;
		}
		return self::gecti_mi() ? $user : new WP_Error( 'erinay_bot', self::mesaj() );
	}

	public static function hata_ekle( $hatalar ) {
		if ( ! self::gecti_mi() ) {
			$hatalar->add( 'erinay_bot', self::mesaj() );
		}
		return $hatalar;
	}

	public static function woo_kayit( $hatalar ) {
		// Ödeme sayfasında hesap açma bu formdan geçmez; yalnız "Hesabım" kayıt formu denetlenir.
		if ( ! isset( $_POST['woocommerce-register-nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- yalnız formun hangisi olduğuna bakılır; nonce'u WooCommerce kendisi doğrular
			return $hatalar;
		}
		return self::hata_ekle( $hatalar );
	}

	public static function sifre_kontrol( $hatalar ) {
		// Yönetici panelden "şifre sıfırlama bağlantısı gönder" dediğinde denetlenmez.
		if ( is_user_logged_in() || ! $hatalar instanceof WP_Error ) {
			return;
		}
		self::hata_ekle( $hatalar );
	}

	public static function yorum_kutusu( $alan ) {
		if ( is_user_logged_in() ) {
			return $alan;
		}
		return self::kutu_html( 'yorum' ) . $alan;
	}

	public static function yorum_kontrol( $veri ) {
		if ( is_user_logged_in() || in_array( isset( $veri['comment_type'] ) ? $veri['comment_type'] : '', array( 'pingback', 'trackback' ), true ) ) {
			return $veri;
		}
		if ( ! self::gecti_mi() ) {
			wp_die( wp_kses_post( self::mesaj() ), esc_html__( 'Verification required', 'puku-toolkit' ), array( 'response' => 403, 'back_link' => true ) );
		}
		return $veri;
	}

	/* ---------- Sayaç ve pano ---------- */

	private static function say() {
		$gun = wp_date( 'Y-m-d' );
		$s   = (array) get_option( self::SAYAC, array() );
		if ( ! isset( $s['gun'] ) || $s['gun'] !== $gun ) {
			$s = array( 'gun' => $gun, 'n' => 0, 'toplam' => isset( $s['toplam'] ) ? (int) $s['toplam'] : 0 );
		}
		$s['n']++;
		$s['toplam'] = (int) $s['toplam'] + 1;
		update_option( self::SAYAC, $s, false );
	}

	public static function sayilar() {
		$s = (array) get_option( self::SAYAC, array() );
		return array(
			'bugun'  => ( isset( $s['gun'] ) && wp_date( 'Y-m-d' ) === $s['gun'] ) ? (int) $s['n'] : 0,
			'toplam' => isset( $s['toplam'] ) ? (int) $s['toplam'] : 0,
		);
	}

	public static function kutucuk( $k ) {
		$aktif = self::aktif();
		$s     = self::sayilar();
		$k[]   = array(
			'etiket' => __( 'Bot protection', 'puku-toolkit' ),
			/* translators: %d: number of blocked attempts today */
			'deger'  => $aktif ? sprintf( _n( '%d blocked', '%d blocked', $s['bugun'], 'puku-toolkit' ), $s['bugun'] ) : __( 'Not set up', 'puku-toolkit' ),
			'ikon'   => 'dashicons-shield-alt',
			'ton'    => $aktif ? 'iyi' : 'uyari',
			/* translators: %d: total blocked attempts */
			'alt'    => $aktif ? sprintf( __( 'Today · total %d', 'puku-toolkit' ), $s['toplam'] ) : __( 'Enter and test the keys', 'puku-toolkit' ),
			'link'   => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
		);
		return $k;
	}
}

Erinay_Bot::baslat();
