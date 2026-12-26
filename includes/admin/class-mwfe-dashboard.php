<?php
/**
 * Admin screens: Dashboard, Widget manager, Templates.
 *
 * Design: SharkDropship system — white cards, one indigo→violet accent,
 * every state explained in one line, empty states that say what to do.
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Dashboard {

	/**
	 * Switch input markup.
	 *
	 * @param string $key     Widget key.
	 * @param bool   $enabled Current state.
	 * @return string
	 */
	private static function switch_html( $key, $enabled ) {
		return '<label class="mwfe-switch"><input type="checkbox" class="mwfe-toggle" data-mwfe-toggle="' . esc_attr( $key ) . '"' . checked( $enabled, true, false ) . '><span class="mwfe-slider"></span></label>';
	}

	/**
	 * Hero header shared by the screens.
	 *
	 * @param string $subtitle Subtitle line.
	 */
	private static function hero( $subtitle ) {
		?>
		<div class="mwfe-hero">
			<div>
				<h1><?php esc_html_e( 'Majestic Widgets', MWFE_TEXT_DOMAIN ); ?> <span style="font-size:13px;opacity:.85;">v<?php echo esc_html( MWFE_VERSION ); ?></span></h1>
				<p><?php echo esc_html( $subtitle ); ?></p>
			</div>
			<div class="mwfe-hero-actions">
				<a class="mwfe-btn mwfe-btn-light" href="<?php echo esc_url( admin_url( 'admin.php?page=mwfe-wizard' ) ); ?>"><?php esc_html_e( 'Setup wizard', MWFE_TEXT_DOMAIN ); ?></a>
				<a class="mwfe-btn mwfe-btn-light" href="<?php echo esc_url( admin_url( 'admin.php?page=mwfe-widgets' ) ); ?>"><?php esc_html_e( 'Manage widgets', MWFE_TEXT_DOMAIN ); ?></a>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Dashboard
	 * ---------------------------------------------------------------- */

	public static function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		$has_el   = MWFE_Helpers::has_elementor();
		$has_woo  = MWFE_Helpers::has_woocommerce();
		$conv     = MWFE_Widget_Manager::conversion_widgets();
		$wizard   = get_option( 'mwfe_wizard', array() );
		$wizard_done = ! empty( $wizard['completed'] );
		$total_on = MWFE_Widget_Manager::count_enabled( MWFE_Widget_Manager::all_widgets() );
		$total    = count( MWFE_Widget_Manager::all_widgets() );
		?>
		<div class="wrap mwfe-admin">
			<?php self::hero( __( 'Mobile product pages that sell: a sticky buy button, a sale countdown linked to your real sale dates, frequently bought together bundles, honest stock urgency, trust badges and one-click checkout — native in Elementor.', MWFE_TEXT_DOMAIN ) ); ?>

			<div class="mwfe-grid mwfe-grid-4">
				<div class="mwfe-card mwfe-stat">
					<div class="mwfe-stat-label"><?php esc_html_e( 'Elementor', MWFE_TEXT_DOMAIN ); ?></div>
					<?php if ( $has_el ) : ?>
						<div class="mwfe-stat-value mwfe-ok"><?php esc_html_e( 'Active', MWFE_TEXT_DOMAIN ); ?></div>
						<div class="mwfe-stat-sub"><?php echo esc_html( defined( 'ELEMENTOR_VERSION' ) ? sprintf( __( 'Version %s', MWFE_TEXT_DOMAIN ), ELEMENTOR_VERSION ) : __( 'Installed', MWFE_TEXT_DOMAIN ) ); ?></div>
					<?php else : ?>
						<div class="mwfe-stat-value mwfe-bad"><?php esc_html_e( 'Missing', MWFE_TEXT_DOMAIN ); ?></div>
						<div class="mwfe-stat-sub"><?php esc_html_e( 'Widgets cannot run without Elementor.', MWFE_TEXT_DOMAIN ); ?></div>
					<?php endif; ?>
				</div>
				<div class="mwfe-card mwfe-stat">
					<div class="mwfe-stat-label"><?php esc_html_e( 'WooCommerce', MWFE_TEXT_DOMAIN ); ?></div>
					<?php if ( $has_woo ) : ?>
						<div class="mwfe-stat-value mwfe-ok"><?php esc_html_e( 'Active', MWFE_TEXT_DOMAIN ); ?></div>
						<div class="mwfe-stat-sub"><?php echo esc_html( defined( 'WC_VERSION' ) ? sprintf( __( 'Version %s', MWFE_TEXT_DOMAIN ), WC_VERSION ) : __( 'Installed', MWFE_TEXT_DOMAIN ) ); ?></div>
					<?php else : ?>
						<div class="mwfe-stat-value mwfe-bad"><?php esc_html_e( 'Missing', MWFE_TEXT_DOMAIN ); ?></div>
						<div class="mwfe-stat-sub"><?php esc_html_e( 'Conversion widgets unlock when WooCommerce is active.', MWFE_TEXT_DOMAIN ); ?></div>
					<?php endif; ?>
				</div>
				<div class="mwfe-card mwfe-stat">
					<div class="mwfe-stat-label"><?php esc_html_e( 'Widgets enabled', MWFE_TEXT_DOMAIN ); ?></div>
					<div class="mwfe-stat-value"><?php echo esc_html( $total_on . ' / ' . $total ); ?></div>
					<div class="mwfe-stat-sub"><?php esc_html_e( 'Turn off what you do not use — pages get lighter.', MWFE_TEXT_DOMAIN ); ?></div>
				</div>
				<div class="mwfe-card mwfe-stat">
					<div class="mwfe-stat-label"><?php esc_html_e( 'Guided setup', MWFE_TEXT_DOMAIN ); ?></div>
					<?php if ( $wizard_done ) : ?>
						<div class="mwfe-stat-value mwfe-ok"><?php esc_html_e( 'Completed', MWFE_TEXT_DOMAIN ); ?></div>
						<div class="mwfe-stat-sub"><?php esc_html_e( 'Run it again any time from the menu.', MWFE_TEXT_DOMAIN ); ?></div>
					<?php else : ?>
						<div class="mwfe-stat-value"><?php esc_html_e( 'Not finished', MWFE_TEXT_DOMAIN ); ?></div>
						<div class="mwfe-stat-sub"><a href="<?php echo esc_url( admin_url( 'admin.php?page=mwfe-wizard' ) ); ?>"><?php esc_html_e( 'Finish the 2-minute setup →', MWFE_TEXT_DOMAIN ); ?></a></div>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $has_woo ) : ?>
				<?php
				$stats          = MWFE_Stats::month();
				$stats_totals   = MWFE_Stats::month_totals();
				$click_widgets  = array( 'mwfe-sticky-add-to-cart', 'mwfe-buy-now', 'mwfe-frequently-bought' );
				?>
				<h2 class="mwfe-section-title"><?php esc_html_e( 'This month on your store', MWFE_TEXT_DOMAIN ); ?></h2>
				<p class="mwfe-section-sub"><?php esc_html_e( 'Proof the widgets are working: how many shoppers saw each widget, and how many clicked its buy action. Counted locally, on your site only — these numbers never leave your store.', MWFE_TEXT_DOMAIN ); ?></p>
				<div class="mwfe-card">
					<?php if ( 0 === $stats_totals['views'] && 0 === $stats_totals['clicks'] ) : ?>
						<p style="margin:0;"><?php esc_html_e( 'Nothing counted yet this month. Counters start the first time a shopper sees one of your widgets — views are counted when a widget really scrolls into view, not when the page loads.', MWFE_TEXT_DOMAIN ); ?></p>
					<?php else : ?>
						<table class="mwfe-stats-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Widget', MWFE_TEXT_DOMAIN ); ?></th>
									<th class="mwfe-stats-num"><?php esc_html_e( 'Views', MWFE_TEXT_DOMAIN ); ?></th>
									<th class="mwfe-stats-num"><?php esc_html_e( 'Clicks', MWFE_TEXT_DOMAIN ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $conv as $key => $def ) : ?>
									<tr>
										<td><?php echo esc_html( $def['title'] ); ?></td>
										<td class="mwfe-stats-num"><?php echo esc_html( number_format_i18n( $stats[ $key ]['views'] ) ); ?></td>
										<td class="mwfe-stats-num"><?php echo in_array( $key, $click_widgets, true ) ? esc_html( number_format_i18n( $stats[ $key ]['clicks'] ) ) : '—'; ?></td>
									</tr>
								<?php endforeach; ?>
								<tr class="mwfe-stats-total">
									<td><?php esc_html_e( 'Total', MWFE_TEXT_DOMAIN ); ?></td>
									<td class="mwfe-stats-num"><?php echo esc_html( number_format_i18n( $stats_totals['views'] ) ); ?></td>
									<td class="mwfe-stats-num"><?php echo esc_html( number_format_i18n( $stats_totals['clicks'] ) ); ?></td>
								</tr>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<h2 class="mwfe-section-title"><?php esc_html_e( 'Conversion widgets', MWFE_TEXT_DOMAIN ); ?></h2>
			<p class="mwfe-section-sub"><?php esc_html_e( 'Drop them onto any product page in Elementor. Each one reads the product on the page — no configuration, no shortcodes.', MWFE_TEXT_DOMAIN ); ?></p>

			<?php if ( ! $has_woo ) : ?>
				<div class="mwfe-note"><?php esc_html_e( 'WooCommerce is not active, so the conversion widgets are paused. Activate WooCommerce and these nine widgets appear in the Elementor panel, in the “Majestic WooCommerce” category.', MWFE_TEXT_DOMAIN ); ?></div>
			<?php endif; ?>

			<div class="mwfe-grid mwfe-grid-3">
				<?php foreach ( $conv as $key => $def ) : ?>
					<div class="mwfe-card mwfe-widget-card">
						<div class="mwfe-widget-top">
							<span class="dashicons <?php echo esc_attr( self::dashicon_for( $key ) ); ?>"></span>
							<div style="flex:1;">
								<h3><?php echo esc_html( $def['title'] ); ?>
									<?php if ( ! empty( $def['hero'] ) ) : ?><span class="mwfe-badge mwfe-badge-hero"><?php esc_html_e( 'Hero', MWFE_TEXT_DOMAIN ); ?></span><?php endif; ?>
								</h3>
							</div>
							<?php echo self::switch_html( $key, MWFE_Widget_Manager::is_enabled( $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/checked. ?>
						</div>
						<p class="mwfe-widget-desc"><?php echo esc_html( $def['description'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="mwfe-grid mwfe-grid-2">
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'Free product-page templates', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Three ready-made Elementor product pages built with these widgets — import one, swap your texts, done. The fastest way to see the pack working on a real product.', MWFE_TEXT_DOMAIN ); ?></p>
					<div class="mwfe-card-foot">
						<a class="mwfe-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=mwfe-templates' ) ); ?>"><?php esc_html_e( 'Browse the templates', MWFE_TEXT_DOMAIN ); ?></a>
					</div>
				</div>
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'Widget manager', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Nine widgets, one switch each. Turn off what you do not use — a disabled widget disappears from the Elementor panel and its code never loads, so your pages stay light.', MWFE_TEXT_DOMAIN ); ?></p>
					<div class="mwfe-card-foot">
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=mwfe-widgets' ) ); ?>"><?php esc_html_e( 'Manage the widgets', MWFE_TEXT_DOMAIN ); ?></a>
					</div>
				</div>
			</div>

			<div class="mwfe-grid mwfe-grid-2">
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'From the same workshop', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Two sister tools for the same job — a store that converts:', MWFE_TEXT_DOMAIN ); ?></p>
					<p>• <strong>Smart Size Chart for WooCommerce</strong> — <?php esc_html_e( 'size charts that cut returns.', MWFE_TEXT_DOMAIN ); ?> <a href="https://smartsizecharts.com" target="_blank" rel="noopener">smartsizecharts.com</a></p>
					<p>• <strong>Post-Purchase Survey for WooCommerce</strong> — <?php esc_html_e( 'ask buyers where they came from, right after checkout.', MWFE_TEXT_DOMAIN ); ?> <a href="https://surveyaftercheckout.com" target="_blank" rel="noopener">surveyaftercheckout.com</a></p>
				</div>
				<div class="mwfe-card mwfe-premium-card">
					<h2><?php esc_html_e( 'Majestic Premium', MWFE_TEXT_DOMAIN ); ?> <span class="mwfe-badge mwfe-badge-premium"><?php esc_html_e( 'In development', MWFE_TEXT_DOMAIN ); ?></span></h2>
					<p><?php esc_html_e( 'Coming for stores that outgrow the free pack: sitewide countdown campaigns with schedules, a sticky bar on cart & checkout, “X sold” social proof from real orders, and the pro template library. The free widgets stay free — Premium will be an add-on, never a paywall on what you already use.', MWFE_TEXT_DOMAIN ); ?></p>
				</div>
			</div>

			<?php if ( MWFE_Admin::review_prompt_due() ) : ?>
				<div class="mwfe-card" style="margin-top:16px;">
					<h2><?php esc_html_e( 'Enjoying Majestic Widgets?', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'A 5-star review on WordPress.org helps other merchants find the plugin and keeps the free widgets coming.', MWFE_TEXT_DOMAIN ); ?></p>
					<div class="mwfe-card-foot">
						<a class="mwfe-btn" href="<?php echo esc_url( MWFE_Admin::review_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', MWFE_TEXT_DOMAIN ); ?></a>
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'mwfe_review_action', 'choice' => 'done' ), admin_url( 'admin-post.php' ) ), 'mwfe_review_action' ) ); ?>"><?php esc_html_e( 'Already reviewed', MWFE_TEXT_DOMAIN ); ?></a>
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'mwfe_review_action', 'choice' => 'never' ), admin_url( 'admin-post.php' ) ), 'mwfe_review_action' ) ); ?>"><?php esc_html_e( 'Don’t ask again', MWFE_TEXT_DOMAIN ); ?></a>
					</div>
				</div>
			<?php endif; ?>

			<?php
			// Opt-in usage sharing (2.2): one card, three honest states.
			// Nothing is sent — and no report is even scheduled — until
			// the admin clicks "Yes, count me in" here or in the wizard.
			$telemetry = MWFE_Telemetry::state();
			?>
			<div class="mwfe-card" style="margin-top:16px;">
				<h2><?php esc_html_e( 'Help improve Majestic — optional and anonymous', MWFE_TEXT_DOMAIN ); ?></h2>
				<?php if ( 'yes' === $telemetry['consent'] ) : ?>
					<p>
						<?php esc_html_e( 'Anonymous usage sharing is ON. Once a week, Majestic sends one small report containing only:', MWFE_TEXT_DOMAIN ); ?>
						<?php echo esc_html( MWFE_Telemetry::describe_payload() ); ?>.
						<?php
						if ( ! empty( $telemetry['last_ping'] ) ) {
							echo esc_html( sprintf( __( 'Last report sent %s.', MWFE_TEXT_DOMAIN ), date_i18n( get_option( 'date_format' ), (int) $telemetry['last_ping'] ) ) );
						}
						?>
					</p>
					<div class="mwfe-card-foot">
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( MWFE_Admin::telemetry_url( 'disable' ) ); ?>"><?php esc_html_e( 'Switch off', MWFE_TEXT_DOMAIN ); ?></a>
					</div>
				<?php elseif ( 'no' === $telemetry['consent'] ) : ?>
					<p><?php esc_html_e( 'Anonymous usage sharing is off — no report is ever sent from this site. You can switch it on at any time: it sends only the plugin version, your WordPress and WooCommerce versions, and which of the nine widgets are switched on.', MWFE_TEXT_DOMAIN ); ?></p>
					<div class="mwfe-card-foot">
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( MWFE_Admin::telemetry_url( 'enable' ) ); ?>"><?php esc_html_e( 'Switch on', MWFE_TEXT_DOMAIN ); ?></a>
					</div>
				<?php else : ?>
					<p><?php esc_html_e( 'Majestic is built by a small independent team, and honest numbers beat guesses: if you allow it, this site sends ONE anonymous report per week containing only the plugin version, your WordPress and WooCommerce versions, and which of the nine widgets are switched on. Nothing else — no store name or address, no products, no orders, no customers, no personal data. The report carries a random installation id that is not linked to you, and switching this off later stops every future report.', MWFE_TEXT_DOMAIN ); ?></p>
					<div class="mwfe-card-foot">
						<a class="mwfe-btn" href="<?php echo esc_url( MWFE_Admin::telemetry_url( 'enable' ) ); ?>"><?php esc_html_e( 'Yes, count me in', MWFE_TEXT_DOMAIN ); ?></a>
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( MWFE_Admin::telemetry_url( 'disable' ) ); ?>"><?php esc_html_e( 'No thanks', MWFE_TEXT_DOMAIN ); ?></a>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Dashicon for a conversion widget key.
	 *
	 * @param string $key Widget key.
	 * @return string
	 */
	private static function dashicon_for( $key ) {
		$map = array(
			'mwfe-sticky-add-to-cart' => 'dashicons-cart',
			'mwfe-sale-countdown'     => 'dashicons-clock',
			'mwfe-low-stock'          => 'dashicons-warning',
			'mwfe-free-shipping'      => 'dashicons-car',
			'mwfe-frequently-bought'  => 'dashicons-products',
			'mwfe-estimated-delivery' => 'dashicons-calendar-alt',
			'mwfe-trust-badges'       => 'dashicons-lock',
			'mwfe-buy-now'            => 'dashicons-yes-alt',
			'mwfe-recently-viewed'    => 'dashicons-visibility',
		);
		return $map[ $key ] ?? 'dashicons-admin-generic';
	}

	/* ------------------------------------------------------------------
	 * Widget manager
	 * ---------------------------------------------------------------- */

	public static function render_widgets() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		$conv = MWFE_Widget_Manager::conversion_widgets();
		?>
		<div class="wrap mwfe-admin">
			<?php self::hero( __( 'Every Majestic widget, one switch each. Disabled widgets disappear from the Elementor panel and their code never loads.', MWFE_TEXT_DOMAIN ) ); ?>

			<div class="mwfe-note" style="margin-top:16px;"><?php esc_html_e( 'Note: if a page already uses a widget you disable, Elementor will show its “missing widget” placeholder on that page until you re-enable it. Nothing is deleted.', MWFE_TEXT_DOMAIN ); ?></div>

			<h2 class="mwfe-section-title"><?php esc_html_e( 'Conversion widgets', MWFE_TEXT_DOMAIN ); ?></h2>
			<?php foreach ( $conv as $key => $def ) : ?>
				<div class="mwfe-widget-row">
					<span class="dashicons <?php echo esc_attr( self::dashicon_for( $key ) ); ?>"></span>
					<div class="mwfe-row-main">
						<span class="mwfe-widget-name"><?php echo esc_html( $def['title'] ); ?></span>
						<?php if ( ! empty( $def['hero'] ) ) : ?> <span class="mwfe-badge mwfe-badge-hero"><?php esc_html_e( 'Hero', MWFE_TEXT_DOMAIN ); ?></span><?php endif; ?>
						<div class="mwfe-widget-desc"><?php echo esc_html( $def['description'] ); ?></div>
					</div>
					<span class="mwfe-saved-flash" data-mwfe-flash="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Saved', MWFE_TEXT_DOMAIN ); ?></span>
					<?php echo self::switch_html( $key, MWFE_Widget_Manager::is_enabled( $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Templates
	 * ---------------------------------------------------------------- */

	public static function render_templates() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		?>
		<div class="wrap mwfe-admin">
			<?php self::hero( __( 'Free Elementor product-page templates, built with the Majestic conversion widgets. Import one and your product page is 90% done.', MWFE_TEXT_DOMAIN ) ); ?>

			<div class="mwfe-note" style="margin-top:16px;">
				<?php esc_html_e( 'How it works: “Import” adds the template to your Elementor library (Templates → Saved Templates). Create or edit a product page, insert the template, and the widgets read that page’s product automatically. You can also download the JSON and import it by hand in Elementor → Templates → Import Templates. The templates need this plugin active — without it, Elementor shows the conversion widgets as missing.', MWFE_TEXT_DOMAIN ); ?>
			</div>

			<div class="mwfe-grid mwfe-grid-3">
				<?php foreach ( MWFE_Templates::catalogue() as $slug => $tpl ) : ?>
					<div class="mwfe-card mwfe-template-card">
						<h3><?php echo esc_html( $tpl['name'] ); ?></h3>
						<p><?php echo esc_html( $tpl['description'] ); ?></p>
						<p class="mwfe-template-focus"><?php echo esc_html( $tpl['focus'] ); ?></p>
						<div class="mwfe-template-actions">
							<button type="button" class="mwfe-btn" data-mwfe-import="<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Import into Elementor', MWFE_TEXT_DOMAIN ); ?></button>
							<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( MWFE_Templates::download_url( $slug ) ); ?>"><?php esc_html_e( 'Download JSON', MWFE_TEXT_DOMAIN ); ?></a>
						</div>
						<div class="mwfe-import-msg" data-mwfe-import-msg="<?php echo esc_attr( $slug ); ?>"></div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="mwfe-card" style="margin-top:16px;">
				<h2><?php esc_html_e( 'Share the kit', MWFE_TEXT_DOMAIN ); ?></h2>
				<p><?php esc_html_e( 'These templates are free to share with other Elementor + WooCommerce merchants — every store that imports one discovers the widgets inside it. That is deliberate: the kit is the pack’s best ambassador.', MWFE_TEXT_DOMAIN ); ?></p>
			</div>
		</div>
		<?php
	}
}
