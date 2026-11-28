(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	ready(function () {
		/* Area documenti: ricerca e cambio vista */
		document.querySelectorAll('.arp-area').forEach(function (root) {
			var input = root.querySelector('.arp-search input');
			var items = root.querySelectorAll('.arp-item');
			var nomatch = root.querySelector('.arp-nomatch');

			if (input) {
				input.addEventListener('input', function () {
					var q = input.value.trim().toLowerCase();
					var shown = 0;
					items.forEach(function (el) {
						var ok = !q || (el.getAttribute('data-name') || '').indexOf(q) !== -1;
						el.hidden = !ok;
						if (ok) {
							shown++;
						}
					});
					if (nomatch) {
						nomatch.hidden = shown !== 0 || !items.length;
					}
				});
			}

			var buttons = root.querySelectorAll('[data-arp-view]');

			function setView(v) {
				root.setAttribute('data-view', v);
				buttons.forEach(function (b) {
					b.classList.toggle('is-active', b.getAttribute('data-arp-view') === v);
				});
				try {
					localStorage.setItem('arp_view', v);
				} catch (e) {}
			}

			buttons.forEach(function (b) {
				b.addEventListener('click', function () {
					setView(b.getAttribute('data-arp-view'));
				});
			});

			var saved = null;
			try {
				saved = localStorage.getItem('arp_view');
			} catch (e) {}
			if (saved === 'list' || saved === 'grid') {
				setView(saved);
			}
		});

		/* Login: mostra/nascondi password */
		document.querySelectorAll('[data-arp-toggle]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var field = document.getElementById(btn.getAttribute('data-arp-toggle'));
				if (field) {
					field.type = field.type === 'password' ? 'text' : 'password';
				}
			});
		});
	});
})();
