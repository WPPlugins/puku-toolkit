<?php
/**
 * Module Name: Login Screen
 * Description: 5 ready-made login screen templates with logo, color, 14 backgrounds and a live preview.
 * Version: 0.1.1
 * Icon: dashicons-admin-customizer
 * Category: gorunum
 * Replaces: LoginPress Pro
 * Conflicts: loginpress/loginpress.php, login-customizer/login-customizer.php, admin-custom-login/admin-custom-login.php
 * Settings: erinay-giris-ekrani
 *
 * WordPress'in giriş formu yeniden yazılmaz, yalnızca görünümü değişir.
 * Böylece iki adımlı doğrulama, captcha ve dil seçici gibi eklentiler çalışmaya devam eder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Giris_Ekrani {

	const SECENEK      = 'erinay_giris_ekrani';
	const AYAR_SAYFASI = 'erinay-giris-ekrani';
	const NONCE        = 'erinay_giris_onizleme';

	/** @var array|null İstek boyunca geçerli ayarlar (önizlemede geçici değerlerle). */
	private static $gecerli = null;

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi. */
	public static function alan_adlari( $l ) {
		$sablon = array();
		foreach ( self::sablonlar() as $k => $s ) {
			$sablon[ $k ] = $s['ad'];
		}
		$l[ self::SECENEK ] = array(
			'sablon'     => array( __( 'Design', 'puku-toolkit' ), $sablon ),
			'renk'       => __( 'Main color', 'puku-toolkit' ),
			'logo_id'    => array( __( 'Logo', 'puku-toolkit' ), array( 'Erinay_Islem', 'gorsel_adi' ) ),
			'logo_link'  => array( __( 'Logo link', 'puku-toolkit' ), array( 'site' => __( 'Goes to the site', 'puku-toolkit' ), 'yok' => __( 'No link', 'puku-toolkit' ) ) ),
			'arka'       => array( __( 'Background', 'puku-toolkit' ), array( 'Erinay_Islem', 'arka_adi' ) ),
			'arka_id'    => array( __( 'Background image', 'puku-toolkit' ), array( 'Erinay_Islem', 'gorsel_adi' ) ),
			'baslik'     => __( 'Title', 'puku-toolkit' ),
			'alt_baslik' => __( 'Subtitle', 'puku-toolkit' ),
			'imza'       => array( __( 'Puku credit', 'puku-toolkit' ), 'acik' ),
			'logo_boyut' => array( __( 'Logo size', 'puku-toolkit' ), '%s px' ),
			'dil_gizle'  => array( __( 'Hide language selector', 'puku-toolkit' ), 'acik' ),
		);
		return $l;
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_erinay_giris_ekrani_kaydet', array( __CLASS__, 'kaydet' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'yonetim_dosyalari' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );

		add_action( 'login_enqueue_scripts', array( __CLASS__, 'giris_dosyalari' ) );
		add_filter( 'login_body_class', array( __CLASS__, 'govde_sinifi' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'logo_baglantisi' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'logo_metni' ) );
		add_action( 'login_header', array( __CLASS__, 'sahne' ) );
		add_action( 'login_footer', array( __CLASS__, 'imza' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'baglanti_tasi' ) );
		add_action( 'login_init', array( __CLASS__, 'yazilari_kisalt' ) );
		add_filter( 'login_display_language_dropdown', array( __CLASS__, 'dil_secici' ) );
	}

	/* ---------- Tanımlar ---------- */

	public static function sablonlar() {
		return array(
			'varsayilan' => array( 'ad' => __( 'WordPress default', 'puku-toolkit' ), 'aciklama' => __( 'Nothing changes; only the credit is added.', 'puku-toolkit' ) ),
			'kart'       => array( 'ad' => __( 'Centered card', 'puku-toolkit' ), 'aciklama' => __( 'Familiar and simple. Background optional.', 'puku-toolkit' ) ),
			'bolunmus'   => array( 'ad' => __( 'Split screen', 'puku-toolkit' ), 'aciklama' => __( 'Image and tagline on the left, form on the right.', 'puku-toolkit' ) ),
			'tam-ekran'  => array( 'ad' => __( 'Full screen', 'puku-toolkit' ), 'aciklama' => __( 'The background covers the whole screen with a dark card in front.', 'puku-toolkit' ) ),
			'yan-panel'  => array( 'ad' => __( 'Side panel', 'puku-toolkit' ), 'aciklama' => __( 'White form panel on the left, a wide image on the right.', 'puku-toolkit' ) ),
			'sade'       => array( 'ad' => __( 'Minimal', 'puku-toolkit' ), 'aciklama' => __( 'No card, underlined fields, a color strip on top.', 'puku-toolkit' ) ),
		);
	}

	public static function varsayilanlar() {
		return array(
			'sablon'     => 'kart',
			'renk'       => '#111111',
			'logo_id'    => 0,
			'logo_link'  => 'site',
			'arka'       => '',
			'arka_id'    => 0,
			'baslik'     => __( 'Welcome to the dashboard', 'puku-toolkit' ),
			'alt_baslik' => '',
			'imza'       => 0, // 0.7.0: WordPress.org kuralı, imza varsayılan kapalı.
			'logo_boyut' => Erinay_Yardim::LOGO_VARS,
			'dil_gizle'  => 1,
		);
	}

	/** Gelen değerleri temizler; bilinmeyen değerler varsayılana döner. */
	private static function temizle( $g ) {
		$v      = self::varsayilanlar();
		$sablon = self::sablonlar();
		$s      = array();

		$s['sablon']     = isset( $g['sablon'] ) && is_string( $g['sablon'] ) && isset( $sablon[ $g['sablon'] ] ) ? $g['sablon'] : $v['sablon'];
		$renk            = isset( $g['renk'] ) ? sanitize_hex_color( $g['renk'] ) : '';
		$s['renk']       = $renk ? $renk : $v['renk'];
		$s['logo_id']    = isset( $g['logo_id'] ) ? absint( $g['logo_id'] ) : 0;
		$s['logo_link']  = isset( $g['logo_link'] ) && 'yok' === $g['logo_link'] ? 'yok' : 'site';
		$s['arka_id']    = isset( $g['arka_id'] ) ? absint( $g['arka_id'] ) : 0;
		$s['arka']       = Erinay_Arkaplanlar::temizle( isset( $g['arka'] ) ? $g['arka'] : '', $s['arka_id'] );
		$s['baslik']     = isset( $g['baslik'] ) ? sanitize_text_field( $g['baslik'] ) : $v['baslik'];
		$s['alt_baslik'] = isset( $g['alt_baslik'] ) ? sanitize_text_field( $g['alt_baslik'] ) : '';
		$s['imza']       = ! empty( $g['imza'] ) ? 1 : 0;
		$s['logo_boyut'] = Erinay_Yardim::logo_boyutu( isset( $g['logo_boyut'] ) ? $g['logo_boyut'] : 0 );
		$s['dil_gizle']  = ! empty( $g['dil_gizle'] ) ? 1 : 0;
		return $s;
	}

	public static function kayitli() {
		$k = get_option( self::SECENEK, array() );
		return wp_parse_args( is_array( $k ) ? $k : array(), self::varsayilanlar() );
	}

	/** Giriş ekranında kullanılacak ayarlar; geçerli önizleme isteğinde kaydedilmemiş değerler. */
	public static function ayarlar() {
		if ( null === self::$gecerli ) {
			self::$gecerli = ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) )
				? self::temizle( Erinay_Yardim::girdi( 'get' ) )
				: self::kayitli();
		}
		return self::$gecerli;
	}

	/** CSS string değeri için kaçış. */
	private static function css_metin( $t ) {
		return '"' . str_replace( array( '\\', '"', "\n", "\r", '<' ), array( '\\\\', '\\"', ' ', ' ', '\\3c ' ), $t ) . '"';
	}

	/* ---------- Giriş ekranı ---------- */

	private static function aktif_mi() {
		// Oturum süresi dolunca panel içinde açılan küçük giriş penceresi WordPress'in kendi görünümünde kalır.
		return ! Erinay_Yardim::istek_bayragi( 'interim-login' ) && 'varsayilan' !== self::ayarlar()['sablon'];
	}

	public static function giris_dosyalari() {
		wp_enqueue_style( 'erinay-giris', plugins_url( 'assets/giris.css', __FILE__ ), array( 'login' ), (string) filemtime( __DIR__ . '/assets/giris.css' ) );
		if ( ! self::aktif_mi() ) {
			return;
		}
		$a    = self::ayarlar();
		$arka = Erinay_Arkaplanlar::bilgi( $a['arka'], $a['arka_id'] );
		$logo = Erinay_Yardim::logo_url( $a['logo_id'], $a['logo_boyut'] > 100 ? 'medium_large' : 'medium' );
		$css  = 'body.erinay-giris{'
			. '--er-renk:' . $a['renk'] . ';'
			. '--er-logo-boy:' . (int) $a['logo_boyut'] . 'px;'
			. '--er-renk-yazi:' . Erinay_Arkaplanlar::yazi_rengi( $a['renk'] ) . ';'
			. '--er-arka:' . ( $arka ? 'url("' . esc_url( $arka['url'] ) . '")' : 'none' ) . ';'
			. '--er-logo:' . ( $logo ? 'url("' . esc_url( $logo ) . '")' : 'none' ) . ';'
			. '--er-baslik:' . self::css_metin( $a['baslik'] ) . ';'
			. '}';
		wp_add_inline_style( 'erinay-giris', $css );
	}

	public static function govde_sinifi( $siniflar ) {
		$siniflar[] = 'erinay-giris';
		if ( ! self::aktif_mi() ) {
			return $siniflar;
		}
		$a          = self::ayarlar();
		$arka       = Erinay_Arkaplanlar::bilgi( $a['arka'], $a['arka_id'] );
		$siniflar[] = 'erinay-s-' . $a['sablon'];
		$siniflar[] = $arka ? 'erinay-arka-var erinay-ton-' . $arka['ton'] : 'erinay-arka-yok';
		$siniflar[] = Erinay_Yardim::logo_url( $a['logo_id'] ) ? 'erinay-logo-gorsel' : 'erinay-logo-yazi';
		if ( Erinay_Yardim::sorgu_var( 'erinay_onizleme' ) ) {
			$siniflar[] = 'erinay-onizleme';
		}
		return $siniflar;
	}

	public static function logo_baglantisi( $url ) {
		if ( ! self::aktif_mi() ) {
			return $url;
		}
		return 'yok' === self::ayarlar()['logo_link'] ? '' : home_url( '/' );
	}

	public static function logo_metni( $metin ) {
		return self::aktif_mi() ? get_bloginfo( 'name' ) : $metin;
	}

	/** Bölünmüş ekran, tam ekran ve yan panelde görsel alanı ve slogan. */
	public static function sahne() {
		if ( ! self::aktif_mi() ) {
			return;
		}
		$a = self::ayarlar();
		if ( ! in_array( $a['sablon'], array( 'bolunmus', 'tam-ekran', 'yan-panel' ), true ) ) {
			return;
		}
		$alt = $a['alt_baslik'] ? $a['alt_baslik'] : get_bloginfo( 'description' );
		?>
		<div class="erinay-sahne" aria-hidden="true">
			<div class="erinay-sahne-ic">
				<span class="erinay-sahne-site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				<div class="erinay-sahne-metin">
					<?php if ( $a['baslik'] ) : ?>
						<strong><?php echo esc_html( $a['baslik'] ); ?></strong>
					<?php endif; ?>
					<?php if ( $alt ) : ?>
						<span><?php echo esc_html( $alt ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/** Dil seçici: ayarda gizliyse WordPress hiç basmaz (şablon "WordPress varsayılanı" olsa da). */
	public static function dil_secici( $goster ) {
		return self::ayarlar()['dil_gizle'] ? false : $goster;
	}

	/** Giriş ekranı bağlantı yazıları kısalır: "Forgot password", "← Back to site" (sitenin dilinde). */
	public static function yazilari_kisalt() {
		if ( ! self::aktif_mi() ) {
			return;
		}
		add_filter(
			'gettext',
			function ( $ceviri, $metin, $alan ) {
				return ( 'default' === $alan && 'Lost your password?' === $metin ) ? __( 'Forgot password', 'puku-toolkit' ) : $ceviri;
			},
			20,
			3
		);
		add_filter(
			'gettext_with_context',
			function ( $ceviri, $metin, $baglam, $alan ) {
				return ( 'default' === $alan && 'site' === $baglam && '&larr; Go to %s' === $metin ) ? '&larr; ' . __( 'Back to site', 'puku-toolkit' ) : $ceviri;
			},
			20,
			4
		);
	}

	/**
	 * "Şifremi unuttum" bağlantısı formun içine, "Beni hatırla"nın karşısına taşınır.
	 * Form yeniden yazılmaz (iki adımlı doğrulama ve captcha eklentileri bozulmasın); betik çalışmazsa bağlantı eski yerinde kalır.
	 */
	public static function baglanti_tasi() {
		if ( ! self::aktif_mi() ) {
			return;
		}
		// Sayfanın sonunda (form çizildikten sonra) çalışan kaynaksız kayıtlı betik.
		wp_register_script( 'erinay-giris-baglanti', false, array(), ERINAY_SURUM, true );
		wp_enqueue_script( 'erinay-giris-baglanti' );
		wp_add_inline_script(
			'erinay-giris-baglanti',
			<<<'JS'
		( function () {
			var a = document.querySelector( '#nav a.wp-login-lost-password, #nav a[href*="action=lostpassword"]' );
			var f = document.querySelector( '#loginform .forgetmenot' );
			if ( ! a || ! f ) { return; }
			var nav = a.parentNode;
			a.classList.add( 'erinay-unuttum' );
			f.classList.add( 'erinay-hatirla-satir' );
			f.appendChild( a );
			Array.prototype.slice.call( nav.childNodes ).forEach( function ( n ) {
				if ( n.nodeType === 3 && /^[\s|]*$/.test( n.textContent ) ) { nav.removeChild( n ); }
			} );
			if ( ! nav.querySelector( 'a' ) ) { nav.hidden = true; }
		} )();
JS
		);
	}

	public static function imza() {
		if ( Erinay_Yardim::istek_bayragi( 'interim-login' ) || ! self::ayarlar()['imza'] ) {
			return;
		}
		/* translators: %s: link to puku.tr */
		echo '<p class="erinay-imza">' . sprintf( esc_html__( 'Made with %s', 'puku-toolkit' ), '<a href="https://www.puku.tr/" target="_blank" rel="noopener">Puku</a>' ) . '</p>';
	}

	/* ---------- Yönetim ---------- */

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Login Screen', 'puku-toolkit' ), __( 'Login screen', 'puku-toolkit' ), Erinay_Pano::YETKI, self::AYAR_SAYFASI, array( __CLASS__, 'ayar_sayfasi' ) );
	}

	public static function kutucuk( $k ) {
		$a       = self::kayitli();
		$sablon  = self::sablonlar();
		$k[]     = array(
			'etiket' => __( 'Login screen', 'puku-toolkit' ),
			'deger'  => isset( $sablon[ $a['sablon'] ] ) ? $sablon[ $a['sablon'] ]['ad'] : '',
			'ikon'   => 'dashicons-admin-customizer',
			'ton'    => 'notr',
			'link'   => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
		);
		return $k;
	}

	public static function yonetim_dosyalari( $hook ) {
		if ( false !== strpos( $hook, self::AYAR_SAYFASI ) ) {
			// action=login: WPS Hide Login gibi eklentiler giriş yapmış kullanıcıyı giriş adresinden panele yönlendirir,
			// önizleme çerçevesinde giriş ekranı yerine pano açılırdı (tricores.com.tr, 2026-11-17). İşlem adı verilince yönlendirmezler.
			Erinay_Yardim::ayar_dosyalari( add_query_arg( 'action', 'login', wp_login_url() ), self::NONCE );
		}
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_giris_ekrani' );
		update_option( self::SECENEK, self::temizle( Erinay_Yardim::girdi( 'post' ) ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::AYAR_SAYFASI . '&kaydedildi=1' ) );
		exit;
	}

	public static function ayar_sayfasi() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a = self::kayitli();
		?>
		<div class="wrap erinay-ge">
			<h1><?php esc_html_e( 'Login screen', 'puku-toolkit' ); ?></h1>
			<?php if ( Erinay_Yardim::sorgu( 'kaydedildi' ) ) :
?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Login screen saved.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
				<input type="hidden" name="action" value="erinay_giris_ekrani_kaydet">
				<?php wp_nonce_field( 'erinay_giris_ekrani' ); ?>

				<div class="erinay-ge-duzen">
					<div class="erinay-ge-ayarlar">

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Template', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-sablonlar">
								<?php foreach ( self::sablonlar() as $slug => $s ) : ?>
									<label class="erinay-ge-sablon">
										<input type="radio" name="sablon" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $a['sablon'], $slug ); ?>>
										<span class="erinay-ge-mini mini-<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><b></b><em></em></span>
										<span class="erinay-ge-sablon-ad"><?php echo esc_html( $s['ad'] ); ?></span>
										<span class="erinay-ge-sablon-aciklama"><?php echo esc_html( $s['aciklama'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</section>

						<section class="erinay-ge-bolum" data-goster="kart bolunmus tam-ekran yan-panel">
							<h2><?php esc_html_e( 'Background', 'puku-toolkit' ); ?></h2>
							<?php Erinay_Arkaplanlar::secici( $a['arka'], $a['arka_id'] ); ?>
						</section>

						<section class="erinay-ge-bolum" data-goster="kart bolunmus tam-ekran yan-panel sade">
							<h2><?php esc_html_e( 'Logo and color', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-satir"><?php Erinay_Yardim::logo_secici( $a['logo_id'], $a['logo_boyut'] ); ?></div>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Main color', 'puku-toolkit' ); ?></span>
								<?php Erinay_Yardim::renk_secici( $a['renk'] ); ?>
							</div>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'When the logo is clicked', 'puku-toolkit' ); ?></span>
								<label><input type="radio" name="logo_link" value="site" <?php checked( $a['logo_link'], 'site' ); ?>> <?php esc_html_e( 'Open the site\'s home page', 'puku-toolkit' ); ?></label>
								<label><input type="radio" name="logo_link" value="yok" <?php checked( $a['logo_link'], 'yok' ); ?>> <?php esc_html_e( 'Go nowhere', 'puku-toolkit' ); ?></label>
							</div>
						</section>

						<section class="erinay-ge-bolum" data-goster="bolunmus tam-ekran yan-panel sade">
							<h2><?php esc_html_e( 'Texts', 'puku-toolkit' ); ?></h2>
							<p><label for="erinay-baslik" class="erinay-ge-etiket"><?php esc_html_e( 'Title', 'puku-toolkit' ); ?></label>
								<input type="text" class="regular-text" name="baslik" id="erinay-baslik" value="<?php echo esc_attr( $a['baslik'] ); ?>" maxlength="70"></p>
							<p data-goster="bolunmus tam-ekran yan-panel"><label for="erinay-alt" class="erinay-ge-etiket"><?php esc_html_e( 'Subtitle', 'puku-toolkit' ); ?></label>
								<input type="text" class="regular-text" name="alt_baslik" id="erinay-alt" value="<?php echo esc_attr( $a['alt_baslik'] ); ?>" maxlength="120" placeholder="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>">
								<span class="description"><?php esc_html_e( 'If left empty, the site tagline is used.', 'puku-toolkit' ); ?></span></p>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Options', 'puku-toolkit' ); ?></h2>
							<p><label><input type="checkbox" name="dil_gizle" value="1" <?php checked( $a['dil_gizle'], 1 ); ?>> <?php esc_html_e( 'Hide language selector', 'puku-toolkit' ); ?></label><br>
								<span class="description"><?php esc_html_e( 'If more than one language is installed on the site, a language selector appears below the login screen. Single-language sites do not need it.', 'puku-toolkit' ); ?></span></p>
							<p><label><input type="checkbox" name="imza" value="1" <?php checked( $a['imza'], 1 ); ?>> <?php esc_html_e( 'Show "Made with Puku" below the login screen', 'puku-toolkit' ); ?></label></p>
						</section>

						<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
					</div>

					<?php Erinay_Yardim::onizleme_sutunu( __( 'The preview shows how it will look before you save. The login screen on your site changes when you click "Save".', 'puku-toolkit' ) ); ?>
				</div>
			</form>
		</div>
		<?php
	}
}

Erinay_Giris_Ekrani::baslat();
