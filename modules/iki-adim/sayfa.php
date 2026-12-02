<?php
/**
 * İki adımlı doğrulama: Erinay ayar sayfası, herkesin kendi kurulum sayfası (Kullanıcılar / Profil altında),
 * kullanıcı düzenleme ekranında durum ve sıfırlama.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Iki_Adim_Sayfa {

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'admin_notices', array( __CLASS__, 'uyari' ) );
		add_action( 'admin_post_erinay_iki_adim_kaydet', array( __CLASS__, 'kaydet' ) );
		add_action( 'admin_post_erinay_2fa_kur', array( __CLASS__, 'kur' ) );
		add_action( 'admin_post_erinay_2fa_islem', array( __CLASS__, 'hesap_islemi' ) );
		add_action( 'admin_post_erinay_2fa_sifirla', array( __CLASS__, 'sifirla' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'profil_bolumu' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profil_bolumu' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Two-Step Verification', 'puku-toolkit' ), __( 'Two-step verification', 'puku-toolkit' ), Erinay_Pano::YETKI, Erinay_Iki_Adim::AYAR_SAYFASI, array( __CLASS__, 'ayar_sayfasi' ) );
		add_users_page( __( 'Two-step verification', 'puku-toolkit' ), __( 'Two-step verification', 'puku-toolkit' ), 'read', Erinay_Iki_Adim::PROFIL_SAYFA, array( __CLASS__, 'profil_sayfasi' ) );
	}

	public static function dosyalar( $hook ) {
		$sayfa = Erinay_Yardim::sorgu( 'page' );
		if ( Erinay_Iki_Adim::PROFIL_SAYFA === $sayfa ) {
			$kur = 'uygulama' === Erinay_Yardim::sorgu( 'kur' );
			Erinay_Iki_Adim_Giris::ortak_dosyalar( array(), $kur );
		} elseif ( Erinay_Iki_Adim::AYAR_SAYFASI === $sayfa ) {
			Erinay_Iki_Adim_Giris::ortak_dosyalar( array(), false );
		}
	}

	/**
	 * Profil sayfası adresi. Durum değiştiren adımlar (kurulumu başlatma, e-posta kodu gönderme, yedek kodları bir kez
	 * gösterme) nonce'lu bağlantıyla açılır; nonce profil_sayfasi() içinde doğrulanır.
	 */
	private static function profil_url( $arg = array() ) {
		if ( isset( $arg['kur'] ) ) {
			$arg['_pkn'] = wp_create_nonce( 'erinay_2fa_kur_' . $arg['kur'] );
		} elseif ( isset( $arg['kodlar'] ) ) {
			$arg['_pkn'] = wp_create_nonce( 'erinay_2fa_kodlar' );
		}
		return add_query_arg( $arg, admin_url( ( current_user_can( 'edit_users' ) ? 'users.php' : 'profile.php' ) . '?page=' . Erinay_Iki_Adim::PROFIL_SAYFA ) );
	}

	private static function ayar_url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . Erinay_Iki_Adim::AYAR_SAYFASI ) );
	}

	/** Zorunlu olup kurmamış kişiye ve yedek kodu azalan kişiye panelde uyarı. */
	public static function uyari() {
		$u = wp_get_current_user();
		if ( ! $u->exists() ) {
			return;
		}
		$sayfa = Erinay_Yardim::sorgu( 'page' );
		if ( Erinay_Iki_Adim::PROFIL_SAYFA === $sayfa ) {
			return;
		}
		$durum = Erinay_Iki_Adim::durum( $u );
		if ( 'kurulmali' === $durum ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a> %s</p></div>',
				esc_html__( 'Two-step verification is required for your account.', 'puku-toolkit' ),
				esc_html__( 'If you do not set it up, setup will be asked at your next login.', 'puku-toolkit' ),
				esc_url( self::profil_url() ),
				esc_html__( 'Set it up now', 'puku-toolkit' ),
				esc_html__( '(2 minutes).', 'puku-toolkit' )
			);
		} elseif ( 'acik' === $durum && Erinay_Iki_Adim::yedek_sayisi( $u->ID ) < 3 ) {
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a>.</p></div>',
				/* translators: %d: number of codes left */
				esc_html( sprintf( _n( 'You are running low on two-step verification backup codes (%d left).', 'You are running low on two-step verification backup codes (%d left).', (int) Erinay_Iki_Adim::yedek_sayisi( $u->ID ), 'puku-toolkit' ), (int) Erinay_Iki_Adim::yedek_sayisi( $u->ID ) ) ),
				esc_url( self::profil_url() ),
				esc_html__( 'Get new codes', 'puku-toolkit' )
			);
		}
	}

	/* ---------- Erinay ayar sayfası ---------- */

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_iki_adim_kaydet' );
		$roller  = array_keys( wp_roles()->get_names() );
		$secilen = isset( $_POST['roller'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['roller'] ) ) : array();
		$gun     = isset( $_POST['hatirla'] ) ? (int) $_POST['hatirla'] : 30;
		$a       = array(
			'roller'  => array_values( array_intersect( $secilen, $roller ) ),
			'hatirla' => in_array( $gun, array( 0, 7, 14, 30, 60, 90 ), true ) ? $gun : 30,
			'eposta'  => empty( $_POST['eposta'] ) ? 0 : 1,
		);
		update_option( Erinay_Iki_Adim::SECENEK, $a, true );
		wp_safe_redirect( self::ayar_url( array( 'durum' => 'kaydedildi' ) ) );
		exit;
	}

	public static function sifirla() {
		$uid = isset( $_REQUEST['user'] ) ? (int) $_REQUEST['user'] : 0;
		if ( ! current_user_can( Erinay_Pano::YETKI ) || ! current_user_can( 'edit_user', $uid ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_2fa_sifirla_' . $uid );
		if ( get_current_user_id() === $uid ) {
			wp_die( esc_html__( 'Manage your own account from your Two-step verification page.', 'puku-toolkit' ) );
		}
		Erinay_Iki_Adim::sifirla( $uid, 'yonetici' );
		$geri = isset( $_REQUEST['geri'] ) && 'profil' === $_REQUEST['geri'] ? add_query_arg( 'erinay_2fa', 'sifirlandi', get_edit_user_link( $uid ) ) : self::ayar_url( array( 'durum' => 'sifirlandi' ) );
		wp_safe_redirect( $geri );
		exit;
	}

	private static function sifirla_url( $uid, $geri = '' ) {
		$url = add_query_arg( array( 'action' => 'erinay_2fa_sifirla', 'user' => $uid ), admin_url( 'admin-post.php' ) );
		if ( $geri ) {
			$url = add_query_arg( 'geri', $geri, $url );
		}
		return wp_nonce_url( $url, 'erinay_2fa_sifirla_' . $uid );
	}

	public static function ayar_sayfasi() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a      = Erinay_Iki_Adim::ayar();
		$durum  = Erinay_Yardim::sorgu( 'durum' );
		$ben    = wp_get_current_user();
		$mail_bozuk = class_exists( 'Erinay_Mail' ) && method_exists( 'Erinay_Mail', 'mail_calisiyor_mu' ) && ! Erinay_Mail::mail_calisiyor_mu();
		$mesajlar = array(
			'kaydedildi' => __( 'Settings saved.', 'puku-toolkit' ),
			'sifirlandi' => __( 'Two-step verification was reset. The person will log in with just the password next time; if it is required, they will be asked to set it up again. An information email was sent to the administrators.', 'puku-toolkit' ),
		);
		?>
		<div class="wrap eia-ayar">
			<h1><?php esc_html_e( 'Two-step verification', 'puku-toolkit' ); ?></h1>
			<?php if ( isset( $mesajlar[ $durum ] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $mesajlar[ $durum ] ); ?></p></div>
			<?php endif; ?>

			<div class="card eia-kart">
				<h2><?php esc_html_e( 'Your account', 'puku-toolkit' ); ?></h2>
				<?php self::durum_satiri( $ben ); ?>
				<p><a class="button button-primary" href="<?php echo esc_url( self::profil_url() ); ?>"><?php echo esc_html( Erinay_Iki_Adim::yontem( $ben->ID ) ? __( 'Manage my account', 'puku-toolkit' ) : __( 'Set it up now', 'puku-toolkit' ) ); ?></a></p>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="erinay_iki_adim_kaydet">
				<?php wp_nonce_field( 'erinay_iki_adim_kaydet' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Required for', 'puku-toolkit' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( wp_roles()->get_names() as $rol => $ad ) : ?>
									<label style="display:inline-block;min-width:160px;margin:0 0 6px"><input type="checkbox" name="roller[]" value="<?php echo esc_attr( $rol ); ?>" <?php checked( in_array( $rol, $a['roller'], true ) ); ?>> <?php echo esc_html( translate_user_role( $ad ) ); ?></label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'People in the selected roles cannot enter the dashboard without setting it up; the setup screen opens at their first login. Others can turn it on from their own profile if they want. Do not select WooCommerce customers (the Customer role).', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="eia-hatirla"><?php esc_html_e( 'Remember the device', 'puku-toolkit' ); ?></label></th>
						<td>
							<select name="hatirla" id="eia-hatirla">
								<option value="0" <?php selected( 0, (int) $a['hatirla'] ); ?>><?php esc_html_e( 'Off (code at every login)', 'puku-toolkit' ); ?></option>
								<?php foreach ( array( 7, 14, 30, 60, 90 ) as $g ) : ?>
									<option value="<?php echo (int) $g; ?>" <?php selected( $g, (int) $a['hatirla'] ); ?>><?php /* translators: %d: number of days */ echo esc_html( sprintf( _n( '%d day', '%d days', $g, 'puku-toolkit' ), $g ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'If "Remember this device" is ticked on the code screen, no code is asked in that browser for this period. Remembered devices are forgotten when the password changes.', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Code by email', 'puku-toolkit' ); ?></th>
						<td>
							<label><input type="checkbox" name="eposta" value="1" <?php checked( $a['eposta'] ); ?>> <?php esc_html_e( 'People who cannot install a phone app can get the code by email', 'puku-toolkit' ); ?></label>
							<p class="description"><?php esc_html_e( 'It is easy but weaker than a phone app: if the email account is taken over, there is no protection left. When on, the code screen also shows a "Send a code to my email" option.', 'puku-toolkit' ); ?><?php echo $mail_bozuk ? ' <strong>' . esc_html__( 'Email is not working on this site right now; do not turn this on.', 'puku-toolkit' ) . '</strong>' : ' ' . esc_html__( 'Before turning it on, make sure the site can send email.', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Accounts', 'puku-toolkit' ); ?></h2>
			<?php self::hesap_tablosu(); ?>

			<div class="card eia-kart eia-kurtarma">
				<h2><?php esc_html_e( 'If someone loses their phone and backup codes', 'puku-toolkit' ); ?></h2>
				<ol>
					<li><?php echo wp_kses( __( 'Another administrator presses <strong>Reset</strong> in the list above. The person logs in with just the password next time and sets it up again.', 'puku-toolkit' ), array( 'strong' => array() ) ); ?></li>
					<li><?php /* translators: 1: uploads folder, 2: file name */ printf( esc_html__( 'If no administrator can log in: in your hosting file manager, create a file named %2$s in the %1$s folder and write the username (or email) in it. The account is reset the moment that person logs in, the file deletes itself and the administrators get an email.', 'puku-toolkit' ), '<code>' . esc_html( Erinay_Iki_Adim::acil_klasor() ) . '</code>', '<code>' . esc_html( Erinay_Iki_Adim::ACIL_DOSYA ) . '</code>' ); ?></li>
					<li><?php esc_html_e( 'If the site is connected to an AI app with Puku Connect, it can be reset from there too.', 'puku-toolkit' ); ?></li>
				</ol>
				<p class="description"><?php esc_html_e( 'Someone who steals the password cannot use any of these ways: they need either another administrator or hosting access.', 'puku-toolkit' ); ?></p>
			</div>
		</div>
		<?php
	}

	private static function durum_satiri( $u ) {
		$y = Erinay_Iki_Adim::yontem( $u->ID );
		if ( $y ) {
			$yedek = (int) Erinay_Iki_Adim::yedek_sayisi( $u->ID );
			$cihaz = (int) Erinay_Iki_Adim::cihaz_sayisi( $u->ID );
			printf(
				'<p><span class="eia-rozet eia-rozet-acik">%s</span> %s · %s · %s</p>',
				esc_html__( 'On', 'puku-toolkit' ),
				esc_html( 'uygulama' === $y ? __( 'Phone app', 'puku-toolkit' ) : __( 'Email code', 'puku-toolkit' ) ),
				/* translators: %d: number of backup codes */
				esc_html( sprintf( _n( '%d backup code', '%d backup codes', $yedek, 'puku-toolkit' ), $yedek ) ),
				/* translators: %d: number of remembered devices */
				esc_html( sprintf( _n( '%d remembered device', '%d remembered devices', $cihaz, 'puku-toolkit' ), $cihaz ) )
			);
		} elseif ( Erinay_Iki_Adim::zorunlu_mu( $u ) ) {
			echo '<p><span class="eia-rozet eia-rozet-uyari">' . esc_html__( 'Not set up', 'puku-toolkit' ) . '</span> ' . esc_html__( 'Required for this account; setup will be asked at the next login.', 'puku-toolkit' ) . '</p>';
		} else {
			echo '<p><span class="eia-rozet">' . esc_html__( 'Off', 'puku-toolkit' ) . '</span> ' . esc_html__( 'Optional.', 'puku-toolkit' ) . '</p>';
		}
	}

	private static function hesap_tablosu() {
		$liste = Erinay_Iki_Adim::kapsam_kullanicilari();
		if ( ! $liste ) {
			echo '<p>' . esc_html__( 'Nobody is in the required roles, and nobody has turned it on themselves.', 'puku-toolkit' ) . '</p>';
			return;
		}
		$ben = get_current_user_id();
		?>
		<table class="widefat striped eia-tablo">
			<thead><tr><th><?php esc_html_e( 'User', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Role', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Status', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Backup codes', 'puku-toolkit' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $liste as $u ) : ?>
				<?php
				$y   = Erinay_Iki_Adim::yontem( $u->ID );
				$zor = Erinay_Iki_Adim::zorunlu_mu( $u );
				$rol = array();
				foreach ( (array) $u->roles as $r ) {
					$ad    = wp_roles()->get_names();
					$rol[] = isset( $ad[ $r ] ) ? translate_user_role( $ad[ $r ] ) : $r;
				}
				?>
				<tr>
					<td><strong><?php echo esc_html( $u->display_name ); ?></strong><br><span class="description"><?php echo esc_html( $u->user_login ); ?></span><?php echo $u->ID === $ben ? ' <em>' . esc_html__( '(you)', 'puku-toolkit' ) . '</em>' : ''; ?></td>
					<td><?php echo esc_html( implode( ', ', $rol ) ); ?></td>
					<td>
						<?php if ( $y ) : ?>
							<span class="eia-rozet eia-rozet-acik"><?php esc_html_e( 'On', 'puku-toolkit' ); ?></span> <?php echo esc_html( 'uygulama' === $y ? __( 'app', 'puku-toolkit' ) : __( 'email', 'puku-toolkit' ) ); ?>
						<?php elseif ( $zor ) : ?>
							<span class="eia-rozet eia-rozet-uyari"><?php esc_html_e( 'Not set up', 'puku-toolkit' ); ?></span>
						<?php else : ?>
							<span class="eia-rozet"><?php esc_html_e( 'Off', 'puku-toolkit' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo $y ? (int) Erinay_Iki_Adim::yedek_sayisi( $u->ID ) : '–'; ?></td>
					<td>
						<?php if ( $y && $u->ID !== $ben && current_user_can( 'edit_user', $u->ID ) ) : ?>
							<a class="button button-small" href="<?php echo esc_url( self::sifirla_url( $u->ID ) ); ?>" onclick="return confirm('<?php /* translators: %s: person name */ echo esc_js( sprintf( __( 'Reset two-step verification for %s? The person will log in with just the password next time.', 'puku-toolkit' ), $u->display_name ) ); ?>')"><?php esc_html_e( 'Reset', 'puku-toolkit' ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/* ---------- Kullanıcı düzenleme ekranı ---------- */

	public static function profil_bolumu( $u ) {
		if ( ! $u instanceof WP_User ) {
			return;
		}
		$kendi = get_current_user_id() === $u->ID;
		if ( 'sifirlandi' === Erinay_Yardim::sorgu( 'erinay_2fa' ) ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Two-step verification was reset.', 'puku-toolkit' ) . '</p></div>';
		}
		?>
		<h2 id="iki-adimli-dogrulama"><?php esc_html_e( 'Two-step verification', 'puku-toolkit' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'puku-toolkit' ); ?></th>
				<td>
					<?php self::durum_satiri( $u ); ?>
					<?php if ( $kendi ) : ?>
						<a class="button" href="<?php echo esc_url( self::profil_url() ); ?>"><?php echo esc_html( Erinay_Iki_Adim::yontem( $u->ID ) ? __( 'Manage', 'puku-toolkit' ) : __( 'Set up', 'puku-toolkit' ) ); ?></a>
					<?php elseif ( Erinay_Iki_Adim::yontem( $u->ID ) && current_user_can( Erinay_Pano::YETKI ) ) : ?>
						<a class="button" href="<?php echo esc_url( self::sifirla_url( $u->ID, 'profil' ) ); ?>" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Reset two-step verification? The person will log in with just the password next time.', 'puku-toolkit' ) ) ); ?>)"><?php esc_html_e( 'Reset', 'puku-toolkit' ); ?></a>
						<p class="description"><?php esc_html_e( 'Use this if they lost their phone and backup codes. The administrators get an information email.', 'puku-toolkit' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/* ---------- Kişinin kendi sayfası ---------- */

	private static function git( $arg ) {
		wp_safe_redirect( self::profil_url( $arg ) );
		exit;
	}

	/** Panelden kurulum: anahtar 30 dakika saklanır, kod doğrulanınca açılır. */
	private static function kurulum( $uid, $tur, $yenile = false ) {
		$k = get_user_meta( $uid, Erinay_Iki_Adim::M_KURULUM, true );
		if ( $yenile || ! is_array( $k ) || $tur !== $k['tur'] || time() - (int) $k['z'] > 1800 ) {
			$k = array( 'tur' => $tur, 'z' => time(), 'deneme' => 0 );
			if ( 'uygulama' === $tur ) {
				$k['g'] = Erinay_Iki_Adim::sifrele( Erinay_Iki_Adim::yeni_gizli() );
			}
			update_user_meta( $uid, Erinay_Iki_Adim::M_KURULUM, $k );
		}
		return $k;
	}

	private static function eposta_kodu_gonder( $u, &$k ) {
		$kod      = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		$k['ek']  = wp_hash_password( $kod );
		$k['ez']  = time();
		update_user_meta( $u->ID, Erinay_Iki_Adim::M_KURULUM, $k );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		try {
			/* translators: %s: site name */
			return wp_mail( $u->user_email, sprintf( __( '[%s] Your verification code', 'puku-toolkit' ), $site ), sprintf( /* translators: 1: name, 2: code */ __( "Hello %1\$s,\n\nYour code to turn on two-step verification by email:\n\n    %2\$s\n\nThe code is valid for 10 minutes.\n\nPuku", 'puku-toolkit' ), $u->display_name, $kod ) );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	public static function kur() {
		$u = wp_get_current_user();
		if ( ! $u->exists() ) {
			wp_die( esc_html__( 'Please log in.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_2fa_kur' );
		$tur = isset( $_POST['tur'] ) && 'eposta' === $_POST['tur'] ? 'eposta' : 'uygulama';
		if ( 'eposta' === $tur && ! Erinay_Iki_Adim::eposta_izinli() ) {
			self::git( array( 'hata' => 'eposta_kapali' ) );
		}
		// Açıkken yeni telefona geçiş: şifre istenir (açık bırakılmış oturumla telefon değiştirilemesin).
		if ( Erinay_Iki_Adim::yontem( $u->ID ) && ! isset( $_POST['tekrar'] ) ) {
			$sifre = isset( $_POST['sifre'] ) ? (string) wp_unslash( $_POST['sifre'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- şifre olduğu gibi wp_check_password()'e gider (temizlemek şifreyi bozar); saklanmaz, basılmaz
			if ( ! wp_check_password( $sifre, $u->user_pass, $u->ID ) ) {
				self::git( array( 'kur' => $tur, 'hata' => 'sifre' ) );
			}
		}
		$k   = self::kurulum( $u->ID, $tur );
		$kod = isset( $_POST['kod'] ) ? sanitize_text_field( wp_unslash( $_POST['kod'] ) ) : '';

		if ( isset( $_POST['tekrar'] ) && 'eposta' === $tur ) {
			if ( ! empty( $k['ez'] ) && time() - (int) $k['ez'] < 60 ) {
				self::git( array( 'kur' => 'eposta', 'hata' => 'bekle' ) );
			}
			self::git( array( 'kur' => 'eposta', 'bilgi' => self::eposta_kodu_gonder( $u, $k ) ? 'gonderildi' : 'gitmedi' ) );
		}

		$k['deneme'] = (int) $k['deneme'] + 1;
		update_user_meta( $u->ID, Erinay_Iki_Adim::M_KURULUM, $k );
		if ( $k['deneme'] > 10 ) {
			delete_user_meta( $u->ID, Erinay_Iki_Adim::M_KURULUM );
			self::git( array( 'hata' => 'cok' ) );
		}

		$ok = false;
		if ( 'uygulama' === $tur ) {
			$gizli = Erinay_Iki_Adim::coz( $k['g'] );
			$ok    = '' !== $gizli && false !== Erinay_Iki_Adim::totp_dogrula( $gizli, $kod );
		} else {
			$temiz = preg_replace( '/\D/', '', $kod );
			$ok    = ! empty( $k['ek'] ) && time() - (int) $k['ez'] <= 600 && 6 === strlen( $temiz ) && wp_check_password( $temiz, $k['ek'] );
		}
		if ( ! $ok ) {
			self::git( array( 'kur' => $tur, 'hata' => 'kod' ) );
		}
		$kodlar = Erinay_Iki_Adim::ac( $u->ID, $tur, 'uygulama' === $tur ? $gizli : '' );
		self::kodlari_sakla( $u->ID, $kodlar );
		self::git( array( 'kodlar' => 1 ) );
	}

	/** Yeni yedek kodlar bir kez gösterilmek üzere 10 dakika şifreli saklanır. */
	private static function kodlari_sakla( $uid, $kodlar ) {
		set_transient( 'erinay_2fa_goster_' . $uid, Erinay_Iki_Adim::sifrele( wp_json_encode( $kodlar ) ), 10 * MINUTE_IN_SECONDS );
	}

	/** Kapatma, yeni yedek kodlar, cihazları unutma. Kapatma ve yeni kod için şifre istenir. */
	public static function hesap_islemi() {
		$u = wp_get_current_user();
		if ( ! $u->exists() ) {
			wp_die( esc_html__( 'Please log in.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_2fa_islem' );
		$islem = isset( $_POST['islem'] ) ? sanitize_key( wp_unslash( $_POST['islem'] ) ) : '';
		if ( 'cihaz' === $islem ) {
			Erinay_Iki_Adim::cihazlari_unut( $u->ID );
			self::git( array( 'bilgi' => 'cihaz' ) );
		}
		$sifre = isset( $_POST['sifre'] ) ? (string) wp_unslash( $_POST['sifre'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- şifre olduğu gibi wp_check_password()'e gider (temizlemek şifreyi bozar); saklanmaz, basılmaz
		if ( ! wp_check_password( $sifre, $u->user_pass, $u->ID ) ) {
			self::git( array( 'hata' => 'sifre' ) );
		}
		if ( 'yedek' === $islem && Erinay_Iki_Adim::yontem( $u->ID ) ) {
			self::kodlari_sakla( $u->ID, Erinay_Iki_Adim::yedek_uret( $u->ID ) );
			self::git( array( 'kodlar' => 1 ) );
		}
		if ( 'kapat' === $islem ) {
			if ( Erinay_Iki_Adim::zorunlu_mu( $u ) ) {
				self::git( array( 'hata' => 'zorunlu' ) );
			}
			Erinay_Iki_Adim::kapat( $u->ID );
			self::git( array( 'bilgi' => 'kapandi' ) );
		}
		self::git( array() );
	}

	public static function profil_sayfasi() {
		$u = wp_get_current_user();
		if ( ! $u->exists() ) {
			return;
		}
		$y      = Erinay_Iki_Adim::yontem( $u->ID );
		$pkn    = Erinay_Yardim::sorgu( '_pkn' );
		$kur    = Erinay_Yardim::sorgu( 'kur' );
		// Kurulum adımı (e-posta kodu gönderir, kurulum anahtarı üretir) yalnız geçerli nonce'la açılır.
		if ( '' !== $kur && ! wp_verify_nonce( $pkn, 'erinay_2fa_kur_' . $kur ) ) {
			$kur = '';
		}
		// Yedek kodlar bir kez gösterilir; bu da yalnız geçerli nonce'la olur.
		$kodlar = Erinay_Yardim::sorgu( 'kodlar' ) && wp_verify_nonce( $pkn, 'erinay_2fa_kodlar' );
		// Aşağıdaki ikisi yalnız sabit listeden bildirim metni seçer; hiçbir şey değiştirmez.
		$hata  = Erinay_Yardim::sorgu( 'hata' );
		$bilgi = Erinay_Yardim::sorgu( 'bilgi' );
		$hatalar = array(
			'kod'          => __( 'The code did not match. Enter the current code; your phone\'s clock must be set automatically.', 'puku-toolkit' ),
			'sifre'        => __( 'Wrong password.', 'puku-toolkit' ),
			'zorunlu'      => __( 'Two-step verification is required for your role and cannot be turned off.', 'puku-toolkit' ),
			'cok'          => __( 'Too many wrong attempts. Start the setup again.', 'puku-toolkit' ),
			'bekle'        => __( 'Wait a minute before asking for a new code.', 'puku-toolkit' ),
			'eposta_kapali' => __( 'Codes by email are turned off on this site.', 'puku-toolkit' ),
		);
		$bilgiler = array(
			'cihaz'      => __( 'Remembered devices were forgotten. A code will be asked at the next login.', 'puku-toolkit' ),
			'kapandi'    => __( 'Two-step verification was turned off.', 'puku-toolkit' ),
			'gonderildi' => __( 'The code was sent to your email address.', 'puku-toolkit' ),
			'gitmedi'    => __( 'The code email could not be sent. Check the site\'s mail settings or set it up with a phone app.', 'puku-toolkit' ),
		);
		?>
		<div class="wrap eia-ayar eia-profil">
			<h1><?php esc_html_e( 'Two-step verification', 'puku-toolkit' ); ?></h1>
			<?php if ( isset( $hatalar[ $hata ] ) ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $hatalar[ $hata ] ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $bilgiler[ $bilgi ] ) ) : ?>
				<div class="notice <?php echo 'gitmedi' === $bilgi ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html( $bilgiler[ $bilgi ] ); ?></p></div>
			<?php endif; ?>
			<?php
			$goster = get_transient( 'erinay_2fa_goster_' . $u->ID );
			if ( $kodlar && $goster ) {
				delete_transient( 'erinay_2fa_goster_' . $u->ID );
				self::kodlar_karti( json_decode( Erinay_Iki_Adim::coz( $goster ), true ) );
			} elseif ( 'uygulama' === $kur ) {
				self::kurulum_karti( $u );
			} elseif ( ! $y && 'eposta' === $kur && Erinay_Iki_Adim::eposta_izinli() ) {
				self::eposta_karti( $u, $bilgi );
			} elseif ( ! $y ) {
				self::baslangic_karti( $u );
			} else {
				self::yonetim_karti( $u, $y );
			}
			?>
		</div>
		<?php
	}

	private static function baslangic_karti( $u ) {
		?>
		<div class="card eia-kart">
			<h2><span class="dashicons dashicons-shield" aria-hidden="true"></span> <?php esc_html_e( 'Protect your account', 'puku-toolkit' ); ?></h2>
			<p><?php esc_html_e( 'When it is on, after your password you are asked for the 6-digit code from the app on your phone. Even if your password is stolen, nobody can log in without your phone.', 'puku-toolkit' ); ?></p>
			<?php if ( Erinay_Iki_Adim::zorunlu_mu( $u ) ) : ?>
				<p><strong><?php esc_html_e( 'Required for your role.', 'puku-toolkit' ); ?></strong> <?php esc_html_e( 'If you do not set it up now, setup will be asked at your next login.', 'puku-toolkit' ); ?></p>
			<?php endif; ?>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::profil_url( array( 'kur' => 'uygulama' ) ) ); ?>"><?php esc_html_e( 'Set up with a phone app (recommended)', 'puku-toolkit' ); ?></a>
				<?php if ( Erinay_Iki_Adim::eposta_izinli() && is_email( $u->user_email ) ) : ?>
					<a class="button" href="<?php echo esc_url( self::profil_url( array( 'kur' => 'eposta' ) ) ); ?>"><?php esc_html_e( 'Set up by email', 'puku-toolkit' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	private static function kod_formu( $tur, $dugme ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eia-kod-formu">
			<input type="hidden" name="action" value="erinay_2fa_kur">
			<input type="hidden" name="tur" value="<?php echo esc_attr( $tur ); ?>">
			<?php wp_nonce_field( 'erinay_2fa_kur' ); ?>
			<?php Erinay_Iki_Adim_Giris::kutular( false ); ?>
			<?php if ( Erinay_Iki_Adim::yontem( get_current_user_id() ) ) : ?>
				<p><?php self::sifre_alani(); ?></p>
			<?php endif; ?>
			<p><button type="submit" class="button button-primary"><?php echo esc_html( $dugme ); ?></button>
			<?php if ( 'eposta' === $tur ) : ?>
				<button type="submit" name="tekrar" value="1" class="button-link" formnovalidate><?php esc_html_e( 'Send the code again', 'puku-toolkit' ); ?></button>
			<?php endif; ?>
			<a class="button-link" href="<?php echo esc_url( self::profil_url() ); ?>"><?php esc_html_e( 'Cancel', 'puku-toolkit' ); ?></a></p>
		</form>
		<?php
	}

	private static function kurulum_karti( $u ) {
		$k     = self::kurulum( $u->ID, 'uygulama' );
		$gizli = Erinay_Iki_Adim::coz( $k['g'] );
		if ( '' === $gizli ) {
			$k     = self::kurulum( $u->ID, 'uygulama', true );
			$gizli = Erinay_Iki_Adim::coz( $k['g'] );
		}
		?>
		<div class="card eia-kart eia-kurulum">
			<h2><?php echo esc_html( Erinay_Iki_Adim::yontem( $u->ID ) ? __( 'Move to a new phone', 'puku-toolkit' ) : __( 'Set up with a phone app', 'puku-toolkit' ) ); ?></h2>
			<?php if ( Erinay_Iki_Adim::yontem( $u->ID ) ) : ?>
				<p><?php esc_html_e( 'Scan the QR code on the new phone. Once verified, the code on the old phone no longer works and you get new backup codes.', 'puku-toolkit' ); ?></p>
			<?php endif; ?>
			<?php Erinay_Iki_Adim_Giris::kurulum_adimlari( $u, $gizli ); ?>
			<?php self::kod_formu( 'uygulama', __( 'Verify and turn on', 'puku-toolkit' ) ); ?>
			<p class="description"><?php esc_html_e( 'You can scan the same QR code on a second phone too; if one is lost, you log in with the other. This page is valid for 30 minutes.', 'puku-toolkit' ); ?></p>
		</div>
		<?php
	}

	private static function eposta_karti( $u, $bilgi ) {
		$k = self::kurulum( $u->ID, 'eposta' );
		if ( empty( $k['ez'] ) && ! $bilgi ) {
			$gitti = self::eposta_kodu_gonder( $u, $k );
			echo $gitti ? '' : '<div class="notice notice-error"><p>' . esc_html__( 'The code email could not be sent. Check the site\'s mail settings or set it up with a phone app.', 'puku-toolkit' ) . '</p></div>';
		}
		?>
		<div class="card eia-kart">
			<h2><?php esc_html_e( 'Set up by email', 'puku-toolkit' ); ?></h2>
			<p><?php /* translators: %s: masked email address */ printf( esc_html__( 'We sent a 6-digit code to %s. From now on a code will go to this address at every login.', 'puku-toolkit' ), '<strong>' . esc_html( Erinay_Iki_Adim_Giris::maskeli( $u->user_email ) ) . '</strong>' ); ?></p>
			<?php self::kod_formu( 'eposta', __( 'Verify and turn on', 'puku-toolkit' ) ); ?>
		</div>
		<?php
	}

	private static function kodlar_karti( $kodlar ) {
		?>
		<div class="card eia-kart">
			<h2><span class="dashicons dashicons-yes-alt" aria-hidden="true" style="color:#12805c"></span> <?php esc_html_e( 'Your backup codes', 'puku-toolkit' ); ?></h2>
			<p><?php echo wp_kses( __( 'If you lose your phone, you log in with these codes. Each code works once. <strong>Download or print them now; once you leave this page they will not be shown again.</strong> Your old backup codes no longer work.', 'puku-toolkit' ), array( 'strong' => array() ) ); ?></p>
			<?php
			if ( is_array( $kodlar ) ) {
				Erinay_Iki_Adim_Giris::kod_listesi( $kodlar );
			}
			?>
			<p><a class="button button-primary" href="<?php echo esc_url( self::profil_url() ); ?>"><?php esc_html_e( 'I saved the codes', 'puku-toolkit' ); ?></a></p>
		</div>
		<?php
	}

	private static function sifre_alani() {
		echo '<label class="eia-sifre"><span>' . esc_html__( 'Your password', 'puku-toolkit' ) . '</span> <input type="password" name="sifre" required autocomplete="current-password"></label> ';
	}

	private static function yonetim_karti( $u, $y ) {
		$url = admin_url( 'admin-post.php' );
		?>
		<div class="card eia-kart">
			<h2><span class="dashicons dashicons-shield" aria-hidden="true" style="color:#12805c"></span> <?php esc_html_e( 'Your account is protected', 'puku-toolkit' ); ?></h2>
			<?php self::durum_satiri( $u ); ?>
			<?php $z = (int) get_user_meta( $u->ID, Erinay_Iki_Adim::M_ZAMAN, true ); ?>
			<?php if ( $z ) : ?>
				<p class="description"><?php /* translators: %s: date */ echo esc_html( sprintf( __( 'Turned on: %s', 'puku-toolkit' ), wp_date( 'j F Y', $z ) ) ); ?></p>
			<?php endif; ?>
			<p><a class="button" href="<?php echo esc_url( self::profil_url( array( 'kur' => 'uygulama' ) ) ); ?>"><?php echo esc_html( 'uygulama' === $y ? __( 'Move to a new phone', 'puku-toolkit' ) : __( 'Switch to a phone app', 'puku-toolkit' ) ); ?></a></p>
		</div>

		<div class="card eia-kart">
			<h2><?php esc_html_e( 'Backup codes', 'puku-toolkit' ); ?></h2>
			<p><?php /* translators: %d: number of unused codes */ echo esc_html( sprintf( _n( 'You have %d unused code.', 'You have %d unused codes.', (int) Erinay_Iki_Adim::yedek_sayisi( $u->ID ), 'puku-toolkit' ), (int) Erinay_Iki_Adim::yedek_sayisi( $u->ID ) ) ); ?> <?php esc_html_e( 'If you lost the codes or are running low, get new ones; the old ones stop working.', 'puku-toolkit' ); ?></p>
			<form method="post" action="<?php echo esc_url( $url ); ?>">
				<input type="hidden" name="action" value="erinay_2fa_islem">
				<input type="hidden" name="islem" value="yedek">
				<?php wp_nonce_field( 'erinay_2fa_islem' ); ?>
				<?php self::sifre_alani(); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Get new backup codes', 'puku-toolkit' ); ?></button>
			</form>
		</div>

		<?php if ( (int) Erinay_Iki_Adim::ayar( 'hatirla' ) > 0 ) : ?>
			<div class="card eia-kart">
				<h2><?php esc_html_e( 'Remembered devices', 'puku-toolkit' ); ?></h2>
				<p><?php /* translators: %d: number of browsers */ echo esc_html( sprintf( _n( 'No code is asked in %d browser.', 'No code is asked in %d browsers.', (int) Erinay_Iki_Adim::cihaz_sayisi( $u->ID ), 'puku-toolkit' ), (int) Erinay_Iki_Adim::cihaz_sayisi( $u->ID ) ) ); ?> <?php esc_html_e( 'If someone else used your computer or your phone was stolen, forget them all.', 'puku-toolkit' ); ?></p>
				<form method="post" action="<?php echo esc_url( $url ); ?>">
					<input type="hidden" name="action" value="erinay_2fa_islem">
					<input type="hidden" name="islem" value="cihaz">
					<?php wp_nonce_field( 'erinay_2fa_islem' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Forget all', 'puku-toolkit' ); ?></button>
				</form>
			</div>
		<?php endif; ?>

		<div class="card eia-kart">
			<h2><?php esc_html_e( 'Turn off', 'puku-toolkit' ); ?></h2>
			<?php if ( Erinay_Iki_Adim::zorunlu_mu( $u ) ) : ?>
				<p><?php esc_html_e( 'Required for your role and cannot be turned off. If you changed your phone, use the "Move to a new phone" button above.', 'puku-toolkit' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'If you turn it off, only the password is asked at login.', 'puku-toolkit' ); ?></p>
				<form method="post" action="<?php echo esc_url( $url ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Turn off two-step verification?', 'puku-toolkit' ) ) ); ?>)">
					<input type="hidden" name="action" value="erinay_2fa_islem">
					<input type="hidden" name="islem" value="kapat">
					<?php wp_nonce_field( 'erinay_2fa_islem' ); ?>
					<?php self::sifre_alani(); ?>
					<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Turn off', 'puku-toolkit' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
