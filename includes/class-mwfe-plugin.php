<?php
/**
 * Core controller for the 2.0 conversion layer.
 *
 * Responsibilities:
 *  - register the "Majestic WooCommerce" Elementor category,
 *  - register the conversion widgets (only when Elementor AND WooCommerce
 *    are active, and the widget is enabled in the widget manager),
 *  - register (never blanket-enqueue) the shared frontend assets, so
 *    Elementor loads them only on pages that actually use the widgets,
 *  - the Buy Now flow (add to cart, then straight to checkout),
 *  - boot the admin (dashboard, widget manager, setup wizard),
 *  - friendly dependency notices.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Plugin {

	/**
	 * Singleton.
	 *
	 * @var MWFE_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return MWFE_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire hooks.
	 */
	private function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_conversion_widgets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_frontend_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ), 5 );

		// Buy Now: after WooCommerce adds the product, send the shopper to checkout.
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'buy_now_redirect' ), 20 );
		add_action( 'template_redirect', array( $this, 'buy_now_maybe_clear_cart' ), 5 );

		// Engagement counters: a public beacon on the site's own admin-ajax
		// (guests included). It stores integers in the site's database only.
		add_action( 'wp_ajax_mwfe_track', array( 'MWFE_Stats', 'ajax_track' ) );
		add_action( 'wp_ajax_nopriv_mwfe_track', array( 'MWFE_Stats', 'ajax_track' ) );

		// Free Shipping bar: live cart total for the bar's JS updates.
		add_action( 'wc_ajax_mwfe_ship_state', array( $this, 'ajax_ship_state' ) );

		// Frequently Bought Together (2.3): add the ticked bundle in one call.
		add_action( 'wc_ajax_mwfe_fbt_add', array( $this, 'ajax_fbt_add' ) );

		// Recently Viewed (2.3): remember product views in the visitor's
		// own cookie. 'wp' fires early enough for setcookie() and late
		// enough for the queried product to be known.
		add_action( 'wp', array( $this, 'track_recently_viewed' ) );

		// Recently Viewed (2.3.1): the server hook above never runs on
		// pages served by a full-page cache, so a small browser-side
		// tracker records the same view in the same cookie.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_recent_tracker' ) );

		// Opt-in anonymous usage sharing (2.2): registers its weekly
		// cron callback. The class itself guarantees nothing is
		// scheduled and nothing is sent until the admin opts in.
		new MWFE_Telemetry();

		if ( is_admin() ) {
			require_once MWFE_PATH . 'includes/class-mwfe-templates.php';
			require_once MWFE_PATH . 'includes/admin/class-mwfe-admin.php';
			new MWFE_Admin();
			add_action( 'admin_notices', array( $this, 'dependency_notices' ) );
		}
	}

	/**
	 * Elementor + WooCommerce both available?
	 *
	 * @return bool
	 */
	public function conversion_ready() {
		return MWFE_Helpers::has_elementor() && MWFE_Helpers::has_woocommerce();
	}

	/**
	 * Register the conversion category in Elementor.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'majestic-woo',
			array(
				'title' => esc_html__( 'Majestic WooCommerce', MWFE_TEXT_DOMAIN ),
				'icon'  => 'fa fa-shopping-cart',
			)
		);
	}

	/**
	 * Register enabled conversion widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_conversion_widgets( $widgets_manager ) {
		if ( ! $this->conversion_ready() ) {
			return;
		}
		require_once MWFE_PATH . 'includes/class-mwfe-widget-base.php';

		foreach ( MWFE_Widget_Manager::conversion_widgets() as $key => $def ) {
			if ( ! MWFE_Widget_Manager::is_enabled( $key ) ) {
				continue;
			}
			if ( ! class_exists( $def['class'] ) ) {
				require_once MWFE_PATH . $def['file'];
			}
			if ( class_exists( $def['class'] ) ) {
				$widgets_manager->register( new $def['class']() );
			}
		}

		/**
		 * Fires after Majestic conversion widgets are registered.
		 * Extension point for the future Premium add-on.
		 *
		 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
		 */
		do_action( 'mwfe_widgets_registered', $widgets_manager );
	}

	/**
	 * Register (do not enqueue) shared assets. Widgets declare them through
	 * get_style_depends()/get_script_depends(), so a page pays only for the
	 * widgets it uses.
	 */
	public function register_frontend_assets() {
		if ( ! wp_style_is( 'mwfe-frontend', 'registered' ) ) {
			wp_register_style( 'mwfe-frontend', MWFE_URL . 'assets/css/mwfe-frontend.css', array(), MWFE_VERSION );
		}
		if ( ! wp_style_is( 'mwfe-sticky', 'registered' ) ) {
			wp_register_style( 'mwfe-sticky', MWFE_URL . 'assets/css/mwfe-sticky.css', array( 'mwfe-frontend' ), MWFE_VERSION );
		}
		if ( ! wp_script_is( 'mwfe-frontend', 'registered' ) ) {
			wp_register_script( 'mwfe-frontend', MWFE_URL . 'assets/js/mwfe-frontend.js', array(), MWFE_VERSION, true );
			wp_localize_script(
				'mwfe-frontend',
				'mwfeFrontend',
				array(
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'wcAjaxUrl'    => class_exists( 'WC_AJAX' ) ? \WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
					'checkoutUrl'  => MWFE_Helpers::checkout_url(),
					'i18n'         => array(
						'added'    => __( 'Added to cart', MWFE_TEXT_DOMAIN ),
						'viewCart' => __( 'View cart', MWFE_TEXT_DOMAIN ),
						'error'    => __( 'Something went wrong. Please try again.', MWFE_TEXT_DOMAIN ),
						'chooseOptions' => __( 'Please choose the product options first.', MWFE_TEXT_DOMAIN ),
						'selectAtLeastOne' => __( 'Select at least one product first.', MWFE_TEXT_DOMAIN ),
						'addedBundle' => __( 'Added to cart', MWFE_TEXT_DOMAIN ),
					),
					'price'        => array(
						'symbol'       => function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '',
						'format'       => function_exists( 'get_woocommerce_price_format' ) ? get_woocommerce_price_format() : '%1$s%2$s',
						'decimals'     => function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2,
						'decimalSep'   => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
						'thousandSep'  => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
					),
				)
			);
		}
	}

	/**
	 * WC-AJAX endpoint for the Free Shipping bar: the visitor's current
	 * cart total, so the bar can update without a page reload.
	 */
	public function ajax_ship_state() {
		$total = MWFE_Helpers::cart_total();
		wp_send_json_success(
			array(
				'total'      => null === $total ? 0 : $total,
				'total_html' => null === $total || ! function_exists( 'wc_price' ) ? '' : wc_price( $total ),
			)
		);
	}

	/**
	 * WC-AJAX endpoint for Frequently Bought Together: add every ticked
	 * product (quantity 1 each) to the visitor's cart in one request.
	 * Products that refuse (out of stock, not purchasable, variable…)
	 * are skipped by WooCommerce itself; the response reports how many
	 * actually landed, so the widget can answer honestly.
	 */
	public function ajax_fbt_add() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- public shop action on the visitor's own cart, same trust model as WooCommerce's own add_to_cart endpoint; it only ever adds published products to the caller's cart.
		$raw = isset( $_POST['product_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['product_ids'] ) ) : '';
		$ids = array();
		foreach ( explode( ',', (string) $raw ) as $piece ) {
			$id = (int) trim( $piece );
			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		if ( empty( $ids ) || ! MWFE_Helpers::has_woocommerce() || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => 'nothing to add' ), 400 );
		}
		$added = 0;
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			// Same eligibility as the widget's checkboxes: simple products
			// only — variable/grouped/external products need their own page.
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->is_type( 'simple' ) ) {
				continue;
			}
			if ( WC()->cart->add_to_cart( $id, 1 ) ) {
				$added++;
			}
		}
		wp_send_json_success(
			array(
				'added'    => $added,
				'cart_url' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			)
		);
	}

	/**
	 * Recently Viewed tracking: on a single product page, push the
	 * product to the front of the visitor's cookie list. The list
	 * never leaves the visitor's browser — the server stores nothing.
	 */
	public function track_recently_viewed() {
		if ( ! MWFE_Helpers::has_woocommerce() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		if ( headers_sent() ) {
			return;
		}
		$product_id = 0;
		if ( function_exists( 'get_queried_object_id' ) ) {
			$product_id = (int) get_queried_object_id();
		}
		if ( ! $product_id ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				$product_id = (int) $product->get_id();
			}
		}
		if ( ! $product_id ) {
			return;
		}
		$ids = MWFE_Helpers::merge_recent_viewed( MWFE_Helpers::recent_viewed_ids(), $product_id );
		setcookie(
			MWFE_Helpers::RECENT_COOKIE,
			implode( ',', $ids ),
			array(
				'expires'  => time() + 30 * DAY_IN_SECONDS,
				'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
				'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
				'httponly' => false, // The widget's list is the visitor's own data; JS may read it for cache-proof pages later.
				'samesite' => 'Lax',
			)
		);
		// Make the just-recorded view visible to this same request's render.
		$_COOKIE[ MWFE_Helpers::RECENT_COOKIE ] = implode( ',', $ids );
	}

	/**
	 * Recently Viewed, cache-proof half (2.3.1): on single product
	 * pages, enqueue the browser-side tracker and hand it the product
	 * id. The localised data is part of the page's own HTML, so even
	 * when a full-page cache serves the page without running PHP, the
	 * id is the right one and the script still records the view —
	 * into the very same cookie the server hook maintains.
	 * Independent of the widget being placed on the page: the history
	 * must fill wherever the visitor browses, not only where the
	 * carousel happens to sit.
	 */
	public function enqueue_recent_tracker() {
		if ( ! MWFE_Helpers::has_woocommerce() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		if ( ! MWFE_Widget_Manager::is_enabled( 'mwfe-recently-viewed' ) ) {
			return;
		}
		$product_id = 0;
		if ( function_exists( 'get_queried_object_id' ) ) {
			$product_id = (int) get_queried_object_id();
		}
		if ( ! $product_id ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				$product_id = (int) $product->get_id();
			}
		}
		if ( ! $product_id ) {
			return;
		}
		if ( ! wp_script_is( 'mwfe-recent-tracker', 'registered' ) ) {
			wp_register_script( 'mwfe-recent-tracker', MWFE_URL . 'assets/js/mwfe-recent-tracker.js', array(), MWFE_VERSION, true );
		}
		wp_localize_script(
			'mwfe-recent-tracker',
			'mwfeRecentTracker',
			array(
				'productId'  => $product_id,
				'cookieName' => MWFE_Helpers::RECENT_COOKIE,
				'cookiePath' => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
			)
		);
		wp_enqueue_script( 'mwfe-recent-tracker' );
	}

	/**
	 * Buy Now redirect: when the request carries the mwfe_buy_now flag,
	 * WooCommerce's "added to cart" redirect goes to the checkout instead.
	 *
	 * @param string $url Default redirect URL.
	 * @return string
	 */
	public function buy_now_redirect( $url ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- flag only changes the post-add redirect target; the add itself is WooCommerce's own nonce-protected flow.
		if ( isset( $_REQUEST['mwfe_buy_now'] ) ) {
			return MWFE_Helpers::checkout_url();
		}
		return $url;
	}

	/**
	 * Buy Now "start from an empty cart" option: empties the cart right
	 * before WooCommerce processes the add-to-cart request.
	 */
	public function buy_now_maybe_clear_cart() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see buy_now_redirect().
		if ( ! isset( $_REQUEST['mwfe_buy_now'] ) || ! isset( $_REQUEST['add-to-cart'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_REQUEST['mwfe_clear_cart'] ) ) {
			return;
		}
		if ( MWFE_Helpers::has_woocommerce() && WC()->cart ) {
			WC()->cart->empty_cart();
		}
	}

	/**
	 * Admin notices when a dependency is missing. The widgets need
	 * Elementor; the conversion features need WooCommerce too.
	 */
	public function dependency_notices() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( ! MWFE_Helpers::has_elementor() ) {
			echo '<div class="notice notice-warning"><p>';
			echo esc_html__( 'Majestic Widgets needs Elementor to run its widgets. Please install and activate Elementor.', MWFE_TEXT_DOMAIN );
			echo '</p></div>';
			return;
		}
		if ( ! MWFE_Helpers::has_woocommerce() ) {
			echo '<div class="notice notice-info"><p>';
			echo esc_html__( 'Majestic Widgets: install WooCommerce to unlock the conversion widgets (Sticky Add to Cart, Sale Countdown Timer, Low Stock Alert, Free Shipping Bar, Frequently Bought Together, Estimated Delivery Date, Trust Badges, Buy Now, Recently Viewed).', MWFE_TEXT_DOMAIN );
			echo '</p></div>';
		}
	}
}
