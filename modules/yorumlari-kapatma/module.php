<?php
/**
 * Module Name: Disable Comments
 * Description: Turns off comments for the content types you choose, hides old comments, removes spam comment routes and unneeded admin menus. No comment is deleted.
 * Version: 0.1.0
 * Icon: dashicons-format-chat
 * Category: araclar
 * Replaces: Disable Comments
 * Conflicts: disable-comments/disable-comments.php, disable-comments-rb/disable-comments-rb.php
 * Settings: erinay-yorum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Yorum {

	const SECENEK = 'erinay_yorum';
	const SAYFA   = 'erinay-yorum';

	public static function baslat() {
		add_filter( 'comments_open', array( __CLASS__, 'acik_mi' ), 20, 2 );
		add_filter( 'pings_open', array( __CLASS__, 'acik_mi' ), 20, 2 );
		add_filter( 'comments_array', array( __CLASS__, 'eski_gizle' ), 20, 2 );
		add_filter( 'get_comments_number', array( __CLASS__, 'sayi' ), 20, 2 );
		add_action( 'init', array( __CLASS__, 'destek_kaldir' ), 100 );

		// Sitedeki bütün türler kapalıysa: panel menüsü, üst çubuk, pano kutusu, yorum beslemesi ve pingback tamamen kalkar.
		// Türler init'te kaydolduğu için karar init'ten sonra verilir.
		add_action( 'init', array( __CLASS__, 'tamamen_kapat' ), 101 );

		add_action( 'admin_menu', array( __CLASS__, 'ayar_menu' ) );
		add_action( 'admin_post_erinay_yorum_kaydet', array( __CLASS__, 'kaydet' ) );
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_islem_izlenen_ayarlar', array( __CLASS__, 'izlenen' ) );
	}

	public static function varsayilan() {
		// "acik": yorumları açık kalan türler. Yeni eklenen türler böylece varsayılan olarak kapalı olur.
		return array( 'acik' => array( 'product' ) );
	}

	public static function ayar() {
		return wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
	}

	/** Yorum desteği olan türler (ad => etiket). */
	public static function turler() {
		// destek_kaldir() desteği sildiği için liste ilk çağrıda (init 100) sabitlenir.
		static $l = null;
		if ( null !== $l && did_action( 'init' ) ) {
			return $l;
		}
		$l = array();
		foreach ( get_post_types( array(), 'objects' ) as $t ) {
			if ( post_type_supports( $t->name, 'comments' ) && 'attachment' !== $t->name && ( $t->public || $t->show_ui ) ) {
				$l[ $t->name ] = 'product' === $t->name ? __( 'Product reviews', 'puku-toolkit' ) : $t->labels->name;
			}
		}
		if ( post_type_exists( 'attachment' ) ) {
			$l['attachment'] = __( 'Media files', 'puku-toolkit' );
		}
		return $l;
	}

	public static function kapali( $tur ) {
		return ! in_array( $tur, (array) self::ayar()['acik'], true );
	}

	/** Yorum desteği olan bütün türler kapalı mı (init'ten sonra çağrılmalı). */
	public static function tamamen_kapali() {
		return ! array_intersect( array_keys( self::turler() ), (array) self::ayar()['acik'] );
	}

	public static function tamamen_kapat() {
		if ( ! self::tamamen_kapali() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menuleri_kaldir' ), 999 );
		add_action( 'admin_init', array( __CLASS__, 'yorum_ekrani_engel' ) );
		add_action( 'wp_before_admin_bar_render', array( __CLASS__, 'ust_cubuk' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'pano_kutusu' ) );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );
		add_filter( 'xmlrpc_methods', array( __CLASS__, 'pingback_kaldir' ) );
		add_filter( 'wp_headers', array( __CLASS__, 'pingback_basligi' ) );
		add_filter( 'rest_endpoints', array( __CLASS__, 'rest_kaldir' ) );
	}

	public static function acik_mi( $acik, $id ) {
		$p = get_post( $id );
		return ( $p && self::kapali( $p->post_type ) ) ? false : $acik;
	}

	public static function eski_gizle( $yorumlar, $id ) {
		$p = get_post( $id );
		return ( $p && self::kapali( $p->post_type ) ) ? array() : $yorumlar;
	}

	public static function sayi( $n, $id ) {
		$p = get_post( $id );
		return ( $p && self::kapali( $p->post_type ) ) ? 0 : $n;
	}

	/** Kapalı türlerde düzenleme ekranındaki "Tartışma" ve "Yorumlar" kutuları kalkar. */
	public static function destek_kaldir() {
		foreach ( array_keys( self::turler() ) as $t ) {
			if ( self::kapali( $t ) ) {
				remove_post_type_support( $t, 'comments' );
				remove_post_type_support( $t, 'trackbacks' );
			}
		}
	}

	public static function menuleri_kaldir() {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	public static function yorum_ekrani_engel() {
		global $pagenow;
		if ( in_array( $pagenow, array( 'edit-comments.php', 'options-discussion.php' ), true ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::SAYFA ) );
			exit;
		}
	}

	public static function ust_cubuk() {
		global $wp_admin_bar;
		$wp_admin_bar->remove_node( 'comments' );
	}

	public static function pano_kutusu() {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}

	public static function pingback_kaldir( $m ) {
		unset( $m['pingback.ping'], $m['pingback.extensions.getPingbacks'] );
		return $m;
	}

	public static function pingback_basligi( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	}

	/** Dışarıdan REST ile yorum yazılması ve listelenmesi kapanır (panel kullanıcıları etkilenmez). */
	public static function rest_kaldir( $uc ) {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			unset( $uc['/wp/v2/comments'], $uc['/wp/v2/comments/(?P<id>[\d]+)'] );
		}
		return $uc;
	}

	/* ---------- Ayar sayfası ---------- */

	public static function ayar_menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Disable Comments', 'puku-toolkit' ), __( 'Comments', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function kaydet() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_yorum_kaydet' );
		$kapat = isset( $_POST['kapat'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['kapat'] ) ) : array();
		$acik  = array_values( array_diff( array_keys( self::turler() ), $kapat ) );
		update_option( self::SECENEK, array( 'acik' => $acik ), true );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SAYFA . '&durum=kaydedildi' ) );
		exit;
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$turler = self::turler();
		$bekleyen = (int) wp_count_comments()->moderated;
		$toplam   = (int) wp_count_comments()->total_comments;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Disable comments', 'puku-toolkit' ); ?></h1>
			<?php if ( Erinay_Yardim::sorgu_var( 'durum' ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'puku-toolkit' ); ?></p></div>
			<?php endif; ?>
			<p><?php echo wp_kses_post( __( 'Comments cannot be written on the ticked types and old comments are not shown on the site. <strong>No comment is deleted</strong>; untick a type and its old comments come back.', 'puku-toolkit' ) ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="erinay_yorum_kaydet">
				<?php wp_nonce_field( 'erinay_yorum_kaydet' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Turn off comments', 'puku-toolkit' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( $turler as $ad => $etiket ) : ?>
									<label style="display:block;margin:0 0 8px"><input type="checkbox" name="kapat[]" value="<?php echo esc_attr( $ad ); ?>" <?php checked( self::kapali( $ad ) ); ?>> <?php echo esc_html( $etiket ); ?></label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'If all are ticked, the Comments menu in the dashboard, the comment icon in the top bar, the comments feed and pingbacks are removed too.', 'puku-toolkit' ); ?><?php echo isset( $turler['product'] ) ? ' ' . esc_html__( 'Product reviews are usually left on for customer trust.', 'puku-toolkit' ) : ''; ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Comments on the site', 'puku-toolkit' ); ?></th>
						<td><?php /* translators: 1: total comments, 2: pending comments */ echo esc_html( sprintf( __( '%1$d comments in total, %2$d awaiting approval.', 'puku-toolkit' ), $toplam, $bekleyen ) ); ?>
							<?php if ( self::tamamen_kapali() && $toplam ) : ?>
								<p class="description"><?php esc_html_e( 'The Comments menu is hidden, so to see the comments untick one of the types first.', 'puku-toolkit' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
			</form>
		</div>
		<?php
	}

	/* ---------- İşlem kaydı ---------- */

	public static function izlenen( $l ) {
		$l[ self::SECENEK ] = __( 'Comment settings', 'puku-toolkit' );
		return $l;
	}

	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'acik' => array(
				__( 'Types with comments left on', 'puku-toolkit' ),
				static function ( $v ) {
					$t = self::turler();
					$v = (array) $v;
					return $v ? implode( ', ', array_map( static function ( $x ) use ( $t ) {
						return isset( $t[ $x ] ) ? $t[ $x ] : $x;
					}, $v ) ) : __( '(none)', 'puku-toolkit' );
				},
			),
		);
		return $l;
	}
}

Erinay_Yorum::baslat();
