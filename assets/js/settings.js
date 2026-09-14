/* Live template examples use the same PHP renderer as the public website. */
(function () {
	'use strict';
	document.addEventListener('DOMContentLoaded', function () {
		function focusSection(hash) {
			var target = hash && document.getElementById(hash.slice(1));
			if (target) {
				target.setAttribute('tabindex','-1');
				target.focus({preventScroll:true});
			}
		}
		document.querySelectorAll('.native-seo-nav a[href^="#"]').forEach(function (link) {
			link.addEventListener('click', function () {
				window.setTimeout(function () {focusSection(link.hash);}, 0);
			});
		});
		if (window.location.hash) window.setTimeout(function () {focusSection(window.location.hash);}, 0);
		var separator = document.getElementById('native_seo_separator');
		document.querySelectorAll('[data-native-context]').forEach(function (input) {
			var cell = input.closest('td'), output = cell.querySelector('.native-seo-preview-value');
			var status = cell.querySelector('.native-seo-preview-status'), revision = 0, timer;
			function refresh() {
				var current = ++revision;
				clearTimeout(timer);
				timer = setTimeout(function () {
					output.style.opacity = '.5';
					wp.apiFetch({path:'/native-seo/v1/template-preview', method:'POST', data:{context:input.dataset.nativeContext,template:input.value,separator:separator.value}}).then(function (value) {
						if(current !== revision) return;
						output.textContent = value.text; status.textContent = ''; output.style.opacity = '1';
					}).catch(function (error) {if(current === revision) {status.textContent = error.message; output.style.opacity = '.5';}});
				}, 250);
			}
			input.addEventListener('input', refresh);
			separator.addEventListener('change', refresh);
			cell.querySelectorAll('[data-native-token]').forEach(function (button) {
				button.addEventListener('click', function () {input.setRangeText(button.dataset.nativeToken,input.selectionStart,input.selectionEnd,'end'); input.focus(); refresh();});
			});
		});
	});
})();
