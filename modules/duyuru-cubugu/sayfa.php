<?php
/**
 * Duyuru çubuğu: ayar sayfası (canlı önizlemeli) ve pano kutucuğu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Duyuru_Sayfa {

	const SAYFA = 'erinay-duyuru';

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		add_action( 'admin_post_erinay_duyuru_kaydet', array( __CLASS__, 'kaydet' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Announcement Bar', 'puku-toolkit' ), __( 'Announcement bar', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		Erinay_Yardim::ayar_dosyalari( home_url( '/' ), Erinay_Duyuru::NONCE );
		wp_enqueue_style( 'erinay-duyuru-panel', plugin_dir_url( __FILE__ ) . 'assets/panel.css', array( 'erinay-ayar-sayfasi' ), (string) filemtime( __DIR__ . '/assets/panel.css' ) );
	}

	private static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	public static function kutucuk( $k ) {
		$a   = Erinay_Duyuru::kayitli();
		$d   = Erinay_Duyuru::durum( $a );
		$ad  = array( 'kapali' => __( 'Off', 'puku-toolkit' ), 'bekliyor' => __( 'Waiting for its time', 'puku-toolkit' ), 'bitti' => __( 'Expired', 'puku-toolkit' ), 'yayinda' => __( 'Live', 'puku-toolkit' ) );
		$alt = 'kayan' === $a['sablon'] ? implode( ' · ', (array) $a['mesajlar'] ) : $a['metin'];
		if ( 'bekliyor' === $d ) {
			/* translators: %s: start date and time */
			$alt = sprintf( __( 'Starts on %s', 'puku-toolkit' ), wp_date( 'j F H:i', Erinay_Duyuru::zaman( $a['bas'] ) ) );
		}
		$k[] = array(
			'etiket' => __( 'Announcement bar', 'puku-toolkit' ),
			'deger'  => $ad[ $d ],
			'ikon'   => 'dashicons-megaphone',
			'ton'    => 'yayinda' === $d ? 'iyi' : 'uyari',
			'alt'    => mb_strimwidth( wp_strip_all_tags( $alt ), 0, 60, '…' ),
			'link'   => self::url(),
		);
		return $k;
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_duyuru' );
		update_option( Erinay_Duyuru::SECENEK, Erinay_Duyuru::temizle( Erinay_Yardim::girdi( 'post', Erinay_Duyuru::girdi_turleri() ) ), true );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( self::url( array( 'durum' => 'kaydedildi' ) ) );
		exit;
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a     = Erinay_Duyuru::kayitli();
		$durum = Erinay_Duyuru::durum( $a );
		$kayit = 'kaydedildi' === Erinay_Yardim::sorgu( 'durum' );
		$uyari = array(
			'kapali'   => '',
			'bekliyor' => __( 'The bar is saved but its start time has not come yet; it will appear by itself at that time.', 'puku-toolkit' ),
			'bitti'    => __( 'The bar\'s end time has passed; visitors do not see it. Set a new date or delete the date.', 'puku-toolkit' ),
			'yayinda'  => '',
		);
		?>
		<div class="wrap erinay-ge erinay-eri-ayar">
			<h1><?php esc_html_e( 'Announcement bar', 'puku-toolkit' ); ?></h1>
			<?php if ( $kayit ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved. The cache was cleared; the change is visible on the site right away.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $uyari[ $durum ] ) : ?>
				<div class="notice notice-warning"><p><?php echo esc_html( $uyari[ $durum ] ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
				<input type="hidden" name="action" value="erinay_duyuru_kaydet">
				<?php wp_nonce_field( 'erinay_duyuru' ); ?>
				<div class="erinay-ge-duzen">
					<div class="erinay-ge-ayarlar">

						<section class="erinay-ge-bolum">
							<p class="pkd-p-ana"><label><input type="checkbox" name="acik" value="1" <?php checked( $a['acik'], 1 ); ?>> <strong><?php esc_html_e( 'Show the bar on the site', 'puku-toolkit' ); ?></strong></label>
								<span class="description"><?php esc_html_e( 'While off, it only appears in the preview on the right. You can prepare the text and turn it on later.', 'puku-toolkit' ); ?></span></p>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Design', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-sablonlar">
								<?php foreach ( Erinay_Duyuru::sablonlar() as $slug => $s ) : ?>
									<label class="erinay-ge-sablon">
										<input type="radio" name="sablon" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $a['sablon'], $slug ); ?>>
										<span class="erinay-ge-mini mini-pkd-<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><b></b><em></em></span>
										<span class="erinay-ge-sablon-ad"><?php echo esc_html( $s['ad'] ); ?></span>
										<span class="erinay-ge-sablon-aciklama"><?php echo esc_html( $s['aciklama'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Position', 'puku-toolkit' ); ?></span>
								<label><input type="radio" name="konum" value="ust" <?php checked( $a['konum'], 'ust' ); ?>> <?php esc_html_e( 'At the top of the page', 'puku-toolkit' ); ?></label>
								<label><input type="radio" name="konum" value="alt" <?php checked( $a['konum'], 'alt' ); ?>> <?php esc_html_e( 'At the bottom of the page', 'puku-toolkit' ); ?></label>
							</div>
							<p><label><input type="checkbox" name="sabit" value="1" <?php checked( $a['sabit'], 1 ); ?>> <?php esc_html_e( 'Stay on screen while the page scrolls', 'puku-toolkit' ); ?></label>
								<span class="description"><?php esc_html_e( 'If off, the bar scrolls away with the page. If on, it is always visible; at the top it may overlap your theme\'s sticky menu, check the preview.', 'puku-toolkit' ); ?></span></p>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Background color', 'puku-toolkit' ); ?></span>
								<?php Erinay_Yardim::renk_secici( $a['renk'] ); ?>
							</div>
							<div class="erinay-bk-iki" data-goster="sayac">
								<p><label class="erinay-ge-etiket" for="pkd-dugme-renk"><?php esc_html_e( 'Button color', 'puku-toolkit' ); ?></label><input type="color" id="pkd-dugme-renk" name="dugme_renk" value="<?php echo esc_attr( $a['dugme_renk'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="pkd-rozet-renk"><?php esc_html_e( 'Badge color', 'puku-toolkit' ); ?></label><input type="color" id="pkd-rozet-renk" name="rozet_renk" value="<?php echo esc_attr( $a['rozet_renk'] ); ?>"></p>
							</div>
							<p class="description"><?php esc_html_e( 'The text color becomes black or white automatically depending on the background.', 'puku-toolkit' ); ?></p>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Text', 'puku-toolkit' ); ?></h2>
							<p data-goster="sayac"><label class="erinay-ge-etiket" for="pkd-rozet"><?php esc_html_e( 'Badge', 'puku-toolkit' ); ?></label>
								<input type="text" id="pkd-rozet" name="rozet" value="<?php echo esc_attr( $a['rozet'] ); ?>" maxlength="30" placeholder="<?php esc_attr_e( 'This month only', 'puku-toolkit' ); ?>"></p>
							<p data-goster="sade sayac"><label class="erinay-ge-etiket" for="pkd-metin"><?php esc_html_e( 'Announcement', 'puku-toolkit' ); ?></label>
								<input type="text" class="large-text" id="pkd-metin" name="metin" value="<?php echo esc_attr( $a['metin'] ); ?>" maxlength="220">
								<span class="description"><?php echo wp_kses_post( __( 'For bold text you can write <code>&lt;strong&gt;€14.90&lt;/strong&gt;</code>.', 'puku-toolkit' ) ); ?></span></p>
							<div data-goster="kayan">
								<p><label class="erinay-ge-etiket" for="pkd-mesajlar"><?php esc_html_e( 'Messages', 'puku-toolkit' ); ?></label>
									<textarea class="large-text" rows="4" id="pkd-mesajlar" name="mesajlar"><?php echo esc_textarea( implode( "\n", (array) $a['mesajlar'] ) ); ?></textarea>
									<span class="description"><?php echo wp_kses_post( __( 'One message per line (up to 12). To link a message, add a space, a vertical bar, a space and the address at its end: <code>Free shipping | https://site.com/shipping</code>', 'puku-toolkit' ) ); ?></span></p>
								<div class="erinay-ge-satir">
									<span class="erinay-ge-etiket"><?php esc_html_e( 'Speed', 'puku-toolkit' ); ?></span>
									<?php foreach ( array( 'yavas' => __( 'Slow', 'puku-toolkit' ), 'orta' => __( 'Medium', 'puku-toolkit' ), 'hizli' => __( 'Fast', 'puku-toolkit' ) ) as $k => $e ) : ?>
										<label><input type="radio" name="hiz" value="<?php echo esc_attr( $k ); ?>" <?php checked( $a['hiz'], $k ); ?>> <?php echo esc_html( $e ); ?></label>
									<?php endforeach; ?>
								</div>
							</div>
							<div class="erinay-bk-iki" data-goster="sade sayac">
								<p><label class="erinay-ge-etiket" for="pkd-link-yazi"><?php esc_html_e( 'Link text', 'puku-toolkit' ); ?></label>
									<input type="text" id="pkd-link-yazi" name="link_yazi" value="<?php echo esc_attr( $a['link_yazi'] ); ?>" maxlength="40" placeholder="<?php esc_attr_e( 'Buy now', 'puku-toolkit' ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="pkd-link-url"><?php esc_html_e( 'Link address', 'puku-toolkit' ); ?></label>
									<input type="url" id="pkd-link-url" name="link_url" value="<?php echo esc_attr( $a['link_url'] ); ?>" placeholder="https://"></p>
							</div>
							<p><label><input type="checkbox" name="yeni_sekme" value="1" <?php checked( $a['yeni_sekme'], 1 ); ?>> <?php esc_html_e( 'Open links in a new tab', 'puku-toolkit' ); ?></label></p>
						</section>

						<section class="erinay-ge-bolum" data-goster="sayac">
							<h2><?php esc_html_e( 'Countdown', 'puku-toolkit' ); ?></h2>
							<p><label class="erinay-ge-etiket" for="pkd-bitis"><?php esc_html_e( 'Campaign end', 'puku-toolkit' ); ?></label>
								<input type="datetime-local" id="pkd-bitis" name="bitis" value="<?php echo esc_attr( $a['bitis'] ); ?>">
								<span class="description"><?php /* translators: %s: site time zone */ echo esc_html( sprintf( __( 'In site time (%s). If left empty, the counter is not shown.', 'puku-toolkit' ), wp_timezone_string() ) ); ?></span></p>
							<p><label><input type="checkbox" name="gizle" value="1" <?php checked( $a['gizle'], 1 ); ?>> <?php esc_html_e( 'Remove the bar automatically when time is up', 'puku-toolkit' ); ?></label></p>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'When and where', 'puku-toolkit' ); ?></h2>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="pkd-bas"><?php esc_html_e( 'Start showing', 'puku-toolkit' ); ?></label>
									<input type="datetime-local" id="pkd-bas" name="bas" value="<?php echo esc_attr( $a['bas'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="pkd-son"><?php esc_html_e( 'Stop showing', 'puku-toolkit' ); ?></label>
									<input type="datetime-local" id="pkd-son" name="son" value="<?php echo esc_attr( $a['son'] ); ?>"></p>
							</div>
							<p class="description" style="margin-top:-6px"><?php esc_html_e( 'Both are optional. If empty, the bar shows as long as it is on.', 'puku-toolkit' ); ?></p>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="pkd-sayfalar"><?php esc_html_e( 'Pages', 'puku-toolkit' ); ?></label>
									<select id="pkd-sayfalar" name="sayfalar">
										<?php foreach ( array( 'hepsi' => __( 'All pages', 'puku-toolkit' ), 'ana' => __( 'Home page only', 'puku-toolkit' ), 'ana_haric' => __( 'All except the home page', 'puku-toolkit' ) ) as $k => $e ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $a['sayfalar'], $k ); ?>><?php echo esc_html( $e ); ?></option>
										<?php endforeach; ?>
									</select></p>
								<p><label class="erinay-ge-etiket" for="pkd-cihaz"><?php esc_html_e( 'Device', 'puku-toolkit' ); ?></label>
									<select id="pkd-cihaz" name="cihaz">
										<?php foreach ( array( 'hepsi' => __( 'Every device', 'puku-toolkit' ), 'telefon' => __( 'Phones only', 'puku-toolkit' ), 'masaustu' => __( 'Computers only', 'puku-toolkit' ) ) as $k => $e ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $a['cihaz'], $k ); ?>><?php echo esc_html( $e ); ?></option>
										<?php endforeach; ?>
									</select></p>
							</div>
							<p><label><input type="checkbox" name="kapat" value="1" <?php checked( $a['kapat'], 1 ); ?>> <?php esc_html_e( 'Visitors can close the bar', 'puku-toolkit' ); ?></label></p>
							<?php
							$secim = '<select name="gun">';
							foreach ( array( 0 => __( 'until the browser is closed', 'puku-toolkit' ), 1 => 1, 3 => 3, 7 => 7, 30 => 30 ) as $g => $e ) {
								/* translators: %d: number of days */
								$yazi   = is_int( $e ) ? sprintf( _n( '%d day', '%d days', $e, 'puku-toolkit' ), $e ) : $e;
								$secim .= '<option value="' . (int) $g . '"' . selected( (int) $a['gun'], $g, false ) . '>' . esc_html( $yazi ) . '</option>';
							}
							$secim .= '</select>';
							?>
							<p><label><?php /* translators: %s: duration dropdown */ echo wp_kses( sprintf( esc_html__( 'After closing, keep it hidden %s', 'puku-toolkit' ), $secim ), array( 'select' => array( 'name' => true ), 'option' => array( 'value' => true, 'selected' => true ) ) ); ?></label>
								<span class="description"><?php esc_html_e( 'If you change the text, the bar shows again to those who closed it.', 'puku-toolkit' ); ?></span></p>
						</section>

						<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
					</div>
					<div>
						<?php Erinay_Yardim::onizleme_sutunu( __( 'In the preview the bar always shows regardless of the date and device settings; the close button is not remembered. Without an end date the counter shows a sample time.', 'puku-toolkit' ) ); ?>
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}
