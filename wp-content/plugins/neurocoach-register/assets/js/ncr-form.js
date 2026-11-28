/* Neurocoach Register: progressive enhancements for the application form. Works without JS too. */
(function () {
	'use strict';
	document.documentElement.classList.add('ncr-js');

	function each(sel, root, fn) {
		Array.prototype.forEach.call((root || document).querySelectorAll(sel), fn);
	}

	each('.ncr-form', null, function (form) {
		// Show the DBS section that matches the chosen route.
		var routeInputs = form.querySelectorAll('input[name="ncr_dbs_route"]');
		function syncRoute() {
			var chosen = form.querySelector('input[name="ncr_dbs_route"]:checked');
			var value = chosen ? chosen.value : '';
			each('[data-ncr-show]', form, function (el) {
				el.classList.toggle('is-shown', el.getAttribute('data-ncr-show') === value);
			});
		}
		if (routeInputs.length) {
			each('input[name="ncr_dbs_route"]', form, function (i) { i.addEventListener('change', syncRoute); });
			syncRoute();
		}

		// Date of birth and consent only when on the Update Service.
		function syncUpdate() {
			var chosen = form.querySelector('input[name="ncr_dbs_update_service"]:checked');
			each('[data-ncr-update]', form, function (el) {
				el.classList.toggle('is-shown', !!chosen && chosen.value === el.getAttribute('data-ncr-update'));
			});
		}
		each('input[name="ncr_dbs_update_service"]', form, function (i) { i.addEventListener('change', syncUpdate); });
		syncUpdate();

		// "Other" awarding body.
		each('select[data-ncr-other]', form, function (sel) {
			var target = document.getElementById(sel.getAttribute('data-ncr-other'));
			function sync() { if (target) { target.hidden = sel.value !== 'other'; } }
			sel.addEventListener('change', sync);
			sync();
		});

		// Bio word counter.
		var bio = form.querySelector('#ncr-bio');
		var count = form.querySelector('#ncr-bio-count');
		if (bio && count) {
			var min = parseInt(bio.getAttribute('data-min'), 10) || 0;
			var max = parseInt(bio.getAttribute('data-max'), 10) || 0;
			var timer;
			var update = function () {
				var words = bio.value.trim() ? bio.value.trim().split(/\s+/).length : 0;
				count.textContent = words + ' / ' + max + ' words' + (words < min ? ' (at least ' + min + ')' : '');
				count.classList.toggle('is-out', words > max);
			};
			bio.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(update, 150); });
			update();
		}

		// Prevent double submission.
		form.addEventListener('submit', function () {
			var btn = form.querySelector('button[type="submit"]');
			if (btn) {
				setTimeout(function () { btn.disabled = true; btn.textContent = 'Sending…'; }, 0);
			}
		});

		// Move focus to the error summary so screen reader users hear it.
		var errors = form.querySelector('#ncr-errors');
		if (errors) { errors.focus(); }
	});

	var thanks = document.getElementById('ncr-thanks');
	if (thanks) { thanks.focus(); }
})();

/* Directory: collapse the filter panel on small screens so results come first. */
(function () {
	'use strict';
	var box = document.querySelector('.ncr-filters__box');
	if (box && window.matchMedia && window.matchMedia('(max-width: 960px)').matches) {
		var hasFilters = /[?&]ncr_(region|remote|group|dbs|qual|avail)/.test(window.location.search);
		if (!hasFilters) { box.removeAttribute('open'); }
	}
})();
