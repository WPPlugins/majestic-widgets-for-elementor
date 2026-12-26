<?php
/**
 * Recently Viewed Products widget (new in 2.3).
 *
 * A carousel (or grid) of the products the CURRENT visitor looked
 * at, so a shopper who wandered off can find their way back in one
 * click — the pattern marketplaces train everyone to expect.
 *
 * How it works, honestly:
 *  - the plugin records product views in a cookie in the visitor's
 *    own browser (`mwfe_recently_viewed`, up to 12 product ids,
 *    most recent first, 30 days). Nothing is stored server-side,
 *    no account is needed, and no identifier leaves the browser —
 *    the list belongs to the visitor, not to the store.
 *  - the widget reads that cookie at render time and shows the
 *    products (image, title, price), most recent first, excluding
 *    the product of the page being viewed (setting).
 *  - with no history yet, the widget renders NOTHING on the
 *    frontend (an empty "you have not viewed anything" box would
 *    help nobody); the editor shows an explanation instead.
 *
 * Known limit, stated in the FAQ: on a page served fully from a
 * page cache, the list can lag one visit behind, because the
 * cached HTML was rendered before the newest view was recorded.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Recently_Viewed extends MWFE_Widget_Base {

	const COOKIE = 'mwfe_recently_viewed';

	const MAX_STORED = 12;

	public function get_name() {
		return 'mwfe-recently-viewed';
	}

	public function get_title() {
		return __( 'Recently Viewed Products', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-eye';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'recently viewed', 'viewed', 'history', 'last seen', 'carousel', 'recent products' ) );
	}

	public function get_style_depends() {
		return array( 'mwfe-frontend' );
	}

	public function get_script_depends() {
		return array();
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Recently Viewed Products', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_control(
			'how_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'This widget shows each visitor their own history: the products they opened, kept in a cookie in their browser (nothing is stored on your server). First-time visitors see nothing — the widget simply stays hidden until they have viewed a product.', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Heading', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Recently viewed', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'max_items',
			array(
				'label'   => __( 'Maximum products shown', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 4,
				'min'     => 1,
				'max'     => 12,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'carousel',
				'options' => array(
					'carousel' => __( 'Carousel — one row, scrolls sideways', MWFE_TEXT_DOMAIN ),
					'grid'     => __( 'Grid — wraps onto several rows', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Products per row (desktop)', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => '4',
				'options' => array(
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'6' => '6',
				),
			)
		);

		$this->add_control(
			'exclude_current',
			array(
				'label'        => __( 'Hide the product of the page being viewed', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_price',
			array(
				'label'        => __( 'Show prices', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_add_button',
			array(
				'label'        => __( 'Show a quick add-to-cart button', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Simple products get a direct add link; variable products link to their page so options can be chosen.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'add_button_text',
			array(
				'label'     => __( 'Add button text', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Add to cart', MWFE_TEXT_DOMAIN ),
				'condition' => array( 'show_add_button' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Product cards', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .mwfe-recent-heading' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => __( 'Heading typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-recent-heading',
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => __( 'Card background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-recent-card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Product title color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .mwfe-recent-name' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-recent-price' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		// Visitor-history widget: device/visitor rules apply, product rules do not.
		$this->add_display_rules_section( false );
	}

	/* ------------------------------------------------------------------
	 * Cookie bookkeeping (pure helpers — the tracking hook lives in
	 * MWFE_Plugin and calls merge_viewed()).
	 * ---------------------------------------------------------------- */

	/**
	 * Parse a raw cookie value into a clean list of product ids.
	 * Delegates to MWFE_Helpers (single implementation — the tracking
	 * hook uses the same code without loading this widget class).
	 *
	 * @param mixed $raw Raw cookie value.
	 * @return int[]
	 */
	public static function parse_cookie( $raw ) {
		return MWFE_Helpers::parse_recent_cookie( $raw );
	}

	/**
	 * The visitor's viewed ids, from the current request's cookie.
	 *
	 * @return int[]
	 */
	public static function viewed_ids() {
		return MWFE_Helpers::recent_viewed_ids();
	}

	/**
	 * Record a view: the product goes first, duplicates collapse,
	 * the list is capped. Pure function — the caller sets the cookie.
	 *
	 * @param int[] $existing Current list.
	 * @param int   $product_id Just-viewed product.
	 * @return int[]
	 */
	public static function merge_viewed( $existing, $product_id ) {
		return MWFE_Helpers::merge_recent_viewed( $existing, $product_id );
	}

	/**
	 * Resolve the products to display for the current visitor.
	 *
	 * @param array $settings Widget settings.
	 * @return \WC_Product[]
	 */
	public function resolve_products( $settings ) {
		$limit = isset( $settings['max_items'] ) ? max( 1, min( 12, (int) $settings['max_items'] ) ) : 4;
		$ids   = self::viewed_ids();

		if ( MWFE_Helpers::truthy( $settings['exclude_current'] ?? 'yes' ) ) {
			$current = $this->mwfe_product( $settings );
			if ( $current ) {
				$ids = array_values( array_diff( $ids, array( (int) $current->get_id() ) ) );
			}
		}

		$out = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			if ( method_exists( $product, 'get_status' ) && 'publish' !== $product->get_status() ) {
				continue;
			}
			$out[] = $product;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------------- */

	protected function mwfe_render_content( $settings ) {
		$editor   = MWFE_Helpers::is_editor();
		$products = $this->resolve_products( $settings );

		if ( empty( $products ) ) {
			if ( $editor ) {
				$this->render_editor_placeholder( __( 'Nothing to show yet — this widget lists the products each visitor has opened, starting with their second product view. Browse a couple of products on your store, come back to this page, and your own history will appear here.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		$heading = trim( (string) ( $settings['heading'] ?? '' ) );
		if ( '' === $heading ) {
			$heading = __( 'Recently viewed', MWFE_TEXT_DOMAIN );
		}
		$layout       = 'grid' === ( $settings['layout'] ?? 'carousel' ) ? 'grid' : 'carousel';
		$columns      = (string) ( $settings['columns'] ?? '4' );
		$columns      = in_array( $columns, array( '2', '3', '4', '6' ), true ) ? $columns : '4';
		$show_price   = MWFE_Helpers::truthy( $settings['show_price'] ?? 'yes' );
		$show_add     = MWFE_Helpers::truthy( $settings['show_add_button'] ?? '' );
		$add_text     = trim( (string) ( $settings['add_button_text'] ?? '' ) );
		if ( '' === $add_text ) {
			$add_text = __( 'Add to cart', MWFE_TEXT_DOMAIN );
		}
		?>
		<div class="mwfe-recent mwfe-recent-<?php echo esc_attr( $layout ); ?> mwfe-recent-cols-<?php echo esc_attr( $columns ); ?>">
			<h3 class="mwfe-recent-heading"><?php echo esc_html( $heading ); ?></h3>
			<div class="mwfe-recent-track">
				<?php foreach ( $products as $item ) : ?>
					<?php $url = method_exists( $item, 'get_permalink' ) ? $item->get_permalink() : ''; ?>
					<div class="mwfe-recent-card">
						<a class="mwfe-recent-thumb" href="<?php echo esc_url( $url ); ?>">
							<img src="<?php echo esc_url( MWFE_Helpers::thumbnail_url( $item ) ); ?>" alt="" loading="lazy">
						</a>
						<a class="mwfe-recent-name" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $item->get_name() ); ?></a>
						<?php if ( $show_price ) : ?>
							<span class="mwfe-recent-price"><?php echo MWFE_Helpers::price_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price HTML. ?></span>
						<?php endif; ?>
						<?php if ( $show_add ) : ?>
							<?php if ( $item->is_type( 'simple' ) && $item->is_purchasable() && $item->is_in_stock() ) : ?>
								<a class="mwfe-recent-add" href="<?php echo esc_url( add_query_arg( 'add-to-cart', (int) $item->get_id(), $url ) ); ?>"><?php echo esc_html( $add_text ); ?></a>
							<?php else : ?>
								<a class="mwfe-recent-add mwfe-recent-add-view" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'View product', MWFE_TEXT_DOMAIN ); ?></a>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
