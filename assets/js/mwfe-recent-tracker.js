/* Majestic Widgets — Recently Viewed tracker (2.3.1).
 *
 * The server-side hook ('wp' → setcookie) never fires on pages served
 * by a full-page cache, so on cached shops the visitor's history would
 * stay empty forever. This tiny script records the view in the browser
 * instead: it merges the current product id into the same cookie the
 * PHP side uses, with the exact same semantics as
 * MWFE_Helpers::merge_recent_viewed() — newest first, deduplicated,
 * capped at 12, 30 days. The product id is localised per page, and the
 * localised data is part of each product page's own cached HTML, so
 * the id stays correct even when the page itself comes from a cache.
 */
(function () {
	'use strict';

	var cfg = window.mwfeRecentTracker || {};
	var productId = parseInt(cfg.productId, 10) || 0;
	if (!productId) { return; }

	var name = cfg.cookieName || 'mwfe_recently_viewed';
	var path = cfg.cookiePath || '/';
	var MAX = 12;
	var DAYS = 30;

	function readRaw() {
		var pairs = document.cookie ? document.cookie.split(';') : [];
		for (var i = 0; i < pairs.length; i++) {
			var pair = pairs[i].replace(/^\s+/, '');
			if (pair.indexOf(name + '=') === 0) {
				var raw = pair.substring(name.length + 1);
				try { raw = decodeURIComponent(raw); } catch (e) { /* keep raw */ }
				return raw;
			}
		}
		return '';
	}

	function parseIds(raw) {
		var out = [];
		if (!raw) { return out; }
		raw.split(',').forEach(function (piece) {
			var id = parseInt(piece, 10) || 0;
			if (id > 0 && out.indexOf(id) === -1) {
				out.push(id);
			}
		});
		return out.slice(0, MAX);
	}

	// Merge: the just-viewed product leads, duplicates collapse, cap 12.
	var merged = [productId];
	parseIds(readRaw()).forEach(function (id) {
		if (id !== productId && merged.length < MAX) {
			merged.push(id);
		}
	});

	// encodeURIComponent keeps the value symmetric with PHP's setcookie()
	// encoding, so the PHP parser reads exactly what the browser wrote.
	var cookie = name + '=' + encodeURIComponent(merged.join(','))
		+ '; expires=' + new Date(Date.now() + DAYS * 24 * 60 * 60 * 1000).toUTCString()
		+ '; path=' + path
		+ '; SameSite=Lax';
	if (window.location.protocol === 'https:') {
		cookie += '; Secure';
	}
	document.cookie = cookie;
})();
