<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Closes the site\'s basic security gaps: locks out IPs that try many wrong passwords, turns off XML-RPC, hides usernames, adds security headers and blocks code editing in the dashboard.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Each protection has its own checkbox; the default settings suit most sites.', 'puku-toolkit' ),
		__( 'Set the login limit: after how many wrong attempts, and for how many minutes, to lock out.', 'puku-toolkit' ),
		__( 'Add your own office IP to the <strong>trusted IP</strong> list and you will never be locked out.', 'puku-toolkit' ),
		__( 'See locked IPs and recent events in the list below; unlock someone locked by mistake with one click.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'If you get locked out, wait a little or log in from another connection (e.g. your phone\'s mobile data) and remove the lockout.', 'puku-toolkit' ),
		__( 'If "Your IP address" on the page looks the same for every visitor, the server is not passing the IP correctly; then an attacker could lock everyone out, so let us know.', 'puku-toolkit' ),
		__( 'If you use Jetpack or the mobile app, do not turn off XML-RPC.', 'puku-toolkit' ),
		__( 'This module is not a virus scanner or a firewall. If a security plugin such as Wordfence is active, this module does not turn on.', 'puku-toolkit' ),
	),
);
