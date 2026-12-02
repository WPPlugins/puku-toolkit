<?php
/**
 * Modüllerin ortak yardımcıları.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Erinay_Yardim {

	/**
	 * Bilinen önbellek eklentilerinin tamamını temizler. Sayfanın görünümünü değiştiren
	 * ayarlardan sonra çağrılır; yoksa ziyaretçi önbellekteki eski sayfayı görür.
	 */
	public static function onbellek_temizle() {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache eklentisinin kendi temizleme kancası; o eklenti yoksa hiçbir şey olmaz
		if ( function_exists( 'rocket_clean_domain' ) ) { // WP Rocket.
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {      // W3 Total Cache.
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) { // WP Super Cache.
			wp_cache_clear_cache();
		}
		do_action( 'erinay_onbellek_temizle' );
		wp_cache_flush();
	}

	/**
	 * Önizlemeli ayar sayfasının ortak dosyalarını yükler.
	 *
	 * @param string $onizleme_url Önizleme penceresinde açılacak adres.
	 * @param string $nonce_eylem  Önizleme isteğini doğrulayacak nonce eylemi.
	 */
	public static function ayar_dosyalari( $onizleme_url, $nonce_eylem ) {
		wp_enqueue_media();
		// Sürüm dosya tarihinden: güncellemeden sonra tarayıcı eski dosyayı kullanmasın.
		wp_enqueue_style( 'erinay-ayar-sayfasi', ERINAY_URL . 'admin/ayar-sayfasi.css', array(), (string) filemtime( ERINAY_YOL . 'admin/ayar-sayfasi.css' ) );
		wp_enqueue_script( 'erinay-ayar-sayfasi', ERINAY_URL . 'admin/ayar-sayfasi.js', array(), (string) filemtime( ERINAY_YOL . 'admin/ayar-sayfasi.js' ), true );
		wp_localize_script(
			'erinay-ayar-sayfasi',
			'erinayAyar',
			array(
				'onizlemeUrl' => $onizleme_url,
				'nonce'       => wp_create_nonce( $nonce_eylem ),
				'sec'         => __( 'Select', 'puku-toolkit' ),
				'logoSec'     => __( 'Choose logo', 'puku-toolkit' ),
				'arkaSec'     => __( 'Choose background image', 'puku-toolkit' ),
			)
		);
	}

	/**
	 * Formdan (POST) ya da ayar önizlemesinden (GET) gelen veriyi okunduğu anda temizler ve dizi olarak döndürür.
	 * Ham istek dizisi hiçbir yere verilmez. Her değer, iç içe dizilerde de, türüne göre temizlenir:
	 *   varsayılan    sanitize_textarea_field (etiketler, geçersiz karakterler atılır; satır sonları kalır)
	 *   'url'         esc_url_raw
	 *   'url_satir'   her satır ayrı ayrı esc_url_raw (satır başına bir adres yazılan kutular)
	 *   'html'        wp_kses_post (modül ardından kendi dar etiket listesine indirir)
	 *   'etiketsiz'   wp_strip_all_tags (betik kalıbı gibi % ve özel karakterlerin korunması gereken satırlar)
	 *   'atla'        hiç alınmaz (ör. şifre: çağıran ayrıca okur)
	 * Nonce ve yetki denetimini çağıran işlev yapar. Modülün temizle() işlevi ardından her alanı ayrıca kendi
	 * kuralıyla doğrular (izin verilen değerler, renk, sayı aralığı, uzunluk).
	 *
	 * @param string $kaynak 'post' ya da 'get'.
	 * @param array  $turler Anahtar => tür.
	 * @return array
	 */
	public static function girdi( $kaynak, $turler = array() ) {
		// Nonce ve yetki her çağıranda bu işlevden önce denetlenir (check_admin_referer / onizleme_gecerli); değerler aşağıda tek tek temizlenir.
		$istek = 'get' === $kaynak ? $_GET : $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- yukarıdaki açıklama
		$sonuc = array();
		foreach ( array_keys( $istek ) as $ham_anahtar ) {
			$a   = sanitize_key( $ham_anahtar );
			$tur = isset( $turler[ $a ] ) ? $turler[ $a ] : 'metin';
			if ( '' === $a || 'atla' === $tur ) {
				continue;
			}
			switch ( $tur ) {
				case 'url':
					$sonuc[ $a ] = map_deep( wp_unslash( $istek[ $ham_anahtar ] ), 'esc_url_raw' );
					break;
				case 'url_satir':
					$sonuc[ $a ] = map_deep( wp_unslash( $istek[ $ham_anahtar ] ), array( __CLASS__, 'url_satirlari' ) );
					break;
				case 'html':
					$sonuc[ $a ] = map_deep( wp_unslash( $istek[ $ham_anahtar ] ), 'wp_kses_post' );
					break;
				case 'etiketsiz':
					$sonuc[ $a ] = map_deep( wp_unslash( $istek[ $ham_anahtar ] ), 'wp_strip_all_tags' );
					break;
				default:
					$sonuc[ $a ] = map_deep( wp_unslash( $istek[ $ham_anahtar ] ), 'sanitize_textarea_field' );
			}
		}
		return $sonuc;
	}

	/**
	 * Yalnız ekranı biçimlendiren adres parametresini okur: sekme, filtre, arama, sayfa numarası, bildirim kodu.
	 * Değer okunduğu anda temizlenir ('key' sanitize_key, 'int' absint, 'metin' sanitize_text_field). Bu değere dayanarak
	 * hiçbir kayıt değişmez; durum değiştiren her işlem POST + nonce + yetki ile ayrı işlevlerde yapılır. Bu yüzden nonce
	 * istenmez (sayfa yer imine eklenebilir, filtre bağlantısı paylaşılabilir).
	 *
	 * @param string $ad  Parametre adı.
	 * @param string $tur 'key', 'int' ya da 'metin'.
	 * @return string|int
	 */
	public static function sorgu( $ad, $tur = 'key' ) {
		$ham = isset( $_GET[ $ad ] ) && is_scalar( $_GET[ $ad ] ) ? sanitize_text_field( wp_unslash( $_GET[ $ad ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yalnız görüntüleme parametresi, durum değiştirmez (yukarıdaki açıklama)
		if ( 'int' === $tur ) {
			return absint( $ham );
		}
		return 'metin' === $tur ? $ham : sanitize_key( $ham );
	}

	/**
	 * Adreste bu parametre var mı (değeri önemsiz; ör. sayfa oluşturucunun düzenleme ekranı ?fl_builder). Yalnız
	 * görüntüleme kararı içindir, durum değiştirmez; bu yüzden nonce istenmez (sorgu() ile aynı kural).
	 */
	public static function sorgu_var( $ad ) {
		return isset( $_GET[ $ad ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yalnız görüntüleme kararı, durum değiştirmez
	}

	/**
	 * İstekte (adres ya da form) bu bayrak dolu mu. Yalnız WordPress'in kendi giriş akışındaki görünüm bayrakları için
	 * (ör. interim-login: oturum süresi dolunca panelde açılan küçük giriş penceresi). Durum değiştirmez.
	 */
	public static function istek_bayragi( $ad ) {
		return ! empty( $_REQUEST[ $ad ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yalnız görünüm bayrağı, durum değiştirmez
	}

	/**
	 * Yol, sunucunun open_basedir sınırı içinde mi. Sınırın dışındaki bir yola is_file() bile uyarı verdiği için
	 * dosya denetiminden önce bakılır (uyarıyı @ ile susturmak yerine).
	 */
	public static function yol_erisilebilir( $yol ) {
		$sinir = (string) ini_get( 'open_basedir' );
		if ( '' === $sinir ) {
			return true;
		}
		$yol = wp_normalize_path( (string) $yol );
		foreach ( explode( PATH_SEPARATOR, $sinir ) as $k ) {
			$k = wp_normalize_path( trim( $k ) );
			if ( '' !== $k && 0 === strpos( $yol, rtrim( $k, '/' ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Eklentinin kendi simgelerinde (satır içi SVG) izin verilen etiketler, wp_kses için. */
	public static function svg_izinli() {
		$ortak = array( 'class' => true, 'fill' => true, 'opacity' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'transform' => true );
		return array(
			'svg'      => array_merge( $ortak, array( 'xmlns' => true, 'viewbox' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true, 'role' => true ) ),
			'g'        => $ortak,
			'path'     => array_merge( $ortak, array( 'd' => true, 'fill-rule' => true, 'clip-rule' => true ) ),
			'rect'     => array_merge( $ortak, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
			'circle'   => array_merge( $ortak, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
			'ellipse'  => array_merge( $ortak, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
			'line'     => array_merge( $ortak, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
			'polyline' => array_merge( $ortak, array( 'points' => true ) ),
			'polygon'  => array_merge( $ortak, array( 'points' => true ) ),
		);
	}

	/** Yerel dosya işlemleri için WordPress'in doğrudan dosya sistemi sınıfı (yalnız bu sunucudaki dosyalar). */
	private static function dosya_sistemi() {
		static $fs = null;
		if ( null === $fs ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			$fs = new WP_Filesystem_Direct( null );
		}
		return $fs;
	}

	/** Dosyaya yazar (WP_Filesystem). @return bool */
	public static function dosya_yaz( $yol, $icerik ) {
		return (bool) self::dosya_sistemi()->put_contents( $yol, (string) $icerik, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
	}

	/** Dosyayı okur (WP_Filesystem). @return string|false */
	public static function dosya_oku( $yol ) {
		return self::dosya_sistemi()->get_contents( $yol );
	}

	/** Adres listesi kutusu (satır, boşluk ya da virgülle ayrılmış): her adres esc_url_raw ile temizlenir, satır başına biri döner. */
	public static function url_satirlari( $metin ) {
		$satirlar = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) $metin ) ), 'strlen' );
		return implode( "\n", array_filter( array_map( 'esc_url_raw', $satirlar ), 'strlen' ) );
	}

	/** Önizleme isteği geçerli mi: yetkili, giriş yapmış ve nonce doğru. */
	public static function onizleme_gecerli( $nonce_eylem ) {
		return isset( $_GET['erinay_onizleme'], $_GET['_onz'] )
			&& is_user_logged_in()
			&& current_user_can( Erinay_Pano::YETKI )
			&& wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_onz'] ) ), $nonce_eylem );
	}

	/** Logo yüksekliği (piksel) sınırları ve varsayılanı. */
	const LOGO_EN_AZ  = 40;
	const LOGO_EN_COK = 200;
	const LOGO_VARS   = 80;

	/** Formdan gelen logo boyutunu sınırlar içine alır. */
	public static function logo_boyutu( $deger ) {
		$d = (int) $deger;
		return $d ? max( self::LOGO_EN_AZ, min( self::LOGO_EN_COK, $d ) ) : self::LOGO_VARS;
	}

	/**
	 * Ayar sayfalarındaki logo seçici.
	 *
	 * @param int      $logo_id Seçili görsel.
	 * @param int|null $boyut   Verilirse altında "Logo boyutu" kaydırma çubuğu çıkar (name="logo_boyut").
	 */
	public static function logo_secici( $logo_id, $boyut = null ) {
		$logo_url  = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
		$tema_logo = (int) get_theme_mod( 'custom_logo' );
		?>
		<div class="erinay-ge-logo">
			<span class="erinay-ge-logo-kutu" id="erinay-logo-onizleme"<?php echo $logo_url ? ' style="background-image:url(' . esc_url( $logo_url ) . ')"' : ''; ?>>
				<?php if ( ! $logo_url ) : ?>
					<em><?php echo $tema_logo ? esc_html__( 'Theme logo', 'puku-toolkit' ) : esc_html( get_bloginfo( 'name' ) ); ?></em>
				<?php endif; ?>
			</span>
			<input type="hidden" name="logo_id" id="erinay-logo-id" value="<?php echo (int) $logo_id; ?>">
			<div>
				<button type="button" class="button" id="erinay-logo-sec"><?php esc_html_e( 'Choose logo', 'puku-toolkit' ); ?></button>
				<button type="button" class="button-link" id="erinay-logo-kaldir"<?php echo $logo_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'puku-toolkit' ); ?></button>
				<p class="description"><?php echo esc_html( $tema_logo ? __( 'If none is chosen, the site logo from your theme is used.', 'puku-toolkit' ) : __( 'If none is chosen, the site name is shown as text.', 'puku-toolkit' ) ); ?></p>
			</div>
		</div>
		<?php if ( null !== $boyut ) : ?>
			<div class="erinay-ge-boyut">
				<label for="erinay-logo-boyut" class="erinay-ge-etiket"><?php esc_html_e( 'Logo size', 'puku-toolkit' ); ?></label>
				<span class="erinay-ge-boyut-ic">
					<span class="dashicons dashicons-image-filter" aria-hidden="true" style="font-size:14px;width:14px;height:14px"></span>
					<input type="range" name="logo_boyut" id="erinay-logo-boyut" min="<?php echo (int) self::LOGO_EN_AZ; ?>" max="<?php echo (int) self::LOGO_EN_COK; ?>" step="4" value="<?php echo (int) self::logo_boyutu( $boyut ); ?>" data-cikti="erinay-logo-boyut-deger">
					<span class="dashicons dashicons-image-filter" aria-hidden="true" style="font-size:22px;width:22px;height:22px"></span>
					<output id="erinay-logo-boyut-deger" for="erinay-logo-boyut"><?php echo (int) self::logo_boyutu( $boyut ); ?> px</output>
					<button type="button" class="button-link" data-sifirla="erinay-logo-boyut" data-deger="<?php echo (int) self::LOGO_VARS; ?>"><?php esc_html_e( 'Default', 'puku-toolkit' ); ?></button>
				</span>
			</div>
		<?php endif; ?>
		<?php
	}

	/** Seçilen logo, yoksa tema logosu; ikisi de yoksa ''. */
	public static function logo_url( $logo_id, $boyut = 'medium' ) {
		$id = $logo_id ? $logo_id : (int) get_theme_mod( 'custom_logo' );
		if ( $id ) {
			$url = wp_get_attachment_image_url( $id, $boyut );
			if ( $url ) {
				return $url;
			}
		}
		return '';
	}

	/** Ayar sayfalarındaki renk seçici (hazır renkler + özel renk). */
	public static function renk_secici( $renk ) {
		$renkler = array( '#111111', '#1f3a5f', '#2271b1', '#0e7c66', '#12805c', '#7a1a2b', '#c2416b', '#d97706', '#6d28d9' );
		?>
		<div class="erinay-ge-renkler">
			<?php foreach ( $renkler as $r ) : ?>
				<button type="button" class="erinay-ge-renk" data-renk="<?php echo esc_attr( $r ); ?>" style="background:<?php echo esc_attr( $r ); ?>" aria-label="<?php echo esc_attr( $r ); ?>"></button>
			<?php endforeach; ?>
			<input type="color" name="renk" id="erinay-renk" value="<?php echo esc_attr( $renk ); ?>" aria-label="<?php esc_attr_e( 'Custom color', 'puku-toolkit' ); ?>">
		</div>
		<?php
	}

	/** Önizleme sütunu (masaüstü/telefon düğmeli çerçeve). */
	public static function onizleme_sutunu( $aciklama ) {
		?>
		<div class="erinay-ge-onizleme">
			<div class="erinay-ge-onizleme-ust">
				<strong><?php esc_html_e( 'Preview', 'puku-toolkit' ); ?></strong>
				<span class="erinay-ge-cihaz">
					<button type="button" class="is-secili" data-cihaz="masaustu"><span class="dashicons dashicons-desktop"></span><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'puku-toolkit' ); ?></span></button>
					<button type="button" data-cihaz="telefon"><span class="dashicons dashicons-smartphone"></span><span class="screen-reader-text"><?php esc_html_e( 'Phone', 'puku-toolkit' ); ?></span></button>
				</span>
			</div>
			<div class="erinay-ge-cerceve" data-cihaz="masaustu">
				<iframe id="erinay-ge-iframe" title="<?php esc_attr_e( 'Preview', 'puku-toolkit' ); ?>" tabindex="-1"></iframe>
			</div>
			<p class="description"><?php echo esc_html( $aciklama ); ?></p>
		</div>
		<?php
	}
}
