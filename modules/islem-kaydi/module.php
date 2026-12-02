<?php
/**
 * Module Name: Activity Log
 * Description: Records who changed what and when in the dashboard: content, plugins, themes, users, settings and logins. Claude's actions are shown separately; setting changes can be undone.
 * Version: 0.1.0
 * Icon: dashicons-backup
 * Category: guvenlik
 * Replaces: WP Activity Log, Simple History
 * Conflicts: wp-security-audit-log/wp-security-audit-log.php, wp-security-audit-log-premium/wp-security-audit-log.php, simple-history/index.php, aryo-activity-log/aryo-activity-log.php
 * Settings: erinay-islem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/olaylar.php';
require_once __DIR__ . '/sayfa.php';

final class Erinay_Islem {

	const SECENEK       = 'erinay_islem';
	const TABLO_SURUM   = '1';
	const TABLO_SECENEK = 'erinay_islem_tablo';
	const CRON          = 'erinay_islem_temizle';
	const UST_SINIR     = 100000;
	const DEGER_SINIR   = 50000; // geri alma için saklanan değerin en fazla boyutu (bayt)

	/** Dışarıdan belirlenen kaynak (ör. ileride Claude modülü "claude" der). */
	private static $kaynak = null;

	/** Bu istekte gönderilecek uyarı mailleri. */
	private static $mailler = array();

	public static function tablo() {
		global $wpdb;
		return $wpdb->prefix . 'erinay_islem';
	}

	public static function varsayilan() {
		return array(
			'gun'         => 90,  // 30 | 90 | 180 | 365 | 0
			'ip'          => 'tam', // tam | kisa | yok
			'mail'        => 0,
			'mail_adres'  => '',
			'mail_olay'   => array( 'yonetici', 'eklenti', 'giris' ),
		);
	}

	public static function ayar( $anahtar = null ) {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		return null === $anahtar ? $a : ( isset( $a[ $anahtar ] ) ? $a[ $anahtar ] : null );
	}

	public static function baslat() {
		if ( get_option( self::TABLO_SECENEK ) !== self::TABLO_SURUM ) {
			self::tablo_kur();
		}
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'rest_rota' ), 1, 3 );
		add_action( self::CRON, array( __CLASS__, 'temizle' ) );
		add_action( 'erinay_modul_kapandi_islem-kaydi', array( __CLASS__, 'cron_kaldir' ) );
		add_action( 'shutdown', array( __CLASS__, 'mailleri_gonder' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'kendi_alan_adlari' ), 5 );
		Erinay_Islem_Olaylar::baslat();
		Erinay_Islem_Sayfa::baslat();
	}

	/** Bu modülün ve WordPress'in temel ayarlarının alan adları. */
	public static function kendi_alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'gun'        => array( __( 'Retention period', 'puku-toolkit' ), 'gun' ),
			'ip'         => array( __( 'IP address', 'puku-toolkit' ), array( 'tam' => __( 'Full', 'puku-toolkit' ), 'kisa' => __( 'Shortened', 'puku-toolkit' ), 'yok' => __( 'Do not save', 'puku-toolkit' ) ) ),
			'mail'       => array( __( 'Alert email', 'puku-toolkit' ), 'acik' ),
			'mail_olay'  => array( __( 'Events that send an alert', 'puku-toolkit' ), array( 'yonetici' => __( 'New administrator', 'puku-toolkit' ), 'eklenti' => __( 'Plugin/theme installed', 'puku-toolkit' ), 'giris' => __( 'Many failed logins', 'puku-toolkit' ) ) ),
			'mail_adres' => array( __( 'Alert address', 'puku-toolkit' ), array( '' => __( 'Administrator email', 'puku-toolkit' ) ) ),
		);
		$deger = __( 'Value', 'puku-toolkit' );
		$acik  = array( '' => array( $deger, 'acik' ) );
		foreach ( array( 'blog_public', 'users_can_register', 'comment_moderation' ) as $s ) {
			$l[ $s ] = $acik;
		}
		$l['default_comment_status'] = array( '' => array( $deger, array( 'open' => __( 'On', 'puku-toolkit' ), 'closed' => __( 'Off', 'puku-toolkit' ), '' => __( 'Off', 'puku-toolkit' ) ) ) );
		$l['show_on_front']          = array( '' => array( $deger, array( 'posts' => __( 'Latest posts', 'puku-toolkit' ), 'page' => __( 'A static page', 'puku-toolkit' ) ) ) );
		$l['default_role']           = array(
			'' => array(
				$deger,
				function ( $v ) {
					$r = wp_roles()->get_names();
					return isset( $r[ $v ] ) ? translate_user_role( $r[ $v ] ) : $v;
				},
			),
		);
		$l['site_icon'] = array(
			'' => array(
				$deger,
				function ( $v ) {
					return (int) $v ? get_the_title( (int) $v ) . ' (#' . (int) $v . ')' : _x( '(none)', 'missing value', 'puku-toolkit' );
				},
			),
		);
		return $l;
	}

	public static function tablo_kur() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::tablo();
		dbDelta(
			"CREATE TABLE $t (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				zaman datetime NOT NULL,
				kullanici_id bigint(20) unsigned NOT NULL DEFAULT 0,
				kullanici varchar(100) NOT NULL DEFAULT '',
				kaynak varchar(10) NOT NULL DEFAULT 'panel',
				tur varchar(20) NOT NULL,
				eylem varchar(40) NOT NULL,
				nesne_tur varchar(30) NOT NULL DEFAULT '',
				nesne_id bigint(20) unsigned NOT NULL DEFAULT 0,
				nesne varchar(255) NOT NULL DEFAULT '',
				mesaj text NOT NULL,
				ayrinti longtext NOT NULL,
				ip varchar(45) NOT NULL DEFAULT '',
				onem tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY zaman (zaman),
				KEY tur (tur),
				KEY kullanici_id (kullanici_id),
				KEY kaynak (kaynak)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( self::TABLO_SECENEK, self::TABLO_SURUM, true );
	}

	public static function cron_kaldir() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ---------- Kaynak ---------- */

	/** REST isteğinin rotasını not eder; Claude bağlantıları buradan tanınır. */
	private static $rota = '';

	public static function rest_rota( $sonuc, $sunucu, $istek ) {
		if ( '' === self::$rota && is_object( $istek ) && method_exists( $istek, 'get_route' ) ) {
			self::$rota = (string) $istek->get_route();
		}
		return $sonuc;
	}

	/** Claude modülü gibi bileşenler isteğin kaynağını kendisi söyleyebilir. */
	public static function kaynak_belirle( $kaynak ) {
		self::$kaynak = sanitize_key( $kaynak );
	}

	public static function kaynak() {
		if ( null !== self::$kaynak ) {
			return self::$kaynak;
		}
		$k = 'site';
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$k = 'cli';
		} elseif ( wp_doing_cron() ) {
			$k = 'cron';
		} elseif ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			$k = 'xmlrpc';
		} elseif ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || '' !== self::$rota ) {
			// Novamira, MCP Adapter ve Abilities API üzerinden gelen istekler Claude bağlantısıdır.
			$k = preg_match( '#^/(novamira|mcp|wp-abilities|abilities)#i', self::$rota ) ? 'claude' : 'rest';
			// Blok düzenleyici de REST kullanır: oturum çereziyle gelen istek paneldir.
			if ( 'rest' === $k && is_user_logged_in() && ! empty( $_SERVER['HTTP_X_WP_NONCE'] ) ) {
				$k = 'panel';
			}
		} elseif ( is_admin() || wp_doing_ajax() ) {
			$k = 'panel';
		}
		return (string) apply_filters( 'erinay_islem_kaynak', $k );
	}

	public static function kaynak_adlari() {
		return array(
			'panel'  => 'Panel',
			'claude' => 'Claude',
			'cli'    => 'WP-CLI',
			'cron'   => __( 'Scheduled task', 'puku-toolkit' ),
			'rest'   => __( 'External app', 'puku-toolkit' ),
			'xmlrpc' => 'XML-RPC',
			'site'   => __( 'Site', 'puku-toolkit' ),
		);
	}

	/* ---------- Kişi ve IP ---------- */

	/** Kaydedilecek kullanıcı: panel kullanıcısı (yazı düzenleyebilen) değilse null. */
	public static function panel_kullanicisi( $user = null ) {
		$u = $user ? $user : wp_get_current_user();
		return ( $u && $u->exists() && user_can( $u, 'edit_posts' ) ) ? $u : null;
	}

	public static function ip() {
		$tur = self::ayar( 'ip' );
		if ( 'yok' === $tur ) {
			return '';
		}
		$ip = class_exists( 'Erinay_Temel_Guvenlik' ) ? Erinay_Temel_Guvenlik::ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		if ( 'kisa' === $tur ) {
			$ip = false !== strpos( $ip, ':' ) ? implode( ':', array_slice( explode( ':', $ip ), 0, 3 ) ) . '::' : preg_replace( '/\.\d+$/', '.xxx', $ip );
		}
		return $ip;
	}

	/* ---------- Kayıt ---------- */

	/**
	 * Bir işlemi kaydeder.
	 *
	 * @param array $o tur, eylem, mesaj (zorunlu); nesne_tur, nesne_id, nesne, ayrinti (dizi), onem, kullanici (WP_User|0), birlestir (sn)
	 * @return int kayıt numarası (0 = kaydedilmedi)
	 */
	public static function kaydet( $o ) {
		global $wpdb;
		$u = array_key_exists( 'kullanici', $o ) ? $o['kullanici'] : self::panel_kullanicisi();
		if ( ! array_key_exists( 'kullanici', $o ) && ! $u && is_user_logged_in() && empty( $o['herkes'] ) ) {
			return 0; // müşteri/abone işlemleri kaydedilmez
		}
		$kaynak = isset( $o['kaynak'] ) ? $o['kaynak'] : self::kaynak();
		$satir  = array(
			'zaman'        => current_time( 'mysql', true ),
			'kullanici_id' => $u ? (int) $u->ID : 0,
			'kullanici'    => $u ? mb_substr( $u->display_name ? $u->display_name : $u->user_login, 0, 100 ) : ( 'claude' === $kaynak ? 'Claude' : '' ),
			'kaynak'       => $kaynak,
			'tur'          => $o['tur'],
			'eylem'        => $o['eylem'],
			'nesne_tur'    => isset( $o['nesne_tur'] ) ? (string) $o['nesne_tur'] : '',
			'nesne_id'     => isset( $o['nesne_id'] ) ? (int) $o['nesne_id'] : 0,
			'nesne'        => isset( $o['nesne'] ) ? mb_substr( wp_strip_all_tags( (string) $o['nesne'] ), 0, 255 ) : '',
			'mesaj'        => (string) $o['mesaj'],
			'ayrinti'      => isset( $o['ayrinti'] ) && $o['ayrinti'] ? wp_json_encode( $o['ayrinti'] ) : '',
			'ip'           => self::ip(),
			'onem'         => isset( $o['onem'] ) ? (int) $o['onem'] : 0,
		);

		// Aynı kişi aynı nesnede aynı işlemi kısa sürede tekrarladıysa (blok düzenleyici iki kez kaydeder) tek satır kalır.
		$sure = isset( $o['birlestir'] ) ? (int) $o['birlestir'] : 60;
		if ( $sure > 0 ) {
			$onceki = $wpdb->get_row( $wpdb->prepare( 'SELECT id, ayrinti FROM %i WHERE kullanici_id = %d AND tur = %s AND eylem = %s AND nesne_tur = %s AND nesne_id = %d AND nesne = %s AND zaman >= %s ORDER BY id DESC LIMIT 1', self::tablo(), $satir['kullanici_id'], $satir['tur'], $satir['eylem'], $satir['nesne_tur'], $satir['nesne_id'], $satir['nesne'], gmdate( 'Y-m-d H:i:s', time() - $sure ) ), ARRAY_A );
			if ( $onceki ) {
				$ayr = self::birlestir( json_decode( (string) $onceki['ayrinti'], true ), isset( $o['ayrinti'] ) ? $o['ayrinti'] : array() );
				$wpdb->update( self::tablo(), array( 'zaman' => $satir['zaman'], 'mesaj' => $satir['mesaj'], 'ayrinti' => $ayr ? wp_json_encode( $ayr ) : '' ), array( 'id' => (int) $onceki['id'] ) );
				return (int) $onceki['id'];
			}
		}
		$wpdb->insert( self::tablo(), $satir );
		$id = (int) $wpdb->insert_id;
		do_action( 'erinay_islem_kaydedildi', $id, $satir, $o );
		return $id;
	}

	/** Birleştirilen kayıtta ilk "eski" değer korunur, "yeni" değer güncellenir. */
	private static function birlestir( $eski, $yeni ) {
		$eski = is_array( $eski ) ? $eski : array();
		$yeni = is_array( $yeni ) ? $yeni : array();
		if ( ! $eski ) {
			return $yeni;
		}
		$sonuc = array_merge( $eski, $yeni );
		if ( isset( $eski['alanlar'], $yeni['alanlar'] ) ) {
			$alan = array();
			foreach ( $eski['alanlar'] as $a ) {
				$alan[ $a['ad'] ] = $a;
			}
			foreach ( $yeni['alanlar'] as $a ) {
				$alan[ $a['ad'] ] = isset( $alan[ $a['ad'] ] ) ? array_merge( $a, array( 'eski' => $alan[ $a['ad'] ]['eski'] ) ) : $a;
			}
			$sonuc['alanlar'] = array_values( $alan );
		}
		if ( array_key_exists( 'eski_tam', $eski ) ) {
			$sonuc['eski_tam'] = $eski['eski_tam'];
		}
		return $sonuc;
	}

	/* ---------- Değerleri gösterme ---------- */

	/** Şifre, anahtar gibi değerler kayıtta görünmez. */
	public static function gizli_mi( $anahtar ) {
		return (bool) preg_match( '/(sifre(?!leme)|password|pass$|secret|token|api_?key|anahtar|salt|nonce)/i', (string) $anahtar );
	}

	/**
	 * Bir değeri okunur metne çevirir.
	 *
	 * @param mixed  $deger
	 * @param string $anahtar Alanın anahtarı (gizli alanları tanımak için).
	 * @param mixed  $bicim   Alanın tanımındaki 'deger': 'acik', 'gun', 'dakika', 'saniye', çeviri dizisi, '%s' kalıbı veya fonksiyon.
	 */
	public static function metin( $deger, $anahtar = '', $bicim = null ) {
		if ( self::gizli_mi( $anahtar ) && '' !== $deger && null !== $deger ) {
			return __( '•••••• (hidden)', 'puku-toolkit' );
		}
		if ( null === $deger ) {
			return _x( '(none)', 'missing value', 'puku-toolkit' );
		}
		if ( null !== $bicim ) {
			if ( is_callable( $bicim ) && ! is_string( $bicim ) ) {
				return mb_strimwidth( (string) call_user_func( $bicim, $deger ), 0, 400, '…' );
			}
			if ( 'acik' === $bicim ) {
				return ( is_array( $deger ) ? ! empty( $deger ) : (bool) (int) $deger ) ? __( 'On', 'puku-toolkit' ) : __( 'Off', 'puku-toolkit' );
			}
			if ( 'gun' === $bicim && is_numeric( $deger ) ) {
				/* translators: %d: number of days */
				return 0 === (int) $deger ? __( 'Forever', 'puku-toolkit' ) : sprintf( _n( '%d day', '%d days', (int) $deger, 'puku-toolkit' ), (int) $deger );
			}
			if ( 'dakika' === $bicim && is_numeric( $deger ) ) {
				/* translators: %d: number of minutes */
				return sprintf( _n( '%d minute', '%d minutes', (int) $deger, 'puku-toolkit' ), (int) $deger );
			}
			if ( 'saniye' === $bicim && is_numeric( $deger ) ) {
				/* translators: %d: number of seconds */
				return 0 === (int) $deger ? __( 'Immediately', 'puku-toolkit' ) : sprintf( _n( '%d second', '%d seconds', (int) $deger, 'puku-toolkit' ), (int) $deger );
			}
			if ( is_array( $bicim ) ) {
				if ( is_array( $deger ) ) {
					$p = array();
					foreach ( $deger as $x ) {
						$p[] = is_scalar( $x ) && isset( $bicim[ (string) $x ] ) ? $bicim[ (string) $x ] : self::metin( $x );
					}
					return $p ? mb_strimwidth( implode( ', ', $p ), 0, 400, '…' ) : __( '(empty)', 'puku-toolkit' );
				}
				if ( is_scalar( $deger ) && isset( $bicim[ (string) $deger ] ) ) {
					return $bicim[ (string) $deger ];
				}
			}
			if ( is_string( $bicim ) && false !== strpos( $bicim, '%s' ) && is_scalar( $deger ) && '' !== $deger ) {
				return sprintf( $bicim, $deger );
			}
		}
		if ( is_bool( $deger ) ) {
			return $deger ? __( 'On', 'puku-toolkit' ) : __( 'Off', 'puku-toolkit' );
		}
		if ( '' === $deger ) {
			return __( '(empty)', 'puku-toolkit' );
		}
		if ( is_array( $deger ) || is_object( $deger ) ) {
			$deger = (array) $deger;
			if ( ! $deger ) {
				return __( '(empty)', 'puku-toolkit' );
			}
			// Düz liste (ör. IP'ler, sayfa numaraları) virgülle yazılır.
			if ( wp_is_numeric_array( $deger ) && count( array_filter( $deger, 'is_scalar' ) ) === count( $deger ) ) {
				return mb_strimwidth( implode( ', ', $deger ), 0, 400, '…' );
			}
			$j = wp_json_encode( $deger, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			return mb_strimwidth( (string) $j, 0, 400, '…' );
		}
		return mb_strimwidth( (string) $deger, 0, 400, '…' );
	}

	/**
	 * Bir ayarın alanlarının Türkçe adları. Her modül kendi ayarını tanıtır:
	 *
	 *   add_filter( 'erinay_islem_alan_adlari', function ( $l ) {
	 *       $l['secenek_adi'] = array(
	 *           'gun'  => array( 'Saklama süresi', 'gun' ),
	 *           'ip'   => array( 'IP adresi', array( 'tam' => 'Tam', 'kisa' => 'Kısaltılmış' ) ),
	 *           'renk' => 'Renk',
	 *       );
	 *       return $l;
	 *   } );
	 *
	 * Ayarın tamamı tek değerse anahtar olarak '' kullanılır.
	 *
	 * @return array<string,array{0:string,1:mixed}>
	 */
	public static function alan_adlari( $secenek ) {
		static $hepsi = null;
		if ( null === $hepsi ) {
			$hepsi = (array) apply_filters( 'erinay_islem_alan_adlari', array() );
		}
		$l = isset( $hepsi[ $secenek ] ) ? (array) $hepsi[ $secenek ] : array();
		foreach ( $l as $k => $t ) {
			$l[ $k ] = is_array( $t ) ? array( (string) $t[0], isset( $t[1] ) ? $t[1] : null ) : array( (string) $t, null );
		}
		return $l;
	}

	/* Modüllerin alan tanımlarında kullanabileceği hazır biçimler. */

	/** Ortam kütüphanesindeki görselin adı. */
	public static function gorsel_adi( $id ) {
		$id = (int) $id;
		if ( ! $id ) {
			return _x( '(none)', 'missing value', 'puku-toolkit' );
		}
		$t = get_the_title( $id );
		return ( '' !== $t ? $t : basename( (string) get_attached_file( $id ) ) ) . ' (#' . $id . ')';
	}

	/** Hazır arka plan değeri: hazir:dag → Hazır: Dağ. */
	public static function arka_adi( $v ) {
		$v = (string) $v;
		if ( '' === $v ) {
			return __( 'None', 'puku-toolkit' );
		}
		if ( 'ozel' === $v ) {
			return __( 'Own image', 'puku-toolkit' );
		}
		if ( 0 === strpos( $v, 'hazir:' ) && class_exists( 'Erinay_Arkaplanlar' ) ) {
			$l = Erinay_Arkaplanlar::liste();
			$s = substr( $v, 6 );
			/* translators: %s: background name */
			return sprintf( __( 'Ready-made: %s', 'puku-toolkit' ), isset( $l[ $s ] ) ? $l[ $s ]['ad'] : $s );
		}
		return $v;
	}

	/** Sayfa/yazı numaralarını başlıklarıyla yazar. */
	public static function icerik_adlari( $ids ) {
		$p = array();
		foreach ( (array) $ids as $id ) {
			$t   = get_the_title( (int) $id );
			$p[] = '' !== $t ? $t : '#' . (int) $id;
		}
		return $p ? implode( ', ', $p ) : _x( '(none)', 'missing value', 'puku-toolkit' );
	}

	/** Tanıtılmamış alan için okunur ad: mail_olay → Mail olay. */
	public static function insan_adi( $k ) {
		$k = trim( str_replace( array( '_', '-' ), ' ', (string) $k ) );
		return '' === $k ? __( 'Value', 'puku-toolkit' ) : mb_strtoupper( mb_substr( $k, 0, 1 ) ) . mb_substr( $k, 1 );
	}

	/**
	 * İki değeri karşılaştırıp değişen alanların listesini verir (diziler bir düzey açılır).
	 *
	 * @param string $secenek Ayarın adı; verilirse alanlar o ayarın Türkçe adlarıyla yazılır.
	 * @return array<int,array{ad:string,eski:string,yeni:string}>
	 */
	public static function fark( $eski, $yeni, $onek = '', $secenek = '' ) {
		$liste  = array();
		$tanim  = '' !== $secenek ? self::alan_adlari( $secenek ) : array();
		$sirali = array();
		// Ayar ilk kez eklendiyse ya da silindiyse de alanlar tek tek gösterilir.
		if ( null === $eski && is_array( $yeni ) && $yeni && ! wp_is_numeric_array( $yeni ) ) {
			$eski = array();
		} elseif ( null === $yeni && is_array( $eski ) && $eski && ! wp_is_numeric_array( $eski ) ) {
			$yeni = array();
		}
		if ( is_array( $eski ) && is_array( $yeni ) && ( ! wp_is_numeric_array( $yeni ) || ( ! $yeni && $eski && ! wp_is_numeric_array( $eski ) ) ) ) {
			foreach ( array_unique( array_merge( array_keys( $eski ), array_keys( $yeni ) ) ) as $k ) {
				$e = array_key_exists( $k, $eski ) ? $eski[ $k ] : null;
				$y = array_key_exists( $k, $yeni ) ? $yeni[ $k ] : null;
				if ( maybe_serialize( $e ) === maybe_serialize( $y ) ) {
					continue;
				}
				$t     = isset( $tanim[ $k ] ) ? $tanim[ $k ] : array( self::insan_adi( $k ), null );
				$satir = array( 'ad' => $onek . $t[0], 'eski' => self::metin( $e, $k, $t[1] ), 'yeni' => self::metin( $y, $k, $t[1] ) );
				// Tanıtılan alanlar ayar sayfasındaki sırayla, ötekiler sonda.
				$sira            = isset( $tanim[ $k ] ) ? array_search( $k, array_keys( $tanim ), true ) : 1000 + count( $sirali );
				$sirali[ $sira ] = $satir;
			}
			ksort( $sirali );
			return array_slice( array_values( $sirali ), 0, 30 );
		}
		if ( maybe_serialize( $eski ) !== maybe_serialize( $yeni ) ) {
			$t       = isset( $tanim[''] ) ? $tanim[''] : array( '' !== $onek ? rtrim( $onek, '.' ) : __( 'Value', 'puku-toolkit' ), null );
			$liste[] = array( 'ad' => $t[0], 'eski' => self::metin( $eski, $onek, $t[1] ), 'yeni' => self::metin( $yeni, $onek, $t[1] ) );
		}
		return $liste;
	}

	/* ---------- Uyarı maili ---------- */

	/**
	 * @param string $olay yonetici | eklenti | giris
	 */
	public static function uyari( $olay, $konu, $metin ) {
		$a = self::ayar();
		if ( ! $a['mail'] || ! in_array( $olay, (array) $a['mail_olay'], true ) ) {
			return;
		}
		// Aynı türden uyarı 10 dakikada en fazla bir kez.
		$k = 'erinay_islem_mail_' . $olay;
		if ( get_transient( $k ) ) {
			return;
		}
		set_transient( $k, 1, 10 * MINUTE_IN_SECONDS );
		self::$mailler[] = array( $konu, $metin );
	}

	public static function mailleri_gonder() {
		if ( ! self::$mailler ) {
			return;
		}
		$adres = self::ayar( 'mail_adres' );
		$adres = is_email( $adres ) ? $adres : get_option( 'admin_email' );
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		foreach ( self::$mailler as $m ) {
			$govde = $m[1] . "\n\n" .
				/* translators: %s: site address */
				sprintf( __( 'Site: %s', 'puku-toolkit' ), home_url( '/' ) ) . "\n" .
				/* translators: %s: date and time */
				sprintf( __( 'Time: %s', 'puku-toolkit' ), wp_date( 'j F Y, H:i' ) ) . "\n" .
				( self::ip() ? 'IP: ' . self::ip() . "\n" : '' ) .
				"\n" . sprintf( /* translators: %s: activity log address */ __( 'Activity log: %s', 'puku-toolkit' ), admin_url( 'admin.php?page=' . Erinay_Islem_Sayfa::SAYFA ) ) . "\n\n" .
				__( 'This email was sent by the Puku Activity Log. You can turn alerts off under Puku > Activity log > Settings.', 'puku-toolkit' );
			wp_mail( $adres, '[' . $site . '] ' . $m[0], $govde );
		}
		self::$mailler = array();
	}

	/* ---------- Okuma ---------- */

	/**
	 * @param array $f tur, kaynak, kisi, gun, ara
	 * @return array{satirlar:array,toplam:int}
	 */
	public static function liste( $f, $sayfa, $adet ) {
		global $wpdb;
		// Sorgu metni sabittir; boş bırakılan filtre kendi koşulunu etkisiz kılar ('' = '' doğru olur).
		$tur  = empty( $f['tur'] ) ? '' : (string) $f['tur'];
		$kisi = empty( $f['kisi'] ) ? 0 : (int) $f['kisi'];
		$gun  = '';
		if ( ! empty( $f['gun'] ) ) {
			$gun = 1 === (int) $f['gun'] ? get_gmt_from_date( wp_date( 'Y-m-d 00:00:00' ) ) : gmdate( 'Y-m-d H:i:s', time() - (int) $f['gun'] * DAY_IN_SECONDS );
		}
		$ara  = empty( $f['ara'] ) ? '' : (string) $f['ara'];
		$like = '%' . $wpdb->esc_like( $ara ) . '%';
		$t    = self::tablo();

		$toplam = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE ( %s = '' OR ( %s = 'claude' AND kaynak = 'claude' ) OR ( %s = 'eklenti' AND tur IN ('eklenti','tema','sistem','erinay') ) OR ( %s = 'icerik' AND tur IN ('icerik','medya') ) OR ( %s = 'ayar' AND tur IN ('ayar','menu') ) OR ( %s NOT IN ('claude','eklenti','icerik','ayar') AND tur = %s ) ) AND ( %d = 0 OR kullanici_id = %d ) AND ( %s = '' OR zaman >= %s ) AND ( %s = '' OR mesaj LIKE %s OR nesne LIKE %s OR kullanici LIKE %s OR ip LIKE %s )",
				$t, $tur, $tur, $tur, $tur, $tur, $tur, $tur, $kisi, $kisi, $gun, $gun, $ara, $like, $like, $like, $like
			)
		);
		$satir  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE ( %s = '' OR ( %s = 'claude' AND kaynak = 'claude' ) OR ( %s = 'eklenti' AND tur IN ('eklenti','tema','sistem','erinay') ) OR ( %s = 'icerik' AND tur IN ('icerik','medya') ) OR ( %s = 'ayar' AND tur IN ('ayar','menu') ) OR ( %s NOT IN ('claude','eklenti','icerik','ayar') AND tur = %s ) ) AND ( %d = 0 OR kullanici_id = %d ) AND ( %s = '' OR zaman >= %s ) AND ( %s = '' OR mesaj LIKE %s OR nesne LIKE %s OR kullanici LIKE %s OR ip LIKE %s ) ORDER BY id DESC LIMIT %d OFFSET %d",
				$t, $tur, $tur, $tur, $tur, $tur, $tur, $tur, $kisi, $kisi, $gun, $gun, $ara, $like, $like, $like, $like, $adet, ( $sayfa - 1 ) * $adet
			),
			ARRAY_A
		);
		return array( 'satirlar' => $satir, 'toplam' => $toplam );
	}

	public static function getir( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::tablo(), $id ), ARRAY_A );
	}

	public static function ozet() {
		global $wpdb;
		$t     = self::tablo();
		$bugun = get_gmt_from_date( wp_date( 'Y-m-d 00:00:00' ) );
		$basar = 0;
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT ayrinti FROM %i WHERE tur = 'giris' AND eylem = 'basarisiz' AND zaman >= %s", $t, $bugun ) ) as $a ) {
			$j      = json_decode( (string) $a, true );
			$basar += isset( $j['sayi'] ) ? (int) $j['sayi'] : 1;
		}
		return array(
			'bugun'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE zaman >= %s AND NOT (tur = 'giris' AND eylem = 'basarisiz')", $t, $bugun ) ),
			'basarisiz' => $basar,
			'claude'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE kaynak = 'claude' AND zaman >= %s", $t, gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) ),
		);
	}

	/** Kayıtta adı geçen kişiler (filtre için). */
	public static function kisiler() {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT kullanici_id, MAX(kullanici) ad FROM %i WHERE kullanici_id > 0 GROUP BY kullanici_id ORDER BY ad LIMIT 100', self::tablo() ), ARRAY_A );
	}

	public static function temizle() {
		global $wpdb;
		$t   = self::tablo();
		$gun = (int) self::ayar( 'gun' );
		if ( $gun > 0 ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE zaman < %s', $t, gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ) );
		}
		$fazla = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $t ) ) - self::UST_SINIR;
		if ( $fazla > 0 ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i ORDER BY id ASC LIMIT %d', $t, $fazla ) );
		}
	}

	public static function gerekirse_temizle() {
		if ( ! get_transient( 'erinay_islem_temizlendi' ) ) {
			self::temizle();
			set_transient( 'erinay_islem_temizlendi', 1, HOUR_IN_SECONDS );
		}
	}
}

Erinay_Islem::baslat();
