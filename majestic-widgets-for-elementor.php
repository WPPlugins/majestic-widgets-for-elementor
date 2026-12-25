<?php
/**
 * Plugin Name:       Majestic Widgets for Elementor – Sticky Add to Cart & Countdown Timer for WooCommerce
 * Plugin URI:        https://wordpress.org/plugins/majestic-widgets-for-elementor/
 * Description:       Conversion widgets for Elementor and WooCommerce: a sticky add to cart bar that keeps the buy button on screen, a sale countdown timer linked to your WooCommerce sale dates, low stock alerts, trust badges and a Buy Now button.
 * Version:           2.0.2
 * Author:            the_majestic_widgets
 * Author URI:        https://profiles.wordpress.org/majesticwidgets/
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       majestic-widgets-for-elementor
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Tested up to:      7.2
 * WC requires at least: 7.0
 * WC tested up to:   11.4
 * Elementor tested up to: 4.4.4
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'MWFE_VERSION', '2.0.2' );
define( 'MWFE_FILE', __FILE__ );
define( 'MWFE_PATH', plugin_dir_path( __FILE__ ) );
define( 'MWFE_URL', plugin_dir_url( __FILE__ ) );
define( 'MWFE_TEXT_DOMAIN', 'majestic-widgets-for-elementor' );

/**
 * First-run setup: default options + wizard flag.
 *
 * Runs on activation only. Never overwrites existing settings, so sites
 * upgrading from 1.x keep everything exactly as it was.
 */
function mwfe_activate_plugin() {
	if ( ! get_option( 'mwfe_installed_at' ) ) {
		add_option( 'mwfe_installed_at', time() );
	}
	if ( false === get_option( 'mwfe_widgets' ) ) {
		add_option( 'mwfe_widgets', array() ); // Empty = every widget enabled (defaults live in MWFE_Widget_Manager).
	}
	if ( false === get_option( 'mwfe_settings' ) ) {
		add_option( 'mwfe_settings', array() );
	}
	// Ask wp-admin to send the admin to the setup wizard once (single-site,
	// single activation only — the wizard class checks the usual guards).
	set_transient( 'mwfe_activation_redirect', 1, 60 );
}
register_activation_hook( __FILE__, 'mwfe_activate_plugin' );

/**
 * Boot the plugin: the WooCommerce conversion layer (widgets, admin,
 * wizard), loaded once Elementor is available.
 */
function mwfe_init_plugin() {
	load_plugin_textdomain( MWFE_TEXT_DOMAIN, false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	require_once MWFE_PATH . 'includes/class-mwfe-helpers.php';
	require_once MWFE_PATH . 'includes/class-mwfe-widget-manager.php';
	require_once MWFE_PATH . 'includes/class-mwfe-plugin.php';

	MWFE_Plugin::instance();
}
add_action( 'plugins_loaded', 'mwfe_init_plugin' );
