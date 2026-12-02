<?php
/**
 * Efektler: ayar sayfası (solda efekt listesi, sağda canlı önizleme) ve pano kutucuğu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Efekt_Sayfa {

	const SAYFA = 'erinay-efekt';

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'admin_post_erinay_efekt_kaydet', array( __CLASS__, 'kaydet' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Effects', 'puku-toolkit' ), __( 'Effects', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		Erinay_Yardim::ayar_dosyalari( home_url( '/' ), Erinay_Efekt::NONCE );
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		$k   = __DIR__ . '/assets/';
		wp_enqueue_style( 'erinay-efekt-admin', $url . 'efekt-admin.css', array( 'erinay-ayar-sayfasi' ), (string) filemtime( $k . 'efekt-admin.css' ) );
		wp_enqueue_script( 'erinay-efekt-admin', $url . 'efekt-admin.js', array(), (string) filemtime( $k . 'efekt-admin.js' ), true );
	}

	public static function kutucuk( $k ) {
		$a     = Erinay_Efekt::kayitli();
		$sira  = Erinay_Efekt::siradaki_sezon( $a );
		$k[]   = array(
			'etiket' => __( 'Effects', 'puku-toolkit' ),
			/* translators: %d: number of effects */
			'deger'  => sprintf( _n( '%d effect on', '%d effects on', Erinay_Efekt::acik_sayisi( $a ), 'puku-toolkit' ), Erinay_Efekt::acik_sayisi( $a ) ),
			'ikon'   => 'dashicons-star-filled',
			'ton'    => 'iyi',
			/* translators: %s: decoration name */
			'alt'    => $sira ? ( __( 'today', 'puku-toolkit' ) === $sira[1] ? sprintf( __( 'Today: %s', 'puku-toolkit' ), $sira[0] ) : sprintf( /* translators: 1: decoration name, 2: date */ __( 'Next: %1$s (%2$s)', 'puku-toolkit' ), $sira[0], $sira[1] ) ) : __( 'Seasonal decorations off', 'puku-toolkit' ),
			'link'   => admin_url( 'admin.php?page=' . self::SAYFA ),
		);
		return $k;
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_efekt' );
		update_option( Erinay_Efekt::SECENEK, Erinay_Efekt::temizle( Erinay_Yardim::girdi( 'post' ) ), true );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SAYFA . '&kaydedildi=1' ) );
		exit;
	}

	/* ---------- Parçalar ---------- */

	/** Açma/kapama anahtarlı efekt kartı. $ic: seçenekleri basan fonksiyon (isteğe bağlı). */
	private static function kart( $ad, $a, $baslik, $aciklama, $ic = null, $sezon = '' ) {
		?>
		<div class="ef-kart">
			<div class="ef-kart-bas">
				<label class="ef-anahtar">
					<input type="checkbox" class="ef-ac" name="<?php echo esc_attr( $ad ); ?>" value="1" <?php checked( $a[ $ad ], 1 ); ?>>
					<span class="ef-anahtar-gorsel" aria-hidden="true"></span>
					<span class="ef-kart-yazi"><strong><?php echo esc_html( $baslik ); ?></strong><span><?php echo wp_kses(
						$aciklama,
						array(
							'code'   => array(),
							'strong' => array(),
							'button' => array( 'type' => true, 'class' => true, 'data-kopyala' => true, 'title' => true ),
							'span'   => array( 'class' => true, 'aria-hidden' => true ),
						)
					); ?></span></span>
				</label>
				<?php if ( $sezon ) : ?>
					<button type="button" class="button button-small ef-dene" data-zorla="<?php echo esc_attr( $sezon ); ?>"><?php esc_html_e( 'Preview', 'puku-toolkit' ); ?></button>
				<?php endif; ?>
			</div>
			<?php if ( $ic ) : ?>
				<div class="ef-secenek"><?php call_user_func( $ic ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function radyolar( $ad, $deger, $liste ) {
		echo '<span class="ef-radyolar">';
		foreach ( $liste as $k => $v ) {
			echo '<label><input type="radio" name="' . esc_attr( $ad ) . '" value="' . esc_attr( $k ) . '"' . checked( $deger, $k, false ) . '> ' . esc_html( $v ) . '</label>';
		}
		echo '</span>';
	}

	private static function secim( $ad, $deger, $liste ) {
		echo '<select name="' . esc_attr( $ad ) . '">';
		foreach ( $liste as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $deger, $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select>';
	}

	/** sinif() düğmesinde izin verilen etiketler. */
	private static function sinif_izinli() {
		return array(
			'button' => array( 'type' => true, 'class' => true, 'data-kopyala' => true, 'title' => true ),
			'code'   => array(),
			'span'   => array( 'class' => true, 'aria-hidden' => true ),
		);
	}

	private static function sinif( $s ) {
		return '<button type="button" class="ef-sinif" data-kopyala="' . esc_attr( $s ) . '" title="' . esc_attr__( 'Copy', 'puku-toolkit' ) . '"><code>' . esc_html( $s ) . '</code><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></button>';
	}

	/** Bayram tarihlerinin yaklaşan ikisi, okunur biçimde. */
	private static function yaklasan_bayramlar() {
		$bugun = wp_date( 'Y-m-d' );
		$p     = array();
		$adlar = array(
			'Eid al-Fitr' => __( 'Eid al-Fitr', 'puku-toolkit' ),
			'Eid al-Adha' => __( 'Eid al-Adha', 'puku-toolkit' ),
		);
		foreach ( Erinay_Efekt::bayramlar() as $b ) {
			$bit = gmdate( 'Y-m-d', strtotime( $b[0] . ' +' . ( $b[1] - 1 ) . ' day' ) );
			if ( $bit >= $bugun ) {
				$p[] = ( isset( $adlar[ $b[2] ] ) ? $adlar[ $b[2] ] : $b[2] ) . ': ' . wp_date( 'j F Y', strtotime( $b[0] . ' 12:00' ) );
			}
			if ( count( $p ) >= 2 ) {
				break;
			}
		}
		return $p;
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a    = Erinay_Efekt::kayitli();
		$sira = Erinay_Efekt::siradaki_sezon( $a );
		?>
		<div class="wrap erinay-ge erinay-ef-ayar">
			<h1><?php esc_html_e( 'Effects', 'puku-toolkit' ); ?></h1>
			<?php if ( Erinay_Yardim::sorgu( 'kaydedildi' ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved. The cache was cleared; the change shows on the site right away.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
				<input type="hidden" name="action" value="erinay_efekt_kaydet">
				<input type="hidden" name="zorla" id="ef-zorla" value="">
				<?php wp_nonce_field( 'erinay_efekt' ); ?>

				<div class="erinay-ge-duzen">
					<div class="erinay-ge-ayarlar">

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-arrow-down-alt" aria-hidden="true"></span> <?php esc_html_e( 'Scrolling', 'puku-toolkit' ); ?></h2>
							<?php
							self::kart(
								'belirme',
								$a,
								__( 'Appear on scroll', 'puku-toolkit' ),
								__( 'Content fades in smoothly as it enters the screen.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p><span class="erinay-ge-etiket">' . esc_html__( 'How it appears', 'puku-toolkit' ) . '</span>';
									self::radyolar( 'belirme_tur', $a['belirme_tur'], Erinay_Efekt::belirme_turleri() );
									echo '</p><p><span class="erinay-ge-etiket">' . esc_html__( 'Which elements', 'puku-toolkit' ) . '</span>';
									self::radyolar( 'belirme_yer', $a['belirme_yer'], array( 'otomatik' => __( 'Automatic (posts, images, Elementor elements)', 'puku-toolkit' ), 'sinif' => __( 'Only those I give the class to', 'puku-toolkit' ) ) );
									/* translators: %s: CSS class button */
									echo '<span class="description">' . wp_kses( sprintf( esc_html__( 'Class: %s In Elementor: element → Advanced → CSS Classes. Elementor elements with their own animation are left alone.', 'puku-toolkit' ), self::sinif( 'erinay-belir' ) ), self::sinif_izinli() ) . '</span></p>';
								}
							);
							/* translators: %s: CSS class button */
							self::kart( 'sayac', $a, __( 'Counter', 'puku-toolkit' ), sprintf( esc_html__( 'The number counts up from zero when it comes into view. Give the heading with the number the %s class (e.g. "1,500+ customers").', 'puku-toolkit' ), self::sinif( 'erinay-sayac' ) ) );
							/* translators: %s: CSS class button */
							self::kart( 'paralaks', $a, __( 'Parallax', 'puku-toolkit' ), sprintf( esc_html__( 'The background image scrolls slower than the content. Give the section with the background image the %s class. Off on phones.', 'puku-toolkit' ), self::sinif( 'erinay-paralaks' ) ) );
							?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-move" aria-hidden="true"></span> <?php esc_html_e( 'Navigation', 'puku-toolkit' ); ?></h2>
							<?php
							self::kart(
								'yukari',
								$a,
								__( 'Back to top button', 'puku-toolkit' ),
								__( 'Appears in the corner when you scroll down; the ring around it shows how much of the page has been read.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p><span class="erinay-ge-etiket">' . esc_html__( 'Position', 'puku-toolkit' ) . '</span>';
									self::radyolar( 'yukari_konum', $a['yukari_konum'], array( 'sag' => __( 'Bottom right', 'puku-toolkit' ), 'sol' => __( 'Bottom left', 'puku-toolkit' ) ) );
									echo '<span class="description">' . esc_html__( 'If the WhatsApp button is in the same corner, it sits above it.', 'puku-toolkit' ) . '</span></p>';
								}
							);
							self::kart(
								'okuma',
								$a,
								__( 'Reading bar', 'puku-toolkit' ),
								__( 'A thin bar at the top of the page that fills as you read.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p>';
									self::radyolar( 'okuma_yer', $a['okuma_yer'], array( 'yazi' => __( 'Blog posts only', 'puku-toolkit' ), 'hepsi' => __( 'Every page', 'puku-toolkit' ) ) );
									echo '</p>';
								}
							);
							?>
							<div class="erinay-ge-satir ef-renk">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Button and bar color', 'puku-toolkit' ); ?></span>
								<?php Erinay_Yardim::renk_secici( $a['renk'] ); ?>
							</div>
							<?php
							self::kart(
								'gecis',
								$a,
								__( 'Page transition', 'puku-toolkit' ),
								__( 'Moving from one page to another, the screen changes smoothly without a cut. Works in Chrome, Edge and newer Safari; other browsers open pages normally.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p>';
									self::radyolar( 'gecis_tur', $a['gecis_tur'], array( 'soluk' => __( 'Fade in', 'puku-toolkit' ), 'kayma' => __( 'Slide', 'puku-toolkit' ) ) );
									echo '</p>';
								}
							);
							self::kart( 'yumusak', $a, __( 'Smooth scrolling', 'puku-toolkit' ), __( 'With in-page links such as "#contact", the page glides instead of jumping.', 'puku-toolkit' ) );
							self::kart(
								'sekme',
								$a,
								__( '"We miss you" tab title', 'puku-toolkit' ),
								__( 'When the visitor switches to another tab, the tab title changes; it comes back when they return.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p><input type="text" class="regular-text" name="sekme_metin" maxlength="60" value="' . esc_attr( $a['sekme_metin'] ) . '"></p>';
								}
							);
							?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span> <?php esc_html_e( 'Cursor', 'puku-toolkit' ); ?></h2>
							<p class="description ef-ust-not"><?php esc_html_e( 'Works only on computers with a mouse; off automatically on phones and tablets. In the preview a fake cursor moves around.', 'puku-toolkit' ); ?></p>
							<?php
							self::kart( 'halka', $a, __( 'Ring that follows the cursor', 'puku-toolkit' ), __( 'A ring that smoothly follows the cursor; it grows over links and buttons.', 'puku-toolkit' ) );
							self::kart( 'iz', $a, __( 'Sparkle trail', 'puku-toolkit' ), __( 'Small sparkles that fade behind the cursor as it moves.', 'puku-toolkit' ) );
							self::kart( 'dalga', $a, __( 'Ripple on click', 'puku-toolkit' ), __( 'A ring that spreads and fades where you click.', 'puku-toolkit' ) );
							/* translators: %s: CSS class button */
							self::kart( 'miknatis', $a, __( 'Magnetic buttons', 'puku-toolkit' ), sprintf( esc_html__( 'Buttons are pulled gently toward the cursor as it gets close. Works on all buttons; add it to other elements with the %s class.', 'puku-toolkit' ), self::sinif( 'erinay-miknatis' ) ) );
							?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-format-image" aria-hidden="true"></span> <?php esc_html_e( 'Buttons and images', 'puku-toolkit' ); ?></h2>
							<?php
							/* translators: %s: CSS class button */
							self::kart( 'parilti', $a, __( 'Button shine', 'puku-toolkit' ), sprintf( esc_html__( 'A bright light passes over the button on hover. A button with the %s class also shines by itself every few seconds.', 'puku-toolkit' ), self::sinif( 'erinay-parilti' ) ) );
							self::kart( 'gorsel', $a, __( 'Image zoom', 'puku-toolkit' ), __( 'Images in posts and pages zoom in slightly within their frame on hover.', 'puku-toolkit' ) );
							self::kart(
								'egilme',
								$a,
								__( '3D card tilt', 'puku-toolkit' ),
								/* translators: %s: CSS class button */
								sprintf( esc_html__( 'The card tilts in 3D with the mouse. Give the card the %s class.', 'puku-toolkit' ), self::sinif( 'erinay-egil' ) ),
								function () use ( $a ) {
									if ( class_exists( 'WooCommerce' ) ) {
										echo '<p><label><input type="checkbox" name="egilme_woo" value="1" ' . checked( $a['egilme_woo'], 1, false ) . '> ' . esc_html__( 'WooCommerce product cards tilt too', 'puku-toolkit' ) . '</label></p>';
									} else {
										echo '<input type="hidden" name="egilme_woo" value="' . (int) $a['egilme_woo'] . '">';
									}
								}
							);
							?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-editor-textcolor" aria-hidden="true"></span> <?php esc_html_e( 'Background and text', 'puku-toolkit' ); ?></h2>
							<?php
							self::kart(
								'parcacik',
								$a,
								__( 'Moving particles', 'puku-toolkit' ),
								/* translators: %s: CSS class button */
								sprintf( esc_html__( 'Slowly floating dots joined by lines. They also connect to the cursor when it gets close. Give the section the %s class.', 'puku-toolkit' ), self::sinif( 'erinay-parcacik' ) ),
								function () use ( $a ) {
									echo '<p><span class="erinay-ge-etiket">' . esc_html__( 'Color', 'puku-toolkit' ) . '</span>';
									self::radyolar( 'parcacik_renk', $a['parcacik_renk'], Erinay_Efekt::parcacik_renkleri() );
									echo '</p>';
								}
							);
							/* translators: %s: CSS class button */
							self::kart( 'daktilo', $a, __( 'Typewriter text', 'puku-toolkit' ), sprintf( esc_html__( 'The heading is typed letter by letter. Give the heading the %s class.', 'puku-toolkit' ), self::sinif( 'erinay-daktilo' ) ) . ' ' . __( 'If you separate the text with a vertical bar, it types and deletes them in turn: <code>Web design|SEO|E-commerce</code>', 'puku-toolkit' ) );
							?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-buddicons-groups" aria-hidden="true"></span> <?php esc_html_e( 'Celebration', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Celebration type', 'puku-toolkit' ); ?></span>
								<span class="ef-radyolar ef-kutlama-tur">
									<?php foreach ( Erinay_Efekt::kutlama_turleri() as $k => $ad ) : ?>
										<label><input type="radio" name="kutlama_tur" value="<?php echo esc_attr( $k ); ?>" <?php checked( $a['kutlama_tur'], $k ); ?>> <?php echo esc_html( $ad ); ?></label>
										<button type="button" class="button button-small ef-dene" data-zorla="<?php echo esc_attr( $k ); ?>"><?php esc_html_e( 'Preview', 'puku-toolkit' ); ?></button>
									<?php endforeach; ?>
								</span>
							</div>
							<?php
							if ( class_exists( 'WooCommerce' ) ) {
								self::kart( 'kutlama_siparis', $a, __( 'When an order is completed', 'puku-toolkit' ), __( 'One celebration runs when the thank-you page opens.', 'puku-toolkit' ) );
							} else {
								echo '<input type="hidden" name="kutlama_siparis" value="' . (int) $a['kutlama_siparis'] . '">';
							}
							self::kart( 'kutlama_form', $a, __( 'When a form is sent', 'puku-toolkit' ), __( 'When a contact form is sent successfully. Works with Puku Contact Form, Contact Form 7, Elementor, WPForms, Fluent Forms and Gravity Forms.', 'puku-toolkit' ) );
							/* translators: 1, 2: CSS class buttons */
							self::kart( 'kutlama_sinif', $a, __( 'When a button is pressed', 'puku-toolkit' ), sprintf( esc_html__( 'Give the button the %1$s or %2$s class; it bursts from where it is pressed. On buttons that go to another page it is not visible because the page changes.', 'puku-toolkit' ), self::sinif( 'erinay-konfeti' ), self::sinif( 'erinay-havai-fisek' ) ) );
							?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> <?php esc_html_e( 'Seasonal', 'puku-toolkit' ); ?></h2>
							<p class="ef-bugun">
								<?php if ( $sira ) : ?>
									<?php
									/* translators: %s: decoration name */
									echo __( 'today', 'puku-toolkit' ) === $sira[1] ? sprintf( esc_html__( 'On the site today: %s', 'puku-toolkit' ), '<strong>' . esc_html( $sira[0] ) . '</strong>' ) : sprintf( /* translators: 1: decoration name, 2: date */ esc_html__( 'Next: %1$s, %2$s', 'puku-toolkit' ), '<strong>' . esc_html( $sira[0] ) . '</strong>', esc_html( $sira[1] ) );
									?>
								<?php else : ?>
									<?php esc_html_e( 'No seasonal decoration is on.', 'puku-toolkit' ); ?>
								<?php endif; ?>
								<span class="description"><?php esc_html_e( 'Turns on by itself when the date comes and off when it ends. Use "Preview" to see it without waiting.', 'puku-toolkit' ); ?></span>
							</p>
							<?php
							self::kart(
								'kar',
								$a,
								__( 'Snowfall', 'puku-toolkit' ),
								__( 'Light snow falls on the screen during the New Year period.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p><span class="erinay-ge-etiket">' . esc_html__( 'New Year period', 'puku-toolkit' ) . '</span>';
									self::secim( 'yilbasi', $a['yilbasi'], Erinay_Efekt::yilbasi_donemleri() );
									echo ' <span class="erinay-ge-etiket ef-satir-ici">' . esc_html__( 'Density', 'puku-toolkit' ) . '</span>';
									self::secim( 'yogunluk', $a['yogunluk'], Erinay_Efekt::yogunluklar() );
									echo '<span class="description">' . esc_html__( 'Density also applies to hearts, flowers and leaves; it is halved on phones.', 'puku-toolkit' ) . '</span></p>';
								},
								'kar'
							);
							self::kart( 'isik', $a, __( 'String lights', 'puku-toolkit' ), __( 'Colorful blinking bulbs at the top of the page during the New Year period.', 'puku-toolkit' ), null, 'isik' );
							self::kart( 'bayrak', $a, __( 'Flag strip', 'puku-toolkit' ), __( 'Turkish flags at the top of the page on Turkey\'s national days (April 23, May 19, August 30 and October 29).', 'puku-toolkit' ), null, 'bayrak' );
							$bay = self::yaklasan_bayramlar();
							/* translators: %s: upcoming holiday dates */
							self::kart( 'bayram', $a, __( 'Eid decoration', 'puku-toolkit' ), __( 'Crescents and stars hanging from the top during Eid al-Fitr and Eid al-Adha (dates follow the Turkish calendar).', 'puku-toolkit' ) . ( $bay ? ' ' . esc_html( sprintf( __( 'Upcoming: %s.', 'puku-toolkit' ), implode( '; ', $bay ) ) ) : '' ), null, 'bayram' );
							self::kart( 'kalp', $a, __( 'Valentine\'s Day hearts', 'puku-toolkit' ), __( 'Floating hearts on Valentine\'s Day (February 14).', 'puku-toolkit' ), null, 'kalp' );
							self::kart( 'cicek', $a, __( 'Mother\'s Day flowers', 'puku-toolkit' ), __( 'Drifting flower petals on the second Sunday of May.', 'puku-toolkit' ), null, 'cicek' );
							self::kart(
								'yaprak',
								$a,
								__( 'Falling leaves', 'puku-toolkit' ),
								__( 'Leaves spinning down in autumn.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p>';
									self::secim( 'sonbahar', $a['sonbahar'], Erinay_Efekt::sonbahar_donemleri() );
									echo '</p>';
								},
								'yaprak'
							);
							self::kart(
								'saygi',
								$a,
								__( 'November 10 respect mode', 'puku-toolkit' ),
								__( 'On November 10 (Atatürk Memorial Day in Turkey) all seasonal decorations, cursor effects, particles and celebrations turn off automatically.', 'puku-toolkit' ),
								function () use ( $a ) {
									echo '<p class="ef-alt-kart"><label><input type="checkbox" name="kurdele" value="1" ' . checked( $a['kurdele'], 1, false ) . '> ' . esc_html__( 'Show a black ribbon in the corner of the page that day', 'puku-toolkit' ) . '</label> <button type="button" class="button button-small ef-dene" data-zorla="kurdele" data-ad="' . esc_attr__( 'Black ribbon', 'puku-toolkit' ) . '">' . esc_html__( 'Preview', 'puku-toolkit' ) . '</button></p>';
								}
							);
							?>
						</section>

						<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
					</div>

					<div class="ef-sag">
						<?php Erinay_Yardim::onizleme_sutunu( __( 'The preview is your home page and scrolls up and down by itself so you can see the scroll effects. If "reduce motion" is on in the visitor\'s device, the effects do not play.', 'puku-toolkit' ) ); ?>
						<div class="ef-zorla-bilgi" id="ef-zorla-bilgi" hidden>
							<span><?php esc_html_e( 'In the preview:', 'puku-toolkit' ); ?> <strong></strong></span>
							<button type="button" class="button-link" id="ef-zorla-kapat"><?php esc_html_e( 'Back to how it looks today', 'puku-toolkit' ); ?></button>
						</div>
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}
