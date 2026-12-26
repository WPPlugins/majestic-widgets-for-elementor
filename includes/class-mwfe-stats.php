<?php
/**
 * Engagement counters — the "proof it works" layer (new in 2.1).
 *
 * Counts, per conversion widget, how often shoppers actually SEE a widget
 * (view) and how often they act on it (click: the sticky bar's add-to-cart
 * button, the Buy Now button). Views are beaconed by the frontend JS only
 * when a widget really enters the viewport; clicks are beaconed on the
 * click itself.
 *
 * Privacy by design:
 *  - counts live in ONE option in the site's own database (`mwfe_stats`),
 *    bucketed by month (kept 13 months, then pruned),
 *  - nothing is ever sent off the site — there is no external call, no
 *    telemetry endpoint, no identifier: the beacon goes to the site's own
 *    admin-ajax, carries only a widget key and a type, and the server
 *    stores an integer,
 *  - shop managers are not counted (their own testing would skew the
 *    numbers), and neither is the Elementor editor.
 *
 * Counts are engagement signals, not analytics-grade measurement — the
 * dashboard labels them exactly that way.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Stats {

	const OPTION = 'mwfe_stats';

	/**
	 * Event types we count.
	 *
	 * @var string[]
	 */
	const TYPES = array( 'views', 'clicks' );

	/**
	 * Buffered events for this request: widget => type => count.
	 *
	 * @var array<string, array<string, int>>
	 */
	private static $pending = array();

	/**
	 * Whether the shutdown flush has been hooked already.
	 *
	 * @var bool
	 */
	private static $flush_hooked = false;

	/**
	 * Test seam: fixed "now" timestamp (null = real time).
	 *
	 * @var int|null
	 */
	public static $now_override = null;

	/**
	 * Current timestamp.
	 *
	 * @return int
	 */
	public static function now() {
		return null !== self::$now_override ? (int) self::$now_override : time();
	}

	/**
	 * Month bucket key for a timestamp.
	 *
	 * @param int|null $ts Timestamp (default: now).
	 * @return string e.g. "2026-12".
	 */
	public static function month_key( $ts = null ) {
		return gmdate( 'Y-m', null === $ts ? self::now() : (int) $ts );
	}

	/**
	 * Widget keys that may be counted (the conversion registry).
	 *
	 * @return string[]
	 */
	public static function trackable_widgets() {
		return array_keys( MWFE_Widget_Manager::conversion_widgets() );
	}

	/**
	 * May this request carry tracking attributes / be counted?
	 * No in the Elementor editor, and not for shop managers.
	 *
	 * @return bool
	 */
	public static function tracking_allowed() {
		if ( MWFE_Helpers::is_editor() ) {
			return false;
		}
		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * The view-tracking attribute for a widget wrapper ('' when not allowed).
	 *
	 * @param string $widget_key Widget key (== Elementor widget name).
	 * @return string
	 */
	public static function view_attr( $widget_key ) {
		if ( ! self::tracking_allowed() || ! in_array( $widget_key, self::trackable_widgets(), true ) ) {
			return '';
		}
		return ' data-mwfe-stat-view="' . esc_attr( $widget_key ) . '"';
	}

	/**
	 * The click-tracking attribute for an actionable element.
	 *
	 * @param string $widget_key Widget key.
	 * @return string
	 */
	public static function click_attr( $widget_key ) {
		if ( ! self::tracking_allowed() || ! in_array( $widget_key, self::trackable_widgets(), true ) ) {
			return '';
		}
		return ' data-mwfe-stat-click="' . esc_attr( $widget_key ) . '"';
	}

	/**
	 * Record one event (buffered, written once on shutdown).
	 *
	 * Unknown widgets/types are ignored — the counters only ever contain
	 * the registry's widgets and the two known types.
	 *
	 * @param string $widget Widget key.
	 * @param string $type   'views' or 'clicks'.
	 * @return bool Whether the event was accepted.
	 */
	public static function record( $widget, $type ) {
		$widget = sanitize_key( (string) $widget );
		$type   = (string) $type;
		if ( ! in_array( $widget, self::trackable_widgets(), true ) || ! in_array( $type, self::TYPES, true ) ) {
			return false;
		}
		if ( ! isset( self::$pending[ $widget ][ $type ] ) ) {
			self::$pending[ $widget ][ $type ] = 0;
		}
		self::$pending[ $widget ][ $type ]++;

		if ( ! self::$flush_hooked ) {
			self::$flush_hooked = true;
			add_action( 'shutdown', array( __CLASS__, 'flush' ) );
		}
		return true;
	}

	/**
	 * Persist buffered events into the monthly buckets. Public so the
	 * AJAX endpoint (and tests) can flush deterministically.
	 */
	public static function flush() {
		if ( empty( self::$pending ) ) {
			return;
		}
		$all   = get_option( self::OPTION, array() );
		if ( ! is_array( $all ) ) {
			$all = array();
		}
		$month = self::month_key();
		if ( ! isset( $all[ $month ] ) || ! is_array( $all[ $month ] ) ) {
			$all[ $month ] = array();
		}
		foreach ( self::$pending as $widget => $types ) {
			foreach ( $types as $type => $count ) {
				$current = isset( $all[ $month ][ $widget ][ $type ] ) ? (int) $all[ $month ][ $widget ][ $type ] : 0;
				$all[ $month ][ $widget ][ $type ] = $current + (int) $count;
			}
		}
		self::$pending = array();
		update_option( self::OPTION, self::prune( $all ) );
	}

	/**
	 * Drop month buckets older than 13 months.
	 *
	 * @param array $all All buckets.
	 * @return array
	 */
	public static function prune( $all ) {
		$keys = array_keys( $all );
		sort( $keys, SORT_STRING );
		while ( count( $keys ) > 13 ) {
			$oldest = array_shift( $keys );
			unset( $all[ $oldest ] );
		}
		return $all;
	}

	/**
	 * One month of counters, zero-filled for every widget and type.
	 *
	 * @param string|null $month 'Y-m' (default: current month).
	 * @return array<string, array{views:int, clicks:int}>
	 */
	public static function month( $month = null ) {
		$month = null === $month ? self::month_key() : (string) $month;
		$all   = get_option( self::OPTION, array() );
		$raw   = ( is_array( $all ) && isset( $all[ $month ] ) && is_array( $all[ $month ] ) ) ? $all[ $month ] : array();
		$out   = array();
		foreach ( self::trackable_widgets() as $widget ) {
			$out[ $widget ] = array(
				'views'  => isset( $raw[ $widget ]['views'] ) ? (int) $raw[ $widget ]['views'] : 0,
				'clicks' => isset( $raw[ $widget ]['clicks'] ) ? (int) $raw[ $widget ]['clicks'] : 0,
			);
		}
		return $out;
	}

	/**
	 * Totals for one month.
	 *
	 * @param string|null $month 'Y-m' (default: current month).
	 * @return array{views:int, clicks:int}
	 */
	public static function month_totals( $month = null ) {
		$totals = array( 'views' => 0, 'clicks' => 0 );
		foreach ( self::month( $month ) as $row ) {
			$totals['views']  += $row['views'];
			$totals['clicks'] += $row['clicks'];
		}
		return $totals;
	}

	/**
	 * Public beacon endpoint (wp_ajax_mwfe_track, logged-in and guests).
	 *
	 * Accepts only a whitelisted widget + type. A short per-visitor
	 * throttle keeps a beacon flood from inflating the numbers; the
	 * response never reveals anything and stores nothing but an integer.
	 */
	public static function ajax_track() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public counter beacon: no nonce by design (it must work for guests and cached pages); it accepts only a whitelisted widget+type and stores an integer.
		$widget = isset( $_POST['widget'] ) ? sanitize_key( wp_unslash( $_POST['widget'] ) ) : '';
		$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! in_array( $widget, self::trackable_widgets(), true ) || ! in_array( $type, self::TYPES, true ) ) {
			wp_send_json_error( array( 'message' => 'unknown event' ), 400 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- hashed immediately, never stored or displayed.
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
		$guard = 'mwfe_tr_' . md5( $ip . '|' . $widget . '|' . $type );
		if ( 'views' === $type ) {
			if ( get_transient( $guard ) ) {
				wp_send_json_success( array( 'counted' => false ) );
			}
			set_transient( $guard, 1, 30 );
		}

		self::record( $widget, $type );
		self::flush();
		wp_send_json_success( array( 'counted' => true ) );
	}
}
