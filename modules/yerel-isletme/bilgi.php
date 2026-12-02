<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Adds your business name, type, address, phone, map location and opening hours to your site in a format Google understands (structured data). Helps you appear correctly in local searches and map results.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'When you turn the module on, the site name, the phone from the contact button and the theme logo are filled in automatically.', 'puku-toolkit' ),
		__( 'On the <strong>Puku → Local business</strong> page complete the address, type and, if you have them, opening hours. The list on the right shows what is missing.', 'puku-toolkit' ),
		__( 'For the location, just paste your business link from Google Maps; latitude and longitude are read when you save.', 'puku-toolkit' ),
		__( 'After saving, use the <strong>Test on Google</strong> button to see that Google reads the info correctly.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'The details must match your Google Business Profile exactly (name, address, phone). Different spellings reduce trust.', 'puku-toolkit' ),
		__( 'This info does not show on Google right away; Google takes it into account when it crawls your page again.', 'puku-toolkit' ),
		__( 'If you also filled in local business info in Yoast Local SEO or another plugin, empty one of them so that two different sets of info are not sent.', 'puku-toolkit' ),
	),
);
