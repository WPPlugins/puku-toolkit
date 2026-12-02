<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Asks visitors for explicit consent to cookies (GDPR, KVKK). Analytics and advertising codes such as Google Analytics and Meta Pixel do not run until the visitor consents. Consents are logged.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Choose the banner design (bottom strip, corner card, center window) and review the texts.', 'puku-toolkit' ),
		__( 'Press <strong>Scan the site</strong>: the analytics and advertising codes found on the site are listed.', 'puku-toolkit' ),
		__( 'When the module is turned on, a draft "Cookie Policy" page is created. Add your company details and <strong>publish</strong> it.', 'puku-toolkit' ),
		__( 'Open the site in a private window and try the banner: after "Reject", analytics codes must not run.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'Until the cookie policy page is published, the banner is incomplete and a warning shows on the dashboard.', 'puku-toolkit' ),
		__( 'When you change the cookie text, use "Ask everyone for consent again" to get new consent from everyone.', 'puku-toolkit' ),
		__( 'The ready text is a general draft and is not a substitute for legal advice.', 'puku-toolkit' ),
		__( 'If an unrecognized custom code does not wait for consent, add it with the "Insert Code" module and choose its category.', 'puku-toolkit' ),
	),
);
