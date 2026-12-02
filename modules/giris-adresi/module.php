<?php
/**
 * Module Name: Hide Login URL
 * Description: Moves the login page to an address you choose. wp-login.php and wp-admin are closed to visitors who are not logged in.
 * Version: 0.1.0
 * Icon: dashicons-lock
 * Category: guvenlik
 * Replaces: WPS Hide Login
 * Conflicts: wps-hide-login/wps-hide-login.php, rename-wp-login/rename-wp-login.php, wp-hide-security-enhancer/wp-hide.php
 * Settings: erinay-giris-adresi
 *
 * Kilitlenirseniz: wp-config.php içine define('ERINAY_GUVENLI_MOD', true); yazın, eski wp-login.php adresi geri gelir.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Giris_Adresi {

	const SECENEK_ADRES = 'erinay_giris_adresi';
	const SECENEK_ENGEL = 'erinay_giris_engel'; // '404' veya 'anasayfa'
	const AYAR_SAYFASI  = 'erinay-giris-adresi';

	/** Bu istek gizli giriş adresine mi geldi? */
	private static $gizli_istek = false;

	/** Giriş adresi olarak kullanılamayacak kelimeler. */
	private static $yasakli = array(
		'wp-admin', 'wp-login', 'wp-login.php', 'login', 'admin', 'dashboard', 'wp-content', 'wp-includes', 'wp-json', 'feed', 'xmlrpc.php', '404',
		// Saldırı araçlarının ilk denediği, kolay tahmin edilen adresler.
		'giris', 'giris-yap', 'girisyap', 'panel', 'yonetim', 'yonetici', 'yonet', 'admin-panel', 'adminpanel', 'administrator', 'admin1', 'admin123',
		'login1', 'log-in', 'signin', 'sign-in', 'oturum', 'oturum-ac', 'uye-girisi', 'uyegirisi', 'kullanici', 'user', 'users', 'hesap', 'hesabim',
		'my-account', 'account', 'wordpress', 'wp-panel', 'backend', 'portal', 'secure', 'gizli', 'gizli-giris', 'cpanel', 'kontrol', 'kontrol-paneli',
	);

	const SECENEK_ONYUZ = 'erinay_giris_onyuz'; // '1' (varsayılan): ön yüzdeki giriş bağlantıları gizli adresi göstermez.

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi (gizli adresin kendisi hiç gösterilmez). */
	public static function alan_adlari( $l ) {
		$l[ self::SECENEK_ENGEL ] = array( '' => array( __( 'Value', 'puku-toolkit' ), array( '404' => __( 'Show the 404 page', 'puku-toolkit' ), 'anasayfa' => __( 'Send to the home page', 'puku-toolkit' ) ) ) );
		$l[ self::SECENEK_ONYUZ ] = array( '' => array( __( 'Hide login links on the site', 'puku-toolkit' ), array( '1' => __( 'On', 'puku-toolkit' ), '0' => __( 'Off', 'puku-toolkit' ) ) ) );
		return $l;
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_action( 'erinay_modul_acildi_giris-adresi', array( __CLASS__, 'ilk_kurulum' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_erinay_giris_adresi_kaydet', array( __CLASS__, 'kaydet' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );

		// Adres yoksa (henüz kurulmadıysa) veya komut satırındaysak hiçbir şeyi engelleme.
		if ( ! self::adres() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		self::istegi_incele();

		add_action( 'wp_loaded', array( __CLASS__, 'wp_loaded' ), 1 );
		add_filter( 'site_url', array( __CLASS__, 'url_cevir' ), 10, 1 );
		add_filter( 'network_site_url', array( __CLASS__, 'url_cevir' ), 10, 1 );
		add_filter( 'wp_redirect', array( __CLASS__, 'url_cevir' ), 10, 1 );
		add_filter( 'login_url', array( __CLASS__, 'url_cevir' ), 10, 1 );
		add_filter( 'logout_url', array( __CLASS__, 'url_cevir' ), 10, 1 );
		add_filter( 'lostpassword_url', array( __CLASS__, 'url_cevir' ), 10, 1 );
		add_filter( 'register_url', array( __CLASS__, 'url_cevir' ), 10, 1 );
		// Sayfaya basılan giriş bağlantıları (yorum formu, tema "Giriş" bağlantısı, Meta bileşeni) gizli adresi ele vermesin.
		add_filter( 'login_url', array( __CLASS__, 'onyuzde_gizle' ), 20, 1 );
		add_filter( 'lostpassword_url', array( __CLASS__, 'onyuzde_gizle' ), 20, 1 );
		add_filter( 'register_url', array( __CLASS__, 'onyuzde_gizle' ), 20, 1 );
		// WordPress /login ve /admin adreslerini giriş sayfasına yönlendirir; bu gizli adresi ele verir.
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	}

	public static function adres() {
		return (string) get_option( self::SECENEK_ADRES, '' );
	}

	public static function giris_url() {
		$adres = self::adres();
		if ( get_option( 'permalink_structure' ) ) {
			return trailingslashit( home_url( $adres ) );
		}
		return home_url( '/' ) . '?' . $adres;
	}

	/* ---------- İstek yönetimi ---------- */

	/** Gelen adresin gizli giriş adresi olup olmadığını erken aşamada belirler. */
	private static function istegi_incele() {
		global $pagenow;

		$istek    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$yol      = untrailingslashit( (string) wp_parse_url( $istek, PHP_URL_PATH ) );
		$ev_yolu  = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		$adres    = self::adres();

		if ( $yol === $ev_yolu . '/' . $adres || ( $yol === $ev_yolu && Erinay_Yardim::sorgu_var( $adres ) ) ) {
			self::$gizli_istek = true;
			// Gizli adreste WordPress'in kendi wp-login.php dosyası çalıştırılır; çekirdek ve diğer eklentiler bu isteği giriş
			// sayfası olarak tanısın diye $pagenow, wp-login.php'nin kendi değeriyle doldurulur.
			$pagenow = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- yukarıdaki açıklama
		}
	}

	public static function wp_loaded() {
		global $pagenow;

		// Gizli adres: WordPress'in kendi giriş sayfasını burada çalıştır.
		if ( self::$gizli_istek ) {
			// wp-login.php bu değişkenleri global olarak bekler (normalde dosya doğrudan açıldığında tanımsız başlarlar).
			global $error, $interim_login, $action, $user_login;
			$user_login = ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- wp-login.php'nin başlangıç değeri
			$error      = ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- wp-login.php'nin başlangıç değeri
			require_once ABSPATH . 'wp-login.php';
			exit;
		}

		// Eski giriş adresi: yalnızca şifreli yazı formu serbest.
		if ( 'wp-login.php' === $pagenow ) {
			// Şifreli yazı formu wp-login.php?action=postpass adresine gönderilir (eylem adresin sorgusundadır).
			$eylem = Erinay_Yardim::sorgu( 'action' );
			if ( 'postpass' !== $eylem ) {
				self::engelle();
			}
		}

		// Kayıt adresleri: wp-register.php dosyası yok, WordPress onu kayıt sayfasına yönlendirerek gizli adresi ele verir.
		$yol = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
		if ( ! is_user_logged_in() && ( in_array( $pagenow, array( 'wp-signup.php', 'wp-activate.php', 'wp-register.php' ), true ) || preg_match( '#/(wp-register|wp-signup|wp-activate)\.php$#i', $yol ) ) ) {
			self::engelle();
		}

		// Yönetim paneli: giriş yapmamış ziyaretçi WordPress'in yönlendirmesiyle gizli adresi göremesin.
		if ( is_admin() && ! is_user_logged_in() && ! wp_doing_ajax() && ! wp_doing_cron() && 'admin-post.php' !== $pagenow ) {
			self::engelle();
		}
	}

	private static function engelle() {
		nocache_headers();
		if ( 'anasayfa' === get_option( self::SECENEK_ENGEL, '404' ) ) {
			wp_safe_redirect( home_url( '/' ), 302 );
		} else {
			// Var olmayan bir adrese yönlendir, tema kendi 404 sayfasını gösterir.
			wp_safe_redirect( home_url( '/404' ), 302 );
		}
		exit;
	}

	/** wp-login.php geçen her bağlantıyı gizli adrese çevirir (çıkış, şifre sıfırlama, form adresi). */
	public static function url_cevir( $url ) {
		if ( ! is_string( $url ) || false === strpos( $url, 'wp-login.php' ) ) {
			return $url;
		}
		// Yalnızca bu sitenin kendi wp-login.php adresi çevrilir: başka sitenin adresi ya da adresin parametresinde
		// (redirect_to=...) geçen wp-login.php çevrilmez.
		$p = wp_parse_url( $url );
		if ( empty( $p['path'] ) || 'wp-login.php' !== basename( $p['path'] ) ) {
			return $url;
		}
		if ( ! empty( $p['host'] ) ) {
			$bizim = array( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), strtolower( (string) wp_parse_url( site_url(), PHP_URL_HOST ) ) );
			if ( ! in_array( strtolower( $p['host'] ), $bizim, true ) ) {
				return $url;
			}
		}
		// Şifreli yazı formu eski adreste kalır.
		if ( false !== strpos( $url, 'action=postpass' ) ) {
			return $url;
		}
		$parca = explode( '?', $url, 2 );
		$yeni  = self::giris_url();
		if ( isset( $parca[1] ) && '' !== $parca[1] ) {
			$yeni .= ( false === strpos( $yeni, '?' ) ? '?' : '&' ) . $parca[1];
		}
		return $yeni;
	}

	public static function onyuz_gizli() {
		return '0' !== (string) get_option( self::SECENEK_ONYUZ, '1' );
	}

	/**
	 * Giriş yapmamış ziyaretçiye gösterilen sayfalarda giriş/kayıt/şifre bağlantıları gizli adres yerine zararsız bir
	 * adrese gider: WooCommerce varsa "Hesabım" sayfası (orada herkese açık giriş formu vardır), yoksa ana sayfa.
	 * Yalnızca sayfa çizilirken (template_redirect'ten sonra) uygulanır; gizli giriş sayfasının kendisi, yönetim paneli,
	 * giriş yapmış kullanıcılar ve gönderilen e-postalar etkilenmez.
	 */
	public static function onyuzde_gizle( $url ) {
		if ( ! is_string( $url ) || self::$gizli_istek || is_admin() || is_user_logged_in() || ! did_action( 'template_redirect' ) || ! self::onyuz_gizli() ) {
			return $url;
		}
		if ( false === strpos( $url, self::giris_url() ) ) {
			return $url;
		}
		$hesabim = function_exists( 'wc_get_page_permalink' ) && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'myaccount' ) > 0 ? wc_get_page_permalink( 'myaccount' ) : '';
		return $hesabim ? $hesabim : home_url( '/' );
	}

	/* ---------- Kurulum ve ayarlar ---------- */

	/** Modül ilk açıldığında tahmin edilmesi zor bir adres üretir ve yöneticiye mail atar. */
	public static function ilk_kurulum() {
		if ( self::adres() ) {
			return;
		}
		$adres = 'giris-' . strtolower( wp_generate_password( 6, false, false ) );
		update_option( self::SECENEK_ADRES, $adres, true );
		self::mail_gonder( $adres );
	}

	private static function mail_gonder( $adres ) {
		$kullanici = wp_get_current_user();
		if ( ! $kullanici || ! $kullanici->user_email ) {
			return false;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$konu  = sprintf( __( '[%s] Your new login address', 'puku-toolkit' ), $site );
		$metin = sprintf(
			/* translators: 1: user name, 2: site name, 3: new login URL */
			__( "Hello %1\$s,\n\nThe dashboard login address of %2\$s has changed.\n\nNew login address:\n%3\$s\n\nKeep this email. The old wp-login.php and wp-admin addresses are now closed to visitors who are not logged in.\n\nIf you forget the address: in your hosting file manager, add the line\ndefine( 'ERINAY_GUVENLI_MOD', true );\nto wp-config.php and the old address comes back.\n\nPuku", 'puku-toolkit' ),
			$kullanici->display_name,
			$site,
			self::giris_url()
		);
		// Hosting mail() fonksiyonunu kapatmışsa (Mail modülü de kapalıysa) wp_mail Error fırlatır; ayar kaydı yarıda kalmasın.
		try {
			return wp_mail( $kullanici->user_email, $konu, $metin );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Hide Login URL', 'puku-toolkit' ), __( 'Login address', 'puku-toolkit' ), Erinay_Pano::YETKI, self::AYAR_SAYFASI, array( __CLASS__, 'ayar_sayfasi' ) );
	}

	public static function kutucuk( $k ) {
		if ( self::adres() ) {
			$k[] = array(
				'etiket' => __( 'Login address', 'puku-toolkit' ),
				'deger'  => '/' . self::adres(),
				'ikon'   => 'dashicons-lock',
				'ton'    => 'iyi',
				'alt'    => __( 'Hidden', 'puku-toolkit' ),
				'link'   => admin_url( 'admin.php?page=' . self::AYAR_SAYFASI ),
			);
		}
		return $k;
	}

	/** Adres kuralları: küçük harf, rakam, tire; 4-40 karakter; yasaklı kelime veya mevcut sayfa olamaz. */
	private static function adres_hatasi( $adres ) {
		if ( ! preg_match( '/^[a-z0-9-]{4,40}$/', $adres ) ) {
			return __( 'The address must be 4-40 characters; use only lowercase letters, numbers and hyphens.', 'puku-toolkit' );
		}
		if ( in_array( $adres, self::$yasakli, true ) ) {
			return __( 'Anyone could guess this address; choose a different one.', 'puku-toolkit' );
		}
		$var = get_posts(
			array(
				'name'           => $adres,
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $var || term_exists( $adres ) ) {
			return __( 'A page, post or category with this name already exists on the site; choose a different address.', 'puku-toolkit' );
		}
		return '';
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_giris_adresi' );

		$adres = isset( $_POST['adres'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $_POST['adres'] ) ) ) ) : '';
		$engel = isset( $_POST['engel'] ) && 'anasayfa' === $_POST['engel'] ? 'anasayfa' : '404';
		$geri  = admin_url( 'admin.php?page=' . self::AYAR_SAYFASI );

		update_option( self::SECENEK_ENGEL, $engel, true );
		update_option( self::SECENEK_ONYUZ, empty( $_POST['onyuz'] ) ? '0' : '1', true );

		if ( $adres !== self::adres() ) {
			$hata = self::adres_hatasi( $adres );
			if ( $hata ) {
				set_transient( 'erinay_giris_hata_' . get_current_user_id(), $hata, 60 );
				wp_safe_redirect( add_query_arg( 'durum', 'hata', $geri ) );
				exit;
			}
			update_option( self::SECENEK_ADRES, $adres, true );
			if ( ! empty( $_POST['mail'] ) ) {
				self::mail_gonder( $adres );
			}
			wp_safe_redirect( add_query_arg( 'durum', 'degisti', $geri ) );
			exit;
		}
		wp_safe_redirect( add_query_arg( 'durum', 'kaydedildi', $geri ) );
		exit;
	}

	public static function ayar_sayfasi() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$durum = Erinay_Yardim::sorgu( 'durum' );
		$engel = get_option( self::SECENEK_ENGEL, '404' );
		$onek  = get_option( 'permalink_structure' ) ? trailingslashit( home_url() ) : home_url( '/' ) . '?';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Hide login URL', 'puku-toolkit' ); ?></h1>

			<?php if ( 'degisti' === $durum ) : ?>
				<div class="notice notice-success"><p><strong><?php esc_html_e( 'The login address has changed.', 'puku-toolkit' ); ?></strong> <?php esc_html_e( 'Write this address down:', 'puku-toolkit' ); ?> <code><?php echo esc_html( self::giris_url() ); ?></code></p></div>
			<?php elseif ( 'kaydedildi' === $durum ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Settings saved.', 'puku-toolkit' ); ?></p></div>
			<?php elseif ( 'hata' === $durum ) : ?>
				<?php $hata = get_transient( 'erinay_giris_hata_' . get_current_user_id() ); ?>
				<div class="notice notice-error"><p><?php echo esc_html( $hata ? $hata : __( 'The address could not be saved.', 'puku-toolkit' ) ); ?></p></div>
			<?php endif; ?>

			<div class="card" style="max-width:640px">
				<h2 style="margin-top:0"><?php esc_html_e( 'Current login address', 'puku-toolkit' ); ?></h2>
				<p><a href="<?php echo esc_url( self::giris_url() ); ?>"><code style="font-size:14px"><?php echo esc_html( self::giris_url() ); ?></code></a></p>
				<p class="description"><?php echo wp_kses_post( __( 'The old <code>wp-login.php</code> and <code>wp-admin</code> addresses are closed to visitors who are not logged in.', 'puku-toolkit' ) ); ?></p>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="erinay_giris_adresi_kaydet">
				<?php wp_nonce_field( 'erinay_giris_adresi' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="erinay-adres"><?php esc_html_e( 'New login address', 'puku-toolkit' ); ?></label></th>
						<td>
							<code><?php echo esc_html( $onek ); ?></code>
							<input name="adres" id="erinay-adres" type="text" class="regular-text" value="<?php echo esc_attr( self::adres() ); ?>" pattern="[a-z0-9\-]{4,40}" required>
							<p class="description"><?php esc_html_e( 'Lowercase letters, numbers and hyphens; 4-40 characters. Guessable addresses such as "login" or "admin" are not accepted.', 'puku-toolkit' ); ?></p>
							<label><input type="checkbox" name="mail" value="1" checked> <?php esc_html_e( 'Send the new address to my email', 'puku-toolkit' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Visitors to the old address', 'puku-toolkit' ); ?></th>
						<td>
							<label><input type="radio" name="engel" value="404" <?php checked( $engel, '404' ); ?>> <?php esc_html_e( 'Go to the Not Found (404) page', 'puku-toolkit' ); ?></label><br>
							<label><input type="radio" name="engel" value="anasayfa" <?php checked( $engel, 'anasayfa' ); ?>> <?php esc_html_e( 'Go to the home page', 'puku-toolkit' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Login links on the site', 'puku-toolkit' ); ?></th>
						<td>
							<label><input type="checkbox" name="onyuz" value="1" <?php checked( self::onyuz_gizli() ); ?>> <?php esc_html_e( 'Login links shown to visitors should not reveal the hidden address', 'puku-toolkit' ); ?></label>
							<p class="description"><?php esc_html_e( 'The "log in" link in the comment form or your theme\'s "Login" link shows the hidden address to everyone. When this is on, those links take visitors to the shop\'s "My account" page (or the home page without WooCommerce). Turn it off if your members log in through the hidden address.', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
			</form>

			<div class="card" style="max-width:640px;border-left:4px solid #dba617">
				<h2 style="margin-top:0"><?php esc_html_e( 'If you forget the address', 'puku-toolkit' ); ?></h2>
				<p><?php echo wp_kses_post( __( 'Open <code>wp-config.php</code> in your hosting file manager and add this above the <code>/* That\'s all, stop editing! */</code> line:', 'puku-toolkit' ) ); ?></p>
				<p><code>define( 'ERINAY_GUVENLI_MOD', true );</code></p>
				<p><?php echo wp_kses_post( __( 'All Puku modules stop and the old <code>wp-login.php</code> address comes back. Delete the line after you log in.', 'puku-toolkit' ) ); ?></p>
			</div>
		</div>
		<?php
	}
}

Erinay_Giris_Adresi::baslat();
