<?php
/**
 * Module Name: Mail (SMTP and log)
 * Description: Sends your site's emails through the SMTP server you choose, logs every outgoing email with its content and alerts you to the ones that could not be sent.
 * Version: 0.1.0
 * Icon: dashicons-email-alt
 * Category: araclar
 * Replaces: WP Mail SMTP Pro, WP Mail Logging
 * Conflicts: wp-mail-smtp/wp_mail_smtp.php, wp-mail-smtp-pro/wp_mail_smtp.php, post-smtp/postman-smtp.php, fluent-smtp/fluent-smtp.php, easy-wp-smtp/easy-wp-smtp.php, wp-mail-logging/wp-mail-logging.php, smtp-mailer/main.php, gmail-smtp/main.php
 * Settings: erinay-mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/kayit.php';
require_once __DIR__ . '/sayfa.php';

final class Erinay_Mail {

	const SECENEK = 'erinay_mail';

	/** Test gönderimi sırasında toplanan SMTP konuşması. */
	private static $test       = false;
	private static $test_gunluk = array();
	private static $test_hata   = '';

	public static function varsayilan() {
		return array(
			'yontem'      => 'wp',   // wp | smtp
			'saglayici'   => 'ozel',
			'host'        => '',
			'port'        => 587,
			'sifreleme'   => 'tls',  // yok | ssl | tls
			'dogrulama'   => 1,
			'kullanici'   => '',
			'sifre'       => '',     // şifrelenmiş
			'gonderen'    => '',
			'gonderen_ad' => '',
			'zorla'       => 1,
			'zorla_ad'    => 1,
			'kayit'       => 1,
			'icerik'      => 1,
			'gun'         => 30,
		);
	}

	public static function ayar( $anahtar = null ) {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		return null === $anahtar ? $a : $a[ $anahtar ];
	}

	public static function site_alani() {
		return preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/**
	 * Hazır ayarlar. Hepsi yalnızca alanları doldurur; kullanıcı her alanı değiştirebilir.
	 * grup: genel | posta | servis
	 */
	public static function saglayicilar() {
		return array(
			'ozel'      => array( 'ad' => __( 'Manual setup', 'puku-toolkit' ), 'grup' => 'genel', 'host' => '', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => '', 'not' => __( 'Enter the server, port and encryption details given by your mail provider.', 'puku-toolkit' ) ),
			'hosting'   => array( 'ad' => __( 'Hosting mail', 'puku-toolkit' ), 'grup' => 'genel', 'host' => 'mail.' . self::site_alani(), 'port' => 465, 'sifreleme' => 'ssl', 'kullanici' => 'info@' . self::site_alani(), 'not' => __( 'The email account you created in cPanel or Plesk. The username is the full email address. The server name may vary by host; it is shown in cPanel > Email Accounts > "Connect Devices".', 'puku-toolkit' ) ),
			'gmail'     => array( 'ad' => 'Gmail / Google Workspace', 'grup' => 'posta', 'host' => 'smtp.gmail.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'you@gmail.com', 'puku-toolkit' ), 'not' => __( 'Your normal Google password does not work. Turn on 2-step verification in your Google account and create a 16-character password under "App passwords".', 'puku-toolkit' ) ),
			'office365' => array( 'ad' => 'Microsoft 365', 'grup' => 'posta', 'host' => 'smtp.office365.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'you@company.com', 'puku-toolkit' ), 'not' => __( 'The Microsoft 365 administrator must enable "SMTP AUTH" for this mailbox.', 'puku-toolkit' ) ),
			'outlook'   => array( 'ad' => 'Outlook.com / Hotmail', 'grup' => 'posta', 'host' => 'smtp-mail.outlook.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'you@outlook.com', 'puku-toolkit' ), 'not' => __( 'If 2-step verification is on for the account, use an app password.', 'puku-toolkit' ) ),
			'yandex'    => array( 'ad' => 'Yandex 360', 'grup' => 'posta', 'host' => 'smtp.yandex.com', 'port' => 465, 'sifreleme' => 'ssl', 'kullanici' => __( 'you@yourdomain.com', 'puku-toolkit' ), 'not' => __( 'Create a password for mail under "App passwords" in your Yandex settings.', 'puku-toolkit' ) ),
			'zoho'      => array( 'ad' => 'Zoho Mail', 'grup' => 'posta', 'host' => 'smtp.zoho.eu', 'port' => 465, 'sifreleme' => 'ssl', 'kullanici' => __( 'you@yourdomain.com', 'puku-toolkit' ), 'not' => __( 'If your account is in the US region, the server is smtp.zoho.com; for India it is smtp.zoho.in.', 'puku-toolkit' ) ),
			'yahoo'     => array( 'ad' => 'Yahoo Mail', 'grup' => 'posta', 'host' => 'smtp.mail.yahoo.com', 'port' => 465, 'sifreleme' => 'ssl', 'kullanici' => __( 'you@yahoo.com', 'puku-toolkit' ), 'not' => __( 'Create an app password in the account security section.', 'puku-toolkit' ) ),
			'icloud'    => array( 'ad' => 'iCloud Mail', 'grup' => 'posta', 'host' => 'smtp.mail.me.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'you@icloud.com', 'puku-toolkit' ), 'not' => __( 'Create an app-specific password in your Apple ID settings.', 'puku-toolkit' ) ),
			'ses'       => array( 'ad' => 'Amazon SES', 'grup' => 'servis', 'host' => 'email-smtp.eu-central-1.amazonaws.com', 'port' => 587, // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- hazır SMTP ayarındaki sunucu adı, yüklenen dosya değil
			 'sifreleme' => 'tls', 'kullanici' => 'AKIA...', 'not' => __( 'Replace the region in the server name (eu-central-1) with your own SES region. The username and password come from SES > "SMTP settings" > "Create SMTP credentials"; they are not your IAM key.', 'puku-toolkit' ) ),
			'brevo'     => array( 'ad' => 'Brevo', 'grup' => 'servis', 'host' => 'smtp-relay.brevo.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => 'xxxx@smtp-brevo.com', 'not' => __( 'The login and SMTP key on the Brevo > SMTP & API > SMTP tab.', 'puku-toolkit' ) ),
			'sendgrid'  => array( 'ad' => 'SendGrid', 'grup' => 'servis', 'host' => 'smtp.sendgrid.net', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => 'apikey', 'not' => __( 'The username is always the word "apikey"; enter your API key in the password field.', 'puku-toolkit' ) ),
			'mailgun'   => array( 'ad' => 'Mailgun', 'grup' => 'servis', 'host' => 'smtp.eu.mailgun.org', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'postmaster@mg.yourdomain.com', 'puku-toolkit' ), 'not' => __( 'If your domain is in the US region, the server is smtp.mailgun.org.', 'puku-toolkit' ) ),
			'postmark'  => array( 'ad' => 'Postmark', 'grup' => 'servis', 'host' => 'smtp.postmarkapp.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => 'Server API token', 'not' => __( 'Enter the server API key (Server API token) in both the username and password fields.', 'puku-toolkit' ) ),
			'mailjet'   => array( 'ad' => 'Mailjet', 'grup' => 'servis', 'host' => 'in-v3.mailjet.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'API key', 'puku-toolkit' ), 'not' => __( 'The username is the API key and the password is the secret key.', 'puku-toolkit' ) ),
			'smtp2go'   => array( 'ad' => 'SMTP2GO', 'grup' => 'servis', 'host' => 'mail.smtp2go.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => __( 'SMTP username', 'puku-toolkit' ), 'not' => __( 'If your host blocks port 587, try port 2525.', 'puku-toolkit' ) ),
			'sparkpost' => array( 'ad' => 'SparkPost', 'grup' => 'servis', 'host' => 'smtp.sparkpostmail.com', 'port' => 587, 'sifreleme' => 'tls', 'kullanici' => 'SMTP_Injection', 'not' => __( 'The username is "SMTP_Injection" and the password is the API key. For an EU account the server is smtp.eu.sparkpostmail.com.', 'puku-toolkit' ) ),
			'resend'    => array( 'ad' => 'Resend', 'grup' => 'servis', 'host' => 'smtp.resend.com', 'port' => 465, 'sifreleme' => 'ssl', 'kullanici' => 'resend', 'not' => __( 'The username is "resend" and the password is the API key.', 'puku-toolkit' ) ),
			'elastic'   => array( 'ad' => 'Elastic Email', 'grup' => 'servis', 'host' => 'smtp.elasticemail.com', 'port' => 2525, 'sifreleme' => 'tls', 'kullanici' => __( 'your account email', 'puku-toolkit' ), 'not' => __( 'The password is the SMTP password created in the Elastic Email dashboard.', 'puku-toolkit' ) ),
		);
	}

	/** İşlem kaydında ayar değişikliklerinin Türkçe gösterimi. */
	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'yontem'      => array( __( 'Sending method', 'puku-toolkit' ), array( 'wp' => __( 'The server\'s own mail', 'puku-toolkit' ), 'smtp' => 'SMTP' ) ),
			'saglayici'   => array(
				__( 'Preset', 'puku-toolkit' ),
				function ( $v ) {
					$s = Erinay_Mail::saglayicilar();
					return isset( $s[ $v ] ) ? $s[ $v ]['ad'] : $v;
				},
			),
			'host'        => __( 'SMTP server', 'puku-toolkit' ),
			'port'        => __( 'Port', 'puku-toolkit' ),
			'sifreleme'   => array( __( 'Encryption', 'puku-toolkit' ), array( 'yok' => __( 'None', 'puku-toolkit' ), 'ssl' => 'SSL', 'tls' => 'TLS' ) ),
			'dogrulama'   => array( __( 'Authentication', 'puku-toolkit' ), 'acik' ),
			'kullanici'   => __( 'Username', 'puku-toolkit' ),
			'sifre'       => __( 'Password', 'puku-toolkit' ),
			'gonderen'    => __( 'From address', 'puku-toolkit' ),
			'gonderen_ad' => __( 'From name', 'puku-toolkit' ),
			'zorla'       => array( __( 'This address on all emails', 'puku-toolkit' ), 'acik' ),
			'zorla_ad'    => array( __( 'This name on all emails', 'puku-toolkit' ), 'acik' ),
			'kayit'       => array( __( 'Email log', 'puku-toolkit' ), 'acik' ),
			'icerik'      => array( __( 'Save email content', 'puku-toolkit' ), 'acik' ),
			'gun'         => array( __( 'Log retention', 'puku-toolkit' ), 'gun' ),
		);
		return $l;
	}

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		Erinay_Mail_Kayit::baslat();
		Erinay_Mail_Sayfa::baslat();
		add_action( 'erinay_modul_acildi_mail-smtp', array( __CLASS__, 'ilk_kurulum' ) );
		add_filter( 'pre_wp_mail', array( __CLASS__, 'mail_kapaliysa_durdur' ), 99, 2 );
		add_action( 'phpmailer_init', array( __CLASS__, 'phpmailer' ), 20 );
		add_filter( 'wp_mail_from', array( __CLASS__, 'gonderen' ), 99 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'gonderen_ad' ), 99 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'test_hatasi' ) );
	}

	public static function ilk_kurulum() {
		if ( false === get_option( self::SECENEK, false ) ) {
			add_option( self::SECENEK, self::varsayilan(), '', true );
		}
		Erinay_Mail_Kayit::tablo_kur();
	}

	/* ---------- Şifre saklama ---------- */

	private static function anahtar() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|erinay-mail', true );
	}

	/*
	 * SMTP şifresi AES-256-CBC ile şifrelenip saklanır (anahtar WordPress tuzlarından türetilir). base64 yalnız şifreli
	 * ikili veriyi veritabanına metin olarak yazmak içindir (kod gizleme değil).
	 */
	// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- yukarıdaki açıklama
	public static function sifrele( $duz ) {
		if ( '' === (string) $duz ) {
			return '';
		}
		if ( function_exists( 'openssl_encrypt' ) ) {
			$iv = random_bytes( 16 );
			$c  = openssl_encrypt( $duz, 'aes-256-cbc', self::anahtar(), OPENSSL_RAW_DATA, $iv );
			return 'enc1:' . base64_encode( $iv . $c );
		}
		return 'b64:' . base64_encode( $duz );
	}

	/** @return string|false Çözülemezse false (ör. wp-config anahtarları değişti). */
	public static function coz( $kayitli ) {
		if ( '' === (string) $kayitli ) {
			return '';
		}
		if ( 0 === strpos( $kayitli, 'enc1:' ) && function_exists( 'openssl_decrypt' ) ) {
			$ham = base64_decode( substr( $kayitli, 5 ), true );
			if ( false === $ham || strlen( $ham ) < 17 ) {
				return false;
			}
			return openssl_decrypt( substr( $ham, 16 ), 'aes-256-cbc', self::anahtar(), OPENSSL_RAW_DATA, substr( $ham, 0, 16 ) );
		}
		if ( 0 === strpos( $kayitli, 'b64:' ) ) {
			return base64_decode( substr( $kayitli, 4 ), true );
		}
		return false;
	}
	// phpcs:enable

	public static function sifre_wp_config() {
		return defined( 'ERINAY_SMTP_SIFRE' ) && '' !== (string) ERINAY_SMTP_SIFRE;
	}

	public static function sifre() {
		if ( self::sifre_wp_config() ) {
			return (string) ERINAY_SMTP_SIFRE;
		}
		return self::coz( self::ayar( 'sifre' ) );
	}

	/* ---------- Gönderim ---------- */

	/** Sunucuda mail() kapalıyken kaydedilen hata (sabitte __() olmaz). */
	public static function mail_kapali() {
		return __( 'The PHP mail() function is disabled on the server and SMTP is not set up; the email was not sent.', 'puku-toolkit' );
	}

	/** SMTP kullanılıyor mu (bu modülün ayarıyla). */
	public static function smtp_hazir() {
		$a = self::ayar();
		return 'smtp' === $a['yontem'] && '' !== trim( (string) $a['host'] );
	}

	/**
	 * Hosting mail() fonksiyonunu kapatmışsa WordPress maili göndermeye çalışınca sayfa çöker
	 * (PHP 8'de kapalı fonksiyon Error fırlatır, wp_mail bunu yakalamaz). Böyle bir durumda maili
	 * hiç denemeden "gönderilemedi" say. Başka bir kod phpmailer_init ile kendi gönderim yolunu
	 * kuruyorsa karışmayız.
	 */
	public static function mail_kapaliysa_durdur( $sonuc, $atts ) {
		if ( null !== $sonuc || function_exists( 'mail' ) || self::smtp_hazir() || self::baska_gonderici_var() ) {
			return $sonuc;
		}
		// WordPress'in kendi 'mail gönderilemedi' kancası (wp_mail() de aynısını çağırır); Mail kaydı ve diğer eklentiler hatayı görsün.
		do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', self::mail_kapali(), (array) $atts ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress çekirdek kancası
		return false;
	}

	/** phpmailer_init'e Erinay dışında bağlanan biri var mı (ör. başka bir SMTP eklentisi, tema kodu). */
	private static function baska_gonderici_var() {
		global $wp_filter;
		if ( empty( $wp_filter['phpmailer_init'] ) ) {
			return false;
		}
		foreach ( $wp_filter['phpmailer_init']->callbacks as $liste ) {
			foreach ( $liste as $c ) {
				$f = $c['function'];
				$sinif = is_array( $f ) ? ( is_object( $f[0] ) ? get_class( $f[0] ) : (string) $f[0] ) : '';
				if ( 0 !== strpos( $sinif, 'Erinay_Mail' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	public static function phpmailer( $m ) {
		$a = self::ayar();

		if ( 'smtp' === $a['yontem'] && $a['host'] ) {
			$m->isSMTP();
			$m->Host       = $a['host'];
			$m->Port       = (int) $a['port'];
			$m->Timeout    = 15;
			$m->SMTPSecure = 'yok' === $a['sifreleme'] ? '' : $a['sifreleme'];
			if ( 'yok' === $a['sifreleme'] ) {
				$m->SMTPAutoTLS = false;
			}
			$m->SMTPAuth = (bool) $a['dogrulama'];
			if ( $a['dogrulama'] ) {
				$m->Username = $a['kullanici'];
				$sifre       = self::sifre();
				$m->Password = false === $sifre ? '' : $sifre;
			}
		}

		// Dönüş adresi gönderenle aynı olsun (SPF uyumu).
		if ( $a['gonderen'] && is_email( $a['gonderen'] ) && $a['zorla'] ) {
			$m->Sender = $a['gonderen'];
		}

		if ( self::$test ) {
			$m->SMTPDebug   = 2;
			$m->Debugoutput = array( __CLASS__, 'test_gunlugu' );
		}
	}

	public static function gonderen( $adres ) {
		$a = self::ayar();
		if ( ! $a['gonderen'] || ! is_email( $a['gonderen'] ) ) {
			return $adres;
		}
		// Zorla kapalıysa yalnızca WordPress'in varsayılan "wordpress@" adresini değiştir.
		if ( $a['zorla'] || 0 === strpos( (string) $adres, 'wordpress@' ) ) {
			return $a['gonderen'];
		}
		return $adres;
	}

	public static function gonderen_ad( $ad ) {
		$a = self::ayar();
		if ( '' === trim( (string) $a['gonderen_ad'] ) ) {
			return $ad;
		}
		if ( $a['zorla_ad'] || 'WordPress' === $ad ) {
			return $a['gonderen_ad'];
		}
		return $ad;
	}

	/* ---------- Test maili ---------- */

	/** SMTP konuşmasını toplar; şifre ve mail içeriği gizlenir. */
	public static function test_gunlugu( $satir, $seviye = 0 ) {
		$giden = __( 'Site → Server:', 'puku-toolkit' ) . ' ';
		$gelen = __( 'Server → Site:', 'puku-toolkit' ) . ' ';
		$gizli = __( '[hidden]', 'puku-toolkit' );
		foreach ( preg_split( '/\r?\n/', trim( (string) $satir ) ) as $s ) {
			if ( '' === trim( $s ) ) {
				continue;
			}
			if ( preg_match( '/^CLIENT -> SERVER:\s*(.*)$/', $s, $e ) ) {
				$k = $e[1];
				if ( preg_match( '/^(EHLO|HELO|MAIL FROM|RCPT TO|DATA|QUIT|STARTTLS|RSET)\b/i', $k ) ) {
					$s = $giden . $k;
				} elseif ( preg_match( '/^AUTH\s+(\w+)/i', $k, $y ) ) {
					$s = $giden . 'AUTH ' . strtoupper( $y[1] ) . ' ' . $gizli;
				} else {
					$s = $giden . $gizli;
				}
			} elseif ( preg_match( '/^SERVER -> CLIENT:\s*(.*)$/', $s, $e ) ) {
				$s = $gelen . $e[1];
			}
			$son = end( self::$test_gunluk );
			if ( $giden . $gizli === $s && $son === $s ) {
				continue;
			}
			self::$test_gunluk[] = mb_substr( $s, 0, 300 );
		}
	}

	public static function test_hatasi( $hata ) {
		if ( self::$test && is_wp_error( $hata ) ) {
			self::$test_hata = $hata->get_error_message();
		}
	}

	/** @return array{basarili:bool,mesaj:string,aciklama:string,gunluk:string[]} */
	public static function test_gonder( $adres ) {
		self::$test        = true;
		self::$test_gunluk = array();
		self::$test_hata   = '';

		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$a     = self::ayar();
		$yol   = 'smtp' === $a['yontem'] ? esc_html( $a['host'] . ':' . $a['port'] ) : esc_html__( 'WordPress default (the server\'s mail function)', 'puku-toolkit' );
		$govde = '<!doctype html><html><body style="margin:0;padding:32px 16px;background:#f4f4f5;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#111">'
			. '<div style="max-width:520px;margin:0 auto;background:#fff;border-radius:14px;padding:32px;border:1px solid #e4e4e7">'
			. '<div style="font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#71717a">' . esc_html( $site ) . '</div>'
			. '<h1 style="font-size:24px;margin:10px 0 12px">' . esc_html__( 'The test email arrived ✓', 'puku-toolkit' ) . '</h1>'
			. '<p style="font-size:15px;line-height:1.6;color:#3f3f46;margin:0 0 20px">' . esc_html__( 'If you can see this email, your site\'s mail settings work. If it landed in spam, check the domain settings (SPF/DKIM) of the from address.', 'puku-toolkit' ) . '</p>'
			. '<table style="font-size:13px;color:#52525b;border-collapse:collapse">'
			. '<tr><td style="padding:3px 16px 3px 0">' . esc_html__( 'Sending method', 'puku-toolkit' ) . '</td><td><strong>' . $yol . '</strong></td></tr>'
			. '<tr><td style="padding:3px 16px 3px 0">' . esc_html__( 'Time', 'puku-toolkit' ) . '</td><td><strong>' . esc_html( wp_date( 'j F Y, H:i' ) ) . '</strong></td></tr>'
			. '</table></div>'
			. '<p style="text-align:center;font-size:12px;color:#a1a1aa;margin-top:18px">' . esc_html__( 'Puku · Mail module', 'puku-toolkit' ) . '</p>'
			. '</body></html>';

		$sonuc = wp_mail( $adres, sprintf( /* translators: %s: site name */ __( '[%s] Test email', 'puku-toolkit' ), $site ), $govde, array( 'Content-Type: text/html; charset=UTF-8' ) );

		self::$test = false;
		$mesaj      = $sonuc ? '' : ( self::$test_hata ? self::$test_hata : __( 'The email could not be sent.', 'puku-toolkit' ) );
		// Sunucunun verdiği son hata satırı (ör. "535 Username and Password not accepted") en açıklayıcı bilgidir.
		if ( ! $sonuc ) {
			$gelen = preg_quote( __( 'Server → Site:', 'puku-toolkit' ), '/' );
			foreach ( array_reverse( self::$test_gunluk ) as $s ) {
				if ( preg_match( '/^' . $gelen . ' ([45]\d\d[ -].*)$/u', $s, $e ) ) {
					/* translators: %s: server error line */
					$mesaj .= ' — ' . sprintf( __( 'Server: %s', 'puku-toolkit' ), $e[1] );
					break;
				}
			}
		}
		return array(
			'basarili' => (bool) $sonuc,
			'mesaj'    => $mesaj,
			'aciklama' => $sonuc ? '' : self::hata_acikla( $mesaj ),
			'gunluk'   => self::$test_gunluk,
		);
	}

	/** Sunucunun İngilizce hata mesajını sade Türkçe açıklamaya çevirir. */
	public static function hata_acikla( $hata ) {
		$h = mb_strtolower( (string) $hata, 'UTF-8' );
		$kapali  = __( 'Your host has disabled the server\'s own mail sending. Enter SMTP details in the Settings tab (hosting mail or an account such as Gmail).', 'puku-toolkit' );
		$sifre   = __( 'The username or password was not accepted. Gmail, Outlook and Yandex need an "app password" instead of your normal password.', 'puku-toolkit' );
		$sifre2  = __( 'The username or password was not accepted.', 'puku-toolkit' );
		$baglan  = __( 'Could not connect to the mail server. Check the server name and port; some hosts block ports 587 and 465 (try port 2525 or the hosting mail).', 'puku-toolkit' );
		$baglan2 = __( 'Could not connect to the mail server. Check the server name and port.', 'puku-toolkit' );
		$adres   = __( 'The recipient or from address is invalid.', 'puku-toolkit' );
		$gonder  = __( 'The server did not accept the from address. The from address must be the same as the account you log in with.', 'puku-toolkit' );
		$veri    = __( 'The server did not accept the email. The sending limit may be reached or the content may be blocked.', 'puku-toolkit' );
		$fonk    = __( 'The server\'s own mail function does not work. You need to send with SMTP.', 'puku-toolkit' );
		$ad      = __( 'The server name was not found. Check the spelling.', 'puku-toolkit' );
		$kurallar = array(
			mb_strtolower( self::mail_kapali(), 'UTF-8' ) => $kapali,
			'mail() fonksiyonu kapalı'      => $kapali, // eski Türkçe kayıtlar
			'mail() function is disabled'   => $kapali,
			// WordPress, PHPMailer mesajlarını sitenin diline çevirir; Türkçe karşılıklar (arama kalıbı, çevrilmez).
			'kimlik doğrulanamadı'          => $sifre,
			'bağlantı kurulamadı'           => $baglan,
			'connect() fonksiyonu başarısız' => $baglan2,
			'geçersiz e-posta'              => $adres,
			'alıcılara ulaşılamadı'         => __( 'The server did not accept the recipient address.', 'puku-toolkit' ),
			'gönderme başarısız'            => $gonder,
			'veri kabul edilmedi'           => $veri,
			'e-posta fonksiyonu oluşturulamadı' => $fonk,
			'failed to connect'             => $baglan2,
			'could not authenticate'        => $sifre,
			'authentication'                => $sifre2,
			'username and password not accepted' => $sifre2,
			'could not connect to smtp host' => $baglan,
			'smtp connect() failed'         => $baglan,
			'connection refused'            => __( 'The server refused the connection. The port or encryption type may be wrong.', 'puku-toolkit' ),
			'timed out'                     => __( 'No reply from the server (timeout). Your host may block this port for outgoing connections.', 'puku-toolkit' ),
			'getaddrinfo'                   => $ad,
			'php_network_getaddresses'      => $ad,
			'certificate'                   => __( 'The server\'s SSL certificate could not be verified. Write the server name exactly as on the certificate (e.g. for hosting, the server\'s own name instead of mail.yourdomain.com).', 'puku-toolkit' ),
			'ssl'                           => __( 'A secure connection could not be made. Choose SSL for port 465 and TLS for port 587.', 'puku-toolkit' ),
			'invalid address'               => $adres,
			'recipients failed'             => __( 'The server did not accept the recipient address.', 'puku-toolkit' ),
			'from address failed'           => $gonder,
			'sender address rejected'       => $gonder,
			'not verified'                  => __( 'The from address or domain is not verified with the service (e.g. Amazon SES requires a "verified identity").', 'puku-toolkit' ),
			'relay'                         => __( 'The server refused to relay mail to this address. Make sure authentication is on.', 'puku-toolkit' ),
			'could not instantiate mail'    => $fonk,
			'data not accepted'             => $veri,
		);
		foreach ( $kurallar as $aranan => $aciklama ) {
			if ( false !== strpos( $h, $aranan ) ) {
				return $aciklama;
			}
		}
		return __( 'See the technical log below for details.', 'puku-toolkit' );
	}
}

Erinay_Mail::baslat();
