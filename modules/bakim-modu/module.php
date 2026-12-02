<?php
/**
 * Module Name: Maintenance Mode
 * Description: Shows visitors a single "under maintenance" or "coming soon" page. 3 templates, countdown and a secret preview link.
 * Version: 0.1.0
 * Icon: dashicons-hammer
 * Category: gorunum
 * Replaces: SeedProd Pro
 * Conflicts: coming-soon/coming-soon.php, seedprod-coming-soon-pro-5/seedprod-coming-soon-pro-5.php, wp-maintenance-mode/wp-maintenance-mode.php, maintenance/maintenance.php, under-construction-page/under-construction.php, cmp-coming-soon-maintenance/niteo-cmp.php
 * Settings: erinay-bakim-modu
 *
 * Modül açık olsa bile bakım ekranı yalnızca ayar sayfasındaki "Bakım modu" anahtarı açıkken gösterilir.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Bakim_Modu {

	const SECENEK      = 'erinay_bakim';
	const AYAR_SAYFASI = 'erinay-bakim-modu';
	const NONCE        = 'erinay_bakim_onizleme';
	const CEREZ        = 'erinay_bakim_gec';

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi. */
	public static function alan_adlari( $l ) {
		$sablon = array();
		foreach ( self::sablonlar() as $k => $s ) {
			$sablon[ $k ] = $s['ad'];
		}
		$l[ self::SECENEK ] = array(
			'acik'       => array( __( 'Maintenance mode', 'puku-toolkit' ), 'acik' ),
			'tur'        => array( __( 'Type', 'puku-toolkit' ), array( 'bakim' => __( 'Under maintenance', 'puku-toolkit' ), 'yakinda' => __( 'Coming soon', 'puku-toolkit' ) ) ),
			'sablon'     => array( __( 'Design', 'puku-toolkit' ), $sablon ),
			'renk'       => __( 'Main color', 'puku-toolkit' ),
			'logo_id'    => array( __( 'Logo', 'puku-toolkit' ), array( 'Erinay_Islem', 'gorsel_adi' ) ),
			'arka'       => array( __( 'Background', 'puku-toolkit' ), array( 'Erinay_Islem', 'arka_adi' ) ),
			'arka_id'    => array( __( 'Background image', 'puku-toolkit' ), array( 'Erinay_Islem', 'gorsel_adi' ) ),
			'baslik'     => __( 'Title', 'puku-toolkit' ),
			'mesaj'      => __( 'Message', 'puku-toolkit' ),
			'bitis'      => array( __( 'End time', 'puku-toolkit' ), array( '' => __( 'Not set', 'puku-toolkit' ) ) ),
			'geri_sayim' => array( __( 'Countdown', 'puku-toolkit' ), 'acik' ),
			'oto_kapat'  => array( __( 'Turn off automatically when time is up', 'puku-toolkit' ), 'acik' ),
			'telefon'    => __( 'Phone', 'puku-toolkit' ),
			'whatsapp'   => 'WhatsApp',
			'eposta'     => __( 'Email', 'puku-toolkit' ),
			'instagram'  => 'Instagram',
			'facebook'   => 'Facebook',
			'linkedin'   => 'LinkedIn',
			'youtube'    => 'YouTube',
			'imza'       => array( __( 'Puku credit', 'puku-toolkit' ), 'acik' ),
			'anahtar'    => __( 'Preview link key', 'puku-toolkit' ),
			'logo_boyut' => array( __( 'Logo size', 'puku-toolkit' ), '%s px' ),
		);
		return $l;
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_action( 'erinay_modul_acildi_bakim-modu', array( __CLASS__, 'ilk_kurulum' ) );
		add_action( 'erinay_modul_kapandi_bakim-modu', array( __CLASS__, 'modul_kapandi' ) );

		add_action( 'init', array( __CLASS__, 'gizli_baglanti' ) );
		add_action( 'template_redirect', array( __CLASS__, 'kapi' ), 0 );

		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'yonetim_dosyalari' ) );
		add_action( 'admin_post_erinay_bakim_kaydet', array( __CLASS__, 'kaydet' ) );
		add_action( 'admin_post_erinay_bakim_anahtar', array( __CLASS__, 'yeni_anahtar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );

		add_action( 'admin_bar_menu', array( __CLASS__, 'ust_cubuk' ), 100 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'ust_cubuk_stili' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'ust_cubuk_stili' ) );
	}

	/* ---------- Tanımlar ---------- */

	public static function sablonlar() {
		return array(
			'sade'     => array( 'ad' => __( 'Simple and centered', 'puku-toolkit' ), 'aciklama' => __( 'Light background, logo, message, countdown and contact.', 'puku-toolkit' ) ),
			'gorsel'   => array( 'ad' => __( 'Full-screen image', 'puku-toolkit' ), 'aciklama' => __( 'One of the ready-made backgrounds, a dark overlay and white text.', 'puku-toolkit' ) ),
			'bolunmus' => array( 'ad' => __( 'Split', 'puku-toolkit' ), 'aciklama' => __( 'A colored area with a large icon on the left, the message on the right.', 'puku-toolkit' ) ),
		);
	}

	public static function varsayilanlar() {
		return array(
			'acik'       => 0,
			'tur'        => 'bakim',
			'sablon'     => 'sade',
			'renk'       => '#111111',
			'logo_id'    => 0,
			'arka'       => 'hazir:dag',
			'arka_id'    => 0,
			'baslik'     => '',
			'mesaj'      => '',
			'bitis'      => '',
			'geri_sayim' => 1,
			'oto_kapat'  => 0,
			'telefon'    => '',
			'whatsapp'   => '',
			'eposta'     => '',
			'instagram'  => '',
			'facebook'   => '',
			'linkedin'   => '',
			'youtube'    => '',
			'imza'       => 0, // 0.7.0: WordPress.org kuralı, imza varsayılan kapalı.
			'anahtar'    => '',
			'logo_boyut' => Erinay_Yardim::LOGO_VARS,
		);
	}

	public static function varsayilan_metin( $tur ) {
		if ( 'yakinda' === $tur ) {
			return array( __( 'Coming soon', 'puku-toolkit' ), __( 'Our new site is being prepared. See you at the launch.', 'puku-toolkit' ) );
		}
		return array( __( 'We\'ll be right back', 'puku-toolkit' ), __( 'We are renewing our site for you. We\'ll be back very soon.', 'puku-toolkit' ) );
	}

	/** Formdaki adres alanları (girdi okunurken esc_url_raw ile temizlenir). */
	private static function url_alanlari() {
		return array( 'instagram' => 'url', 'facebook' => 'url', 'linkedin' => 'url', 'youtube' => 'url' );
	}

	private static function temizle( $g, $eski ) {
		$v      = self::varsayilanlar();
		$sablon = self::sablonlar();
		$s      = array();

		$s['acik']       = ! empty( $g['acik'] ) ? 1 : 0;
		$s['tur']        = isset( $g['tur'] ) && 'yakinda' === $g['tur'] ? 'yakinda' : 'bakim';
		$s['sablon']     = isset( $g['sablon'] ) && is_string( $g['sablon'] ) && isset( $sablon[ $g['sablon'] ] ) ? $g['sablon'] : $v['sablon'];
		$renk            = isset( $g['renk'] ) ? sanitize_hex_color( $g['renk'] ) : '';
		$s['renk']       = $renk ? $renk : $v['renk'];
		$s['logo_id']    = isset( $g['logo_id'] ) ? absint( $g['logo_id'] ) : 0;
		$s['logo_boyut'] = Erinay_Yardim::logo_boyutu( isset( $g['logo_boyut'] ) ? $g['logo_boyut'] : 0 );
		$s['arka_id']    = isset( $g['arka_id'] ) ? absint( $g['arka_id'] ) : 0;
		$s['arka']       = Erinay_Arkaplanlar::temizle( isset( $g['arka'] ) ? $g['arka'] : '', $s['arka_id'] );
		$s['baslik']     = isset( $g['baslik'] ) ? sanitize_text_field( $g['baslik'] ) : '';
		$s['mesaj']      = isset( $g['mesaj'] ) ? sanitize_textarea_field( $g['mesaj'] ) : '';
		$bitis           = isset( $g['bitis'] ) ? sanitize_text_field( $g['bitis'] ) : '';
		$s['bitis']      = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $bitis ) ? $bitis : '';
		$s['geri_sayim'] = ! empty( $g['geri_sayim'] ) ? 1 : 0;
		$s['oto_kapat']  = ! empty( $g['oto_kapat'] ) && $s['bitis'] ? 1 : 0;
		$s['telefon']    = isset( $g['telefon'] ) ? sanitize_text_field( $g['telefon'] ) : '';
		$s['whatsapp']   = isset( $g['whatsapp'] ) ? preg_replace( '/\D+/', '', $g['whatsapp'] ) : '';
		$s['eposta']     = isset( $g['eposta'] ) ? sanitize_email( $g['eposta'] ) : '';
		foreach ( array( 'instagram', 'facebook', 'linkedin', 'youtube' ) as $ag ) {
			$s[ $ag ] = isset( $g[ $ag ] ) ? esc_url_raw( $g[ $ag ] ) : '';
		}
		$s['imza']    = ! empty( $g['imza'] ) ? 1 : 0;
		$s['anahtar'] = isset( $eski['anahtar'] ) ? $eski['anahtar'] : '';
		return $s;
	}

	public static function kayitli() {
		$k = get_option( self::SECENEK, array() );
		return wp_parse_args( is_array( $k ) ? $k : array(), self::varsayilanlar() );
	}

	/** Bitiş zamanı (site saat dilimine göre) Unix zamanı olarak; yoksa 0. */
	public static function bitis_zamani( $a ) {
		if ( ! $a['bitis'] ) {
			return 0;
		}
		$t = DateTime::createFromFormat( 'Y-m-d\TH:i', $a['bitis'], wp_timezone() );
		return $t ? $t->getTimestamp() : 0;
	}

	/* ---------- Kurulum ---------- */

	public static function ilk_kurulum() {
		$a = self::kayitli();
		if ( ! $a['anahtar'] ) {
			$a['anahtar'] = wp_generate_password( 20, false, false );
			update_option( self::SECENEK, $a, true );
		}
	}

	/** Modül kapatılınca bakım ekranı da kalkar; önbellekte kalmasın. */
	public static function modul_kapandi() {
		if ( self::kayitli()['acik'] ) {
			Erinay_Yardim::onbellek_temizle();
		}
	}

	/* ---------- Ziyaretçi tarafı ---------- */

	/** ?erinay_gec=<anahtar> ile gelen kişiye 7 günlük geçiş çerezi verir. */
	public static function gizli_baglanti() {
		// Gizli bağlantıdaki anahtarın kendisi yetki belirtecidir (32 karakter, rastgele; hash_equals ile karşılaştırılır).
		// Bağlantı e-postayla ya da mesajla paylaşıldığı için nonce taşıyamaz; anahtar yenilenince eski bağlantı geçersiz olur.
		$gelen = isset( $_GET['erinay_gec'] ) ? sanitize_text_field( wp_unslash( $_GET['erinay_gec'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yukarıdaki açıklama
		if ( '' === $gelen ) {
			return;
		}
		$a = self::kayitli();
		if ( $a['anahtar'] && hash_equals( $a['anahtar'], $gelen ) ) {
			setcookie( self::CEREZ, self::cerez_degeri( $a['anahtar'] ), time() + 7 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			$_COOKIE[ self::CEREZ ] = self::cerez_degeri( $a['anahtar'] );
			nocache_headers();
			wp_safe_redirect( remove_query_arg( 'erinay_gec' ) );
			exit;
		}
	}

	private static function cerez_degeri( $anahtar ) {
		return hash_hmac( 'sha256', $anahtar, wp_salt( 'auth' ) );
	}

	private static function gecebilir_mi( $a ) {
		if ( is_user_logged_in() && current_user_can( apply_filters( 'erinay_bakim_yetki', 'edit_posts' ) ) ) {
			return true;
		}
		if ( $a['anahtar'] && isset( $_COOKIE[ self::CEREZ ] ) && hash_equals( self::cerez_degeri( $a['anahtar'] ), sanitize_text_field( wp_unslash( $_COOKIE[ self::CEREZ ] ) ) ) ) {
			return true;
		}
		return is_robots() || is_favicon() || is_customize_preview();
	}

	public static function kapi() {
		// Ayar sayfasındaki önizleme penceresi: bakım kapalı olsa bile göster.
		if ( ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) ) ) {
			self::goster( self::temizle( Erinay_Yardim::girdi( 'get', self::url_alanlari() ), self::kayitli() ), true );
		}

		$a = self::kayitli();
		if ( ! $a['acik'] ) {
			return;
		}

		// Süre dolduysa ve otomatik kapanma seçiliyse siteyi aç.
		$bitis = self::bitis_zamani( $a );
		if ( $a['oto_kapat'] && $bitis && time() >= $bitis ) {
			$a['acik'] = 0;
			update_option( self::SECENEK, $a, true );
			Erinay_Yardim::onbellek_temizle();
			return;
		}

		if ( self::gecebilir_mi( $a ) ) {
			return;
		}
		self::goster( $a, false );
	}

	private static function goster( $a, $onizleme ) {
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'erinay bakim modu' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache eklentisinin kancası; o eklenti yoksa hiçbir şey olmaz
		if ( ! headers_sent() ) {
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
			if ( 'bakim' === $a['tur'] && ! $onizleme ) {
				$bitis  = self::bitis_zamani( $a );
				$kalan  = $bitis > time() ? $bitis - time() : HOUR_IN_SECONDS;
				status_header( 503 );
				header( 'Retry-After: ' . (int) $kalan );
			} else {
				status_header( 200 );
			}
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		}
		$metin = self::varsayilan_metin( $a['tur'] );
		$v     = array(
			'a'        => $a,
			'baslik'   => $a['baslik'] ? $a['baslik'] : $metin[0],
			'mesaj'    => $a['mesaj'] ? $a['mesaj'] : $metin[1],
			'bitis'    => self::bitis_zamani( $a ),
			'logo'     => Erinay_Yardim::logo_url( $a['logo_id'], $a['logo_boyut'] > 100 ? 'medium_large' : 'medium' ),
			'arka'     => Erinay_Arkaplanlar::bilgi( $a['arka'], $a['arka_id'] ),
			'renk_yazi' => Erinay_Arkaplanlar::yazi_rengi( $a['renk'] ),
			'css'      => plugins_url( 'assets/bakim.css', __FILE__ ),
			'onizleme' => $onizleme,
		);
		require_once __DIR__ . '/sablon.php';
		erinay_bakim_sablonu( $v );
		exit;
	}

	/* ---------- Üst çubuk uyarısı ---------- */

	public static function ust_cubuk( $cubuk ) {
		if ( ! current_user_can( Erinay_Pano::YETKI ) || ! self::kayitli()['acik'] ) {
			return;
		}
		$cubuk->add_node(
			array(
				'id'    => 'erinay-bakim',
				'title' => esc_html__( 'Maintenance mode is on', 'puku-toolkit' ),
				'href'  => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
				'meta'  => array( 'title' => __( 'Visitors see the maintenance screen. Click to turn it off.', 'puku-toolkit' ) ),
			)
		);
	}

	public static function ust_cubuk_stili() {
		if ( ! is_admin_bar_showing() || ! current_user_can( Erinay_Pano::YETKI ) || ! self::kayitli()['acik'] ) {
			return;
		}
		wp_enqueue_style( 'admin-bar' );
		wp_add_inline_style( 'admin-bar', '#wpadminbar #wp-admin-bar-erinay-bakim>.ab-item{background:#d63638;color:#fff;font-weight:600}#wpadminbar #wp-admin-bar-erinay-bakim>.ab-item:hover{background:#b32d2e;color:#fff}' );
	}

	/* ---------- Yönetim ---------- */

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Maintenance Mode', 'puku-toolkit' ), __( 'Maintenance mode', 'puku-toolkit' ), Erinay_Pano::YETKI, self::AYAR_SAYFASI, array( __CLASS__, 'ayar_sayfasi' ) );
	}

	public static function kutucuk( $k ) {
		$acik = self::kayitli()['acik'];
		$k[]  = array(
			'etiket' => __( 'Maintenance mode', 'puku-toolkit' ),
			'deger'  => $acik ? __( 'On', 'puku-toolkit' ) : __( 'Off', 'puku-toolkit' ),
			'ikon'   => 'dashicons-hammer',
			'ton'    => $acik ? 'uyari' : 'iyi',
			'alt'    => $acik ? __( 'Visitors see the maintenance screen', 'puku-toolkit' ) : __( 'The site is open to everyone', 'puku-toolkit' ),
			'link'   => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
		);
		return $k;
	}

	public static function yonetim_dosyalari( $hook ) {
		if ( false !== strpos( $hook, self::AYAR_SAYFASI ) ) {
			Erinay_Yardim::ayar_dosyalari( home_url( '/' ), self::NONCE );
		}
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_bakim' );
		$eski = self::kayitli();
		$yeni = self::temizle( Erinay_Yardim::girdi( 'post', self::url_alanlari() ), $eski );
		update_option( self::SECENEK, $yeni, true );
		// Açık/kapalı değiştiyse veya bakım ekranı görünüyorsa önbelleği temizle.
		if ( $eski['acik'] !== $yeni['acik'] || $yeni['acik'] ) {
			Erinay_Yardim::onbellek_temizle();
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::AYAR_SAYFASI . '&kaydedildi=1' ) );
		exit;
	}

	public static function yeni_anahtar() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_bakim_anahtar' );
		$a            = self::kayitli();
		$a['anahtar'] = wp_generate_password( 20, false, false );
		update_option( self::SECENEK, $a, true );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::AYAR_SAYFASI . '&anahtar=1' ) );
		exit;
	}

	public static function ayar_sayfasi() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a = self::kayitli();
		if ( ! $a['anahtar'] ) {
			self::ilk_kurulum();
			$a = self::kayitli();
		}
		$gizli = add_query_arg( 'erinay_gec', $a['anahtar'], home_url( '/' ) );
		$metin = self::varsayilan_metin( $a['tur'] );
		?>
		<div class="wrap erinay-ge erinay-bk-ayar">
			<h1><?php esc_html_e( 'Maintenance mode', 'puku-toolkit' ); ?></h1>
			<?php if ( Erinay_Yardim::sorgu( 'kaydedildi' ) ) :
