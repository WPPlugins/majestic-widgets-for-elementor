<?php
/**
 * Shared helpers for the WooCommerce conversion widgets: resolving the
 * "current product" in every context (single product page, shop loop,
 * Elementor editor, Theme Builder template), sale dates, stock and
 * variation data.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Helpers {

	/**
	 * Is WooCommerce available?
	 *
	 * @return bool
	 */
	public static function has_woocommerce() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * Is Elementor loaded?
	 *
	 * @return bool
	 */
	public static function has_elementor() {
		return did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Are we inside the Elementor editor (or its preview iframe)?
	 *
	 * @return bool
	 */
	public static function is_editor() {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				return true;
			}
			if ( isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Resolve the product a widget should talk about.
	 *
	 * Order: explicit preview product (editor aid) → the global $product →
	 * the current post when it is a product → in the editor, the most recent
	 * published product so previews are never empty.
	 *
	 * @param int $preview_product_id Optional product chosen in the widget settings.
	 * @return \WC_Product|null
	 */
	public static function current_product( $preview_product_id = 0 ) {
		if ( ! self::has_woocommerce() ) {
			return null;
		}

		if ( $preview_product_id ) {
			$product = wc_get_product( (int) $preview_product_id );
			if ( $product ) {
				return $product;
			}
		}

		global $product;
		if ( $product instanceof \WC_Product ) {
			return $product;
		}

		$post_id = get_the_ID();
		if ( $post_id && 'product' === get_post_type( $post_id ) ) {
			$found = wc_get_product( $post_id );
			if ( $found ) {
				return $found;
			}
		}

		if ( self::is_editor() ) {
			$recent = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
				)
			);
			if ( ! empty( $recent ) ) {
				return wc_get_product( $recent[0] );
			}
		}

		return null;
	}

	/**
	 * Sale window of a product, as timestamps (site timezone).
	 *
	 * @param \WC_Product $product Product.
	 * @return array{from:int|null,to:int|null,on_sale:bool}
	 */
	public static function sale_window( $product ) {
		$from = $product->get_date_on_sale_from();
		$to   = $product->get_date_on_sale_to();
		return array(
			'from'    => $from ? $from->getTimestamp() : null,
			'to'      => $to ? $to->getTimestamp() : null,
			'on_sale' => $product->is_on_sale(),
		);
	}

	/**
	 * Formatted price HTML for a product (respects sale price display).
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function price_html( $product ) {
		return $product->get_price_html();
	}

	/**
	 * Variation data for the sticky bar / buy now selectors, in the shape
	 * WooCommerce's own variation_form produces.
	 *
	 * @param \WC_Product $product Variable product.
	 * @return array<int, array<string, mixed>>
	 */
	public static function available_variations( $product ) {
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return array();
		}
		$variations = $product->get_available_variations();
		return is_array( $variations ) ? $variations : array();
	}

	/**
	 * Attributes of a variable product, formatted for <select> rendering.
	 *
	 * @param \WC_Product $product Variable product.
	 * @return array<int, array{name:string,label:string,options:array<int,string>}>
	 */
	public static function variation_attributes( $product ) {
		$out = array();
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return $out;
		}
		foreach ( $product->get_variation_attributes() as $taxonomy => $options ) {
			$out[] = array(
				'name'    => 'attribute_' . sanitize_title( $taxonomy ),
				'label'   => wc_attribute_label( $taxonomy, $product ),
				'options' => $options,
				'taxonomy' => $taxonomy,
			);
		}
		return $out;
	}

	/**
	 * Readable option label for an attribute value (term name when taxonomy).
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @param string $slug     Option slug.
	 * @return string
	 */
	public static function attribute_option_label( $taxonomy, $slug ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term ) {
				return $term->name;
			}
		}
		return ucwords( str_replace( '-', ' ', $slug ) );
	}

	/**
	 * Product thumbnail URL at a sticky-bar friendly size.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function thumbnail_url( $product ) {
		$id  = $product->get_image_id();
		$url = $id ? wp_get_attachment_image_url( $id, 'woocommerce_thumbnail' ) : '';
		if ( ! $url && function_exists( 'wc_placeholder_img_src' ) ) {
			$url = wc_placeholder_img_src( 'woocommerce_thumbnail' );
		}
		return $url ? $url : '';
	}

	/**
	 * Average rating + count for display (0 when unrated).
	 *
	 * @param \WC_Product $product Product.
	 * @return array{average:float,count:int}
	 */
	public static function rating( $product ) {
		return array(
			'average' => (float) $product->get_average_rating(),
			'count'   => (int) $product->get_rating_count(),
		);
	}

	/**
	 * Star rating HTML (WooCommerce's own renderer when available).
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function rating_html( $product ) {
		if ( function_exists( 'wc_get_rating_html' ) ) {
			$html = wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() );
			return $html ? $html : '';
		}
		return '';
	}

	/**
	 * Is the current page the cart or checkout page?
	 *
	 * @return bool
	 */
	public static function is_cart_or_checkout() {
		if ( ! self::has_woocommerce() ) {
			return false;
		}
		return ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() );
	}

	/**
	 * Checkout URL.
	 *
	 * @return string
	 */
	public static function checkout_url() {
		if ( function_exists( 'wc_get_checkout_url' ) ) {
			return wc_get_checkout_url();
		}
		return home_url( '/checkout/' );
	}

	/**
	 * Current cart total (displayed subtotal, tax display respected),
	 * or null when there is no cart to read.
	 *
	 * @return float|null
	 */
	public static function cart_total() {
		if ( ! self::has_woocommerce() ) {
			return null;
		}
		$wc = WC();
		if ( ! $wc || ! isset( $wc->cart ) || ! $wc->cart ) {
			return null;
		}
		$cart = $wc->cart;
		if ( method_exists( $cart, 'get_displayed_subtotal' ) ) {
			return (float) $cart->get_displayed_subtotal();
		}
		if ( method_exists( $cart, 'get_subtotal' ) ) {
			$total = (float) $cart->get_subtotal();
			if ( method_exists( $cart, 'get_subtotal_tax' ) ) {
				$total += (float) $cart->get_subtotal_tax();
			}
			return $total;
		}
		return null;
	}

	/**
	 * Parse a widget setting that may be 'yes'/'' (Elementor switcher).
	 *
	 * @param mixed $value Raw setting.
	 * @return bool
	 */
	public static function truthy( $value ) {
		return 'yes' === $value || true === $value || 1 === $value || '1' === $value;
	}

	/* ------------------------------------------------------------------
	 * Recently Viewed (2.3): the visitor's product history, kept in a
	 * cookie in their own browser. These helpers live here — not in
	 * the widget class — because the tracking hook must work on plain
	 * WooCommerce product pages too, where Elementor may never load
	 * the widget classes. Nothing is stored server-side.
	 * ---------------------------------------------------------------- */

	const RECENT_COOKIE = 'mwfe_recently_viewed';

	const RECENT_MAX = 12;

	/**
	 * Parse a raw cookie value into a clean list of product ids
	 * (positive integers, deduplicated, most recent first, capped).
	 *
	 * @param mixed $raw Raw cookie value.
	 * @return int[]
	 */
	public static function parse_recent_cookie( $raw ) {
		if ( ! is_string( $raw ) || '' === $raw ) {
			return array();
		}
		$out = array();
		foreach ( explode( ',', $raw ) as $piece ) {
			$id = (int) trim( $piece );
			if ( $id > 0 && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
			if ( count( $out ) >= self::RECENT_MAX ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The visitor's viewed ids, from the current request's cookie.
	 *
	 * @return int[]
	 */
	public static function recent_viewed_ids() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- value is parsed into positive integers by parse_recent_cookie().
		return self::parse_recent_cookie( isset( $_COOKIE[ self::RECENT_COOKIE ] ) ? (string) wp_unslash( $_COOKIE[ self::RECENT_COOKIE ] ) : '' );
	}

	/**
	 * Record a view: the product goes first, duplicates collapse,
	 * the list is capped. Pure function — the caller sets the cookie.
	 *
	 * @param int[] $existing   Current list.
	 * @param int   $product_id Just-viewed product.
	 * @return int[]
	 */
	public static function merge_recent_viewed( $existing, $product_id ) {
		$product_id = (int) $product_id;
		if ( $product_id <= 0 ) {
			return array_values( (array) $existing );
		}
		$out = array( $product_id );
		foreach ( (array) $existing as $id ) {
			$id = (int) $id;
			if ( $id > 0 && $id !== $product_id && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
			if ( count( $out ) >= self::RECENT_MAX ) {
				break;
			}
		}
		return $out;
	}
}
