<?php
/**
 * Bot koruması ayar sayfası: sağlayıcı, anahtarlar, korunan formlar ve anahtar denemesi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Bot_Sayfa {

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'admin_post_erinay_bot_kaydet', array( __CLASS__, 'kaydet' ) );
		add_action( 'wp_ajax_erinay_bot_dene', array( __CLASS__, 'dene' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Bot Protection', 'puku-toolkit' ), __( 'Bot protection', 'puku-toolkit' ), Erinay_Pano::YETKI, Erinay_Bot::AYAR_SAYFASI, array( __CLASS__, 'sayfa' ) );
	}

	private static function bu_sayfa() {
		return Erinay_Bot::AYAR_SAYFASI === Erinay_Yardim::sorgu( 'page' );
	}

	public static function dosyalar() {
		if ( ! self::bu_sayfa() ) {
			return;
		}
		wp_enqueue_style( 'erinay-bot-sayfa', plugins_url( 'assets/sayfa.css', __FILE__ ), array(), (string) filemtime( __DIR__ . '/assets/sayfa.css' ) );
		$a = Erinay_Bot::ayar();
		if ( '' !== $a['site_key'] ) {
			Erinay_Bot::betik_ekle( $a );
		} else {
			wp_enqueue_script( 'erinay-bot', plugins_url( 'assets/bot.js', __FILE__ ), array(), (string) filemtime( __DIR__ . '/assets/bot.js' ), true );
			Erinay_Bot::betik_metinleri();
		}
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_bot_kaydet' );
		$eski = Erinay_Bot::ayar();
		$a    = $eski;
		$sag  = isset( $_POST['saglayici'] ) ? sanitize_key( wp_unslash( $_POST['saglayici'] ) ) : 'turnstile';
		$a['saglayici'] = isset( Erinay_Bot::saglayicilar()[ $sag ] ) ? $sag : 'turnstile';
		$a['site_key']  = isset( $_POST['site_key'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( wp_unslash( $_POST['site_key'] ) ) ) : '';
		$gizli = isset( $_POST['secret'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( wp_unslash( $_POST['secret'] ) ) ) : '';
		if ( '' !== $gizli ) {
			$a['secret'] = $gizli; // Boş bırakılırsa eski gizli anahtar kalır.
		}
		if ( ! empty( $_POST['sil'] ) ) {
			$a['site_key'] = '';
			$a['secret']   = '';
		}
		$a['formlar'] = array();
		foreach ( array_keys( Erinay_Bot::formlar() ) as $f ) {
			$a['formlar'][ $f ] = empty( $_POST['formlar'][ $f ] ) ? 0 : 1;
		}
		$esik      = isset( $_POST['esik'] ) ? (float) $_POST['esik'] : 0.5;
		$a['esik'] = in_array( $esik, array( 0.3, 0.5, 0.7 ), true ) ? $esik : 0.5;

		// Sağlayıcı ya da anahtarlar değiştiyse koruma yeniden denenene kadar kapanır.
		$degisti = $a['saglayici'] !== $eski['saglayici'] || $a['site_key'] !== $eski['site_key'] || $a['secret'] !== $eski['secret'];
		if ( $degisti ) {
			$a['onay_token'] = '';
		}
		update_option( Erinay_Bot::SECENEK, $a, true );
		wp_safe_redirect( add_query_arg( 'durum', $degisti ? 'dene' : 'kaydedildi', admin_url( 'admin.php?page=' . Erinay_Bot::AYAR_SAYFASI ) ) );
		exit;
	}

	public static function dene() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_send_json_error( array( 'mesaj' => __( 'You are not allowed to do this.', 'puku-toolkit' ) ), 403 );
		}
		check_ajax_referer( 'erinay_bot_dene', 'nonce' );
		$a     = Erinay_Bot::ayar();
		$jeton = isset( $_POST['jeton'] ) ? sanitize_text_field( wp_unslash( $_POST['jeton'] ) ) : '';
		if ( '' === $a['site_key'] || '' === $a['secret'] ) {
			wp_send_json_error( array( 'mesaj' => __( 'Save both keys first.', 'puku-toolkit' ) ) );
		}
		$s = Erinay_Bot::sor( $a, $jeton, Erinay_Bot::ip() );
		if ( null === $s['ok'] ) {
			/* translators: %s: error codes */
			wp_send_json_error( array( 'mesaj' => sprintf( __( 'Could not reach the provider (%s). Try again a little later.', 'puku-toolkit' ), implode( ', ', $s['kodlar'] ) ) ) );
		}
		if ( ! $s['ok'] ) {
			wp_send_json_error( array( 'mesaj' => self::hata_metni( $s['kodlar'] ) ) );
		}
		$a['onay_token'] = Erinay_Bot::imza( $a );
		update_option( Erinay_Bot::SECENEK, $a, true );
		/* translators: %s: reCAPTCHA score */
		wp_send_json_success( array( 'mesaj' => __( 'The keys work. Protection is on.', 'puku-toolkit' ) . ( null !== $s['puan'] ? ' (' . sprintf( __( 'Your score: %s', 'puku-toolkit' ), $s['puan'] ) . ')' : '' ) ) );
	}

	private static function hata_metni( $kodlar ) {
		$m = array(
			'invalid-input-secret'   => __( 'The secret key is wrong.', 'puku-toolkit' ),
			'missing-input-secret'   => __( 'The secret key is empty.', 'puku-toolkit' ),
			'invalid-input-response' => __( 'The verification is invalid or expired; pass the box again and retry. The site key and secret key must belong to the same account.', 'puku-toolkit' ),
			'timeout-or-duplicate'   => __( 'The verification expired; refresh the page and try again.', 'puku-toolkit' ),
			'missing-input-response' => __( 'Pass the box first.', 'puku-toolkit' ),
			'dusuk-puan'             => __( 'The Google score was below the threshold. Lower the threshold or try again in a few minutes.', 'puku-toolkit' ),
			'browser-error'          => __( 'The browser could not complete the verification.', 'puku-toolkit' ),
		);
		foreach ( $kodlar as $k ) {
			if ( isset( $m[ $k ] ) ) {
				return $m[ $k ] . ' (' . $k . ')';
			}
		}
		return __( 'The keys could not be verified', 'puku-toolkit' ) . ( $kodlar ? ' (' . implode( ', ', $kodlar ) . ')' : '' ) . '. ' . __( 'Is the site key set up for this domain?', 'puku-toolkit' );
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a     = Erinay_Bot::ayar();
		$aktif = Erinay_Bot::aktif();
		$durum = Erinay_Yardim::sorgu( 'durum' );
		$s     = Erinay_Bot::sayilar();
		$host  = wp_parse_url( home_url(), PHP_URL_HOST );
		?>
		<div class="wrap erinay-bot-ayar">
			<h1><?php esc_html_e( 'Bot protection', 'puku-toolkit' ); ?></h1>
			<?php if ( 'kaydedildi' === $durum ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>

			<?php if ( $aktif ) : ?>
				<div class="erinay-bot-durum is-acik"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><div><p><strong><?php esc_html_e( 'Protection is on', 'puku-toolkit' ); ?></strong> · <?php echo esc_html( Erinay_Bot::saglayicilar()[ $a['saglayici'] ]['ad'] ); ?></p>
					<div class="erinay-bot-sayi"><div><b><?php echo (int) $s['bugun']; ?></b><?php esc_html_e( 'Blocked today', 'puku-toolkit' ); ?></div><div><b><?php echo (int) $s['toplam']; ?></b><?php esc_html_e( 'Total', 'puku-toolkit' ); ?></div></div></div></div>
			<?php elseif ( '' !== $a['site_key'] && '' !== $a['secret'] ) : ?>
				<div class="erinay-bot-durum is-bekle"><span class="dashicons dashicons-warning" aria-hidden="true"></span><p><?php echo wp_kses_post( __( '<strong>Protection is not on yet.</strong> The keys are saved but not tested. In the "Test the keys" section below, pass the box and click the button. It does not turn on until tested, so nobody gets locked out of login by a wrong key.', 'puku-toolkit' ) ); ?></p></div>
			<?php else : ?>
				<div class="erinay-bot-durum is-yok"><span class="dashicons dashicons-info" aria-hidden="true"></span><p><?php echo wp_kses_post( __( '<strong>Not set up.</strong> Choose a provider, get the two keys from its free account and paste them below.', 'puku-toolkit' ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="erinay_bot_kaydet">
				<?php wp_nonce_field( 'erinay_bot_kaydet' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Provider', 'puku-toolkit' ); ?></th>
						<td class="erinay-bot-sag">
							<?php foreach ( Erinay_Bot::saglayicilar() as $k => $s_ ) : ?>
								<label><input type="radio" name="saglayici" value="<?php echo esc_attr( $k ); ?>" <?php checked( $a['saglayici'], $k ); ?>> <strong><?php echo esc_html( $s_['ad'] ); ?></strong><span class="description" style="display:block"><?php echo esc_html( $s_['not'] ); ?></span></label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Where do I get the keys', 'puku-toolkit' ); ?></th>
						<td>
							<p><strong>Cloudflare:</strong> <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener">dash.cloudflare.com → Turnstile</a> → "Add widget". <?php /* translators: %s: domain */ echo wp_kses_post( sprintf( __( 'Enter %s as the domain and keep the type "Managed".', 'puku-toolkit' ), '<code>' . esc_html( $host ) . '</code>' ) ); ?></p> <?php // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- anahtar almak için sağlayıcının panel bağlantıları (yönetici yardım metni), yüklenen dosya değil ?>
							<p><strong>Google:</strong> <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">google.com/recaptcha/admin</a> → <?php /* translators: %s: domain */ echo wp_kses_post( sprintf( __( 'choose the type matching your selection above (v2 "I\'m not a robot" or v3) and enter %s as the domain.', 'puku-toolkit' ), '<code>' . esc_html( $host ) . '</code>' ) ); ?></p>
							<p class="description"><?php esc_html_e( 'You can use Turnstile even if the site is not on Cloudflare.', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="eb-site"><?php esc_html_e( 'Site key', 'puku-toolkit' ); ?></label></th>
						<td><input type="text" name="site_key" id="eb-site" class="regular-text code" value="<?php echo esc_attr( $a['site_key'] ); ?>" autocomplete="off" spellcheck="false"></td>
					</tr>
					<tr>
						<th scope="row"><label for="eb-gizli"><?php esc_html_e( 'Secret key', 'puku-toolkit' ); ?></label></th>
						<td>
							<input type="password" name="secret" id="eb-gizli" class="regular-text code" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php /* translators: %s: last 4 characters of the secret key */ echo '' !== $a['secret'] ? esc_attr( sprintf( __( 'Saved (…%s). Type to change it.', 'puku-toolkit' ), substr( $a['secret'], -4 ) ) ) : ''; ?>">
							<p class="description"><?php esc_html_e( 'The secret key is never shown on the page. If you leave it empty, the saved one is kept.', 'puku-toolkit' ); ?></p>
							<?php if ( '' !== $a['site_key'] || '' !== $a['secret'] ) : ?>
								<label><input type="checkbox" name="sil" value="1"> <?php esc_html_e( 'Delete both keys (protection turns off)', 'puku-toolkit' ); ?></label>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Protected forms', 'puku-toolkit' ); ?></th>
						<td>
							<?php foreach ( Erinay_Bot::formlar() as $f => $ad ) : ?>
								<label style="display:block;margin:0 0 6px"><input type="checkbox" name="formlar[<?php echo esc_attr( $f ); ?>]" value="1" <?php checked( ! empty( $a['formlar'][ $f ] ) ); ?>> <?php echo esc_html( $ad ); ?></label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'The box does not appear in custom login forms built with a page builder (Elementor etc.); if logging in from such a form fails, turn off "Login form".', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="eb-esik"><?php esc_html_e( 'reCAPTCHA v3 threshold', 'puku-toolkit' ); ?></label></th>
						<td>
							<select name="esik" id="eb-esik">
								<option value="0.3" <?php selected( 0.3, (float) $a['esik'] ); ?>><?php esc_html_e( '0.3 (lenient)', 'puku-toolkit' ); ?></option>
								<option value="0.5" <?php selected( 0.5, (float) $a['esik'] ); ?>><?php esc_html_e( '0.5 (recommended)', 'puku-toolkit' ); ?></option>
								<option value="0.7" <?php selected( 0.7, (float) $a['esik'] ); ?>><?php esc_html_e( '0.7 (strict)', 'puku-toolkit' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'v3 only. Google gives every visitor a score between 0 (bot) and 1 (human); those below the threshold are blocked.', 'puku-toolkit' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
			</form>

			<?php if ( '' !== $a['site_key'] && '' !== $a['secret'] ) : ?>
				<div class="card">
					<h2><?php esc_html_e( 'Test the keys', 'puku-toolkit' ); ?></h2>
					<p><?php esc_html_e( 'Pass the box, then click the button. The secret key is checked with the provider from the server; if it is correct, protection turns on. You need to test again whenever the keys or provider change.', 'puku-toolkit' ); ?></p>
					<div id="erinay-bot-deneme" data-saglayici="<?php echo esc_attr( $a['saglayici'] ); ?>" data-site="<?php echo esc_attr( $a['site_key'] ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'erinay_bot_dene' ) ); ?>">
						<?php echo wp_kses( Erinay_Bot::kutu_html( 'deneme', $a ), Erinay_Bot::kutu_izinli() ); ?>
					</div>
					<p><button type="button" class="button button-primary" data-erinay-bot-dene><?php esc_html_e( 'Test keys', 'puku-toolkit' ); ?></button><span id="erinay-bot-sonuc" class="erinay-bot-sonuc" role="status"></span></p>
				</div>
			<?php endif; ?>

			<div class="card" style="border-left:4px solid #dba617">
				<h2 style="margin-top:0"><?php esc_html_e( 'Good to know', 'puku-toolkit' ); ?></h2>
				<ul style="list-style:disc;margin-left:18px">
					<li><?php esc_html_e( 'If Cloudflare or Google cannot be reached, the form is not blocked; this is so that you are never locked out of your site.', 'puku-toolkit' ); ?></li>
					<li><?php esc_html_e( 'The "trusted IP" addresses in Basic Security are never asked for the box.', 'puku-toolkit' ); ?></li>
					<li><?php esc_html_e( 'Google reCAPTCHA uses cookies; mention it in your privacy policy. Turnstile does not use advertising cookies.', 'puku-toolkit' ); ?></li>
					<li><?php echo wp_kses_post( __( 'If the box keeps you out, add <code>define( \'ERINAY_GUVENLI_MOD\', true );</code> to <code>wp-config.php</code>; all Puku modules stop.', 'puku-toolkit' ) ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}
}
