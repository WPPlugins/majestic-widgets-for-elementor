<?php
/**
 * Free Shipping Progress Bar widget (new in 2.1).
 *
 * Shows the shopper how close their cart is to free shipping:
 * "You're €12.00 away from free shipping" with a progress bar that fills
 * as the cart grows, and a celebration message once the threshold is hit.
 *
 * The threshold comes, in order:
 *  1. Automatic (default): the LOWEST "minimum order amount" among the
 *     store's Free Shipping methods (WooCommerce → Settings → Shipping) —
 *     the easiest threshold a shopper can actually reach.
 *  2. Manual: the value typed in the widget, which also serves as the
 *     fallback when no free-shipping method sets a minimum.
 *
 * If neither yields a threshold, the widget renders nothing on the
 * frontend (an honest empty state in the editor explains why). The bar
 * updates live, without a page reload, whenever WooCommerce reports a
 * cart change: the frontend JS asks the site's own WC-AJAX endpoint for
 * the new cart total and re-renders the message and the bar.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Free_Shipping extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-free-shipping';
	}

	public function get_title() {
		return __( 'Free Shipping Progress Bar', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-cart-solid';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'free shipping', 'shipping', 'progress bar', 'cart', 'threshold' ) );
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
			array( 'label' => __( 'Free Shipping Bar', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_control(
			'cart_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'This widget reads the visitor’s cart — it does not use the page’s product. It works best on the cart page, the shop, or a product page. The bar updates live as the cart changes.', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'threshold_mode',
			array(
				'label'   => __( 'Free shipping threshold', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'   => __( 'Automatic — from your WooCommerce shipping settings (recommended)', MWFE_TEXT_DOMAIN ),
					'manual' => __( 'Manual value', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'auto_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Automatic mode reads the lowest “minimum order amount” among your Free Shipping methods (WooCommerce → Settings → Shipping → zone → Free shipping). If none of your free-shipping methods sets a minimum, the manual value below is used instead — if that is empty too, the widget stays hidden rather than guessing a number.', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'threshold_mode' => 'auto' ),
			)
		);

		$this->add_control(
			'manual_threshold',
			array(
				'label'       => __( 'Threshold (your store currency)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 50,
				'min'         => 0,
				'step'        => 1,
				'description' => __( 'In Automatic mode this is only a fallback, used when no Free Shipping method in your shipping zones sets a minimum order amount.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'message_progress',
			array(
				'label'       => __( 'Message while progressing', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'You’re {amount} away from free shipping', MWFE_TEXT_DOMAIN ),
				'description' => __( 'Placeholders: {amount} = amount left to reach free shipping, {total} = current cart total, {threshold} = the free-shipping threshold.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'message_reached',
			array(
				'label'   => __( 'Message once reached', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'You’ve unlocked free shipping!', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'show_bar',
			array(
				'label'        => __( 'Progress bar', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'hide_when_empty',
			array(
				'label'        => __( 'Hide while the cart is empty', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Recommended: an empty cart shows no bar. Turn off to show the full amount still needed.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Bar & message', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Message color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1e1e2f',
				'selectors' => array( '{{WRAPPER}} .mwfe-shipbar-message' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'label'    => __( 'Message typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-shipbar-message',
			)
		);

		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Bar fill color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-shipbar-fill' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_track_color',
			array(
				'label'     => __( 'Bar track color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e0e7ff',
				'selectors' => array( '{{WRAPPER}} .mwfe-shipbar-track' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_height',
			array(
				'label'      => __( 'Bar height (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 24 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-shipbar-track' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'alignment',
			array(
				'label'     => __( 'Message alignment', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', MWFE_TEXT_DOMAIN ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', MWFE_TEXT_DOMAIN ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', MWFE_TEXT_DOMAIN ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .mwfe-shipbar' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		// Cart-based widget: device/visitor rules apply, product rules do not.
		$this->add_display_rules_section( false );
	}

	/* ------------------------------------------------------------------
	 * Threshold resolution
	 * ---------------------------------------------------------------- */

	/**
	 * Read a shipping method's minimum amount, tolerating the several
	 * shapes WooCommerce has used for it across versions.
	 *
	 * @param mixed $method Shipping method (object or array).
	 * @return float
	 */
	public static function method_min_amount( $method ) {
		if ( is_object( $method ) ) {
			if ( isset( $method->min_amount ) && is_numeric( $method->min_amount ) ) {
				return (float) $method->min_amount;
			}
			if ( method_exists( $method, 'get_option' ) ) {
				$value = $method->get_option( 'min_amount' );
				if ( is_numeric( $value ) ) {
					return (float) $value;
				}
			}
			if ( isset( $method->instance_settings['min_amount'] ) && is_numeric( $method->instance_settings['min_amount'] ) ) {
				return (float) $method->instance_settings['min_amount'];
			}
			return 0.0;
		}
		if ( is_array( $method ) && isset( $method['min_amount'] ) && is_numeric( $method['min_amount'] ) ) {
			return (float) $method['min_amount'];
		}
		return 0.0;
	}

	/**
	 * A shipping method's id ('free_shipping', 'flat_rate', …).
	 *
	 * @param mixed $method Shipping method.
	 * @return string
	 */
	public static function method_id( $method ) {
		if ( is_object( $method ) ) {
			if ( isset( $method->id ) ) {
				return (string) $method->id;
			}
			if ( isset( $method->method_id ) ) {
				return (string) $method->method_id;
			}
			return '';
		}
		if ( is_array( $method ) && isset( $method['id'] ) ) {
			return (string) $method['id'];
		}
		return '';
	}

	/**
	 * The lowest free-shipping minimum across every shipping zone
	 * (including the "rest of the world" zone 0), or null when no
	 * free-shipping method sets a minimum.
	 *
	 * @return float|null
	 */
	public static function woo_free_shipping_threshold() {
		if ( ! MWFE_Helpers::has_woocommerce() || ! class_exists( 'WC_Shipping_Zones' ) ) {
			return null;
		}
		$zone_ids = array( 0 );
		$zones    = \WC_Shipping_Zones::get_zones();
		if ( is_array( $zones ) ) {
			foreach ( $zones as $zone_data ) {
				if ( isset( $zone_data['zone_id'] ) ) {
					$zone_ids[] = (int) $zone_data['zone_id'];
				} elseif ( isset( $zone_data['id'] ) ) {
					$zone_ids[] = (int) $zone_data['id'];
				}
			}
		}
		$found = array();
		foreach ( array_unique( $zone_ids ) as $zone_id ) {
			$zone = \WC_Shipping_Zones::get_zone_by( 'by_zone_id', $zone_id );
			if ( ! $zone && class_exists( 'WC_Shipping_Zone' ) ) {
				$zone = new \WC_Shipping_Zone( $zone_id );
			}
			if ( ! $zone || ! method_exists( $zone, 'get_shipping_methods' ) ) {
				continue;
			}
			foreach ( (array) $zone->get_shipping_methods() as $method ) {
				if ( 'free_shipping' !== self::method_id( $method ) ) {
					continue;
				}
				$min = self::method_min_amount( $method );
				if ( $min > 0 ) {
					$found[] = $min;
				}
			}
		}
		return $found ? min( $found ) : null;
	}

	/**
	 * Resolve the effective threshold for the given settings.
	 *
	 * @param array $settings Widget settings.
	 * @return array{threshold:float, source:string} source: 'auto'|'manual'|'none'.
	 */
	public function resolve_threshold( $settings ) {
		$manual = isset( $settings['manual_threshold'] ) ? (float) $settings['manual_threshold'] : 0.0;
		$mode   = $settings['threshold_mode'] ?? 'auto';

		if ( 'manual' === $mode ) {
			return array(
				'threshold' => $manual,
				'source'    => $manual > 0 ? 'manual' : 'none',
			);
		}
		$auto = self::woo_free_shipping_threshold();
		if ( null !== $auto && $auto > 0 ) {
			return array( 'threshold' => $auto, 'source' => 'auto' );
		}
		// Honest fallback: the merchant's manual value, or nothing.
		return array(
			'threshold' => $manual,
			'source'    => $manual > 0 ? 'manual' : 'none',
		);
	}

	/**
	 * Progress math for a cart total against a threshold.
	 *
	 * @param float $total     Cart total.
	 * @param float $threshold Free-shipping threshold.
	 * @return array{percent:int, remaining:float, reached:bool}
	 */
	public static function progress( $total, $threshold ) {
		$total     = max( 0.0, (float) $total );
		$threshold = max( 0.0, (float) $threshold );
		if ( $threshold <= 0 ) {
			return array( 'percent' => 0, 'remaining' => 0.0, 'reached' => false );
		}
		$reached = $total >= $threshold;
		return array(
			'percent'   => $reached ? 100 : (int) floor( $total / $threshold * 100 ),
			'remaining' => $reached ? 0.0 : round( $threshold - $total, 2 ),
			'reached'   => $reached,
		);
	}

	/**
	 * Format a message template with the live numbers.
	 *
	 * @param string $template Message with {amount}/{total}/{threshold}.
	 * @param float  $total    Cart total.
	 * @param float  $threshold Threshold.
	 * @return string
	 */
	public static function format_message( $template, $total, $threshold ) {
		$progress = self::progress( $total, $threshold );
		$price    = static function ( $amount ) {
			return function_exists( 'wc_price' ) ? wp_strip_all_tags( wc_price( $amount ) ) : number_format( (float) $amount, 2 );
		};
		return str_replace(
			array( '{amount}', '{total}', '{threshold}' ),
			array( $price( $progress['remaining'] ), $price( $total ), $price( $threshold ) ),
			(string) $template
		);
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------------- */

	protected function mwfe_render_content( $settings ) {
		$editor = MWFE_Helpers::is_editor();
		$info   = $this->resolve_threshold( $settings );
		$total  = MWFE_Helpers::cart_total();

		if ( $editor ) {
			if ( 'none' === $info['source'] ) {
				$this->render_editor_placeholder( __( 'No free-shipping threshold found. Either set a minimum order amount on a Free Shipping method (WooCommerce → Settings → Shipping), or switch this widget to “Manual value” and type the threshold. On your store the widget stays hidden until a threshold exists — it never guesses a number.', MWFE_TEXT_DOMAIN ) );
				return;
			}
			if ( null === $total ) {
				// No cart in the editor: demonstrate with a 60%-full cart.
				$total = round( $info['threshold'] * 0.6, 2 );
				echo '<div class="mwfe-editor-note">' . esc_html__( 'Preview: the bar with a cart at 60% of the threshold. Visitors see their own cart, updated live.', MWFE_TEXT_DOMAIN ) . '</div>';
			}
		} else {
			if ( 'none' === $info['source'] || null === $total ) {
				return;
			}
			if ( $total <= 0 && MWFE_Helpers::truthy( $settings['hide_when_empty'] ?? 'yes' ) ) {
				return;
			}
		}

		$threshold = $info['threshold'];
		$progress  = self::progress( $total, $threshold );

		$msg_progress = trim( (string) ( $settings['message_progress'] ?? '' ) );
		if ( '' === $msg_progress ) {
			$msg_progress = __( 'You’re {amount} away from free shipping', MWFE_TEXT_DOMAIN );
		}
		$msg_reached = trim( (string) ( $settings['message_reached'] ?? '' ) );
		if ( '' === $msg_reached ) {
			$msg_reached = __( 'You’ve unlocked free shipping!', MWFE_TEXT_DOMAIN );
		}
		$message = $progress['reached']
			? self::format_message( $msg_reached, $total, $threshold )
			: self::format_message( $msg_progress, $total, $threshold );

		$show_bar = MWFE_Helpers::truthy( $settings['show_bar'] ?? 'yes' );
		?>
		<div class="mwfe-shipbar<?php echo $progress['reached'] ? ' mwfe-shipbar-reached' : ''; ?>"
			data-mwfe-shipbar
			data-threshold="<?php echo esc_attr( $threshold ); ?>"
			data-hide-empty="<?php echo MWFE_Helpers::truthy( $settings['hide_when_empty'] ?? 'yes' ) ? '1' : '0'; ?>"
			data-msg-progress="<?php echo esc_attr( $msg_progress ); ?>"
			data-msg-reached="<?php echo esc_attr( $msg_reached ); ?>">
			<span class="mwfe-shipbar-message"><?php echo esc_html( $message ); ?></span>
			<?php if ( $show_bar ) : ?>
				<span class="mwfe-shipbar-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $progress['percent'] ); ?>" aria-label="<?php esc_attr_e( 'Progress toward free shipping', MWFE_TEXT_DOMAIN ); ?>">
					<span class="mwfe-shipbar-fill" style="width: <?php echo esc_attr( $progress['percent'] ); ?>%;"></span>
				</span>
			<?php endif; ?>
		</div>
		<?php
	}
}
