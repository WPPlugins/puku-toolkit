<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Redirects old or changed page addresses to the new ones, so visitors and Google do not land on broken pages. Logs addresses that were not found (404) so you can see what needs fixing.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Look at the <strong>Needs fixing</strong> list: the broken addresses people try to open most are at the top.', 'puku-toolkit' ),
		__( 'Press "Redirect" on a row, choose the target page from the list and save.', 'puku-toolkit' ),
		__( 'To add a redirect by hand, enter the old and new addresses. Choose 301 for pages that moved permanently.', 'puku-toolkit' ),
		__( 'You can add many redirects at once with a CSV file (a file from the Redirection plugin works too).', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'When you change a page\'s address, the redirect is added automatically; you do not need to add it yourself.', 'puku-toolkit' ),
		__( 'Addresses in the "Suspicious" tab are usually bots looking for weaknesses; do not redirect them.', 'puku-toolkit' ),
		__( 'If you use a cache plugin, clear the cache after adding a new redirect.', 'puku-toolkit' ),
		__( 'Do not redirect an address to itself; this traps visitors in a loop (the system tries to prevent this).', 'puku-toolkit' ),
	),
);
