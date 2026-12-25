=== Majestic Widgets for Elementor – Sticky Add to Cart & Countdown Timer for WooCommerce ===
Contributors: majesticwidgets
Tags: elementor widgets, woocommerce product page, sticky add to cart, sale countdown timer, low stock
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.3
WC requires at least: 7.0
WC tested up to: 11.4
Elementor tested up to: 4.4.4
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Elementor widgets for WooCommerce product pages: sticky add to cart, sale countdown timer, low stock alerts, trust badges and a Buy Now button.

== Description ==

**Your product pages have a mobile problem.** On a phone, a product page is long — photos, description, reviews — and the Add to Cart button scrolls out of view in the first seconds. Most mobile visitors never see it again. Majestic Widgets fixes that with the conversion widgets Elementor does not give you — a sticky add to cart bar that follows the scroll, a sale countdown timer synced to each product, low stock alerts, trust badges and a Buy Now button — built natively for the editor: drag, drop, style, done. No shortcodes, no code.

Every widget reads the product on the page automatically. The countdown timer uses your product's own WooCommerce sale dates. The stock alert uses your real stock quantity. The sticky add to cart bar mirrors the product — image, price, variations, quantity — and follows the scroll.

= Watch Majestic Widgets in action (1-minute demo) =

See all five widgets working on a real WooCommerce product page — installation, the setup wizard, the live sale countdown, the low stock alert, Buy Now to checkout, and the sticky add to cart bar in action:

https://www.youtube.com/watch?v=-NwfCR2WrL4

