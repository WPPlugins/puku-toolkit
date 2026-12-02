<?php
/**
 * Plugin Name: Puku Toolkit
 * Plugin URI:  https://www.puku.tr/
 * Description: Security, appearance, tools and effects in one plugin. Turn each module on or off from the Puku dashboard.
 * Version:     0.7.6
 * Author:      Erinay Web
 * Author URI:  https://erinay.com
 * Text Domain: puku-toolkit
 * Domain Path: /languages
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires PHP: 7.4
 * Requires at least: 6.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// İki kopya aynı anda yüklenirse (ör. eski "erinay" klasörü ile "puku-toolkit") ikincisi hiçbir şey yapmaz;
// yoksa aynı sınıflar iki kez tanımlanır ve site çöker.
if ( defined( 'ERINAY_SURUM' ) ) {
	return;
}

define( 'ERINAY_SURUM', '0.7.6' );
define( 'ERINAY_DOSYA', __FILE__ );
define( 'ERINAY_YOL', plugin_dir_path( __FILE__ ) );
define( 'ERINAY_URL', plugin_dir_url( __FILE__ ) );

// Lisans ve otomatik güncelleme 0.7.0'dan beri Puku Pro eklentisinde (plugins/puku-pro). Çekirdek ücretsizdir ve
// dışarıya hiçbir istek atmaz; Pro modülleri ve lisansı Puku Pro `erinay_modul_*` filtreleriyle ekler.
/*
 * Translations (text domain "puku-toolkit", the WordPress.org slug). The source language is English.
 * WordPress loads language packs from translate.wordpress.org (wp-content/languages/plugins/) on demand, so the
 * plugin does not call load_plugin_textdomain(). Modules load on plugins_loaded, so module code must not call
 * __() while loading; only inside hooks that run on init or later.
 */

require_once ERINAY_YOL . 'includes/class-erinay-moduller.php';
require_once ERINAY_YOL . 'includes/class-erinay-yardim.php';
require_once ERINAY_YOL . 'includes/class-erinay-arkaplanlar.php';
require_once ERINAY_YOL . 'includes/class-erinay-pano.php';
require_once ERINAY_YOL . 'includes/class-erinay-bilgi.php';
require_once ERINAY_YOL . 'includes/class-erinay-destek.php';

Erinay_Moduller::baslat();
Erinay_Pano::baslat();
Erinay_Bilgi::baslat();
Erinay_Destek::baslat();
