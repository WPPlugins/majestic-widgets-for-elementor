<?php
/**
 * Uninstall cleanup: remove Majestic Widgets options.
 * Elementor page content is left untouched (it belongs to the site owner).
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'mwfe_widgets', 'mwfe_settings', 'mwfe_installed_at', 'mwfe_wizard', 'mwfe_review_prompt', 'mwfe_stats', 'mwfe_telemetry' ) as $option ) {
	delete_option( $option );
}
delete_transient( 'mwfe_activation_redirect' );

// Stop the opt-in telemetry clock for good (2.2).
if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
	wp_clear_scheduled_hook( 'mwfe_telemetry_weekly' );
}
