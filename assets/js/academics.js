/* ==========================================================================
   1. Available Teachers Table, Weekday Sync & Proxy Modal (academic-available-teachers.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const proxyRoot = document.querySelector('.ifs-educore-proxy-root');
	if (!proxyRoot || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;

	if ($.fn.DataTable && $('#ifs-proxy-teachers-table').length > 0) {
		$('#ifs-proxy-teachers-table').DataTable({
			pageLength: 10,
			lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
			language: {
				search: '_INPUT_',
				searchPlaceholder: 'Search teachers...'
			},
			columnDefs: [
				{ orderable: false, targets: 3 }
			]
		});
	}

	const filterDateInput = document.getElementById('ifs_filter_date');
	const filterDaySelect = document.getElementById('ifs_filter_day');

	if (filterDateInput && filterDaySelect) {
		filterDateInput.addEventListener('change', function () {
			if (this.value) {
				const d        = new Date(this.value + 'T00:00:00');
				const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
				const dayName  = weekdays[d.getDay()];
				if (dayName) {
					filterDaySelect.value = dayName;
				}
			}
		});
	}

	const modal            = document.getElementById('ifs_proxy_modal');
	const closeModalBtn    = document.getElementById('ifs_close_proxy_modal');
	const cancelModalBtn   = document.getElementById('ifs_cancel_proxy_modal');
	const modalTeacherId   = document.getElementById('modal_proxy_teacher_id');
	const modalTeacherName = document.getElementById('modal_display_teacher_name');

	$(document).on('click', '.btn-open-proxy-modal', function (e) {
		e.preventDefault();
		const teacherId   = $(this).attr('data-teacher-id');
		const teacherName = $(this).attr('data-teacher-name');

		if (modalTeacherId) modalTeacherId.value = teacherId;
		if (modalTeacherName) modalTeacherName.textContent = teacherName;
		if (modal) modal.classList.add('ifs-educore-is-visible');
	});

	function closeModal() {
		if (modal) modal.classList.remove('ifs-educore-is-visible');
	}

	if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
	if (cancelModalBtn) cancelModalBtn.addEventListener('click', closeModal);

	if (modal) {
		modal.addEventListener('click', function (e) {
			if (e.target === modal) {
				closeModal();
			}
		});
	}

	const modalUnitSelect    = document.getElementById('modal_proxy_unit_id');
	const modalSubjectSelect = document.getElementById('modal_proxy_subject_id');

	if (modalUnitSelect && modalSubjectSelect) {
		modalUnitSelect.addEventListener('change', function () {
			const selectedUnit = this.value;
			const options      = modalSubjectSelect.querySelectorAll('option');

			options.forEach(function (opt) {
				if (opt.value === '0' || !selectedUnit) {
					opt.style.display = '';
				} else {
					const classId = opt.getAttribute('data-class-id');
					opt.style.display = classId === selectedUnit ? '' : 'none';
				}
			});
			modalSubjectSelect.value = '0';
		});
	}
});

/* ==========================================================================
   2. Class Routine Cascading Section & Subject Resolution (class-routine.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const routineRoot = document.querySelector('.ifs-educore-routine-container');
	if (!routineRoot) {
		return;
	}

	let unitsMap             = [];
	let subjectsMap          = [];
	let currentFilterSection = '';

	try {
		unitsMap             = JSON.parse(routineRoot.getAttribute('data-units-map') || '[]');
		subjectsMap          = JSON.parse(routineRoot.getAttribute('data-subjects-map') || '[]');
		currentFilterSection = routineRoot.getAttribute('data-current-filter-section') || '';
	} catch (e) {
		unitsMap    = [];
		subjectsMap = [];
	}

	function populateSections(classSelectElem, sectionSelectElem, selectedSecId) {
		selectedSecId = selectedSecId || '';
		const selectedClass = classSelectElem.value;
		sectionSelectElem.innerHTML = '<option value="">-- Choose Section --</option>';

		if (!selectedClass) return;

		const filtered = unitsMap.filter(function (item) {
			return item.class_name === selectedClass;
		});

		filtered.forEach(function (unit) {
			if (unit.section_name) {
				const opt = document.createElement('option');
				opt.value = unit.id;
				opt.textContent = unit.section_name;
				if (String(unit.id) === String(selectedSecId)) {
					opt.selected = true;
				}
				sectionSelectElem.appendChild(opt);
			}
		});
	}

	function populateSubjects(classSelectElem, sectionSelectElem, subjectSelectElem) {
		const selectedClass  = classSelectElem.value;
		const selectedUnitId = sectionSelectElem ? sectionSelectElem.value : '';

		subjectSelectElem.innerHTML = '<option value="">-- Choose Subject --</option>';

		if (!selectedClass) return;

		let filteredSubjects = [];

		if (selectedUnitId) {
			filteredSubjects = subjectsMap.filter(function (item) {
				return String(item.class_id) === String(selectedUnitId);
			});
			if (filteredSubjects.length === 0) {
				filteredSubjects = subjectsMap.filter(function (item) {
					return item.class_name === selectedClass;
				});
			}
		} else {
			filteredSubjects = subjectsMap.filter(function (item) {
				return item.class_name === selectedClass;
			});
		}

		const seen = new Set();
		filteredSubjects.forEach(function (subject) {
			if (!seen.has(subject.id)) {
				seen.add(subject.id);
				const opt = document.createElement('option');
				opt.value = subject.id;
				opt.textContent = subject.subject_name + (subject.subject_code ? ' [' + subject.subject_code + ']' : '');
				subjectSelectElem.appendChild(opt);
			}
		});
	}

	const formClassSelect   = document.getElementById('ifs_educore_class_select');
	const formSecSelect     = document.getElementById('ifs_educore_section_select');
	const formSubjectSelect = document.getElementById('ifs_educore_subject_select');

	if (formClassSelect && formSecSelect && formSubjectSelect) {
		formClassSelect.addEventListener('change', function () {
			populateSections(formClassSelect, formSecSelect);
			populateSubjects(formClassSelect, formSecSelect, formSubjectSelect);
		});

		formSecSelect.addEventListener('change', function () {
			populateSubjects(formClassSelect, formSecSelect, formSubjectSelect);
		});
	}

	const filterClassSelect = document.getElementById('ifs_educore_filter_class');
	const filterSecSelect   = document.getElementById('ifs_educore_filter_section');
	if (filterClassSelect && filterSecSelect) {
		populateSections(filterClassSelect, filterSecSelect, currentFilterSection);

		filterClassSelect.addEventListener('change', function () {
			populateSections(filterClassSelect, filterSecSelect);
		});
	}
});

/* ==========================================================================
   3. Subjects Repeater, Custom Breakdown & Edit Modal (class-subjects.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const subjectsRoot = document.querySelector('.ifs-educore-subjects-container');
	if (!subjectsRoot) {
		return;
	}

	const grid        = document.getElementById('classGridContainer');
	const toggleBtn   = document.getElementById('btnToggleAllClasses');
	const searchInput = document.getElementById('classSearchInput');
	const countBadge  = document.getElementById('selectedClassCountBadge');
	const mainForm    = document.getElementById('ifs-educore-main-subject-form');

	function updateSelectionState() {
		if (!grid) return;
		const allCheckboxes     = grid.querySelectorAll('.cb-class');
		const checkedCheckboxes = grid.querySelectorAll('.cb-class:checked');
		const count             = checkedCheckboxes.length;

		if (countBadge) {
			countBadge.textContent = count + ' Selected';
			if (count > 0) {
				countBadge.classList.add('ifs-educore-has-selected');
			} else {
				countBadge.classList.remove('ifs-educore-has-selected');
			}
		}

		allCheckboxes.forEach(function (cb) {
			const card = cb.closest('.ifs-educore-class-card');
			if (card) {
				if (cb.checked) {
					card.classList.add('ifs-educore-is-active');
				} else {
					card.classList.remove('ifs-educore-is-active');
				}
			}
		});

		if (toggleBtn) {
			const visibleCheckboxes = grid.querySelectorAll('.ifs-educore-class-card:not([style*="display: none"]) .cb-class');
			const visibleChecked    = grid.querySelectorAll('.ifs-educore-class-card:not([style*="display: none"]) .cb-class:checked');
			const allVisibleChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.length === visibleChecked.length;
			toggleBtn.textContent = allVisibleChecked ? 'Deselect All' : 'Select All';
		}
	}

	if (searchInput && grid) {
		searchInput.addEventListener('input', function () {
			const q     = this.value.toLowerCase().trim();
			const cards = grid.querySelectorAll('.ifs-educore-class-card');
			cards.forEach(function (card) {
				const text = card.getAttribute('data-class-text') || '';
				if (!q || text.indexOf(q) !== -1) {
					card.style.display = 'flex';
				} else {
					card.style.display = 'none';
				}
			});
			updateSelectionState();
		});
	}

	if (grid) {
		grid.addEventListener('change', function (e) {
			if (e.target.classList.contains('cb-class')) {
				updateSelectionState();
			}
		});
	}

	if (toggleBtn && grid) {
		toggleBtn.addEventListener('click', function (e) {
			e.preventDefault();
			const visibleCheckboxes = grid.querySelectorAll('.ifs-educore-class-card:not([style*="display: none"]) .cb-class');
			const visibleChecked    = grid.querySelectorAll('.ifs-educore-class-card:not([style*="display: none"]) .cb-class:checked');
			const shouldCheckAll    = visibleCheckboxes.length !== visibleChecked.length;

			visibleCheckboxes.forEach(function (cb) {
				cb.checked = shouldCheckAll;
			});
			updateSelectionState();
		});
	}

	function detectMatchingPreset(total, pass, cq, cqPass, mcq, mcqPass, pr, prPass, breakdownData) {
		if (breakdownData && breakdownData.length > 2) {
			return 'other';
		}
		if (Number(total) === 100 && Number(pass) === 33 && Number(cq) === 70 && Number(cqPass) === 23 && Number(mcq) === 30 && Number(mcqPass) === 10 && Number(pr) === 0 && Number(prPass) === 0) {
			return 'gen_100';
		} else if (Number(total) === 100 && Number(pass) === 33 && Number(cq) === 50 && Number(cqPass) === 17 && Number(mcq) === 25 && Number(mcqPass) === 8 && Number(pr) === 25 && Number(prPass) === 8) {
			return 'sci_100';
		} else if (Number(total) === 100 && Number(pass) === 33 && Number(cq) === 100 && Number(cqPass) === 33 && Number(mcq) === 0 && Number(mcqPass) === 0 && Number(pr) === 0 && Number(prPass) === 0) {
			return 'lang_100';
		} else if (Number(total) === 50 && Number(pass) === 17 && Number(cq) === 35 && Number(cqPass) === 12 && Number(mcq) === 15 && Number(mcqPass) === 5 && Number(pr) === 0 && Number(prPass) === 0) {
			return 'jun_50';
		}
		return 'other';
	}

	function syncCustomBreakdownTotals(row) {
		if (!row) return;
		const subItems = row.querySelectorAll('.ifs-educore-sub-item-row');
		if (subItems.length === 0) return;

		let sumTotal = 0;
		let sumPass  = 0;

		subItems.forEach(function (itemRow) {
			const m   = parseFloat(itemRow.querySelector('.sub-comp-total').value) || 0;
			const p   = parseFloat(itemRow.querySelector('.sub-comp-pass').value) || 0;
			sumTotal += m;
			sumPass  += p;
		});

		const mainTotalInp = row.querySelector('.custom-main-total');
		const mainPassInp  = row.querySelector('.custom-main-pass');
		const fTotal       = row.querySelector('.f-total');
		const fPass        = row.querySelector('.f-pass');

		const finalTot = mainTotalInp ? (parseFloat(mainTotalInp.value) || sumTotal) : sumTotal;
		const finalPas = mainPassInp ? (parseFloat(mainPassInp.value) || sumPass) : sumPass;

		if (fTotal) fTotal.value = finalTot;
		if (fPass) fPass.value = finalPas;

		const ind = row.querySelector('.custom-sum-indicator');
		if (ind) ind.textContent = '(Sum of items: Total ' + sumTotal + ' | Pass ' + sumPass + ')';
	}

	function syncModalCustomBreakdownTotals() {
		const modal = document.getElementById('ifs-educore-edit-modal');
		if (!modal) return;
		const subItems = modal.querySelectorAll('#edit_subitems_container .ifs-educore-sub-item-row');
		let sumTotal   = 0;
		let sumPass    = 0;

		subItems.forEach(function (itemRow) {
			const m   = parseFloat(itemRow.querySelector('.sub-comp-total').value) || 0;
			const p   = parseFloat(itemRow.querySelector('.sub-comp-pass').value) || 0;
			sumTotal += m;
			sumPass  += p;
		});

		const mainTotInp = document.getElementById('edit_custom_main_total');
		const mainPasInp = document.getElementById('edit_custom_main_pass');
		const editTot    = document.getElementById('edit_total_marks');
		const editPas    = document.getElementById('edit_pass_marks');

		const finalTot = mainTotInp ? (parseFloat(mainTotInp.value) || sumTotal) : sumTotal;
		const finalPas = mainPasInp ? (parseFloat(mainPasInp.value) || sumPass) : sumPass;

		if (editTot) editTot.value = finalTot;
		if (editPas) editPas.value = finalPas;

		const ind = document.getElementById('edit_custom_sum_indicator');
		if (ind) ind.textContent = '(Sum of items: Total ' + sumTotal + ' | Pass ' + sumPass + ')';
	}

	function applyPresetValues(totalInp, passInp, cqInp, cqPass, mcqInp, mcqPass, prInp, prPass, presetKey, rowContext) {
		if (!totalInp) return;
		const standardGrid = rowContext ? rowContext.querySelector('.ifs-educore-repeater-grid-marks') : null;
		const subRepeater  = rowContext ? rowContext.querySelector('.ifs-educore-custom-breakdown-subrepeater') : null;

		if (presetKey === 'other') {
			if (standardGrid) standardGrid.style.display = 'none';
			if (subRepeater) {
				subRepeater.classList.add('ifs-educore-is-active');
				syncCustomBreakdownTotals(rowContext);
			}
		} else {
			if (standardGrid) standardGrid.style.display = 'grid';
			if (subRepeater) subRepeater.classList.remove('ifs-educore-is-active');

			if (presetKey === 'gen_100') {
				totalInp.value = 100; passInp.value = 33;
				cqInp.value = 70; cqPass.value = 23;
				mcqInp.value = 30; mcqPass.value = 10;
				prInp.value = 0; prPass.value = 0;
			} else if (presetKey === 'sci_100') {
				totalInp.value = 100; passInp.value = 33;
				cqInp.value = 50; cqPass.value = 17;
				mcqInp.value = 25; mcqPass.value = 8;
				prInp.value = 25; prPass.value = 8;
			} else if (presetKey === 'lang_100') {
				totalInp.value = 100; passInp.value = 33;
				cqInp.value = 100; cqPass.value = 33;
				mcqInp.value = 0; mcqPass.value = 0;
				prInp.value = 0; prPass.value = 0;
			} else if (presetKey === 'jun_50') {
				totalInp.value = 50; passInp.value = 17;
				cqInp.value = 35; cqPass.value = 12;
				mcqInp.value = 15; mcqPass.value = 5;
				prInp.value = 0; prPass.value = 0;
			}
		}
	}

	if (mainForm) {
		mainForm.addEventListener('submit', function (e) {
			const selectedClasses = mainForm.querySelectorAll('input[name="class_units[]"]:checked');
			if (selectedClasses.length === 0) {
				alert('Please select at least one class checkbox before saving.');
				e.preventDefault();
			}
		});
	}

	document.addEventListener('change', function (e) {
		if (!subjectsRoot.contains(e.target)) return;
		if (e.target.classList.contains('preset-selector')) {
			const row = e.target.closest('.ifs-educore-repeater-row');
			if (row) {
				applyPresetValues(
					row.querySelector('.f-total'), row.querySelector('.f-pass'),
					row.querySelector('.f-cq'), row.querySelector('.f-cq-pass'),
					row.querySelector('.f-mcq'), row.querySelector('.f-mcq-pass'),
					row.querySelector('.f-pr'), row.querySelector('.f-pr-pass'),
					e.target.value,
					row
				);
			}
		}
		if (e.target.id === 'edit_preset_selector') {
			const modalStdGrid = document.getElementById('edit_modal_standard_grid');
			const modalCustom  = document.getElementById('edit_modal_custom_breakdown');
			if (e.target.value === 'other') {
				if (modalStdGrid) modalStdGrid.style.display = 'none';
				if (modalCustom) modalCustom.style.display = 'block';
				syncModalCustomBreakdownTotals();
			} else {
				if (modalStdGrid) modalStdGrid.style.display = 'block';
				if (modalCustom) modalCustom.style.display = 'none';
			}
			applyPresetValues(
				document.getElementById('edit_total_marks'), document.getElementById('edit_pass_marks'),
				document.getElementById('edit_cq_marks'), document.getElementById('edit_cq_pass'),
				document.getElementById('edit_mcq_marks'), document.getElementById('edit_mcq_pass'),
				document.getElementById('edit_practical_marks'), document.getElementById('edit_practical_pass'),
				e.target.value,
				null
			);
		}
	});

	document.addEventListener('click', function (e) {
		if (!subjectsRoot.contains(e.target)) return;

		if (e.target.classList.contains('ifs-educore-btn-add-subitem')) {
			const parentRow   = e.target.closest('.ifs-educore-repeater-row');
			const rowIndex    = parentRow ? parentRow.getAttribute('data-row-index') : 0;
			const subRepeater = e.target.closest('.ifs-educore-custom-breakdown-subrepeater');
			const container   = subRepeater.querySelector('.ifs-subitems-container');
			const newSubRow   = document.createElement('div');
			newSubRow.className = 'ifs-educore-sub-item-row';
			newSubRow.innerHTML =
				'<input type="text" name="sub_comp_name[' + rowIndex + '][]" class="ifs-educore-field-input sub-comp-name" placeholder="Component Name" style="height:34px; font-size:12.5px;">' +
				'<input type="number" step="0.5" name="sub_comp_total[' + rowIndex + '][]" class="ifs-educore-field-input sub-comp-total" placeholder="Max" style="height:34px; font-size:12.5px;" value="20">' +
				'<input type="number" step="0.5" name="sub_comp_pass[' + rowIndex + '][]" class="ifs-educore-field-input sub-comp-pass" placeholder="Pass" style="height:34px; font-size:12.5px;" value="7">' +
				'<button type="button" class="ifs-educore-btn-del-subitem" title="Remove">&times;</button>';
			container.appendChild(newSubRow);
			syncCustomBreakdownTotals(parentRow);
		}

		if (e.target.id === 'edit_btn_add_subitem') {
			const editContainer = document.getElementById('edit_subitems_container');
			const newEditRow    = document.createElement('div');
			newEditRow.className = 'ifs-educore-sub-item-row';
			newEditRow.innerHTML =
				'<input type="text" name="sub_comp_name[]" class="ifs-educore-field-input sub-comp-name" placeholder="Component Name" style="height:34px; font-size:12.5px;">' +
				'<input type="number" step="0.5" name="sub_comp_total[]" class="ifs-educore-field-input sub-comp-total" placeholder="Max" style="height:34px; font-size:12.5px;" value="20">' +
				'<input type="number" step="0.5" name="sub_comp_pass[]" class="ifs-educore-field-input sub-comp-pass" placeholder="Pass" style="height:34px; font-size:12.5px;" value="7">' +
				'<button type="button" class="ifs-educore-btn-del-subitem" title="Remove">&times;</button>';
			editContainer.appendChild(newEditRow);
			syncModalCustomBreakdownTotals();
		}

		if (e.target.classList.contains('ifs-educore-btn-del-subitem')) {
			const rowToDel          = e.target.closest('.ifs-educore-sub-item-row');
			const parentRepeaterRow = e.target.closest('.ifs-educore-repeater-row');
			if (rowToDel) {
				rowToDel.remove();
				if (parentRepeaterRow) {
					syncCustomBreakdownTotals(parentRepeaterRow);
				} else {
					syncModalCustomBreakdownTotals();
				}
			}
		}

		const editBtn = e.target.closest('.btn-trigger-edit');
		if (editBtn) {
			const targetUnitId    = editBtn.getAttribute('data-unit-id');
			const targetClassName = editBtn.getAttribute('data-class-name');

			const totVal       = editBtn.getAttribute('data-total') || 100;
			const passVal      = editBtn.getAttribute('data-pass') || 33;
			const cqVal        = editBtn.getAttribute('data-cq') || 0;
			const cqPassVal    = editBtn.getAttribute('data-cq-pass') || 0;
			const mcqVal       = editBtn.getAttribute('data-mcq') || 0;
			const mcqPassVal   = editBtn.getAttribute('data-mcq-pass') || 0;
			const prVal        = editBtn.getAttribute('data-practical') || 0;
			const prPassVal    = editBtn.getAttribute('data-practical-pass') || 0;
			const breakdownRaw = editBtn.getAttribute('data-breakdown') || '';

			document.getElementById('edit_subject_id').value         = editBtn.getAttribute('data-id');
			document.getElementById('edit_subject_name').value        = editBtn.getAttribute('data-name');
			document.getElementById('edit_subject_code').value        = editBtn.getAttribute('data-code');
			document.getElementById('edit_subject_order').value      = editBtn.getAttribute('data-order') || 0;
			document.getElementById('edit_total_marks').value         = totVal;
			document.getElementById('edit_pass_marks').value          = passVal;
			document.getElementById('edit_cq_marks').value            = cqVal;
			document.getElementById('edit_cq_pass').value             = cqPassVal;
			document.getElementById('edit_mcq_marks').value           = mcqVal;
			document.getElementById('edit_mcq_pass').value            = mcqPassVal;
			document.getElementById('edit_practical_marks').value     = prVal;
			document.getElementById('edit_practical_pass').value      = prPassVal;

			const editPresetDropdown = document.getElementById('edit_preset_selector');
			const modalStdGrid       = document.getElementById('edit_modal_standard_grid');
			const modalCustom        = document.getElementById('edit_modal_custom_breakdown');
			const editSubContainer   = document.getElementById('edit_subitems_container');

			const detected = detectMatchingPreset(totVal, passVal, cqVal, cqPassVal, mcqVal, mcqPassVal, prVal, prPassVal, breakdownRaw);
			if (editPresetDropdown) {
				editPresetDropdown.value = detected;
			}

			if (detected === 'other') {
				if (modalStdGrid) modalStdGrid.style.display = 'none';
				if (modalCustom) modalCustom.style.display = 'block';

				document.getElementById('edit_custom_main_total').value = totVal;
				document.getElementById('edit_custom_main_pass').value  = passVal;

				if (editSubContainer) {
					editSubContainer.innerHTML = '';
					let parsedBreakdown = [];
					try {
						parsedBreakdown = JSON.parse(breakdownRaw);
					} catch (err) {}

					if (Array.isArray(parsedBreakdown) && parsedBreakdown.length > 0) {
						parsedBreakdown.forEach(function (item) {
							const div = document.createElement('div');
							div.className = 'ifs-educore-sub-item-row';
							div.innerHTML =
								'<input type="text" name="sub_comp_name[]" class="ifs-educore-field-input sub-comp-name" placeholder="Component Name" style="height:34px; font-size:12.5px;" value="' + item.name + '">' +
								'<input type="number" step="0.5" name="sub_comp_total[]" class="ifs-educore-field-input sub-comp-total" placeholder="Max" style="height:34px; font-size:12.5px;" value="' + item.total + '">' +
								'<input type="number" step="0.5" name="sub_comp_pass[]" class="ifs-educore-field-input sub-comp-pass" placeholder="Pass" style="height:34px; font-size:12.5px;" value="' + item.pass + '">' +
								'<button type="button" class="ifs-educore-btn-del-subitem" title="Remove">&times;</button>';
							editSubContainer.appendChild(div);
						});
					} else {
						editSubContainer.innerHTML =
							'<div class="ifs-educore-sub-item-row">' +
							'<input type="text" name="sub_comp_name[]" class="ifs-educore-field-input sub-comp-name" placeholder="Component Name" style="height:34px; font-size:12.5px;" value="Written Exam">' +
							'<input type="number" step="0.5" name="sub_comp_total[]" class="ifs-educore-field-input sub-comp-total" placeholder="Max" style="height:34px; font-size:12.5px;" value="' + totVal + '">' +
							'<input type="number" step="0.5" name="sub_comp_pass[]" class="ifs-educore-field-input sub-comp-pass" placeholder="Pass" style="height:34px; font-size:12.5px;" value="' + passVal + '">' +
							'<button type="button" class="ifs-educore-btn-del-subitem" title="Remove">&times;</button>' +
							'</div>';
					}
					syncModalCustomBreakdownTotals();
				}
			} else {
				if (modalStdGrid) modalStdGrid.style.display = 'block';
				if (modalCustom) modalCustom.style.display = 'none';
			}

			document.querySelectorAll('#edit_class_checkbox_container .edit-class-cb').forEach(function (cb) {
				const cbUnitId    = cb.getAttribute('data-unit-id');
				const cbClassName = cb.getAttribute('data-class-name');

				if (cbUnitId === targetUnitId || cbClassName === targetClassName) {
					cb.checked = true;
				} else {
					cb.checked = false;
				}
			});

			const modal = document.getElementById('ifs-educore-edit-modal');
			if (modal) modal.classList.add('ifs-educore-is-visible');
		}
	});

	document.addEventListener('input', function (e) {
		if (!subjectsRoot.contains(e.target)) return;
		if (e.target.classList.contains('sub-comp-total') || e.target.classList.contains('sub-comp-pass') || e.target.classList.contains('custom-main-total') || e.target.classList.contains('custom-main-pass')) {
			const repeaterRow = e.target.closest('.ifs-educore-repeater-row');
			if (repeaterRow) syncCustomBreakdownTotals(repeaterRow);
		}

		if (e.target.id === 'edit_custom_main_total' || e.target.id === 'edit_custom_main_pass' || (e.target.closest('#edit_subitems_container') && (e.target.classList.contains('sub-comp-total') || e.target.classList.contains('sub-comp-pass')))) {
			syncModalCustomBreakdownTotals();
		}
	});

	const canvas = document.getElementById('ifs-educore-subject-repeater-canvas');
	const addBtn = document.getElementById('ifs-educore-btn-add-subject');

	function updateRemoveButtons() {
		if (!canvas) return;
		const rows = canvas.querySelectorAll('.ifs-educore-repeater-row');
		rows.forEach(function (row, idx) {
			row.setAttribute('data-row-index', idx);
			row.querySelectorAll('.sub-comp-name').forEach(function (i) { i.name = 'sub_comp_name[' + idx + '][]'; });
			row.querySelectorAll('.sub-comp-total').forEach(function (i) { i.name = 'sub_comp_total[' + idx + '][]'; });
			row.querySelectorAll('.sub-comp-pass').forEach(function (i) { i.name = 'sub_comp_pass[' + idx + '][]'; });

			const btn = row.querySelector('.btn-remove-row');
			if (rows.length > 1) {
				btn.removeAttribute('disabled');
			} else {
				btn.setAttribute('disabled', 'disabled');
			}
		});
	}

	if (addBtn && canvas) {
		addBtn.addEventListener('click', function () {
			const rows      = canvas.querySelectorAll('.ifs-educore-repeater-row');
			const newRow    = rows[0].cloneNode(true);
			const nextIndex = rows.length;

			newRow.setAttribute('data-row-index', nextIndex);
			newRow.querySelectorAll('input[type="text"]').forEach(function (inp) { inp.value = ''; });
			const orderInput = newRow.querySelector('.f-order');
			if (orderInput) {
				orderInput.value = nextIndex + 1;
			}

			const presetDropdown = newRow.querySelector('.preset-selector');
			if (presetDropdown) {
				presetDropdown.value = 'gen_100';
			}

			const subRepeater = newRow.querySelector('.ifs-educore-custom-breakdown-subrepeater');
			if (subRepeater) {
				subRepeater.classList.remove('ifs-educore-is-active');
			}
			const stdGrid = newRow.querySelector('.ifs-educore-repeater-grid-marks');
			if (stdGrid) {
				stdGrid.style.display = 'grid';
			}

			applyPresetValues(
				newRow.querySelector('.f-total'), newRow.querySelector('.f-pass'),
				newRow.querySelector('.f-cq'), newRow.querySelector('.f-cq-pass'),
				newRow.querySelector('.f-mcq'), newRow.querySelector('.f-mcq-pass'),
				newRow.querySelector('.f-pr'), newRow.querySelector('.f-pr-pass'),
				'gen_100',
				newRow
			);

			canvas.appendChild(newRow);
			updateRemoveButtons();
		});

		canvas.addEventListener('click', function (e) {
			const btn = e.target.closest('.btn-remove-row');
			if (btn && !btn.hasAttribute('disabled')) {
				const row = btn.closest('.ifs-educore-repeater-row');
				if (row) {
					row.remove();
					updateRemoveButtons();
				}
			}
		});
	}

	const filterSelect = document.getElementById('ifs-educore-class-filter');
	const groupCards   = document.querySelectorAll('.ifs-educore-class-group-card');

	if (filterSelect) {
		filterSelect.addEventListener('change', function () {
			const selectedFilter = this.value.toLowerCase().trim();

			groupCards.forEach(function (card) {
				const groupClass = (card.getAttribute('data-group-class') || '').toLowerCase().trim();
				if (selectedFilter === 'all' || groupClass.indexOf(selectedFilter) !== -1) {
					card.style.display = '';
				} else {
					card.style.display = 'none';
				}
			});
		});
	}

	const modal          = document.getElementById('ifs-educore-edit-modal');
	const closeModalBtn  = document.getElementById('ifs-educore-close-modal');
	const cancelModalBtn = document.getElementById('ifs-educore-cancel-edit');
	const editForm       = document.getElementById('ifs-educore-edit-subject-form');

	function hideModal() {
		if (modal) modal.classList.remove('ifs-educore-is-visible');
	}

	if (closeModalBtn) closeModalBtn.addEventListener('click', hideModal);
	if (cancelModalBtn) cancelModalBtn.addEventListener('click', hideModal);

	if (editForm) {
		editForm.addEventListener('submit', function (e) {
			const selectedEditClasses = editForm.querySelectorAll('input[name="class_units[]"]:checked');
			if (selectedEditClasses.length === 0) {
				alert('Please select at least one class checkbox.');
				e.preventDefault();
			}
		});
	}

	updateSelectionState();
});

/* ==========================================================================
   4. Teacher-Subject Allocation Controls & Matrix Search (teacher-subjects.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const tsRoot = document.querySelector('.ifs-educore-ts-root');
	if (!tsRoot) {
		return;
	}

	let classSectionsMap = {};
	let allSubjects      = [];

	try {
		classSectionsMap = JSON.parse(tsRoot.getAttribute('data-class-sections-map') || '{}');
		allSubjects      = JSON.parse(tsRoot.getAttribute('data-all-subjects') || '[]');
	} catch (e) {
		classSectionsMap = {};
		allSubjects      = [];
	}

	const teacherSearch  = document.getElementById('ts_teacher_search');
	const teacherSelect  = document.getElementById('ts_teacher_select');
	const teacherOptions = teacherSelect ? Array.from(teacherSelect.options).slice(1) : [];

	const classSelect   = document.getElementById('ts_class_select');
	const sectionSelect = document.getElementById('ts_section_select');
	const subContainer  = document.getElementById('ts_subjects_checkbox_box');
	const toggleSubBtn  = document.getElementById('btn_toggle_subjects');
	const form          = document.getElementById('ifs_ts_quick_form');

	const roleSelect = document.getElementById('ts_role_select');
	const subStar    = document.getElementById('ts_sub_required_star');

	if (roleSelect) {
		roleSelect.addEventListener('change', function () {
			if (this.value === 'Class Teacher') {
				if (subStar) subStar.style.display = 'none';
			} else {
				if (subStar) subStar.style.display = 'inline';
			}
		});
	}

	if (teacherSearch && teacherSelect) {
		teacherSearch.addEventListener('input', function () {
			const query      = this.value.toLowerCase().trim();
			const currentVal = teacherSelect.value;

			teacherSelect.innerHTML = '<option value="">-- Choose Instructor --</option>';

			teacherOptions.forEach(function (opt) {
				const searchStr = opt.getAttribute('data-name') || '';
				if (!query || searchStr.indexOf(query) !== -1) {
					const cloned = opt.cloneNode(true);
					if (cloned.value === currentVal) cloned.selected = true;
					teacherSelect.appendChild(cloned);
				}
			});
		});
	}

	function renderSubjectChips(unitId) {
		if (!subContainer || !toggleSubBtn) return;

		if (!unitId) {
			subContainer.innerHTML = '<div style="text-align:center; padding:20px 10px; color:#94a3b8; font-size:12px;">Select class & section to view subjects.</div>';
			toggleSubBtn.style.display = 'none';
			return;
		}

		const filtered = allSubjects.filter(function (s) {
			return String(s.class_id) === String(unitId);
		});

		if (filtered.length === 0) {
			subContainer.innerHTML = '<div style="text-align:center; padding:20px 10px; color:#dc2626; font-size:12px; font-weight:700;">No subjects found for this class & section. (Optional for Class Teacher)</div>';
			toggleSubBtn.style.display = 'none';
			return;
		}

		let html = '';
		filtered.forEach(function (s) {
			const codeTag = s.subject_code ? ' <code style="font-size:10px; background:#f1f5f9; padding:1px 4px; border-radius:4px;">' + s.subject_code + '</code>' : '';
			html +=
				'<label class="ifs-educore-sub-chip ifs-educore-is-selected">' +
					'<span>' + s.subject_name + codeTag + '</span>' +
					'<input type="checkbox" name="subject_ids[]" value="' + s.id + '" checked class="cb-sub-item">' +
				'</label>';
		});

		subContainer.innerHTML = html;
		toggleSubBtn.style.display = 'inline-block';
		toggleSubBtn.textContent = 'Deselect All';

		subContainer.querySelectorAll('.cb-sub-item').forEach(function (cb) {
			cb.addEventListener('change', function () {
				const card = this.closest('.ifs-educore-sub-chip');
				if (card) {
					if (this.checked) {
						card.classList.add('ifs-educore-is-selected');
					} else {
						card.classList.remove('ifs-educore-is-selected');
					}
				}
			});
		});
	}

	if (classSelect && sectionSelect) {
		classSelect.addEventListener('change', function () {
			const selectedClass = this.value;
			sectionSelect.innerHTML = '<option value="">-- Section --</option>';

			if (selectedClass && classSectionsMap[selectedClass]) {
				classSectionsMap[selectedClass].forEach(function (sec) {
					const opt = document.createElement('option');
					opt.value = sec.id;
					opt.textContent = sec.section_name;
					sectionSelect.appendChild(opt);
				});

				sectionSelect.disabled = false;

				if (classSectionsMap[selectedClass].length === 1) {
					sectionSelect.selectedIndex = 1;
					renderSubjectChips(sectionSelect.value);
				} else {
					renderSubjectChips('');
				}
			} else {
				sectionSelect.disabled = true;
				renderSubjectChips('');
			}
		});

		sectionSelect.addEventListener('change', function () {
			renderSubjectChips(this.value);
		});
	}

	if (toggleSubBtn && subContainer) {
		toggleSubBtn.addEventListener('click', function () {
			const cbs        = subContainer.querySelectorAll('.cb-sub-item');
			let allChecked = true;
			cbs.forEach(function (cb) {
				if (!cb.checked) allChecked = false;
			});

			cbs.forEach(function (cb) {
				cb.checked = !allChecked;
				const card = cb.closest('.ifs-educore-sub-chip');
				if (card) {
					if (cb.checked) {
						card.classList.add('ifs-educore-is-selected');
					} else {
						card.classList.remove('ifs-educore-is-selected');
					}
				}
			});
			toggleSubBtn.textContent = allChecked ? 'Select All' : 'Deselect All';
		});
	}

	if (form && subContainer) {
		form.addEventListener('submit', function (e) {
			const selectedRole = roleSelect ? roleSelect.value : 'Subject Teacher';
			const checkedCount = subContainer.querySelectorAll('.cb-sub-item:checked').length;
			if (selectedRole === 'Subject Teacher' && checkedCount === 0) {
				alert('Please select at least one subject to allocate for a Subject Teacher.');
				e.preventDefault();
			}
		});
	}

	const searchInp = document.getElementById('ts_matrix_search');
	const countPill = document.getElementById('ts_matrix_count_pill');
	if (searchInp) {
		searchInp.addEventListener('input', function () {
			const query = this.value.toLowerCase().trim();
			let count   = 0;
			tsRoot.querySelectorAll('.ts-matrix-row').forEach(function (row) {
				const text = row.getAttribute('data-searchable') || '';
				if (!query || text.indexOf(query) !== -1) {
					row.style.display = '';
					count++;
				} else {
					row.style.display = 'none';
				}
			});
			if (countPill) countPill.textContent = count + ' Allocated';
		});
	}
});

/* ==========================================================================
   5. Academic Units Table Class Filter (class-setup.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const setupRoot = document.querySelector('.ifs-educore-class-setup-root');
	if (!setupRoot) {
		return;
	}

	const filterSelect = document.getElementById('ifs_educore_unit_class_filter');
	const tableBody    = document.querySelector('#ifs_educore_units_table tbody');
	const countPill    = document.getElementById('ifs_educore_unit_count_pill');

	if (filterSelect && tableBody) {
		filterSelect.addEventListener('change', function () {
			const selectedClass = this.value;
			const rows          = tableBody.querySelectorAll('tr[data-class-name]');
			let visibleCount    = 0;

			rows.forEach(function (row) {
				const className = row.getAttribute('data-class-name');
				if (selectedClass === 'all' || className === selectedClass) {
					row.style.display = '';
					visibleCount++;
				} else {
					row.style.display = 'none';
				}
			});

			if (countPill) {
				countPill.textContent = visibleCount + ' Units Configured';
			}
		});
	}
});