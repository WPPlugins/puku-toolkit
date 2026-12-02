<?php
/**
 * Yönlendirmeler ve 404 kaydı: panel ekranı.
 * Sekmeler: Kırık bağlantılar (ilk açılan), Yönlendirmeler, Şüpheli, Ayarlar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Yonlendirme_Sayfa {

	const SAYFA = 'erinay-yonlendirme';
	const ADET  = 25;

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		foreach ( array( 'kaydet', 'durum', 'sil', 'sil404', 'bosalt', 'ayar', 'disa', 'ice' ) as $e ) {
			add_action( 'admin_post_erinay_yon_' . $e, array( __CLASS__, 'eylem_' . $e ) );
		}
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Redirects and 404', 'puku-toolkit' ), __( 'Redirects', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'erinay-yonlendirme', $url . 'yonlendirme.css', array(), (string) filemtime( __DIR__ . '/assets/yonlendirme.css' ) );
		wp_enqueue_script( 'erinay-yonlendirme', $url . 'yonlendirme.js', array(), (string) filemtime( __DIR__ . '/assets/yonlendirme.js' ), true );
		wp_localize_script(
			'erinay-yonlendirme',
			'erinayYonMetin',
			array(
				'gerekmez' => __( 'Not needed: the address is marked as "deleted"', 'puku-toolkit' ),
				'yeni'     => __( '/new-page or https://...', 'puku-toolkit' ),
			)
		);
	}

	public static function kutucuk( $k ) {
		$o   = Erinay_Yonlendirme::ozet();
		$k[] = array(
			'etiket' => __( 'Broken links (7 days)', 'puku-toolkit' ),
			'deger'  => (string) $o['kirik_7'],
			'ikon'   => 'dashicons-randomize',
			'ton'    => $o['kirik_7'] ? 'uyari' : 'iyi',
			/* translators: %d: number of redirects */
			'alt'    => sprintf( _n( '%d active redirect', '%d active redirects', $o['yon'], 'puku-toolkit' ), $o['yon'] ),
			'link'   => self::url(),
		);
		return $k;
	}

	private static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	private static function geri( $arg ) {
		wp_safe_redirect( self::url( $arg ) );
		exit;
	}

	/** Yetki denetimi. Güvenlik kodu (nonce) her eylemde yetki()'den hemen sonra check_admin_referer ile denetlenir. */
	private static function yetki() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
	}

	private static function form_ac( $eylem, $sinif = '', $onay = '', $dosya = false ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $sinif ) . '"' . ( $onay ? ' data-onay="' . esc_attr( $onay ) . '"' : '' ) . ( $dosya ? ' enctype="multipart/form-data"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="erinay_yon_' . esc_attr( $eylem ) . '">';
		wp_nonce_field( 'erinay_yon_' . $eylem );
	}

	/** Hata mesajını kısa süre saklar (yönlendirmeden sonra göstermek için). */
	private static function hata_sakla( $mesaj, $girdi ) {
		set_transient( 'erinay_yon_hata_' . get_current_user_id(), array( 'mesaj' => $mesaj, 'girdi' => $girdi ), 120 );
	}

	/* ---------- Eylemler ---------- */

	public static function eylem_kaydet() {
		self::yetki();
		check_admin_referer( 'erinay_yon_kaydet' );
		// Kaynak ve hedef yol ya da kalıp olabilir (yüzde kodu, "*", "$1"); bu yüzden etiketler ve satır sonları atılır, ayrıntılı doğrulama ekle()/guncelle() içindedir.
		$metin = static function ( $s ) {
			return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $s ) );
		};
		$id    = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$donus = isset( $_POST['donus'] ) && 'kirik' === sanitize_key( wp_unslash( $_POST['donus'] ) ) ? 'kirik' : 'yonlendirmeler';
		$girdi = array(
			'kaynak' => isset( $_POST['kaynak'] ) && is_string( $_POST['kaynak'] ) ? $metin( wp_strip_all_tags( wp_unslash( $_POST['kaynak'] ) ) ) : '',
			'hedef'  => isset( $_POST['hedef'] ) && is_string( $_POST['hedef'] ) ? $metin( wp_strip_all_tags( wp_unslash( $_POST['hedef'] ) ) ) : '',
			'kod'    => isset( $_POST['kod'] ) ? absint( $_POST['kod'] ) : 301,
			'tur'    => isset( $_POST['tur'] ) ? sanitize_key( wp_unslash( $_POST['tur'] ) ) : 'tam',
			'sorgu'  => ! empty( $_POST['sorgu'] ),
			'kim'    => 'kirik' === $donus ? '404' : 'elle',
		);
		$r = $id ? Erinay_Yonlendirme::guncelle( $id, $girdi ) : Erinay_Yonlendirme::ekle( $girdi );
		if ( is_wp_error( $r ) ) {
			self::hata_sakla( $r->get_error_message(), $girdi + array( 'id' => $id ) );
			self::geri( array( 'sekme' => $donus, 'durum' => 'hata' ) + ( $id ? array( 'duzenle' => $id ) : array() ) );
		}
		self::geri( array( 'sekme' => $donus, 'durum' => $id ? 'guncellendi' : 'eklendi' ) );
	}

	public static function eylem_durum() {
		self::yetki();
		check_admin_referer( 'erinay_yon_durum' );
		Erinay_Yonlendirme::aktiflik( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0, ! empty( $_POST['aktif'] ) );
		self::geri( array( 'sekme' => 'yonlendirmeler', 'durum' => 'kaydedildi' ) );
	}

	public static function eylem_sil() {
		self::yetki();
		check_admin_referer( 'erinay_yon_sil' );
		Erinay_Yonlendirme::sil( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		self::geri( array( 'sekme' => 'yonlendirmeler', 'durum' => 'silindi' ) );
	}

	public static function eylem_sil404() {
		self::yetki();
		check_admin_referer( 'erinay_yon_sil404' );
		$sekme = ! empty( $_POST['supheli'] ) ? 'supheli' : 'kirik';
		Erinay_Yonlendirme::sil_404( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		self::geri( array( 'sekme' => $sekme, 'durum' => 'yoksayildi' ) );
	}

	public static function eylem_bosalt() {
		self::yetki();
		check_admin_referer( 'erinay_yon_bosalt' );
		$supheli = ! empty( $_POST['supheli'] ) ? 1 : 0;
		Erinay_Yonlendirme::bosalt_404( $supheli );
		self::geri( array( 'sekme' => $supheli ? 'supheli' : 'kirik', 'durum' => 'bosaltildi' ) );
	}

	public static function eylem_ayar() {
		self::yetki();
		check_admin_referer( 'erinay_yon_ayar' );
		$p = Erinay_Yardim::girdi( 'post' );
		$a = array(
			'oto'   => empty( $p['oto'] ) ? 0 : 1,
			'kayit' => empty( $p['kayit'] ) ? 0 : 1,
			'ip'    => isset( $p['ip'] ) && in_array( $p['ip'], array( 'kisa', 'tam', 'yok' ), true ) ? $p['ip'] : 'kisa',
			'gun'   => isset( $p['gun'] ) && in_array( (int) $p['gun'], array( 0, 7, 30, 90, 365 ), true ) ? (int) $p['gun'] : 30,
		);
		update_option( Erinay_Yonlendirme::SECENEK, $a, false );
		self::geri( array( 'sekme' => 'ayarlar', 'durum' => 'kaydedildi' ) );
	}

	public static function eylem_disa() {
		self::yetki();
		check_admin_referer( 'erinay_yon_disa' );
		Erinay_Yonlendirme::csv_disa();
	}

	public static function eylem_ice() {
		self::yetki();
		check_admin_referer( 'erinay_yon_ice' );
		// Yüklenen dosyanın geçici yolu okunduğu anda temizlenir ve is_uploaded_file() ile PHP'nin yüklediği dosya olduğu doğrulanır.
		$gecici = isset( $_FILES['csv']['tmp_name'] ) && is_string( $_FILES['csv']['tmp_name'] ) ? sanitize_text_field( $_FILES['csv']['tmp_name'] ) : '';
		if ( '' === $gecici || ! is_uploaded_file( $gecici ) ) {
			self::hata_sakla( __( 'No file was chosen or it could not be uploaded.', 'puku-toolkit' ), array() );
			self::geri( array( 'sekme' => 'yonlendirmeler', 'durum' => 'hata' ) );
		}
		if ( isset( $_FILES['csv']['size'] ) && absint( $_FILES['csv']['size'] ) > 5 * MB_IN_BYTES ) {
			self::hata_sakla( __( 'The file is larger than 5 MB.', 'puku-toolkit' ), array() );
			self::geri( array( 'sekme' => 'yonlendirmeler', 'durum' => 'hata' ) );
		}
		$s = Erinay_Yonlendirme::csv_ice( $gecici );
		set_transient( 'erinay_yon_ice_' . get_current_user_id(), $s, 120 );
		self::geri( array( 'sekme' => 'yonlendirmeler', 'durum' => 'ice' ) );
	}

	/* ---------- Yardımcılar ---------- */

	private static function zaman( $utc ) {
		if ( ! $utc ) {
			return array( '—', '' );
		}
		$ts   = strtotime( $utc . ' UTC' );
		$fark = time() - $ts;
		if ( $fark < 60 ) {
			$g = __( 'just now', 'puku-toolkit' );
		} elseif ( $fark < HOUR_IN_SECONDS ) {
			/* translators: %d: minutes */
			$g = sprintf( __( '%d min ago', 'puku-toolkit' ), floor( $fark / 60 ) );
		} elseif ( $fark < DAY_IN_SECONDS ) {
			/* translators: %d: hours */
			$g = sprintf( _n( '%d hour ago', '%d hours ago', (int) floor( $fark / HOUR_IN_SECONDS ), 'puku-toolkit' ), floor( $fark / HOUR_IN_SECONDS ) );
		} elseif ( $fark < 7 * DAY_IN_SECONDS ) {
			/* translators: %d: days */
			$g = sprintf( _n( '%d day ago', '%d days ago', (int) floor( $fark / DAY_IN_SECONDS ), 'puku-toolkit' ), floor( $fark / DAY_IN_SECONDS ) );
		} else {
			$g = wp_date( 'j M', $ts );
		}
		return array( $g, wp_date( 'j F Y, H:i', $ts ) );
	}

	private static function nereden( $ref ) {
		if ( '' === $ref ) {
			return array( __( 'Direct', 'puku-toolkit' ), '' );
		}
		$h  = wp_parse_url( $ref, PHP_URL_HOST );
		$ev = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $h && 0 === strcasecmp( $h, (string) $ev ) ) {
			return array( __( 'A page on this site', 'puku-toolkit' ), $ref );
		}
		return array( $h ? preg_replace( '/^www\./', '', $h ) : $ref, $ref );
	}

	/** Bulunamayan adres için benzer bir yazı/sayfa önerir (son parçaya göre). */
	private static function oneri( $yol ) {
		$parca = trim( (string) wp_parse_url( $yol, PHP_URL_PATH ), '/' );
		$parca = basename( $parca );
		$parca = preg_replace( '/\.(html?|php|aspx?)$/i', '', $parca );
		if ( strlen( $parca ) < 3 ) {
			return '';
		}
		global $wpdb;
		$turler = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		if ( ! $turler ) {
			return '';
		}
		$ad  = sanitize_title( $parca );
		// Önce adı bu parçayla başlayan, sonra parçanın başında adı geçen (ör. /blog/merhaba-dunya-2019 → merhaba-dunya) yayındaki içerik.
		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM %i WHERE post_status = 'publish' AND post_type IN (" . implode( ',', array_fill( 0, count( $turler ), '%s' ) ) . ") AND ( post_name LIKE %s OR ( CHAR_LENGTH(post_name) >= 4 AND %s LIKE CONCAT(post_name, %s) ) ) ORDER BY post_name LIKE %s DESC, CHAR_LENGTH(post_name) DESC, post_type = 'page' DESC LIMIT 1",
				array_merge( array( $wpdb->posts ), $turler, array( $wpdb->esc_like( $ad ) . '%', $ad, '%', $wpdb->esc_like( $ad ) . '%' ) )
			)
		);
		if ( ! $id ) {
			return '';
		}
		$link = get_permalink( $id );
		return Erinay_Yonlendirme::yol( $link ) === $yol ? '' : Erinay_Yonlendirme::goreli( $link );
	}

	/** Hedef kutusu için sitedeki yayındaki sayfa ve yazıların listesi. */
	private static function adres_listesi() {
		$turler = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		$q      = get_posts( array( 'post_type' => $turler, 'post_status' => 'publish', 'numberposts' => 400, 'orderby' => 'type title', 'order' => 'ASC', 'no_found_rows' => true ) );
		echo '<datalist id="yn-adresler">';
		foreach ( $q as $p ) {
			echo '<option value="' . esc_attr( Erinay_Yonlendirme::goreli( get_permalink( $p ) ) ) . '">' . esc_html( get_the_title( $p ) ) . '</option>';
		}
		echo '</datalist>';
	}

	private static function kod_secici( $kod, $ad = 'kod' ) {
		$k = array(
			301 => __( '301 · Permanent (recommended)', 'puku-toolkit' ),
			302 => __( '302 · Temporary', 'puku-toolkit' ),
			307 => __( '307 · Temporary (keeps the method)', 'puku-toolkit' ),
			410 => __( '410 · Deleted, no redirect', 'puku-toolkit' ),
		);
		echo '<select name="' . esc_attr( $ad ) . '" class="yn-kod">';
		foreach ( $k as $v => $e ) {
			echo '<option value="' . (int) $v . '"' . selected( (int) $kod, $v, false ) . '>' . esc_html( $e ) . '</option>';
		}
		echo '</select>';
	}

	/* ---------- Sayfa ---------- */

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		Erinay_Yonlendirme::gerekirse_temizle();
		$sekme = Erinay_Yardim::sorgu( 'sekme' );
		$durum = Erinay_Yardim::sorgu( 'durum' );
		if ( ! in_array( $sekme, array( 'kirik', 'yonlendirmeler', 'supheli', 'ayarlar' ), true ) ) {
			$sekme = 'kirik';
		}
		$o = Erinay_Yonlendirme::ozet();

		$mesajlar = array(
			'eklendi'     => array( 'basari', __( 'Redirect added. The old address now goes to the new one.', 'puku-toolkit' ) ),
			'guncellendi' => array( 'basari', __( 'Redirect updated.', 'puku-toolkit' ) ),
			'kaydedildi'  => array( 'basari', __( 'Saved.', 'puku-toolkit' ) ),
			'silindi'     => array( 'basari', __( 'Redirect deleted.', 'puku-toolkit' ) ),
			'yoksayildi'  => array( 'basari', __( 'The record was removed from the list. It appears again if the same address is requested again.', 'puku-toolkit' ) ),
			'bosaltildi'  => array( 'basari', __( 'The list was emptied.', 'puku-toolkit' ) ),
		);
		$hata = get_transient( 'erinay_yon_hata_' . get_current_user_id() );
		if ( 'hata' === $durum && $hata ) {
			delete_transient( 'erinay_yon_hata_' . get_current_user_id() );
		}
		$sekmeler = array(
			'kirik'          => array( __( 'Broken links', 'puku-toolkit' ), $o['kirik'] ),
			'yonlendirmeler' => array( __( 'Redirects', 'puku-toolkit' ), $o['yon_toplam'] ),
			'supheli'        => array( __( 'Suspicious', 'puku-toolkit' ), null ),
			'ayarlar'        => array( __( 'Settings', 'puku-toolkit' ), null ),
		);
		?>
		<div class="wrap erinay-yn">
			<div class="yn-ust">
				<h1><span class="dashicons dashicons-randomize"></span> <?php esc_html_e( 'Redirects', 'puku-toolkit' ); ?></h1>
				<nav class="yn-sekmeler">
					<?php foreach ( $sekmeler as $s => $b ) : ?>
						<a href="<?php echo esc_url( self::url( 'kirik' === $s ? array() : array( 'sekme' => $s ) ) ); ?>" class="<?php echo $s === $sekme ? 'aktif' : ''; ?>"><?php echo esc_html( $b[0] ); ?><?php echo null !== $b[1] ? ' <i>' . (int) $b[1] . '</i>' : ''; ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<hr class="wp-header-end">

			<?php if ( isset( $mesajlar[ $durum ] ) ) : ?>
				<div class="yn-bildirim yn-bildirim-<?php echo esc_attr( $mesajlar[ $durum ][0] ); ?>"><?php echo esc_html( $mesajlar[ $durum ][1] ); ?></div>
			<?php elseif ( 'hata' === $durum && $hata ) : ?>
				<div class="yn-bildirim yn-bildirim-hata"><?php echo esc_html( $hata['mesaj'] ); ?></div>
			<?php elseif ( 'ice' === $durum && ( $ic = get_transient( 'erinay_yon_ice_' . get_current_user_id() ) ) ) : ?>
				<div class="yn-bildirim yn-bildirim-basari"><?php
				$p = array( sprintf( /* translators: %d: number of rows */ _n( '%d added', '%d added', (int) $ic['eklendi'], 'puku-toolkit' ), (int) $ic['eklendi'] ) );
				if ( $ic['atlandi'] ) {
					$p[] = sprintf( /* translators: %d: number of rows */ _n( '%d already existed', '%d already existed', (int) $ic['atlandi'], 'puku-toolkit' ), (int) $ic['atlandi'] );
				}
				if ( $ic['hatali'] ) {
					$p[] = sprintf( /* translators: %d: number of rows */ _n( '%d row could not be read', '%d rows could not be read', (int) $ic['hatali'], 'puku-toolkit' ), (int) $ic['hatali'] );
				}
				/* translators: %s: import summary */
				echo esc_html( sprintf( __( 'CSV imported: %s.', 'puku-toolkit' ), implode( ', ', $p ) ) );
				?></div>
			<?php endif; ?>

			<?php if ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'is_module_active' ) && \RankMath\Helper::is_module_active( 'redirections' ) ) : ?>
				<div class="yn-bildirim yn-bildirim-uyari"><?php esc_html_e( 'Rank Math\'s redirect module is also on. Keeping redirects in two places causes confusion; we recommend importing the Rank Math ones here via CSV and turning its module off.', 'puku-toolkit' ); ?></div>
			<?php endif; ?>

			<?php
			if ( 'kirik' === $sekme ) {
				self::kirik( $o, 0 );
			} elseif ( 'supheli' === $sekme ) {
				self::kirik( $o, 1 );
			} elseif ( 'yonlendirmeler' === $sekme ) {
				self::yonlendirmeler( $hata ? $hata['girdi'] : null );
			} else {
				self::ayarlar();
			}
			?>
		</div>
		<?php
	}

	private static function kutular( $o ) {
		?>
		<div class="yn-kutular">
			<a class="yn-kutu<?php echo $o['kirik'] ? ' yn-kutu-uyari' : ''; ?>" href="<?php echo esc_url( self::url() ); ?>">
				<span><?php esc_html_e( 'Broken links', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['kirik']; ?></b><small><?php /* translators: %d: number of links */ echo esc_html( sprintf( __( '%d requested in the last 7 days', 'puku-toolkit' ), (int) $o['kirik_7'] ) ); ?></small>
			</a>
			<a class="yn-kutu" href="<?php echo esc_url( self::url( array( 'sekme' => 'yonlendirmeler' ) ) ); ?>">
				<span><?php esc_html_e( 'Active redirects', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['yon']; ?></b><small><?php /* translators: %s: number of uses */ echo esc_html( sprintf( _n( 'used %s time', 'used %s times', (int) $o['kullanim'], 'puku-toolkit' ), number_format_i18n( $o['kullanim'] ) ) ); ?></small>
			</a>
			<a class="yn-kutu" href="<?php echo esc_url( self::url( array( 'sekme' => 'supheli' ) ) ); ?>">
				<span><?php esc_html_e( 'Suspicious requests', 'puku-toolkit' ); ?></span><b><?php echo esc_html( number_format_i18n( $o['supheli'] ) ); ?></b><small><?php esc_html_e( 'bot scans, for information only', 'puku-toolkit' ); ?></small>
			</a>
		</div>
		<?php
	}

	/** Kırık bağlantılar (supheli = 0) veya şüpheli istekler (supheli = 1). */
	private static function kirik( $o, $supheli ) {
		$sira = 'son' === Erinay_Yardim::sorgu( 'sira' ) ? 'son' : 'sayi';
		$no   = max( 1, Erinay_Yardim::sorgu( 'sf', 'int' ) );
		$l     = Erinay_Yonlendirme::liste_404( $supheli, $sira, $no, self::ADET );
		$sayfa = max( 1, (int) ceil( $l['toplam'] / self::ADET ) );
		$a     = Erinay_Yonlendirme::ayar();
		$sekme = $supheli ? 'supheli' : 'kirik';

		if ( ! $supheli ) {
			self::kutular( $o );
		}
		if ( ! $a['kayit'] ) {
			echo '<div class="yn-bildirim yn-bildirim-uyari">' . esc_html__( 'The 404 log is off; new not-found addresses are not added to the list.', 'puku-toolkit' ) . ' <a href="' . esc_url( self::url( array( 'sekme' => 'ayarlar' ) ) ) . '">' . esc_html__( 'Turn it on in Settings', 'puku-toolkit' ) . '</a></div>';
		}
		if ( $supheli ) {
			echo '<p class="yn-aciklama">' . wp_kses( __( 'Automated scans looking for files that are not on the site (such as <code>.env</code>, <code>wp-config</code> backups or <code>phpmyadmin</code>). There is no need to redirect them; WordPress already answers "not found". They are listed here only so you can see how often your site is scanned.', 'puku-toolkit' ), array( 'code' => array() ) ) . '</p>';
		}
		?>
		<div class="yn-arac">
			<h2 class="yn-baslik"><?php echo esc_html( $supheli ? __( 'Suspicious requests', 'puku-toolkit' ) : __( 'Needs fixing', 'puku-toolkit' ) ); ?></h2>
			<div class="yn-filtre">
				<a href="<?php echo esc_url( self::url( array( 'sekme' => $sekme ) ) ); ?>" class="<?php echo 'sayi' === $sira ? 'aktif' : ''; ?>"><?php esc_html_e( 'Most requested', 'puku-toolkit' ); ?></a>
				<a href="<?php echo esc_url( self::url( array( 'sekme' => $sekme, 'sira' => 'son' ) ) ); ?>" class="<?php echo 'son' === $sira ? 'aktif' : ''; ?>"><?php esc_html_e( 'Newest', 'puku-toolkit' ); ?></a>
			</div>
		</div>

		<div class="yn-liste">
			<?php if ( ! $l['satirlar'] ) : ?>
				<div class="yn-bos">
					<span class="dashicons dashicons-yes-alt"></span>
					<p><?php echo esc_html( $supheli ? __( 'No suspicious requests logged.', 'puku-toolkit' ) : __( 'No broken links. They will appear here when visitors open a page that cannot be found.', 'puku-toolkit' ) ); ?></p>
				</div>
			<?php endif; ?>
			<?php if ( ! $supheli && $l['satirlar'] ) : ?>
				<?php self::adres_listesi(); ?>
			<?php endif; ?>
			<?php foreach ( $l['satirlar'] as $r ) : ?>
				<?php
				list( $goreli, $tam ) = self::zaman( $r['son'] );
				list( $kaynak, $ref ) = self::nereden( $r['nereden'] );
				?>
				<?php if ( $supheli ) : ?>
					<div class="yn-satir yn-satir-supheli">
						<span class="yn-adres" title="<?php echo esc_attr( $r['adres'] ); ?>"><?php echo esc_html( $r['adres'] ); ?></span>
						<span class="yn-ek" title="<?php echo esc_attr( $r['tarayici'] ); ?>"><?php echo esc_html( $r['ip'] ? $r['ip'] : '—' ); ?></span>
						<span class="yn-sayi" title="<?php esc_attr_e( 'Times requested', 'puku-toolkit' ); ?>"><?php echo esc_html( number_format_i18n( $r['sayi'] ) ); ?></span>
						<time title="<?php echo esc_attr( $tam ); ?>"><?php echo esc_html( $goreli ); ?></time>
						<?php self::form_ac( 'sil404', 'yn-mini' ); ?>
							<input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="supheli" value="1">
							<button type="submit" class="yn-ikon" aria-label="<?php esc_attr_e( 'Remove from the list', 'puku-toolkit' ); ?>" title="<?php esc_attr_e( 'Remove from the list', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
						</form>
					</div>
				<?php else : ?>
					<?php $oneri = self::oneri( $r['adres'] ); ?>
					<details class="yn-kirik">
						<summary class="yn-satir">
							<span class="yn-adres" title="<?php echo esc_attr( $r['adres'] ); ?>"><?php echo esc_html( $r['adres'] ); ?></span>
							<span class="yn-ek"<?php echo $ref ? ' title="' . esc_attr( $ref ) . '"' : ''; ?>><?php echo esc_html( $kaynak ); ?></span>
							<span class="yn-sayi" title="<?php esc_attr_e( 'Times requested', 'puku-toolkit' ); ?>"><?php echo esc_html( number_format_i18n( $r['sayi'] ) ); ?></span>
							<time title="<?php echo esc_attr( $tam ); ?>"><?php echo esc_html( $goreli ); ?></time>
							<span class="yn-dugme"><?php esc_html_e( 'Redirect', 'puku-toolkit' ); ?></span>
						</summary>
						<div class="yn-ac">
							<?php self::form_ac( 'kaydet', 'yn-hizli' ); ?>
								<input type="hidden" name="donus" value="kirik">
								<input type="hidden" name="kaynak" value="<?php echo esc_attr( $r['adres'] ); ?>">
								<input type="hidden" name="tur" value="tam">
								<input type="hidden" name="sorgu" value="1">
								<label class="yn-alan"><span><?php esc_html_e( 'New address', 'puku-toolkit' ); ?></span>
									<input type="text" name="hedef" value="<?php echo esc_attr( $oneri ); ?>" list="yn-adresler" placeholder="<?php esc_attr_e( '/new-page or https://...', 'puku-toolkit' ); ?>" required>
									<?php if ( $oneri ) : ?><small><?php esc_html_e( 'A page with a similar address was found and suggested; you can change it.', 'puku-toolkit' ); ?></small><?php endif; ?>
								</label>
								<label class="yn-alan yn-alan-kod"><span><?php esc_html_e( 'Type', 'puku-toolkit' ); ?></span><?php self::kod_secici( 301 ); ?></label>
								<button type="submit" class="button button-primary yn-kaydet"><?php esc_html_e( 'Save', 'puku-toolkit' ); ?></button>
							</form>
							<div class="yn-ac-alt">
								<?php if ( $ref ) : ?>
									<span><?php esc_html_e( 'Referring page:', 'puku-toolkit' ); ?> <a href="<?php echo esc_url( $ref ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( mb_strimwidth( $ref, 0, 80, '…' ) ); ?></a></span>
								<?php endif; ?>
								<?php echo $r['ip'] ? '<span>IP: ' . esc_html( $r['ip'] ) . '</span>' : ''; ?>
								<span><?php /* translators: %s: date */ echo esc_html( sprintf( __( 'First: %s', 'puku-toolkit' ), self::zaman( $r['ilk'] )[1] ) ); ?></span>
								<?php self::form_ac( 'sil404', 'yn-mini' ); ?>
									<input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
									<button type="submit" class="button-link"><?php esc_html_e( 'Ignore', 'puku-toolkit' ); ?></button>
								</form>
							</div>
						</div>
					</details>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<div class="yn-alt">
			<div class="yn-sayfalar">
				<?php if ( $sayfa > 1 ) : ?>
					<?php $temel = array( 'sekme' => $sekme ) + ( 'son' === $sira ? array( 'sira' => 'son' ) : array() ); ?>
					<a class="button<?php echo $no <= 1 ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => max( 1, $no - 1 ) ) ) ); ?>">‹ <?php esc_html_e( 'Previous', 'puku-toolkit' ); ?></a>
					<span><?php echo (int) $no; ?> / <?php echo (int) $sayfa; ?></span>
					<a class="button<?php echo $no >= $sayfa ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => min( $sayfa, $no + 1 ) ) ) ); ?>"><?php esc_html_e( 'Next', 'puku-toolkit' ); ?> ›</a>
				<?php endif; ?>
			</div>
			<?php if ( $l['toplam'] ) : ?>
				<?php self::form_ac( 'bosalt', '', $supheli ? __( 'The suspicious request list will be emptied. Are you sure?', 'puku-toolkit' ) : __( 'The broken link list will be emptied. Redirects are not deleted. Are you sure?', 'puku-toolkit' ) ); ?>
					<?php if ( $supheli ) : ?><input type="hidden" name="supheli" value="1"><?php endif; ?>
					<button type="submit" class="button-link yn-sil-link"><?php esc_html_e( 'Empty the list', 'puku-toolkit' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function yonlendirmeler( $hata_girdi ) {
		$ara     = Erinay_Yardim::sorgu( 'ara', 'metin' );
		$no      = max( 1, Erinay_Yardim::sorgu( 'sf', 'int' ) );
		$duzenle = Erinay_Yardim::sorgu( 'duzenle', 'int' );
		$f = array( 'id' => 0, 'kaynak' => '', 'hedef' => '', 'kod' => 301, 'tur' => 'tam', 'sorgu' => 1 );
		if ( $duzenle && ( $r = Erinay_Yonlendirme::getir( $duzenle ) ) ) {
			$f = array_merge( $f, $r );
		}
		if ( $hata_girdi ) {
			$f = array_merge( $f, array_intersect_key( $hata_girdi, $f ) );
		}
		$l     = Erinay_Yonlendirme::liste( $ara, $no, self::ADET );
		$sayfa = max( 1, (int) ceil( $l['toplam'] / self::ADET ) );
		$turad = array( 'tam' => __( 'Exact address', 'puku-toolkit' ), 'basla' => __( 'Starts with', 'puku-toolkit' ), 'regex' => __( 'Pattern', 'puku-toolkit' ) );
		$kimad = array( 'oto' => __( 'Automatic', 'puku-toolkit' ), '404' => __( 'From 404', 'puku-toolkit' ), 'csv' => 'CSV' );
		self::adres_listesi();
		?>
		<div class="yn-kart" id="yn-form">
			<h2><?php echo esc_html( $f['id'] ? __( 'Edit redirect', 'puku-toolkit' ) : __( 'New redirect', 'puku-toolkit' ) ); ?></h2>
			<?php self::form_ac( 'kaydet', 'yn-form' ); ?>
				<input type="hidden" name="id" value="<?php echo (int) $f['id']; ?>">
				<div class="yn-alanlar">
					<label class="yn-alan"><span><?php esc_html_e( 'Old address', 'puku-toolkit' ); ?></span>
						<input type="text" name="kaynak" value="<?php echo esc_attr( $f['kaynak'] ); ?>" placeholder="<?php esc_attr_e( '/old-page', 'puku-toolkit' ); ?>" required></label>
					<label class="yn-alan yn-hedef-alan"><span><?php esc_html_e( 'New address', 'puku-toolkit' ); ?></span>
						<input type="text" name="hedef" value="<?php echo esc_attr( $f['hedef'] ); ?>" list="yn-adresler" placeholder="<?php esc_attr_e( '/new-page or https://...', 'puku-toolkit' ); ?>"></label>
					<label class="yn-alan"><span><?php esc_html_e( 'Type', 'puku-toolkit' ); ?></span><?php self::kod_secici( $f['kod'] ); ?></label>
				</div>
				<details class="yn-gelismis"<?php echo 'tam' !== $f['tur'] || ! $f['sorgu'] ? ' open' : ''; ?>>
					<summary><?php esc_html_e( 'Advanced matching', 'puku-toolkit' ); ?></summary>
					<div class="yn-turler">
						<?php
						$aciklama = array(
							'tam'   => __( 'Only the address you enter. Upper/lower case and a trailing / do not matter.', 'puku-toolkit' ),
							'basla' => __( 'Everything that starts with this address. If you use * in the new address, the rest is added there: /old-blog/ → /blog/*', 'puku-toolkit' ),
							'regex' => __( 'Regular expression (regex). Captured parts are used in the new address as $1, $2: ^/product/(\d+)$ → /shop/?id=$1', 'puku-toolkit' ),
						);
						foreach ( $turad as $t => $ad ) :
							?>
							<label class="yn-tur"><input type="radio" name="tur" value="<?php echo esc_attr( $t ); ?>" <?php checked( $f['tur'], $t ); ?>><span><b><?php echo esc_html( $ad ); ?></b><small><?php echo esc_html( $aciklama[ $t ] ); ?></small></span></label>
						<?php endforeach; ?>
					</div>
					<label class="yn-onay"><input type="checkbox" name="sorgu" value="1" <?php checked( (int) $f['sorgu'], 1 ); ?>> <span><?php echo wp_kses( __( 'Carry the address parameters (<code>?utm_source=...</code>) over to the new address', 'puku-toolkit' ), array( 'code' => array() ) ); ?></span></label>
				</details>
				<div class="yn-form-alt">
					<button type="submit" class="button button-primary yn-kaydet"><?php echo esc_html( $f['id'] ? __( 'Update', 'puku-toolkit' ) : __( 'Add', 'puku-toolkit' ) ); ?></button>
					<?php if ( $f['id'] ) : ?><a href="<?php echo esc_url( self::url( array( 'sekme' => 'yonlendirmeler' ) ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'puku-toolkit' ); ?></a><?php endif; ?>
				</div>
			</form>
		</div>

		<div class="yn-arac">
			<h2 class="yn-baslik"><?php esc_html_e( 'All redirects', 'puku-toolkit' ); ?></h2>
			<form method="get" class="yn-ara">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SAYFA ); ?>">
				<input type="hidden" name="sekme" value="yonlendirmeler">
				<span class="dashicons dashicons-search"></span>
				<input type="search" name="ara" value="<?php echo esc_attr( $ara ); ?>" placeholder="<?php esc_attr_e( 'Search address', 'puku-toolkit' ); ?>">
			</form>
		</div>

		<div class="yn-liste">
			<?php if ( ! $l['satirlar'] ) : ?>
				<div class="yn-bos"><span class="dashicons dashicons-randomize"></span><p><?php echo esc_html( $ara ? __( 'No redirects match this search.', 'puku-toolkit' ) : __( 'No redirects yet. You can add one above or create one with a single click from the broken links list.', 'puku-toolkit' ) ); ?></p></div>
			<?php endif; ?>
			<?php foreach ( $l['satirlar'] as $r ) : ?>
				<?php list( $goreli, $tam ) = self::zaman( $r['son'] ); ?>
				<div class="yn-satir yn-satir-yon<?php echo $r['aktif'] ? '' : ' yn-pasif'; ?>">
					<span class="yn-adres" title="<?php echo esc_attr( $r['kaynak'] ); ?>">
						<?php echo esc_html( $r['kaynak'] ); ?>
						<?php if ( 'tam' !== $r['tur'] ) : ?><em class="yn-rozet"><?php echo esc_html( $turad[ $r['tur'] ] ); ?></em><?php endif; ?>
						<?php if ( isset( $kimad[ $r['kim'] ] ) ) : ?><em class="yn-rozet yn-rozet-soluk"><?php echo esc_html( $kimad[ $r['kim'] ] ); ?></em><?php endif; ?>
					</span>
					<span class="yn-hedef" title="<?php echo esc_attr( $r['hedef'] ); ?>"><span class="yn-ok" aria-hidden="true">→</span> <?php echo 410 === (int) $r['kod'] ? '<i>' . esc_html__( 'deleted (410)', 'puku-toolkit' ) . '</i>' : esc_html( $r['hedef'] ); ?></span>
					<span class="yn-kodu"><?php echo (int) $r['kod']; ?></span>
					<span class="yn-sayi" title="<?php /* translators: %s: date */ echo esc_attr( sprintf( __( 'Last used: %s', 'puku-toolkit' ), $tam ? $tam : __( 'never', 'puku-toolkit' ) ) ); ?>"><?php echo esc_html( number_format_i18n( $r['sayi'] ) ); ?></span>
					<span class="yn-eylem">
						<a class="yn-ikon" href="<?php echo esc_url( self::url( array( 'sekme' => 'yonlendirmeler', 'duzenle' => $r['id'] ) ) . '#yn-form' ); ?>" aria-label="<?php esc_attr_e( 'Edit', 'puku-toolkit' ); ?>" title="<?php esc_attr_e( 'Edit', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-edit"></span></a>
						<?php self::form_ac( 'durum', 'yn-mini' ); ?>
							<input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="aktif" value="<?php echo $r['aktif'] ? 0 : 1; ?>">
							<button type="submit" class="yn-ikon" aria-label="<?php echo esc_attr( $r['aktif'] ? __( 'Pause', 'puku-toolkit' ) : __( 'Activate', 'puku-toolkit' ) ); ?>" title="<?php echo esc_attr( $r['aktif'] ? __( 'Pause', 'puku-toolkit' ) : __( 'Activate', 'puku-toolkit' ) ); ?>"><span class="dashicons dashicons-<?php echo $r['aktif'] ? 'controls-pause' : 'controls-play'; ?>"></span></button>
						</form>
						<?php self::form_ac( 'sil', 'yn-mini', __( 'This redirect will be deleted; the old address will return "not found" again. Are you sure?', 'puku-toolkit' ) ); ?>
							<input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
							<button type="submit" class="yn-ikon yn-ikon-sil" aria-label="<?php esc_attr_e( 'Delete', 'puku-toolkit' ); ?>" title="<?php esc_attr_e( 'Delete', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-trash"></span></button>
						</form>
					</span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="yn-alt">
			<div class="yn-sayfalar">
				<?php if ( $sayfa > 1 ) : ?>
					<?php $temel = array_filter( array( 'sekme' => 'yonlendirmeler', 'ara' => $ara ) ); ?>
					<a class="button<?php echo $no <= 1 ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => max( 1, $no - 1 ) ) ) ); ?>">‹ <?php esc_html_e( 'Previous', 'puku-toolkit' ); ?></a>
					<span><?php echo (int) $no; ?> / <?php echo (int) $sayfa; ?></span>
					<a class="button<?php echo $no >= $sayfa ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => min( $sayfa, $no + 1 ) ) ) ); ?>"><?php esc_html_e( 'Next', 'puku-toolkit' ); ?> ›</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="yn-kart yn-csv">
			<h2><?php esc_html_e( 'Bulk actions with CSV', 'puku-toolkit' ); ?></h2>
			<p class="yn-aciklama"><?php
			/* translators: %s: CSV column names */
			printf( esc_html__( 'Columns: %s. CSV files exported by the Redirection plugin are also read. If the same old address already exists, that row is skipped.', 'puku-toolkit' ), '<code>kaynak, hedef, kod, tur</code>' );
			?></p>
			<div class="yn-csv-dugmeler">
				<?php self::form_ac( 'ice', 'yn-ice', '', true ); ?>
					<input type="file" name="csv" accept=".csv,text/csv" required>
					<button type="submit" class="button"><?php esc_html_e( 'Import', 'puku-toolkit' ); ?></button>
				</form>
				<?php if ( $l['toplam'] || $ara ) : ?>
					<?php self::form_ac( 'disa', 'yn-mini' ); ?>
						<button type="submit" class="button"><span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export', 'puku-toolkit' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	private static function ayarlar() {
		$a = Erinay_Yonlendirme::ayar();
		?>
		<?php self::form_ac( 'ayar' ); ?>
			<div class="yn-kart">
				<h2><?php esc_html_e( 'Automatic redirect', 'puku-toolkit' ); ?></h2>
				<label class="yn-onay"><input type="checkbox" name="oto" value="1" <?php checked( $a['oto'], 1 ); ?>>
					<span><?php esc_html_e( 'When the address of a published post or page changes, redirect the old address to the new one', 'puku-toolkit' ); ?><small><?php esc_html_e( 'Child pages move with it. Old Google results and links on other sites do not break.', 'puku-toolkit' ); ?></small></span></label>
			</div>
			<div class="yn-kart">
				<h2><?php esc_html_e( '404 log', 'puku-toolkit' ); ?></h2>
				<label class="yn-onay"><input type="checkbox" name="kayit" value="1" <?php checked( $a['kayit'], 1 ); ?>>
					<span><?php esc_html_e( 'Log addresses that were not found', 'puku-toolkit' ); ?><small><?php esc_html_e( 'The same address is kept on a single row with a count. Bot scans go to the "Suspicious" tab.', 'puku-toolkit' ); ?></small></span></label>
				<div class="yn-satir-ayar">
					<span class="yn-etiket"><?php esc_html_e( 'IP address', 'puku-toolkit' ); ?></span>
					<div class="yn-segment">
						<?php foreach ( array( 'kisa' => __( 'Shortened', 'puku-toolkit' ), 'tam' => __( 'Full', 'puku-toolkit' ), 'yok' => __( 'Do not save', 'puku-toolkit' ) ) as $k => $e ) : ?>
							<label><input type="radio" name="ip" value="<?php echo esc_attr( $k ); ?>" <?php checked( $a['ip'], $k ); ?>><span><?php echo esc_html( $e ); ?></span></label>
						<?php endforeach; ?>
					</div>
					<small class="yn-kucuk"><?php esc_html_e( 'Under privacy laws an IP address counts as personal data. The shortened form (85.105.12.xxx) is enough to notice scans and does not identify the person.', 'puku-toolkit' ); ?></small>
				</div>
				<div class="yn-satir-ayar">
					<label class="yn-etiket" for="yn-gun"><?php esc_html_e( 'Keep for', 'puku-toolkit' ); ?></label>
					<select name="gun" id="yn-gun">
						<?php foreach ( array( 7 => __( '7 days', 'puku-toolkit' ), 30 => __( '30 days', 'puku-toolkit' ), 90 => __( '90 days', 'puku-toolkit' ), 365 => __( '1 year', 'puku-toolkit' ), 0 => __( 'Forever', 'puku-toolkit' ) ) as $g => $e ) : ?>
							<option value="<?php echo (int) $g; ?>" <?php selected( (int) $a['gun'], $g ); ?>><?php echo esc_html( $e ); ?></option>
						<?php endforeach; ?>
					</select>
					<small class="yn-kucuk"><?php /* translators: %s: maximum number of rows */ echo esc_html( sprintf( __( 'Records last requested before this period are deleted. The table keeps at most %s rows.', 'puku-toolkit' ), number_format_i18n( Erinay_Yonlendirme::UST_SINIR ) ) ); ?></small>
				</div>
			</div>
			<p><button type="submit" class="button button-primary yn-kaydet"><?php esc_html_e( 'Save', 'puku-toolkit' ); ?></button></p>
		</form>
		<?php
	}
}
