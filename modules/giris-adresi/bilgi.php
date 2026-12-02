<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Moves the login page to a hidden address you choose. <code>wp-login.php</code> and <code>wp-admin</code> are closed to visitors who are not logged in; bots trying passwords cannot find the login page.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Type the new login address (lowercase letters, numbers and hyphens). It cannot be the name of an existing page.', 'puku-toolkit' ),
		__( 'Choose where visitors to the old address go: the 404 page or the home page.', 'puku-toolkit' ),
		__( 'Click <strong>Save</strong> and bookmark the new address in your browser right away.', 'puku-toolkit' ),
		__( 'If you like, send the new address to your own email.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( '<strong>If you forget the new address you cannot get into the dashboard.</strong> Note the address somewhere safe and keep the recovery information on this page too.', 'puku-toolkit' ),
		__( 'Once you change the address, the old one stops working immediately; tell the other people who manage the site the new address yourself.', 'puku-toolkit' ),
		__( 'If the site has a caching plugin, clear the cache after changing the address.', 'puku-toolkit' ),
		__( 'If you get locked out, add the line <code>define( \'ERINAY_GUVENLI_MOD\', true );</code> to <code>wp-config.php</code> through your hosting; all Puku modules stop and the old login address opens.', 'puku-toolkit' ),
	),
);
