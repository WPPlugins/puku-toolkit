<?php
/**
 * Module Name: WhatsApp and Call Button
 * Description: Adds a WhatsApp and call button to the corner of your site. 3 designs, a ready message, opening hours, a team list and click counts.
 * Version: 0.1.0
 * Icon: dashicons-whatsapp
 * Category: gorunum
 * Replaces: Joinchat Pro, Click to Chat
 * Conflicts: creame-whatsapp-me/joinchat.php, click-to-chat-for-whatsapp/click-to-chat.php, wp-whatsapp-chat/wp-whatsapp-chat.php, wp-whatsapp/whatsapp.php, whatsapp-chat-wp/whatsapp-chat-wp.php
 * Settings: erinay-iletisim
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Iletisim {

	const SECENEK = 'erinay_iletisim';
	const SAYAC   = 'erinay_iletisim_sayac';
	const NONCE   = 'erinay_iletisim_onizleme';
	const SURUM   = '0.1.0';
	const KISI    = 5;

	/** Önizlemede kullanılan ayarlar (kaydedilmemiş). */
	private static $onizleme = null;

	public static function gun_adlari() {
		return array( __( 'Monday', 'puku-toolkit' ), __( 'Tuesday', 'puku-toolkit' ), __( 'Wednesday', 'puku-toolkit' ), __( 'Thursday', 'puku-toolkit' ), __( 'Friday', 'puku-toolkit' ), __( 'Saturday', 'puku-toolkit' ), __( 'Sunday', 'puku-toolkit' ) );
	}

	public static function sablonlar() {
		return array(
			'kart' => array( 'ad' => __( 'Chat card', 'puku-toolkit' ), 'aciklama' => __( 'A round button; clicking it opens a card with a welcome message.', 'puku-toolkit' ) ),
			'hap'  => array( 'ad' => __( 'Pill button and bottom bar', 'puku-toolkit' ), 'aciklama' => __( 'A labeled button on desktop, a "Call / Write" bar at the bottom on phones.', 'puku-toolkit' ) ),
			'ekip' => array( 'ad' => __( 'Team list', 'puku-toolkit' ), 'aciklama' => __( 'Several numbers: a list of departments or people.', 'puku-toolkit' ) ),
		);
	}

	public static function varsayilan() {
		$gunler = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$gunler[] = array( 'acik' => $i < 6 ? 1 : 0, 'bas' => '09:00', 'bit' => '18:00' );
		}
		return array(
			'sablon'     => 'hap',
			'konum'      => 'sag',
			'whatsapp'   => '',
			'telefon'    => '',
			'wa_cihaz'   => 'hepsi',
			'ara_cihaz'  => 'telefon',
			'renk'       => '#111111',
			'baslik'     => '',
			'alt_baslik' => __( 'We usually reply within a few minutes', 'puku-toolkit' ),
			'selam'      => __( 'Hello, how can we help you?', 'puku-toolkit' ),
			'dugme'      => __( 'Message us', 'puku-toolkit' ),
			'mesaj'      => __( 'Hello, I am writing from the {sayfa} page.', 'puku-toolkit' ),
			'urun_mesaj' => __( 'Hello, I would like information about this product: {urun} {url}', 'puku-toolkit' ),
			'kisiler'    => array(),
			'saat_aktif' => 0,
			'gunler'     => $gunler,
			'mesai_disi' => 'not',
			'kapali_not' => __( 'We are outside business hours right now. Leave a message and we will get back to you as soon as we can.', 'puku-toolkit' ),
			'gecikme'    => 0,
			'dikkat'     => 1,
			'gizli'      => array(),
			'gizle_woo'  => 1,
		);
	}

	public static function kayitli() {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		return $a;
	}

	/** Etkin ayarlar: önizlemedeyse kaydedilmemiş değerler. */
	public static function ayar() {
		return null !== self::$onizleme ? self::$onizleme : self::kayitli();
	}

	/** Türkiye numaralarını uluslararası biçime çevirir: 0555... → 90555... */
	public static function numara( $s ) {
		$r = preg_replace( '/\D/', '', (string) $s );
		if ( 0 === strpos( $r, '00' ) ) {
			$r = substr( $r, 2 );
		}
		if ( 11 === strlen( $r ) && '0' === $r[0] ) {
			$r = '90' . substr( $r, 1 );
		} elseif ( 10 === strlen( $r ) && '5' === $r[0] ) {
			$r = '90' . $r;
		}
		return ( strlen( $r ) >= 8 && strlen( $r ) <= 15 ) ? $r : '';
	}

	private static function saat( $s, $vars ) {
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $s ) ? $s : $vars;
	}

	/** Formdan gelen değerleri temizler (kaydetme ve önizleme ortak). */
	public static function temizle( $p ) {
		$v = self::varsayilan();
		$a = $v;

		$a['sablon']    = isset( $p['sablon'] ) && array_key_exists( (string) $p['sablon'], self::sablonlar() ) ? $p['sablon'] : $v['sablon'];
		$a['konum']     = isset( $p['konum'] ) && 'sol' === $p['konum'] ? 'sol' : 'sag';
		$a['whatsapp']  = isset( $p['whatsapp'] ) ? self::numara( $p['whatsapp'] ) : '';
		$a['telefon']   = isset( $p['telefon'] ) ? substr( preg_replace( '/[^\d+\s()\-]/', '', (string) $p['telefon'] ), 0, 25 ) : '';
		$cihazlar       = array( 'hepsi', 'telefon', 'masaustu', 'kapali' );
		$a['wa_cihaz']  = isset( $p['wa_cihaz'] ) && in_array( $p['wa_cihaz'], $cihazlar, true ) ? $p['wa_cihaz'] : $v['wa_cihaz'];
		$a['ara_cihaz'] = isset( $p['ara_cihaz'] ) && in_array( $p['ara_cihaz'], $cihazlar, true ) ? $p['ara_cihaz'] : $v['ara_cihaz'];
		$a['renk']      = isset( $p['renk'] ) && sanitize_hex_color( $p['renk'] ) ? sanitize_hex_color( $p['renk'] ) : $v['renk'];

		foreach ( array( 'baslik' => 60, 'alt_baslik' => 90, 'dugme' => 30, 'kapali_not' => 160 ) as $k => $uz ) {
			$a[ $k ] = isset( $p[ $k ] ) ? mb_substr( sanitize_text_field( $p[ $k ] ), 0, $uz ) : '';
		}
		foreach ( array( 'selam' => 300, 'mesaj' => 300, 'urun_mesaj' => 300 ) as $k => $uz ) {
			$a[ $k ] = isset( $p[ $k ] ) ? mb_substr( sanitize_textarea_field( $p[ $k ] ), 0, $uz ) : '';
		}

		$a['kisiler'] = array();
		if ( isset( $p['kisiler'] ) && is_array( $p['kisiler'] ) ) {
			foreach ( array_slice( $p['kisiler'], 0, self::KISI ) as $k ) {
				$no = isset( $k['numara'] ) ? self::numara( $k['numara'] ) : '';
				$ad = isset( $k['ad'] ) ? mb_substr( sanitize_text_field( $k['ad'] ), 0, 40 ) : '';
				if ( $no && $ad ) {
					$a['kisiler'][] = array(
						'ad'     => $ad,
						'gorev'  => isset( $k['gorev'] ) ? mb_substr( sanitize_text_field( $k['gorev'] ), 0, 40 ) : '',
						'numara' => $no,
					);
				}
			}
		}

		$a['saat_aktif'] = empty( $p['saat_aktif'] ) ? 0 : 1;
		$a['gunler']     = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$g             = isset( $p['gunler'][ $i ] ) && is_array( $p['gunler'][ $i ] ) ? $p['gunler'][ $i ] : array();
			$a['gunler'][] = array(
				'acik' => empty( $g['acik'] ) ? 0 : 1,
				'bas'  => self::saat( isset( $g['bas'] ) ? $g['bas'] : '', $v['gunler'][ $i ]['bas'] ),
				'bit'  => self::saat( isset( $g['bit'] ) ? $g['bit'] : '', $v['gunler'][ $i ]['bit'] ),
			);
		}
		$a['mesai_disi'] = isset( $p['mesai_disi'] ) && 'gizle' === $p['mesai_disi'] ? 'gizle' : 'not';
		$a['gecikme']    = isset( $p['gecikme'] ) ? min( 30, max( 0, (int) $p['gecikme'] ) ) : 0;
		$a['dikkat']     = empty( $p['dikkat'] ) ? 0 : 1;
		$a['gizli']      = isset( $p['gizli'] ) && is_array( $p['gizli'] ) ? array_values( array_filter( array_map( 'absint', $p['gizli'] ) ) ) : array();
		$a['gizle_woo']  = empty( $p['gizle_woo'] ) ? 0 : 1;
		return $a;
	}

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi. */
	public static function alan_adlari( $l ) {
		$sablon = array();
		foreach ( self::sablonlar() as $k => $s ) {
			$sablon[ $k ] = $s['ad'];
		}
		$cihaz              = array( 'hepsi' => __( 'On every device', 'puku-toolkit' ), 'telefon' => __( 'Phones only', 'puku-toolkit' ), 'masaustu' => __( 'Computers only', 'puku-toolkit' ), 'kapali' => __( 'Hidden', 'puku-toolkit' ) );
		$l[ self::SECENEK ] = array(
			'sablon'     => array( __( 'Design', 'puku-toolkit' ), $sablon ),
			'konum'      => array( __( 'Position', 'puku-toolkit' ), array( 'sag' => __( 'Bottom right', 'puku-toolkit' ), 'sol' => __( 'Bottom left', 'puku-toolkit' ) ) ),
			'whatsapp'   => __( 'WhatsApp number', 'puku-toolkit' ),
			'telefon'    => __( 'Call number', 'puku-toolkit' ),
			'wa_cihaz'   => array( __( 'WhatsApp button', 'puku-toolkit' ), $cihaz ),
			'ara_cihaz'  => array( __( 'Call button', 'puku-toolkit' ), $cihaz ),
			'renk'       => __( 'Color', 'puku-toolkit' ),
			'baslik'     => __( 'Card title', 'puku-toolkit' ),
			'alt_baslik' => __( 'Card subtitle', 'puku-toolkit' ),
			'selam'      => __( 'Welcome message', 'puku-toolkit' ),
			'dugme'      => __( 'Button text', 'puku-toolkit' ),
			'mesaj'      => __( 'Ready message', 'puku-toolkit' ),
			'urun_mesaj' => __( 'Product page message', 'puku-toolkit' ),
			'kisiler'    => array(
				__( 'Team list', 'puku-toolkit' ),
				function ( $v ) {
					$p = array();
					foreach ( (array) $v as $k ) {
						$p[] = $k['ad'] . ( ! empty( $k['gorev'] ) ? ' (' . $k['gorev'] . ')' : '' ) . ': ' . $k['numara'];
					}
					return $p ? implode( ', ', $p ) : __( '(empty)', 'puku-toolkit' );
				},
			),
			'saat_aktif' => array( __( 'Opening hours', 'puku-toolkit' ), 'acik' ),
			'gunler'     => array(
				__( 'Working days', 'puku-toolkit' ),
				function ( $v ) {
					$adlar = Erinay_Iletisim::gun_adlari();
					$p     = array();
					foreach ( (array) $v as $i => $g ) {
						$p[] = ( isset( $adlar[ $i ] ) ? $adlar[ $i ] : $i ) . ' ' . ( empty( $g['acik'] ) ? __( 'closed', 'puku-toolkit' ) : $g['bas'] . '–' . $g['bit'] );
					}
					return implode( ', ', $p );
				},
			),
			'mesai_disi' => array( __( 'Outside business hours', 'puku-toolkit' ), array( 'not' => __( 'Fade and show a note', 'puku-toolkit' ), 'gizle' => __( 'Hide', 'puku-toolkit' ) ) ),
			'kapali_not' => __( 'Outside-hours note', 'puku-toolkit' ),
			'gecikme'    => array( __( 'Appearance delay', 'puku-toolkit' ), 'saniye' ),
			'dikkat'     => array( __( 'Shake on first appearance', 'puku-toolkit' ), 'acik' ),
			'gizli'      => array( __( 'Pages where it is hidden', 'puku-toolkit' ), array( 'Erinay_Islem', 'icerik_adlari' ) ),
			'gizle_woo'  => array( __( 'Hide on cart and checkout', 'puku-toolkit' ), 'acik' ),
		);
		return $l;
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		Erinay_Iletisim_Sayfa::baslat();
		add_action( 'init', array( __CLASS__, 'onizleme_hazirla' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'wp_footer', array( __CLASS__, 'cikti' ), 50 );
		add_action( 'wp_ajax_erinay_iletisim_tik', array( __CLASS__, 'tiklama' ) );
		add_action( 'wp_ajax_nopriv_erinay_iletisim_tik', array( __CLASS__, 'tiklama' ) );
	}

	public static function onizleme_hazirla() {
		if ( ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) ) ) {
			self::$onizleme = self::temizle( Erinay_Yardim::girdi( 'get' ) );
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/** Bu sayfada buton görünecek mi? */
	private static function gosterilsin_mi() {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() ) {
			return false;
		}
		if ( null !== self::$onizleme ) {
			return true;
		}
		$a = self::kayitli();
		if ( ! $a['whatsapp'] && ! $a['telefon'] && ! $a['kisiler'] ) {
			return false;
		}
		if ( $a['gizli'] && is_singular() && in_array( get_queried_object_id(), $a['gizli'], true ) ) {
			return false;
		}
		if ( $a['gizle_woo'] && function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) {
			return false;
		}
		return (bool) apply_filters( 'erinay_iletisim_goster', true );
	}

	public static function dosyalar() {
		if ( ! self::gosterilsin_mi() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		// Sürüm dosyanın değişme zamanından: güncellemeden sonra tarayıcı eski dosyayı kullanmasın.
		$k = __DIR__ . '/assets/';
		wp_enqueue_style( 'erinay-iletisim', $url . 'iletisim.css', array(), self::SURUM . '.' . (int) filemtime( $k . 'iletisim.css' ) );
		wp_enqueue_script( 'erinay-iletisim', $url . 'iletisim.js', array(), self::SURUM . '.' . (int) filemtime( $k . 'iletisim.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/* ---------- İkonlar ---------- */

	public static function ikon( $ad ) {
		if ( 'wa' === $ad ) {
			return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.2A9 9 0 1 0 12 3z"/><path fill="currentColor" d="M9 7.9c.2-.5.5-.5.8-.5h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2.1.4 0 .5l-.4.6c-.1.1-.2.3 0 .5.3.6.8 1.2 1.3 1.6.6.5 1.1.8 1.5.9.2.1.3.1.4-.1l.6-.7c.1-.2.3-.2.5-.1l1.5.7c.2.1.3.2.3.3 0 .4-.1.8-.4 1.2-.4.4-1.1.7-1.8.7-1-.1-2.4-.6-3.7-1.8-1.2-1.2-2-2.5-2.3-3.5-.2-.8 0-1.3.5-2.3z"/></svg>';
		}
		if ( 'tel' === $ad ) {
			return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>';
		}
		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>';
	}

	private static function bas_harfler( $ad ) {
		$parca = preg_split( '/\s+/u', trim( $ad ) );
		$h     = mb_substr( $parca[0], 0, 1 );
		if ( count( $parca ) > 1 ) {
			$h .= mb_substr( end( $parca ), 0, 1 );
		}
		return mb_strtoupper( $h );
	}

	/* ---------- Site çıktısı ---------- */

	public static function cikti() {
		if ( ! self::gosterilsin_mi() ) {
			return;
		}
		$a        = self::ayar();
		$onizleme = null !== self::$onizleme;
		$wa       = $a['whatsapp'] ? $a['whatsapp'] : ( $onizleme ? '905550000000' : '' );
		$tel      = self::numara( $a['telefon'] );
		if ( ! $tel && $onizleme && 'kapali' !== $a['ara_cihaz'] ) {
			$tel = '902240000000';
		}
		$site   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$baslik = '' !== $a['baslik'] ? $a['baslik'] : $site;
		$kisiler = $a['kisiler'];
		if ( 'ekip' === $a['sablon'] && ! $kisiler ) {
			if ( $onizleme ) {
				// Önizlemede kişi eklenmemişse örnek liste gösterilir.
				$kisiler = array(
					array( 'ad' => __( 'Sales', 'puku-toolkit' ), 'gorev' => __( 'Quotes and orders', 'puku-toolkit' ), 'numara' => $wa ),
					array( 'ad' => __( 'Support', 'puku-toolkit' ), 'gorev' => __( 'Technical help', 'puku-toolkit' ), 'numara' => $wa ),
				);
			} elseif ( $wa ) {
				$kisiler = array( array( 'ad' => $baslik, 'gorev' => 'WhatsApp', 'numara' => $wa ) );
			}
		}
		$wa_var  = 'kapali' !== $a['wa_cihaz'] && ( $wa || ( 'ekip' === $a['sablon'] && $kisiler ) );
		$ara_var = 'kapali' !== $a['ara_cihaz'] && $tel;
		if ( ! $wa_var && ! $ara_var ) {
			return;
		}

		$mesaj = $a['mesaj'];
		if ( function_exists( 'is_product' ) && is_product() && '' !== $a['urun_mesaj'] ) {
			$mesaj = str_replace( '{urun}', wp_strip_all_tags( get_the_title() ), $a['urun_mesaj'] );
		}
		$veri = array(
			'mesaj'    => $mesaj,
			'site'     => $site,
			'saat'     => (int) $a['saat_aktif'],
			'gunler'   => $a['gunler'],
			'disi'     => $a['mesai_disi'],
			'ofset'    => (int) wp_timezone()->getOffset( new DateTime( 'now' ) ),
			'gecikme'  => $onizleme ? 0 : (int) $a['gecikme'],
			'ajax'     => $onizleme ? '' : admin_url( 'admin-ajax.php' ),
			'onizleme' => $onizleme ? 1 : 0,
		);

		$sinif = array( 'eri', 'eri-s-' . $a['sablon'], 'eri-' . $a['konum'], 'eri-wa-' . $a['wa_cihaz'], 'eri-ara-' . $a['ara_cihaz'] );
		if ( $a['dikkat'] ) {
			$sinif[] = 'eri-dikkat';
		}
		$renk_yazi = class_exists( 'Erinay_Arkaplanlar' ) ? Erinay_Arkaplanlar::yazi_rengi( $a['renk'] ) : '#ffffff';
		$wa_url    = 'https://wa.me/' . $wa;
		$tel_url   = 'tel:+' . $tel;
		$durum     = '<span class="eri-durum" data-eri-durum><i></i><span data-acik="' . esc_attr__( 'Online', 'puku-toolkit' ) . '" data-kapali="' . esc_attr( $a['kapali_not'] ) . '">' . esc_html__( 'Online', 'puku-toolkit' ) . '</span></span>';
		?>
		<div id="erinay-iletisim" class="<?php echo esc_attr( implode( ' ', $sinif ) ); ?>" style="<?php echo esc_attr( '--eri-renk:' . $a['renk'] . ';--eri-renk-yazi:' . $renk_yazi ); ?>" data-eri="<?php echo esc_attr( wp_json_encode( $veri ) ); ?>">

			<?php if ( 'kart' === $a['sablon'] || 'ekip' === $a['sablon'] ) : ?>
				<?php if ( $wa_var ) : ?>
					<div class="eri-panel" id="eri-panel" role="dialog" aria-label="<?php echo esc_attr( $baslik ); ?>" hidden>
						<div class="eri-panel-bas">
							<span class="eri-avatar"><?php echo esc_html( self::bas_harfler( $baslik ) ); ?></span>
							<span class="eri-panel-baslik"><strong><?php echo esc_html( $baslik ); ?></strong><?php echo wp_kses( $durum, array( 'span' => array( 'class' => true, 'data-eri-durum' => true, 'data-acik' => true, 'data-kapali' => true ), 'i' => array() ) ); ?></span>
							<button type="button" class="eri-kapat" aria-label="<?php esc_attr_e( 'Close', 'puku-toolkit' ); ?>"><?php echo wp_kses( self::ikon( 'x' ), Erinay_Yardim::svg_izinli() ); ?></button>
						</div>
						<?php if ( 'kart' === $a['sablon'] ) : ?>
							<div class="eri-panel-govde">
								<div class="eri-balon"><?php echo nl2br( esc_html( $a['selam'] ) ); ?><small><?php echo esc_html( $a['alt_baslik'] ); ?></small></div>
								<a class="eri-basla" href="<?php echo esc_url( $wa_url ); ?>" data-eri-tur="wa" data-eri-no="<?php echo esc_attr( $wa ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::ikon( 'wa' ), Erinay_Yardim::svg_izinli() ); ?><span><?php esc_html_e( 'Start the chat', 'puku-toolkit' ); ?></span></a>
							</div>
						<?php else : ?>
							<?php if ( '' !== $a['alt_baslik'] ) : ?><p class="eri-ekip-not"><?php echo esc_html( $a['alt_baslik'] ); ?></p><?php endif; ?>
							<ul class="eri-ekip">
								<?php foreach ( $kisiler as $k ) : ?>
									<li><a href="<?php echo esc_url( 'https://wa.me/' . $k['numara'] ); ?>" data-eri-tur="wa" data-eri-no="<?php echo esc_attr( $k['numara'] ); ?>" target="_blank" rel="noopener">
										<span class="eri-avatar"><?php echo esc_html( self::bas_harfler( $k['ad'] ) ); ?></span>
										<span class="eri-kisi"><strong><?php echo esc_html( $k['ad'] ); ?></strong><?php echo '' !== $k['gorev'] ? '<small>' . esc_html( $k['gorev'] ) . '</small>' : ''; ?></span>
										<span class="eri-kisi-wa"><?php echo wp_kses( self::ikon( 'wa' ), Erinay_Yardim::svg_izinli() ); ?></span>
									</a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<div class="eri-dugmeler">
					<?php if ( $ara_var ) : ?>
						<a class="eri-yuvarlak eri-ara" href="<?php echo esc_url( $tel_url ); ?>" data-eri-tur="ara" aria-label="<?php /* translators: %s: phone number */ echo esc_attr( sprintf( __( 'Call us: %s', 'puku-toolkit' ), $a['telefon'] ) ); ?>"><?php echo wp_kses( self::ikon( 'tel' ), Erinay_Yardim::svg_izinli() ); ?></a>
					<?php endif; ?>
					<?php if ( $wa_var ) : ?>
						<button type="button" class="eri-yuvarlak eri-wa eri-ac" aria-expanded="false" aria-controls="eri-panel" aria-label="<?php esc_attr_e( 'Message us on WhatsApp', 'puku-toolkit' ); ?>"><?php echo wp_kses( self::ikon( 'wa' ), Erinay_Yardim::svg_izinli() ); ?></button>
					<?php endif; ?>
				</div>

			<?php else : ?>
				<div class="eri-dugmeler eri-masaustu">
					<?php if ( $ara_var ) : ?>
						<a class="eri-yuvarlak eri-ara" href="<?php echo esc_url( $tel_url ); ?>" data-eri-tur="ara" aria-label="<?php /* translators: %s: phone number */ echo esc_attr( sprintf( __( 'Call us: %s', 'puku-toolkit' ), $a['telefon'] ) ); ?>"><?php echo wp_kses( self::ikon( 'tel' ), Erinay_Yardim::svg_izinli() ); ?></a>
					<?php endif; ?>
					<?php if ( $wa_var ) : ?>
						<a class="eri-hap eri-wa" href="<?php echo esc_url( $wa_url ); ?>" data-eri-tur="wa" data-eri-no="<?php echo esc_attr( $wa ); ?>" target="_blank" rel="noopener"><span class="eri-hap-ikon"><?php echo wp_kses( self::ikon( 'wa' ), Erinay_Yardim::svg_izinli() ); ?></span><span><?php echo esc_html( '' !== $a['dugme'] ? $a['dugme'] : __( 'Message us', 'puku-toolkit' ) ); ?></span></a>
					<?php endif; ?>
				</div>
				<nav class="eri-cubuk" aria-label="<?php esc_attr_e( 'Quick contact', 'puku-toolkit' ); ?>">
					<?php if ( $ara_var ) : ?>
						<a class="eri-ara" href="<?php echo esc_url( $tel_url ); ?>" data-eri-tur="ara"><?php echo wp_kses( self::ikon( 'tel' ), Erinay_Yardim::svg_izinli() ); ?><span><?php esc_html_e( 'Call', 'puku-toolkit' ); ?></span></a>
					<?php endif; ?>
					<?php if ( $wa_var ) : ?>
						<a class="eri-wa" href="<?php echo esc_url( $wa_url ); ?>" data-eri-tur="wa" data-eri-no="<?php echo esc_attr( $wa ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::ikon( 'wa' ), Erinay_Yardim::svg_izinli() ); ?><span>WhatsApp</span></a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- Tıklama sayacı ---------- */

	public static function tiklama() {
		// Herkese açık tıklama sayacı (giriş yapmamış ziyaretçi). Sayfa önbelleğe alındığı için nonce kullanılamaz (eskir);
		// yalnız 'ara' ya da 'wa' sayılır, aynı IP 30 saniyede bir sayılır ve hiçbir veri geri verilmez.
		$tur = isset( $_POST['tur'] ) && 'ara' === $_POST['tur'] ? 'ara' : 'wa'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- yukarıdaki açıklama
		// Aynı kişinin art arda tıklamaları 30 saniyede bir sayılır.
		$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$anahtar = 'erinay_eri_' . md5( $ip . $tur );
		if ( get_transient( $anahtar ) ) {
			wp_send_json_success( array( 'sayildi' => false ) );
		}
		set_transient( $anahtar, 1, 30 );

		$s   = (array) get_option( self::SAYAC, array() );
		$gun = wp_date( 'Y-m-d' );
		if ( ! isset( $s[ $gun ] ) ) {
			$s[ $gun ] = array( 'wa' => 0, 'ara' => 0 );
		}
		$s[ $gun ][ $tur ]++;
		ksort( $s );
		$s = array_slice( $s, -120, null, true ); // son 120 gün
		update_option( self::SAYAC, $s, false );
		wp_send_json_success( array( 'sayildi' => true ) );
	}

	/** @return array{wa:int,ara:int} */
	public static function toplam( $gun_sayisi ) {
		$s     = (array) get_option( self::SAYAC, array() );
		$sinir = wp_date( 'Y-m-d', time() - ( $gun_sayisi - 1 ) * DAY_IN_SECONDS );
		$t     = array( 'wa' => 0, 'ara' => 0 );
		foreach ( $s as $gun => $d ) {
			if ( $gun >= $sinir ) {
				$t['wa']  += (int) $d['wa'];
				$t['ara'] += (int) $d['ara'];
			}
		}
		return $t;
	}
}

Erinay_Iletisim::baslat();
