<?php
/**
 * Mail kaydı: giden her mail kendi tablosunda tutulur.
 * durum: 0 = sonuç bilinmiyor (başka bir eklenti gönderimi devraldı), 1 = gönderildi, 2 = gönderilemedi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Mail_Kayit {

	const SURUM        = '1';
	const SURUM_SECENEK = 'erinay_mail_tablo';
	const GORULEN      = 'erinay_mail_gorulen_hata';
	const CRON         = 'erinay_mail_temizle';
	const ICERIK_SINIR = 1048576; // 1 MB

	/** Şu an gönderilmekte olan mailin kayıt numarası. */
	private static $aktif = 0;

	public static function tablo() {
		global $wpdb;
		return $wpdb->prefix . 'erinay_mail';
	}

	public static function baslat() {
		if ( get_option( self::SURUM_SECENEK ) !== self::SURUM ) {
			self::tablo_kur();
		}
		add_filter( 'wp_mail', array( __CLASS__, 'yakala' ), PHP_INT_MAX );
		add_action( 'phpmailer_init', array( __CLASS__, 'son_bilgiler' ), PHP_INT_MAX );
		add_action( 'wp_mail_succeeded', array( __CLASS__, 'gitti' ) );
		add_action( 'wp_mail_failed', array( __CLASS__, 'gitmedi' ) );
		add_action( self::CRON, array( __CLASS__, 'temizle' ) );
		add_action( 'erinay_modul_kapandi_mail-smtp', array( __CLASS__, 'cron_kaldir' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
		add_action( 'admin_notices', array( __CLASS__, 'uyari' ) );
	}

	public static function tablo_kur() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::tablo();
		dbDelta(
			"CREATE TABLE $t (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				zaman datetime NOT NULL,
				alici text NOT NULL,
				konu text NOT NULL,
				govde longtext NOT NULL,
				basliklar text NOT NULL,
				ekler text NOT NULL,
				gonderen varchar(255) NOT NULL DEFAULT '',
				html tinyint(1) NOT NULL DEFAULT 0,
				yontem varchar(20) NOT NULL DEFAULT '',
				durum tinyint(1) NOT NULL DEFAULT 0,
				hata text NOT NULL,
				PRIMARY KEY  (id),
				KEY zaman (zaman),
				KEY durum (durum)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( self::SURUM_SECENEK, self::SURUM, true );
	}

	public static function cron_kaldir() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ---------- Kayıt ---------- */

	public static function yakala( $atts ) {
		self::$aktif = 0;
		if ( ! Erinay_Mail::ayar( 'kayit' ) ) {
			return $atts;
		}
		global $wpdb;
		$alici = isset( $atts['to'] ) ? ( is_array( $atts['to'] ) ? implode( ', ', $atts['to'] ) : (string) $atts['to'] ) : '';
		$bas   = isset( $atts['headers'] ) ? ( is_array( $atts['headers'] ) ? implode( "\n", $atts['headers'] ) : (string) $atts['headers'] ) : '';
		$ekler = isset( $atts['attachments'] ) ? (array) $atts['attachments'] : array();
		$govde = Erinay_Mail::ayar( 'icerik' ) ? self::maskele( (string) $atts['message'] ) : '';
		if ( strlen( $govde ) > self::ICERIK_SINIR ) {
			$govde = substr( $govde, 0, self::ICERIK_SINIR ) . "\n\n" . __( '[Puku: shortened because the content is longer than 1 MB]', 'puku-toolkit' );
		}
		$wpdb->insert(
			self::tablo(),
			array(
				'zaman'     => current_time( 'mysql', true ),
				'alici'     => $alici,
				'konu'      => isset( $atts['subject'] ) ? (string) $atts['subject'] : '',
				'govde'     => $govde,
				'basliklar' => $bas,
				'ekler'     => wp_json_encode( array_values( array_filter( $ekler, 'is_string' ) ) ),
				'yontem'    => 'smtp' === Erinay_Mail::ayar( 'yontem' ) ? 'smtp' : 'wp',
				'durum'     => 0,
				'hata'      => '',
			)
		);
		self::$aktif = (int) $wpdb->insert_id;
		return $atts;
	}

	/** Gizlenen yerin işareti; yeniden gönderimde aranır, bu yüzden çevrilmez. */
	const MASKE = '[Puku: hidden for security]';
	/** 0.7.0 ve öncesinin işareti (eski kayıtlar). */
	const ESKI_MASKE = '[Puku: güvenlik için kayda yazılmadı]';

	/**
	 * Kayda yazılmadan önce mailin içindeki hesap açan bağlantılar ve anahtarlar gizlenir (0.6.8): şifre sıfırlama /
	 * "şifrenizi belirleyin" bağlantılarındaki key=…, WooCommerce şifre bağlantıları, Puku Lisanslarım giriş
	 * bağlantısı (pls-giris=…) ve PUKU-XXXX-XXXX-XXXX lisans anahtarları (son 4 hane kalır). Mail alıcıya
	 * değiştirilmeden gider; yalnızca panelde saklanan kopya gizlenir.
	 */
	public static function maskele( $s ) {
		$s = preg_replace( '#([?&](?:amp;)?(?:key|pls-giris|token|login_token)=)[^&"\'\s<>]+#i', '$1' . self::MASKE, $s );
		$s = preg_replace( '#(/lost-password/\?show-reset-form=true&(?:amp;)?action=[a-z]+&(?:amp;)?login=)[^&"\'\s<>]+#i', '$1' . self::MASKE, $s );
		$s = preg_replace( '#\bPUKU-[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}-([A-HJKMNP-Z2-9]{4})\b#', 'PUKU-••••-••••-$1', $s );
		return is_string( $s ) ? $s : '';
	}

	/** Gönderimden hemen önce gerçek gönderen ve içerik türünü yazar. */
	public static function son_bilgiler( $m ) {
		if ( ! self::$aktif ) {
			return;
		}
		global $wpdb;
		$gonderen = $m->FromName ? $m->FromName . ' <' . $m->From . '>' : $m->From;
		$wpdb->update( self::tablo(), array( 'gonderen' => $gonderen, 'html' => 'text/html' === $m->ContentType ? 1 : 0 ), array( 'id' => self::$aktif ) );
	}

	public static function gitti() {
		self::sonuc( 1, '' );
	}

	public static function gitmedi( $hata ) {
		self::sonuc( 2, is_wp_error( $hata ) ? $hata->get_error_message() : __( 'Unknown error', 'puku-toolkit' ) );
	}

	private static function sonuc( $durum, $hata ) {
		if ( ! self::$aktif ) {
			return;
		}
		global $wpdb;
		$wpdb->update( self::tablo(), array( 'durum' => $durum, 'hata' => (string) $hata ), array( 'id' => self::$aktif ) );
		self::$aktif = 0;
	}

	/* ---------- Okuma ---------- */

	public static function getir( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::tablo(), $id ) );
	}

	/** @return array{satirlar:array,toplam:int} */
	public static function liste( $durum, $ara, $sayfa, $adet ) {
		global $wpdb;
		// Sorgu metni sabittir: durum -1 ya da arama boşsa o koşul etkisiz kalır.
		$kod   = 'gitti' === $durum ? 1 : ( 'hata' === $durum ? 2 : -1 );
		$ara   = (string) $ara;
		$like  = '%' . $wpdb->esc_like( $ara ) . '%';
		$t     = self::tablo();
		$toplam = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE ( %d = -1 OR durum = %d ) AND ( %s = '' OR alici LIKE %s OR konu LIKE %s )", $t, $kod, $kod, $ara, $like, $like ) );
		$satir  = $wpdb->get_results( $wpdb->prepare( "SELECT id, zaman, alici, konu, durum, html, hata FROM %i WHERE ( %d = -1 OR durum = %d ) AND ( %s = '' OR alici LIKE %s OR konu LIKE %s ) ORDER BY id DESC LIMIT %d OFFSET %d", $t, $kod, $kod, $ara, $like, $like, $adet, ( $sayfa - 1 ) * $adet ) );
		return array( 'satirlar' => $satir, 'toplam' => $toplam );
	}

	/** Son 24 saatin özeti. */
	public static function ozet() {
		global $wpdb;
		$t     = self::tablo();
		$sinir = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		$r     = $wpdb->get_row( $wpdb->prepare( 'SELECT SUM(durum = 1) gitti, SUM(durum = 2) hata, SUM(durum = 0) bilinmiyor FROM %i WHERE zaman >= %s', $t, $sinir ) );
		return array(
			'gitti'      => (int) ( $r ? $r->gitti : 0 ),
			'hata'       => (int) ( $r ? $r->hata : 0 ),
			'bilinmiyor' => (int) ( $r ? $r->bilinmiyor : 0 ),
			'toplam'     => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $t ) ),
		);
	}

	public static function son_hata_id() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i WHERE durum = 2', self::tablo() ) );
	}

	/** Henüz bakılmamış hatalı mail sayısı. */
	public static function bakilmamis_hata() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE durum = 2 AND id > %d', self::tablo(), (int) get_option( self::GORULEN, 0 ) ) );
	}

	public static function hatalari_goruldu_say() {
		update_option( self::GORULEN, self::son_hata_id(), false );
	}

	/* ---------- Değiştirme ---------- */

	/** @return bool */
	public static function yeniden_gonder( $id ) {
		$r = self::getir( $id );
		// Gizlenmiş bağlantı ya da anahtar içeren mail yeniden gönderilmez: alıcıya işe yaramaz bir bağlantı giderdi.
		if ( ! $r || '' === $r->govde || false !== strpos( $r->govde, self::MASKE ) || false !== strpos( $r->govde, self::ESKI_MASKE ) || false !== strpos( $r->govde, 'PUKU-••••' ) ) {
			return false;
		}
		$ekler = array_filter( (array) json_decode( $r->ekler, true ), 'file_exists' );
		$bas   = '' === $r->basliklar ? array() : explode( "\n", $r->basliklar );
		if ( $r->html && ! preg_grep( '/^content-type:/i', $bas ) ) {
			$bas[] = 'Content-Type: text/html; charset=UTF-8';
		}
		return wp_mail( array_map( 'trim', explode( ',', $r->alici ) ), $r->konu, $r->govde, $bas, $ekler );
	}

	public static function sil( $id ) {
		global $wpdb;
		$wpdb->delete( self::tablo(), array( 'id' => (int) $id ) );
	}

	public static function hepsini_sil() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::tablo() ) );
	}

	public static function temizle() {
		$gun = (int) Erinay_Mail::ayar( 'gun' );
		if ( $gun <= 0 ) {
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE zaman < %s', self::tablo(), gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ) );
	}

	/** Cron kapalı sitelerde de temizlik olsun diye kayıt sayfası açılınca saatte en fazla bir kez çalışır. */
	public static function gerekirse_temizle() {
		if ( ! get_transient( 'erinay_mail_temizlendi' ) ) {
			self::temizle();
			set_transient( 'erinay_mail_temizlendi', 1, HOUR_IN_SECONDS );
		}
	}

	/* ---------- Uyarı ---------- */

	public static function uyari() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $ekran && false !== strpos( (string) $ekran->id, Erinay_Mail_Sayfa::SAYFA ) ) {
			return;
		}
		$n = self::bakilmamis_hata();
		if ( ! $n ) {
			return;
		}
		$link = Erinay_Mail_Sayfa::hata_url();
		printf(
			'<div class="notice notice-error"><p><strong>Puku:</strong> %s <a href="%s">%s</a></p></div>',
			/* translators: %d: number of emails */
			esc_html( sprintf( _n( '%d email could not be sent.', '%d emails could not be sent.', $n, 'puku-toolkit' ), $n ) ),
			esc_url( $link ),
			esc_html__( 'See the email log', 'puku-toolkit' )
		);
	}
}
