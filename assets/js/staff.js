/* ==========================================================================
   1. Staff Directory Filters, Live Metrics & Pagination (staff-list.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const staffListRoot = document.querySelector('.ifs-educore-dt-container');
	if (!staffListRoot) {
		return;
	}

	const designationFilter = document.getElementById('ifs_educore_designation_filter');
	const searchInput       = document.getElementById('ifs_educore_client_search');
	const allRows           = Array.from(staffListRoot.querySelectorAll('#ifs_educore_table_body tr.ifs-educore-data-row'));
	const tableInfo         = document.getElementById('ifs_educore_table_info');
	const prevBtn           = document.getElementById('ifs_educore_prev_btn');
	const nextBtn           = document.getElementById('ifs_educore_next_btn');

	const metricTotal  = document.getElementById('metric-total-count');
	const metricMale   = document.getElementById('metric-male-count');
	const metricFemale = document.getElementById('metric-female-count');

	let currentPage = 1;
	const pageSize  = 15;
	let visibleRows = allRows;

	function updateMetrics(rows) {
		let total  = rows.length;
		let male   = 0;
		let female = 0;

		rows.forEach(function (row) {
			const gender = row.getAttribute('data-gender');
			if (gender === 'male') male++;
			if (gender === 'female') female++;
		});

		if (metricTotal) metricTotal.textContent = total;
		if (metricMale) metricMale.textContent = male;
		if (metricFemale) metricFemale.textContent = female;
	}

	function applyFilters() {
		const selectedDesignation = designationFilter ? (designationFilter.value || '').trim() : '';
		const searchTerm          = searchInput ? (searchInput.value || '').trim().toLowerCase() : '';

		visibleRows = allRows.filter(function (row) {
			const rowDesig    = (row.getAttribute('data-designation') || '').trim();
			const textContent = row.textContent.toLowerCase();

			if (selectedDesignation !== '' && rowDesig !== selectedDesignation) return false;
			if (searchTerm !== '' && !textContent.includes(searchTerm)) return false;

			return true;
		});

		updateMetrics(visibleRows);

		currentPage = 1;
		renderPagination();
	}

	function renderPagination() {
		const total      = visibleRows.length;
		const totalPages = Math.ceil(total / pageSize) || 1;

		if (currentPage > totalPages) currentPage = totalPages;
		if (currentPage < 1) currentPage = 1;

		const startIdx = (currentPage - 1) * pageSize;
		const endIdx   = startIdx + pageSize;

		allRows.forEach(function (row) {
			row.style.display = 'none';
		});

		visibleRows.slice(startIdx, endIdx).forEach(function (row) {
			row.style.display = '';
		});

		if (tableInfo) {
			if (total === 0) {
				tableInfo.textContent = 'No matching staff records found';
			} else {
				tableInfo.textContent = 'Showing ' + (startIdx + 1) + ' to ' + Math.min(endIdx, total) + ' of ' + total + ' entries';
			}
		}

		if (prevBtn) prevBtn.disabled = currentPage === 1;
		if (nextBtn) nextBtn.disabled = currentPage === totalPages || total === 0;
	}

	if (designationFilter) {
		designationFilter.addEventListener('change', applyFilters);
	}

	if (searchInput) {
		searchInput.addEventListener('input', applyFilters);
	}

	if (prevBtn) {
		prevBtn.addEventListener('click', function () {
			if (currentPage > 1) {
				currentPage--;
				renderPagination();
			}
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function () {
			const totalPages = Math.ceil(visibleRows.length / pageSize) || 1;
			if (currentPage < totalPages) {
				currentPage++;
				renderPagination();
			}
		});
	}

	applyFilters();
});

/* ==========================================================================
   2. Multi-Step Staff Wizard Navigation & ID Prefix Sync (staff-add-edit.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const staffFormRoot = document.querySelector('.ifs-educore-staff-form-root');
	if (!staffFormRoot || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	let currentStep = 1;
	const totalSteps = 4;
	const isEditMode = staffFormRoot.getAttribute('data-is-edit') === '1';

	let prefixMap = {
		'Teacher (School)': 'TCH-',
		'Teacher (College)': 'TCH-',
		'Officer': 'OFC-',
		'Staff': 'STF-'
	};
	try {
		const parsedPrefixes = JSON.parse(staffFormRoot.getAttribute('data-prefix-map') || '{}');
		prefixMap = Object.assign(prefixMap, parsedPrefixes);
	} catch (e) {}

	$('#educore_staff_type_select').on('change', function () {
		if (isEditMode) return;
		const staffType  = $(this).val();
		const prefix     = prefixMap[staffType] || prefixMap['Teacher (School)'] || 'TCH-';
		const currentVal = $('#educore_staff_id_input').val() || '';
		const numPart    = currentVal.split('-')[1] || '0001';
		$('#educore_staff_id_input').val(prefix + numPart);
	});

	$('input[name="staff_id"]').on('input', function () {
		this.value = this.value.toUpperCase();
	});

	function updateStepVisibility() {
		$('.educore-step-content').removeClass('active');
		$('#educore-step-' + currentStep).addClass('active');

		$('#educoreStaffTabs .nav-link').removeClass('active');
		$('#step-' + currentStep + '-tab').addClass('active');

		if (currentStep === 1) {
			$('#educorePrevBtn').hide();
		} else {
			$('#educorePrevBtn').show();
		}

		if (currentStep === totalSteps) {
			$('#educoreNextBtn').hide();
			$('#educoreSubmitBtn').show();
		} else {
			$('#educoreNextBtn').show();
			$('#educoreSubmitBtn').hide();
		}
	}

	function validateStep(stepNum) {
		const currentStepFields = $('#educore-step-' + stepNum).find('input[required], select[required], textarea[required]');
		let isValid = true;

		currentStepFields.each(function () {
			if (!this.value.trim()) {
				isValid = false;
				$(this).addClass('is-invalid');
				$(this).on('input change', function tmp() {
					if (this.value.trim()) {
						$(this).removeClass('is-invalid');
						$(this).off('input change', tmp);
					}
				});
			}
		});

		if (!isValid) {
			alert('Please fill in all required (*) fields in this step before proceeding.');
		}

		return isValid;
	}

	$('#educoreNextBtn').on('click', function () {
		if (validateStep(currentStep)) {
			$('#step-' + currentStep + '-tab').addClass('completed');
			if (currentStep < totalSteps) {
				currentStep++;
				updateStepVisibility();
			}
		}
	});

	$('#educorePrevBtn').on('click', function () {
		if (currentStep > 1) {
			currentStep--;
			updateStepVisibility();
		}
	});

	$('#educoreStaffTabs .nav-link').on('click', function () {
		const targetStep = parseInt($(this).data('step'), 10);
		if (targetStep < currentStep || validateStep(currentStep)) {
			currentStep = targetStep;
			updateStepVisibility();
		}
	});

	$('#educoreStaffForm').on('submit', function (e) {
		for (let i = 1; i <= totalSteps; i++) {
			if (!validateStep(i)) {
				e.preventDefault();
				currentStep = i;
				updateStepVisibility();
				return false;
			}
		}
	});
});

/* ==========================================================================
   3. Staff ID Cards Dynamic Staff Fetch & Selection Controls (staff-id-cards.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const idCardsRoot = document.querySelector('.ifs-educore-id-cards-root');
	if (!idCardsRoot || typeof educoreStaffVars === 'undefined') {
		return;
	}

	const ajaxNonce = idCardsRoot.getAttribute('data-staff-id-nonce') || educoreStaffVars.nonce;

	window.ifsEducoreFetchStaffNames = function (staffType) {
		const nameSelect = document.getElementById('staff_name_select');
		if (!nameSelect) return;

		if (!staffType) {
			nameSelect.innerHTML = '<option value="">-- All Persons --</option>';
			nameSelect.disabled = true;
			return;
		}

		nameSelect.disabled = true;
		nameSelect.innerHTML = '<option value="">Loading...</option>';

		const formData = new FormData();
		formData.append('action', 'ifs_educore_get_staff_names_by_type');
		formData.append('security', ajaxNonce);
		formData.append('staff_type', staffType);

		fetch(educoreStaffVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				if (data.success && Array.isArray(data.data)) {
					let options = '<option value="">-- All Persons --</option>';
					data.data.forEach(function (person) {
						const extra = person.index_no ? ' (' + person.index_no + ')' : '';
						options += '<option value="' + person.id + '">' + person.full_name + extra + '</option>';
					});
					nameSelect.innerHTML = options;
					nameSelect.disabled = false;
				} else {
					nameSelect.innerHTML = '<option value="">-- All Persons --</option>';
				}
			})
			.catch(function () {
				nameSelect.innerHTML = '<option value="">-- All Persons --</option>';
			});
	};

	window.ifsEducoreSyncCardPrintState = function (cb) {
		const targetId = cb.getAttribute('data-target');
		const wrapper  = document.getElementById(targetId);
		if (wrapper) {
			if (cb.checked) {
				wrapper.classList.remove('ifs-educore-print-hide');
			} else {
				wrapper.classList.add('ifs-educore-print-hide');
			}
		}
	};

	window.ifsEducoreToggleSelectAll = function () {
		const checkboxes = idCardsRoot.querySelectorAll('.ifs-educore-card-select-cb');
		let allChecked = true;

		checkboxes.forEach(function (cb) {
			if (!cb.checked) allChecked = false;
		});

		checkboxes.forEach(function (cb) {
			cb.checked = !allChecked;
			window.ifsEducoreSyncCardPrintState(cb);
		});
	};
});