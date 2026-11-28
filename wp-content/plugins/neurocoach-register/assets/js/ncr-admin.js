/* Confirm destructive review decisions. */
document.addEventListener('click', function (e) {
	var btn = e.target.closest('[data-ncr-confirm]');
	if (btn && !window.confirm(btn.getAttribute('data-ncr-confirm'))) {
		e.preventDefault();
	}
});
