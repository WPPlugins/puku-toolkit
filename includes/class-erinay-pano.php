<?php
/**
 * Sol menüdeki "Puku" sekmesi ve Pano sayfası.
 * Düzen: üstte karşılama bandı, altında durum kutucukları, en altta dallara ayrılmış modül listesi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Erinay_Pano {

	const SAYFA = 'erinay';
	const YETKI = 'manage_options';

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_post_erinay_modul', array( __CLASS__, 'modul_formu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'stil' ) );
	}

	/**
	 * Modüller kendi sayfalarını şöyle ekler:
	 *   add_action( 'admin_menu', function () {
	 *       add_submenu_page( Erinay_Pano::SAYFA, 'Başlık', 'Menü adı', Erinay_Pano::YETKI, 'erinay-slug', 'fonksiyon' );
	 *   } );
	 */
	public static function menu() {
		add_menu_page( 'Puku', 'Puku', self::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ), self::menu_ikonu() );
		add_submenu_page( self::SAYFA, __( 'Puku Dashboard', 'puku-toolkit' ), __( 'Dashboard', 'puku-toolkit' ), self::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	private static function menu_ikonu() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><g fill="black"><rect x="2" y="2" width="7" height="7" rx="1.6"/><rect x="11" y="2" width="7" height="7" rx="1.6" opacity=".55"/><rect x="2" y="11" width="7" height="7" rx="1.6" opacity=".55"/><rect x="11" y="11" width="7" height="7" rx="3.5"/></g></svg>';
		// WordPress menü simgesi olarak yalnız base64 SVG veri adresini boyar (admin renk şemasına uyar); kodlanan şey yukarıdaki açık SVG'dir.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- menü simgesi (add_menu_page) için SVG veri adresi
	}

	/** Logodaki tıklama imleci, beyaz çizgi. */
	private static function logo_svg() {
		return '<svg class="erinay-logo-ikon" viewBox="0 0 32 32" aria-hidden="true" fill="currentColor">'
			. '<rect x="2" y="2" width="13" height="13" rx="3"/><rect x="17" y="2" width="13" height="13" rx="3" opacity=".55"/>'
			. '<rect x="2" y="17" width="13" height="13" rx="3" opacity=".55"/><rect x="17" y="17" width="13" height="13" rx="6.5"/></svg>';
	}

	public static function stil( $hook ) {
		if ( 'toplevel_page_' . self::SAYFA !== $hook ) {
			return;
		}
		wp_enqueue_style( 'erinay-pano', ERINAY_URL . 'admin/pano.css', array(), ERINAY_SURUM . '.' . filemtime( ERINAY_YOL . 'admin/pano.css' ) );
	}

	public static function modul_formu() {
		if ( ! current_user_can( self::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		$slug = isset( $_POST['modul'] ) ? sanitize_key( wp_unslash( $_POST['modul'] ) ) : '';
		check_admin_referer( 'erinay_modul_' . $slug );
		$ac    = isset( $_POST['islem'] ) && 'ac' === $_POST['islem'];
		$durum = Erinay_Moduller::durum_degistir( $slug, $ac );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => self::SAYFA,
					'durum' => $durum,
					'modul' => $slug,
				),
				admin_url( 'admin.php' )
			) . '#erinay-modul-' . $slug
		);
		exit;
	}

	/**
	 * Durum kutucukları. Modüller kendi kutucuğunu ekleyebilir:
	 *   add_filter( 'erinay_pano_kutucuklar', function ( $k ) { $k[] = array( ... ); return $k; } );
	 * Kutucuk: etiket, deger, ikon (dashicons), ton (iyi | uyari | notr), alt (isteğe bağlı kısa not)
	 */
	private static function kutucuklar() {
		$hepsi = Erinay_Moduller::hepsi();
		$acik  = count( array_filter( array_keys( $hepsi ), array( __CLASS__, 'calisiyor_mu' ) ) );

		$guncelleme = 0;
		foreach ( array( 'update_plugins', 'update_themes' ) as $t ) {
			$v = get_site_transient( $t );
			if ( $v && ! empty( $v->response ) ) {
				$guncelleme += count( $v->response );
			}
		}
		$cekirdek  = get_site_transient( 'update_core' );
		$wp_guncel = true;
		if ( $cekirdek && ! empty( $cekirdek->updates ) ) {
			foreach ( $cekirdek->updates as $u ) {
				if ( isset( $u->response ) && 'upgrade' === $u->response ) {
					$wp_guncel = false;
				}
			}
		}

		$k = array(
			array(
				'etiket' => __( 'Active modules', 'puku-toolkit' ),
				'deger'  => $acik . ' / ' . count( $hepsi ),
				'ikon'   => 'dashicons-screenoptions',
				'ton'    => 'notr',
			),
			array(
				'etiket' => __( 'Pending updates', 'puku-toolkit' ),
				'deger'  => $guncelleme ? (string) $guncelleme : __( 'None', 'puku-toolkit' ),
				'ikon'   => 'dashicons-update',
				'ton'    => $guncelleme ? 'uyari' : 'iyi',
				'link'   => $guncelleme ? admin_url( 'update-core.php' ) : '',
			),
			array(
				'etiket' => 'WordPress',
				'deger'  => get_bloginfo( 'version' ),
				'ikon'   => 'dashicons-wordpress',
				'ton'    => $wp_guncel ? 'iyi' : 'uyari',
				'alt'    => $wp_guncel ? __( 'Up to date', 'puku-toolkit' ) : __( 'New version available', 'puku-toolkit' ),
			),
			array(
				'etiket' => 'PHP',
				'deger'  => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
				'ikon'   => 'dashicons-editor-code',
				'ton'    => version_compare( PHP_VERSION, '8.1', '>=' ) ? 'iyi' : 'uyari',
				'alt'    => version_compare( PHP_VERSION, '8.1', '>=' ) ? __( 'Supported version', 'puku-toolkit' ) : __( 'Outdated version', 'puku-toolkit' ),
			),
		);
		return apply_filters( 'erinay_pano_kutucuklar', $k );
	}

	public static function sayfa() {
		if ( ! current_user_can( self::YETKI ) ) {
			return;
		}
		$kullanici = wp_get_current_user();
		$agac      = Erinay_Moduller::agac();
		$kat       = Erinay_Moduller::kategoriler();
		?>
		<div class="wrap erinay-pano">
			<h1 class="screen-reader-text">Puku</h1>

			<div class="erinay-bant">
				<div class="erinay-marka"><?php echo wp_kses( self::logo_svg(), Erinay_Yardim::svg_izinli() ); ?><span>Puku</span></div>
				<div class="erinay-selam">
					<?php /* translators: %s: user display name */ ?>
					<strong><?php echo esc_html( sprintf( __( 'Welcome, %s', 'puku-toolkit' ), $kullanici->display_name ) ); ?></strong>
					<?php /* translators: %s: site domain */ ?>
					<span><?php echo esc_html( sprintf( __( 'Puku is running on %s.', 'puku-toolkit' ), wp_parse_url( home_url(), PHP_URL_HOST ) ) ); ?></span>
				</div>
				<div class="erinay-bant-sag">
					<span class="erinay-surum-rozet">v<?php echo esc_html( ERINAY_SURUM ); ?></span>
					<a class="erinay-destek" href="https://www.puku.tr/" target="_blank" rel="noopener" data-erinay-destek><?php esc_html_e( 'Support', 'puku-toolkit' ); ?></a>
				</div>
			</div>

			<?php self::bildirim(); ?>

			<?php if ( Erinay_Moduller::guvenli_mod() ) : ?>
				<?php /* translators: %s: constant name */ ?>
				<div class="notice notice-warning"><p><?php echo wp_kses_post( sprintf( __( '<strong>Safe mode is on.</strong> No modules are loaded because of %s in wp-config.php.', 'puku-toolkit' ), '<code>ERINAY_GUVENLI_MOD</code>' ) ); ?></p></div>
			<?php endif; ?>

			<div class="erinay-kutucuklar">
				<?php foreach ( self::kutucuklar() as $k ) : ?>
					<?php
					$etiket = ! empty( $k['link'] ) ? 'a' : 'div';
					?>
					<<?php echo esc_attr( $etiket ); ?><?php if ( ! empty( $k['link'] ) ) : ?> href="<?php echo esc_url( $k['link'] ); ?>"<?php endif; ?> class="erinay-kutu ton-<?php echo esc_attr( isset( $k['ton'] ) ? $k['ton'] : 'notr' ); ?>">
						<span class="erinay-kutu-etiket"><span class="dashicons <?php echo esc_attr( $k['ikon'] ); ?>"></span><?php echo esc_html( $k['etiket'] ); ?></span>
						<span class="erinay-kutu-deger"><?php echo esc_html( $k['deger'] ); ?></span>
						<?php if ( ! empty( $k['alt'] ) ) : ?>
							<span class="erinay-kutu-alt"><?php echo esc_html( $k['alt'] ); ?></span>
						<?php endif; ?>
					</<?php echo esc_attr( $etiket ); ?>>
				<?php endforeach; ?>
			</div>

			<?php if ( ! $agac ) : ?>
				<?php /* translators: %s: folder name */ ?>
				<div class="erinay-bos"><?php echo wp_kses_post( sprintf( __( 'No modules yet. New modules appear here when they are added to the %s folder.', 'puku-toolkit' ), '<code>modules/</code>' ) ); ?></div>
			<?php endif; ?>

			<?php
			$ayri = array();
			foreach ( self::ayri_eklentiler() as $e ) {
				$ayri[ isset( $kat[ $e['kategori'] ] ) ? $e['kategori'] : 'diger' ][] = $e;
			}
			?>
			<?php foreach ( $kat as $k => $kategori ) : ?>
				<?php
				$moduller = isset( $agac[ $k ] ) ? $agac[ $k ] : array();
				$ayrilar  = isset( $ayri[ $k ] ) ? $ayri[ $k ] : array();
				if ( ! $moduller && ! $ayrilar ) {
					continue;
				}
				$acik_sayi = count( array_filter( array_keys( $moduller ), array( __CLASS__, 'calisiyor_mu' ) ) ) + count( array_filter( wp_list_pluck( $ayrilar, 'dosya' ), 'is_plugin_active' ) );
				?>
				<section class="erinay-dal">
					<h2 class="erinay-dal-baslik">
						<span class="dashicons <?php echo esc_attr( $kategori['ikon'] ); ?>"></span>
						<?php echo esc_html( $kategori['ad'] ); ?>
						<?php /* translators: 1: active module count, 2: total module count */ ?>
						<span class="erinay-dal-sayi"><?php echo esc_html( sprintf( __( '%1$d / %2$d active', 'puku-toolkit' ), $acik_sayi, count( $moduller ) + count( $ayrilar ) ) ); ?></span>
					</h2>
					<div class="erinay-liste">
						<?php foreach ( $moduller as $m ) : ?>
							<?php self::satir( $m ); ?>
						<?php endforeach; ?>
						<?php foreach ( $ayrilar as $e ) : ?>
							<?php self::ayri_satir( $e ); ?>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>

			<?php self::pro_karti(); ?>

			<?php /* translators: %s: plugin version */ ?>
			<p class="erinay-alt-bilgi"><?php echo esc_html( sprintf( __( 'Puku v%s · Inactive modules are not loaded on your site.', 'puku-toolkit' ), ERINAY_SURUM ) ); ?></p>
		</div>
		<?php
	}

	/**
	 * Puku Pro çalışmıyorsa panonun altında sade bir tanıtım kartı (yalnızca Puku'nun kendi sayfasında).
	 * Pro kuruluysa ama kapalıysa "Etkinleştir", hiç yoksa puku.tr bağlantısı gösterilir.
	 */
	private static function pro_karti() {
		if ( Erinay_Moduller::pro_var() ) {
			return;
		}
		$dosya  = 'puku-pro/puku-pro.php';
		$kurulu = self::eklenti_kurulu( $dosya );
		?>
		<div class="erinay-pro-kart">
			<div class="erinay-pro-kart-metin">
				<strong>Puku Pro <span class="erinay-pro-rozet">PRO</span></strong>
				<span><?php esc_html_e( 'QR codes, automatic backups, image optimization and speed settings. Installs alongside Puku; your current settings stay the same.', 'puku-toolkit' ); ?></span>
			</div>
			<?php if ( $kurulu && current_user_can( 'activate_plugins' ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $dosya ) ), 'activate-plugin_' . $dosya ) ); ?>"><?php esc_html_e( 'Activate Puku Pro', 'puku-toolkit' ); ?></a>
			<?php else : ?>
				<a class="button" href="https://www.puku.tr/" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more on puku.tr', 'puku-toolkit' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Eklenti kurulu mu: WordPress'in kurulu eklenti listesinden (get_plugins) bakılır, klasör yolu varsayılmaz. */
	public static function eklenti_kurulu( $dosya ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return array_key_exists( (string) $dosya, get_plugins() );
	}

	/** Açık, çakışmasız ve lisansı yetiyor: gerçekten çalışan modül. */
	public static function calisiyor_mu( $slug ) {
		return Erinay_Moduller::acik_mi( $slug ) && Erinay_Moduller::lisansli_mi( $slug ) && ! Erinay_Moduller::cakisma( $slug );
	}

	private static function satir( $m ) {
		$acik      = Erinay_Moduller::acik_mi( $m['slug'] );
		$cakisma   = Erinay_Moduller::cakisma( $m['slug'] );
		$lisansli  = Erinay_Moduller::lisansli_mi( $m['slug'] );
		$tam       = Erinay_Moduller::duzenlenir_mi( $m['slug'] );
		$calisiyor = $acik && ! $cakisma && $lisansli;
		if ( $calisiyor ) {
			$durum = $tam ? __( 'On', 'puku-toolkit' ) : __( 'On · read-only', 'puku-toolkit' );
		} elseif ( $acik && ! $lisansli ) {
			$durum = __( 'Stopped', 'puku-toolkit' );
		} else {
			$durum = $acik ? __( 'Waiting', 'puku-toolkit' ) : __( 'Off', 'puku-toolkit' );
		}
		?>
		<div class="erinay-satir<?php echo $calisiyor ? ' is-acik' : ''; ?>" id="erinay-modul-<?php echo esc_attr( $m['slug'] ); ?>">
			<span class="erinay-satir-ikon"><span class="dashicons <?php echo esc_attr( $m['ikon'] ? $m['ikon'] : 'dashicons-admin-generic' ); ?>"></span></span>
			<div class="erinay-satir-metin">
				<div class="erinay-satir-ad"><?php echo esc_html( $m['ad'] ); ?><?php echo $m['pro'] ? ' <span class="erinay-pro-rozet" title="' . esc_attr__( 'Requires a license', 'puku-toolkit' ) . '">PRO</span>' : ''; ?> <span class="erinay-satir-surum">v<?php echo esc_html( $m['surum'] ? $m['surum'] : '0' ); ?></span></div>
				<div class="erinay-satir-aciklama"><?php echo esc_html( $m['aciklama'] ); ?></div>
				<?php if ( $m['yerine'] ) : ?>
					<?php /* translators: %s: names of plugins this module replaces */ ?>
					<div class="erinay-satir-yerine"><?php echo esc_html( sprintf( __( 'Replaces: %s', 'puku-toolkit' ), $m['yerine'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( $cakisma ) : ?>
					<div class="erinay-satir-cakisma"><span class="dashicons dashicons-warning"></span>
						<?php
						/* translators: %s: names of conflicting plugins */
						echo esc_html( sprintf( $acik ? __( '%s is active. Because it does the same job, this module is not running right now.', 'puku-toolkit' ) : __( '%s is active. Because it does the same job, this module cannot be turned on.', 'puku-toolkit' ), implode( ', ', $cakisma ) ) );
						?>
					</div>
				<?php endif; ?>
			</div>
			<div class="erinay-satir-sag">
				<?php Erinay_Bilgi::dugme( Erinay_Bilgi::anahtar( $m['slug'] ), $m['ad'] ); ?>
				<?php if ( $calisiyor && $m['ayarlar'] ) : ?>
					<a class="erinay-ayar" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $m['ayarlar'] ) ); ?>"><?php esc_html_e( 'Settings', 'puku-toolkit' ); ?></a>
				<?php endif; ?>
				<span class="erinay-durum"><?php echo esc_html( $durum ); ?></span>
				<?php if ( ! $tam && ! ( $acik && $lisansli ) ) : ?>
					<a class="erinay-ayar" href="<?php echo esc_url( (string) apply_filters( 'erinay_lisans_ekrani_adresi', admin_url( 'admin.php?page=erinay-lisans' ) ) ); ?>"><?php echo esc_html( $acik ? __( 'Renew license', 'puku-toolkit' ) : __( 'License required', 'puku-toolkit' ) ); ?></a>
				<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="erinay_modul">
					<input type="hidden" name="modul" value="<?php echo esc_attr( $m['slug'] ); ?>">
					<input type="hidden" name="islem" value="<?php echo $acik ? 'kapat' : 'ac'; ?>">
					<?php wp_nonce_field( 'erinay_modul_' . $m['slug'] ); ?>
					<button type="submit" class="erinay-anahtar<?php echo $acik ? ' on' : ''; ?>" role="switch" aria-checked="<?php echo $acik ? 'true' : 'false'; ?>">
						<?php /* translators: %s: module name */ ?>
						<span class="screen-reader-text"><?php echo esc_html( sprintf( $acik ? __( '%s: turn off', 'puku-toolkit' ) : __( '%s: turn on', 'puku-toolkit' ), $m['ad'] ) ); ?></span>
					</button>
				</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Puku'ya ait ama ayrı eklenti olarak kurulan uygulamalar. Puku kapatılsa da çalışmaya devam etmeleri gerektiği
	 * için modül değildirler; listede kendi kategorilerinde "Ayrı eklenti" rozetiyle görünürler.
	 */
	public static function ayri_eklentiler() {
		// Puku Connect, Erinay Bağlantı'nın yeni adı (2026-11-17). Henüz geçmemiş sitede eski eklenti gösterilir.
		$connect = 'puku-connect/puku-connect.php';
		$eski    = 'erinay-baglanti/erinay-baglanti.php';
		$dosya   = ! self::eklenti_kurulu( $connect ) && self::eklenti_kurulu( $eski ) ? $eski : $connect;
		return apply_filters(
			'erinay_ayri_eklentiler',
			array(
				array(
					'dosya'    => $dosya,
					'ad'       => 'Puku Connect',
					'aciklama' => __( 'AI connection: Claude, ChatGPT and other MCP-capable AI apps can connect to your site and work with administrator permission. Free.', 'puku-toolkit' ),
					'ikon'     => 'dashicons-rest-api',
					'kategori' => 'claude',
					'yerine'   => 'Novamira Pro',
					'ayarlar'  => 'erinay-baglanti',
					'pro'      => false,
				),
			)
		);
	}

	private static function ayri_satir( $e ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$kurulu = array_key_exists( $e['dosya'], get_plugins() );
		$acik   = $kurulu && is_plugin_active( $e['dosya'] );
		?>
		<div class="erinay-satir erinay-ayri<?php echo $acik ? ' is-acik' : ''; ?>">
			<span class="erinay-satir-ikon"><span class="dashicons <?php echo esc_attr( $e['ikon'] ); ?>"></span></span>
			<div class="erinay-satir-metin">
				<div class="erinay-satir-ad"><?php echo esc_html( $e['ad'] ); ?><?php echo ! empty( $e['pro'] ) ? ' <span class="erinay-pro-rozet" title="' . esc_attr__( 'Requires a license', 'puku-toolkit' ) . '">PRO</span>' : ''; ?> <span class="erinay-ayri-rozet"><?php esc_html_e( 'Separate plugin', 'puku-toolkit' ); ?></span></div>
				<div class="erinay-satir-aciklama"><?php echo esc_html( $e['aciklama'] ); ?></div>
				<?php if ( ! empty( $e['yerine'] ) ) : ?>
					<?php /* translators: %s: names of plugins this module replaces */ ?>
					<div class="erinay-satir-yerine"><?php echo esc_html( sprintf( __( 'Replaces: %s', 'puku-toolkit' ), $e['yerine'] ) ); ?></div>
				<?php endif; ?>
			</div>
			<div class="erinay-satir-sag">
				<?php Erinay_Bilgi::dugme( Erinay_Bilgi::anahtar( '', $e['ayarlar'] ), $e['ad'] ); ?>
				<?php if ( $acik ) : ?>
					<a class="erinay-ayar" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $e['ayarlar'] ) ); ?>"><?php esc_html_e( 'Settings', 'puku-toolkit' ); ?></a>
					<span class="erinay-durum"><?php esc_html_e( 'On', 'puku-toolkit' ); ?></span>
				<?php elseif ( $kurulu && current_user_can( 'activate_plugins' ) ) : ?>
					<span class="erinay-durum"><?php esc_html_e( 'Off', 'puku-toolkit' ); ?></span>
					<a class="erinay-ayar" href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $e['dosya'] ) ), 'activate-plugin_' . $e['dosya'] ) ); ?>"><?php esc_html_e( 'Activate', 'puku-toolkit' ); ?></a>
				<?php else : ?>
					<span class="erinay-durum"><?php esc_html_e( 'Not installed', 'puku-toolkit' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	private static function bildirim() {
		$durum = Erinay_Yardim::sorgu( 'durum' );
		$slug  = Erinay_Yardim::sorgu( 'modul' );
		if ( '' === $durum || '' === $slug ) {
			return;
		}
		$moduller = Erinay_Moduller::hepsi();
		$ad       = isset( $moduller[ $slug ] ) ? $moduller[ $slug ]['ad'] : $slug;
		switch ( $durum ) {
			case 'acildi':
				/* translators: %s: module name */
				$metin = sprintf( __( '%s turned on.', 'puku-toolkit' ), $ad );
				$tur   = 'success';
				break;
			case 'kapandi':
				/* translators: %s: module name */
				$metin = sprintf( __( '%s turned off.', 'puku-toolkit' ), $ad );
				$tur   = 'success';
				break;
			case 'cakisma':
				/* translators: %s: module name */
				$metin = sprintf( __( '%s was not turned on: a plugin that does the same job is active. Deactivate that plugin first.', 'puku-toolkit' ), $ad );
				$tur   = 'warning';
				break;
			case 'lisans':
				/* translators: %s: module name */
				$metin = sprintf( __( '%s is a Pro module and needs a valid license. Enter or renew your key on the License screen.', 'puku-toolkit' ), $ad );
				$tur   = 'warning';
				break;
			default:
				$metin = __( 'Module not found.', 'puku-toolkit' );
				$tur   = 'error';
		}
		printf( '<div class="notice notice-%s is-dismissible erinay-bildirim"><p>%s</p></div>', esc_attr( $tur ), esc_html( $metin ) );
	}
}
