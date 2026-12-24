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

foreach ( array( 'mwfe_widgets', 'mwfe_settings', 'mwfe_installed_at', 'mwfe_wizard', 'mwfe_review_prompt' ) as $option ) {
	delete_option( $option );
}
delete_transient( 'mwfe_activation_redirect' );
