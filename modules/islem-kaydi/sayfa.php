<?php
/**
 * İşlem kaydı ekranı: üstte üç özet kutusu, altında günlere ayrılmış zaman çizelgesi. Ayarlar ikinci sekmede.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Erinay_Islem_Sayfa {

	const SAYFA = 'erinay-islem';
	const ADET  = 50;

	public static function baslat() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'dosyalar' ) );
		add_filter( 'erinay_pano_kutucuklar', array( __CLASS__, 'kutucuk' ) );
		foreach ( array( 'ayar', 'geri', 'temizle' ) as $e ) {
			add_action( 'admin_post_erinay_islem_' . $e, array( __CLASS__, 'eylem_' . $e ) );
		}
	}

	public static function menu() {
		add_submenu_page( Erinay_Pano::SAYFA, __( 'Activity log', 'puku-toolkit' ), __( 'Activity log', 'puku-toolkit' ), Erinay_Pano::YETKI, self::SAYFA, array( __CLASS__, 'sayfa' ) );
	}

	public static function dosyalar( $hook ) {
		if ( false === strpos( $hook, self::SAYFA ) ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'erinay-islem', $url . 'islem.css', array(), (string) filemtime( __DIR__ . '/assets/islem.css' ) );
		wp_enqueue_script( 'erinay-islem', $url . 'islem.js', array(), (string) filemtime( __DIR__ . '/assets/islem.js' ), true );
	}

	public static function kutucuk( $k ) {
		$o   = Erinay_Islem::ozet();
		$k[] = array(
			'etiket' => __( 'Activity log (today)', 'puku-toolkit' ),
			/* translators: %d: number of actions */
			'deger'  => sprintf( _n( '%d action', '%d actions', $o['bugun'], 'puku-toolkit' ), $o['bugun'] ),
			'ikon'   => 'dashicons-backup',
			'ton'    => $o['basarisiz'] >= 10 ? 'uyari' : 'notr',
			/* translators: %d: number of failed logins */
			'alt'    => sprintf( _n( '%d failed login', '%d failed logins', $o['basarisiz'], 'puku-toolkit' ), $o['basarisiz'] ) . ( $o['claude'] ? ' · ' . sprintf( /* translators: %d: number of actions */ _n( '%d Claude action (7 days)', '%d Claude actions (7 days)', $o['claude'], 'puku-toolkit' ), $o['claude'] ) : '' ),
			'link'   => self::url(),
		);
		return $k;
	}

	private static function url( $arg = array() ) {
		return add_query_arg( $arg, admin_url( 'admin.php?page=' . self::SAYFA ) );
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

	/* ---------- Eylemler ---------- */

	public static function eylem_ayar() {
		self::yetki();
		check_admin_referer( 'erinay_islem_ayar' );
		$p     = Erinay_Yardim::girdi( 'post' );
		$olay  = isset( $p['mail_olay'] ) ? array_values( array_intersect( (array) $p['mail_olay'], array( 'yonetici', 'eklenti', 'giris' ) ) ) : array();
		$adres = isset( $p['mail_adres'] ) ? sanitize_email( $p['mail_adres'] ) : '';
		update_option(
			Erinay_Islem::SECENEK,
			array(
				'gun'        => isset( $p['gun'] ) && in_array( (int) $p['gun'], array( 0, 30, 90, 180, 365 ), true ) ? (int) $p['gun'] : 90,
				'ip'         => isset( $p['ip'] ) && in_array( $p['ip'], array( 'tam', 'kisa', 'yok' ), true ) ? $p['ip'] : 'tam',
				'mail'       => empty( $p['mail'] ) ? 0 : 1,
				'mail_adres' => is_email( $adres ) ? $adres : '',
				'mail_olay'  => $olay,
			),
			false
		);
		self::geri( array( 'sekme' => 'ayarlar', 'durum' => 'kaydedildi' ) );
	}

	/** Bir ayar değişikliğini geri alır: önceki değer yazılır, bu da kayda geçer. */
	public static function eylem_geri() {
		self::yetki();
		check_admin_referer( 'erinay_islem_geri' );
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$r  = Erinay_Islem::getir( $id );
		$a  = $r ? (array) json_decode( (string) $r['ayrinti'], true ) : array();
		if ( ! $r || 'ayar' !== $r['tur'] || empty( $a['secenek'] ) || ! isset( $a['eski_tam'] ) || ! empty( $a['geri_alindi'] ) || Erinay_Islem_Olaylar::geri_alinamaz( $a['secenek'] ) || ! array_key_exists( $a['secenek'], Erinay_Islem_Olaylar::izlenen_ayarlar() ) && 0 !== strpos( $a['secenek'], 'theme_mods_' ) ) {
			self::geri( array( 'durum' => 'geri_hata' ) );
		}
		$ad    = $a['secenek'];
		$simdi = get_option( $ad, null );
		Erinay_Islem_Olaylar::$sessiz = $ad;
		if ( ! empty( $a['eski_tam']['__yok'] ) ) {
			delete_option( $ad );
			$eski = null;
		} else {
			$eski = $a['eski_tam']['deger'];
			update_option( $ad, $eski );
		}
		Erinay_Islem_Olaylar::$sessiz = '';
		Erinay_Yardim::onbellek_temizle();

		$a['geri_alindi'] = time();
		global $wpdb;
		$wpdb->update( Erinay_Islem::tablo(), array( 'ayrinti' => wp_json_encode( $a ) ), array( 'id' => $id ) );

		$gizli = in_array( $ad, array( 'erinay_giris_adresi', 'erinay_bakim_anahtar' ), true );
		Erinay_Islem::kaydet(
			array(
				'tur'       => 'ayar',
				'eylem'     => 'geri_aldi',
				'nesne_tur' => 'option',
				'nesne'     => $ad,
				/* translators: %s: setting name */
				'mesaj'     => sprintf( __( 'restored the setting "%s" to its previous state', 'puku-toolkit' ), Erinay_Islem_Olaylar::ayar_adi( $ad ) ),
				'ayrinti'   => array(
					'secenek'      => $ad,
					'alanlar'      => $gizli ? array( array( 'ad' => __( 'Value', 'puku-toolkit' ), 'eski' => __( '•••••• (hidden)', 'puku-toolkit' ), 'yeni' => __( '•••••• (hidden)', 'puku-toolkit' ) ) ) : Erinay_Islem::fark( $simdi, $eski, '', $ad ),
					'eski_tam'     => null === $simdi ? array( '__yok' => true ) : array( 'deger' => $simdi ),
					'geri_alinan'  => $id,
				),
				'onem'      => 1,
				'birlestir' => 0,
			)
		);
		self::geri( array( 'durum' => 'geri_alindi' ) );
	}

	public static function eylem_temizle() {
		self::yetki();
		check_admin_referer( 'erinay_islem_temizle' );
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', Erinay_Islem::tablo() ) );
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', Erinay_Islem::tablo() ) );
		// Silme işlemi de iz bırakır.
		Erinay_Islem::kaydet( array( 'tur' => 'erinay', 'eylem' => 'temizledi', 'nesne_tur' => 'erinay', 'nesne' => 'islem-kaydi', /* translators: %d: number of records */ 'mesaj' => sprintf( _n( 'cleared the activity log (%d record deleted)', 'cleared the activity log (%d records deleted)', $n, 'puku-toolkit' ), $n ), 'onem' => 2, 'birlestir' => 0 ) );
		self::geri( array( 'sekme' => 'ayarlar', 'durum' => 'temizlendi' ) );
	}

	/* ---------- Yardımcılar ---------- */

	private static function harfler( $ad ) {
		$p = preg_split( '/\s+/u', trim( (string) $ad ) );
		$h = '';
		foreach ( array_slice( $p, 0, 2 ) as $x ) {
			$h .= mb_strtoupper( mb_substr( $x, 0, 1 ) );
		}
		return $h ? $h : '?';
	}

	private static function gun_basligi( $ymd ) {
		if ( wp_date( 'Y-m-d' ) === $ymd ) {
			return __( 'Today', 'puku-toolkit' );
		}
		if ( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) === $ymd ) {
			return __( 'Yesterday', 'puku-toolkit' );
		}
		return wp_date( 'j F Y, l', strtotime( $ymd . ' 12:00:00' ) );
	}

	private static function turler() {
		$t = array(
			''          => __( 'All', 'puku-toolkit' ),
			'icerik'    => __( 'Content', 'puku-toolkit' ),
			'eklenti'   => __( 'Plugins and themes', 'puku-toolkit' ),
			'kullanici' => __( 'Users', 'puku-toolkit' ),
			'ayar'      => __( 'Settings and menus', 'puku-toolkit' ),
			'giris'     => __( 'Logins', 'puku-toolkit' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$t['siparis'] = __( 'Orders', 'puku-toolkit' );
		}
		$t['claude'] = 'Claude';
		return $t;
	}

	/** Kişi adı yoksa işlemi yapanın türü yazılır. */
	private static function kisi( $r ) {
		if ( '' !== $r['kullanici'] ) {
			return array( $r['kullanici'], 'claude' === $r['kaynak'] ? 'C' : self::harfler( $r['kullanici'] ), 'claude' === $r['kaynak'] ? 'ik-av-claude' : '' );
		}
		$s = array(
			'cron'   => array( __( 'Scheduled task', 'puku-toolkit' ), '', 'ik-av-sistem dashicons dashicons-clock' ),
			'cli'    => array( 'WP-CLI', '', 'ik-av-sistem dashicons dashicons-editor-code' ),
			'claude' => array( 'Claude', 'C', 'ik-av-claude' ),
		);
		if ( isset( $s[ $r['kaynak'] ] ) ) {
			return $s[ $r['kaynak'] ];
		}
		if ( 'giris' === $r['tur'] ) {
			return array( '', '', 'ik-av-uyari dashicons dashicons-shield' );
		}
		return array( '', '', 'ik-av-sistem dashicons dashicons-admin-generic' );
	}

	/* ---------- Sayfa ---------- */

	public static function sayfa() {
		if ( ! current_user_can( Erinay_Pano::YETKI ) ) {
			return;
		}
		Erinay_Islem::gerekirse_temizle();
		$sekme = 'ayarlar' === Erinay_Yardim::sorgu( 'sekme' ) ? 'ayarlar' : 'kayitlar';
		$durum = Erinay_Yardim::sorgu( 'durum' );
		$mesajlar = array(
			'kaydedildi'  => array( 'basari', __( 'Settings saved.', 'puku-toolkit' ) ),
			'geri_alindi' => array( 'basari', __( 'The setting was restored. This action was also logged; you can undo it too if needed.', 'puku-toolkit' ) ),
			'geri_hata'   => array( 'hata', __( 'This change cannot be undone (it was already undone, or this kind of setting cannot be undone).', 'puku-toolkit' ) ),
			'temizlendi'  => array( 'basari', __( 'The activity log was cleared.', 'puku-toolkit' ) ),
		);
		?>
		<div class="wrap erinay-ik">
			<div class="ik-ust">
				<h1><span class="dashicons dashicons-backup"></span> <?php esc_html_e( 'Activity log', 'puku-toolkit' ); ?></h1>
				<nav class="ik-sekmeler">
					<a href="<?php echo esc_url( self::url() ); ?>" class="<?php echo 'kayitlar' === $sekme ? 'aktif' : ''; ?>"><?php esc_html_e( 'Log', 'puku-toolkit' ); ?></a>
					<a href="<?php echo esc_url( self::url( array( 'sekme' => 'ayarlar' ) ) ); ?>" class="<?php echo 'ayarlar' === $sekme ? 'aktif' : ''; ?>"><?php esc_html_e( 'Settings', 'puku-toolkit' ); ?></a>
				</nav>
			</div>
			<hr class="wp-header-end">
			<?php if ( isset( $mesajlar[ $durum ] ) ) : ?>
				<div class="ik-bildirim ik-bildirim-<?php echo esc_attr( $mesajlar[ $durum ][0] ); ?>"><?php echo esc_html( $mesajlar[ $durum ][1] ); ?></div>
			<?php endif; ?>
			<?php 'ayarlar' === $sekme ? self::ayarlar() : self::kayitlar(); ?>
		</div>
		<?php
	}

	private static function kayitlar() {
		$f = array(
			'tur'  => Erinay_Yardim::sorgu( 'tur' ),
			'kisi' => Erinay_Yardim::sorgu( 'kisi', 'int' ),
			'gun'  => Erinay_Yardim::sorgu( 'gun', 'int' ),
			'ara'  => Erinay_Yardim::sorgu( 'ara', 'metin' ),
		);
		$no = max( 1, Erinay_Yardim::sorgu( 'sf', 'int' ) );
		if ( ! array_key_exists( $f['tur'], self::turler() ) ) {
			$f['tur'] = '';
		}
		$o      = Erinay_Islem::ozet();
		$l      = Erinay_Islem::liste( $f, $no, self::ADET );
		$sayfa  = max( 1, (int) ceil( $l['toplam'] / self::ADET ) );
		$temel  = array_filter( $f );
		$kaynak = Erinay_Islem::kaynak_adlari();
		?>
		<div class="ik-kutular">
			<a class="ik-kutu" href="<?php echo esc_url( self::url( array( 'gun' => 1 ) ) ); ?>"><span><?php esc_html_e( 'Actions today', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['bugun']; ?></b><small><?php esc_html_e( 'excluding logins', 'puku-toolkit' ); ?></small></a>
			<a class="ik-kutu<?php echo $o['basarisiz'] >= 10 ? ' ik-kutu-uyari' : ''; ?>" href="<?php echo esc_url( self::url( array( 'tur' => 'giris', 'gun' => 1 ) ) ); ?>"><span><?php esc_html_e( 'Failed logins', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['basarisiz']; ?></b><small><?php esc_html_e( 'today', 'puku-toolkit' ); ?></small></a>
			<a class="ik-kutu<?php echo $o['claude'] ? ' ik-kutu-claude' : ''; ?>" href="<?php echo esc_url( self::url( array( 'tur' => 'claude' ) ) ); ?>"><span><?php esc_html_e( 'Claude actions', 'puku-toolkit' ); ?></span><b><?php echo (int) $o['claude']; ?></b><small><?php esc_html_e( 'last 7 days', 'puku-toolkit' ); ?></small></a>
		</div>

		<div class="ik-filtre">
			<?php foreach ( self::turler() as $t => $ad ) : ?>
				<a href="<?php echo esc_url( self::url( array_filter( array_merge( $temel, array( 'tur' => $t ) ) ) ) ); ?>" class="<?php echo $t === $f['tur'] ? 'aktif' : ''; ?><?php echo 'claude' === $t ? ' ik-cip-claude' : ''; ?>"><?php echo esc_html( $ad ); ?></a>
			<?php endforeach; ?>
		</div>

		<form method="get" class="ik-arac" id="ik-filtre-form">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SAYFA ); ?>">
			<?php if ( $f['tur'] ) : ?><input type="hidden" name="tur" value="<?php echo esc_attr( $f['tur'] ); ?>"><?php endif; ?>
			<select name="kisi" aria-label="<?php esc_attr_e( 'Person', 'puku-toolkit' ); ?>">
				<option value=""><?php esc_html_e( 'Everyone', 'puku-toolkit' ); ?></option>
				<?php foreach ( Erinay_Islem::kisiler() as $k ) : ?>
					<option value="<?php echo (int) $k['kullanici_id']; ?>" <?php selected( $f['kisi'], (int) $k['kullanici_id'] ); ?>><?php echo esc_html( $k['ad'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="gun" aria-label="<?php esc_attr_e( 'Date', 'puku-toolkit' ); ?>">
				<?php foreach ( array( 0 => __( 'All time', 'puku-toolkit' ), 1 => __( 'Today', 'puku-toolkit' ), 7 => __( 'Last 7 days', 'puku-toolkit' ), 30 => __( 'Last 30 days', 'puku-toolkit' ) ) as $g => $ad ) : ?>
					<option value="<?php echo (int) $g; ?>" <?php selected( $f['gun'], $g ); ?>><?php echo esc_html( $ad ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="ik-ara"><span class="dashicons dashicons-search"></span><input type="search" name="ara" value="<?php echo esc_attr( $f['ara'] ); ?>" placeholder="<?php esc_attr_e( 'Search: page name, person, IP', 'puku-toolkit' ); ?>"></span>
			<noscript><button type="submit" class="button"><?php esc_html_e( 'Filter', 'puku-toolkit' ); ?></button></noscript>
		</form>

		<?php if ( ! $l['satirlar'] ) : ?>
			<div class="ik-bos"><span class="dashicons dashicons-backup"></span><p><?php echo esc_html( array_filter( $f ) ? __( 'No actions match this filter.', 'puku-toolkit' ) : __( 'No records yet. They will appear here when something changes in the dashboard.', 'puku-toolkit' ) ); ?></p></div>
		<?php endif; ?>

		<?php
		$gun_once = '';
		foreach ( $l['satirlar'] as $r ) :
			$ts  = strtotime( $r['zaman'] . ' UTC' );
			$gun = wp_date( 'Y-m-d', $ts );
			if ( $gun !== $gun_once ) {
				if ( '' !== $gun_once ) {
					echo '</div>';
				}
				echo '<p class="ik-gun">' . esc_html( self::gun_basligi( $gun ) ) . '</p><div class="ik-liste">';
				$gun_once = $gun;
			}
			self::satir( $r, $ts, $kaynak );
		endforeach;
		if ( '' !== $gun_once ) {
			echo '</div>';
		}
		?>

		<?php if ( $sayfa > 1 ) : ?>
			<div class="ik-sayfalar">
				<a class="button<?php echo $no <= 1 ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => max( 1, $no - 1 ) ) ) ); ?>">‹ <?php esc_html_e( 'Newer', 'puku-toolkit' ); ?></a>
				<span><?php echo (int) $no; ?> / <?php echo (int) $sayfa; ?></span>
				<a class="button<?php echo $no >= $sayfa ? ' disabled' : ''; ?>" href="<?php echo esc_url( self::url( $temel + array( 'sf' => min( $sayfa, $no + 1 ) ) ) ); ?>"><?php esc_html_e( 'Older', 'puku-toolkit' ); ?> ›</a>
			</div>
		<?php endif; ?>
		<?php
	}

	/** Kayıt satırının üst kısmında izin verilen etiketler (parçalar üretilirken ayrıca esc_html / esc_attr ile kaçışlanır). */
	private static function satir_izinli() {
		return array(
			'span' => array( 'class' => true, 'aria-hidden' => true ),
			'b'    => array(),
			'time' => array( 'datetime' => true, 'title' => true ),
		);
	}

	private static function satir( $r, $ts, $kaynak ) {
		$a                    = $r['ayrinti'] ? (array) json_decode( $r['ayrinti'], true ) : array();
		list( $ad, $h, $sinif ) = self::kisi( $r );
		$mesaj                = esc_html( $r['mesaj'] );
		/* translators: 1: person name, 2: action sentence (e.g. "updated the page …") */
		$cumle                = '' !== $ad ? sprintf( esc_html__( '%1$s %2$s', 'puku-toolkit' ), '<b>' . esc_html( $ad ) . '</b>', $mesaj ) : esc_html( mb_strtoupper( mb_substr( $r['mesaj'], 0, 1 ) ) . mb_substr( $r['mesaj'], 1 ) );
		$rozet                = '';
		if ( ! in_array( $r['kaynak'], array( 'panel', 'site' ), true ) && isset( $kaynak[ $r['kaynak'] ] ) && ! ( '' === $r['kullanici'] && in_array( $r['kaynak'], array( 'cron', 'cli' ), true ) ) ) {
			$rozet .= '<span class="ik-rozet ik-rozet-' . esc_attr( $r['kaynak'] ) . '">' . esc_html( $kaynak[ $r['kaynak'] ] ) . '</span>';
		}
		if ( ! empty( $a['sayi'] ) && $a['sayi'] > 1 ) {
			/* translators: %d: number of times */
			$rozet .= '<span class="ik-rozet ik-rozet-kirmizi">' . esc_html( sprintf( _n( '%d time', '%d times', (int) $a['sayi'], 'puku-toolkit' ), (int) $a['sayi'] ) ) . '</span>';
		} elseif ( 2 === (int) $r['onem'] ) {
			$rozet .= '<span class="ik-rozet ik-rozet-kirmizi">' . esc_html__( 'Important', 'puku-toolkit' ) . '</span>';
		}
		if ( ! empty( $a['geri_alindi'] ) ) {
			$rozet .= '<span class="ik-rozet">' . esc_html__( 'Undone', 'puku-toolkit' ) . '</span>';
		}
		$ayrinti_var = ! empty( $a['alanlar'] ) || ! empty( $a['satirlar_yeni'] ) || ! empty( $a['satirlar_eski'] ) || ! empty( $a['revizyon'] ) || self::link( $r ) || '' !== $r['ip'];
		$ust         = '<span class="ik-av ' . esc_attr( $sinif ) . '" aria-hidden="true">' . esc_html( $h ) . '</span>'
			. '<span class="ik-cumle">' . $cumle . $rozet . '</span>'
			. '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '" title="' . esc_attr( wp_date( 'j F Y, H:i:s', $ts ) ) . '">' . esc_html( wp_date( 'H:i', $ts ) ) . '</time>';
		if ( ! $ayrinti_var ) {
			echo '<div class="ik-satir">' . wp_kses( $ust, self::satir_izinli() ) . '</div>';
			return;
		}
		echo '<details class="ik-acilir"' . ( ! empty( $a['alanlar'] ) && count( $a['alanlar'] ) <= 2 && 'ayar' !== $r['tur'] && empty( $a['revizyon'] ) ? ' open' : '' ) . '><summary class="ik-satir">' . wp_kses( $ust, self::satir_izinli() ) . '<span class="ik-ok dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary><div class="ik-ayrinti">';

		if ( ! empty( $a['alanlar'] ) ) {
			echo '<div class="ik-fark">';
			foreach ( $a['alanlar'] as $x ) {
				echo '<div class="ik-fark-ad">' . esc_html( $x['ad'] ) . '</div>';
				echo '<div class="ik-fark-eski"><span aria-hidden="true">−</span> ' . esc_html( $x['eski'] ) . '</div>';
				echo '<div class="ik-fark-yeni"><span aria-hidden="true">+</span> ' . esc_html( $x['yeni'] ) . '</div>';
			}
			echo '</div>';
		}
		if ( ! empty( $a['satirlar_yeni'] ) || ! empty( $a['satirlar_eski'] ) ) {
			$e = isset( $a['satirlar_eski'] ) ? (array) $a['satirlar_eski'] : array();
			$y = isset( $a['satirlar_yeni'] ) ? (array) $a['satirlar_yeni'] : array();
			echo '<div class="ik-fark ik-fark-menu">';
			$ayni = 0;
			foreach ( array_diff( $e, $y ) as $s ) {
				echo '<div class="ik-fark-eski"><span aria-hidden="true">−</span> ' . esc_html( $s ) . '</div>';
			}
			foreach ( $y as $s ) {
				if ( in_array( $s, $e, true ) ) {
					$ayni++;
					continue;
				}
				echo '<div class="ik-fark-yeni"><span aria-hidden="true">+</span> ' . esc_html( $s ) . '</div>';
			}
			if ( $ayni && $e ) {
				/* translators: %d: number of menu items */
				echo '<div class="ik-fark-ayni">' . esc_html( sprintf( _n( '%d item stayed the same', '%d items stayed the same', $ayni, 'puku-toolkit' ), $ayni ) ) . '</div>';
			} elseif ( ! $e && $y ) {
				echo '<div class="ik-fark-ayni">' . esc_html__( 'The previous state of the menu is unknown; the current items are shown.', 'puku-toolkit' ) . '</div>';
			}
			echo '</div>';
		}

		echo '<div class="ik-alt">';
		$link = self::link( $r );
		if ( $link ) {
			echo '<a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a>';
		}
		if ( ! empty( $a['revizyon'] ) && get_post( (int) $a['revizyon'] ) ) {
			echo '<a href="' . esc_url( admin_url( 'revision.php?revision=' . (int) $a['revizyon'] ) ) . '">' . esc_html__( 'Compare the change', 'puku-toolkit' ) . '</a>';
		}
		if ( '' !== $r['ip'] ) {
			echo '<span>IP: ' . esc_html( $r['ip'] ) . '</span>';
		}
		if ( isset( $kaynak[ $r['kaynak'] ] ) ) {
			/* translators: %s: source name */
			echo '<span>' . esc_html( sprintf( __( 'Source: %s', 'puku-toolkit' ), $kaynak[ $r['kaynak'] ] ) ) . '</span>';
		}
		if ( 'ayar' === $r['tur'] && isset( $a['eski_tam'] ) && empty( $a['geri_alindi'] ) && ! empty( $a['secenek'] ) && ! Erinay_Islem_Olaylar::geri_alinamaz( $a['secenek'] ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="ik-geri" data-onay="' . esc_attr( sprintf( /* translators: %s: setting name */ __( 'The setting "%s" will be restored to how it was before this change. Later changes are undone too. Continue?', 'puku-toolkit' ), Erinay_Islem_Olaylar::ayar_adi( $a['secenek'] ) ) ) . '">';
			echo '<input type="hidden" name="action" value="erinay_islem_geri"><input type="hidden" name="id" value="' . (int) $r['id'] . '">';
			wp_nonce_field( 'erinay_islem_geri' );
			echo '<button type="submit" class="button ik-geri-dugme"><span class="dashicons dashicons-undo"></span> ' . esc_html__( 'Undo', 'puku-toolkit' ) . '</button></form>';
		}
		echo '</div></div></details>';
	}

	/** Kaydın ilgili olduğu yere bağlantı (hâlâ varsa). */
	private static function link( $r ) {
		$id = (int) $r['nesne_id'];
		if ( 'icerik' === $r['tur'] || 'medya' === $r['tur'] || 'siparis' === $r['tur'] ) {
			if ( $id && get_post( $id ) && current_user_can( 'edit_post', $id ) ) {
				return array( _x( 'Open', 'open link', 'puku-toolkit' ), get_edit_post_link( $id, 'url' ) );
			}
			if ( 'siparis' === $r['tur'] && $id && function_exists( 'wc_get_order' ) && wc_get_order( $id ) ) {
				return array( __( 'Open the order', 'puku-toolkit' ), wc_get_order( $id )->get_edit_order_url() );
			}
		} elseif ( 'kullanici' === $r['tur'] && $id && get_userdata( $id ) ) {
			return array( __( 'Open the user', 'puku-toolkit' ), get_edit_user_link( $id ) );
		} elseif ( 'menu' === $r['tur'] && $id ) {
			return array( __( 'Open the menu', 'puku-toolkit' ), admin_url( 'nav-menus.php?action=edit&menu=' . $id ) );
		}
		return null;
	}

	private static function ayarlar() {
		$a = Erinay_Islem::ayar();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="erinay_islem_ayar">
			<?php wp_nonce_field( 'erinay_islem_ayar' ); ?>
			<div class="ik-kart">
				<h2><?php esc_html_e( 'What is recorded', 'puku-toolkit' ); ?></h2>
				<p class="ik-aciklama"><?php esc_html_e( 'Actions of dashboard users such as administrators, editors and authors: content, media, plugins, themes, users, important settings, menus, logins and Puku modules. WooCommerce order status changes are recorded too. Customers\' and subscribers\' own actions are not recorded. Values such as passwords and secret keys do not appear in the log.', 'puku-toolkit' ); ?></p>
				<div class="ik-satir-ayar">
					<label class="ik-etiket" for="ik-gun"><?php esc_html_e( 'Keep for', 'puku-toolkit' ); ?></label>
					<select name="gun" id="ik-gun">
						<?php foreach ( array( 30 => __( '30 days', 'puku-toolkit' ), 90 => __( '90 days', 'puku-toolkit' ), 180 => __( '180 days', 'puku-toolkit' ), 365 => __( '1 year', 'puku-toolkit' ), 0 => __( 'Forever', 'puku-toolkit' ) ) as $g => $e ) : ?>
							<option value="<?php echo (int) $g; ?>" <?php selected( (int) $a['gun'], $g ); ?>><?php echo esc_html( $e ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="ik-satir-ayar">
					<span class="ik-etiket"><?php esc_html_e( 'IP address', 'puku-toolkit' ); ?></span>
					<div class="ik-segment">
						<?php foreach ( array( 'tam' => __( 'Full', 'puku-toolkit' ), 'kisa' => __( 'Shortened', 'puku-toolkit' ), 'yok' => __( 'Do not save', 'puku-toolkit' ) ) as $k => $e ) : ?>
							<label><input type="radio" name="ip" value="<?php echo esc_attr( $k ); ?>" <?php checked( $a['ip'], $k ); ?>><span><?php echo esc_html( $e ); ?></span></label>
						<?php endforeach; ?>
					</div>
					<small class="ik-kucuk"><?php esc_html_e( 'Dashboard users\' IP addresses are kept in full for security. For privacy laws you can also choose the shortened form.', 'puku-toolkit' ); ?></small>
				</div>
			</div>

			<div class="ik-kart">
				<h2><?php esc_html_e( 'Alert email', 'puku-toolkit' ); ?></h2>
				<label class="ik-onay"><input type="checkbox" name="mail" value="1" <?php checked( $a['mail'], 1 ); ?> data-ac="#ik-mail-ayar">
					<span><?php esc_html_e( 'Send an email on important events', 'puku-toolkit' ); ?><small><?php esc_html_e( 'The same kind of alert comes at most once every 10 minutes.', 'puku-toolkit' ); ?></small></span></label>
				<div id="ik-mail-ayar" class="ik-mail-ayar">
					<?php
					$olay = array(
						'yonetici' => array( __( 'New administrator account', 'puku-toolkit' ), __( 'When an account is created or given administrator rights', 'puku-toolkit' ) ),
						'eklenti'  => array( __( 'Plugin or theme installed', 'puku-toolkit' ), __( 'When a new plugin/theme is installed or a plugin is activated', 'puku-toolkit' ) ),
						'giris'    => array( __( 'Many failed logins', 'puku-toolkit' ), __( 'When a wrong password is tried 10 times in 15 minutes with the same username', 'puku-toolkit' ) ),
					);
					foreach ( $olay as $k => $e ) :
						?>
						<label class="ik-onay"><input type="checkbox" name="mail_olay[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $a['mail_olay'], true ) ); ?>><span><?php echo esc_html( $e[0] ); ?><small><?php echo esc_html( $e[1] ); ?></small></span></label>
					<?php endforeach; ?>
					<label class="ik-alan"><span><?php esc_html_e( 'Send to', 'puku-toolkit' ); ?></span>
						<input type="email" name="mail_adres" value="<?php echo esc_attr( $a['mail_adres'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<small><?php esc_html_e( 'If left empty, the site\'s administrator email is used.', 'puku-toolkit' ); ?></small></label>
				</div>
			</div>
			<p><button type="submit" class="button button-primary ik-kaydet"><?php esc_html_e( 'Save', 'puku-toolkit' ); ?></button></p>
		</form>

		<div class="ik-kart ik-tehlike">
			<h2><?php esc_html_e( 'Clear the log', 'puku-toolkit' ); ?></h2>
			<p class="ik-aciklama"><?php esc_html_e( 'All activity records are deleted. The deletion itself is logged; who did it and when stays visible.', 'puku-toolkit' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-onay="<?php esc_attr_e( 'All activity records will be permanently deleted. Are you sure?', 'puku-toolkit' ); ?>">
				<input type="hidden" name="action" value="erinay_islem_temizle">
				<?php wp_nonce_field( 'erinay_islem_temizle' ); ?>
				<button type="submit" class="button ik-sil"><?php esc_html_e( 'Delete all records', 'puku-toolkit' ); ?></button>
			</form>
		</div>
		<?php
	}
}
