(function () {
  'use strict';

  var cfg = window.ShelfPulseAdmin || {};
  var toast = document.getElementById('sp-toast');

  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('is-visible');
    setTimeout(function () { toast.classList.remove('is-visible'); }, 2600);
  }

  function postAjax(action, params, cb) {
    var body = new URLSearchParams(Object.assign({ action: action, nonce: cfg.nonce || '' }, params || {}));
    fetch(cfg.ajaxUrl || window.ajaxurl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString()
    }).then(function (r) { return r.json(); }).then(cb).catch(function () {
      showToast('Network request error.');
    });
  }

  document.querySelectorAll('.sp-tab').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-tab');
      document.querySelectorAll('.sp-tab').forEach(function (t) { t.classList.toggle('is-active', t === btn); });
      document.querySelectorAll('.sp-pane').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-pane') === target); });
    });
  });

  document.querySelectorAll('.sp-bar-fill[data-width]').forEach(function (el) {
    el.style.width = Math.min(100, Math.max(4, Number(el.getAttribute('data-width') || 0))) + '%';
  });

  document.querySelectorAll('.sp-copy-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var val = btn.getAttribute('data-copy') || '';
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(val).then(function () { showToast('Copied: ' + val); });
      }
    });
  });

  var prodForm = document.getElementById('sp-product-form');
  if (prodForm) {
    prodForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(prodForm);
      var obj = {};
      fd.forEach(function (v, k) { obj[k] = v; });
      postAjax('shelfpulse_save_product', obj, function (res) {
        showToast((res && res.data && res.data.message) || 'Saved');
        if (res && res.success) {
          setTimeout(function () { window.location.reload(); }, 450);
        }
      });
    });
  }

  var clearBtn = document.getElementById('sp-clear-form-btn');
  if (clearBtn && prodForm) {
    clearBtn.addEventListener('click', function () { prodForm.reset(); });
  }

  document.querySelectorAll('.sp-edit-prod-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var asin = btn.getAttribute('data-asin');
      var item = (cfg.catalog || []).find(function (p) { return p.asin === asin; });
      if (!item || !prodForm) return;
      Object.keys(item).forEach(function (key) {
        var input = prodForm.querySelector('[name="' + key + '"]');
        if (input) input.value = item[key] || '';
      });
      prodForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  document.querySelectorAll('.sp-del-prod-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var asin = btn.getAttribute('data-asin');
      postAjax('shelfpulse_delete_product', { asin: asin }, function (res) {
        showToast((res && res.data && res.data.message) || 'Deleted');
        if (res && res.success) {
          setTimeout(function () { window.location.reload(); }, 450);
        }
      });
    });
  });

  var seedBtn = document.getElementById('sp-seed-demo-btn');
  if (seedBtn) {
    seedBtn.addEventListener('click', function () {
      postAjax('shelfpulse_seed_demo', {}, function (res) {
        showToast((res && res.data && res.data.message) || 'Loaded');
        if (res && res.success) {
          setTimeout(function () { window.location.reload(); }, 450);
        }
      });
    });
  }

  var scanBtn = document.getElementById('sp-run-health-btn');
  if (scanBtn) {
    scanBtn.addEventListener('click', function () {
      var probe = document.getElementById('sp-probe-images-chk');
      scanBtn.disabled = true;
      postAjax('shelfpulse_run_health', { probe_images: probe && probe.checked ? '1' : '0' }, function (res) {
        scanBtn.disabled = false;
        showToast((res && res.data && res.data.message) || 'Scan finished');
        if (res && res.success) {
          setTimeout(function () { window.location.reload(); }, 500);
        }
      });
    });
  }

  document.querySelectorAll('.sp-repair-post-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      postAjax('shelfpulse_repair_post', { post_id: btn.getAttribute('data-post') }, function (res) {
        showToast((res && res.data && res.data.message) || 'Repaired');
      });
    });
  });

  var settingsForm = document.getElementById('sp-settings-form');
  if (settingsForm) {
    settingsForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(settingsForm);
      var data = {};
      fd.forEach(function (v, k) { data[k] = v; });
      postAjax('shelfpulse_save_settings', data, function (res) {
        showToast((res && res.data && res.data.message) || 'Saved');
      });
    });
  }

  var exportBtn = document.getElementById('sp-export-json-btn');
  if (exportBtn) {
    exportBtn.addEventListener('click', function () {
      var blob = new Blob([JSON.stringify(cfg.catalog || [], null, 2)], { type: 'application/json' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'shelfpulse-catalog.json';
      a.click();
    });
  }

  var searchInput = document.getElementById('sp-catalog-search');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      var q = searchInput.value.trim().toLowerCase();
      document.querySelectorAll('#sp-catalog-table tbody tr[data-sp-row]').forEach(function (tr) {
        var hay = tr.getAttribute('data-sp-row') || '';
        tr.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
      });
    });
  }

  var importToggle = document.getElementById('sp-import-toggle-btn');
  var importBox = document.getElementById('sp-import-box');
  if (importToggle && importBox) {
    importToggle.addEventListener('click', function () {
      importBox.hidden = !importBox.hidden;
    });
  }

  var importRun = document.getElementById('sp-import-run-btn');
  var importTxt = document.getElementById('sp-import-json-txt');
  if (importRun && importTxt) {
    importRun.addEventListener('click', function () {
      var payload = importTxt.value.trim();
      if (!payload) { showToast('Paste valid JSON array first.'); return; }
      importRun.disabled = true;
      postAjax('shelfpulse_import_json', { payload: payload }, function (res) {
        importRun.disabled = false;
        showToast((res && res.data && res.data.message) || 'Imported');
        if (res && res.success) {
          setTimeout(function () { window.location.reload(); }, 450);
        }
      });
    });
  }
})();
