<?php
/**
 * Module Name: Contact Form
 * Description: Adds a contact form to your site. Messages arrive by email and are kept in the dashboard; spam and bot protection, privacy consent and five ready-made designs.
 * Version: 0.1.0
 * Icon: dashicons-email-alt
 * Category: araclar
 * Replaces: WPForms, Contact Form 7
 * Settings: erinay-form
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Form {

	const SECENEK       = 'erinay_form';
	const TABLO_SECENEK = 'erinay_form_tablo';
	const TABLO_SURUM   = '1';
	const CRON          = 'erinay_form_temizle';
	const SURUM         = '0.1.0';
	const NONCE         = 'erinay_form_onizleme';
	const KOD           = 'puku_form';
	/** IP başına saatte kabul edilen mesaj. */
	const SINIR = 10;
	/** Sayfa açıldıktan sonra bundan kısa sürede (ms) gelen gönderim bot sayılır. */
	const KISA = 2500;
	const EN_COK_ALAN = 20;

	/** Önizleme isteğinde true. */
	private static $onizleme = false;
	/** Aynı sayfadaki form sayısı (benzersiz id için). */
	private static $sayac = 0;

	public static function tablo() {
		global $wpdb;
		return $wpdb->prefix . 'erinay_form_kayit';
	}

	public static function sablonlar() {
		return array(
			'sade'    => array( 'ad' => __( 'Simple', 'puku-toolkit' ), 'aciklama' => __( 'Label on top, thin lines. Fits any theme.', 'puku-toolkit' ) ),
			'kart'    => array( 'ad' => __( 'Card', 'puku-toolkit' ), 'aciklama' => __( 'A white card with a shadow. Stands out on colored sections.', 'puku-toolkit' ) ),
			'koyu'    => array( 'ad' => __( 'Dark', 'puku-toolkit' ), 'aciklama' => __( 'Dark background, light text. For dark pages.', 'puku-toolkit' ) ),
			'cerceve' => array( 'ad' => __( 'Outlined label', 'puku-toolkit' ), 'aciklama' => __( 'The label sits on the box border. Neat and tidy.', 'puku-toolkit' ) ),
			'cumle'   => array( 'ad' => __( 'Sentence', 'puku-toolkit' ), 'aciklama' => __( 'Reads like "Hi, my name is ___". Takes the background color.', 'puku-toolkit' ) ),
		);
	}

	/** Alan türleri ve varsayılan metinleri. Cümlede ___ kutunun yeridir. */
	public static function tipler() {
		return array(
			'ad'      => array( 'ad' => __( 'Full name', 'puku-toolkit' ), 'etiket' => __( 'Your name', 'puku-toolkit' ), 'yer' => __( 'Your first and last name', 'puku-toolkit' ), 'cumle' => __( 'Hi, my name is ___.', 'puku-toolkit' ) ),
			'eposta'  => array( 'ad' => __( 'Email', 'puku-toolkit' ), 'etiket' => __( 'Email', 'puku-toolkit' ), 'yer' => __( 'name@example.com', 'puku-toolkit' ), 'cumle' => __( 'You can reach me at ___.', 'puku-toolkit' ) ),
			'telefon' => array( 'ad' => __( 'Phone', 'puku-toolkit' ), 'etiket' => __( 'Phone', 'puku-toolkit' ), 'yer' => __( '555 123 4567', 'puku-toolkit' ), 'cumle' => __( 'My phone number is ___.', 'puku-toolkit' ) ),
			'konu'    => array( 'ad' => __( 'Short text', 'puku-toolkit' ), 'etiket' => __( 'Subject', 'puku-toolkit' ), 'yer' => __( 'The subject in short', 'puku-toolkit' ), 'cumle' => __( 'The subject is: ___.', 'puku-toolkit' ) ),
			'mesaj'   => array( 'ad' => __( 'Long text (message)', 'puku-toolkit' ), 'etiket' => __( 'Your message', 'puku-toolkit' ), 'yer' => __( 'Write your message', 'puku-toolkit' ), 'cumle' => __( 'In short:', 'puku-toolkit' ) ),
			'liste'   => array( 'ad' => __( 'Dropdown list', 'puku-toolkit' ), 'etiket' => __( 'Choose a subject', 'puku-toolkit' ), 'yer' => __( 'Choose', 'puku-toolkit' ), 'cumle' => __( 'I am writing about ___.', 'puku-toolkit' ) ),
			'onay'    => array( 'ad' => __( 'Checkbox', 'puku-toolkit' ), 'etiket' => __( 'I would like to hear about offers', 'puku-toolkit' ), 'yer' => '', 'cumle' => '' ),
		);
	}

	public static function yeni_alan( $tip, $zorunlu = 0, $genis = 'tam' ) {
		$t = self::tipler()[ $tip ];
		return array(
			'id'      => 'a' . substr( md5( uniqid( '', true ) ), 0, 6 ),
			'tip'     => $tip,
			'etiket'  => $t['etiket'],
			'yer'     => $t['yer'],
			'cumle'   => $t['cumle'],
			'zorunlu' => $zorunlu ? 1 : 0,
			'genis'   => $genis,
			'secenek' => array(),
		);
	}

	public static function varsayilan_form( $ad = '' ) {
		return array(
			'ad'          => '' !== $ad ? $ad : __( 'Contact form', 'puku-toolkit' ),
			'alicilar'    => (string) get_option( 'admin_email' ),
			'konu'        => __( '{site}: new message ({form})', 'puku-toolkit' ),
			'dugme'       => __( 'Send', 'puku-toolkit' ),
			'basari'      => __( 'Thank you, your message has reached us. We will get back to you as soon as possible.', 'puku-toolkit' ),
			'sablon'      => 'sade',
			'renk'        => '#2271b1',
			'kose'        => 8,
			'alanlar'     => array(
				self::yeni_alan( 'ad', 1, 'yarim' ),
				self::yeni_alan( 'eposta', 1, 'yarim' ),
				self::yeni_alan( 'telefon', 0, 'yarim' ),
				self::yeni_alan( 'konu', 0, 'yarim' ),
				self::yeni_alan( 'mesaj', 1, 'tam' ),
			),
			'kvkk'        => 1,
			'kvkk_metin'  => __( 'I have read the [privacy notice] and agree that my details are used to reply to this message.', 'puku-toolkit' ),
			'politika_id' => (int) get_option( 'wp_page_for_privacy_policy' ),
			'bot'         => 1,
			'otomatik'    => 0,
			'oto_konu'    => __( 'We received your message', 'puku-toolkit' ),
			'oto_metin'   => __( "Hello {ad},\n\nYour message has reached us. We will get back to you as soon as possible.\n\n{site}", 'puku-toolkit' ),
		);
	}

	public static function kayitli() {
		$a = get_option( self::SECENEK, array() );
		$a = wp_parse_args( is_array( $a ) ? $a : array(), array( 'formlar' => array(), 'sonraki' => 1, 'gun' => 180 ) );
		if ( ! is_array( $a['formlar'] ) ) {
			$a['formlar'] = array();
		}
		return $a;
	}

	/** Kayıtlı form; yoksa null. Eksik anahtarlar varsayılanla dolar. */
	public static function form( $id ) {
		$a = self::kayitli();
		$id = (int) $id;
		if ( ! isset( $a['formlar'][ $id ] ) || ! is_array( $a['formlar'][ $id ] ) ) {
			return null;
		}
		$v = self::varsayilan_form();
		unset( $v['alanlar'] );
		return wp_parse_args( $a['formlar'][ $id ], $v );
	}

	/** Formdan gelen ayarları temizler (kaydetme ve önizleme ortak). */
	public static function temizle_form( $p, $eski = null ) {
		$v = self::varsayilan_form();
		$f = is_array( $eski ) ? $eski : $v;
		$metin = function ( $k, $uz ) use ( $p, $v ) {
			return isset( $p[ $k ] ) && '' !== trim( (string) $p[ $k ] ) ? mb_substr( sanitize_text_field( (string) $p[ $k ] ), 0, $uz ) : $v[ $k ];
		};
		$f['ad']     = $metin( 'ad', 80 );
		$f['konu']   = $metin( 'konu', 150 );
		$f['dugme']  = $metin( 'dugme', 40 );
		$f['basari'] = isset( $p['basari'] ) && '' !== trim( (string) $p['basari'] ) ? mb_substr( sanitize_textarea_field( (string) $p['basari'] ), 0, 300 ) : $v['basari'];

		$alici = array();
		foreach ( preg_split( '/[\s,;]+/', isset( $p['alicilar'] ) ? (string) $p['alicilar'] : '' ) as $m ) {
			$m = sanitize_email( $m );
			if ( $m && is_email( $m ) && ! in_array( $m, $alici, true ) ) {
				$alici[] = $m;
			}
		}
		$f['alicilar'] = $alici ? implode( ', ', array_slice( $alici, 0, 10 ) ) : (string) get_option( 'admin_email' );

		$f['sablon'] = isset( $p['sablon'] ) && isset( self::sablonlar()[ $p['sablon'] ] ) ? $p['sablon'] : $v['sablon'];
		$f['renk']   = isset( $p['renk'] ) && sanitize_hex_color( $p['renk'] ) ? sanitize_hex_color( $p['renk'] ) : $v['renk'];
		$f['kose']   = isset( $p['kose'] ) ? max( 0, min( 30, (int) $p['kose'] ) ) : $v['kose'];

		$tipler  = self::tipler();
		$alanlar = array();
		$idler   = array();
		// Alan listesi hiç gönderilmediyse (ör. eksik önizleme adresi) kayıtlı alanlar kalır.
		$gelen   = isset( $p['alan'] ) && is_array( $p['alan'] ) ? array_values( $p['alan'] ) : ( isset( $f['alanlar'] ) ? (array) $f['alanlar'] : array() );
		foreach ( $gelen as $a ) {
			if ( ! is_array( $a ) || ! isset( $a['tip'] ) || ! isset( $tipler[ $a['tip'] ] ) ) {
				continue;
			}
			$tip = $a['tip'];
			$id  = isset( $a['id'] ) ? substr( preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $a['id'] ) ), 0, 12 ) : '';
			if ( '' === $id || isset( $idler[ $id ] ) ) {
				$id = 'a' . substr( md5( uniqid( '', true ) ), 0, 6 );
			}
			$idler[ $id ] = 1;
			$secenek      = array();
			if ( 'liste' === $tip && isset( $a['secenek'] ) ) {
				$satir = is_array( $a['secenek'] ) ? $a['secenek'] : preg_split( '/[\r\n]+/', (string) $a['secenek'] );
				foreach ( $satir as $s ) {
					$s = mb_substr( sanitize_text_field( (string) $s ), 0, 100 );
					if ( '' !== $s && ! in_array( $s, $secenek, true ) ) {
						$secenek[] = $s;
					}
				}
				$secenek = array_slice( $secenek, 0, 30 );
			}
			$alanlar[] = array(
				'id'      => $id,
				'tip'     => $tip,
				'etiket'  => isset( $a['etiket'] ) && '' !== trim( (string) $a['etiket'] ) ? mb_substr( sanitize_text_field( (string) $a['etiket'] ), 0, 160 ) : $tipler[ $tip ]['etiket'],
				'yer'     => isset( $a['yer'] ) ? mb_substr( sanitize_text_field( (string) $a['yer'] ), 0, 120 ) : '',
				'cumle'   => isset( $a['cumle'] ) ? mb_substr( sanitize_text_field( (string) $a['cumle'] ), 0, 200 ) : $tipler[ $tip ]['cumle'],
				'zorunlu' => isset( $a['zorunlu'] ) && '1' === (string) $a['zorunlu'] ? 1 : 0,
				'genis'   => isset( $a['genis'] ) && 'yarim' === $a['genis'] ? 'yarim' : 'tam',
				'secenek' => $secenek,
			);
			if ( count( $alanlar ) >= self::EN_COK_ALAN ) {
				break;
			}
		}
		if ( ! $alanlar ) {
			$alanlar[] = self::yeni_alan( 'mesaj', 1 );
		}
		$f['alanlar'] = $alanlar;

		$f['kvkk']        = empty( $p['kvkk'] ) ? 0 : 1;
		$f['kvkk_metin']  = isset( $p['kvkk_metin'] ) && '' !== trim( (string) $p['kvkk_metin'] ) ? mb_substr( sanitize_text_field( (string) $p['kvkk_metin'] ), 0, 400 ) : $v['kvkk_metin'];
		$f['politika_id'] = isset( $p['politika_id'] ) ? absint( $p['politika_id'] ) : 0;
		$f['bot']         = empty( $p['bot'] ) ? 0 : 1;
		$f['otomatik']    = empty( $p['otomatik'] ) ? 0 : 1;
		$f['oto_konu']    = $metin( 'oto_konu', 150 );
		$f['oto_metin']   = isset( $p['oto_metin'] ) && '' !== trim( (string) $p['oto_metin'] ) ? mb_substr( sanitize_textarea_field( (string) $p['oto_metin'] ), 0, 2000 ) : $v['oto_metin'];
		return $f;
	}

	/* ---------- Kurulum ---------- */

	public static function baslat() {
		if ( get_option( self::TABLO_SECENEK ) !== self::TABLO_SURUM ) {
			self::tablo_kur();
		}
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_islem_izlenen_ayarlar', array( __CLASS__, 'izlenen' ) );
		add_action( 'erinay_modul_acildi_iletisim-formu', array( __CLASS__, 'ilk_kurulum' ) );
		add_action( 'erinay_modul_kapandi_iletisim-formu', array( __CLASS__, 'cron_kaldir' ) );
		add_action( self::CRON, array( __CLASS__, 'temizle_kayit' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
		// İlk form varsayılan metinlerle (çevrilmiş) kurulur: çeviri init'ten önce çağrılmasın diye init'te.
		if ( ! self::kayitli()['formlar'] ) {
			add_action( 'init', array( __CLASS__, 'ilk_kurulum' ), 5 );
		}

		add_shortcode( self::KOD, array( __CLASS__, 'kisa_kod' ) );
		add_action( 'init', array( __CLASS__, 'onizleme_hazirla' ) );
		add_action( 'template_redirect', array( __CLASS__, 'onizleme_sayfasi' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rota' ) );
		add_action( 'admin_post_nopriv_erinay_form_gonder', array( __CLASS__, 'jssiz_gonder' ) );
		add_action( 'admin_post_erinay_form_gonder', array( __CLASS__, 'jssiz_gonder' ) );
		Erinay_Form_Sayfa::baslat();
	}

	public static function tablo_kur() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::tablo() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				form_id int(10) unsigned NOT NULL DEFAULT 0,
				zaman datetime NOT NULL,
				ad varchar(160) NOT NULL DEFAULT '',
				eposta varchar(190) NOT NULL DEFAULT '',
				ozet varchar(255) NOT NULL DEFAULT '',
				veri longtext NOT NULL,
				adres varchar(255) NOT NULL DEFAULT '',
				ip varchar(45) NOT NULL DEFAULT '',
				okundu tinyint(1) unsigned NOT NULL DEFAULT 0,
				mail varchar(10) NOT NULL DEFAULT '',
				kvkk tinyint(1) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY zaman (zaman),
				KEY form_okundu (form_id, okundu)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( self::TABLO_SECENEK, self::TABLO_SURUM, true );
	}

	public static function cron_kaldir() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/** İlk açılışta bir iletişim formu hazırlar. */
	public static function ilk_kurulum() {
		$a = self::kayitli();
		if ( $a['formlar'] ) {
			return;
		}
		$a['formlar'][1] = self::varsayilan_form();
		$a['sonraki']    = 2;
		update_option( self::SECENEK, $a, false );
	}

	public static function izlenen( $l ) {
		$l[ self::SECENEK ] = __( 'Contact form settings', 'puku-toolkit' );
		return $l;
	}

	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'formlar' => __( 'Forms', 'puku-toolkit' ),
			'sonraki' => __( 'Next form number', 'puku-toolkit' ),
			'gun'     => array( __( 'Message retention', 'puku-toolkit' ), 'gun' ),
		);
		return $l;
	}

	/* ---------- Ön yüz ---------- */

	public static function dosyalar() {
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_register_style( 'erinay-form', $url . 'form.css', array(), self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/form.css' ) );
		wp_register_script( 'erinay-form', $url . 'form.js', array(), self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/form.js' ), array( 'in_footer' => true ) );
		wp_localize_script(
			'erinay-form',
			'erinayForm',
			array(
				'rest'         => esc_url_raw( rest_url( 'erinay/v1/form' ) ),
				'onizleme'     => self::$onizleme ? 1 : 0,
				'gonderiliyor' => __( 'Sending…', 'puku-toolkit' ),
				'baglanti'     => __( 'Could not connect. Please try again a little later.', 'puku-toolkit' ),
			)
		);
		// Stil dosyası, form sayfanın içeriğindeyse başta yüklensin (sayfa kaymasın).
		if ( is_singular() ) {
			$yazi = get_post();
			if ( $yazi && has_shortcode( (string) $yazi->post_content, self::KOD ) ) {
				wp_enqueue_style( 'erinay-form' );
			}
		}
	}

	private static function dosya_yukle() {
		if ( ! wp_style_is( 'erinay-form', 'registered' ) ) {
			self::dosyalar();
		}
		wp_enqueue_style( 'erinay-form' );
		wp_enqueue_script( 'erinay-form' );
	}

	public static function kisa_kod( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, self::KOD );
		$id   = absint( $atts['id'] );
		$f    = self::form( $id );
		if ( ! $f ) {
			/* translators: %d: form number */
			return current_user_can( Erinay_Pano::YETKI ) ? '<p><strong>Puku:</strong> ' . esc_html( sprintf( __( 'Form number %d was not found. Copy the shortcode from the Puku → Forms page.', 'puku-toolkit' ), $id ) ) . '</p>' : '';
		}
		return self::html( $f, $id );
	}

	/** Bot kutusu bu formda gösterilecek mi. */
	private static function bot_gerekli( $f ) {
		return ! empty( $f['bot'] ) && class_exists( 'Erinay_Bot' ) && Erinay_Bot::aktif();
	}

	/** Kısa hata kodlarının ziyaretçiye görünen metni. */
	public static function hata_metni( $kod ) {
		$m = array(
			'yok'   => __( 'Form not found.', 'puku-toolkit' ),
			'hizli' => __( 'The form was sent too quickly. Please try again in a few seconds.', 'puku-toolkit' ),
			'sinir' => __( 'Too many messages were sent in a short time. Please try again in an hour.', 'puku-toolkit' ),
			'bot'   => __( 'We could not verify that you are not a robot. Complete the verification box and try again.', 'puku-toolkit' ),
			'alan'  => __( 'Please check the marked fields.', 'puku-toolkit' ),
		);
		return isset( $m[ $kod ] ) ? $m[ $kod ] : __( 'The message could not be sent. Please try again.', 'puku-toolkit' );
	}

	/** Formun HTML'i. */
	public static function html( $f, $id ) {
		self::dosya_yukle();
		++self::$sayac;
		$on     = 'pkf-' . (int) $id . ( self::$sayac > 1 ? '-' . self::$sayac : '' );
		$sablon = isset( self::sablonlar()[ $f['sablon'] ] ) ? $f['sablon'] : 'sade';
		$cumle  = 'cumle' === $sablon;
		$stil   = '--pkf-renk:' . esc_attr( $f['renk'] ) . ';--pkf-kose:' . (int) $f['kose'] . 'px';

		// JS'siz gönderimden dönüş.
		$durum = Erinay_Yardim::sorgu( 'pk_f', 'int' ) === (int) $id ? Erinay_Yardim::sorgu( 'pk_form' ) : '';
		$kod   = Erinay_Yardim::sorgu( 'pk_k' );
		// add_query_arg() alt klasörü de içerir; home_url() ile birleştirince klasör iki kez yazılıyordu (F3, 0.6.8).
		$ev    = wp_parse_url( home_url() );
		$sayfa = ( isset( $ev['scheme'] ) ? $ev['scheme'] : 'https' ) . '://' . $ev['host'] . ( isset( $ev['port'] ) ? ':' . (int) $ev['port'] : '' ) . add_query_arg( array() );
		$sayfa = remove_query_arg( array( 'pk_form', 'pk_f', 'pk_k', 'erinay_onizleme', '_onz', 'erinay_form_onz' ), $sayfa );

		$o  = '<form class="pkf pkf-' . esc_attr( $sablon ) . ( 'ok' === $durum ? ' pkf-tamam' : '' ) . '" id="' . esc_attr( $on ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-form="' . (int) $id . '" style="' . $stil . '">';
		$o .= '<div class="pkf-govde">';
		$o .= '<input type="hidden" name="action" value="erinay_form_gonder"><input type="hidden" name="pk_f" value="' . (int) $id . '"><input type="hidden" name="pk_sayfa" value="' . esc_attr( $sayfa ) . '"><input type="hidden" name="pk_t" value="">';
		$o .= '<div class="pkf-tuzak" aria-hidden="true"><label>' . esc_html__( 'Your website', 'puku-toolkit' ) . ' <input type="text" name="pk_web" value="" tabindex="-1" autocomplete="off"></label></div>';
		$o .= $cumle ? '<div class="pkf-cumleler">' : '<div class="pkf-izgara">';
		foreach ( $f['alanlar'] as $a ) {
			$o .= $cumle ? self::cumle_alan( $a, $on ) : self::alan( $a, $on );
		}
		if ( ! empty( $f['kvkk'] ) ) {
			$o .= '<div class="pkf-alan pkf-tam pkf-kvkk"><label class="pkf-kutu"><input type="checkbox" name="pk_kvkk" value="1" required><span>' . self::kvkk_metni( $f ) . '</span></label></div>';
		}
		$o .= '</div>';
		if ( self::bot_gerekli( $f ) ) {
			$o .= Erinay_Bot::kutu_html( 'iletisim' );
		}
		if ( 'hata' === $durum ) {
			$o .= '<p class="pkf-hata" role="alert">' . esc_html( 'alan' === $kod ? __( 'Some fields are missing or invalid. Please fill in the fields marked with a star (*) and send again.', 'puku-toolkit' ) : self::hata_metni( $kod ) ) . '</p>';
		}
		$o .= '<div class="pkf-alt"><button type="submit" class="pkf-dugme">' . esc_html( $f['dugme'] ) . '</button></div>';
		$o .= '</div>';
		$o .= '<div class="pkf-sonuc" role="status" aria-live="polite"><span class="pkf-sonuc-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>'
			. '<p class="pkf-sonuc-metin" data-basari="' . esc_attr( $f['basari'] ) . '">' . esc_html( $f['basari'] ) . '</p><button type="button" class="pkf-yeni">' . esc_html__( 'Write a new message', 'puku-toolkit' ) . '</button></div>';
		$o .= '</form>';
		return $o;
	}

	private static function kvkk_metni( $f ) {
		$metin = esc_html( $f['kvkk_metin'] );
		$link  = '';
		if ( $f['politika_id'] && 'publish' === get_post_status( $f['politika_id'] ) ) {
			$link = get_permalink( $f['politika_id'] );
		}
		$yerine = function ( $m ) use ( $link ) {
			return $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . $m[1] . '</a>' : $m[1];
		};
		return preg_replace_callback( '/\[([^\]]+)\]/', $yerine, $metin );
	}

	/** Alanın kontrolü (input/textarea/select). */
	private static function kontrol( $a, $kimlik, $sinif = '', $cumle = false ) {
		$ad   = 'pk[' . $a['id'] . ']';
		$z    = $a['zorunlu'] ? ' required aria-required="true"' : '';
		$yer  = '' !== $a['yer'] ? ' placeholder="' . esc_attr( $a['yer'] ) . '"' : '';
		$ek   = ( $sinif ? ' class="' . esc_attr( $sinif ) . '"' : '' ) . ( $cumle ? ' aria-label="' . esc_attr( $a['etiket'] ) . '"' : '' );
		$en   = $cumle ? ' style="--en:' . max( 8, min( 28, mb_strlen( $a['yer'] ) + 2 ) ) . '"' : '';
		switch ( $a['tip'] ) {
			case 'mesaj':
				return '<textarea id="' . esc_attr( $kimlik ) . '" name="' . esc_attr( $ad ) . '" rows="5" maxlength="5000"' . $yer . $z . $ek . '></textarea>';
			case 'eposta':
				return '<input type="email" id="' . esc_attr( $kimlik ) . '" name="' . esc_attr( $ad ) . '" autocomplete="email" maxlength="190"' . $yer . $z . $ek . $en . '>';
			case 'telefon':
				return '<input type="tel" id="' . esc_attr( $kimlik ) . '" name="' . esc_attr( $ad ) . '" autocomplete="tel" inputmode="tel" maxlength="30"' . $yer . $z . $ek . $en . '>';
			case 'liste':
				$s = '<select id="' . esc_attr( $kimlik ) . '" name="' . esc_attr( $ad ) . '"' . $z . $ek . '><option value="">' . esc_html( '' !== $a['yer'] ? $a['yer'] : __( 'Choose', 'puku-toolkit' ) ) . '</option>';
				foreach ( $a['secenek'] as $x ) {
					$s .= '<option value="' . esc_attr( $x ) . '">' . esc_html( $x ) . '</option>';
				}
				return $s . '</select>';
			default:
				return '<input type="text" id="' . esc_attr( $kimlik ) . '" name="' . esc_attr( $ad ) . '"' . ( 'ad' === $a['tip'] ? ' autocomplete="name"' : '' ) . ' maxlength="200"' . $yer . $z . $ek . $en . '>';
		}
	}

	private static function yildiz( $a ) {
		return $a['zorunlu'] ? '<span class="pkf-z" aria-hidden="true">*</span>' : '';
	}

	private static function onay_kutusu( $a, $kimlik ) {
		return '<div class="pkf-alan pkf-tam pkf-t-onay"><label class="pkf-kutu"><input type="checkbox" id="' . esc_attr( $kimlik ) . '" name="pk[' . esc_attr( $a['id'] ) . ']" value="1"' . ( $a['zorunlu'] ? ' required' : '' ) . '><span>' . esc_html( $a['etiket'] ) . self::yildiz( $a ) . '</span></label></div>';
	}

	private static function alan( $a, $on ) {
		$kimlik = $on . '-' . $a['id'];
		if ( 'onay' === $a['tip'] ) {
			return self::onay_kutusu( $a, $kimlik );
		}
		$genis = 'mesaj' === $a['tip'] ? 'tam' : $a['genis'];
		return '<div class="pkf-alan pkf-' . esc_attr( $genis ) . ' pkf-t-' . esc_attr( $a['tip'] ) . '"><label for="' . esc_attr( $kimlik ) . '">' . esc_html( $a['etiket'] ) . self::yildiz( $a ) . '</label>' . self::kontrol( $a, $kimlik ) . '</div>';
	}

	private static function cumle_alan( $a, $on ) {
		$kimlik = $on . '-' . $a['id'];
		if ( 'onay' === $a['tip'] ) {
			return self::onay_kutusu( $a, $kimlik );
		}
		$cumle = '' !== trim( $a['cumle'] ) ? $a['cumle'] : $a['etiket'] . ( 'mesaj' === $a['tip'] ? ':' : ' ___' );
		if ( 'mesaj' === $a['tip'] ) {
			return '<div class="pkf-cumle pkf-cumle-blok pkf-t-mesaj"><label for="' . esc_attr( $kimlik ) . '">' . esc_html( str_replace( '___', '', $cumle ) ) . self::yildiz( $a ) . '</label>' . self::kontrol( $a, $kimlik ) . '</div>';
		}
		$parca = explode( '___', $cumle, 2 );
		$once  = $parca[0];
		$sonra = isset( $parca[1] ) ? $parca[1] : '';
		return '<p class="pkf-cumle pkf-t-' . esc_attr( $a['tip'] ) . '">' . ( '' !== trim( $once ) ? '<span>' . esc_html( rtrim( $once ) ) . '</span> ' : '' )
			. self::kontrol( $a, $kimlik, 'pkf-ic', true )
			. ( '' !== trim( $sonra ) ? ( preg_match( '/^[.,;:!?]/u', $sonra ) ? '' : ' ' ) . '<span' . ( preg_match( '/^[.,;:!?…]+$/u', trim( $sonra ) ) ? ' class="pkf-nokta"' : '' ) . '>' . esc_html( ltrim( $sonra ) ) . '</span>' : '' ) . '</p>';
	}

	/* ---------- Önizleme ---------- */

	public static function onizleme_hazirla() {
		if ( isset( $_GET['erinay_form_onz'] ) && ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) ) ) {
			self::$onizleme = true;
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/** Ayar sayfasındaki önizleme: yalnızca formu, temanın stilleriyle gösterir. */
	public static function onizleme_sayfasi() {
		// Önizleme yalnız yetkili kullanıcıya ve geçerli nonce'la (onizleme_hazirla'daki denetim burada yinelenir).
		if ( ! self::$onizleme || ! isset( $_GET['_onz'] ) || ! current_user_can( Erinay_Pano::YETKI ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) ) {
			return;
		}
		$get  = Erinay_Yardim::girdi( 'get' );
		$id   = isset( $get['form_id'] ) ? absint( $get['form_id'] ) : 0;
		$koyu = isset( $get['onz_zemin'] ) && 'koyu' === $get['onz_zemin'];
		$eski = self::form( $id );
		$f    = self::temizle_form( $get, $eski ? $eski : self::varsayilan_form() );
		self::dosyalar();
		wp_register_style( 'erinay-form-onizleme', false, array(), ERINAY_SURUM );
		wp_enqueue_style( 'erinay-form-onizleme' );
		wp_add_inline_style(
			'erinay-form-onizleme',
			'html,body{margin:0!important;padding:0!important}body.pkf-onz{background:' . ( $koyu ? '#17181c' : '#f4f5f7' ) . ';color:' . ( $koyu ? '#f3f3f5' : '#1d2327' ) . '}.pkf-onz-ic{max-width:760px;margin:0 auto;padding:48px 24px 64px}.pkf-onz-ic h2{margin:0 0 20px;font-size:28px;color:inherit}'
		);
		$form = self::html( $f, $id );
		nocache_headers();
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<?php wp_head(); ?>
</head>
<body class="pkf-onz">
<div class="pkf-onz-ic"><h2><?php echo esc_html( $f['ad'] ); ?></h2><?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kısa kodun ürettiği form HTML'i (yalnız yöneticinin önizlemesi); içindeki her değer üretilirken esc_attr / esc_html ile kaçışlanır ?></div>
<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	}

	/* ---------- Gönderim ---------- */

	public static function rota() {
		register_rest_route(
			'erinay/v1',
			'/form',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_gonder' ),
			)
		);
	}

	/**
	 * Gönderilen alanları ilk anda temizler; isle() yalnızca bu diziyi görür.
	 * Alanlar ayrıca isle() içinde türlerine göre (e-posta, telefon, liste) yeniden denetlenir.
	 *
	 * @param array $ham Slash'sız ham dizi.
	 * @return array
	 */
	private static function girdi( $ham ) {
		$ham = (array) $ham;
		$tek = static function ( $k ) use ( $ham ) {
			return isset( $ham[ $k ] ) && is_scalar( $ham[ $k ] ) ? (string) $ham[ $k ] : '';
		};
		$p = array(
			'pk_f'     => absint( $tek( 'pk_f' ) ),
			'pk_sayfa' => esc_url_raw( $tek( 'pk_sayfa' ) ),
			'pk_web'   => sanitize_text_field( $tek( 'pk_web' ) ),
			'pk_t'     => sanitize_text_field( $tek( 'pk_t' ) ),
			'pk_kvkk'  => sanitize_text_field( $tek( 'pk_kvkk' ) ),
			'pk'       => array(),
		);
		if ( isset( $ham['pk'] ) && is_array( $ham['pk'] ) ) {
			foreach ( $ham['pk'] as $k => $v ) {
				if ( is_string( $v ) ) {
					$p['pk'][ sanitize_key( $k ) ] = sanitize_textarea_field( $v );
				}
			}
		}
		return $p;
	}

	public static function rest_gonder( $istek ) {
		$s = self::isle( self::girdi( $istek->get_body_params() ) );
		$kod = $s['ok'] ? 200 : ( 'sinir' === $s['kod'] ? 429 : 400 );
		return new WP_REST_Response( $s, $kod );
	}

	/** JavaScript çalışmayan tarayıcılar için: gönderip sayfaya geri döner. */
	public static function jssiz_gonder() {
		// Herkese açık iletişim formu (önbellekli sayfalarda nonce bayatlar): koruma tuzak alanı, süre, IP sınırı ve isteğe bağlı bot doğrulamasıyla yapılır.
		$p     = self::girdi( Erinay_Yardim::girdi( 'post', array( 'pk_sayfa' => 'url' ) ) );
		$s     = self::isle( $p );
		$geri  = '' !== $p['pk_sayfa'] ? wp_validate_redirect( $p['pk_sayfa'], home_url( '/' ) ) : home_url( '/' );
		$id    = $p['pk_f'];
		$arg   = array( 'pk_form' => $s['ok'] ? 'ok' : 'hata', 'pk_f' => $id );
		if ( ! $s['ok'] ) {
			$arg['pk_k'] = $s['kod'];
		}
		wp_safe_redirect( add_query_arg( $arg, $geri ) . '#pkf-' . $id, 303 );
		exit;
	}

	public static function ip() {
		$ip = class_exists( 'Erinay_Temel_Guvenlik' ) ? Erinay_Temel_Guvenlik::ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		if ( false !== strpos( $ip, ':' ) ) {
			$p = explode( ':', $ip );
			return implode( ':', array_slice( $p, 0, 3 ) ) . '::';
		}
		return preg_replace( '/\.\d+$/', '.0', $ip );
	}

	private static function hata( $kod, $alanlar = array() ) {
		return array( 'ok' => 0, 'kod' => $kod, 'mesaj' => self::hata_metni( $kod ), 'alanlar' => (object) $alanlar );
	}

	/**
	 * Gönderimi denetler, kaydeder ve maili yollar.
	 *
	 * @param array $p Gönderilen alanlar (slash'sız).
	 * @return array ok, kod, mesaj, alanlar (alan id => hata)
	 */
	public static function isle( $p ) {
		$id = isset( $p['pk_f'] ) ? absint( $p['pk_f'] ) : 0;
		$f  = self::form( $id );
		if ( ! $f ) {
			return self::hata( 'yok' );
		}
		// Gizli tuzak alanı doldurulmuşsa bottur; başarılı görünür ama hiçbir şey yapılmaz.
		if ( isset( $p['pk_web'] ) && '' !== trim( (string) $p['pk_web'] ) ) {
			return array( 'ok' => 1, 'kod' => 'tamam', 'mesaj' => $f['basari'] );
		}
		if ( isset( $p['pk_t'] ) && '' !== (string) $p['pk_t'] && (int) $p['pk_t'] < self::KISA ) {
			return self::hata( 'hizli' );
		}
		$ip  = self::ip();
		$say = 'erinay_form_s_' . md5( $ip );
		if ( (int) get_transient( $say ) >= self::SINIR ) {
			return self::hata( 'sinir' );
		}
		if ( self::bot_gerekli( $f ) && ! Erinay_Bot::gecti_mi() ) {
			return self::hata( 'bot' );
		}

		$gelen   = isset( $p['pk'] ) && is_array( $p['pk'] ) ? $p['pk'] : array();
		$veri    = array();
		$hatalar = array();
		$ad      = '';
		$eposta  = '';
		$ozet    = '';
		foreach ( $f['alanlar'] as $a ) {
			$v = isset( $gelen[ $a['id'] ] ) && is_string( $gelen[ $a['id'] ] ) ? trim( $gelen[ $a['id'] ] ) : '';
			switch ( $a['tip'] ) {
				case 'mesaj':
					$v = mb_substr( sanitize_textarea_field( $v ), 0, 5000 );
					break;
				case 'eposta':
					$v = mb_substr( sanitize_text_field( $v ), 0, 190 );
					if ( '' !== $v && ! is_email( $v ) ) {
						$hatalar[ $a['id'] ] = __( 'Enter a valid email address.', 'puku-toolkit' );
					}
					break;
				case 'telefon':
					$v = mb_substr( preg_replace( '/[^0-9+()\s.\-]/', '', $v ), 0, 30 );
					if ( '' !== $v && strlen( preg_replace( '/\D/', '', $v ) ) < 7 ) {
						$hatalar[ $a['id'] ] = __( 'The phone number looks incomplete.', 'puku-toolkit' );
					}
					break;
				case 'liste':
					$v = in_array( $v, $a['secenek'], true ) ? $v : '';
					break;
				case 'onay':
					$v = '1' === $v ? __( 'Yes', 'puku-toolkit' ) : '';
					break;
				default:
					$v = mb_substr( sanitize_text_field( $v ), 0, 200 );
			}
			if ( $a['zorunlu'] && '' === $v && ! isset( $hatalar[ $a['id'] ] ) ) {
				$hatalar[ $a['id'] ] = 'onay' === $a['tip'] ? __( 'Tick this to continue.', 'puku-toolkit' ) : __( 'Fill in this field.', 'puku-toolkit' );
			}
			$veri[] = array( 'e' => $a['etiket'], 't' => $a['tip'], 'v' => 'onay' === $a['tip'] && '' === $v ? __( 'No', 'puku-toolkit' ) : $v );
			if ( 'ad' === $a['tip'] && '' === $ad ) {
				$ad = $v;
			} elseif ( 'eposta' === $a['tip'] && '' === $eposta && is_email( $v ) ) {
				$eposta = $v;
			} elseif ( 'mesaj' === $a['tip'] && '' === $ozet ) {
				$ozet = $v;
			}
		}
		if ( ! empty( $f['kvkk'] ) && empty( $p['pk_kvkk'] ) ) {
			$hatalar['pk_kvkk'] = __( 'Tick the consent box to continue.', 'puku-toolkit' );
		}
		if ( $hatalar ) {
			return self::hata( 'alan', $hatalar );
		}
		set_transient( $say, (int) get_transient( $say ) + 1, HOUR_IN_SECONDS );

		if ( '' === $ozet ) {
			foreach ( $veri as $x ) {
				if ( '' !== $x['v'] && ! in_array( $x['t'], array( 'ad', 'eposta' ), true ) ) {
					$ozet = $x['v'];
					break;
				}
			}
		}
		$adres = isset( $p['pk_sayfa'] ) ? mb_substr( sanitize_text_field( (string) wp_parse_url( (string) $p['pk_sayfa'], PHP_URL_PATH ) ), 0, 255 ) : '';

		global $wpdb;
		$wpdb->insert(
			self::tablo(),
			array(
				'form_id' => $id,
				'zaman'   => current_time( 'mysql', true ),
				'ad'      => mb_substr( $ad, 0, 160 ),
				'eposta'  => $eposta,
				'ozet'    => mb_substr( preg_replace( '/\s+/u', ' ', $ozet ), 0, 250 ),
				'veri'    => wp_json_encode( array( 'form' => $f['ad'], 'alanlar' => $veri, 'kvkk' => ! empty( $f['kvkk'] ) ? $f['kvkk_metin'] : '' ), JSON_UNESCAPED_UNICODE ),
				'adres'   => $adres,
				'ip'      => $ip,
				'okundu'  => 0,
				'mail'    => '',
				'kvkk'    => empty( $f['kvkk'] ) ? 0 : 1,
			)
		);
		$kid = (int) $wpdb->insert_id;

		$gitti = self::mail_gonder( $f, $veri, $ad, $eposta, $adres, $kid );
		if ( $kid ) {
			$wpdb->update( self::tablo(), array( 'mail' => $gitti ? 'gitti' : 'gitmedi' ), array( 'id' => $kid ) );
		}
		if ( ! empty( $f['otomatik'] ) && $eposta ) {
			self::otomatik_cevap( $f, $ad, $eposta );
		}
		do_action( 'erinay_form_gonderildi', $id, $veri, $kid );
		return array( 'ok' => 1, 'kod' => 'tamam', 'mesaj' => $f['basari'] );
	}

	private static function yerlestir( $metin, $f, $ad ) {
		return strtr(
			$metin,
			array(
				'{site}' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'{form}' => $f['ad'],
				'{ad}'   => '' !== $ad ? $ad : __( 'there', 'puku-toolkit' ),
			)
		);
	}

	private static function baslik_temiz( $s ) {
		return trim( str_replace( array( "\r", "\n", '"', ',', '<', '>', ';' ), ' ', (string) $s ) );
	}

	private static function mail_gonder( $f, $veri, $ad, $eposta, $adres, $kid ) {
		$satir = '';
		foreach ( $veri as $x ) {
			$satir .= '<tr><th style="text-align:left;vertical-align:top;padding:10px 14px;background:#f6f7f7;border-bottom:1px solid #e3e3e6;width:150px;font-weight:600">' . esc_html( $x['e'] ) . '</th>'
				. '<td style="padding:10px 14px;border-bottom:1px solid #e3e3e6">' . nl2br( esc_html( '' !== $x['v'] ? $x['v'] : '–' ) ) . '</td></tr>';
		}
		$govde = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#1d2327">'
			. '<p style="margin:0 0 14px">' . sprintf( /* translators: %s: form name */ esc_html__( 'A new message arrived through %s.', 'puku-toolkit' ), '<strong>' . esc_html( $f['ad'] ) . '</strong>' ) . '</p>'
			. '<table style="border-collapse:collapse;width:100%;max-width:640px;border:1px solid #e3e3e6">' . $satir . '</table>'
			. '<p style="margin:14px 0 0;color:#646970;font-size:12px">' . esc_html( sprintf( /* translators: %s: page address */ __( 'Page: %s', 'puku-toolkit' ), home_url( $adres ? $adres : '/' ) ) ) . '<br>' . esc_html( sprintf( /* translators: %s: date and time */ __( 'Time: %s', 'puku-toolkit' ), wp_date( 'j F Y H:i' ) ) )
			. ( $eposta ? '<br>' . esc_html__( 'If you reply to this email, your answer goes straight to the sender.', 'puku-toolkit' ) : '' )
			. ( $kid ? '<br><a href="' . esc_url( admin_url( 'admin.php?page=' . Erinay_Form_Sayfa::SAYFA . '&mesaj=' . $kid ) ) . '">' . esc_html__( 'Open in the dashboard', 'puku-toolkit' ) . '</a>' : '' ) . '</p></div>';
		$basliklar = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $eposta ) {
			$isim        = self::baslik_temiz( $ad );
			$basliklar[] = 'Reply-To: ' . ( '' !== $isim ? $isim . ' ' : '' ) . '<' . $eposta . '>';
		}
		$alicilar = array_filter( array_map( 'trim', explode( ',', $f['alicilar'] ) ) );
		if ( ! $alicilar ) {
			$alicilar = array( get_option( 'admin_email' ) );
		}
		$konu = self::baslik_temiz( self::yerlestir( $f['konu'], $f, $ad ) );
		// Hosting mail() fonksiyonunu kapatmışsa wp_mail hata fırlatabilir: mesaj kayıtlıdır, ziyaretçi hata görmesin (F4).
		try {
			return (bool) wp_mail( $alicilar, $konu, $govde, $basliklar );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Otomatik cevapta kullanılacak ad. Forma herkes istediği adı ve istediği e-postayı yazabildiği için otomatik cevap,
	 * "ad" alanına reklam yazılıp başkasının adresine site üzerinden mail attırmak için kullanılabilir (0.6.8):
	 * ad 40 karaktere kısaltılır; bağlantı, alan adı, e-posta ya da rakam dizisi içeriyorsa hiç kullanılmaz.
	 */
	public static function oto_ad( $ad ) {
		$ad = trim( preg_replace( '/\s+/u', ' ', (string) $ad ) );
		if ( '' === $ad || preg_match( '#(https?:|www\.|@|://|\.[a-z]{2,}(\b|/)|\d{4,})#iu', $ad ) ) {
			return '';
		}
		return mb_substr( $ad, 0, 40 );
	}

	/** Aynı adrese günde en çok 1, aynı IP'den saatte en çok 3 otomatik cevap gider. */
	private static function oto_izinli( $eposta ) {
		$k1 = 'erinay_form_oc_' . md5( strtolower( $eposta ) );
		$k2 = 'erinay_form_oi_' . md5( self::ip() );
		if ( get_transient( $k1 ) || (int) get_transient( $k2 ) >= 3 ) {
			return false;
		}
		set_transient( $k1, 1, DAY_IN_SECONDS );
		set_transient( $k2, (int) get_transient( $k2 ) + 1, HOUR_IN_SECONDS );
		return true;
	}

	private static function otomatik_cevap( $f, $ad, $eposta ) {
		if ( ! self::oto_izinli( $eposta ) ) {
			return false;
		}
		$ad    = self::oto_ad( $ad );
		$konu  = self::baslik_temiz( self::yerlestir( $f['oto_konu'], $f, $ad ) );
		$govde = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#1d2327">' . wpautop( esc_html( self::yerlestir( $f['oto_metin'], $f, $ad ) ) ) . '</div>';
		try {
			return (bool) wp_mail( $eposta, $konu, $govde, array( 'Content-Type: text/html; charset=UTF-8' ) );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/* ---------- Kayıtlar ---------- */

	public static function temizle_kayit() {
		$gun = (int) self::kayitli()['gun'];
		if ( $gun <= 0 ) {
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE zaman < %s', self::tablo(), gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ) );
	}

	public static function okunmamis() {
		static $n = null;
		if ( null === $n ) {
			global $wpdb;
			$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE okundu = 0', self::tablo() ) );
		}
		return $n;
	}

	public static function sayilar() {
		global $wpdb;
		$s = $wpdb->get_results( $wpdb->prepare( 'SELECT form_id, COUNT(*) n, SUM(okundu = 0) y FROM %i GROUP BY form_id', self::tablo() ), ARRAY_A );
		$o = array();
		foreach ( (array) $s as $r ) {
			$o[ (int) $r['form_id'] ] = array( 'toplam' => (int) $r['n'], 'yeni' => (int) $r['y'] );
		}
		return $o;
	}

	public static function son_gun( $gun = 30 ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE zaman >= %s', self::tablo(), gmdate( 'Y-m-d H:i:s', time() - $gun * DAY_IN_SECONDS ) ) );
	}

	public static function liste( $sayfa, $adet, $form = 0 ) {
		global $wpdb;
		$t    = self::tablo();
		$form = (int) $form;
		return array(
			'toplam'   => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE ( %d = 0 OR form_id = %d )', $t, $form, $form ) ),
			'satirlar' => $wpdb->get_results( $wpdb->prepare( 'SELECT id, form_id, zaman, ad, eposta, ozet, okundu, mail FROM %i WHERE ( %d = 0 OR form_id = %d ) ORDER BY id DESC LIMIT %d OFFSET %d', $t, $form, $form, $adet, ( $sayfa - 1 ) * $adet ), ARRAY_A ),
		);
	}

	public static function kayit( $id ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::tablo(), $id ), ARRAY_A );
		if ( $r ) {
			$v        = json_decode( (string) $r['veri'], true );
			$r['veri'] = is_array( $v ) ? $v : array( 'form' => '', 'alanlar' => array(), 'kvkk' => '' );
		}
		return $r;
	}
}

Erinay_Form::baslat();
