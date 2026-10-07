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
		/* Mark the pill of the section being read: the last card whose top has reached the spot a jump from the navigation lands on. */
		var pills = Array.prototype.slice.call(document.querySelectorAll('.native-seo-nav a[href^="#"]'));
		var cards = pills.map(function (link) {return document.getElementById(link.hash.slice(1));});
		var pending = false;
		function landing(card) {
			return (parseFloat(window.getComputedStyle(document.documentElement).scrollPaddingTop) || 0) + (parseFloat(window.getComputedStyle(card).scrollMarginTop) || 0);
		}
		function markCurrent() {
			pending = false;
			var line = cards[0] ? landing(cards[0]) + 16 : 0, current = -1;
			cards.forEach(function (card, index) {if (card && card.getBoundingClientRect().top <= line) current = index;});
			if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2 && window.scrollY > 0) current = cards.length - 1;
			pills.forEach(function (link, index) {
				if (index === current) link.setAttribute('aria-current', 'location'); else link.removeAttribute('aria-current');
			});
		}
		window.addEventListener('scroll', function () {if (!pending) {pending = true; window.requestAnimationFrame(markCurrent);}}, {passive:true});
		markCurrent();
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
