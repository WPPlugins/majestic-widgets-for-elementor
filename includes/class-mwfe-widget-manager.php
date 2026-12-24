<?php
/**
 * Widget manager: the single registry of the Majestic conversion widgets
 * and their enabled state. Powers the Majestic > Widgets admin screen, the
 * setup wizard, and the registration gate in the plugin loader.
 *
 * Storage: option `mwfe_widgets` maps widget key => 0/1. A missing key means
 * "use the default", and every widget defaults to enabled.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Manager {

	const OPTION = 'mwfe_widgets';

	/**
	 * Conversion widgets (new in 2.0), in display order.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function conversion_widgets() {
		return array(
			'mwfe-sticky-add-to-cart' => array(
				'title'       => __( 'Sticky Add to Cart Bar', MWFE_TEXT_DOMAIN ),
				'description' => __( 'Keeps the buy button on screen while shoppers scroll — the fix for long mobile product pages.', MWFE_TEXT_DOMAIN ),
				'icon'        => 'eicon-cart-medium',
				'hero'        => true,
				'file'        => 'widgets/conversion/class-mwfe-widget-sticky-add-to-cart.php',
				'class'       => 'MWFE_Widget_Sticky_Add_To_Cart',
				'requires'    => 'woocommerce',
			),
			'mwfe-sale-countdown'     => array(
				'title'       => __( 'Sale Countdown Timer', MWFE_TEXT_DOMAIN ),
				'description' => __( 'A countdown timer linked automatically to your WooCommerce sale dates. No dates to type.', MWFE_TEXT_DOMAIN ),
				'icon'        => 'eicon-countdown',
				'hero'        => false,
				'file'        => 'widgets/conversion/class-mwfe-widget-sale-countdown.php',
				'class'       => 'MWFE_Widget_Sale_Countdown',
				'requires'    => 'woocommerce',
			),
			'mwfe-low-stock'          => array(
				'title'       => __( 'Low Stock Alert', MWFE_TEXT_DOMAIN ),
				'description' => __( '“Only X left” urgency with a stock bar, driven by the real WooCommerce stock quantity.', MWFE_TEXT_DOMAIN ),
				'icon'        => 'eicon-warning',
				'hero'        => false,
				'file'        => 'widgets/conversion/class-mwfe-widget-low-stock.php',
				'class'       => 'MWFE_Widget_Low_Stock',
				'requires'    => 'woocommerce',
			),
			'mwfe-trust-badges'       => array(
				'title'       => __( 'Trust & Payment Badges', MWFE_TEXT_DOMAIN ),
				'description' => __( 'Payment icons and trust items (secure checkout, shipping, returns) that reassure at the buy moment.', MWFE_TEXT_DOMAIN ),
				'icon'        => 'eicon-lock',
				'hero'        => false,
				'file'        => 'widgets/conversion/class-mwfe-widget-trust-badges.php',
				'class'       => 'MWFE_Widget_Trust_Badges',
				'requires'    => 'woocommerce',
			),
			'mwfe-buy-now'            => array(
				'title'       => __( 'Buy Now Button', MWFE_TEXT_DOMAIN ),
				'description' => __( 'One click adds the product to the cart and goes straight to checkout.', MWFE_TEXT_DOMAIN ),
				'icon'        => 'eicon-button',
				'hero'        => false,
				'file'        => 'widgets/conversion/class-mwfe-widget-buy-now.php',
				'class'       => 'MWFE_Widget_Buy_Now',
				'requires'    => 'woocommerce',
			),
		);
	}

	/**
	 * All widgets: the 5 conversion widgets.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all_widgets() {
		return self::conversion_widgets();
	}

	/**
	 * Raw stored states.
	 *
	 * @return array<string, int>
	 */
	public static function states() {
		$states = get_option( self::OPTION, array() );
		return is_array( $states ) ? $states : array();
	}

	/**
	 * Is a widget enabled? Defaults to enabled when never toggled.
	 *
	 * @param string $key Widget key.
	 * @return bool
	 */
	public static function is_enabled( $key ) {
		$states = self::states();
		if ( isset( $states[ $key ] ) ) {
			return (bool) $states[ $key ];
		}
		/**
		 * Filter the default enabled state of a Majestic widget.
		 * Extension point for the future Premium add-on.
		 *
		 * @param bool   $enabled Default state.
		 * @param string $key     Widget key.
		 */
		return (bool) apply_filters( 'mwfe_widget_default_enabled', true, $key );
	}

	/**
	 * Persist one widget state.
	 *
	 * @param string $key     Widget key.
	 * @param bool   $enabled New state.
	 */
	public static function set_enabled( $key, $enabled ) {
		$states          = self::states();
		$states[ $key ]  = $enabled ? 1 : 0;
		update_option( self::OPTION, $states );
	}

	/**
	 * Persist many widget states at once (wizard).
	 *
	 * @param array<string, bool> $map Key => enabled.
	 */
	public static function set_many( $map ) {
		$states = self::states();
		foreach ( $map as $key => $enabled ) {
			$states[ $key ] = $enabled ? 1 : 0;
		}
		update_option( self::OPTION, $states );
	}

	/**
	 * Count enabled widgets in a definition set.
	 *
	 * @param array<string, array> $defs Definitions.
	 * @return int
	 */
	public static function count_enabled( $defs ) {
		$n = 0;
		foreach ( array_keys( $defs ) as $key ) {
			if ( self::is_enabled( $key ) ) {
				$n++;
			}
		}
		return $n;
	}
}
