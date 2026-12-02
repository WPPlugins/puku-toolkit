<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Adds a contact form to your site. Every message goes to your email and is kept in the dashboard. No separate plugin such as WPForms or Contact Form 7 is needed.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'When you turn the module on, a ready contact form is created. Copy the shortcode from the <strong>Puku → Forms → Forms</strong> tab and add it to your page: the "Shortcode" block in the block editor, the "Shortcode" widget in Elementor.', 'puku-toolkit' ),
		__( 'While editing the form you can add and remove fields, change their order and choose one of five designs. The preview on the right updates right away.', 'puku-toolkit' ),
		__( 'In the "Sentence" design each field has a sentence; <code>___</code> is where the box goes: <code>Hi, my name is ___.</code>', 'puku-toolkit' ),
		__( 'Received messages are in the <strong>Inbox</strong> tab. Unread ones show as a red number in the menu. You can download them as CSV for Excel.', 'puku-toolkit' ),
		__( 'If the "When a form is sent" celebration is on in the Effects module, confetti bursts on this form too.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'For message emails to arrive, setting up the Mail (SMTP) module is recommended; otherwise emails may land in spam. Even if the email fails, the message is kept in the dashboard.', 'puku-toolkit' ),
		__( 'By default, messages are deleted automatically after 180 days.', 'puku-toolkit' ),
		__( 'The automatic reply goes to the address the sender typed; it is off by default.', 'puku-toolkit' ),
		__( 'If the Bot Protection module is on, the form also shows a verification box.', 'puku-toolkit' ),
	),
);
