<?php
/**
 * Sticky Add to Cart Bar widget.
 *
 * The hero widget of the pack (see the growth study: on mobile, shoppers
 * scroll long product pages and the buy button disappears — this bar is
 * the answer). It mirrors the current product: image, title, live price,
 * variation selector, quantity and an AJAX add-to-cart button, in a bar
 * that appears once the main buy button has scrolled out of view.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Sticky_Add_To_Cart extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-sticky-add-to-cart';
	}

	public function get_title() {
		return __( 'Sticky Add to Cart Bar', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-cart-medium';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'sticky', 'add to cart', 'bar', 'buy', 'mobile' ) );
	}

	public function get_style_depends() {
		// mwfe-frontend carries the shared wrapper + device-hide classes.
		return array( 'mwfe-frontend', 'mwfe-sticky' );
	}

	public function get_script_depends() {
		return array( 'mwfe-frontend' );
	}

	protected function register_controls() {
		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Sticky Bar', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_preview_product_control();

		$this->add_control(
			'position',
			array(
				'label'   => __( 'Position', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom',
				'options' => array(
					'bottom' => __( 'Bottom of the screen (best on mobile)', MWFE_TEXT_DOMAIN ),
					'top'    => __( 'Top of the screen', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'show_trigger',
			array(
				'label'   => __( 'Show the bar', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'after_button',
				'options' => array(
					'after_button' => __( 'When the main buy button scrolls out of view (recommended)', MWFE_TEXT_DOMAIN ),
					'scroll_px'    => __( 'After scrolling a set distance', MWFE_TEXT_DOMAIN ),
					'always'       => __( 'Always', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'scroll_distance',
			array(
				'label'     => __( 'Scroll distance (px)', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 500,
				'min'       => 0,
				'condition' => array( 'show_trigger' => 'scroll_px' ),
			)
		);

		foreach ( array(
			'show_image'      => array( __( 'Product image', MWFE_TEXT_DOMAIN ), 'yes' ),
			'show_title'      => array( __( 'Product title', MWFE_TEXT_DOMAIN ), 'yes' ),
			'show_price'      => array( __( 'Price', MWFE_TEXT_DOMAIN ), 'yes' ),
			'show_rating'     => array( __( 'Star rating', MWFE_TEXT_DOMAIN ), '' ),
			'show_variations' => array( __( 'Variation selector (variable products)', MWFE_TEXT_DOMAIN ), 'yes' ),
			'show_quantity'   => array( __( 'Quantity', MWFE_TEXT_DOMAIN ), 'yes' ),
			'show_close'      => array( __( 'Close button (lets shoppers dismiss the bar)', MWFE_TEXT_DOMAIN ), '' ),
		) as $key => $def ) {
			$this->add_control(
				$key,
				array(
					'label'        => $def[0],
					'type'         => Controls_Manager::SWITCHER,
					'default'      => $def[1],
					'return_value' => 'yes',
				)
			);
		}

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Add to cart', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'hide_on_cart_checkout',
			array(
				'label'        => __( 'Hide on cart & checkout pages', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: bar ---------------- */
		$this->start_controls_section(
			'section_style_bar',
			array(
				'label' => __( 'Bar', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'bar_background',
			array(
				'label'     => __( 'Background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-bar' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'bar_shadow',
				'selector' => '{{WRAPPER}} .mwfe-sticky-bar',
			)
		);

		$this->add_responsive_control(
			'bar_padding',
			array(
				'label'      => __( 'Padding', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => '10', 'right' => '16', 'bottom' => '10', 'left' => '16', 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-sticky-bar' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'bar_max_width',
			array(
				'label'      => __( 'Content max width (px, 0 = full width)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::NUMBER,
				'default'    => 0,
				'min'        => 0,
				// No 'selectors' entry on purpose: Elementor would print
				// "max-width: 0px" for the default value and crush the bar.
				// The width is applied as an inline style at render time,
				// only when a positive value is set.
				'condition'  => array( 'position' => 'bottom' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: content ---------------- */
		$this->start_controls_section(
			'section_style_content',
			array(
				'label' => __( 'Title, price & image', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1e1e2f',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .mwfe-sticky-title',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-price' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typography',
				'selector' => '{{WRAPPER}} .mwfe-sticky-price',
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'      => __( 'Image size (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 96 ) ),
				'default'    => array( 'size' => 48, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-sticky-thumb img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'image_radius',
			array(
				'label'      => __( 'Image border radius (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-sticky-thumb img' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: button ---------------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .mwfe-sticky-atc',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab(
			'button_tab_normal',
			array( 'label' => __( 'Normal', MWFE_TEXT_DOMAIN ) )
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-atc' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-atc' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_tab_hover',
			array( 'label' => __( 'Hover', MWFE_TEXT_DOMAIN ) )
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#7c3aed',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-atc:hover' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-sticky-atc:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'button_radius',
			array(
				'label'      => __( 'Border radius (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-sticky-atc' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->add_display_rules_section( true );
	}

	protected function mwfe_render_content( $settings ) {
		if ( MWFE_Helpers::truthy( $settings['hide_on_cart_checkout'] ?? 'yes' ) && MWFE_Helpers::is_cart_or_checkout() && ! MWFE_Helpers::is_editor() ) {
			return;
		}

		$product = $this->mwfe_product( $settings );
		if ( ! $product ) {
			if ( MWFE_Helpers::is_editor() ) {
				$this->render_editor_placeholder( __( 'Add a product to your shop (or pick a preview product in the widget settings) to see the sticky bar.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		if ( ! $product->is_purchasable() ) {
			return;
		}

		$is_variable = $product->is_type( 'variable' );
		$variations  = $is_variable ? MWFE_Helpers::available_variations( $product ) : array();
		$attributes  = $is_variable ? MWFE_Helpers::variation_attributes( $product ) : array();

		$editor = MWFE_Helpers::is_editor();

		$bar_classes = array(
			'mwfe-sticky-bar',
			'mwfe-sticky-' . ( $settings['position'] ?? 'bottom' ),
			$editor ? 'mwfe-sticky-editor' : 'mwfe-sticky-init',
		);

		$data = array(
			'data-mwfe-sticky'     => '',
			'data-position'        => $settings['position'] ?? 'bottom',
			'data-trigger'         => $settings['show_trigger'] ?? 'after_button',
			'data-threshold'       => isset( $settings['scroll_distance'] ) ? (int) $settings['scroll_distance'] : 500,
			'data-product-id'      => $product->get_id(),
			'data-product-type'    => $product->get_type(),
		);
		if ( $is_variable ) {
			$data['data-variations'] = wp_json_encode( $variations );
		}

		$attrs = '';
		foreach ( $data as $k => $v ) {
			$attrs .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}

		// Content max width: applied inline, only for a positive value.
		// 0 (the default) means full width — printing "max-width: 0px"
		// here would crush the bar to ~30px.
		$bar_max_width = isset( $settings['bar_max_width'] ) ? (int) $settings['bar_max_width'] : 0;
		$inner_style   = $bar_max_width > 0 ? ' style="max-width: ' . $bar_max_width . 'px;"' : '';
		?>
		<div class="<?php echo esc_attr( implode( ' ', $bar_classes ) ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute string built with esc_attr above. ?> role="region" aria-label="<?php esc_attr_e( 'Quick buy bar', MWFE_TEXT_DOMAIN ); ?>">
			<div class="mwfe-sticky-inner"<?php echo $inner_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- integer-cast inline style built above. ?>>
				<?php if ( MWFE_Helpers::truthy( $settings['show_image'] ?? 'yes' ) ) : ?>
					<span class="mwfe-sticky-thumb"><img src="<?php echo esc_url( MWFE_Helpers::thumbnail_url( $product ) ); ?>" alt="" loading="lazy"></span>
				<?php endif; ?>

				<span class="mwfe-sticky-meta">
					<?php if ( MWFE_Helpers::truthy( $settings['show_title'] ?? 'yes' ) ) : ?>
						<span class="mwfe-sticky-title"><?php echo esc_html( $product->get_name() ); ?></span>
					<?php endif; ?>
					<?php if ( MWFE_Helpers::truthy( $settings['show_rating'] ?? '' ) ) : ?>
						<span class="mwfe-sticky-rating"><?php echo MWFE_Helpers::rating_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce rating HTML. ?></span>
					<?php endif; ?>
					<?php if ( MWFE_Helpers::truthy( $settings['show_price'] ?? 'yes' ) ) : ?>
						<span class="mwfe-sticky-price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price HTML. ?></span>
					<?php endif; ?>
				</span>

				<?php if ( $is_variable && MWFE_Helpers::truthy( $settings['show_variations'] ?? 'yes' ) ) : ?>
					<span class="mwfe-sticky-variations">
						<?php foreach ( $attributes as $attr ) : ?>
							<label class="mwfe-sticky-var">
								<span class="mwfe-sticky-var-label"><?php echo esc_html( $attr['label'] ); ?></span>
								<select class="mwfe-variation-select" data-attribute="<?php echo esc_attr( $attr['name'] ); ?>" aria-label="<?php echo esc_attr( $attr['label'] ); ?>">
									<option value=""><?php echo esc_html( sprintf( __( 'Choose %s', MWFE_TEXT_DOMAIN ), $attr['label'] ) ); ?></option>
									<?php foreach ( $attr['options'] as $option ) : ?>
										<option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( MWFE_Helpers::attribute_option_label( $attr['taxonomy'], $option ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						<?php endforeach; ?>
					</span>
				<?php endif; ?>

				<?php if ( MWFE_Helpers::truthy( $settings['show_quantity'] ?? 'yes' ) && $product->is_sold_individually() === false ) : ?>
					<span class="mwfe-sticky-qty">
						<label class="screen-reader-text" for="mwfe-qty-<?php echo esc_attr( $this->get_id() ); ?>"><?php esc_html_e( 'Quantity', MWFE_TEXT_DOMAIN ); ?></label>
						<input id="mwfe-qty-<?php echo esc_attr( $this->get_id() ); ?>" class="mwfe-qty-input" type="number" value="1" min="1" step="1" inputmode="numeric">
					</span>
				<?php endif; ?>

				<button type="button" class="mwfe-sticky-atc" <?php disabled( ! $product->is_in_stock() ); ?><?php echo MWFE_Stats::click_attr( 'mwfe-sticky-add-to-cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute built by MWFE_Stats. ?>>
					<?php echo esc_html( $product->is_in_stock() ? ( $settings['button_text'] ?? __( 'Add to cart', MWFE_TEXT_DOMAIN ) ) : __( 'Out of stock', MWFE_TEXT_DOMAIN ) ); ?>
				</button>

				<?php if ( MWFE_Helpers::truthy( $settings['show_close'] ?? '' ) ) : ?>
					<button type="button" class="mwfe-sticky-close" aria-label="<?php esc_attr_e( 'Dismiss the bar', MWFE_TEXT_DOMAIN ); ?>">&times;</button>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
