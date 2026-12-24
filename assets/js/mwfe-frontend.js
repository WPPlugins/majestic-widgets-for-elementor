/* Majestic Widgets for Elementor — conversion widgets frontend.
   Vanilla JS (no jQuery dependency). Loaded only on pages using the widgets.
   Handles: countdown timers (fixed / WooCommerce sale dates / evergreen),
   the sticky add-to-cart bar (visibility, variations, AJAX add to cart),
   and Buy Now variation validation. */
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

	function init() {
		document.querySelectorAll('[data-mwfe-countdown]').forEach(initCountdown);
		document.querySelectorAll('[data-mwfe-sticky]').forEach(initSticky);
		document.querySelectorAll('[data-mwfe-buy-now]').forEach(initBuyNow);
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
		});
	}
})();
