<?php
/**
 * Module Name: Duplicate Page
 * Description: Adds a "Duplicate" link to posts, pages and other content. The copy is created as a draft with its content, images, categories, SEO and Elementor settings.
 * Version: 0.1.0
 * Icon: dashicons-admin-page
 * Category: araclar
 * Replaces: Yoast Duplicate Post, Duplicate Page
 * Conflicts: duplicate-post/duplicate-post.php, duplicate-page/duplicatepage.php, post-duplicator/m4c-postduplicator.php, duplicate-post-page-menu-custom-post-type/duplicate-post-page-menu-cpt.php
 * Settings:
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * İçerik kopyalama. Ayar sayfası yok; kopyalanabilen türler `erinay_kopya_turler` filtresiyle değişir.
 */
class Erinay_Kopya {

	const EYLEM = 'erinay_kopyala';

	/** Kopyalanmayan meta anahtarları (düzenleme kilidi, eski adresler, yeniden üretilen önbellekler). */
	const ATLA = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_elementor_css', '_elementor_element_cache', '_elementor_page_assets', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug' );

	public static function baslat() {
		add_filter( 'post_row_actions', array( __CLASS__, 'satir' ), 10, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'satir' ), 10, 2 );
		add_action( 'admin_action_' . self::EYLEM, array( __CLASS__, 'tekli' ) );
		add_action( 'admin_init', array( __CLASS__, 'toplu_kaydet' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'ust_cubuk' ), 90 );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'klasik_kutu' ) );
		add_action( 'admin_notices', array( __CLASS__, 'bildirim' ) );
	}

	/** Kopyalanabilen içerik türleri. WooCommerce ürünlerinin kendi "Çoğalt" özelliği olduğu için hariç. */
	public static function turler() {
		$t = get_post_types( array( 'show_ui' => true ), 'names' );
		unset( $t['attachment'], $t['product'], $t['shop_order'], $t['shop_coupon'], $t['wp_navigation'] );
		return (array) apply_filters( 'erinay_kopya_turler', array_values( $t ) );
	}

	public static function izinli( $post ) {
		$post = get_post( $post );
		if ( ! $post || ! in_array( $post->post_type, self::turler(), true ) || 'auto-draft' === $post->post_status ) {
			return false;
		}
		$tur = get_post_type_object( $post->post_type );
		return current_user_can( 'edit_post', $post->ID ) && $tur && current_user_can( $tur->cap->create_posts );
	}

	public static function adres( $id ) {
		return wp_nonce_url( admin_url( 'admin.php?action=' . self::EYLEM . '&post=' . (int) $id ), self::EYLEM . '_' . (int) $id );
	}

	public static function satir( $eylemler, $post ) {
		if ( self::izinli( $post ) ) {
			/* translators: %s: post title */
			$eylemler['erinay_kopya'] = '<a href="' . esc_url( self::adres( $post->ID ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Duplicate "%s"', 'puku-toolkit' ), $post->post_title ) ) . '">' . esc_html__( 'Duplicate', 'puku-toolkit' ) . '</a>';
		}
		return $eylemler;
	}

	/** Düzenleme ekranında üst çubuğa "Kopyala" (blok düzenleyicide de görünür). */
	public static function ust_cubuk( $bar ) {
		if ( ! is_admin() ) {
			if ( ! is_singular() ) {
				return;
			}
			$id = get_queried_object_id();
		} else {
			$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $ekran || 'post' !== $ekran->base || ! Erinay_Yardim::sorgu( 'post', 'int' ) ) {
				return;
			}
			$id = Erinay_Yardim::sorgu( 'post', 'int' );
		}
		if ( self::izinli( $id ) ) {
			$bar->add_node( array( 'id' => 'erinay-kopya', 'title' => esc_html__( 'Duplicate', 'puku-toolkit' ), 'href' => self::adres( $id ) ) );
		}
	}

	public static function klasik_kutu( $post ) {
		if ( self::izinli( $post ) && 'auto-draft' !== $post->post_status ) {
			echo '<div class="misc-pub-section"><a href="' . esc_url( self::adres( $post->ID ) ) . '">' . esc_html__( 'Create a draft copy', 'puku-toolkit' ) . '</a></div>';
		}
	}

	public static function tekli() {
		$id = Erinay_Yardim::sorgu( 'post', 'int' );
		check_admin_referer( self::EYLEM . '_' . $id );
		if ( ! self::izinli( $id ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this content.', 'puku-toolkit' ), 403 );
		}
		$yeni = self::kopyala( $id );
		if ( is_wp_error( $yeni ) ) {
			wp_die( esc_html( $yeni->get_error_message() ) );
		}
		wp_safe_redirect( add_query_arg( 'erinay_kopyalandi', 1, get_edit_post_link( $yeni, 'url' ) ) );
		exit;
	}

	/** Listelerde toplu işlem: "Kopyala". */
	public static function toplu_kaydet() {
		foreach ( self::turler() as $tur ) {
			add_filter( "bulk_actions-edit-{$tur}", array( __CLASS__, 'toplu_ekle' ) );
			add_filter( "handle_bulk_actions-edit-{$tur}", array( __CLASS__, 'toplu_isle' ), 10, 3 );
		}
	}

	public static function toplu_ekle( $eylemler ) {
		$eylemler[ self::EYLEM ] = __( 'Duplicate', 'puku-toolkit' );
		return $eylemler;
	}

	public static function toplu_isle( $donus, $eylem, $idler ) {
		if ( self::EYLEM !== $eylem ) {
			return $donus;
		}
		$sayi = 0;
		foreach ( array_slice( (array) $idler, 0, 50 ) as $id ) {
			if ( self::izinli( $id ) && ! is_wp_error( self::kopyala( $id ) ) ) {
				++$sayi;
			}
		}
		return add_query_arg( 'erinay_kopyalandi', $sayi, $donus );
	}

	public static function bildirim() {
		$n = Erinay_Yardim::sorgu( 'erinay_kopyalandi', 'int' );
		if ( ! $n ) {
			return;
		}
		$ekr = get_current_screen();
		/* translators: %d: number of items */
		$m   = ( $ekr && 'post' === $ekr->base ) ? __( 'The copy was created as a draft. You are now editing the copy.', 'puku-toolkit' ) : sprintf( _n( '%d item was duplicated as a draft.', '%d items were duplicated as drafts.', $n, 'puku-toolkit' ), $n );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $m ) . '</p></div>';
	}

	/**
	 * Kopyayı oluşturur: alanlar, bütün meta (Elementor ve SEO dahil), sınıflandırmalar. Kopya her zaman taslaktır.
	 *
	 * @return int|WP_Error Yeni içerik kimliği.
	 */
	public static function kopyala( $id ) {
		$k = get_post( $id );
		if ( ! $k ) {
			return new WP_Error( 'yok', __( 'Content not found.', 'puku-toolkit' ) );
		}
		$yeni = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => $k->post_type,
					/* translators: %s: original post title */
					'post_title'     => sprintf( __( '%s (copy)', 'puku-toolkit' ), '' !== $k->post_title ? $k->post_title : __( '(no title)', 'puku-toolkit' ) ),
					'post_content'   => $k->post_content,
					'post_excerpt'   => $k->post_excerpt,
					'post_parent'    => $k->post_parent,
					'menu_order'     => $k->menu_order,
					'comment_status' => $k->comment_status,
					'ping_status'    => $k->ping_status,
					'post_password'  => $k->post_password,
					'post_status'    => 'draft',
					'post_author'    => get_current_user_id(),
				)
			),
			true
		);
		if ( is_wp_error( $yeni ) ) {
			return $yeni;
		}

		global $wpdb;
		// Yazının bütün meta satırları (aynı anahtarlı çoklu değerler dahil) önbellekten değil, kaydedildiği hâliyle okunur.
		$satirlar = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d", $id ) );
		foreach ( $satirlar as $m ) {
			if ( in_array( $m->meta_key, self::ATLA, true ) ) {
				continue;
			}
			// Ham değer çözülüp yeniden yazılır; wp_slash Elementor JSON'undaki ters bölüleri korur.
			add_post_meta( $yeni, $m->meta_key, wp_slash( maybe_unserialize( $m->meta_value ) ) );
		}

		foreach ( get_object_taxonomies( $k->post_type ) as $tax ) {
			$terimler = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terimler ) && $terimler ) {
				wp_set_object_terms( $yeni, $terimler, $tax );
			}
		}

		do_action( 'erinay_kopyalandi', $yeni, $id );
		return $yeni;
	}
}

Erinay_Kopya::baslat();
