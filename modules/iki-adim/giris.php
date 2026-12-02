<?php
/**
 * Giriş sayfasındaki ikinci adım: wp-login.php?action=erinay_2fa
 * (Gizli giriş adresi açıksa o adreste çalışır; giriş ekranı tasarımı aynen uygulanır.)
 *
 * Şifre doğrulanınca oturum açılmaz; tarayıcıya 10 dakikalık rastgele bir jeton çerezi yazılır,
 * bilgiler sunucuda geçici kayıtta tutulur. Kod doğruysa oturum burada açılır.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Iki_Adim_Giris {

	private static $qr = false;

	public static function baslat() {
		add_action( 'login_form_' . Erinay_Iki_Adim::EYLEM, array( __CLASS__, 'sayfa' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'wp_login_errors', array( __CLASS__, 'mesaj' ) );
	}

	/* ---------- Bekleyen giriş ---------- */

	private static function anahtar( $t ) {
		return 'erinay_2fa_b_' . hash( 'sha256', $t );
	}

	public static function bekleyen_olustur( $v ) {
		$t          = bin2hex( random_bytes( 20 ) );
		$v['z']     = time();
		$v['omur']  = 'kur' === $v['adim'] ? 1800 : Erinay_Iki_Adim::BEKLEME; // kurulumda uygulama indirmek için süre
		$v['deneme'] = 0;
		set_transient( self::anahtar( $t ), $v, $v['omur'] );
		Erinay_Iki_Adim::cerez( Erinay_Iki_Adim::CEREZ, $t, time() + $v['omur'] );
	}

	private static function bekleyen() {
		$t = isset( $_COOKIE[ Erinay_Iki_Adim::CEREZ ] ) && is_string( $_COOKIE[ Erinay_Iki_Adim::CEREZ ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ Erinay_Iki_Adim::CEREZ ] ) ) : '';
		if ( ! preg_match( '/^[a-f0-9]{40}$/', $t ) ) {
			return null;
		}
		$v = get_transient( self::anahtar( $t ) );
		if ( ! is_array( $v ) || empty( $v['uid'] ) || time() - (int) $v['z'] > (int) $v['omur'] ) {
			return null;
		}
		$v['_t'] = $t;
		return $v;
	}

	private static function guncelle( $v ) {
		$kalan = (int) $v['omur'] - ( time() - (int) $v['z'] );
		if ( $kalan <= 0 ) {
			return;
		}
		$t = $v['_t'];
		unset( $v['_t'] );
		set_transient( self::anahtar( $t ), $v, $kalan );
	}

	private static function bitir( $v ) {
		delete_transient( self::anahtar( $v['_t'] ) );
		Erinay_Iki_Adim::cerez( Erinay_Iki_Adim::CEREZ, '', time() - HOUR_IN_SECONDS );
	}

	private static function geri( $neden ) {
		wp_safe_redirect( add_query_arg( 'erinay_2fa', $neden, wp_login_url() ) );
		exit;
	}

	public static function mesaj( $hatalar ) {
		$n = Erinay_Yardim::sorgu( 'erinay_2fa' );
		if ( 'sure' === $n ) {
			$hatalar->add( 'erinay_2fa', __( 'The verification time ran out. Log in again.', 'puku-toolkit' ), 'message' );
		} elseif ( 'cok' === $n ) {
			$hatalar->add( 'erinay_2fa', __( '<strong>Error:</strong> Too many wrong codes were entered. Log in again.', 'puku-toolkit' ) );
		}
		return $hatalar;
	}

	/* ---------- Dosyalar ---------- */

	private static function bizim_sayfa() {
		return Erinay_Iki_Adim::EYLEM === Erinay_Yardim::sorgu( 'action' ); // kod sayfasının adresi wp-login.php?action=erinay_2fa
	}

	public static function dosyalar() {
		if ( ! self::bizim_sayfa() ) {
			return;
		}
		self::ortak_dosyalar( array( 'login' ) );
	}

	/** Giriş sayfası ve panel sayfası ortak kullanır. */
	public static function ortak_dosyalar( $css_bagimlilik = array(), $qr = null ) {
		$yol = dirname( __FILE__ ) . '/assets/';
		wp_enqueue_style( 'erinay-iki-adim', plugins_url( 'assets/iki-adim.css', __FILE__ ), $css_bagimlilik, (string) filemtime( $yol . 'iki-adim.css' ) );
		$bag = array();
		$qr  = null === $qr ? self::$qr : $qr;
		$lib = ERINAY_YOL . 'assets/vendor/qr-code-styling.js';
		if ( $qr && is_readable( $lib ) ) {
			wp_enqueue_script( 'erinay-qr-lib', ERINAY_URL . 'assets/vendor/qr-code-styling.js', array(), (string) filemtime( $lib ), true );
			$bag[] = 'erinay-qr-lib';
		}
		wp_enqueue_script( 'erinay-iki-adim', plugins_url( 'assets/iki-adim.js', __FILE__ ), $bag, (string) filemtime( $yol . 'iki-adim.js' ), true );
		wp_localize_script(
			'erinay-iki-adim',
			'erinayIkiAdim',
			array(
				'kopyalandi' => __( 'Copied', 'puku-toolkit' ),
				'indirildi'  => __( 'Downloaded', 'puku-toolkit' ),
			)
		);
	}

	/* ---------- Sayfa ---------- */

	public static function sayfa() {
		nocache_headers();
		$v = self::bekleyen();
		if ( ! $v ) {
			self::geri( 'sure' );
		}
		$user = get_userdata( (int) $v['uid'] );
		if ( ! $user ) {
			self::bitir( $v );
			self::geri( 'sure' );
		}

		$hata  = new WP_Error();
		$bilgi = '';
		$yol   = Erinay_Yardim::sorgu( 'yol' ); // hangi ekranın gösterileceği (bağlantıdan)

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$nonce = isset( $_POST['_eia'] ) ? sanitize_text_field( wp_unslash( $_POST['_eia'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'eia_' . $v['_t'] ) ) {
				$hata->add( 'nonce', __( '<strong>Error:</strong> The page expired, try again.', 'puku-toolkit' ) );
			} else {
				// Form alanları nonce doğrulandıktan sonra, okunduğu anda temizlenir.
				if ( isset( $_POST['yol'] ) ) {
					$yol = sanitize_key( wp_unslash( $_POST['yol'] ) );
				}
				$girdi = array(
					'islem'     => isset( $_POST['islem'] ) ? sanitize_key( wp_unslash( $_POST['islem'] ) ) : '',
					'kip'       => isset( $_POST['kip'] ) ? sanitize_key( wp_unslash( $_POST['kip'] ) ) : '',
					'kod'       => isset( $_POST['kod'] ) ? sanitize_text_field( wp_unslash( $_POST['kod'] ) ) : '',
					'cihaz'     => ! empty( $_POST['cihaz'] ),
					'kaydettim' => ! empty( $_POST['kaydettim'] ),
				);
				self::islem( $user, $v, $yol, $hata, $bilgi, $girdi );
			}
		}

		switch ( $v['adim'] ) {
			case 'kur':
				self::kur_ekrani( $user, $v, $yol, $hata, $bilgi );
				break;
			case 'kodlar':
				self::kodlar_ekrani( $user, $v, $hata );
				break;
			default:
				if ( 'diger' === $yol ) {
					self::diger_ekrani( $user, $v );
				} elseif ( 'yedek' === $yol ) {
					self::yedek_ekrani( $user, $v, $hata );
				} else {
					self::kod_ekrani( $user, $v, $yol, $hata, $bilgi );
				}
		}
		exit;
	}

	/**
	 * @param array $g sayfa()'da nonce doğrulandıktan sonra temizlenmiş form alanları (islem, kip, kod, cihaz, kaydettim).
	 */
	private static function islem( $user, &$v, &$yol, $hata, &$bilgi, $g ) {
		$islem = $g['islem'];
		$cihaz = $g['cihaz'];
		$kod   = $g['kod'];
		$uid   = $user->ID;

		if ( 'kod' === $islem && 'kod' === $v['adim'] ) {
			// Deneme, kod doğrulanmadan ÖNCE ve tek sorguda sayılır: aynı anda gönderilen istekler sınırı aşamaz.
			if ( Erinay_Iki_Adim::deneme_say( $uid ) > Erinay_Iki_Adim::KISI_SINIRI ) {
				self::bitir( $v );
				self::geri( 'cok' );
			}
			$kip = $g['kip'];
			$ok  = false;
			if ( 'yedek' === $kip ) {
				$ok = Erinay_Iki_Adim::yedek_dogrula( $uid, $kod );
			} elseif ( 'eposta' === $kip && self::eposta_kullanilir( $user ) ) {
				$ok = self::eposta_dogrula( $v, $kod );
			} elseif ( 'uygulama' === Erinay_Iki_Adim::yontem( $uid ) ) {
				$ok = Erinay_Iki_Adim::uygulama_dogrula( $uid, $kod );
			}
			if ( $ok ) {
				self::tamamla( $user, $v, $cihaz );
			}
			self::yanlis( $user, $v, $hata );
			return;
		}

		if ( 'eposta_gonder' === $islem && ( 'kod' === $v['adim'] || 'kur' === $v['adim'] ) && self::eposta_kullanilir( $user, 'kur' === $v['adim'] ) ) {
			$yol = 'eposta';
			if ( self::eposta_gonder( $user, $v, $hata ) ) {
				$bilgi = __( 'A new code was sent.', 'puku-toolkit' );
			}
			return;
		}

		if ( 'kur' === $islem && 'kur' === $v['adim'] ) {
			$gizli = Erinay_Iki_Adim::coz( isset( $v['kg'] ) ? $v['kg'] : '' );
			if ( '' !== $gizli && false !== Erinay_Iki_Adim::totp_dogrula( $gizli, $kod ) ) {
				self::kodlara_gec( $v, Erinay_Iki_Adim::ac( $uid, 'uygulama', $gizli ) );
				return;
			}
			$hata->add( 'kod', __( '<strong>Error:</strong> The code did not match. Enter the current code from the app; your phone\'s clock must be set automatically.', 'puku-toolkit' ) );
			return;
		}

		if ( 'kur_eposta' === $islem && 'kur' === $v['adim'] && Erinay_Iki_Adim::eposta_izinli() ) {
			$yol = 'eposta';
			if ( self::eposta_dogrula( $v, $kod ) ) {
				self::kodlara_gec( $v, Erinay_Iki_Adim::ac( $uid, 'eposta' ) );
				return;
			}
			self::guncelle( $v );
			$hata->add( 'kod', __( '<strong>Error:</strong> The code is wrong or has expired.', 'puku-toolkit' ) );
			return;
		}

		if ( 'kur_bitir' === $islem && 'kodlar' === $v['adim'] ) {
			if ( ! $g['kaydettim'] ) {
				$hata->add( 'kaydettim', __( '<strong>Error:</strong> Save the backup codes and tick the box before continuing.', 'puku-toolkit' ) );
				return;
			}
			self::tamamla( $user, $v, $cihaz );
		}
	}

	private static function kodlara_gec( &$v, $kodlar ) {
		$v['adim'] = 'kodlar';
		$v['yk']   = Erinay_Iki_Adim::sifrele( wp_json_encode( $kodlar ) );
		unset( $v['kg'], $v['ek'] );
		self::guncelle( $v );
	}

	private static function yanlis( $user, &$v, $hata ) {
		$v['deneme'] = (int) $v['deneme'] + 1; // hesap sayacı islem() içinde, doğrulamadan önce artırıldı
		// WordPress'in kendi kancası: hatalı giriş, güvenlik eklentileri ve İşlem Kaydı tarafından sayılsın.
		do_action( 'wp_login_failed', $user->user_login, new WP_Error( 'erinay_2fa_hatali', __( 'The two-step verification code is wrong.', 'puku-toolkit' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress çekirdek kancası
		if ( $v['deneme'] >= Erinay_Iki_Adim::DENEME || Erinay_Iki_Adim::kilitli_mi( $user->ID ) ) {
			self::bitir( $v );
			self::geri( 'cok' );
		}
		self::guncelle( $v );
		$kalan = Erinay_Iki_Adim::DENEME - $v['deneme'];
		/* translators: %d: attempts left */
		$hata->add( 'kod', __( '<strong>Error:</strong> The code is wrong.', 'puku-toolkit' ) . ( $kalan <= 2 ? ' ' . sprintf( __( 'Attempts left: %d.', 'puku-toolkit' ), $kalan ) : '' ) );
	}

	private static function tamamla( $user, $v, $cihaz ) {
		self::bitir( $v );
		Erinay_Iki_Adim::hata_sifirla( $user->ID );
		if ( $cihaz ) {
			Erinay_Iki_Adim::cihaz_hatirla( $user->ID );
		}
		wp_set_auth_cookie( $user->ID, ! empty( $v['hatirla'] ) );
		wp_set_current_user( $user->ID );
		// Giriş, ikinci adımdan sonra tamamlanır; WordPress'in giriş akışındaki çekirdek kancaları aynen çağrılır
		// (wp-login.php'nin yaptığı gibi), böylece diğer eklentiler girişi her zamanki gibi görür.
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress çekirdek kancası

		if ( ! empty( $v['ara'] ) ) {
			global $interim_login;
			$interim_login = 'success'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- wp-login.php'nin "küçük giriş penceresi başarılı" bayrağı; login_header() bunu okur
			login_header( '', '<p class="message">' . esc_html__( 'You have logged in successfully.', 'puku-toolkit' ) . '</p>' );
			echo '</div>';
			do_action( 'login_footer' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress çekirdek kancası
			echo '</body></html>';
			exit;
		}

		$istenen = (string) $v['yon'];
		$yon     = apply_filters( 'login_redirect', $istenen ? $istenen : admin_url(), $istenen, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress çekirdek süzgeci
		if ( empty( $yon ) || in_array( $yon, array( 'wp-admin/', '/wp-admin/', admin_url() ), true ) ) {
			if ( ! $user->has_cap( 'edit_posts' ) ) {
				$yon = $user->has_cap( 'read' ) ? admin_url( 'profile.php' ) : home_url();
			}
		}
		wp_safe_redirect( $yon );
		exit;
	}

	/* ---------- E-posta kodu ---------- */

	private static function eposta_kullanilir( $user, $kurulum = false ) {
		if ( ! is_email( $user->user_email ) ) {
			return false;
		}
		if ( $kurulum ) {
			return Erinay_Iki_Adim::eposta_izinli();
		}
		return 'eposta' === Erinay_Iki_Adim::yontem( $user->ID ) || Erinay_Iki_Adim::eposta_izinli();
	}

	public static function maskeli( $eposta ) {
		$p = explode( '@', $eposta, 2 );
		if ( 2 !== count( $p ) ) {
			return $eposta;
		}
		return mb_substr( $p[0], 0, 2 ) . str_repeat( '•', max( 2, min( 6, mb_strlen( $p[0] ) - 2 ) ) ) . '@' . $p[1];
	}

	private static function eposta_gonder( $user, &$v, $hata ) {
		if ( ! empty( $v['ez'] ) && time() - (int) $v['ez'] < 60 ) {
			$hata->add( 'bekle', __( 'Wait a minute before asking for a new code.', 'puku-toolkit' ) );
			return false;
		}
		if ( (int) ( isset( $v['es'] ) ? $v['es'] : 0 ) >= 3 ) {
			$hata->add( 'cok', __( '<strong>Error:</strong> Too many codes were requested. Log in again.', 'puku-toolkit' ) );
			return false;
		}
		$kod     = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		$v['ek'] = hash_hmac( 'sha256', $kod, wp_salt( 'nonce' ) . $v['_t'] );
		$v['ez'] = time();
		$v['es'] = (int) ( isset( $v['es'] ) ? $v['es'] : 0 ) + 1;
		self::guncelle( $v );

		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$metin = sprintf(
			/* translators: 1: name, 2: site name, 3: code */
			__( "Hello %1\$s,\n\nYour login code for %2\$s:\n\n    %3\$s\n\nThe code is valid for 10 minutes.\nIf you are not the one logging in, change your password right away.\n\nPuku", 'puku-toolkit' ),
			$user->display_name,
			$site,
			$kod
		);
		try {
			$ok = wp_mail( $user->user_email, sprintf( /* translators: %s: site name */ __( '[%s] Your login code', 'puku-toolkit' ), $site ), $metin );
		} catch ( \Throwable $e ) {
			$ok = false;
		}
		if ( ! $ok ) {
			$hata->add( 'mail', __( '<strong>Error:</strong> The code email could not be sent. Use one of your backup codes.', 'puku-toolkit' ) );
		}
		return $ok;
	}

	private static function eposta_dogrula( &$v, $kod ) {
		$kod = preg_replace( '/\D/', '', (string) $kod );
		if ( empty( $v['ek'] ) || time() - (int) $v['ez'] > 600 || 6 !== strlen( $kod ) ) {
			return false;
		}
		if ( hash_equals( $v['ek'], hash_hmac( 'sha256', $kod, wp_salt( 'nonce' ) . $v['_t'] ) ) ) {
			unset( $v['ek'] );
			return true;
		}
		return false;
	}

	/* ---------- Ekranlar ---------- */

	private static function adres( $yol = '' ) {
		$url = add_query_arg( 'action', Erinay_Iki_Adim::EYLEM, wp_login_url() );
		if ( $yol ) {
			$url = add_query_arg( 'yol', $yol, $url );
		}
		return $url;
	}

	private static function ust( $baslik, $hata, $bilgi = '' ) {
		login_header( $baslik, $bilgi ? '<p class="message">' . esc_html( $bilgi ) . '</p>' : '', $hata->has_errors() ? $hata : null );
	}

	private static function form_ac( $v, $yol = '' ) {
		echo '<form name="loginform" id="loginform" class="eia-form" action="' . esc_url( self::adres( $yol ) ) . '" method="post" autocomplete="off">';
		wp_nonce_field( 'eia_' . $v['_t'], '_eia', false );
	}

	private static function cihaz_kutusu() {
		$gun = (int) Erinay_Iki_Adim::ayar( 'hatirla' );
		if ( $gun <= 0 ) {
			return;
		}
		/* translators: %d: number of days */
		echo '<p class="eia-cihaz"><label><input type="checkbox" name="cihaz" value="1"> ' . esc_html( sprintf( _n( 'Remember this device for %d day', 'Remember this device for %d days', $gun, 'puku-toolkit' ), $gun ) ) . '</label></p>';
	}

	/** 6 haneli kod kutuları: tek gerçek alan, üstünde altı kutu görünür (yapıştırma ve telefonun kod önerisi çalışır). */
	public static function kutular( $otomatik = true, $id = 'eia-kod' ) {
		?>
		<div class="eia-kutular" data-eia-kutular<?php echo $otomatik ? ' data-otomatik' : ''; ?>>
			<input type="text" name="kod" id="<?php echo esc_attr( $id ); ?>" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required aria-label="<?php esc_attr_e( '6-digit code', 'puku-toolkit' ); ?>">
			<div class="eia-haneler" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
		</div>
		<?php
	}

	private static function son() {
		login_footer( 'eia-kod' );
	}

	private static function kod_ekrani( $user, $v, $yol, $hata, $bilgi ) {
		$yontem = Erinay_Iki_Adim::yontem( $user->ID );
		$kip    = ( 'eposta' === $yol || 'eposta' === $yontem ) && self::eposta_kullanilir( $user ) ? 'eposta' : 'uygulama';

		// E-posta kodu sayfa ilk açıldığında bir kez gönderilir.
		if ( 'eposta' === $kip && empty( $v['ek'] ) && empty( $v['ez'] ) ) {
			if ( self::eposta_gonder( $user, $v, $hata ) ) {
				$bilgi = '';
			}
		}

		if ( 'uygulama' === $kip && Erinay_Iki_Adim::anahtar_okunamiyor( $user->ID ) ) {
			$hata->add( 'erinay_2fa_anahtar', __( '<strong>Warning:</strong> Because the site\'s security keys changed, the codes in your phone app can no longer be verified on this site. Log in with one of your backup codes from the "My phone is not with me" link, then set up two-step verification again. If you have no backup code, ask the site administrator to reset it.', 'puku-toolkit' ) );
		}
		self::ust( __( 'Verification code', 'puku-toolkit' ), $hata, $bilgi );
		self::form_ac( $v, 'eposta' === $kip && 'eposta' !== $yontem ? 'eposta' : '' );
		?>
		<input type="hidden" name="kip" value="<?php echo esc_attr( $kip ); ?>">
		<span class="dashicons <?php echo 'eposta' === $kip ? 'dashicons-email-alt' : 'dashicons-smartphone'; ?> eia-ikon" aria-hidden="true"></span>
		<?php if ( 'eposta' === $kip ) : ?>
			<h2 class="eia-baslik"><?php esc_html_e( 'Check your email', 'puku-toolkit' ); ?></h2>
			<p class="eia-metin"><?php /* translators: %s: masked email address */ printf( esc_html__( 'Enter the 6-digit code we sent to %s.', 'puku-toolkit' ), '<strong>' . esc_html( self::maskeli( $user->user_email ) ) . '</strong>' ); ?></p>
		<?php else : ?>
			<h2 class="eia-baslik"><?php esc_html_e( 'Check your phone', 'puku-toolkit' ); ?></h2>
			<p class="eia-metin"><?php esc_html_e( 'Enter the 6-digit code from your authenticator app. You are logged in as soon as you type it.', 'puku-toolkit' ); ?></p>
		<?php endif; ?>
		<?php self::cihaz_kutusu(); ?>
		<?php self::kutular(); ?>
		<p class="submit"><button type="submit" name="islem" value="kod" class="button button-primary button-large eia-gonder"><?php esc_html_e( 'Verify', 'puku-toolkit' ); ?></button></p>
		<?php if ( 'eposta' === $kip ) : ?>
			<p class="eia-alt"><button type="submit" name="islem" value="eposta_gonder" class="button-link" formnovalidate><?php esc_html_e( 'Send the code again', 'puku-toolkit' ); ?></button></p>
		<?php endif; ?>
		<p class="eia-alt"><a href="<?php echo esc_url( self::adres( 'diger' ) ); ?>"><?php echo esc_html( 'eposta' === $kip ? __( 'Log in another way', 'puku-toolkit' ) : __( 'My phone is not with me', 'puku-toolkit' ) ); ?></a></p>
		</form>
		<?php
		self::son();
	}

	private static function yedek_ekrani( $user, $v, $hata ) {
		self::ust( __( 'Backup code', 'puku-toolkit' ), $hata );
		self::form_ac( $v, 'yedek' );
		?>
		<input type="hidden" name="kip" value="yedek">
		<span class="dashicons dashicons-tickets-alt eia-ikon" aria-hidden="true"></span>
		<h2 class="eia-baslik"><?php esc_html_e( 'Log in with a backup code', 'puku-toolkit' ); ?></h2>
		<p class="eia-metin"><?php echo wp_kses( __( 'Enter one of the 10 backup codes you got during setup (e.g. <code>abcd-2345</code>). Each code works once.', 'puku-toolkit' ), array( 'code' => array() ) ); ?></p>
		<p><label for="eia-kod" class="screen-reader-text"><?php esc_html_e( 'Backup code', 'puku-toolkit' ); ?></label><input type="text" name="kod" id="eia-kod" class="input eia-yedek-alan" autocomplete="off" autocapitalize="off" spellcheck="false" required maxlength="12" placeholder="abcd-2345"></p>
		<?php self::cihaz_kutusu(); ?>
		<p class="submit"><button type="submit" name="islem" value="kod" class="button button-primary button-large eia-gonder"><?php esc_html_e( 'Log in', 'puku-toolkit' ); ?></button></p>
		<p class="eia-alt"><a href="<?php echo esc_url( self::adres( 'diger' ) ); ?>"><?php esc_html_e( 'Log in another way', 'puku-toolkit' ); ?></a></p>
		</form>
		<?php
		self::son();
	}

	private static function diger_ekrani( $user, $v ) {
		$yontem = Erinay_Iki_Adim::yontem( $user->ID );
		self::ust( __( 'Another way', 'puku-toolkit' ), new WP_Error() );
		?>
		<form id="loginform" class="eia-form" onsubmit="return false">
			<span class="dashicons dashicons-unlock eia-ikon" aria-hidden="true"></span>
			<h2 class="eia-baslik"><?php esc_html_e( 'Log in another way', 'puku-toolkit' ); ?></h2>
			<p class="eia-yollar">
				<?php if ( 'uygulama' === $yontem ) : ?>
					<a class="button button-large" href="<?php echo esc_url( self::adres() ); ?>"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> <?php esc_html_e( 'Enter the code from the app', 'puku-toolkit' ); ?></a>
				<?php endif; ?>
				<a class="button button-large" href="<?php echo esc_url( self::adres( 'yedek' ) ); ?>"><span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span> <?php esc_html_e( 'Use a backup code', 'puku-toolkit' ); ?></a>
				<?php if ( self::eposta_kullanilir( $user ) ) : ?>
					<a class="button button-large" href="<?php echo esc_url( self::adres( 'eposta' === $yontem ? '' : 'eposta' ) ); ?>"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span> <?php esc_html_e( 'Send a code to my email', 'puku-toolkit' ); ?></a>
				<?php endif; ?>
			</p>
			<details class="eia-yok">
				<summary><?php esc_html_e( 'I have none of these', 'puku-toolkit' ); ?></summary>
				<p><?php esc_html_e( 'Ask another administrator of the site to reset your two-step verification, or contact the company that built your site. After the reset you log in with just your password and set it up again.', 'puku-toolkit' ); ?></p>
			</details>
		</form>
		<?php
		self::son();
	}

	private static function kur_ekrani( $user, $v, $yol, $hata, $bilgi ) {
		if ( 'eposta' === $yol && Erinay_Iki_Adim::eposta_izinli() && is_email( $user->user_email ) ) {
			if ( empty( $v['ek'] ) && empty( $v['ez'] ) ) {
				self::eposta_gonder( $user, $v, $hata );
			}
			self::ust( __( 'Two-step verification', 'puku-toolkit' ), $hata, $bilgi );
			self::form_ac( $v, 'eposta' );
			?>
			<span class="dashicons dashicons-email-alt eia-ikon" aria-hidden="true"></span>
			<h2 class="eia-baslik"><?php esc_html_e( 'Verification by email', 'puku-toolkit' ); ?></h2>
			<p class="eia-metin"><?php /* translators: %s: masked email address */ printf( esc_html__( 'From now on a code will be sent to %s at every login. Enter the code we just sent.', 'puku-toolkit' ), '<strong>' . esc_html( self::maskeli( $user->user_email ) ) . '</strong>' ); ?></p>
			<?php self::kutular(); ?>
			<p class="submit"><button type="submit" name="islem" value="kur_eposta" class="button button-primary button-large eia-gonder"><?php esc_html_e( 'Verify and turn on', 'puku-toolkit' ); ?></button></p>
			<p class="eia-alt"><button type="submit" name="islem" value="eposta_gonder" class="button-link" formnovalidate><?php esc_html_e( 'Send the code again', 'puku-toolkit' ); ?></button></p>
			<p class="eia-alt"><a href="<?php echo esc_url( self::adres() ); ?>"><?php esc_html_e( 'Set up with a phone app (recommended)', 'puku-toolkit' ); ?></a></p>
			</form>
			<?php
			self::son();
			return;
		}

		if ( empty( $v['kg'] ) || '' === Erinay_Iki_Adim::coz( $v['kg'] ) ) {
			$v['kg'] = Erinay_Iki_Adim::sifrele( Erinay_Iki_Adim::yeni_gizli() );
			self::guncelle( $v );
		}
		$gizli    = Erinay_Iki_Adim::coz( $v['kg'] );
		self::$qr = true;
		self::ust( __( 'Set up two-step verification', 'puku-toolkit' ), $hata, $bilgi );
		self::form_ac( $v );
		?>
		<span class="dashicons dashicons-shield eia-ikon" aria-hidden="true"></span>
		<h2 class="eia-baslik"><?php esc_html_e( 'Set up two-step verification', 'puku-toolkit' ); ?></h2>
		<p class="eia-metin"><?php esc_html_e( 'Required for this account. You set it up once; it takes a few minutes.', 'puku-toolkit' ); ?></p>
		<?php self::kurulum_adimlari( $user, $gizli ); ?>
		<?php self::kutular(); ?>
		<p class="submit"><button type="submit" name="islem" value="kur" class="button button-primary button-large eia-gonder"><?php esc_html_e( 'Verify and turn on', 'puku-toolkit' ); ?></button></p>
		<?php if ( Erinay_Iki_Adim::eposta_izinli() && is_email( $user->user_email ) ) : ?>
			<p class="eia-alt"><a href="<?php echo esc_url( self::adres( 'eposta' ) ); ?>"><?php esc_html_e( 'I cannot install an app, verify by email', 'puku-toolkit' ); ?></a></p>
		<?php endif; ?>
		</form>
		<?php
		self::son();
	}

	/** QR, elle girilecek anahtar ve adımlar (giriş sayfası ve profil sayfası ortak). */
	public static function kurulum_adimlari( $user, $gizli ) {
		$anahtar = Erinay_Iki_Adim::base32( $gizli );
		?>
		<ol class="eia-adimlar">
			<li><?php echo wp_kses( __( 'Install the <strong>Google Authenticator</strong> or <strong>Microsoft Authenticator</strong> app on your phone (free).', 'puku-toolkit' ), array( 'strong' => array() ) ); ?></li>
			<li><?php esc_html_e( 'In the app, tap "+" and scan the QR code.', 'puku-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Enter the 6-digit code shown in the app below.', 'puku-toolkit' ); ?></li>
		</ol>
		<div class="eia-qr" data-eia-qr="<?php echo esc_attr( Erinay_Iki_Adim::otpauth( $user, $gizli ) ); ?>"></div>
		<details class="eia-elle">
			<summary><?php esc_html_e( 'I cannot scan the QR code', 'puku-toolkit' ); ?></summary>
			<p><?php esc_html_e( 'In the app choose "Enter a setup key" and type this (time based):', 'puku-toolkit' ); ?></p>
			<p><code class="eia-anahtar"><?php echo esc_html( trim( chunk_split( $anahtar, 4, ' ' ) ) ); ?></code>
			<button type="button" class="button-link" data-eia-kopyala="<?php echo esc_attr( $anahtar ); ?>"><?php esc_html_e( 'Copy', 'puku-toolkit' ); ?></button></p>
		</details>
		<?php
	}

	/** Yedek kodlar listesi ve indir / yazdır / kopyala düğmeleri. */
	public static function kod_listesi( $kodlar ) {
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: 1: site name, 2: site domain */
		$metin = sprintf( __( '%1$s (%2$s) backup login codes', 'puku-toolkit' ), $site, wp_parse_url( home_url(), PHP_URL_HOST ) ) . "\n" . wp_date( 'j F Y' ) . "\n" . __( 'Each code works once.', 'puku-toolkit' ) . "\n\n" . implode( "\n", $kodlar ) . "\n";
		?>
		<ul class="eia-kodlar">
			<?php foreach ( $kodlar as $k ) : ?>
				<li><code><?php echo esc_html( $k ); ?></code></li>
			<?php endforeach; ?>
		</ul>
		<p class="eia-kod-dugmeler">
			<button type="button" class="button" data-eia-indir="<?php echo esc_attr( $metin ); ?>" data-ad="<?php echo esc_attr( sanitize_file_name( __( 'backup-codes', 'puku-toolkit' ) ) . '-' . sanitize_title( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '.txt' ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download', 'puku-toolkit' ); ?></button>
			<button type="button" class="button" data-eia-yazdir><span class="dashicons dashicons-printer" aria-hidden="true"></span> <?php esc_html_e( 'Print', 'puku-toolkit' ); ?></button>
			<button type="button" class="button" data-eia-kopyala="<?php echo esc_attr( $metin ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span> <?php esc_html_e( 'Copy', 'puku-toolkit' ); ?></button>
		</p>
		<?php
	}

	private static function kodlar_ekrani( $user, $v, $hata ) {
		$kodlar = json_decode( Erinay_Iki_Adim::coz( isset( $v['yk'] ) ? $v['yk'] : '' ), true );
		self::ust( __( 'Your backup codes', 'puku-toolkit' ), $hata );
		self::form_ac( $v );
		?>
		<span class="dashicons dashicons-yes-alt eia-ikon eia-ikon-tamam" aria-hidden="true"></span>
		<h2 class="eia-baslik"><?php esc_html_e( 'It is on. Keep your backup codes', 'puku-toolkit' ); ?></h2>
		<p class="eia-metin"><?php esc_html_e( 'If you lose your phone, you log in with these codes. Each code works once. Download or print them now; they will not be shown again.', 'puku-toolkit' ); ?></p>
		<?php
		if ( is_array( $kodlar ) ) {
			self::kod_listesi( $kodlar );
		}
		?>
		<p class="eia-cihaz"><label><input type="checkbox" name="kaydettim" value="1" required> <?php esc_html_e( 'I saved the codes in a safe place', 'puku-toolkit' ); ?></label></p>
		<?php self::cihaz_kutusu(); ?>
		<p class="submit"><button type="submit" name="islem" value="kur_bitir" class="button button-primary button-large eia-gonder"><?php esc_html_e( 'Continue', 'puku-toolkit' ); ?></button></p>
		</form>
		<?php
		self::son();
	}
}
