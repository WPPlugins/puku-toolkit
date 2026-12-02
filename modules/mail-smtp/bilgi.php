<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Sends all emails your site sends (contact form, orders, password reset) through a real mail server so they do not land in spam. Logs every outgoing email and tells you about the ones that failed.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'In the <strong>Settings</strong> tab, set the sending method to "SMTP" and choose your mail provider from the list; the server and port are filled in automatically.', 'puku-toolkit' ),
		__( 'Enter your email address and password. Gmail needs an <strong>app password</strong> from your Google account, not your normal password.', 'puku-toolkit' ),
		__( 'Use a from address on your site\'s own domain (e.g. info@yoursite.com).', 'puku-toolkit' ),
		__( 'Send a <strong>test email</strong> to your own address. If there is an error, the reason is explained in plain words.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'Send the test email only to your own address; do not send test emails to customer addresses.', 'puku-toolkit' ),
		__( 'The "Log" also stores the content of emails (personal data). If you do not need it, turn off content logging or shorten the retention period.', 'puku-toolkit' ),
		__( '"Sent" means the mail server accepted the email; it does not prove that it reached the recipient\'s inbox.', 'puku-toolkit' ),
		__( 'If PHP mail() is disabled on the server, no email is sent from the site until SMTP is set up, and a red warning appears on the dashboard.', 'puku-toolkit' ),
	),
);
