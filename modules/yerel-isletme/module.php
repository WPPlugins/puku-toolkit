<?php
/**
 * Module Name: Local Business Info
 * Description: Tells Google your business name, address, phone, location and opening hours as structured data (schema).
 * Version: 0.1.0
 * Icon: dashicons-location-alt
 * Category: araclar
 * Replaces: Yoast Local SEO
 * Conflicts: wordpress-seo-local/local-seo.php
 * Settings: erinay-yerel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/sayfa.php';

final class Erinay_Yerel {

	const SECENEK = 'erinay_yerel';

	/** schema.org türü => Türkçe ad. */
	public static function turler() {
		return array(
			'LocalBusiness'               => __( 'General business', 'puku-toolkit' ),
			'ProfessionalService'         => __( 'Professional service / office', 'puku-toolkit' ),
			'Store'                       => __( 'Store', 'puku-toolkit' ),
			'Restaurant'                  => __( 'Restaurant', 'puku-toolkit' ),
			'CafeOrCoffeeShop'            => __( 'Cafe', 'puku-toolkit' ),
			'Bakery'                      => __( 'Bakery / patisserie', 'puku-toolkit' ),
			'FastFoodRestaurant'          => __( 'Fast food', 'puku-toolkit' ),
			'BarOrPub'                    => __( 'Bar / pub', 'puku-toolkit' ),
			'Hotel'                       => __( 'Hotel', 'puku-toolkit' ),
			'BedAndBreakfast'             => __( 'Guest house', 'puku-toolkit' ),
			'TravelAgency'                => __( 'Travel agency', 'puku-toolkit' ),
			'BeautySalon'                 => __( 'Beauty salon', 'puku-toolkit' ),
			'HairSalon'                   => __( 'Hairdresser / barber', 'puku-toolkit' ),
			'DaySpa'                      => __( 'Spa', 'puku-toolkit' ),
			'ExerciseGym'                 => __( 'Gym', 'puku-toolkit' ),
			'Dentist'                     => __( 'Dentist', 'puku-toolkit' ),
			'MedicalClinic'               => __( 'Clinic', 'puku-toolkit' ),
			'Physician'                   => __( 'Doctor\'s office', 'puku-toolkit' ),
			'Optician'                    => __( 'Optician', 'puku-toolkit' ),
			'Pharmacy'                    => __( 'Pharmacy', 'puku-toolkit' ),
			'VeterinaryCare'              => __( 'Veterinarian', 'puku-toolkit' ),
			'Attorney'                    => __( 'Lawyer / law firm', 'puku-toolkit' ),
			'Notary'                      => __( 'Notary', 'puku-toolkit' ),
			'AccountingService'           => __( 'Accounting', 'puku-toolkit' ),
			'InsuranceAgency'             => __( 'Insurance agency', 'puku-toolkit' ),
			'RealEstateAgent'             => __( 'Real estate agency', 'puku-toolkit' ),
			'HomeAndConstructionBusiness' => __( 'Construction / renovation', 'puku-toolkit' ),
			'Electrician'                 => __( 'Electrician', 'puku-toolkit' ),
			'Plumber'                     => __( 'Plumber', 'puku-toolkit' ),
			'HVACBusiness'                => __( 'Heating / air conditioning service', 'puku-toolkit' ),
			'AutoRepair'                  => __( 'Car repair', 'puku-toolkit' ),
			'AutoDealer'                  => __( 'Car dealer', 'puku-toolkit' ),
			'AutoPartsStore'              => __( 'Car parts', 'puku-toolkit' ),
			'ClothingStore'               => __( 'Clothing store', 'puku-toolkit' ),
			'ShoeStore'                   => __( 'Shoe store', 'puku-toolkit' ),
			'JewelryStore'                => __( 'Jewelry store', 'puku-toolkit' ),
			'FurnitureStore'              => __( 'Furniture store', 'puku-toolkit' ),
			'ElectronicsStore'            => __( 'Electronics store', 'puku-toolkit' ),
			'HardwareStore'               => __( 'Hardware store', 'puku-toolkit' ),
			'Florist'                     => __( 'Florist', 'puku-toolkit' ),
			'PetStore'                    => __( 'Pet shop', 'puku-toolkit' ),
			'GroceryStore'                => __( 'Grocery store', 'puku-toolkit' ),
			'ChildCare'                   => __( 'Child care', 'puku-toolkit' ),
			'DryCleaningOrLaundry'        => __( 'Dry cleaning / laundry', 'puku-toolkit' ),
			'MovingCompany'               => __( 'Moving company', 'puku-toolkit' ),
			'Locksmith'                   => __( 'Locksmith', 'puku-toolkit' ),
		);
	}

	/** Gün anahtarı => array( Türkçe ad, schema.org adı ). */
	public static function gunler() {
		return array(
			'pzt' => array( __( 'Monday', 'puku-toolkit' ), 'Monday' ),
			'sal' => array( __( 'Tuesday', 'puku-toolkit' ), 'Tuesday' ),
			'car' => array( __( 'Wednesday', 'puku-toolkit' ), 'Wednesday' ),
			'per' => array( __( 'Thursday', 'puku-toolkit' ), 'Thursday' ),
			'cum' => array( __( 'Friday', 'puku-toolkit' ), 'Friday' ),
			'cmt' => array( __( 'Saturday', 'puku-toolkit' ), 'Saturday' ),
			'paz' => array( __( 'Sunday', 'puku-toolkit' ), 'Sunday' ),
		);
	}

	public static function varsayilan() {
		$s = array();
		foreach ( array_keys( self::gunler() ) as $g ) {
			$hs      = in_array( $g, array( 'cmt', 'paz' ), true );
			$s[ $g ] = array( 'durum' => $hs ? 'kapali' : 'acik', 'ac' => '09:00', 'kapa' => '18:00' );
		}
		return array(
			'tur'       => 'LocalBusiness',
			'ad'        => '',
			'aciklama'  => '',
			'logo_id'   => 0,
			'gorsel_id' => 0,
			'telefon'   => '',
			'eposta'    => '',
			'sokak'     => '',
			'ilce'      => '',
			'il'        => '',
			'posta'     => '',
			'ulke'      => self::varsayilan_ulke(),
			'harita'    => '',
			'enlem'     => '',
			'boylam'    => '',
			'saat_ekle' => 0,
			'saatler'   => $s,
			'fiyat'     => '',
			'sosyal'    => array(),
			'bolge'     => '',
			'yer'       => 'ana',
		);
	}

	/** Varsayılan ülke kodu sitenin dilinden (tr_TR → TR, en_US → US); okunamazsa TR. */
	public static function varsayilan_ulke() {
		$p = explode( '_', (string) get_locale() );
		return isset( $p[1] ) && preg_match( '/^[A-Z]{2}$/', $p[1] ) ? $p[1] : 'TR';
	}

	public static function kayitli() {
		$a = wp_parse_args( (array) get_option( self::SECENEK, array() ), self::varsayilan() );
		$a['saatler'] = wp_parse_args( (array) $a['saatler'], self::varsayilan()['saatler'] );
		return $a;
	}

	private static function saat( $s, $vars ) {
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $s ) ? $s : $vars;
	}

	private static function koordinat( $s, $sinir ) {
		$s = str_replace( ',', '.', trim( (string) $s ) );
		if ( ! is_numeric( $s ) || abs( (float) $s ) > $sinir ) {
			return '';
		}
		return (string) round( (float) $s, 7 );
	}

	/** Google Haritalar bağlantısından enlem/boylam. Kısa bağlantı (maps.app.goo.gl) bir kez açılıp yönlendirmesine bakılır. */
	public static function haritadan_konum( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( preg_match( '/(^|\.)(goo\.gl|maps\.app\.goo\.gl|g\.co)$/', $host ) ) {
			for ( $i = 0; $i < 3; $i++ ) {
				$c = wp_remote_get( $url, array( 'redirection' => 0, 'timeout' => 6 ) );
				$y = is_wp_error( $c ) ? '' : (string) wp_remote_retrieve_header( $c, 'location' );
				if ( '' === $y ) {
					break;
				}
				$url = $y;
				if ( false !== strpos( $url, '@' ) || false !== strpos( $url, '!3d' ) ) {
					break;
				}
			}
		}
		$url = rawurldecode( $url );
		$k   = '(-?\d{1,3}\.\d+)';
		if ( preg_match( '/!3d' . $k . '!4d' . $k . '/', $url, $m ) || preg_match( '/@' . $k . ',' . $k . '/', $url, $m ) || preg_match( '/[?&](?:q|ll|query|center)=' . $k . ',\s*' . $k . '/', $url, $m ) ) {
			return array( $m[1], $m[2] );
		}
		return null;
	}

	/** Formdan gelen değerleri temizler. */
	public static function temizle( $p ) {
		$v = self::varsayilan();
		$e = self::kayitli();
		$a = $v;

		$a['tur']       = isset( $p['tur'] ) && isset( self::turler()[ $p['tur'] ] ) ? $p['tur'] : $v['tur'];
		$a['ad']        = isset( $p['ad'] ) ? mb_substr( sanitize_text_field( $p['ad'] ), 0, 120 ) : '';
		$a['aciklama']  = isset( $p['aciklama'] ) ? mb_substr( sanitize_textarea_field( $p['aciklama'] ), 0, 500 ) : '';
		$a['logo_id']   = isset( $p['logo_id'] ) ? absint( $p['logo_id'] ) : 0;
		$a['gorsel_id'] = isset( $p['gorsel_id'] ) ? absint( $p['gorsel_id'] ) : 0;
		$a['telefon']   = isset( $p['telefon'] ) ? substr( preg_replace( '/[^\d+\s()\-]/', '', (string) $p['telefon'] ), 0, 25 ) : '';
		$a['eposta']    = isset( $p['eposta'] ) && is_email( trim( (string) $p['eposta'] ) ) ? sanitize_email( $p['eposta'] ) : '';
		foreach ( array( 'sokak' => 200, 'ilce' => 60, 'il' => 60, 'posta' => 10 ) as $k => $uz ) {
			$a[ $k ] = isset( $p[ $k ] ) ? mb_substr( sanitize_text_field( $p[ $k ] ), 0, $uz ) : '';
		}
		$a['ulke']   = isset( $p['ulke'] ) && preg_match( '/^[A-Za-z]{2}$/', (string) $p['ulke'] ) ? strtoupper( $p['ulke'] ) : 'TR';
		$a['harita'] = isset( $p['harita'] ) ? esc_url_raw( trim( (string) $p['harita'] ) ) : '';
		$a['enlem']  = isset( $p['enlem'] ) ? self::koordinat( $p['enlem'], 90 ) : '';
		$a['boylam'] = isset( $p['boylam'] ) ? self::koordinat( $p['boylam'], 180 ) : '';
		// Harita bağlantısı değiştiyse ve konum boşsa ya da eskisinden geliyorsa bağlantıdan oku.
		if ( $a['harita'] && ( '' === $a['enlem'] || $a['harita'] !== $e['harita'] ) ) {
			$k = self::haritadan_konum( $a['harita'] );
			if ( $k ) {
				$a['enlem']  = self::koordinat( $k[0], 90 );
				$a['boylam'] = self::koordinat( $k[1], 180 );
			}
		}
		if ( '' === $a['enlem'] || '' === $a['boylam'] ) {
			$a['enlem']  = '';
			$a['boylam'] = '';
		}

		$a['saat_ekle'] = empty( $p['saat_ekle'] ) ? 0 : 1;
		$gelen          = isset( $p['saatler'] ) && is_array( $p['saatler'] ) ? $p['saatler'] : array();
		foreach ( $v['saatler'] as $g => $vs ) {
			$x                  = isset( $gelen[ $g ] ) && is_array( $gelen[ $g ] ) ? $gelen[ $g ] : array();
			$a['saatler'][ $g ] = array(
				'durum' => isset( $x['durum'] ) && in_array( $x['durum'], array( 'acik', 'kapali', '24' ), true ) ? $x['durum'] : $vs['durum'],
				'ac'    => self::saat( isset( $x['ac'] ) ? $x['ac'] : '', $vs['ac'] ),
				'kapa'  => self::saat( isset( $x['kapa'] ) ? $x['kapa'] : '', $vs['kapa'] ),
			);
		}

		$a['fiyat'] = isset( $p['fiyat'] ) ? mb_substr( sanitize_text_field( $p['fiyat'] ), 0, 30 ) : '';
		$satir      = isset( $p['sosyal'] ) ? preg_split( '/[\s,]+/', (string) $p['sosyal'] ) : array();
		$a['sosyal'] = array_slice( array_values( array_unique( array_filter( array_map( 'esc_url_raw', array_filter( $satir, function ( $s ) {
			return (bool) preg_match( '#^https?://#i', $s );
		} ) ) ) ) ), 0, 15 );
		$a['bolge'] = isset( $p['bolge'] ) ? mb_substr( sanitize_text_field( $p['bolge'] ), 0, 300 ) : '';
		$a['yer']   = isset( $p['yer'] ) && 'hepsi' === $p['yer'] ? 'hepsi' : 'ana';
		return $a;
	}

	/* ---------- Kurulum ---------- */

	public static function baslat() {
		add_filter( 'erinay_islem_alan_adlari', array( __CLASS__, 'alan_adlari' ) );
		add_filter( 'erinay_islem_izlenen_ayarlar', array( __CLASS__, 'izlenen' ) );
		add_action( 'erinay_modul_acildi_yerel-isletme', array( __CLASS__, 'ilk_kurulum' ) );
		add_action( 'wp_head', array( __CLASS__, 'cikti' ), 30 );
		Erinay_Yerel_Sayfa::baslat();
	}

	/** İlk açılışta bilinen bilgilerle doldurur: site adı, iletişim butonundaki telefon, tema logosu. */
	public static function ilk_kurulum() {
		if ( get_option( self::SECENEK ) ) {
			return;
		}
		$a       = self::varsayilan();
		$a['ad'] = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$a['aciklama'] = wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES );
		$i       = (array) get_option( 'erinay_iletisim', array() );
		if ( ! empty( $i['telefon'] ) ) {
			$a['telefon'] = $i['telefon'];
		} elseif ( ! empty( $i['whatsapp'] ) ) {
			$a['telefon'] = '+' . ltrim( $i['whatsapp'], '+' );
		}
		$a['logo_id'] = (int) get_theme_mod( 'custom_logo' );
		update_option( self::SECENEK, $a, false );
	}

	public static function izlenen( $l ) {
		$l[ self::SECENEK ] = __( 'Local business info', 'puku-toolkit' );
		return $l;
	}

	public static function alan_adlari( $l ) {
		$l[ self::SECENEK ] = array(
			'tur'       => array( __( 'Business type', 'puku-toolkit' ), self::turler() ),
			'ad'        => __( 'Business name', 'puku-toolkit' ),
			'aciklama'  => __( 'Description', 'puku-toolkit' ),
			'logo_id'   => __( 'Logo', 'puku-toolkit' ),
			'gorsel_id' => __( 'Image', 'puku-toolkit' ),
			'telefon'   => __( 'Phone', 'puku-toolkit' ),
			'eposta'    => __( 'Email', 'puku-toolkit' ),
			'sokak'     => __( 'Address', 'puku-toolkit' ),
			'ilce'      => __( 'City / district', 'puku-toolkit' ),
			'il'        => __( 'Region / province', 'puku-toolkit' ),
			'posta'     => __( 'Postal code', 'puku-toolkit' ),
			'ulke'      => __( 'Country', 'puku-toolkit' ),
			'harita'    => __( 'Map link', 'puku-toolkit' ),
			'enlem'     => __( 'Latitude', 'puku-toolkit' ),
			'boylam'    => __( 'Longitude', 'puku-toolkit' ),
			'saat_ekle' => array( __( 'Opening hours', 'puku-toolkit' ), 'acik' ),
			'saatler'   => __( 'Hours', 'puku-toolkit' ),
			'fiyat'     => __( 'Price range', 'puku-toolkit' ),
			'sosyal'    => __( 'Social accounts', 'puku-toolkit' ),
			'bolge'     => __( 'Service area', 'puku-toolkit' ),
			'yer'       => array( __( 'Pages it is added to', 'puku-toolkit' ), array( 'ana' => __( 'Home page only', 'puku-toolkit' ), 'hepsi' => __( 'All pages', 'puku-toolkit' ) ) ),
		);
		return $l;
	}

	/* ---------- Şema ---------- */

	/** Şema eklenebilecek kadar bilgi var mı: ad ve (adres ya da telefon). */
	public static function yeterli( $a ) {
		return '' !== $a['ad'] && ( '' !== $a['sokak'] || '' !== $a['telefon'] );
	}

	/** JSON-LD dizisi. */
	public static function sema( $a = null ) {
		$a   = $a ? $a : self::kayitli();
		$ana = home_url( '/' );
		$s   = array(
			'@context' => 'https://schema.org',
			'@type'    => $a['tur'],
			'@id'      => $ana . '#yerel-isletme',
			'name'     => $a['ad'],
			'url'      => $ana,
		);
		if ( '' !== $a['aciklama'] ) {
			$s['description'] = $a['aciklama'];
		}
		$logo = Erinay_Yardim::logo_url( $a['logo_id'], 'full' );
		if ( $logo ) {
			$s['logo'] = $logo;
		}
		$gorsel = $a['gorsel_id'] ? wp_get_attachment_image_url( $a['gorsel_id'], 'full' ) : '';
		if ( $gorsel || $logo ) {
			$s['image'] = $gorsel ? $gorsel : $logo;
		}
		if ( '' !== $a['telefon'] ) {
			$s['telephone'] = $a['telefon'];
		}
		if ( '' !== $a['eposta'] ) {
			$s['email'] = $a['eposta'];
		}
		if ( '' !== $a['sokak'] || '' !== $a['il'] ) {
			$adr = array( '@type' => 'PostalAddress' );
			foreach ( array( 'sokak' => 'streetAddress', 'ilce' => 'addressLocality', 'il' => 'addressRegion', 'posta' => 'postalCode', 'ulke' => 'addressCountry' ) as $k => $sk ) {
				if ( '' !== $a[ $k ] ) {
					$adr[ $sk ] = $a[ $k ];
				}
			}
			$s['address'] = $adr;
		}
		if ( '' !== $a['enlem'] && '' !== $a['boylam'] ) {
			$s['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $a['enlem'], 'longitude' => (float) $a['boylam'] );
		}
		if ( '' !== $a['harita'] ) {
			$s['hasMap'] = $a['harita'];
		}
		if ( $a['saat_ekle'] ) {
			$grup = array();
			foreach ( self::gunler() as $g => $ad ) {
				$x = $a['saatler'][ $g ];
				if ( 'kapali' === $x['durum'] ) {
					continue;
				}
				$ar = '24' === $x['durum'] ? '00:00-23:59' : $x['ac'] . '-' . $x['kapa'];
				$grup[ $ar ][] = $ad[1];
			}
			$o = array();
			foreach ( $grup as $ar => $gunler ) {
				list( $ac, $kapa ) = explode( '-', $ar );
				$o[] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $gunler, 'opens' => $ac, 'closes' => $kapa );
			}
			if ( $o ) {
				$s['openingHoursSpecification'] = $o;
			}
		}
		if ( '' !== $a['fiyat'] ) {
			$s['priceRange'] = $a['fiyat'];
		}
		if ( '' !== $a['bolge'] ) {
			$b = array_values( array_filter( array_map( 'trim', explode( ',', $a['bolge'] ) ) ) );
			$s['areaServed'] = 1 === count( $b ) ? $b[0] : $b;
		}
		if ( $a['sosyal'] ) {
			$s['sameAs'] = array_values( $a['sosyal'] );
		}
		return (array) apply_filters( 'erinay_yerel_sema', $s, $a );
	}

	public static function json( $a = null ) {
		return wp_json_encode( self::sema( $a ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
	}

	public static function cikti() {
		if ( is_admin() || is_feed() || is_404() ) {
			return;
		}
		$a = self::kayitli();
		if ( ! self::yeterli( $a ) || ( 'ana' === $a['yer'] && ! is_front_page() ) ) {
			return;
		}
		// Yapılandırılmış veri (JSON-LD), çalıştırılan bir betik değildir. "</" dizisi kaçırılır.
		$j = wp_json_encode( self::sema( $a ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
		wp_print_inline_script_tag(
			$j,
			array(
				'type'              => 'application/ld+json',
				'data-erinay-cerez' => 'muaf',
			)
		);
	}

	/** Eksik bilgi listesi: array( ad, tamam_mi, zorunlu_mu, ipucu ). */
	public static function kontrol( $a ) {
		$saat = false;
		foreach ( $a['saatler'] as $x ) {
			if ( 'kapali' !== $x['durum'] ) {
				$saat = true;
			}
		}
		return array(
			array( __( 'Business name', 'puku-toolkit' ), '' !== $a['ad'], true, __( 'Write it exactly as in your Google business profile.', 'puku-toolkit' ) ),
			array( __( 'Address', 'puku-toolkit' ), '' !== $a['sokak'] && '' !== $a['il'], true, __( 'Street, number and region. Must match the address in your profile.', 'puku-toolkit' ) ),
			array( __( 'Phone', 'puku-toolkit' ), '' !== $a['telefon'], true, __( 'With the country code: +90 …', 'puku-toolkit' ) ),
			array( __( 'Image or logo', 'puku-toolkit' ), (bool) Erinay_Yardim::logo_url( $a['logo_id'] ) || $a['gorsel_id'], true, __( 'Google wants an image for rich results.', 'puku-toolkit' ) ),
			array( __( 'Map location', 'puku-toolkit' ), '' !== $a['enlem'], false, __( 'Paste the Google Maps link; the location is read automatically.', 'puku-toolkit' ) ),
			array( __( 'Opening hours', 'puku-toolkit' ), $a['saat_ekle'] && $saat, false, __( 'For the "open now" info in search.', 'puku-toolkit' ) ),
			array( __( 'Price range', 'puku-toolkit' ), '' !== $a['fiyat'], false, __( 'Recommended for businesses such as restaurants and hotels: $$', 'puku-toolkit' ) ),
			array( __( 'Social accounts', 'puku-toolkit' ), (bool) $a['sosyal'], false, __( 'Instagram, Facebook, Google profile links.', 'puku-toolkit' ) ),
		);
	}
}

Erinay_Yerel::baslat();
