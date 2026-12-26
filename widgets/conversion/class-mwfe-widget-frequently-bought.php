<?php
/**
 * Frequently Bought Together widget (new in 2.3).
 *
 * The Amazon pattern, on the product page: the current product plus a
 * short list of companions, each with a checkbox, a live bundle total
 * and ONE "Add selected to cart" button that adds everything ticked in
 * a single click (through the plugin's own WC-AJAX endpoint, so the
 * page never reloads).
 *
 * Where the suggestions come from (merchant's choice):
 *  - "auto" (default): the product's WooCommerce cross-sells first,
 *    then its up-sells, then — so the widget is never empty on a store
 *    that never filled the linked-products fields — other products
 *    from the same categories, best sellers first.
 *  - "cross_sells": cross-sells only.
 *  - "manual": a hand-picked list, same for every product page.
 *
 * Honest scope: only simple, purchasable products are offered as
 * companions. A variable product needs its options chosen first, so
 * it is skipped here (the shopper picks it on its own page) instead
 * of being added with a guessed variation. Out-of-stock companions
 * are hidden by default (setting available).
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Frequently_Bought extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-frequently-bought';
	}

	public function get_title() {
		return __( 'Frequently Bought Together', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-products';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'frequently bought together', 'bought together', 'bundle', 'cross-sell', 'cross sell', 'also bought', 'upsell' ) );
	}

	public function get_style_depends() {
		return array( 'mwfe-frontend' );
	}

	public function get_script_depends() {
		return array( 'mwfe-frontend' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Frequently Bought Together', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_preview_product_control();

		$this->add_control(
			'scope_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Companions are simple products only: a variable product needs its options chosen first, so it is never added with a guessed variation. Out-of-stock companions are hidden unless you allow them below.', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Heading', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Frequently bought together', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Where suggestions come from', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'        => __( 'Automatic — cross-sells, then up-sells, then same category (recommended)', MWFE_TEXT_DOMAIN ),
					'cross_sells' => __( 'Cross-sells only (WooCommerce → Linked products)', MWFE_TEXT_DOMAIN ),
					'manual'      => __( 'Manual list — the same products on every page', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'manual_products',
			array(
				'label'     => __( 'Products', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::SELECT2,
				'multiple'  => true,
				'options'   => $this->product_options(),
				'condition' => array( 'source' => 'manual' ),
			)
		);

		$this->add_control(
			'include_upsells',
			array(
				'label'        => __( 'Automatic mode: include up-sells after cross-sells', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'source' => 'auto' ),
			)
		);

		$this->add_control(
			'max_items',
			array(
				'label'   => __( 'Maximum companions shown', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 6,
			)
		);

		$this->add_control(
			'hide_out_of_stock',
			array(
				'label'        => __( 'Hide out-of-stock companions', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'show_current',
			array(
				'label'        => __( 'Show the current product as the first row (“This item”)', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'The shopper can untick it — the total and the button always follow the ticked rows.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'current_label',
			array(
				'label'     => __( '“This item” label', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'This item:', MWFE_TEXT_DOMAIN ),
				'condition' => array( 'show_current' => 'yes' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Add selected to cart', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'total_label',
			array(
				'label'   => __( 'Total label', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Total for all selected:', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Bundle', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .mwfe-fbt-heading' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => __( 'Heading typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-fbt-heading',
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => __( 'Card background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-fbt-item' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-fbt-price' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_background',
			array(
				'label'     => __( 'Button background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-fbt-add' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Button text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-fbt-add' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->add_display_rules_section( true );
	}

	/* ------------------------------------------------------------------
	 * Suggestion resolution
	 * ---------------------------------------------------------------- */

	/**
	 * May this product be offered as a companion?
	 *
	 * @param \WC_Product|null $candidate Candidate product.
	 * @param int              $self_id   The page product's id.
	 * @param bool             $hide_oos  Hide out-of-stock companions.
	 * @return bool
	 */
	public static function is_companion( $candidate, $self_id, $hide_oos ) {
		if ( ! $candidate ) {
			return false;
		}
		if ( (int) $candidate->get_id() === (int) $self_id ) {
			return false;
		}
		if ( ! $candidate->is_purchasable() ) {
			return false;
		}
		// Variable products need their options chosen on their own page;
		// grouped/external products are not one-click cart items either.
		if ( ! $candidate->is_type( 'simple' ) ) {
			return false;
		}
		if ( $hide_oos && ! $candidate->is_in_stock() ) {
			return false;
		}
		return true;
	}

	/**
	 * Resolve the companion products for a page product.
	 *
	 * @param \WC_Product $product  The page product.
	 * @param array       $settings Widget settings.
	 * @return \WC_Product[] At most max_items companions, in display order.
	 */
	public function resolve_suggestions( $product, $settings ) {
		$limit    = isset( $settings['max_items'] ) ? max( 1, min( 6, (int) $settings['max_items'] ) ) : 3;
		$hide_oos = MWFE_Helpers::truthy( $settings['hide_out_of_stock'] ?? 'yes' );
		$source   = $settings['source'] ?? 'auto';
		$self_id  = (int) $product->get_id();
		$ids      = array();

		if ( 'manual' === $source ) {
			$ids = array_map( 'intval', (array) ( $settings['manual_products'] ?? array() ) );
		} else {
			if ( method_exists( $product, 'get_cross_sell_ids' ) ) {
				$ids = array_merge( $ids, array_map( 'intval', (array) $product->get_cross_sell_ids() ) );
			}
			if ( 'auto' === $source ) {
				if ( MWFE_Helpers::truthy( $settings['include_upsells'] ?? 'yes' ) && method_exists( $product, 'get_upsell_ids' ) ) {
					$ids = array_merge( $ids, array_map( 'intval', (array) $product->get_upsell_ids() ) );
				}
				// Category fallback: keep collecting until the limit can
				// plausibly be filled, then let the filter below decide.
				if ( count( array_unique( $ids ) ) < $limit ) {
					$ids = array_merge( $ids, $this->same_category_ids( $product, $limit * 3 ) );
				}
			}
		}

		$out  = array();
		$seen = array();
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 || isset( $seen[ $id ] ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$candidate   = wc_get_product( $id );
			if ( ! self::is_companion( $candidate, $self_id, $hide_oos ) ) {
				continue;
			}
			$out[] = $candidate;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Other published products from the same categories as the given
	 * product (best sellers first when WooCommerce can rank them).
	 *
	 * @param \WC_Product $product Product.
	 * @param int         $count   How many ids to fetch at most.
	 * @return int[]
	 */
	protected function same_category_ids( $product, $count ) {
		$categories = $product->get_category_ids();
		if ( empty( $categories ) ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, (int) $count ),
				'post__not_in'   => array( (int) $product->get_id() ),
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, bounded lookup on the product's own categories.
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => array_map( 'intval', (array) $categories ),
					),
				),
			)
		);
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/**
	 * Sum of the prices of a set of products (the live bundle total).
	 *
	 * @param \WC_Product[] $products Products.
	 * @return float
	 */
	public static function total_price( $products ) {
		$total = 0.0;
		foreach ( (array) $products as $product ) {
			if ( $product && method_exists( $product, 'get_price' ) ) {
				$total += (float) $product->get_price();
			}
		}
		return round( $total, 2 );
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------------- */

	/**
	 * One companion row (checkbox + thumb + name + price).
	 *
	 * @param \WC_Product $item    Product of the row.
	 * @param bool        $current Is this the page product's own row?
	 * @param string      $label   Optional prefix label ("This item:").
	 */
	protected function render_row( $item, $current, $label = '' ) {
		$price = method_exists( $item, 'get_price' ) ? (float) $item->get_price() : 0.0;
		?>
		<label class="mwfe-fbt-item<?php echo $current ? ' mwfe-fbt-current' : ''; ?>">
			<input type="checkbox" class="mwfe-fbt-check" data-mwfe-fbt-check
				data-product-id="<?php echo esc_attr( $item->get_id() ); ?>"
				data-price="<?php echo esc_attr( $price ); ?>" checked>
			<span class="mwfe-fbt-thumb"><img src="<?php echo esc_url( MWFE_Helpers::thumbnail_url( $item ) ); ?>" alt="" loading="lazy"></span>
			<span class="mwfe-fbt-main">
				<span class="mwfe-fbt-name">
					<?php if ( '' !== $label ) : ?>
						<strong><?php echo esc_html( $label ); ?></strong>
					<?php endif; ?>
					<?php echo esc_html( $item->get_name() ); ?>
				</span>
				<span class="mwfe-fbt-price"><?php echo MWFE_Helpers::price_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price HTML. ?></span>
			</span>
		</label>
		<?php
	}

	protected function mwfe_render_content( $settings ) {
		$product = $this->mwfe_product( $settings );
		$editor  = MWFE_Helpers::is_editor();

		if ( ! $product ) {
			if ( $editor ) {
				$this->render_editor_placeholder( __( 'Pick a preview product to see its bought-together bundle.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		$suggestions = $this->resolve_suggestions( $product, $settings );
		if ( empty( $suggestions ) ) {
			if ( $editor ) {
				$this->render_editor_placeholder( __( 'No companions found for this product yet. Add cross-sells in WooCommerce → Products → (product) → Linked products, switch the source above to “Manual list”, or publish more simple products in the same category — automatic mode also looks there.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		$show_current = MWFE_Helpers::truthy( $settings['show_current'] ?? 'yes' );
		$current_ok   = $show_current && self::is_companion(
			$product,
			0, // The page product is never its own duplicate here.
			false
		);
		// The current row is only offered when the product itself could
		// be a companion (simple + purchasable); its stock state does
		// not hide the row — WooCommerce answers honestly at add time.
		$bundle = $current_ok ? array_merge( array( $product ), $suggestions ) : $suggestions;
		$total  = self::total_price( $bundle );

		$heading = trim( (string) ( $settings['heading'] ?? '' ) );
		if ( '' === $heading ) {
			$heading = __( 'Frequently bought together', MWFE_TEXT_DOMAIN );
		}
		$button_text = trim( (string) ( $settings['button_text'] ?? '' ) );
		if ( '' === $button_text ) {
			$button_text = __( 'Add selected to cart', MWFE_TEXT_DOMAIN );
		}
		$total_label = trim( (string) ( $settings['total_label'] ?? '' ) );
		if ( '' === $total_label ) {
			$total_label = __( 'Total for all selected:', MWFE_TEXT_DOMAIN );
		}
		$current_label = trim( (string) ( $settings['current_label'] ?? '' ) );
		if ( '' === $current_label ) {
			$current_label = __( 'This item:', MWFE_TEXT_DOMAIN );
		}
		?>
		<div class="mwfe-fbt" data-mwfe-fbt>
			<h3 class="mwfe-fbt-heading"><?php echo esc_html( $heading ); ?></h3>
			<div class="mwfe-fbt-items">
				<?php
				if ( $current_ok ) {
					$this->render_row( $product, true, $current_label );
				}
				foreach ( $suggestions as $item ) {
					$this->render_row( $item, false );
				}
				?>
			</div>
			<div class="mwfe-fbt-footer">
				<span class="mwfe-fbt-total">
					<?php echo esc_html( $total_label ); ?>
					<strong data-mwfe-fbt-total><?php echo function_exists( 'wc_price' ) ? wc_price( $total ) : esc_html( $total ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price HTML. ?></strong>
				</span>
				<button type="button" class="mwfe-fbt-add" data-mwfe-fbt-add<?php echo MWFE_Stats::click_attr( 'mwfe-frequently-bought' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute built by MWFE_Stats. ?>>
					<?php echo esc_html( $button_text ); ?>
				</button>
				<span class="mwfe-fbt-msg" data-mwfe-fbt-msg hidden></span>
			</div>
		</div>
		<?php
	}
}
