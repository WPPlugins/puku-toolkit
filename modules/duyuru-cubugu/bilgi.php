<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Shows a thin strip at the very top or bottom of the site: campaigns, discounts, shipping info, holiday notices. No separate plugin (Hello Bar etc.) needed.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'On the <strong>Puku → Announcement bar</strong> page choose one of three designs: Simple strip, With countdown, Scrolling text. The preview on the right updates right away.', 'puku-toolkit' ),
		__( 'Once the text is ready, tick <strong>Show the bar on the site</strong> at the top and save. While it is unticked, visitors do not see the bar.', 'puku-toolkit' ),
		__( 'In the countdown design, enter the campaign\'s end date. When time is up, the bar removes itself.', 'puku-toolkit' ),
		__( 'With the "Start showing / Stop showing" dates you can prepare the bar for a future date; it appears by itself at that time.', 'puku-toolkit' ),
		__( 'In scrolling text every line is a separate message. To add a link, put <code>| https://address</code> at the end of the line.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'A visitor who closes the bar does not see it for the time you choose. If you change the text, it shows to everyone again.', 'puku-toolkit' ),
		__( 'If "Stay on screen while the page scrolls" is chosen at the top, it may overlap your theme\'s sticky menu; check the preview.', 'puku-toolkit' ),
		__( 'At the bottom and fixed, it may overlap the cookie banner or the WhatsApp button.', 'puku-toolkit' ),
	),
);
