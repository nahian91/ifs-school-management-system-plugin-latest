/* ==========================================================================
   1. Staff Auto-Fill, Password Toggle & Strength Engine (inc/users/add-user.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const formRoot = document.querySelector('.ifs-educore-user-form-root');
	if (!formRoot) {
		return;
	}

	let staffMap = {};
	try {
		staffMap = JSON.parse(formRoot.getAttribute('data-staff-map') || '{}') || {};
	} catch (e) {
		staffMap = {};
	}

	const linkerSelect = document.getElementById('educore_staff_linker');
	if (linkerSelect) {
		linkerSelect.addEventListener('change', function () {
			const staffId = this.value;
			if (staffId && Object.prototype.hasOwnProperty.call(staffMap, staffId)) {
				const data = staffMap[staffId];

				const firstNameInput = document.getElementById('educore_first_name');
				const lastNameInput  = document.getElementById('educore_last_name');
				const emailInput     = document.getElementById('educore_user_email');
				const loginInput     = document.getElementById('educore_user_login');

				if (firstNameInput) firstNameInput.value = data.first_name || '';
				if (lastNameInput) lastNameInput.value = data.last_name || '';
				if (emailInput) emailInput.value = data.email || '';
				if (loginInput && !loginInput.hasAttribute('readonly')) {
					loginInput.value = data.username || '';
				}
			}
		});
	}

	formRoot.querySelectorAll('.ifs-educore-toggle-password').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const targetId   = this.getAttribute('data-target');
			const inputField = document.getElementById(targetId);
			const icon       = this.querySelector('.dashicons');

			if (inputField) {
				if (inputField.type === 'password') {
					inputField.type = 'text';
					if (icon) {
						icon.classList.remove('dashicons-visibility');
						icon.classList.add('dashicons-hidden');
					}
				} else {
					inputField.type = 'password';
					if (icon) {
						icon.classList.remove('dashicons-hidden');
						icon.classList.add('dashicons-visibility');
					}
				}
			}
		});
	});

	const pass1        = document.getElementById('educore_pass1');
	const pass2        = document.getElementById('educore_pass2');
	const strengthBar  = document.getElementById('educorePasswordStrengthBar');
	const strengthText = document.getElementById('educorePasswordStrengthText');
	const matchText    = document.getElementById('educorePasswordMatchText');
	const form         = document.getElementById('educoreUserForm');

	function validatePassword() {
		if (!pass1 || !pass2) return true;
		const p1 = pass1.value;
		const p2 = pass2.value;

		if (!p1 && pass1.hasAttribute('required') === false) {
			if (strengthBar) strengthBar.style.width = '0%';
			if (strengthText) strengthText.textContent = '';
			if (matchText) matchText.textContent = '';
			return true;
		}

		let score = 0;
		if (p1.length >= 6) score++;
		if (p1.length >= 10) score++;
		if (/[A-Z]/.test(p1)) score++;
		if (/[0-9]/.test(p1)) score++;
		if (/[^A-Za-z0-9]/.test(p1)) score++;

		let width = '0%';
		let color = '#cbd5e1';
		let msg   = '';

		if (p1.length > 0) {
			if (score <= 2) {
				width = '33%';
				color = '#ef4444';
				msg   = 'Weak Password';
			} else if (score <= 4) {
				width = '66%';
				color = '#f59e0b';
				msg   = 'Medium Strength Password';
			} else {
				width = '100%';
				color = '#10b981';
				msg   = 'Strong Password';
			}
		}

		if (strengthBar) {
			strengthBar.style.width = width;
			strengthBar.style.backgroundColor = color;
		}
		if (strengthText) {
			strengthText.textContent = msg;
			strengthText.style.color = color;
		}

		if (p2.length > 0) {
			if (p1 === p2) {
				if (matchText) {
					matchText.textContent = '✓ Passwords Match';
					matchText.style.color = '#10b981';
				}
				return true;
			} else {
				if (matchText) {
					matchText.textContent = '✕ Passwords Do Not Match';
					matchText.style.color = '#ef4444';
				}
				return false;
			}
		} else {
			if (matchText) matchText.textContent = '';
			return p1 === '';
		}
	}

	if (pass1 && pass2) {
		pass1.addEventListener('input', validatePassword);
		pass2.addEventListener('input', validatePassword);
	}

	if (form && pass1 && pass2) {
		form.addEventListener('submit', function (e) {
			const p1 = pass1.value;
			const p2 = pass2.value;
			if (p1 || p2) {
				if (p1 !== p2) {
					alert('Error: Passwords do not match.');
					e.preventDefault();
				}
			}
		});
	}
});