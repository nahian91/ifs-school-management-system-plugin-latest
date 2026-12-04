/* ==========================================================================
   1. Academic Report Filters, Isolated Print & Excel Export (exams-report.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const reportRoot = document.querySelector('.ifs-educore-report-root');
	if (!reportRoot || typeof educoreResultsVars === 'undefined' || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	const nonce = reportRoot.getAttribute('data-report-nonce') || educoreResultsVars.nonce;

	let examClassMap = {};
	let allClasses   = [];
	try {
		examClassMap = JSON.parse(reportRoot.getAttribute('data-exam-class-map') || '{}');
		allClasses   = JSON.parse(reportRoot.getAttribute('data-all-classes') || '[]');
	} catch (e) {
		examClassMap = {};
		allClasses   = [];
	}

	const currentClass   = reportRoot.getAttribute('data-current-class') || '';
	const currentSection = reportRoot.getAttribute('data-current-section') || '';
	const currentStudent = reportRoot.getAttribute('data-current-student') || '';

	function toggleStudentBox() {
		if ($('#ifs_educore_report_type').val() === 'tabulation') {
			$('#student_select_box').hide();
		} else {
			$('#student_select_box').show();
		}
	}

	toggleStudentBox();

	$('#ifs_educore_report_type').on('change', function () {
		toggleStudentBox();
	});

	$(document).on('change', '#toggle_col_roll', function () {
		$('body').toggleClass('hide-roll', !$(this).is(':checked'));
	});
	$(document).on('change', '#toggle_col_id', function () {
		$('body').toggleClass('hide-id', !$(this).is(':checked'));
	});
	$(document).on('change', '#toggle_col_name', function () {
		$('body').toggleClass('hide-name', !$(this).is(':checked'));
	});

	function populateExamClasses(examId, selectedClass) {
		const $classSelect = $('#ifs_educore_class_filter');
		$classSelect.html('<option value="">-- Select Class --</option>');

		if (!examId) {
			$classSelect.html('<option value="">-- Select Exam First --</option>');
			$('#ifs_educore_section_filter').html('<option value="">-- All Sections --</option>');
			$('#ifs_educore_student_filter').html('<option value="">-- Choose Student --</option>');
			return;
		}

		const classesToLoad = examClassMap[examId] && examClassMap[examId].length > 0 ? examClassMap[examId] : allClasses;

		$.each(classesToLoad, function (i, cls) {
			const sel        = cls === selectedClass ? ' selected' : '';
			const displayCls = /^class\s+/i.test(cls) ? cls : 'Class ' + cls;
			$classSelect.append('<option value="' + cls + '"' + sel + '>' + displayCls + '</option>');
		});
	}

	function reloadReportStudents() {
		const selectedClass   = $('#ifs_educore_class_filter').val();
		const selectedSection = $('#ifs_educore_section_filter').val();
		const $studentSelect  = $('#ifs_educore_student_filter');

		$studentSelect.html('<option value="">-- Loading Students... --</option>');

		if (!selectedClass) {
			$studentSelect.html('<option value="">-- Choose Student --</option>');
			return;
		}

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_students_by_class',
				security: nonce,
				class_name: selectedClass,
				section_name: selectedSection
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let options = '<option value="">-- Choose Student --</option>';
					$.each(response.data, function (index, student) {
						const sel = String(student.id) === String(currentStudent) ? ' selected' : '';
						options += '<option value="' + student.id + '"' + sel + '>Roll ' + student.roll_no + ': ' + student.full_name + ' (' + student.student_id + ')</option>';
					});
					$studentSelect.html(options);
				} else {
					$studentSelect.html('<option value="">No Active Students Found</option>');
				}
			}
		});
	}

	$('#ifs_educore_report_exam_select').on('change', function () {
		populateExamClasses($(this).val(), '');
		$('#ifs_educore_class_filter').trigger('change');
	});

	$('#ifs_educore_class_filter').on('change', function () {
		const selectedClass  = $(this).val();
		const $sectionSelect = $('#ifs_educore_section_filter');

		$sectionSelect.html('<option value="">-- All Sections --</option>');

		if (!selectedClass) {
			reloadReportStudents();
			return;
		}

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_sections_by_class',
				security: nonce,
				class_name: selectedClass
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let secOptions = '<option value="">-- All Sections --</option>';
					$.each(response.data, function (i, sec) {
						const sel = sec === currentSection ? ' selected' : '';
						secOptions += '<option value="' + sec + '"' + sel + '>' + sec + '</option>';
					});
					$sectionSelect.html(secOptions);
				}
				reloadReportStudents();
			}
		});
	});

	$('#ifs_educore_section_filter').on('change', function () {
		reloadReportStudents();
	});

	if ($('#ifs_educore_report_exam_select').val()) {
		populateExamClasses($('#ifs_educore_report_exam_select').val(), currentClass);
		if (currentClass) {
			$.ajax({
				url: educoreResultsVars.ajax_url,
				type: 'POST',
				data: {
					action: 'ifs_educore_get_sections_by_class',
					security: nonce,
					class_name: currentClass
				},
				success: function (response) {
					if (response.success && Array.isArray(response.data) && response.data.length > 0) {
						let secOptions = '<option value="">-- All Sections --</option>';
						$.each(response.data, function (i, sec) {
							const sel = sec === currentSection ? ' selected' : '';
							secOptions += '<option value="' + sec + '"' + sel + '>' + sec + '</option>';
						});
						$('#ifs_educore_section_filter').html(secOptions);
					}
					reloadReportStudents();
				}
			});
		}
	}

	window.printIsolatedElement = function (elementId, orientation) {
		const printableEl = document.getElementById(elementId);
		if (!printableEl) return;

		const printFrame = document.createElement('iframe');
		printFrame.style.position = 'fixed';
		printFrame.style.right = '0';
		printFrame.style.bottom = '0';
		printFrame.style.width = '0';
		printFrame.style.height = '0';
		printFrame.style.border = '0';
		document.body.appendChild(printFrame);

		const frameDoc = printFrame.contentWindow.document;
		frameDoc.open();
		frameDoc.write('<!DOCTYPE html><html><head><title>' + document.title + '</title>');
		frameDoc.write('<style>');
		frameDoc.write('@page { size: ' + (orientation || 'portrait') + '; margin: 6mm; }');
		frameDoc.write('body { font-family: "Segoe UI", Arial, sans-serif; margin: 0; padding: 0; color: #000; background: #fff; }');
		frameDoc.write('table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10.5px; text-align: center; }');
		frameDoc.write('th, td { border: 1px solid #000; padding: 3px 4px; vertical-align: middle; }');
		frameDoc.write('thead th { background: #f1f5f9 !important; font-weight: bold; }');
		frameDoc.write('.ifs-transcript-header-grid { display: grid; grid-template-columns: 1fr 180px; align-items: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 6px; }');
		frameDoc.write('.ifs-meta-info-grid { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #000; padding: 6px 10px; margin-bottom: 8px; font-size: 11px; }');
		frameDoc.write('.ifs-attendance-strip { display: flex; justify-content: space-between; font-size: 10px; font-weight: bold; border: 1px solid #000; padding: 3px 8px; margin-bottom: 8px; background: #f8fafc; }');
		frameDoc.write('.ifs-eval-dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #000; margin-bottom: 8px; }');
		frameDoc.write('.ifs-eval-section { padding: 4px 8px; }');
		frameDoc.write('.ifs-eval-section:first-child { border-right: 1px solid #000; }');
		frameDoc.write('.ifs-eval-item { display: flex; justify-content: space-between; font-size: 10.5px; padding: 1px 0; }');
		frameDoc.write('.ifs-promotion-strip { border: 1px solid #000; padding: 6px 8px; font-size: 10.5px; margin-bottom: 25px; }');
		frameDoc.write('.ifs-sign-four-grid { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 25px; }');
		frameDoc.write('.ifs-sign-col { text-align: center; width: 130px; }');
		frameDoc.write('.ifs-sign-bar { border-top: 1.5px dashed #000; padding-top: 3px; font-size: 10px; font-weight: bold; }');
		if (document.body.classList.contains('hide-roll')) frameDoc.write('.col-roll-cell, .col-roll-hdr { display: none !important; }');
		if (document.body.classList.contains('hide-id')) frameDoc.write('.col-id-cell, .col-id-hdr { display: none !important; }');
		if (document.body.classList.contains('hide-name')) frameDoc.write('.col-name-cell, .col-name-hdr { display: none !important; }');
		frameDoc.write('</style></head><body>');
		frameDoc.write(printableEl.innerHTML);
		frameDoc.write('</body></html>');
		frameDoc.close();

		setTimeout(function () {
			printFrame.contentWindow.focus();
			printFrame.contentWindow.print();
			setTimeout(function () {
				document.body.removeChild(printFrame);
			}, 1000);
		}, 300);
	};

	const excelBtn = document.getElementById('btnExportMarksheetExcel') || document.getElementById('btnExportTabulationExcel');
	if (excelBtn) {
		excelBtn.addEventListener('click', function () {
			const targetId = document.getElementById('printableMarksheetCard') ? 'printableMarksheetCard' : 'printableTabulationSheet';
			const cardEl   = document.getElementById(targetId);
			if (!cardEl) return;

			const filename      = reportRoot.getAttribute('data-export-filename') || 'Academic_Report.xls';
			const excelTemplate = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' +
				'<head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>' +
				'<x:Name>Report</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->' +
				'<style>table{border-collapse:collapse;} th,td{border:1px solid #000; text-align:center; padding:5px; font-family:Arial;}</style></head>' +
				'<body>' + cardEl.innerHTML + '</body></html>';

			const blob = new Blob([excelTemplate], { type: 'application/vnd.ms-excel;charset=utf-8' });
			const url  = URL.createObjectURL(blob);
			const a    = document.createElement('a');
			a.href     = url;
			a.download = filename;
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
		});
	}
});

/* ==========================================================================
   2. Marks Entry Progress Cascading Filters (exams-mark-report.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const markReportRoot = document.querySelector('.ifs-educore-mark-report-root');
	if (!markReportRoot || typeof educoreResultsVars === 'undefined' || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	const nonce = markReportRoot.getAttribute('data-mrep-nonce') || educoreResultsVars.nonce;

	let examClassMap = {};
	let allClasses   = [];
	try {
		examClassMap = JSON.parse(markReportRoot.getAttribute('data-exam-class-map') || '{}');
		allClasses   = JSON.parse(markReportRoot.getAttribute('data-all-classes') || '[]');
	} catch (e) {
		examClassMap = {};
		allClasses   = [];
	}

	const currentClass = markReportRoot.getAttribute('data-current-class') || '';
	const currentSec   = markReportRoot.getAttribute('data-current-sec') || '';

	function populateMrepClasses(examId, selectedClass) {
		const $classSelect = $('#ifs_educore_mrep_class_select');
		$classSelect.html('<option value="">-- Choose Class --</option>');

		if (!examId) {
			$classSelect.prop('disabled', true);
			return;
		}

		const classesToLoad = examClassMap[examId] && examClassMap[examId].length > 0 ? examClassMap[examId] : allClasses;
		$.each(classesToLoad, function (i, cls) {
			const sel  = cls === selectedClass ? ' selected' : '';
			const disp = /^class\s+/i.test(cls) ? cls : 'Class ' + cls;
			$classSelect.append('<option value="' + cls + '"' + sel + '>' + disp + '</option>');
		});
		$classSelect.prop('disabled', false);
	}

	$('#ifs_educore_mrep_exam_select').on('change', function () {
		populateMrepClasses($(this).val(), '');
		$('#ifs_educore_mrep_class_select').trigger('change');
	});

	$('#ifs_educore_mrep_class_select').on('change', function () {
		const selectedClass = $(this).val();
		const $secSelect    = $('#ifs_educore_mrep_section_select');

		$secSelect.html('<option value="">-- All Sections --</option>');
		if (!selectedClass) return;

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_sections_by_class',
				security: nonce,
				class_name: selectedClass
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let secOpts = '<option value="">-- All Sections --</option>';
					$.each(response.data, function (i, sec) {
						const sel = sec === currentSec ? ' selected' : '';
						secOpts += '<option value="' + sec + '"' + sel + '>' + sec + '</option>';
					});
					$secSelect.html(secOpts);
				}
			}
		});
	});

	if ($('#ifs_educore_mrep_exam_select').val()) {
		populateMrepClasses($('#ifs_educore_mrep_exam_select').val(), currentClass);
	}
});

/* ==========================================================================
   3. Merit List Exam -> Class -> Section Cascading AJAX (exams-merit.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const meritRoot = document.querySelector('.ifs-educore-merit-root');
	if (!meritRoot || typeof educoreResultsVars === 'undefined' || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	const nonce = meritRoot.getAttribute('data-merit-nonce') || educoreResultsVars.nonce;

	$('#ifs_educore_merit_exam_select').on('change', function () {
		const selectedExamId = $(this).val();
		const $classSelect   = $('#ifs_educore_merit_class_select');
		const $secSelect     = $('#ifs_educore_merit_section_select');

		$classSelect.html('<option value="">-- Loading Classes... --</option>').prop('disabled', true);
		$secSelect.html('<option value="">-- All Sections (Entire Class) --</option>');

		if (!selectedExamId) {
			$classSelect.html('<option value="">-- Choose Class --</option>');
			return;
		}

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_classes_by_exam_merit',
				security: nonce,
				exam_id: selectedExamId
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let options = '<option value="">-- Choose Class --</option>';
					$.each(response.data, function (i, cls) {
						options += '<option value="' + cls + '">' + cls + '</option>';
					});
					$classSelect.html(options).prop('disabled', false);
				} else {
					$classSelect.html('<option value="">No Classes Assigned To Exam</option>').prop('disabled', true);
				}
			}
		});
	});

	$('#ifs_educore_merit_class_select').on('change', function () {
		const selectedClass = $(this).val();
		const $secSelect    = $('#ifs_educore_merit_section_select');

		$secSelect.html('<option value="">-- Loading Sections... --</option>');

		if (!selectedClass) {
			$secSelect.html('<option value="">-- All Sections (Entire Class) --</option>');
			return;
		}

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_sections_by_class_merit',
				security: nonce,
				class_name: selectedClass
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let options = '<option value="">-- All Sections (Entire Class) --</option>';
					$.each(response.data, function (i, sec) {
						options += '<option value="' + sec + '">' + sec + '</option>';
					});
					$secSelect.html(options);
				} else {
					$secSelect.html('<option value="">-- All Sections (Entire Class) --</option>');
				}
			}
		});
	});
});

/* ==========================================================================
   4. Marks Matrix Cascading Dropdowns & Live Grading Engine (exams-marks.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const marksRoot = document.querySelector('.ifs-educore-marks-root');
	if (!marksRoot || typeof educoreResultsVars === 'undefined' || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	const nonce = marksRoot.getAttribute('data-marks-nonce') || educoreResultsVars.nonce;

	$('#ifs_educore_marks_exam_select').on('change', function () {
		const selectedExamId = $(this).val();
		const $classSelect   = $('#ifs_educore_marks_class_select');
		const $secSelect     = $('#ifs_educore_marks_section_select');
		const $subjectSelect = $('#ifs_educore_marks_subject_select');

		$classSelect.html('<option value="">-- Loading Classes... --</option>').prop('disabled', true);
		$secSelect.html('<option value="">-- All Sections --</option>');
		$subjectSelect.html('<option value="">-- Choose Subject --</option>');

		if (!selectedExamId) {
			$classSelect.html('<option value="">-- Choose Class --</option>');
			return;
		}

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_classes_by_exam_marks',
				security: nonce,
				exam_id: selectedExamId
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let options = '<option value="">-- Choose Class --</option>';
					$.each(response.data, function (i, cls) {
						options += '<option value="' + cls + '">' + cls + '</option>';
					});
					$classSelect.html(options).prop('disabled', false);
				} else {
					$classSelect.html('<option value="">No Classes Assigned To Exam</option>').prop('disabled', true);
				}
			}
		});
	});

	function reloadSubjectsForClassAndSection() {
		const selectedClass   = $('#ifs_educore_marks_class_select').val();
		const selectedSection = $('#ifs_educore_marks_section_select').val();
		const selectedExamId  = $('#ifs_educore_marks_exam_select').val();
		const $subjectSelect  = $('#ifs_educore_marks_subject_select');

		if (!selectedClass) return;

		$subjectSelect.html('<option value="">-- Loading Subjects & Entry Status... --</option>');

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_subjects_for_marks_matrix',
				security: nonce,
				exam_id: selectedExamId,
				class_name: selectedClass,
				section_name: selectedSection
			},
			success: function (response) {
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					let completedHtml = '';
					let pendingHtml   = '';

					$.each(response.data, function (i, sub) {
						const codeStr       = sub.subject_code ? ' (' + sub.subject_code + ')' : '';
						const isCompleted   = sub.total_students > 0 && sub.entered_count >= sub.total_students;
						const progressBadge = ' [' + sub.entered_count + '/' + sub.total_students + ' Entered]';
						const optHtml       = '<option value="' + sub.subject_name + '">' + sub.subject_name + codeStr + progressBadge + '</option>';

						if (isCompleted) {
							completedHtml += optHtml;
						} else {
							pendingHtml += optHtml;
						}
					});

					let finalDropdown = '<option value="">-- Choose Subject --</option>';
					if (pendingHtml !== '') {
						finalDropdown += '<optgroup label="Pending Entries">' + pendingHtml + '</optgroup>';
					}
					if (completedHtml !== '') {
						finalDropdown += '<optgroup label="Completed Entries">' + completedHtml + '</optgroup>';
					}

					$subjectSelect.html(finalDropdown);
				} else {
					$subjectSelect.html('<option value="">No Mapped Subjects Found</option>');
				}
			}
		});
	}

	$('#ifs_educore_marks_class_select').on('change', function () {
		const selectedClass  = $(this).val();
		const $secSelect     = $('#ifs_educore_marks_section_select');
		const $subjectSelect = $('#ifs_educore_marks_subject_select');

		$secSelect.html('<option value="">-- Loading Sections... --</option>');
		$subjectSelect.html('<option value="">-- Choose Subject --</option>');

		if (!selectedClass) {
			$secSelect.html('<option value="">-- All Sections --</option>');
			return;
		}

		$.ajax({
			url: educoreResultsVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_sections_by_class_marks',
				security: nonce,
				class_name: selectedClass
			},
			success: function (response) {
				let options = '<option value="">-- All Sections --</option>';
				if (response.success && Array.isArray(response.data) && response.data.length > 0) {
					$.each(response.data, function (i, sec) {
						options += '<option value="' + sec + '">' + sec + '</option>';
					});
				}
				$secSelect.html(options);
			}
		});

		reloadSubjectsForClassAndSection();
	});

	$('#ifs_educore_marks_section_select').on('change', function () {
		reloadSubjectsForClassAndSection();
	});

	const matrixTable = document.getElementById('dptMarksEntryTable');
	const matrixForm  = document.getElementById('educoreMarksMatrixForm');
	if (!matrixTable || !matrixForm) {
		return;
	}

	const isCustomBreakdown = document.getElementById('is_custom_breakdown').value === '1';
	const totalLimitInput   = document.getElementById('total_marks_limit');
	const passLimitInput    = document.getElementById('pass_marks_limit');
	const storageKey        = marksRoot.getAttribute('data-storage-key') || 'educore_marks_draft';

	let isDirty = false;

	function getLimits() {
		const total = parseFloat(totalLimitInput ? totalLimitInput.value : 100) || 100;
		const pass  = parseFloat(passLimitInput ? passLimitInput.value : 33) || 33;

		if (isCustomBreakdown) {
			const customMap = {};
			marksRoot.querySelectorAll('.custom-comp-tot-limit').forEach(function (inp) {
				const comp    = inp.getAttribute('data-comp');
				const passInp = marksRoot.querySelector('.custom-comp-pass-limit[data-comp="' + comp + '"]');
				customMap[comp] = {
					max: parseFloat(inp.value) || 0,
					pass: parseFloat(passInp ? passInp.value : 0) || 0
				};
			});
			return { total: total, pass: pass, custom: customMap };
		}

		return {
			total: total,
			pass: pass,
			cqMax: parseFloat(document.getElementById('cq_marks_limit') ? document.getElementById('cq_marks_limit').value : 0) || 0,
			cqPass: parseFloat(document.getElementById('cq_pass_limit') ? document.getElementById('cq_pass_limit').value : 0) || 0,
			mcqMax: parseFloat(document.getElementById('mcq_marks_limit') ? document.getElementById('mcq_marks_limit').value : 0) || 0,
			mcqPass: parseFloat(document.getElementById('mcq_pass_limit') ? document.getElementById('mcq_pass_limit').value : 0) || 0,
			prMax: parseFloat(document.getElementById('pr_marks_limit') ? document.getElementById('pr_marks_limit').value : 0) || 0,
			prPass: parseFloat(document.getElementById('pr_pass_limit') ? document.getElementById('pr_pass_limit').value : 0) || 0
		};
	}

	function computeGradeAndGpa(obtained, total) {
		const pct = (obtained / total) * 100;
		if (pct >= 80) return { grade: 'A+', gpa: '5.00' };
		if (pct >= 70) return { grade: 'A', gpa: '4.00' };
		if (pct >= 60) return { grade: 'A-', gpa: '3.50' };
		if (pct >= 50) return { grade: 'B', gpa: '3.00' };
		if (pct >= 40) return { grade: 'C', gpa: '2.00' };
		if (pct >= 33) return { grade: 'D', gpa: '1.00' };
		return { grade: 'F', gpa: '0.00' };
	}

	function enforceBounds(input, maxAllowed) {
		if (input.value.trim() === '') return;
		const val = parseFloat(input.value);
		if (val > maxAllowed) {
			input.value = maxAllowed;
		} else if (val < 0) {
			input.value = 0;
		}
	}

	function evaluateRow(row) {
		const isAbsentRow     = row.classList.contains('ifs-absent-row-dimmed');
		const isUnrecordedRow = row.classList.contains('ifs-unrecorded-row-dimmed');

		if (isAbsentRow || isUnrecordedRow) {
			return;
		}

		const limits  = getLimits();
		let obtained  = 0;
		let failed    = false;
		let hasAnyInput = false;

		if (isCustomBreakdown) {
			row.querySelectorAll('.inp-custom-comp').forEach(function (inp) {
				const comp     = inp.getAttribute('data-comp');
				const compRule = limits.custom[comp] || { max: 100, pass: 0 };

				inp.setAttribute('data-max', compRule.max);
				enforceBounds(inp, compRule.max);

				if (inp.value.trim() !== '') {
					hasAnyInput = true;
					const val   = parseFloat(inp.value) || 0;
					obtained   += val;

					if (compRule.pass > 0 && val < compRule.pass) {
						failed = true;
					}
				}
			});
			obtained = Math.min(obtained, limits.total);
		} else {
			const inpCq  = row.querySelector('.inp-cq');
			const inpMcq = row.querySelector('.inp-mcq');
			const inpPr  = row.querySelector('.inp-pr');

			if (inpCq) { inpCq.setAttribute('data-max', limits.cqMax); enforceBounds(inpCq, limits.cqMax); }
			if (inpMcq) { inpMcq.setAttribute('data-max', limits.mcqMax); enforceBounds(inpMcq, limits.mcqMax); }
			if (inpPr) { inpPr.setAttribute('data-max', limits.prMax); enforceBounds(inpPr, limits.prMax); }

			let valCq = 0, valMcq = 0, valPr = 0;

			if (inpCq && inpCq.value.trim() !== '') {
				hasAnyInput = true;
				valCq = parseFloat(inpCq.value) || 0;
				if (limits.cqPass > 0 && valCq < limits.cqPass) failed = true;
			}
			if (inpMcq && inpMcq.value.trim() !== '') {
				hasAnyInput = true;
				valMcq = parseFloat(inpMcq.value) || 0;
				if (limits.mcqPass > 0 && valMcq < limits.mcqPass) failed = true;
			}
			if (inpPr && inpPr.value.trim() !== '') {
				hasAnyInput = true;
				valPr = parseFloat(inpPr.value) || 0;
				if (limits.prPass > 0 && valPr < limits.prPass) failed = true;
			}

			obtained = Math.min(valCq + valMcq + valPr, limits.total);
		}

		const gradeBadge = row.querySelector('.cell-grade');
		const gpaCell    = row.querySelector('.cell-gpa');
		const totalCell  = row.querySelector('.cell-total-obt');

		if (!hasAnyInput) {
			totalCell.textContent       = '—';
			gradeBadge.textContent      = 'N/A';
			gradeBadge.style.background = '#f1f5f9';
			gradeBadge.style.color      = '#64748b';
			gpaCell.textContent         = '—';
			gpaCell.style.color         = '#64748b';
			return;
		}

		if (obtained < limits.pass) failed = true;

		totalCell.textContent = obtained.toFixed(2);

		if (failed) {
			gradeBadge.textContent      = 'F';
			gradeBadge.style.background = '#fee2e2';
			gradeBadge.style.color      = '#dc2626';
			gpaCell.textContent         = '0.00';
			gpaCell.style.color         = '#dc2626';
		} else {
			const res                   = computeGradeAndGpa(obtained, limits.total);
			gradeBadge.textContent      = res.grade;
			gradeBadge.style.background = '#ecfdf5';
			gradeBadge.style.color      = '#047857';
			gpaCell.textContent         = res.gpa;
			gpaCell.style.color         = '#00523c';
		}
	}

	try {
		const savedDraft = JSON.parse(sessionStorage.getItem(storageKey));
		if (savedDraft && typeof savedDraft === 'object') {
			let restoredAny = false;
			Object.keys(savedDraft).forEach(function (inputName) {
				const input = matrixForm.querySelector('[name="' + inputName + '"]');
				if (input && !input.disabled) {
					input.value = savedDraft[inputName];
					restoredAny = true;
				}
			});
			if (restoredAny) {
				isDirty = true;
				matrixTable.querySelectorAll('tbody tr').forEach(function (row) {
					evaluateRow(row);
				});
			}
		}
	} catch (e) {}

	matrixTable.querySelectorAll('tbody tr').forEach(function (row) {
		evaluateRow(row);
	});

	matrixTable.addEventListener('input', function (e) {
		if (e.target.classList.contains('ifs-educore-mark-cell-input') && !e.target.disabled) {
			isDirty = true;
			const row = e.target.closest('tr');
			if (row) evaluateRow(row);

			try {
				const draftData = JSON.parse(sessionStorage.getItem(storageKey)) || {};
				draftData[e.target.name] = e.target.value;
				sessionStorage.setItem(storageKey, JSON.stringify(draftData));
			} catch (err) {}
		}
	});

	matrixForm.addEventListener('submit', function () {
		isDirty = false;
		sessionStorage.removeItem(storageKey);
	});

	window.addEventListener('beforeunload', function (e) {
		if (isDirty) {
			e.preventDefault();
			e.returnValue = '';
		}
	});
});