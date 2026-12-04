/* ==========================================================================
   1. Student Directory Server-Side Filter, Search, Counts & Class Print (student-list.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const listContainer = document.querySelector('.ifs-educore-dt-container');
	if (!listContainer) {
		return;
	}

	let classSectionMap = {};
	try {
		classSectionMap = JSON.parse(listContainer.getAttribute('data-class-map') || '{}') || {};
	} catch (e) {
		classSectionMap = {};
	}

	const classFilter   = document.getElementById('ifs_educore_class_custom_filter');
	const sectionFilter = document.getElementById('ifs_educore_section_custom_filter');
	const searchInput   = document.getElementById('ifs_educore_client_search');
	const tableBody     = document.getElementById('ifs_educore_table_body');
	const tableWrapper  = document.querySelector('.ifs-educore-table-responsive');
	const tableInfo     = document.getElementById('ifs_educore_table_info');
	const prevBtn       = document.getElementById('ifs_educore_prev_btn');
	const nextBtn       = document.getElementById('ifs_educore_next_btn');
	const printClassBtn = document.getElementById('ifs_educore_print_class_list_btn');

	const boysEl  = document.getElementById('ifs_educore_boys_count');
	const girlsEl = document.getElementById('ifs_educore_girls_count');
	const totalEl = document.getElementById('ifs_educore_total_count');

	let currentPage         = 1;
	let totalPages          = parseInt(listContainer.getAttribute('data-total-pages') || '1', 10) || 1;
	let searchDebounceTimer = null;

	function syncPrintButtonState() {
		if (!printClassBtn || !classFilter) {
			return;
		}
		const hasClass = classFilter.value.trim() !== '';
		printClassBtn.disabled = !hasClass;
	}

	syncPrintButtonState();

	function fetchStudentsAjax(page) {
		if (typeof educoreStudentVars === 'undefined') {
			return;
		}

		currentPage = Math.max(1, parseInt(page, 10) || 1);
		const selectedClass   = classFilter ? classFilter.value.trim() : '';
		const selectedSection = sectionFilter ? sectionFilter.value.trim() : '';
		const searchTerm      = searchInput ? searchInput.value.trim() : '';

		if (tableWrapper) {
			tableWrapper.classList.add('ifs-educore-table-loading');
		}

		const formData = new FormData();
		formData.append('action', 'educore_fetch_students_list');
		formData.append('nonce', educoreStudentVars.nonce);
		formData.append('paged', String(currentPage));
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSection);
		formData.append('search', searchTerm);

		fetch(educoreStudentVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error('Network response was not ok');
				}
				return response.json();
			})
			.then(function (res) {
				if (res && res.success && res.data) {
					if (tableBody && typeof res.data.html === 'string') {
						tableBody.innerHTML = res.data.html;
					}
					if (tableInfo && typeof res.data.info === 'string') {
						tableInfo.textContent = res.data.info;
					}
					totalPages = Math.max(1, parseInt(res.data.total_pages || '1', 10) || 1);
					const totalItems = parseInt(res.data.total || '0', 10) || 0;

					if (prevBtn) {
						prevBtn.disabled = currentPage <= 1;
					}
					if (nextBtn) {
						nextBtn.disabled = currentPage >= totalPages || totalItems === 0;
					}

					if (boysEl && typeof res.data.boys !== 'undefined') {
						boysEl.textContent = String(res.data.boys);
					}
					if (girlsEl && typeof res.data.girls !== 'undefined') {
						girlsEl.textContent = String(res.data.girls);
					}
					if (totalEl && typeof res.data.total_count !== 'undefined') {
						totalEl.textContent = String(res.data.total_count);
					}
				}
			})
			.catch(function (err) {
				console.error('Error fetching students:', err);
			})
			.finally(function () {
				if (tableWrapper) {
					tableWrapper.classList.remove('ifs-educore-table-loading');
				}
			});
	}

	if (printClassBtn && typeof educoreStudentVars !== 'undefined') {
		printClassBtn.addEventListener('click', function () {
			const selectedClass   = classFilter ? classFilter.value.trim() : '';
			const selectedSection = sectionFilter ? sectionFilter.value.trim() : '';

			if (!selectedClass) {
				return;
			}

			const originalHtml = printClassBtn.innerHTML;
			printClassBtn.disabled = true;
			printClassBtn.textContent = 'Preparing Print...';

			const formData = new FormData();
			formData.append('action', 'educore_fetch_students_for_print');
			formData.append('nonce', educoreStudentVars.nonce);
			formData.append('class_name', selectedClass);
			formData.append('section_name', selectedSection);

			fetch(educoreStudentVars.ajax_url, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (res) {
					if (!res.ok) {
						throw new Error('Network response was not ok');
					}
					return res.json();
				})
				.then(function (response) {
					if (response && response.success && response.data && response.data.html) {
						const oldFrame = document.getElementById('ifs_educore_print_iframe');
						if (oldFrame) {
							oldFrame.remove();
						}

						const iframe = document.createElement('iframe');
						iframe.id = 'ifs_educore_print_iframe';
						iframe.style.position = 'fixed';
						iframe.style.right = '0';
						iframe.style.bottom = '0';
						iframe.style.width = '0';
						iframe.style.height = '0';
						iframe.style.border = '0';
						document.body.appendChild(iframe);

						const frameWin = iframe.contentWindow;
						if (!frameWin) {
							return;
						}
						const doc = frameWin.document;
						doc.open();
						doc.write(
							'<!DOCTYPE html><html><head><meta charset="utf-8"><title>Student List Print</title>' +
							'<style>' +
							'body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 15px 20px; }' +
							'.ifs-educore-print-sheet-header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }' +
							'.ifs-educore-print-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }' +
							'.ifs-educore-print-table th, .ifs-educore-print-table td { border: 1px solid #94a3b8; padding: 7px 10px; text-align: left; }' +
							'.ifs-educore-print-table th { background: #f1f5f9; font-weight: bold; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
							'tr { page-break-inside: avoid; }' +
							'</style></head><body>' +
							response.data.html +
							'</body></html>'
						);
						doc.close();

						frameWin.focus();
						setTimeout(function () {
							frameWin.print();
						}, 250);
					}
				})
				.catch(function (err) {
					console.error('Error preparing class print sheet:', err);
				})
				.finally(function () {
					syncPrintButtonState();
					printClassBtn.innerHTML = originalHtml;
				});
		});
	}

	if (classFilter) {
		classFilter.addEventListener('change', function () {
			syncPrintButtonState();

			const selClass = this.value.trim();
			if (sectionFilter) {
				sectionFilter.innerHTML = '';

				if (selClass !== '' && Array.isArray(classSectionMap[selClass]) && classSectionMap[selClass].length > 0) {
					sectionFilter.innerHTML = '<option value="">All Sections</option>';
					classSectionMap[selClass].forEach(function (sec) {
						const opt = document.createElement('option');
						opt.value = sec;
						opt.textContent = sec;
						sectionFilter.appendChild(opt);
					});
					sectionFilter.disabled = false;
				} else if (selClass !== '') {
					sectionFilter.innerHTML = '<option value="">No Sections Available</option>';
					sectionFilter.disabled = true;
				} else {
					sectionFilter.innerHTML = '<option value="">Select Class First</option>';
					sectionFilter.disabled = true;
				}
			}

			fetchStudentsAjax(1);
		});
	}

	if (sectionFilter) {
		sectionFilter.addEventListener('change', function () {
			fetchStudentsAjax(1);
		});
	}

	if (searchInput) {
		searchInput.addEventListener('input', function () {
			clearTimeout(searchDebounceTimer);
			searchDebounceTimer = setTimeout(function () {
				fetchStudentsAjax(1);
			}, 350);
		});
	}

	if (prevBtn) {
		prevBtn.addEventListener('click', function () {
			if (currentPage > 1) {
				fetchStudentsAjax(currentPage - 1);
			}
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function () {
			if (currentPage < totalPages) {
				fetchStudentsAjax(currentPage + 1);
			}
		});
	}
});

/* ==========================================================================
   2. Student Multi-Step Admission & Edit Form (student-add-edit.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const form = document.getElementById('ifs_educore_student_form');
	if (!form) {
		return;
	}

	let currentStep = 1;
	const totalSteps = 5;

	const btnNext   = document.getElementById('ifs_educore_btnNextStep');
	const btnPrev   = document.getElementById('ifs_educore_btnPrevStep');
	const btnSubmit = document.getElementById('ifs_educore_btnSubmitForm');
	const stepNodes = document.querySelectorAll('#ifs_educore_student_stepper .ifs-educore-step-node');

	let classSectionMap = {};
	try {
		classSectionMap = JSON.parse(form.getAttribute('data-class-map') || '{}') || {};
	} catch (e) {
		classSectionMap = {};
	}

	const classSelect         = document.getElementById('ifs_educore_class_select');
	const sectionSelect       = document.getElementById('ifs_educore_section_select');
	const currentSavedSection = form.getAttribute('data-saved-section') || '';

	function updateSections(className, selectedSec) {
		selectedSec = selectedSec || '';
		if (!sectionSelect) {
			return;
		}
		sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';

		if (className && Array.isArray(classSectionMap[className]) && classSectionMap[className].length > 0) {
			classSectionMap[className].forEach(function (sec) {
				const opt = document.createElement('option');
				opt.value = sec;
				opt.textContent = sec;
				if (sec === selectedSec) {
					opt.selected = true;
				}
				sectionSelect.appendChild(opt);
			});
		}
	}

	if (classSelect) {
		classSelect.addEventListener('change', function () {
			updateSections(this.value, '');
		});

		if (classSelect.value) {
			updateSections(classSelect.value, currentSavedSection);
		}
	}

	const photoInput   = document.getElementById('ifs_educore_studentPhotoInput');
	const photoPreview = document.getElementById('ifs_educore_studentPhotoPreview');
	if (photoInput && photoPreview) {
		photoInput.addEventListener('change', function (e) {
			const file = e.target.files && e.target.files[0];
			if (file) {
				const reader = new FileReader();
				reader.onload = function (evt) {
					if (evt.target && typeof evt.target.result === 'string') {
						photoPreview.src = evt.target.result;
					}
				};
				reader.readAsDataURL(file);
			}
		});
	}

	const btnCopy = document.getElementById('ifs_educore_btnCopyAddress');
	if (btnCopy) {
		btnCopy.addEventListener('click', function () {
			const present   = document.getElementById('ifs_educore_present_address');
			const permanent = document.getElementById('ifs_educore_permanent_address');
			if (present && permanent) {
				permanent.value = present.value;
			}
		});
	}

	function renderStep() {
		document.querySelectorAll('.ifs-educore-step-panel').forEach(function (panel) {
			panel.classList.remove('active');
		});

		const activePanel = document.getElementById('ifs_educore_step_' + currentStep);
		if (activePanel) {
			activePanel.classList.add('active');
		}

		stepNodes.forEach(function (node) {
			const stepNum = parseInt(node.getAttribute('data-step'), 10);
			node.classList.remove('active', 'completed');
			if (stepNum === currentStep) {
				node.classList.add('active');
			} else if (stepNum < currentStep) {
				node.classList.add('completed');
			}
		});

		if (btnPrev) {
			btnPrev.style.visibility = currentStep === 1 ? 'hidden' : 'visible';
		}

		if (currentStep === totalSteps) {
			if (btnNext) btnNext.style.display = 'none';
			if (btnSubmit) btnSubmit.style.display = 'inline-flex';
		} else {
			if (btnNext) btnNext.style.display = 'inline-flex';
			if (btnSubmit) btnSubmit.style.display = 'none';
		}
	}

	function validateStep(stepNumber) {
		const activePanel = document.getElementById('ifs_educore_step_' + stepNumber);
		if (!activePanel) {
			return true;
		}

		const requiredFields = activePanel.querySelectorAll('[required]');
		let valid = true;

		requiredFields.forEach(function (field) {
			if (!String(field.value || '').trim()) {
				valid = false;
				field.style.borderColor = '#ef4444';
				field.addEventListener('input', function tmp() {
					if (String(field.value || '').trim()) {
						field.style.borderColor = '#cbd5e1';
						field.removeEventListener('input', tmp);
					}
				});
			}
		});

		if (!valid) {
			alert('Please complete all required (*) fields in this step before proceeding.');
		}
		return valid;
	}

	if (btnNext) {
		btnNext.addEventListener('click', function () {
			if (validateStep(currentStep) && currentStep < totalSteps) {
				currentStep++;
				renderStep();
			}
		});
	}

	if (btnPrev) {
		btnPrev.addEventListener('click', function () {
			if (currentStep > 1) {
				currentStep--;
				renderStep();
			}
		});
	}

	stepNodes.forEach(function (node) {
		node.addEventListener('click', function () {
			const target = parseInt(this.getAttribute('data-step'), 10);
			if (target < currentStep || validateStep(currentStep)) {
				currentStep = target;
				renderStep();
			}
		});
	});

	form.addEventListener('submit', function (e) {
		for (let i = 1; i <= totalSteps; i++) {
			if (!validateStep(i)) {
				e.preventDefault();
				currentStep = i;
				renderStep();
				return false;
			}
		}
	});

	renderStep();
});

/* ==========================================================================
   3. Student Comprehensive Profile Tabs & Print (student-view.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const profileWrapper = document.querySelector('.ifs-educore-profile-wrapper');
	if (!profileWrapper) {
		return;
	}

	const printBtn = document.getElementById('ifs_educore_print_profile_btn');
	if (printBtn) {
		printBtn.addEventListener('click', function () {
			window.print();
		});
	}

	const tabButtons = document.querySelectorAll('.ifs-educore-profile-tabs .nav-link');
	tabButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			const targetTabId = this.getAttribute('data-target');

			document.querySelectorAll('.ifs-educore-tab-content-block').forEach(function (block) {
				block.style.display = 'none';
			});

			tabButtons.forEach(function (b) {
				b.classList.remove('active');
			});

			if (targetTabId) {
				const activeBlock = document.getElementById(targetTabId);
				if (activeBlock) {
					activeBlock.style.display = 'block';
				}
			}
			this.classList.add('active');
		});
	});
});

/* ==========================================================================
   4. Student PVC ID Card Barcode, QR & Print Engine (student-id-card.php)
   ========================================================================== */
