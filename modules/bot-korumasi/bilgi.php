<?php
/** Bilgi çekmecesi metni (Erinay_Bilgi). */
defined( 'ABSPATH' ) || exit;

return array(
	'amac'     => __( 'Adds a "not a robot" check to the login, registration, lost password and comment forms. Bot attacks and spam sign-ups cannot submit the form; real visitors usually pass without doing anything.', 'puku-toolkit' ),
	'kullanim' => array(
		__( 'Choose a provider: the recommended <strong>Cloudflare Turnstile</strong> (free, cookie-free), or Google reCAPTCHA if you prefer.', 'puku-toolkit' ),
		__( 'Open a free account from the link on the page and get two keys for your domain: the <strong>site key</strong> and the <strong>secret key</strong>.', 'puku-toolkit' ),
		__( 'Paste both and save.', 'puku-toolkit' ),
		__( 'In the "Test the keys" section, pass the box and click <strong>Test keys</strong>. Protection turns on only after this test succeeds.', 'puku-toolkit' ),
		__( 'Choose which forms to protect with the checkboxes.', 'puku-toolkit' ),
	),
	'dikkat'   => array(
		__( 'If the keys or provider change, protection turns off and you need to test again; this way nobody gets locked out of login by a wrong key.', 'puku-toolkit' ),
		__( 'If Cloudflare or Google cannot be reached, the form is not blocked.', 'puku-toolkit' ),
		__( 'The box does not appear in custom login forms built with page builders such as Elementor; if logging in from such a form causes trouble, turn off "Login form" protection.', 'puku-toolkit' ),
		__( 'Google reCAPTCHA uses cookies; mention it in your privacy / cookie policy.', 'puku-toolkit' ),
	),
);
