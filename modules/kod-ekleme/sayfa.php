<?php
/**
 * Kod Ekleme yönetim ekranı (tasarım B: hazır şablon kutuları + liste, düzenleme pencerede).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Kod_Sayfa {

	const SAYFA = 'erinay-kod';

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		foreach ( array( 'kaydet', 'sil', 'durum' ) as $e ) {
			add_action( 'admin_post_erinay_kod_' . $e, array( __CLASS__, 'eylem_' . $e ) );
		}
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Insert Code', 'puku-toolkit' ), __( 'Insert code', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( (string) $hook, self::SAYFA ) ) {
			return;
		}
		$k   = __DIR__ . '/assets/';
		$u   = plugin_dir_url( __FILE__ ) . 'assets/';
		// Kod düzenleyici ayarı yalnızca kod kutusu ekleyen bir eklenti (ör. Puku Pro) varsa gelir.
		$ayar = apply_filters( 'erinay_kod_editor_ayari', false );
		wp_enqueue_style( 'erinay-kod', $u . 'kod.css', array(), (string) filemtime( $k . 'kod.css' ) );
		wp_enqueue_script( 'erinay-kod', $u . 'kod.js', array(), (string) filemtime( $k . 'kod.js' ), true );
		wp_localize_script(
			'erinay-kod',
			'erinayKod',
			array(
				'editor'    => $ayar ? $ayar : null,
				'sablonlar' => self::js_sablonlar(),
				'metin'     => array(
					/* translators: %s: example value */
					'ornek'   => __( 'Example: %s', 'puku-toolkit' ),
					/* translators: %s: code name */
					'duzenle' => __( 'Edit: %s', 'puku-toolkit' ),
					/* translators: %s: code name */
					'yeni'    => __( 'New: %s', 'puku-toolkit' ),
					/* translators: 1: field name, 2: example value */
					'gecersiz' => __( '%1$s looks invalid. Example: %2$s', 'puku-toolkit' ),
					'bos'     => __( 'The code field is empty.', 'puku-toolkit' ),
					'adres'   => __( 'Write at least one address or choose "Entire site".', 'puku-toolkit' ),
				),
			)
		);
	}

	public static function kutucuk( $k ) {
		$l    = Erinay_Kod::kodlar();
		$acik = count( array_filter( $l, static function ( $x ) {
			return ! empty( $x['acik'] );
		} ) );
		$k[]  = array(
			'etiket' => __( 'Added codes', 'puku-toolkit' ),
			'deger'  => (string) $acik,
			'ikon'   => 'dashicons-editor-code',
			'ton'    => 'iyi',
			/* translators: %d: number of codes turned off */
			'alt'    => $acik === count( $l ) ? __( 'all running', 'puku-toolkit' ) : sprintf( _n( '%d code off', '%d codes off', count( $l ) - $acik, 'puku-toolkit' ), count( $l ) - $acik ),
			'link'   => self::url(),
		);
		return $k;
	}

	/* ---------- Eylemler ---------- */

	/** Yetki denetimi. Güvenlik kodu (nonce) her eylemde yetki()'den hemen sonra check_admin_referer ile denetlenir. */
	private static function yetki() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'puku-toolkit' ) );
		}
	}

	/**
	 * Kimlik alanı. Search Console'da meta etiketinin tamamı yapıştırılabilir; sanitize_text_field etiketi sileceği için
	 * önce tırnaklı content değeri ayrılır. Sonuç Erinay_Kod::kimlik_temizle() ile şablonun desenine göre ayrıca doğrulanır.
	 */
	private static function kimlik_metni( $s ) {
		$s = (string) $s;
		if ( preg_match( '#content\s*=\s*["\']([^"\']+)#i', $s, $m ) ) {
			$s = $m[1];
		}
		return sanitize_text_field( $s );
	}

	private static function don( $durum ) {
		wp_safe_redirect( self::url( array( 'durum' => $durum ) ) );
		exit;
	}

	public static function eylem_kaydet() {
		self::yetki();
		check_admin_referer( 'erinay_kod_kaydet' );
		// Her alan okunduğu anda temizlenir; ham POST dizisi hiçbir yere verilmez.
		$p = array(
			'id'       => isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0,
			'sablon'   => isset( $_POST['sablon'] ) ? sanitize_key( wp_unslash( $_POST['sablon'] ) ) : '',
			// Search Console için meta etiketinin tamamı yapıştırılabilir: yalnız <meta name content> kalır, değer ayrılır.
			'deger'    => isset( $_POST['deger'] ) ? sanitize_text_field( self::kimlik_metni( wp_kses( wp_unslash( $_POST['deger'] ), array( 'meta' => array( 'name' => true, 'content' => true ) ) ) ) ) : '',
			'ad'       => isset( $_POST['ad'] ) ? sanitize_text_field( wp_unslash( $_POST['ad'] ) ) : '',
			'yer'      => isset( $_POST['yer'] ) ? sanitize_key( wp_unslash( $_POST['yer'] ) ) : 'head',
			'kat'      => isset( $_POST['kat'] ) ? sanitize_key( wp_unslash( $_POST['kat'] ) ) : 'zorunlu',
			'kapsam'   => isset( $_POST['kapsam'] ) ? sanitize_key( wp_unslash( $_POST['kapsam'] ) ) : 'tum',
			'adresler' => isset( $_POST['adresler'] ) ? sanitize_textarea_field( wp_unslash( $_POST['adresler'] ) ) : '',
			'cihaz'    => isset( $_POST['cihaz'] ) ? sanitize_key( wp_unslash( $_POST['cihaz'] ) ) : 'hepsi',
			'gizle'    => empty( $_POST['gizle'] ) ? 0 : 1,
			'acik'     => empty( $_POST['acik'] ) ? 0 : 1,
		);
		$id     = $p['id'];
		$eski   = $id ? Erinay_Kod::bul( $id ) : null;
		if ( $id && ! $eski ) {
			self::don( 'yok' );
		}
		$k      = $eski ? wp_parse_args( $eski, Erinay_Kod::bos() ) : Erinay_Kod::bos();
		$sablon = isset( $p['sablon'] ) ? sanitize_key( $p['sablon'] ) : '';
		if ( $eski ) {
			$sablon = $k['sablon']; // tür sonradan değişmez
		}
		$sablonlar   = Erinay_Kod::sablonlar();
		$k['sablon'] = $sablon;

		if ( isset( $sablonlar[ $sablon ] ) ) {
			$k['deger'] = Erinay_Kod::kimlik_temizle( $sablon, isset( $p['deger'] ) ? $p['deger'] : '' );
			if ( '' === $k['deger'] ) {
				self::don( 'kimlik' );
			}
		} elseif ( Erinay_Kod::ek_tur( $sablon ) ) {
			// Başka bir eklentinin eklediği kod türü: alanlarını o eklenti doğrular ve doldurur (hata anahtarı ya da kod dizisi döner).
			// Ona yalnız yukarıda tek tek temizlenmiş alanlar gider. Puku kendi formunda olmayan alanları (ör. o eklentinin
			// kod kutusu) okumaz ve iletmez; böyle bir alanı o eklenti kendisi okur, kendisi doğrular.
			$sonuc = apply_filters( 'erinay_kod_kaydet_' . $sablon, '', $k, $p );
			if ( ! is_array( $sonuc ) ) {
				self::don( is_string( $sonuc ) && '' !== $sonuc ? sanitize_key( $sonuc ) : 'hata' );
			}
			$k = $sonuc;
		} else {
			self::don( 'hata' );
		}

		$ad      = $p['ad'];
		$k['ad'] = '' !== $ad ? $ad : ( isset( $sablonlar[ $sablon ] ) ? $sablonlar[ $sablon ]['ad'] : (string) apply_filters( 'erinay_kod_varsayilan_ad', __( 'Code', 'puku-toolkit' ), $sablon ) );
		$yer     = $p['yer'];
		$k['yer'] = isset( Erinay_Kod::yerler()[ $yer ] ) ? $yer : 'head';
		// Hazır şablonun kategorisi sabittir (izleme kodu "Gerekli" yapılamaz); yalnız başka eklentinin eklediği türde seçilir.
		$kat      = isset( $sablonlar[ $sablon ] ) ? $sablonlar[ $sablon ]['kat'] : $p['kat'];
		$k['kat'] = isset( Erinay_Kod::kategoriler()[ $kat ] ) ? $kat : 'zorunlu';
		$kapsam  = $p['kapsam'];
		$k['kapsam'] = in_array( $kapsam, array( 'tum', 'sadece', 'haric' ), true ) ? $kapsam : 'tum';
		$adr = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $p['adresler'] ) as $s ) {
			$s = trim( $s );
			if ( '' === $s ) {
				continue;
			}
			// Tam adres yapıştırıldıysa yalnızca yolu al.
			if ( preg_match( '#^https?://#i', $s ) ) {
				$s = (string) wp_parse_url( $s, PHP_URL_PATH );
			}
			$s = '/' . ltrim( preg_replace( '#[^\p{L}\p{N}/*._~%-]#u', '', $s ), '/' );
			$adr[] = $s;
		}
		$k['adresler'] = array_values( array_unique( array_slice( $adr, 0, 100 ) ) );
		if ( ! $k['adresler'] ) {
			$k['kapsam'] = 'tum';
		}
		$cihaz      = $p['cihaz'];
		$k['cihaz'] = in_array( $cihaz, array( 'hepsi', 'mobil', 'masaustu' ), true ) ? $cihaz : 'hepsi';
		$k['gizle'] = $p['gizle'];
		$k['acik']  = $p['acik'];

		$k['id'] = Erinay_Kod::kaydet( $k );
		Erinay_Kod::islem( $eski ? 'guncelledi' : 'olusturdu', $k, /* translators: %s: code name */
			sprintf( $eski ? __( 'updated the code "%s"', 'puku-toolkit' ) : __( 'added the code "%s"', 'puku-toolkit' ), $k['ad'] ) );
		wp_safe_redirect( self::url( array( 'durum' => 'kaydedildi', 'kod' => $k['id'] ) ) );
		exit;
	}

	public static function eylem_sil() {
		self::yetki();
		check_admin_referer( 'erinay_kod_sil' );
		$k = Erinay_Kod::bul( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		if ( $k ) {
			Erinay_Kod::sil( $k['id'] );
			Erinay_Kod::islem( 'sildi', $k, /* translators: %s: code name */
				sprintf( __( 'deleted the code "%s"', 'puku-toolkit' ), $k['ad'] ) );
		}
		self::don( 'silindi' );
	}

	public static function eylem_durum() {
		self::yetki();
		check_admin_referer( 'erinay_kod_durum' );
		$k = Erinay_Kod::bul( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 );
		if ( $k ) {
			$k['acik'] = empty( $k['acik'] ) ? 1 : 0;
			Erinay_Kod::kaydet( $k );
			Erinay_Kod::islem( $k['acik'] ? 'acti' : 'kapatti', $k, /* translators: %s: code name */
				sprintf( $k['acik'] ? __( 'turned on the code "%s"', 'puku-toolkit' ) : __( 'turned off the code "%s"', 'puku-toolkit' ), $k['ad'] ) );
		}
		wp_safe_redirect( self::url( array( 'durum' => 'kaydedildi', 'kod' => $k ? $k['id'] : 0 ) ) );
		exit;
	}

	/* ---------- Ekran ---------- */

	private static function mesaj() {
		$d = Erinay_Yardim::sorgu( 'durum' );
		if ( '' === $d ) {
			return;
		}
		$l = array(
			'kaydedildi' => array( 'success', __( 'Saved.', 'puku-toolkit' ) ),
			'silindi'    => array( 'success', __( 'Code deleted.', 'puku-toolkit' ) ),
			'kimlik'     => array( 'error', __( 'The ID is invalid, nothing was saved. Write it in the format shown in the example.', 'puku-toolkit' ) ),
			'yok'        => array( 'error', __( 'Code not found.', 'puku-toolkit' ) ),
			'hata'       => array( 'error', __( 'Invalid request.', 'puku-toolkit' ) ),
		);
		// Kod türü ekleyen eklentinin (ör. Puku Pro) kendi bildirimleri: durum => array( tür, metin ).
		$l = (array) apply_filters( 'erinay_kod_mesajlar', $l, $d );
		if ( isset( $l[ $d ] ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $l[ $d ][0] ), esc_html( $l[ $d ][1] ) );
		}
	}

	/** Satırdaki kısa açıklama. */
	private static function ozet( $k ) {
		$s = array();
		if ( isset( Erinay_Kod::sablonlar()[ $k['sablon'] ] ) ) {
			$s[] = $k['deger'];
		} elseif ( ! Erinay_Kod::ek_tur( $k['sablon'] ) ) {
			$s[] = __( 'not running: the plugin that added this code is not active', 'puku-toolkit' );
		}
		$s[] = Erinay_Kod::yerler()[ $k['yer'] ][0];
		if ( 'tum' !== $k['kapsam'] ) {
			$n   = count( $k['adresler'] );
			/* translators: %d: number of addresses */
			$adr = 1 === $n ? $k['adresler'][0] : sprintf( _n( '%d address', '%d addresses', $n, 'puku-toolkit' ), $n );
			/* translators: %s: address or number of addresses */
			$s[] = sprintf( 'sadece' === $k['kapsam'] ? __( 'only %s', 'puku-toolkit' ) : __( 'except: %s', 'puku-toolkit' ), $adr );
		} else {
			$s[] = __( 'entire site', 'puku-toolkit' );
		}
		if ( 'hepsi' !== $k['cihaz'] ) {
			$s[] = 'mobil' === $k['cihaz'] ? __( 'phones only', 'puku-toolkit' ) : __( 'computers only', 'puku-toolkit' );
		}
		return implode( ' · ', $s );
	}

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		$kodlar    = Erinay_Kod::kodlar();
		$sablonlar = Erinay_Kod::sablonlar();
		$katlar    = Erinay_Kod::kategoriler();
		$yerler    = Erinay_Kod::yerler();
		$cerez     = class_exists( 'Erinay_Cerez' );
		$diger     = Erinay_Kod::diger_eklenti();
		$secili    = Erinay_Yardim::sorgu( 'kod', 'int' );
		?>
		<div class="wrap ekd">
			<h1><?php esc_html_e( 'Insert code', 'puku-toolkit' ); ?></h1>
			<?php self::mesaj(); ?>

			<p class="ekd-cerez <?php echo $cerez ? 'acik' : ''; ?>">
				<span class="dashicons <?php echo $cerez ? 'dashicons-shield' : 'dashicons-info-outline'; ?>" aria-hidden="true"></span>
				<?php if ( $cerez ) : ?>
					<?php esc_html_e( 'The cookie banner is on: codes other than "Necessary" do not run until the visitor consents to that category.', 'puku-toolkit' ); ?>
				<?php else : ?>
					<?php
					/* translators: %s: cookie banner module link */
					printf( esc_html__( 'The cookie banner module is off: only "Necessary" codes (such as Search Console verification) run. Analytics, advertising and functional codes need the visitor\'s consent, so they start working once you turn on the %s module.', 'puku-toolkit' ), '<a href="' . esc_url( admin_url( 'admin.php?page=' . Erinay_Pano::SAYFA ) ) . '">' . esc_html__( 'Cookie Banner', 'puku-toolkit' ) . '</a>' );
					?>
				<?php endif; ?>
			</p>

			<?php if ( $diger ) : ?>
				<div class="notice notice-info inline ekd-aktar">
					<p>
						<?php
						/* translators: %s: plugin names */
						printf( esc_html__( 'The %s plugin is active.', 'puku-toolkit' ), '<strong>' . esc_html( implode( ', ', $diger ) ) . '</strong>' );
						echo ' ';
						esc_html_e( 'Do not add the same code to two plugins; it would run twice on the page.', 'puku-toolkit' );
						?>
					</p>
				</div>
			<?php endif; ?>
			<?php do_action( 'erinay_kod_ust' ); ?>

			<h2 class="ekd-baslik"><?php esc_html_e( 'Add new code', 'puku-toolkit' ); ?></h2>
			<div class="ekd-sablonlar">
				<?php foreach ( $sablonlar as $a => $s ) : ?>
					<button type="button" class="ekd-sablon" data-yeni="<?php echo esc_attr( $a ); ?>">
						<span class="dashicons <?php echo esc_attr( $s['ikon'] ); ?>" aria-hidden="true"></span>
						<span><?php echo esc_html( $s['kisa'] ); ?></span>
					</button>
				<?php endforeach; ?>
				<?php do_action( 'erinay_kod_sablon_dugmeleri' ); ?>
			</div>
			<?php if ( ! has_action( 'erinay_kod_sablon_dugmeleri' ) ) : ?>
				<p class="description"><?php esc_html_e( 'Adding your own HTML or JavaScript code and importing codes from WPCode are part of Puku Pro.', 'puku-toolkit' ); ?></p>
			<?php endif; ?>

			<h2 class="ekd-baslik"><?php esc_html_e( 'Added codes', 'puku-toolkit' ); ?> <span class="ekd-sayi"><?php echo (int) count( $kodlar ); ?></span></h2>
			<?php if ( ! $kodlar ) : ?>
				<div class="ekd-bos">
					<span class="dashicons dashicons-editor-code" aria-hidden="true"></span>
					<p><strong><?php esc_html_e( 'No code added yet.', 'puku-toolkit' ); ?></strong><br><?php esc_html_e( 'Choose a template above; for Analytics, the measurement ID starting with "G-" is all you need.', 'puku-toolkit' ); ?></p>
				</div>
			<?php else : ?>
				<div class="ekd-liste">
					<?php foreach ( $kodlar as $k ) : $k = wp_parse_args( $k, Erinay_Kod::bos() ); ?>
						<?php
						$veri = array(
							'id' => $k['id'], 'ad' => $k['ad'], 'sablon' => $k['sablon'], 'deger' => $k['deger'],
							'kod' => current_user_can( 'unfiltered_html' ) ? (string) $k['kod'] : '', 'yer' => $k['yer'], 'kat' => Erinay_Kod::kategori( $k ), 'kapsam' => $k['kapsam'],
							'adresler' => implode( "\n", (array) $k['adresler'] ), 'cihaz' => $k['cihaz'], 'gizle' => (int) $k['gizle'], 'acik' => (int) $k['acik'],
						);
						?>
						<div class="ekd-satir<?php echo $k['acik'] ? '' : ' kapali'; ?><?php echo $secili === (int) $k['id'] ? ' secili' : ''; ?>" id="kod-<?php echo (int) $k['id']; ?>">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ekd-anahtar-form">
								<input type="hidden" name="action" value="erinay_kod_durum">
								<input type="hidden" name="id" value="<?php echo (int) $k['id']; ?>">
								<?php wp_nonce_field( 'erinay_kod_durum' ); ?>
								<button class="ekd-anahtar" role="switch" aria-checked="<?php echo $k['acik'] ? 'true' : 'false'; ?>" aria-label="<?php /* translators: %s: code name */ echo esc_attr( sprintf( $k['acik'] ? __( '%s: turn off', 'puku-toolkit' ) : __( '%s: turn on', 'puku-toolkit' ), $k['ad'] ) ); ?>"><span></span></button>
							</form>
							<div class="ekd-satir-yazi">
								<strong><?php echo esc_html( $k['ad'] ); ?></strong>
								<span><?php echo esc_html( self::ozet( $k ) ); ?></span>
								<?php if ( 'kisakod' === $k['yer'] ) : ?>
									<code>[erinay_kod id=<?php echo (int) $k['id']; ?>]</code>
								<?php endif; ?>
							</div>
							<?php $kat_k = Erinay_Kod::kategori( $k ); ?>
							<span class="ekd-kat ekd-kat-<?php echo esc_attr( $kat_k ); ?>"><?php echo esc_html( $katlar[ $kat_k ] ); ?></span>
							<button type="button" class="button button-small" data-duzenle="<?php echo esc_attr( wp_json_encode( $veri ) ); ?>" <?php disabled( ! isset( $sablonlar[ $k['sablon'] ] ) && ! Erinay_Kod::ek_tur( $k['sablon'] ) ); ?>><?php esc_html_e( 'Edit', 'puku-toolkit' ); ?></button>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-onay="<?php /* translators: %s: code name */ echo esc_attr( sprintf( __( 'Delete "%s"? This cannot be undone.', 'puku-toolkit' ), $k['ad'] ) ); ?>">
								<input type="hidden" name="action" value="erinay_kod_sil">
								<input type="hidden" name="id" value="<?php echo (int) $k['id']; ?>">
								<?php wp_nonce_field( 'erinay_kod_sil' ); ?>
								<button class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'puku-toolkit' ); ?></button>
							</form>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="description"><?php esc_html_e( 'On sites with page caching, the "phones only / computers only" choice may not always work; the cache plugin must keep a separate cache for mobile.', 'puku-toolkit' ); ?></p>
			<?php endif; ?>

			<dialog class="ekd-pencere" aria-labelledby="ekd-pencere-baslik">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ekd-form">
					<input type="hidden" name="action" value="erinay_kod_kaydet">
					<input type="hidden" name="id" value="0">
					<input type="hidden" name="sablon" value="">
					<?php wp_nonce_field( 'erinay_kod_kaydet' ); ?>
					<div class="ekd-pencere-ust">
						<h2 id="ekd-pencere-baslik"><?php esc_html_e( 'New code', 'puku-toolkit' ); ?></h2>
						<button type="button" class="ekd-kapat" data-kapat aria-label="<?php esc_attr_e( 'Close', 'puku-toolkit' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
					</div>
					<div class="ekd-pencere-ic">
						<p class="ekd-alan">
							<label for="ekd-ad"><?php esc_html_e( 'Code name', 'puku-toolkit' ); ?></label>
							<input type="text" id="ekd-ad" name="ad" class="regular-text" placeholder="<?php esc_attr_e( 'Name shown in the list', 'puku-toolkit' ); ?>">
						</p>
						<p class="ekd-alan" data-bolum="kimlik">
							<label for="ekd-deger" data-ekd="etiket"><?php esc_html_e( 'ID', 'puku-toolkit' ); ?></label>
							<input type="text" id="ekd-deger" name="deger" class="regular-text" autocomplete="off" spellcheck="false">
							<span class="description" data-ekd="ornek"></span>
						</p>
						<?php do_action( 'erinay_kod_pencere_alanlari' ); ?>
						<div class="ekd-iki">
							<p class="ekd-alan">
								<label for="ekd-yer"><?php echo esc_html_x( 'Position', 'code placement', 'puku-toolkit' ); ?></label>
								<select id="ekd-yer" name="yer">
									<?php foreach ( $yerler as $a => $y ) : ?>
										<option value="<?php echo esc_attr( $a ); ?>" title="<?php echo esc_attr( $y[1] ); ?>"><?php echo esc_html( $y[0] ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<p class="ekd-alan">
								<label for="ekd-kat"><?php esc_html_e( 'Cookie category', 'puku-toolkit' ); ?></label>
								<select id="ekd-kat" name="kat">
									<?php foreach ( $katlar as $a => $ad ) : ?>
										<option value="<?php echo esc_attr( $a ); ?>"><?php echo esc_html( 'zorunlu' === $a ? sprintf( /* translators: %s: category name */ __( '%s (always runs)', 'puku-toolkit' ), $ad ) : $ad ); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="description" data-bolum="kat-sabit" hidden><?php esc_html_e( 'Fixed for this template: it runs only after the visitor consents.', 'puku-toolkit' ); ?></span>
							</p>
						</div>
						<fieldset class="ekd-alan">
							<legend><?php esc_html_e( 'On which pages', 'puku-toolkit' ); ?></legend>
							<label><input type="radio" name="kapsam" value="tum" checked> <?php esc_html_e( 'Entire site', 'puku-toolkit' ); ?></label>
							<label><input type="radio" name="kapsam" value="sadece"> <?php esc_html_e( 'Only on these addresses', 'puku-toolkit' ); ?></label>
							<label><input type="radio" name="kapsam" value="haric"> <?php esc_html_e( 'Everywhere except these addresses', 'puku-toolkit' ); ?></label>
							<div data-bolum="adresler">
								<textarea name="adresler" rows="3" class="large-text code" placeholder="/contact&#10;/product/*&#10;/"></textarea>
								<span class="description"><?php echo wp_kses( __( 'One address per line. <code>*</code> means "anything after this": <code>/product/*</code> is every product page, <code>/</code> is the home page.', 'puku-toolkit' ), array( 'code' => array() ) ); ?></span>
							</div>
						</fieldset>
						<div class="ekd-iki">
							<p class="ekd-alan">
								<label for="ekd-cihaz"><?php esc_html_e( 'Device', 'puku-toolkit' ); ?></label>
								<select id="ekd-cihaz" name="cihaz">
									<option value="hepsi"><?php esc_html_e( 'All', 'puku-toolkit' ); ?></option>
									<option value="mobil"><?php esc_html_e( 'Phones and tablets only', 'puku-toolkit' ); ?></option>
									<option value="masaustu"><?php esc_html_e( 'Computers only', 'puku-toolkit' ); ?></option>
								</select>
							</p>
							<div class="ekd-alan ekd-kutular">
								<label><input type="checkbox" name="gizle" value="1" checked> <?php esc_html_e( 'Do not run for administrators', 'puku-toolkit' ); ?> <small class="ekd-ipucu"><?php esc_html_e( 'Visits by logged-in administrators and editors are kept out of your statistics.', 'puku-toolkit' ); ?></small></label>
								<label><input type="checkbox" name="acik" value="1" checked> <?php esc_html_e( 'Code on', 'puku-toolkit' ); ?></label>
							</div>
						</div>
					</div>
					<div class="ekd-pencere-alt">
						<button type="button" class="button" data-kapat><?php esc_html_e( 'Cancel', 'puku-toolkit' ); ?></button>
						<button class="button button-primary"><?php esc_html_e( 'Save', 'puku-toolkit' ); ?></button>
					</div>
				</form>
			</dialog>
		</div>
		<?php
	}

	/** Pencerenin JS'e verilecek şablon bilgileri (başka eklentinin eklediği türler kancayla gelir). */
	private static function js_sablonlar() {
		$js_s = array();
		foreach ( Erinay_Kod::sablonlar() as $a => $s ) {
			$js_s[ $a ] = array( 'ad' => $s['ad'], 'etiket' => $s['etiket'], 'ornek' => $s['ornek'], 'yer' => $s['yer'], 'kat' => $s['kat'], 'desen' => trim( $s['desen'], '/' ) );
		}
		return (array) apply_filters( 'erinay_kod_js_sablonlar', $js_s );
	}
}
