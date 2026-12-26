<?php
/**
 * Buy Now Button widget.
 *
 * One click: the product goes into the cart and the shopper lands directly
 * on the checkout (the cart page is skipped). Works through WooCommerce's
 * own add-to-cart request — the plugin's `mwfe_buy_now` flag turns
 * WooCommerce's post-add redirect into a checkout redirect, and an
 * optional setting empties the cart first ("buy this one thing now").
 * Variable products get their own attribute selectors in the widget.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Buy_Now extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-buy-now';
	}

	public function get_title() {
		return __( 'Buy Now Button', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'buy now', 'button', 'checkout', 'direct checkout', 'one click' ) );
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
			array( 'label' => __( 'Buy Now Button', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_preview_product_control();

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Buy Now', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label' => __( 'Icon', MWFE_TEXT_DOMAIN ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'   => __( 'Icon position', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the text', MWFE_TEXT_DOMAIN ),
					'after'  => __( 'After the text', MWFE_TEXT_DOMAIN ),
				),
				'condition' => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_control(
			'show_variations',
			array(
				'label'        => __( 'Variation selector (variable products)', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Shows the attribute dropdowns inside the widget so Buy Now works without the main product form.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'clear_cart',
			array(
				'label'        => __( 'Start from an empty cart', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'When ON, clicking Buy Now empties the current cart first — the shopper checks out with this product only.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'alignment',
			array(
				'label'     => __( 'Alignment', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', MWFE_TEXT_DOMAIN ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', MWFE_TEXT_DOMAIN ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', MWFE_TEXT_DOMAIN ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .mwfe-buy-now-wrap' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'full_width',
			array(
				'label'        => __( 'Full width button', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Button', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .mwfe-buy-now',
			)
		);

		$this->start_controls_tabs( 'buy_now_tabs' );

		$this->start_controls_tab(
			'buy_now_tab_normal',
			array( 'label' => __( 'Normal', MWFE_TEXT_DOMAIN ) )
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .mwfe-buy-now' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-buy-now' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab(
			'buy_now_tab_hover',
			array( 'label' => __( 'Hover', MWFE_TEXT_DOMAIN ) )
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-buy-now:hover' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .mwfe-buy-now:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .mwfe-buy-now',
			)
		);

		$this->add_control(
			'button_radius',
			array(
				'label'      => __( 'Border radius (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-buy-now' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => '13', 'right' => '28', 'bottom' => '13', 'left' => '28', 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-buy-now' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->add_display_rules_section( true );
	}

	/**
	 * Build the add-to-cart URL the button points to. WooCommerce performs
	 * the add itself; the mwfe_buy_now flag redirects to checkout after it.
	 *
	 * @param \WC_Product $product  Product.
	 * @param array       $settings Settings.
	 * @return string
	 */
	public function buy_now_url( $product, $settings ) {
		$args = array(
			'add-to-cart' => $product->get_id(),
			'mwfe_buy_now' => 1,
		);
		if ( MWFE_Helpers::truthy( $settings['clear_cart'] ?? '' ) ) {
			$args['mwfe_clear_cart'] = 1;
		}
		/**
		 * Filter the Buy Now target URL arguments.
		 *
		 * @param array       $args    Query arguments.
		 * @param \WC_Product $product Product.
		 */
		$args = apply_filters( 'mwfe_buy_now_args', $args, $product );
		return add_query_arg( $args, home_url( '/' ) );
	}

	protected function mwfe_render_content( $settings ) {
		$product = $this->mwfe_product( $settings );
		$editor  = MWFE_Helpers::is_editor();

		if ( ! $product ) {
			if ( $editor ) {
				$this->render_editor_placeholder( __( 'Pick a preview product in the widget settings to see the Buy Now button.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		$is_variable = $product->is_type( 'variable' );
		$attributes  = array();
		$variations  = array();
		if ( $is_variable && MWFE_Helpers::truthy( $settings['show_variations'] ?? 'yes' ) ) {
			$attributes = MWFE_Helpers::variation_attributes( $product );
			$variations = MWFE_Helpers::available_variations( $product );
		}

		$url      = $editor ? '#' : $this->buy_now_url( $product, $settings );
		$disabled = ! $product->is_purchasable() || ! $product->is_in_stock();
		$text     = $product->is_in_stock() ? ( $settings['button_text'] ?? __( 'Buy Now', MWFE_TEXT_DOMAIN ) ) : __( 'Out of stock', MWFE_TEXT_DOMAIN );

		$icon_html = '';
		if ( ! empty( $settings['button_icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $settings['button_icon'], array( 'aria-hidden' => 'true' ) );
			$icon_html = '<span class="mwfe-buy-now-icon">' . ob_get_clean() . '</span>';
		}

		$wrap_classes = array( 'mwfe-buy-now-wrap' );
		if ( MWFE_Helpers::truthy( $settings['full_width'] ?? '' ) ) {
			$wrap_classes[] = 'mwfe-buy-now-full';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $wrap_classes ) ); ?>" data-mwfe-buy-now data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-base-url="<?php echo esc_url( $url ); ?>"<?php echo $is_variable && $variations ? ' data-variations="' . esc_attr( wp_json_encode( $variations ) ) . '"' : ''; ?>>
			<?php if ( $attributes ) : ?>
				<span class="mwfe-buy-now-variations">
					<?php foreach ( $attributes as $attr ) : ?>
						<label class="mwfe-buy-now-var">
							<span class="mwfe-buy-now-var-label"><?php echo esc_html( $attr['label'] ); ?></span>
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

			<a href="<?php echo esc_url( $url ); ?>" class="mwfe-buy-now<?php echo $disabled ? ' mwfe-buy-now-disabled' : ''; ?>" role="button"<?php echo $disabled ? ' aria-disabled="true"' : ''; ?><?php echo MWFE_Stats::click_attr( 'mwfe-buy-now' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute built by MWFE_Stats. ?>>
				<?php
				if ( 'after' !== ( $settings['icon_position'] ?? 'before' ) ) {
					echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon HTML from Elementor Icons_Manager.
				}
				?>
				<span class="mwfe-buy-now-text"><?php echo esc_html( $text ); ?></span>
				<?php
				if ( 'after' === ( $settings['icon_position'] ?? 'before' ) ) {
					echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon HTML from Elementor Icons_Manager.
				}
				?>
			</a>
			<span class="mwfe-buy-now-error" role="alert" hidden></span>
		</div>
		<?php
	}
}