function educoreResetSingleCardPrintState() {
	document.body.classList.remove('single-print-active');
	document.querySelectorAll('.target-single-print').forEach(function (el) {
		el.classList.remove('target-single-print');
	});
}

function educorePrintAllCards() {
	educoreResetSingleCardPrintState();
	window.print();
}

function educorePrintSingleCard(cardWrapperId) {
	educoreResetSingleCardPrintState();
	document.body.classList.add('single-print-active');

	const targetWrapper = document.getElementById(cardWrapperId);
	if (targetWrapper) {
		targetWrapper.classList.add('target-single-print');
	}

	window.print();
	educoreResetSingleCardPrintState();
}

function educoreRenderBarcode(svg, text) {
	if (!svg || !text) {
		return;
	}
	const code128Patterns = [
		'212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
		'221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
		'221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
		'212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
		'231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
		'231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
		'314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
		'112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
		'111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
		'214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
		'114131', '311141', '411131', '211412', '211214', '211232', '2331112'
	];
	const values = [104];
	let sum = 104;
	const str = String(text);
	for (let i = 0; i < str.length; i++) {
		let code = str.charCodeAt(i) - 32;
		if (code < 0 || code > 95) {
			code = 0;
		}
		values.push(code);
		sum += code * (i + 1);
	}
	values.push(sum % 103);
	values.push(106);

	let pattern = '';
	values.forEach(function (v) {
		pattern += code128Patterns[v] || '';
	});

	let currentX = 0;
	let svgContent = '';
	for (let j = 0; j < pattern.length; j++) {
		const width = parseInt(pattern[j], 10) || 0;
		if (j % 2 === 0 && width > 0) {
			svgContent += '<rect x="' + currentX + '" y="0" width="' + width + '" height="16" fill="#0f172a" />';
		}
		currentX += width;
	}
	svg.setAttribute('viewBox', '0 0 ' + Math.max(1, currentX) + ' 16');
	svg.setAttribute('preserveAspectRatio', 'none');
	svg.innerHTML = svgContent;
}

