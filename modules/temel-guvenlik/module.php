<?php
/**
 * Module Name: Basic Security
 * Description: Locks out password-guessing attacks, turns off XML-RPC, hides usernames, adds security headers and turns off code editing in the dashboard.
 * Version: 0.1.0
 * Icon: dashicons-shield
 * Category: guvenlik
 * Replaces: Limit Login Attempts, Wordfence (basic features)
 * Conflicts: wordfence/wordfence.php, better-wp-security/better-wp-security.php, ithemes-security-pro/ithemes-security-pro.php, all-in-one-wp-security-and-firewall/wp-security.php, limit-login-attempts-reloaded/limit-login-attempts-reloaded.php, loginizer/loginizer.php, sucuri-scanner/sucuri.php
 * Settings: erinay-guvenlik
 *
 * Kilitlenirseniz: wp-config.php içine define('ERINAY_GUVENLI_MOD', true); yazın, bütün modüller durur.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Temel_Guvenlik {

	const SECENEK      = 'erinay_guvenlik';
	const KILITLER     = 'erinay_guvenlik_kilitler'; // ip => array( bitis, sayi )
	const KAYIT        = 'erinay_guvenlik_kayit';    // son olaylar
	const SAYAC        = 'erinay_guvenlik_sayac';    // array( gun, n )
	const AYAR_SAYFASI = 'erinay-guvenlik';
	const KAYIT_SINIRI = 200;

	/** Cloudflare'in sunucu adresleri; yalnızca bunlardan gelen istekte CF-Connecting-IP'ye güvenilir. */
	private static $cloudflare = array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);

	private static $ip = null;

	public static function varsayilan() {
		return array(
			'sinir'      => 1,
			'deneme'     => 5,
			'sure'       => 15,
			'xmlrpc'     => 1,
			'kullanici'  => 1,
			'basliklar'  => 1,
			'duzenleme'  => 1,
			'surum'      => 1,
			'giris_mail' => 0,
			'guvenilir'  => array(),
		);
	}

	public static function ayar( $anahtar = null ) {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		return null === $anahtar ? $a : $a[ $anahtar ];
	}

	public static function jetpack_var() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( 'jetpack/jetpack.php' );
	}

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi (ayar sayfasındaki adlarla). */
	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'sinir'      => array( __( 'Login attempt limit', 'puku-toolkit' ), 'acik' ),
			/* translators: %s: number of attempts */
			'deneme'     => array( __( 'Failed attempts before lockout', 'puku-toolkit' ), __( '%s attempts', 'puku-toolkit' ) ),
			'sure'       => array( __( 'Lockout duration', 'puku-toolkit' ), 'dakika' ),
			'guvenilir'  => __( 'Trusted IP addresses', 'puku-toolkit' ),
			'xmlrpc'     => array( __( 'Turn off XML-RPC', 'puku-toolkit' ), 'acik' ),
			'kullanici'  => array( __( 'Hide usernames', 'puku-toolkit' ), 'acik' ),
			'basliklar'  => array( __( 'Security headers', 'puku-toolkit' ), 'acik' ),
			'duzenleme'  => array( __( 'Turn off code editing in the dashboard', 'puku-toolkit' ), 'acik' ),
			'surum'      => array( __( 'Hide the WordPress version', 'puku-toolkit' ), 'acik' ),
			'giris_mail' => array( __( 'Administrator login email', 'puku-toolkit' ), 'acik' ),
		);
		return $l;
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_action( 'erinay_modul_acildi_temel-guvenlik', array( __CLASS__, 'ilk_kurulum' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		Erinay_Guvenlik_Sayfa::baslat();

		$a = self::ayar();

		// 1. Giriş denemesi sınırı.
		if ( $a['sinir'] ) {
			add_filter( 'authenticate', array( __CLASS__, 'kilit_kontrol' ), 99, 3 );
			add_action( 'wp_login_failed', array( __CLASS__, 'hatali_giris' ), 10, 2 );
			add_action( 'lostpassword_post', array( __CLASS__, 'sifirlama_siniri' ), 20, 2 );
		}

		// 2. XML-RPC.
		if ( $a['xmlrpc'] ) {
			if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
				status_header( 403 );
				header( 'Content-Type: text/plain; charset=utf-8' );
				echo esc_html__( 'XML-RPC is turned off on this site.', 'puku-toolkit' );
				exit;
			}
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array' );
			remove_action( 'wp_head', 'rsd_link' );
			add_filter( 'wp_headers', array( __CLASS__, 'pingback_basligini_sil' ) );
			add_filter( 'pings_open', '__return_false' );
		}

		// 3. Kullanıcı adlarını gizleme.
		if ( $a['kullanici'] ) {
			add_filter( 'authenticate', array( __CLASS__, 'genel_hata' ), 100, 3 );
			add_filter( 'lostpassword_errors', array( __CLASS__, 'sifre_sifirlama' ), 99, 2 );
			add_filter( 'request', array( __CLASS__, 'yazar_taramasi' ) );
			add_filter( 'rest_pre_dispatch', array( __CLASS__, 'rest_kullanicilar' ), 10, 3 );
			add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'harita_kullanicilar' ), 10, 2 );
			add_filter( 'oembed_response_data', array( __CLASS__, 'oembed_yazar' ) );
		}

		// 4. Güvenlik başlıkları.
		if ( $a['basliklar'] ) {
			add_action( 'send_headers', array( __CLASS__, 'basliklar' ) );
			add_action( 'login_init', array( __CLASS__, 'basliklar' ) );
			add_action( 'admin_init', array( __CLASS__, 'basliklar' ) );
		}

		// 5. Panelden kod düzenleme.
		if ( $a['duzenleme'] ) {
			add_filter( 'map_meta_cap', array( __CLASS__, 'duzenlemeyi_kapat' ), 10, 2 );
		}

		// 6. Sürüm numarası.
		if ( $a['surum'] ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
			add_filter( 'style_loader_src', array( __CLASS__, 'surum_gizle' ), 99 );
			add_filter( 'script_loader_src', array( __CLASS__, 'surum_gizle' ), 99 );
		}

		// Yönetici girişi maili.
		if ( $a['giris_mail'] ) {
			add_action( 'wp_login', array( __CLASS__, 'giris_maili' ), 20, 2 );
		}
	}

	public static function ilk_kurulum() {
		if ( false !== get_option( self::SECENEK, false ) ) {
			return;
		}
		$a = self::varsayilan();
		// Jetpack XML-RPC ile çalışır; kuruluysa bozmamak için kapalı başlat.
		if ( self::jetpack_var() ) {
			$a['xmlrpc'] = 0;
		}
		add_option( self::SECENEK, $a, '', true );
	}

	/* ---------- IP ---------- */

	public static function ip() {
		if ( null !== self::$ip ) {
			return self::$ip;
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = '0.0.0.0';
		}
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && self::aralikta_mi( $ip, self::$cloudflare ) ) {
			$cf = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
				$ip = $cf;
			}
		}
		self::$ip = $ip;
		return $ip;
	}

	/** IP bu aralıklardan (CIDR) birinde mi? IPv4 ve IPv6. */
	public static function aralikta_mi( $ip, $araliklar ) {
		// Geçersiz adres inet_pton() uyarısına yol açmasın diye önce doğrulanır (uyarıyı @ ile susturmak yerine).
		$ikili = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
		if ( false === $ikili ) {
			return false;
		}
		foreach ( $araliklar as $aralik ) {
			list( $ag, $bit ) = array_pad( explode( '/', $aralik, 2 ), 2, null );
			$ag_ikili = filter_var( $ag, FILTER_VALIDATE_IP ) ? inet_pton( $ag ) : false;
			if ( false === $ag_ikili || strlen( $ag_ikili ) !== strlen( $ikili ) ) {
				continue;
			}
			$bit   = null === $bit ? strlen( $ikili ) * 8 : (int) $bit;
			$tam   = intdiv( $bit, 8 );
			$kalan = $bit % 8;
			if ( substr( $ikili, 0, $tam ) !== substr( $ag_ikili, 0, $tam ) ) {
				continue;
			}
			if ( $kalan ) {
				$maske = chr( ( 0xff << ( 8 - $kalan ) ) & 0xff );
				if ( ( $ikili[ $tam ] & $maske ) !== ( $ag_ikili[ $tam ] & $maske ) ) {
					continue;
				}
			}
			return true;
		}
		return false;
	}

	public static function guvenilir_mi( $ip ) {
		return in_array( $ip, (array) self::ayar( 'guvenilir' ), true );
	}

	/* ---------- Giriş denemesi sınırı ---------- */

	/**
	 * Sayılan ve kilitlenen adres. IPv4'te adresin kendisi; IPv6'da /64 bloğu: tek bir bağlantıya genellikle bütün blok
	 * verilir, adres adres saymak saldırganın blok içinde adres değiştirerek kilitten kurtulmasına izin verirdi.
	 */
	public static function kilit_adresi( $ip ) {
		if ( false !== strpos( $ip, ':' ) ) {
			$ikili = filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? inet_pton( $ip ) : false;
			if ( false !== $ikili && 16 === strlen( $ikili ) ) {
				return inet_ntop( substr( $ikili, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
			}
		}
		return $ip;
	}

	/**
	 * Hatalı deneme sayacının kayıt adı: adres + saat dilimi. Sayaç başarılı girişte SIFIRLANMAZ (hesap açabilen biri
	 * araya kendi başarılı girişini koyarak sınırsız deneme yapamasın); saat değişince kendiliğinden yeni sayaç başlar.
	 */
	private static function sayac_anahtari( $ip, $saat = null ) {
		return 'erinay_gd_' . md5( self::kilit_adresi( $ip ) ) . '_' . ( null === $saat ? (int) floor( time() / HOUR_IN_SECONDS ) : (int) $saat );
	}

	/*
	 * Deneme sayaçları bilerek doğrudan veritabanına yazılır ve okunur: aynı anda gelen saldırı istekleri tek sorguda (atomik)
	 * sayılmalı; nesne önbelleği (Redis vb.) eski değeri verirse kilit geç devreye girer. Sorgular prepare() ile hazırlanır.
	 */

	/** Bu saatteki hatalı deneme sayısı (önbellek atlanarak doğrudan veritabanından). */
	public static function deneme_sayisi( $ip, $tur = 'gd' ) {
		global $wpdb;
		$ad = 'gd' === $tur ? self::sayac_anahtari( $ip ) : self::sayac_adi( $tur, $ip );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $ad ) );
	}

	private static function sayac_adi( $tur, $ip ) {
		return 'erinay_' . $tur . '_' . md5( self::kilit_adresi( $ip ) ) . '_' . (int) floor( time() / HOUR_IN_SECONDS );
	}

	/**
	 * Sayacı tek sorguda (atomik) bir artırır ve yeni değeri döndürür. Aynı anda gelen onlarca istek artık hepsi
	 * "ilk deneme" sayılamaz. Eski saatlerin sayaçları ara sıra silinir.
	 */
	private static function sayac_artir( $ad ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no') ON DUPLICATE KEY UPDATE option_value = option_value + 1", $ad ) );
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $ad ) );
		if ( 1 === $n && 0 === wp_rand( 0, 19 ) ) {
			self::eski_sayaclari_sil();
		}
		return $n;
	}

	private static function sayac_sil( $ad ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => $ad ) );
	}

	/** Bu ve önceki saat dışındaki sayaç kayıtlarını siler. */
	public static function eski_sayaclari_sil() {
		global $wpdb;
		$s = (int) floor( time() / HOUR_IN_SECONDS );
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE ( option_name LIKE %s OR option_name LIKE %s ) AND option_name NOT LIKE %s AND option_name NOT LIKE %s",
				$wpdb->esc_like( 'erinay_gd_' ) . '%',
				$wpdb->esc_like( 'erinay_su_' ) . '%',
				'%' . $wpdb->esc_like( '_' . $s ),
				'%' . $wpdb->esc_like( '_' . ( $s - 1 ) )
			)
		);
	}

	public static function kilitler() {
		$k   = (array) get_option( self::KILITLER, array() );
		$simdi = time();
		$deg = false;
		foreach ( $k as $ip => $b ) {
			// Süresi bir gün önce dolmuş kayıtlar silinir (artan süre hesabı için bir gün tutulur).
			if ( $b['bitis'] < $simdi - DAY_IN_SECONDS ) {
				unset( $k[ $ip ] );
				$deg = true;
			}
		}
		if ( $deg ) {
			update_option( self::KILITLER, $k, false );
		}
		return $k;
	}

	public static function kilit_bitisi( $ip ) {
		$k  = self::kilitler();
		$ip = self::kilit_adresi( $ip );
		return ( isset( $k[ $ip ] ) && $k[ $ip ]['bitis'] > time() ) ? (int) $k[ $ip ]['bitis'] : 0;
	}

	private static function dakika_metni( $saniye ) {
		$dk = max( 1, (int) ceil( $saniye / 60 ) );
		if ( $dk >= 120 ) {
			$s = (int) ceil( $dk / 60 );
			/* translators: %d: number of hours */
			return sprintf( _n( '%d hour', '%d hours', $s, 'puku-toolkit' ), $s );
		}
		/* translators: %d: number of minutes */
		return sprintf( _n( '%d minute', '%d minutes', $dk, 'puku-toolkit' ), $dk );
	}

	/** Kilitli IP'den gelen giriş denemesini doğru şifre olsa bile reddeder. */
	public static function kilit_kontrol( $user, $username, $password ) {
		if ( '' === (string) $username ) {
			return $user;
		}
		$ip = self::ip();
		if ( self::guvenilir_mi( $ip ) ) {
			return $user;
		}
		$bitis = self::kilit_bitisi( $ip );
		if ( $bitis ) {
			/* translators: %s: waiting time, e.g. "15 minutes" */
			return new WP_Error( 'erinay_kilit', sprintf( __( '<strong>Error:</strong> Too many failed attempts. Please try again in %s.', 'puku-toolkit' ), self::dakika_metni( $bitis - time() ) ) );
		}
		return $user;
	}

	public static function hatali_giris( $username, $error = null ) {
		if ( '' === (string) $username ) {
			return;
		}
		$ip    = self::ip();
		$kilit = is_wp_error( $error ) && 'erinay_kilit' === $error->get_error_code();
		self::say();

		if ( self::guvenilir_mi( $ip ) ) {
			self::kaydet_olay( 'hata', $ip, $username );
			return;
		}
		if ( $kilit ) {
			self::kaydet_olay( 'kilitli', $ip, $username );
			return;
		}

		$anahtar = self::sayac_anahtari( $ip );
		$sayi    = self::sayac_artir( $anahtar );
		$a       = self::ayar();

		if ( $sayi >= (int) $a['deneme'] ) {
			self::sayac_sil( $anahtar );
			wp_cache_delete( self::KILITLER, 'options' ); // Aynı anda kilitleyen başka istek olabilir; en güncel listeyi oku.
			$k     = self::kilitler();
			$adr   = self::kilit_adresi( $ip );
			// Aynı anda gelen isteklerden biri az önce kilitlediyse kilidi ikinci kez (4 katına) uzatma.
			if ( isset( $k[ $adr ] ) && $k[ $adr ]['bitis'] > time() ) {
				self::kaydet_olay( 'kilitli', $ip, $username );
				return;
			}
			$kez   = isset( $k[ $adr ] ) ? (int) $k[ $adr ]['sayi'] + 1 : 1;
			$dk    = min( 1440, (int) $a['sure'] * (int) pow( 4, $kez - 1 ) );
			$k[ $adr ] = array(
				'bitis' => time() + $dk * 60,
				'sayi'  => $kez,
			);
			update_option( self::KILITLER, $k, false );
			self::kaydet_olay( 'kilit', $ip, $username, $dk );
		} else {
			self::kaydet_olay( 'hata', $ip, $username );
		}
	}

	/**
	 * Başarılı giriş sayacı SIFIRLAMAZ. (Eskiden sıfırlıyordu: hesap açılabilen bir sitede saldırgan, yönetici şifresini
	 * denerken araya kendi hesabıyla bir giriş koyarak sayacı sıfırlıyor, tek adresten sınırsız deneme yapabiliyordu.)
	 * Sayaç saat değişince kendiliğinden biter.
	 */
	public static function basarili_giris( $user_login, $user ) {
	}

	/* ---------- Şifremi unuttum sınırı ---------- */

	const SIFIRLAMA_SINIRI = 5; // aynı adresten saatte.

	/** Aynı adresten saatte en fazla 5 "şifremi unuttum" isteği: bir kullanıcıya art arda sıfırlama maili yollanamaz. */
	public static function sifirlama_siniri( $errors, $user_data = null ) {
		if ( ! is_wp_error( $errors ) || $errors->has_errors() ) {
			return;
		}
		$ip = self::ip();
		if ( self::guvenilir_mi( $ip ) ) {
			return;
		}
		if ( self::sayac_artir( self::sayac_adi( 'su', $ip ) ) > self::SIFIRLAMA_SINIRI ) {
			$errors->add( 'erinay_cok_istek', __( '<strong>Error:</strong> Too many password reset requests. Please try again in an hour.', 'puku-toolkit' ) );
			self::say();
		}
	}

	/** Hatalı kullanıcı adı / şifre için tek tip mesaj; kullanıcı adının doğru olup olmadığı belli olmaz. */
	public static function genel_hata( $user, $username, $password ) {
		if ( ! is_wp_error( $user ) ) {
			return $user;
		}
		if ( ! in_array( $user->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ), true ) ) {
			return $user;
		}
		$mesaj = __( '<strong>Error:</strong> The username or password is incorrect.', 'puku-toolkit' );
		if ( self::ayar( 'sinir' ) && ! self::guvenilir_mi( self::ip() ) ) {
			$kalan = (int) self::ayar( 'deneme' ) - ( self::deneme_sayisi( self::ip() ) + 1 );
			if ( $kalan <= 0 ) {
				$mesaj = __( '<strong>Error:</strong> Too many failed attempts. Please try again later.', 'puku-toolkit' );
			} elseif ( $kalan <= 2 ) {
				/* translators: %d: remaining attempts */
				$mesaj .= ' ' . sprintf( __( 'Attempts left: %d.', 'puku-toolkit' ), $kalan );
			}
		}
		$yeni = new WP_Error( 'erinay_hatali', $mesaj );
		return $yeni;
	}

	/**
	 * Şifremi unuttum: kullanıcı yoksa WordPress "böyle bir hesap yok" der ve kullanıcı adını ele verir.
	 * Bu durumda başarılı istekteki gibi "e-postanızı kontrol edin" sayfasına gidilir; mail gönderilmez.
	 * Başka eklentilerin hataları (ör. captcha) olduğu gibi kalır.
	 */
	public static function sifre_sifirlama( $errors, $user_data ) {
		global $pagenow;
		if ( $user_data || 'wp-login.php' !== $pagenow || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return $errors;
		}
		$kodlar = $errors->get_error_codes();
		if ( array_diff( $kodlar, array( 'invalid_email' ) ) ) {
			return $errors; // Boş alan veya başka eklentinin hatası.
		}
		// WordPress'in 'şifremi unuttum' formu ziyaretçi formudur, nonce taşımaz; burada yalnız formun kendi dönüş adresi okunur.
		// Adres okunduğu anda temizlenir ve yalnız bu sitenin adreslerine izin verilir (wp_validate_redirect + wp_safe_redirect).
		$hedef = ! empty( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yukarıdaki açıklama
		wp_safe_redirect( '' !== $hedef ? $hedef : 'wp-login.php?checkemail=confirm' );
		exit;
	}

	/* ---------- Kayıt ---------- */

	private static function say() {
		$gun = wp_date( 'Y-m-d' );
		$s   = (array) get_option( self::SAYAC, array() );
		if ( ! isset( $s['gun'] ) || $s['gun'] !== $gun ) {
			$s = array( 'gun' => $gun, 'n' => 0 );
		}
		$s['n']++;
		update_option( self::SAYAC, $s, false );
	}

	public static function bugun_sayisi() {
		$s = (array) get_option( self::SAYAC, array() );
		return ( isset( $s['gun'] ) && wp_date( 'Y-m-d' ) === $s['gun'] ) ? (int) $s['n'] : 0;
	}

	private static function kaydet_olay( $tur, $ip, $kullanici, $dk = 0 ) {
		$k   = (array) get_option( self::KAYIT, array() );
		// 30 günden eski olaylar tutulmaz (kullanıcı adı ve IP kişisel veridir).
		$esik = time() - 30 * DAY_IN_SECONDS;
		$k    = array_values(
			array_filter(
				$k,
				static function ( $o ) use ( $esik ) {
					return isset( $o['z'] ) && $o['z'] >= $esik;
				}
			)
		);
		$k[] = array(
			'z'  => time(),
			't'  => $tur,
			'ip' => $ip,
			'k'  => mb_substr( sanitize_user( (string) $kullanici ), 0, 60 ),
			'dk' => (int) $dk,
		);
		if ( count( $k ) > self::KAYIT_SINIRI ) {
			$k = array_slice( $k, -self::KAYIT_SINIRI );
		}
		update_option( self::KAYIT, $k, false );
	}

	/* ---------- Diğer korumalar ---------- */

	public static function pingback_basligini_sil( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	}

	/** Giriş yapmamış ziyaretçinin ?author=1 ile kullanıcı adı taramasını 404 yapar. */
	public static function yazar_taramasi( $qv ) {
		if ( is_admin() || is_user_logged_in() ) {
			return $qv;
		}
		if ( Erinay_Yardim::sorgu_var( 'author' ) || ( isset( $qv['author'] ) && is_numeric( $qv['author'] ) && ! isset( $qv['author_name'] ) ) ) {
			return array( 'error' => '404' );
		}
		return $qv;
	}

	public static function rest_kullanicilar( $sonuc, $sunucu, $istek ) {
		if ( 0 === strpos( $istek->get_route(), '/wp/v2/users' ) && ! is_user_logged_in() ) {
			return new WP_Error( 'rest_forbidden', 'Bu bilgi gizli.', array( 'status' => 401 ) );
		}
		return $sonuc;
	}

	public static function harita_kullanicilar( $saglayici, $ad ) {
		return 'users' === $ad ? false : $saglayici;
	}

	public static function oembed_yazar( $veri ) {
		unset( $veri['author_name'], $veri['author_url'] );
		return $veri;
	}

	public static function basliklar() {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	}

	public static function duzenlemeyi_kapat( $yetkiler, $yetki ) {
		if ( in_array( $yetki, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
			return array( 'do_not_allow' );
		}
		return $yetkiler;
	}

	/** ?ver=<WordPress sürümü> yerine sürümü ele vermeyen bir değer koyar (önbellek yenileme bozulmaz). */
	public static function surum_gizle( $src ) {
		$surum = get_bloginfo( 'version' );
		if ( $src && false !== strpos( $src, 'ver=' . $surum ) ) {
			$src = add_query_arg( 'ver', substr( md5( $surum . wp_salt( 'nonce' ) ), 0, 8 ), $src );
		}
		return $src;
	}

	public static function giris_maili( $user_login, $user ) {
		if ( ! $user instanceof WP_User || ! user_can( $user, 'manage_options' ) || ! $user->user_email ) {
			return;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$tarayici = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '-';
		$metin = sprintf(
			/* translators: 1: user name, 2: site name, 3: date and time, 4: IP address, 5: browser */
			__( "Hello %1\$s,\n\nSomeone logged in to %2\$s with your administrator account.\n\nTime: %3\$s\nIP address: %4\$s\nBrowser: %5\$s\n\nIf this was not you, change your password right away.\n\nPuku", 'puku-toolkit' ),
			$user->display_name,
			$site,
			wp_date( 'j F Y, H:i' ),
			self::ip(),
			$tarayici
		);
		// Hosting mail() fonksiyonunu kapatmışsa wp_mail Error fırlatabilir; giriş bu yüzden bozulmasın.
		try {
			/* translators: %s: site name */
			wp_mail( $user->user_email, sprintf( __( '[%s] Administrator login', 'puku-toolkit' ), $site ), $metin );
		} catch ( \Throwable $e ) {
			return;
		}
	}

	/**
	 * Site bir aracı sunucunun (Cloudflare dışı CDN, ters vekil, yük dengeleyici) arkasında mı görünüyor?
	 * Öyleyse bütün ziyaretçiler aynı adresten gelir: tek saldırgan herkesi kilitler. Ayar sayfası uyarı gösterir.
	 */
	public static function vekil_supheli() {
		$ham = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : '';
		if ( ! filter_var( $ham, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && self::aralikta_mi( $ham, self::$cloudflare ) ) {
			return false; // Cloudflare tanınıyor, gerçek adres okunuyor.
		}
		$ozel = ! filter_var( $ham, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		if ( $ozel && ! in_array( $ham, array( '127.0.0.1', '::1' ), true ) ) {
			return true; // Sunucu ziyaretçiyi iç ağ adresiyle görüyor.
		}
		foreach ( array( 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_FORWARDED', 'HTTP_X_QC_POP', 'HTTP_X_SUCURI_CLIENTIP' ) as $b ) {
			if ( ! empty( $_SERVER[ $b ] ) ) {
				$deger = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $b ] ) ) )[0] );
				if ( 'HTTP_X_QC_POP' === $b || ( filter_var( $deger, FILTER_VALIDATE_IP ) && $deger !== $ham ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/* ---------- Pano ---------- */

	public static function kutucuk( $k ) {
		$kilitli = 0;
		foreach ( self::kilitler() as $b ) {
			if ( $b['bitis'] > time() ) {
				$kilitli++;
			}
		}
		$k[] = array(
			'etiket' => __( 'Blocked today', 'puku-toolkit' ),
			/* translators: %d: number of attempts */
			'deger'  => sprintf( _n( '%d attempt', '%d attempts', self::bugun_sayisi(), 'puku-toolkit' ), self::bugun_sayisi() ),
			'ikon'   => 'dashicons-shield',
			'ton'    => $kilitli ? 'uyari' : 'iyi',
			/* translators: %d: number of locked IP addresses */
			'alt'    => $kilitli ? sprintf( _n( '%d IP locked', '%d IPs locked', $kilitli, 'puku-toolkit' ), $kilitli ) : __( 'No locked IPs', 'puku-toolkit' ),
			'link'   => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
		);
		return $k;
	}
}

Erinay_Temel_Guvenlik::baslat();
