<?php
/**
 * Mail modülünün panel ekranı: Kayıtlar (liste ve ayrıntı) ve Ayarlar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Mail_Sayfa {

	const SAYFA = 'erinay-mail';
	const ADET  = 25;

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		foreach ( array( 'kaydet', 'test', 'yeniden', 'sil', 'hepsini_sil' ) as $e ) {
			add_action( 'admin_post_erinay_mail_' . $e, array( __CLASS__, 'eylem_' . $e ) );
		}
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Mail', 'puku-toolkit' ), __( 'Mail', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'erinay-mail', $url . 'mail.css', array(), (string) filemtime( __DIR__ . '/assets/mail.css' ) );
		wp_enqueue_script( 'erinay-mail', $url . 'mail.js', array(), (string) filemtime( __DIR__ . '/assets/mail.js' ), true );
	}

	private static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	/** Başarısız mailler listesi; bu nonce'lu bağlantıyla açılınca uyarı "görüldü" sayılır. */
	public static function hata_url() {
		return self::url( array( 'filtre' => 'hata', '_pkn' => wp_create_nonce( 'erinay_mail_hata_gor' ) ) );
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

	public static function kutucuk( $k ) {
		$o   = Erinay_Mail_Kayit::ozet();
		$k[] = array(
			'etiket' => __( 'Mail (24 hours)', 'puku-toolkit' ),
			/* translators: %d: number of emails */
			'deger'  => $o['hata'] ? sprintf( __( '%d failed', 'puku-toolkit' ), $o['hata'] ) : sprintf( /* translators: %d: number of emails */ __( '%d sent', 'puku-toolkit' ), $o['gitti'] ),
			'ikon'   => 'dashicons-email-alt',
			'ton'    => $o['hata'] ? 'uyari' : 'iyi',
			'alt'    => 'smtp' === Erinay_Mail::ayar( 'yontem' ) ? __( 'via SMTP', 'puku-toolkit' ) : __( 'WordPress default', 'puku-toolkit' ),
			'link'   => $o['hata'] ? self::hata_url() : self::url(),
		);
		return $k;
	}

	/* ---------- Eylemler ---------- */

	public static function eylem_kaydet() {
		self::yetki();
		check_admin_referer( 'erinay_mail_kaydet' );
		$eski = Erinay_Mail::ayar();
		// Şifre dışındaki alanlar okunduğu anda temizlenir. SMTP şifresi aşağıda ayrıca okunur: değiştirilirse giriş
		// bozulur; temizlenmeden şifrelenerek saklanır, hiçbir yere basılmaz, yalnız SMTP sunucusuna gönderilir.
		$p    = Erinay_Yardim::girdi( 'post', array( 'sifre' => 'atla' ) );
		$sifre = isset( $_POST['sifre'] ) && is_string( $_POST['sifre'] ) ? wp_unslash( $_POST['sifre'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- SMTP şifresi: yukarıdaki açıklama
		$a    = Erinay_Mail::varsayilan();

		$a['yontem']      = isset( $p['yontem'] ) && 'smtp' === $p['yontem'] ? 'smtp' : 'wp';
		$a['saglayici']   = isset( $p['saglayici'] ) && array_key_exists( (string) $p['saglayici'], Erinay_Mail::saglayicilar() ) ? $p['saglayici'] : 'ozel';
		$a['host']        = isset( $p['host'] ) ? preg_replace( '/[^a-zA-Z0-9.\-:\[\]]/', '', trim( $p['host'] ) ) : '';
		$a['port']        = isset( $p['port'] ) ? min( 65535, max( 1, (int) $p['port'] ) ) : 587;
		$a['sifreleme']   = isset( $p['sifreleme'] ) && in_array( $p['sifreleme'], array( 'yok', 'ssl', 'tls' ), true ) ? $p['sifreleme'] : 'tls';
		$a['dogrulama']   = empty( $p['dogrulama'] ) ? 0 : 1;
		$a['kullanici']   = isset( $p['kullanici'] ) ? sanitize_text_field( $p['kullanici'] ) : '';
		$a['gonderen']    = isset( $p['gonderen'] ) && is_email( trim( $p['gonderen'] ) ) ? sanitize_email( $p['gonderen'] ) : '';
		$a['gonderen_ad'] = isset( $p['gonderen_ad'] ) ? sanitize_text_field( $p['gonderen_ad'] ) : '';
		$a['zorla']       = empty( $p['zorla'] ) ? 0 : 1;
		$a['zorla_ad']    = empty( $p['zorla_ad'] ) ? 0 : 1;
		$a['kayit']       = empty( $p['kayit'] ) ? 0 : 1;
		$a['icerik']      = empty( $p['icerik'] ) ? 0 : 1;
		$a['gun']         = isset( $p['gun'] ) && in_array( (int) $p['gun'], array( 0, 7, 30, 90, 365 ), true ) ? (int) $p['gun'] : 30;

		// Şifre: boş bırakılırsa eskisi kalır.
		$a['sifre'] = $eski['sifre'];
		if ( ! empty( $p['sifre_sil'] ) ) {
			$a['sifre'] = '';
		} elseif ( '' !== $sifre ) {
			$a['sifre'] = Erinay_Mail::sifrele( $sifre );
		}

		update_option( Erinay_Mail::SECENEK, $a, true );
		self::geri( array( 'sekme' => 'ayarlar', 'durum' => 'kaydedildi' ) );
	}

	public static function eylem_test() {
		self::yetki();
		check_admin_referer( 'erinay_mail_test' );
		$adres = isset( $_POST['adres'] ) ? sanitize_email( wp_unslash( $_POST['adres'] ) ) : '';
		if ( ! is_email( $adres ) ) {
			$sonuc = array( 'basarili' => false, 'mesaj' => __( 'Enter a valid email address.', 'puku-toolkit' ), 'aciklama' => '', 'gunluk' => array() );
		} else {
			$sonuc          = Erinay_Mail::test_gonder( $adres );
			$sonuc['adres'] = $adres;
		}
		set_transient( 'erinay_mail_test_' . get_current_user_id(), $sonuc, 300 );
		self::geri( array( 'sekme' => 'ayarlar', 'durum' => 'test' ) );
	}

	public static function eylem_yeniden() {
		self::yetki();
		check_admin_referer( 'erinay_mail_yeniden' );
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$ok = Erinay_Mail_Kayit::yeniden_gonder( $id );
		self::geri( array( 'kayit' => $id, 'durum' => $ok ? 'yeniden' : 'yeniden_hata' ) );
	}

	public static function eylem_sil() {
		self::yetki();
		check_admin_referer( 'erinay_mail_sil' );
		Erinay_Mail_Kayit::sil( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		self::geri( array( 'durum' => 'silindi' ) );
	}

	public static function eylem_hepsini_sil() {
		self::yetki();
		check_admin_referer( 'erinay_mail_hepsini_sil' );
		Erinay_Mail_Kayit::hepsini_sil();
		self::geri( array( 'durum' => 'hepsi_silindi' ) );
	}

	/* ---------- Yardımcılar ---------- */

	private static function zaman( $utc ) {
		$ts   = strtotime( $utc . ' UTC' );
		$fark = time() - $ts;
		if ( $fark < 60 ) {
			$goreli = __( 'just now', 'puku-toolkit' );
		} elseif ( $fark < HOUR_IN_SECONDS ) {
			/* translators: %d: minutes */
			$goreli = sprintf( __( '%d min ago', 'puku-toolkit' ), floor( $fark / 60 ) );
		} elseif ( $fark < DAY_IN_SECONDS ) {
			/* translators: %d: hours */
			$goreli = sprintf( _n( '%d hour ago', '%d hours ago', (int) floor( $fark / HOUR_IN_SECONDS ), 'puku-toolkit' ), floor( $fark / HOUR_IN_SECONDS ) );
		} else {
			$goreli = wp_date( 'j M, H:i', $ts );
		}
		return array( $goreli, wp_date( 'j F Y, H:i:s', $ts ) );
	}

	private static function durum_rozeti( $durum ) {
		$d = array(
			0 => array( 'bilinmiyor', __( 'Result unknown', 'puku-toolkit' ) ),
			1 => array( 'gitti', __( 'Sent', 'puku-toolkit' ) ),
			2 => array( 'hata', __( 'Failed', 'puku-toolkit' ) ),
		);
		$x = isset( $d[ (int) $durum ] ) ? $d[ (int) $durum ] : $d[0];
		return '<span class="ml-rozet ml-' . $x[0] . '">' . esc_html( $x[1] ) . '</span>';
	}

	private static function form_ac( $eylem, $nonce, $sinif = '', $onay = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $sinif ) . '"' . ( $onay ? ' data-onay="' . esc_attr( $onay ) . '"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="erinay_mail_' . esc_attr( $eylem ) . '">';
		wp_nonce_field( $nonce );
	}

	/* ---------- Sayfa ---------- */

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$sekme = 'ayarlar' === Erinay_Yardim::sorgu( 'sekme' ) ? 'ayarlar' : 'kayitlar';
		$kayit = Erinay_Yardim::sorgu( 'kayit', 'int' );
		$durum = Erinay_Yardim::sorgu( 'durum' );

		$mesajlar = array(
			'kaydedildi'    => array( 'basari', __( 'Settings saved.', 'puku-toolkit' ) ),
			'yeniden'       => array( 'basari', __( 'The email was sent again. The new record is at the top of the list.', 'puku-toolkit' ) ),
			'yeniden_hata'  => array( 'hata', __( 'The email could not be sent again. You can see the error in the new record at the top of the list.', 'puku-toolkit' ) ),
			'silindi'       => array( 'basari', __( 'Record deleted.', 'puku-toolkit' ) ),
			'hepsi_silindi' => array( 'basari', __( 'All records deleted.', 'puku-toolkit' ) ),
		);
		?>
		<div class="wrap erinay-ml">
			<div class="ml-ust">
				<h1><span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Mail', 'puku-toolkit' ); ?></h1>
				<nav class="ml-sekmeler">
					<a href="<?php echo esc_url( self::url() ); ?>" class="<?php echo 'kayitlar' === $sekme ? 'aktif' : ''; ?>"><?php esc_html_e( 'Log', 'puku-toolkit' ); ?></a>
					<a href="<?php echo esc_url( self::url( array( 'sekme' => 'ayarlar' ) ) ); ?>" class="<?php echo 'ayarlar' === $sekme ? 'aktif' : ''; ?>"><?php esc_html_e( 'Settings', 'puku-toolkit' ); ?></a>
				</nav>
			</div>
			<hr class="wp-header-end">

			<?php if ( ! function_exists( 'mail' ) && ! Erinay_Mail::smtp_hazir() ) : ?>
				<div class="ml-bildirim ml-bildirim-hata"><strong><?php esc_html_e( 'Emails are not being sent from this site.', 'puku-toolkit' ); ?></strong> <?php
				/* translators: %s: link to the Settings tab */
				printf( esc_html__( 'Your host has disabled the server\'s own mail sending. For password reset, form and order emails, enter the SMTP details in the %s tab.', 'puku-toolkit' ), '<a href="' . esc_url( self::url( array( 'sekme' => 'ayarlar' ) ) ) . '">' . esc_html__( 'Settings', 'puku-toolkit' ) . '</a>' );
				?></div>
			<?php endif; ?>

			<?php if ( isset( $mesajlar[ $durum ] ) ) : ?>
				<div class="ml-bildirim ml-bildirim-<?php echo esc_attr( $mesajlar[ $durum ][0] ); ?>"><?php echo esc_html( $mesajlar[ $durum ][1] ); ?></div>
			<?php endif; ?>

			<?php
			if ( 'ayarlar' === $sekme ) {
				self::ayarlar( 'test' === $durum );
			} elseif ( $kayit ) {
				self::ayrinti( $kayit );
			} else {
				self::liste();
			}
			?>
		</div>
		<?php
	}

	private static function liste() {
		Erinay_Mail_Kayit::gerekirse_temizle();
		$filtre = Erinay_Yardim::sorgu( 'filtre' );
		$ara    = Erinay_Yardim::sorgu( 'ara', 'metin' );
		$no     = max( 1, Erinay_Yardim::sorgu( 'sf', 'int' ) );
		// Uyarıyı kapatan "görüldü" işareti yalnız yetkili kullanıcının nonce'lu bağlantısıyla konur.
		if ( 'hata' === $filtre && isset( $_GET['_pkn'] ) && current_user_can( Erinay_Pano::YETKI ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_pkn'] ) ), 'erinay_mail_hata_gor' ) ) {
			Erinay_Mail_Kayit::hatalari_goruldu_say();
		}
		$o     = Erinay_Mail_Kayit::ozet();
		$l     = Erinay_Mail_Kayit::liste( $filtre, $ara, $no, self::ADET );
		$sayfa = max( 1, (int) ceil( $l['toplam'] / self::ADET ) );
		$a     = Erinay_Mail::ayar();
		?>
		<div class="ml-kutular">
			<div class="ml-kutu"><span><?php esc_html_e( 'Sent', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['gitti']; ?></b><small><?php esc_html_e( 'last 24 hours', 'puku-toolkit' ); ?></small></div>
			<a class="ml-kutu<?php echo $o['hata'] ? ' ml-kutu-hata' : ''; ?>" href="<?php echo esc_url( self::hata_url() ); ?>"><span><?php esc_html_e( 'Failed', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['hata']; ?></b><small><?php esc_html_e( 'last 24 hours', 'puku-toolkit' ); ?></small></a>
			<div class="ml-kutu"><span><?php esc_html_e( 'Total records', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['toplam']; ?></b><small><?php /* translators: %d: number of days */ echo esc_html( $a['gun'] ? sprintf( _n( 'kept for %d day', 'kept for %d days', (int) $a['gun'], 'puku-toolkit' ), (int) $a['gun'] ) : __( 'kept forever', 'puku-toolkit' ) ); ?></small></div>
			<a class="ml-kutu ml-kutu-yol" href="<?php echo esc_url( self::url( array( 'sekme' => 'ayarlar' ) ) ); ?>">
				<span><?php esc_html_e( 'Sending method', 'puku-toolkit' ); ?></span>
				<b class="ml-yol"><?php echo 'smtp' === $a['yontem'] ? esc_html( Erinay_Mail::saglayicilar()[ $a['saglayici'] ]['ad'] ) : 'WordPress'; ?></b>
				<small><?php echo 'smtp' === $a['yontem'] ? esc_html( $a['host'] ) : esc_html__( 'SMTP not set up', 'puku-toolkit' ); ?></small>
			</a>
		</div>

		<?php if ( ! $a['kayit'] ) : ?>
			<div class="ml-bildirim ml-bildirim-uyari"><?php esc_html_e( 'The email log is off; new emails are not added to the list.', 'puku-toolkit' ); ?> <a href="<?php echo esc_url( self::url( array( 'sekme' => 'ayarlar' ) ) ); ?>"><?php esc_html_e( 'Turn it on in Settings', 'puku-toolkit' ); ?></a></div>
		<?php endif; ?>

		<div class="ml-arac">
			<div class="ml-filtre">
				<?php
				foreach ( array( '' => __( 'All', 'puku-toolkit' ), 'gitti' => __( 'Sent', 'puku-toolkit' ), 'hata' => __( 'Failed', 'puku-toolkit' ) ) as $f => $ad ) {
					printf( '<a href="%s" class="%s">%s</a>', esc_url( self::url( array_filter( array( 'filtre' => $f, 'ara' => $ara ) ) ) ), $f === $filtre ? 'aktif' : '', esc_html( $ad ) );
				}
				?>
			</div>
			<form method="get" class="ml-ara">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SAYFA ); ?>">
				<?php if ( $filtre ) : ?><input type="hidden" name="filtre" value="<?php echo esc_attr( $filtre ); ?>"><?php endif; ?>
				<span class="dashicons dashicons-search"></span>
				<input type="search" name="ara" value="<?php echo esc_attr( $ara ); ?>" placeholder="<?php esc_attr_e( 'Search recipient or subject', 'puku-toolkit' ); ?>">
			</form>
		</div>

		<div class="ml-liste">
			<?php if ( ! $l['satirlar'] ) : ?>
				<div class="ml-bos">
					<span class="dashicons dashicons-email"></span>
					<p><?php echo esc_html( $ara || $filtre ? __( 'No emails match this filter.', 'puku-toolkit' ) : __( 'No emails logged yet. They will appear here when the site sends an email.', 'puku-toolkit' ) ); ?></p>
				</div>
			<?php endif; ?>
			<?php foreach ( $l['satirlar'] as $r ) : ?>
				<?php list( $goreli, $tam ) = self::zaman( $r->zaman ); ?>
				<a class="ml-satir" href="<?php echo esc_url( self::url( array( 'kayit' => $r->id ) ) ); ?>">
					<span class="ml-nokta ml-<?php echo 1 === (int) $r->durum ? 'gitti' : ( 2 === (int) $r->durum ? 'hata' : 'bilinmiyor' ); ?>" title="<?php echo esc_attr( wp_strip_all_tags( self::durum_rozeti( $r->durum ) ) ); ?>"></span>
					<span class="ml-alici"><?php echo esc_html( $r->alici ); ?></span>
					<span class="ml-konu">
						<?php echo esc_html( '' !== $r->konu ? $r->konu : __( '(no subject)', 'puku-toolkit' ) ); ?>
						<?php if ( 2 === (int) $r->durum ) : ?><em><?php echo esc_html( mb_substr( $r->hata, 0, 80 ) ); ?></em><?php endif; ?>
					</span>
					<span class="ml-tur"><?php echo $r->html ? 'HTML' : esc_html__( 'Text', 'puku-toolkit' ); ?></span>
					<time title="<?php echo esc_attr( $tam ); ?>"><?php echo esc_html( $goreli ); ?></time>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="ml-alt">
			<div class="ml-sayfalar">
				<?php if ( $sayfa > 1 ) : ?>
					<?php $temel = array_filter( array( 'filtre' => $filtre, 'ara' => $ara ) ); ?>
					<a class="button<?php echo $no <= 1 ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => max( 1, $no - 1 ) ) ) ); ?>">‹ <?php esc_html_e( 'Previous', 'puku-toolkit' ); ?></a>
					<span><?php echo (int) $no; ?> / <?php echo (int) $sayfa; ?></span>
					<a class="button<?php echo $no >= $sayfa ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => min( $sayfa, $no + 1 ) ) ) ); ?>"><?php esc_html_e( 'Next', 'puku-toolkit' ); ?> ›</a>
				<?php endif; ?>
			</div>
			<?php if ( $o['toplam'] ) : ?>
				<?php self::form_ac( 'hepsini_sil', 'erinay_mail_hepsini_sil', 'ml-hepsini-sil', __( 'All email records will be permanently deleted. Are you sure?', 'puku-toolkit' ) ); ?>
					<button type="submit" class="button-link ml-sil-link"><?php esc_html_e( 'Delete all records', 'puku-toolkit' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function ayrinti( $id ) {
		$r = Erinay_Mail_Kayit::getir( $id );
		if ( ! $r ) {
			echo '<div class="ml-bildirim ml-bildirim-hata">' . esc_html__( 'Record not found; it may have been deleted.', 'puku-toolkit' ) . '</div><p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'Back to the log', 'puku-toolkit' ) . '</a></p>';
			return;
		}
		list( , $tam ) = self::zaman( $r->zaman );
		$ekler         = (array) json_decode( $r->ekler, true );
		if ( $r->html ) {
			$onizleme = $r->govde;
		} else {
			$onizleme = '<meta charset="utf-8"><body style="margin:0;padding:24px;font:14px/1.6 -apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1d2327;white-space:pre-wrap;word-wrap:break-word">' . esc_html( $r->govde ) . '</body>';
		}
		?>
		<p class="ml-geri"><a href="<?php echo esc_url( wp_get_referer() && false !== strpos( wp_get_referer(), self::SAYFA ) && false === strpos( wp_get_referer(), 'kayit=' ) ? wp_get_referer() : self::url() ); ?>">← <?php esc_html_e( 'Log', 'puku-toolkit' ); ?></a></p>

		<div class="ml-kart ml-ayrinti">
			<div class="ml-ayrinti-bas">
				<div>
					<?php echo wp_kses( self::durum_rozeti( $r->durum ), array( 'span' => array( 'class' => true ) ) ); ?>
					<h2><?php echo esc_html( '' !== $r->konu ? $r->konu : __( '(no subject)', 'puku-toolkit' ) ); ?></h2>
				</div>
				<div class="ml-eylemler">
					<?php if ( '' !== $r->govde ) : ?>
						<?php self::form_ac( 'yeniden', 'erinay_mail_yeniden', '', /* translators: %s: recipients */ sprintf( __( 'This email will be sent again to the same recipient(s): %s', 'puku-toolkit' ), $r->alici ) ); ?>
							<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
							<button type="submit" class="button button-primary"><span class="dashicons dashicons-controls-repeat"></span> <?php esc_html_e( 'Send again', 'puku-toolkit' ); ?></button>
						</form>
					<?php endif; ?>
					<?php self::form_ac( 'sil', 'erinay_mail_sil', '', __( 'This record will be deleted. Are you sure?', 'puku-toolkit' ) ); ?>
						<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
						<button type="submit" class="button"><span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Delete', 'puku-toolkit' ); ?></button>
					</form>
				</div>
			</div>

			<dl class="ml-bilgi">
				<div><dt><?php esc_html_e( 'To', 'puku-toolkit' ); ?></dt><dd><?php echo esc_html( $r->alici ); ?></dd></div>
				<div><dt><?php esc_html_e( 'From', 'puku-toolkit' ); ?></dt><dd><?php echo esc_html( $r->gonderen ? $r->gonderen : '—' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Time', 'puku-toolkit' ); ?></dt><dd><?php echo esc_html( $tam ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Sending method', 'puku-toolkit' ); ?></dt><dd><?php echo 'smtp' === $r->yontem ? 'SMTP' : esc_html__( 'WordPress default', 'puku-toolkit' ); ?></dd></div>
				<?php if ( $ekler ) : ?>
					<div><dt><?php esc_html_e( 'Attachments', 'puku-toolkit' ); ?></dt><dd><?php echo esc_html( implode( ', ', array_map( 'wp_basename', $ekler ) ) ); ?></dd></div>
				<?php endif; ?>
			</dl>

			<?php if ( 2 === (int) $r->durum ) : ?>
				<div class="ml-hata-kutu">
					<strong><?php echo esc_html( Erinay_Mail::hata_acikla( $r->hata ) ); ?></strong>
					<code><?php echo esc_html( $r->hata ); ?></code>
				</div>
			<?php elseif ( 0 === (int) $r->durum ) : ?>
				<div class="ml-bildirim ml-bildirim-uyari"><?php esc_html_e( 'Another plugin or system sent this email; whether it was delivered is unknown.', 'puku-toolkit' ); ?></div>
			<?php endif; ?>

			<?php if ( '' === $r->govde ) : ?>
				<div class="ml-bos ml-bos-kucuk"><p><?php esc_html_e( 'The content of this email was not saved ("also save the content" was off in the settings).', 'puku-toolkit' ); ?></p></div>
			<?php else : ?>
				<div class="ml-goster-sekme" role="tablist">
					<button type="button" class="aktif" data-panel="gorunum"><?php esc_html_e( 'Preview', 'puku-toolkit' ); ?></button>
					<button type="button" data-panel="kaynak"><?php echo esc_html( $r->html ? __( 'HTML source', 'puku-toolkit' ) : __( 'Plain text', 'puku-toolkit' ) ); ?></button>
					<button type="button" data-panel="basliklar"><?php esc_html_e( 'Headers', 'puku-toolkit' ); ?></button>
				</div>
				<div class="ml-panel aktif" data-panel="gorunum">
					<iframe class="ml-onizleme" sandbox="" referrerpolicy="no-referrer" srcdoc="<?php echo esc_attr( $onizleme ); ?>" title="<?php esc_attr_e( 'Email preview', 'puku-toolkit' ); ?>"></iframe>
				</div>
				<div class="ml-panel" data-panel="kaynak"><pre><?php echo esc_html( $r->govde ); ?></pre></div>
				<div class="ml-panel" data-panel="basliklar"><pre><?php echo esc_html( '' !== $r->basliklar ? $r->basliklar : __( '(no extra headers)', 'puku-toolkit' ) ); ?></pre></div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function ayarlar( $test_sonucu_var ) {
		$a       = Erinay_Mail::ayar();
		$sag     = Erinay_Mail::saglayicilar();
		$secili  = isset( $sag[ $a['saglayici'] ] ) ? $a['saglayici'] : 'ozel';
		$sifre   = Erinay_Mail::sifre();
		$gruplar = array(
			'genel'  => __( 'General', 'puku-toolkit' ),
			'posta'  => __( 'Mail providers', 'puku-toolkit' ),
			'servis' => __( 'Sending services', 'puku-toolkit' ),
		);
		$test = $test_sonucu_var ? get_transient( 'erinay_mail_test_' . get_current_user_id() ) : false;
		?>
		<div class="ml-duzen">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ml-ayar-form">
				<input type="hidden" name="action" value="erinay_mail_kaydet">
				<?php wp_nonce_field( 'erinay_mail_kaydet' ); ?>

				<section class="ml-kart">
					<h2><?php esc_html_e( 'Sending method', 'puku-toolkit' ); ?></h2>
					<div class="ml-yollar">
						<label class="ml-yol-sec">
							<input type="radio" name="yontem" value="wp" <?php checked( $a['yontem'], 'wp' ); ?>>
							<span><span class="dashicons dashicons-wordpress"></span><b><?php esc_html_e( 'WordPress default', 'puku-toolkit' ); ?></b><small><?php esc_html_e( 'Your host\'s own mail function. Emails often land in spam; only the log is kept.', 'puku-toolkit' ); ?></small></span>
						</label>
						<label class="ml-yol-sec">
							<input type="radio" name="yontem" value="smtp" <?php checked( $a['yontem'], 'smtp' ); ?>>
							<span><span class="dashicons dashicons-email-alt"></span><b><?php esc_html_e( 'SMTP server', 'puku-toolkit' ); ?></b><small><?php esc_html_e( 'Emails go from your own account with authentication. Recommended.', 'puku-toolkit' ); ?></small></span>
						</label>
					</div>
				</section>

				<section class="ml-kart ml-smtp">
					<h2><?php esc_html_e( 'SMTP server', 'puku-toolkit' ); ?></h2>
					<p class="ml-aciklama"><?php esc_html_e( 'Choose a preset; the server, port and encryption are filled in. You can change every field afterwards.', 'puku-toolkit' ); ?></p>
					<?php foreach ( $gruplar as $g => $gad ) : ?>
						<div class="ml-grup-ad"><?php echo esc_html( $gad ); ?></div>
						<div class="ml-cipler">
							<?php foreach ( $sag as $slug => $s ) : ?>
								<?php
								if ( $s['grup'] !== $g ) {
									continue;
								}
								?>
								<label class="ml-cip">
									<input type="radio" name="saglayici" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $secili, $slug ); ?>
										data-host="<?php echo esc_attr( $s['host'] ); ?>" data-port="<?php echo (int) $s['port']; ?>" data-sifreleme="<?php echo esc_attr( $s['sifreleme'] ); ?>"
										data-kullanici="<?php echo esc_attr( $s['kullanici'] ); ?>" data-not="<?php echo esc_attr( $s['not'] ); ?>">
									<span><?php echo esc_html( $s['ad'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>

					<div class="ml-ipucu"><span class="dashicons dashicons-info-outline"></span><span id="ml-not"><?php echo esc_html( $sag[ $secili ]['not'] ); ?></span></div>

					<div class="ml-alanlar">
						<label class="ml-alan ml-genis">
							<span><?php esc_html_e( 'Server', 'puku-toolkit' ); ?></span>
							<input type="text" name="host" id="ml-host" value="<?php echo esc_attr( $a['host'] ); ?>" placeholder="smtp.example.com" autocomplete="off" spellcheck="false">
						</label>
						<label class="ml-alan">
							<span><?php esc_html_e( 'Port', 'puku-toolkit' ); ?></span>
							<input type="number" name="port" id="ml-port" min="1" max="65535" value="<?php echo (int) $a['port']; ?>">
						</label>
						<div class="ml-alan">
							<span><?php esc_html_e( 'Encryption', 'puku-toolkit' ); ?></span>
							<div class="ml-segment">
								<?php foreach ( array( 'yok' => __( 'None', 'puku-toolkit' ), 'ssl' => 'SSL', 'tls' => 'TLS' ) as $s => $sad ) : ?>
									<label><input type="radio" name="sifreleme" value="<?php echo esc_attr( $s ); ?>" <?php checked( $a['sifreleme'], $s ); ?>><span><?php echo esc_html( $sad ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</div>
						<label class="ml-alan ml-genis ml-onay">
							<input type="checkbox" name="dogrulama" value="1" id="ml-dogrulama" <?php checked( $a['dogrulama'] ); ?>>
							<span><?php esc_html_e( 'Use authentication (username and password)', 'puku-toolkit' ); ?></span>
						</label>
						<label class="ml-alan ml-dogrulama-alan">
							<span><?php esc_html_e( 'Username', 'puku-toolkit' ); ?></span>
							<input type="text" name="kullanici" id="ml-kullanici" value="<?php echo esc_attr( $a['kullanici'] ); ?>" placeholder="<?php echo esc_attr( $sag[ $secili ]['kullanici'] ); ?>" autocomplete="off" spellcheck="false">
						</label>
						<div class="ml-alan ml-dogrulama-alan">
							<span><?php esc_html_e( 'Password', 'puku-toolkit' ); ?></span>
							<?php if ( Erinay_Mail::sifre_wp_config() ) : ?>
								<div class="ml-sifre-durum ok"><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Read from the wp-config.php file', 'puku-toolkit' ); ?></div>
							<?php else : ?>
								<input type="password" name="sifre" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( $a['sifre'] ? __( '•••••••• (saved, type to change)', 'puku-toolkit' ) : __( 'Password or app password', 'puku-toolkit' ) ); ?>">
								<?php if ( $a['sifre'] && false === $sifre ) : ?>
									<small class="ml-kirmizi"><?php esc_html_e( 'The saved password could not be decrypted (the site\'s security keys may have changed). Enter the password again.', 'puku-toolkit' ); ?></small>
								<?php elseif ( $a['sifre'] ) : ?>
									<label class="ml-kucuk"><input type="checkbox" name="sifre_sil" value="1"> <?php esc_html_e( 'Delete the saved password', 'puku-toolkit' ); ?></label>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
					<details class="ml-detay">
						<summary><?php esc_html_e( 'Storing the password in wp-config.php instead of the database', 'puku-toolkit' ); ?></summary>
						<p><?php echo wp_kses( __( 'The password is stored encrypted in the database. For even more security, you can add this line to the <code>wp-config.php</code> file; the password field here is then not used:', 'puku-toolkit' ), array( 'code' => array() ) ); ?></p>
						<code>define( 'ERINAY_SMTP_SIFRE', '<?php esc_html_e( 'your-password', 'puku-toolkit' ); ?>' );</code>
					</details>
				</section>

				<section class="ml-kart">
					<h2><?php esc_html_e( 'Sender', 'puku-toolkit' ); ?></h2>
					<div class="ml-alanlar">
						<label class="ml-alan">
							<span><?php esc_html_e( 'From email', 'puku-toolkit' ); ?></span>
							<input type="email" name="gonderen" value="<?php echo esc_attr( $a['gonderen'] ); ?>" placeholder="info@<?php echo esc_attr( Erinay_Mail::site_alani() ); ?>">
						</label>
						<label class="ml-alan">
							<span><?php esc_html_e( 'From name', 'puku-toolkit' ); ?></span>
							<input type="text" name="gonderen_ad" value="<?php echo esc_attr( $a['gonderen_ad'] ); ?>" placeholder="<?php echo esc_attr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?>">
						</label>
						<label class="ml-alan ml-genis ml-onay">
							<input type="checkbox" name="zorla" value="1" <?php checked( $a['zorla'] ); ?>>
							<span><?php esc_html_e( 'Use this address on all emails', 'puku-toolkit' ); ?> <small><?php esc_html_e( 'Even if other plugins set a different address. With SMTP the from address must match the account you log in with.', 'puku-toolkit' ); ?></small></span>
						</label>
						<label class="ml-alan ml-genis ml-onay">
							<input type="checkbox" name="zorla_ad" value="1" <?php checked( $a['zorla_ad'] ); ?>>
							<span><?php esc_html_e( 'Use this name on all emails', 'puku-toolkit' ); ?></span>
						</label>
					</div>
				</section>

				<section class="ml-kart">
					<h2><?php esc_html_e( 'Email log', 'puku-toolkit' ); ?></h2>
					<div class="ml-alanlar">
						<label class="ml-alan ml-genis ml-onay">
							<input type="checkbox" name="kayit" value="1" <?php checked( $a['kayit'] ); ?>>
							<span><?php esc_html_e( 'Log outgoing emails', 'puku-toolkit' ); ?></span>
						</label>
						<label class="ml-alan ml-genis ml-onay">
							<input type="checkbox" name="icerik" value="1" <?php checked( $a['icerik'] ); ?>>
							<span><?php esc_html_e( 'Also save the email content', 'puku-toolkit' ); ?> <small><?php esc_html_e( 'Needed for the preview and "send again". Contact form and order emails contain customers\' personal data; keep the retention period short as privacy laws require.', 'puku-toolkit' ); ?></small></span>
						</label>
						<label class="ml-alan">
							<span><?php esc_html_e( 'Keep records for', 'puku-toolkit' ); ?></span>
							<select name="gun">
								<?php foreach ( array( 7 => __( '7 days', 'puku-toolkit' ), 30 => __( '30 days', 'puku-toolkit' ), 90 => __( '90 days', 'puku-toolkit' ), 365 => __( '1 year', 'puku-toolkit' ), 0 => __( 'Forever', 'puku-toolkit' ) ) as $g => $gad ) : ?>
									<option value="<?php echo (int) $g; ?>" <?php selected( (int) $a['gun'], $g ); ?>><?php echo esc_html( $gad ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
				</section>

				<div class="ml-kaydet"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'puku-toolkit' ); ?></button></div>
			</form>

			<aside class="ml-yan">
				<section class="ml-kart ml-test">
					<h2><?php esc_html_e( 'Test email', 'puku-toolkit' ); ?></h2>
					<p class="ml-aciklama"><?php esc_html_e( 'A single test email is sent to the address you enter, using your saved settings.', 'puku-toolkit' ); ?></p>
					<?php self::form_ac( 'test', 'erinay_mail_test' ); ?>
						<input type="email" name="adres" required placeholder="<?php esc_attr_e( 'name@example.com', 'puku-toolkit' ); ?>" value="<?php echo esc_attr( $test && ! empty( $test['adres'] ) ? $test['adres'] : '' ); ?>">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Send', 'puku-toolkit' ); ?></button>
					</form>

					<?php if ( $test ) : ?>
						<div class="ml-test-sonuc <?php echo $test['basarili'] ? 'ok' : 'hata'; ?>">
							<?php if ( $test['basarili'] ) : ?>
								<strong><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'The mail server accepted it', 'puku-toolkit' ); ?></strong>
								<p><?php esc_html_e( 'Check your inbox (and spam folder). If it did not arrive, the domain\'s SPF/DKIM records need checking.', 'puku-toolkit' ); ?></p>
							<?php else : ?>
								<strong><span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Failed', 'puku-toolkit' ); ?></strong>
								<?php if ( $test['aciklama'] ) : ?><p><?php echo esc_html( $test['aciklama'] ); ?></p><?php endif; ?>
								<code><?php echo esc_html( $test['mesaj'] ); ?></code>
							<?php endif; ?>
							<?php if ( $test['gunluk'] ) : ?>
								<details>
									<summary><?php /* translators: %d: number of lines */ echo esc_html( sprintf( _n( 'Technical log (%d line)', 'Technical log (%d lines)', count( $test['gunluk'] ), 'puku-toolkit' ), count( $test['gunluk'] ) ) ); ?></summary>
									<pre><?php echo esc_html( implode( "\n", $test['gunluk'] ) ); ?></pre>
								</details>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</section>

				<section class="ml-kart ml-bilgi-kart">
					<h2><?php esc_html_e( 'If emails land in spam', 'puku-toolkit' ); ?></h2>
					<ul>
						<li><?php /* translators: %s: example address */ echo esc_html( sprintf( __( 'Use a from address on the site\'s domain (e.g. %s).', 'puku-toolkit' ), 'info@' . Erinay_Mail::site_alani() ) ); ?></li>
						<li><?php echo wp_kses( __( 'The domain\'s DNS should have <strong>SPF</strong>, <strong>DKIM</strong> and <strong>DMARC</strong> records; your mail provider gives you these records.', 'puku-toolkit' ), array( 'strong' => array() ) ); ?></li>
						<li><?php esc_html_e( 'A Gmail address cannot send email on behalf of another domain.', 'puku-toolkit' ); ?></li>
					</ul>
				</section>
			</aside>
		</div>
		<?php
	}
}
