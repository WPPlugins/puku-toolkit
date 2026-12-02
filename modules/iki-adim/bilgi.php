<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'At login, after the password, asks for the 6-digit code from an app on your phone. Even if the password is stolen, no one can get into the dashboard without the phone.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Choose <strong>who it is required for</strong> (recommended: Administrator). These people see the setup screen at their next login.', 'puku-toolkit' ),
		__( 'Set up your own account first: press "Set it up now", install <strong>Google Authenticator</strong> or <strong>Microsoft Authenticator</strong> on your phone, scan the QR code and enter the code shown.', 'puku-toolkit' ),
		__( 'Download or print the 10 <strong>backup codes</strong> you are given. If you lose your phone, you log in with them.', 'puku-toolkit' ),
		__( 'If "Remember this device" is ticked on the code screen, no code is asked in that browser for the number of days you set.', 'puku-toolkit' ),
		__( 'When you change phones, scan with the new phone using "Move to a new phone" on your own page.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'If someone loses their phone and backup codes, another administrator presses <strong>Reset</strong> on this page.', 'puku-toolkit' ),
		sprintf(
			/* translators: %s: full path of the emergency reset file in the uploads folder */
			__( 'If no administrator can log in: in the hosting file manager create the file <code>%s</code> and write the username in it; that person logs in with just the password next time and the file deletes itself.', 'puku-toolkit' ),
			esc_html( ( class_exists( 'Erinay_Iki_Adim' ) ? Erinay_Iki_Adim::acil_klasor() : wp_normalize_path( untrailingslashit( wp_upload_dir( null, false )['basedir'] ) ) ) . '/erinay-2fa-sifirla.txt' )
		),
		__( 'If the site has only one administrator, creating a second administrator account is recommended.', 'puku-toolkit' ),
		__( 'If the security keys in <code>wp-config.php</code> are changed, phone codes stop working; log in with a backup code and set it up again with "Move to a new phone".', 'puku-toolkit' ),
		__( 'Codes by email are easy but weaker; turn them on only if email works reliably.', 'puku-toolkit' ),
		__( '"Application passwords" in the profile (for other programs to connect) do not ask for a code; do not create them if you do not use them.', 'puku-toolkit' ),
	),
);
