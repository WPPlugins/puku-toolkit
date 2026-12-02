<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Adds Google Analytics, Tag Manager, Meta Pixel, Clarity and Search Console verification to your site without touching the theme: you enter only the ID, Puku writes the code. The codes stay even if you change the theme.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Choose one of the ready boxes at the top (e.g. Google Analytics) and just enter the ID (e.g. G-XXXXXXX).', 'puku-toolkit' ),
		__( 'If needed, make it run only on some pages or only on phones.', 'puku-toolkit' ),
		__( 'If the cookie banner is on, choose the right category for the code (analytics, advertising); the code waits for consent.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'Do not add the same code both to the theme and here; visits would be counted twice.', 'puku-toolkit' ),
		__( 'Adding your own HTML or JavaScript code and importing codes from WPCode are part of Puku Pro.', 'puku-toolkit' ),
	),
);
