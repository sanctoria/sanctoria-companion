/**
 * Speed check: run mobile and desktop PageSpeed Insights tests.
 */
(function () {
	'use strict';

	var cfg = window.sanctoriaCompanionSpeed;
	if (!cfg) {
		return;
	}

	var form = document.getElementById('sc-speed-run');
	var results = document.getElementById('sc-speed-results');
	var submit = document.getElementById('sc-speed-submit');
	var urlInput = document.getElementById('sc-speed-url');
	if (!form || !results || !submit || !urlInput) {
		return;
	}

	function post(strategy, url, force) {
		var body = new window.FormData();
		body.append('action', 'sanctoria_companion_speed_check');
		body.append('nonce', cfg.nonce);
		body.append('url', url);
		body.append('strategy', strategy);
		if (force) {
			body.append('force', '1');
		}
		return window.fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		}).then(function (response) {
			return response.json().then(function (payload) {
				return { ok: response.ok, payload: payload };
			});
		});
	}

	function columnFromError(strategy, message) {
		var section = document.createElement('section');
		section.className = 'sc-speed-col sc-speed-col--error';
		section.setAttribute('data-strategy', strategy);
		var h = document.createElement('h3');
		h.textContent = strategy === 'desktop' ? 'Desktop' : 'Mobile';
		var p = document.createElement('p');
		p.className = 'sc-speed-error';
		p.setAttribute('role', 'alert');
		p.textContent = message || cfg.i18n.error;
		section.appendChild(h);
		section.appendChild(p);
		return section;
	}

	function htmlColumn(strategy, payload) {
		var wrap = document.createElement('div');
		if (payload && payload.success && payload.data && payload.data.html) {
			wrap.innerHTML = payload.data.html;
		} else {
			var message = (payload && payload.data && payload.data.message) ? payload.data.message : cfg.i18n.error;
			if (payload && payload.data && payload.data.html) {
				wrap.innerHTML = payload.data.html;
			} else {
				wrap.appendChild(columnFromError(strategy, message));
			}
		}
		return wrap.firstElementChild || wrap;
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		var url = (urlInput.value || cfg.homeUrl).trim();
		submit.disabled = true;
		results.setAttribute('aria-busy', 'true');
		results.innerHTML = '<p class="sc-speed-running" role="status">' +
			'<span class="sc-speed-spinner" aria-hidden="true"></span> ' +
			cfg.i18n.running +
			'</p>';

		var force = true;
		window.Promise.all([
			post('mobile', url, force).catch(function () {
				return { ok: false, payload: { success: false, data: { message: cfg.i18n.error } } };
			}),
			post('desktop', url, force).catch(function () {
				return { ok: false, payload: { success: false, data: { message: cfg.i18n.error } } };
			})
		]).then(function (parts) {
			var grid = document.createElement('div');
			grid.className = 'sc-speed-grid';
			grid.appendChild(htmlColumn('mobile', parts[0].payload));
			grid.appendChild(htmlColumn('desktop', parts[1].payload));
			results.innerHTML = '';
			results.appendChild(grid);
		}).finally(function () {
			submit.disabled = false;
			results.setAttribute('aria-busy', 'false');
		});
	});
})();
