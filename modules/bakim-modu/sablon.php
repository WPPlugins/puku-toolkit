<?php
/**
 * Bakım / çok yakında sayfası. Temadan bağımsız, tek başına bir HTML belgesi.
 *
 * @var array $v Erinay_Bakim_Modu::goster() tarafından hazırlanır.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sayfayı çizer. Değişkenler bu işlevin yereldir (global değil).
 *
 * @param array $v Erinay_Bakim_Modu::goster() tarafından hazırlanır.
 */
function erinay_bakim_sablonu( $v ) {

$a      = $v['a'];
$arka   = $v['arka'];
$sablon = $a['sablon'];
$ton    = ( $arka && 'acik' === $arka['ton'] ) ? 'acik' : 'koyu';
$site   = get_bloginfo( 'name' );

$ikon = static function ( $ad ) {
	$yollar = array(
		'telefon'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'whatsapp'  => '<path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21"/><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"/>',
		'eposta'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4"/><circle cx="12" cy="12" r="3"/><path d="M16.5 7.5v.01"/>',
		'facebook'  => '<path d="M7 10v4h3v7h4v-7h3l1-4h-4V8a1 1 0 0 1 1-1h3V3h-3a5 5 0 0 0-5 5v2H7"/>',
		'linkedin'  => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 11v5M8 8v.01M12 16v-5M16 16v-3a2 2 0 0 0-4 0"/>',
		'youtube'   => '<rect x="3" y="5" width="18" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
		'bakim'     => '<path d="M7 10h3V7L6.5 3.5a6 6 0 0 1 8 8l6 6a2 2 0 0 1-3 3l-6-6a6 6 0 0 1-8-8L7 10"/>',
		'yakinda'   => '<path d="M4 13a8 8 0 0 1 7 7a6 6 0 0 0 3-5a9 9 0 0 0 6-8a3 3 0 0 0-3-3a9 9 0 0 0-8 6a6 6 0 0 0-5 3"/><path d="M7 14a6 6 0 0 0-3 6a6 6 0 0 0 6-3"/><circle cx="15" cy="9" r="1"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $yollar[ $ad ] . '</svg>';
};

$iletisim = array();
if ( $a['telefon'] ) {
	$iletisim[] = array( 'telefon', 'tel:' . preg_replace( '/[^\d+]/', '', $a['telefon'] ), $a['telefon'] );
}
if ( $a['whatsapp'] ) {
	$iletisim[] = array( 'whatsapp', 'https://wa.me/' . $a['whatsapp'], 'WhatsApp' );
}
if ( $a['eposta'] ) {
	$iletisim[] = array( 'eposta', 'mailto:' . $a['eposta'], $a['eposta'] );
}
$sosyal = array();
foreach ( array( 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube' ) as $ag => $ad ) {
	if ( $a[ $ag ] ) {
		$sosyal[] = array( $ag, $a[ $ag ], $ad );
	}
}
$geri_sayim = $a['geri_sayim'] && $v['bitis'] > time();

$govde = array( 'erinay-bk', 'bk-' . $sablon, 'bk-ton-' . $ton, $arka ? 'bk-arka-var' : 'bk-arka-yok' );
$stil  = '--bk-renk:' . $a['renk'] . ';--bk-renk-yazi:' . $v['renk_yazi'] . ';--bk-arka:' . ( $arka ? 'url("' . esc_url( $arka['url'] ) . '")' : 'none' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $v['baslik'] . ' | ' . $site ); ?></title>
<?php if ( has_site_icon() ) : ?>
<link rel="icon" href="<?php echo esc_url( get_site_icon_url( 64 ) ); ?>">
<?php endif; ?>
<?php
// Tema yüklenmeden çizilen tek başına sayfa: yalnızca kendi stil dosyası basılır.
wp_register_style( 'erinay-bakim', $v['css'], array(), '0.1.0' );
wp_print_styles( 'erinay-bakim' );
?>
</head>
<body class="<?php echo esc_attr( implode( ' ', $govde ) ); ?>" style="<?php echo esc_attr( $stil ); ?>">

<?php if ( 'bolunmus' === $sablon ) : ?>
	<aside class="bk-yan" aria-hidden="true">
		<span class="bk-yan-ikon"><?php echo wp_kses( $ikon( $a['tur'] ), Erinay_Yardim::svg_izinli() ); ?></span>
		<span class="bk-yan-yazi"><?php echo esc_html( 'yakinda' === $a['tur'] ? __( 'Getting ready to launch', 'puku-toolkit' ) : __( 'Maintenance in progress', 'puku-toolkit' ) ); ?></span>
	</aside>
<?php endif; ?>

<main class="bk-ana">
	<div class="bk-ic">
		<?php if ( $v['logo'] ) : ?>
			<img class="bk-logo" src="<?php echo esc_url( $v['logo'] ); ?>" alt="<?php echo esc_attr( $site ); ?>" style="max-height:<?php echo (int) $a['logo_boyut']; ?>px;max-width:min(100%,<?php echo (int) round( $a['logo_boyut'] * 3.5 ); ?>px)">
		<?php else : ?>
			<div class="bk-site"><?php echo esc_html( $site ); ?></div>
		<?php endif; ?>

		<h1 class="bk-baslik"><?php echo esc_html( $v['baslik'] ); ?></h1>
		<p class="bk-mesaj"><?php echo nl2br( esc_html( $v['mesaj'] ) ); ?></p>

		<?php if ( $v['bitis'] && 'bolunmus' === $sablon ) : ?>
			<p class="bk-tarih"><?php /* translators: %s: date and time */ echo esc_html( sprintf( __( 'Expected opening: %s', 'puku-toolkit' ), wp_date( 'j F, H:i', $v['bitis'] ) ) ); ?></p>
		<?php endif; ?>

		<?php if ( $geri_sayim ) : ?>
			<div class="bk-sayac" data-bitis="<?php echo (int) $v['bitis'] * 1000; ?>" data-yenile="<?php echo $a['oto_kapat'] ? '1' : '0'; ?>">
				<div><b data-k="g">00</b><span><?php esc_html_e( 'days', 'puku-toolkit' ); ?></span></div>
				<div><b data-k="s">00</b><span><?php esc_html_e( 'hours', 'puku-toolkit' ); ?></span></div>
				<div><b data-k="d">00</b><span><?php esc_html_e( 'minutes', 'puku-toolkit' ); ?></span></div>
				<div><b data-k="sn">00</b><span><?php esc_html_e( 'seconds', 'puku-toolkit' ); ?></span></div>
			</div>
		<?php endif; ?>

		<?php if ( $iletisim ) : ?>
			<ul class="bk-iletisim">
				<?php foreach ( $iletisim as $i ) : ?>
					<li><a href="<?php echo esc_url( $i[1] ); ?>"<?php echo 'whatsapp' === $i[0] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo wp_kses( $ikon( $i[0] ), Erinay_Yardim::svg_izinli() ); ?><span><?php echo esc_html( $i[2] ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $sosyal ) : ?>
			<ul class="bk-sosyal">
				<?php foreach ( $sosyal as $s ) : ?>
					<li><a href="<?php echo esc_url( $s[1] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $s[2] ); ?>"><?php echo wp_kses( $ikon( $s[0] ), Erinay_Yardim::svg_izinli() ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<footer class="bk-alt">
		© <?php echo esc_html( wp_date( 'Y' ) . ' ' . $site ); ?>. <?php esc_html_e( 'All rights reserved.', 'puku-toolkit' ); ?>
		<?php if ( $a['imza'] ) : ?>
			<span class="bk-imza"><?php /* translators: %s: link to puku.tr */ printf( esc_html__( 'Made with %s', 'puku-toolkit' ), '<a href="https://www.puku.tr/" target="_blank" rel="noopener">Puku</a>' ); ?></span>
		<?php endif; ?>
	</footer>
</main>

<?php
if ( $geri_sayim ) :
	// Tema yüklenmeden çizilen tek başına sayfa: sayaç betiği kayıtlı satır içi betik olarak basılır.
	wp_register_script( 'erinay-bakim-sayac', false, array(), ERINAY_SURUM, true );
	wp_enqueue_script( 'erinay-bakim-sayac' );
	wp_add_inline_script(
		'erinay-bakim-sayac',
		<<<'JS'
(function () {
	var k = document.querySelector('.bk-sayac');
	if (!k) { return; }
	var bitis = parseInt(k.getAttribute('data-bitis'), 10);
	function iki(n) { return (n < 10 ? '0' : '') + n; }
	function yaz() {
		var f = Math.max(0, Math.floor((bitis - Date.now()) / 1000));
		k.querySelector('[data-k="g"]').textContent = iki(Math.floor(f / 86400));
		k.querySelector('[data-k="s"]').textContent = iki(Math.floor(f % 86400 / 3600));
		k.querySelector('[data-k="d"]').textContent = iki(Math.floor(f % 3600 / 60));
		k.querySelector('[data-k="sn"]').textContent = iki(f % 60);
		if (f === 0) {
			clearInterval(z);
			if (k.getAttribute('data-yenile') === '1') { setTimeout(function () { location.reload(); }, 4000); }
		}
	}
	var z = setInterval(yaz, 1000);
	yaz();
})();
JS
	);
	wp_print_scripts( 'erinay-bakim-sayac' );
endif;
?>
</body>
</html>
<?php
}
