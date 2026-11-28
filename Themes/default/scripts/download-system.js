/**
 * Download System 1.0.0 - client-side helpers
 * Author: Rumpa - https://abruar.online/abruar
 *
 * Progressive enhancement only: every feature works without JavaScript.
 * Confirm dialogs are driven by a data-confirm attribute on forms and links.
 */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading')
			fn();
		else
			document.addEventListener('DOMContentLoaded', fn);
	}

	ready(function () {
		// Confirmation dialogs for destructive or deliberate actions.
		document.querySelectorAll('form[data-confirm]').forEach(function (form) {
			form.addEventListener('submit', function (event) {
				if (!window.confirm(form.getAttribute('data-confirm')))
					event.preventDefault();
			});
		});

		document.querySelectorAll('a[data-confirm]').forEach(function (link) {
			link.addEventListener('click', function (event) {
				if (!window.confirm(link.getAttribute('data-confirm')))
					event.preventDefault();
			});
		});

		// Live average preview for the star rating widget.
		var widget = document.querySelector('.ds_star_input');
		if (widget) {
			var labels = widget.querySelectorAll('label');
			var input = widget.querySelector('input[type="hidden"]');
			labels.forEach(function (label) {
				label.addEventListener('mouseenter', function () {
					var value = parseInt(label.getAttribute('data-star'), 10);
					labels.forEach(function (other) {
						other.style.color = parseInt(other.getAttribute('data-star'), 10) <= value ? '#d8a010' : '#bbb';
					});
				});
			});
			widget.addEventListener('mouseleave', function () {
				var selected = input ? parseInt(input.value, 10) : 0;
				labels.forEach(function (other) {
					other.style.color = parseInt(other.getAttribute('data-star'), 10) <= selected ? '#d8a010' : '#bbb';
				});
			});
		}
	});
})();
