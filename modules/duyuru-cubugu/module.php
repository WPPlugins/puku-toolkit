<?php
/**
 * Module Name: Announcement Bar
 * Description: A campaign, discount or announcement strip at the top or bottom of the site. Countdown, scrolling text, date range and a close button.
 * Version: 0.1.0
 * Icon: dashicons-megaphone
 * Category: gorunum
 * Replaces: Hello Bar, WP Notification Bars, Simple Banner
 * Conflicts: simple-banner/simple-banner.php
 * Settings: erinay-duyuru
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Duyuru {

	const SECENEK = 'erinay_duyuru';
	const SURUM   = '0.1.0';
	const NONCE   = 'erinay_duyuru_onizleme';

	/** Önizlemede kullanılan ayarlar (kaydedilmemiş). */
	private static $onizleme = null;

	/** wp_body_open çalıştı mı (çalışmayan temalarda çubuk alttan taşınır). */
	private static $basildi = false;

	public static function sablonlar() {
		return array(
			'sade'  => array( 'ad' => __( 'Simple strip', 'puku-toolkit' ), 'aciklama' => __( 'One sentence and a link. For announcements, shipping info or opening hours.', 'puku-toolkit' ) ),
			'sayac' => array( 'ad' => __( 'With countdown', 'puku-toolkit' ), 'aciklama' => __( 'Badge, day/hour/minute counter and a button. For time-limited campaigns.', 'puku-toolkit' ) ),
			'kayan' => array( 'ad' => __( 'Scrolling text', 'puku-toolkit' ), 'aciklama' => __( 'Several messages flow side by side. Pauses on mouse hover.', 'puku-toolkit' ) ),
		);
	}

	public static function varsayilan() {
		return array(
			'acik'       => 0,
			'sablon'     => 'sade',
			'konum'      => 'ust',
			'sabit'      => 0,
			'renk'       => '#111111',
			'dugme_renk' => '#e5383b',
			'rozet_renk' => '#ffc93c',
			'metin'      => __( 'Write your announcement here.', 'puku-toolkit' ),
			'rozet'      => __( 'Campaign', 'puku-toolkit' ),
			'link_url'   => '',
			'link_yazi'  => '',
			'yeni_sekme' => 0,
			'mesajlar'   => array( __( 'First message', 'puku-toolkit' ), __( 'Second message', 'puku-toolkit' ), __( 'Third message', 'puku-toolkit' ) ),
			'hiz'        => 'orta',
			'bitis'      => '',
			'gizle'      => 1,
			'bas'        => '',
			'son'        => '',
			'kapat'      => 1,
			'gun'        => 7,
			'sayfalar'   => 'hepsi',
			'cihaz'      => 'hepsi',
		);
	}

	public static function kayitli() {
		return wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
	}

	public static function ayar( $anahtar = null ) {
		$a = null !== self::$onizleme ? self::$onizleme : self::kayitli();
		return null === $anahtar ? $a : ( isset( $a[ $anahtar ] ) ? $a[ $anahtar ] : null );
	}

	/** Metinlerde izin verilen biçim: kalın ve eğik. Kayıtta ve çıktıda aynı liste kullanılır. */
	private static function izinli_html() {
		return array( 'strong' => array(), 'b' => array(), 'em' => array() );
	}

	private static function kisa_html( $s, $uz ) {
		$s = wp_kses( (string) $s, self::izinli_html() );
		return trim( mb_substr( preg_replace( '/\s+/u', ' ', $s ), 0, $uz ) );
	}

	/** "2026-11-30T23:59" biçimi (site saat diliminde) ya da ''. */
	private static function tarih( $s ) {
		$s = trim( (string) $s );
		if ( '' === $s ) {
			return '';
		}
		$d = DateTime::createFromFormat( 'Y-m-d\TH:i', substr( $s, 0, 16 ), wp_timezone() );
		return $d ? $d->format( 'Y-m-d\TH:i' ) : '';
	}

	/** Kayıtlı tarihin zaman damgası (saniye) ya da 0. */
	public static function zaman( $s ) {
		if ( '' === (string) $s ) {
			return 0;
		}
		$d = DateTime::createFromFormat( 'Y-m-d\TH:i', $s, wp_timezone() );
		return $d ? $d->getTimestamp() : 0;
	}

	/** Girdi okunurken özel temizlenen alanlar: metinlerde kalın/italik etiketine izin var, bağlantı adres olarak. */
	public static function girdi_turleri() {
		return array( 'metin' => 'html', 'mesajlar' => 'html', 'link_url' => 'url' );
	}

	/** Formdan gelen değerleri temizler (kaydetme ve önizleme ortak). */
	public static function temizle( $p ) {
		$v = self::varsayilan();
		$a = $v;

		$a['acik']   = empty( $p['acik'] ) ? 0 : 1;
		$a['sablon'] = isset( $p['sablon'] ) && isset( self::sablonlar()[ $p['sablon'] ] ) ? $p['sablon'] : $v['sablon'];
		$a['konum']  = isset( $p['konum'] ) && 'alt' === $p['konum'] ? 'alt' : 'ust';
		$a['sabit']  = empty( $p['sabit'] ) ? 0 : 1;
		foreach ( array( 'renk', 'dugme_renk', 'rozet_renk' ) as $k ) {
			$a[ $k ] = isset( $p[ $k ] ) && sanitize_hex_color( $p[ $k ] ) ? sanitize_hex_color( $p[ $k ] ) : $v[ $k ];
		}
		$a['metin']      = isset( $p['metin'] ) ? self::kisa_html( $p['metin'], 220 ) : $v['metin'];
		$a['rozet']      = isset( $p['rozet'] ) ? mb_substr( sanitize_text_field( $p['rozet'] ), 0, 30 ) : $v['rozet'];
		$a['link_url']   = isset( $p['link_url'] ) ? esc_url_raw( trim( (string) $p['link_url'] ) ) : '';
		$a['link_yazi']  = isset( $p['link_yazi'] ) ? mb_substr( sanitize_text_field( $p['link_yazi'] ), 0, 40 ) : '';
		$a['yeni_sekme'] = empty( $p['yeni_sekme'] ) ? 0 : 1;

		$satir = isset( $p['mesajlar'] ) ? ( is_array( $p['mesajlar'] ) ? $p['mesajlar'] : preg_split( '/[\r\n]+/', (string) $p['mesajlar'] ) ) : $v['mesajlar'];
		$m     = array();
		foreach ( $satir as $s ) {
			$s = self::kisa_html( $s, 300 );
			if ( '' !== $s ) {
				$m[] = $s;
			}
		}
		$a['mesajlar'] = array_slice( $m, 0, 12 );
		$a['hiz']      = isset( $p['hiz'] ) && in_array( $p['hiz'], array( 'yavas', 'orta', 'hizli' ), true ) ? $p['hiz'] : 'orta';

		$a['bitis'] = isset( $p['bitis'] ) ? self::tarih( $p['bitis'] ) : '';
		$a['gizle'] = empty( $p['gizle'] ) ? 0 : 1;
		$a['bas']   = isset( $p['bas'] ) ? self::tarih( $p['bas'] ) : '';
		$a['son']   = isset( $p['son'] ) ? self::tarih( $p['son'] ) : '';
		$a['kapat'] = empty( $p['kapat'] ) ? 0 : 1;
		$a['gun']   = isset( $p['gun'] ) && in_array( (int) $p['gun'], array( 0, 1, 3, 7, 30 ), true ) ? (int) $p['gun'] : 7;
		$a['sayfalar'] = isset( $p['sayfalar'] ) && in_array( $p['sayfalar'], array( 'hepsi', 'ana', 'ana_haric' ), true ) ? $p['sayfalar'] : 'hepsi';
		$a['cihaz']    = isset( $p['cihaz'] ) && in_array( $p['cihaz'], array( 'hepsi', 'telefon', 'masaustu' ), true ) ? $p['cihaz'] : 'hepsi';
		return $a;
	}

	/** Zemin rengine göre okunur yazı rengi. */
	public static function yazi_rengi( $hex ) {
		$h = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $h ) ) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		if ( 6 !== strlen( $h ) ) {
			return '#ffffff';
		}
		$k = array();
		foreach ( array( 0, 2, 4 ) as $i ) {
			$c   = hexdec( substr( $h, $i, 2 ) ) / 255;
			$k[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		$l = 0.2126 * $k[0] + 0.7152 * $k[1] + 0.0722 * $k[2];
		return $l > 0.4 ? '#111111' : '#ffffff';
	}

	/**
	 * Çubuğun durumu: 'kapali' (ayar kapalı), 'bekliyor' (başlangıç gelmedi), 'bitti' (bitiş geçti), 'yayinda'.
	 */
	public static function durum( $a = null ) {
		$a = $a ? $a : self::kayitli();
		if ( ! $a['acik'] ) {
			return 'kapali';
		}
		$simdi = time();
		$son   = self::zaman( $a['son'] );
		$bitis = 'sayac' === $a['sablon'] && $a['gizle'] ? self::zaman( $a['bitis'] ) : 0;
		if ( ( $son && $simdi > $son ) || ( $bitis && $simdi > $bitis ) ) {
			return 'bitti';
		}
		$bas = self::zaman( $a['bas'] );
		if ( $bas && $simdi < $bas ) {
			return 'bekliyor';
		}
		return 'yayinda';
	}

	/** Ziyaretçi kapattığında hatırlanan anahtar: metin değişince çubuk yeniden çıkar. */
	public static function anahtar( $a ) {
		return substr( md5( $a['sablon'] . '|' . $a['metin'] . '|' . implode( '|', (array) $a['mesajlar'] ) . '|' . $a['bitis'] . '|' . $a['link_url'] ), 0, 10 );
	}

	/* ---------- Kurulum ---------- */

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_islem_izlenen_ayarlar', array( __CLASS__, 'izlenen' ) );
		add_action( 'init', array( __CLASS__, 'onizleme_hazirla' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_action( 'wp_body_open', array( __CLASS__, 'ust_cikti' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'alt_cikti' ), 4 );
		Erinay_Duyuru_Sayfa::baslat();
	}

	public static function izlenen( $l ) {
		$l[ self::SECENEK ] = __( 'Announcement bar settings', 'puku-toolkit' );
		return $l;
	}

	public static function alan_adlari( $l ) {
		$sablon = array();
		foreach ( self::sablonlar() as $k => $s ) {
			$sablon[ $k ] = $s['ad'];
		}
		$l[ self::SECENEK ] = array(
			'acik'       => array( __( 'Visible on the site', 'puku-toolkit' ), 'acik' ),
			'sablon'     => array( __( 'Design', 'puku-toolkit' ), $sablon ),
			'konum'      => array( __( 'Position', 'puku-toolkit' ), array( 'ust' => __( 'Top', 'puku-toolkit' ), 'alt' => __( 'Bottom', 'puku-toolkit' ) ) ),
			'sabit'      => array( __( 'Stay in place while scrolling', 'puku-toolkit' ), 'acik' ),
			'renk'       => __( 'Background color', 'puku-toolkit' ),
			'dugme_renk' => __( 'Button color', 'puku-toolkit' ),
			'rozet_renk' => __( 'Badge color', 'puku-toolkit' ),
			'metin'      => __( 'Text', 'puku-toolkit' ),
			'rozet'      => __( 'Badge', 'puku-toolkit' ),
			'link_url'   => __( 'Link address', 'puku-toolkit' ),
			'link_yazi'  => __( 'Link text', 'puku-toolkit' ),
			'yeni_sekme' => array( __( 'Open in a new tab', 'puku-toolkit' ), 'acik' ),
			'mesajlar'   => __( 'Scrolling messages', 'puku-toolkit' ),
			'hiz'        => array( __( 'Scroll speed', 'puku-toolkit' ), array( 'yavas' => __( 'Slow', 'puku-toolkit' ), 'orta' => __( 'Medium', 'puku-toolkit' ), 'hizli' => __( 'Fast', 'puku-toolkit' ) ) ),
			'bitis'      => __( 'Countdown end', 'puku-toolkit' ),
			'gizle'      => array( __( 'Hide when time is up', 'puku-toolkit' ), 'acik' ),
			'bas'        => __( 'Show from', 'puku-toolkit' ),
			'son'        => __( 'Show until', 'puku-toolkit' ),
			'kapat'      => array( __( 'Close button', 'puku-toolkit' ), 'acik' ),
			'gun'        => array( __( 'Hidden after closing', 'puku-toolkit' ), 'gun' ),
			'sayfalar'   => array( __( 'Pages', 'puku-toolkit' ), array( 'hepsi' => __( 'All pages', 'puku-toolkit' ), 'ana' => __( 'Home page only', 'puku-toolkit' ), 'ana_haric' => __( 'All except the home page', 'puku-toolkit' ) ) ),
			'cihaz'      => array( __( 'Device', 'puku-toolkit' ), array( 'hepsi' => __( 'Every device', 'puku-toolkit' ), 'telefon' => __( 'Phones only', 'puku-toolkit' ), 'masaustu' => __( 'Computers only', 'puku-toolkit' ) ) ),
		);
		return $l;
	}

	/* ---------- Ön yüz ---------- */

	public static function onizleme_hazirla() {
		if ( ( isset( $_GET['_onz'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), self::NONCE ) && Erinay_Yardim::onizleme_gecerli( self::NONCE ) ) ) {
			self::$onizleme = self::temizle( Erinay_Yardim::girdi( 'get', self::girdi_turleri() ) );
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/** Çubuk bu istekte çıkacak mı. */
	private static function gosterilir_mi() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_embed() || is_robots() ) {
			return false;
		}
		foreach ( array( 'elementor-preview', 'fl_builder', 'et_fb', 'ct_builder', 'bricks', 'customize_changeset_uuid', 'erinay_form_onz' ) as $k ) {
			if ( Erinay_Yardim::sorgu_var( $k ) ) {
				return false;
			}
		}
		// Diğer modüllerin önizlemelerinde (çerez, WhatsApp ...) çubuk çıkmasın.
		if ( null === self::$onizleme && Erinay_Yardim::sorgu_var( 'erinay_onizleme' ) ) {
			return false;
		}
		if ( null !== self::$onizleme ) {
			return true;
		}
		$a = self::kayitli();
		if ( ! in_array( self::durum( $a ), array( 'yayinda', 'bekliyor' ), true ) ) {
			return false;
		}
		$ana = is_front_page() || is_home();
		if ( ( 'ana' === $a['sayfalar'] && ! $ana ) || ( 'ana_haric' === $a['sayfalar'] && $ana ) ) {
			return false;
		}
		return (bool) apply_filters( 'erinay_duyuru_goster', true );
	}

	public static function dosyalar() {
		if ( ! self::gosterilir_mi() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'erinay-duyuru', $url . 'duyuru.css', array(), self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/duyuru.css' ) );
		wp_enqueue_script( 'erinay-duyuru', $url . 'duyuru.js', array(), self::SURUM . '.' . (int) filemtime( __DIR__ . '/assets/duyuru.js' ), array( 'in_footer' => true ) );
	}

	public static function ust_cikti() {
		self::$basildi = true;
		if ( 'ust' === self::ayar( 'konum' ) && self::gosterilir_mi() ) {
			self::cikti();
		}
	}

	/** Alttaki çubuk; wp_body_open çalıştırmayan temalarda üstteki de buradan basılıp betikle yukarı taşınır. */
	public static function alt_cikti() {
		$konum = self::ayar( 'konum' );
		if ( ( 'alt' === $konum || ! self::$basildi ) && self::gosterilir_mi() ) {
			self::cikti();
		}
	}

	/** Bağlantıyı basar: adres esc_url, sınıf esc_attr, yazı esc_html. */
	private static function link_bas( $url, $sinif, $yeni, $yazi, $ok = false ) {
		echo '<a class="' . esc_attr( $sinif ) . '" href="' . esc_url( $url ) . '"' . ( $yeni ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $yazi ) . ( $ok ? ' <span aria-hidden="true">→</span>' : '' ) . '</a>';
	}

	public static function cikti() {
		static $basti = false;
		if ( $basti ) {
			return;
		}
		$basti = true;

		$a      = self::ayar();
		$onz    = null !== self::$onizleme;
		$sablon = $a['sablon'];
		$bitis  = 'sayac' === $sablon ? self::zaman( $a['bitis'] ) : 0;
		$son    = self::zaman( $a['son'] );
		if ( $bitis && $a['gizle'] && ( ! $son || $bitis < $son ) ) {
			$son = $bitis;
		}
		$bas = self::zaman( $a['bas'] );

		$sinif = array( 'pkd', 'pkd-' . $sablon, 'pkd-' . $a['konum'] );
		if ( $a['sabit'] ) {
			$sinif[] = 'pkd-sabit';
		}
		if ( $a['kapat'] ) {
			$sinif[] = 'pkd-kapanir';
		}
		if ( 'hepsi' !== $a['cihaz'] && ! $onz ) {
			$sinif[] = 'pkd-c-' . $a['cihaz'];
		}
		$stil = '--pkd-zemin:' . $a['renk'] . ';--pkd-yazi:' . self::yazi_rengi( $a['renk'] )
			. ';--pkd-dugme:' . $a['dugme_renk'] . ';--pkd-dugme-yazi:' . self::yazi_rengi( $a['dugme_renk'] )
			. ';--pkd-rozet:' . $a['rozet_renk'] . ';--pkd-rozet-yazi:' . self::yazi_rengi( $a['rozet_renk'] );
		$hiz  = array( 'yavas' => 40, 'orta' => 70, 'hizli' => 110 );

		$veri = array(
			'anahtar' => self::anahtar( $a ),
			'gun'     => (int) $a['gun'],
			'konum'   => $a['konum'],
		);
		if ( $onz ) {
			$veri['onz'] = 1;
		} else {
			if ( $bas ) {
				$veri['bas'] = $bas * 1000;
			}
			if ( $son ) {
				$veri['son'] = $son * 1000;
			}
		}
		if ( 'kayan' === $sablon ) {
			$veri['hiz'] = $hiz[ $a['hiz'] ];
		}
		$link = $a['link_url'] ? $a['link_url'] : ( $onz && $a['link_yazi'] ? '#' : '' );

		echo '<div id="pk-duyuru" class="' . esc_attr( implode( ' ', $sinif ) ) . '" style="' . esc_attr( $stil ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'puku-toolkit' ) . '"';
		foreach ( $veri as $k => $d ) {
			echo ' data-' . esc_attr( sanitize_key( $k ) ) . '="' . esc_attr( $d ) . '"';
		}
		echo '><div class="pkd-ic">';

		if ( 'kayan' === $sablon ) {
			$m     = $a['mesajlar'] ? $a['mesajlar'] : array( $a['metin'] );
			$izin  = self::izinli_html();
			$yeni  = ! empty( $a['yeni_sekme'] );
			$grup  = static function () use ( $m, $izin, $yeni ) {
				foreach ( $m as $s ) {
					$p = array_map( 'trim', explode( ' | ', $s, 2 ) );
					$u = isset( $p[1] ) ? $p[1] : '';
					echo '<span class="pkd-oge">';
					if ( $u ) {
						echo '<a href="' . esc_url( $u ) . '"' . ( $yeni ? ' target="_blank" rel="noopener"' : '' ) . '>' . wp_kses( $p[0], $izin ) . '</a>';
					} else {
						echo wp_kses( $p[0], $izin );
					}
					echo '</span><span class="pkd-ayrac" aria-hidden="true">✦</span>';
				}
			};
			// İkinci grup döngünün dikişsiz olması için; ekran okuyucu bir kez okusun.
			echo '<div class="pkd-akis"><div class="pkd-serit"><div class="pkd-grup">';
			$grup();
			echo '</div><div class="pkd-grup" aria-hidden="true">';
			$grup();
			echo '</div></div></div>';
		} else {
			if ( 'sayac' === $sablon && '' !== $a['rozet'] ) {
				echo '<span class="pkd-rozet">' . esc_html( $a['rozet'] ) . '</span>';
			}
			echo '<p class="pkd-metin">' . wp_kses( $a['metin'], self::izinli_html() );
			if ( 'sade' === $sablon && $link && $a['link_yazi'] ) {
				echo ' ';
				self::link_bas( $link, 'pkd-link', $a['yeni_sekme'], $a['link_yazi'], true );
			}
			echo '</p>';
			if ( 'sayac' === $sablon ) {
				$hedef = $bitis ? $bitis : ( $onz ? time() + 3 * DAY_IN_SECONDS + 5 * HOUR_IN_SECONDS + 42 * MINUTE_IN_SECONDS : 0 );
				if ( $hedef ) {
					$k = max( 0, $hedef - time() );
					echo '<span class="pkd-geri" data-bitis="' . esc_attr( $hedef * 1000 ) . '" role="timer" aria-label="' . esc_attr__( 'Time left', 'puku-toolkit' ) . '">'
						. '<span class="pkd-k"><b data-b="g">' . esc_html( str_pad( (string) floor( $k / DAY_IN_SECONDS ), 2, '0', STR_PAD_LEFT ) ) . '</b><small>' . esc_html__( 'days', 'puku-toolkit' ) . '</small></span>'
						. '<span class="pkd-k"><b data-b="s">' . esc_html( str_pad( (string) floor( ( $k % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ), 2, '0', STR_PAD_LEFT ) ) . '</b><small>' . esc_html__( 'hours', 'puku-toolkit' ) . '</small></span>'
						. '<span class="pkd-k"><b data-b="d">' . esc_html( str_pad( (string) floor( ( $k % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ), 2, '0', STR_PAD_LEFT ) ) . '</b><small>' . esc_html__( 'min', 'puku-toolkit' ) . '</small></span>'
						. '</span>';
				}
				if ( $link && $a['link_yazi'] ) {
					self::link_bas( $link, 'pkd-dugme', $a['yeni_sekme'], $a['link_yazi'] );
				}
			}
		}
		if ( $a['kapat'] ) {
			echo '<button type="button" class="pkd-kapat" aria-label="' . esc_attr__( 'Close the announcement', 'puku-toolkit' ) . '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button>';
		}
		echo '</div></div>';
		// Kapatılmış ya da zamanı dışında olan çubuk ekrana hiç gelmeden kaldırılır (önbellekli sayfalarda da).
		// Çubuğun hemen arkasında çalışmalı (titreme olmasın), bu yüzden çekirdeğin satır içi betik işlevi kullanılır.
		wp_print_inline_script_tag( "!function(b){if(!b)return;var d=b.dataset,n=Date.now(),x;if(d.onz)return;try{x=(d.gun==='0'?sessionStorage:localStorage).getItem('pkDuyuru')}catch(e){}if(x){x=x.split('|');if(x[0]===d.anahtar&&+x[1]>n)return b.remove()}if((d.bas&&n<+d.bas)||(d.son&&n>+d.son))b.remove()}(document.getElementById('pk-duyuru'));" );
	}
}

Erinay_Duyuru::baslat();
