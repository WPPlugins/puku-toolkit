<?php
/**
 * Destek formu: bilgi çekmecesinde açılır, sorunu Erinay Web'e mail olarak gönderir.
 * Ekler: ekran görüntüleri (en çok 3), site bilgisi, hata kaydının son satırları (maskelenmiş).
 * Mail gidemezse kullanıcı raporu kopyalayıp kendi mailinden gönderebilir.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Destek {

	/** Taleplerin gideceği adres. Değiştirmek için: filtre `erinay_destek_adresi`. */
	const ADRES = 'info@puku.tr';

	const GORSEL_SAYI   = 3;
	const GORSEL_BOYUT  = 5 * MB_IN_BYTES;
	const LOG_SATIR     = 150;
	const SAATLIK_SINIR = 5;

	public static function baslat() {
		add_action( 'wp_ajax_erinay_destek_onizle', array( __CLASS__, 'ajax_onizle' ) );
		add_action( 'wp_ajax_erinay_destek_gonder', array( __CLASS__, 'ajax_gonder' ) );
	}

	public static function adres() {
		$a = apply_filters( 'erinay_destek_adresi', self::ADRES );
		return is_email( $a ) ? $a : self::ADRES;
	}

	/* ---------- Site bilgisi ---------- */

	public static function site_bilgisi( $sayfa = '', $tarayici = '' ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		global $wpdb;
		$tema = wp_get_theme();
		$s    = array(
			'Site'              => home_url(),
			'WordPress'                       => get_bloginfo( 'version' ) . ( is_multisite() ? ' (' . __( 'multisite', 'puku-toolkit' ) . ')' : '' ),
			'PHP'                             => PHP_VERSION,
			__( 'Database', 'puku-toolkit' )          => $wpdb->db_server_info(),
			__( 'Server', 'puku-toolkit' )            => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '?',
			__( 'Memory limit', 'puku-toolkit' )      => WP_MEMORY_LIMIT . ' / PHP ' . ini_get( 'memory_limit' ),
			__( 'Debugging', 'puku-toolkit' )         => ( defined( 'WP_DEBUG' ) && WP_DEBUG ? __( 'on', 'puku-toolkit' ) : __( 'off', 'puku-toolkit' ) ) . ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ? ', ' . __( 'logging on', 'puku-toolkit' ) : '' ),
			__( 'Language / time zone', 'puku-toolkit' ) => get_locale() . ' / ' . wp_timezone_string(),
			/* translators: %s: parent theme name */
			__( 'Theme', 'puku-toolkit' )             => $tema->get( 'Name' ) . ' ' . $tema->get( 'Version' ) . ( $tema->parent() ? ' (' . sprintf( __( 'parent theme: %s', 'puku-toolkit' ), $tema->parent()->get( 'Name' ) ) . ')' : '' ),
			'Puku'                            => ERINAY_SURUM,
		);
		$moduller = array();
		foreach ( Erinay_Moduller::hepsi() as $slug => $m ) {
			if ( Erinay_Moduller::acik_mi( $slug ) ) {
				$moduller[] = $m['ad'];
			}
		}
		$s[ __( 'Active Puku modules', 'puku-toolkit' ) ] = $moduller ? implode( ', ', $moduller ) : __( 'none', 'puku-toolkit' );
		$eklentiler = array();
		$hepsi      = get_plugins();
		foreach ( (array) get_option( 'active_plugins', array() ) as $d ) {
			if ( isset( $hepsi[ $d ] ) ) {
				$eklentiler[] = $hepsi[ $d ]['Name'] . ' ' . $hepsi[ $d ]['Version'];
			}
		}
		$s[ __( 'Active plugins', 'puku-toolkit' ) ] = $eklentiler ? implode( ', ', $eklentiler ) : __( 'none', 'puku-toolkit' );
		if ( $sayfa ) {
			$s[ __( 'Page the form was opened on', 'puku-toolkit' ) ] = $sayfa;
		}
		if ( $tarayici ) {
			$s[ __( 'Browser', 'puku-toolkit' ) ] = $tarayici;
		}
		$satir = array();
		foreach ( $s as $k => $v ) {
			$satir[] = $k . ': ' . $v;
		}
		return implode( "\n", $satir );
	}

	/* ---------- Hata kaydı ---------- */

	/** Sitedeki olası hata kayıtları; en son değişen okunur. */
	private static function log_dosyasi() {
		$adaylar = array();
		if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && '' !== WP_DEBUG_LOG ) {
			$adaylar[] = WP_DEBUG_LOG;
		}
		$adaylar[] = ini_get( 'error_log' );
		$en = '';
		$zm = 0;
		foreach ( array_unique( array_filter( $adaylar ) ) as $d ) {
			if ( Erinay_Yardim::yol_erisilebilir( $d ) && is_file( $d ) && is_readable( $d ) && filesize( $d ) > 0 ) {
				$t = filemtime( $d );
				if ( $t > $zm ) {
					$zm = $t;
					$en = $d;
				}
			}
		}
		return $en;
	}

	/** Kişisel ve gizli olabilecek değerleri maskeler. */
	public static function maskele( $m ) {
		$m = preg_replace( '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[e-posta]', $m );
		$m = preg_replace( '/((?:pass(?:word)?|pwd|sifre|şifre|secret|token|api[_-]?key|auth|key)["\']?\s*[=:>]+\s*["\']?)[^\s"\',;&]+/iu', '$1[gizlendi]', $m );
		$m = preg_replace( '/\b[A-Za-z0-9_\-]{32,}\b/', '[gizlendi]', $m );
		$m = preg_replace( '/\b(\d{1,3}\.\d{1,3}\.\d{1,3})\.\d{1,3}\b/', '$1.x', $m );
		return $m;
	}

	/** @return array{dosya:string,metin:string}|null */
	public static function log_ozeti() {
		$d = self::log_dosyasi();
		if ( ! $d ) {
			return null;
		}
		$boy = filesize( $d );
		$oku = min( $boy, 96 * KB_IN_BYTES );
		try {
			// Yalnız dosyanın sonu okunur (büyük kayıt dosyası belleğe alınmaz).
			$fh = new SplFileObject( $d, 'rb' );
			$fh->fseek( -$oku, SEEK_END );
			$ic = $fh->fread( $oku );
			$fh = null;
		} catch ( \Throwable $e ) {
			return null;
		}
		$satirlar = preg_split( '/\r\n|\n|\r/', (string) $ic );
		if ( $boy > $oku ) {
			array_shift( $satirlar ); // yarım kalan ilk satır
		}
		$satirlar = array_slice( array_filter( $satirlar, 'strlen' ), -self::LOG_SATIR );
		$yol      = wp_normalize_path( $d );
		return array(
			/* translators: 1: file size, 2: date and time */
			'dosya' => $yol . ' (' . sprintf( __( '%1$s, last modified %2$s', 'puku-toolkit' ), size_format( $boy ), wp_date( 'd.m.Y H:i', filemtime( $d ) ) ) . ')',
			'metin' => self::maskele( implode( "\n", $satirlar ) ),
		);
	}

	/* ---------- AJAX ---------- */

	private static function denetle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'mesaj' => __( 'You are not allowed to do this.', 'puku-toolkit' ) ), 403 );
		}
	}

	/** Temizlenmiş metni en çok $uz karaktere kısaltır. */
	private static function kisalt( $s, $uz ) {
		return mb_substr( (string) $s, 0, $uz );
	}

	public static function ajax_onizle() {
		self::denetle();
		check_ajax_referer( 'erinay_destek', 'nonce' );
		$sayfa    = isset( $_POST['sayfa'] ) ? self::kisalt( sanitize_text_field( wp_unslash( $_POST['sayfa'] ) ), 300 ) : '';
		$tarayici = isset( $_POST['tarayici'] ) ? self::kisalt( sanitize_text_field( wp_unslash( $_POST['tarayici'] ) ), 300 ) : '';
		$log      = self::log_ozeti();
		wp_send_json_success(
			array(
				'bilgi' => self::site_bilgisi( $sayfa, $tarayici ),
				'log'   => $log ? __( 'File', 'puku-toolkit' ) . ": {$log['dosya']}\n\n{$log['metin']}" : __( 'No readable error log file was found on the site.', 'puku-toolkit' ),
			)
		);
	}

	public static function ajax_gonder() {
		self::denetle();
		check_ajax_referer( 'erinay_destek', 'nonce' );
		$uid   = get_current_user_id();
		$sayac = (int) get_transient( 'erinay_destek_sayac_' . $uid );
		if ( $sayac >= self::SAATLIK_SINIR ) {
			/* translators: %d: number of requests */
			wp_send_json_error( array( 'mesaj' => sprintf( __( 'You can send at most %d requests per hour. Please try again a little later.', 'puku-toolkit' ), self::SAATLIK_SINIR ) ) );
		}

		$aciklama = isset( $_POST['aciklama'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['aciklama'] ) ), 0, 5000 ) : '';
		$eposta   = isset( $_POST['eposta'] ) ? sanitize_email( wp_unslash( $_POST['eposta'] ) ) : '';
		$konu     = isset( $_POST['konu'] ) ? self::kisalt( sanitize_text_field( wp_unslash( $_POST['konu'] ) ), 120 ) : '';
		$sayfa    = isset( $_POST['sayfa'] ) ? self::kisalt( sanitize_text_field( wp_unslash( $_POST['sayfa'] ) ), 300 ) : '';
		$tarayici = isset( $_POST['tarayici'] ) ? self::kisalt( sanitize_text_field( wp_unslash( $_POST['tarayici'] ) ), 300 ) : '';
		$site_bilgi_ekle = ! empty( $_POST['site_bilgi'] );
		$log_ekle        = ! empty( $_POST['log'] );
		$link     = isset( $_POST['link'] ) ? esc_url_raw( wp_unslash( $_POST['link'] ), array( 'http', 'https' ) ) : '';
		if ( mb_strlen( trim( $aciklama ) ) < 10 ) {
			wp_send_json_error( array( 'mesaj' => __( 'Please describe the problem a bit more (at least 10 characters).', 'puku-toolkit' ), 'alan' => 'aciklama' ) );
		}
		if ( ! is_email( $eposta ) ) {
			wp_send_json_error( array( 'mesaj' => __( 'Enter a valid email address so we can get back to you.', 'puku-toolkit' ), 'alan' => 'eposta' ) );
		}
		if ( empty( $_POST['onay'] ) ) {
			wp_send_json_error( array( 'mesaj' => __( 'Before sending, confirm that the information may be sent to the Puku support team.', 'puku-toolkit' ), 'alan' => 'onay' ) );
		}

		// Ekran görüntüleri: yalnızca gerçek görsel, en çok 3 tane, her biri en çok 5 MB.
		// Ekler mail adıyla (anahtar) eklenir; dosyanın kendisi korumalı klasörde rastgele adla durur.
		$ekler   = array();
		$gecici  = array();
		// Yüklenen dosya bilgileri alan alan okunur ve temizlenir; geçici dosya yolu ayrıca is_uploaded_file ile doğrulanır.
		$dosyalar = null;
		if ( isset( $_FILES['gorsel']['name'], $_FILES['gorsel']['tmp_name'], $_FILES['gorsel']['error'], $_FILES['gorsel']['size'] ) && is_array( $_FILES['gorsel']['name'] ) ) {
			$dosyalar = array(
				'name'     => array_map( 'sanitize_file_name', (array) $_FILES['gorsel']['name'] ),
				'tmp_name' => array_map( 'sanitize_text_field', (array) $_FILES['gorsel']['tmp_name'] ),
				'error'    => array_map( 'intval', (array) $_FILES['gorsel']['error'] ),
				'size'     => array_map( 'intval', (array) $_FILES['gorsel']['size'] ),
			);
		}
		if ( $dosyalar ) {
			$izinli = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' );
			$adet   = min( count( $dosyalar['name'] ), self::GORSEL_SAYI );
			// Önce hepsi doğrulanır, sonra kopyalanır: hata çıkarsa ortada kopya kalmaz.
			$gecerli = array();
			for ( $i = 0; $i < $adet; $i++ ) {
				if ( UPLOAD_ERR_OK !== $dosyalar['error'][ $i ] || ! is_uploaded_file( $dosyalar['tmp_name'][ $i ] ) ) {
					continue;
				}
				if ( $dosyalar['size'][ $i ] > self::GORSEL_BOYUT ) {
					wp_send_json_error( array( 'mesaj' => __( 'A screenshot can be at most 5 MB.', 'puku-toolkit' ) ) );
				}
				$ad  = sanitize_file_name( $dosyalar['name'][ $i ] );
				$tur = wp_check_filetype_and_ext( $dosyalar['tmp_name'][ $i ], $ad, $izinli );
				if ( ! $tur['type'] || ! $tur['ext'] || ! wp_getimagesize( $dosyalar['tmp_name'][ $i ] ) ) {
					wp_send_json_error( array( 'mesaj' => __( 'Only JPG, PNG, GIF or WebP images can be attached.', 'puku-toolkit' ) ) );
				}
				$gecerli[] = array( 'tmp' => $dosyalar['tmp_name'][ $i ], 'ext' => $tur['ext'], 'sira' => $i + 1 );
			}
			$klasor = $gecerli ? self::ek_klasoru() : '';
			foreach ( $gecerli as $g ) {
				if ( '' === $klasor ) {
					break;
				}
				$hedef = self::ek_yolu( $klasor, $g['ext'] );
				// Yüklenen geçici dosya, uzantılı bir adla kopyalanır (mail eki olarak türü görünsün); asıl geçici dosyayı PHP siler.
				if ( copy( $g['tmp'], $hedef ) ) {
					$ekler[ 'screenshot-' . $g['sira'] . '.' . $g['ext'] ] = $hedef;
					$gecici[] = $hedef;
				}
			}
		}

		$bilgi    = $site_bilgi_ekle ? self::site_bilgisi( $sayfa, $tarayici ) : 'Site: ' . home_url() . "\n(" . __( 'Site information not included.', 'puku-toolkit' ) . ')';
		if ( $log_ekle ) {
			$log    = self::log_ozeti();
			$klasor = $log ? self::ek_klasoru() : '';
			if ( $log && '' !== $klasor ) {
				$f = self::ek_yolu( $klasor, 'txt' );
				/* translators: %d: number of lines */
				if ( Erinay_Yardim::dosya_yaz( $f, __( 'File', 'puku-toolkit' ) . ": {$log['dosya']}\n" . sprintf( __( 'Last %d lines; email addresses and secret values are masked.', 'puku-toolkit' ), self::LOG_SATIR ) . "\n\n{$log['metin']}\n" ) ) {
					$ekler['error-log.txt'] = $f;
					$gecici[]               = $f;
				}
			}
		}

		$kullanici = wp_get_current_user();
		$host      = wp_parse_url( home_url(), PHP_URL_HOST );
		$govde     = __( 'Support request', 'puku-toolkit' ) . ": {$host}\n"
			. __( 'Topic', 'puku-toolkit' ) . ": {$konu}\n"
			. __( 'From', 'puku-toolkit' ) . ": {$kullanici->display_name} <{$eposta}>\n"
			. __( 'Time', 'puku-toolkit' ) . ': ' . wp_date( 'd.m.Y H:i' ) . "\n\n"
			. '--- ' . __( 'Problem', 'puku-toolkit' ) . " ---\n{$aciklama}\n\n"
			. ( $link ? __( 'Screenshot / video link', 'puku-toolkit' ) . ": {$link}\n\n" : '' )
			. ( $ekler ? __( 'Attachments', 'puku-toolkit' ) . ': ' . implode( ', ', array_keys( $ekler ) ) . "\n\n" : '' )
			. '--- ' . __( 'Site information', 'puku-toolkit' ) . " ---\n{$bilgi}\n";

		$gitti = false;
		try {
			$gitti = wp_mail(
				self::adres(),
				'[' . __( 'Support', 'puku-toolkit' ) . '] ' . $host . ' · ' . $konu,
				$govde,
				array( 'Reply-To: ' . $kullanici->display_name . ' <' . $eposta . '>' ),
				$ekler
			);
		} catch ( \Throwable $e ) {
			$gitti = false;
		}
		foreach ( $gecici as $f ) {
			wp_delete_file( $f );
		}

		if ( ! $gitti ) {
			wp_send_json_error(
				array(
					/* translators: %s: support email address */
					'mesaj' => sprintf( __( 'The email could not be sent. There may be a problem with the site\'s mail settings. Copy the report below and send it from your own email address to %s.', 'puku-toolkit' ), self::adres() ),
					'rapor' => $govde,
					'adres' => self::adres(),
				)
			);
		}
		set_transient( 'erinay_destek_sayac_' . $uid, $sayac + 1, HOUR_IN_SECONDS );
		/* translators: %s: user's email address */
		wp_send_json_success( array( 'mesaj' => sprintf( __( 'Your request was sent to the Puku support team. We will get back to you at %s.', 'puku-toolkit' ), $eposta ) ) );
	}

	/**
	 * Mail eklerinin geçici klasörü: uploads/puku-toolkit/destek (wp_upload_dir() ile çalışma anında bulunur).
	 * Doğrudan erişime kapalıdır (.htaccess, web.config, boş index.php); dosya adları uzun ve rastgeledir ve mail
	 * gönderildikten hemen sonra silinir. Yarım kalmış eski dosyalar her kullanımda temizlenir.
	 *
	 * @return string Sonunda / olan klasör yolu; oluşturulamazsa boş.
	 */
	private static function ek_klasoru() {
		$u = wp_upload_dir( null, false );
		if ( ! empty( $u['error'] ) || empty( $u['basedir'] ) ) {
			return '';
		}
		$k = trailingslashit( $u['basedir'] ) . 'puku-toolkit/destek/';
		if ( ! wp_mkdir_p( $k ) ) {
			return '';
		}
		$koru = array(
			'.htaccess'  => "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
		);
		foreach ( $koru as $ad => $ic ) {
			if ( ! file_exists( $k . $ad ) ) {
				Erinay_Yardim::dosya_yaz( $k . $ad, $ic );
			}
		}
		foreach ( (array) glob( $k . 'ek-*' ) as $eski ) {
			if ( is_file( $eski ) && filemtime( $eski ) < time() - HOUR_IN_SECONDS ) {
				wp_delete_file( $eski );
			}
		}
		return $k;
	}

	/** Klasörde uzun, tahmin edilemez bir dosya yolu. */
	private static function ek_yolu( $klasor, $uzanti ) {
		return $klasor . 'ek-' . wp_generate_password( 32, false ) . '.' . $uzanti;
	}

	/* ---------- Form şablonu (bilgi çekmecesi basar) ---------- */

	public static function sablon( $konular, $secili ) {
		$k = wp_get_current_user();
		?>
		<template id="erinay-destek-form" data-nonce="<?php echo esc_attr( wp_create_nonce( 'erinay_destek' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-secili="<?php echo esc_attr( $secili ); ?>">
			<form class="erinay-destek" novalidate>
				<p class="erinay-destek-giris"><?php esc_html_e( 'Describe your problem and the Puku support team will get back to you by email. Site information and error logs help us find the problem faster.', 'puku-toolkit' ); ?></p>
				<label class="erinay-destek-alan"><?php esc_html_e( 'Topic', 'puku-toolkit' ); ?>
					<select name="konu">
						<option value="<?php esc_attr_e( 'General', 'puku-toolkit' ); ?>"><?php esc_html_e( 'General / other', 'puku-toolkit' ); ?></option>
						<?php foreach ( $konular as $ad ) : ?>
							<option value="<?php echo esc_attr( $ad ); ?>"><?php echo esc_html( $ad ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="erinay-destek-alan"><?php esc_html_e( 'Describe the problem', 'puku-toolkit' ); ?>
					<textarea name="aciklama" rows="5" maxlength="5000" required placeholder="<?php esc_attr_e( 'What happened while you were trying to do what? If an error message appeared on the screen, write it here.', 'puku-toolkit' ); ?>"></textarea>
				</label>
				<div class="erinay-destek-alan"><?php esc_html_e( 'Screenshot', 'puku-toolkit' ); ?> <span class="erinay-destek-soluk"><?php esc_html_e( '(optional, up to 3)', 'puku-toolkit' ); ?></span>
					<div class="erinay-destek-yukle" tabindex="0" role="button" aria-label="<?php esc_attr_e( 'Add a screenshot', 'puku-toolkit' ); ?>">
						<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
						<?php /* translators: %s: keyboard shortcut */ ?>
						<span><?php echo wp_kses( sprintf( __( 'Choose an image or paste with %s', 'puku-toolkit' ), '<kbd>Ctrl</kbd>+<kbd>V</kbd>' ), array( 'kbd' => array() ) ); ?></span>
						<input type="file" name="gorsel_sec" accept="image/png,image/jpeg,image/gif,image/webp" multiple hidden>
					</div>
					<div class="erinay-destek-gorseller"></div>
					<input type="url" name="link" class="erinay-destek-link" placeholder="<?php esc_attr_e( 'or an image / video link (Drive, WeTransfer…)', 'puku-toolkit' ); ?>">
				</div>
				<label class="erinay-destek-alan"><?php esc_html_e( 'Email address for our reply', 'puku-toolkit' ); ?>
					<input type="email" name="eposta" required value="<?php echo esc_attr( $k->user_email ); ?>">
				</label>
				<fieldset class="erinay-destek-ekler">
					<label><input type="checkbox" name="site_bilgi" value="1" checked> <?php esc_html_e( 'Include site information', 'puku-toolkit' ); ?> <span class="erinay-destek-soluk"><?php esc_html_e( '(versions, theme, plugins)', 'puku-toolkit' ); ?></span></label>
					<label><input type="checkbox" name="log" value="1" checked> <?php esc_html_e( 'Include recent error logs', 'puku-toolkit' ); ?> <span class="erinay-destek-soluk"><?php esc_html_e( '(emails and passwords are hidden)', 'puku-toolkit' ); ?></span></label>
					<button type="button" class="button-link erinay-destek-goster"><?php esc_html_e( 'Show the information that will be sent', 'puku-toolkit' ); ?></button>
					<pre class="erinay-destek-onizleme" hidden></pre>
				</fieldset>
				<?php /* translators: %s: support email address */ ?>
				<label class="erinay-destek-onay"><input type="checkbox" name="onay" value="1" required> <?php echo wp_kses( sprintf( __( 'I agree to send this form and the information I selected by email to %s (Puku support). The information is used only to answer this request.', 'puku-toolkit' ), '<strong>' . esc_html( self::adres() ) . '</strong>' ), array( 'strong' => array() ) ); ?></label>
				<p class="erinay-destek-durum" role="status" hidden></p>
				<div class="erinay-destek-rapor" hidden>
					<textarea readonly rows="6"></textarea>
					<button type="button" class="button erinay-destek-kopyala"><?php esc_html_e( 'Copy report', 'puku-toolkit' ); ?></button>
				</div>
				<div class="erinay-destek-alt">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Send', 'puku-toolkit' ); ?></button>
					<button type="button" class="button-link erinay-destek-geri"><?php esc_html_e( 'Cancel', 'puku-toolkit' ); ?></button>
				</div>
			</form>
		</template>
		<?php
	}
}
