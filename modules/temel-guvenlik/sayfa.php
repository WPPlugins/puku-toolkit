<?php
/**
 * Temel Güvenlik ayar sayfası: korumalar, kilitli IP'ler, son olaylar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Guvenlik_Sayfa {

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'admin_post_erinay_guvenlik_kaydet', array( __CLASS__, 'kaydet' ) );
		add_action( 'admin_post_erinay_guvenlik_kilit_kaldir', array( __CLASS__, 'kilit_kaldir' ) );
		add_action( 'admin_post_erinay_guvenlik_kayit_temizle', array( __CLASS__, 'kayit_temizle' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Basic Security', 'puku-toolkit' ), __( 'Security', 'puku-toolkit' ), Erinay_Pano::YETKI, Erinay_Temel_Guvenlik::AYAR_SAYFASI, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( (string) $hook, Erinay_Temel_Guvenlik::AYAR_SAYFASI ) ) {
			return;
		}
		wp_register_style( 'erinay-guvenlik-sayfa', false, array(), ERINAY_SURUM );
		wp_enqueue_style( 'erinay-guvenlik-sayfa' );
		wp_add_inline_style(
			'erinay-guvenlik-sayfa',
			'.erinay-gv .card{max-width:860px}'
			. '.erinay-gv table.widefat td,.erinay-gv table.widefat th{vertical-align:middle}'
			. '.erinay-gv .gv-etiket{display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;color:#fff}'
			. '.erinay-gv .gv-ozet{display:flex;gap:24px;flex-wrap:wrap;margin:8px 0 0}'
			. '.erinay-gv .gv-ozet b{display:block;font-size:22px}'
		);
	}

	private static function geri( $durum ) {
		wp_safe_redirect( add_query_arg( 'durum', $durum, admin_url( 'admin.php?page=' . Erinay_Temel_Guvenlik::AYAR_SAYFASI ) ) );
		exit;
	}

	/** Yetki denetimi. Güvenlik kodu (nonce) her eylemde yetki()'den hemen sonra check_admin_referer ile denetlenir. */
	private static function yetki() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
	}

	public static function kaydet() {
		self::yetki();
		check_admin_referer( 'erinay_guvenlik_kaydet' );
		$a = Erinay_Temel_Guvenlik::varsayilan();
		foreach ( array( 'sinir', 'xmlrpc', 'kullanici', 'basliklar', 'duzenleme', 'surum', 'giris_mail' ) as $k ) {
			$a[ $k ] = empty( $_POST[ $k ] ) ? 0 : 1;
		}
		$a['deneme'] = isset( $_POST['deneme'] ) ? min( 20, max( 3, (int) $_POST['deneme'] ) ) : 5;
		$a['sure']   = isset( $_POST['sure'] ) ? min( 1440, max( 5, (int) $_POST['sure'] ) ) : 15;

		$ipler = isset( $_POST['guvenilir'] ) ? preg_split( '/[\s,]+/', sanitize_textarea_field( wp_unslash( $_POST['guvenilir'] ) ) ) : array();
		$a['guvenilir'] = array_values( array_unique( array_filter( $ipler, static function ( $ip ) {
			return (bool) filter_var( $ip, FILTER_VALIDATE_IP );
		} ) ) );

		update_option( Erinay_Temel_Guvenlik::SECENEK, $a, true );
		self::geri( 'kaydedildi' );
	}

	public static function kilit_kaldir() {
		self::yetki();
		check_admin_referer( 'erinay_guvenlik_kilit' );
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$k  = (array) get_option( Erinay_Temel_Guvenlik::KILITLER, array() );
		if ( 'hepsi' === $ip ) {
			$k = array();
		} else {
			unset( $k[ $ip ] );
		}
		update_option( Erinay_Temel_Guvenlik::KILITLER, $k, false );
		self::geri( 'kilit' );
	}

	public static function kayit_temizle() {
		self::yetki();
		check_admin_referer( 'erinay_guvenlik_kayit' );
		update_option( Erinay_Temel_Guvenlik::KAYIT, array(), false );
		self::geri( 'temizlendi' );
	}

	private static function satir( $ad, $baslik, $aciklama, $acik ) {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $baslik ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $ad ); ?>" value="1" <?php checked( $acik ); ?>> <?php esc_html_e( 'On', 'puku-toolkit' ); ?></label>
				<p class="description"><?php echo wp_kses( $aciklama, array( 'code' => array(), 'strong' => array() ) ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a      = Erinay_Temel_Guvenlik::ayar();
		$durum  = Erinay_Yardim::sorgu( 'durum' );
		$ip     = Erinay_Temel_Guvenlik::ip();
		$simdi  = time();
		$kilit  = array_filter( Erinay_Temel_Guvenlik::kilitler(), static function ( $b ) use ( $simdi ) {
			return $b['bitis'] > $simdi;
		} );
		$kayit  = array_reverse( (array) get_option( Erinay_Temel_Guvenlik::KAYIT, array() ) );
		$turler = array(
			'hata'    => array( __( 'Failed login', 'puku-toolkit' ), '#646970' ),
			'kilit'   => array( __( 'Locked out', 'puku-toolkit' ), '#d63638' ),
			'kilitli' => array( __( 'Tried while locked', 'puku-toolkit' ), '#b26200' ),
		);
		$mesajlar = array(
			'kaydedildi' => __( 'Settings saved.', 'puku-toolkit' ),
			'kilit'      => __( 'Lockout removed.', 'puku-toolkit' ),
			'temizlendi' => __( 'Log cleared.', 'puku-toolkit' ),
		);
		?>
		<div class="wrap erinay-gv">
			<h1><?php esc_html_e( 'Basic security', 'puku-toolkit' ); ?></h1>

			<?php if ( isset( $mesajlar[ $durum ] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $mesajlar[ $durum ] ); ?></p></div>
			<?php endif; ?>

			<?php if ( $a['sinir'] && Erinay_Temel_Guvenlik::vekil_supheli() ) : ?>
				<div class="notice notice-warning inline"><p><?php echo wp_kses_post( __( '<strong>Your site appears to be behind an intermediary server</strong> (a speed service, firewall or hosting proxy). In that case all visitors may seem to come from the same IP address: when an attacker is locked out, everyone including you is locked out. Compare the address shown below as "Your IP address" with your real address from a site such as <em>whatismyip</em>. If they differ, turn off "Login attempt limit" and write to us: info@puku.tr', 'puku-toolkit' ) ); ?></p></div>
			<?php endif; ?>

			<div class="card">
				<div class="gv-ozet">
					<div><b><?php echo (int) Erinay_Temel_Guvenlik::bugun_sayisi(); ?></b><?php esc_html_e( 'Attempts blocked today', 'puku-toolkit' ); ?></div>
					<div><b><?php echo count( $kilit ); ?></b><?php esc_html_e( 'IPs locked right now', 'puku-toolkit' ); ?></div>
					<div><b><code><?php echo esc_html( $ip ); ?></code></b><?php esc_html_e( 'Your IP address', 'puku-toolkit' ); ?></div>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="erinay_guvenlik_kaydet">
				<?php wp_nonce_field( 'erinay_guvenlik_kaydet' ); ?>
				<table class="form-table" role="presentation">
					<?php self::satir( 'sinir', __( 'Login attempt limit', 'puku-toolkit' ), __( 'If the same IP address enters a wrong password this many times within an hour, it is locked out for a while. Repeated lockouts last longer (up to 1 day). A correct login in between does not reset the counter. At most 5 "lost password" requests per hour are accepted from the same address.', 'puku-toolkit' ), $a['sinir'] ); ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Limit settings', 'puku-toolkit' ); ?></th>
						<td>
							<label><input type="number" name="deneme" min="3" max="20" value="<?php echo (int) $a['deneme']; ?>" class="small-text"> <?php esc_html_e( 'failed attempts', 'puku-toolkit' ); ?></label>
							<label><input type="number" name="sure" min="5" max="1440" value="<?php echo (int) $a['sure']; ?>" class="small-text"> <?php esc_html_e( 'minutes lockout', 'puku-toolkit' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="gv-guvenilir"><?php esc_html_e( 'Trusted IP addresses', 'puku-toolkit' ); ?></label></th>
						<td>
							<textarea name="guvenilir" id="gv-guvenilir" rows="3" class="large-text code" placeholder="<?php esc_attr_e( 'One IP per line', 'puku-toolkit' ); ?>"><?php echo esc_textarea( implode( "\n", (array) $a['guvenilir'] ) ); ?></textarea>
							<p class="description"><?php /* translators: %s: current IP address */ echo wp_kses_post( sprintf( __( 'These addresses are never locked out. Your current address: %s. Home and office internet addresses can change over time.', 'puku-toolkit' ), '<code>' . esc_html( $ip ) . '</code>' ) ); ?></p>
						</td>
					</tr>
					<?php
					$xml_not = __( 'Most password-guessing attacks come through this old door (<code>xmlrpc.php</code>). <strong>While this is on, the WordPress mobile app and Jetpack do not work with this site</strong>; leave it off if you use them.', 'puku-toolkit' );
					if ( Erinay_Temel_Guvenlik::jetpack_var() ) {
						$xml_not .= ' <strong>' . __( 'Jetpack is installed on this site; turning this on breaks the Jetpack connection.', 'puku-toolkit' ) . '</strong>';
					}
					self::satir( 'xmlrpc', __( 'Turn off XML-RPC', 'puku-toolkit' ), $xml_not, $a['xmlrpc'] );
					self::satir( 'kullanici', __( 'Hide usernames', 'puku-toolkit' ), __( '<code>?author=1</code> scanning and the site\'s user list are closed to visitors. The login error message becomes a single one: "The username or password is incorrect".', 'puku-toolkit' ), $a['kullanici'] );
					self::satir( 'basliklar', __( 'Security headers', 'puku-toolkit' ), __( 'Standard headers that stop your site from being framed on other sites and block some browser exploits.', 'puku-toolkit' ), $a['basliklar'] );
					self::satir( 'duzenleme', __( 'Turn off code editing in the dashboard', 'puku-toolkit' ), __( 'The file editor screens under Appearance and Plugins are removed. Even if your password is stolen, no code can be written to the site from there.', 'puku-toolkit' ), $a['duzenleme'] );
					self::satir( 'surum', __( 'Hide the WordPress version', 'puku-toolkit' ), __( 'The version number in the page source is removed.', 'puku-toolkit' ), $a['surum'] );
					self::satir( 'giris_mail', __( 'Administrator login email', 'puku-toolkit' ), __( 'Every time someone logs in with an administrator account, an email with the time, IP and browser is sent to that account\'s email address.', 'puku-toolkit' ), $a['giris_mail'] );
					?>
				</table>
				<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Locked IP addresses', 'puku-toolkit' ); ?></h2>
			<?php if ( $kilit ) : ?>
				<table class="widefat striped" style="max-width:860px">
					<thead><tr><th><?php esc_html_e( 'IP address', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Lockout ends', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Lockout count', 'puku-toolkit' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $kilit as $kip => $b ) : ?>
						<tr>
							<td><code><?php echo esc_html( $kip ); ?></code><?php echo Erinay_Temel_Guvenlik::kilit_adresi( $ip ) === $kip ? ' <strong>(' . esc_html__( 'you', 'puku-toolkit' ) . ')</strong>' : ''; ?></td>
							<td><?php echo esc_html( wp_date( 'j F, H:i', $b['bitis'] ) ); ?></td>
							<td><?php echo (int) $b['sayi']; ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
									<input type="hidden" name="action" value="erinay_guvenlik_kilit_kaldir">
									<input type="hidden" name="ip" value="<?php echo esc_attr( $kip ); ?>">
									<?php wp_nonce_field( 'erinay_guvenlik_kilit' ); ?>
									<button type="submit" class="button button-small"><?php esc_html_e( 'Remove lockout', 'puku-toolkit' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p><?php esc_html_e( 'No IP addresses are locked right now.', 'puku-toolkit' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Recent events', 'puku-toolkit' ); ?></h2>
			<?php if ( $kayit ) : ?>
				<table class="widefat striped" style="max-width:860px">
					<thead><tr><th><?php esc_html_e( 'Time', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Event', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'IP address', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Username tried', 'puku-toolkit' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( array_slice( $kayit, 0, 50 ) as $o ) : ?>
						<?php $t = isset( $turler[ $o['t'] ] ) ? $turler[ $o['t'] ] : array( $o['t'], '#646970' ); ?>
						<tr>
							<td><?php echo esc_html( wp_date( 'j F, H:i:s', $o['z'] ) ); ?></td>
							<td><span class="gv-etiket" style="background:<?php echo esc_attr( $t[1] ); ?>"><?php echo esc_html( $t[0] ); ?></span><?php /* translators: %d: minutes */ echo $o['dk'] ? ' ' . esc_html( sprintf( __( '%d min', 'puku-toolkit' ), $o['dk'] ) ) : ''; ?></td>
							<td><code><?php echo esc_html( $o['ip'] ); ?></code></td>
							<td><?php echo esc_html( $o['k'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px">
					<input type="hidden" name="action" value="erinay_guvenlik_kayit_temizle">
					<?php wp_nonce_field( 'erinay_guvenlik_kayit' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Clear log', 'puku-toolkit' ); ?></button>
					<span class="description"><?php /* translators: %d: number of events kept */ echo esc_html( sprintf( __( 'The last %d events are kept; the newest 50 are shown.', 'puku-toolkit' ), Erinay_Temel_Guvenlik::KAYIT_SINIRI ) ); ?></span>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'No entries yet.', 'puku-toolkit' ); ?></p>
			<?php endif; ?>

			<div class="card" style="border-left:4px solid #dba617">
				<h2 style="margin-top:0"><?php esc_html_e( 'If you lock yourself out', 'puku-toolkit' ); ?></h2>
				<p><?php echo wp_kses_post( __( 'Log in from another internet connection (e.g. your phone\'s mobile data) and remove the lockout on this page. If that does not work, add the line <code>define( \'ERINAY_GUVENLI_MOD\', true );</code> to <code>wp-config.php</code> in your hosting file manager; all Puku modules stop. Delete the line after you log in.', 'puku-toolkit' ) ); ?></p>
			</div>
		</div>
		<?php
	}
}
