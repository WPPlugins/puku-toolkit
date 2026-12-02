<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'While you work on the site, visitors see a single "under maintenance" or "coming soon" page. You and your team who are logged in keep seeing the site normally.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Choose the type: <strong>Maintenance</strong> (short work) or <strong>Coming soon</strong> (a site that has not launched yet).', 'puku-toolkit' ),
		__( 'Set the template, logo, color, title and message; check them in the preview.', 'puku-toolkit' ),
		__( 'Optionally enter an end date: a countdown appears on the page, and if "turn off automatically" is ticked, maintenance turns itself off when the time is up.', 'puku-toolkit' ),
		__( 'Turn maintenance on with the switch at the top. To show the site to your client, copy and send the <strong>secret link</strong>.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'While maintenance is on, the top bar shows a red "Maintenance mode is on". Remember to turn it off when you are done.', 'puku-toolkit' ),
		__( 'The "Maintenance" type tells search engines "temporarily unavailable" and keeps your rankings. Do not leave it on for long (days).', 'puku-toolkit' ),
		__( 'You see the site as a logged-in user; open a private window to check what visitors see.', 'puku-toolkit' ),
		__( 'Anyone who has the secret link can see the site. If you renew the key, the old link stops working.', 'puku-toolkit' ),
	),
);