Full product page, widget-by-widget details and the free template kit: [Majestic Widgets on sharkdropship.com](https://sharkdropship.com/majestic)

= Sticky Add to Cart Bar for Elementor & WooCommerce =

A fixed bar (top or bottom) that appears when the main buy button scrolls out of view: product image, title, live price, variation selector, quantity and an AJAX add to cart button that never reloads the page. Built for mobile product pages, fully styleable, hideable on cart & checkout, with a per-page display-rules engine (devices, visitors, categories, tags, stock state).

= Sale Countdown Timer linked to WooCommerce sale dates =

Set a sale price and an end date on your product — the sales countdown timer appears on its own and counts down to the end of the sale. Nothing to type, nothing to keep in sync: no separate WooCommerce countdown plugin, no second calendar to maintain. Manual dates and an evergreen per-visitor mode are included for landing pages and launches.

= Low Stock Alert =

"Only X left in stock" with a shrinking stock bar, driven by the real WooCommerce inventory. Set your threshold (e.g. 5) and the alert shows itself only when it is true.

= Trust & Payment Badges =

Payment marks (Visa, Mastercard, Amex, PayPal, Apple Pay, Google Pay) and editable trust items — secure checkout, fast shipping, easy returns — placed exactly where doubt happens: next to the buy button.

= Buy Now Button =

One click adds the product to the cart and lands the shopper directly on the checkout. Optional "empty cart first" mode for single-product funnels, with built-in variation selectors for variable products.

= Free Elementor product page templates =

Three ready-made product pages (Essential, Fashion, Flash Sale) built with these widgets, importable in one click from Majestic → Templates. The fastest way to a product page that sells — and the templates are free to share.

= Made to stay light =

Widgets load their CSS and JS only on pages that use them. A widget manager lets you switch off anything you do not use. A 4-step setup wizard gets you from activation to a selling product page in about two minutes.

== Installation ==

1. Upload the plugin and activate it — the setup wizard opens by itself.
2. The wizard checks Elementor and WooCommerce, lets you choose your widgets, and points you to a ready-made template.
3. Edit any product page with Elementor and drop the widgets from the "Majestic WooCommerce" category. Or import a free template from Majestic → Templates and insert it on a product page.

== Frequently Asked Questions ==

= Does it work with the free version of Elementor? =
Yes. Every widget in this plugin works with free Elementor. Elementor Pro is not required — the widgets can be dropped on any product page, post or template you edit with Elementor.

= How do I add a sticky add to cart bar in Elementor? =
Edit your product page with Elementor, drag the Sticky Add to Cart widget from the "Majestic WooCommerce" category anywhere on the page, and style it. The bar stays hidden until the main buy button scrolls out of view, then follows the visitor. The free templates under Majestic → Templates already include it if you prefer a ready-made page.

= Does the countdown timer use my product sale dates automatically? =
Yes — that is its default "Automatic" mode. Schedule a sale in WooCommerce (Product data → Sale price → Schedule) and the countdown counts to the sale end date with zero configuration. Manual and evergreen modes are available for landing pages.

= Does the sticky bar work with variable products? =
Yes. The sticky add to cart bar includes a variation selector and the live price for the chosen variation, and the Buy Now button has built-in variation selectors too — variable products behave exactly like they do with the standard WooCommerce buy button.

= What happened to the classic card and gallery widgets? =
They were retired in version 2.0. Majestic is now a focused WooCommerce conversion pack, and maintaining two unrelated widget families served nobody. If a page still uses a classic widget, Elementor will show its standard "missing widget" placeholder for that block — your content and the rest of the page are untouched. If you rely on the classic widgets, stay on version 1.0.9.

= Does the sticky add to cart bar work on mobile? =
It was designed for mobile first — that is the whole point. You control where it shows (top or bottom), when it appears, and you can hide it per device from the widget's Display Rules.

= Will it slow down my site? =
No. Each widget's CSS/JS is enqueued by Elementor only on pages where the widget is used, and the widget manager lets you disable widgets entirely. The frontend JavaScript is vanilla — no jQuery dependency.

= Does the Buy Now button skip the cart? =
Yes. It adds the product through WooCommerce's own flow, then redirects straight to the checkout. An optional setting empties the cart first, for single-product offers.

= Is there a Premium version? =
A Premium add-on is in development (sitewide countdown campaigns, sticky bar on cart & checkout, "sold" social proof, pro templates). The free widgets are complete and stay free.

= Can I see the widgets before installing? =
Yes — the 1-minute demo video at the top of this page shows all five widgets on a real WooCommerce store, and the [product page on sharkdropship.com](https://sharkdropship.com/majestic) walks through each widget. The plugin is free, and the included templates let you try everything on your own product pages in minutes.

== Screenshots ==

1. Sticky add to cart bar on a mobile WooCommerce product page in Elementor — the buy button stays on screen.
2. Sale countdown timer widget counting down to the product's WooCommerce sale end date.
3. Low stock alert with stock bar, next to trust & payment badges on a product page.
4. The Majestic dashboard: store checks, widget states and quick actions.
5. The 4-step setup wizard: checks, widget choice and your first template.
6. The widget manager: switch each of the five WooCommerce conversion widgets on or off.

== Changelog ==

= 2.0.3 =
* Listing update: refreshed WordPress.org description — official 1-minute demo video, link to the product page on sharkdropship.com, clearer widget summaries and screenshot captions. No functional changes.

= 2.0.2 =
* CRITICAL FIX: the conversion widgets could trigger a PHP fatal error ("critical error") on sites running current Elementor versions, because the widget base class redeclared an Elementor core method. The internal rendering method was renamed so it can never collide with Elementor again. If your pages showed a critical error with 2.0.0/2.0.1, update now.
* FIX: the Sticky Add to Cart bar could render squeezed to a ~30px column when the "Content max width" setting was left at its default (0 = full width). The max width is now applied only when a positive value is set; existing saved values keep working.

= 2.0.1 =
* Fixed the plugin listing short description (was truncated at 150 characters). No functional changes.

= 2.0.0 =
* NEW: Sticky Add to Cart Bar — appears when the buy button scrolls away; variations, quantity, AJAX add to cart.
* NEW: Sale Countdown Timer — automatic mode linked to WooCommerce sale dates, plus manual and evergreen modes.
* NEW: Low Stock Alert — real stock quantity, threshold, stock bar.
* NEW: Trust & Payment Badges — payment marks + editable trust items.
* NEW: Buy Now Button — add to cart and straight to checkout, optional empty-cart mode.
* NEW: Display Rules on every conversion widget (devices, visitors, categories, tags, products, stock state).
* NEW: Widget manager (Majestic → Widgets) — enable/disable each of the five conversion widgets.
* NEW: Dashboard and 4-step setup wizard.
* NEW: Free Elementor template kit — 3 product-page templates (Majestic → Templates).
* RETIRED: the classic 1.x widgets (cards, galleries, timelines, social, quiz) were removed in this release — Majestic is now a focused WooCommerce conversion pack. Pages built with a classic widget will show Elementor's missing-widget placeholder for that block; stay on 1.0.9 if you rely on them.
* Compatibility: WordPress 7.2, WooCommerce 11.4, Elementor 4.4. PHP 7.4+.

= 1.0.9 =
* Last 1.x release (cards, galleries, timelines, social widgets).

= 1.0.7 =
* Add Swift card list widget. Add Icon card list widget. Fix bugs in Prime widget.

= 1.0.6 =
* Add Prime card list widget.

= 1.0.5 =
* Add Creative card list widget. Add Trend card list widget.

= 1.0.0 =
* Initial release of Majestic Cards Addons for Elementor.

== Upgrade Notice ==

= 2.0.3 =
Listing-only update: description, demo video and links refreshed. No functional changes.

= 2.0.2 =
Hotfix: fixes a possible "critical error" with current Elementor versions and a sticky bar width bug. Update recommended for everyone on 2.0.x.

= 2.0.1 =
Listing fix only: the short description was truncated at 150 characters. No functional changes.

= 2.0.0 =
Majestic becomes a focused WooCommerce conversion pack: sticky add to cart, sale countdown timer, low stock alerts, trust badges and Buy Now — plus a setup wizard, a widget manager and free product-page templates. Note: the classic 1.x widgets (cards, galleries, timelines, social, quiz) were retired in this release; pages using them will show Elementor's missing-widget placeholder. Stay on 1.0.9 if you rely on the classic widgets.
