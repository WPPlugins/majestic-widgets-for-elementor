<?php
/**
 * The free Elementor template kit (the study's "Coup n° 1").
 *
 * Ready-made product-page templates built with the Majestic conversion
 * widgets. They travel where plugins do not — template libraries, groups,
 * videos — and every template needs this plugin installed to render,
 * which makes the kit a distribution channel of its own.
 *
 * Templates live in assets/templates/ as standard Elementor JSON exports
 * and can be imported either from the Majestic > Templates screen (one
 * click, via Elementor's own importer) or manually in
 * Elementor > Templates > Import.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Templates {

	/**
	 * Kit catalogue.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function catalogue() {
		return array(
			'product-essential' => array(
				'name'        => __( 'Essential Product Page', MWFE_TEXT_DOMAIN ),
				'description' => __( 'A clean, mobile-first product page: image, price, countdown-ready sale block, trust badges and the sticky bar doing the heavy lifting on phones.', MWFE_TEXT_DOMAIN ),
				'focus'       => __( 'Best for: any single product page', MWFE_TEXT_DOMAIN ),
			),
			'product-fashion'   => array(
				'name'        => __( 'Fashion / Apparel Product Page', MWFE_TEXT_DOMAIN ),
				'description' => __( 'Built for clothing and accessories: sale countdown under the price, low-stock urgency, trust badges and a full-width Buy Now under the main button.', MWFE_TEXT_DOMAIN ),
				'focus'       => __( 'Best for: fashion, beauty, accessories', MWFE_TEXT_DOMAIN ),
			),
			'product-flash-sale' => array(
				'name'        => __( 'Flash Sale Landing', MWFE_TEXT_DOMAIN ),
				'description' => __( 'A one-product landing page for launches and Black Friday: hero countdown, stock bar, sticky bar and Buy Now — urgency everywhere it is honest.', MWFE_TEXT_DOMAIN ),
				'focus'       => __( 'Best for: launches, Black Friday, single-product stores', MWFE_TEXT_DOMAIN ),
			),
		);
	}

	/**
	 * Absolute path of a template file.
	 *
	 * @param string $slug Template slug.
	 * @return string
	 */
	public static function file_path( $slug ) {
		return MWFE_PATH . 'assets/templates/' . $slug . '.json';
	}

	/**
	 * Download URL (admin-post) for a template JSON.
	 *
	 * @param string $slug Template slug.
	 * @return string
	 */
	public static function download_url( $slug ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'mwfe_download_template',
					'template' => $slug,
				),
				admin_url( 'admin-post.php' )
			),
			'mwfe_download_template_' . $slug
		);
	}

	/**
	 * Read and decode a template file.
	 *
	 * @param string $slug Template slug.
	 * @return array|null Decoded template or null when invalid.
	 */
	public static function read_template( $slug ) {
		$path = self::file_path( $slug );
		if ( ! file_exists( $path ) ) {
			return null;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a bundled local JSON asset.
		$raw = file_get_contents( $path );
		if ( false === $raw ) {
			return null;
		}
		$data = json_decode( $raw, true );
		return is_array( $data ) && isset( $data['content'] ) && is_array( $data['content'] ) ? $data : null;
	}

	/**
	 * Import a template into the Elementor library using Elementor's own
	 * local source importer.
	 *
	 * @param string $slug Template slug.
	 * @return int|\WP_Error Template post ID, or error.
	 */
	public static function import_template( $slug ) {
		$catalogue = self::catalogue();
		if ( ! isset( $catalogue[ $slug ] ) ) {
			return new \WP_Error( 'mwfe_unknown_template', __( 'Unknown template.', MWFE_TEXT_DOMAIN ) );
		}
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return new \WP_Error( 'mwfe_no_elementor', __( 'Elementor is not active.', MWFE_TEXT_DOMAIN ) );
		}
		$path = self::file_path( $slug );
		if ( ! file_exists( $path ) ) {
			return new \WP_Error( 'mwfe_missing_file', __( 'Template file is missing from the plugin.', MWFE_TEXT_DOMAIN ) );
		}

		$source = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' );
		if ( ! $source || ! method_exists( $source, 'import_template' ) ) {
			return new \WP_Error( 'mwfe_import_unavailable', __( 'Elementor template import is not available in this version.', MWFE_TEXT_DOMAIN ) );
		}

		$result = $source->import_template( $catalogue[ $slug ]['name'], $path );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( is_array( $result ) && ! empty( $result ) ) {
			$first = $result[0];
			if ( isset( $first['template_id'] ) ) {
				return (int) $first['template_id'];
			}
			if ( $first instanceof \WP_Post ) {
				return (int) $first->ID;
			}
		}
		return new \WP_Error( 'mwfe_import_failed', __( 'Elementor could not import this template.', MWFE_TEXT_DOMAIN ) );
	}

	/**
	 * Edit URL for an imported template.
	 *
	 * @param int $template_id Template post ID.
	 * @return string
	 */
	public static function edit_url( $template_id ) {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			$document = \Elementor\Plugin::$instance->documents->get( $template_id );
			if ( $document ) {
				return $document->get_edit_url();
			}
		}
		return admin_url( 'post.php?post=' . (int) $template_id . '&action=elementor' );
	}
}
