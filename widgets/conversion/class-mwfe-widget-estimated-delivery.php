<?php
/**
 * Estimated Delivery Date widget (new in 2.3).
 *
 * Answers the question every shopper asks before buying — "when will
 * I get it?" — with a date computed from the store's own rules, never
 * typed by hand:
 *
 *  - a daily order cutoff (store timezone): order before it and the
 *    parcel leaves the same working day; order after it (or on a
 *    non-working day) and it leaves the next working day,
 *  - a transit window in working days (e.g. 2–4), counted by stepping
 *    from one working day to the next, skipping the merchant's
 *    non-working weekdays,
 *  - a live countdown to the cutoff while it is still ahead today.
 *
 * The estimate is computed on the server for "right now"; the widget
 * also carries the NEXT promise (the one that becomes true the second
 * the cutoff passes) so the frontend JS can swap to it without a page
 * reload when the countdown reaches zero.
 *
 * This widget is deliberately distinct from the Sale Countdown's
 * "shipping deadline" mode: that one is a countdown timer that
 * mentions a delivery day; this one leads with the delivery DATE
 * itself (single date or range), which is what shoppers scan for.
 *
 * @package MajesticWidgets
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Widget_Estimated_Delivery extends MWFE_Widget_Base {

	public function get_name() {
		return 'mwfe-estimated-delivery';
	}

	public function get_title() {
		return __( 'Estimated Delivery Date', MWFE_TEXT_DOMAIN );
	}

	public function get_icon() {
		return 'eicon-date';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'delivery', 'estimated delivery', 'delivery date', 'shipping', 'get it by', 'arrival', 'cutoff' ) );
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
			array( 'label' => __( 'Estimated Delivery Date', MWFE_TEXT_DOMAIN ) )
		);

		$this->add_control(
			'how_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'How the date is computed: order before the cutoff on a working day and the parcel leaves that day; later, or on a non-working day, it leaves the next working day. The delivery date is the dispatch day plus your transit days, counted in working days only. Everything runs in your store timezone (Settings → General).', MWFE_TEXT_DOMAIN ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'cutoff',
			array(
				'label'       => __( 'Daily order cutoff (24h, store time)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '16:00',
				'placeholder' => '16:00',
				'description' => __( 'Format HH:MM. Orders placed before this time leave the same working day.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'transit_min',
			array(
				'label'   => __( 'Transit time — fastest (working days)', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 2,
				'min'     => 0,
				'max'     => 60,
			)
		);

		$this->add_control(
			'transit_max',
			array(
				'label'       => __( 'Transit time — slowest (working days)', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 4,
				'min'         => 0,
				'max'         => 60,
				'description' => __( 'Set the same value as the fastest time to promise a single date instead of a range.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'excluded_weekdays',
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
				'description' => __( 'Days when parcels neither leave nor arrive. Leave empty if you work 7 days a week.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'show_timer',
			array(
				'label'        => __( 'Show the live countdown to the cutoff', MWFE_TEXT_DOMAIN ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'text_before',
			array(
				'label'       => __( 'Text before the countdown', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Order within', MWFE_TEXT_DOMAIN ),
				'description' => __( 'Shown only while today’s cutoff is still ahead; after the cutoff, the widget shows the delivery promise alone.', MWFE_TEXT_DOMAIN ),
				'condition'   => array( 'show_timer' => 'yes' ),
			)
		);

		$this->add_control(
			'text_single',
			array(
				'label'       => __( 'Promise — single date', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Get it by {date}', MWFE_TEXT_DOMAIN ),
				'description' => __( '{date} is replaced by the estimated delivery date.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'text_range',
			array(
				'label'       => __( 'Promise — date range', MWFE_TEXT_DOMAIN ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Get it between {date_from} and {date_to}', MWFE_TEXT_DOMAIN ),
				'description' => __( '{date_from} and {date_to} are replaced by the fastest and slowest estimated dates.', MWFE_TEXT_DOMAIN ),
			)
		);

		$this->add_control(
			'date_format',
			array(
				'label'   => __( 'Date format', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'l j F',
				'options' => array(
					'l j F' => __( 'Wednesday 30 December', MWFE_TEXT_DOMAIN ),
					'j F'   => __( '30 December', MWFE_TEXT_DOMAIN ),
					'D j M' => __( 'Wed 30 Dec', MWFE_TEXT_DOMAIN ),
				),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', MWFE_TEXT_DOMAIN ),
				'type'    => Controls_Manager::ICONS,
				'default' => array( 'value' => 'fas fa-truck', 'library' => 'fa-solid' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Delivery estimate', MWFE_TEXT_DOMAIN ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1e1e2f',
				'selectors' => array( '{{WRAPPER}} .mwfe-delivery' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .mwfe-delivery',
			)
		);

		$this->add_control(
			'date_color',
			array(
				'label'     => __( 'Date color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-delivery-date' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon color', MWFE_TEXT_DOMAIN ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f46e5',
				'selectors' => array( '{{WRAPPER}} .mwfe-delivery-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		// Store-policy widget: device/visitor rules apply, product rules do not.
		$this->add_display_rules_section( false );
	}

	/* ------------------------------------------------------------------
	 * The estimate
	 * ---------------------------------------------------------------- */

	/**
	 * Normalise the excluded-weekday setting (0 = Sunday … 6 = Saturday).
	 * Excluding all seven days can never resolve, so it degrades to no
	 * exclusions — the same guard as the countdown's shipping mode.
	 *
	 * @param array $settings Widget settings.
	 * @return int[]
	 */
	public static function excluded_weekdays( $settings ) {
		$excluded = array();
		foreach ( (array) ( $settings['excluded_weekdays'] ?? array( '0', '6' ) ) as $day ) {
			$day = (int) $day;
			if ( $day >= 0 && $day <= 6 ) {
				$excluded[] = $day;
			}
		}
		$excluded = array_values( array_unique( $excluded ) );
		return count( $excluded ) >= 7 ? array() : $excluded;
	}

	/**
	 * Add working days to a date: each step forward lands on a working
	 * day (adding 0 keeps the day itself, even if it is non-working —
	 * the dispatch day is always a working day by construction).
	 *
	 * @param \DateTimeImmutable $day      Start day.
	 * @param int                $days     Working days to add.
	 * @param int[]              $excluded Non-working weekdays.
	 * @return \DateTimeImmutable
	 */
	public static function add_working_days( $day, $days, $excluded ) {
		for ( $i = 0; $i < $days; $i++ ) {
			$day = $day->modify( '+1 day' );
			while ( in_array( (int) $day->format( 'w' ), $excluded, true ) ) {
				$day = $day->modify( '+1 day' );
			}
		}
		return $day;
	}

	/**
	 * The full estimate for a moment in time.
	 *
	 * @param array    $settings Widget settings.
	 * @param int|null $now      Timestamp (default: now) — a parameter
	 *                           so the computation is testable.
	 * @return array{target_ts:int, dispatch:int, from_ts:int, to_ts:int, range:bool,
	 *               from_label:string, to_label:string,
	 *               next:array{target_ts:int, from_label:string, to_label:string, range:bool}}
	 */
	public static function estimate( $settings, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$tz  = function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' );

		$cutoff = isset( $settings['cutoff'] ) ? trim( (string) $settings['cutoff'] ) : '16:00';
		if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $cutoff, $m ) ) {
			$m = array( null, '16', '00' );
		}
		$excluded = self::excluded_weekdays( $settings );

		$min = isset( $settings['transit_min'] ) ? max( 0, (int) $settings['transit_min'] ) : 2;
		$max = isset( $settings['transit_max'] ) ? max( 0, (int) $settings['transit_max'] ) : 4;
		if ( $max < $min ) {
			$max = $min;
		}
		// An explicit widget format wins; otherwise the site date format.
		$format = isset( $settings['date_format'] ) && in_array( $settings['date_format'], array( 'l j F', 'j F', 'D j M' ), true )
			? $settings['date_format']
			: (string) get_option( 'date_format', 'F j, Y' );
		if ( '' === trim( $format ) ) {
			$format = 'F j, Y';
		}
		$label = static function ( $ts ) use ( $format ) {
			return function_exists( 'date_i18n' ) ? date_i18n( $format, $ts ) : gmdate( $format, $ts );
		};

		$compute = static function ( $from_now ) use ( $tz, $m, $excluded, $min, $max, $label ) {
			$local     = ( new \DateTimeImmutable( '@' . $from_now ) )->setTimezone( $tz );
			$candidate = $local->setTime( (int) $m[1], (int) $m[2], 0 );
			if ( $candidate <= $local ) {
				$candidate = $candidate->modify( '+1 day' );
			}
			while ( in_array( (int) $candidate->format( 'w' ), $excluded, true ) ) {
				$candidate = $candidate->modify( '+1 day' );
			}
			// The dispatch day is the cutoff's calendar day.
			$dispatch = $candidate->setTime( 0, 0, 0 );
			$from     = self::add_working_days( $dispatch, $min, $excluded );
			$to       = self::add_working_days( $dispatch, $max, $excluded );
			return array(
				'target_ts'  => $candidate->getTimestamp(),
				'dispatch'   => $dispatch->getTimestamp(),
				'from_ts'    => $from->getTimestamp(),
				'to_ts'      => $to->getTimestamp(),
				'range'      => $max > $min,
				'from_label' => $label( $from->getTimestamp() ),
				'to_label'   => $label( $to->getTimestamp() ),
			);
		};

		$current        = $compute( $now );
		$next           = $compute( $current['target_ts'] + 1 );
		$current['next'] = array(
			'target_ts'  => $next['target_ts'],
			'range'      => $next['range'],
			'from_label' => $next['from_label'],
			'to_label'   => $next['to_label'],
		);
		return $current;
	}

	/**
	 * Build the promise sentence for an estimate (or its "next" twin).
	 *
	 * @param array $settings Widget settings.
	 * @param array $est      Estimate array (or its 'next' sub-array).
	 * @return string Plain text with the dates wrapped by the caller.
	 */
	public static function promise_text( $settings, $est ) {
		if ( ! empty( $est['range'] ) ) {
			$template = trim( (string) ( $settings['text_range'] ?? '' ) );
			if ( '' === $template ) {
				$template = __( 'Get it between {date_from} and {date_to}', MWFE_TEXT_DOMAIN );
			}
			return str_replace(
				array( '{date_from}', '{date_to}' ),
				array( $est['from_label'], $est['to_label'] ),
				$template
			);
		}
		$template = trim( (string) ( $settings['text_single'] ?? '' ) );
		if ( '' === $template ) {
			$template = __( 'Get it by {date}', MWFE_TEXT_DOMAIN );
		}
		return str_replace( '{date}', $est['from_label'], $template );
	}

	/**
	 * The promise as HTML: the merchant's template, escaped, with the
	 * date(s) wrapped in the highlightable .mwfe-delivery-date span.
	 *
	 * @param array $settings Widget settings.
	 * @param array $est      Estimate array (or its 'next' sub-array).
	 * @return string
	 */
	public static function promise_html( $settings, $est ) {
		$wrap = static function ( $label ) {
			return '<strong class="mwfe-delivery-date">' . esc_html( $label ) . '</strong>';
		};
		if ( ! empty( $est['range'] ) ) {
			$template = trim( (string) ( $settings['text_range'] ?? '' ) );
			if ( '' === $template ) {
				$template = __( 'Get it between {date_from} and {date_to}', MWFE_TEXT_DOMAIN );
			}
			return str_replace(
				array( '{date_from}', '{date_to}' ),
				array( $wrap( $est['from_label'] ), $wrap( $est['to_label'] ) ),
				esc_html( $template )
			);
		}
		$template = trim( (string) ( $settings['text_single'] ?? '' ) );
		if ( '' === $template ) {
			$template = __( 'Get it by {date}', MWFE_TEXT_DOMAIN );
		}
		return str_replace( '{date}', $wrap( $est['from_label'] ), esc_html( $template ) );
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------------- */

	protected function mwfe_render_content( $settings ) {
		$est         = self::estimate( $settings );
		$show_timer  = MWFE_Helpers::truthy( $settings['show_timer'] ?? 'yes' );
		$before      = trim( (string) ( $settings['text_before'] ?? '' ) );
		if ( '' === $before ) {
			$before = __( 'Order within', MWFE_TEXT_DOMAIN );
		}
		$promise     = self::promise_html( $settings, $est );
		$next        = $est['next'];
		$next_text   = self::promise_text( $settings, $next );
		?>
		<div class="mwfe-delivery mwfe-delivery-card" data-mwfe-delivery
			data-target="<?php echo esc_attr( $est['target_ts'] ); ?>"
			data-next-target="<?php echo esc_attr( $next['target_ts'] ); ?>"
			data-next-promise="<?php echo esc_attr( $next_text ); ?>">
			<?php if ( ! empty( $settings['icon']['value'] ) ) : ?>
				<span class="mwfe-delivery-icon"><?php \Elementor\Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
			<?php endif; ?>
			<span class="mwfe-delivery-lines">
				<?php if ( $show_timer ) : ?>
					<span class="mwfe-delivery-order">
						<?php echo esc_html( $before ); ?>
						<strong class="mwfe-delivery-timer" data-mwfe-delivery-timer>--:--:--</strong>
					</span>
				<?php endif; ?>
				<span class="mwfe-delivery-promise" data-mwfe-delivery-promise><?php echo $promise; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escaped and dates wrapped in promise_html(). ?></span>
			</span>
		</div>
		<?php
	}
}
