<?php
/**
 * Anonymous usage sharing — strictly OPT-IN (new in 2.2).
 *
 * Why this exists: with ~10 active installs and no signal at all, every
 * product decision for Majestic was a guess. This class is the opt-in
 * counterpart of the WooShark plugins' usage module: same endpoint,
 * same payload discipline — but where the SharkDropship plugins are
 * default-on with a notice (their admins are told and can switch off),
 * Majestic asks first. Until the admin explicitly says yes:
 *
 *  - no cron event is scheduled,
 *  - no install id is generated,
 *  - no network call is ever made. A refusal is stored once and the
 *    code below simply never runs.
 *
 * When the admin opts in, ONE report per week (WP-Cron) goes to the
 * SharkDropship activation service (POST /api/stats/plugin-ping, the
 * same endpoint the sister plugins use). The payload is — and only is:
 *   - install_id     : a random id generated at opt-in time, kept in
 *                      this plugin's options. It identifies this
 *                      installation, never a person: no name, no
 *                      email, no user id, no site address or hostname,
 *                      and the server stores no IP.
 *   - plugin         : 'majestic'.
 *   - version        : this plugin's version.
 *   - wp_version     : the site's WordPress version.
 *   - wc_version     : the site's WooCommerce version ('' if absent).
 *   - widgets_enabled: how many of the conversion widgets are on.
 *   - widgets        : which widget keys are on (our own widget names,
 *                      e.g. 'mwfe-sticky-add-to-cart' — product signal,
 *                      never store content).
 *
 * Guarantees:
 *  - At most one ping per week; fully silent on failure (a failed
 *    request changes nothing, shows nothing; 5-second timeout inside
 *    WP-Cron).
 *  - Switching off stops future pings immediately and unschedules
 *    the cron event; deactivation unschedules it too.
 *  - The dashboard card states exactly what is sent, in the same
 *    words the readme uses (see MWFE_Telemetry::describe_payload()).
 *
 * Server note: the activation service currently accepts plugin values
 * 'aliexpress', 'amazon' and 'all-in-one' only — 'majestic' must be
 * added to VALID_PLUGIN_PRODUCTS in src/stats.js before these pings
 * are recorded (a ready-made patch ships with the 2.2 release pack).
 * Until then the endpoint answers 400 and this class stays silent,
 * exactly as designed.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Telemetry {

	const OPTION = 'mwfe_telemetry';

	const CRON_HOOK = 'mwfe_telemetry_weekly';

	const ENDPOINT = 'https://wooshark-activation-production.up.railway.app/api/stats/plugin-ping';

	/**
	 * App key sent in the X-API-Key header — the same key the
	 * SharkDropship plugins and Chrome extensions already ship. It
	 * identifies the SharkDropship app family; it is NOT a user
	 * credential and protects no data.
	 */
	const API_KEY = '8cb98394378b9fb146cebcfb5effe0fad094035f64febcf4b6f4262b9a8cc6c9';

	/**
	 * Wire the cron callback. Constructed once by MWFE_Plugin on every
	 * load (WP-Cron runs outside wp-admin, so this cannot live in the
	 * admin class).
	 */
	public function __construct() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'send_ping' ) );
		add_action( 'init', array( __CLASS__, 'maybe_reschedule' ) );
	}

	/* ------------------------------------------------------------------
	 * State
	 * ---------------------------------------------------------------- */

	/**
	 * Stored state, with defaults. 'consent' is 'unset' until the admin
	 * answers the dashboard card / wizard question.
	 *
	 * @return array{consent:string, install_id:string, opted_in_at:int, last_ping:int, last_ok:bool}
	 */
	public static function state() {
		$raw = get_option( self::OPTION, array() );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		return array_merge(
			array(
				'consent'     => 'unset',
				'install_id'  => '',
				'opted_in_at' => 0,
				'last_ping'   => 0,
				'last_ok'     => false,
			),
			$raw
		);
	}

	/**
	 * Current consent: 'unset', 'yes' or 'no'.
	 *
	 * @return string
	 */
	public static function consent() {
		$consent = (string) self::state()['consent'];
		return in_array( $consent, array( 'unset', 'yes', 'no' ), true ) ? $consent : 'unset';
	}

	/**
	 * Whether reports may be sent right now.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === self::consent();
	}

	/**
	 * Record the admin's answer.
	 *
	 * Opting in generates the install id (never before), schedules the
	 * weekly event and sends a first report immediately, so the choice
	 * takes effect at once. Opting out unschedules the event; the
	 * stored id is kept so a later opt-in keeps the same identity.
	 *
	 * @param bool $enabled The admin's answer.
	 */
	public static function set_consent( $enabled ) {
		$state            = self::state();
		$state['consent'] = $enabled ? 'yes' : 'no';
		if ( $enabled ) {
			if ( empty( $state['install_id'] ) ) {
				$state['install_id'] = self::generate_install_id();
			}
			if ( empty( $state['opted_in_at'] ) ) {
				$state['opted_in_at'] = time();
			}
		}
		update_option( self::OPTION, $state );

		if ( $enabled ) {
			self::schedule();
			self::send_ping();
		} else {
			self::unschedule();
		}
	}

	/**
	 * The random installation id (32 alphanumerics, matching the
	 * server's accepted format).
	 *
	 * @return string
	 */
	private static function generate_install_id() {
		if ( function_exists( 'wp_generate_password' ) ) {
			return wp_generate_password( 32, false, false );
		}
		// Fallback for exotic contexts: still random, still anonymous.
		return substr( bin2hex( random_bytes( 16 ) ), 0, 32 );
	}

	/* ------------------------------------------------------------------
	 * Scheduling
	 * ---------------------------------------------------------------- */

	/**
	 * Schedule the weekly event (first run in about an hour).
	 */
	public static function schedule() {
		if ( ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_schedule_event' ) ) {
			return;
		}
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', self::CRON_HOOK );
		}
	}

	/**
	 * Unschedule the weekly event, if any.
	 */
	public static function unschedule() {
		if ( ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_unschedule_event' ) ) {
			return;
		}
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
	}

	/**
	 * Self-healing: if consent is on but the event vanished (cron
	 * reset, migration), put it back. Cheap check on every init.
	 */
	public static function maybe_reschedule() {
		if ( self::is_enabled() ) {
			self::schedule();
		}
	}

	/**
	 * Deactivation: stop the clock. Consent itself is kept in the
	 * option, so a reactivation resumes exactly where the admin left
	 * it — and uninstall.php removes the option entirely.
	 */
	public static function on_deactivation() {
		self::unschedule();
	}

	/* ------------------------------------------------------------------
	 * The report
	 * ---------------------------------------------------------------- */

	/**
	 * The exact payload of one report — nothing else is ever sent.
	 * Public so the tests (and any future dashboard preview) can show
	 * precisely what leaves the site.
	 *
	 * @return array<string, mixed>
	 */
	public static function payload() {
		$enabled = array();
		foreach ( array_keys( MWFE_Widget_Manager::conversion_widgets() ) as $key ) {
			if ( MWFE_Widget_Manager::is_enabled( $key ) ) {
				$enabled[] = $key;
			}
		}
		return array(
			'install_id'      => (string) self::state()['install_id'],
			'plugin'          => 'majestic',
			'version'         => MWFE_VERSION,
			'wp_version'      => function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : '',
			'wc_version'      => defined( 'WC_VERSION' ) ? (string) WC_VERSION : '',
			'widgets_enabled' => count( $enabled ),
			'widgets'         => $enabled,
		);
	}

	/**
	 * Human-readable list of what a report contains — the single
	 * source of the sentence the dashboard card and the readme share.
	 *
	 * @return string
	 */
	public static function describe_payload() {
		return __( 'the plugin version, your WordPress and WooCommerce versions, and which of the nine widgets are switched on', MWFE_TEXT_DOMAIN );
	}

	/**
	 * Send one report now. No-ops unless the admin opted in. Silent on
	 * every failure; records only when it last ran and whether the
	 * service accepted it.
	 *
	 * @return bool Whether a report was sent and accepted.
	 */
	public static function send_ping() {
		if ( ! self::is_enabled() || ! function_exists( 'wp_remote_post' ) ) {
			return false;
		}
		$state = self::state();
		if ( empty( $state['install_id'] ) ) {
			$state['install_id'] = self::generate_install_id();
			update_option( self::OPTION, $state );
		}

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 5,
				'headers' => array(
					'Content-Type' => 'application/json',
					'X-API-Key'    => self::API_KEY,
				),
				'body'    => wp_json_encode( self::payload() ),
			)
		);

		$ok = false;
		if ( ! is_wp_error( $response ) && function_exists( 'wp_remote_retrieve_response_code' ) ) {
			$ok = 200 === (int) wp_remote_retrieve_response_code( $response );
		}
		$state['last_ping'] = time();
		$state['last_ok']   = $ok;
		update_option( self::OPTION, $state );
		return $ok;
	}
}
