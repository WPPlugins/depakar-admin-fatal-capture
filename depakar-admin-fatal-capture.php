<?php
/**
 * Plugin Name: Depakar Admin Fatal Capture
 * Description: Opt-in capture of PHP fatals on wp-admin only. Read them under Tools when you cannot access server logs.
 * Version: 1.0.1
 * Author: Depakar B
 * Author URI: https://developer-portfolio-sigma-ochre.vercel.app/
 * Text Domain: depakar-admin-fatal-capture
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DEPAKAR_AFC_VERSION', '1.0.1' );
define( 'DEPAKAR_AFC_FILE', __FILE__ );
define( 'DEPAKAR_AFC_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEPAKAR_AFC_URL', plugin_dir_url( __FILE__ ) );

require_once DEPAKAR_AFC_DIR . 'includes/class-settings.php';
require_once DEPAKAR_AFC_DIR . 'includes/class-capture.php';
require_once DEPAKAR_AFC_DIR . 'includes/class-admin-page.php';
require_once DEPAKAR_AFC_DIR . 'includes/class-plugin.php';

/**
 * Bootstrap plugin.
 */
function depakar_afc_bootstrap() {
	Depakar_AFC_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'depakar_afc_bootstrap', 0 );
