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
					),
				)
			);
		}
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
			echo esc_html__( 'Majestic Widgets: install WooCommerce to unlock the conversion widgets (Sticky Add to Cart, Sale Countdown Timer, Low Stock Alert, Trust Badges, Buy Now).', MWFE_TEXT_DOMAIN );
			echo '</p></div>';
		}
	}
}
