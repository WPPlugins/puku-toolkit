<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Turns off the comment feature you are not using: no more spam comments, and unneeded menus go away. Comments are not deleted, only hidden; turn them back on and they return.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Tick the content types where comments should be turned off. Unticked types keep their comments.', 'puku-toolkit' ),
		__( 'WooCommerce product reviews stay on by default.', 'puku-toolkit' ),
		__( 'Click <strong>Save</strong>.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'If you turn off all types, the Comments menu and the Discussion settings are removed from the dashboard; come back to this page to turn comments on again.', 'puku-toolkit' ),
		__( 'If your theme or Elementor shows the comment area with its own code, an empty area may remain on the site; take a look at the page.', 'puku-toolkit' ),
	),
);
