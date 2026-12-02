<?php
/**
 * Bilgi çekmecesi: her modül sayfasında başlığın yanında "Nasıl kullanılır" düğmesi,
 * panoda her modül satırında "?" düğmesi. Basınca sağdan çekmece açılır.
 *
 * Metinler modülün kendi klasöründe: modules/<slug>/bilgi.php şu diziyi döndürür:
 *   array(
 *     'amac'     => 'Ne işe yarar (bir-iki cümle).',
 *     'kullanim' => array( 'Adım 1', 'Adım 2', ... ),
 *     'dikkat'   => array( 'Dikkat edilecek nokta', ... ),
 *   )
 * Metinde yalnızca <strong>, <em>, <code>, <a> kullanılabilir.
 *
 * Ayrı eklentiler kendi dosyalarını ekleyebilir:
 *   add_filter( 'erinay_bilgi_dosyalari', function ( $d ) { $d['sayfa-slug'] = array( 'ad' => 'Ad', 'dosya' => __DIR__ . '/bilgi.php' ); return $d; } );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Bilgi {

	/** @var array|null sayfa slug => [ad, dosya, modul] */
	private static $dosyalar = null;

	/** Bu istekte çekmeceye basılacak sayfa slug'ları. */
	private static $basilacak = array();

	public static function baslat() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar_yukle' ) );
		add_action( 'admin_footer', array( __CLASS__, 'cekmece' ) );
	}

	/** Ayar sayfası slug'ı => bilgi dosyası. */
	public static function dosyalar() {
		if ( null !== self::$dosyalar ) {
			return self::$dosyalar;
		}
		$d = array();
		foreach ( Erinay_Moduller::hepsi() as $slug => $m ) {
			$dosya = dirname( $m['dosya'] ) . '/bilgi.php';
			if ( is_readable( $dosya ) ) {
				// Ayar sayfası olmayan modüller (ör. sayfa kopyalama) yalnızca panoda görünür.
				$d[ $m['ayarlar'] ? $m['ayarlar'] : 'modul-' . $slug ] = array(
					'ad'    => $m['ad'],
					'dosya' => $dosya,
					'modul' => $slug,
				);
			}
		}
		self::$dosyalar = apply_filters( 'erinay_bilgi_dosyalari', $d );
		return self::$dosyalar;
	}

	/** Panodaki satır için anahtar: modül slug'ından sayfa anahtarını bulur. */
	public static function anahtar( $modul_slug, $ayarlar = '' ) {
		foreach ( self::dosyalar() as $k => $b ) {
			if ( ( isset( $b['modul'] ) && $b['modul'] === $modul_slug ) || ( $ayarlar && $k === $ayarlar ) ) {
				return $k;
			}
		}
		return '';
	}

	/** Pano satırına "?" düğmesi basar. */
	public static function dugme( $anahtar, $ad ) {
		if ( ! $anahtar ) {
			return;
		}
		printf(
			'<button type="button" class="erinay-bilgi-soru" data-erinay-bilgi="%1$s" aria-label="%2$s" title="%2$s"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span></button>',
			esc_attr( $anahtar ),
			/* translators: %s: module name */
			esc_attr( sprintf( __( '%s: how to use', 'puku-toolkit' ), $ad ) )
		);
	}

	private static function sayfa() {
		return (string) Erinay_Yardim::sorgu( 'page' );
	}

	public static function dosyalar_yukle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$sayfa = self::sayfa();
		$d     = self::dosyalar();
		if ( Erinay_Pano::SAYFA === $sayfa ) {
			self::$basilacak = array_keys( $d );
		} elseif ( isset( $d[ $sayfa ] ) ) {
			self::$basilacak = array( $sayfa );
		}
		if ( ! self::$basilacak ) {
			return;
		}
		$css = ERINAY_YOL . 'admin/bilgi.css';
		$js  = ERINAY_YOL . 'admin/bilgi.js';
		wp_enqueue_style( 'erinay-bilgi', ERINAY_URL . 'admin/bilgi.css', array( 'dashicons' ), (string) filemtime( $css ) );
		wp_enqueue_script( 'erinay-bilgi', ERINAY_URL . 'admin/bilgi.js', array(), (string) filemtime( $js ), true );
		// JavaScript'teki metinler (çeviri dosyasından).
		wp_localize_script(
			'erinay-bilgi',
			'erinayBilgiMetin',
			array(
				'nasil'       => __( 'How to use', 'puku-toolkit' ),
				'gorselKaldir' => __( 'Remove image', 'puku-toolkit' ),
				'gorselTur'   => __( 'Only JPG, PNG, GIF or WebP images can be attached.', 'puku-toolkit' ),
				'gorselBoyut' => __( 'A screenshot can be at most 5 MB.', 'puku-toolkit' ),
				'gorselSayi'  => __( 'You can attach at most 3 screenshots.', 'puku-toolkit' ),
				'hazirlaniyor' => __( 'Preparing…', 'puku-toolkit' ),
				'alinamadi'   => __( 'Could not load the information.', 'puku-toolkit' ),
				'siteBilgi'   => __( 'Site information', 'puku-toolkit' ),
				'hataKaydi'   => __( 'Error log', 'puku-toolkit' ),
				'ekYok'       => __( 'No extra information will be sent, only what you write.', 'puku-toolkit' ),
				'kopyalandi'  => __( 'Copied', 'puku-toolkit' ),
				'kisa'        => __( 'Please describe the problem a bit more (at least 10 characters).', 'puku-toolkit' ),
				'eposta'      => __( 'Enter a valid email address so we can get back to you.', 'puku-toolkit' ),
				'onay'        => __( 'Before sending, confirm that the information may be sent to the Puku support team.', 'puku-toolkit' ),
				'gonderiliyor' => __( 'Sending…', 'puku-toolkit' ),
				'gonder'      => __( 'Send', 'puku-toolkit' ),
				'gonderilemedi' => __( 'Could not send.', 'puku-toolkit' ),
				'baglanti'    => __( 'Connection error. Check your internet connection and try again.', 'puku-toolkit' ),
				'kapat'       => __( 'Close', 'puku-toolkit' ),
				'kime'        => __( 'To', 'puku-toolkit' ),
				'destekIste'  => __( 'Get support', 'puku-toolkit' ),
			)
		);
	}

	private static function oku( $dosya ) {
		$b = include $dosya;
		return is_array( $b ) ? wp_parse_args( $b, array( 'amac' => '', 'kullanim' => array(), 'dikkat' => array() ) ) : null;
	}

	/** Yardım metinlerinde izin verilen etiketler (wp_kses). */
	private static function izinli() {
		return array(
			'strong' => array(),
			'em'     => array(),
			'code'   => array(),
			'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
		);
	}

	public static function cekmece() {
		if ( ! self::$basilacak ) {
			return;
		}
		$d     = self::dosyalar();
		$sayfa = self::sayfa();
		foreach ( self::$basilacak as $k ) {
			$b = self::oku( $d[ $k ]['dosya'] );
			if ( ! $b ) {
				continue;
			}
			?>
			<template data-erinay-bilgi-icerik="<?php echo esc_attr( $k ); ?>" data-ad="<?php echo esc_attr( $d[ $k ]['ad'] ); ?>"<?php echo $k === $sayfa ? ' data-bu-sayfa="1"' : ''; ?>>
				<?php if ( $b['amac'] ) : ?>
					<section class="erinay-bilgi-bolum">
						<h3><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><?php esc_html_e( 'What it does', 'puku-toolkit' ); ?></h3>
						<p><?php echo wp_kses( $b['amac'], self::izinli() ); ?></p>
					</section>
				<?php endif; ?>
				<?php if ( $b['kullanim'] ) : ?>
					<section class="erinay-bilgi-bolum">
						<h3><span class="dashicons dashicons-list-view" aria-hidden="true"></span><?php esc_html_e( 'How to use', 'puku-toolkit' ); ?></h3>
						<ol>
							<?php foreach ( (array) $b['kullanim'] as $s ) : ?>
								<li><?php echo wp_kses( $s, self::izinli() ); ?></li>
							<?php endforeach; ?>
						</ol>
					</section>
				<?php endif; ?>
				<?php if ( $b['dikkat'] ) : ?>
					<section class="erinay-bilgi-bolum erinay-bilgi-dikkat">
						<h3><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e( 'Keep in mind', 'puku-toolkit' ); ?></h3>
						<ul>
							<?php foreach ( (array) $b['dikkat'] as $s ) : ?>
								<li><?php echo wp_kses( $s, self::izinli() ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
			</template>
			<?php
		}
		?>
		<?php
		$konular = array();
		foreach ( $d as $b ) {
			$konular[] = $b['ad'];
		}
		Erinay_Destek::sablon( $konular, isset( $d[ $sayfa ] ) ? $d[ $sayfa ]['ad'] : '' );
		?>
		<div class="erinay-bilgi" id="erinay-bilgi" role="dialog" aria-modal="false" aria-labelledby="erinay-bilgi-baslik" hidden>
			<div class="erinay-bilgi-ust">
				<h2 id="erinay-bilgi-baslik"></h2>
				<button type="button" class="erinay-bilgi-kapat" aria-label="<?php esc_attr_e( 'Close', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			</div>
			<div class="erinay-bilgi-govde" tabindex="-1"></div>
			<p class="erinay-bilgi-alt"><?php esc_html_e( 'Having trouble?', 'puku-toolkit' ); ?> <button type="button" class="button-link" data-erinay-destek><?php esc_html_e( 'Ask the Puku support team for help', 'puku-toolkit' ); ?></button></p>
		</div>
		<?php
	}
}
