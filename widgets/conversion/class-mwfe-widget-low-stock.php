<?php
/**
 * Low Stock Alert widget.
 *
 * Driven by the real WooCommerce stock quantity: it renders only when the
 * product manages stock and the quantity is at or under the merchant's
 * threshold. Optional stock bar visualises what is left. Text supports
 * {stock} and {product} placeholders.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Low_Stock extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-low-stock';
	}

	public function get_title() {
		return __( 'Low Stock Alert', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-warning';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'low stock', 'stock', 'alert', 'urgency', 'only left' ) );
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
			array( 'label' => __( 'Low Stock Alert', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_preview_product_control();

		$this->add_control(
			'threshold',
			array(
				'label'   => __( 'Show when stock is at or below', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 5,
				'min'     => 1,
				'max'     => 999,
			)
		);

		$this->add_control(
			'text',
			array(
				'label'       => __( 'Alert text', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Hurry — only {stock} left in stock!', MWFE_TEXT_DOMAIN ),
				'description' => __( 'Placeholders: {stock} = remaining quantity, {product} = product name.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::ICONS,
				'default' => array( 'value' => 'fas fa-fire', 'library' => 'fa-solid' ),
			)
		);

		$this->add_control(
			'show_bar',
			array(
				'label'        => __( 'Stock bar', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'A shrinking bar that shows how little is left.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'bar_reference',
			array(
				'label'       => __( 'Bar is full at this quantity', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 20,
				'min'         => 1,
				'description' => __( 'The bar width is stock ÷ this number. At 5 left with a reference of 20, the bar shows 25%.', MWFE_TEXT_DOMAIN ),
				'condition'   => array( 'show_bar' => 'yes' ),
			)
		);

		$this->add_control(
			'show_out_of_stock',
			array(
				'label'        => __( 'Show a message when out of stock', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'out_of_stock_text',
			array(
				'label'     => __( 'Out of stock text', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Out of stock — check back soon.', MWFE_TEXT_DOMAIN ),
				'condition' => array( 'show_out_of_stock' => 'yes' ),
			)
		);

		$this->add_control(
			'count_variation_stock',
			array(
				'label'        => __( 'Variable products: use the total stock of all variations', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Alert', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#b91c1c',
				'selectors' => array( '{{WRAPPER}} .mwfe-low-stock-text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .mwfe-low-stock-text',
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#dc2626',
				'selectors' => array( '{{WRAPPER}} .mwfe-low-stock-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Bar color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#dc2626',
				'selectors' => array( '{{WRAPPER}} .mwfe-low-stock-bar-fill' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_track_color',
			array(
				'label'     => __( 'Bar track color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fee2e2',
				'selectors' => array( '{{WRAPPER}} .mwfe-low-stock-bar' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_height',
			array(
				'label'      => __( 'Bar height (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 3, 'max' => 20 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-low-stock-bar' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->add_display_rules_section( true );
	}

	/**
	 * Effective stock quantity for a product (total of variations when the
	 * merchant asked for it). Returns null when stock is not managed.
	 *
	 * @param \WC_Product $product  Product.
	 * @param array       $settings Settings.
	 * @return int|null
	 */
	public function effective_stock( $product, $settings ) {
		if ( $product->is_type( 'variable' ) && MWFE_Helpers::truthy( $settings['count_variation_stock'] ?? 'yes' ) ) {
			$total   = 0;
			$managed = false;
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( $variation && $variation->managing_stock() ) {
					$managed = true;
					$total  += max( 0, (int) $variation->get_stock_quantity() );
				}
			}
			if ( $managed ) {
				return $total;
			}
		}
		if ( $product->managing_stock() ) {
			return (int) $product->get_stock_quantity();
		}
		return null;
	}

	protected function mwfe_render_content( $settings ) {
		$product   = $this->mwfe_product( $settings );
		$editor    = MWFE_Helpers::is_editor();
		$threshold = max( 1, (int) ( $settings['threshold'] ?? 5 ) );

		if ( ! $product ) {
			if ( $editor ) {
				$this->render_editor_placeholder( __( 'Pick a preview product with stock management enabled to see the alert.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		$qty = $this->effective_stock( $product, $settings );

		if ( null === $qty ) {
			if ( $editor ) {
				$this->render_editor_placeholder( __( 'This product does not manage stock (WooCommerce → Products → Inventory). Enable “Track stock quantity” and set a quantity at or below your threshold to see the alert.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		if ( $qty <= 0 ) {
			if ( MWFE_Helpers::truthy( $settings['show_out_of_stock'] ?? '' ) ) {
				$oos_text = trim( (string) ( $settings['out_of_stock_text'] ?? '' ) );
				echo '<div class="mwfe-low-stock mwfe-low-stock-out"><span class="mwfe-low-stock-text">' . esc_html( '' !== $oos_text ? $oos_text : __( 'Out of stock — check back soon.', MWFE_TEXT_DOMAIN ) ) . '</span></div>';
			} elseif ( $editor ) {
				$this->render_editor_placeholder( __( 'This product is out of stock. Enable “Show a message when out of stock” or restock to preview the alert.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		if ( $qty > $threshold ) {
			if ( $editor ) {
				// Style-friendly demo: render the alert as it will look when
				// the threshold is reached, using the threshold as quantity.
				$qty = $threshold;
				echo '<div class="mwfe-editor-note">' . esc_html( sprintf( __( 'Preview only: this product has more than %d in stock, so visitors do not see the alert yet.', MWFE_TEXT_DOMAIN ), $threshold ) ) . '</div>';
			} else {
				return;
			}
		}

		$raw_text = trim( (string) ( $settings['text'] ?? '' ) );
		if ( '' === $raw_text ) {
			$raw_text = __( 'Hurry — only {stock} left in stock!', MWFE_TEXT_DOMAIN );
		}
		$text = str_replace(
			array( '{stock}', '{product}' ),
			array( (string) $qty, $product->get_name() ),
			$raw_text
		);

		$reference = max( 1, (int) ( $settings['bar_reference'] ?? 20 ) );
		$percent   = max( 2, min( 100, (int) round( $qty / $reference * 100 ) ) );
		?>
		<div class="mwfe-low-stock" role="alert">
			<span class="mwfe-low-stock-line">
				<?php if ( ! empty( $settings['icon']['value'] ) ) : ?>
					<span class="mwfe-low-stock-icon"><?php \Elementor\Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
				<?php endif; ?>
				<span class="mwfe-low-stock-text"><?php echo esc_html( $text ); ?></span>
			</span>
			<?php if ( MWFE_Helpers::truthy( $settings['show_bar'] ?? 'yes' ) ) : ?>
				<span class="mwfe-low-stock-bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( $reference ); ?>" aria-valuenow="<?php echo esc_attr( $qty ); ?>" aria-label="<?php esc_attr_e( 'Remaining stock', MWFE_TEXT_DOMAIN ); ?>">
					<span class="mwfe-low-stock-bar-fill" style="width: <?php echo esc_attr( $percent ); ?>%;"></span>
				</span>
			<?php endif; ?>
		</div>
		<?php
	}
}
