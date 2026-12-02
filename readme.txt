=== Puku Toolkit ===
Contributors: pukuu
Tags: security, maintenance mode, contact form, smtp, redirects
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.7.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Puku: security, login, mail, forms, redirects, cookie consent and effects in one light plugin. Turn each module on or off.

== Description ==

Puku replaces a stack of small plugins with one dashboard. Every feature is a separate module: turn on only what you need. Modules that are off are not loaded at all, so they add nothing to your site.

Puku makes no requests to outside servers on its own. A few modules connect to a service only when you turn them on and set them up yourself; they are listed under "External services" below.

= Security =

* **Basic Security** – Locks out password-guessing attacks, turns off XML-RPC, hides usernames, adds security headers and turns off code editing in the dashboard.
* **Hide Login URL** – Moves the login page to an address you choose. wp-login.php and wp-admin are closed to visitors who are not logged in.
* **Two-Step Verification** – After the password, asks for the 6-digit code from an authenticator app on your phone. Includes backup codes and "remember this device".
* **Bot Protection** – Adds Cloudflare Turnstile or Google reCAPTCHA to the login, registration, lost password and comment forms.
* **Activity Log** – Records who changed what and when: content, plugins, themes, users, settings and logins. Setting changes can be undone.
* **Cookie Consent Banner** – Asks visitors for explicit consent, holds analytics and advertising codes until consent, sends the consent signal to Google (Consent Mode v2) and logs consents.

= Appearance =

* **Login Screen** – 5 ready-made login screen templates with your logo, colors, 14 backgrounds and a live preview.
* **Maintenance Mode** – A single "under maintenance" or "coming soon" page for visitors, with 3 templates, a countdown and a secret preview link.
* **Announcement Bar** – A campaign or announcement strip at the top or bottom of the site, with countdown, scrolling text and a date range.
* **WhatsApp and Call Button** – A WhatsApp and call button in the corner of your site, with 3 designs, a ready message, opening hours and click counts.

= Tools =

* **Contact Form** – A contact form whose messages arrive by email and are also kept in the dashboard. Spam protection, privacy consent and five designs.
* **Mail (SMTP and log)** – Sends your site's emails through the SMTP server you choose, logs every outgoing email and alerts you to failed ones.
* **Redirects and 404 Log** – Redirects old addresses to new ones, logs pages that were not found and adds a redirect by itself when a post's address changes. CSV import and export.
* **Insert Code** – Adds Google Analytics, Tag Manager, Meta Pixel, Clarity or Search Console verification to chosen pages and devices: you enter only the ID and Puku writes the code. With the cookie banner on, codes wait for consent. Puku does not accept free-form code.
* **Local Business Info** – Tells search engines your business name, address, phone, location and opening hours as structured data (schema.org).
* **Duplicate Page** – Adds a "Duplicate" link to posts, pages and other content.
* **Disable Comments** – Turns off comments for the content types you choose. No comment is deleted.

= Effects =

* **Effects** – Content that appears on scroll, counters, parallax, back to top, reading progress bar, cursor effects, particles, typewriter text, confetti and seasonal decorations that turn on by themselves on their dates.

= Built-in help =

Every settings screen has a "How to use" drawer that explains what the module does, how to set it up and what to keep in mind.

= Languages =

Puku is written in English and is ready for translation. Translations are delivered through translate.wordpress.org.

= Puku Pro =

