/* ==========================================================================
   1. Attendance Target Scope Switcher & Section Chaining (inc/reports/reports-attendance-view.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const attendanceRoot = document.querySelector('.ifs-educore-attendance-root');
	if (!attendanceRoot) {
		return;
	}

	let rawUnits = [];
	try {
		rawUnits = JSON.parse(attendanceRoot.getAttribute('data-units') || '[]') || [];
	} catch (e) {
		rawUnits = [];
	}

	const currentSection = attendanceRoot.getAttribute('data-selected-section') || '';
	const classSelect    = document.getElementById('afdp_class_select');
	const sectionSelect  = document.getElementById('afdp_section_select');

	const targetRadios    = attendanceRoot.querySelectorAll('input[name="report_target"]');
	const wrapperStudents = document.getElementById('wrapper_student_filters');
	const wrapperStaff    = document.getElementById('wrapper_staff_filters');

	targetRadios.forEach(function (radio) {
		radio.addEventListener('change', function () {
			if (this.value === 'student') {
				if (wrapperStudents) wrapperStudents.style.display = 'flex';
				if (wrapperStaff) wrapperStaff.style.display = 'none';
			} else {
				if (wrapperStudents) wrapperStudents.style.display = 'none';
				if (wrapperStaff) wrapperStaff.style.display = 'flex';
			}
		});
	});

	function populateSections(selectedClass, selectedSecName) {
		selectedSecName = selectedSecName || '';
		if (!sectionSelect) return;
		sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
		if (!selectedClass) return;

		const filtered = rawUnits.filter(function (item) {
			return String(item.class_name) === String(selectedClass);
		});
		const uniqueSections = [];
		filtered.forEach(function (item) {
			if (item.section_name && uniqueSections.indexOf(item.section_name) === -1) {
				uniqueSections.push(item.section_name);
			}
		});

		uniqueSections.forEach(function (secName) {
			const opt = document.createElement('option');
			opt.value = secName;
			opt.textContent = secName;
			if (String(secName) === String(selectedSecName)) {
				opt.selected = true;
			}
			sectionSelect.appendChild(opt);
		});
	}

	if (classSelect && sectionSelect) {
		populateSections(classSelect.value, currentSection);

		classSelect.addEventListener('change', function () {
			populateSections(this.value, '');
		});
	}
});