<?php
/**
 * Modül başlıklarındaki ad ve açıklamaların çevrilebilir hâli. bin/modul-metinleri.php üretir; elle değiştirmeyin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array slug => array( ad, açıklama ), sitenin diline çevrilmiş.
 */
function erinay_modul_metinleri() {
	return array(
		'bakim-modu' => array( __( 'Maintenance Mode', 'puku-toolkit' ), __( 'Shows visitors a single "under maintenance" or "coming soon" page. 3 templates, countdown and a secret preview link.', 'puku-toolkit' ) ),
		'bot-korumasi' => array( __( 'Bot Protection', 'puku-toolkit' ), __( 'Adds Cloudflare Turnstile or Google reCAPTCHA to the login, registration, lost password and comment forms. Bots cannot submit forms; people usually pass without doing anything.', 'puku-toolkit' ) ),
		'duyuru-cubugu' => array( __( 'Announcement Bar', 'puku-toolkit' ), __( 'A campaign, discount or announcement strip at the top or bottom of the site. Countdown, scrolling text, date range and a close button.', 'puku-toolkit' ) ),
		'efektler' => array( __( 'Effects', 'puku-toolkit' ), __( 'Content that appears on scroll, counters, parallax, back to top, reading bar, cursor effects, button shine, 3D cards, particles, typewriter text, confetti and fireworks; seasonal decorations that turn on by themselves on their dates (snow, flag strip, holiday decorations...).', 'puku-toolkit' ) ),
		'giris-adresi' => array( __( 'Hide Login URL', 'puku-toolkit' ), __( 'Moves the login page to an address you choose. wp-login.php and wp-admin are closed to visitors who are not logged in.', 'puku-toolkit' ) ),
		'giris-ekrani' => array( __( 'Login Screen', 'puku-toolkit' ), __( '5 ready-made login screen templates with logo, color, 14 backgrounds and a live preview.', 'puku-toolkit' ) ),
		'iki-adim' => array( __( 'Two-Step Verification', 'puku-toolkit' ), __( 'After the password, asks for the 6-digit code from an app on your phone. Even if the password is stolen, no one can get into the dashboard. Includes backup codes and remembering the device.', 'puku-toolkit' ) ),
		'iletisim-butonu' => array( __( 'WhatsApp and Call Button', 'puku-toolkit' ), __( 'Adds a WhatsApp and call button to the corner of your site. 3 designs, a ready message, opening hours, a team list and click counts.', 'puku-toolkit' ) ),
		'iletisim-formu' => array( __( 'Contact Form', 'puku-toolkit' ), __( 'Adds a contact form to your site. Messages arrive by email and are kept in the dashboard; spam and bot protection, privacy consent and five ready-made designs.', 'puku-toolkit' ) ),
		'islem-kaydi' => array( __( 'Activity Log', 'puku-toolkit' ), __( 'Records who changed what and when in the dashboard: content, plugins, themes, users, settings and logins. Claude\'s actions are shown separately; setting changes can be undone.', 'puku-toolkit' ) ),
		'kod-ekleme' => array( __( 'Insert Code', 'puku-toolkit' ), __( 'Adds Google Analytics, Tag Manager, Meta Pixel, Clarity and Search Console verification to your site by entering just the ID. Choose the position, pages and device. Analytics and advertising codes run only after the visitor consents in the cookie banner.', 'puku-toolkit' ) ),
		'kvkk-cerez' => array( __( 'Cookie Consent Banner', 'puku-toolkit' ), __( 'Asks visitors for explicit consent; holds analytics and advertising codes until consent, sends the consent signal to Google and logs consents.', 'puku-toolkit' ) ),
		'mail-smtp' => array( __( 'Mail (SMTP and log)', 'puku-toolkit' ), __( 'Sends your site\'s emails through the SMTP server you choose, logs every outgoing email with its content and alerts you to the ones that could not be sent.', 'puku-toolkit' ) ),
		'sayfa-kopyalama' => array( __( 'Duplicate Page', 'puku-toolkit' ), __( 'Adds a "Duplicate" link to posts, pages and other content. The copy is created as a draft with its content, images, categories, SEO and Elementor settings.', 'puku-toolkit' ) ),
		'temel-guvenlik' => array( __( 'Basic Security', 'puku-toolkit' ), __( 'Locks out password-guessing attacks, turns off XML-RPC, hides usernames, adds security headers and turns off code editing in the dashboard.', 'puku-toolkit' ) ),
		'yerel-isletme' => array( __( 'Local Business Info', 'puku-toolkit' ), __( 'Tells Google your business name, address, phone, location and opening hours as structured data (schema).', 'puku-toolkit' ) ),
		'yonlendirmeler' => array( __( 'Redirects and 404 Log', 'puku-toolkit' ), __( 'Redirects old addresses to new ones, logs pages that were not found and adds a redirect by itself when an address changes. CSV import and export.', 'puku-toolkit' ) ),
		'yorumlari-kapatma' => array( __( 'Disable Comments', 'puku-toolkit' ), __( 'Turns off comments for the content types you choose, hides old comments, removes spam comment routes and unneeded admin menus. No comment is deleted.', 'puku-toolkit' ) ),
	);
}
