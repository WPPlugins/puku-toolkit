<?php
/**
 * Module Name: Cookie Consent Banner
 * Description: Asks visitors for explicit consent; holds analytics and advertising codes until consent, sends the consent signal to Google and logs consents.
 * Version: 0.1.0
 * Icon: dashicons-privacy
 * Category: guvenlik
 * Replaces: Complianz Pro, CookieYes, Cookiebot
 * Conflicts: complianz-gdpr/complianz-gpdr.php, complianz-gdpr-premium/complianz-gpdr-premium.php, cookie-law-info/cookie-law-info.php, cookie-notice/cookie-notice.php, gdpr-cookie-compliance/moove-gdpr.php, cookiebot/cookiebot.php, real-cookie-banner/index.php, iubenda-cookie-law-solution/iubenda_cookie_solution.php
 * Settings: erinay-cerez
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Cerez {

	const SECENEK       = 'erinay_cerez';
	const TABLO_SECENEK = 'erinay_cerez_tablo';
	const TABLO_SURUM   = '1';
	const CRON          = 'erinay_cerez_temizle';
	const CEREZ         = 'erinay_cerez';
	const SURUM         = '0.1.0';
	const NONCE         = 'erinay_cerez_onizleme';

	/** Önizlemede kullanılan ayarlar (kaydedilmemiş). */
	private static $onizleme = null;

	public static function tablo() {
		global $wpdb;
		return $wpdb->prefix . 'erinay_cerez_kayit';
	}

	public static function sablonlar() {
		return array(
			'serit'   => array( 'ad' => __( 'Bottom strip', 'puku-toolkit' ), 'aciklama' => __( 'Full width and thin at the bottom of the page. The most familiar layout.', 'puku-toolkit' ) ),
			'kose'    => array( 'ad' => __( 'Corner card', 'puku-toolkit' ), 'aciklama' => __( 'A small card at the bottom. The layout that covers the page least.', 'puku-toolkit' ) ),
			'pencere' => array( 'ad' => __( 'Center window', 'puku-toolkit' ), 'aciklama' => __( 'The page is dimmed and the options are on the first screen. The most eye-catching.', 'puku-toolkit' ) ),
		);
	}

	/** Zorunlu dışındaki kategoriler. */
	public static function kategoriler() {
		return array(
			'analiz'  => array( 'ad' => __( 'Analytics', 'puku-toolkit' ), 'aciklama' => __( 'Measures the number of visitors and how the site is used (Google Analytics, Clarity, Hotjar).', 'puku-toolkit' ) ),
			'reklam'  => array( 'ad' => __( 'Advertising', 'puku-toolkit' ), 'aciklama' => __( 'Measures how ads perform and shows ads that suit you (Google Ads, Meta, TikTok).', 'puku-toolkit' ) ),
			'islevsel' => array( 'ad' => __( 'Functional', 'puku-toolkit' ), 'aciklama' => __( 'Runs extra features such as live support, maps and videos.', 'puku-toolkit' ) ),
		);
	}

	public static function varsayilan() {
		return array(
			'sablon'      => 'serit',
			'konum'       => 'sol',
			'renk'        => '#111111',
			'baslik'      => __( 'We use cookies', 'puku-toolkit' ),
			'metin'       => __( 'We ask for your permission to improve the site and measure our ads. Necessary cookies always run.', 'puku-toolkit' ),
			'kabul'       => __( 'Accept', 'puku-toolkit' ),
			'reddet'      => __( 'Reject', 'puku-toolkit' ),
			'ayarlar'     => __( 'Preferences', 'puku-toolkit' ),
			'politika_id' => 0,
			'simge'       => 1,
			'google'      => 'engelle', // engelle | sinyal
			'engelle'     => 1,
			'ek_analiz'   => array(),
			'ek_reklam'   => array(),
			'kayit'       => 1,
			'gun'         => 365,
			'surum'       => 1,
		);
	}

	public static function kayitli() {
		return wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
	}

	public static function ayar( $anahtar = null ) {
		$a = null !== self::$onizleme ? self::$onizleme : self::kayitli();
		return null === $anahtar ? $a : ( isset( $a[ $anahtar ] ) ? $a[ $anahtar ] : null );
	}

	/** Formdan gelen değerleri temizler (kaydetme ve önizleme ortak). */
	/** Girdi okunurken özel temizlenen alanlar: betik kalıbı satırlarında % ve parantez korunur, yalnız etiketler atılır. */
	public static function girdi_turleri() {
		return array( 'ek_analiz' => 'etiketsiz', 'ek_reklam' => 'etiketsiz' );
	}

	public static function temizle( $p ) {
		$v = self::varsayilan();
		$e = self::kayitli();
		$a = $e;

		$a['sablon'] = isset( $p['sablon'] ) && isset( self::sablonlar()[ $p['sablon'] ] ) ? $p['sablon'] : $v['sablon'];
		$a['konum']  = isset( $p['konum'] ) && 'sag' === $p['konum'] ? 'sag' : 'sol';
		$a['renk']   = isset( $p['renk'] ) && sanitize_hex_color( $p['renk'] ) ? sanitize_hex_color( $p['renk'] ) : $v['renk'];
		foreach ( array( 'baslik' => 80, 'metin' => 400, 'kabul' => 30, 'reddet' => 30, 'ayarlar' => 30 ) as $k => $uz ) {
			$a[ $k ] = isset( $p[ $k ] ) && '' !== trim( (string) $p[ $k ] ) ? mb_substr( sanitize_text_field( $p[ $k ] ), 0, $uz ) : $v[ $k ];
		}
		$a['politika_id'] = isset( $p['politika_id'] ) ? absint( $p['politika_id'] ) : 0;
		$a['simge']       = empty( $p['simge'] ) ? 0 : 1;
		$a['google']      = isset( $p['google'] ) && 'sinyal' === $p['google'] ? 'sinyal' : 'engelle';
		$a['engelle']     = empty( $p['engelle'] ) ? 0 : 1;
		foreach ( array( 'ek_analiz', 'ek_reklam' ) as $k ) {
			$satir   = isset( $p[ $k ] ) ? preg_split( '/[\r\n]+/', (string) $p[ $k ] ) : array();
			$a[ $k ] = array_slice( array_values( array_unique( array_filter( array_map( function ( $s ) {
				return mb_substr( trim( wp_strip_all_tags( $s ) ), 0, 120 );
			}, $satir ), function ( $s ) {
				return mb_strlen( $s ) >= 4;
			} ) ) ), 0, 30 );
		}
		$a['kayit'] = empty( $p['kayit'] ) ? 0 : 1;
		$a['gun']   = isset( $p['gun'] ) && in_array( (int) $p['gun'], array( 30, 180, 365, 730, 0 ), true ) ? (int) $p['gun'] : 365;
		$a['surum'] = max( 1, (int) $e['surum'] );
		return $a;
	}

	/* ---------- Kurulum ---------- */

	public static function baslat() {
		if ( get_option( self::TABLO_SECENEK ) !== self::TABLO_SURUM ) {
			self::tablo_kur();
		}
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_islem_izlenen_ayarlar', array( __CLASS__, 'izlenen' ) );
		add_action( 'erinay_modul_acildi_kvkk-cerez', array( __CLASS__, 'ilk_kurulum' ) );
		add_action( 'erinay_modul_kapandi_kvkk-cerez', array( __CLASS__, 'cron_kaldir' ) );
		add_action( self::CRON, array( __CLASS__, 'temizle_kayit' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}

		add_action( 'init', array( __CLASS__, 'onizleme_hazirla' ) );
		add_action( 'wp_head', array( __CLASS__, 'google_varsayilan' ), -1000 );
		add_action( 'template_redirect', array( __CLASS__, 'tampon_ac' ), 9999 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'wp_footer', array( __CLASS__, 'cikti' ), 5 );
		add_action( 'rest_api_init', array( __CLASS__, 'rota' ) );
		Erinay_Cerez_Sayfa::baslat();
	}

	public static function tablo_kur() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::tablo() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				zaman datetime NOT NULL,
				kimlik char(16) NOT NULL DEFAULT '',
				secim varchar(40) NOT NULL DEFAULT '',
				durum varchar(10) NOT NULL DEFAULT '',
				surum smallint(5) unsigned NOT NULL DEFAULT 1,
				ip varchar(45) NOT NULL DEFAULT '',
				adres varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY zaman (zaman),
				KEY kimlik (kimlik)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( self::TABLO_SECENEK, self::TABLO_SURUM, true );
	}

	public static function cron_kaldir() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/** İlk açılışta çerez politikası taslağı oluşturur (yayınlamaz). */
	public static function ilk_kurulum() {
		$a = self::kayitli();
		if ( $a['politika_id'] && get_post( $a['politika_id'] ) ) {
			return;
		}
		$ad   = __( 'Cookie Policy', 'puku-toolkit' );
		$yol  = sanitize_title( $ad );
		$var  = get_page_by_path( $yol, OBJECT, 'page' );
		if ( $var && 'page' === $var->post_type ) {
			$a['politika_id'] = (int) $var->ID;
		} else {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $ad,
					'post_name'    => $yol,
					'post_content' => self::politika_metni(),
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$a['politika_id'] = (int) $id;
			}
		}
		update_option( self::SECENEK, $a, true );
	}

	/** Çerez politikası taslağı: site bilgileriyle doldurulur, kullanıcı okuyup yayınlar. */
	public static function politika_metni() {
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$adres = home_url( '/' );
		$mail  = get_option( 'admin_email' );
		$tarih = wp_date( 'j F Y' );
		$p     = function ( $m ) {
			return "<!-- wp:paragraph -->\n<p>" . $m . "</p>\n<!-- /wp:paragraph -->\n\n";
		};
		$h     = function ( $m ) {
			return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $m . "</h2>\n<!-- /wp:heading -->\n\n";
		};
		$l     = function ( $ogeler ) {
			$o = '';
			foreach ( $ogeler as $x ) {
				$o .= "<!-- wp:list-item -->\n<li>" . $x . "</li>\n<!-- /wp:list-item -->\n";
			}
			return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $o . "</ul>\n<!-- /wp:list -->\n\n";
		};
		$k = array( __( '<strong>Necessary cookies:</strong> Required for the site to work, for its security and to remember your preferences. Your consent is not asked and they cannot be turned off.', 'puku-toolkit' ) );
		foreach ( self::kategoriler() as $x ) {
			/* translators: %s: cookie category name */
			$k[] = '<strong>' . sprintf( __( '%s cookies:', 'puku-toolkit' ), $x['ad'] ) . '</strong> ' . $x['aciklama'] . ' ' . __( 'They only run if you give consent.', 'puku-toolkit' );
		}
		/* translators: %s: date */
		return $p( '<em>' . sprintf( __( 'Last updated: %s. This text was created by Puku as a draft; before publishing, edit it to match the services you actually use on your site and have a lawyer check it if needed.', 'puku-toolkit' ), $tarih ) . '</em>' )
			/* translators: 1: site name, 2: site address */
			. $p( sprintf( __( 'This Cookie Policy has been prepared to inform you, under the applicable data protection laws, about the cookies used on the %1$s (%2$s) website.', 'puku-toolkit' ), esc_html( $site ), esc_url( $adres ) ) )
			. $h( __( 'What is a cookie?', 'puku-toolkit' ) )
			. $p( __( 'Cookies are small text files saved in your browser when you visit a website. They help the site recognize you on your next visit, remember your preferences and measure how the site is used.', 'puku-toolkit' ) )
			. $h( __( 'Which cookies do we use?', 'puku-toolkit' ) )
			. $l( $k )
			. $h( __( 'How can you manage your consent?', 'puku-toolkit' ) )
			. $p( __( 'On your first visit you can accept, reject or choose cookies by category in the cookie banner. You can change your choice at any time with the cookie icon in the corner of the page. You can also delete or block cookies in your browser settings; in that case some parts of the site may not work properly.', 'puku-toolkit' ) )
			. $h( __( 'International transfers', 'puku-toolkit' ) )
			. $p( __( 'The servers of analytics and advertising providers (e.g. Google, Meta) may be located abroad. These cookies only run with your explicit consent, and your consent also covers the transfer of data abroad.', 'puku-toolkit' ) )
			. $h( __( 'Your rights and contact', 'puku-toolkit' ) )
			/* translators: %s: email link */
			. $p( sprintf( __( 'You can send requests about your rights regarding your personal data to %s.', 'puku-toolkit' ), '<a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a>' ) );
	}

	/** İşlem kaydında bu ayarın adı ve alanları. */
	public static function izlenen( $l ) {
		$l[ self::SECENEK ] = __( 'Cookie banner settings', 'puku-toolkit' );
		return $l;
	}

	public static function alan_adlari( $l ) {
		$sablon = array();
		foreach ( self::sablonlar() as $k => $s ) {
			$sablon[ $k ] = $s['ad'];
		}
		$l[ self::SECENEK ] = array(
			'sablon'      => array( __( 'Design', 'puku-toolkit' ), $sablon ),
			'konum'       => array( __( 'Position', 'puku-toolkit' ), array( 'sol' => __( 'Left', 'puku-toolkit' ), 'sag' => __( 'Right', 'puku-toolkit' ) ) ),
			'renk'        => __( 'Color', 'puku-toolkit' ),
			'baslik'      => __( 'Title', 'puku-toolkit' ),
			'metin'       => __( 'Description', 'puku-toolkit' ),
			'kabul'       => __( 'Accept button', 'puku-toolkit' ),
			'reddet'      => __( 'Reject button', 'puku-toolkit' ),
			'ayarlar'     => __( 'Preferences button', 'puku-toolkit' ),
			'politika_id' => array( __( 'Cookie policy page', 'puku-toolkit' ), array( 'Erinay_Islem', 'icerik_adlari' ) ),
			'simge'       => array( __( 'Cookie icon in the corner', 'puku-toolkit' ), 'acik' ),
			'google'      => array( __( 'Google codes', 'puku-toolkit' ), array( 'engelle' => __( 'Not loaded until consent', 'puku-toolkit' ), 'sinyal' => __( 'Loaded, follows the consent signal', 'puku-toolkit' ) ) ),
			'engelle'     => array( __( 'Hold known codes until consent', 'puku-toolkit' ), 'acik' ),
			'ek_analiz'   => __( 'Extra analytics codes', 'puku-toolkit' ),
			'ek_reklam'   => __( 'Extra advertising codes', 'puku-toolkit' ),
			'kayit'       => array( __( 'Consent log', 'puku-toolkit' ), 'acik' ),
			'gun'         => array( __( 'Consent log retention', 'puku-toolkit' ), 'gun' ),
			/* translators: %s: consent version number */
			'surum'       => array( __( 'Consent version', 'puku-toolkit' ), __( 'version %s', 'puku-toolkit' ) ),
		);
		return $l;
	}

	/* ---------- Kod engelleme ---------- */

	/**
	 * Tanınan kodlar: ad, kategori, adres veya satır içi kod parçaları.
	 * Google kodları ayrı tutulur; "sinyal" seçiliyse bekletilmez.
	 */
	public static function bilinenler() {
		$l = array(
			array( 'Google Analytics', 'analiz', array( 'googletagmanager.com/gtag/js', 'google-analytics.com/analytics.js', 'google-analytics.com/ga.js' ), true ),
			array( 'Google Tag Manager', 'analiz', array( 'googletagmanager.com/gtm.js' ), true ),
			array( 'Google Ads', 'reklam', array( 'googleadservices.com', 'googlesyndication.com', 'doubleclick.net' ), true ),
			array( 'Microsoft Clarity', 'analiz', array( 'clarity.ms', 'window, document, "clarity"', "(window, document, 'clarity'" ), false ),
			array( 'Hotjar', 'analiz', array( 'static.hotjar.com', 'hotjar.com/c/hotjar' ), false ),
			array( 'Yandex Metrica', 'analiz', array( 'mc.yandex.ru', 'mc.yandex.com' ), false ),
			array( 'Meta Pixel', 'reklam', array( 'connect.facebook.net', 'fbq(' ), false ),
			array( 'TikTok Pixel', 'reklam', array( 'analytics.tiktok.com', 'ttq.load' ), false ),
			array( 'LinkedIn Insight', 'reklam', array( 'snap.licdn.com', '_linkedin_partner_id' ), false ),
			array( 'X (Twitter) Pixel', 'reklam', array( 'static.ads-twitter.com', 'twq(' ), false ),
			array( 'Pinterest Tag', 'reklam', array( 's.pinimg.com/ct/core.js', 'pintrk(' ), false ),
			array( 'Snapchat Pixel', 'reklam', array( 'sc-static.net/scevent', 'snaptr(' ), false ),
		);
		return (array) apply_filters( 'erinay_cerez_bilinenler', $l );
	}

	/** Bu istekte geçerli desenler: desen => kategori. */
	private static function desenler() {
		$a = self::ayar();
		$d = array();
		if ( $a['engelle'] ) {
			foreach ( self::bilinenler() as $b ) {
				if ( ! empty( $b[3] ) && 'sinyal' === $a['google'] ) {
					continue;
				}
				foreach ( $b[2] as $x ) {
					$d[ $x ] = $b[1];
				}
			}
		} elseif ( 'engelle' === $a['google'] ) {
			foreach ( self::bilinenler() as $b ) {
				if ( ! empty( $b[3] ) ) {
					foreach ( $b[2] as $x ) {
						$d[ $x ] = $b[1];
					}
				}
			}
		}
		foreach ( (array) $a['ek_analiz'] as $x ) {
			$d[ $x ] = 'analiz';
		}
		foreach ( (array) $a['ek_reklam'] as $x ) {
			$d[ $x ] = 'reklam';
		}
		return $d;
	}

	/** Bant bu istekte çıkacak mı (Kod Ekleme modülü de kullanır). */
	public static function sitede_mi() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_embed() || is_robots() ) {
			return false;
		}
		// Sayfa düzenleyicilerin önizlemesinde bant çıkmasın.
		foreach ( array( 'elementor-preview', 'fl_builder', 'et_fb', 'ct_builder', 'bricks', 'customize_changeset_uuid' ) as $k ) {
			if ( Erinay_Yardim::sorgu_var( $k ) ) {
				return false;
			}
		}
		return (bool) apply_filters( 'erinay_cerez_goster', true );
	}

	/**
	 * Sayfa çıktısını tarar. WordPress 6.9+ şablon tamponu kullanılır (açıp kapatmayı çekirdek yönetir).
	 * Daha eski sürümlerde tampon açılmaz: Kod Ekleme kodları yine onayı bekler, başka eklentilerin kodları beklemez.
	 */
	public static function tampon_ac() {
		if ( ! function_exists( 'wp_start_template_enhancement_output_buffer' ) || ! self::sitede_mi() || ! self::desenler() ) {
			return;
		}
		add_filter( 'wp_template_enhancement_output_buffer', array( __CLASS__, 'tampon_isle' ) );
	}

	/** Sayfa çıktısındaki tanınan kodları onay gelene kadar çalışmaz hale getirir. */
	public static function tampon_isle( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<script' ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$desen = self::desenler();
		$yeni  = preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script>#is',
			function ( $m ) use ( $desen ) {
				$attr = $m[1];
				if ( false !== stripos( $attr, 'data-erinay-cerez' ) ) {
					return $m[0];
				}
				// Yalnızca çalıştırılabilir kodlar (JSON, şablon vb. değil).
				if ( preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $attr, $t ) && ! preg_match( '#^(text/javascript|application/javascript|module)$#i', $t[1] ) ) {
					return $m[0];
				}
				$src = preg_match( '#\bsrc\s*=\s*["\']([^"\']+)#i', $attr, $s ) ? $s[1] : '';
				$bak = '' !== $src ? $src : $m[2];
				foreach ( $desen as $parca => $kat ) {
					if ( false !== stripos( $bak, $parca ) ) {
						$attr = preg_replace( '#\btype\s*=\s*["\']?[^"\'\s>]+["\']?#i', '', $attr );
						$tur  = preg_match( '#^module$#i', isset( $t[1] ) ? $t[1] : '' ) ? ' data-erinay-tur="module"' : '';
						return '<script type="text/plain" data-erinay-cerez="' . esc_attr( $kat ) . '"' . $tur . $attr . '>' . $m[2] . '</script>';
					}
				}
				return $m[0];
			},
			$html
		);
		// Tarama yarıda kalırsa (PCRE sınırı: çok büyük satır içi betik ya da JSON) preg_replace_callback null döner.
		// Eskiden (string) null = '' döndürülüyor ve ziyaretçi bomboş sayfa görüyordu. Sayfa olduğu gibi gösterilir
		// (o istekte kodlar bekletilmez; Google için Consent Mode varsayılanı "reddedildi" olarak yine geçerlidir).
		return is_string( $yeni ) ? $yeni : $html;
	}

	/** Google Consent Mode v2: varsayılan "reddedildi", kayıtlı onay varsa hemen güncellenir. */
	public static function google_varsayilan() {
		if ( ! self::sitede_mi() ) {
			return;
		}
		$c = self::CEREZ;
		$s = (int) self::ayar( 'surum' );
		// Başlığın en başında, her Google kodundan önce çalışmalı; bu yüzden çekirdeğin satır içi betik işleviyle basılır.
		wp_print_inline_script_tag(
			"window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}"
			. "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'granted',security_storage:'granted',wait_for_update:500});"
			. "gtag('set','ads_data_redaction',true);gtag('set','url_passthrough',true);"
			. "(function(){var m=document.cookie.match(/(?:^|; )" . esc_js( $c ) . "=([^;]*)/);if(!m)return;var o={};decodeURIComponent(m[1]).split('|').forEach(function(p){var x=p.split(':');o[x[0]]=x[1];});"
			. "if(+o.s!==" . (int) $s . ")return;var a=o.a==='1'?'granted':'denied',r=o.r==='1'?'granted':'denied';"
			. "gtag('consent','update',{analytics_storage:a,ad_storage:r,ad_user_data:r,ad_personalization:r});})();",
			array( 'data-erinay-cerez' => 'muaf' )
		);
	}

	/* ---------- Bant ---------- */

	public static function onizleme_hazirla() {
		if ( ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) ) ) {
			self::$onizleme = self::temizle( Erinay_Yardim::girdi( 'get', self::girdi_turleri() ) );
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	public static function dosyalar() {
		if ( ! self::sitede_mi() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		$v   = self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/cerez.js' );
		wp_enqueue_style( 'erinay-cerez', $url . 'cerez.css', array(), self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/cerez.css' ) );
		wp_enqueue_script( 'erinay-cerez', $url . 'cerez.js', array(), $v, array( 'in_footer' => true ) );
		$a = self::ayar();
		wp_localize_script(
			'erinay-cerez',
			'erinayCerez',
			array(
				'cerez'    => self::CEREZ,
				'surum'    => (int) $a['surum'],
				'gun'      => 180,
				'kayit'    => $a['kayit'] ? esc_url_raw( rest_url( 'erinay/v1/cerez' ) ) : '',
				'onizleme' => null !== self::$onizleme ? 1 : 0,
			)
		);
	}

	/** Düğmeyi basar: sınıf ve eylem esc_attr, yazı esc_html. */
	private static function dugme( $sinif, $eylem, $yazi ) {
		echo '<button type="button" class="eck-d ' . esc_attr( $sinif ) . '" data-eck="' . esc_attr( $eylem ) . '">' . esc_html( $yazi ) . '</button>';
	}

	/** Kategori listesinde izin verilen etiketler (parçalar üretilirken esc_html / esc_attr ile kaçışlanır). */
	private static function liste_izinli() {
		return array(
			'ul'     => array( 'class' => true ),
			'li'     => array(),
			'span'   => array( 'class' => true ),
			'small'  => array(),
			'label'  => array( 'for' => true ),
			'input'  => array( 'type' => true, 'role' => true, 'class' => true, 'id' => true, 'data-kat' => true ),
		);
	}

	/** Kategori seçim listesi (tercihler ekranı ve ortada pencere). */
	private static function kategori_listesi() {
		$o = '<ul class="eck-kat">';
		$o .= '<li><span class="eck-kat-ad">' . esc_html__( 'Necessary', 'puku-toolkit' ) . '<small>' . esc_html__( 'Required for the site to work and stay secure.', 'puku-toolkit' ) . '</small></span><span class="eck-hep">' . esc_html__( 'Always on', 'puku-toolkit' ) . '</span></li>';
		foreach ( self::kategoriler() as $k => $x ) {
			$o .= '<li><label for="eck-' . esc_attr( $k ) . '"><span class="eck-kat-ad">' . esc_html( $x['ad'] ) . '<small>' . esc_html( $x['aciklama'] ) . '</small></span>'
				. '<input type="checkbox" role="switch" class="eck-anahtar" id="eck-' . esc_attr( $k ) . '" data-kat="' . esc_attr( $k ) . '"></label></li>';
		}
		return $o . '</ul>';
	}

	public static function cikti() {
		if ( ! self::sitede_mi() ) {
			return;
		}
		$a      = self::ayar();
		$sablon = $a['sablon'];
		$link   = '';
		if ( $a['politika_id'] && 'publish' === get_post_status( $a['politika_id'] ) ) {
			$link = (string) get_permalink( $a['politika_id'] );
		} elseif ( null !== self::$onizleme ) {
			$link = '#';
		}
		$stil = '--eck-renk:' . $a['renk'] . ';';
		?>
		<div id="erinay-cerez" class="eck eck-<?php echo esc_attr( $sablon ); ?> eck-<?php echo esc_attr( $a['konum'] ); ?>" style="<?php echo esc_attr( $stil ); ?>" hidden>
			<?php if ( 'pencere' === $sablon ) : ?><div class="eck-perde"></div><?php endif; ?>
			<div class="eck-kutu" role="dialog" aria-modal="<?php echo 'pencere' === $sablon ? 'true' : 'false'; ?>" aria-labelledby="eck-baslik" aria-describedby="eck-metin">
				<div class="eck-ana">
					<p class="eck-baslik" id="eck-baslik"><?php echo esc_html( $a['baslik'] ); ?></p>
					<p class="eck-metin" id="eck-metin"><?php echo esc_html( $a['metin'] ); ?><?php if ( '' !== $link ) : ?> <a class="eck-link" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Cookie policy', 'puku-toolkit' ); ?></a><?php endif; ?></p>
					<?php if ( 'pencere' === $sablon ) : ?>
						<?php echo wp_kses( self::kategori_listesi(), self::liste_izinli() ); ?>
					<?php endif; ?>
				</div>
				<div class="eck-tercih" hidden>
					<p class="eck-baslik"><?php esc_html_e( 'Cookie preferences', 'puku-toolkit' ); ?></p>
					<?php echo wp_kses( self::kategori_listesi(), self::liste_izinli() ); ?>
				</div>
				<div class="eck-dugmeler">
					<?php
					if ( 'pencere' === $sablon ) {
						self::dugme( 'eck-ikincil', 'reddet', $a['reddet'] );
							self::dugme( 'eck-ikincil', 'kaydet', __( 'Save my choice', 'puku-toolkit' ) );
							self::dugme( 'eck-birincil', 'kabul', $a['kabul'] );
					} else {
						self::dugme( 'eck-ikincil eck-tercih-ac', 'tercih', $a['ayarlar'] );
							self::dugme( 'eck-ikincil eck-tercih-kaydet', 'kaydet', __( 'Save my choice', 'puku-toolkit' ) );
							self::dugme( 'eck-ikincil', 'reddet', $a['reddet'] );
							self::dugme( 'eck-birincil', 'kabul', $a['kabul'] );
					}
					?>
				</div>
			</div>
		</div>
		<?php if ( $a['simge'] ) : ?>
			<button type="button" id="erinay-cerez-simge" class="eck-simge eck-<?php echo esc_attr( $a['konum'] ); ?>" aria-label="<?php esc_attr_e( 'Cookie preferences', 'puku-toolkit' ); ?>" title="<?php esc_attr_e( 'Cookie preferences', 'puku-toolkit' ); ?>" style="<?php echo esc_attr( $stil ); ?>" hidden>
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" d="M12 3a9 9 0 1 0 9 9 3 3 0 0 1-3.5-3A3 3 0 0 1 14 5.5 3 3 0 0 1 12 3z"/><circle cx="8.5" cy="10" r="1.2" fill="currentColor"/><circle cx="10" cy="15.5" r="1.2" fill="currentColor"/><circle cx="15" cy="14.5" r="1.2" fill="currentColor"/></svg>
			</button>
		<?php endif; ?>
		<?php
	}

	/* ---------- Onay kaydı ---------- */

	public static function rota() {
		register_rest_route(
			'erinay/v1',
			'/cerez',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'kaydet' ),
			)
		);
	}

	public static function ip() {
		$ip = class_exists( 'Erinay_Temel_Guvenlik' ) ? Erinay_Temel_Guvenlik::ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		if ( false !== strpos( $ip, ':' ) ) {
			$p = explode( ':', $ip );
			return implode( ':', array_slice( $p, 0, 3 ) ) . '::';
		}
		return preg_replace( '/\.\d+$/', '.0', $ip );
	}

	/** Ziyaretçinin seçimini kaydeder. Herkese açıktır; IP başına saatte 30 kayıt sınırı var. */
	public static function kaydet( $istek ) {
		$a = self::kayitli();
		if ( ! $a['kayit'] ) {
			return array( 'ok' => 0 );
		}
		$ip  = self::ip();
		$say = 'erinay_cerez_s_' . md5( $ip );
		$n   = (int) get_transient( $say );
		if ( $n >= 30 ) {
			return array( 'ok' => 0 );
		}
		set_transient( $say, $n + 1, HOUR_IN_SECONDS );

		$kimlik = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $istek->get_param( 'kimlik' ) ) );
		$kimlik = 16 === strlen( $kimlik ) ? $kimlik : substr( md5( wp_generate_password( 20, false ) ), 0, 16 );
		$secim  = array();
		foreach ( array_keys( self::kategoriler() ) as $k ) {
			if ( '1' === (string) $istek->get_param( $k ) ) {
				$secim[] = $k;
			}
		}
		$durum = ! $secim ? 'ret' : ( count( $secim ) === count( self::kategoriler() ) ? 'kabul' : 'kismi' );
		$adres = (string) wp_parse_url( (string) $istek->get_param( 'adres' ), PHP_URL_PATH );
		global $wpdb;
		$wpdb->insert(
			self::tablo(),
			array(
				'zaman'  => current_time( 'mysql', true ),
				'kimlik' => $kimlik,
				'secim'  => implode( ',', $secim ),
				'durum'  => $durum,
				'surum'  => (int) $a['surum'],
				'ip'     => $ip,
				'adres'  => mb_substr( sanitize_text_field( $adres ), 0, 255 ),
			)
		);
		return array( 'ok' => 1, 'kimlik' => $kimlik );
	}

	public static function temizle_kayit() {
		$gun = (int) self::kayitli()['gun'];
		if ( $gun <= 0 ) {
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE zaman < %s', self::tablo(), gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ) );
	}

	/** Son N gündeki onayların dağılımı. */
	public static function ozet( $gun = 30 ) {
		global $wpdb;
		$s = $wpdb->get_results( $wpdb->prepare( 'SELECT durum, COUNT(*) n FROM %i WHERE zaman >= %s GROUP BY durum', self::tablo(), gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ), ARRAY_A );
		$o = array( 'kabul' => 0, 'kismi' => 0, 'ret' => 0 );
		foreach ( $s as $r ) {
			if ( isset( $o[ $r['durum'] ] ) ) {
				$o[ $r['durum'] ] = (int) $r['n'];
			}
		}
		$o['toplam'] = array_sum( $o );
		return $o;
	}

	public static function liste( $sayfa, $adet ) {
		global $wpdb;
		$t = self::tablo();
		return array(
			'toplam'   => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $t ) ),
			'satirlar' => $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', $t, $adet, ( $sayfa - 1 ) * $adet ), ARRAY_A ),
		);
	}
}

Erinay_Cerez::baslat();
