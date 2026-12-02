<?php
/**
 * Modüllerin ortak kullandığı hazır arka planlar (assets/arkaplanlar/*.svg) ve seçici.
 *
 * Değer biçimi: '' (yok) | 'hazir:<slug>' | 'ozel' (ortam kütüphanesinden görsel, ayrıca arka_id)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Erinay_Arkaplanlar {

	/** ton: üzerindeki yazının rengi için; koyu zeminde beyaz, açık zeminde siyah yazı. */
	public static function liste() {
		return array(
			'gece'       => array( 'ad' => __( 'Night', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'aurora'     => array( 'ad' => __( 'Aurora', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'okyanus'    => array( 'ad' => __( 'Ocean', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'gun-batimi' => array( 'ad' => __( 'Sunset', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'dag'        => array( 'ad' => __( 'Mountain', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'orman'      => array( 'ad' => __( 'Forest', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'zumrut'     => array( 'ad' => __( 'Emerald', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'bordo'      => array( 'ad' => __( 'Burgundy', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'grafit'     => array( 'ad' => __( 'Graphite', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'altin'      => array( 'ad' => __( 'Gold line', 'puku-toolkit' ), 'ton' => 'koyu' ),
			'gokyuzu'    => array( 'ad' => __( 'Sky', 'puku-toolkit' ), 'ton' => 'acik' ),
			'kum'        => array( 'ad' => __( 'Sand', 'puku-toolkit' ), 'ton' => 'acik' ),
			'kagit'      => array( 'ad' => __( 'Paper', 'puku-toolkit' ), 'ton' => 'acik' ),
			'noktalar'   => array( 'ad' => __( 'Dots', 'puku-toolkit' ), 'ton' => 'acik' ),
		);
	}

	public static function url( $slug ) {
		return ERINAY_URL . 'assets/arkaplanlar/' . $slug . '.svg';
	}

	/** Gelen değeri doğrular; geçersizse ''. */
	public static function temizle( $arka, $arka_id ) {
		$arka = (string) $arka;
		if ( 0 === strpos( $arka, 'hazir:' ) ) {
			$liste = self::liste();
			return isset( $liste[ substr( $arka, 6 ) ] ) ? $arka : '';
		}
		if ( 'ozel' === $arka && absint( $arka_id ) ) {
			return 'ozel';
		}
		return '';
	}

	/** @return array{url:string,ton:string}|null */
	public static function bilgi( $arka, $arka_id ) {
		if ( 0 === strpos( (string) $arka, 'hazir:' ) ) {
			$slug  = substr( $arka, 6 );
			$liste = self::liste();
			if ( isset( $liste[ $slug ] ) ) {
				return array( 'url' => self::url( $slug ), 'ton' => $liste[ $slug ]['ton'] );
			}
		}
		if ( 'ozel' === $arka && $arka_id ) {
			$url = wp_get_attachment_image_url( $arka_id, 'full' );
			if ( $url ) {
				return array( 'url' => $url, 'ton' => 'koyu' );
			}
		}
		return null;
	}

	/** Ayar sayfalarındaki arka plan seçici. Ortak ayar-sayfasi.js ile çalışır. */
	public static function secici( $secili, $arka_id ) {
		$ozel_url = $arka_id ? wp_get_attachment_image_url( $arka_id, 'medium' ) : '';
		?>
		<div class="erinay-ge-arkalar">
			<label class="erinay-ge-arka" title="<?php esc_attr_e( 'No background, the main color is used', 'puku-toolkit' ); ?>">
				<input type="radio" name="arka" value="" <?php checked( $secili, '' ); ?>>
				<span class="erinay-ge-arka-yok"><?php esc_html_e( 'None', 'puku-toolkit' ); ?></span>
			</label>
			<?php foreach ( self::liste() as $slug => $h ) : ?>
				<label class="erinay-ge-arka" title="<?php echo esc_attr( $h['ad'] ); ?>">
					<input type="radio" name="arka" value="hazir:<?php echo esc_attr( $slug ); ?>" <?php checked( $secili, 'hazir:' . $slug ); ?>>
					<img src="<?php echo esc_url( self::url( $slug ) ); ?>" alt="<?php echo esc_attr( $h['ad'] ); ?>" loading="lazy">
				</label>
			<?php endforeach; ?>
			<label class="erinay-ge-arka erinay-ge-arka-ozel" title="<?php esc_attr_e( 'Your own image', 'puku-toolkit' ); ?>">
				<input type="radio" name="arka" value="ozel" <?php checked( $secili, 'ozel' ); ?>>
				<span class="erinay-ge-ozel-onizleme"<?php echo $ozel_url ? ' style="background-image:url(' . esc_url( $ozel_url ) . ')"' : ''; ?>>
					<span class="dashicons dashicons-format-image"></span>
				</span>
			</label>
		</div>
		<input type="hidden" name="arka_id" id="erinay-arka-id" value="<?php echo (int) $arka_id; ?>">
		<p class="description"><?php esc_html_e( 'The last box is for your own photo; clicking it opens the media library. A photo 1920 pixels wide is enough.', 'puku-toolkit' ); ?></p>
		<?php
	}

	/** Rengin üzerinde okunacak yazı rengi (WCAG bağıl parlaklığına göre). */
	public static function yazi_rengi( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '#ffffff';
		}
		$k = array();
		foreach ( array( 0, 2, 4 ) as $i ) {
			$c   = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$k[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		$l = 0.2126 * $k[0] + 0.7152 * $k[1] + 0.0722 * $k[2];
		return $l > 0.4 ? '#111111' : '#ffffff';
	}
}
