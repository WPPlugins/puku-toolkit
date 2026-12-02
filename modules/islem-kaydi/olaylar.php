<?php
/**
 * İşlem kaydı: WordPress olaylarını dinleyip Türkçe cümle olarak kaydeder.
 * Cümleler kişisiz yazılır; ekranda başına kişinin adı gelir ("Sebahattin, ... güncelledi").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Islem_Olaylar {

	/** Eklenti/tema güncellemesinde eski sürümler: dosya => sürüm. */
	private static $eski_surum = array();

	/** Silinecek eklentinin adı (silindikten sonra okunamaz). */
	private static $silinen_eklenti = array();

	/** Bu istekte değişen menüler. */
	private static $menuler = array();

	/** Geri alma sırasında aynı ayar ikinci kez kaydedilmesin. */
	public static $sessiz = '';

	public static function baslat() {
		// İçerik
		add_action( 'transition_post_status', array( __CLASS__, 'durum_degisti' ), 10, 3 );
		add_action( 'post_updated', array( __CLASS__, 'icerik_guncellendi' ), 20, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'icerik_silindi' ), 10, 2 );
		// Medya
		add_action( 'add_attachment', array( __CLASS__, 'medya_eklendi' ) );
		add_action( 'delete_attachment', array( __CLASS__, 'medya_silindi' ), 10, 2 );
		// Eklenti, tema, çekirdek
		add_action( 'activated_plugin', array( __CLASS__, 'eklenti_acildi' ), 10, 2 );
		add_action( 'deactivated_plugin', array( __CLASS__, 'eklenti_kapandi' ), 10, 2 );
		add_action( 'delete_plugin', array( __CLASS__, 'eklenti_silinecek' ) );
		add_action( 'deleted_plugin', array( __CLASS__, 'eklenti_silindi' ), 10, 2 );
		add_filter( 'upgrader_pre_install', array( __CLASS__, 'surum_not_al' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'kurulum_bitti' ), 10, 2 );
		add_action( 'switch_theme', array( __CLASS__, 'tema_degisti' ), 10, 3 );
		add_action( 'deleted_theme', array( __CLASS__, 'tema_silindi' ), 10, 2 );
		add_action( '_core_updated_successfully', array( __CLASS__, 'cekirdek_guncellendi' ) );
		// Kullanıcılar
		add_action( 'user_register', array( __CLASS__, 'kullanici_eklendi' ), 10, 1 );
		add_action( 'delete_user', array( __CLASS__, 'kullanici_silindi' ), 10, 3 );
		add_action( 'set_user_role', array( __CLASS__, 'rol_degisti' ), 10, 3 );
		add_action( 'profile_update', array( __CLASS__, 'profil_guncellendi' ), 10, 2 );
		add_action( 'after_password_reset', array( __CLASS__, 'sifre_sifirlandi' ) );
		// Girişler
		add_action( 'wp_login', array( __CLASS__, 'giris' ), 10, 2 );
		add_action( 'wp_logout', array( __CLASS__, 'cikis' ) );
		add_action( 'wp_login_failed', array( __CLASS__, 'basarisiz_giris' ), 10, 1 );
		// Ayarlar
		add_action( 'updated_option', array( __CLASS__, 'ayar_degisti' ), 10, 3 );
		add_action( 'added_option', array( __CLASS__, 'ayar_eklendi' ), 10, 2 );
		// Menüler
		add_action( 'load-nav-menus.php', array( __CLASS__, 'menu_onceki_hal' ) );
		add_action( 'wp_update_nav_menu', array( __CLASS__, 'menu_degisti' ) );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'menu_degisti' ) );
		add_action( 'wp_create_nav_menu', array( __CLASS__, 'menu_degisti' ) );
		add_action( 'wp_delete_nav_menu', array( __CLASS__, 'menu_silindi' ) );
		add_action( 'shutdown', array( __CLASS__, 'menuleri_yaz' ), 5 );
		// WooCommerce
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'siparis_durumu' ), 10, 3 );
		// Erinay modülleri
		add_action( 'erinay_modul_durum', array( __CLASS__, 'modul_durumu' ), 10, 3 );
	}

	/* ---------- İçerik ---------- */

	private static function izlenen( $post ) {
		if ( ! $post || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return false;
		}
		if ( in_array( $post->post_type, array( 'attachment', 'nav_menu_item', 'customize_changeset', 'product_variation', 'shop_order', 'shop_order_refund', 'shop_coupon' ), true ) ) {
			return false;
		}
		$t = get_post_type_object( $post->post_type );
		return (bool) apply_filters( 'erinay_islem_icerik_izle', $t && ( $t->public || 'wp_block' === $post->post_type ), $post );
	}

	/** "Hakkımızda" sayfasını */
	private static function nesne_adi( $post ) {
		$baslik = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'puku-toolkit' );
		$ekler = array(
			/* translators: %s: title */
			'post'     => __( 'the post "%s"', 'puku-toolkit' ),
			/* translators: %s: title */
			'page'     => __( 'the page "%s"', 'puku-toolkit' ),
			/* translators: %s: title */
			'product'  => __( 'the product "%s"', 'puku-toolkit' ),
			/* translators: %s: title */
			'wp_block' => __( 'the pattern "%s"', 'puku-toolkit' ),
		);
		if ( isset( $ekler[ $post->post_type ] ) ) {
			return sprintf( $ekler[ $post->post_type ], $baslik );
		}
		$t = get_post_type_object( $post->post_type );
		/* translators: 1: title, 2: content type name */
		return sprintf( __( 'the %2$s "%1$s"', 'puku-toolkit' ), $baslik, $t ? mb_strtolower( $t->labels->singular_name ) : $post->post_type );
	}

	private static function icerik_kaydet( $post, $eylem, $fiil, $ek = array() ) {
		return Erinay_Islem::kaydet(
			array_merge(
				array(
					'tur'       => 'icerik',
					'eylem'     => $eylem,
					'nesne_tur' => $post->post_type,
					'nesne_id'  => $post->ID,
					'nesne'     => $post->post_title,
					'mesaj'     => sprintf( $fiil, self::nesne_adi( $post ) ),
				),
				$ek
			)
		);
	}

	public static function durum_degisti( $yeni, $eski, $post ) {
		if ( $yeni === $eski || 'auto-draft' === $yeni || 'inherit' === $yeni || ! self::izlenen( $post ) ) {
			return;
		}
		$yayinda = array( 'publish', 'private' );
		/* Fiiller "%s" yer tutuculu cümlelerdir; %s içeriğin adıdır ("Hakkımızda" sayfasını / the page "About"). */
		if ( 'trash' === $yeni ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'cop', __( 'moved %s to the trash', 'puku-toolkit' ), array( 'onem' => 1 ) );
		} elseif ( 'trash' === $eski ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'geri', __( 'restored %s from the trash', 'puku-toolkit' ) );
		} elseif ( 'publish' === $yeni ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'yayinladi', 'future' === $eski ? __( 'published %s (it was scheduled)', 'puku-toolkit' ) : __( 'published %s', 'puku-toolkit' ) );
		} elseif ( 'private' === $yeni ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'yayinladi', __( 'published %s as private', 'puku-toolkit' ) );
		} elseif ( 'future' === $yeni ) {
			/* translators: 1: date, %%s stays as the content name placeholder */
			self::icerik_kaydet( $post, 'zamanladi', sprintf( __( 'scheduled %%s for %s', 'puku-toolkit' ), wp_date( 'j F Y H:i', strtotime( $post->post_date_gmt . ' UTC' ) ) ) );
		} elseif ( 'pending' === $yeni ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'inceleme', __( 'submitted %s for review', 'puku-toolkit' ) );
		} elseif ( in_array( $eski, $yayinda, true ) ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'kaldirdi', __( 'unpublished %s (moved to draft)', 'puku-toolkit' ), array( 'onem' => 1 ) );
		} elseif ( 'draft' === $yeni && in_array( $eski, array( 'new', 'auto-draft' ), true ) ) {
			/* translators: %s: content name */
			self::icerik_kaydet( $post, 'olusturdu', __( 'created %s as a draft', 'puku-toolkit' ) );
		}
	}

	public static function icerik_guncellendi( $id, $sonra, $once ) {
		if ( $sonra->post_status !== $once->post_status || in_array( $sonra->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) || ! self::izlenen( $sonra ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		$alan = array();
		if ( $once->post_title !== $sonra->post_title ) {
			$alan[] = array( 'ad' => __( 'Title', 'puku-toolkit' ), 'eski' => $once->post_title, 'yeni' => $sonra->post_title );
		}
		if ( $once->post_name !== $sonra->post_name && '' !== $once->post_name ) {
			$alan[] = array( 'ad' => __( 'Address', 'puku-toolkit' ), 'eski' => urldecode( $once->post_name ), 'yeni' => urldecode( $sonra->post_name ) );
		}
		if ( (int) $once->post_parent !== (int) $sonra->post_parent ) {
			$alan[] = array( 'ad' => __( 'Parent page', 'puku-toolkit' ), 'eski' => $once->post_parent ? get_the_title( $once->post_parent ) : _x( '(none)', 'missing value', 'puku-toolkit' ), 'yeni' => $sonra->post_parent ? get_the_title( $sonra->post_parent ) : _x( '(none)', 'missing value', 'puku-toolkit' ) );
		}
		if ( $once->post_excerpt !== $sonra->post_excerpt ) {
			$alan[] = array( 'ad' => __( 'Excerpt', 'puku-toolkit' ), 'eski' => mb_strimwidth( wp_strip_all_tags( $once->post_excerpt ), 0, 200, '…' ), 'yeni' => mb_strimwidth( wp_strip_all_tags( $sonra->post_excerpt ), 0, 200, '…' ) );
		}
		$ayr = array();
		if ( $once->post_content !== $sonra->post_content ) {
			$e      = mb_strlen( wp_strip_all_tags( $once->post_content ) );
			$y      = mb_strlen( wp_strip_all_tags( $sonra->post_content ) );
			/* translators: %d: number of characters */
			$alan[] = array( 'ad' => __( 'Content', 'puku-toolkit' ), 'eski' => sprintf( _n( '%d character', '%d characters', $e, 'puku-toolkit' ), $e ), 'yeni' => sprintf( _n( '%d character', '%d characters', $y, 'puku-toolkit' ), $y ) );
			$rev    = wp_get_post_revisions( $id, array( 'posts_per_page' => 1, 'fields' => 'ids' ) );
			if ( $rev ) {
				$ayr['revizyon'] = (int) reset( $rev );
			}
		}
		if ( $alan ) {
			$ayr['alanlar'] = $alan;
		}
		/* translators: %s: content name */
		self::icerik_kaydet( $sonra, 'guncelledi', __( 'updated %s', 'puku-toolkit' ), array( 'ayrinti' => $ayr, 'birlestir' => 120 ) );
	}

	public static function icerik_silindi( $id, $post = null ) {
		$post = $post ? $post : get_post( $id );
		if ( ! self::izlenen( $post ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		/* translators: %s: content name */
		self::icerik_kaydet( $post, 'sildi', __( 'permanently deleted %s', 'puku-toolkit' ), array( 'onem' => 1, 'nesne_id' => 0 ) );
	}

	/* ---------- Medya ---------- */

	public static function medya_eklendi( $id ) {
		$p = get_post( $id );
		if ( ! $p ) {
			return;
		}
		$ad = wp_basename( (string) get_attached_file( $id ) );
		Erinay_Islem::kaydet( array( 'tur' => 'medya', 'eylem' => 'yukledi', 'nesne_tur' => 'attachment', 'nesne_id' => $id, 'nesne' => $ad, /* translators: %s: file name */ 'mesaj' => sprintf( __( 'uploaded the file "%s"', 'puku-toolkit' ), $ad ), 'birlestir' => 0 ) );
	}

	public static function medya_silindi( $id, $post = null ) {
		$ad = wp_basename( (string) get_attached_file( $id ) );
		Erinay_Islem::kaydet( array( 'tur' => 'medya', 'eylem' => 'sildi', 'nesne_tur' => 'attachment', 'nesne' => $ad, /* translators: %s: file name */ 'mesaj' => sprintf( __( 'deleted the file "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1, 'birlestir' => 0 ) );
	}

	/* ---------- Eklentiler ---------- */

	private static function eklenti_bilgi( $dosya ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		// Ad ve sürüm WordPress'in kurulu eklenti listesinden okunur (klasör yolu varsayılmaz).
		$liste = get_plugins();
		$d     = isset( $liste[ $dosya ] ) ? $liste[ $dosya ] : array();
		return array( ! empty( $d['Name'] ) ? $d['Name'] : $dosya, ! empty( $d['Version'] ) ? $d['Version'] : '' );
	}

	public static function eklenti_acildi( $dosya, $ag = false ) {
		list( $ad ) = self::eklenti_bilgi( $dosya );
		Erinay_Islem::kaydet( array( 'tur' => 'eklenti', 'eylem' => 'acti', 'nesne_tur' => 'plugin', 'nesne' => $ad, /* translators: %s: plugin name */ 'mesaj' => sprintf( __( 'activated the plugin "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1, 'ayrinti' => array( 'dosya' => $dosya ) ) );
		/* translators: %s: plugin name */
		Erinay_Islem::uyari( 'eklenti', sprintf( __( 'Plugin activated: %s', 'puku-toolkit' ), $ad ), sprintf( /* translators: 1: person, 2: plugin name */ __( '%1$s activated the plugin "%2$s".', 'puku-toolkit' ), self::kim(), $ad ) );
	}

	public static function eklenti_kapandi( $dosya, $ag = false ) {
		list( $ad ) = self::eklenti_bilgi( $dosya );
		Erinay_Islem::kaydet( array( 'tur' => 'eklenti', 'eylem' => 'kapatti', 'nesne_tur' => 'plugin', 'nesne' => $ad, /* translators: %s: plugin name */ 'mesaj' => sprintf( __( 'deactivated the plugin "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1, 'ayrinti' => array( 'dosya' => $dosya ) ) );
	}

	public static function eklenti_silinecek( $dosya ) {
		self::$silinen_eklenti[ $dosya ] = self::eklenti_bilgi( $dosya );
	}

	public static function eklenti_silindi( $dosya, $sonuc ) {
		if ( ! $sonuc ) {
			return;
		}
		$ad = isset( self::$silinen_eklenti[ $dosya ] ) ? self::$silinen_eklenti[ $dosya ][0] : $dosya;
		Erinay_Islem::kaydet( array( 'tur' => 'eklenti', 'eylem' => 'sildi', 'nesne_tur' => 'plugin', 'nesne' => $ad, /* translators: %s: plugin name */ 'mesaj' => sprintf( __( 'deleted the plugin "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1 ) );
	}

	public static function surum_not_al( $donus, $ek ) {
		if ( ! empty( $ek['plugin'] ) ) {
			self::$eski_surum[ 'p:' . $ek['plugin'] ] = self::eklenti_bilgi( $ek['plugin'] )[1];
		} elseif ( ! empty( $ek['theme'] ) ) {
			$t = wp_get_theme( $ek['theme'] );
			self::$eski_surum[ 't:' . $ek['theme'] ] = $t->exists() ? $t->get( 'Version' ) : '';
		}
		return $donus;
	}

	public static function kurulum_bitti( $upgrader, $ek ) {
		$tur   = isset( $ek['type'] ) ? $ek['type'] : '';
		$eylem = isset( $ek['action'] ) ? $ek['action'] : '';
		if ( 'plugin' === $tur ) {
			if ( 'install' === $eylem ) {
				$d  = isset( $upgrader->new_plugin_data ) ? (array) $upgrader->new_plugin_data : array();
				$ad = ! empty( $d['Name'] ) ? $d['Name'] : ( isset( $upgrader->result['destination_name'] ) ? $upgrader->result['destination_name'] : __( 'plugin', 'puku-toolkit' ) );
				/* translators: %s: plugin name */
				Erinay_Islem::kaydet( array( 'tur' => 'eklenti', 'eylem' => 'kurdu', 'nesne_tur' => 'plugin', 'nesne' => $ad, 'mesaj' => sprintf( __( 'installed the plugin "%s"', 'puku-toolkit' ), $ad ) . ( ! empty( $d['Version'] ) ? ' (' . $d['Version'] . ')' : '' ), 'onem' => 1, 'birlestir' => 0 ) );
				/* translators: %s: plugin name */
				Erinay_Islem::uyari( 'eklenti', sprintf( __( 'New plugin installed: %s', 'puku-toolkit' ), $ad ), sprintf( /* translators: 1: person, 2: plugin name */ __( '%1$s installed the plugin "%2$s".', 'puku-toolkit' ), self::kim(), $ad ) );
				return;
			}
			$liste = ! empty( $ek['plugins'] ) ? (array) $ek['plugins'] : ( ! empty( $ek['plugin'] ) ? array( $ek['plugin'] ) : array() );
			foreach ( $liste as $dosya ) {
				list( $ad, $yeni ) = self::eklenti_bilgi( $dosya );
				$eski              = isset( self::$eski_surum[ 'p:' . $dosya ] ) ? self::$eski_surum[ 'p:' . $dosya ] : '';
				Erinay_Islem::kaydet( array( 'tur' => 'eklenti', 'eylem' => 'guncelledi', 'nesne_tur' => 'plugin', 'nesne' => $ad, /* translators: %s: plugin name */ 'mesaj' => sprintf( __( 'updated the plugin "%s"', 'puku-toolkit' ), $ad ) . ( $eski && $yeni ? ' (' . $eski . ' → ' . $yeni . ')' : '' ), 'birlestir' => 0 ) );
			}
		} elseif ( 'theme' === $tur ) {
			if ( 'install' === $eylem ) {
				$d  = isset( $upgrader->new_theme_data ) ? (array) $upgrader->new_theme_data : array();
				$ad = ! empty( $d['Name'] ) ? $d['Name'] : __( 'theme', 'puku-toolkit' );
				/* translators: %s: theme name */
				Erinay_Islem::kaydet( array( 'tur' => 'tema', 'eylem' => 'kurdu', 'nesne_tur' => 'theme', 'nesne' => $ad, 'mesaj' => sprintf( __( 'installed the theme "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1, 'birlestir' => 0 ) );
				/* translators: %s: theme name */
				Erinay_Islem::uyari( 'eklenti', sprintf( __( 'New theme installed: %s', 'puku-toolkit' ), $ad ), sprintf( /* translators: 1: person, 2: theme name */ __( '%1$s installed the theme "%2$s".', 'puku-toolkit' ), self::kim(), $ad ) );
				return;
			}
			$liste = ! empty( $ek['themes'] ) ? (array) $ek['themes'] : ( ! empty( $ek['theme'] ) ? array( $ek['theme'] ) : array() );
			foreach ( $liste as $slug ) {
				$t    = wp_get_theme( $slug );
				$eski = isset( self::$eski_surum[ 't:' . $slug ] ) ? self::$eski_surum[ 't:' . $slug ] : '';
				$yeni = $t->get( 'Version' );
				Erinay_Islem::kaydet( array( 'tur' => 'tema', 'eylem' => 'guncelledi', 'nesne_tur' => 'theme', 'nesne' => $t->get( 'Name' ), /* translators: %s: theme name */ 'mesaj' => sprintf( __( 'updated the theme "%s"', 'puku-toolkit' ), $t->get( 'Name' ) ) . ( $eski && $yeni ? ' (' . $eski . ' → ' . $yeni . ')' : '' ), 'birlestir' => 0 ) );
			}
		}
	}

	public static function tema_degisti( $yeni_ad, $yeni, $eski ) {
		$eski_ad = $eski instanceof WP_Theme ? $eski->get( 'Name' ) : '';
		Erinay_Islem::kaydet( array( 'tur' => 'tema', 'eylem' => 'degistirdi', 'nesne_tur' => 'theme', 'nesne' => $yeni_ad, /* translators: %s: old → new theme */ 'mesaj' => sprintf( __( 'changed the theme: %s', 'puku-toolkit' ), ( $eski_ad ? '"' . $eski_ad . '" → ' : '' ) . '"' . $yeni_ad . '"' ), 'onem' => 1 ) );
	}

	public static function tema_silindi( $slug, $sonuc ) {
		if ( $sonuc ) {
			Erinay_Islem::kaydet( array( 'tur' => 'tema', 'eylem' => 'sildi', 'nesne_tur' => 'theme', 'nesne' => $slug, /* translators: %s: theme name */ 'mesaj' => sprintf( __( 'deleted the theme "%s"', 'puku-toolkit' ), $slug ), 'onem' => 1 ) );
		}
	}

	public static function cekirdek_guncellendi( $surum ) {
		Erinay_Islem::kaydet( array( 'tur' => 'sistem', 'eylem' => 'guncelledi', 'nesne_tur' => 'core', 'nesne' => 'WordPress', /* translators: %s: version */ 'mesaj' => sprintf( __( 'updated WordPress to version %s', 'puku-toolkit' ), $surum ), 'birlestir' => 0 ) );
	}

	/* ---------- Kullanıcılar ---------- */

	private static function rol_adi( $rol ) {
		$r = wp_roles()->get_names();
		return isset( $r[ $rol ] ) ? translate_user_role( $r[ $rol ] ) : ( $rol ? $rol : __( '(no role)', 'puku-toolkit' ) );
	}

	private static function kim() {
		$u = wp_get_current_user();
		return $u && $u->exists() ? $u->display_name : __( 'Someone', 'puku-toolkit' );
	}

	public static function kullanici_eklendi( $id ) {
		$u = get_userdata( $id );
		if ( ! $u || ! Erinay_Islem::panel_kullanicisi( $u ) ) {
			return; // müşteri ve abone kayıtları tutulmaz
		}
		$rol  = $u->roles ? reset( $u->roles ) : '';
		$onem = 'administrator' === $rol ? 2 : 1;
		Erinay_Islem::kaydet( array( 'tur' => 'kullanici', 'eylem' => 'ekledi', 'nesne_tur' => 'user', 'nesne_id' => $id, 'nesne' => $u->user_login, /* translators: 1: username, 2: role */ 'mesaj' => sprintf( __( 'added the user "%1$s" (%2$s)', 'puku-toolkit' ), $u->user_login, self::rol_adi( $rol ) ), 'onem' => $onem, 'herkes' => true ) );
		if ( 'administrator' === $rol ) {
			/* translators: %s: username */
			Erinay_Islem::uyari( 'yonetici', sprintf( __( 'New administrator account: %s', 'puku-toolkit' ), $u->user_login ), sprintf( /* translators: 1: person, 2: username */ __( '%1$s created a new administrator account named "%2$s". If you did not do this, check it right away.', 'puku-toolkit' ), self::kim(), $u->user_login ) );
		}
	}

	public static function kullanici_silindi( $id, $devir = null, $u = null ) {
		$u = $u ? $u : get_userdata( $id );
		if ( ! $u || ! Erinay_Islem::panel_kullanicisi( $u ) ) {
			return;
		}
		Erinay_Islem::kaydet( array( 'tur' => 'kullanici', 'eylem' => 'sildi', 'nesne_tur' => 'user', 'nesne' => $u->user_login, /* translators: %s: username */ 'mesaj' => sprintf( __( 'deleted the user "%s"', 'puku-toolkit' ), $u->user_login ), 'onem' => 1 ) );
	}

	public static function rol_degisti( $id, $rol, $eski_roller ) {
		if ( ! $eski_roller ) {
			return; // yeni kullanıcı; kullanici_eklendi kaydeder
		}
		$panel = array_keys( array_filter( wp_roles()->roles, function ( $r ) {
			return ! empty( $r['capabilities']['edit_posts'] );
		} ) );
		$eski = reset( $eski_roller );
		if ( ! in_array( $rol, $panel, true ) && ! in_array( $eski, $panel, true ) ) {
			return;
		}
		$u = get_userdata( $id );
		Erinay_Islem::kaydet( array( 'tur' => 'kullanici', 'eylem' => 'rol', 'nesne_tur' => 'user', 'nesne_id' => $id, 'nesne' => $u ? $u->user_login : '', /* translators: 1: username, 2: old role, 3: new role */ 'mesaj' => sprintf( __( 'changed the role of the user "%1$s": %2$s → %3$s', 'puku-toolkit' ), $u ? $u->user_login : $id, self::rol_adi( $eski ), self::rol_adi( $rol ) ), 'onem' => 'administrator' === $rol ? 2 : 1, 'herkes' => true ) );
		if ( 'administrator' === $rol ) {
			/* translators: %s: username */
			Erinay_Islem::uyari( 'yonetici', sprintf( __( 'An account was given administrator rights: %s', 'puku-toolkit' ), $u ? $u->user_login : $id ), sprintf( /* translators: 1: person, 2: username */ __( '%1$s gave administrator rights to the account "%2$s". If you did not do this, check it right away.', 'puku-toolkit' ), self::kim(), $u ? $u->user_login : $id ) );
		}
	}

	public static function profil_guncellendi( $id, $eski ) {
		$u = get_userdata( $id );
		if ( ! $u || ! Erinay_Islem::panel_kullanicisi( $u ) ) {
			return;
		}
		$kendi = get_current_user_id() === (int) $id;
		if ( $eski->user_pass !== $u->user_pass ) {
			/* translators: %s: username */
			$m = $kendi ? __( 'changed their own password', 'puku-toolkit' ) : sprintf( __( 'changed the password of the user "%s"', 'puku-toolkit' ), $u->user_login );
			Erinay_Islem::kaydet( array( 'tur' => 'kullanici', 'eylem' => 'sifre', 'nesne_tur' => 'user', 'nesne_id' => $id, 'nesne' => $u->user_login, 'mesaj' => $m, 'onem' => 1 ) );
		}
		if ( $eski->user_email !== $u->user_email ) {
			/* translators: %s: username */
			$m = $kendi ? __( 'changed their own email address', 'puku-toolkit' ) : sprintf( __( 'changed the email address of the user "%s"', 'puku-toolkit' ), $u->user_login );
			Erinay_Islem::kaydet( array( 'tur' => 'kullanici', 'eylem' => 'eposta', 'nesne_tur' => 'user', 'nesne_id' => $id, 'nesne' => $u->user_login, 'mesaj' => $m, 'onem' => 1, 'ayrinti' => array( 'alanlar' => array( array( 'ad' => __( 'Email', 'puku-toolkit' ), 'eski' => $eski->user_email, 'yeni' => $u->user_email ) ) ) ) );
		}
	}

	public static function sifre_sifirlandi( $u ) {
		if ( Erinay_Islem::panel_kullanicisi( $u ) ) {
			Erinay_Islem::kaydet( array( 'tur' => 'kullanici', 'eylem' => 'sifirlama', 'nesne_tur' => 'user', 'nesne_id' => $u->ID, 'nesne' => $u->user_login, 'mesaj' => __( 'renewed their password with a password reset link', 'puku-toolkit' ), 'kullanici' => $u, 'onem' => 1 ) );
		}
	}

	/* ---------- Girişler ---------- */

	public static function giris( $login, $u ) {
		if ( Erinay_Islem::panel_kullanicisi( $u ) ) {
			Erinay_Islem::kaydet( array( 'tur' => 'giris', 'eylem' => 'giris', 'nesne_tur' => 'user', 'nesne_id' => $u->ID, 'nesne' => $u->user_login, 'mesaj' => __( 'logged in to the dashboard', 'puku-toolkit' ), 'kullanici' => $u, 'birlestir' => 300 ) );
		}
	}

	public static function cikis( $id = 0 ) {
		$u = $id ? get_userdata( $id ) : null;
		if ( $u && Erinay_Islem::panel_kullanicisi( $u ) ) {
			Erinay_Islem::kaydet( array( 'tur' => 'giris', 'eylem' => 'cikis', 'nesne_tur' => 'user', 'nesne_id' => $u->ID, 'nesne' => $u->user_login, 'mesaj' => __( 'logged out', 'puku-toolkit' ), 'kullanici' => $u, 'birlestir' => 300 ) );
		}
	}

	/** Aynı kullanıcı adı ve IP'den 15 dakika içindeki denemeler tek satırda sayılır. */
	public static function basarisiz_giris( $ad ) {
		$ad = mb_substr( sanitize_text_field( (string) $ad ), 0, 100 );
		$u  = get_user_by( 'login', $ad );
		if ( ! $u && is_email( $ad ) ) {
			$u = get_user_by( 'email', $ad );
		}
		if ( $u && ! Erinay_Islem::panel_kullanicisi( $u ) ) {
			return; // müşteri hesabına yanlış şifre: kaydedilmez
		}
		global $wpdb;
		$t      = Erinay_Islem::tablo();
		$ip     = Erinay_Islem::ip();
		$onceki = $wpdb->get_row( $wpdb->prepare( "SELECT id, ayrinti FROM %i WHERE tur = 'giris' AND eylem = 'basarisiz' AND nesne = %s AND ip = %s AND zaman >= %s ORDER BY id DESC LIMIT 1", $t, $ad, $ip, gmdate( 'Y-m-d H:i:s', time() - 15 * MINUTE_IN_SECONDS ) ), ARRAY_A );
		/* translators: %s: username */
		$mesaj  = $u ? sprintf( __( 'A login was attempted with the username "%s", wrong password', 'puku-toolkit' ), $ad ) : sprintf( /* translators: %s: username */ __( 'A login was attempted with the username "%s", wrong password (no such user)', 'puku-toolkit' ), $ad );
		if ( $onceki ) {
			$a         = (array) json_decode( (string) $onceki['ayrinti'], true );
			$a['sayi'] = ( isset( $a['sayi'] ) ? (int) $a['sayi'] : 1 ) + 1;
			$wpdb->update( $t, array( 'zaman' => current_time( 'mysql', true ), 'ayrinti' => wp_json_encode( $a ), 'onem' => $a['sayi'] >= 5 ? 2 : 1 ), array( 'id' => (int) $onceki['id'] ) );
			if ( 10 === $a['sayi'] ) {
				/* translators: %s: username */
				Erinay_Islem::uyari( 'giris', __( 'Many failed logins', 'puku-toolkit' ), sprintf( __( 'A wrong password was tried 10 times in 15 minutes with the username "%s".', 'puku-toolkit' ), $ad ) . ( $ip ? ' IP: ' . $ip : '' ) );
			}
			return;
		}
		Erinay_Islem::kaydet( array( 'tur' => 'giris', 'eylem' => 'basarisiz', 'nesne_tur' => 'user', 'nesne_id' => $u ? $u->ID : 0, 'nesne' => $ad, 'mesaj' => $mesaj, 'kullanici' => null, 'onem' => 1, 'ayrinti' => array( 'sayi' => 1 ), 'birlestir' => 0 ) );
	}

	/* ---------- Ayarlar ---------- */

	/** İzlenen ayarlar ve Türkçe adları. */
	public static function izlenen_ayarlar() {
		$a = array(
			'blogname'               => __( 'Site title', 'puku-toolkit' ),
			'blogdescription'        => __( 'Tagline', 'puku-toolkit' ),
			'siteurl'                => __( 'WordPress address', 'puku-toolkit' ),
			'home'                   => __( 'Site address', 'puku-toolkit' ),
			'admin_email'            => __( 'Administrator email', 'puku-toolkit' ),
			'users_can_register'     => __( 'Anyone can register', 'puku-toolkit' ),
			'default_role'           => __( 'New user role', 'puku-toolkit' ),
			'timezone_string'        => __( 'Time zone', 'puku-toolkit' ),
			'gmt_offset'             => __( 'Time offset', 'puku-toolkit' ),
			'date_format'            => __( 'Date format', 'puku-toolkit' ),
			'time_format'            => __( 'Time format', 'puku-toolkit' ),
			'WPLANG'                 => __( 'Site language', 'puku-toolkit' ),
			'permalink_structure'    => __( 'Permalink structure', 'puku-toolkit' ),
			'category_base'          => __( 'Category base', 'puku-toolkit' ),
			'tag_base'               => __( 'Tag base', 'puku-toolkit' ),
			'show_on_front'          => __( 'Your homepage displays', 'puku-toolkit' ),
			'page_on_front'          => __( 'Homepage', 'puku-toolkit' ),
			'page_for_posts'         => __( 'Posts page', 'puku-toolkit' ),
			'posts_per_page'         => __( 'Posts per page', 'puku-toolkit' ),
			'blog_public'            => __( 'Visible to search engines', 'puku-toolkit' ),
			'default_comment_status' => __( 'Allow comments', 'puku-toolkit' ),
			'comment_moderation'     => __( 'Comments must be approved', 'puku-toolkit' ),
			'site_icon'              => __( 'Site icon', 'puku-toolkit' ),
			'erinay_bakim'           => __( 'Maintenance mode settings', 'puku-toolkit' ),
			'erinay_giris_adresi'    => __( 'Hidden login address', 'puku-toolkit' ),
			'erinay_giris_engel'     => __( 'Visitors to the old login address', 'puku-toolkit' ),
			'erinay_giris_ekrani'    => __( 'Login screen settings', 'puku-toolkit' ),
			'erinay_guvenlik'        => __( 'Security settings', 'puku-toolkit' ),
			'erinay_mail'            => __( 'Mail settings', 'puku-toolkit' ),
			'erinay_iletisim'        => __( 'WhatsApp button settings', 'puku-toolkit' ),
			'erinay_yonlendirme'     => __( 'Redirect settings', 'puku-toolkit' ),
			'erinay_islem'           => __( 'Activity log settings', 'puku-toolkit' ),
			'woocommerce_currency'   => __( 'Currency', 'puku-toolkit' ),
			'woocommerce_calc_taxes' => __( 'Tax calculation', 'puku-toolkit' ),
			'woocommerce_store_address' => __( 'Store address', 'puku-toolkit' ),
		);
		return (array) apply_filters( 'erinay_islem_izlenen_ayarlar', $a );
	}

	/** init'ten önce değişen ayarlar (adları çevrilmiş metin olduğu için init'te yazılır). */
	private static $bekleyen = array();

	private static function beklet( $ad, $eski, $yeni ) {
		if ( ! self::$bekleyen ) {
			add_action( 'init', array( __CLASS__, 'bekleyenleri_yaz' ), 1 );
		}
		self::$bekleyen[] = array( $ad, $eski, $yeni );
	}

	public static function bekleyenleri_yaz() {
		$l              = self::$bekleyen;
		self::$bekleyen = array();
		foreach ( $l as $b ) {
			if ( self::izleniyor( $b[0] ) ) {
				self::ayar_kaydet( $b[0], $b[1], $b[2] );
			}
		}
	}

	/** Değeri hiç gösterilmeyen ayarlar. */
	private static function tamamen_gizli( $ad ) {
		return in_array( $ad, array( 'erinay_giris_adresi', 'erinay_bakim_anahtar' ), true ) || Erinay_Islem::gizli_mi( $ad );
	}

	/** Geri alınamayan ayarlar (geri almak siteyi kilitleyebilir). */
	public static function geri_alinamaz( $ad ) {
		return in_array( $ad, array( 'siteurl', 'home' ), true );
	}

	public static function ayar_adi( $ad ) {
		$l = self::izlenen_ayarlar();
		if ( isset( $l[ $ad ] ) ) {
			return $l[ $ad ];
		}
		if ( 0 === strpos( $ad, 'theme_mods_' ) ) {
			$t = wp_get_theme( substr( $ad, 11 ) );
			/* translators: %s: theme name */
			return sprintf( __( 'Theme customization (%s)', 'puku-toolkit' ), $t->exists() ? $t->get( 'Name' ) : substr( $ad, 11 ) );
		}
		return $ad;
	}

	private static function izleniyor( $ad ) {
		return isset( self::izlenen_ayarlar()[ $ad ] ) || 0 === strpos( $ad, 'theme_mods_' );
	}

	public static function ayar_degisti( $ad, $eski, $yeni ) {
		if ( self::$sessiz === $ad ) {
			return;
		}
		if ( maybe_serialize( $eski ) === maybe_serialize( $yeni ) ) {
			return;
		}
		// Ayar adları çevrilmiş metin: init'ten önce (ör. modül yüklenirken cron kaydı) çeviri çağrılmasın, init'te yazılır.
		if ( ! did_action( 'init' ) ) {
			if ( 'cron' !== $ad && 0 !== strpos( $ad, '_transient' ) && 0 !== strpos( $ad, '_site_transient' ) ) {
				self::beklet( $ad, $eski, $yeni );
			}
			return;
		}
		if ( ! self::izleniyor( $ad ) ) {
			return;
		}
		self::ayar_kaydet( $ad, $eski, $yeni );
	}

	public static function ayar_eklendi( $ad, $deger ) {
		if ( self::$sessiz === $ad ) {
			return;
		}
		if ( ! did_action( 'init' ) ) {
			if ( 'cron' !== $ad && 0 !== strpos( $ad, '_transient' ) && 0 !== strpos( $ad, '_site_transient' ) ) {
				self::beklet( $ad, null, $deger );
			}
			return;
		}
		if ( ! self::izleniyor( $ad ) ) {
			return;
		}
		self::ayar_kaydet( $ad, null, $deger );
	}

	private static function ayar_kaydet( $ad, $eski, $yeni ) {
		if ( self::tamamen_gizli( $ad ) ) {
			$alan = array( array( 'ad' => __( 'Value', 'puku-toolkit' ), 'eski' => __( '•••••• (hidden)', 'puku-toolkit' ), 'yeni' => __( '•••••• (hidden)', 'puku-toolkit' ) ) );
		} else {
			$alan = Erinay_Islem::fark( $eski, $yeni, '', $ad );
			// Sayfa numaralarını adla göster
			if ( in_array( $ad, array( 'page_on_front', 'page_for_posts' ), true ) ) {
				$alan = array( array( 'ad' => __( 'Value', 'puku-toolkit' ), 'eski' => $eski ? get_the_title( (int) $eski ) : _x( '(none)', 'missing value', 'puku-toolkit' ), 'yeni' => $yeni ? get_the_title( (int) $yeni ) : _x( '(none)', 'missing value', 'puku-toolkit' ) ) );
			}
		}
		$ayr = array( 'secenek' => $ad, 'alanlar' => $alan );
		$ser = maybe_serialize( $eski );
		if ( ! self::geri_alinamaz( $ad ) && strlen( (string) $ser ) <= Erinay_Islem::DEGER_SINIR ) {
			$ayr['eski_tam'] = null === $eski ? array( '__yok' => true ) : array( 'deger' => $eski );
		}
		Erinay_Islem::kaydet(
			array(
				'tur'       => 'ayar',
				'eylem'     => 'degistirdi',
				'nesne_tur' => 'option',
				'nesne'     => $ad,
				/* translators: %s: setting name */
				'mesaj'     => sprintf( __( 'changed the setting "%s"', 'puku-toolkit' ), self::ayar_adi( $ad ) ),
				'ayrinti'   => $ayr,
				'onem'      => in_array( $ad, array( 'siteurl', 'home', 'admin_email', 'users_can_register', 'default_role', 'blog_public' ), true ) ? 2 : 0,
				'birlestir' => 120,
			)
		);
	}

	/* ---------- Menüler ---------- */

	private static function menu_hali( $id ) {
		$menu = wp_get_nav_menu_object( $id );
		if ( ! $menu ) {
			return null;
		}
		$ogeler = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );
		$derin  = array();
		$satir  = array();
		foreach ( (array) $ogeler as $o ) {
			$d                = $o->menu_item_parent && isset( $derin[ $o->menu_item_parent ] ) ? $derin[ $o->menu_item_parent ] + 1 : 0;
			$derin[ $o->ID ]  = $d;
			$url              = $o->url ? Erinay_Islem_Olaylar::kisa_url( $o->url ) : '';
			$satir[]          = str_repeat( '— ', $d ) . $o->title . ( $url ? ' (' . $url . ')' : '' );
		}
		return array( 'ad' => $menu->name, 'satirlar' => $satir );
	}

	public static function kisa_url( $url ) {
		$ev = home_url();
		return 0 === strpos( $url, $ev ) ? ( '' === substr( $url, strlen( $ev ) ) ? '/' : substr( $url, strlen( $ev ) ) ) : $url;
	}

	/** Menüler sayfası açılınca, değişiklik öncesi hal saklanır (ilk kez görülen menüler için). */
	public static function menu_onceki_hal() {
		foreach ( wp_get_nav_menus() as $m ) {
			if ( false === get_option( 'erinay_islem_menu_' . $m->term_id ) ) {
				$h = self::menu_hali( $m->term_id );
				if ( $h ) {
					add_option( 'erinay_islem_menu_' . $m->term_id, $h, '', false );
				}
			}
		}
	}

	public static function menu_degisti( $id ) {
		self::$menuler[ (int) $id ] = true;
	}

	public static function menu_silindi( $id ) {
		$h  = get_option( 'erinay_islem_menu_' . $id );
		$ad = is_array( $h ) && isset( $h['ad'] ) ? $h['ad'] : '#' . $id;
		unset( self::$menuler[ (int) $id ] );
		delete_option( 'erinay_islem_menu_' . $id );
		Erinay_Islem::kaydet( array( 'tur' => 'menu', 'eylem' => 'sildi', 'nesne_tur' => 'menu', 'nesne' => $ad, /* translators: %s: menu name */ 'mesaj' => sprintf( __( 'deleted the menu "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1, 'ayrinti' => is_array( $h ) ? array( 'satirlar_eski' => $h['satirlar'] ) : array() ) );
	}

	/** İstek bitince menülerin son hali önceki halle karşılaştırılır. */
	public static function menuleri_yaz() {
		foreach ( array_keys( self::$menuler ) as $id ) {
			$yeni = self::menu_hali( $id );
			if ( ! $yeni ) {
				continue;
			}
			$eski = get_option( 'erinay_islem_menu_' . $id );
			update_option( 'erinay_islem_menu_' . $id, $yeni, false );
			if ( is_array( $eski ) && $eski['satirlar'] === $yeni['satirlar'] && $eski['ad'] === $yeni['ad'] ) {
				continue;
			}
			$ayr = array( 'satirlar_yeni' => $yeni['satirlar'] );
			if ( is_array( $eski ) ) {
				$ayr['satirlar_eski'] = $eski['satirlar'];
			}
			Erinay_Islem::kaydet( array( 'tur' => 'menu', 'eylem' => is_array( $eski ) ? 'guncelledi' : 'olusturdu', 'nesne_tur' => 'menu', 'nesne_id' => $id, 'nesne' => $yeni['ad'], /* translators: %s: menu name */ 'mesaj' => sprintf( is_array( $eski ) ? __( 'updated the menu "%s"', 'puku-toolkit' ) : __( 'saved the menu "%s"', 'puku-toolkit' ), $yeni['ad'] ), 'ayrinti' => $ayr, 'birlestir' => 120 ) );
		}
		self::$menuler = array();
	}

	/* ---------- WooCommerce ---------- */

	public static function siparis_durumu( $id, $eski, $yeni ) {
		if ( ! function_exists( 'wc_get_order_status_name' ) ) {
			return;
		}
		$u   = Erinay_Islem::panel_kullanicisi();
		$e   = wc_get_order_status_name( $eski );
		$y   = wc_get_order_status_name( $yeni );
		/* translators: 1: order number, 2: old status, 3: new status */
		$msg = $u ? sprintf( __( 'changed the status of order #%1$s: %2$s → %3$s', 'puku-toolkit' ), $id, $e, $y ) : sprintf( /* translators: 1: order number, 2: old status, 3: new status */ __( 'the status of order #%1$s changed: %2$s → %3$s', 'puku-toolkit' ), $id, $e, $y );
		Erinay_Islem::kaydet( array( 'tur' => 'siparis', 'eylem' => 'durum', 'nesne_tur' => 'shop_order', 'nesne_id' => $id, 'nesne' => '#' . $id, 'mesaj' => $msg, 'kullanici' => $u, 'herkes' => true, 'onem' => in_array( $yeni, array( 'refunded', 'cancelled', 'failed' ), true ) ? 1 : 0, 'birlestir' => 0 ) );
	}

	/* ---------- Erinay ---------- */

	public static function modul_durumu( $slug, $acik, $ad ) {
		Erinay_Islem::kaydet( array( 'tur' => 'erinay', 'eylem' => $acik ? 'acti' : 'kapatti', 'nesne_tur' => 'erinay', 'nesne' => $slug, /* translators: %s: module name */ 'mesaj' => sprintf( $acik ? __( 'turned on the Puku module "%s"', 'puku-toolkit' ) : __( 'turned off the Puku module "%s"', 'puku-toolkit' ), $ad ), 'onem' => 1, 'birlestir' => 0 ) );
	}
}
