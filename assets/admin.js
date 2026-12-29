(function () {
	'use strict';
	if (typeof window.eositeSgrdData === 'undefined') {
		return;
	}
	var cfg = window.eositeSgrdData;
	var toastEl = document.getElementById('eosite-sgrd-toast');

	function showToast(msg) {
		if (!toastEl) {
			return;
		}
		toastEl.textContent = msg;
		toastEl.classList.add('is-visible');
		window.clearTimeout(toastEl._t);
		toastEl._t = window.setTimeout(function () {
			toastEl.classList.remove('is-visible');
		}, 2800);
	}

	function api(endpoint, payload, method) {
		var reqMethod = method || 'POST';
		var opts = {
			method: reqMethod,
			headers: {
				'X-WP-Nonce': cfg.nonce
			}
		};
		if (reqMethod !== 'GET') {
			opts.headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(payload || {});
		}
		return window.fetch(cfg.restUrl + endpoint, opts).then(function (r) {
			if (!r.ok) {
				throw new Error('HTTP ' + r.status);
			}
			return r.json();
		});
	}

	document.querySelectorAll('.eosite-sgrd-tab').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var tab = btn.getAttribute('data-tab');
			document.querySelectorAll('.eosite-sgrd-tab').forEach(function (b) {
				b.classList.toggle('is-active', b === btn);
				b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
			});
			document.querySelectorAll('.eosite-sgrd-tab-pane').forEach(function (p) {
				p.classList.toggle('is-active', p.getAttribute('data-pane') === tab);
			});
		});
	});

	var saveProdBtn = document.getElementById('eosite-sgrd-save-prod-btn');
	if (saveProdBtn) {
		saveProdBtn.addEventListener('click', function () {
			var getVal = function (id) {
				var el = document.getElementById(id);
				return el ? el.value.trim() : '';
			};
			api('product', {
				slug: getVal('eosite-sgrd-slug'),
				title: getVal('eosite-sgrd-title'),
				merchant_url: getVal('eosite-sgrd-url'),
				asin: getVal('eosite-sgrd-asin'),
				badge: getVal('eosite-sgrd-badge'),
				price: getVal('eosite-sgrd-price'),
				image: getVal('eosite-sgrd-image'),
				specs: getVal('eosite-sgrd-specs'),
				pros: getVal('eosite-sgrd-pros'),
				cons: getVal('eosite-sgrd-cons')
			}).then(function () {
				showToast(cfg.i18n.prodSaved);
				window.setTimeout(function () {
					window.location.reload();
				}, 550);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}

	document.querySelectorAll('.eosite-sgrd-del-prod').forEach(function (btn) {
		btn.addEventListener('click', function () {
			api('product-delete', { slug: btn.getAttribute('data-slug') }).then(function () {
				showToast(cfg.i18n.prodDeleted);
				window.setTimeout(function () {
					window.location.reload();
				}, 550);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	});

	document.querySelectorAll('.eosite-sgrd-copy-sc').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (navigator.clipboard) {
				navigator.clipboard.writeText(btn.getAttribute('data-sc') || '').then(function () {
					showToast(cfg.i18n.copied);
				});
			}
		});
	});

	var saveCfgBtn = document.getElementById('eosite-sgrd-save-cfg-btn');
	if (saveCfgBtn) {
		saveCfgBtn.addEventListener('click', function () {
			var g = function (id) { return document.getElementById(id); };
			api('settings', {
				cloak_enabled: g('eosite-sgrd-cloak-en') ? !!g('eosite-sgrd-cloak-en').checked : true,
				cloak_prefix: g('eosite-sgrd-cloak-pfx') ? g('eosite-sgrd-cloak-pfx').value.trim() : 'go',
				redirect_code: g('eosite-sgrd-redir-code') ? parseInt(g('eosite-sgrd-redir-code').value, 10) : 307,
				default_tag: g('eosite-sgrd-def-tag') ? g('eosite-sgrd-def-tag').value.trim() : '',
				default_store: g('eosite-sgrd-def-store') ? g('eosite-sgrd-def-store').value : 'us',
				default_cta: g('eosite-sgrd-def-cta') ? g('eosite-sgrd-def-cta').value.trim() : '',
				show_disclosure: g('eosite-sgrd-show-disc') ? !!g('eosite-sgrd-show-disc').checked : true,
				disclosure_text: g('eosite-sgrd-disc-text') ? g('eosite-sgrd-disc-text').value.trim() : '',
				weekly_audit_enabled: g('eosite-sgrd-weekly-audit') ? !!g('eosite-sgrd-weekly-audit').checked : false,
				audit_digest_email: g('eosite-sgrd-digest-email') ? g('eosite-sgrd-digest-email').value.trim() : ''
			}).then(function () {
				showToast(cfg.i18n.saved);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}

	var exportJsonBtn = document.getElementById('eosite-sgrd-export-json-btn');
	if (exportJsonBtn) {
		exportJsonBtn.addEventListener('click', function () {
			api('export-catalog', null, 'GET').then(function (data) {
				var blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
				var url = window.URL.createObjectURL(blob);
				var a = document.createElement('a');
				a.href = url;
				a.download = 'shelfdeck-catalog-' + new Date().toISOString().slice(0, 10) + '.json';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				window.URL.revokeObjectURL(url);
				showToast(cfg.i18n.exported);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}

	var csvFile = document.getElementById('eosite-sgrd-import-csv-file');
	var csvText = document.getElementById('eosite-sgrd-import-csv-text');
	if (csvFile && csvText) {
		csvFile.addEventListener('change', function () {
			var f = csvFile.files && csvFile.files[0];
			if (!f) {
				return;
			}
			var reader = new FileReader();
			reader.onload = function (ev) {
				csvText.value = String((ev && ev.target && ev.target.result) || '');
			};
			reader.readAsText(f);
		});
	}

	var importCsvBtn = document.getElementById('eosite-sgrd-import-csv-btn');
	if (importCsvBtn) {
		importCsvBtn.addEventListener('click', function () {
			var raw = csvText ? csvText.value.trim() : '';
			if (!raw) {
				showToast(cfg.i18n.emptyCsv);
				return;
			}
			var replaceEl = document.getElementById('eosite-sgrd-import-replace');
			api('import-csv', {
				csv: raw,
				replace: replaceEl ? !!replaceEl.checked : false
			}, 'POST').then(function (res) {
				showToast(String((res && res.message) || cfg.i18n.imported));
				window.setTimeout(function () {
					window.location.reload();
				}, 650);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}

	var auditBtn = document.getElementById('eosite-sgrd-audit-btn');
	if (auditBtn) {
		auditBtn.addEventListener('click', function () {
			var probe = document.getElementById('eosite-sgrd-probe-imgs');
			showToast(cfg.i18n.auditing);
			api('audit', { probe_images: probe ? !!probe.checked : false }).then(function () {
				showToast(cfg.i18n.auditDone);
				window.setTimeout(function () {
					window.location.reload();
				}, 550);
			}).catch(function () {
				showToast(cfg.i18n.error);
			});
		});
	}
})();
