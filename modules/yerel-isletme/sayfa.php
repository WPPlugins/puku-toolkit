<?php
/**
 * Yerel işletme bilgisi: ayar sayfası, şema görünümü ve pano kutucuğu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Yerel_Sayfa {

	const SAYFA = 'erinay-yerel';

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		add_action( 'admin_post_erinay_yerel_kaydet', array( __CLASS__, 'kaydet' ) );
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Local Business Info', 'puku-toolkit' ), __( 'Local business', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		Erinay_Yardim::ayar_dosyalari( home_url( '/' ), 'erinay_yerel_yok' );
		$u = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'erinay-yerel-panel', $u . 'panel.css', array( 'erinay-ayar-sayfasi' ), (string) filemtime( __DIR__ . '/assets/panel.css' ) );
		wp_enqueue_script( 'erinay-yerel-panel', $u . 'panel.js', array(), (string) filemtime( __DIR__ . '/assets/panel.js' ), true );
		wp_localize_script(
			'erinay-yerel-panel',
			'erinayYerelMetin',
			array(
				'foto' => __( 'Business photo', 'puku-toolkit' ),
				'sec'  => __( 'Select', 'puku-toolkit' ),
				'yok'  => __( 'None', 'puku-toolkit' ),
			)
		);
	}

	private static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	public static function kutucuk( $k ) {
		$a     = Erinay_Yerel::kayitli();
		$l     = Erinay_Yerel::kontrol( $a );
		$tamam = count( array_filter( $l, function ( $x ) {
			return $x[1];
		} ) );
		$eksik = array();
		foreach ( $l as $x ) {
			if ( $x[2] && ! $x[1] ) {
				$eksik[] = mb_strtolower( $x[0] );
			}
		}
		$k[] = array(
			'etiket' => __( 'Local business info', 'puku-toolkit' ),
			/* translators: 1: completed items, 2: total items */
			'deger'  => sprintf( __( '%1$d / %2$d details', 'puku-toolkit' ), $tamam, count( $l ) ),
			'ikon'   => 'dashicons-location-alt',
			'ton'    => $eksik ? 'uyari' : 'iyi',
			/* translators: %s: list of missing details */
			'alt'    => $eksik ? sprintf( __( 'Missing: %s', 'puku-toolkit' ), implode( ', ', $eksik ) ) : __( 'Being reported to Google', 'puku-toolkit' ),
			'link'   => self::url(),
		);
		return $k;
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_yerel' );
		$eski = Erinay_Yerel::kayitli();
		$yeni = Erinay_Yerel::temizle( Erinay_Yardim::girdi( 'post', array( 'harita' => 'url', 'sosyal' => 'url_satir' ) ) );
		update_option( Erinay_Yerel::SECENEK, $yeni, false );
		Erinay_Yardim::onbellek_temizle();
		$arg = array( 'durum' => 'kaydedildi' );
		if ( $yeni['harita'] && $yeni['harita'] !== $eski['harita'] && '' === $yeni['enlem'] ) {
			$arg['durum'] = 'konum_yok';
		}
		wp_safe_redirect( self::url( $arg ) );
		exit;
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$a     = Erinay_Yerel::kayitli();
		$durum = Erinay_Yardim::sorgu( 'durum' );
		$test  = 'https://search.google.com/test/rich-results?url=' . rawurlencode( home_url( '/' ) );
		$gorsel = $a['gorsel_id'] ? wp_get_attachment_image_url( $a['gorsel_id'], 'medium' ) : '';
		$cakisan = array();
		if ( defined( 'WPSEO_VERSION' ) ) {
			$cakisan[] = 'Yoast SEO';
		}
		if ( class_exists( 'RankMath' ) ) {
			$cakisan[] = 'Rank Math';
		}
		?>
		<div class="wrap erinay-ge erinay-eri-ayar">
			<h1><?php esc_html_e( 'Local business info', 'puku-toolkit' ); ?></h1>
			<?php if ( 'kaydedildi' === $durum ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved. Google reads your page with the new details on its next crawl; you can check right away with "Test on Google" on the right.', 'puku-toolkit' ); ?></p></div>
			<?php elseif ( 'konum_yok' === $durum ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Saved, but the location could not be read from the map link. Right-click your business in Google Maps and type the numbers on the first line (latitude, longitude) below by hand.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $cakisan ) : ?>
				<div class="notice notice-info"><p><?php /* translators: %s: plugin names */ echo esc_html( sprintf( __( '%s is installed on your site. It also adds organization info (Organization); this is not a conflict. Only if you also filled in that plugin\'s "local business" settings, empty one of them.', 'puku-toolkit' ), implode( ', ', $cakisan ) ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
				<input type="hidden" name="action" value="erinay_yerel_kaydet">
				<?php wp_nonce_field( 'erinay_yerel' ); ?>
				<div class="erinay-ge-duzen">
					<div class="erinay-ge-ayarlar">

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Business', 'puku-toolkit' ); ?></h2>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="ey-ad"><?php esc_html_e( 'Business name', 'puku-toolkit' ); ?></label>
									<input type="text" class="regular-text" id="ey-ad" name="ad" value="<?php echo esc_attr( $a['ad'] ); ?>" maxlength="120"></p>
								<p><label class="erinay-ge-etiket" for="ey-tur"><?php esc_html_e( 'Business type', 'puku-toolkit' ); ?></label>
									<select id="ey-tur" name="tur">
										<?php foreach ( Erinay_Yerel::turler() as $k => $e ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $a['tur'], $k ); ?>><?php echo esc_html( $e ); ?></option>
										<?php endforeach; ?>
									</select></p>
							</div>
							<p><label class="erinay-ge-etiket" for="ey-aciklama"><?php esc_html_e( 'Short description', 'puku-toolkit' ); ?></label>
								<textarea class="large-text" rows="2" id="ey-aciklama" name="aciklama" maxlength="500"><?php echo esc_textarea( $a['aciklama'] ); ?></textarea></p>
							<div class="erinay-bk-iki">
								<div><span class="erinay-ge-etiket"><?php esc_html_e( 'Logo', 'puku-toolkit' ); ?></span><?php Erinay_Yardim::logo_secici( $a['logo_id'] ); ?></div>
								<div><span class="erinay-ge-etiket"><?php esc_html_e( 'Business photo', 'puku-toolkit' ); ?></span>
									<div class="erinay-ge-logo">
										<span class="erinay-ge-logo-kutu ey-gorsel-kutu" id="ey-gorsel-onizleme"<?php echo $gorsel ? ' style="background-image:url(' . esc_url( $gorsel ) . ')"' : ''; ?>><?php echo $gorsel ? '' : '<em>' . esc_html__( 'None', 'puku-toolkit' ) . '</em>'; ?></span>
										<input type="hidden" name="gorsel_id" id="ey-gorsel-id" value="<?php echo (int) $a['gorsel_id']; ?>">
										<div>
											<button type="button" class="button" id="ey-gorsel-sec"><?php esc_html_e( 'Choose photo', 'puku-toolkit' ); ?></button>
											<button type="button" class="button-link" id="ey-gorsel-kaldir"<?php echo $a['gorsel_id'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'puku-toolkit' ); ?></button>
											<p class="description"><?php esc_html_e( 'Shop, office or product. If none is chosen, the logo is used.', 'puku-toolkit' ); ?></p>
										</div>
									</div>
								</div>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Contact and address', 'puku-toolkit' ); ?></h2>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="ey-tel"><?php esc_html_e( 'Phone', 'puku-toolkit' ); ?></label>
									<input type="tel" id="ey-tel" name="telefon" value="<?php echo esc_attr( $a['telefon'] ); ?>" placeholder="+90 224 000 00 00"></p>
								<p><label class="erinay-ge-etiket" for="ey-eposta"><?php esc_html_e( 'Email', 'puku-toolkit' ); ?></label>
									<input type="email" id="ey-eposta" name="eposta" value="<?php echo esc_attr( $a['eposta'] ); ?>"></p>
							</div>
							<p><label class="erinay-ge-etiket" for="ey-sokak"><?php esc_html_e( 'Street address', 'puku-toolkit' ); ?></label>
								<input type="text" class="large-text" id="ey-sokak" name="sokak" value="<?php echo esc_attr( $a['sokak'] ); ?>" placeholder="<?php esc_attr_e( 'Street, number', 'puku-toolkit' ); ?>"></p>
							<div class="ey-dortlu">
								<p><label class="erinay-ge-etiket" for="ey-ilce"><?php esc_html_e( 'City / district', 'puku-toolkit' ); ?></label><input type="text" id="ey-ilce" name="ilce" value="<?php echo esc_attr( $a['ilce'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="ey-il"><?php esc_html_e( 'Region / province', 'puku-toolkit' ); ?></label><input type="text" id="ey-il" name="il" value="<?php echo esc_attr( $a['il'] ); ?>"></p>
								<p><label class="erinay-ge-etiket" for="ey-posta"><?php esc_html_e( 'Postal code', 'puku-toolkit' ); ?></label><input type="text" id="ey-posta" name="posta" value="<?php echo esc_attr( $a['posta'] ); ?>" maxlength="10"></p>
								<p><label class="erinay-ge-etiket" for="ey-ulke"><?php esc_html_e( 'Country', 'puku-toolkit' ); ?></label><input type="text" id="ey-ulke" name="ulke" value="<?php echo esc_attr( $a['ulke'] ); ?>" maxlength="2" style="width:60px"></p>
							</div>
							<p><label class="erinay-ge-etiket" for="ey-harita"><?php esc_html_e( 'Google Maps link', 'puku-toolkit' ); ?></label>
								<input type="url" class="large-text" id="ey-harita" name="harita" value="<?php echo esc_attr( $a['harita'] ); ?>" placeholder="https://maps.app.goo.gl/…">
								<span class="description"><?php esc_html_e( 'Open your business on the map and use "Share → Copy link". When you save, the location is read from this link.', 'puku-toolkit' ); ?></span></p>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="ey-enlem"><?php esc_html_e( 'Latitude', 'puku-toolkit' ); ?></label><input type="text" id="ey-enlem" name="enlem" value="<?php echo esc_attr( $a['enlem'] ); ?>" placeholder="40.1826"></p>
								<p><label class="erinay-ge-etiket" for="ey-boylam"><?php esc_html_e( 'Longitude', 'puku-toolkit' ); ?></label><input type="text" id="ey-boylam" name="boylam" value="<?php echo esc_attr( $a['boylam'] ); ?>" placeholder="29.0665"></p>
							</div>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Opening hours', 'puku-toolkit' ); ?></h2>
							<p><label><input type="checkbox" name="saat_ekle" value="1" id="ey-saat-ekle" <?php checked( $a['saat_ekle'], 1 ); ?>> <?php esc_html_e( 'Report opening hours to Google', 'puku-toolkit' ); ?></label>
								<span class="description"><?php esc_html_e( 'Wrong hours are worse than no hours; leave this off if you are not sure.', 'puku-toolkit' ); ?></span></p>
							<table class="ey-saatler" id="ey-saatler">
								<?php foreach ( Erinay_Yerel::gunler() as $g => $ad ) : ?>
									<?php $x = $a['saatler'][ $g ]; ?>
									<tr data-durum="<?php echo esc_attr( $x['durum'] ); ?>">
										<th scope="row"><?php echo esc_html( $ad[0] ); ?></th>
										<td><select name="saatler[<?php echo esc_attr( $g ); ?>][durum]" aria-label="<?php echo esc_attr( $ad[0] ); ?>">
											<option value="acik" <?php selected( $x['durum'], 'acik' ); ?>><?php esc_html_e( 'Open', 'puku-toolkit' ); ?></option>
											<option value="24" <?php selected( $x['durum'], '24' ); ?>><?php esc_html_e( 'Open 24 hours', 'puku-toolkit' ); ?></option>
											<option value="kapali" <?php selected( $x['durum'], 'kapali' ); ?>><?php esc_html_e( 'Closed', 'puku-toolkit' ); ?></option>
										</select></td>
										<td class="ey-aralik"><input type="time" name="saatler[<?php echo esc_attr( $g ); ?>][ac]" value="<?php echo esc_attr( $x['ac'] ); ?>" aria-label="<?php /* translators: %s: day name */ echo esc_attr( sprintf( __( '%s opening', 'puku-toolkit' ), $ad[0] ) ); ?>"> – <input type="time" name="saatler[<?php echo esc_attr( $g ); ?>][kapa]" value="<?php echo esc_attr( $x['kapa'] ); ?>" aria-label="<?php /* translators: %s: day name */ echo esc_attr( sprintf( __( '%s closing', 'puku-toolkit' ), $ad[0] ) ); ?>"></td>
									</tr>
								<?php endforeach; ?>
							</table>
							<p><button type="button" class="button-link" id="ey-saat-kopyala"><?php esc_html_e( 'Copy Monday\'s hours to all weekdays', 'puku-toolkit' ); ?></button></p>
						</section>

						<section class="erinay-ge-bolum">
							<h2><?php esc_html_e( 'Other', 'puku-toolkit' ); ?></h2>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket" for="ey-fiyat"><?php esc_html_e( 'Price range', 'puku-toolkit' ); ?></label>
									<input type="text" id="ey-fiyat" name="fiyat" value="<?php echo esc_attr( $a['fiyat'] ); ?>" maxlength="30" placeholder="$$">
									<span class="description"><?php esc_html_e( '$ (cheap) – $$$$ (expensive), or a range such as "20-50 USD".', 'puku-toolkit' ); ?></span></p>
								<p><label class="erinay-ge-etiket" for="ey-bolge"><?php esc_html_e( 'Areas served', 'puku-toolkit' ); ?></label>
									<input type="text" id="ey-bolge" name="bolge" value="<?php echo esc_attr( $a['bolge'] ); ?>" placeholder="<?php esc_attr_e( 'City A, City B', 'puku-toolkit' ); ?>">
									<span class="description"><?php esc_html_e( 'Separate with commas. If you provide on-site service.', 'puku-toolkit' ); ?></span></p>
							</div>
							<p><label class="erinay-ge-etiket" for="ey-sosyal"><?php esc_html_e( 'Social accounts and profiles', 'puku-toolkit' ); ?></label>
								<textarea class="large-text code" rows="3" id="ey-sosyal" name="sosyal" placeholder="https://www.instagram.com/…"><?php echo esc_textarea( implode( "\n", (array) $a['sosyal'] ) ); ?></textarea>
								<span class="description"><?php esc_html_e( 'One address per line: Instagram, Facebook, LinkedIn, Google business profile.', 'puku-toolkit' ); ?></span></p>
							<div class="erinay-ge-satir">
								<span class="erinay-ge-etiket"><?php esc_html_e( 'Where to add the info', 'puku-toolkit' ); ?></span>
								<label><input type="radio" name="yer" value="ana" <?php checked( $a['yer'], 'ana' ); ?>> <?php esc_html_e( 'Home page only (recommended)', 'puku-toolkit' ); ?></label>
								<label><input type="radio" name="yer" value="hepsi" <?php checked( $a['yer'], 'hepsi' ); ?>> <?php esc_html_e( 'All pages', 'puku-toolkit' ); ?></label>
							</div>
						</section>

						<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
					</div>

					<div>
						<div class="erinay-ge-onizleme ey-yan">
							<div class="erinay-ge-onizleme-ust"><strong><?php esc_html_e( 'Info sent to Google', 'puku-toolkit' ); ?></strong></div>
							<ul class="ey-kontrol">
								<?php foreach ( Erinay_Yerel::kontrol( $a ) as $x ) : ?>
									<li class="<?php echo $x[1] ? 'tamam' : ( $x[2] ? 'eksik' : 'oneri' ); ?>">
										<span class="dashicons <?php echo $x[1] ? 'dashicons-yes-alt' : ( $x[2] ? 'dashicons-warning' : 'dashicons-marker' ); ?>" aria-hidden="true"></span>
										<span><strong><?php echo esc_html( $x[0] ); ?></strong><?php echo $x[1] ? '' : ( $x[2] ? ' <em>' . esc_html__( 'required', 'puku-toolkit' ) . '</em>' : ' <em>' . esc_html__( 'recommended', 'puku-toolkit' ) . '</em>' ); ?>
											<?php if ( ! $x[1] ) : ?><small><?php echo esc_html( $x[3] ); ?></small><?php endif; ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
							<?php if ( Erinay_Yerel::yeterli( $a ) ) : ?>
								<p><a class="button button-primary" href="<?php echo esc_url( $test ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Test on Google', 'puku-toolkit' ); ?></a>
									<span class="description"><?php esc_html_e( 'After saving. The page opens in a new tab.', 'puku-toolkit' ); ?></span></p>
								<details class="ey-json">
									<summary><?php esc_html_e( 'Show the code', 'puku-toolkit' ); ?></summary>
									<pre><?php echo esc_html( Erinay_Yerel::json( $a ) ); ?></pre>
								</details>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'The info is added to your site once the business name and an address or phone are entered.', 'puku-toolkit' ); ?></p>
							<?php endif; ?>
							<p class="description"><?php esc_html_e( 'Visitors do not see this info; search engines read it. It should match the name, address and phone in your Google Business Profile.', 'puku-toolkit' ); ?></p>
						</div>
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}
