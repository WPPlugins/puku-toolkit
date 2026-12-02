<?php
/**
 * Module Name: Effects
 * Description: Content that appears on scroll, counters, parallax, back to top, reading bar, cursor effects, button shine, 3D cards, particles, typewriter text, confetti and fireworks; seasonal decorations that turn on by themselves on their dates (snow, flag strip, holiday decorations...).
 * Version: 0.1.0
 * Icon: dashicons-star-filled
 * Category: efektler
 * Replaces: Animate On Scroll, WP Snow Effect, Scroll Top, Reading Progress Bar
 * Conflicts: wp-snow-effect/wp-snow-effect.php, snow-storm/snow-storm.php, scroll-top/scroll-top.php, wpfront-scroll-top/wpfront-scroll-top.php, reading-progress-bar/reading-progress-bar.php, animate-it/edsanimate.php
 * Settings: erinay-efekt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Efekt {

	const SECENEK = 'erinay_efekt';
	const NONCE   = 'erinay_efekt_onizleme';
	const SURUM   = '0.1.0';

	/** Önizlemede kullanılan ayarlar (kaydedilmemiş). */
	private static $onizleme = null;

	/** Önizlemede zorla gösterilecek sezon süsü. */
	private static $zorla = '';

	public static function varsayilan() {
		// Türkiye'ye özgü süsler (milli bayram bayrağı, dini bayram süsü, 10 Kasım) yalnızca Türkçe sitede varsayılan açık.
		$tr = 0 === strpos( (string) get_locale(), 'tr' ) ? 1 : 0;
		return array(
			'renk'         => '#111111',
			'belirme'      => 1,
			'belirme_tur'  => 'yukari',
			'belirme_yer'  => 'otomatik',
			'sayac'        => 1,
			'paralaks'     => 1,
			'yukari'       => 1,
			'yukari_konum' => 'sag',
			'okuma'        => 1,
			'okuma_yer'    => 'yazi',
			'gecis'        => 0,
			'gecis_tur'    => 'soluk',
			'yumusak'      => 1,
			'sekme'        => 0,
			'sekme_metin'  => __( 'We miss you! 👋', 'puku-toolkit' ),
			'kar'          => 1,
			'isik'         => 0,
			'yilbasi'      => '1215-0105',
			'yogunluk'     => 'orta',
			'bayrak'       => $tr,
			'bayram'       => $tr,
			'kalp'         => 0,
			'cicek'        => 0,
			'yaprak'       => 0,
			'sonbahar'     => '1001-1130',
			'saygi'        => $tr,
			'kurdele'      => 0,
			'halka'        => 0,
			'iz'           => 0,
			'dalga'        => 0,
			'miknatis'     => 0,
			'parilti'      => 0,
			'gorsel'       => 0,
			'egilme'       => 0,
			'egilme_woo'   => 1,
			'parcacik'     => 1,
			'parcacik_renk' => 'acik',
			'daktilo'      => 1,
			'kutlama_tur'  => 'konfeti',
			'kutlama_siparis' => 1,
			'kutlama_form' => 0,
			'kutlama_sinif' => 1,
		);
	}

	/** Açma/kapama kutuları (formda yoksa 0 sayılır). */
	public static function anahtarlar() {
		return array( 'belirme', 'sayac', 'paralaks', 'yukari', 'okuma', 'gecis', 'yumusak', 'sekme', 'kar', 'isik', 'bayrak', 'bayram', 'kalp', 'cicek', 'yaprak', 'saygi', 'kurdele', 'halka', 'iz', 'dalga', 'miknatis', 'parilti', 'gorsel', 'egilme', 'egilme_woo', 'parcacik', 'daktilo', 'kutlama_siparis', 'kutlama_form', 'kutlama_sinif' );
	}

	public static function kutlama_turleri() {
		return array( 'konfeti' => __( 'Confetti', 'puku-toolkit' ), 'fisek' => __( 'Fireworks', 'puku-toolkit' ) );
	}

	public static function parcacik_renkleri() {
		return array( 'acik' => __( 'White (on a dark background)', 'puku-toolkit' ), 'koyu' => __( 'Dark (on a light background)', 'puku-toolkit' ), 'vurgu' => __( 'Accent color', 'puku-toolkit' ) );
	}

	/* ---------- Seçenek listeleri ---------- */

	public static function belirme_turleri() {
		return array( 'soluk' => __( 'Fade in', 'puku-toolkit' ), 'yukari' => __( 'Slide up from below', 'puku-toolkit' ), 'buyu' => __( 'Grow', 'puku-toolkit' ), 'bulanik' => __( 'Blur to sharp', 'puku-toolkit' ) );
	}

	public static function yilbasi_donemleri() {
		return array( '1201-0106' => __( 'December 1 – January 6', 'puku-toolkit' ), '1215-0105' => __( 'December 15 – January 5', 'puku-toolkit' ), '1225-0102' => __( 'December 25 – January 2', 'puku-toolkit' ) );
	}

	public static function sonbahar_donemleri() {
		return array( '1001-1130' => __( 'October and November', 'puku-toolkit' ), '1001-1031' => __( 'October only', 'puku-toolkit' ), '1101-1130' => __( 'November only', 'puku-toolkit' ), '0922-1221' => __( 'Calendar autumn (September 22 – December 21)', 'puku-toolkit' ) );
	}

	public static function yogunluklar() {
		return array( 'az' => _x( 'Light', 'amount', 'puku-toolkit' ), 'orta' => __( 'Medium', 'puku-toolkit' ), 'cok' => __( 'Heavy', 'puku-toolkit' ) );
	}

	/**
	 * Ramazan ve Kurban bayramlarının ilk günleri (Diyanet takvimine göre; arife hariç).
	 * Uzunluk: Ramazan 3, Kurban 4 gün.
	 */
	public static function bayramlar() {
		// Üçüncü öğe yalnızca okunurluk için (ekranda kullanılmıyor), bu yüzden çevrilmez.
		return array(
			array( '2026-03-20', 3, 'Eid al-Fitr' ),
			array( '2026-05-27', 4, 'Eid al-Adha' ),
			array( '2027-03-09', 3, 'Eid al-Fitr' ),
			array( '2027-05-16', 4, 'Eid al-Adha' ),
			array( '2028-02-26', 3, 'Eid al-Fitr' ),
			array( '2028-05-05', 4, 'Eid al-Adha' ),
			array( '2029-02-14', 3, 'Eid al-Fitr' ),
			array( '2029-04-24', 4, 'Eid al-Adha' ),
			array( '2030-02-04', 3, 'Eid al-Fitr' ),
			array( '2030-04-13', 4, 'Eid al-Adha' ),
		);
	}

	/** Sezon süslerinin adları (önizleme ve ayar sayfası). */
	public static function sezonlar() {
		return array(
			'kar'     => __( 'Snowfall', 'puku-toolkit' ),
			'isik'    => __( 'String lights', 'puku-toolkit' ),
			'bayrak'  => __( 'Flag strip', 'puku-toolkit' ),
			'bayram'  => __( 'Eid decoration', 'puku-toolkit' ),
			'kalp'    => __( 'Hearts', 'puku-toolkit' ),
			'cicek'   => __( 'Flower petals', 'puku-toolkit' ),
			'yaprak'  => __( 'Falling leaves', 'puku-toolkit' ),
			'kurdele' => __( 'Black ribbon', 'puku-toolkit' ),
		);
	}

	/* ---------- Ayarlar ---------- */

	public static function kayitli() {
		return wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
	}

	public static function ayar() {
		return null !== self::$onizleme ? self::$onizleme : self::kayitli();
	}

	private static function sec( $p, $k, $liste, $vars ) {
		return isset( $p[ $k ] ) && array_key_exists( (string) $p[ $k ], $liste ) ? (string) $p[ $k ] : $vars;
	}

	/** Formdan gelen değerleri temizler (kaydetme ve önizleme ortak). */
	public static function temizle( $p ) {
		$v = self::varsayilan();
		$a = array();
		foreach ( self::anahtarlar() as $k ) {
			$a[ $k ] = empty( $p[ $k ] ) ? 0 : 1;
		}
		$a['renk']         = isset( $p['renk'] ) && sanitize_hex_color( $p['renk'] ) ? sanitize_hex_color( $p['renk'] ) : $v['renk'];
		$a['belirme_tur']  = self::sec( $p, 'belirme_tur', self::belirme_turleri(), $v['belirme_tur'] );
		$a['belirme_yer']  = self::sec( $p, 'belirme_yer', array( 'otomatik' => 1, 'sinif' => 1 ), $v['belirme_yer'] );
		$a['yukari_konum'] = self::sec( $p, 'yukari_konum', array( 'sag' => 1, 'sol' => 1 ), $v['yukari_konum'] );
		$a['okuma_yer']    = self::sec( $p, 'okuma_yer', array( 'yazi' => 1, 'hepsi' => 1 ), $v['okuma_yer'] );
		$a['gecis_tur']    = self::sec( $p, 'gecis_tur', array( 'soluk' => 1, 'kayma' => 1 ), $v['gecis_tur'] );
		$a['sekme_metin']  = isset( $p['sekme_metin'] ) ? mb_substr( sanitize_text_field( $p['sekme_metin'] ), 0, 60 ) : $v['sekme_metin'];
		if ( '' === $a['sekme_metin'] ) {
			$a['sekme_metin'] = $v['sekme_metin'];
		}
		$a['yilbasi']  = self::sec( $p, 'yilbasi', self::yilbasi_donemleri(), $v['yilbasi'] );
		$a['sonbahar'] = self::sec( $p, 'sonbahar', self::sonbahar_donemleri(), $v['sonbahar'] );
		$a['yogunluk'] = self::sec( $p, 'yogunluk', self::yogunluklar(), $v['yogunluk'] );
		$a['parcacik_renk'] = self::sec( $p, 'parcacik_renk', self::parcacik_renkleri(), $v['parcacik_renk'] );
		$a['kutlama_tur']   = self::sec( $p, 'kutlama_tur', self::kutlama_turleri(), $v['kutlama_tur'] );
		return $a;
	}

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi. */
	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'renk'         => __( 'Accent color', 'puku-toolkit' ),
			'belirme'      => array( __( 'Appear on scroll', 'puku-toolkit' ), 'acik' ),
			'belirme_tur'  => array( __( 'Appearance type', 'puku-toolkit' ), self::belirme_turleri() ),
			'belirme_yer'  => array( __( 'Elements that appear', 'puku-toolkit' ), array( 'otomatik' => __( 'Automatic', 'puku-toolkit' ), 'sinif' => __( 'Only those with the class', 'puku-toolkit' ) ) ),
			'sayac'        => array( __( 'Counter', 'puku-toolkit' ), 'acik' ),
			'paralaks'     => array( __( 'Parallax', 'puku-toolkit' ), 'acik' ),
			'yukari'       => array( __( 'Back to top button', 'puku-toolkit' ), 'acik' ),
			'yukari_konum' => array( __( 'Back to top position', 'puku-toolkit' ), array( 'sag' => __( 'Bottom right', 'puku-toolkit' ), 'sol' => __( 'Bottom left', 'puku-toolkit' ) ) ),
			'okuma'        => array( __( 'Reading bar', 'puku-toolkit' ), 'acik' ),
			'okuma_yer'    => array( __( 'Where the reading bar shows', 'puku-toolkit' ), array( 'yazi' => __( 'Posts only', 'puku-toolkit' ), 'hepsi' => __( 'Every page', 'puku-toolkit' ) ) ),
			'gecis'        => array( __( 'Page transition', 'puku-toolkit' ), 'acik' ),
			'gecis_tur'    => array( __( 'Page transition type', 'puku-toolkit' ), array( 'soluk' => __( 'Fade in', 'puku-toolkit' ), 'kayma' => __( 'Slide', 'puku-toolkit' ) ) ),
			'yumusak'      => array( __( 'Smooth scrolling', 'puku-toolkit' ), 'acik' ),
			'sekme'        => array( __( 'Tab title', 'puku-toolkit' ), 'acik' ),
			'sekme_metin'  => __( 'Tab title text', 'puku-toolkit' ),
			'kar'          => array( __( 'Snowfall', 'puku-toolkit' ), 'acik' ),
			'isik'         => array( __( 'String lights', 'puku-toolkit' ), 'acik' ),
			'yilbasi'      => array( __( 'New Year period', 'puku-toolkit' ), self::yilbasi_donemleri() ),
			'yogunluk'     => array( __( 'Density', 'puku-toolkit' ), self::yogunluklar() ),
			'bayrak'       => array( __( 'Flag strip', 'puku-toolkit' ), 'acik' ),
			'bayram'       => array( __( 'Eid decoration', 'puku-toolkit' ), 'acik' ),
			'kalp'         => array( __( 'Valentine\'s Day hearts', 'puku-toolkit' ), 'acik' ),
			'cicek'        => array( __( 'Mother\'s Day flowers', 'puku-toolkit' ), 'acik' ),
			'yaprak'       => array( __( 'Falling leaves', 'puku-toolkit' ), 'acik' ),
			'sonbahar'     => array( __( 'Autumn period', 'puku-toolkit' ), self::sonbahar_donemleri() ),
			'saygi'        => array( __( 'November 10 respect mode', 'puku-toolkit' ), 'acik' ),
			'kurdele'      => array( __( 'November 10 black ribbon', 'puku-toolkit' ), 'acik' ),
			'halka'        => array( __( 'Ring that follows the cursor', 'puku-toolkit' ), 'acik' ),
			'iz'           => array( __( 'Sparkle trail', 'puku-toolkit' ), 'acik' ),
			'dalga'        => array( __( 'Ripple on click', 'puku-toolkit' ), 'acik' ),
			'miknatis'     => array( __( 'Magnetic buttons', 'puku-toolkit' ), 'acik' ),
			'parilti'      => array( __( 'Button shine', 'puku-toolkit' ), 'acik' ),
			'gorsel'       => array( __( 'Image zoom', 'puku-toolkit' ), 'acik' ),
			'egilme'       => array( __( '3D card tilt', 'puku-toolkit' ), 'acik' ),
			'egilme_woo'   => array( __( 'Product cards tilt too', 'puku-toolkit' ), 'acik' ),
			'parcacik'     => array( __( 'Moving particles', 'puku-toolkit' ), 'acik' ),
			'parcacik_renk' => array( __( 'Particle color', 'puku-toolkit' ), self::parcacik_renkleri() ),
			'daktilo'      => array( __( 'Typewriter text', 'puku-toolkit' ), 'acik' ),
			'kutlama_tur'  => array( __( 'Celebration type', 'puku-toolkit' ), self::kutlama_turleri() ),
			'kutlama_siparis' => array( __( 'Celebration after an order', 'puku-toolkit' ), 'acik' ),
			'kutlama_form' => array( __( 'Celebration when a form is sent', 'puku-toolkit' ), 'acik' ),
			'kutlama_sinif' => array( __( 'Celebration on buttons with the class', 'puku-toolkit' ), 'acik' ),
		);
		return $l;
	}

	/* ---------- Başlatma ---------- */

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		Erinay_Efekt_Sayfa::baslat();
		add_action( 'init', array( __CLASS__, 'onizleme_hazirla' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'bas_stili' ), 5 );
	}

	public static function onizleme_hazirla() {
		if ( ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) ) ) {
			$g              = Erinay_Yardim::girdi( 'get' );
			self::$onizleme = self::temizle( $g );
			self::$zorla    = isset( $g['zorla'] ) && array_key_exists( (string) $g['zorla'], self::sezonlar() + self::kutlama_turleri() ) ? (string) $g['zorla'] : '';
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	private static function sitede_mi() {
		return ! ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || is_customize_preview() );
	}

	/** Sayfa geçişi ve yumuşak kaydırma: yalnızca CSS, sayfanın başında olmalı. */
	public static function bas_stili() {
		if ( ! self::sitede_mi() ) {
			return;
		}
		$a   = self::ayar();
		$css = '';
		if ( $a['yumusak'] ) {
			$css .= '@media (prefers-reduced-motion:no-preference){html{scroll-behavior:smooth}}';
		}
		if ( $a['gecis'] ) {
			$css .= '@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}';
			if ( 'kayma' === $a['gecis_tur'] ) {
				$css .= '::view-transition-old(root){animation:.22s ease-in both ef-cik}::view-transition-new(root){animation:.32s ease-out both ef-gir}'
					. '@keyframes ef-cik{to{opacity:0;transform:translateY(-14px)}}@keyframes ef-gir{from{opacity:0;transform:translateY(14px)}}';
			} else {
				$css .= '::view-transition-group(root){animation-duration:.3s}';
			}
			$css .= '}';
		}
		if ( $css ) {
			// Kaynaksız kayıtlı stil: içerik yalnızca sabit CSS parçalarından oluşur, başlıkta basılır.
			wp_register_style( 'erinay-efekt-bas', false, array(), ERINAY_SURUM );
			wp_enqueue_style( 'erinay-efekt-bas' );
			wp_add_inline_style( 'erinay-efekt-bas', $css );
		}
	}

	/** Bu sayfada çalışacak efektlerin listesi (tarayıcıya gider). */
	private static function veri() {
		$a     = self::ayar();
		$yazi  = is_singular( 'post' );
		$renk  = $a['renk'];
		$yazi_renk = class_exists( 'Erinay_Arkaplanlar' ) ? Erinay_Arkaplanlar::yazi_rengi( $renk ) : '#ffffff';
		$v     = array(
			'belirme'  => $a['belirme'] ? array( 'tur' => $a['belirme_tur'], 'yer' => $a['belirme_yer'] ) : 0,
			'sayac'    => (int) $a['sayac'],
			'paralaks' => (int) $a['paralaks'],
			'yukari'   => $a['yukari'] ? $a['yukari_konum'] : 0,
			'okuma'    => ( $a['okuma'] && ( 'hepsi' === $a['okuma_yer'] || $yazi ) ) ? 1 : 0,
			'sekme'    => $a['sekme'] ? $a['sekme_metin'] : '',
			'renk'     => $renk,
			'renkYazi' => $yazi_renk,
			'ofset'    => (int) wp_timezone()->getOffset( new DateTime( 'now' ) ),
			'sezon'    => array(
				'kar'      => (int) $a['kar'],
				'isik'     => (int) $a['isik'],
				'yilbasi'  => $a['yilbasi'],
				'yogunluk' => $a['yogunluk'],
				'bayrak'   => (int) $a['bayrak'],
				'bayram'   => (int) $a['bayram'],
				'bayramlar' => array_map(
					function ( $b ) {
						return array( $b[0], $b[1] );
					},
					self::bayramlar()
				),
				'kalp'     => (int) $a['kalp'],
				'cicek'    => (int) $a['cicek'],
				'yaprak'   => (int) $a['yaprak'],
				'sonbahar' => $a['sonbahar'],
				'saygi'    => (int) $a['saygi'],
				'kurdele'  => (int) $a['kurdele'],
			),
			'imlec'    => ( $a['halka'] || $a['iz'] || $a['dalga'] ) ? array( 'halka' => (int) $a['halka'], 'iz' => (int) $a['iz'], 'dalga' => (int) $a['dalga'] ) : 0,
			'miknatis' => (int) $a['miknatis'],
			'parilti'  => (int) $a['parilti'],
			'gorsel'   => (int) $a['gorsel'],
			'egilme'   => $a['egilme'] ? array( 'woo' => (int) $a['egilme_woo'] ) : 0,
			'parcacik' => $a['parcacik'] ? $a['parcacik_renk'] : 0,
			'daktilo'  => (int) $a['daktilo'],
			'kutlama'  => array(
				'tur'     => $a['kutlama_tur'],
				'siparis' => ( $a['kutlama_siparis'] && function_exists( 'is_order_received_page' ) && is_order_received_page() ) ? 1 : 0,
				'form'    => (int) $a['kutlama_form'],
				'sinif'   => (int) $a['kutlama_sinif'],
			),
			'sezonJs'  => plugin_dir_url( __FILE__ ) . 'assets/sezon.js?v=' . self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/sezon.js' ),
			'kutlamaJs' => plugin_dir_url( __FILE__ ) . 'assets/kutlama.js?v=' . self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/kutlama.js' ),
			'zorla'    => self::$zorla,
			'onizleme' => null !== self::$onizleme ? 1 : 0,
			'yukariYazi' => __( 'Back to top', 'puku-toolkit' ),
		);
		return $v;
	}

	public static function dosyalar() {
		if ( ! self::sitede_mi() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		$k   = __DIR__ . '/assets/';
		wp_enqueue_style( 'erinay-efekt', $url . 'efekt.css', array(), self::SURUM . '.' . (int) filemtime( $k . 'efekt.css' ) );
		wp_enqueue_script( 'erinay-efekt', $url . 'efekt.js', array(), self::SURUM . '.' . (int) filemtime( $k . 'efekt.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_add_inline_script( 'erinay-efekt', 'window.erinayEfekt=' . wp_json_encode( self::veri() ) . ';', 'before' );
	}

	/* ---------- Pano ---------- */

	/** Açık efekt sayısı (sezonluklar hariç). */
	public static function acik_sayisi( $a ) {
		$n = 0;
		foreach ( array( 'belirme', 'sayac', 'paralaks', 'yukari', 'okuma', 'gecis', 'yumusak', 'sekme', 'halka', 'iz', 'dalga', 'miknatis', 'parilti', 'gorsel', 'egilme', 'parcacik', 'daktilo' ) as $k ) {
			$n += $a[ $k ] ? 1 : 0;
		}
		return $n;
	}

	/** Sitenin bugünkü tarihine göre sırada / bugün olan sezon süsü: array( ad, tarih metni ) ya da null. */
	public static function siradaki_sezon( $a ) {
		$bugun = new DateTimeImmutable( 'today', wp_timezone() );
		$aday  = array();
		for ( $i = 0; $i < 400; $i++ ) {
			$g   = $bugun->modify( '+' . $i . ' day' );
			$liste = self::o_gun( $a, $g );
			if ( $liste ) {
				$adlar = self::sezonlar();
				$ad    = array();
				foreach ( $liste as $s ) {
					$ad[] = $adlar[ $s ];
				}
				return array( implode( ', ', $ad ), 0 === $i ? __( 'today', 'puku-toolkit' ) : wp_date( 'j F', $g->getTimestamp() ) );
			}
		}
		return null;
	}

	/** Bir gün hangi sezon süsleri açık (efekt.js'teki hesabın PHP karşılığı; yalnızca panelde kullanılır). */
	public static function o_gun( $a, DateTimeImmutable $g ) {
		$ag  = $g->format( 'md' );
		$ymd = $g->format( 'Y-m-d' );
		if ( $a['saygi'] && '1110' === $ag ) {
			return $a['kurdele'] ? array( 'kurdele' ) : array();
		}
		$s = array();
		if ( $a['bayrak'] && in_array( $ag, array( '0423', '0519', '0830', '1029' ), true ) ) {
			$s[] = 'bayrak';
		}
		if ( $a['bayram'] ) {
			foreach ( self::bayramlar() as $b ) {
				$bas = new DateTimeImmutable( $b[0], wp_timezone() );
				$bit = $bas->modify( '+' . ( $b[1] - 1 ) . ' day' )->format( 'Y-m-d' );
				if ( $ymd >= $b[0] && $ymd <= $bit ) {
					$s[] = 'bayram';
				}
			}
		}
		if ( $a['kalp'] && '0214' === $ag ) {
			$s[] = 'kalp';
		}
		if ( $a['cicek'] && '05' === $g->format( 'm' ) && '7' === $g->format( 'N' ) && (int) $g->format( 'j' ) >= 8 && (int) $g->format( 'j' ) <= 14 ) {
			$s[] = 'cicek';
		}
		if ( self::aralikta( $ag, $a['yilbasi'] ) ) {
			if ( $a['kar'] ) {
				$s[] = 'kar';
			}
			if ( $a['isik'] ) {
				$s[] = 'isik';
			}
		}
		if ( $a['yaprak'] && self::aralikta( $ag, $a['sonbahar'] ) ) {
			$s[] = 'yaprak';
		}
		return $s;
	}

	/** "AAGG" günü "AAGG-AAGG" aralığında mı (yıl dönümünü aşan aralıklar dahil). */
	public static function aralikta( $ag, $aralik ) {
		list( $bas, $bit ) = explode( '-', $aralik );
		return $bas <= $bit ? ( $ag >= $bas && $ag <= $bit ) : ( $ag >= $bas || $ag <= $bit );
	}
}

Erinay_Efekt::baslat();