Puku works fully on its own and no module in this plugin is locked. Puku Pro is a separate plugin, sold at [puku.tr](https://www.puku.tr/), that adds more modules (QR codes, backups to Google Drive, image optimization and speed settings) and custom HTML/JavaScript code for the Insert Code module. None of that code is included in this plugin. The Puku dashboard only shows a short note about it.

== External services ==

Puku does not contact any outside service unless you turn on and set up one of the features below. Each one sends only the data described, only at the moment described.

= Cloudflare Turnstile (Bot Protection module) =

Used only when Bot Protection is on and you choose Turnstile and enter your own keys. The Turnstile script is loaded from challenges.cloudflare.com on the protected forms (login, registration, lost password, comments, contact form), and when a form is sent the answer token and the visitor's IP address are sent to Cloudflare to check that the visitor is not a bot.
Terms of service: https://www.cloudflare.com/website-terms/ – Privacy policy: https://www.cloudflare.com/privacypolicy/

= Google reCAPTCHA (Bot Protection module) =

Used only when Bot Protection is on and you choose reCAPTCHA (v2 or v3) and enter your own keys. The reCAPTCHA script is loaded from www.google.com on the protected forms, and when a form is sent the answer token and the visitor's IP address are sent to Google to check that the visitor is not a bot.
Terms of service: https://policies.google.com/terms – Privacy policy: https://policies.google.com/privacy

= Google Maps short links (Local Business Info module) =

If you paste a short Google Maps link (maps.app.goo.gl or goo.gl) into the location field, your site opens that link once, at the moment you save, to read the coordinates from the address it redirects to. Only the link you pasted is requested; no visitor data is sent.
Terms of service: https://policies.google.com/terms – Privacy policy: https://policies.google.com/privacy

= Codes you add (Insert Code module) =

The Insert Code module adds to your pages only the codes you choose. If you add Google Analytics or Google Tag Manager, Meta Pixel or Microsoft Clarity, visitors' browsers load those services' scripts, which then collect data under those services' own terms. These analytics and advertising codes run only when the Cookie Consent Banner module is on and only after the visitor consents to that category; with the banner off they are not added to the page at all. The cookie category of these ready-made templates is fixed (Analytics or Advertising) and cannot be changed to "Necessary". Only "Necessary" codes, such as the Search Console verification meta tag (which sends no data), are added without consent.
Google: https://policies.google.com/terms and https://policies.google.com/privacy – Meta: https://www.facebook.com/legal/terms and https://www.facebook.com/privacy/policy – Microsoft Clarity: https://clarity.microsoft.com/terms and https://privacy.microsoft.com/privacystatement

= Your SMTP server (Mail module) =

When the Mail module is on and you save SMTP settings, every email your site sends (for example order, contact form and password emails) is delivered through the SMTP server you enter. For each email, the sender, recipients, subject, content, attachments and your SMTP username and password are sent to that server at the moment the email is sent. Puku has no SMTP server of its own and sends nothing while the module is off. "Test email" sends one email to the address you type, through the same server.

The setup screen offers ready-made settings for the providers below. Choosing one only fills in the server name and port; nothing is sent until you save and an email goes out. The provider you choose processes your emails under its own terms:

* Your hosting company's mail server (Hosting mail): the terms and privacy policy of your hosting company.
* Gmail / Google Workspace (smtp.gmail.com): https://policies.google.com/terms – https://policies.google.com/privacy
* Microsoft 365 and Outlook.com (smtp.office365.com, smtp-mail.outlook.com): https://www.microsoft.com/servicesagreement – https://privacy.microsoft.com/privacystatement
* Yandex 360 (smtp.yandex.com): https://yandex.com/legal/rules/ – https://yandex.com/legal/confidential/
* Zoho Mail (smtp.zoho.eu, smtp.zoho.com, smtp.zoho.in): https://www.zoho.com/terms.html – https://www.zoho.com/privacy.html
* Yahoo Mail (smtp.mail.yahoo.com): https://legal.yahoo.com/us/en/yahoo/terms/otos/index.html – https://legal.yahoo.com/us/en/yahoo/privacy/index.html
* iCloud Mail (smtp.mail.me.com): https://www.apple.com/legal/internet-services/icloud/ – https://www.apple.com/legal/privacy/
* Amazon SES (email-smtp.<region>.amazonaws.com): https://aws.amazon.com/service-terms/ – https://aws.amazon.com/privacy/
* Brevo (smtp-relay.brevo.com): https://www.brevo.com/legal/termsofuse/ – https://www.brevo.com/legal/privacypolicy/
* SendGrid by Twilio (smtp.sendgrid.net): https://www.twilio.com/en-us/legal/tos – https://www.twilio.com/en-us/legal/privacy
* Mailgun (smtp.mailgun.org, smtp.eu.mailgun.org): https://www.mailgun.com/legal/terms/ – https://www.mailgun.com/legal/privacy-policy/
* Postmark (smtp.postmarkapp.com): https://postmarkapp.com/terms-of-service – https://postmarkapp.com/privacy-policy
* Mailjet (in-v3.mailjet.com): https://www.mailjet.com/legal/terms/ – https://www.mailjet.com/legal/privacy-policy/
* SMTP2GO (mail.smtp2go.com): https://www.smtp2go.com/terms/ – https://www.smtp2go.com/privacy/
* SparkPost by Bird (smtp.sparkpostmail.com, smtp.eu.sparkpostmail.com): https://bird.com/legal/terms – https://bird.com/legal/privacy
* Resend (smtp.resend.com): https://resend.com/legal/terms-of-service – https://resend.com/legal/privacy-policy
* Elastic Email (smtp.elasticemail.com): https://elasticemail.com/resources/usage-policies/terms-of-use – https://elasticemail.com/resources/usage-policies/privacy-policy

= Puku support (support form in the dashboard) =

The "Ask the Puku support team for help" form in the dashboard sends an email to info@puku.tr only when an administrator fills it in and presses Send after confirming the consent checkbox. It sends the message, the reply email address, the site address and optional screenshots. Only if the administrator ticks the matching boxes, it also sends technical site information (WordPress, PHP, database and server versions, memory limit, language and time zone, active theme, active plugins and Puku modules, the page and browser the form was opened in) and the recent PHP error log. The administrator sees what will be sent before sending. Screenshots and the error log are written for a moment to a protected folder in the uploads directory (uploads/puku-toolkit/destek, closed to direct access) and deleted right after the email is sent.
Terms of service: https://www.puku.tr/satis-ve-lisans-sozlesmesi/ – Privacy policy: https://www.puku.tr/kvkk-aydinlatma-metni/

== Installation ==

1. Install Puku Toolkit from Plugins > Add New, or upload the plugin folder to /wp-content/plugins/.
2. Activate it on the Plugins screen.
3. Open **Puku** in the admin menu and turn on the modules you need. Each module's settings screen has a "How to use" button.

== Frequently Asked Questions ==

= Will turning on many modules slow down my site? =

Modules that are off are not loaded at all, so they add nothing to your site. Turn on only the modules you use.

= What happens if another plugin does the same job? =

Puku detects common plugins with the same job (for example another SMTP or cookie banner plugin). That module then does not turn on, so the two do not conflict.

= Does Puku delete my data if I turn a module off? =

No. Turning a module off keeps its settings and records; turn it back on and it continues where it left off.

= I locked myself out with Two-Step Verification. What can I do? =

Log in with a backup code. If you have none and no other administrator can log in, create the file erinay-2fa-sifirla.txt in your uploads folder (usually wp-content/uploads; the Two-Step Verification settings screen shows the exact path) with your file manager and write your username in it; at your next login only the password is asked and the file is deleted. Write one username per use; if another account needs a reset, create the file again.

= Is there a safe mode? =

Yes. Add `define( 'ERINAY_GUVENLI_MOD', true );` to wp-config.php and no module is loaded until you remove it.

== Screenshots ==

1. The Puku dashboard: all modules with an on/off switch.
2. The "How to use" drawer on a settings screen.

== Third-party code ==

The QR code drawing in Two-Step Verification uses qr-code-styling 1.5.0 by Denys Kozak (MIT license), included in assets/vendor. Source code: https://github.com/kozakdenys/qr-code-styling

== Changelog ==

= 0.7.6 =
* Database: every query is prepared with $wpdb->prepare(); table names use the %i placeholder, lists of IDs get one placeholder each. Requires WordPress 6.2 or later.
* Insert Code: Puku no longer reads or passes on form fields that are not its own (such as a code box added by another plugin); only fields it has sanitized one by one are passed to other plugins.
* Output escaping: icons, the cookie banner, the announcement bar, the WhatsApp button, the activity log and the dashboard print every value through esc_html / esc_attr / esc_url or wp_kses with a short list of allowed tags.
* Form handlers check the security code (nonce) and the user's permission in the same function before reading any field; the two-step login screen reads its fields only after the nonce check.
* Redirect addresses after login and lost password are sanitized with esc_url_raw and limited to this site with wp_validate_redirect.
* Redirects: rules that point to another domain now go through wp_safe_redirect, with only that rule's domain allowed.
* Local files are read and written with the WordPress filesystem class; errors are no longer silenced with @ (except one documented check of a user-written regular expression).
* The cookie scan opens the site's own pages with SSL verification on.
* Module names and descriptions are translated with plain __() calls.

= 0.7.5 =
* Insert Code: the cookie category of the Google Analytics, Tag Manager, Meta Pixel and Clarity templates is fixed and can no longer be set to "Necessary", so they never run without consent.
* Support form: screenshots and the error log are kept for a moment in a protected uploads folder (uploads/puku-toolkit/destek) instead of the system temp folder, and deleted right after sending.
* Nonce checks for links that change something: opening a contact form message, seeing failed emails, starting two-step setup and showing new backup codes.
* Stricter sanitizing of login redirect addresses and Insert Code form fields.
* All settings forms and previews now sanitize every field the moment it is read (one shared helper), before the module's own checks.
* Installed plugins are looked up with get_plugins() instead of building plugin folder paths.

= 0.7.4 =
* Insert Code: analytics, advertising and functional codes are added only when the Cookie Consent Banner is on and only after the visitor consents. With the banner off, only "Necessary" codes run.
* Scripts and styles are now added through the WordPress script and style functions.
* Stricter input sanitizing and output escaping in Redirects, Contact Form and Announcement Bar.
* Two-step login: the emergency reset file now goes in the uploads folder (wp-content/uploads/erinay-2fa-sifirla.txt).
* The Puku menu item sits in the default position.
* Removed the one-time folder move and Puku Pro activation code used by old puku.tr copies.
* Translation files are no longer bundled; they come from translate.wordpress.org.

= 0.7.3 =
* Copies installed from puku.tr move themselves from the old "erinay" folder to "puku-toolkit" (the WordPress.org folder) the first time an administrator opens the dashboard. Settings are not touched.
* Updates keep the installed folder name, so the plugin stays active whichever package it is updated from.

= 0.7.2 =
* The plugin is now called Puku Toolkit; its text domain is puku-toolkit.
* Insert Code now works only with the ready templates (Google Analytics, Tag Manager, Meta Pixel, Clarity, Search Console verification). Custom HTML/JavaScript code and importing from WPCode moved to Puku Pro; existing custom codes keep running on sites with Puku Pro.

= 0.7.1 =
* The plugin is now written in English with a full Turkish translation included (text domain: puku). Sites in Turkish see no change.
* Effects: Turkey-specific seasonal decorations (national holidays, religious holidays, the November 10 memorial mode) are on by default only on sites in Turkish.
* Two-Step Verification: the emergency reset file is deleted as soon as it has been used.
* Security: every settings form checks its security code where the action runs; values read from the request are sanitized.
* Redirects and contact form CSV import and export, the maintenance page styles and the support form screenshots now use the WordPress-recommended methods.
* The help drawer of every module, the cookie banner texts and the cookie policy draft are available in English.

= 0.7.0 =
* License and automatic updates moved to the separate Puku Pro plugin; Puku itself makes no outside requests.
* The "Made with Puku" credit on the login and maintenance pages is now off by default.

== Upgrade Notice ==

= 0.7.6 =
Security hardening (prepared database queries, escaping, nonce checks). Needs WordPress 6.2 or later. If you use custom codes from Puku Pro, update Puku Pro too.

= 0.7.4 =
Insert Code: analytics and advertising codes now need the Cookie Consent Banner module and the visitor's consent. If you used them with the banner off, turn the banner on.

= 0.7.3 =
Moves the plugin folder from "erinay" to "puku-toolkit" automatically. No action needed.

= 0.7.2 =
Custom HTML/JavaScript codes in Insert Code now need Puku Pro. Update Puku Pro first if you use them.
