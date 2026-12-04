/* ==========================================================================
   1. Daily Student Attendance Filter Chaining & Live Counters (attendance-daily.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const dailyRoot = document.querySelector('.ifs-educore-attendance-daily-root');
	if (!dailyRoot) {
		return;
	}

	let unitsMap = [];
	try {
		unitsMap = JSON.parse(dailyRoot.getAttribute('data-units-map') || '[]');
	} catch (e) {
		unitsMap = [];
	}

	const currentFilterSection = dailyRoot.getAttribute('data-filter-section') || '';
	const currentFilterStudent = dailyRoot.getAttribute('data-filter-student') || '';

	const classSelect   = document.getElementById('educore_attendance_class_select');
	const sectionSelect = document.getElementById('educore_attendance_section_select');
	const studentSelect = document.getElementById('educore_attendance_student_select');

	function populateSections(selectedClass, selectedSecName) {
		selectedSecName = selectedSecName || '';
		if (!sectionSelect) return;
		sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
		if (!selectedClass) return;

		const filtered = unitsMap.filter(function (item) {
			return item.class_name == selectedClass;
		});
		const uniqueSections = [];
		filtered.forEach(function (item) {
			if (item.section_name && uniqueSections.indexOf(item.section_name) === -1) {
				uniqueSections.push(item.section_name);
			}
		});

		uniqueSections.sort(function (a, b) {
			return a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' });
		});

		uniqueSections.forEach(function (secName) {
			const opt = document.createElement('option');
			opt.value = secName;
			opt.textContent = secName;
			if (secName == selectedSecName) {
				opt.selected = true;
			}
			sectionSelect.appendChild(opt);
		});
	}

	function fetchStudentsDropdown(selectedClass, selectedSecName, selectedStudentId) {
		selectedStudentId = selectedStudentId || '';
		if (!studentSelect) return;
		studentSelect.innerHTML = '<option value="">-- All Students --</option>';

		if (!selectedClass || typeof educoreAttendanceVars === 'undefined') {
			return;
		}

		const formData = new FormData();
		formData.append('action', 'educore_get_students_for_attendance');
		formData.append('nonce', educoreAttendanceVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSecName || '');

		fetch(educoreAttendanceVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (response) {
				if (response.success && Array.isArray(response.data)) {
					response.data.forEach(function (stu) {
						const opt = document.createElement('option');
						opt.value = stu.id;
						opt.textContent = stu.roll_no ? '[Roll: ' + stu.roll_no + '] ' + stu.full_name : stu.full_name;
						if (String(stu.id) === String(selectedStudentId)) {
							opt.selected = true;
						}
						studentSelect.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error loading attendance students:', err);
			});
	}

	if (classSelect && sectionSelect && studentSelect) {
		populateSections(classSelect.value, currentFilterSection);
		if (classSelect.value) {
			fetchStudentsDropdown(classSelect.value, currentFilterSection, currentFilterStudent);
		}

		classSelect.addEventListener('change', function () {
			populateSections(classSelect.value, '');
			fetchStudentsDropdown(classSelect.value, '', '');
		});

		sectionSelect.addEventListener('change', function () {
			fetchStudentsDropdown(classSelect.value, sectionSelect.value, '');
		});
	}

	function updateLiveCounters() {
		const total   = document.querySelectorAll('.student-attendance-row').length;
		const present = document.querySelectorAll('.status-radio-node[value="Present"]:checked').length;
		const absent  = document.querySelectorAll('.status-radio-node[value="Absent"]:checked').length;
		const late    = document.querySelectorAll('.status-radio-node[value="Late"]:checked').length;

		const elTotal   = document.getElementById('cnt-total');
		const elPresent = document.getElementById('cnt-present');
		const elAbsent  = document.getElementById('cnt-absent');
		const elLate    = document.getElementById('cnt-late');

		if (elTotal) elTotal.textContent = total;
		if (elPresent) elPresent.textContent = present;
		if (elAbsent) elAbsent.textContent = absent;
		if (elLate) elLate.textContent = late;
	}

	document.querySelectorAll('.status-radio-node').forEach(function (radio) {
		radio.addEventListener('change', updateLiveCounters);
	});

	document.querySelectorAll('.ifs-educore-bulk-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const targetStatus   = this.getAttribute('data-target-status');
			const matchingRadios = document.querySelectorAll('.status-radio-node[value="' + targetStatus + '"]');

			matchingRadios.forEach(function (radio) {
				radio.checked = true;
			});

			updateLiveCounters();
		});
	});

	updateLiveCounters();
});

/* ==========================================================================
   2. Examination Hall Attendance Filter Cascade & Counters (attendance-exam.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const examAttRoot = document.querySelector('.ifs-educore-exam-att-root');
	if (!examAttRoot) {
		return;
	}

	let classSectionMap = {};
	let classSubjectMap = {};
	try {
		classSectionMap = JSON.parse(examAttRoot.getAttribute('data-section-map') || '{}');
		classSubjectMap = JSON.parse(examAttRoot.getAttribute('data-subject-map') || '{}');
	} catch (e) {
		classSectionMap = {};
		classSubjectMap = {};
	}

	let currentSelectedSection = examAttRoot.getAttribute('data-selected-section') || '';
	let currentSelectedSubject = examAttRoot.getAttribute('data-selected-subject') || '';

	const classSelect   = document.getElementById('ifs_educore_exam_att_class_select');
	const sectionSelect = document.getElementById('ifs_educore_exam_att_section_select');
	const subjectSelect = document.getElementById('ifs_educore_exam_att_subject_select');

	function updateExamAttDropdowns(className) {
		if (!sectionSelect || !subjectSelect) return;

		sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
		subjectSelect.innerHTML = '<option value="">-- Choose Subject --</option>';

		if (!className) return;

		if (classSectionMap[className] && classSectionMap[className].length > 0) {
			classSectionMap[className].forEach(function (sec) {
				const opt = document.createElement('option');
				opt.value = sec;
				opt.textContent = sec;
				if (sec === currentSelectedSection) {
					opt.selected = true;
				}
				sectionSelect.appendChild(opt);
			});
		}

		if (classSubjectMap[className] && classSubjectMap[className].length > 0) {
			classSubjectMap[className].forEach(function (sub) {
				const opt = document.createElement('option');
				opt.value = sub.name;
				opt.textContent = sub.name + sub.code;
				if (sub.name === currentSelectedSubject) {
					opt.selected = true;
				}
				subjectSelect.appendChild(opt);
			});
		} else {
			subjectSelect.innerHTML = '<option value="">No Subjects Configured for this Class</option>';
		}
	}

	if (classSelect) {
		classSelect.addEventListener('change', function () {
			currentSelectedSection = '';
			currentSelectedSubject = '';
			updateExamAttDropdowns(this.value);
		});
	}

	// Live Summary Counters & Bulk Buttons
	function updateExamCounters() {
		const present = document.querySelectorAll('.exam-att-radio[value="Present"]:checked').length;
		const absent  = document.querySelectorAll('.exam-att-radio[value="Absent"]:checked').length;
		const late    = document.querySelectorAll('.exam-att-radio[value="Late"]:checked').length;

		const elPres = document.getElementById('examAttPresentCount');
		const elAbs  = document.getElementById('examAttAbsentCount');
		const elLate = document.getElementById('examAttLateCount');

		if (elPres) elPres.textContent = 'Present: ' + present;
		if (elAbs)  elAbs.textContent  = 'Absent: ' + absent;
		if (elLate) elLate.textContent = 'Late/Expelled: ' + late;
	}

	document.querySelectorAll('.exam-att-radio').forEach(function (radio) {
		radio.addEventListener('change', updateExamCounters);
	});

	document.querySelectorAll('.exam-bulk-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const targetStatus = this.getAttribute('data-target-status');
			document.querySelectorAll('.exam-att-radio[value="' + targetStatus + '"]').forEach(function (radio) {
				radio.checked = true;
			});
			updateExamCounters();
		});
	});

	updateExamCounters();
});

/* ==========================================================================
   3. Monthly Attendance Filter Chaining & AJAX Student Loader (attendance-monthly.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const monthlyRoot = document.querySelector('.ifs-educore-attendance-monthly-root');
	if (!monthlyRoot) {
		return;
	}

	let unitsMap = [];
	try {
		unitsMap = JSON.parse(monthlyRoot.getAttribute('data-units-map') || '[]');
	} catch (e) {
		unitsMap = [];
	}

	const currentFilterSection = monthlyRoot.getAttribute('data-filter-section') || '';
	const currentFilterStudent = monthlyRoot.getAttribute('data-filter-student') || '';

	const classSelect   = document.getElementById('ifs_educore_attendance_class_select');
	const sectionSelect = document.getElementById('ifs_educore_attendance_section_select');
	const studentSelect = document.getElementById('ifs_educore_attendance_student_select');

	function populateMonthlySections(selectedClass, selectedSecName) {
		selectedSecName = selectedSecName || '';
		if (!sectionSelect) return;
		sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
		if (!selectedClass) return;

		const filtered = unitsMap.filter(function (item) {
			return item.class_name == selectedClass;
		});
		const uniqueSections = [];
		filtered.forEach(function (item) {
			if (item.section_name && uniqueSections.indexOf(item.section_name) === -1) {
				uniqueSections.push(item.section_name);
			}
		});

		uniqueSections.sort(function (a, b) {
			return a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' });
		});

		uniqueSections.forEach(function (secName) {
			const opt = document.createElement('option');
			opt.value = secName;
			opt.textContent = secName;
			if (secName == selectedSecName) {
				opt.selected = true;
			}
			sectionSelect.appendChild(opt);
		});
	}

	function fetchMonthlyStudentsDropdown(selectedClass, selectedSecName, selectedStudentId) {
		selectedStudentId = selectedStudentId || '';
		if (!studentSelect) return;
		studentSelect.innerHTML = '<option value="">-- All Students --</option>';

		if (!selectedClass || typeof educoreAttendanceVars === 'undefined') {
			return;
		}

		const formData = new FormData();
		formData.append('action', 'educore_get_students_for_attendance');
		formData.append('nonce', educoreAttendanceVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSecName || '');

		fetch(educoreAttendanceVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (response) {
				if (response.success && Array.isArray(response.data)) {
					response.data.forEach(function (stu) {
						const opt = document.createElement('option');
						opt.value = stu.id;
						opt.textContent = stu.roll_no ? '[Roll: ' + stu.roll_no + '] ' + stu.full_name : stu.full_name;
						if (String(stu.id) === String(selectedStudentId)) {
							opt.selected = true;
						}
						studentSelect.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error loading monthly attendance students:', err);
			});
	}

	if (classSelect && sectionSelect && studentSelect) {
		populateMonthlySections(classSelect.value, currentFilterSection);
		if (classSelect.value) {
			fetchMonthlyStudentsDropdown(classSelect.value, currentFilterSection, currentFilterStudent);
		}

		classSelect.addEventListener('change', function () {
			populateMonthlySections(classSelect.value, '');
			fetchMonthlyStudentsDropdown(classSelect.value, '', '');
		});

		sectionSelect.addEventListener('change', function () {
			fetchMonthlyStudentsDropdown(classSelect.value, sectionSelect.value, '');
		});
	}
});

/* ==========================================================================
   4. Staff Attendance Counters, Late Minutes Toggle & Bulk Tools (attendance-staff.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const staffRoot = document.querySelector('.ifs-educore-attendance-staff-root');
	if (!staffRoot) {
		return;
	}

	function updateStaffLiveCounters() {
		const total   = staffRoot.querySelectorAll('.staff-attendance-row').length;
		const present = staffRoot.querySelectorAll('.status-radio-node[value="Present"]:checked').length;
		const absent  = staffRoot.querySelectorAll('.status-radio-node[value="Absent"]:checked').length;
		const late    = staffRoot.querySelectorAll('.status-radio-node[value="Late"]:checked').length;
		const leave   = staffRoot.querySelectorAll('.status-radio-node[value="Leave"]:checked').length;

		const elTotal   = document.getElementById('cnt-total');
		const elPresent = document.getElementById('cnt-present');
		const elAbsent  = document.getElementById('cnt-absent');
		const elLate    = document.getElementById('cnt-late');
		const elLeave   = document.getElementById('cnt-leave');

		if (elTotal)   elTotal.textContent   = total;
		if (elPresent) elPresent.textContent = present;
		if (elAbsent)  elAbsent.textContent  = absent;
		if (elLate)    elLate.textContent    = late;
		if (elLeave)   elLeave.textContent   = leave;

		staffRoot.querySelectorAll('.staff-attendance-row').forEach(function (row) {
			const lateRadio = row.querySelector('.status-radio-node[value="Late"]');
			if (!lateRadio) return;
			const staffIdMatch = lateRadio.id.replace('st_late_', '');
			const lateBox      = document.getElementById('late_box_' + staffIdMatch);
			if (lateBox) {
				lateBox.style.display = lateRadio.checked ? 'inline-block' : 'none';
			}
		});
	}

	staffRoot.querySelectorAll('.status-radio-node').forEach(function (radio) {
		radio.addEventListener('change', updateStaffLiveCounters);
	});

	staffRoot.querySelectorAll('.ifs-educore-bulk-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const targetStatus   = this.getAttribute('data-target-status');
			const matchingRadios = staffRoot.querySelectorAll('.status-radio-node[value="' + targetStatus + '"]');

			matchingRadios.forEach(function (radio) {
				radio.checked = true;
			});

			updateStaffLiveCounters();
		});
	});

	updateStaffLiveCounters();
});

/* ==========================================================================
   5. Attendance Sheet Filters & Historical Audit Controls (attendance-reports.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const reportsRoot = document.querySelector('.ifs-educore-attendance-reports-root');
	if (!reportsRoot) {
		return;
	}

	// Tab 1: Official Sheet Filter
	const sheetClassFilter  = document.getElementById('ifs_sheet_class_filter');
	const sheetSectionSearch = document.getElementById('ifs_sheet_section_search');

	function applySheetFilters() {
		const selectedClass = sheetClassFilter ? sheetClassFilter.value.toLowerCase().trim() : 'all';
		const sectionQuery  = sheetSectionSearch ? sheetSectionSearch.value.toLowerCase().trim() : '';

		document.querySelectorAll('.sheet-unit-row').forEach(function (row) {
			const rClass = (row.getAttribute('data-class') || '').toLowerCase().trim();
			const rSec   = (row.getAttribute('data-section') || '').toLowerCase().trim();
			const rLabel = (row.getAttribute('data-label') || '').toLowerCase().trim();

			const classMatches   = (selectedClass === 'all' || rClass === selectedClass || rLabel.indexOf(selectedClass) !== -1);
			const sectionMatches = (!sectionQuery || rSec.indexOf(sectionQuery) !== -1 || rLabel.indexOf(sectionQuery) !== -1);

			row.style.display = (classMatches && sectionMatches) ? '' : 'none';
		});
	}

	if (sheetClassFilter) sheetClassFilter.addEventListener('change', applySheetFilters);
	if (sheetSectionSearch) sheetSectionSearch.addEventListener('input', applySheetFilters);

	// Tab 2: Historical Audit Controls
	const reportsForm = document.getElementById('ifs_educore_reports_form');
	if (!reportsForm || typeof educoreAttendanceVars === 'undefined') {
		return;
	}

	let unitsMap = [];
	let staffMap = [];
	try {
		unitsMap = JSON.parse(reportsForm.getAttribute('data-units-map') || '[]');
		staffMap = JSON.parse(reportsForm.getAttribute('data-staff-map') || '[]');
	} catch (e) {
		unitsMap = [];
		staffMap = [];
	}

	const currentSection   = reportsForm.getAttribute('data-current-section') || '';
	const currentSubject   = reportsForm.getAttribute('data-current-subject') || '';
	const currentStudentId = reportsForm.getAttribute('data-current-student') || '';
	const currentExamSub   = reportsForm.getAttribute('data-current-exam-sub') || '';
	const currentStaffId   = reportsForm.getAttribute('data-current-staff') || '';

	const modeRadios     = document.querySelectorAll('input[name="report_mode"]');
	const wrapperStudent = document.getElementById('ifs_educore_wrapper_student_controls');
	const wrapperExam    = document.getElementById('ifs_educore_wrapper_exam_controls');
	const wrapperStaff   = document.getElementById('ifs_educore_wrapper_staff_controls');
	const wrapperDate    = document.getElementById('ifs_educore_wrapper_date_range');
	const wrapperExSub   = document.getElementById('ifs_educore_wrapper_exam_submit');

	const classSelect   = document.getElementById('ifs_educore_rpt_class_select');
	const sectionSelect = document.getElementById('ifs_educore_rpt_section_select');
	const subjectSelect = document.getElementById('ifs_educore_rpt_subject_select');
	const studentSelect = document.getElementById('ifs_educore_report_student_id');

	const examClassSelect = document.getElementById('ifs_educore_rpt_exam_class');
	const examSubSelect   = document.getElementById('ifs_educore_rpt_exam_subject');

	const staffTypeSelect = document.getElementById('ifs_educore_report_staff_type');
	const staffSelect     = document.getElementById('ifs_educore_report_staff_id');

	modeRadios.forEach(function (radio) {
		radio.addEventListener('change', function () {
			if (this.value === 'student') {
				wrapperStudent.style.display = 'grid';
				wrapperExam.style.display    = 'none';
				wrapperStaff.style.display   = 'none';
				wrapperDate.style.display    = 'flex';
				wrapperExSub.style.display   = 'none';
			} else if (this.value === 'exam') {
				wrapperStudent.style.display = 'none';
				wrapperExam.style.display    = 'grid';
				wrapperStaff.style.display   = 'none';
				wrapperDate.style.display    = 'none';
				wrapperExSub.style.display   = 'block';
				if (examClassSelect && examClassSelect.value) {
					loadSubjectsForSelect(examClassSelect.value, '', examSubSelect, currentExamSub, '-- Choose Subject --');
				}
			} else {
				wrapperStudent.style.display = 'none';
				wrapperExam.style.display    = 'none';
				wrapperStaff.style.display   = 'flex';
				wrapperDate.style.display    = 'flex';
				wrapperExSub.style.display   = 'none';
				if (staffTypeSelect) {
					populateStaffByType(staffTypeSelect.value, currentStaffId);
				}
			}
		});
	});

	function populateSections(selectedClass, selectedSecName) {
		selectedSecName = selectedSecName || '';
		if (!sectionSelect) return;
		sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
		if (!selectedClass) return;

		const filtered = unitsMap.filter(function (item) {
			return item.class_name == selectedClass;
		});
		const uniqueSections = [];
		filtered.forEach(function (item) {
			if (item.section_name && uniqueSections.indexOf(item.section_name) === -1) {
				uniqueSections.push(item.section_name);
			}
		});

		uniqueSections.sort(function (a, b) {
			return a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' });
		});

		uniqueSections.forEach(function (secName) {
			const opt = document.createElement('option');
			opt.value = secName;
			opt.textContent = secName;
			if (secName == selectedSecName) {
				opt.selected = true;
			}
			sectionSelect.appendChild(opt);
		});
	}

	function loadSubjectsForSelect(selectedClass, selectedSection, targetSelect, preselectedValue, emptyLabel) {
		if (!targetSelect) return;
		targetSelect.innerHTML = '<option value="">-- Loading Subjects... --</option>';

		if (!selectedClass) {
			targetSelect.innerHTML = '<option value="">' + emptyLabel + '</option>';
			return;
		}

		const formData = new FormData();
		formData.append('action', 'ifs_educore_get_subjects_by_class_report');
		formData.append('security', educoreAttendanceVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSection);

		fetch(educoreAttendanceVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (response) {
				targetSelect.innerHTML = '';
				const defaultOpt = document.createElement('option');
				defaultOpt.value = '';
				defaultOpt.textContent = emptyLabel;
				targetSelect.appendChild(defaultOpt);

				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					response.data.forEach(function (sub) {
						const codeStr = sub.subject_code ? ' (' + sub.subject_code + ')' : '';
						const opt = document.createElement('option');
						opt.value = sub.subject_name;
						opt.textContent = sub.subject_name + codeStr;
						if (sub.subject_name === preselectedValue) {
							opt.selected = true;
						}
						targetSelect.appendChild(opt);
					});
				}
			})
			.catch(function () {
				targetSelect.innerHTML = '<option value="">' + emptyLabel + '</option>';
			});
	}

	function fetchReportStudents(selectedClass, selectedSecName, selectedStudentId) {
		selectedStudentId = selectedStudentId || '';
		if (!studentSelect) return;
		studentSelect.innerHTML = '<option value="">-- Choose Student --</option>';

		if (!selectedClass) return;

		const formData = new FormData();
		formData.append('action', 'educore_get_students_for_attendance');
		formData.append('nonce', educoreAttendanceVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSecName || '');

		fetch(educoreAttendanceVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (response) {
				if (response.success && Array.isArray(response.data)) {
					response.data.forEach(function (stu) {
						const opt = document.createElement('option');
						opt.value = stu.id;
						opt.textContent = stu.roll_no ? '[Roll: ' + stu.roll_no + '] ' + stu.full_name + ' (' + selectedClass + ')' : stu.full_name + ' (' + selectedClass + ')';
						if (String(stu.id) === String(selectedStudentId)) {
							opt.selected = true;
						}
						studentSelect.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error loading report students:', err);
			});
	}

	if (classSelect && sectionSelect && subjectSelect && studentSelect) {
		populateSections(classSelect.value, currentSection);
		if (classSelect.value) {
			fetchReportStudents(classSelect.value, currentSection, currentStudentId);
			loadSubjectsForSelect(classSelect.value, currentSection, subjectSelect, currentSubject, '-- All Subjects --');
		}

		classSelect.addEventListener('change', function () {
			populateSections(this.value, '');
			loadSubjectsForSelect(this.value, '', subjectSelect, '', '-- All Subjects --');
			fetchReportStudents(this.value, '', '');
		});

		sectionSelect.addEventListener('change', function () {
			loadSubjectsForSelect(classSelect.value, this.value, subjectSelect, '', '-- All Subjects --');
			fetchReportStudents(classSelect.value, this.value, '');
		});
	}

	if (examClassSelect) {
		if (examClassSelect.value) {
			loadSubjectsForSelect(examClassSelect.value, '', examSubSelect, currentExamSub, '-- Choose Subject --');
		}
		examClassSelect.addEventListener('change', function () {
			loadSubjectsForSelect(this.value, '', examSubSelect, '', '-- Choose Subject --');
		});
	}

	function populateStaffByType(selectedType, selectedStaffId) {
		selectedStaffId = selectedStaffId || '';
		if (!staffSelect) return;
		staffSelect.innerHTML = '<option value="">-- Choose Employee --</option>';

		let filteredStaff = staffMap;

		if (selectedType && selectedType.trim() !== '') {
			const targetLower = selectedType.trim().toLowerCase();
			filteredStaff = staffMap.filter(function (item) {
				const itemTypeLower = (item.staff_type || '').trim().toLowerCase();
				return itemTypeLower === targetLower || itemTypeLower.indexOf(targetLower) !== -1 || targetLower.indexOf(itemTypeLower) !== -1;
			});

			if (filteredStaff.length === 0) {
				filteredStaff = staffMap;
			}
		}

		filteredStaff.forEach(function (st) {
			const opt  = document.createElement('option');
			opt.value  = st.id;
			const name = st.name_bn ? st.name_bn : st.full_name;
			opt.textContent = st.designation ? name + ' (' + st.designation + ')' : name;
			if (String(st.id) === String(selectedStaffId)) {
				opt.selected = true;
			}
			staffSelect.appendChild(opt);
		});
	}

	if (staffTypeSelect && staffSelect) {
		populateStaffByType(staffTypeSelect.value, currentStaffId);
		staffTypeSelect.addEventListener('change', function () {
			populateStaffByType(this.value);
		});
	}
});