function educoreRenderQRCode(container, text) {
	if (!container || !text) {
		return;
	}
	const modules = generateQRMatrix(String(text));
	const size = modules.length;
	let svg = '<svg width="18" height="18" viewBox="0 0 ' + size + ' ' + size + '" xmlns="http://www.w3.org/2000/svg" style="display:block;">';
	svg += '<rect width="' + size + '" height="' + size + '" fill="#ffffff"/>';
	for (let r = 0; r < size; r++) {
		for (let c = 0; c < size; c++) {
			if (modules[r][c]) {
				svg += '<rect x="' + c + '" y="' + r + '" width="1" height="1" fill="#0f172a"/>';
			}
		}
	}
	svg += '</svg>';
	container.innerHTML = svg;
}

function generateQRMatrix(text) {
	const size = 25;
	const matrix = [];
	const reserved = [];
	for (let i = 0; i < size; i++) {
		matrix[i] = new Array(size).fill(false);
		reserved[i] = new Array(size).fill(false);
	}

	function setModule(r, c, val, markReserved) {
		if (r >= 0 && r < size && c >= 0 && c < size) {
			matrix[r][c] = Boolean(val);
			if (markReserved) {
				reserved[r][c] = true;
			}
		}
	}

	function drawFinder(startX, startY) {
		for (let r = -1; r <= 7; r++) {
			for (let c = -1; c <= 7; c++) {
				const row = startX + r;
				const col = startY + c;
				if (row >= 0 && row < size && col >= 0 && col < size) {
					const isDark =
						(r >= 0 && r <= 6 && (c === 0 || c === 6)) ||
						(c >= 0 && c <= 6 && (r === 0 || r === 6)) ||
						(r >= 2 && r <= 4 && c >= 2 && c <= 4);
					setModule(row, col, isDark, true);
				}
			}
		}
	}

	drawFinder(0, 0);
	drawFinder(0, size - 7);
	drawFinder(size - 7, 0);

	const alignX = 18;
	const alignY = 18;
	for (let r = -2; r <= 2; r++) {
		for (let c = -2; c <= 2; c++) {
			const isDark = Math.abs(r) === 2 || Math.abs(c) === 2 || (r === 0 && c === 0);
			setModule(alignX + r, alignY + c, isDark, true);
		}
	}

	for (let t = 8; t < size - 8; t++) {
		const dark = t % 2 === 0;
		setModule(6, t, dark, true);
		setModule(t, 6, dark, true);
	}

	// Dark module (4*2 + 9, 8) = (17, 8)
	setModule(17, 8, true, true);

	// Reserve format information strips without overwriting dark bits
	for (let f = 0; f < 9; f++) {
		if (f !== 6) {
			reserved[8][f] = true;
			reserved[f][8] = true;
		}
	}
	for (let f2 = 0; f2 < 8; f2++) {
		reserved[8][size - 1 - f2] = true;
		reserved[size - 1 - f2][8] = true;
	}

	const bits = [];
	for (let k = 0; k < text.length; k++) {
		const charCode = text.charCodeAt(k);
		for (let b = 7; b >= 0; b--) {
			bits.push((charCode >> b) & 1);
		}
	}

	let bitIndex = 0;
	for (let right = size - 1; right > 0; right -= 2) {
		if (right === 6) {
			right--;
		}
		for (let vert = 0; vert < size; vert++) {
			for (let step = 0; step < 2; step++) {
				const col = right - step;
				const row = vert;
				if (!reserved[row][col]) {
					const bit = bitIndex < bits.length ? bits[bitIndex++] : 0;
					matrix[row][col] = ((bit ^ ((row + col) % 2 === 0 ? 1 : 0)) === 1);
				}
			}
		}
	}

	return matrix;
}

