/* ==========================================================================
   1. Examinations DataTable Initialization (exam-list.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	if (typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	if ($.fn.DataTable && $('.educore-datatable').length > 0) {
		$('.educore-datatable').DataTable({
			pageLength: 15,
			ordering: false,
			responsive: true,
			language: {
				search: 'Search Schemes:',
				lengthMenu: 'Show _MENU_ entries'
			}
		});
	}
});

/* ==========================================================================
   2. Exam Scheme Form, Term Repeater & Working Days Engine (exam-add-edit.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const examCard = document.querySelector('.ifs-educore-exam-card');
	if (!examCard) {
		return;
	}

	const grid               = document.getElementById('classGridContainer');
	const toggleBtn          = document.getElementById('btnToggleAllClasses');
	const searchInput        = document.getElementById('classSearchInput');
	const countBadge         = document.getElementById('selectedClassCountBadge');
	const form               = document.getElementById('educoreExamForm');
	const includeAttCheckbox = document.getElementById('includeAttendanceCheckbox');
	const attSettingsCard    = document.getElementById('attendanceSettingsCard');
	const attFieldsWrapper   = document.getElementById('attendanceFieldsWrapper');

	const enableTermCheckbox  = document.getElementById('enableTermContribCheckbox');
	const termContribCard     = document.getElementById('termContribCard');
	const termFieldsWrapper   = document.getElementById('termContribFieldsWrapper');
	const termRepeaterContainer = document.getElementById('termRepeaterContainer');
	const btnAddTermRow       = document.getElementById('btnAddTermRow');
	const termRowTemplate     = document.getElementById('termRowTemplate');
	const displayCurrentWeight = document.getElementById('displayCurrentExamWeight');

	function calculateSubtractedExamWeight() {
		if (!displayCurrentWeight) return;
		let repeaterSum = 0;

		if (enableTermCheckbox && enableTermCheckbox.checked) {
			examCard.querySelectorAll('.term-weight-input').forEach(function (inp) {
				repeaterSum += parseFloat(inp.value) || 0;
			});
		}

		const currentExamWeight = 100 - repeaterSum;
		displayCurrentWeight.textContent = currentExamWeight.toFixed(2);
		displayCurrentWeight.style.color = currentExamWeight >= 0 && currentExamWeight <= 100 ? '#047857' : '#dc2626';
	}

	examCard.addEventListener('input', function (e) {
		if (e.target.classList.contains('term-weight-input')) {
			calculateSubtractedExamWeight();
		}
	});

	if (enableTermCheckbox) {
		enableTermCheckbox.addEventListener('change', function () {
			if (this.checked) {
				termContribCard.classList.remove('is-disabled');
				termFieldsWrapper.style.display = 'block';
			} else {
				termContribCard.classList.add('is-disabled');
				termFieldsWrapper.style.display = 'none';
			}
			calculateSubtractedExamWeight();
		});
	}

	if (btnAddTermRow && termRepeaterContainer && termRowTemplate) {
		btnAddTermRow.addEventListener('click', function () {
			const tempDiv = document.createElement('div');
			tempDiv.innerHTML = termRowTemplate.innerHTML.trim();
			const newRow = tempDiv.firstChild;
			if (newRow) {
				termRepeaterContainer.appendChild(newRow);
				calculateSubtractedExamWeight();
			}
		});
	}

	examCard.addEventListener('click', function (e) {
		if (e.target.closest('.btn-remove-term-row')) {
			const row = e.target.closest('.ifs-term-repeater-row');
			if (row) {
				row.remove();
				calculateSubtractedExamWeight();
			}
		}
	});

	calculateSubtractedExamWeight();

	const attStartInput      = document.getElementById('att_start_date');
	const attEndInput        = document.getElementById('att_end_date');
	const displayDaysSpan    = document.getElementById('displayWorkingDaysCount');
	const hiddenDaysInput    = document.getElementById('total_working_days_hidden');
	const minPctInput        = document.getElementById('min_attendance_pct_input');
	const displayMinDaysSpan = document.getElementById('displayMinDaysRequired');

	function calculateLiveWorkingDays() {
		if (!attStartInput || !attEndInput || !displayDaysSpan) return;
		let startVal = attStartInput.value;
		let endVal   = attEndInput.value;
		if (!startVal || !endVal) return;

		if (startVal.indexOf('/') !== -1) {
			const p1 = startVal.split('/');
			startVal = p1[2] + '-' + p1[0] + '-' + p1[1];
		}
		if (endVal.indexOf('/') !== -1) {
			const p2 = endVal.split('/');
			endVal = p2[2] + '-' + p2[0] + '-' + p2[1];
		}

		const d1 = new Date(startVal);
		const d2 = new Date(endVal);
		if (isNaN(d1) || isNaN(d2) || d1 > d2) return;

		let count = 0;
		const cur = new Date(d1.getTime());
		while (cur <= d2) {
			if (cur.getDay() !== 5) {
				count++;
			}
			cur.setDate(cur.getDate() + 1);
		}

		displayDaysSpan.textContent = count;
		if (hiddenDaysInput) {
			hiddenDaysInput.value = count;
		}

		if (minPctInput && displayMinDaysSpan) {
			const pct          = parseFloat(minPctInput.value) || 0;
			const requiredDays = Math.ceil((count * pct) / 100);
			displayMinDaysSpan.textContent = requiredDays;
		}
	}

	if (attStartInput && attEndInput) {
		attStartInput.addEventListener('change', calculateLiveWorkingDays);
		attEndInput.addEventListener('change', calculateLiveWorkingDays);
		calculateLiveWorkingDays();
	}

	if (minPctInput) {
		minPctInput.addEventListener('input', calculateLiveWorkingDays);
	}

	if (includeAttCheckbox) {
		includeAttCheckbox.addEventListener('change', function () {
			if (this.checked) {
				attSettingsCard.classList.remove('is-disabled');
				attFieldsWrapper.style.display = 'block';
			} else {
				attSettingsCard.classList.add('is-disabled');
				attFieldsWrapper.style.display = 'none';
			}
		});
	}

	function syncClassSubjectBoxes() {
		if (!grid) return;
		const checkedClasses = [];
		grid.querySelectorAll('.cb-class:checked').forEach(function (cb) {
			checkedClasses.push(cb.value);
		});

		examCard.querySelectorAll('.ifs-class-subject-box').forEach(function (box) {
			const cName = box.getAttribute('data-class-box');
			box.style.display = checkedClasses.indexOf(cName) !== -1 ? 'block' : 'none';
		});
	}

	function updateSelectionState() {
		if (!grid || !countBadge) return;
		const allCheckboxes     = grid.querySelectorAll('.cb-class');
		const checkedCheckboxes = grid.querySelectorAll('.cb-class:checked');
		const count             = checkedCheckboxes.length;

		countBadge.textContent = count + ' Selected';
		if (count > 0) {
			countBadge.classList.add('has-selected');
		} else {
			countBadge.classList.remove('has-selected');
		}

		allCheckboxes.forEach(function (cb) {
			const card = cb.closest('.ifs-class-card');
			if (card) {
				if (cb.checked) {
					card.classList.add('is-active');
				} else {
					card.classList.remove('is-active');
				}
			}
		});

		if (toggleBtn) {
			const visibleCheckboxes = grid.querySelectorAll('.ifs-class-card:not([style*="display: none"]) .cb-class');
			const visibleChecked    = grid.querySelectorAll('.ifs-class-card:not([style*="display: none"]) .cb-class:checked');
			const allVisibleChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.length === visibleChecked.length;
			toggleBtn.textContent = allVisibleChecked ? 'Deselect All' : 'Select All';
		}

		syncClassSubjectBoxes();
	}

	if (searchInput && grid) {
		searchInput.addEventListener('input', function () {
			const q     = this.value.toLowerCase().trim();
			const cards = grid.querySelectorAll('.ifs-class-card');
			cards.forEach(function (card) {
				const text = card.getAttribute('data-class-text') || '';
				card.style.display = !q || text.indexOf(q) !== -1 ? 'flex' : 'none';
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
			const visibleCheckboxes = grid.querySelectorAll('.ifs-class-card:not([style*="display: none"]) .cb-class');
			const visibleChecked    = grid.querySelectorAll('.ifs-class-card:not([style*="display: none"]) .cb-class:checked');
			const shouldCheckAll    = visibleCheckboxes.length !== visibleChecked.length;

			visibleCheckboxes.forEach(function (cb) {
				cb.checked = shouldCheckAll;
			});
			updateSelectionState();
		});
	}

	examCard.querySelectorAll('.cb-sub-choice').forEach(function (cb) {
		cb.addEventListener('change', function () {
			const chip = this.closest('.ifs-subject-chip');
			if (chip) {
				if (this.checked) {
					chip.classList.add('is-active');
				} else {
					chip.classList.remove('is-active');
				}
			}
		});
	});

	examCard.querySelectorAll('.btn-toggle-class-subjects').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const cTarget = this.getAttribute('data-class-target');
			const box     = examCard.querySelector('.ifs-class-subject-box[data-class-box="' + cTarget + '"]');
			if (!box) return;

			const subCbs     = box.querySelectorAll('.cb-sub-choice');
			let allChecked   = true;
			subCbs.forEach(function (c) {
				if (!c.checked) allChecked = false;
			});

			subCbs.forEach(function (c) {
				c.checked = !allChecked;
				const chip = c.closest('.ifs-subject-chip');
				if (chip) {
					if (!allChecked) chip.classList.add('is-active');
					else chip.classList.remove('is-active');
				}
			});

			this.textContent = allChecked ? 'Select All Subjects' : 'Deselect All Subjects';
		});
	});

	if (form) {
		form.addEventListener('submit', function (e) {
			const checkedClasses = form.querySelectorAll('input[name="class_name[]"]:checked');
			if (checkedClasses.length === 0) {
				e.preventDefault();
				alert('Please select at least one class.');
			}
		});
	}

	updateSelectionState();
});

/* ==========================================================================
   3. NCTB Question Paper Builder, Live A4 Preview & Bank AJAX (exam-questions.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const qpRoot = document.querySelector('.ifs-educore-qp-root');
	if (!qpRoot || typeof educoreExamsVars === 'undefined') {
		return;
	}

	const ajaxNonce = qpRoot.getAttribute('data-qp-nonce') || educoreExamsVars.nonce;
	const bnDigits  = { '0': '০', '1': '১', '2': '২', '3': '৩', '4': '৪', '5': '৫', '6': '৬', '7': '৭', '8': '৮', '9': '৯' };

	function toBn(num) {
		if (num === null || num === undefined) return '';
		return String(num).replace(/[0-9]/g, function (d) {
			return bnDigits[d] || d;
		});
	}

	const classSelect   = document.getElementById('inp_class_name');
	const subDropdown   = document.getElementById('inp_subject_dropdown');
	const subNameHidden = document.getElementById('inp_subject_name');
	const codeInput     = document.getElementById('inp_subject_code');
	const marksInput    = document.getElementById('inp_total_marks');
	const qTypeHidden   = document.getElementById('inp_question_type');
	const cqContainer   = document.getElementById('cq-repeater-container');
	const mcqContainer  = document.getElementById('mcq-repeater-container');
	const qpForm        = document.getElementById('dptQuestionForm');

	let loadedSubjectsMap = {};

	const typeTabs = qpRoot.querySelectorAll('.ifs-segmented-opt');
	typeTabs.forEach(function (tab) {
		tab.addEventListener('click', function () {
			typeTabs.forEach(function (t) {
				t.classList.remove('is-active');
			});
			this.classList.add('is-active');

			const chosenType = this.getAttribute('data-type');
			qTypeHidden.value = chosenType;

			const cqBox  = document.getElementById('section_cq_builder');
			const mcqBox = document.getElementById('section_mcq_builder');

			if (chosenType === 'MCQ') {
				cqBox.style.display  = 'none';
				mcqBox.style.display = 'block';
				document.getElementById('inp_instructions').value = '[দ্রষ্টব্য: সকল প্রশ্নের উত্তর দিতে হবে। ডান পাশের সংখ্যা প্রশ্নের পূর্ণমান জ্ঞাপক।]';
				document.getElementById('inp_exam_duration').value = '৩০ মিনিট';
			} else {
				cqBox.style.display  = 'block';
				mcqBox.style.display = 'none';
				document.getElementById('inp_instructions').value = '[দ্রষ্টব্য: ডান পাশের সংখ্যা প্রশ্নের পূর্ণমান জ্ঞাপক। প্রদত্ত উদ্দীপকগুলো মনোযোগ সহকারে পড়ে সংশ্লিষ্ট প্রশ্নের উত্তর দাও।]';
				document.getElementById('inp_exam_duration').value = '২ ঘণ্টা ৩০ মিনিট';
			}

			const activeSub = subNameHidden.value;
			if (activeSub && loadedSubjectsMap[activeSub]) {
				const subObj = loadedSubjectsMap[activeSub];
				marksInput.value = chosenType === 'MCQ' ? (subObj.mcq_marks || 30) : (subObj.cq_marks || 70);
			}

			updateLivePreview();
		});
	});

	if (classSelect && subDropdown) {
		classSelect.addEventListener('change', function () {
			const selectedClass = this.value;
			subDropdown.innerHTML = '<option value="">-- Loading Subjects... --</option>';

			if (!selectedClass) {
				subDropdown.innerHTML = '<option value="">-- Select Class First --</option>';
				return;
			}

			const formData = new FormData();
			formData.append('action', 'ifs_educore_get_subjects_for_qp');
			formData.append('security', ajaxNonce);
			formData.append('class_name', selectedClass);

			fetch(educoreExamsVars.ajax_url, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (response) {
					if (response.success && Array.isArray(response.data) && response.data.length > 0) {
						loadedSubjectsMap = {};
						let opts = '<option value="">-- Select Subject --</option>';
						response.data.forEach(function (sub) {
							loadedSubjectsMap[sub.subject_name] = sub;
							const codeTxt = sub.subject_code ? ' (' + sub.subject_code + ')' : '';
							opts += '<option value="' + sub.subject_name + '">' + sub.subject_name + codeTxt + '</option>';
						});
						subDropdown.innerHTML = opts;
					} else {
						subDropdown.innerHTML = '<option value="">No subjects found for this class</option>';
					}
				});
		});
	}

	if (subDropdown) {
		subDropdown.addEventListener('change', function () {
			const subName = this.value;
			subNameHidden.value = subName;

			if (subName && loadedSubjectsMap[subName]) {
				const subObj = loadedSubjectsMap[subName];
				if (codeInput) codeInput.value = subObj.subject_code || '';

				const currentType = qTypeHidden.value;
				if (currentType === 'CQ') {
					marksInput.value = parseFloat(subObj.cq_marks) > 0 ? subObj.cq_marks : (subObj.total_marks || 70);
				} else {
					marksInput.value = parseFloat(subObj.mcq_marks) > 0 ? subObj.mcq_marks : 30;
				}
			}
			updateLivePreview();
		});
	}

	function createCQCard(data, num) {
		data = data || {};
		num  = num || 1;
		const div = document.createElement('div');
		div.className = 'ifs-educore-q-card cq-item';
		div.innerHTML =
			'<div class="ifs-educore-q-card-header">' +
			'<strong class="cq-item-num" style="color:#00523c; font-size:13.5px;">Question No. ' + toBn(num) + '</strong>' +
			'<div style="display:flex; align-items:center; gap:8px;">' +
			'<input type="text" name="cq_section[]" class="ifs-educore-input cq-inp-sec" style="width:130px; height:28px; font-size:12px;" placeholder="Section (e.g. ক-বিভাগ)" value="' + (data.section || '') + '">' +
			'<button type="button" class="btn-remove-cq" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; border-radius:5px; padding:3px 8px; cursor:pointer; font-weight:800;">&times;</button>' +
			'</div>' +
			'</div>' +
			'<div>' +
			'<div style="margin-bottom:8px;">' +
			'<textarea name="cq_stem[]" class="ifs-educore-textarea cq-inp-stem" rows="2" style="width:100%; font-size:13px;" placeholder="Write the stimulus / stem text here...">' + (data.stem || '') + '</textarea>' +
			'</div>' +
			'<div class="ifs-educore-image-attach-box" style="margin-bottom:8px; display:flex; align-items:center; gap:8px;">' +
			'<img src="' + (data.image || '') + '" class="cq-img-preview" alt="Diagram" style="max-height:40px; border:1px solid #cbd5e1; border-radius:4px; ' + (data.image ? 'display:block;' : 'display:none;') + '">' +
			'<input type="hidden" name="cq_image_url[]" class="cq-inp-img-url" value="' + (data.image || '') + '">' +
			'<button type="button" class="btn-choose-diagram" style="background:#f1f5f9; border:1px solid #cbd5e1; padding:4px 10px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">Attach Diagram</button>' +
			'<button type="button" class="btn-remove-diagram" style="background:#fee2e2; color:#dc2626; border:none; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:700; cursor:pointer; ' + (data.image ? 'display:inline-flex;' : 'display:none;') + '">Remove</button>' +
			'</div>' +
			'<div class="ifs-sub-q-builder-grid">' +
			'<div class="ifs-sub-q-row-item"><input type="text" name="cq_a[]" class="ifs-educore-input cq-inp-a" placeholder="ক. জ্ঞানমূলক প্রশ্ন লিখুন" value="' + (data.a || '') + '" style="flex:1; height:32px;"><input type="number" step="0.5" name="cq_mark_a[]" class="ifs-educore-input cq-mark-a" value="' + (data.mark_a || 1) + '" style="width:50px; height:32px; font-weight:800; text-align:center;"></div>' +
			'<div class="ifs-sub-q-row-item"><input type="text" name="cq_b[]" class="ifs-educore-input cq-inp-b" placeholder="খ. অনুধাবনমূলক প্রশ্ন লিখুন" value="' + (data.b || '') + '" style="flex:1; height:32px;"><input type="number" step="0.5" name="cq_mark_b[]" class="ifs-educore-input cq-mark-b" value="' + (data.mark_b || 2) + '" style="width:50px; height:32px; font-weight:800; text-align:center;"></div>' +
			'<div class="ifs-sub-q-row-item"><input type="text" name="cq_c[]" class="ifs-educore-input cq-inp-c" placeholder="গ. প্রয়োগমূলক প্রশ্ন লিখুন" value="' + (data.c || '') + '" style="flex:1; height:32px;"><input type="number" step="0.5" name="cq_mark_c[]" class="ifs-educore-input cq-mark-c" value="' + (data.mark_c || 3) + '" style="width:50px; height:32px; font-weight:800; text-align:center;"></div>' +
			'<div class="ifs-sub-q-row-item"><input type="text" name="cq_d[]" class="ifs-educore-input cq-inp-d" placeholder="ঘ. উচ্চতর দক্ষতামূলক প্রশ্ন লিখুন" value="' + (data.d || '') + '" style="flex:1; height:32px;"><input type="number" step="0.5" name="cq_mark_d[]" class="ifs-educore-input cq-mark-d" value="' + (data.mark_d || 4) + '" style="width:50px; height:32px; font-weight:800; text-align:center;"></div>' +
			'</div>' +
			'</div>';
		return div;
	}

	function createMCQCard(data, num) {
		data = data || {};
		num  = num || 1;
		const currentCols = parseInt(data.columns, 10) || 2;
		const div = document.createElement('div');
		div.className = 'ifs-educore-q-card mcq-item';
		div.innerHTML =
			'<div class="ifs-educore-q-card-header">' +
			'<strong class="mcq-item-num" style="color:#00523c; font-size:13.5px;">MCQ ' + toBn(num) + '</strong>' +
			'<div style="display:flex; align-items:center; gap:8px;">' +
			'<select name="mcq_columns[]" class="mcq-inp-cols" style="height:26px; font-size:11.5px; border:1px solid #cbd5e1; border-radius:4px;">' +
			'<option value="1" ' + (currentCols === 1 ? 'selected' : '') + '>১ কলাম</option>' +
			'<option value="2" ' + (currentCols === 2 ? 'selected' : '') + '>২ কলাম</option>' +
			'<option value="4" ' + (currentCols === 4 ? 'selected' : '') + '>৪ কলাম</option>' +
			'</select>' +
			'<select name="mcq_answer[]" class="mcq-inp-ans" style="height:26px; font-size:11.5px; border:1px solid #cbd5e1; border-radius:4px; font-weight:700; color:#00523c;">' +
			'<option value="opt1" ' + (data.ans === 'opt1' ? 'selected' : '') + '>উ: (ক)</option>' +
			'<option value="opt2" ' + (data.ans === 'opt2' ? 'selected' : '') + '>উ: (খ)</option>' +
			'<option value="opt3" ' + (data.ans === 'opt3' ? 'selected' : '') + '>উ: (গ)</option>' +
			'<option value="opt4" ' + (data.ans === 'opt4' ? 'selected' : '') + '>উ: (ঘ)</option>' +
			'</select>' +
			'<input type="number" step="0.5" name="mcq_mark[]" class="mcq-inp-mark" style="width:45px; height:26px; font-size:12px; font-weight:800; text-align:center; border:1px solid #cbd5e1; border-radius:4px;" value="' + (data.mark || 1) + '">' +
			'<button type="button" class="btn-remove-mcq" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; border-radius:5px; padding:3px 8px; cursor:pointer; font-weight:800;">&times;</button>' +
			'</div>' +
			'</div>' +
			'<div>' +
			'<input type="text" name="mcq_question[]" class="ifs-educore-input mcq-inp-q" placeholder="Enter MCQ question title..." value="' + (data.q || '') + '" style="width:100%; height:32px; margin-bottom:6px; font-weight:600;">' +
			'<div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">' +
			'<input type="text" name="mcq_opt_1[]" class="ifs-educore-input mcq-inp-o1" placeholder="(ক) প্রথম বিকল্প" value="' + (data.opt1 || '') + '" style="height:30px; font-size:12.5px;">' +
			'<input type="text" name="mcq_opt_2[]" class="ifs-educore-input mcq-inp-o2" placeholder="(খ) দ্বিতীয় বিকল্প" value="' + (data.opt2 || '') + '" style="height:30px; font-size:12.5px;">' +
			'<input type="text" name="mcq_opt_3[]" class="ifs-educore-input mcq-inp-o3" placeholder="(গ) তৃতীয় বিকল্প" value="' + (data.opt3 || '') + '" style="height:30px; font-size:12.5px;">' +
			'<input type="text" name="mcq_opt_4[]" class="ifs-educore-input mcq-inp-o4" placeholder="(ঘ) চতুর্থ বিকল্প" value="' + (data.opt4 || '') + '" style="height:30px; font-size:12.5px;">' +
			'</div>' +
			'</div>';
		return div;
	}

	function updateLivePreview() {
		const examSelect = document.getElementById('inp_exam_id');
		const qType      = qTypeHidden.value;
		const showAns    = document.getElementById('chkShowAnsKey').checked;
		const pageLayout = document.getElementById('sel_mcq_page_layout') ? document.getElementById('sel_mcq_page_layout').value : '2';

		document.getElementById('pv_exam_name').textContent = examSelect && examSelect.options[examSelect.selectedIndex] ? examSelect.options[examSelect.selectedIndex].text : 'বার্ষিক পরীক্ষা';
		document.getElementById('pv_class_name').textContent = classSelect && classSelect.options[classSelect.selectedIndex] ? classSelect.options[classSelect.selectedIndex].text : 'শ্রেণি';
		document.getElementById('pv_subject_name').textContent = subNameHidden.value || 'বিষয়';

		const codeVal = codeInput.value;
		const codeBox = document.getElementById('pv_code_box');
		if (codeVal) {
			codeBox.style.display = 'block';
			document.getElementById('pv_subject_code').textContent = toBn(codeVal);
		} else {
			codeBox.style.display = 'none';
		}

		document.getElementById('pv_duration').textContent = document.getElementById('inp_exam_duration').value;
		document.getElementById('pv_instructions').textContent = document.getElementById('inp_instructions').value;
		document.getElementById('pv_type_badge').textContent = qType === 'MCQ' ? 'বহুনির্বাচনী প্রশ্ন' : 'সৃজনশীল প্রশ্ন';

		if (qType === 'CQ') {
			document.getElementById('pv_cq_wrapper').style.display = 'block';
			document.getElementById('pv_mcq_wrapper').style.display = 'none';

			const cqItems = cqContainer.querySelectorAll('.cq-item');
			document.getElementById('lbl_cq_count').textContent = 'মোট প্রশ্ন: ' + toBn(cqItems.length);
			const pvCqList = document.getElementById('pv_cq_list');
			let cqHtml = '';
			let lastSection = '';
			let totalMarks = 0;

			cqItems.forEach(function (item, idx) {
				const qNum    = toBn(idx + 1);
				const section = item.querySelector('.cq-inp-sec') ? item.querySelector('.cq-inp-sec').value.trim() : '';
				const stem    = item.querySelector('.cq-inp-stem').value;
				const img     = item.querySelector('.cq-inp-img-url').value;
				const a       = item.querySelector('.cq-inp-a').value;
				const b       = item.querySelector('.cq-inp-b').value;
				const c       = item.querySelector('.cq-inp-c').value;
				const d       = item.querySelector('.cq-inp-d').value;

				const ma = parseFloat(item.querySelector('.cq-mark-a').value) || 1;
				const mb = parseFloat(item.querySelector('.cq-mark-b').value) || 2;
				const mc = parseFloat(item.querySelector('.cq-mark-c').value) || 3;
				const md = parseFloat(item.querySelector('.cq-mark-d').value) || 4;

				if (stem || a || img) {
					totalMarks += ma + mb + mc + md;
					if (section && section !== lastSection) {
						cqHtml += '<div class="nctb-section-header">' + section + '</div>';
						lastSection = section;
					}
					cqHtml +=
						'<div class="nctb-cq-item">' +
						'<div class="nctb-cq-stem-wrapper"><span style="font-weight:900;">' + qNum + '.</span><div style="flex:1;">' + stem.replace(/\n/g, '<br>') + '</div></div>' +
						(img ? '<div class="nctb-cq-figure"><img src="' + img + '" alt="চিত্র"></div>' : '') +
						'<div class="nctb-sub-questions-list">' +
						(a ? '<div class="nctb-sub-q-row"><span class="nctb-sub-q-text">ক. ' + a + '</span><span class="nctb-sub-q-mark">' + toBn(ma) + '</span></div>' : '') +
						(b ? '<div class="nctb-sub-q-row"><span class="nctb-sub-q-text">খ. ' + b + '</span><span class="nctb-sub-q-mark">' + toBn(mb) + '</span></div>' : '') +
						(c ? '<div class="nctb-sub-q-row"><span class="nctb-sub-q-text">গ. ' + c + '</span><span class="nctb-sub-q-mark">' + toBn(mc) + '</span></div>' : '') +
						(d ? '<div class="nctb-sub-q-row"><span class="nctb-sub-q-text">ঘ. ' + d + '</span><span class="nctb-sub-q-mark">' + toBn(md) + '</span></div>' : '') +
						'</div></div>';
				}
			});
			pvCqList.innerHTML = cqHtml;
			document.getElementById('pv_total_marks').textContent = toBn(marksInput.value || totalMarks);
		} else {
			document.getElementById('pv_cq_wrapper').style.display = 'none';
			document.getElementById('pv_mcq_wrapper').style.display = 'block';

			const mcqItems  = mcqContainer.querySelectorAll('.mcq-item');
			document.getElementById('lbl_mcq_count').textContent = 'মোট প্রশ্ন: ' + toBn(mcqItems.length);
			const pvMcqList = document.getElementById('pv_mcq_list');

			pvMcqList.className = 'bd-mcq-grid ' + (pageLayout === '1' ? 'layout-single-col' : '');

			let mcqHtml = '';
			let totalMarks = 0;
			const ansMap = { opt1: '(ক)', opt2: '(খ)', opt3: '(গ)', opt4: '(ঘ)' };

			mcqItems.forEach(function (item, idx) {
				const qNum = toBn(idx + 1);
				const q    = item.querySelector('.mcq-inp-q').value;
				const mark = parseFloat(item.querySelector('.mcq-inp-mark').value) || 1;
				const cols = parseInt(item.querySelector('.mcq-inp-cols').value, 10) || 2;
				const ans  = item.querySelector('.mcq-inp-ans').value;
				const o1   = item.querySelector('.mcq-inp-o1').value;
				const o2   = item.querySelector('.mcq-inp-o2').value;
				const o3   = item.querySelector('.mcq-inp-o3').value;
				const o4   = item.querySelector('.mcq-inp-o4').value;

				let colClass = 'cols-2';
				if (cols === 1) colClass = 'cols-1';
				else if (cols === 4) colClass = 'cols-4';

				if (q) {
					totalMarks += mark;
					mcqHtml +=
						'<div class="bd-mcq-item">' +
						'<div style="display:flex; justify-content:space-between; align-items:flex-start;"><strong>' + qNum + '. ' + q + '</strong><span style="font-weight:700; font-size:11.5px; color:#64748b;">[' + toBn(mark) + ']</span></div>' +
						'<div class="bd-mcq-options ' + colClass + '"><span>(ক) ' + o1 + '</span><span>(খ) ' + o2 + '</span><span>(গ) ' + o3 + '</span><span>(ঘ) ' + o4 + '</span></div>' +
						(showAns ? '<div class="print-hide-ans" style="margin-top:3px;"><span class="bd-ans-key-tag">সঠিক উত্তর: ' + (ansMap[ans] || '') + '</span></div>' : '') +
						'</div>';
				}
			});
			pvMcqList.innerHTML = mcqHtml;
			document.getElementById('pv_total_marks').textContent = toBn(marksInput.value || totalMarks);
		}
	}

	if (qpForm) {
		qpForm.addEventListener('input', updateLivePreview);
	}
	const chkAns = document.getElementById('chkShowAnsKey');
	if (chkAns) chkAns.addEventListener('change', updateLivePreview);

	const selPageLayout = document.getElementById('sel_mcq_page_layout');
	if (selPageLayout) selPageLayout.addEventListener('change', updateLivePreview);

	const btnAddCQ = document.getElementById('btnAddCQ');
	if (btnAddCQ) {
		btnAddCQ.addEventListener('click', function () {
			const count = cqContainer.querySelectorAll('.cq-item').length + 1;
			cqContainer.appendChild(createCQCard({}, count));
			updateLivePreview();
		});
	}

	if (cqContainer) {
		cqContainer.addEventListener('click', function (e) {
			if (e.target.closest('.btn-remove-cq')) {
				e.target.closest('.cq-item').remove();
				cqContainer.querySelectorAll('.cq-item').forEach(function (item, idx) {
					item.querySelector('.cq-item-num').textContent = 'Question No. ' + toBn(idx + 1);
				});
				updateLivePreview();
			}

			const chooseBtn = e.target.closest('.btn-choose-diagram');
			const removeImg = e.target.closest('.btn-remove-diagram');

			if (chooseBtn && typeof wp !== 'undefined' && wp.media) {
				const currentMediaBox = chooseBtn.closest('.ifs-educore-image-attach-box');
				const frame = wp.media({
					title: 'Choose Image / Diagram',
					button: { text: 'Insert Image' },
					multiple: false
				});

				frame.on('select', function () {
					const attachment = frame.state().get('selection').first().toJSON();
					if (currentMediaBox && attachment && attachment.url) {
						currentMediaBox.querySelector('.cq-inp-img-url').value = attachment.url;
						const img = currentMediaBox.querySelector('.cq-img-preview');
						img.src = attachment.url;
						img.style.display = 'block';
						currentMediaBox.querySelector('.btn-remove-diagram').style.display = 'inline-flex';
						updateLivePreview();
					}
				});

				frame.open();
			}

			if (removeImg) {
				const box = removeImg.closest('.ifs-educore-image-attach-box');
				box.querySelector('.cq-inp-img-url').value = '';
				box.querySelector('.cq-img-preview').src = '';
				box.querySelector('.cq-img-preview').style.display = 'none';
				removeImg.style.display = 'none';
				updateLivePreview();
			}
		});
	}

	const btnAddMCQ = document.getElementById('btnAddMCQ');
	if (btnAddMCQ) {
		btnAddMCQ.addEventListener('click', function () {
			const count = mcqContainer.querySelectorAll('.mcq-item').length + 1;
			mcqContainer.appendChild(createMCQCard({}, count));
			updateLivePreview();
		});
	}

	if (mcqContainer) {
		mcqContainer.addEventListener('click', function (e) {
			if (e.target.closest('.btn-remove-mcq')) {
				e.target.closest('.mcq-item').remove();
				mcqContainer.querySelectorAll('.mcq-item').forEach(function (item, idx) {
					item.querySelector('.mcq-item-num').textContent = 'MCQ ' + toBn(idx + 1);
				});
				updateLivePreview();
			}
		});
	}

	const kFilter   = document.getElementById('filter_keyword');
	const cFilter   = document.getElementById('filter_class_search');
	const tFilter   = document.getElementById('filter_type_search');
	const tableRows = qpRoot.querySelectorAll('#savedPapersTable tbody tr');

	function filterSavedPapers() {
		const kw  = kFilter ? kFilter.value.toLowerCase().trim() : '';
		const cls = cFilter ? cFilter.value : '';
		const typ = tFilter ? tFilter.value : '';

		tableRows.forEach(function (row) {
			const rCls = row.getAttribute('data-class');
			const rTyp = row.getAttribute('data-type');
			const rTxt = row.getAttribute('data-text');

			const matchKw  = !kw || (rTxt && rTxt.indexOf(kw) !== -1);
			const matchCls = !cls || rCls === cls;
			const matchTyp = !typ || rTyp === typ;

			row.style.display = matchKw && matchCls && matchTyp ? '' : 'none';
		});
	}

	if (kFilter) kFilter.addEventListener('input', filterSavedPapers);
	if (cFilter) cFilter.addEventListener('change', filterSavedPapers);
	if (tFilter) tFilter.addEventListener('change', filterSavedPapers);

	qpRoot.querySelectorAll('.btn-load-paper').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const paperId  = this.getAttribute('data-id');
			const formData = new FormData();
			formData.append('action', 'ifs_educore_load_saved_question_paper');
			formData.append('security', ajaxNonce);
			formData.append('paper_id', paperId);

			fetch(educoreExamsVars.ajax_url, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (res) {
					if (res.success && res.data) {
						const p = res.data;
						document.getElementById('inp_paper_id').value = p.id;
						document.getElementById('inp_exam_id').value = p.exam_id;
						classSelect.value = p.class_name;
						qTypeHidden.value = p.question_type;
						subNameHidden.value = p.subject_name;
						codeInput.value = p.subject_code;
						document.getElementById('inp_exam_duration').value = p.exam_duration;
						marksInput.value = p.total_marks;
						document.getElementById('inp_instructions').value = p.instructions;

						typeTabs.forEach(function (tab) {
							if (tab.getAttribute('data-type') === p.question_type) {
								tab.classList.add('is-active');
							} else {
								tab.classList.remove('is-active');
							}
						});

						const cqBox  = document.getElementById('section_cq_builder');
						const mcqBox = document.getElementById('section_mcq_builder');

						if (p.question_type === 'CQ') {
							cqBox.style.display = 'block';
							mcqBox.style.display = 'none';
							cqContainer.innerHTML = '';
							if (Array.isArray(p.cq_data)) {
								p.cq_data.forEach(function (cq, idx) {
									cqContainer.appendChild(createCQCard(cq, idx + 1));
								});
							}
						} else {
							cqBox.style.display = 'none';
							mcqBox.style.display = 'block';
							mcqContainer.innerHTML = '';
							if (Array.isArray(p.mcq_data)) {
								p.mcq_data.forEach(function (mcq, idx) {
									mcqContainer.appendChild(createMCQCard(mcq, idx + 1));
								});
							}
						}

						classSelect.dispatchEvent(new Event('change'));
						updateLivePreview();
						if (qpForm) {
							window.scrollTo({ top: qpForm.offsetTop - 30, behavior: 'smooth' });
						}
					}
				});
		});
	});

	const btnResetForm = document.getElementById('btnResetForm');
	if (btnResetForm && qpForm) {
		btnResetForm.addEventListener('click', function () {
			document.getElementById('inp_paper_id').value = '0';
			qpForm.reset();
			cqContainer.innerHTML = '';
			mcqContainer.innerHTML = '';
			cqContainer.appendChild(createCQCard({}, 1));
			mcqContainer.appendChild(createMCQCard({}, 1));
			updateLivePreview();
		});
	}

	if (cqContainer && mcqContainer) {
		cqContainer.appendChild(createCQCard({
			stem: 'অনুপম উচ্চশিক্ষিত হলেও ব্যক্তিত্বহীন ও আত্মমর্যাদাহীন এক যুবক। মামার অভিভাবকত্বে সে বড় হয়েছে।',
			a: 'অনুপমের ভাষায় সুপুরুষ কাকে বলা হয়েছে?',
			b: '‘এ অপরাধ আমি আজীবন বহন করিব’—উক্তিটি ব্যাখ্যা কর।',
			c: 'উদ্দীপকের সাথে পঠিত গল্পের সাদৃশ্য বর্ণনা কর।',
			d: '“ব্যক্তিত্বহীনতাই অনুপমের জীবনের বড় ট্র্যাজেডি”—মূল্যায়ন কর।',
			mark_a: 1, mark_b: 2, mark_c: 3, mark_d: 4
		}, 1));

		mcqContainer.appendChild(createMCQCard({
			q: 'বাংলাদেশের জাতীয় কবির নাম কী?',
			opt1: 'রবীন্দ্রনাথ ঠাকুর', opt2: 'কাজী নজরুল ইসলাম', opt3: 'জসীমউদ্দীন', opt4: 'জীবনানন্দ দাশ',
			ans: 'opt2', mark: 1, columns: 2
		}, 1));

		updateLivePreview();
	}
});

/* ==========================================================================
   4. Exam Routine Class-to-Subject Filter (exam-routine.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const routineRoot = document.querySelector('.ifs-educore-routine-root');
	if (!routineRoot) {
		return;
	}

	const classSelect   = document.getElementById('ifs_educore_er_class_select');
	const subjectSelect = document.getElementById('ifs_educore_er_subject_select');
	if (!classSelect || !subjectSelect) {
		return;
	}

	const allSubjectOptions = Array.from(subjectSelect.querySelectorAll('option')).slice(1);

	classSelect.addEventListener('change', function () {
		const selectedClassId = this.value;
		subjectSelect.innerHTML = '<option value="">-- Choose Subject --</option>';

		allSubjectOptions.forEach(function (opt) {
			if (!selectedClassId || opt.getAttribute('data-classid') === selectedClassId) {
				subjectSelect.appendChild(opt.cloneNode(true));
			}
		});
	});
});