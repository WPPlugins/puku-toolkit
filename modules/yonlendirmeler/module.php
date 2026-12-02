<?php
/**
 * Module Name: Redirects and 404 Log
 * Description: Redirects old addresses to new ones, logs pages that were not found and adds a redirect by itself when an address changes. CSV import and export.
 * Version: 0.1.0
 * Icon: dashicons-randomize
 * Category: araclar
 * Replaces: Redirection, Rank Math redirects and 404 monitor
 * Conflicts: redirection/redirection.php, safe-redirect-manager/safe-redirect-manager.php, 404-to-301/404-to-301.php, simple-301-redirects/wp-simple-301-redirects.php, eps-301-redirects/eps-301-redirects.php
 * Settings: erinay-yonlendirme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Yonlendirme {

	const SECENEK       = 'erinay_yonlendirme';
	const DESEN         = 'erinay_yonlendirme_onbellek';
	const TABLO_SURUM   = '1';
	const TABLO_SECENEK = 'erinay_yonlendirme_tablo';
	const CRON          = 'erinay_yonlendirme_temizle';
	const UST_SINIR     = 20000; // 404 tablosunda en fazla satır
	const KODLAR        = array( 301, 302, 307, 410 );
	const TURLER        = array( 'tam', 'basla', 'regex' );

	/** Bu istekte yönlendirme/410 işlendi mi (404 kaydı atlansın diye). */
	private static $islendi = false;

	/** CSV aktarımında önbellek her satırda değil, sonda bir kez yenilensin. */
	private static $toplu = false;

	/** Adres değişikliği öncesi kalıcı bağlantılar: post ID => yol. */
	private static $eski_yollar = array();

	public static function tablo() {
		global $wpdb;
		return $wpdb->prefix . 'erinay_yonlendirme';
	}

	public static function tablo_404() {
		global $wpdb;
		return $wpdb->prefix . 'erinay_404';
	}

	public static function varsayilan() {
		return array(
			'oto'    => 1,      // adres değişince otomatik yönlendirme
			'kayit'  => 1,      // 404 kaydı
			'ip'     => 'kisa', // kisa | tam | yok
			'gun'    => 30,     // 7 | 30 | 90 | 365 | 0 (süresiz)
		);
	}

	public static function ayar( $anahtar = null ) {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		return null === $anahtar ? $a : ( isset( $a[ $anahtar ] ) ? $a[ $anahtar ] : null );
	}

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi. */
	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'oto'   => array( __( 'Automatic redirect when an address changes', 'puku-toolkit' ), 'acik' ),
			'kayit' => array( __( '404 log', 'puku-toolkit' ), 'acik' ),
			'ip'    => array( __( 'IP address', 'puku-toolkit' ), array( 'kisa' => __( 'Shortened', 'puku-toolkit' ), 'tam' => __( 'Full', 'puku-toolkit' ), 'yok' => __( 'Do not save', 'puku-toolkit' ) ) ),
			'gun'   => array( __( '404 log retention', 'puku-toolkit' ), 'gun' ),
		);
		return $l;
	}

	public static function baslat() {
		if ( get_option( self::TABLO_SECENEK ) !== self::TABLO_SURUM ) {
			self::tablo_kur();
		}
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_action( 'template_redirect', array( __CLASS__, 'yonlendir' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'kaydet_404' ), 99 );
		add_action( 'pre_post_update', array( __CLASS__, 'eski_yolu_al' ), 10, 1 );
		add_action( 'post_updated', array( __CLASS__, 'adres_degisti' ), 10, 3 );
		add_action( self::CRON, array( __CLASS__, 'temizle' ) );
		add_action( 'erinay_modul_kapandi_yonlendirmeler', array( __CLASS__, 'cron_kaldir' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
		Erinay_Yonlendirme_Sayfa::baslat();
	}

	public static function tablo_kur() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$t = self::tablo();
		$d = self::tablo_404();
		dbDelta(
			"CREATE TABLE $t (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				kaynak varchar(600) NOT NULL,
				tur varchar(10) NOT NULL DEFAULT 'tam',
				hedef text NOT NULL,
				kod smallint(3) NOT NULL DEFAULT 301,
				sorgu tinyint(1) NOT NULL DEFAULT 1,
				aktif tinyint(1) NOT NULL DEFAULT 1,
				kim varchar(10) NOT NULL DEFAULT 'elle',
				sayi bigint(20) unsigned NOT NULL DEFAULT 0,
				son datetime NULL DEFAULT NULL,
				olusma datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY kaynak (kaynak(191)),
				KEY tur (tur)
			) $c;"
		);
		dbDelta(
			"CREATE TABLE $d (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				adres varchar(600) NOT NULL,
				anahtar char(32) NOT NULL,
				sayi bigint(20) unsigned NOT NULL DEFAULT 1,
				ilk datetime NOT NULL,
				son datetime NOT NULL,
				nereden varchar(600) NOT NULL DEFAULT '',
				tarayici varchar(255) NOT NULL DEFAULT '',
				ip varchar(45) NOT NULL DEFAULT '',
				supheli tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY anahtar (anahtar),
				KEY son (son),
				KEY supheli (supheli)
			) $c;"
		);
		update_option( self::TABLO_SECENEK, self::TABLO_SURUM, true );
	}

	public static function cron_kaldir() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ---------- Adresler ---------- */

	/**
	 * Adresi karşılaştırılabilir yola çevirir: alan adı ve alt klasör atılır, küçük harf, sondaki / yok.
	 * Sorgu (?a=b) korunur.
	 */
	public static function yol( $adres ) {
		$adres = trim( (string) $adres );
		if ( '' === $adres ) {
			return '';
		}
		$adres = preg_replace( '/#.*$/', '', $adres );
		if ( preg_match( '#^(https?:)?//#i', $adres ) ) {
			$p     = wp_parse_url( $adres );
			$adres = ( isset( $p['path'] ) ? $p['path'] : '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
		}
		$sorgu = '';
		if ( false !== ( $i = strpos( $adres, '?' ) ) ) {
			$sorgu = substr( $adres, $i + 1 );
			$adres = substr( $adres, 0, $i );
		}
		$adres = '/' . ltrim( rawurldecode( $adres ), '/' );
		$kok   = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$kok   = $kok ? rtrim( $kok, '/' ) : '';
		if ( '' !== $kok && 0 === stripos( $adres, $kok . '/' ) ) {
			$adres = substr( $adres, strlen( $kok ) );
		} elseif ( '' !== $kok && 0 === strcasecmp( $adres, $kok ) ) {
			$adres = '/';
		}
		$adres = mb_strtolower( $adres );
		if ( '/' !== $adres ) {
			$adres = rtrim( $adres, '/' );
		}
		return $adres . ( '' !== $sorgu ? '?' . mb_strtolower( rawurldecode( $sorgu ) ) : '' );
	}

	/** Hedefi tam adrese çevirir: /yeni → https://site/yeni. */
	public static function hedef_url( $hedef ) {
		$hedef = trim( (string) $hedef );
		if ( '' === $hedef ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $hedef ) ) {
			return $hedef;
		}
		return home_url( '/' . ltrim( $hedef, '/' ) );
	}

	/** İsteğin yolu: adres olarak temizlenir (yüzde kodları korunur), çözülüp normalleştirildikten sonra etiketlerden arındırılır. */
	public static function istek_yolu() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$uri = '' !== $uri ? $uri : '/';
		$p   = strpos( $uri, '?' );
		return wp_strip_all_tags( self::yol( false === $p ? $uri : substr( $uri, 0, $p ) ) );
	}

	/** Sorgu metni: adres parçası olarak temizlenir (esc_url_raw göreli "?..." biçimini korur). */
	public static function istek_sorgusu() {
		if ( ! isset( $_SERVER['QUERY_STRING'] ) || '' === $_SERVER['QUERY_STRING'] ) {
			return '';
		}
		$q = esc_url_raw( '?' . wp_unslash( $_SERVER['QUERY_STRING'] ) );
		return 0 === strpos( $q, '?' ) ? (string) substr( $q, 1 ) : '';
	}

	/* ---------- Yönlendirme ---------- */

	/** Önbellek: aktif tam eşleşme sayısı ve "ile başlayan"/kalıp kuralları. */
	public static function onbellek() {
		$o = get_option( self::DESEN );
		if ( ! is_array( $o ) || ! isset( $o['tam'], $o['desen'] ) ) {
			$o = self::onbellek_yenile();
		}
		return $o;
	}

	public static function onbellek_yenile() {
		global $wpdb;
		$t     = self::tablo();
		$tam   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE aktif = 1 AND tur = 'tam'", $t ) );
		$desen = $wpdb->get_results( $wpdb->prepare( "SELECT id, tur, kaynak, hedef, kod, sorgu FROM %i WHERE aktif = 1 AND tur <> 'tam' ORDER BY LENGTH(kaynak) DESC, id ASC LIMIT 500", $t ), ARRAY_A );
		$o     = array( 'tam' => $tam, 'desen' => $desen ? $desen : array() );
		update_option( self::DESEN, $o, true );
		return $o;
	}

	/**
	 * İstek için uyan kuralı bulur.
	 *
	 * @return array|null [ 'id', 'kod', 'url' ]
	 */
	public static function bul( $yol, $sorgu ) {
		global $wpdb;
		$o        = self::onbellek();
		$sorgu_k  = '' !== $sorgu ? mb_strtolower( rawurldecode( $sorgu ) ) : '';
		$kural    = null;
		$hedef    = '';

		if ( $o['tam'] > 0 ) {
			// İki aday: yalnız yol ve (sorgu varsa) yol + sorgu. Sorgu yoksa ikinci aday birincinin aynısıdır.
			$aday2 = '' !== $sorgu_k ? $yol . '?' . $sorgu_k : $yol;
			$kural = $wpdb->get_row( $wpdb->prepare( "SELECT id, kaynak, hedef, kod, sorgu FROM %i WHERE aktif = 1 AND tur = 'tam' AND kaynak IN (%s, %s) ORDER BY LENGTH(kaynak) DESC LIMIT 1", self::tablo(), $yol, $aday2 ), ARRAY_A );
			if ( $kural ) {
				$hedef = $kural['hedef'];
				if ( false !== strpos( $kural['kaynak'], '?' ) ) {
					$kural['sorgu'] = 0; // sorguyla eşleşen kural sorguyu taşımaz
				}
			}
		}

		if ( ! $kural ) {
			foreach ( $o['desen'] as $d ) {
				if ( 'basla' === $d['tur'] ) {
					$k = $d['kaynak'];
					if ( 0 === strpos( $yol, $k ) ) {
						$kalan = substr( $yol, strlen( $k ) );
						$hedef = str_replace( '*', ltrim( $kalan, '/' ), $d['hedef'] );
						$kural = $d;
						break;
					}
				} elseif ( 'regex' === $d['tur'] ) {
					$m = array();
					if ( self::regex_eslesir( $d['kaynak'], $yol, $m ) ) {
						$hedef = preg_replace_callback(
							'/\$(\d)/',
							function ( $x ) use ( $m ) {
								return isset( $m[ (int) $x[1] ] ) ? $m[ (int) $x[1] ] : '';
							},
							$d['hedef']
						);
						$kural = $d;
						break;
					}
				}
			}
		}

		if ( ! $kural ) {
			return null;
		}
		$kod = (int) $kural['kod'];
		if ( 410 === $kod ) {
			return array( 'id' => (int) $kural['id'], 'kod' => 410, 'url' => '' );
		}
		// Hedef ziyaretçinin adresinden alınan parçayla ($1 ya da *) başlıyorsa dış siteye gidemez: ziyaretçi
		// "/eski/https://baska-site" yazarak açık yönlendirme yapamasın (R1, 0.6.8).
		if ( 'tam' !== ( isset( $kural['tur'] ) ? $kural['tur'] : 'tam' ) && preg_match( '#^\s*(\$\d|\*)#', isset( $kural['hedef'] ) ? (string) $kural['hedef'] : '' ) ) {
			$hedef = '/' . ltrim( preg_replace( '#^[a-z][a-z0-9+.-]*:/*#i', '', $hedef ), '/' );
		}
		$url = self::hedef_url( $hedef );
		if ( '' === $url ) {
			return null;
		}
		if ( $kural['sorgu'] && '' !== $sorgu ) {
			$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . $sorgu;
		}
		// Döngü koruması: hedef aynı sayfaysa yönlendirme yapılmaz.
		$hp = wp_parse_url( $url );
		$ev = wp_parse_url( home_url() );
		if ( ( empty( $hp['host'] ) || strcasecmp( $hp['host'], (string) $ev['host'] ) === 0 ) && self::yol( isset( $hp['path'] ) ? $hp['path'] : '/' ) === $yol && ( ! isset( $hp['query'] ) || $hp['query'] === $sorgu ) ) {
			return null;
		}
		return array( 'id' => (int) $kural['id'], 'kod' => $kod, 'url' => $url );
	}

	public static function regex( $kalip ) {
		return '#' . str_replace( '#', '\#', $kalip ) . '#iu';
	}

	/**
	 * Yöneticinin yazdığı düzenli ifadeyi dener. PHP'de bir kalıbın geçerli olup olmadığını uyarısız sınamanın yolu yoktur:
	 * geçersiz kalıpta preg_match() false döndürür ve bir uyarı yazar. Uyarı ziyaretçiye/kayda düşmesin diye yalnız bu
	 * tek çağrıda bastırılır; sonuç false ise kalıp geçersiz sayılır (kaydederken reddedilir, yönlendirmede atlanır).
	 *
	 * @return int|false preg_match() sonucu; kalıp geçersizse false.
	 */
	private static function regex_dene( $kalip, $metin, &$m = null ) {
		$m = array();
		return @preg_match( self::regex( $kalip ), (string) $metin, $m ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- yukarıdaki açıklama
	}

	public static function regex_gecerli( $kalip ) {
		return false !== self::regex_dene( $kalip, '' );
	}

	public static function regex_eslesir( $kalip, $metin, &$m ) {
		return (bool) self::regex_dene( $kalip, $metin, $m );
	}

	public static function yonlendir() {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$k = self::bul( self::istek_yolu(), self::istek_sorgusu() );
		if ( ! $k ) {
			return;
		}
		self::$islendi = true;
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET sayi = sayi + 1, son = %s WHERE id = %d', self::tablo(), current_time( 'mysql', true ), $k['id'] ) );
		if ( 410 === $k['kod'] ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 410 );
			nocache_headers();
			return; // tema 404 şablonunu 410 koduyla gösterir
		}
		// Hedef, yöneticinin kendi yazdığı kuraldır ve başka bir alan adına olabilir (ör. eski siteden yenisine). Yalnız bu
		// kuralın hedef alan adı bu yönlendirme için izinli listeye eklenir, sonra wp_safe_redirect() ile yönlendirilir.
		$hedef_host = wp_parse_url( $k['url'], PHP_URL_HOST );
		if ( $hedef_host ) {
			add_filter(
				'allowed_redirect_hosts',
				static function ( $h ) use ( $hedef_host ) {
					$h[] = $hedef_host;
					return $h;
				}
			);
		}
		wp_safe_redirect( $k['url'], $k['kod'], 'Puku' );
		exit;
	}

	/* ---------- 404 kaydı ---------- */

	public static function supheli_mi( $yol, $tarayici ) {
		$desen = '#(\.(env|ini|log|sql|bak|old|orig|save|swp|sh|git|svn|ds_store|zip|tar|gz|tgz|rar|7z|yml|yaml|cgi|asp|aspx|jsp)(\?|$))'
			. '|(/\.(git|env|aws|ssh|vscode|svn|hg|idea|docker)\b)'
			. '|wp-config|phpmyadmin|/pma\b|myadmin|adminer|phpinfo|/cgi-bin/|/vendor/|/shell|/wso|/alfa|/xleet|/eval-stdin'
			. '|^/(wp-content|wp-includes|wp-admin)/.*\.php'
			. '|/(wp-)?(backup|backups|bak|old|temp|tmp|dump)\b#i';
		if ( preg_match( $desen, $yol ) ) {
			return true;
		}
		if ( '' !== $tarayici && preg_match( '#sqlmap|nikto|zgrab|masscan|nuclei|wpscan|dirbuster|gobuster|fuzz|nmap#i', $tarayici ) ) {
			return true;
		}
		return (bool) apply_filters( 'erinay_yonlendirme_supheli', false, $yol, $tarayici );
	}

	public static function ip_al() {
		$ip = class_exists( 'Erinay_Temel_Guvenlik' ) ? Erinay_Temel_Guvenlik::ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$tur = self::ayar( 'ip' );
		if ( 'yok' === $tur || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		if ( 'kisa' === $tur ) {
			if ( false !== strpos( $ip, ':' ) ) {
				$p  = explode( ':', $ip );
				$ip = implode( ':', array_slice( $p, 0, 3 ) ) . '::';
			} else {
				$ip = preg_replace( '/\.\d+$/', '.xxx', $ip );
			}
		}
		return $ip;
	}

	public static function kaydet_404() {
		if ( self::$islendi || ! is_404() || ! self::ayar( 'kayit' ) ) {
			return;
		}
		$yontem = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( ! in_array( $yontem, array( 'GET', 'HEAD', 'POST' ), true ) ) {
			return;
		}
		$yol = self::istek_yolu();
		if ( '' === $yol || strlen( $yol ) > 600 ) {
			return;
		}
		$tarayici = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
		$nereden  = wp_get_raw_referer();
		$nereden  = $nereden ? substr( esc_url_raw( $nereden ), 0, 600 ) : '';
		$supheli  = self::supheli_mi( $yol, $tarayici ) ? 1 : 0;
		$simdi    = current_time( 'mysql', true );
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (adres, anahtar, sayi, ilk, son, nereden, tarayici, ip, supheli) VALUES (%s, %s, 1, %s, %s, %s, %s, %s, %d)
				ON DUPLICATE KEY UPDATE sayi = sayi + 1, son = VALUES(son), nereden = IF(VALUES(nereden) <> \'\', VALUES(nereden), nereden), tarayici = VALUES(tarayici), ip = VALUES(ip)',
				self::tablo_404(),
				$yol,
				md5( $yol ),
				$simdi,
				$simdi,
				$nereden,
				$tarayici,
				self::ip_al(),
				$supheli
			)
		);
	}

	/* ---------- Adres değişince otomatik yönlendirme ---------- */

	private static function izlenen_tur( $post ) {
		$tur = get_post_type_object( $post->post_type );
		return $tur && $tur->public && 'attachment' !== $post->post_type;
	}

	public static function eski_yolu_al( $post_id ) {
		if ( ! self::ayar( 'oto' ) ) {
			return;
		}
		$p = get_post( $post_id );
		if ( ! $p || 'publish' !== $p->post_status || ! self::izlenen_tur( $p ) ) {
			return;
		}
		self::$eski_yollar[ $post_id ] = self::yol( get_permalink( $p ) );
		if ( is_post_type_hierarchical( $p->post_type ) ) {
			foreach ( get_pages( array( 'child_of' => $post_id, 'post_type' => $p->post_type, 'number' => 200 ) ) as $c ) {
				self::$eski_yollar[ $c->ID ] = self::yol( get_permalink( $c ) );
			}
		}
	}

	public static function adres_degisti( $post_id, $sonra, $once ) {
		if ( ! isset( self::$eski_yollar[ $post_id ] ) || 'publish' !== $sonra->post_status ) {
			return;
		}
		clean_post_cache( $post_id );
		$eskiler = self::$eski_yollar;
		self::$eski_yollar = array();
		foreach ( $eskiler as $id => $eski ) {
			$link = get_permalink( $id );
			$yeni = self::yol( $link );
			if ( '' === $eski || $eski === $yeni || false !== strpos( $eski, '?' ) ) {
				continue; // düz bağlantı (?p=12) değişmez
			}
			self::oto_ekle( $eski, $yeni, self::goreli( $link ) );
		}
	}

	/**
	 * Eski → yeni yönlendirmesini ekler; döngü ve zinciri düzeltir.
	 *
	 * @param string $eski  Eski yol (karşılaştırma biçiminde).
	 * @param string $yeni  Yeni yol (karşılaştırma biçiminde).
	 * @param string $hedef Yeni adres (kaydedilecek biçimde, sondaki / ile).
	 */
	public static function oto_ekle( $eski, $yeni, $hedef ) {
		global $wpdb;
		$t = self::tablo();
		// Yeni adres eskiden bir yerlere yönlendiriliyorsa o kural artık yanlış: sil (A→B, sonra B→A döngüsü olmasın).
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE tur = 'tam' AND kaynak = %s", $t, $yeni ) );
		// Zincir: eski adrese giden kurallar doğrudan yeni adrese gitsin.
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET hedef = %s WHERE kod <> 410 AND hedef NOT LIKE %s AND TRIM(TRAILING '/' FROM LOWER(hedef)) = %s", $t, $hedef, 'http%', $eski ) );
		$var = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE tur = 'tam' AND kaynak = %s", $t, $eski ) );
		if ( $var ) {
			$wpdb->update( $t, array( 'hedef' => $hedef, 'kod' => 301, 'aktif' => 1 ), array( 'id' => (int) $var ) );
		} else {
			self::ekle( array( 'kaynak' => $eski, 'hedef' => $hedef, 'kod' => 301, 'tur' => 'tam', 'kim' => 'oto' ) );
		}
		// Bu adres 404 kaydındaysa artık çözüldü.
		$wpdb->delete( self::tablo_404(), array( 'anahtar' => md5( $eski ) ) );
		self::onbellek_yenile();
	}

	/* ---------- Kayıt işlemleri ---------- */

	/**
	 * Girdiyi doğrular.
	 *
	 * @return array|WP_Error
	 */
	public static function temizle_kural( $g ) {
		$tur = isset( $g['tur'] ) && in_array( $g['tur'], self::TURLER, true ) ? $g['tur'] : 'tam';
		$kod = isset( $g['kod'] ) && in_array( (int) $g['kod'], self::KODLAR, true ) ? (int) $g['kod'] : 301;
		$ham = isset( $g['kaynak'] ) ? trim( wp_strip_all_tags( (string) $g['kaynak'] ) ) : '';
		if ( '' === $ham ) {
			return new WP_Error( 'kaynak', __( 'Enter the old address.', 'puku-toolkit' ) );
		}
		if ( 'regex' === $tur ) {
			if ( ! self::regex_gecerli( $ham ) ) {
				return new WP_Error( 'kaynak', __( 'The pattern is invalid. Check the regular expression.', 'puku-toolkit' ) );
			}
			$kaynak = substr( $ham, 0, 600 );
		} else {
			$kaynak = substr( self::yol( $ham ), 0, 600 );
			if ( 'basla' === $tur && '/' === $kaynak ) {
				return new WP_Error( 'kaynak', __( 'A rule starting with "/" redirects the whole site. Enter a more specific address.', 'puku-toolkit' ) );
			}
			// "İle başlayan" kuralda sondaki / anlamlıdır: /blog/ yalnızca klasörün içini, /blog ise /blogger'ı da kapsar.
			if ( 'basla' === $tur && '/' === substr( $ham, -1 ) && false === strpos( $kaynak, '?' ) ) {
				$kaynak .= '/';
			}
		}
		$hedef = isset( $g['hedef'] ) ? trim( wp_strip_all_tags( (string) $g['hedef'] ) ) : '';
		if ( 410 === $kod ) {
			$hedef = '';
		} else {
			if ( '' === $hedef ) {
				return new WP_Error( 'hedef', __( 'Enter the new address.', 'puku-toolkit' ) );
			}
			if ( preg_match( '#^https?://#i', $hedef ) ) {
				$hedef = esc_url_raw( $hedef );
				$ev    = wp_parse_url( home_url() );
				$hp    = wp_parse_url( $hedef );
				if ( isset( $hp['host'] ) && 0 === strcasecmp( $hp['host'], (string) $ev['host'] ) ) {
					$hedef = self::goreli( $hedef );
				}
			} else {
				$hedef = '/' . ltrim( $hedef, '/' );
				$kok   = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
				$kok   = $kok ? rtrim( $kok, '/' ) : '';
				if ( '' !== $kok && 0 === strpos( $hedef, $kok . '/' ) ) {
					$hedef = substr( $hedef, strlen( $kok ) );
				}
			}
			if ( '' === $hedef ) {
				return new WP_Error( 'hedef', __( 'The new address is invalid.', 'puku-toolkit' ) );
			}
			if ( 'tam' === $tur && self::yol( $hedef ) === $kaynak && ! preg_match( '#^https?://#i', $hedef ) ) {
				return new WP_Error( 'hedef', __( 'The old and new addresses are the same; this would be a loop.', 'puku-toolkit' ) );
			}
		}
		return array(
			'kaynak' => $kaynak,
			'tur'    => $tur,
			'hedef'  => substr( $hedef, 0, 2000 ),
			'kod'    => $kod,
			'sorgu'  => empty( $g['sorgu'] ) ? 0 : 1,
			'aktif'  => isset( $g['aktif'] ) && ! $g['aktif'] ? 0 : 1,
		);
	}

	/** Bu sitenin tam adresini /yol/ biçimine çevirir (site taşınınca bozulmasın; sondaki / korunur). */
	public static function goreli( $url ) {
		$p    = wp_parse_url( $url );
		$yol  = isset( $p['path'] ) ? $p['path'] : '/';
		$kok  = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$kok  = $kok ? rtrim( $kok, '/' ) : '';
		if ( '' !== $kok && 0 === strpos( $yol, $kok ) ) {
			$yol = substr( $yol, strlen( $kok ) );
		}
		return '/' . ltrim( $yol, '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
	}

	/** @return int|WP_Error */
	public static function ekle( $g ) {
		$k = self::temizle_kural( $g );
		if ( is_wp_error( $k ) ) {
			return $k;
		}
		global $wpdb;
		$t   = self::tablo();
		$var = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE kaynak = %s AND tur = %s', $t, $k['kaynak'], $k['tur'] ) );
		if ( $var ) {
			return new WP_Error( 'var', __( 'There is already a redirect for this old address. You can edit it in the list.', 'puku-toolkit' ) );
		}
		$k['kim']    = isset( $g['kim'] ) && in_array( $g['kim'], array( 'elle', 'oto', '404', 'csv' ), true ) ? $g['kim'] : 'elle';
		$k['olusma'] = current_time( 'mysql', true );
		$wpdb->insert( $t, $k );
		$id = (int) $wpdb->insert_id;
		if ( 'regex' !== $k['tur'] ) {
			$wpdb->delete( self::tablo_404(), array( 'anahtar' => md5( $k['kaynak'] ) ) );
		}
		if ( ! self::$toplu ) {
			self::onbellek_yenile();
		}
		return $id;
	}

	/** @return true|WP_Error */
	public static function guncelle( $id, $g ) {
		$k = self::temizle_kural( $g );
		if ( is_wp_error( $k ) ) {
			return $k;
		}
		global $wpdb;
		$t   = self::tablo();
		$var = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE kaynak = %s AND tur = %s AND id <> %d', $t, $k['kaynak'], $k['tur'], $id ) );
		if ( $var ) {
			return new WP_Error( 'var', __( 'There is another redirect for this old address.', 'puku-toolkit' ) );
		}
		$wpdb->update( $t, $k, array( 'id' => (int) $id ) );
		self::onbellek_yenile();
		return true;
	}

	public static function aktiflik( $id, $aktif ) {
		global $wpdb;
		$wpdb->update( self::tablo(), array( 'aktif' => $aktif ? 1 : 0 ), array( 'id' => (int) $id ) );
		self::onbellek_yenile();
	}

	public static function sil( $ids ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
		if ( ! $ids ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( self::tablo() ), $ids ) ) );
		self::onbellek_yenile();
	}

	public static function getir( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::tablo(), $id ), ARRAY_A );
	}

	/** @return array{satirlar:array,toplam:int} */
	public static function liste( $ara, $sayfa, $adet ) {
		global $wpdb;
		// Sorgu metni sabittir: arama boşsa koşul etkisiz kalır.
		$ara    = (string) $ara;
		$like   = '%' . $wpdb->esc_like( mb_strtolower( $ara ) ) . '%';
		$t      = self::tablo();
		$toplam = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE ( %s = '' OR kaynak LIKE %s OR hedef LIKE %s )", $t, $ara, $like, $like ) );
		$satir  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR kaynak LIKE %s OR hedef LIKE %s ) ORDER BY id DESC LIMIT %d OFFSET %d", $t, $ara, $like, $like, $adet, ( $sayfa - 1 ) * $adet ), ARRAY_A );
		return array( 'satirlar' => $satir, 'toplam' => $toplam );
	}

	/* ---------- 404 okuma ---------- */

	/** @return array{satirlar:array,toplam:int} */
	public static function liste_404( $supheli, $sira, $sayfa, $adet ) {
		global $wpdb;
		$t      = self::tablo_404();
		$toplam = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE supheli = %d', $t, $supheli ) );
		if ( 'son' === $sira ) {
			$satir = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE supheli = %d ORDER BY son DESC LIMIT %d OFFSET %d', $t, $supheli, $adet, ( $sayfa - 1 ) * $adet ), ARRAY_A );
		} else {
			$satir = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE supheli = %d ORDER BY sayi DESC, son DESC LIMIT %d OFFSET %d', $t, $supheli, $adet, ( $sayfa - 1 ) * $adet ), ARRAY_A );
		}
		return array( 'satirlar' => $satir, 'toplam' => $toplam );
	}

	public static function getir_404( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::tablo_404(), $id ), ARRAY_A );
	}

	public static function sil_404( $ids ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
		if ( $ids ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( self::tablo_404() ), $ids ) ) );
		}
	}

	public static function bosalt_404( $supheli ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE supheli = %d', self::tablo_404(), $supheli ) );
	}

	public static function ozet() {
		global $wpdb;
		$d = self::tablo_404();
		$t = self::tablo();
		$s = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
		return array(
			'kirik'      => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE supheli = 0', $d ) ),
			'kirik_7'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE supheli = 0 AND son >= %s', $d, $s ) ),
			'supheli'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(sayi),0) FROM %i WHERE supheli = 1', $d ) ),
			'yon'        => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE aktif = 1', $t ) ),
			'yon_toplam' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $t ) ),
			'kullanim'   => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(sayi),0) FROM %i', $t ) ),
		);
	}

	public static function temizle() {
		global $wpdb;
		$d   = self::tablo_404();
		$gun = (int) self::ayar( 'gun' );
		if ( $gun > 0 ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE son < %s', $d, gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ) );
		}
		$fazla = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $d ) ) - self::UST_SINIR;
		if ( $fazla > 0 ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i ORDER BY son ASC LIMIT %d', $d, $fazla ) );
		}
	}

	public static function gerekirse_temizle() {
		if ( ! get_transient( 'erinay_404_temizlendi' ) ) {
			self::temizle();
			set_transient( 'erinay_404_temizlendi', 1, HOUR_IN_SECONDS );
		}
	}

	/* ---------- CSV ---------- */

	public static function csv_disa() {
		global $wpdb;
		$satir = $wpdb->get_results( $wpdb->prepare( 'SELECT kaynak, hedef, kod, tur, sorgu, aktif FROM %i ORDER BY id ASC', self::tablo() ), ARRAY_A );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( __( 'redirects', 'puku-toolkit' ) ) . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		// Doğrudan tarayıcıya yazılır (sunucuda dosya oluşmaz).
		$f = new SplFileObject( 'php://output', 'w' );
		$f->fwrite( "\xEF\xBB\xBF" ); // Excel Türkçe harfleri doğru açsın
		$f->fputcsv( array( 'kaynak', 'hedef', 'kod', 'tur', 'sorgu', 'aktif' ), ',', '"', '\\' );
		foreach ( $satir as $r ) {
			$f->fputcsv( $r, ',', '"', '\\' );
		}
		$f = null;
		exit;
	}

	/**
	 * CSV içe aktarma. Kendi biçimimiz (kaynak,hedef,kod,tur) ve Redirection'ın dışa aktarımı (source,target,regex,code) okunur.
	 *
	 * @return array{eklendi:int,atlandi:int,hatali:int}
	 */
	public static function csv_ice( $dosya ) {
		$sonuc = array( 'eklendi' => 0, 'atlandi' => 0, 'hatali' => 0 );
		try {
			$f = new SplFileObject( $dosya, 'r' );
		} catch ( \Throwable $e ) {
			return $sonuc;
		}
		$ilk = $f->eof() ? false : $f->fgets();
		if ( false === $ilk || '' === $ilk ) {
			return $sonuc;
		}
		$ilk  = preg_replace( '/^\xEF\xBB\xBF/', '', $ilk );
		$ayr  = substr_count( $ilk, ';' ) > substr_count( $ilk, ',' ) ? ';' : ',';
		$bas  = array_map( 'strtolower', array_map( 'trim', str_getcsv( $ilk, $ayr, '"', '\\' ) ) );
		// Başlık satırı varsa sütunlar adından bulunur; yoksa sıra: kaynak, hedef, kod, tur.
		$bulunan = array();
		foreach ( array( 'kaynak' => array( 'kaynak', 'source', 'url' ), 'hedef' => array( 'hedef', 'target', 'action_data' ), 'kod' => array( 'kod', 'code', 'action_code' ), 'tur' => array( 'tur' ), 'regex' => array( 'regex' ) ) as $k => $adlar ) {
			foreach ( $adlar as $ad ) {
				$i = array_search( $ad, $bas, true );
				if ( false !== $i ) {
					$bulunan[ $k ] = $i;
					break;
				}
			}
		}
		if ( isset( $bulunan['kaynak'] ) ) {
			$harita = array_merge( array( 'kaynak' => -1, 'hedef' => -1, 'kod' => -1, 'tur' => -1, 'regex' => -1 ), $bulunan );
		} else {
			$harita = array( 'kaynak' => 0, 'hedef' => 1, 'kod' => 2, 'tur' => 3, 'regex' => -1 );
			$f->rewind();
		}
		$n           = 0;
		self::$toplu = true;
		while ( ! $f->eof() && $n < 5000 ) {
			$s = $f->fgetcsv( $ayr, '"', '\\' );
			if ( false === $s ) {
				break;
			}
			$n++;
			if ( ! $s || ( 1 === count( $s ) && '' === trim( (string) $s[0] ) ) ) {
				continue;
			}
			$al  = function ( $k ) use ( $s, $harita ) {
				return ( $harita[ $k ] >= 0 && isset( $s[ $harita[ $k ] ] ) ) ? trim( (string) $s[ $harita[ $k ] ] ) : '';
			};
			$tur = $al( 'tur' );
			if ( '' === $tur ) {
				$tur = in_array( strtolower( $al( 'regex' ) ), array( '1', 'true', 'yes' ), true ) ? 'regex' : 'tam';
			}
			$kod = (int) $al( 'kod' );
			$r   = self::ekle( array( 'kaynak' => $al( 'kaynak' ), 'hedef' => $al( 'hedef' ), 'kod' => $kod ? $kod : 301, 'tur' => $tur, 'sorgu' => 1, 'kim' => 'csv' ) );
			if ( is_wp_error( $r ) ) {
				$sonuc[ 'var' === $r->get_error_code() ? 'atlandi' : 'hatali' ]++;
			} else {
				$sonuc['eklendi']++;
			}
		}
		$f           = null;
		self::$toplu = false;
		self::onbellek_yenile();
		return $sonuc;
	}
}

Erinay_Yonlendirme::baslat();
