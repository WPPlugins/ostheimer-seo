/* Explicit catalogue and key checks only. Saved credentials never enter this UI. */
(function () {
	'use strict';
	var __ = wp.i18n.__, _n = wp.i18n._n, sprintf = wp.i18n.sprintf;
	// Key, key test and model belong to OpenRouter only; the WordPress AI Client needs none of them.
	var openrouter = document.getElementById('native-seo-ai-openrouter');
	document.querySelectorAll('input[name="native_seo_ai_backend"][type="radio"]').forEach(function (radio) {
		radio.addEventListener('change', function () {if (radio.checked && openrouter) openrouter.hidden = radio.value !== 'openrouter';});
	});
	var load = document.getElementById('native-seo-ai-load-models');
	if (!load) return;
	var search = document.getElementById('native-seo-ai-search');
	var list = document.getElementById('native-seo-ai-model-list');
	var selected = document.getElementById('native-seo-ai-model');
	var status = document.getElementById('native-seo-ai-model-status');
	var price = document.getElementById('native-seo-ai-model-price');
	var models = [], loaded = false;
	var key = document.getElementById('native-seo-ai-key');
	var testKey = document.getElementById('native-seo-ai-test-key');
	var keyStatus = document.getElementById('native-seo-ai-key-test-status');
	var keyRevision = 0;
	key.addEventListener('input', function () {
		keyRevision++;
		keyStatus.textContent = key.value.trim() ? __('New key entered. Test it, then save the AI settings to keep it.', 'ostheimer-seo') : '';
	});
	testKey.addEventListener('click', function () {
		var revision = keyRevision, entered = !!key.value.trim();
		testKey.disabled = true;
		keyStatus.textContent = __('Checking the API key with OpenRouter…', 'ostheimer-seo');
		wp.apiFetch({path:'/native-seo/v1/ai-key-test', method:'POST', data:{consent:true, key:key.value.trim()}}).then(function () {
			if (revision !== keyRevision) return;
			keyStatus.textContent = entered ? __('Key test successful. Save the AI settings to keep this new key. Model availability and generation credit have not been tested.', 'ostheimer-seo') : __('Key test successful. OpenRouter accepted the configured key. Model availability and generation credit have not been tested.', 'ostheimer-seo');
		}).catch(function (error) {
			if (revision === keyRevision) keyStatus.textContent = error.message || __('The key could not be checked. Try again.', 'ostheimer-seo');
		}).finally(function () {testKey.disabled = false;});
	});
	function money(value) {
		return value === null ? __('not provided', 'ostheimer-seo') : new Intl.NumberFormat(document.documentElement.lang || 'en', {style:'currency', currency:'USD', maximumFractionDigits:4}).format(value * 1000000);
	}
	function showPrice() {
		var model = models.find(function (item) {return item.id === selected.value.trim();});
		if (model) {
			/* translators: 1: input price, 2: output price, both USD per million tokens. */
			price.textContent = sprintf(__('Per million tokens: input %1$s · output %2$s. Catalogue prices may change.', 'ostheimer-seo'), money(model.prompt), money(model.completion));
		} else {
			price.textContent = loaded && selected.value.trim() ? __('This model is not in the loaded list. Your selection is kept; check availability and JSON output support on OpenRouter before generating.', 'ostheimer-seo') : '';
		}
	}
	function filter() {
		var query = search.value.trim().toLowerCase();
		var matches = models.filter(function (item) {return (item.name + ' ' + item.id).toLowerCase().includes(query);});
		list.replaceChildren();
		matches.forEach(function (item) {
			var option = document.createElement('option');
			option.value = item.id;
			option.textContent = item.name;
			list.appendChild(option);
		});
		// Browsing or filtering must never silently switch the saved model.
		list.value = selected.value.trim();
		/* translators: %d: number of models matching the search. */
		status.textContent = matches.length ? sprintf(_n('%d model found. Select it to use it.', '%d models found. Select one to use it.', matches.length, 'ostheimer-seo'), matches.length) : __('No models match your search.', 'ostheimer-seo');
	}
	load.addEventListener('click', function () {
		load.disabled = true;
		status.textContent = __('Loading models from OpenRouter…', 'ostheimer-seo');
		wp.apiFetch({path:'/native-seo/v1/ai-models', method:'POST', data:{consent:true}}).then(function (result) {
			models = result.models; loaded = true;
			document.getElementById('native-seo-ai-catalogue').hidden = false;
			filter(); showPrice(); search.focus();
		}).catch(function (error) {
			status.textContent = error.message || __('The model list could not be loaded. Try again.', 'ostheimer-seo');
		}).finally(function () {load.disabled = false;});
	});
	search.addEventListener('input', filter);
	list.addEventListener('change', function () {if (list.value) {selected.value = list.value; showPrice();}});
	selected.addEventListener('input', function () {list.value = selected.value.trim(); showPrice();});
})();
