(function () {
	'use strict';
	if (typeof window.eositeSgrdFront === 'undefined' || !window.eositeSgrdFront.endpoint) {
		return;
	}
	document.addEventListener('click', function (ev) {
		var link = ev.target && ev.target.closest ? ev.target.closest('a[data-sgrd-track="1"]') : null;
		if (!link) {
			return;
		}
		var host = link.closest('[data-sgrd-slug]');
		if (!host) {
			return;
		}
		var payload = JSON.stringify({
			slug: host.getAttribute('data-sgrd-slug') || '',
			slot: host.getAttribute('data-sgrd-slot') || 'box'
		});
		if (navigator.sendBeacon) {
			var blob = new Blob([payload], { type: 'application/json' });
			navigator.sendBeacon(window.eositeSgrdFront.endpoint, blob);
		} else if (window.fetch) {
			window.fetch(window.eositeSgrdFront.endpoint, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: payload,
				keepalive: true
			});
		}
	}, true);
})();
