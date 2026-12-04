(function () {
	'use strict';

	var copyBox = document.getElementById('depakar_afc_copy');
	if (copyBox) {
		copyBox.addEventListener('click', function () {
			this.focus();
			this.select();
		});
	}

	var clearForm = document.getElementById('depakar_afc_clear_form');
	if (clearForm) {
		clearForm.addEventListener('submit', function (event) {
			var message =
				window.depakarAfcAdmin && depakarAfcAdmin.confirmClear
					? depakarAfcAdmin.confirmClear
					: 'Clear all captured fatals?';
			if (!window.confirm(message)) {
				event.preventDefault();
			}
		});
	}
})();
