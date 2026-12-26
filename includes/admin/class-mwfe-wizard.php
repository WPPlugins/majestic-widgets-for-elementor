<?php
/**
 * Setup wizard — Amine's "produit pro" standard: nobody lands on a bare
 * settings page. Four steps: welcome, system check, choose widgets,
 * place the first widget (or import a ready-made template).
 *
 * @package MajesticWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MWFE_Wizard {

	/**
	 * Render the wizard page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', MWFE_TEXT_DOMAIN ) );
		}
		$has_el  = MWFE_Helpers::has_elementor();
		$has_woo = MWFE_Helpers::has_woocommerce();
		$conv    = MWFE_Widget_Manager::conversion_widgets();
		?>
		<div class="wrap mwfe-wizard">
			<div class="mwfe-hero">
				<div>
					<h1><?php esc_html_e( 'Welcome to Majestic Widgets 2.3', MWFE_TEXT_DOMAIN ); ?></h1>
					<p><?php esc_html_e( 'Two minutes of setup, then your product pages start keeping their buy button on screen.', MWFE_TEXT_DOMAIN ); ?></p>
				</div>
			</div>

			<div class="mwfe-wizard-progress" aria-hidden="true">
				<span class="mwfe-on" data-mwfe-progress="1"></span>
				<span data-mwfe-progress="2"></span>
				<span data-mwfe-progress="3"></span>
				<span data-mwfe-progress="4"></span>
			</div>

			<!-- STEP 1 — Welcome -->
			<section class="mwfe-wizard-step mwfe-active" data-mwfe-step="1">
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'Your product pages have a mobile problem. This fixes it.', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'On a phone, a product page is long: photos, description, reviews… and the Add to Cart button scrolls away in the first seconds. Most mobile visitors never see it again. Majestic adds the nine widgets that fix that — natively in Elementor:', MWFE_TEXT_DOMAIN ); ?></p>
					<ul class="mwfe-check-list">
						<li><span class="dashicons dashicons-cart mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Sticky Add to Cart Bar', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'the buy button follows the scroll, with variations and quantity.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-clock mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Sale Countdown Timer', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'linked to your WooCommerce sale dates automatically. Nothing to type, ever.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-warning mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Low Stock Alert', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'honest urgency from your real stock quantity.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-car mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Free Shipping Progress Bar', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'shows shoppers how close they are to free shipping, threshold read from your shipping settings.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-products mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Frequently Bought Together', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'companions from your cross-sells, one grouped add to cart, a bigger basket.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-calendar-alt mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Estimated Delivery Date', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( '“get it by Friday”, computed from your cutoff and transit days.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-lock mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Trust & Payment Badges', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'reassurance at the exact moment of doubt.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-yes-alt mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Buy Now Button', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'one click, straight to checkout.', MWFE_TEXT_DOMAIN ); ?></div></li>
						<li><span class="dashicons dashicons-visibility mwfe-check-ok"></span><div><strong><?php esc_html_e( 'Recently Viewed Products', MWFE_TEXT_DOMAIN ); ?></strong> — <?php esc_html_e( 'each visitor’s own history, one click back to the products they hesitated on.', MWFE_TEXT_DOMAIN ); ?></div></li>
					</ul>
				</div>
				<div class="mwfe-wizard-nav">
					<span></span>
					<button type="button" class="mwfe-btn" data-mwfe-next="2"><?php esc_html_e( 'Start setup', MWFE_TEXT_DOMAIN ); ?></button>
				</div>
			</section>

			<!-- STEP 2 — System check -->
			<section class="mwfe-wizard-step" data-mwfe-step="2">
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'Quick check of your store', MWFE_TEXT_DOMAIN ); ?></h2>
					<ul class="mwfe-check-list">
						<li>
							<span class="dashicons <?php echo $has_el ? 'dashicons-yes-alt mwfe-check-ok' : 'dashicons-dismiss mwfe-check-bad'; ?>"></span>
							<div>
								<strong>Elementor</strong> —
								<?php if ( $has_el ) : ?>
									<?php echo esc_html( defined( 'ELEMENTOR_VERSION' ) ? sprintf( __( 'active (version %s). Your widgets can run.', MWFE_TEXT_DOMAIN ), ELEMENTOR_VERSION ) : __( 'active. Your widgets can run.', MWFE_TEXT_DOMAIN ) ); ?>
								<?php else : ?>
									<?php esc_html_e( 'not active. Majestic widgets need Elementor (the free version is enough).', MWFE_TEXT_DOMAIN ); ?>
									<a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=elementor&tab=search&type=term' ) ); ?>"><?php esc_html_e( 'Install Elementor', MWFE_TEXT_DOMAIN ); ?></a>
								<?php endif; ?>
							</div>
						</li>
						<li>
							<span class="dashicons <?php echo $has_woo ? 'dashicons-yes-alt mwfe-check-ok' : 'dashicons-dismiss mwfe-check-bad'; ?>"></span>
							<div>
								<strong>WooCommerce</strong> —
								<?php if ( $has_woo ) : ?>
									<?php echo esc_html( defined( 'WC_VERSION' ) ? sprintf( __( 'active (version %s). The conversion widgets are unlocked.', MWFE_TEXT_DOMAIN ), WC_VERSION ) : __( 'active. The conversion widgets are unlocked.', MWFE_TEXT_DOMAIN ) ); ?>
								<?php else : ?>
									<?php esc_html_e( 'not active. The nine conversion widgets need WooCommerce to run.', MWFE_TEXT_DOMAIN ); ?>
									<a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ); ?>"><?php esc_html_e( 'Install WooCommerce', MWFE_TEXT_DOMAIN ); ?></a>
								<?php endif; ?>
							</div>
						</li>
						<li>
							<span class="dashicons dashicons-yes-alt mwfe-check-ok"></span>
							<div>
								<strong>PHP <?php echo esc_html( PHP_VERSION ); ?></strong> —
								<?php esc_html_e( 'your server is compatible (7.4 or higher required).', MWFE_TEXT_DOMAIN ); ?>
							</div>
						</li>
					</ul>
					<?php if ( ! $has_el || ! $has_woo ) : ?>
						<div class="mwfe-note"><?php esc_html_e( 'You can finish the wizard now and install what is missing afterwards — the widgets appear automatically once Elementor and WooCommerce are active.', MWFE_TEXT_DOMAIN ); ?></div>
					<?php endif; ?>
				</div>
				<div class="mwfe-wizard-nav">
					<button type="button" class="mwfe-btn mwfe-btn-ghost" data-mwfe-next="1"><?php esc_html_e( 'Back', MWFE_TEXT_DOMAIN ); ?></button>
					<button type="button" class="mwfe-btn" data-mwfe-next="3"><?php esc_html_e( 'Continue', MWFE_TEXT_DOMAIN ); ?></button>
				</div>
			</section>

			<!-- STEP 3 — Choose widgets -->
			<section class="mwfe-wizard-step" data-mwfe-step="3">
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'Choose your widgets', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Recommended: keep all nine on. You can change this any time in Majestic → Widgets — disabled widgets never load any code.', MWFE_TEXT_DOMAIN ); ?></p>
					<?php foreach ( $conv as $key => $def ) : ?>
						<div class="mwfe-wizard-widget">
							<div class="mwfe-row-main">
								<span class="mwfe-widget-name"><?php echo esc_html( $def['title'] ); ?></span>
								<?php if ( ! empty( $def['hero'] ) ) : ?> <span class="mwfe-badge mwfe-badge-hero"><?php esc_html_e( 'Start with this one', MWFE_TEXT_DOMAIN ); ?></span><?php endif; ?>
								<div class="mwfe-widget-desc"><?php echo esc_html( $def['description'] ); ?></div>
							</div>
							<label class="mwfe-switch">
								<input type="checkbox" data-mwfe-wizard-widget="<?php echo esc_attr( $key ); ?>" <?php checked( MWFE_Widget_Manager::is_enabled( $key ) ); ?>>
								<span class="mwfe-slider"></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="mwfe-wizard-nav">
					<button type="button" class="mwfe-btn mwfe-btn-ghost" data-mwfe-next="2"><?php esc_html_e( 'Back', MWFE_TEXT_DOMAIN ); ?></button>
					<button type="button" class="mwfe-btn" data-mwfe-next="4"><?php esc_html_e( 'Continue', MWFE_TEXT_DOMAIN ); ?></button>
				</div>
			</section>

			<!-- STEP 4 — Place the first widget -->
			<section class="mwfe-wizard-step" data-mwfe-step="4">
				<div class="mwfe-card">
					<h2><?php esc_html_e( 'Put it on a product page', MWFE_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Two ways — the fast one first:', MWFE_TEXT_DOMAIN ); ?></p>
					<h3><?php esc_html_e( 'Option A — import a ready-made product page (1 minute)', MWFE_TEXT_DOMAIN ); ?></h3>
					<p><?php esc_html_e( 'Three free templates are built with these widgets. Import one, insert it on a product page, swap your texts — the widgets read the page’s product by themselves.', MWFE_TEXT_DOMAIN ); ?></p>
					<p><a class="mwfe-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=mwfe-templates' ) ); ?>"><?php esc_html_e( 'Browse the free templates', MWFE_TEXT_DOMAIN ); ?></a></p>
					<h3 style="margin-top:20px;"><?php esc_html_e( 'Option B — drag the widgets yourself', MWFE_TEXT_DOMAIN ); ?></h3>
					<p><?php esc_html_e( 'Open any product in Elementor and look for the “Majestic WooCommerce” category in the widget panel. Start with the Sticky Add to Cart Bar at the very end of your product layout — it takes 30 seconds.', MWFE_TEXT_DOMAIN ); ?></p>
					<p>
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Open my products', MWFE_TEXT_DOMAIN ); ?></a>
						<a class="mwfe-btn mwfe-btn-ghost" href="<?php echo esc_url( admin_url( 'edit.php?post_type=elementor_library' ) ); ?>"><?php esc_html_e( 'Open Elementor templates', MWFE_TEXT_DOMAIN ); ?></a>
					</p>
					<div class="mwfe-note" style="margin-top:20px;">
						<label style="display:flex;gap:8px;align-items:flex-start;">
							<input type="checkbox" data-mwfe-wizard-telemetry value="1" style="margin-top:3px;">
							<span><strong><?php esc_html_e( 'Optional — help improve Majestic.', MWFE_TEXT_DOMAIN ); ?></strong> <?php esc_html_e( 'Send one anonymous report per week: the plugin version, your WordPress and WooCommerce versions, and which of the nine widgets are switched on. No store data, no personal data — and you can switch it off at any time on the Majestic dashboard.', MWFE_TEXT_DOMAIN ); ?></span>
						</label>
					</div>
				</div>
				<div class="mwfe-wizard-nav">
					<button type="button" class="mwfe-btn mwfe-btn-ghost" data-mwfe-next="3"><?php esc_html_e( 'Back', MWFE_TEXT_DOMAIN ); ?></button>
					<button type="button" class="mwfe-btn" data-mwfe-finish="1"><?php esc_html_e( 'Finish — go to the dashboard', MWFE_TEXT_DOMAIN ); ?></button>
				</div>
			</section>
		</div>
		<?php
	}
}
