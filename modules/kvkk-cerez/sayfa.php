<?php
/**
 * KVKK çerez bandı: ayar sayfası (canlı önizlemeli), kod taraması, onay kayıtları ve pano kutucuğu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Cerez_Sayfa {

	const SAYFA = 'erinay-cerez';
	const TARAMA = 'erinay_cerez_tarama';
	const ADET   = 50;

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		foreach ( array( 'kaydet', 'tara', 'yenile', 'politika' ) as $e ) {
			add_action( 'admin_post_erinay_cerez_' . $e, array( __CLASS__, 'eylem_' . $e ) );
		}
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Cookie Consent Banner', 'puku-toolkit' ), __( 'Cookie banner', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false !== strpos( $hook, self::SAYFA ) ) {
			Erinay_Yardim::ayar_dosyalari( home_url( '/' ), Erinay_Cerez::NONCE );
		}
	}

	public static function kutucuk( $k ) {
		$o   = Erinay_Cerez::ozet( 30 );
		$a   = Erinay_Cerez::kayitli();
		$yay = $a['politika_id'] && 'publish' === get_post_status( $a['politika_id'] );
		$k[] = array(
			'etiket' => __( 'Cookie consent (30 days)', 'puku-toolkit' ),
			/* translators: %s: percentage */
			'deger'  => $o['toplam'] ? sprintf( __( '%s%% accepted', 'puku-toolkit' ), round( 100 * $o['kabul'] / $o['toplam'] ) ) : __( 'No choices yet', 'puku-toolkit' ),
			'ikon'   => 'dashicons-privacy',
			'ton'    => $yay ? 'iyi' : 'uyari',
			/* translators: 1: number of choices, 2: number of rejections */
			'alt'    => $yay ? sprintf( __( '%1$d choices · %2$d rejected', 'puku-toolkit' ), $o['toplam'], $o['ret'] ) : __( 'Cookie policy is not published', 'puku-toolkit' ),
			'link'   => self::url(),
		);
		return $k;
	}

	private static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	/** Yetki denetimi. Güvenlik kodu (nonce) her eylemde yetki()'den hemen sonra check_admin_referer ile denetlenir. */
	private static function yetki() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
	}

	/* ---------- Eylemler ---------- */

	public static function eylem_kaydet() {
		self::yetki();
		check_admin_referer( 'erinay_cerez' );
		update_option( Erinay_Cerez::SECENEK, Erinay_Cerez::temizle( Erinay_Yardim::girdi( 'post', Erinay_Cerez::girdi_turleri() ) ), true );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( self::url( array( 'durum' => 'kaydedildi' ) ) );
		exit;
	}

	/** Herkesten yeniden onay ister: sürüm artar, eski seçimler geçersiz olur. */
	public static function eylem_yenile() {
		self::yetki();
		check_admin_referer( 'erinay_cerez_yenile' );
		$a          = Erinay_Cerez::kayitli();
		$a['surum'] = (int) $a['surum'] + 1;
		update_option( Erinay_Cerez::SECENEK, $a, true );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( self::url( array( 'sekme' => 'kayitlar', 'durum' => 'yenilendi' ) ) );
		exit;
	}

	/** Politika taslağı silinmiş ya da hiç oluşmamışsa yeniden oluşturur. */
	public static function eylem_politika() {
		self::yetki();
		check_admin_referer( 'erinay_cerez_politika' );
		$a = Erinay_Cerez::kayitli();
		if ( ! $a['politika_id'] || ! get_post( $a['politika_id'] ) || 'trash' === get_post_status( $a['politika_id'] ) ) {
			$a['politika_id'] = 0;
			update_option( Erinay_Cerez::SECENEK, $a, true );
			Erinay_Cerez::ilk_kurulum();
		}
		wp_safe_redirect( self::url( array( 'durum' => 'politika' ) ) );
		exit;
	}

	/** Ana sayfayı ve en son yazıyı açıp tanınan kodları arar. */
	public static function eylem_tara() {
		self::yetki();
		check_admin_referer( 'erinay_cerez_tara' );
		set_transient( self::TARAMA, self::tara(), WEEK_IN_SECONDS );
		wp_safe_redirect( self::url( array( 'durum' => 'tarandi' ) ) . '#kc-kodlar' );
		exit;
	}

	/** Sayfaları açıp tanınan kodları bulur. Sayfa açılamazsa (ör. sunucu kendine bağlanamıyorsa) durur. */
	public static function tara() {
		$adresler = array( home_url( '/' ) );
		$son      = get_posts( array( 'numberposts' => 1, 'post_type' => 'post', 'post_status' => 'publish' ) );
		if ( $son ) {
			$adresler[] = get_permalink( $son[0] );
		}
		$urun = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 1, 'status' => 'publish' ) ) : array();
		if ( $urun ) {
			$adresler[] = get_permalink( $urun[0]->get_id() );
		}
		$bulunan = array();
		$hata    = '';
		$acilan  = 0;
		foreach ( $adresler as $u ) {
			// Sitenin kendi sayfası okunur (çerez taraması; dışarıya istek değil). SSL doğrulaması WordPress'in varsayılanıyla yapılır.
			$c = wp_safe_remote_get( $u, array( 'timeout' => 8, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
			if ( is_wp_error( $c ) || 200 !== (int) wp_remote_retrieve_response_code( $c ) ) {
				/* translators: %s: error message */
				$hata = is_wp_error( $c ) ? sprintf( __( 'The site could not open its own page (%s).', 'puku-toolkit' ), $c->get_error_message() ) : sprintf( /* translators: %d: HTTP status code */ __( 'The page returned code %d.', 'puku-toolkit' ), (int) wp_remote_retrieve_response_code( $c ) );
				break;
			}
			++$acilan;
			$html = (string) wp_remote_retrieve_body( $c );
			foreach ( Erinay_Cerez::bilinenler() as $b ) {
				foreach ( $b[2] as $parca ) {
					if ( false !== stripos( $html, $parca ) ) {
						$bulunan[ $b[0] ] = $b[1];
						break;
					}
				}
			}
		}
		return array( 'zaman' => time(), 'bulunan' => $bulunan, 'hata' => $hata, 'adet' => $acilan );
	}

	/* ---------- Sayfa ---------- */

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$sekme = 'kayitlar' === Erinay_Yardim::sorgu( 'sekme' ) ? 'kayitlar' : 'bant';
		$durum = Erinay_Yardim::sorgu( 'durum' );
		$mesaj = array(
			'kaydedildi' => __( 'Settings saved. The cache was cleared; the change shows on the site right away.', 'puku-toolkit' ),
			'tarandi'    => __( 'Site scanned.', 'puku-toolkit' ),
			'yenilendi'  => __( 'The consent version was raised. All visitors will choose again on their next visit.', 'puku-toolkit' ),
			'politika'   => __( 'The cookie policy draft is ready.', 'puku-toolkit' ),
		);
		?>
		<div class="wrap erinay-ge erinay-eri-ayar">
			<h1><?php esc_html_e( 'Cookie consent banner', 'puku-toolkit' ); ?></h1>
			<nav class="nav-tab-wrapper" style="margin-bottom:16px">
				<a href="<?php echo esc_url( self::url() ); ?>" class="nav-tab<?php echo 'bant' === $sekme ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Banner and settings', 'puku-toolkit' ); ?></a>
				<a href="<?php echo esc_url( self::url( array( 'sekme' => 'kayitlar' ) ) ); ?>" class="nav-tab<?php echo 'kayitlar' === $sekme ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Consent log', 'puku-toolkit' ); ?></a>
			</nav>
			<?php if ( isset( $mesaj[ $durum ] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $mesaj[ $durum ] ); ?></p></div>
			<?php endif; ?>
			<?php 'kayitlar' === $sekme ? self::kayitlar() : self::bant(); ?>
		</div>
		<?php
	}

	private static function bant() {
		$a       = Erinay_Cerez::kayitli();
		$pol     = $a['politika_id'] ? get_post( $a['politika_id'] ) : null;
		$pol_dur = $pol ? get_post_status( $pol ) : '';
		$tarama  = get_transient( self::TARAMA );
		$sayfa   = get_pages( array( 'number' => 200, 'post_status' => 'publish,draft', 'sort_column' => 'post_title' ) );
		?>
		<?php if ( ! $pol || 'trash' === $pol_dur ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'There is no cookie policy page. The banner cannot link to a policy.', 'puku-toolkit' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0 0 8px"><input type="hidden" name="action" value="erinay_cerez_politika"><?php wp_nonce_field( 'erinay_cerez_politika' ); ?><button class="button"><?php esc_html_e( 'Create a draft', 'puku-toolkit' ); ?></button></form></div>
		<?php elseif ( 'publish' !== $pol_dur ) : ?>
			<div class="notice notice-warning"><p><?php echo wp_kses( __( 'The cookie policy is ready as a draft but <strong>not published</strong>. Read the text, edit it for your site and publish it; then the banner links to it.', 'puku-toolkit' ), array( 'strong' => array() ) ); ?>
				<a href="<?php echo esc_url( get_edit_post_link( $pol->ID ) ); ?>"><?php esc_html_e( 'Open the draft', 'puku-toolkit' ); ?></a></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form">
			<input type="hidden" name="action" value="erinay_cerez_kaydet">
			<?php wp_nonce_field( 'erinay_cerez' ); ?>
			<div class="erinay-ge-duzen">
				<div class="erinay-ge-ayarlar">

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Design', 'puku-toolkit' ); ?></h2>
						<div class="erinay-ge-sablonlar">
							<?php foreach ( Erinay_Cerez::sablonlar() as $slug => $s ) : ?>
								<label class="erinay-ge-sablon">
									<input type="radio" name="sablon" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $a['sablon'], $slug ); ?>>
									<span class="erinay-ge-mini mini-eck-<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><b></b><em></em></span>
									<span class="erinay-ge-sablon-ad"><?php echo esc_html( $s['ad'] ); ?></span>
									<span class="erinay-ge-sablon-aciklama"><?php echo esc_html( $s['aciklama'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="erinay-ge-satir">
							<span class="erinay-ge-etiket"><?php esc_html_e( 'Corner', 'puku-toolkit' ); ?></span>
							<label><input type="radio" name="konum" value="sol" <?php checked( $a['konum'], 'sol' ); ?>> <?php esc_html_e( 'Bottom left', 'puku-toolkit' ); ?></label>
							<label><input type="radio" name="konum" value="sag" <?php checked( $a['konum'], 'sag' ); ?>> <?php esc_html_e( 'Bottom right', 'puku-toolkit' ); ?></label>
							<span class="description"><?php esc_html_e( 'Where the corner card and the cookie icon sit. Do not put them in the same corner as the WhatsApp button.', 'puku-toolkit' ); ?></span>
						</div>
						<div class="erinay-ge-satir">
							<span class="erinay-ge-etiket"><?php esc_html_e( 'Button color', 'puku-toolkit' ); ?></span>
							<?php Erinay_Yardim::renk_secici( $a['renk'] ); ?>
						</div>
						<p><label><input type="checkbox" name="simge" value="1" <?php checked( $a['simge'], 1 ); ?>> <?php esc_html_e( 'Keep a small cookie icon in the corner after the choice', 'puku-toolkit' ); ?></label>
							<span class="description"><?php
							/* translators: %s: example HTML link code */
							printf( esc_html__( 'Privacy laws require this so visitors can change their choice. If you turn the icon off, put a %s link somewhere on the site (e.g. the footer).', 'puku-toolkit' ), '<code>' . esc_html( '<a href="#cerez-tercihleri">' . __( 'Cookie preferences', 'puku-toolkit' ) . '</a>' ) . '</code>' );
							?></span></p>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Texts', 'puku-toolkit' ); ?></h2>
						<p><label class="erinay-ge-etiket" for="kc-baslik"><?php esc_html_e( 'Title', 'puku-toolkit' ); ?></label>
							<input type="text" class="large-text" id="kc-baslik" name="baslik" value="<?php echo esc_attr( $a['baslik'] ); ?>" maxlength="80"></p>
						<p><label class="erinay-ge-etiket" for="kc-metin"><?php esc_html_e( 'Description', 'puku-toolkit' ); ?></label>
							<textarea class="large-text" rows="3" id="kc-metin" name="metin" maxlength="400"><?php echo esc_textarea( $a['metin'] ); ?></textarea></p>
						<div class="erinay-bk-iki">
							<p><label class="erinay-ge-etiket" for="kc-kabul"><?php esc_html_e( 'Accept button', 'puku-toolkit' ); ?></label><input type="text" id="kc-kabul" name="kabul" value="<?php echo esc_attr( $a['kabul'] ); ?>" maxlength="30"></p>
							<p><label class="erinay-ge-etiket" for="kc-reddet"><?php esc_html_e( 'Reject button', 'puku-toolkit' ); ?></label><input type="text" id="kc-reddet" name="reddet" value="<?php echo esc_attr( $a['reddet'] ); ?>" maxlength="30"></p>
							<p data-goster="serit kose"><label class="erinay-ge-etiket" for="kc-ayar"><?php esc_html_e( 'Preferences button', 'puku-toolkit' ); ?></label><input type="text" id="kc-ayar" name="ayarlar" value="<?php echo esc_attr( $a['ayarlar'] ); ?>" maxlength="30"></p>
							<p><label class="erinay-ge-etiket" for="kc-pol"><?php esc_html_e( 'Cookie policy page', 'puku-toolkit' ); ?></label>
								<select id="kc-pol" name="politika_id">
									<option value="0"><?php esc_html_e( 'No link', 'puku-toolkit' ); ?></option>
									<?php foreach ( $sayfa as $s ) : ?>
										<option value="<?php echo (int) $s->ID; ?>" <?php selected( (int) $a['politika_id'], (int) $s->ID ); ?>><?php echo esc_html( ( $s->post_title ? $s->post_title : __( '(no title)', 'puku-toolkit' ) ) . ( 'publish' !== $s->post_status ? ' ' . __( '(draft)', 'puku-toolkit' ) : '' ) ); ?></option>
									<?php endforeach; ?>
								</select></p>
						</div>
						<p class="description"><?php esc_html_e( 'Legally, the "Reject" button must be as easy to find as "Accept"; in all three designs they are side by side and the same size.', 'puku-toolkit' ); ?></p>
					</section>

					<section class="erinay-ge-bolum" id="kc-kodlar">
						<h2><?php esc_html_e( 'Codes', 'puku-toolkit' ); ?></h2>
						<p><label><input type="checkbox" name="engelle" value="1" <?php checked( $a['engelle'], 1 ); ?>> <?php esc_html_e( 'Hold known analytics and advertising codes until consent', 'puku-toolkit' ); ?></label>
							<span class="description"><?php esc_html_e( 'Codes such as Meta Pixel, TikTok, Clarity, Hotjar and LinkedIn do not run until the visitor allows them; once allowed, they run without reloading the page.', 'puku-toolkit' ); ?></span></p>
						<div class="erinay-ge-satir">
							<span class="erinay-ge-etiket"><?php esc_html_e( 'Google codes', 'puku-toolkit' ); ?></span>
							<label><input type="radio" name="google" value="engelle" <?php checked( $a['google'], 'engelle' ); ?>> <?php esc_html_e( 'Do not load at all until consent', 'puku-toolkit' ); ?></label><br>
							<label><input type="radio" name="google" value="sinyal" <?php checked( $a['google'], 'sinyal' ); ?>> <?php esc_html_e( 'Load, but follow the consent signal', 'puku-toolkit' ); ?></label>
							<span class="description"><?php esc_html_e( 'Google always receives the "Consent Mode v2" signal. The first option is the most cautious under privacy laws. With the second, Google measures visitors who did not consent without cookies or identifiers; ad and Analytics reports are fuller.', 'puku-toolkit' ); ?></span>
						</div>
						<details class="erinay-eri-gizli">
							<summary><?php esc_html_e( 'Other codes that are not recognized', 'puku-toolkit' ); ?><?php echo $a['ek_analiz'] || $a['ek_reklam'] ? ' (' . (int) ( count( $a['ek_analiz'] ) + count( $a['ek_reklam'] ) ) . ')' : ''; ?></summary>
							<p class="description"><?php echo wp_kses( __( 'On each line, write a distinctive part of the code\'s address or content (e.g. <code>widget.examplechat.com</code>).', 'puku-toolkit' ), array( 'code' => array() ) ); ?></p>
							<div class="erinay-bk-iki">
								<p><label class="erinay-ge-etiket"><?php esc_html_e( 'Analytics', 'puku-toolkit' ); ?></label><textarea class="large-text code" rows="3" name="ek_analiz"><?php echo esc_textarea( implode( "\n", $a['ek_analiz'] ) ); ?></textarea></p>
								<p><label class="erinay-ge-etiket"><?php esc_html_e( 'Advertising', 'puku-toolkit' ); ?></label><textarea class="large-text code" rows="3" name="ek_reklam"><?php echo esc_textarea( implode( "\n", $a['ek_reklam'] ) ); ?></textarea></p>
							</div>
						</details>
						<h3 style="margin:18px 0 4px;font-size:14px"><?php esc_html_e( 'Codes found on the site', 'puku-toolkit' ); ?></h3>
						<?php if ( $tarama ) : ?>
							<?php if ( ! $tarama['adet'] ) : ?>
								<p class="description" style="color:#b32d2e"><?php echo esc_html( $tarama['hata'] ); ?> <?php esc_html_e( 'On some hosting the server cannot connect to its own site; in that case check the codes by hand.', 'puku-toolkit' ); ?></p>
							<?php elseif ( $tarama['bulunan'] ) : ?>
								<ul class="erinay-kc-kodlar">
									<?php
									$google_adlar = array();
									foreach ( Erinay_Cerez::bilinenler() as $b ) {
										if ( ! empty( $b[3] ) ) {
											$google_adlar[] = $b[0];
										}
									}
									foreach ( $tarama['bulunan'] as $ad => $kat ) :
										$g        = in_array( $ad, $google_adlar, true );
										$bekliyor = $g ? 'engelle' === $a['google'] : (bool) $a['engelle'];
										?>
										<li><span><?php echo esc_html( $ad ); ?> <small style="color:#646970">· <?php echo esc_html( Erinay_Cerez::kategoriler()[ $kat ]['ad'] ); ?></small></span>
											<span class="erinay-kc-rozet <?php echo $bekliyor || $g ? 'iyi' : 'uyari'; ?>"><?php echo esc_html( $bekliyor ? __( 'Waiting for consent', 'puku-toolkit' ) : ( $g ? __( 'Follows the consent signal', 'puku-toolkit' ) : __( 'Not held', 'puku-toolkit' ) ) ); ?></span></li>
									<?php endforeach; ?>
								</ul>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'No known analytics or advertising code was found.', 'puku-toolkit' ); ?></p>
							<?php endif; ?>
							<?php if ( $tarama['adet'] ) : ?>
								<p class="description"><?php
								/* translators: 1: number of pages, 2: time ago */
								echo esc_html( sprintf( _n( '%1$d page scanned, %2$s ago.', '%1$d pages scanned, %2$s ago.', (int) $tarama['adet'], 'puku-toolkit' ), (int) $tarama['adet'], human_time_diff( $tarama['zaman'] ) ) );
								/* translators: %s: error message */
								echo $tarama['hata'] ? ' ' . esc_html( sprintf( __( 'One page could not be opened: %s', 'puku-toolkit' ), $tarama['hata'] ) ) : '';
								?></p>
							<?php endif; ?>
						<?php else : ?>
							<p class="description"><?php esc_html_e( 'Scan to see which codes are on your site: the home page, the latest post and a product page (if any) are opened and checked.', 'puku-toolkit' ); ?></p>
						<?php endif; ?>
						<p><button type="submit" class="button" form="kc-tara-form"><?php esc_html_e( 'Scan the site', 'puku-toolkit' ); ?></button></p>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Consent log', 'puku-toolkit' ); ?></h2>
						<p><label><input type="checkbox" name="kayit" value="1" <?php checked( $a['kayit'], 1 ); ?>> <?php esc_html_e( 'Log visitors\' choices', 'puku-toolkit' ); ?></label>
							<span class="description"><?php esc_html_e( 'So you can prove consent, the time, chosen categories, page and a shortened IP (last part 0) are stored. No name, email or similar data is kept.', 'puku-toolkit' ); ?></span></p>
						<p><label><?php esc_html_e( 'Keep for', 'puku-toolkit' ); ?>
							<select name="gun">
								<?php foreach ( array( 30 => __( '30 days', 'puku-toolkit' ), 180 => __( '6 months', 'puku-toolkit' ), 365 => __( '1 year', 'puku-toolkit' ), 730 => __( '2 years', 'puku-toolkit' ), 0 => __( 'Forever', 'puku-toolkit' ) ) as $g => $e ) : ?>
									<option value="<?php echo (int) $g; ?>" <?php selected( (int) $a['gun'], $g ); ?>><?php echo esc_html( $e ); ?></option>
								<?php endforeach; ?>
							</select></label></p>
					</section>

					<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
				</div>
				<div>
					<?php Erinay_Yardim::onizleme_sutunu( __( 'In the preview the banner is always shown and choices are not saved. Use the phone button to see a narrow screen.', 'puku-toolkit' ) ); ?>
				</div>
			</div>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="kc-tara-form">
			<input type="hidden" name="action" value="erinay_cerez_tara">
			<?php wp_nonce_field( 'erinay_cerez_tara' ); ?>
		</form>
		<?php
	}

	private static function kayitlar() {
		$a     = Erinay_Cerez::kayitli();
		$o     = Erinay_Cerez::ozet( 30 );
		$no    = max( 1, Erinay_Yardim::sorgu( 'sf', 'int' ) );
		$l     = Erinay_Cerez::liste( $no, self::ADET );
		$sayfa = max( 1, (int) ceil( $l['toplam'] / self::ADET ) );
		$yuzde = function ( $n ) use ( $o ) {
			return $o['toplam'] ? '%' . round( 100 * $n / $o['toplam'] ) : '–';
		};
		$kat   = Erinay_Cerez::kategoriler();
		$durum = array( 'kabul' => __( 'Accepted all', 'puku-toolkit' ), 'kismi' => __( 'Partial', 'puku-toolkit' ), 'ret' => __( 'Rejected', 'puku-toolkit' ) );
		?>
		<div class="erinay-eri-sayilar" style="grid-template-columns:repeat(4,minmax(0,1fr));max-width:860px;margin-bottom:16px">
			<div><span><?php esc_html_e( 'Last 30 days', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['toplam']; ?></b><small><?php echo esc_html( _n( 'choice', 'choices', (int) $o['toplam'], 'puku-toolkit' ) ); ?></small></div>
			<?php foreach ( array( 'kabul', 'kismi', 'ret' ) as $d ) : ?>
			<div><span><?php echo esc_html( $durum[ $d ] ); ?></span><b><?php echo esc_html( $yuzde( $o[ $d ] ) ); ?></b><small><?php /* translators: %d: number of people */ echo esc_html( sprintf( _n( '%d person', '%d people', (int) $o[ $d ], 'puku-toolkit' ), (int) $o[ $d ] ) ); ?></small></div>
			<?php endforeach; ?>
		</div>
		<?php if ( ! $a['kayit'] ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'The consent log is off; new choices are not being saved.', 'puku-toolkit' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $l['satirlar'] ) : ?>
			<table class="widefat striped erinay-kc-tablo" style="max-width:860px">
				<thead><tr><th><?php esc_html_e( 'Time', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Choice', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Allowed', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Page', 'puku-toolkit' ); ?></th><th>IP</th><th><?php esc_html_e( 'Version', 'puku-toolkit' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $l['satirlar'] as $r ) : ?>
					<?php
					$izin = array();
					foreach ( array_filter( explode( ',', $r['secim'] ) ) as $k ) {
						$izin[] = isset( $kat[ $k ] ) ? $kat[ $k ]['ad'] : $k;
					}
					?>
					<tr>
						<td><?php echo esc_html( wp_date( 'j M Y H:i', strtotime( $r['zaman'] . ' UTC' ) ) ); ?></td>
						<td><span class="erinay-kc-rozet <?php echo 'kabul' === $r['durum'] ? 'iyi' : ( 'ret' === $r['durum'] ? 'uyari' : '' ); ?>"><?php echo esc_html( isset( $durum[ $r['durum'] ] ) ? $durum[ $r['durum'] ] : $r['durum'] ); ?></span></td>
						<td><?php echo esc_html( $izin ? implode( ', ', $izin ) : __( 'Necessary only', 'puku-toolkit' ) ); ?></td>
						<td><code><?php echo esc_html( $r['adres'] ? $r['adres'] : '/' ); ?></code></td>
						<td><?php echo esc_html( $r['ip'] ); ?></td>
						<td><?php echo (int) $r['surum']; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $sayfa > 1 ) : ?>
				<p>
					<a class="button<?php echo $no <= 1 ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( array( 'sekme' => 'kayitlar', 'sf' => max( 1, $no - 1 ) ) ) ); ?>">‹ <?php esc_html_e( 'Newer', 'puku-toolkit' ); ?></a>
					<span style="margin:0 8px"><?php echo (int) $no; ?> / <?php echo (int) $sayfa; ?></span>
					<a class="button<?php echo $no >= $sayfa ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( array( 'sekme' => 'kayitlar', 'sf' => min( $sayfa, $no + 1 ) ) ) ); ?>"><?php esc_html_e( 'Older', 'puku-toolkit' ); ?> ›</a>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'No records yet. They appear here when a visitor makes a choice in the banner.', 'puku-toolkit' ); ?></p>
		<?php endif; ?>

		<div class="card" style="max-width:860px;margin-top:24px">
			<h2 style="margin-top:0"><?php esc_html_e( 'Ask everyone for consent again', 'puku-toolkit' ); ?></h2>
			<p><?php
			/* translators: %s: current consent version */
			printf( esc_html__( 'Use this if you added a new analytics or advertising code to your site or changed the cookie policy. All visitors see the banner again on their next visit. Current consent version: %s.', 'puku-toolkit' ), '<strong>' . (int) $a['surum'] . '</strong>' );
			?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'All visitors\' choices will become invalid and the banner will appear again. Continue?', 'puku-toolkit' ) ) ); ?>);">
				<input type="hidden" name="action" value="erinay_cerez_yenile">
				<?php wp_nonce_field( 'erinay_cerez_yenile' ); ?>
				<button class="button"><?php esc_html_e( 'Ask for consent again', 'puku-toolkit' ); ?></button>
			</form>
		</div>
		<?php
	}
}
