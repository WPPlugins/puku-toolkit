<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Duplicates pages and posts with one click. The copy is created as a draft together with its content, images, categories, SEO and Elementor design. No need to build a similar page from scratch.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Hover over a row in the Pages or Posts list and click <strong>Duplicate</strong>.', 'puku-toolkit' ),
		__( 'The edit screen of the copy opens; its title ends with "(copy)".', 'puku-toolkit' ),
		__( 'To duplicate several items, tick them in the list and choose "Duplicate" from the bulk actions.', 'puku-toolkit' ),
		__( 'There is also a "Duplicate" button in the top bar of the edit screen.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'The copy is always a draft; edit it and publish it yourself.', 'puku-toolkit' ),
		__( 'Remember to change the copy\'s address (permalink) and SEO title, or the two pages will compete with the same title.', 'puku-toolkit' ),
		__( 'Child pages and WooCommerce products are not duplicated by this module; for products use WooCommerce\'s own "Duplicate" link.', 'puku-toolkit' ),
	),
);