document.addEventListener('DOMContentLoaded', function () {
	const idEngineRoot = document.querySelector('.ifs-educore-id-engine-root');
	if (!idEngineRoot) {
		return;
	}

	let classSectionsMap = {};
	try {
		classSectionsMap = JSON.parse(idEngineRoot.getAttribute('data-class-map') || '{}') || {};
	} catch (e) {
		classSectionsMap = {};
	}

	const classSelect     = document.getElementById('ifs_educore_class_select');
	const sectionSelect   = document.getElementById('ifs_educore_section_select');
	const studentSelect   = document.getElementById('ifs_educore_student_select');
	const initialSection  = idEngineRoot.getAttribute('data-selected-section') || '';

	function updateSections(preferredSec) {
		if (!classSelect || !sectionSelect) {
			return;
		}
		const selectedClass = classSelect.value;
		const targetSec     = typeof preferredSec === 'string' ? preferredSec : '';
		sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';

		if (selectedClass && Array.isArray(classSectionsMap[selectedClass])) {
			classSectionsMap[selectedClass].forEach(function (sec) {
				const option = document.createElement('option');
				option.value = sec;
				option.textContent = sec;
				if (targetSec && sec === targetSec) {
					option.selected = true;
				}
				sectionSelect.appendChild(option);
			});
		}
	}

	function reloadStudentsDropdown() {
		if (!classSelect || !sectionSelect || !studentSelect || typeof educoreStudentVars === 'undefined') {
			return;
		}
		const selectedClass = classSelect.value;
		const selectedSec   = sectionSelect.value;

		if (!selectedClass) {
			studentSelect.innerHTML = '<option value="0">-- All Students in Section --</option>';
			return;
		}

		const formData = new FormData();
		formData.append('action', 'ifs_educore_get_students_for_id_card');
		formData.append('security', educoreStudentVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSec);

		fetch(educoreStudentVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error('Network response was not ok');
				}
				return res.json();
			})
			.then(function (response) {
				studentSelect.innerHTML = '';
				const defaultOpt = document.createElement('option');
				defaultOpt.value = '0';
				defaultOpt.textContent = '-- All Students in Section --';
				studentSelect.appendChild(defaultOpt);

				if (response && response.success && Array.isArray(response.data) && response.data.length > 0) {
					response.data.forEach(function (st) {
						const uid = String(st.student_id || '').toUpperCase();
						const opt = document.createElement('option');
						opt.value = st.id;
						opt.textContent = '[Roll ' + st.roll_no + '] ' + st.full_name + ' (' + uid + ')';
						studentSelect.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error loading students for ID card:', err);
			});
	}

	if (classSelect) {
		classSelect.addEventListener('change', function () {
			updateSections('');
			reloadStudentsDropdown();
		});
		updateSections(initialSection);
	}

	if (sectionSelect) {
		sectionSelect.addEventListener('change', function () {
			reloadStudentsDropdown();
		});
	}

	document.querySelectorAll('.ifs-educore-barcode-svg').forEach(function (el) {
		const val = el.getAttribute('data-barcode');
		if (val) {
			educoreRenderBarcode(el, val);
		}
	});

	document.querySelectorAll('.ifs-educore-qrcode-box').forEach(function (el) {
		const url = el.getAttribute('data-qrcode');
		if (url) {
			educoreRenderQRCode(el, url);
		}
	});
});

/* ==========================================================================
   5. Admit Card Dynamic Selectors & Print Engine (student-admit-card.php)
   ========================================================================== */
function educorePrintSingleAdmitCard(cardId) {
	const targetCard = document.getElementById(cardId);
	if (!targetCard) {
		return;
	}

	document.body.classList.add('printing-single-card');
	targetCard.classList.add('target-single-print');

	window.print();

	document.body.classList.remove('printing-single-card');
	targetCard.classList.remove('target-single-print');
}

document.addEventListener('DOMContentLoaded', function () {
	const admitRoot = document.querySelector('.ifs-educore-admit-engine-root');
	if (!admitRoot || typeof educoreStudentVars === 'undefined') {
		return;
	}

	const classSelect   = document.getElementById('ifs_educore_admit_class_select');
	const sectionSelect = document.getElementById('ifs_educore_admit_section_select');
	const studentSelect = document.getElementById('ifs_educore_admit_student_select');

	function reloadAdmitStudentsDropdown() {
		if (!classSelect || !sectionSelect || !studentSelect) {
			return;
		}
		const selectedClass   = classSelect.value;
		const selectedSection = sectionSelect.value;

		if (!selectedClass) {
			studentSelect.innerHTML = '<option value="0">-- All Students in Section --</option>';
			return;
		}

		const formData = new FormData();
		formData.append('action', 'ifs_educore_get_students_by_class_admit');
		formData.append('security', educoreStudentVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSection);

		fetch(educoreStudentVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error('Network response was not ok');
				}
				return res.json();
			})
			.then(function (response) {
				studentSelect.innerHTML = '<option value="0">-- All Students in Section --</option>';

				if (response && response.success && Array.isArray(response.data) && response.data.length > 0) {
					response.data.forEach(function (st) {
						const uid       = String(st.student_id || '').toUpperCase();
						const labelText = '[Roll ' + st.roll_no + '] ' + st.full_name + ' (' + uid + ')';
						const opt       = document.createElement('option');
						opt.value       = st.id;
						opt.textContent = labelText;
						studentSelect.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error loading students for admit card:', err);
			});
	}

	if (classSelect) {
		classSelect.addEventListener('change', function () {
			const selectedClass = this.value;
			if (!sectionSelect || !studentSelect) {
				return;
			}

			sectionSelect.innerHTML = '<option value="">-- Loading Sections... --</option>';
			studentSelect.innerHTML = '<option value="0">-- All Students in Section --</option>';

			if (!selectedClass) {
				sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
				return;
			}

			const formData = new FormData();
			formData.append('action', 'ifs_educore_get_sections_by_class_admit');
			formData.append('security', educoreStudentVars.nonce);
			formData.append('class_name', selectedClass);

			fetch(educoreStudentVars.ajax_url, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (res) {
					if (!res.ok) {
						throw new Error('Network response was not ok');
					}
					return res.json();
				})
				.then(function (response) {
					sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';

					if (response && response.success && Array.isArray(response.data) && response.data.length > 0) {
						response.data.forEach(function (sec) {
							const opt = document.createElement('option');
							opt.value = sec;
							opt.textContent = sec;
							sectionSelect.appendChild(opt);
						});
					}
					reloadAdmitStudentsDropdown();
				})
				.catch(function (err) {
					console.error('Error loading sections for admit card:', err);
					sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
				});
		});
	}

	if (sectionSelect) {
		sectionSelect.addEventListener('change', function () {
			reloadAdmitStudentsDropdown();
		});
	}
});

/* ==========================================================================
   6. Certificate & TC Filter Chaining Engine (student-certificate.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const certRoot      = document.querySelector('.ifs-educore-cert-root');
	const classSelect   = document.getElementById('cert_class');
	const sectionSelect = document.getElementById('cert_section');
	const studentSelect = document.getElementById('cert_student');

	if (!certRoot || !classSelect || !sectionSelect || !studentSelect) {
		return;
	}

	let classSectionMap = {};
	try {
		classSectionMap = JSON.parse(certRoot.getAttribute('data-class-map') || '{}') || {};
	} catch (e) {
		classSectionMap = {};
	}

	function fetchFilteredStudents() {
		if (typeof educoreStudentVars === 'undefined') {
			return;
		}

		const selectedClass   = classSelect.value;
		const selectedSection = sectionSelect.value;

		const formData = new FormData();
		formData.append('action', 'educore_get_students_for_certificate');
		formData.append('security', educoreStudentVars.nonce);
		formData.append('class_name', selectedClass);
		formData.append('section_name', selectedSection);

		fetch(educoreStudentVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error('Network response was not ok');
				}
				return res.json();
			})
			.then(function (response) {
				studentSelect.innerHTML = '<option value="">-- Choose Student --</option>';
				if (response && response.success && Array.isArray(response.data)) {
					response.data.forEach(function (s) {
						const opt = document.createElement('option');
						opt.value = s.id;
						opt.textContent = '[Roll: ' + s.roll_no + '] ' + s.full_name + ' (' + String(s.student_id || '').toUpperCase() + ' - ' + s.class_name + ')';
						studentSelect.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error filtering certificate students:', err);
			});
	}

	function updateSections() {
		const selectedClass = classSelect.value;
		sectionSelect.innerHTML = '';

		if (selectedClass && Array.isArray(classSectionMap[selectedClass]) && classSectionMap[selectedClass].length > 0) {
			sectionSelect.innerHTML = '<option value="">-- All Sections --</option>';
			classSectionMap[selectedClass].forEach(function (sec) {
				const opt = document.createElement('option');
				opt.value = sec;
				opt.textContent = sec;
				sectionSelect.appendChild(opt);
			});
			sectionSelect.disabled = false;
		} else if (selectedClass) {
			sectionSelect.innerHTML = '<option value="">No Sections Available</option>';
			sectionSelect.disabled = true;
		} else {
			sectionSelect.innerHTML = '<option value="">Select Class First</option>';
			sectionSelect.disabled = true;
		}

		fetchFilteredStudents();
	}

	classSelect.addEventListener('change', updateSections);
	sectionSelect.addEventListener('change', fetchFilteredStudents);
});

/* ==========================================================================
   7. Student Promotion & Merit Roll Auto-Assignment (student-promotion.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const promoRoot = document.querySelector('.ifs-educore-promotion-root');
	if (!promoRoot || typeof educoreStudentVars === 'undefined') {
		return;
	}

	function fetchPromotionSections(className, targetDropdown, defaultLabel) {
		if (!targetDropdown) {
			return;
		}
		targetDropdown.innerHTML = '<option value="">-- Loading... --</option>';

		if (!className) {
			targetDropdown.innerHTML = '<option value="">' + defaultLabel + '</option>';
			return;
		}

		const formData = new FormData();
		formData.append('action', 'ifs_educore_get_target_sections_promotion');
		formData.append('security', educoreStudentVars.nonce);
		formData.append('class_name', className);

		fetch(educoreStudentVars.ajax_url, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error('Network response was not ok');
				}
				return res.json();
			})
			.then(function (response) {
				targetDropdown.innerHTML = '';
				const defaultOpt = document.createElement('option');
				defaultOpt.value = '';
				defaultOpt.textContent = defaultLabel;
				targetDropdown.appendChild(defaultOpt);

				if (response && response.success && Array.isArray(response.data) && response.data.length > 0) {
					response.data.forEach(function (sec) {
						const opt = document.createElement('option');
						opt.value = sec;
						opt.textContent = sec;
						targetDropdown.appendChild(opt);
					});
				}
			})
			.catch(function (err) {
				console.error('Error loading promotion sections:', err);
				targetDropdown.innerHTML = '<option value="">' + defaultLabel + '</option>';
			});
	}

	const sourceClassSelect   = document.getElementById('ifs_educore_source_class_select');
	const sourceSectionSelect = document.getElementById('ifs_educore_source_section_select');
	if (sourceClassSelect && sourceSectionSelect) {
		sourceClassSelect.addEventListener('change', function () {
			fetchPromotionSections(this.value, sourceSectionSelect, '-- All Sections --');
		});
	}

	const checkAll = document.getElementById('ifs_educore_check_all_promoted');
	if (checkAll) {
		checkAll.addEventListener('change', function () {
			document.querySelectorAll('.st-promote-check').forEach(function (cb) {
				cb.checked = checkAll.checked;
			});
		});
	}

	const autoRollBtn = document.getElementById('ifs_educore_btn_autofill_rolls');
	if (autoRollBtn) {
		autoRollBtn.addEventListener('click', function () {
			let rankCounter = 1;
			document.querySelectorAll('#ifs_educore_promotion_table tbody tr.row-passed').forEach(function (row) {
				const rollInp = row.querySelector('.st-new-roll');
				const cb      = row.querySelector('.st-promote-check');
				if (rollInp && cb && cb.checked) {
					rollInp.value = rankCounter++;
				}
			});
		});
	}

	const targetClassDropdown   = document.getElementById('ifs_educore_target_class_dropdown');
	const targetSectionDropdown = document.getElementById('ifs_educore_bulk_target_section');

	if (targetClassDropdown && targetSectionDropdown) {
		targetClassDropdown.addEventListener('change', function () {
			fetchPromotionSections(this.value, targetSectionDropdown, '-- Apply Bulk Section --');
		});

		targetSectionDropdown.addEventListener('change', function () {
			const chosenSec = this.value;
			if (chosenSec) {
				document.querySelectorAll('.st-new-section').forEach(function (inp) {
					inp.value = chosenSec;
				});
			}
		});
	}
});