<?php
/**
 * Base class for the Majestic WooCommerce conversion widgets.
 *
 * Gives every conversion widget, for free:
 *  - the "Majestic WooCommerce" Elementor category,
 *  - a shared Display Rules section (devices, visitor state, product
 *    conditions) evaluated at render time,
 *  - a "preview product" picker so widgets show real data inside the
 *    Elementor editor,
 *  - an editor placeholder when there is nothing to show yet, instead of
 *    an invisible widget the merchant cannot find.
 *
 * Child classes implement mwfe_render_content() instead of render().
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class MWFE_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Widgets live in the dedicated conversion category.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'majestic-woo' );
	}

	/**
	 * Keywords shared by conversion widgets.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'majestic', 'woocommerce', 'woo', 'shop', 'product' );
	}

	/* ---------------------------------------------------------------------
	 * Controls: shared sections
	 * ------------------------------------------------------------------- */

	/**
	 * "Preview product" picker (editor aid). On the frontend the widget
	 * always uses the product of the page being viewed.
	 */
	protected function add_preview_product_control() {
		$this->add_control(
			'preview_product',
			array(
				'label'       => __( 'Preview product (editor only)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => $this->product_options(),
				'description' => __( 'Pick a product to preview real data while editing. Visitors always see the product of the page they are on.', MWFE_TEXT_DOMAIN ),
			)
		);
	}

	/**
	 * Recent published products as select options.
	 *
	 * @return array<int, string>
	 */
	protected function product_options() {
		$options = array();
		if ( ! MWFE_Helpers::has_woocommerce() ) {
			return $options;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		foreach ( (array) $ids as $id ) {
			$options[ $id ] = get_the_title( $id ) . ' (#' . $id . ')';
		}
		return $options;
	}

	/**
	 * The shared Display Rules section.
	 *
	 * @param bool $with_product_conditions Add WooCommerce product conditions.
	 */
	protected function add_display_rules_section( $with_product_conditions = true ) {
		$this->start_controls_section(
			'mwfe_rules_section',
			array(
				'label' => __( 'Majestic — Display Rules', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);

		$this->add_control(
			'mwfe_rules_heading_devices',
			array(
				'label' => __( 'Devices', MWFE_TEXT_DOMAIN ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		foreach ( array(
			'desktop' => __( 'Hide on desktop', MWFE_TEXT_DOMAIN ),
			'tablet'  => __( 'Hide on tablet', MWFE_TEXT_DOMAIN ),
			'mobile'  => __( 'Hide on mobile', MWFE_TEXT_DOMAIN ),
		) as $device => $label ) {
			$this->add_control(
				'mwfe_hide_' . $device,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
				)
			);
		}

		$this->add_control(
			'mwfe_user_state',
			array(
				'label'   => __( 'Visitors', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'       => __( 'Everyone', MWFE_TEXT_DOMAIN ),
					'logged_in' => __( 'Logged-in customers only', MWFE_TEXT_DOMAIN ),
					'guests'    => __( 'Guests only', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		if ( $with_product_conditions ) {
			$this->add_control(
				'mwfe_rules_heading_products',
				array(
					'label'     => __( 'Products', MWFE_TEXT_DOMAIN ),
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);

			$this->add_control(
				'mwfe_product_scope',
				array(
					'label'   => __( 'Show for', MWFE_TEXT_DOMAIN ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'all',
					'options' => array(
						'all'         => __( 'All products', MWFE_TEXT_DOMAIN ),
						'categories'  => __( 'Only these categories', MWFE_TEXT_DOMAIN ),
						'not_categories' => __( 'All except these categories', MWFE_TEXT_DOMAIN ),
						'tags'        => __( 'Only these tags', MWFE_TEXT_DOMAIN ),
						'products'    => __( 'Only these products', MWFE_TEXT_DOMAIN ),
					),
				)
			);

			$this->add_control(
				'mwfe_rule_categories',
				array(
					'label'     => __( 'Categories', MWFE_TEXT_DOMAIN ),
					'type'      => Controls_Manager::SELECT2,
					'multiple'  => true,
					'options'   => $this->term_options( 'product_cat' ),
					'condition' => array( 'mwfe_product_scope' => array( 'categories', 'not_categories' ) ),
				)
			);

			$this->add_control(
				'mwfe_rule_tags',
				array(
					'label'     => __( 'Tags', MWFE_TEXT_DOMAIN ),
					'type'      => Controls_Manager::SELECT2,
					'multiple'  => true,
					'options'   => $this->term_options( 'product_tag' ),
					'condition' => array( 'mwfe_product_scope' => array( 'tags' ) ),
				)
			);

			$this->add_control(
				'mwfe_rule_products',
				array(
					'label'     => __( 'Products', MWFE_TEXT_DOMAIN ),
					'type'      => Controls_Manager::SELECT2,
					'multiple'  => true,
					'options'   => $this->product_options(),
					'condition' => array( 'mwfe_product_scope' => array( 'products' ) ),
				)
			);

			$this->add_control(
				'mwfe_stock_state',
				array(
					'label'   => __( 'Stock state', MWFE_TEXT_DOMAIN ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'any',
					'options' => array(
						'any'       => __( 'Any', MWFE_TEXT_DOMAIN ),
						'in_stock'  => __( 'In stock only', MWFE_TEXT_DOMAIN ),
						'backorder' => __( 'Hide when on backorder', MWFE_TEXT_DOMAIN ),
						'on_sale'   => __( 'On sale only', MWFE_TEXT_DOMAIN ),
					),
				)
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Term options for a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return array<int, string>
	 */
	protected function term_options( $taxonomy ) {
		$options = array();
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return $options;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->term_id ] = $term->name;
			}
		}
		return $options;
	}

	/* ---------------------------------------------------------------------
	 * Rendering
	 * ------------------------------------------------------------------- */

	/**
	 * Final render entry point: applies display rules, then delegates.
	 */
	final public function render() {
		$settings = $this->get_settings_for_display();

		if ( ! $this->mwfe_should_display( $settings ) ) {
			if ( MWFE_Helpers::is_editor() ) {
				$this->render_editor_placeholder( __( 'Hidden by your Majestic display rules on this page.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}

		$classes = array( 'mwfe-widget', 'mwfe-' . $this->get_name() );
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
			if ( ! empty( $settings[ 'mwfe_hide_' . $device ] ) && 'yes' === $settings[ 'mwfe_hide_' . $device ] ) {
				$classes[] = 'mwfe-hide-' . $device;
			}
		}

		// Buffer the content: when a widget has nothing to show (e.g. the
		// countdown is not running), no empty wrapper is printed at all.
		ob_start();
		$this->mwfe_render_content( $settings );
		$content = ob_get_clean();
		if ( '' === trim( (string) $content ) ) {
			return;
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . MWFE_Stats::view_attr( $this->get_name() ) . '>';
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- widget output, escaped per-field inside mwfe_render_content().
		echo '</div>';
	}

	/**
	 * Widget output. Children implement this.
	 *
	 * @param array $settings Settings for display.
	 */
	abstract protected function mwfe_render_content( $settings );

	/**
	 * Evaluate the server-side display rules.
	 *
	 * @param array $settings Settings for display.
	 * @return bool
	 */
	protected function mwfe_should_display( $settings ) {
		// In the editor everything renders so the merchant can work on it.
		if ( MWFE_Helpers::is_editor() ) {
			return true;
		}

		$user_state = isset( $settings['mwfe_user_state'] ) ? $settings['mwfe_user_state'] : 'all';
		if ( 'logged_in' === $user_state && ! is_user_logged_in() ) {
			return false;
		}
		if ( 'guests' === $user_state && is_user_logged_in() ) {
			return false;
		}

		$scope = isset( $settings['mwfe_product_scope'] ) ? $settings['mwfe_product_scope'] : 'all';
		$stock = isset( $settings['mwfe_stock_state'] ) ? $settings['mwfe_stock_state'] : 'any';

		if ( 'all' !== $scope || 'any' !== $stock ) {
			$product = $this->mwfe_product( $settings );
			if ( ! $product ) {
				return false;
			}
			if ( 'on_sale' === $stock && ! $product->is_on_sale() ) {
				return false;
			}
			if ( 'in_stock' === $stock && ! $product->is_in_stock() ) {
				return false;
			}
			if ( 'backorder' === $stock && $product->is_on_backorder() ) {
				return false;
			}
			if ( 'categories' === $scope ) {
				$wanted = array_map( 'intval', (array) ( $settings['mwfe_rule_categories'] ?? array() ) );
				if ( ! array_intersect( $wanted, $product->get_category_ids() ) ) {
					return false;
				}
			}
			if ( 'not_categories' === $scope ) {
				$wanted = array_map( 'intval', (array) ( $settings['mwfe_rule_categories'] ?? array() ) );
				if ( array_intersect( $wanted, $product->get_category_ids() ) ) {
					return false;
				}
			}
			if ( 'tags' === $scope ) {
				$wanted = array_map( 'intval', (array) ( $settings['mwfe_rule_tags'] ?? array() ) );
				if ( ! array_intersect( $wanted, $product->get_tag_ids() ) ) {
					return false;
				}
			}
			if ( 'products' === $scope ) {
				$wanted = array_map( 'intval', (array) ( $settings['mwfe_rule_products'] ?? array() ) );
				if ( ! in_array( $product->get_id(), $wanted, true ) ) {
					return false;
				}
			}
		}

		/**
		 * Filter whether a Majestic conversion widget displays.
		 * Extension point for the future Premium add-on (schedules, etc.).
		 *
		 * @param bool              $display  Current decision.
		 * @param array             $settings Widget settings.
		 * @param MWFE_Widget_Base  $widget   The widget instance.
		 */
		return (bool) apply_filters( 'mwfe_widget_should_display', true, $settings, $this );
	}

	/**
	 * Resolve the widget's product (honours the editor preview picker).
	 *
	 * @param array $settings Settings for display.
	 * @return \WC_Product|null
	 */
	protected function mwfe_product( $settings ) {
		$preview = isset( $settings['preview_product'] ) ? (int) $settings['preview_product'] : 0;
		return MWFE_Helpers::current_product( $preview );
	}

	/**
	 * Dashed placeholder shown in the editor when there is nothing to render.
	 *
	 * @param string $message Explanation for the merchant.
	 */
	protected function render_editor_placeholder( $message ) {
		echo '<div class="mwfe-editor-placeholder" role="note">';
		echo '<strong>' . esc_html( $this->get_title() ) . '</strong>';
		echo '<span>' . esc_html( $message ) . '</span>';
		echo '</div>';
	}
}
