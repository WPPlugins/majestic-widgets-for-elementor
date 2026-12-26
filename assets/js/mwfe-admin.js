/* Majestic Widgets — admin JS: widget toggles, template import, wizard. */
(function () {
	'use strict';

	var cfg = window.mwfeAdmin || { i18n: {} };

	function post(data) {
		var body = new URLSearchParams();
		Object.keys(data).forEach(function (k) {
			if (data[k] && typeof data[k] === 'object') {
				Object.keys(data[k]).forEach(function (sub) { body.set(k + '[' + sub + ']', data[k][sub]); });
			} else {
				body.set(k, data[k]);
			}
		});
		body.set('nonce', cfg.nonce);
		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) { return r.json(); });
	}

	/* ---------- Widget toggles (dashboard + manager) ---------- */
	document.querySelectorAll('[data-mwfe-toggle]').forEach(function (input) {
		input.addEventListener('change', function () {
			var key = input.getAttribute('data-mwfe-toggle');
			var enabled = input.checked;
			// Keep every switch for the same widget in sync (dashboard + manager).
			document.querySelectorAll('[data-mwfe-toggle="' + key + '"]').forEach(function (other) { other.checked = enabled; });
			post({ action: 'mwfe_toggle_widget', key: key, enabled: enabled ? '1' : '' }).then(function (res) {
				if (res && res.success) {
					document.querySelectorAll('[data-mwfe-flash="' + key + '"]').forEach(function (flash) {
						flash.classList.add('mwfe-show');
						window.setTimeout(function () { flash.classList.remove('mwfe-show'); }, 1600);
					});
				} else {
					input.checked = !enabled;
					window.alert((res && res.data && res.data.message) || cfg.i18n.failed || 'Error');
				}
			}).catch(function () {
				input.checked = !enabled;
				window.alert(cfg.i18n.failed || 'Error');
			});
		});
	});

	/* ---------- Template import ---------- */
	document.querySelectorAll('[data-mwfe-import]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var slug = btn.getAttribute('data-mwfe-import');
			var msg = document.querySelector('[data-mwfe-import-msg="' + slug + '"]');
			btn.disabled = true;
			if (msg) { msg.className = 'mwfe-import-msg'; msg.textContent = cfg.i18n.importing || 'Importing…'; }
			post({ action: 'mwfe_import_template', template: slug }).then(function (res) {
				btn.disabled = false;
				if (res && res.success) {
					if (msg) {
						msg.className = 'mwfe-import-msg mwfe-ok';
						msg.innerHTML = '';
						var span = document.createElement('span');
						span.textContent = cfg.i18n.imported || 'Imported!';
						msg.appendChild(span);
						if (res.data.edit_url) {
							msg.appendChild(document.createTextNode(' '));
							var a = document.createElement('a');
							a.href = res.data.edit_url;
							a.textContent = cfg.i18n.openEditor || 'Open in Elementor';
							msg.appendChild(a);
						}
					}
					if (res.data.edit_url) { window.location.href = res.data.edit_url; }
				} else if (msg) {
					msg.className = 'mwfe-import-msg mwfe-bad';
					msg.textContent = (res && res.data && res.data.message) || cfg.i18n.failed || 'Error';
				}
			}).catch(function () {
				btn.disabled = false;
				if (msg) { msg.className = 'mwfe-import-msg mwfe-bad'; msg.textContent = cfg.i18n.failed || 'Error'; }
			});
		});
	});

	/* ---------- Wizard ---------- */
	var steps = document.querySelectorAll('[data-mwfe-step]');
	if (steps.length) {
		function goTo(n) {
			steps.forEach(function (s) { s.classList.toggle('mwfe-active', s.getAttribute('data-mwfe-step') === String(n)); });
			document.querySelectorAll('[data-mwfe-progress]').forEach(function (p) {
				p.classList.toggle('mwfe-on', parseInt(p.getAttribute('data-mwfe-progress'), 10) <= n);
			});
			window.scrollTo({ top: 0, behavior: 'smooth' });
		}
		function wizardWidgetStates() {
			var map = {};
			document.querySelectorAll('[data-mwfe-wizard-widget]').forEach(function (input) {
				map[input.getAttribute('data-mwfe-wizard-widget')] = input.checked ? '1' : '0';
			});
			return map;
		}
		function wizardTelemetry() {
			// Opt-in usage sharing (2.2): '1' only when the step-4
			// checkbox is ticked; the server honours '1' as consent
			// and ignores anything else.
			var box = document.querySelector('[data-mwfe-wizard-telemetry]');
			return box && box.checked ? '1' : '0';
		}
		document.querySelectorAll('[data-mwfe-next]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var n = parseInt(btn.getAttribute('data-mwfe-next'), 10);
				if (n === 4) {
					// Leaving step 3 → persist widget choices.
					post({ action: 'mwfe_wizard_save', widgets: wizardWidgetStates() }).catch(function () {});
				}
				goTo(n);
			});
		});
		document.querySelectorAll('[data-mwfe-finish]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				btn.disabled = true;
				post({ action: 'mwfe_wizard_save', widgets: wizardWidgetStates(), complete: '1', telemetry: wizardTelemetry() }).then(function () {
					window.location.href = 'admin.php?page=mwfe-dashboard';
				}).catch(function () {
					window.location.href = 'admin.php?page=mwfe-dashboard';
				});
			});
		});
	}
})();
