<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Adds a WhatsApp and call button to the corner of your site. Visitors message you with a ready text or call you with a single tap. You see how many people clicked on the dashboard.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Choose the design: <strong>card</strong> (with a welcome message), <strong>pill</strong> (a Call / WhatsApp bar at the bottom on phones) or <strong>team</strong> (several people or departments).', 'puku-toolkit' ),
		__( 'Enter the WhatsApp and phone numbers; formats such as 0555... or +90... are all accepted.', 'puku-toolkit' ),
		__( 'Write the ready message. If you type <code>{sayfa}</code>, the name of the page the visitor is viewing is added to the message.', 'puku-toolkit' ),
		__( 'Optionally enter opening hours; outside them the button fades or hides.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'After saving the number, tap the button on the site from your own phone and check that WhatsApp opens with the right number.', 'puku-toolkit' ),
		__( 'By default the button is hidden on the cart and checkout pages so that visitors do not abandon the payment.', 'puku-toolkit' ),
		__( 'If your theme has its own WhatsApp button, turn it off so the two buttons do not overlap.', 'puku-toolkit' ),
	),
);
