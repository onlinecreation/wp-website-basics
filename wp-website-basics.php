<?php
/**
 * Plugin Name:       All-in-one basics
 * Plugin URI:        https://onlc.pro/wp-website-basics
 * Description:       Why should you install several plugins when you can install just one that do all you need? Captcha, email encryption, unsecure API and comments disabling, logo showcase, opcache clearing, smtp email sending, per-user media separation.
 * Version:           1.0.1
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            OnlineCreation (Raphaël Renaudon)
 * Author URI:        https://onlc.pro
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       wp-website-basics
 * Domain Path:       /languages
 * Update URI:        https://github.com/onlinecreation/wp-website-basics
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

define( 'WWB_VERSION', '1.0.1' );
define( 'WWB_FILE', __FILE__ );
define( 'WWB_PATH', plugin_dir_path( __FILE__ ) );
define( 'WWB_URL', plugin_dir_url( __FILE__ ) );

require_once WWB_PATH . 'includes/class-wwb-crypto.php';
require_once WWB_PATH . 'includes/class-wwb-module.php';
require_once WWB_PATH . 'includes/class-wwb-settings.php';
require_once WWB_PATH . 'includes/class-wwb-email-archive.php';
require_once WWB_PATH . 'includes/class-wwb-plugin.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-comments.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-api.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-email-encryption.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-logo-showcase.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-bot-filter.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-opcache.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-smtp.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-media.php';
require_once WWB_PATH . 'includes/modules/class-wwb-module-updates.php';

/**
 * Main plugin instance.
 *
 * @return WWB_Plugin
 */
function wwb() {
	return WWB_Plugin::instance();
}

wwb();

register_activation_hook( __FILE__, array( 'WWB_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WWB_Plugin', 'deactivate' ) );
