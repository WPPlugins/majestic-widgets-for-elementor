<?php
/**
 * Sale Countdown Timer widget.
 *
 * Four modes:
 *  - "auto" (the wedge): reads the product's own WooCommerce sale dates —
 *    the merchant types nothing; the countdown appears when a sale is
 *    scheduled and counts to its end.
 *  - "manual": a fixed date chosen in the widget.
 *  - "evergreen": a per-visitor deadline stored in the visitor's browser
 *    (e.g. "ends in 12 hours"), optionally restarting after expiry.
 *  - "shipping" (2.1): a daily order cutoff in the store timezone —
 *    "Order within HH:MM:SS, get it by {day}" — with a delivery offset
 *    that skips the merchant's non-working days.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Sale_Countdown extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-sale-countdown';
	}

	public function get_title() {
		return __( 'Sale Countdown Timer', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-countdown';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'countdown', 'timer', 'sale', 'countdown timer', 'urgency', 'offer', 'shipping', 'delivery', 'cutoff', 'order by' ) );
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
			array( 'label' => __( 'Countdown Timer', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_preview_product_control();

		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Countdown source', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'      => __( 'Automatic — the product’s WooCommerce sale dates (recommended)', MWFE_TEXT_DOMAIN ),
					'manual'    => __( 'Manual date', MWFE_TEXT_DOMAIN ),
					'evergreen' => __( 'Evergreen — per-visitor deadline', MWFE_TEXT_DOMAIN ),
					'shipping'  => __( 'Shipping deadline — daily order cutoff', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'auto_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Automatic mode: set a sale price and an end date on the product (Product data → Sale price dates). The countdown appears on its own while the sale runs — nothing to type here.', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'mode' => 'auto' ),
			)
		);

		$this->add_control(
			'count_to',
			array(
				'label'     => __( 'In automatic mode, count to', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'end',
				'options'   => array(
					'end'   => __( 'The end of the sale', MWFE_TEXT_DOMAIN ),
					'start' => __( 'The start of the sale (teaser)', MWFE_TEXT_DOMAIN ),
				),
				'condition' => array( 'mode' => 'auto' ),
			)
		);

		$this->add_control(
			'manual_date',
			array(
				'label'     => __( 'End date & time', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::DATE_TIME,
				'condition' => array( 'mode' => 'manual' ),
			)
		);

		$this->add_control(
			'evergreen_hours',
			array(
				'label'     => __( 'Deadline per visitor (hours)', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 12,
				'min'       => 1,
				'max'       => 720,
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);

		$this->add_control(
			'evergreen_restart',
			array(
				'label'     => __( 'After the deadline', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'never',
				'options'   => array(
					'never'  => __( 'Stay expired', MWFE_TEXT_DOMAIN ),
					'always' => __( 'Restart a fresh deadline', MWFE_TEXT_DOMAIN ),
				),
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);

		$this->add_control(
			'ship_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Shipping deadline: the countdown runs to your daily order cutoff (store timezone). Orders placed before the cutoff count for that day; the delivery day is the cutoff day plus your offset, counted in working days only. Example: cutoff 16:00, offset 2, weekends off — an order on Friday at 15:00 shows “get it by Tuesday”.', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'mode' => 'shipping' ),
			)
		);

		$this->add_control(
			'ship_cutoff',
			array(
				'label'       => __( 'Daily order cutoff (24h, store time)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '16:00',
				'placeholder' => '16:00',
				'description' => __( 'Format HH:MM, in your store timezone (Settings → General).', MWFE_TEXT_DOMAIN ),
				'condition'   => array( 'mode' => 'shipping' ),
			)
		);

		$this->add_control(
			'ship_days',
			array(
				'label'       => __( 'Delivery offset (days after the order day)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 2,
				'min'         => 0,
				'max'         => 30,
				'description' => __( 'Non-working days below are skipped: the delivery day is pushed to the next working day.', MWFE_TEXT_DOMAIN ),
				'condition'   => array( 'mode' => 'shipping' ),
			)
		);

		$this->add_control(
			'ship_excluded_weekdays',
			array(
				'label'       => __( 'Non-working days (warehouse closed)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'default'     => array( '0', '6' ),
				'options'     => array(
					'1' => __( 'Monday', MWFE_TEXT_DOMAIN ),
					'2' => __( 'Tuesday', MWFE_TEXT_DOMAIN ),
					'3' => __( 'Wednesday', MWFE_TEXT_DOMAIN ),
					'4' => __( 'Thursday', MWFE_TEXT_DOMAIN ),
					'5' => __( 'Friday', MWFE_TEXT_DOMAIN ),
					'6' => __( 'Saturday', MWFE_TEXT_DOMAIN ),
					'0' => __( 'Sunday', MWFE_TEXT_DOMAIN ),
				),
				'description' => __( 'Days when orders are neither dispatched nor delivered. Leave empty if you work 7 days a week.', MWFE_TEXT_DOMAIN ),
				'condition'   => array( 'mode' => 'shipping' ),
			)
		);

		$this->add_control(
			'ship_before',
			array(
				'label'     => __( 'Text before the timer', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Order within', MWFE_TEXT_DOMAIN ),
				'condition' => array( 'mode' => 'shipping' ),
			)
		);

		$this->add_control(
			'ship_after',
			array(
				'label'       => __( 'Text after the timer', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Get it by {day}', MWFE_TEXT_DOMAIN ),
				'description' => __( '{day} is replaced by the delivery day, e.g. “Wednesday 30 December”.', MWFE_TEXT_DOMAIN ),
				'condition'   => array( 'mode' => 'shipping' ),
			)
		);

		$this->add_control(
			'heading_text',
			array(
				'label'   => __( 'Heading (optional)', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Sale ends in', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'display_style',
			array(
				'label'   => __( 'Display', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'boxes',
				'options' => array(
					'boxes'  => __( 'Boxes', MWFE_TEXT_DOMAIN ),
					'inline' => __( 'Inline text (04 : 12 : 36 : 08)', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Unit labels (days, hours…)', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		foreach ( array(
			'label_days'    => array( __( '“Days” label', MWFE_TEXT_DOMAIN ), __( 'Days', MWFE_TEXT_DOMAIN ) ),
			'label_hours'   => array( __( '“Hours” label', MWFE_TEXT_DOMAIN ), __( 'Hours', MWFE_TEXT_DOMAIN ) ),
			'label_minutes' => array( __( '“Minutes” label', MWFE_TEXT_DOMAIN ), __( 'Min', MWFE_TEXT_DOMAIN ) ),
			'label_seconds' => array( __( '“Seconds” label', MWFE_TEXT_DOMAIN ), __( 'Sec', MWFE_TEXT_DOMAIN ) ),
		) as $key => $def ) {
			$this->add_control(
				$key,
				array(
					'label'     => $def[0],
					'type'      => Controls_Manager::TEXT,
					'default'   => $def[1],
					'condition' => array( 'show_labels' => 'yes' ),
				)
			);
		}

		$this->add_control(
			'expired_behavior',
			array(
				'label'   => __( 'When the countdown ends', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'message',
				'options' => array(
					'message' => __( 'Show a message', MWFE_TEXT_DOMAIN ),
					'hide'    => __( 'Hide the widget', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'expired_message',
			array(
				'label'     => __( 'End message', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'This offer has ended.', MWFE_TEXT_DOMAIN ),
				'condition' => array( 'expired_behavior' => 'message' ),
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
				'selectors' => array( '{{WRAPPER}} .mwfe-countdown' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Countdown', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#b91c1c',
				'selectors' => array( '{{WRAPPER}} .mwfe-countdown-heading' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => __( 'Heading typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-countdown-heading',
			)
		);

		$this->add_control(
			'box_background',
			array(
				'label'     => __( 'Box background', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1e1e2f',
				'selectors' => array( '{{WRAPPER}} .mwfe-countdown-unit' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'display_style' => 'boxes' ),
			)
		);

		$this->add_control(
			'number_color',
			array(
				'label'     => __( 'Number color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .mwfe-countdown-value' => 'color: {{VALUE}};',
					'{{WRAPPER}} .mwfe-countdown-inline' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'number_typography',
				'label'    => __( 'Number typography', MWFE_TEXT_DOMAIN ),
				'selector' => '{{WRAPPER}} .mwfe-countdown-value, {{WRAPPER}} .mwfe-countdown-inline',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Label color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .mwfe-countdown-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'box_radius',
			array(
				'label'      => __( 'Box border radius (px)', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 24 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-countdown-unit' => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'display_style' => 'boxes' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Box padding', MWFE_TEXT_DOMAIN ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array( 'top' => '8', 'right' => '10', 'bottom' => '8', 'left' => '10', 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .mwfe-countdown-unit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => array( 'display_style' => 'boxes' ),
			)
		);

		$this->end_controls_section();

		$this->add_display_rules_section( true );
	}

	/**
	 * Compute the shipping deadline for "shipping" mode.
	 *
	 * Rules (store timezone):
	 *  - the target is today's cutoff if it is still ahead, otherwise the
	 *    next day's; a cutoff day that is a non-working day rolls forward
	 *    to the next working day,
	 *  - the delivery day is the cutoff day plus the offset, counted in
	 *    working days only: each step forward lands on a working day
	 *    (offset 2 from a Friday dispatch = Tuesday, weekends excluded),
	 *
	 * @param array    $settings Widget settings.
	 * @param int|null $now      Timestamp (default: now) — a parameter so
	 *                           the computation is testable.
	 * @return array{target:int, delivery:int, delivery_label:string}
	 */
	public static function shipping_deadline( $settings, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$tz  = function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' );

		$cutoff = isset( $settings['ship_cutoff'] ) ? trim( (string) $settings['ship_cutoff'] ) : '16:00';
		if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $cutoff, $m ) ) {
			$m = array( null, '16', '00' );
		}
		$excluded = array();
		foreach ( (array) ( $settings['ship_excluded_weekdays'] ?? array( '0', '6' ) ) as $day ) {
			$day = (int) $day;
			if ( $day >= 0 && $day <= 6 ) {
				$excluded[] = $day;
			}
		}
		$excluded = array_values( array_unique( $excluded ) );
		if ( count( $excluded ) >= 7 ) {
			$excluded = array(); // Excluding every day can never resolve.
		}
		$offset = isset( $settings['ship_days'] ) ? max( 0, (int) $settings['ship_days'] ) : 2;

		$local     = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $tz );
		$candidate = $local->setTime( (int) $m[1], (int) $m[2], 0 );
		if ( $candidate <= $local ) {
			$candidate = $candidate->modify( '+1 day' );
		}
		while ( in_array( (int) $candidate->format( 'w' ), $excluded, true ) ) {
			$candidate = $candidate->modify( '+1 day' );
		}

		$delivery = $candidate;
		for ( $i = 0; $i < $offset; $i++ ) {
			$delivery = $delivery->modify( '+1 day' );
			while ( in_array( (int) $delivery->format( 'w' ), $excluded, true ) ) {
				$delivery = $delivery->modify( '+1 day' );
			}
		}

		$delivery_ts = $delivery->getTimestamp();
		return array(
			'target'         => $candidate->getTimestamp(),
			'delivery'       => $delivery_ts,
			'delivery_label' => function_exists( 'date_i18n' ) ? date_i18n( 'l j F', $delivery_ts ) : $delivery->format( 'l j F' ),
		);
	}

	/**
	 * Resolve the countdown target for the current settings.
	 *
	 * @param array            $settings Settings.
	 * @param \WC_Product|null $product  Product (auto mode).
	 * @return array{target:int|null, evergreen:int, reason:string}
	 */
	public function resolve_target( $settings, $product ) {
		$mode = $settings['mode'] ?? 'auto';

		if ( 'shipping' === $mode ) {
			$info = self::shipping_deadline( $settings );
			return array(
				'target'         => $info['target'],
				'evergreen'      => 0,
				'reason'         => 'shipping',
				'delivery_label' => $info['delivery_label'],
			);
		}

		if ( 'manual' === $mode ) {
			$raw = $settings['manual_date'] ?? '';
			$ts  = $raw ? strtotime( (string) $raw ) : false;
			return array(
				'target'    => $ts ? (int) $ts : null,
				'evergreen' => 0,
				'reason'    => $ts ? 'manual' : 'no-date',
			);
		}

		if ( 'evergreen' === $mode ) {
			$hours = isset( $settings['evergreen_hours'] ) ? max( 1, (int) $settings['evergreen_hours'] ) : 12;
			return array(
				'target'    => null, // Set per-visitor by JS.
				'evergreen' => $hours,
				'reason'    => 'evergreen',
			);
		}

		// Automatic mode: the product's WooCommerce sale dates.
		if ( ! $product ) {
			return array( 'target' => null, 'evergreen' => 0, 'reason' => 'no-product' );
		}
		$window  = MWFE_Helpers::sale_window( $product );
		$countTo = $settings['count_to'] ?? 'end';
		if ( 'start' === $countTo ) {
			if ( ! $window['from'] ) {
				return array( 'target' => null, 'evergreen' => 0, 'reason' => 'no-start-date' );
			}
			return array( 'target' => $window['from'], 'evergreen' => 0, 'reason' => 'sale-start' );
		}
		if ( ! $window['to'] ) {
			return array( 'target' => null, 'evergreen' => 0, 'reason' => 'no-end-date' );
		}
		return array( 'target' => $window['to'], 'evergreen' => 0, 'reason' => 'sale-end' );
	}

	protected function mwfe_render_content( $settings ) {
		$product = $this->mwfe_product( $settings );
		$editor  = MWFE_Helpers::is_editor();
		$info    = $this->resolve_target( $settings, $product );

		if ( 'no-product' === $info['reason'] && ! $editor ) {
			return;
		}
		if ( null === $info['target'] && 0 === $info['evergreen'] ) {
			if ( $editor ) {
				$messages = array(
					'no-product'   => __( 'Pick a preview product (widget settings) or add products to your shop to see the countdown.', MWFE_TEXT_DOMAIN ),
					'no-end-date'  => __( 'This product has no sale end date. Edit the product → Product data → Sale price → schedule an end date, and the countdown will appear automatically.', MWFE_TEXT_DOMAIN ),
					'no-start-date' => __( 'This product has no scheduled sale start date.', MWFE_TEXT_DOMAIN ),
					'no-date'      => __( 'Choose an end date in the widget settings.', MWFE_TEXT_DOMAIN ),
				);
				$this->render_editor_placeholder( $messages[ $info['reason'] ] ?? '' );
			}
			return;
		}

		$now     = time();
		$expired = ( null !== $info['target'] && $info['target'] <= $now );

		if ( $expired && ! $editor ) {
			if ( 'hide' === ( $settings['expired_behavior'] ?? 'message' ) ) {
				return;
			}
			$expired_text = trim( (string) ( $settings['expired_message'] ?? '' ) );
			echo '<div class="mwfe-countdown mwfe-countdown-expired"><span class="mwfe-countdown-message">' . esc_html( '' !== $expired_text ? $expired_text : __( 'This offer has ended.', MWFE_TEXT_DOMAIN ) ) . '</span></div>';
			return;
		}

		// In the editor, an expired countdown still renders (with a demo
		// target) so the merchant can style it.
		$target = $info['target'];
		if ( $editor && ( null === $target || $target <= $now ) && 0 === $info['evergreen'] ) {
			$target = $now + 2 * DAY_IN_SECONDS + 11 * HOUR_IN_SECONDS;
		}

		$style        = $settings['display_style'] ?? 'boxes';
		$show_labels  = MWFE_Helpers::truthy( $settings['show_labels'] ?? 'yes' );
		// Unit labels fall back to the control defaults in code, so the
		// countdown is labelled correctly even with bare settings.
		$label_defaults = array(
			'label_days'    => __( 'Days', MWFE_TEXT_DOMAIN ),
			'label_hours'   => __( 'Hours', MWFE_TEXT_DOMAIN ),
			'label_minutes' => __( 'Min', MWFE_TEXT_DOMAIN ),
			'label_seconds' => __( 'Sec', MWFE_TEXT_DOMAIN ),
		);
		foreach ( $label_defaults as $label_key => $label_default ) {
			if ( ! isset( $settings[ $label_key ] ) || '' === $settings[ $label_key ] ) {
				$settings[ $label_key ] = $label_default;
			}
		}
		$storage_key  = 'mwfe_ev_' . $this->get_id() . '_' . ( $product ? $product->get_id() : '0' );
		$heading      = $settings['heading_text'] ?? '';

		// Shipping mode: its own before/after texts replace the sale heading.
		$is_shipping = 'shipping' === ( $settings['mode'] ?? 'auto' );
		$after_html  = '';
		if ( $is_shipping ) {
			$before = trim( (string) ( $settings['ship_before'] ?? '' ) );
			$heading = '' !== $before ? $before : __( 'Order within', MWFE_TEXT_DOMAIN );
			$after   = trim( (string) ( $settings['ship_after'] ?? '' ) );
			if ( '' === $after ) {
				$after = __( 'Get it by {day}', MWFE_TEXT_DOMAIN );
			}
			$after_text = str_replace( '{day}', $info['delivery_label'] ?? '', $after );
			if ( '' !== trim( $after_text ) ) {
				$after_html = '<span class="mwfe-countdown-after">' . esc_html( $after_text ) . '</span>';
			}
		}

		$attrs = ' data-mwfe-countdown'
			. ' data-target="' . esc_attr( null !== $target ? $target : 0 ) . '"'
			. ' data-evergreen-hours="' . esc_attr( $info['evergreen'] ) . '"'
			. ' data-evergreen-restart="' . esc_attr( $settings['evergreen_restart'] ?? 'never' ) . '"'
			. ' data-storage-key="' . esc_attr( $storage_key ) . '"'
			. ' data-expired-behavior="' . esc_attr( $settings['expired_behavior'] ?? 'message' ) . '"'
			. ' data-expired-message="' . esc_attr( $settings['expired_message'] ?? '' ) . '"';
		?>
		<div class="mwfe-countdown mwfe-countdown-<?php echo esc_attr( $style ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped above. ?> role="timer" aria-label="<?php echo esc_attr( $heading ? $heading : __( 'Sale countdown', MWFE_TEXT_DOMAIN ) ); ?>">
			<?php if ( '' !== $heading ) : ?>
				<span class="mwfe-countdown-heading"><?php echo esc_html( $heading ); ?></span>
			<?php endif; ?>

			<?php if ( 'boxes' === $style ) : ?>
				<span class="mwfe-countdown-units">
					<?php
					foreach ( array( 'days' => 'label_days', 'hours' => 'label_hours', 'minutes' => 'label_minutes', 'seconds' => 'label_seconds' ) as $unit => $label_key ) :
						?>
						<span class="mwfe-countdown-unit">
							<span class="mwfe-countdown-value" data-unit="<?php echo esc_attr( $unit ); ?>">00</span>
							<?php if ( $show_labels ) : ?>
								<span class="mwfe-countdown-label"><?php echo esc_html( $settings[ $label_key ] ?? '' ); ?></span>
							<?php endif; ?>
						</span>
					<?php endforeach; ?>
				</span>
			<?php else : ?>
				<span class="mwfe-countdown-inline">
					<span data-unit="days">00</span><span class="mwfe-countdown-sep">:</span><span data-unit="hours">00</span><span class="mwfe-countdown-sep">:</span><span data-unit="minutes">00</span><span class="mwfe-countdown-sep">:</span><span data-unit="seconds">00</span>
				</span>
				<?php if ( $show_labels ) : ?>
					<span class="mwfe-countdown-inline-labels">
						<?php echo esc_html( ( $settings['label_days'] ?? '' ) . ' · ' . ( $settings['label_hours'] ?? '' ) . ' · ' . ( $settings['label_minutes'] ?? '' ) . ' · ' . ( $settings['label_seconds'] ?? '' ) ); ?>
					</span>
				<?php endif; ?>
			<?php endif; ?>
			<?php echo $after_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html above. ?>
		</div>
		<?php
	}
}
