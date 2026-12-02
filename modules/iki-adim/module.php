<?php
/**
 * Module Name: Two-Step Verification
 * Description: After the password, asks for the 6-digit code from an app on your phone. Even if the password is stolen, no one can get into the dashboard. Includes backup codes and remembering the device.
 * Version: 0.1.0
 * Icon: dashicons-smartphone
 * Category: guvenlik
 * Replaces: Wordfence 2FA, WP 2FA, Two Factor
 * Conflicts: two-factor/two-factor.php, wp-2fa/wp-2fa.php, wordfence/wordfence.php, google-authenticator/google-authenticator.php, miniorange-2-factor-authentication/miniorange_2_factor_settings.php, two-factor-authentication/two-factor-login.php, better-wp-security/better-wp-security.php, ithemes-security-pro/ithemes-security-pro.php
 * Settings: erinay-iki-adim
 *
 * Kilitlenirseniz (telefon ve yedek kodlar kayıp):
 *  - Başka bir yönetici Erinay → İki adımlı doğrulama sayfasından sıfırlar.
 *  - Hosting dosya yöneticisinden wp-content/uploads/erinay-2fa-sifirla.txt dosyası açılıp içine kullanıcı adı yazılır;
 *    o kullanıcı bir sonraki girişte yalnız şifreyle girer ve yeniden kurar, dosya kendiliğinden silinir.
 *  - Son çare: wp-config.php içine define('ERINAY_GUVENLI_MOD', true); bütün modülleri durdurur.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/giris.php';
require_once __DIR__ . '/sayfa.php';

final class Erinay_Iki_Adim {

	const SECENEK      = 'erinay_iki_adim';
	const AYAR_SAYFASI = 'erinay-iki-adim';
	const PROFIL_SAYFA = 'erinay-2fa';
	const EYLEM        = 'erinay_2fa';
	const CEREZ        = 'erinay_2fa_b';
	const ACIL_DOSYA   = 'erinay-2fa-sifirla.txt';

	// Kullanıcı meta anahtarları.
	const M_YONTEM   = 'erinay_2fa_yontem';   // uygulama | eposta (varsa açık)
	const M_GIZLI    = 'erinay_2fa_gizli';    // şifreli TOTP anahtarı
	const M_SON      = 'erinay_2fa_son';      // son kullanılan zaman adımı (aynı kod iki kez geçmez)
	const M_YEDEK    = 'erinay_2fa_yedek';    // yedek kodların özetleri
	const M_CIHAZ    = 'erinay_2fa_cihazlar'; // hatırlanan cihazlar: özet => bitiş
	const M_KURULUM  = 'erinay_2fa_kurulum';  // panelden kurulum sürerken geçici bilgi
	const M_ZAMAN    = 'erinay_2fa_zaman';    // açıldığı an

	const YEDEK_SAYI   = 10;
	const DENEME       = 5;   // bir giriş denemesinde en çok hatalı kod
	const KISI_SINIRI  = 10;  // bir hesapta 15 dakikada en çok hatalı kod
	const BEKLEME      = 600; // şifreden sonra kod için süre (sn)

	private static $signon = false;

	public static function varsayilan() {
		return array(
			'roller'  => array( 'administrator' ),
			'hatirla' => 30,
			'eposta'  => 0,
		);
	}

	public static function ayar( $anahtar = null ) {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		$a['roller'] = array_values( array_filter( (array) $a['roller'], 'is_string' ) );
		return null === $anahtar ? $a : $a[ $anahtar ];
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );

		add_action( 'wp_authenticate', array( __CLASS__, 'signon_isareti' ), 1 );
		add_filter( 'authenticate', array( __CLASS__, 'yakala' ), 999, 3 );

		// Şifre değişince hatırlanan cihazlar unutulur.
		add_action( 'after_password_reset', array( __CLASS__, 'sifre_sifirlandi' ) );
		add_action( 'profile_update', array( __CLASS__, 'profil_guncellendi' ), 10, 2 );

		Erinay_Iki_Adim_Giris::baslat();
		Erinay_Iki_Adim_Sayfa::baslat();
	}

	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'roller'  => __( 'Required roles', 'puku-toolkit' ),
			'hatirla' => array(
				__( 'Remember the device', 'puku-toolkit' ),
				static function ( $v ) {
					/* translators: %d: number of days */
					return (int) $v ? sprintf( _n( '%d day', '%d days', (int) $v, 'puku-toolkit' ), (int) $v ) : __( 'Off', 'puku-toolkit' );
				},
			),
			'eposta'  => array( __( 'Code by email', 'puku-toolkit' ), 'acik' ),
		);
		return $l;
	}

	/* ---------- Kullanıcı durumu ---------- */

	public static function yontem( $uid ) {
		$y = get_user_meta( $uid, self::M_YONTEM, true );
		return in_array( $y, array( 'uygulama', 'eposta' ), true ) ? $y : '';
	}

	public static function zorunlu_mu( $user ) {
		$user = $user instanceof WP_User ? $user : get_userdata( $user );
		return $user && array_intersect( (array) $user->roles, self::ayar( 'roller' ) );
	}

	/** acik | kurulmali | yok */
	public static function durum( $user ) {
		if ( self::yontem( $user->ID ) ) {
			return 'acik';
		}
		return self::zorunlu_mu( $user ) ? 'kurulmali' : 'yok';
	}

	public static function eposta_izinli() {
		return (bool) self::ayar( 'eposta' );
	}

	/* ---------- Şifreleme (anahtar wp-config'deki tuzlardan türetilir) ---------- */

	private static function anahtar() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|erinay-2fa', true );
	}

	/*
	 * Şifreleme: uygulama gizli anahtarı ve yedek kodlar AES-256-GCM ile şifrelenip saklanır. base64 yalnız şifreli
	 * ikili veriyi veritabanına metin olarak yazmak içindir (kod gizleme değil); anahtar wp_salt( 'auth' )'tan türetilir.
	 */
	// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- yukarıdaki açıklama
	public static function sifrele( $metin ) {
		if ( function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true ) ) {
			$iv  = random_bytes( 12 );
			$tag = '';
			$c   = openssl_encrypt( $metin, 'aes-256-gcm', self::anahtar(), OPENSSL_RAW_DATA, $iv, $tag );
			if ( false !== $c ) {
				return 'g1:' . base64_encode( $iv . $tag . $c );
			}
		}
		return 'd0:' . base64_encode( $metin );
	}

	public static function coz( $s ) {
		$s = (string) $s;
		if ( 0 === strpos( $s, 'd0:' ) ) {
			return (string) base64_decode( substr( $s, 3 ) );
		}
		if ( 0 !== strpos( $s, 'g1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$b = base64_decode( substr( $s, 3 ), true );
		if ( false === $b || strlen( $b ) < 29 ) {
			return '';
		}
		$p = openssl_decrypt( substr( $b, 28 ), 'aes-256-gcm', self::anahtar(), OPENSSL_RAW_DATA, substr( $b, 0, 12 ), substr( $b, 12, 16 ) );
		return false === $p ? '' : $p;
	}
	// phpcs:enable

	/* ---------- TOTP (RFC 6238: SHA1, 30 sn, 6 hane) ---------- */

	public static function base32( $ikili ) {
		$alfabe = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
		$bitler = '';
		foreach ( str_split( $ikili ) as $c ) {
			$bitler .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT );
		}
		$s = '';
		foreach ( str_split( $bitler, 5 ) as $p ) {
			$s .= $alfabe[ bindec( str_pad( $p, 5, '0' ) ) ];
		}
		return $s;
	}

	public static function yeni_gizli() {
		return random_bytes( 20 );
	}

	private static function totp( $gizli, $adim ) {
		$mesaj = pack( 'N*', 0 ) . pack( 'N*', $adim );
		$h     = hash_hmac( 'sha1', $mesaj, $gizli, true );
		$o     = ord( $h[19] ) & 0xf;
		$sayi  = ( ( ord( $h[ $o ] ) & 0x7f ) << 24 ) | ( ord( $h[ $o + 1 ] ) << 16 ) | ( ord( $h[ $o + 2 ] ) << 8 ) | ord( $h[ $o + 3 ] );
		return str_pad( (string) ( $sayi % 1000000 ), 6, '0', STR_PAD_LEFT );
	}

	/** Kod doğruysa kullanılan zaman adımını, değilse false döndürür. Bir önceki/sonraki 30 sn de kabul edilir. */
	public static function totp_dogrula( $gizli, $kod, $son = 0 ) {
		$kod = preg_replace( '/\D/', '', (string) $kod );
		if ( 6 !== strlen( $kod ) || '' === $gizli ) {
			return false;
		}
		$simdi = (int) floor( time() / 30 );
		foreach ( array( 0, -1, 1 ) as $f ) {
			$adim = $simdi + $f;
			if ( $adim > $son && hash_equals( self::totp( $gizli, $adim ), $kod ) ) {
				return $adim;
			}
		}
		return false;
	}

	public static function otpauth( $user, $gizli ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$site = '' !== trim( $site ) ? $site : wp_parse_url( home_url(), PHP_URL_HOST );
		$site = str_replace( ':', '', $site );
		return 'otpauth://totp/' . rawurlencode( $site ) . ':' . rawurlencode( $user->user_login )
			. '?secret=' . self::base32( $gizli ) . '&issuer=' . rawurlencode( $site ) . '&algorithm=SHA1&digits=6&period=30';
	}

	/** Uygulama kodunu kullanıcının kayıtlı anahtarıyla doğrular. */
	public static function uygulama_dogrula( $uid, $kod ) {
		$gizli = self::coz( get_user_meta( $uid, self::M_GIZLI, true ) );
		if ( '' === $gizli ) {
			return false;
		}
		$adim = self::totp_dogrula( $gizli, $kod, (int) get_user_meta( $uid, self::M_SON, true ) );
		if ( false === $adim ) {
			return false;
		}
		update_user_meta( $uid, self::M_SON, $adim );
		return true;
	}

	/* ---------- Yedek kodlar ---------- */

	public static function yedek_uret( $uid ) {
		$alfabe = 'abcdefghjkmnpqrstuvwxyz23456789';
		$kodlar = array();
		$ozet   = array();
		for ( $i = 0; $i < self::YEDEK_SAYI; $i++ ) {
			$k = '';
			for ( $j = 0; $j < 8; $j++ ) {
				$k .= $alfabe[ random_int( 0, strlen( $alfabe ) - 1 ) ];
			}
			$kodlar[] = substr( $k, 0, 4 ) . '-' . substr( $k, 4 );
			$ozet[]   = wp_hash_password( $k );
		}
		update_user_meta( $uid, self::M_YEDEK, $ozet );
		return $kodlar;
	}

	public static function yedek_sayisi( $uid ) {
		return count( (array) get_user_meta( $uid, self::M_YEDEK, true ) );
	}

	public static function yedek_dogrula( $uid, $kod ) {
		$kod = strtolower( preg_replace( '/[^a-zA-Z0-9]/', '', (string) $kod ) );
		if ( 8 !== strlen( $kod ) ) {
			return false;
		}
		$liste = array_values( (array) get_user_meta( $uid, self::M_YEDEK, true ) );
		foreach ( $liste as $i => $ozet ) {
			if ( wp_check_password( $kod, $ozet ) ) {
				unset( $liste[ $i ] );
				update_user_meta( $uid, self::M_YEDEK, array_values( $liste ) );
				return true;
			}
		}
		return false;
	}

	/* ---------- Açma, kapatma, sıfırlama ---------- */

	public static function ac( $uid, $yontem, $gizli = '' ) {
		update_user_meta( $uid, self::M_YONTEM, $yontem );
		if ( 'uygulama' === $yontem ) {
			update_user_meta( $uid, self::M_GIZLI, self::sifrele( $gizli ) );
		} else {
			delete_user_meta( $uid, self::M_GIZLI );
		}
		update_user_meta( $uid, self::M_SON, (int) floor( time() / 30 ) );
		update_user_meta( $uid, self::M_ZAMAN, time() );
		delete_user_meta( $uid, self::M_KURULUM );
		self::kaydet( $uid, '2fa_acildi', 'uygulama' === $yontem ? __( 'turned on two-step verification (phone app)', 'puku-toolkit' ) : __( 'turned on two-step verification (email code)', 'puku-toolkit' ) );
		self::bildir( $uid, true );
		return self::yedek_uret( $uid );
	}

	private static function meta_sil( $uid ) {
		foreach ( array( self::M_YONTEM, self::M_GIZLI, self::M_SON, self::M_YEDEK, self::M_CIHAZ, self::M_KURULUM, self::M_ZAMAN ) as $m ) {
			delete_user_meta( $uid, $m );
		}
	}

	public static function kapat( $uid ) {
		self::meta_sil( $uid );
		self::kaydet( $uid, '2fa_kapandi', __( 'turned off two-step verification', 'puku-toolkit' ) );
		self::bildir( $uid, false );
	}

	/**
	 * Kullanıcının iki adımlı doğrulamasını sıfırlar ve yöneticilere haber verir.
	 *
	 * @param string $nasil yonetici | dosya | baglanti
	 */
	public static function sifirla( $uid, $nasil = 'yonetici' ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			return false;
		}
		self::meta_sil( $uid );
		$yapan  = wp_get_current_user();
		$metin  = array(
			/* translators: %s: administrator name */
			'yonetici' => sprintf( __( '%s reset it from the dashboard', 'puku-toolkit' ), $yapan && $yapan->exists() ? $yapan->display_name : __( 'An administrator', 'puku-toolkit' ) ),
			/* translators: %s: file name */
			'dosya'    => sprintf( __( 'reset with the hosting file (%s)', 'puku-toolkit' ), self::ACIL_DOSYA ),
			'baglanti' => __( 'reset remotely through Puku Connect', 'puku-toolkit' ),
		);
		$neden = isset( $metin[ $nasil ] ) ? $metin[ $nasil ] : $nasil;
		/* translators: 1: username, 2: how it was reset */
		self::kaydet( $uid, '2fa_sifirlandi', sprintf( __( 'two-step verification of the account %1$s was reset: %2$s', 'puku-toolkit' ), $u->user_login, $neden ), 1 );
		self::sifirlama_maili( $u, $neden );
		return true;
	}

	private static function sifirlama_maili( $u, $neden ) {
		$alicilar = array( $u->user_email );
		foreach ( get_users( array( 'role' => 'administrator', 'fields' => array( 'user_email' ), 'number' => 20 ) ) as $y ) {
			$alicilar[] = $y->user_email;
		}
		$alicilar = array_values( array_unique( array_filter( $alicilar, 'is_email' ) ) );
		if ( ! $alicilar ) {
			return;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$metin = sprintf(
			/* translators: 1: site name, 2: username, 3: how it was reset, 4: date and time, 5: IP address */
			__( "Hello,\n\nTwo-step verification of the account \"%2\$s\" on the site %1\$s was reset.\n\nHow: %3\$s\nTime: %4\$s\nIP address: %5\$s\n\nThis account can log in with just the password next time; if it is required, setup will be asked again.\nIf you do not know about this, change the password right away and let the company that built your site know.\n\nPuku", 'puku-toolkit' ),
			$site,
			$u->user_login,
			$neden,
			wp_date( 'j F Y, H:i' ),
			self::ip()
		);
		try {
			wp_mail( $alicilar, sprintf( /* translators: %s: site name */ __( '[%s] Two-step verification was reset', 'puku-toolkit' ), $site ), $metin );
		} catch ( \Throwable $e ) {
		}
	}

	public static function ip() {
		if ( class_exists( 'Erinay_Temel_Guvenlik' ) ) {
			return Erinay_Temel_Guvenlik::ip();
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	public static function kaydet( $uid, $eylem, $mesaj, $onem = 0 ) {
		if ( ! class_exists( 'Erinay_Islem' ) ) {
			return;
		}
		$u = get_userdata( $uid );
		Erinay_Islem::kaydet(
			array(
				'tur'       => 'kullanici',
				'eylem'     => $eylem,
				'nesne_tur' => 'user',
				'nesne_id'  => $uid,
				'nesne'     => $u ? $u->user_login : '',
				'mesaj'     => $mesaj,
				'kullanici' => is_user_logged_in() ? wp_get_current_user() : $u,
				'onem'      => $onem,
				'birlestir' => 0,
			)
		);
	}

	/* ---------- Cihazı hatırlama ---------- */

	private static function cihaz_cerezi( $uid ) {
		return 'erinay_2fa_c_' . substr( hash( 'sha256', $uid . '|' . wp_salt( 'auth' ) ), 0, 10 );
	}

	public static function cerez( $ad, $deger, $bitis ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			$ad,
			$deger,
			array(
				'expires'  => $bitis,
				'path'     => '/',
				'domain'   => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		if ( $bitis > time() ) {
			$_COOKIE[ $ad ] = $deger;
		} else {
			unset( $_COOKIE[ $ad ] );
		}
	}

	private static function cihazlar( $uid ) {
		$c   = (array) get_user_meta( $uid, self::M_CIHAZ, true );
		$top = count( $c );
		$c   = array_filter( $c, static function ( $b ) {
			return (int) $b > time();
		} );
		if ( count( $c ) !== $top ) {
			update_user_meta( $uid, self::M_CIHAZ, $c );
		}
		return $c;
	}

	public static function cihaz_sayisi( $uid ) {
		return count( self::cihazlar( $uid ) );
	}

	public static function cihaz_hatirla( $uid ) {
		$gun = (int) self::ayar( 'hatirla' );
		if ( $gun <= 0 ) {
			return;
		}
		$jeton = bin2hex( random_bytes( 24 ) );
		$bitis = time() + $gun * DAY_IN_SECONDS;
		$c     = self::cihazlar( $uid );
		$c[ hash( 'sha256', $jeton ) ] = $bitis;
		asort( $c );
		$c = array_slice( $c, -10, null, true ); // en çok 10 cihaz
		update_user_meta( $uid, self::M_CIHAZ, $c );
		self::cerez( self::cihaz_cerezi( $uid ), $jeton, $bitis );
	}

	public static function cihaz_hatirli_mi( $uid ) {
		if ( (int) self::ayar( 'hatirla' ) <= 0 ) {
			return false;
		}
		$ad = self::cihaz_cerezi( $uid );
		if ( empty( $_COOKIE[ $ad ] ) || ! is_string( $_COOKIE[ $ad ] ) ) {
			return false;
		}
		$c = self::cihazlar( $uid );
		$h = hash( 'sha256', sanitize_text_field( wp_unslash( $_COOKIE[ $ad ] ) ) );
		return isset( $c[ $h ] );
	}

	public static function cihazlari_unut( $uid ) {
		delete_user_meta( $uid, self::M_CIHAZ );
	}

	public static function sifre_sifirlandi( $user ) {
		if ( $user instanceof WP_User ) {
			self::cihazlari_unut( $user->ID );
		}
	}

	public static function profil_guncellendi( $uid, $eski ) {
		$yeni = get_userdata( $uid );
		if ( $eski instanceof WP_User && $yeni && $eski->user_pass !== $yeni->user_pass ) {
			self::cihazlari_unut( $uid );
		}
	}

	/* ---------- Hesap başına hatalı kod sınırı ---------- */

	/*
	 * Sayaç 0.6.8'den beri veritabanında tek sorguda (atomik) artar ve kod DOĞRULANMADAN ÖNCE sayılır. Eskiden
	 * "oku, artır, yaz" biçimindeydi: şifreyi bilen saldırgan aynı anda yüzlerce kod gönderip sınırı aşabiliyordu.
	 * Pencere 15 dakika; satır adı erinay_2fa_s_<uid>_<pencere>.
	 */
	private static function sayac_adi( $uid, $pencere = null ) {
		return 'erinay_2fa_s_' . (int) $uid . '_' . ( null === $pencere ? (int) floor( time() / 900 ) : (int) $pencere );
	}

	/*
	 * Kod deneme sayaçları bilerek doğrudan veritabanına yazılır ve okunur: aynı anda gelen denemeler tek sorguda (atomik)
	 * sayılmalı; nesne önbelleği eski değeri verirse kod tahmini sınırı aşılabilir. Sorgular prepare() ile hazırlanır.
	 */

	/** Bir deneme sayar, bu penceredeki toplamı döndürür. */
	public static function deneme_say( $uid ) {
		global $wpdb;
		$ad = self::sayac_adi( $uid );
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no') ON DUPLICATE KEY UPDATE option_value = option_value + 1", $ad ) );
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $ad ) );
		if ( 1 === $n ) {
			// Bu hesabın eski pencerelerini temizle.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name <> %s", $wpdb->esc_like( 'erinay_2fa_s_' . (int) $uid . '_' ) . '%', $ad ) );
		}
		return $n;
	}

	public static function kilitli_mi( $uid ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::sayac_adi( $uid ) ) ) >= self::KISI_SINIRI;
	}

	/** Eski çağrılarla uyum için: bir deneme sayar. */
	public static function hata_say( $uid ) {
		self::deneme_say( $uid );
	}

	public static function hata_sifirla( $uid ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'erinay_2fa_s_' . (int) $uid . '_' ) . '%' ) );
		delete_transient( 'erinay_2fa_h_' . $uid ); // 0.6.7 ve öncesinden kalan sayaç
	}

	/**
	 * Uygulama anahtarı kayıtlı ama çözülemiyor mu? wp-config.php'deki güvenlik anahtarları (salt) değişince olur:
	 * telefon uygulamasının kodları artık doğrulanamaz. Giriş ekranı kullanıcıya açıkça söyler (0.6.8).
	 */
	public static function anahtar_okunamiyor( $uid ) {
		$s = (string) get_user_meta( $uid, self::M_GIZLI, true );
		return 'uygulama' === self::yontem( $uid ) && '' !== $s && '' === self::coz( $s );
	}

	/** İki adımlı doğrulama açılınca/kapanınca hesabın sahibine bilgi maili (0.6.8). */
	private static function bildir( $uid, $acik ) {
		$u = get_userdata( $uid );
		if ( ! $u || ! is_email( $u->user_email ) ) {
			return;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$metin = sprintf(
			$acik
				/* translators: 1: name, 2: site name, 3: username, 4: date and time, 5: IP address */
				? __( "Hello %1\$s,\n\nTwo-step verification was turned on for your account \"%3\$s\" on the site %2\$s.\n\nTime: %4\$s\nIP address: %5\$s\n\nIf you did not do this, change your password right away and let the site administrator know.\n\nPuku", 'puku-toolkit' )
				/* translators: 1: name, 2: site name, 3: username, 4: date and time, 5: IP address */
				: __( "Hello %1\$s,\n\nTwo-step verification was turned off for your account \"%3\$s\" on the site %2\$s.\n\nTime: %4\$s\nIP address: %5\$s\n\nIf you did not do this, change your password right away and let the site administrator know.\n\nPuku", 'puku-toolkit' ),
			$u->display_name,
			$site,
			$u->user_login,
			wp_date( 'j F Y, H:i' ),
			self::ip()
		);
		/* translators: %s: site name */
		$konu = $acik ? __( '[%s] Two-step verification turned on', 'puku-toolkit' ) : __( '[%s] Two-step verification turned off', 'puku-toolkit' );
		try {
			wp_mail( $u->user_email, sprintf( $konu, $site ), $metin );
		} catch ( \Throwable $e ) {
		}
	}

	/* ---------- Şifreden sonra araya girme ---------- */

	public static function signon_isareti() {
		self::$signon = true;
	}

	/**
	 * Şifre doğruysa ve hesapta iki adımlı doğrulama varsa (ya da zorunluysa) oturum açılmadan
	 * kod sayfasına yönlendirir. wp_login henüz çalışmaz, çerez yazılmaz.
	 */
	public static function yakala( $user, $username, $password ) {
		if ( ! $user instanceof WP_User ) {
			return $user;
		}
		$xmlrpc = defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST;
		$rest   = defined( 'REST_REQUEST' ) && REST_REQUEST;
		if ( $xmlrpc || $rest ) {
			return 'yok' === self::durum( $user ) ? $user : new WP_Error( 'erinay_2fa', __( 'Two-step verification is on for this account; you cannot log in this way.', 'puku-toolkit' ) );
		}
		if ( ! self::$signon ) {
			return $user; // Şifre kontrolü için wp_authenticate çağıran başka kodlar (giriş değil).
		}
		self::acil_dosya( $user );
		$durum = self::durum( $user );
		if ( 'yok' === $durum || ( 'acik' === $durum && self::cihaz_hatirli_mi( $user->ID ) ) ) {
			return $user;
		}
		if ( self::kilitli_mi( $user->ID ) ) {
			return new WP_Error( 'erinay_2fa_kilit', __( '<strong>Error:</strong> Too many wrong codes were entered for this account. Try again in 15 minutes.', 'puku-toolkit' ) );
		}

		// Girişten sonra gidilecek adres: okunduğu anda yönlendirme adresi olarak temizlenir ve yalnız bu sitenin
		// (ya da izin verilen) adreslerine izin verilir; geçersizse boş kalır ve varsayılan adrese gidilir.
		// Bu işlev 'authenticate' süzgecinde, WordPress'in (ve WooCommerce'in) giriş formu gönderilirken çalışır. Giriş formu
		// ziyaretçi formudur ve WordPress ona nonce koymaz; doğrulama, kullanıcı adı + şifrenin kendisidir (yukarıda
		// denetlendi). Burada yalnız girişten sonra gidilecek adres ve "beni hatırla" seçimi okunur; hiçbir kayıt değişmez.
		// phpcs:disable WordPress.Security.NonceVerification -- yukarıdaki açıklama
		$yon = '';
		if ( isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ) {
			$yon = wp_validate_redirect( esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ), '' );
		} elseif ( isset( $_POST['redirect'] ) && is_string( $_POST['redirect'] ) ) {
			$yon = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect'] ) ), '' );
		}
		$ara      = Erinay_Yardim::istek_bayragi( 'interim-login' );
		$hatirla  = ! empty( $_POST['rememberme'] );
		// phpcs:enable WordPress.Security.NonceVerification

		Erinay_Iki_Adim_Giris::bekleyen_olustur(
			array(
				'uid'     => $user->ID,
				'hatirla' => $hatirla,
				'yon'     => $yon,
				'ara'     => $ara,
				'adim'    => 'acik' === $durum ? 'kod' : 'kur',
			)
		);
		$url = add_query_arg( 'action', self::EYLEM, wp_login_url() );
		if ( $ara ) {
			$url = add_query_arg( 'interim-login', '1', $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Acil sıfırlama dosyasının klasörü: yüklemeler klasörü, wp_upload_dir() ile çalışma anında bulunan tam yol
	 * (yüklemeler WordPress kökünün dışında olsa da doğru gösterilir). Parametre eski çağrılar için durur.
	 */
	public static function acil_klasor( $tam = true ) {
		unset( $tam );
		$u = wp_upload_dir( null, false );
		return wp_normalize_path( untrailingslashit( $u['basedir'] ) );
	}

	/**
	 * Yüklemeler klasöründeki erinay-2fa-sifirla.txt içinde bu kullanıcının adı ya da e-postası varsa sıfırlar ve dosyayı siler
	 * (tek kullanımlık; Puku bu dosyaya hiçbir zaman yazmaz). Başka bir kullanıcı için gerekirse dosya yeniden oluşturulur.
	 */
	private static function acil_dosya( $user ) {
		$d = self::acil_klasor( true ) . '/' . self::ACIL_DOSYA;
		if ( ! is_file( $d ) || ! is_readable( $d ) ) {
			return;
		}
		$bulundu = false;
		foreach ( preg_split( '/\R/', (string) Erinay_Yardim::dosya_oku( $d ) ) as $s ) {
			$k = strtolower( trim( $s ) );
			if ( '' !== $k && ( strtolower( $user->user_login ) === $k || strtolower( $user->user_email ) === $k ) ) {
				$bulundu = true;
				break;
			}
		}
		if ( ! $bulundu ) {
			return;
		}
		if ( self::yontem( $user->ID ) ) {
			self::sifirla( $user->ID, 'dosya' );
		}
		wp_delete_file( $d );
	}

	/* ---------- Pano ---------- */

	public static function kapsam_kullanicilari() {
		$roller = self::ayar( 'roller' );
		$liste  = array();
		if ( $roller ) {
			foreach ( get_users( array( 'role__in' => $roller, 'number' => 200 ) ) as $u ) {
				$liste[ $u->ID ] = $u;
			}
		}
		// Yalnız ayar ekranında, en çok 200 kullanıcı: iki adımlı doğrulamayı açmış kişiler listelenir.
		foreach ( get_users( array( 'meta_key' => self::M_YONTEM, 'number' => 200 ) ) as $u ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- yukarıdaki açıklama
			$liste[ $u->ID ] = $u;
		}
		return $liste;
	}

	public static function kutucuk( $k ) {
		$zorunlu = 0;
		$korumali = 0;
		foreach ( self::kapsam_kullanicilari() as $u ) {
			if ( self::zorunlu_mu( $u ) ) {
				$zorunlu++;
				if ( self::yontem( $u->ID ) ) {
					$korumali++;
				}
			}
		}
		$k[] = array(
			'etiket' => __( 'Two-step verification', 'puku-toolkit' ),
			'deger'  => $zorunlu ? $korumali . ' / ' . $zorunlu : __( 'No required role', 'puku-toolkit' ),
			'ikon'   => 'dashicons-smartphone',
			'ton'    => ( $zorunlu && $korumali === $zorunlu ) ? 'iyi' : 'uyari',
			/* translators: %d: number of accounts */
			'alt'    => $zorunlu ? ( $korumali === $zorunlu ? __( 'All protected', 'puku-toolkit' ) : sprintf( _n( '%d account has not set it up yet', '%d accounts have not set it up yet', $zorunlu - $korumali, 'puku-toolkit' ), $zorunlu - $korumali ) ) : __( 'Anyone can turn it on', 'puku-toolkit' ),
			'link'   => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
		);
		return $k;
	}
}

Erinay_Iki_Adim::baslat();
