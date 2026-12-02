<?php
/**
 * Modül kaydı: modules/<slug>/module.php dosyalarını bulur, açık olanları yükler.
 *
 * Modül dosyasının başındaki başlıklar:
 *   Module Name   Modülün adı (zorunlu)
 *   Description   Kısa açıklama
 *   Version       Sürüm
 *   Icon          Dashicons adı (ör. dashicons-lock)
 *   Category      guvenlik | gorunum | efektler | araclar | claude
 *   Replaces      Yerine geçtiği ücretli eklenti (bilgi amaçlı)
 *   Conflicts     Aynı işi yapan eklentiler, virgülle: klasor/dosya.php
 *   Settings      Modülün ayar sayfasının slug'ı (ör. erinay-giris)
 *   Pro           yes: lisans ister. Lisans hiç yoksa açılmaz; süresi dolunca mevcut ayarlarla çalışır, ayarları değiştirilemez.
 *   Actions       Pro modülün admin-post / admin-ajax "action" önekleri, virgülle (ör. erinay_qr_). Salt okunur kuralı bunlara uygulanır.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Erinay_Moduller {

	const SECENEK = 'erinay_acik_moduller';

	/** @var array<string,array>|null Başlıklardan okunan ham (İngilizce) bilgiler. */
	private static $moduller = null;

	/** @var array<string,array>|null Ad ve açıklaması sitenin diline çevrilmiş kopya (init'ten sonra). */
	private static $cevrili = null;

	/** Kategori anahtarları (çeviri gerektirmeyen yerlerde; kategoriler() init'ten önce çağrılmamalı). */
	const KATEGORI_ANAHTARLARI = array( 'guvenlik', 'gorunum', 'efektler', 'araclar', 'claude', 'diger' );

	public static function baslat() {
		// Acil durum: wp-config.php içine define('ERINAY_GUVENLI_MOD', true); yazılırsa hiçbir modül yüklenmez.
		if ( self::guvenli_mod() ) {
			return;
		}
		add_action( 'plugins_loaded', array( __CLASS__, 'acik_modulleri_yukle' ), 5 );
	}

	public static function guvenli_mod() {
		return defined( 'ERINAY_GUVENLI_MOD' ) && ERINAY_GUVENLI_MOD;
	}

	/** Ağaçtaki dallar, gösterim sırasıyla. */
	public static function kategoriler() {
		return array(
			'guvenlik' => array( 'ad' => __( 'Security', 'puku-toolkit' ), 'ikon' => 'dashicons-shield' ),
			'gorunum'  => array( 'ad' => __( 'Appearance', 'puku-toolkit' ), 'ikon' => 'dashicons-admin-appearance' ),
			'efektler' => array( 'ad' => __( 'Effects', 'puku-toolkit' ), 'ikon' => 'dashicons-art' ),
			'araclar'  => array( 'ad' => __( 'Tools', 'puku-toolkit' ), 'ikon' => 'dashicons-admin-tools' ),
			'claude'   => array( 'ad' => __( 'AI', 'puku-toolkit' ), 'ikon' => 'dashicons-format-chat' ),
			'diger'    => array( 'ad' => __( 'Other', 'puku-toolkit' ), 'ikon' => 'dashicons-admin-generic' ),
		);
	}

	/**
	 * Bütün modüller. init'ten önce (modüller plugins_loaded'da yüklenirken) ham bilgiler döner; WordPress 6.7
	 * çevirinin init'ten önce yüklenmesine izin vermez. init'ten sonra ad ve açıklama sitenin diline çevrilir.
	 */
	public static function hepsi() {
		$ham = self::ham();
		if ( ! did_action( 'init' ) ) {
			return $ham;
		}
		if ( null === self::$cevrili ) {
			self::$cevrili = array();
			// Puku modüllerinin ad ve açıklaması includes/moduller-metinleri.php'deki __() çağrılarıyla çevrilir. Başka bir
			// eklentinin eklediği modül (ör. Puku Pro) kendi çevirisini 'erinay_modul_metinleri' süzgeciyle verir.
			require_once __DIR__ . '/moduller-metinleri.php';
			$metinler = (array) apply_filters( 'erinay_modul_metinleri', erinay_modul_metinleri() );
			foreach ( $ham as $slug => $m ) {
				if ( isset( $metinler[ $slug ][0] ) && '' !== $metinler[ $slug ][0] ) {
					$m['ad']       = (string) $metinler[ $slug ][0];
					$m['aciklama'] = isset( $metinler[ $slug ][1] ) ? (string) $metinler[ $slug ][1] : $m['aciklama'];
				}
				self::$cevrili[ $slug ] = $m;
			}
			uasort(
				self::$cevrili,
				function ( $a, $b ) {
					return strcasecmp( $a['ad'], $b['ad'] );
				}
			);
		}
		return self::$cevrili;
	}

	/** Modül başlıklarını okur (çevirmeden). */
	private static function ham() {
		if ( null !== self::$moduller ) {
			return self::$moduller;
		}
		self::$moduller = array();
		// Modül klasörleri: çekirdeğin kendi modules/ klasörü + başka eklentilerin (Puku Pro) eklediği klasörler.
		$dosyalar = array();
		foreach ( self::klasorler() as $klasor ) {
			$dosyalar = array_merge( $dosyalar, (array) glob( trailingslashit( $klasor ) . '*/module.php' ) );
		}
		if ( ! $dosyalar ) {
			return self::$moduller;
		}
		$kategoriler = array_flip( self::KATEGORI_ANAHTARLARI );
		foreach ( $dosyalar as $dosya ) {
			$slug = basename( dirname( $dosya ) );
			if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
				continue;
			}
			$bilgi = get_file_data(
				$dosya,
				array(
					'ad'        => 'Module Name',
					'aciklama'  => 'Description',
					'surum'     => 'Version',
					'ikon'      => 'Icon',
					'kategori'  => 'Category',
					'yerine'    => 'Replaces',
					'cakisanlar' => 'Conflicts',
					'ayarlar'   => 'Settings',
					'pro'       => 'Pro',
					'eylemler'  => 'Actions',
					'alan'      => 'Text Domain',
				)
			);
			// Ad ve açıklama başlıkta İngilizce yazılır; hepsi() init'ten sonra sitenin diline çevirir. Çeviri alanı
			// modül başlığındaki "Text Domain" (Puku Pro modülleri: puku-pro), yoksa puku.
			$bilgi['pro']      = in_array( strtolower( trim( $bilgi['pro'] ) ), array( 'yes', 'evet', 'true', '1' ), true );
			$bilgi['eylemler'] = array_filter( array_map( 'trim', explode( ',', $bilgi['eylemler'] ) ) );
			if ( '' === $bilgi['ad'] ) {
				continue;
			}
			if ( ! isset( $kategoriler[ $bilgi['kategori'] ] ) ) {
				$bilgi['kategori'] = 'diger';
			}
			$bilgi['cakisanlar']     = array_filter( array_map( 'trim', explode( ',', $bilgi['cakisanlar'] ) ) );
			$bilgi['slug']           = $slug;
			$bilgi['dosya']          = $dosya;
			self::$moduller[ $slug ] = $bilgi;
		}
		uasort(
			self::$moduller,
			function ( $a, $b ) {
				return strcasecmp( $a['ad'], $b['ad'] );
			}
		);
		return self::$moduller;
	}

	/** Modüllerin arandığı klasörler. Puku Pro, `erinay_modul_klasorleri` filtresiyle kendi modules/ klasörünü ekler. */
	public static function klasorler() {
		$k = (array) apply_filters( 'erinay_modul_klasorleri', array( ERINAY_YOL . 'modules' ) );
		return array_values( array_unique( array_filter( array_map( 'strval', $k ), 'is_dir' ) ) );
	}

	/** Puku Pro kurulu ve etkin mi? (Pro modül klasörünü ekleyen eklenti bu sabiti tanımlar.) */
	public static function pro_var() {
		return defined( 'PUKU_PRO_SURUM' );
	}

	/** Modülleri kategoriye göre gruplar: kategori => [slug => bilgi]. Boş dallar atlanır. */
	public static function agac() {
		$agac = array();
		foreach ( self::kategoriler() as $k => $kat ) {
			$agac[ $k ] = array();
		}
		foreach ( self::hepsi() as $slug => $m ) {
			$agac[ $m['kategori'] ][ $slug ] = $m;
		}
		return array_filter( $agac );
	}

	public static function acik_sluglar() {
		$acik = get_option( self::SECENEK, array() );
		return is_array( $acik ) ? $acik : array();
	}

	public static function acik_mi( $slug ) {
		return in_array( $slug, self::acik_sluglar(), true );
	}

	/**
	 * Sitede açık olan çakışan eklentilerin adlarını döndürür.
	 *
	 * @return string[]
	 */
	public static function cakisma( $slug ) {
		$hepsi = self::hepsi();
		if ( empty( $hepsi[ $slug ]['cakisanlar'] ) ) {
			return array();
		}
		if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$kurulu = get_plugins();
		$bulunan = array();
		foreach ( $hepsi[ $slug ]['cakisanlar'] as $eklenti ) {
			if ( is_plugin_active( $eklenti ) ) {
				$bulunan[] = isset( $kurulu[ $eklenti ]['Name'] ) ? $kurulu[ $eklenti ]['Name'] : $eklenti;
			}
		}
		return $bulunan;
	}

	/**
	 * Modül lisans yönünden çalışabilir mi? Çekirdekte lisans yoktur: her modül çalışır. "Pro: yes" modüllerin
	 * kararını Puku Pro `erinay_modul_lisansli` filtresiyle verir; Pro kurulu değilse Pro modül zaten listede olmaz.
	 */
	public static function lisansli_mi( $slug ) {
		$hepsi = self::hepsi();
		if ( ! isset( $hepsi[ $slug ] ) ) {
			return false;
		}
		return ! $hepsi[ $slug ]['pro'] || (bool) apply_filters( 'erinay_modul_lisansli', false, $slug, $hepsi[ $slug ] );
	}

	/** Ayarları değiştirilebilir mi? Pro modüller için karar Puku Pro'da (`erinay_modul_duzenlenir`). */
	public static function duzenlenir_mi( $slug ) {
		$hepsi = self::hepsi();
		if ( ! isset( $hepsi[ $slug ] ) ) {
			return false;
		}
		return ! $hepsi[ $slug ]['pro'] || (bool) apply_filters( 'erinay_modul_duzenlenir', false, $slug, $hepsi[ $slug ] );
	}

	public static function acik_modulleri_yukle() {
		$hepsi = self::hepsi();
		foreach ( self::acik_sluglar() as $slug ) {
			// Çakışan eklenti sonradan açıldıysa modül yüklenmez, pano uyarı gösterir.
			// Lisansı yetmeyen Pro modül yüklenmez; açık listesi ve ayarları korunur.
			if ( isset( $hepsi[ $slug ] ) && ! self::cakisma( $slug ) && self::lisansli_mi( $slug ) ) {
				require_once $hepsi[ $slug ]['dosya'];
			}
		}
		do_action( 'erinay_moduller_yuklendi' );
	}

	/**
	 * Modülü açar veya kapatır.
	 *
	 * @return string 'acildi' | 'kapandi' | 'cakisma' | 'lisans' | 'yok'
	 */
	public static function durum_degistir( $slug, $ac ) {
		$hepsi = self::hepsi();
		if ( ! isset( $hepsi[ $slug ] ) ) {
			return 'yok';
		}
		$acik = self::acik_sluglar();
		if ( $ac ) {
			if ( ! self::duzenlenir_mi( $slug ) ) {
				return 'lisans';
			}
			if ( self::cakisma( $slug ) ) {
				return 'cakisma';
			}
			if ( ! in_array( $slug, $acik, true ) ) {
				$acik[] = $slug;
			}
			update_option( self::SECENEK, array_values( $acik ), true );
			require_once $hepsi[ $slug ]['dosya'];
			do_action( 'erinay_modul_acildi_' . $slug );
			do_action( 'erinay_modul_durum', $slug, true, $hepsi[ $slug ]['ad'] );
			return 'acildi';
		}
		do_action( 'erinay_modul_kapandi_' . $slug );
		do_action( 'erinay_modul_durum', $slug, false, $hepsi[ $slug ]['ad'] );
		update_option( self::SECENEK, array_values( array_diff( $acik, array( $slug ) ) ), true );
		return 'kapandi';
	}
}
