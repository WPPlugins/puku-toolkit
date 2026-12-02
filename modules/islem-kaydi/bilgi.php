<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Records who changed what and when in the dashboard: pages, plugins, users, settings and logins. Actions by AI are shown with a separate badge. Settings changed by mistake can be undone with a single click.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Records are grouped by day; filter by type or person with the chips at the top.', 'puku-toolkit' ),
		__( 'Click a row to see the old and new values side by side.', 'puku-toolkit' ),
		__( 'For setting changes, the <strong>Undo</strong> button writes back the old value; the undo is logged too.', 'puku-toolkit' ),
		__( 'In Settings, choose how long records are kept and whether to get an alert email on important events (new administrator, plugin installed).', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'Only dashboard users\' actions are recorded; customers and subscribers are not.', 'puku-toolkit' ),
		__( 'There is no "Undo" for page content changes; use the revision link on the row for those.', 'puku-toolkit' ),
		__( 'Records include IP addresses (personal data). If you do not need them, shorten or turn off IP saving in Settings.', 'puku-toolkit' ),
	),
);
