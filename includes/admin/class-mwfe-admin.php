<?php
/**
 * Admin orchestration: menus, assets, AJAX endpoints, the activation →
 * wizard redirect, the template download handler, and the (well-mannered)
 * review prompt.
 *
 * The review prompt follows the growth study's lever: it appears only
 * after a real moment of value — 7+ days after install, with the
 * conversion widgets available — offers "later" (30-day snooze) and
 * "never" options, and never comes back once answered.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once MWFE_PATH . 'includes/admin/class-mwfe-dashboard.php';
require_once MWFE_PATH . 'includes/admin/class-mwfe-wizard.php';

class MWFE_Admin {

	const REVIEW_OPTION = 'mwfe_review_prompt';

	/**
	 * Pages owned by this plugin (screen ids / slugs).
	 *
	 * @var string[]
	 */
	private $pages = array( 'mwfe-dashboard', 'mwfe-widgets', 'mwfe-templates', 'mwfe-wizard' );

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );
		add_action( 'admin_notices', array( $this, 'review_notice' ) );

		add_action( 'wp_ajax_mwfe_toggle_widget', array( $this, 'ajax_toggle_widget' ) );
		add_action( 'wp_ajax_mwfe_wizard_save', array( $this, 'ajax_wizard_save' ) );
		add_action( 'wp_ajax_mwfe_import_template', array( $this, 'ajax_import_template' ) );
		add_action( 'admin_post_mwfe_download_template', array( $this, 'download_template' ) );
		add_action( 'admin_post_mwfe_review_action', array( $this, 'review_action' ) );
		add_action( 'admin_post_mwfe_telemetry_action', array( $this, 'telemetry_action' ) );

		// "Settings" link on the plugins list.
		add_filter( 'plugin_action_links_' . plugin_basename( MWFE_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Menus.
	 */
	public function register_menus() {
		add_menu_page(
			__( 'Majestic Widgets', MWFE_TEXT_DOMAIN ),
			__( 'Majestic Widgets', MWFE_TEXT_DOMAIN ),
			'manage_options',
			'mwfe-dashboard',
			array( 'MWFE_Dashboard', 'render_dashboard' ),
			'dashicons-layout',
			58
		);
		add_submenu_page( 'mwfe-dashboard', __( 'Dashboard', MWFE_TEXT_DOMAIN ), __( 'Dashboard', MWFE_TEXT_DOMAIN ), 'manage_options', 'mwfe-dashboard', array( 'MWFE_Dashboard', 'render_dashboard' ) );
		add_submenu_page( 'mwfe-dashboard', __( 'Widgets', MWFE_TEXT_DOMAIN ), __( 'Widgets', MWFE_TEXT_DOMAIN ), 'manage_options', 'mwfe-widgets', array( 'MWFE_Dashboard', 'render_widgets' ) );
		add_submenu_page( 'mwfe-dashboard', __( 'Templates', MWFE_TEXT_DOMAIN ), __( 'Templates', MWFE_TEXT_DOMAIN ), 'manage_options', 'mwfe-templates', array( 'MWFE_Dashboard', 'render_templates' ) );
		add_submenu_page( 'mwfe-dashboard', __( 'Setup Wizard', MWFE_TEXT_DOMAIN ), __( 'Setup Wizard', MWFE_TEXT_DOMAIN ), 'manage_options', 'mwfe-wizard', array( 'MWFE_Wizard', 'render' ) );
	}

	/**
	 * Is the current admin screen one of ours?
	 *
	 * @return bool
	 */
	private function is_our_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page detection for asset loading.
		return isset( $_GET['page'] ) && in_array( sanitize_key( wp_unslash( $_GET['page'] ) ), $this->pages, true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}

	/**
	 * Enqueue admin assets only on Majestic screens.
	 */
	public function enqueue_assets() {
		if ( ! $this->is_our_page() ) {
			return;
		}
		wp_enqueue_style( 'mwfe-admin', MWFE_URL . 'assets/css/mwfe-admin.css', array(), MWFE_VERSION );
		wp_enqueue_script( 'mwfe-admin', MWFE_URL . 'assets/js/mwfe-admin.js', array(), MWFE_VERSION, true );
		wp_localize_script(
			'mwfe-admin',
			'mwfeAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'mwfe_admin' ),
				'i18n'    => array(
					'saved'     => __( 'Saved', MWFE_TEXT_DOMAIN ),
					'importing' => __( 'Importing…', MWFE_TEXT_DOMAIN ),
					'imported'  => __( 'Imported! Opening the editor…', MWFE_TEXT_DOMAIN ),
					'failed'    => __( 'Something went wrong. Please try again.', MWFE_TEXT_DOMAIN ),
					'openEditor' => __( 'Open in Elementor', MWFE_TEXT_DOMAIN ),
				),
			)
		);
	}

	/**
	 * One-time redirect to the wizard right after activation.
	 */
	public function maybe_redirect_to_wizard() {
		if ( ! get_transient( 'mwfe_activation_redirect' ) ) {
			return;
		}
		delete_transient( 'mwfe_activation_redirect' );
		if ( isset( $_GET['activate-multi'] ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$wizard = get_option( 'mwfe_wizard', array() );
		if ( ! empty( $wizard['completed'] ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=mwfe-wizard' ) );
		exit;
	}

	/**
	 * Plugin list action links.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$ours = array(
			'dashboard' => '<a href="' . esc_url( admin_url( 'admin.php?page=mwfe-dashboard' ) ) . '">' . esc_html__( 'Dashboard', MWFE_TEXT_DOMAIN ) . '</a>',
			'wizard'    => '<a href="' . esc_url( admin_url( 'admin.php?page=mwfe-wizard' ) ) . '">' . esc_html__( 'Setup wizard', MWFE_TEXT_DOMAIN ) . '</a>',
		);
		return array_merge( $ours, $links );
	}

	/* ------------------------------------------------------------------
	 * AJAX
	 * ---------------------------------------------------------------- */

	/**
	 * Shared AJAX guard.
	 */
	private function ajax_guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', MWFE_TEXT_DOMAIN ) ), 403 );
		}
		check_ajax_referer( 'mwfe_admin', 'nonce' );
	}

	/**
	 * Toggle one widget on/off.
	 */
	public function ajax_toggle_widget() {
		$this->ajax_guard();
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$enabled = ! empty( $_POST['enabled'] );
		$all     = MWFE_Widget_Manager::all_widgets();
		if ( ! isset( $all[ $key ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown widget.', MWFE_TEXT_DOMAIN ) ), 400 );
		}
		MWFE_Widget_Manager::set_enabled( $key, $enabled );
		wp_send_json_success( array( 'key' => $key, 'enabled' => $enabled ) );
	}

	/**
	 * Save wizard progress / completion / widget choices.
	 */
	public function ajax_wizard_save() {
		$this->ajax_guard();
		$state = get_option( 'mwfe_wizard', array() );
		if ( ! is_array( $state ) ) {
			$state = array();
		}
		if ( isset( $_POST['widgets'] ) && is_array( $_POST['widgets'] ) ) {
			$map = array();
			foreach ( wp_unslash( $_POST['widgets'] ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$key = sanitize_key( $key );
				if ( isset( MWFE_Widget_Manager::conversion_widgets()[ $key ] ) ) {
					$map[ $key ] = ( '1' === (string) $value );
				}
			}
			MWFE_Widget_Manager::set_many( $map );
		}
		if ( ! empty( $_POST['complete'] ) ) {
			$state['completed']    = 1;
			$state['completed_at'] = time();
			update_option( 'mwfe_wizard', $state );
		}
		// Opt-in usage sharing (2.2): the wizard's final step carries a
		// clearly-labelled, unchecked-by-default checkbox. Only a '1'
		// is honoured here — the wizard can grant consent, never revoke
		// it (switching off lives on the dashboard card, next to the
		// full explanation of what is sent).
		if ( isset( $_POST['telemetry'] ) && '1' === (string) $_POST['telemetry'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by ajax_guard().
			MWFE_Telemetry::set_consent( true );
		}
		wp_send_json_success( array( 'wizard' => $state ) );
	}

	/**
	 * Import a kit template into the Elementor library.
	 */
	public function ajax_import_template() {
		$this->ajax_guard();
		$slug = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';
		$id   = MWFE_Templates::import_template( $slug );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 400 );
		}
		wp_send_json_success(
			array(
				'template_id' => $id,
				'edit_url'    => MWFE_Templates::edit_url( $id ),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Template download (admin-post)
	 * ---------------------------------------------------------------- */

	/**
	 * Stream a template JSON file as a download.
	 */
	public function download_template() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		$slug = isset( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : '';
		check_admin_referer( 'mwfe_download_template_' . $slug );
		if ( ! isset( MWFE_Templates::catalogue()[ $slug ] ) ) {
			wp_die( esc_html__( 'Unknown template.', MWFE_TEXT_DOMAIN ) );
		}
		$path = MWFE_Templates::file_path( $slug );
		if ( ! file_exists( $path ) ) {
			wp_die( esc_html__( 'Template file is missing.', MWFE_TEXT_DOMAIN ) );
		}
		header( 'Content-Type: application/json' );
		header( 'Content-Disposition: attachment; filename="' . $slug . '.json"' );
		header( 'Content-Length: ' . filesize( $path ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming a bundled asset download.
		readfile( $path );
		exit;
	}

	/* ------------------------------------------------------------------
	 * Review prompt
	 * ---------------------------------------------------------------- */

	/**
	 * Should the review prompt be visible right now?
	 *
	 * @return bool
	 */
	public static function review_prompt_due() {
		$state = get_option( self::REVIEW_OPTION, array() );
		if ( ! empty( $state['never'] ) || ! empty( $state['done'] ) ) {
			return false;
		}
		if ( ! empty( $state['snooze_until'] ) && time() < (int) $state['snooze_until'] ) {
			return false;
		}
		$installed = (int) get_option( 'mwfe_installed_at', 0 );
		if ( ! $installed || time() - $installed < 7 * DAY_IN_SECONDS ) {
			return false;
		}
		return MWFE_Helpers::has_woocommerce() && MWFE_Helpers::has_elementor();
	}

	/**
	 * Review URL on wordpress.org.
	 *
	 * @return string
	 */
	public static function review_url() {
		return 'https://wordpress.org/support/plugin/majestic-widgets-for-elementor/reviews/#new-post';
	}

	/**
	 * The one review notice (suppressed on our own screens, where the
	 * dashboard card does the job).
	 */
	public function review_notice() {
		if ( ! current_user_can( 'manage_options' ) || $this->is_our_page() || ! self::review_prompt_due() ) {
			return;
		}
		$base = admin_url( 'admin-post.php' );
		$mk   = static function ( $choice ) {
			return wp_nonce_url(
				add_query_arg( array( 'action' => 'mwfe_review_action', 'choice' => $choice ), admin_url( 'admin-post.php' ) ),
				'mwfe_review_action'
			);
		};
		echo '<div class="notice notice-info"><p>';
		echo esc_html__( 'You have been selling with Majestic Widgets for a week now. If the sticky bar or the countdown earned you even one extra sale, a 5-star review helps other merchants find the plugin — and keeps it free.', MWFE_TEXT_DOMAIN );
		echo ' <a class="button button-primary" href="' . esc_url( self::review_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Leave a review', MWFE_TEXT_DOMAIN ) . '</a>';
		echo ' <a class="button" href="' . esc_url( $mk( 'done' ) ) . '">' . esc_html__( 'Already reviewed', MWFE_TEXT_DOMAIN ) . '</a>';
		echo ' <a class="button" href="' . esc_url( $mk( 'later' ) ) . '">' . esc_html__( 'Maybe later', MWFE_TEXT_DOMAIN ) . '</a>';
		echo ' <a href="' . esc_url( $mk( 'never' ) ) . '">' . esc_html__( 'Don’t ask again', MWFE_TEXT_DOMAIN ) . '</a>';
		echo '</p></div>';
	}

	/**
	 * Handle a review-prompt choice.
	 */
	public function review_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		check_admin_referer( 'mwfe_review_action' );
		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
		$state  = get_option( self::REVIEW_OPTION, array() );
		if ( ! is_array( $state ) ) {
			$state = array();
		}
		if ( 'later' === $choice ) {
			$state['snooze_until'] = time() + 30 * DAY_IN_SECONDS;
		} elseif ( 'never' === $choice ) {
			$state['never'] = 1;
		} elseif ( 'done' === $choice ) {
			$state['done'] = 1;
		}
		update_option( self::REVIEW_OPTION, $state );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mwfe-dashboard' ) );
		exit;
	}

	/* ------------------------------------------------------------------
	 * Opt-in usage sharing (2.2)
	 * ---------------------------------------------------------------- */

	/**
	 * Nonced URL for a telemetry choice (dashboard card buttons).
	 *
	 * @param string $choice 'enable' or 'disable'.
	 * @return string
	 */
	public static function telemetry_url( $choice ) {
		return wp_nonce_url(
			add_query_arg( array( 'action' => 'mwfe_telemetry_action', 'choice' => $choice ), admin_url( 'admin-post.php' ) ),
			'mwfe_telemetry_action'
		);
	}

	/**
	 * Handle the dashboard card's opt-in / opt-out buttons.
	 * 'enable' covers both "yes, count me in" and a later change of
	 * mind; 'disable' covers both "no thanks" and switching off.
	 */
	public function telemetry_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		check_admin_referer( 'mwfe_telemetry_action' );
		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
		if ( 'enable' === $choice ) {
			MWFE_Telemetry::set_consent( true );
		} elseif ( 'disable' === $choice ) {
			MWFE_Telemetry::set_consent( false );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mwfe-dashboard' ) );
		exit;
	}
}