?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Maintenance mode settings saved.', 'puku-toolkit' ); ?><?php echo $a['acik'] ? ' <strong>' . esc_html__( 'Visitors are now seeing the maintenance screen.', 'puku-toolkit' ) . '</strong>' : ''; ?></p></div>
			<?php elseif ( Erinay_Yardim::sorgu( 'anahtar' ) ) :
?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'A new secret link was created. The old link no longer works.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
				<input type="hidden" name="action" value="erinay_bakim_kaydet">
				<?php wp_nonce_field( 'erinay_bakim' ); ?>

				<div class="erinay-ge-duzen">
					<div class="erinay-ge-ayarlar">

						<section class="erinay-ge-bolum erinay-bk-durum<?php echo $a['acik'] ? ' is-acik' : ''; ?>">
							<label class="erinay-bk-anahtar">
								<input type="checkbox" name="acik" value="1" <?php checked( $a['acik'], 1 ); ?>>
								<span class="erinay-bk-anahtar-gorsel" aria-hidden="true"></span>
								<span>
									<strong><?php echo esc_html( $a['acik'] ? __( 'Maintenance mode is on', 'puku-toolkit' ) : __( 'Maintenance mode is off', 'puku-toolkit' ) ); ?></strong>
									<span class="description"><?php echo esc_html( $a['acik'] ? __( 'Visitors see the maintenance screen. Because you are logged in, you see the site normally.', 'puku-toolkit' ) : __( 'The site is open to everyone. Turn the switch on and save, and visitors will see the maintenance screen.', 'puku-toolkit' ) ); ?></span>
								</span>
							</label>
							<div class="erinay-ge-satir" style="margin-top:14px">
								<label><input type="radio" name="tur" value="bakim" <?php checked( $a['tur'], 'bakim' ); ?>> <?php echo wp_kses_post( __( '<strong>Maintenance</strong>: a short closure. Search engines are told "temporarily unavailable" (503), so rankings are kept.', 'puku-toolkit' ) ); ?></label>
								<label><input type="radio" name="tur" value="yakinda" <?php checked( $a['tur'], 'yakinda' ); ?>> <?php echo wp_kses_post( __( '<strong>Coming soon</strong>: a site that is about to launch. Search engines do not index the page.', 'puku-toolkit' ) ); ?></label>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Template', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-sablonlar">
								<?php foreach ( self::sablonlar() as $slug => $s ) : ?>
									<label class="erinay-ge-sablon">
										<input type="radio" name="sablon" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $a['sablon'], $slug ); ?>>
										<span class="erinay-ge-mini mini-bk-<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><b></b><em></em></span>
										<span class="erinay-ge-sablon-ad"><?php echo esc_html( $s['ad'] ); ?></span>
										<span class="erinay-ge-sablon-aciklama"><?php echo esc_html( $s['aciklama'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</section>

						<section class="erinay-ge-bolum" data-goster="gorsel bolunmus">
							<h2><?php esc_html_e( 'Background', 'puku-toolkit' ); ?></h2>
							<?php Erinay_Arkaplanlar::secici( $a['arka'], $a['arka_id'] ); ?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Logo and color', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-satir"><?php Erinay_Yardim::logo_secici( $a['logo_id'], $a['logo_boyut'] ); ?></div>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Main color', 'puku-toolkit' ); ?></span>
								<?php Erinay_Yardim::renk_secici( $a['renk'] ); ?>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Texts', 'puku-toolkit' ); ?></h2>
							<p><label for="erinay-baslik" class="erinay-ge-etiket"><?php esc_html_e( 'Title', 'puku-toolkit' ); ?></label>
								<input type="text" class="regular-text" name="baslik" id="erinay-baslik" value="<?php echo esc_attr( $a['baslik'] ); ?>" maxlength="70" placeholder="<?php echo esc_attr( $metin[0] ); ?>"></p>
							<p><label for="erinay-mesaj" class="erinay-ge-etiket"><?php esc_html_e( 'Message', 'puku-toolkit' ); ?></label>
								<textarea class="large-text" rows="3" name="mesaj" id="erinay-mesaj" maxlength="400" placeholder="<?php echo esc_attr( $metin[1] ); ?>"><?php echo esc_textarea( $a['mesaj'] ); ?></textarea>
								<span class="description"><?php esc_html_e( 'If left empty, the sample text shown in grey is used.', 'puku-toolkit' ); ?></span></p>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Opening time', 'puku-toolkit' ); ?></h2>
							<p><label for="erinay-bitis" class="erinay-ge-etiket"><?php esc_html_e( 'Expected opening', 'puku-toolkit' ); ?></label>
								<input type="datetime-local" name="bitis" id="erinay-bitis" value="<?php echo esc_attr( $a['bitis'] ); ?>">
								<span class="description"><?php /* translators: %s: current site time */ echo esc_html( sprintf( __( 'Site time: %s', 'puku-toolkit' ), wp_date( 'd.m.Y H:i' ) ) ); ?></span></p>
							<label><input type="checkbox" name="geri_sayim" value="1" <?php checked( $a['geri_sayim'], 1 ); ?>> <?php esc_html_e( 'Show a countdown', 'puku-toolkit' ); ?></label><br>
							<label><input type="checkbox" name="oto_kapat" value="1" <?php checked( $a['oto_kapat'], 1 ); ?>> <?php esc_html_e( 'At this time, turn off maintenance mode automatically and open the site', 'puku-toolkit' ); ?></label>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Contact and social media', 'puku-toolkit' ); ?></h2>
							<p class="description" style="margin-top:0"><?php esc_html_e( 'Fields left empty are not shown on the page.', 'puku-toolkit' ); ?></p>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="erinay-tel"><?php esc_html_e( 'Phone', 'puku-toolkit' ); ?></label><input type="tel" id="erinay-tel" name="telefon" value="<?php echo esc_attr( $a['telefon'] ); ?>" placeholder="0224 000 00 00"></p>
								<p><label class="erinay-ge-etiket" for="erinay-wa">WhatsApp</label><input type="tel" id="erinay-wa" name="whatsapp" value="<?php echo esc_attr( $a['whatsapp'] ); ?>" placeholder="905xxxxxxxxx"></p>
								<p><label class="erinay-ge-etiket" for="erinay-ep"><?php esc_html_e( 'Email', 'puku-toolkit' ); ?></label><input type="email" id="erinay-ep" name="eposta" value="<?php echo esc_attr( $a['eposta'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="erinay-ig">Instagram</label><input type="url" id="erinay-ig" name="instagram" value="<?php echo esc_attr( $a['instagram'] ); ?>" placeholder="https://instagram.com/..."></p>
								<p><label class="erinay-ge-etiket" for="erinay-fb">Facebook</label><input type="url" id="erinay-fb" name="facebook" value="<?php echo esc_attr( $a['facebook'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="erinay-li">LinkedIn</label><input type="url" id="erinay-li" name="linkedin" value="<?php echo esc_attr( $a['linkedin'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="erinay-yt">YouTube</label><input type="url" id="erinay-yt" name="youtube" value="<?php echo esc_attr( $a['youtube'] ); ?>"></p>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Credit', 'puku-toolkit' ); ?></h2>
							<label><input type="checkbox" name="imza" value="1" <?php checked( $a['imza'], 1 ); ?>> <?php esc_html_e( 'Show "Made with Puku" at the bottom of the page', 'puku-toolkit' ); ?></label>
						</section>

						<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
					</div>

					<div>
						<?php Erinay_Yardim::onizleme_sutunu( __( 'The preview shows the screen visitors will see, even while maintenance mode is off.', 'puku-toolkit' ) ); ?>
						<section class="erinay-ge-bolum" style="margin-top:16px">
							<h2><?php esc_html_e( 'Secret preview link', 'puku-toolkit' ); ?></h2>
							<p><?php esc_html_e( 'Anyone who opens this link sees the site normally without logging in (valid for 7 days). Use it to get a new site approved by a client.', 'puku-toolkit' ); ?></p>
							<p><input type="text" class="large-text code" readonly value="<?php echo esc_attr( $gizli ); ?>" onclick="this.select()"></p>
							<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=erinay_bakim_anahtar' ), 'erinay_bakim_anahtar' ) ); ?>"><?php esc_html_e( 'Create a new link', 'puku-toolkit' ); ?></a>
								<span class="description"><?php esc_html_e( 'The old link stops working.', 'puku-toolkit' ); ?></span></p>
						</section>
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}

Erinay_Bakim_Modu::baslat();
