<?php
/**
 * Plugin Name: Multirow Product Creator for WooCommerce
 * Description: Bulk add WooCommerce products from a table or JSON input, with validation and templates.
 * Version: 1.0.4
 * Author: Robbie Calvin
 * Author URI: https://robbiecalvin.com
 * Text Domain: multirow-product-creator
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: GPL-2.0-only
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MRPROD_PLUGIN_VERSION', '1.0.4' );
define( 'MRPROD_PLUGIN_FILE', __FILE__ );
define( 'MRPROD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MRPROD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once MRPROD_PLUGIN_DIR . 'includes/helpers.php';
require_once MRPROD_PLUGIN_DIR . 'includes/class-mrprod-activator.php';
require_once MRPROD_PLUGIN_DIR . 'includes/class-mrprod-templates.php';
require_once MRPROD_PLUGIN_DIR . 'includes/class-mrprod-settings.php';
require_once MRPROD_PLUGIN_DIR . 'includes/class-mrprod-processor.php';
require_once MRPROD_PLUGIN_DIR . 'includes/class-mrprod-bulk.php';
require_once MRPROD_PLUGIN_DIR . 'includes/class-mrprod-admin.php';

register_activation_hook( MRPROD_PLUGIN_FILE, array( 'MRPROD_Activator', 'activate' ) );

function mrprod_is_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

function mrprod_admin_notice_woocommerce_required() {
	if ( mrprod_is_woocommerce_active() ) {
		return;
	}

	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Multirow Product Creator requires WooCommerce to be active. Plugin functionality is disabled until WooCommerce is activated.', 'multirow-product-creator' );
	echo '</p></div>';
}
add_action( 'admin_notices', 'mrprod_admin_notice_woocommerce_required' );

function mrprod_bootstrap() {
	if ( ! is_admin() ) {
		return;
	}

	if ( ! mrprod_is_woocommerce_active() ) {
		return;
	}

	MRPROD_Settings::init();
	MRPROD_Templates::init();
	MRPROD_Bulk::init();
	MRPROD_Admin::init();
}
add_action( 'plugins_loaded', 'mrprod_bootstrap' );
