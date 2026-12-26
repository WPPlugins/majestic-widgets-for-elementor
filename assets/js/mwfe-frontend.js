/* Majestic Widgets for Elementor — conversion widgets frontend.
   Vanilla JS (no jQuery dependency). Loaded only on pages using the widgets.
   Handles: countdown timers (fixed / WooCommerce sale dates / evergreen /
   shipping cutoff), the sticky add-to-cart bar (visibility, variations,
   AJAX add to cart), Buy Now variation validation, the free-shipping
   progress bar (live cart updates), Frequently Bought Together (live
   bundle total, grouped AJAX add to cart), the Estimated Delivery Date
   countdown (with its post-cutoff promise swap), and the local
   engagement counters (a view is counted when a widget really enters
   the viewport; counters live in the site's own database — nothing
   leaves the site). */
(function () {
	'use strict';

	var cfg = window.mwfeFrontend || { i18n: {} };

	function pad(n) { return (n < 10 ? '0' : '') + n; }

	/* ------------------------------------------------------------------
	 * Countdown
	 * ---------------------------------------------------------------- */
	function countdownDeadline(el) {
		var target = parseInt(el.getAttribute('data-target'), 10) || 0;
		if (target > 0) {
			return target * 1000;
		}
		var hours = parseInt(el.getAttribute('data-evergreen-hours'), 10) || 0;
		if (hours > 0) {
			var key = el.getAttribute('data-storage-key') || 'mwfe_ev';
			var restart = el.getAttribute('data-evergreen-restart') || 'never';
			var now = Date.now();
			var stored = 0;
			try { stored = parseInt(window.localStorage.getItem(key), 10) || 0; } catch (e) { stored = 0; }
			if (!stored || stored <= now) {
				if (stored && stored <= now && restart !== 'always') {
					return stored; // Stay expired.
				}
				stored = now + hours * 3600 * 1000;
				try { window.localStorage.setItem(key, String(stored)); } catch (e) { /* private mode */ }
			}
			return stored;
		}
		return 0;
	}

	function countdownExpire(el) {
		var behavior = el.getAttribute('data-expired-behavior') || 'message';
		if (behavior === 'hide') {
			el.style.display = 'none';
			return;
		}
		var msg = el.getAttribute('data-expired-message') || '';
		el.classList.add('mwfe-countdown-expired');
		el.innerHTML = '';
		var span = document.createElement('span');
		span.className = 'mwfe-countdown-message';
		span.textContent = msg;
		el.appendChild(span);
	}

	function initCountdown(el) {
		var deadline = countdownDeadline(el);
		if (!deadline) { return; }
		var units = {};
		el.querySelectorAll('[data-unit]').forEach(function (u) { units[u.getAttribute('data-unit')] = u; });
		var done = false;
		function tick() {
			var diff = Math.floor((deadline - Date.now()) / 1000);
			if (diff <= 0) {
				if (!done) { done = true; countdownExpire(el); }
				return false;
			}
			var d = Math.floor(diff / 86400);
			var h = Math.floor((diff % 86400) / 3600);
			var m = Math.floor((diff % 3600) / 60);
			var s = diff % 60;
			if (units.days) { units.days.textContent = pad(d); }
			if (units.hours) { units.hours.textContent = pad(h); }
			if (units.minutes) { units.minutes.textContent = pad(m); }
			if (units.seconds) { units.seconds.textContent = pad(s); }
			return true;
		}
		if (tick()) {
			var timer = window.setInterval(function () { if (!tick()) { window.clearInterval(timer); } }, 1000);
		}
	}

	/* ------------------------------------------------------------------
	 * Variation matching (shared by sticky bar & buy now)
	 * ---------------------------------------------------------------- */
	function readChoices(container) {
		var chosen = {};
		container.querySelectorAll('.mwfe-variation-select').forEach(function (sel) {
			chosen[sel.getAttribute('data-attribute')] = sel.value;
		});
		return chosen;
	}

	function matchVariation(variations, chosen) {
		var complete = true;
		Object.keys(chosen).forEach(function (k) { if (!chosen[k]) { complete = false; } });
		var found = null;
		for (var i = 0; i < variations.length; i++) {
			var v = variations[i];
			var ok = true;
			Object.keys(v.attributes).forEach(function (attr) {
				var want = chosen[attr];
				var has = v.attributes[attr];
				if (want && has && want !== has) { ok = false; }
				if (want && !has) { ok = false; }
			});
			if (ok) { found = v; break; }
		}
		return { variation: found, complete: complete };
	}

	function parseVariations(el) {
		try { return JSON.parse(el.getAttribute('data-variations') || '[]'); } catch (e) { return []; }
	}

	/* ------------------------------------------------------------------
	 * Sticky Add to Cart bar
	 * ---------------------------------------------------------------- */
	function initSticky(bar) {
		var dismissedKey = 'mwfe_sticky_dismissed_' + bar.getAttribute('data-product-id');
		try {
			if (window.sessionStorage.getItem(dismissedKey)) {
				bar.classList.add('mwfe-sticky-dismissed');
				return;
			}
		} catch (e) { /* ignore */ }

		var trigger = bar.getAttribute('data-trigger') || 'after_button';
		var threshold = parseInt(bar.getAttribute('data-threshold'), 10) || 500;
		var visible = false;

		function setVisible(v) {
			if (v === visible) { return; }
			visible = v;
			bar.classList.toggle('mwfe-sticky-visible', v);
		}

		if (trigger === 'always') {
			setVisible(true);
		} else if (trigger === 'after_button' && 'IntersectionObserver' in window) {
			var anchor = document.querySelector('form.cart .single_add_to_cart_button, form.cart, .single_add_to_cart_button');
			if (anchor) {
				var seen = false;
				var io = new IntersectionObserver(function (entries) {
					entries.forEach(function (entry) {
						if (entry.isIntersecting) { seen = true; setVisible(false); }
						else if (seen) { setVisible(true); }
					});
				}, { threshold: 0 });
				io.observe(anchor);
			} else {
				window.addEventListener('scroll', function () { setVisible(window.scrollY > threshold); }, { passive: true });
			}
		} else {
			window.addEventListener('scroll', function () { setVisible(window.scrollY > threshold); }, { passive: true });
			setVisible(window.scrollY > threshold);
		}

		var closeBtn = bar.querySelector('.mwfe-sticky-close');
		if (closeBtn) {
			closeBtn.addEventListener('click', function () {
				bar.classList.add('mwfe-sticky-dismissed');
				try { window.sessionStorage.setItem(dismissedKey, '1'); } catch (e) { /* ignore */ }
			});
		}

		/* Variations */
		var variations = parseVariations(bar);
		var priceEl = bar.querySelector('.mwfe-sticky-price');
		var imgEl = bar.querySelector('.mwfe-sticky-thumb img');
		var defaultPrice = priceEl ? priceEl.innerHTML : '';
		var defaultImg = imgEl ? imgEl.getAttribute('src') : '';

		function currentSelection() {
			if (!variations.length) { return { variation: null, complete: true, chosen: {} }; }
			var chosen = readChoices(bar);
			var res = matchVariation(variations, chosen);
			if (res.complete && res.variation) {
				if (priceEl && res.variation.price_html) { priceEl.innerHTML = res.variation.price_html; }
				if (imgEl && res.variation.image && res.variation.image.src) { imgEl.setAttribute('src', res.variation.image.src); }
			} else {
				if (priceEl) { priceEl.innerHTML = defaultPrice; }
				if (imgEl && defaultImg) { imgEl.setAttribute('src', defaultImg); }
			}
			res.chosen = chosen;
			return res;
		}
		bar.querySelectorAll('.mwfe-variation-select').forEach(function (sel) {
			sel.addEventListener('change', currentSelection);
		});

		/* Add to cart */
		var btn = bar.querySelector('.mwfe-sticky-atc');
		if (!btn) { return; }
		btn.addEventListener('click', function () {
			var sel = currentSelection();
			if (variations.length && (!sel.complete || !sel.variation)) {
				var original = btn.textContent;
				btn.textContent = cfg.i18n.chooseOptions || 'Please choose the product options first.';
				window.setTimeout(function () { btn.textContent = original; }, 2200);
				var firstEmpty = bar.querySelector('.mwfe-variation-select');
				if (firstEmpty) { firstEmpty.focus(); }
				return;
			}
			var qtyInput = bar.querySelector('.mwfe-qty-input');
			var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
			var productId = bar.getAttribute('data-product-id');

			var fallbackUrl = '?add-to-cart=' + encodeURIComponent(productId) + '&quantity=' + qty;
			if (sel.variation) {
				fallbackUrl += '&variation_id=' + sel.variation.variation_id;
				Object.keys(sel.chosen).forEach(function (k) { fallbackUrl += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(sel.chosen[k]); });
			}

			if (!cfg.wcAjaxUrl) { window.location.href = fallbackUrl; return; }

			btn.disabled = true;
			var body = new URLSearchParams();
			body.set('product_id', productId);
			body.set('quantity', String(qty));
			if (sel.variation) {
				body.set('variation_id', String(sel.variation.variation_id));
				Object.keys(sel.chosen).forEach(function (k) { body.set(k, sel.chosen[k]); });
			}
			fetch(cfg.wcAjaxUrl.replace('%%endpoint%%', 'add_to_cart'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			}).then(function (r) { return r.json(); }).then(function (data) {
				btn.disabled = false;
				if (data && !data.error) {
					btn.classList.add('mwfe-added');
					var original = btn.textContent;
					btn.textContent = '✓ ' + (cfg.i18n.added || 'Added to cart');
					// Apply WooCommerce cart fragments when jQuery is around.
					if (window.jQuery && data.fragments) {
						window.jQuery.each(data.fragments, function (selector, html) {
							var $el = window.jQuery(selector);
							if ($el.length) { $el.replaceWith(html); }
						});
						window.jQuery(document.body).trigger('added_to_cart', [data.fragments, data.cart_hash, window.jQuery(btn)]);
					}
					if (!bar.querySelector('.mwfe-sticky-view-cart') && data.cart_url) {
						var link = document.createElement('a');
						link.className = 'mwfe-sticky-view-cart';
						link.href = data.cart_url;
						link.textContent = cfg.i18n.viewCart || 'View cart';
						btn.parentNode.insertBefore(link, btn.nextSibling);
					}
					window.setTimeout(function () { btn.classList.remove('mwfe-added'); btn.textContent = original; }, 3000);
				} else {
					window.location.href = fallbackUrl;
				}
			}).catch(function () {
				btn.disabled = false;
				window.location.href = fallbackUrl;
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Buy Now
	 * ---------------------------------------------------------------- */
	function initBuyNow(wrap) {
		var btn = wrap.querySelector('.mwfe-buy-now');
		if (!btn) { return; }
		var variations = parseVariations(wrap);
		var errorEl = wrap.querySelector('.mwfe-buy-now-error');
		btn.addEventListener('click', function (ev) {
			if (btn.classList.contains('mwfe-buy-now-disabled')) { ev.preventDefault(); return; }
			if (!variations.length) { return; } // Plain link flow.
			var chosen = readChoices(wrap);
			var res = matchVariation(variations, chosen);
			if (!res.complete || !res.variation) {
				ev.preventDefault();
				if (errorEl) {
					errorEl.textContent = cfg.i18n.chooseOptions || 'Please choose the product options first.';
					errorEl.hidden = false;
				}
				var first = wrap.querySelector('.mwfe-variation-select');
				if (first) { first.focus(); }
				return;
			}
			ev.preventDefault();
			var url = wrap.getAttribute('data-base-url');
			var sep = url.indexOf('?') === -1 ? '?' : '&';
			url += sep + 'variation_id=' + encodeURIComponent(res.variation.variation_id);
			Object.keys(chosen).forEach(function (k) { url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(chosen[k]); });
			window.location.href = url;
		});
	}

	/* ------------------------------------------------------------------
	 * Frequently Bought Together (2.3)
	 * ---------------------------------------------------------------- */
	function initFbt(root) {
		var checks = Array.prototype.slice.call(root.querySelectorAll('[data-mwfe-fbt-check]'));
		var totalEl = root.querySelector('[data-mwfe-fbt-total]');
		var btn = root.querySelector('[data-mwfe-fbt-add]');
		var msg = root.querySelector('[data-mwfe-fbt-msg]');
		if (!checks.length || !btn) { return; }

		function selected() {
			return checks.filter(function (c) { return c.checked; });
		}
		function refreshTotal() {
			var total = selected().reduce(function (sum, c) {
				return sum + (parseFloat(c.getAttribute('data-price')) || 0);
			}, 0);
			// formatPrice() returns WooCommerce price HTML (currency symbol
			// entity + format string), the same markup wc_price() renders
			// server-side — it must go in as HTML, not text, or the entities
			// would show literally (e.g. "27,48&nbsp;&euro;").
			if (totalEl) { totalEl.innerHTML = formatPrice(total); }
			return total;
		}
		checks.forEach(function (c) { c.addEventListener('change', refreshTotal); });
		refreshTotal();

		btn.addEventListener('click', function () {
			var picked = selected();
			if (!picked.length) {
				if (msg) {
					msg.hidden = false;
					msg.textContent = cfg.i18n.selectAtLeastOne || 'Select at least one product first.';
				}
				return;
			}
			if (msg) { msg.hidden = true; }
			var ids = picked.map(function (c) { return c.getAttribute('data-product-id'); }).join(',');
			var fallbackUrl = '?add-to-cart=' + encodeURIComponent(picked[0].getAttribute('data-product-id'));
			if (!cfg.wcAjaxUrl) { window.location.href = fallbackUrl; return; }

			btn.disabled = true;
			var body = new URLSearchParams();
			body.set('product_ids', ids);
			fetch(cfg.wcAjaxUrl.replace('%%endpoint%%', 'mwfe_fbt_add'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			}).then(function (r) { return r.json(); }).then(function (data) {
				btn.disabled = false;
				var payload = data && data.data ? data.data : null;
				if (data && data.success && payload && payload.added > 0) {
					var original = btn.textContent;
					btn.classList.add('mwfe-fbt-added');
					btn.textContent = '✓ ' + (cfg.i18n.addedBundle || 'Added to cart');
					if (window.jQuery) {
						window.jQuery(document.body).trigger('added_to_cart', [{}, '', window.jQuery(btn)]);
					}
					if (payload.cart_url && !root.querySelector('.mwfe-fbt-view-cart')) {
						var link = document.createElement('a');
						link.className = 'mwfe-fbt-view-cart';
						link.href = payload.cart_url;
						link.textContent = cfg.i18n.viewCart || 'View cart';
						btn.parentNode.insertBefore(link, btn.nextSibling);
					}
					window.setTimeout(function () {
						btn.classList.remove('mwfe-fbt-added');
						btn.textContent = original;
					}, 3000);
				} else if (msg) {
					msg.hidden = false;
					msg.textContent = cfg.i18n.error || 'Something went wrong. Please try again.';
				}
			}).catch(function () {
				btn.disabled = false;
				if (msg) {
					msg.hidden = false;
					msg.textContent = cfg.i18n.error || 'Something went wrong. Please try again.';
				}
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Estimated Delivery Date (2.3)
	 * The server renders the current promise plus the NEXT one (the
	 * promise that becomes true when the cutoff passes); when the
	 * countdown reaches zero we swap once, without a page reload.
	 * ---------------------------------------------------------------- */
	function initDelivery(el) {
		var timerEl = el.querySelector('[data-mwfe-delivery-timer]');
		var promiseEl = el.querySelector('[data-mwfe-delivery-promise]');
		var target = parseInt(el.getAttribute('data-target'), 10) || 0;
		var swapped = false;
		if (!timerEl || !target) { return; }
		function tick() {
			var diff = Math.floor((target * 1000 - Date.now()) / 1000);
			if (diff <= 0) {
				if (!swapped) {
					swapped = true;
					var nextTarget = parseInt(el.getAttribute('data-next-target'), 10) || 0;
					var nextPromise = el.getAttribute('data-next-promise') || '';
					if (promiseEl && nextPromise) { promiseEl.textContent = nextPromise; }
					if (nextTarget > target) {
						target = nextTarget;
						return true; // Keep counting toward the next cutoff.
					}
				}
				var orderLine = el.querySelector('.mwfe-delivery-order');
				if (orderLine) { orderLine.style.display = 'none'; }
				return false;
			}
			var h = Math.floor(diff / 3600);
			var m = Math.floor((diff % 3600) / 60);
			var s = diff % 60;
			timerEl.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);
			return true;
		}
		if (tick()) {
			var timer = window.setInterval(function () { if (!tick()) { window.clearInterval(timer); } }, 1000);
		}
	}

	/* ------------------------------------------------------------------
	 * Engagement counters (views & clicks, counted on this site only)
	 * ---------------------------------------------------------------- */
	function sendStat(widget, type) {
		if (!cfg.ajaxUrl || !widget) { return; }
		var body = new URLSearchParams();
		body.set('action', 'mwfe_track');
		body.set('widget', widget);
		body.set('type', type);
		var payload = body.toString();
		if (navigator.sendBeacon) {
			try {
				navigator.sendBeacon(cfg.ajaxUrl, new Blob([payload], { type: 'application/x-www-form-urlencoded; charset=UTF-8' }));
				return;
			} catch (e) { /* fall through to fetch */ }
		}
		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			keepalive: true,
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: payload
		}).catch(function () { /* counters are best-effort */ });
	}

	function initStats() {
		var viewEls = document.querySelectorAll('[data-mwfe-stat-view]');
		if (viewEls.length) {
			if ('IntersectionObserver' in window) {
				var io = new IntersectionObserver(function (entries) {
					entries.forEach(function (entry) {
						if (entry.isIntersecting) {
							io.unobserve(entry.target);
							sendStat(entry.target.getAttribute('data-mwfe-stat-view'), 'views');
						}
					});
				}, { threshold: 0.15 });
				viewEls.forEach(function (el) { io.observe(el); });
			} else {
				viewEls.forEach(function (el) { sendStat(el.getAttribute('data-mwfe-stat-view'), 'views'); });
			}
		}
		document.addEventListener('click', function (ev) {
			var t = ev.target && ev.target.closest ? ev.target.closest('[data-mwfe-stat-click]') : null;
			if (t) { sendStat(t.getAttribute('data-mwfe-stat-click'), 'clicks'); }
		});
	}

	/* ------------------------------------------------------------------
	 * Free Shipping progress bar
	 * ---------------------------------------------------------------- */
	function formatPrice(amount) {
		var p = cfg.price || {};
		var decimals = typeof p.decimals === 'number' ? p.decimals : 2;
		var decSep = p.decimalSep || '.';
		var thouSep = typeof p.thousandSep === 'string' ? p.thousandSep : ',';
		var fixed = Math.abs(amount).toFixed(decimals);
		var parts = fixed.split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thouSep);
		var num = parts.join(decSep);
		if (amount < 0) { num = '-' + num; }
		var format = p.format || '%1$s%2$s';
		return format.replace('%1$s', p.symbol || '').replace('%2$s', num);
	}

	function updateShipBar(bar, total) {
		var threshold = parseFloat(bar.getAttribute('data-threshold')) || 0;
		if (threshold <= 0) { return; }
		var hideEmpty = bar.getAttribute('data-hide-empty') === '1';
		if (total <= 0 && hideEmpty) {
			bar.style.display = 'none';
			return;
		}
		bar.style.display = '';
		var reached = total >= threshold;
		var percent = reached ? 100 : Math.floor(total / threshold * 100);
		var msg = reached ? (bar.getAttribute('data-msg-reached') || '') : (bar.getAttribute('data-msg-progress') || '');
		msg = msg.replace('{amount}', formatPrice(Math.max(0, threshold - total)))
			.replace('{total}', formatPrice(total))
			.replace('{threshold}', formatPrice(threshold));
		var msgEl = bar.querySelector('.mwfe-shipbar-message');
		if (msgEl) { msgEl.textContent = msg; }
		bar.classList.toggle('mwfe-shipbar-reached', reached);
		var fill = bar.querySelector('.mwfe-shipbar-fill');
		if (fill) { fill.style.width = percent + '%'; }
		var track = bar.querySelector('.mwfe-shipbar-track');
		if (track) { track.setAttribute('aria-valuenow', String(percent)); }
	}

	function refreshShipBars() {
		var bars = document.querySelectorAll('[data-mwfe-shipbar]');
		if (!bars.length || !cfg.wcAjaxUrl) { return; }
		fetch(cfg.wcAjaxUrl.replace('%%endpoint%%', 'mwfe_ship_state'), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (data) {
				var payload = data && data.data ? data.data : data;
				var total = payload && typeof payload.total === 'number' ? payload.total : 0;
				bars.forEach(function (bar) { updateShipBar(bar, total); });
			})
			.catch(function () { /* keep the server-rendered state */ });
	}

	function initShipBars() {
		// WooCommerce announces cart changes through jQuery events on body.
		if (window.jQuery) {
			window.jQuery(document.body).on('added_to_cart removed_from_cart updated_cart_totals', refreshShipBars);
		}
	}

	function init() {
		document.querySelectorAll('[data-mwfe-countdown]').forEach(initCountdown);
		document.querySelectorAll('[data-mwfe-sticky]').forEach(initSticky);
		document.querySelectorAll('[data-mwfe-buy-now]').forEach(initBuyNow);
		document.querySelectorAll('[data-mwfe-fbt]').forEach(initFbt);
		document.querySelectorAll('[data-mwfe-delivery]').forEach(initDelivery);
		initShipBars();
		initStats();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	// Elementor editor / frontend hooks re-run init for freshly rendered widgets.
	if (window.jQuery && window.elementorFrontend) {
		window.jQuery(window).on('elementor/frontend/init', function () {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mwfe-sale-countdown.default', function ($el) {
				$el.find('[data-mwfe-countdown]').each(function () { initCountdown(this); });
			});
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mwfe-sticky-add-to-cart.default', function ($el) {
				$el.find('[data-mwfe-sticky]').each(function () { initSticky(this); });
			});
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mwfe-buy-now.default', function ($el) {
				$el.find('[data-mwfe-buy-now]').each(function () { initBuyNow(this); });
			});
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mwfe-free-shipping.default', function () {
				initShipBars();
			});
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mwfe-frequently-bought.default', function ($el) {
				$el.find('[data-mwfe-fbt]').each(function () { initFbt(this); });
			});
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mwfe-estimated-delivery.default', function ($el) {
				$el.find('[data-mwfe-delivery]').each(function () { initDelivery(this); });
			});
		});
	}
})();
