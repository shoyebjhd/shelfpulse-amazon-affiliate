(function () {
  'use strict';

  var cfg = window.ShelfPulseFront || {};
  if (!cfg.endpoint) return;

  document.addEventListener('click', function (ev) {
    var link = ev.target && ev.target.closest ? ev.target.closest('a[data-sp-track="1"]') : null;
    if (!link) return;
    var host = link.closest('[data-sp-asin]');
    if (!host) return;

    var payload = JSON.stringify({
      asin: host.getAttribute('data-sp-asin') || '',
      slot: host.getAttribute('data-sp-slot') || 'box',
      post_id: Number(cfg.postId || 0)
    });

    if (navigator.sendBeacon) {
      navigator.sendBeacon(cfg.endpoint, new Blob([payload], { type: 'application/json' }));
    } else if (window.fetch) {
      fetch(cfg.endpoint, {
        method: 'POST',
        keepalive: true,
        headers: { 'Content-Type': 'application/json' },
        body: payload
      }).catch(function () {});
    }
  }, { passive: true });
})();
