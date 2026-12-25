<?php
/**
 * Trust & Payment Badges widget.
 *
 * Two reassurance blocks in one widget:
 *  - a repeater of trust items (icon + title + subtitle): secure checkout,
 *    fast shipping, easy returns, support…
 *  - a row of payment marks (Visa, Mastercard, Amex, PayPal, Apple Pay,
 *    Google Pay) rendered as crisp inline SVG badges.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Trust_Badges extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-trust-badges';
	}

	public function get_title() {
		return __( 'Trust & Payment Badges', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-lock';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'trust', 'badges', 'payment', 'visa', 'paypal', 'secure', 'guarantee' ) );
	}

	public function get_style_depends() {
		return array( 'mwfe-frontend' );
	}

	public function get_script_depends() {
		return array();
	}

	/**
	 * Supported payment marks.
	 *
	 * @return array<string, string> Key => label.
	 */
	public static function payment_marks() {
		return array(
			'visa'       => 'Visa',
			'mastercard' => 'Mastercard',
			'amex'       => 'American Express',
			'paypal'     => 'PayPal',
			'applepay'   => 'Apple Pay',
			'gpay'       => 'Google Pay',
		);
	}

	/**
	 * Inline SVG for a payment mark (brand-coloured, text-based badge —
	 * crisp at any size and free of external assets).
	 *
	 * @param string $key Mark key.
	 * @return string SVG markup.
	 */
	public static function payment_svg( $key ) {
		$defs = array(
			'visa'       => array( 'bg' => '#ffffff', 'border' => '#e5e7eb', 'fg' => '#1a1f71', 'label' => 'VISA', 'weight' => '800', 'style' => 'font-style:italic;letter-spacing:1px;' ),
			'mastercard' => array( 'bg' => '#ffffff', 'border' => '#e5e7eb', 'fg' => '#222222', 'label' => '', 'weight' => '700', 'style' => '' ),
			'amex'       => array( 'bg' => '#2e77bc', 'border' => '#2e77bc', 'fg' => '#ffffff', 'label' => 'AMEX', 'weight' => '800', 'style' => 'letter-spacing:1px;' ),
			'paypal'     => array( 'bg' => '#ffffff', 'border' => '#e5e7eb', 'fg' => '#003087', 'label' => 'PayPal', 'weight' => '800', 'style' => 'font-style:italic;' ),
			'applepay'   => array( 'bg' => '#000000', 'border' => '#000000', 'fg' => '#ffffff', 'label' => ' Pay', 'weight' => '600', 'style' => '' ),
			'gpay'       => array( 'bg' => '#ffffff', 'border' => '#e5e7eb', 'fg' => '#3c4043', 'label' => 'G Pay', 'weight' => '600', 'style' => '' ),
		);
		if ( ! isset( $defs[ $key ] ) ) {
			return '';
		}
		$d = $defs[ $key ];

		if ( 'mastercard' === $key ) {
			return '<svg class="mwfe-pay-icon" viewBox="0 0 48 30" role="img" aria-label="Mastercard" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="30" rx="4" fill="#ffffff" stroke="#e5e7eb"/><circle cx="20" cy="15" r="8" fill="#eb001b"/><circle cx="28" cy="15" r="8" fill="#f79e1b" fill-opacity="0.85"/></svg>';
		}
		if ( 'applepay' === $key ) {
			return '<svg class="mwfe-pay-icon" viewBox="0 0 48 30" role="img" aria-label="Apple Pay" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="30" rx="4" fill="#000000"/><path d="M17.6 10.2c.5-.6.8-1.4.7-2.2-.7 0-1.5.4-2 1-.5.6-.9 1.5-.8 2.3.8.1 1.6-.4 2.1-1.1zm.9 1.6c-1.3-.8-2.4-.7-3.2-.7-1.6 0-3.4 1-4.3 2.4-1.8 3.1-.5 7.7 1.3 10.2.9 1.3 1.9 2.7 3.3 2.6 1.3-.1 1.8-.8 3.4-.8s2 .8 3.4.8c1.4 0 2.3-1.3 3.2-2.6.9-1.4 1.3-2.7 1.3-2.8-.1 0-2.6-1-2.7-3.9 0-2.4 2-3.3 2.1-3.4-1.1-1.7-2.9-1.9-3.5-1.9-1.4-.1-2.6.8-3.3.8z" fill="#ffffff" transform="translate(2 2) scale(0.85)"/><text x="24" y="20" font-family="Arial, sans-serif" font-size="11" font-weight="600" fill="#ffffff">Pay</text></svg>';
		}

		$label = esc_html( $d['label'] );
		return '<svg class="mwfe-pay-icon" viewBox="0 0 48 30" role="img" aria-label="' . esc_attr( self::payment_marks()[ $key ] ) . '" xmlns="http://www.w3.org/2000/svg">'
			. '<rect width="48" height="30" rx="4" fill="' . esc_attr( $d['bg'] ) . '" stroke="' . esc_attr( $d['border'] ) . '"/>'
			. '<text x="24" y="19.5" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="9.5" font-weight="' . esc_attr( $d['weight'] ) . '" fill="' . esc_attr( $d['fg'] ) . '" style="' . esc_attr( $d['style'] ) . '">' . $label . '</text>'
			. '</svg>';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_items',
			array( 'label' => __( 'Trust Items', MWFE_TEXT_DOMAIN ) )
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'item_icon',
			array(
				'label'   => __( 'Icon', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::ICONS,
				'default' => array( 'value' => 'fas fa-lock', 'library' => 'fa-solid' ),
			)
		);
		$repeater->add_control(
			'item_title',
			array(
				'label'   => __( 'Title', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Secure checkout', MWFE_TEXT_DOMAIN ),
			)
		);
		$repeater->add_control(
			'item_text',
			array(
				'label'   => __( 'Subtitle (optional)', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'SSL encrypted payment', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => self::default_items(),
				'title_field' => '{{{ item_title }}}',
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'row',
				'options' => array(
					'row'    => __( 'Row', MWFE_TEXT_DOMAIN ),
					'grid'   => __( 'Grid (2 columns)', MWFE_TEXT_DOMAIN ),
					'column' => __( 'Stacked list', MWFE_TEXT_DOMAIN ),
				),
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
				'selectors' => array( '{{WRAPPER}} .mwfe-trust-badges' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Payments ---------------- */
		$this->start_controls_section(
			'section_payments',
			array( 'label' => __( 'Payment Icons', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_control(
			'payments_heading',
			array(
				'label'   => __( 'Heading (optional)', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'We accept', MWFE_TEXT_DOMAIN ),
			)
		);

		foreach ( self::payment_marks() as $key => $label ) {
			$this->add_control(
				'pay_' . $key,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'default'      => in_array( $key, array( 'visa', 'mastercard', 'paypal' ), true ) ? 'yes' : '',
					'return_value' => 'yes',
				)
			);
		}

		$this->add_control(
			'payment_size',
			array(
				'label'      => __( 'Icon width (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 72 ) ),
				'default'    => array( 'size' => 44, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-pay-icon' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Trust Items', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'item_background',
			array(
				'label'     => __( 'Item background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f8fafc',
				'selectors' => array( '{{WRAPPER}} .mwfe-trust-item' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'item_radius',
			array(
				'label'      => __( 'Item border radius (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-trust-item' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-trust-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 48 ) ),
				'default'    => array( 'size' => 22, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-trust-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1e1e2f',
				'selectors' => array( '{{WRAPPER}} .mwfe-trust-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => __( 'Title typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-trust-title',
			)
		);

		$this->add_control(
			'subtitle_color',
			array(
				'label'     => __( 'Subtitle color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#64748b',
				'selectors' => array( '{{WRAPPER}} .mwfe-trust-subtitle' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'subtitle_typography',
				'label'    => __( 'Subtitle typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-trust-subtitle',
			)
		);

		$this->end_controls_section();

		$this->add_display_rules_section( false );
	}

	/**
	 * The sensible default trust items — used as the control default AND
	 * as the render fallback, so the widget looks right the moment it is
	 * dropped in, even with settings saved before defaults existed.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function default_items() {
		return array(
			array(
				'item_icon'  => array( 'value' => 'fas fa-lock', 'library' => 'fa-solid' ),
				'item_title' => __( 'Secure checkout', MWFE_TEXT_DOMAIN ),
				'item_text'  => __( 'SSL encrypted payment', MWFE_TEXT_DOMAIN ),
			),
			array(
				'item_icon'  => array( 'value' => 'fas fa-truck', 'library' => 'fa-solid' ),
				'item_title' => __( 'Fast shipping', MWFE_TEXT_DOMAIN ),
				'item_text'  => __( 'Tracked delivery', MWFE_TEXT_DOMAIN ),
			),
			array(
				'item_icon'  => array( 'value' => 'fas fa-undo', 'library' => 'fa-solid' ),
				'item_title' => __( 'Easy returns', MWFE_TEXT_DOMAIN ),
				'item_text'  => __( '30-day return policy', MWFE_TEXT_DOMAIN ),
			),
		);
	}

	protected function mwfe_render_content( $settings ) {
		$items   = isset( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : self::default_items();
		$layout  = $settings['layout'] ?? 'row';
		$heading = $settings['payments_heading'] ?? '';

		$marks = array();
		foreach ( self::payment_marks() as $key => $label ) {
			// Absent key = never configured: fall back to the control default.
			$value = $settings[ 'pay_' . $key ] ?? ( in_array( $key, array( 'visa', 'mastercard', 'paypal' ), true ) ? 'yes' : '' );
			if ( MWFE_Helpers::truthy( $value ) ) {
				$marks[ $key ] = $label;
			}
		}

		if ( empty( $items ) && empty( $marks ) ) {
			if ( MWFE_Helpers::is_editor() ) {
				$this->render_editor_placeholder( __( 'Add trust items or enable at least one payment icon.', MWFE_TEXT_DOMAIN ) );
			}
			return;
		}
		?>
		<div class="mwfe-trust-badges mwfe-trust-<?php echo esc_attr( $layout ); ?>">
			<?php if ( ! empty( $items ) ) : ?>
				<div class="mwfe-trust-items">
					<?php foreach ( $items as $item ) : ?>
						<div class="mwfe-trust-item">
							<?php if ( ! empty( $item['item_icon']['value'] ) ) : ?>
								<span class="mwfe-trust-icon"><?php \Elementor\Icons_Manager::render_icon( $item['item_icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
							<?php endif; ?>
							<span class="mwfe-trust-text">
								<span class="mwfe-trust-title"><?php echo esc_html( $item['item_title'] ?? '' ); ?></span>
								<?php if ( ! empty( $item['item_text'] ) ) : ?>
									<span class="mwfe-trust-subtitle"><?php echo esc_html( $item['item_text'] ); ?></span>
								<?php endif; ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $marks ) ) : ?>
				<div class="mwfe-payments">
					<?php if ( '' !== $heading ) : ?>
						<span class="mwfe-payments-heading"><?php echo esc_html( $heading ); ?></span>
					<?php endif; ?>
					<span class="mwfe-payments-icons">
						<?php
						foreach ( $marks as $key => $label ) {
							echo self::payment_svg( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from fixed internal definitions.
						}
						?>
					</span>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
