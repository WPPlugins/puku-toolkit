<?php
/**
 * WhatsApp ve arama butonu: ayar sayfası (canlı önizlemeli) ve pano kutucuğu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Iletisim_Sayfa {

	const SAYFA = 'erinay-iletisim';

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'admin_post_erinay_iletisim_kaydet', array( __CLASS__, 'kaydet' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'WhatsApp and Call Button', 'puku-toolkit' ), __( 'WhatsApp button', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false !== strpos( $hook, self::SAYFA ) ) {
			Erinay_Yardim::ayar_dosyalari( home_url( '/' ), Erinay_Iletisim::NONCE );
		}
	}

	public static function kutucuk( $k ) {
		$a = Erinay_Iletisim::kayitli();
		$t = Erinay_Iletisim::toplam( 7 );
		$k[] = array(
			'etiket' => __( 'WhatsApp button (7 days)', 'puku-toolkit' ),
			/* translators: %d: number of clicks */
			'deger'  => ( $a['whatsapp'] || $a['telefon'] || $a['kisiler'] ) ? sprintf( _n( '%d click', '%d clicks', $t['wa'] + $t['ara'], 'puku-toolkit' ), $t['wa'] + $t['ara'] ) : __( 'No number', 'puku-toolkit' ),
			'ikon'   => 'dashicons-whatsapp',
			'ton'    => ( $a['whatsapp'] || $a['telefon'] || $a['kisiler'] ) ? 'iyi' : 'uyari',
			/* translators: 1: WhatsApp clicks, 2: call clicks */
			'alt'    => sprintf( __( 'WhatsApp %1$d · Call %2$d', 'puku-toolkit' ), $t['wa'], $t['ara'] ),
			'link'   => admin_url( 'admin.php?page=' . self::SAYFA ),
		);
		return $k;
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_iletisim' );
		update_option( Erinay_Iletisim::SECENEK, Erinay_Iletisim::temizle( Erinay_Yardim::girdi( 'post' ) ), true );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SAYFA . '&kaydedildi=1' ) );
		exit;
	}

	private static function cihaz_secici( $ad, $deger ) {
		$secenek = array(
			'hepsi'    => __( 'Everywhere', 'puku-toolkit' ),
			'telefon'  => __( 'Phones only', 'puku-toolkit' ),
			'masaustu' => __( 'Computers only', 'puku-toolkit' ),
			'kapali'   => __( 'Do not show', 'puku-toolkit' ),
		);
		echo '<select name="' . esc_attr( $ad ) . '">';
		foreach ( $secenek as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $deger, $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select>';
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a     = Erinay_Iletisim::kayitli();
		$t7    = Erinay_Iletisim::toplam( 7 );
		$t30   = Erinay_Iletisim::toplam( 30 );
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$sayfa = get_pages( array( 'number' => 150, 'sort_column' => 'menu_order,post_title' ) );
		$woo   = class_exists( 'WooCommerce' );
		?>
		<div class="wrap erinay-ge erinay-eri-ayar">
			<h1><?php esc_html_e( 'WhatsApp and call button', 'puku-toolkit' ); ?></h1>
			<?php if ( Erinay_Yardim::sorgu( 'kaydedildi' ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved. The cache was cleared; the change is visible on the site right away.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! $a['whatsapp'] && ! $a['telefon'] && ! $a['kisiler'] ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'No number has been entered yet; the button is not shown on the site. The preview uses a sample number.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
				<input type="hidden" name="action" value="erinay_iletisim_kaydet">
				<?php wp_nonce_field( 'erinay_iletisim' ); ?>

				<div class="erinay-ge-duzen">
					<div class="erinay-ge-ayarlar">

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Numbers', 'puku-toolkit' ); ?></h2>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="eri-wa"><?php esc_html_e( 'WhatsApp number', 'puku-toolkit' ); ?></label>
									<input type="tel" id="eri-wa" name="whatsapp" value="<?php echo esc_attr( $a['whatsapp'] ); ?>" placeholder="0555 123 45 67">
									<span class="description"><?php esc_html_e( 'Write it with the country code (e.g. +44 7700 900123). Turkish numbers starting with 0 get the country code (90) automatically.', 'puku-toolkit' ); ?></span></p>
								<p><label class="erinay-ge-etiket" for="eri-tel"><?php esc_html_e( 'Call number', 'puku-toolkit' ); ?></label>
									<input type="tel" id="eri-tel" name="telefon" value="<?php echo esc_attr( $a['telefon'] ); ?>" placeholder="0224 123 45 67">
									<span class="description"><?php esc_html_e( 'If left empty, the call button is not shown.', 'puku-toolkit' ); ?></span></p>
								<p><label class="erinay-ge-etiket"><?php esc_html_e( 'WhatsApp button', 'puku-toolkit' ); ?></label><?php self::cihaz_secici( 'wa_cihaz', $a['wa_cihaz'] ); ?></p>
								<p><label class="erinay-ge-etiket"><?php esc_html_e( 'Call button', 'puku-toolkit' ); ?></label><?php self::cihaz_secici( 'ara_cihaz', $a['ara_cihaz'] ); ?>
									<span class="description"><?php esc_html_e( 'Computers cannot make calls, so "Phones only" is recommended.', 'puku-toolkit' ); ?></span></p>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Design', 'puku-toolkit' ); ?></h2>
							<div class="erinay-ge-sablonlar">
								<?php foreach ( Erinay_Iletisim::sablonlar() as $slug => $s ) : ?>
									<label class="erinay-ge-sablon">
										<input type="radio" name="sablon" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $a['sablon'], $slug ); ?>>
										<span class="erinay-ge-mini mini-eri-<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><b></b><em></em></span>
										<span class="erinay-ge-sablon-ad"><?php echo esc_html( $s['ad'] ); ?></span>
										<span class="erinay-ge-sablon-aciklama"><?php echo esc_html( $s['aciklama'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Position', 'puku-toolkit' ); ?></span>
								<label><input type="radio" name="konum" value="sag" <?php checked( $a['konum'], 'sag' ); ?>> <?php esc_html_e( 'Bottom right corner', 'puku-toolkit' ); ?></label>
								&nbsp; <label><input type="radio" name="konum" value="sol" <?php checked( $a['konum'], 'sol' ); ?>> <?php esc_html_e( 'Bottom left corner', 'puku-toolkit' ); ?></label>
							</div>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Accent color', 'puku-toolkit' ); ?></span>
								<?php Erinay_Yardim::renk_secici( $a['renk'] ); ?>
								<span class="description"><?php esc_html_e( 'Used on the call button and the labeled button. WhatsApp parts stay green so they are recognizable.', 'puku-toolkit' ); ?></span>
							</div>
						</section>

						<section class="erinay-ge-bolum" data-goster="hap">
							<h2><?php esc_html_e( 'Button text', 'puku-toolkit' ); ?></h2>
							<p><input type="text" class="regular-text" name="dugme" value="<?php echo esc_attr( $a['dugme'] ); ?>" maxlength="30" placeholder="<?php esc_attr_e( 'Message us', 'puku-toolkit' ); ?>"></p>
						</section>

						<section class="erinay-ge-bolum" data-goster="kart ekip">
							<h2><?php esc_html_e( 'Card texts', 'puku-toolkit' ); ?></h2>
							<p><label class="erinay-ge-etiket" for="eri-baslik"><?php esc_html_e( 'Title', 'puku-toolkit' ); ?></label>
								<input type="text" class="regular-text" id="eri-baslik" name="baslik" value="<?php echo esc_attr( $a['baslik'] ); ?>" maxlength="60" placeholder="<?php echo esc_attr( $site ); ?>"></p>
							<p data-goster="kart"><label class="erinay-ge-etiket" for="eri-selam"><?php esc_html_e( 'Welcome message', 'puku-toolkit' ); ?></label>
								<textarea class="large-text" rows="2" id="eri-selam" name="selam" maxlength="300"><?php echo esc_textarea( $a['selam'] ); ?></textarea></p>
							<p><label class="erinay-ge-etiket" for="eri-alt"><?php esc_html_e( 'Subtitle', 'puku-toolkit' ); ?></label>
								<input type="text" class="large-text" id="eri-alt" name="alt_baslik" value="<?php echo esc_attr( $a['alt_baslik'] ); ?>" maxlength="90"></p>
						</section>

						<section class="erinay-ge-bolum" data-goster="ekip">
							<h2><?php esc_html_e( 'Team list', 'puku-toolkit' ); ?></h2>
							<p class="description" style="margin-top:0"><?php /* translators: %d: maximum number of people */ echo esc_html( sprintf( __( 'Up to %d people or departments. Rows without a name and number are not shown. If no row is filled, the WhatsApp number above is used.', 'puku-toolkit' ), Erinay_Iletisim::KISI ) ); ?></p>
							<div class="erinay-eri-kisiler">
								<?php for ( $i = 0; $i < Erinay_Iletisim::KISI; $i++ ) : ?>
									<?php $k = isset( $a['kisiler'][ $i ] ) ? $a['kisiler'][ $i ] : array( 'ad' => '', 'gorev' => '', 'numara' => '' ); ?>
									<div class="erinay-eri-kisi">
										<input type="text" name="kisiler[<?php echo (int) $i; ?>][ad]" value="<?php echo esc_attr( $k['ad'] ); ?>" placeholder="<?php echo esc_attr( 0 === $i ? __( 'Sales', 'puku-toolkit' ) : ( 1 === $i ? __( 'Support', 'puku-toolkit' ) : __( 'Name or department', 'puku-toolkit' ) ) ); ?>" maxlength="40" aria-label="<?php /* translators: %d: row number */ echo esc_attr( sprintf( __( 'Name %d', 'puku-toolkit' ), $i + 1 ) ); ?>">
										<input type="text" name="kisiler[<?php echo (int) $i; ?>][gorev]" value="<?php echo esc_attr( $k['gorev'] ); ?>" placeholder="<?php esc_attr_e( 'Role (optional)', 'puku-toolkit' ); ?>" maxlength="40" aria-label="<?php /* translators: %d: row number */ echo esc_attr( sprintf( __( 'Role %d', 'puku-toolkit' ), $i + 1 ) ); ?>">
										<input type="tel" name="kisiler[<?php echo (int) $i; ?>][numara]" value="<?php echo esc_attr( $k['numara'] ); ?>" placeholder="0555 ..." aria-label="<?php /* translators: %d: row number */ echo esc_attr( sprintf( __( 'Number %d', 'puku-toolkit' ), $i + 1 ) ); ?>">
									</div>
								<?php endfor; ?>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Ready message', 'puku-toolkit' ); ?></h2>
							<p><textarea class="large-text" rows="2" name="mesaj" maxlength="300"><?php echo esc_textarea( $a['mesaj'] ); ?></textarea>
								<span class="description"><?php echo wp_kses_post( __( 'When the visitor opens WhatsApp, this text is ready in the box. <code>{sayfa}</code> becomes the page title, <code>{url}</code> the page address and <code>{site}</code> the site name.', 'puku-toolkit' ) ); ?></span></p>
							<?php if ( $woo ) : ?>
								<p><label class="erinay-ge-etiket"><?php esc_html_e( 'On product pages', 'puku-toolkit' ); ?></label>
									<textarea class="large-text" rows="2" name="urun_mesaj" maxlength="300"><?php echo esc_textarea( $a['urun_mesaj'] ); ?></textarea>
									<span class="description"><?php echo wp_kses_post( __( '<code>{urun}</code> becomes the product name.', 'puku-toolkit' ) ); ?></span></p>
							<?php else : ?>
								<input type="hidden" name="urun_mesaj" value="<?php echo esc_attr( $a['urun_mesaj'] ); ?>">
							<?php endif; ?>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Opening hours', 'puku-toolkit' ); ?></h2>
							<label><input type="checkbox" name="saat_aktif" value="1" <?php checked( $a['saat_aktif'], 1 ); ?>> <?php esc_html_e( 'Use opening hours', 'puku-toolkit' ); ?></label>
							<p class="description"><?php /* translators: %s: current site time */ echo esc_html( sprintf( __( 'If off, the button always shows "online". Hours follow the site\'s time zone (now %s).', 'puku-toolkit' ), wp_date( 'H:i' ) ) ); ?></p>
							<table class="erinay-eri-saatler">
								<?php foreach ( Erinay_Iletisim::gun_adlari() as $i => $gun ) : ?>
									<?php $g = $a['gunler'][ $i ]; ?>
									<tr>
										<th><label><input type="checkbox" name="gunler[<?php echo (int) $i; ?>][acik]" value="1" <?php checked( $g['acik'], 1 ); ?>> <?php echo esc_html( $gun ); ?></label></th>
										<td><input type="time" name="gunler[<?php echo (int) $i; ?>][bas]" value="<?php echo esc_attr( $g['bas'] ); ?>" aria-label="<?php /* translators: %s: day name */ echo esc_attr( sprintf( __( '%s start', 'puku-toolkit' ), $gun ) ); ?>"> – <input type="time" name="gunler[<?php echo (int) $i; ?>][bit]" value="<?php echo esc_attr( $g['bit'] ); ?>" aria-label="<?php /* translators: %s: day name */ echo esc_attr( sprintf( __( '%s end', 'puku-toolkit' ), $gun ) ); ?>"></td>
									</tr>
								<?php endforeach; ?>
							</table>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Outside business hours', 'puku-toolkit' ); ?></span>
								<label><input type="radio" name="mesai_disi" value="not" <?php checked( $a['mesai_disi'], 'not' ); ?>> <?php esc_html_e( 'Show the button with this note:', 'puku-toolkit' ); ?></label>
								<input type="text" class="large-text" name="kapali_not" value="<?php echo esc_attr( $a['kapali_not'] ); ?>" maxlength="160" style="margin:6px 0 8px">
								<label><input type="radio" name="mesai_disi" value="gizle" <?php checked( $a['mesai_disi'], 'gizle' ); ?>> <?php esc_html_e( 'Hide the button', 'puku-toolkit' ); ?></label>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Appearance', 'puku-toolkit' ); ?></h2>
							<p><label><?php /* translators: %s: number input */ printf( esc_html__( 'Appear %s seconds after the page opens', 'puku-toolkit' ), '<input type="number" name="gecikme" min="0" max="30" value="' . (int) $a['gecikme'] . '" class="small-text">' ); ?></label></p>
							<p><label><input type="checkbox" name="dikkat" value="1" <?php checked( $a['dikkat'], 1 ); ?>> <?php esc_html_e( 'Shake gently once when it first appears', 'puku-toolkit' ); ?></label>
								<span class="description"><?php esc_html_e( 'It does not shake if "reduce motion" is on in the visitor\'s device.', 'puku-toolkit' ); ?></span></p>
							<?php if ( $woo ) : ?>
								<p><label><input type="checkbox" name="gizle_woo" value="1" <?php checked( $a['gizle_woo'], 1 ); ?>> <?php esc_html_e( 'Hide on the cart and checkout pages', 'puku-toolkit' ); ?></label></p>
							<?php else : ?>
								<input type="hidden" name="gizle_woo" value="<?php echo (int) $a['gizle_woo']; ?>">
							<?php endif; ?>
							<?php if ( $sayfa ) : ?>
								<details class="erinay-eri-gizli">
									<summary><?php esc_html_e( 'Pages where the button does not appear', 'puku-toolkit' ); ?><?php echo $a['gizli'] ? ' (' . count( $a['gizli'] ) . ')' : ''; ?></summary>
									<div>
										<?php foreach ( $sayfa as $s ) : ?>
											<label><input type="checkbox" name="gizli[]" value="<?php echo (int) $s->ID; ?>" <?php checked( in_array( (int) $s->ID, $a['gizli'], true ) ); ?>> <?php echo esc_html( $s->post_title ? $s->post_title : __( '(no title)', 'puku-toolkit' ) ); ?></label>
										<?php endforeach; ?>
									</div>
								</details>
							<?php endif; ?>
						</section>

						<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
					</div>

					<div>
						<?php Erinay_Yardim::onizleme_sutunu( __( 'The preview is shown on your home page; links do not work here. Use the phone button to see the bottom bar.', 'puku-toolkit' ) ); ?>
						<section class="erinay-ge-bolum" style="margin-top:16px">
							<h2><?php esc_html_e( 'Clicks', 'puku-toolkit' ); ?></h2>
							<div class="erinay-eri-sayilar">
								<div><span><?php esc_html_e( 'Last 7 days', 'puku-toolkit' ); ?></span><b><?php echo (int) $t7['wa']; ?></b><small>WhatsApp</small></div>
								<div><span><?php esc_html_e( 'Last 7 days', 'puku-toolkit' ); ?></span><b><?php echo (int) $t7['ara']; ?></b><small><?php esc_html_e( 'Calls', 'puku-toolkit' ); ?></small></div>
								<div><span><?php esc_html_e( 'Last 30 days', 'puku-toolkit' ); ?></span><b><?php echo (int) $t30['wa']; ?></b><small>WhatsApp</small></div>
								<div><span><?php esc_html_e( 'Last 30 days', 'puku-toolkit' ); ?></span><b><?php echo (int) $t30['ara']; ?></b><small><?php esc_html_e( 'Calls', 'puku-toolkit' ); ?></small></div>
							</div>
							<p class="description"><?php esc_html_e( 'Repeat clicks by the same person within 30 seconds count once. If the site has Google Analytics, clicks are also sent there as the "erinay_iletisim" event.', 'puku-toolkit' ); ?></p>
						</section>
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}
