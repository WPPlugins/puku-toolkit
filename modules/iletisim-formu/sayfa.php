<?php
/**
 * İletişim formu: gelen mesajlar, form listesi, önizlemeli form düzenleyici ve pano kutucuğu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Form_Sayfa {

	const SAYFA = 'erinay-form';
	const ADET  = 30;

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		foreach ( array( 'kaydet', 'yeni', 'sil', 'kopyala', 'genel', 'toplu', 'mesaj_sil', 'csv' ) as $e ) {
			add_action( 'admin_post_erinay_form_' . $e, array( __CLASS__, 'eylem_' . $e ) );
		}
	}

	public static function menu() {
		// Listeden açılan mesaj (nonce'lu bağlantı), menüdeki sayı hesaplanmadan okundu sayılsın.
		$mesaj = self::acilan_mesaj();
		if ( $mesaj ) {
			global $wpdb;
			$wpdb->update( Erinay_Form::tablo(), array( 'okundu' => 1 ), array( 'id' => $mesaj ) );
		}
		$n     = Erinay_Form::okunmamis();
		$rozet = $n ? ' <span class="awaiting-mod count-' . (int) $n . '"><span class="pending-count">' . (int) $n . '</span></span>' : '';
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Contact form', 'puku-toolkit' ), __( 'Forms', 'puku-toolkit' ) . $rozet, Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	/** Mesajı açan ve okundu sayan bağlantı (nonce'lu). */
	public static function mesaj_url( $id ) {
		return add_query_arg( '_pkn', wp_create_nonce( 'erinay_form_mesaj_' . (int) $id ), self::url( array( 'mesaj' => (int) $id ) ) );
	}

	/**
	 * Okundu sayılacak mesajın numarası: yalnız yetkili kullanıcı ve geçerli nonce'lu bağlantıyla açıldıysa.
	 * Nonce'suz açılan mesaj (ör. bildirim mailindeki bağlantı) gösterilir ama okundu sayılmaz; sayfada düğmesi çıkar.
	 */
	private static function acilan_mesaj() {
		if ( ! isset( $_GET['page'], $_GET['mesaj'], $_GET['_pkn'] ) || self::SAYFA !== sanitize_key( wp_unslash( $_GET['page'] ) ) || ! current_user_can( Erinay_Pano::YETKI ) ) {
			return 0;
		}
		$id = absint( $_GET['mesaj'] );
		return $id && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_pkn'] ) ), 'erinay_form_mesaj_' . $id ) ? $id : 0;
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		if ( 'duzenle' === Erinay_Yardim::sorgu( 'sekme' ) ) {
			Erinay_Yardim::ayar_dosyalari( add_query_arg( 'erinay_form_onz', '1', home_url( '/' ) ), Erinay_Form::NONCE );
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'erinay-form-panel', $url . 'panel.css', array(), (string) filemtime( __DIR__ . '/assets/panel.css' ) );
		wp_enqueue_script( 'erinay-form-panel', $url . 'panel.js', array(), (string) filemtime( __DIR__ . '/assets/panel.js' ), true );
		wp_localize_script(
			'erinay-form-panel',
			'erinayFormPanel',
			array(
				'kopyalandi' => __( 'Copied', 'puku-toolkit' ),
				'kopyalayin' => __( 'Copy:', 'puku-toolkit' ),
				'enAz'       => __( 'The form must have at least one field.', 'puku-toolkit' ),
			)
		);
	}

	public static function kutucuk( $k ) {
		$n   = Erinay_Form::okunmamis();
		$k[] = array(
			'etiket' => __( 'Contact form', 'puku-toolkit' ),
			/* translators: %d: number of messages */
			'deger'  => $n ? sprintf( _n( '%d unread message', '%d unread messages', $n, 'puku-toolkit' ), $n ) : __( 'No unread messages', 'puku-toolkit' ),
			'ikon'   => 'dashicons-email-alt',
			'ton'    => $n ? 'uyari' : 'iyi',
			/* translators: %d: number of messages */
			'alt'    => sprintf( _n( '%d message in the last 30 days', '%d messages in the last 30 days', Erinay_Form::son_gun( 30 ), 'puku-toolkit' ), Erinay_Form::son_gun( 30 ) ),
			'link'   => self::url(),
		);
		return $k;
	}

	public static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	/** Yetki denetimi. Güvenlik kodu (nonce) her eylemde yetki()'den hemen sonra check_admin_referer ile denetlenir. */
	private static function yetki() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
	}

	private static function kaydet_secenek( $a ) {
		update_option( Erinay_Form::SECENEK, $a, false );
	}

	/* ---------- Eylemler ---------- */

	public static function eylem_kaydet() {
		self::yetki();
		check_admin_referer( 'erinay_form_kaydet' );
		$p  = Erinay_Yardim::girdi( 'post' );
		$id = isset( $p['form_id'] ) ? absint( $p['form_id'] ) : 0;
		$a  = Erinay_Form::kayitli();
		if ( ! isset( $a['formlar'][ $id ] ) ) {
			wp_die( esc_html__( 'Form not found.', 'puku-toolkit' ) );
		}
		$a['formlar'][ $id ] = Erinay_Form::temizle_form( $p, Erinay_Form::form( $id ) );
		self::kaydet_secenek( $a );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( self::url( array( 'sekme' => 'duzenle', 'form' => $id, 'durum' => 'kaydedildi' ) ) );
		exit;
	}

	public static function eylem_yeni() {
		self::yetki();
		check_admin_referer( 'erinay_form_yeni' );
		$a  = Erinay_Form::kayitli();
		$id = max( 1, (int) $a['sonraki'], $a['formlar'] ? max( array_keys( $a['formlar'] ) ) + 1 : 1 );
		$a['formlar'][ $id ] = Erinay_Form::varsayilan_form( sprintf( /* translators: %d: form number */ __( 'New form %d', 'puku-toolkit' ), $id ) );
		$a['sonraki']        = $id + 1;
		self::kaydet_secenek( $a );
		wp_safe_redirect( self::url( array( 'sekme' => 'duzenle', 'form' => $id, 'durum' => 'olusturuldu' ) ) );
		exit;
	}

	public static function eylem_kopyala() {
		self::yetki();
		check_admin_referer( 'erinay_form_kopyala' );
		$kaynak = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$f      = Erinay_Form::form( $kaynak );
		if ( ! $f ) {
			wp_die( esc_html__( 'Form not found.', 'puku-toolkit' ) );
		}
		$a  = Erinay_Form::kayitli();
		$id = max( (int) $a['sonraki'], max( array_keys( $a['formlar'] ) ) + 1 );
		$f['ad'] = mb_substr( sprintf( /* translators: %s: form name */ __( '%s (copy)', 'puku-toolkit' ), $f['ad'] ), 0, 80 );
		$a['formlar'][ $id ] = $f;
		$a['sonraki']        = $id + 1;
		self::kaydet_secenek( $a );
		wp_safe_redirect( self::url( array( 'sekme' => 'duzenle', 'form' => $id, 'durum' => 'kopyalandi' ) ) );
		exit;
	}

	/** Formu siler; gelen mesajları silmez. */
	public static function eylem_sil() {
		self::yetki();
		check_admin_referer( 'erinay_form_sil' );
		$id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$a  = Erinay_Form::kayitli();
		unset( $a['formlar'][ $id ] );
		self::kaydet_secenek( $a );
		Erinay_Yardim::onbellek_temizle();
		wp_safe_redirect( self::url( array( 'sekme' => 'formlar', 'durum' => 'silindi' ) ) );
		exit;
	}

	public static function eylem_genel() {
		self::yetki();
		check_admin_referer( 'erinay_form_genel' );
		$a   = Erinay_Form::kayitli();
		$gun = isset( $_POST['gun'] ) ? (int) $_POST['gun'] : 180;
		$a['gun'] = in_array( $gun, array( 30, 90, 180, 365, 730, 0 ), true ) ? $gun : 180;
		self::kaydet_secenek( $a );
		wp_safe_redirect( self::url( array( 'sekme' => 'formlar', 'durum' => 'genel' ) ) );
		exit;
	}

	/** Mesaj listesinde seçilenleri okundu yapar ya da siler. */
	public static function eylem_toplu() {
		self::yetki();
		check_admin_referer( 'erinay_form_toplu' );
		$idler = isset( $_POST['m'] ) ? array_filter( array_map( 'absint', (array) $_POST['m'] ) ) : array();
		$is    = isset( $_POST['islem'] ) ? sanitize_key( wp_unslash( $_POST['islem'] ) ) : '';
		$form  = isset( $_POST['f'] ) ? absint( $_POST['f'] ) : 0;
		$durum = 'secilmedi';
		if ( $idler ) {
			global $wpdb;
			$idler = array_values( array_map( 'intval', $idler ) );
			if ( 'sil' === $is ) {
				$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $idler ), '%d' ) ) . ')', array_merge( array( Erinay_Form::tablo() ), $idler ) ) );
				$durum = 'mesaj_silindi';
			} elseif ( 'okundu' === $is || 'okunmadi' === $is ) {
				$wpdb->query( $wpdb->prepare( 'UPDATE %i SET okundu = %d WHERE id IN (' . implode( ',', array_fill( 0, count( $idler ), '%d' ) ) . ')', array_merge( array( Erinay_Form::tablo(), 'okundu' === $is ? 1 : 0 ), $idler ) ) );
				$durum = 'isaretlendi';
			}
		}
		$geri = isset( $_POST['geri_mesaj'] ) ? absint( $_POST['geri_mesaj'] ) : 0;
		if ( $geri ) {
			wp_safe_redirect( self::url( array( 'mesaj' => $geri ) ) );
			exit;
		}
		wp_safe_redirect( self::url( array_filter( array( 'f' => $form, 'durum' => $durum ) ) ) );
		exit;
	}

	public static function eylem_mesaj_sil() {
		self::yetki();
		check_admin_referer( 'erinay_form_mesaj_sil' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		global $wpdb;
		$wpdb->delete( Erinay_Form::tablo(), array( 'id' => $id ) );
		wp_safe_redirect( self::url( array( 'durum' => 'mesaj_silindi' ) ) );
		exit;
	}

	/** Mesajları Excel'in açabileceği CSV olarak indirir. */
	public static function eylem_csv() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
		check_admin_referer( 'erinay_form_csv' );
		$form = Erinay_Yardim::sorgu( 'f', 'int' );
		global $wpdb;
		$s    = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE ( %d = 0 OR form_id = %d ) ORDER BY id DESC LIMIT 20000', Erinay_Form::tablo(), $form, $form ), ARRAY_A );

		$etiketler = array();
		$satirlar  = array();
		foreach ( $s as $r ) {
			$v   = json_decode( (string) $r['veri'], true );
			$sat = array();
			foreach ( isset( $v['alanlar'] ) ? (array) $v['alanlar'] : array() as $x ) {
				$e = (string) $x['e'];
				if ( ! in_array( $e, $etiketler, true ) ) {
					$etiketler[] = $e;
				}
				$sat[ $e ] = (string) $x['v'];
			}
			$satirlar[] = array( $r, isset( $v['form'] ) ? (string) $v['form'] : '', $sat );
		}
		$temiz = function ( $s ) {
			$s = (string) $s;
			return preg_match( '/^[=+\-@\t\r]/', $s ) ? "'" . $s : $s; // Excel formül enjeksiyonuna karşı.
		};
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( __( 'form-messages', 'puku-toolkit' ) ) . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		// Doğrudan tarayıcıya yazılır (sunucuda dosya oluşmaz).
		$out = new SplFileObject( 'php://output', 'w' );
		$out->fwrite( "\xEF\xBB\xBF" );
		$out->fputcsv( array_merge( array( __( 'Time', 'puku-toolkit' ), __( 'Form', 'puku-toolkit' ) ), $etiketler, array( __( 'Page', 'puku-toolkit' ), 'IP', __( 'Privacy consent', 'puku-toolkit' ), __( 'Mail', 'puku-toolkit' ) ) ), ';', '"', '' );
		foreach ( $satirlar as $x ) {
			list( $r, $ad, $sat ) = $x;
			$sira = array( wp_date( 'Y-m-d H:i', strtotime( $r['zaman'] . ' UTC' ) ), $ad );
			foreach ( $etiketler as $e ) {
				$sira[] = isset( $sat[ $e ] ) ? $sat[ $e ] : '';
			}
			$sira = array_merge( $sira, array( $r['adres'], $r['ip'], $r['kvkk'] ? __( 'Yes', 'puku-toolkit' ) : __( 'No', 'puku-toolkit' ), $r['mail'] ) );
			$out->fputcsv( array_map( $temiz, $sira ), ';', '"', '' );
		}
		$out = null;
		exit;
	}

	/* ---------- Sayfa ---------- */

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$sekme = Erinay_Yardim::sorgu( 'sekme' );
		$sekme = '' !== $sekme ? $sekme : 'mesajlar';
		$mesaj = Erinay_Yardim::sorgu( 'mesaj', 'int' );
		$durum = Erinay_Yardim::sorgu( 'durum' );
		if ( $mesaj ) {
			$sekme = 'mesaj';
		}
		$bildirim = array(
			'kaydedildi'    => __( 'Form saved. The cache was cleared; the change shows on the site right away.', 'puku-toolkit' ),
			'olusturuldu'   => __( 'A new form was created. Edit the fields and save, then add the shortcode to your page.', 'puku-toolkit' ),
			'kopyalandi'    => __( 'Form copied.', 'puku-toolkit' ),
			'silindi'       => __( 'Form deleted. Messages from this form are still in Inbox.', 'puku-toolkit' ),
			'genel'         => __( 'Retention period saved.', 'puku-toolkit' ),
			'mesaj_silindi' => __( 'Message deleted.', 'puku-toolkit' ),
			'isaretlendi'   => __( 'The selected messages were marked.', 'puku-toolkit' ),
			'secilmedi'     => __( 'No messages were selected.', 'puku-toolkit' ),
		);
		$n = Erinay_Form::okunmamis();
		?>
		<div class="wrap erinay-ge erinay-eri-ayar erinay-pkf">
			<h1><?php esc_html_e( 'Contact form', 'puku-toolkit' ); ?></h1>
			<nav class="nav-tab-wrapper" style="margin-bottom:16px">
				<a href="<?php echo esc_url( self::url() ); ?>" class="nav-tab<?php echo in_array( $sekme, array( 'mesajlar', 'mesaj' ), true ) ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Inbox', 'puku-toolkit' ); ?><?php echo $n ? ' <span class="pkf-p-rozet">' . (int) $n . '</span>' : ''; ?></a>
				<a href="<?php echo esc_url( self::url( array( 'sekme' => 'formlar' ) ) ); ?>" class="nav-tab<?php echo in_array( $sekme, array( 'formlar', 'duzenle' ), true ) ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Forms', 'puku-toolkit' ); ?></a>
			</nav>
			<?php if ( isset( $bildirim[ $durum ] ) ) : ?>
				<div class="notice notice-<?php echo 'secilmedi' === $durum ? 'warning' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $bildirim[ $durum ] ); ?></p></div>
			<?php endif; ?>
			<?php
			if ( 'mesaj' === $sekme ) {
				self::mesaj( $mesaj );
			} elseif ( 'formlar' === $sekme ) {
				self::formlar();
			} elseif ( 'duzenle' === $sekme ) {
				self::duzenle();
			} else {
				self::mesajlar();
			}
			?>
		</div>
		<?php
	}

	private static function form_adi( $id, $yedek = '' ) {
		$f = Erinay_Form::form( $id );
		return $f ? $f['ad'] : ( $yedek ? sprintf( /* translators: %s: form name */ __( '%s (deleted)', 'puku-toolkit' ), $yedek ) : __( 'Deleted form', 'puku-toolkit' ) );
	}

	private static function zaman( $z ) {
		$t = strtotime( $z . ' UTC' );
		/* translators: %s: time difference */
		return time() - $t < DAY_IN_SECONDS ? sprintf( __( '%s ago', 'puku-toolkit' ), human_time_diff( $t ) ) : wp_date( 'j M Y H:i', $t );
	}

	private static function mesajlar() {
		$a     = Erinay_Form::kayitli();
		$form  = Erinay_Yardim::sorgu( 'f', 'int' );
		$no    = max( 1, Erinay_Yardim::sorgu( 'sf', 'int' ) );
		$l     = Erinay_Form::liste( $no, self::ADET, $form );
		$sayfa = max( 1, (int) ceil( $l['toplam'] / self::ADET ) );
		$csv   = wp_nonce_url( add_query_arg( array_filter( array( 'action' => 'erinay_form_csv', 'f' => $form ) ), admin_url( 'admin-post.php' ) ), 'erinay_form_csv' );
		?>
		<div class="pkf-p-arac">
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SAYFA ); ?>">
				<label class="screen-reader-text" for="pkf-f"><?php esc_html_e( 'Form', 'puku-toolkit' ); ?></label>
				<select name="f" id="pkf-f" onchange="this.form.submit()">
					<option value="0"><?php esc_html_e( 'All forms', 'puku-toolkit' ); ?></option>
					<?php foreach ( $a['formlar'] as $id => $f ) : ?>
						<option value="<?php echo (int) $id; ?>" <?php selected( $form, (int) $id ); ?>><?php echo esc_html( $f['ad'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<noscript><button class="button"><?php esc_html_e( 'Show', 'puku-toolkit' ); ?></button></noscript>
			</form>
			<?php if ( $l['toplam'] ) : ?>
				<a class="button" href="<?php echo esc_url( $csv ); ?>"><span class="dashicons dashicons-download" style="margin:3px 4px 0 -2px;font-size:16px"></span><?php esc_html_e( 'Download for Excel (CSV)', 'puku-toolkit' ); ?></a>
			<?php endif; ?>
		</div>
		<?php if ( ! $l['satirlar'] ) : ?>
			<div class="pkf-p-bos">
				<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
				<p><strong><?php esc_html_e( 'No messages yet.', 'puku-toolkit' ); ?></strong></p>
				<p class="description"><?php
				/* translators: %s: link to the Forms tab */
				printf( esc_html__( 'To add the form to a page, copy the shortcode from the %s tab. Every message goes to your email and is also kept here.', 'puku-toolkit' ), '<a href="' . esc_url( self::url( array( 'sekme' => 'formlar' ) ) ) . '">' . esc_html__( 'Forms', 'puku-toolkit' ) . '</a>' );
				?></p>
			</div>
			<?php
			return;
		endif;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="pkf-toplu">
			<input type="hidden" name="action" value="erinay_form_toplu">
			<input type="hidden" name="f" value="<?php echo (int) $form; ?>">
			<?php wp_nonce_field( 'erinay_form_toplu' ); ?>
			<table class="widefat pkf-p-mesajlar">
				<thead><tr>
					<td class="check-column"><input type="checkbox" class="pkf-p-hepsi" aria-label="<?php esc_attr_e( 'Select all', 'puku-toolkit' ); ?>"></td>
					<th><?php esc_html_e( 'From', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Message', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Form', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Time', 'puku-toolkit' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $l['satirlar'] as $r ) : ?>
					<?php $link = self::mesaj_url( (int) $r['id'] ); ?>
					<tr class="<?php echo $r['okundu'] ? '' : 'pkf-p-yeni'; ?>">
						<th class="check-column"><input type="checkbox" name="m[]" value="<?php echo (int) $r['id']; ?>" aria-label="<?php esc_attr_e( 'Select', 'puku-toolkit' ); ?>"></th>
						<td><a href="<?php echo esc_url( $link ); ?>" class="pkf-p-kim"><?php echo esc_html( '' !== $r['ad'] ? $r['ad'] : ( '' !== $r['eposta'] ? $r['eposta'] : __( '(no name)', 'puku-toolkit' ) ) ); ?></a>
							<?php if ( '' !== $r['eposta'] && '' !== $r['ad'] ) : ?><br><small><?php echo esc_html( $r['eposta'] ); ?></small><?php endif; ?></td>
						<td><a href="<?php echo esc_url( $link ); ?>" class="pkf-p-ozet"><?php echo esc_html( '' !== $r['ozet'] ? wp_trim_words( $r['ozet'], 18, '…' ) : '—' ); ?></a>
							<?php if ( 'gitmedi' === $r['mail'] ) : ?><br><span class="pkf-p-uyari" title="<?php esc_attr_e( 'The message was saved but the notification email could not be sent. Check the Mail (SMTP) settings.', 'puku-toolkit' ); ?>"><?php esc_html_e( 'Email not sent', 'puku-toolkit' ); ?></span><?php endif; ?></td>
						<td><?php echo esc_html( self::form_adi( (int) $r['form_id'] ) ); ?></td>
						<td><?php echo esc_html( self::zaman( $r['zaman'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<div class="pkf-p-alt">
				<select name="islem" aria-label="<?php esc_attr_e( 'Apply to selected', 'puku-toolkit' ); ?>">
					<option value="okundu"><?php esc_html_e( 'Mark as read', 'puku-toolkit' ); ?></option>
					<option value="okunmadi"><?php esc_html_e( 'Mark as unread', 'puku-toolkit' ); ?></option>
					<option value="sil"><?php esc_html_e( 'Delete', 'puku-toolkit' ); ?></option>
				</select>
				<button class="button" data-onay-sil="<?php esc_attr_e( 'The selected messages will be permanently deleted. This cannot be undone. Continue?', 'puku-toolkit' ); ?>"><?php esc_html_e( 'Apply', 'puku-toolkit' ); ?></button>
				<?php if ( $sayfa > 1 ) : ?>
					<span class="pkf-p-sayfa">
						<a class="button<?php echo $no <= 1 ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( array_filter( array( 'f' => $form, 'sf' => max( 1, $no - 1 ) ) ) ) ); ?>">‹ <?php esc_html_e( 'Newer', 'puku-toolkit' ); ?></a>
						<span><?php echo (int) $no; ?> / <?php echo (int) $sayfa; ?></span>
						<a class="button<?php echo $no >= $sayfa ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( array_filter( array( 'f' => $form, 'sf' => min( $sayfa, $no + 1 ) ) ) ) ); ?>"><?php esc_html_e( 'Older', 'puku-toolkit' ); ?> ›</a>
					</span>
				<?php endif; ?>
			</div>
		</form>
		<p class="description" style="margin-top:14px"><?php
		/* translators: %d: number of days */
		echo esc_html( $a['gun'] ? sprintf( _n( 'Messages are deleted automatically after %d day.', 'Messages are deleted automatically after %d days.', (int) $a['gun'], 'puku-toolkit' ), (int) $a['gun'] ) : __( 'Messages are kept forever.', 'puku-toolkit' ) );
		?> <?php esc_html_e( 'You can change the period in the Forms tab.', 'puku-toolkit' ); ?></p>
		<?php
	}

	private static function mesaj( $id ) {
		$r = Erinay_Form::kayit( $id );
		if ( ! $r ) {
			echo '<p>' . esc_html__( 'Message not found; it may have been deleted.', 'puku-toolkit' ) . ' <a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Back to Inbox', 'puku-toolkit' ) . '</a></p>';
			return;
		}
		// Okundu işareti menu() içinde, yalnız nonce'lu bağlantıyla konur. Konmadıysa elle işaretleme düğmesi gösterilir.
		$okundu = $r['okundu'] || self::acilan_mesaj() === (int) $id;
		$ad    = '' !== $r['ad'] ? $r['ad'] : ( '' !== $r['eposta'] ? $r['eposta'] : __( '(no name)', 'puku-toolkit' ) );
		$cevap = '' !== $r['eposta'] ? 'mailto:' . rawurlencode( $r['eposta'] ) . '?subject=' . rawurlencode( 'Re: ' . self::form_adi( (int) $r['form_id'], $r['veri']['form'] ) ) : '';
		?>
		<p><a href="<?php echo esc_url( self::url() ); ?>">‹ <?php esc_html_e( 'Inbox', 'puku-toolkit' ); ?></a></p>
		<div class="pkf-p-mesaj">
			<div class="pkf-p-mesaj-bas">
				<div>
					<h2><?php echo esc_html( $ad ); ?></h2>
					<p class="description"><?php echo esc_html( wp_date( 'j F Y, H:i', strtotime( $r['zaman'] . ' UTC' ) ) ); ?> · <?php echo esc_html( self::form_adi( (int) $r['form_id'], $r['veri']['form'] ) ); ?></p>
				</div>
				<div class="pkf-p-dugmeler">
					<?php if ( ! $okundu ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="erinay_form_toplu"><input type="hidden" name="islem" value="okundu">
							<input type="hidden" name="m[]" value="<?php echo (int) $id; ?>"><input type="hidden" name="geri_mesaj" value="<?php echo (int) $id; ?>">
							<?php wp_nonce_field( 'erinay_form_toplu' ); ?>
							<button class="button"><?php esc_html_e( 'Mark as read', 'puku-toolkit' ); ?></button>
						</form>
					<?php endif; ?>
					<?php if ( $cevap ) : ?><a class="button button-primary" href="<?php echo esc_attr( $cevap ); ?>"><span class="dashicons dashicons-undo" style="margin:3px 4px 0 -2px;font-size:16px"></span><?php esc_html_e( 'Reply', 'puku-toolkit' ); ?></a><?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'This message will be permanently deleted. This cannot be undone. Continue?', 'puku-toolkit' ) ) ); ?>);">
						<input type="hidden" name="action" value="erinay_form_mesaj_sil"><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
						<?php wp_nonce_field( 'erinay_form_mesaj_sil' ); ?>
						<button class="button button-link-delete"><?php esc_html_e( 'Delete', 'puku-toolkit' ); ?></button>
					</form>
				</div>
			</div>
			<table class="pkf-p-veri">
				<?php foreach ( (array) $r['veri']['alanlar'] as $x ) : ?>
					<tr><th><?php echo esc_html( $x['e'] ); ?></th>
						<td><?php
						if ( 'eposta' === $x['t'] && is_email( $x['v'] ) ) {
							echo '<a href="mailto:' . esc_attr( $x['v'] ) . '">' . esc_html( $x['v'] ) . '</a>';
						} elseif ( 'telefon' === $x['t'] && '' !== $x['v'] ) {
							echo '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $x['v'] ) ) . '">' . esc_html( $x['v'] ) . '</a>';
						} else {
							echo nl2br( esc_html( '' !== $x['v'] ? $x['v'] : '—' ) );
						}
						?></td></tr>
				<?php endforeach; ?>
			</table>
			<dl class="pkf-p-bilgi">
				<div><dt><?php esc_html_e( 'Sent from page', 'puku-toolkit' ); ?></dt><dd><?php echo $r['adres'] ? '<a href="' . esc_url( home_url( $r['adres'] ) ) . '" target="_blank" rel="noopener">' . esc_html( $r['adres'] ) . '</a>' : '—'; ?></dd></div>
				<div><dt><?php esc_html_e( 'IP (shortened)', 'puku-toolkit' ); ?></dt><dd><?php echo esc_html( $r['ip'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Notification email', 'puku-toolkit' ); ?></dt><dd><?php echo 'gitti' === $r['mail'] ? esc_html__( 'Sent', 'puku-toolkit' ) : ( 'gitmedi' === $r['mail'] ? '<span class="pkf-p-uyari">' . esc_html__( 'Failed', 'puku-toolkit' ) . '</span>' : '—' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Privacy consent', 'puku-toolkit' ); ?></dt><dd><?php echo $r['kvkk'] ? esc_html__( 'Given', 'puku-toolkit' ) . ( ! empty( $r['veri']['kvkk'] ) ? ': <em>' . esc_html( preg_replace( '/[\[\]]/', '', $r['veri']['kvkk'] ) ) . '</em>' : '' ) : esc_html__( 'The form had no consent box', 'puku-toolkit' ); ?></dd></div>
			</dl>
		</div>
		<?php
	}

	private static function formlar() {
		$a      = Erinay_Form::kayitli();
		$sayi   = Erinay_Form::sayilar();
		$bot    = class_exists( 'Erinay_Bot' ) && Erinay_Bot::aktif();
		?>
		<div class="pkf-p-arac">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="erinay_form_yeni"><?php wp_nonce_field( 'erinay_form_yeni' ); ?>
				<button class="button button-primary"><span class="dashicons dashicons-plus-alt2" style="margin:3px 4px 0 -4px;font-size:16px"></span><?php esc_html_e( 'New form', 'puku-toolkit' ); ?></button>
			</form>
		</div>
		<?php if ( $a['formlar'] ) : ?>
			<table class="widefat striped pkf-p-formlar">
				<thead><tr><th><?php esc_html_e( 'Form', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Shortcode', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Design', 'puku-toolkit' ); ?></th><th><?php esc_html_e( 'Messages', 'puku-toolkit' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $a['formlar'] as $id => $f ) : ?>
					<?php
					$f   = Erinay_Form::form( $id );
					$kod = '[' . Erinay_Form::KOD . ' id="' . (int) $id . '"]';
					$s   = isset( $sayi[ $id ] ) ? $sayi[ $id ] : array( 'toplam' => 0, 'yeni' => 0 );
					?>
					<tr>
						<td><a href="<?php echo esc_url( self::url( array( 'sekme' => 'duzenle', 'form' => $id ) ) ); ?>"><strong><?php echo esc_html( $f['ad'] ); ?></strong></a><br><small><?php /* translators: %d: number of fields */ echo esc_html( sprintf( _n( '%d field', '%d fields', count( $f['alanlar'] ), 'puku-toolkit' ), count( $f['alanlar'] ) ) . ' · ' . $f['alicilar'] ); ?></small></td>
						<td><span class="pkf-p-kod"><code><?php echo esc_html( $kod ); ?></code><button type="button" class="button button-small" data-kopyala="<?php echo esc_attr( $kod ); ?>"><?php esc_html_e( 'Copy', 'puku-toolkit' ); ?></button></span></td>
						<td><?php echo esc_html( Erinay_Form::sablonlar()[ $f['sablon'] ]['ad'] ); ?></td>
						<td><a href="<?php echo esc_url( self::url( array( 'f' => $id ) ) ); ?>"><?php echo (int) $s['toplam']; ?></a><?php echo $s['yeni'] ? ' <span class="pkf-p-rozet">' . esc_html( sprintf( /* translators: %d: number of new messages */ __( '%d new', 'puku-toolkit' ), (int) $s['yeni'] ) ) . '</span>' : ''; ?></td>
						<td class="pkf-p-islemler">
							<a class="button button-small" href="<?php echo esc_url( self::url( array( 'sekme' => 'duzenle', 'form' => $id ) ) ); ?>"><?php esc_html_e( 'Edit', 'puku-toolkit' ); ?></a>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="erinay_form_kopyala"><input type="hidden" name="form_id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'erinay_form_kopyala' ); ?><button class="button button-small"><?php esc_html_e( 'Duplicate', 'puku-toolkit' ); ?></button></form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( sprintf( /* translators: %s: form name */ __( 'The form "%s" will be deleted. Its shortcode on pages will no longer show anything. Received messages are not deleted. Continue?', 'puku-toolkit' ), $f['ad'] ) ); ?>');"><input type="hidden" name="action" value="erinay_form_sil"><input type="hidden" name="form_id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'erinay_form_sil' ); ?><button class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'puku-toolkit' ); ?></button></form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description" style="margin-top:10px"><?php esc_html_e( 'Add the shortcode to your page: the "Shortcode" block in the block editor, the "Shortcode" widget in Elementor.', 'puku-toolkit' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'No forms yet. Create one with the button above.', 'puku-toolkit' ); ?></p>
		<?php endif; ?>

		<div class="pkf-p-kartlar">
			<div class="card">
				<h2><?php esc_html_e( 'Message retention', 'puku-toolkit' ); ?></h2>
				<p><?php esc_html_e( 'Received messages are kept in the dashboard for this long, then deleted automatically. Privacy laws require personal data to be kept only as long as needed.', 'puku-toolkit' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="erinay_form_genel"><?php wp_nonce_field( 'erinay_form_genel' ); ?>
					<select name="gun">
						<?php foreach ( array( 30 => __( '30 days', 'puku-toolkit' ), 90 => __( '3 months', 'puku-toolkit' ), 180 => __( '6 months (180 days)', 'puku-toolkit' ), 365 => __( '1 year', 'puku-toolkit' ), 730 => __( '2 years', 'puku-toolkit' ), 0 => __( 'Forever', 'puku-toolkit' ) ) as $g => $e ) : ?>
							<option value="<?php echo (int) $g; ?>" <?php selected( (int) $a['gun'], $g ); ?>><?php echo esc_html( $e ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="button"><?php esc_html_e( 'Save', 'puku-toolkit' ); ?></button>
				</form>
			</div>
			<div class="card">
				<h2><?php esc_html_e( 'Spam protection', 'puku-toolkit' ); ?></h2>
				<p><?php /* translators: %d: messages per hour */ echo esc_html( sprintf( __( 'Every form automatically has an invisible trap field, a too-fast submission check and a limit of %d messages per hour from the same address.', 'puku-toolkit' ), (int) Erinay_Form::SINIR ) ); ?></p>
				<p><?php echo $bot ? '<span class="pkf-p-iyi">' . esc_html__( 'Bot Protection is on.', 'puku-toolkit' ) . '</span> ' . esc_html__( 'If "Bot protection box" is ticked in the form settings, a verification box appears too.', 'puku-toolkit' ) : sprintf( /* translators: %s: Bot Protection module link */ esc_html__( 'For stronger protection, turn on the %s module and enter its keys; forms then show a verification box.', 'puku-toolkit' ), '<a href="' . esc_url( admin_url( 'admin.php?page=' . Erinay_Pano::SAYFA ) ) . '">' . esc_html__( 'Bot Protection', 'puku-toolkit' ) . '</a>' ); ?></p>
			</div>
		</div>
		<?php
	}

	/** Bir alan satırı (düzenleyicide). $i "__i__" ise şablon satırıdır. */
	private static function alan_satiri( $i, $a ) {
		$ad = function ( $k ) use ( $i ) {
			return 'alan[' . $i . '][' . $k . ']';
		};
		?>
		<div class="pkf-p-alan" data-tip="<?php echo esc_attr( $a['tip'] ); ?>">
			<div class="pkf-p-alan-ust">
				<span class="pkf-p-tut dashicons dashicons-menu" aria-hidden="true"></span>
				<label class="screen-reader-text"><?php esc_html_e( 'Field type', 'puku-toolkit' ); ?></label>
				<select name="<?php echo esc_attr( $ad( 'tip' ) ); ?>" class="pkf-p-tip">
					<?php foreach ( Erinay_Form::tipler() as $k => $t ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $a['tip'], $k ); ?>><?php echo esc_html( $t['ad'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" name="<?php echo esc_attr( $ad( 'etiket' ) ); ?>" value="<?php echo esc_attr( $a['etiket'] ); ?>" class="pkf-p-etiket" placeholder="<?php esc_attr_e( 'Label', 'puku-toolkit' ); ?>" aria-label="<?php esc_attr_e( 'Label', 'puku-toolkit' ); ?>" maxlength="160">
				<span class="pkf-p-ust-sag">
					<label class="pkf-p-zorunlu"><input type="checkbox" name="<?php echo esc_attr( $ad( 'zorunlu' ) ); ?>" value="1" <?php checked( $a['zorunlu'], 1 ); ?>> <?php esc_html_e( 'Required', 'puku-toolkit' ); ?></label>
					<button type="button" class="button-link pkf-p-ac" aria-expanded="false" title="<?php esc_attr_e( 'Details', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span><span class="screen-reader-text"><?php esc_html_e( 'Details', 'puku-toolkit' ); ?></span></button>
					<button type="button" class="button-link pkf-p-yukari" title="<?php esc_attr_e( 'Move up', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-arrow-up-alt"></span><span class="screen-reader-text"><?php esc_html_e( 'Move up', 'puku-toolkit' ); ?></span></button>
					<button type="button" class="button-link pkf-p-asagi" title="<?php esc_attr_e( 'Move down', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-arrow-down-alt"></span><span class="screen-reader-text"><?php esc_html_e( 'Move down', 'puku-toolkit' ); ?></span></button>
					<button type="button" class="button-link pkf-p-sil" title="<?php esc_attr_e( 'Remove field', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-no-alt"></span><span class="screen-reader-text"><?php esc_html_e( 'Remove field', 'puku-toolkit' ); ?></span></button>
				</span>
			</div>
			<div class="pkf-p-alan-alt" hidden>
				<input type="hidden" name="<?php echo esc_attr( $ad( 'id' ) ); ?>" value="<?php echo esc_attr( $a['id'] ); ?>">
				<label class="pkf-p-yer"><?php esc_html_e( 'Faint hint inside the box', 'puku-toolkit' ); ?><input type="text" name="<?php echo esc_attr( $ad( 'yer' ) ); ?>" value="<?php echo esc_attr( $a['yer'] ); ?>" maxlength="120"></label>
				<label class="pkf-p-genis"><?php esc_html_e( 'Width', 'puku-toolkit' ); ?>
					<select name="<?php echo esc_attr( $ad( 'genis' ) ); ?>">
						<option value="tam" <?php selected( $a['genis'], 'tam' ); ?>><?php esc_html_e( 'Full row', 'puku-toolkit' ); ?></option>
						<option value="yarim" <?php selected( $a['genis'], 'yarim' ); ?>><?php esc_html_e( 'Half (two fields side by side)', 'puku-toolkit' ); ?></option>
					</select></label>
				<label class="pkf-p-cumle"><?php esc_html_e( 'In the Sentence design', 'puku-toolkit' ); ?> <small><?php esc_html_e( '(___ is where the box goes)', 'puku-toolkit' ); ?></small><input type="text" name="<?php echo esc_attr( $ad( 'cumle' ) ); ?>" value="<?php echo esc_attr( $a['cumle'] ); ?>" maxlength="200"></label>
				<label class="pkf-p-secenek"><?php esc_html_e( 'Options', 'puku-toolkit' ); ?> <small><?php esc_html_e( '(one per line)', 'puku-toolkit' ); ?></small><textarea name="<?php echo esc_attr( $ad( 'secenek' ) ); ?>" rows="4"><?php echo esc_textarea( implode( "\n", (array) $a['secenek'] ) ); ?></textarea></label>
			</div>
		</div>
		<?php
	}

	private static function duzenle() {
		$id = Erinay_Yardim::sorgu( 'form', 'int' );
		$f  = Erinay_Form::form( $id );
		if ( ! $f ) {
			echo '<p>' . esc_html__( 'Form not found.', 'puku-toolkit' ) . ' <a href="' . esc_url( self::url( array( 'sekme' => 'formlar' ) ) ) . '">' . esc_html__( 'Back to Forms', 'puku-toolkit' ) . '</a></p>';
			return;
		}
		$kod    = '[' . Erinay_Form::KOD . ' id="' . (int) $id . '"]';
		$sayfa  = get_pages( array( 'number' => 200, 'post_status' => 'publish,draft', 'sort_column' => 'post_title' ) );
		$bot    = class_exists( 'Erinay_Bot' ) && Erinay_Bot::aktif();
		$tipler = array();
		foreach ( Erinay_Form::tipler() as $k => $t ) {
			$tipler[ $k ] = array( 'etiket' => $t['etiket'], 'yer' => $t['yer'], 'cumle' => $t['cumle'] );
		}
		?>
		<p><a href="<?php echo esc_url( self::url( array( 'sekme' => 'formlar' ) ) ); ?>">‹ <?php esc_html_e( 'Forms', 'puku-toolkit' ); ?></a></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="erinay-ge-form" class="pkf-p-duzenle<?php echo 'cumle' === $f['sablon'] ? ' pkf-p-cumle-acik' : ''; ?>">
			<input type="hidden" name="action" value="erinay_form_kaydet">
			<input type="hidden" name="form_id" value="<?php echo (int) $id; ?>">
			<?php wp_nonce_field( 'erinay_form_kaydet' ); ?>
			<div class="erinay-ge-duzen">
				<div class="erinay-ge-ayarlar">

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Form', 'puku-toolkit' ); ?></h2>
						<div class="erinay-bk-iki">
							<p><label class="erinay-ge-etiket" for="pkf-ad"><?php esc_html_e( 'Form name', 'puku-toolkit' ); ?> <small style="font-weight:400"><?php esc_html_e( '(shown only in the dashboard and in emails)', 'puku-toolkit' ); ?></small></label>
								<input type="text" class="regular-text" id="pkf-ad" name="ad" value="<?php echo esc_attr( $f['ad'] ); ?>" maxlength="80" style="width:100%"></p>
							<p><span class="erinay-ge-etiket"><?php esc_html_e( 'Shortcode', 'puku-toolkit' ); ?></span>
								<span class="pkf-p-kod"><code><?php echo esc_html( $kod ); ?></code><button type="button" class="button button-small" data-kopyala="<?php echo esc_attr( $kod ); ?>"><?php esc_html_e( 'Copy', 'puku-toolkit' ); ?></button></span></p>
						</div>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Fields', 'puku-toolkit' ); ?></h2>
						<div class="pkf-p-alanlar" data-tipler="<?php echo esc_attr( wp_json_encode( $tipler ) ); ?>">
							<?php
							foreach ( $f['alanlar'] as $i => $a ) {
								self::alan_satiri( $i, $a );
							}
							?>
						</div>
						<template id="pkf-p-sablon"><?php self::alan_satiri( '__i__', Erinay_Form::yeni_alan( 'konu' ) ); ?></template>
						<p><button type="button" class="button pkf-p-ekle"><span class="dashicons dashicons-plus-alt2" style="margin:3px 4px 0 -4px;font-size:16px"></span><?php esc_html_e( 'Add field', 'puku-toolkit' ); ?></button>
							<span class="description" style="margin-left:8px"><?php /* translators: %d: maximum number of fields */ echo esc_html( sprintf( __( 'Up to %d fields. Press the arrow on a row for details.', 'puku-toolkit' ), (int) Erinay_Form::EN_COK_ALAN ) ); ?></span></p>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Design', 'puku-toolkit' ); ?></h2>
						<div class="erinay-ge-sablonlar pkf-p-sablonlar">
							<?php foreach ( Erinay_Form::sablonlar() as $slug => $s ) : ?>
								<label class="erinay-ge-sablon">
									<input type="radio" name="sablon" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $f['sablon'], $slug ); ?>>
									<span class="erinay-ge-mini pkf-mini pkf-mini-<?php echo esc_attr( $slug ); ?>" aria-hidden="true"><i></i><b></b><em></em></span>
									<span class="erinay-ge-sablon-ad"><?php echo esc_html( $s['ad'] ); ?></span>
									<span class="erinay-ge-sablon-aciklama"><?php echo esc_html( $s['aciklama'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="erinay-ge-satir">
							<span class="erinay-ge-etiket"><?php esc_html_e( 'Button and accent color', 'puku-toolkit' ); ?></span>
							<?php Erinay_Yardim::renk_secici( $f['renk'] ); ?>
						</div>
						<div class="erinay-ge-boyut">
							<label for="pkf-kose" class="erinay-ge-etiket"><?php esc_html_e( 'Corner roundness', 'puku-toolkit' ); ?></label>
							<span class="erinay-ge-boyut-ic">
								<input type="range" name="kose" id="pkf-kose" min="0" max="30" step="1" value="<?php echo (int) $f['kose']; ?>" data-cikti="pkf-kose-deger">
								<output id="pkf-kose-deger" for="pkf-kose"><?php echo (int) $f['kose']; ?> px</output>
							</span>
						</div>
						<div class="erinay-ge-satir" style="margin-top:14px">
							<span class="erinay-ge-etiket"><?php esc_html_e( 'Preview background', 'puku-toolkit' ); ?> <small style="font-weight:400"><?php esc_html_e( '(not saved; to see how the form looks in the section you will put it in)', 'puku-toolkit' ); ?></small></span>
							<label><input type="radio" name="onz_zemin" value="acik" checked> <?php esc_html_e( 'Light', 'puku-toolkit' ); ?></label>
							<label><input type="radio" name="onz_zemin" value="koyu"> <?php esc_html_e( 'Dark', 'puku-toolkit' ); ?></label>
						</div>
						<p class="description"><?php esc_html_e( 'The Sentence design takes its text color and font from the section it is in; it looks light in a dark section and dark in a light one.', 'puku-toolkit' ); ?></p>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Sending', 'puku-toolkit' ); ?></h2>
						<p><label class="erinay-ge-etiket" for="pkf-alici"><?php esc_html_e( 'Which address should messages go to?', 'puku-toolkit' ); ?></label>
							<input type="text" class="large-text" id="pkf-alici" name="alicilar" value="<?php echo esc_attr( $f['alicilar'] ); ?>">
							<span class="description"><?php esc_html_e( 'Separate several addresses with commas. When you reply to a message email, the answer goes straight to the person who filled in the form.', 'puku-toolkit' ); ?></span></p>
						<div class="erinay-bk-iki">
							<p><label class="erinay-ge-etiket" for="pkf-konu"><?php esc_html_e( 'Email subject', 'puku-toolkit' ); ?></label><input type="text" id="pkf-konu" name="konu" value="<?php echo esc_attr( $f['konu'] ); ?>" maxlength="150" style="width:100%">
								<span class="description"><?php echo wp_kses( __( '<code>{site}</code> <code>{form}</code> <code>{ad}</code> are replaced with the real values.', 'puku-toolkit' ), array( 'code' => array() ) ); ?></span></p>
							<p><label class="erinay-ge-etiket" for="pkf-dugme"><?php esc_html_e( 'Button text', 'puku-toolkit' ); ?></label><input type="text" id="pkf-dugme" name="dugme" value="<?php echo esc_attr( $f['dugme'] ); ?>" maxlength="40" style="width:100%"></p>
						</div>
						<p><label class="erinay-ge-etiket" for="pkf-basari"><?php esc_html_e( 'Thank-you text shown after sending', 'puku-toolkit' ); ?></label>
							<textarea class="large-text" rows="2" id="pkf-basari" name="basari" maxlength="300"><?php echo esc_textarea( $f['basari'] ); ?></textarea></p>
						<p><label><input type="checkbox" name="bot" value="1" <?php checked( $f['bot'], 1 ); ?>> <?php esc_html_e( 'Bot protection box', 'puku-toolkit' ); ?></label>
							<span class="description"><?php echo esc_html( $bot ? __( 'The Bot Protection module is on; if ticked, the form shows a verification box.', 'puku-toolkit' ) : __( 'The Bot Protection module is off or its keys are not entered; the box does not appear now. The trap field and the sending limit still work.', 'puku-toolkit' ) ); ?></span></p>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Privacy consent', 'puku-toolkit' ); ?></h2>
						<p><label><input type="checkbox" name="kvkk" value="1" <?php checked( $f['kvkk'], 1 ); ?>> <?php esc_html_e( 'A consent box must be ticked before sending', 'puku-toolkit' ); ?></label>
							<span class="description"><?php esc_html_e( 'The consent is saved with the message. Recommended for forms that collect personal data.', 'puku-toolkit' ); ?></span></p>
						<p><label class="erinay-ge-etiket" for="pkf-kvkk"><?php esc_html_e( 'Consent text', 'puku-toolkit' ); ?></label>
							<input type="text" class="large-text" id="pkf-kvkk" name="kvkk_metin" value="<?php echo esc_attr( $f['kvkk_metin'] ); ?>" maxlength="400">
							<span class="description"><?php echo wp_kses( __( 'The part in square brackets becomes a link to the page you choose below: <code>[privacy notice]</code>', 'puku-toolkit' ), array( 'code' => array() ) ); ?></span></p>
						<p><label class="erinay-ge-etiket" for="pkf-pol"><?php esc_html_e( 'Page to link to', 'puku-toolkit' ); ?></label>
							<select id="pkf-pol" name="politika_id">
								<option value="0"><?php esc_html_e( 'No link', 'puku-toolkit' ); ?></option>
								<?php foreach ( $sayfa as $s ) : ?>
									<option value="<?php echo (int) $s->ID; ?>" <?php selected( (int) $f['politika_id'], (int) $s->ID ); ?>><?php echo esc_html( ( $s->post_title ? $s->post_title : __( '(no title)', 'puku-toolkit' ) ) . ( 'publish' !== $s->post_status ? ' ' . __( '(draft, no link appears)', 'puku-toolkit' ) : '' ) ); ?></option>
								<?php endforeach; ?>
							</select></p>
					</section>

					<section class="erinay-ge-bolum">
						<h2><?php esc_html_e( 'Automatic reply to the sender', 'puku-toolkit' ); ?></h2>
						<p><label><input type="checkbox" name="otomatik" value="1" <?php checked( $f['otomatik'], 1 ); ?> class="pkf-p-oto"> <?php esc_html_e( 'Send a "we received your message" email to the person who filled in the form', 'puku-toolkit' ); ?></label>
							<span class="description"><?php esc_html_e( 'The form must have an email field. It goes to the address the person typed; if mistyped, it does not arrive.', 'puku-toolkit' ); ?></span></p>
						<div class="pkf-p-oto-alan">
							<p><label class="erinay-ge-etiket" for="pkf-oto-konu"><?php esc_html_e( 'Subject', 'puku-toolkit' ); ?></label><input type="text" class="large-text" id="pkf-oto-konu" name="oto_konu" value="<?php echo esc_attr( $f['oto_konu'] ); ?>" maxlength="150"></p>
							<p><label class="erinay-ge-etiket" for="pkf-oto-metin"><?php esc_html_e( 'Text', 'puku-toolkit' ); ?></label><textarea class="large-text" rows="5" id="pkf-oto-metin" name="oto_metin" maxlength="2000"><?php echo esc_textarea( $f['oto_metin'] ); ?></textarea>
								<span class="description"><?php echo wp_kses( __( '<code>{ad}</code> becomes the name of the person who filled in the form, <code>{site}</code> your site name.', 'puku-toolkit' ), array( 'code' => array() ) ); ?></span></p>
						</div>
					</section>

					<?php submit_button( __( 'Save', 'puku-toolkit' ) ); ?>
				</div>
				<div>
					<?php Erinay_Yardim::onizleme_sutunu( __( 'In the preview the "Send" button does not send a message; it only shows the thank-you text.', 'puku-toolkit' ) ); ?>
				</div>
			</div>
		</form>
		<?php
	}
}
