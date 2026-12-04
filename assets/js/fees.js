/* ==========================================================================
   1. Fees Ledger Section Filter & Edit Invoice Modal AJAX (fees-list.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const feesListRoot = document.querySelector('.ifs-educore-fees-list-container');
	if (!feesListRoot || typeof educoreFeesVars === 'undefined') {
		return;
	}

	let unitsMap = [];
	try {
		unitsMap = JSON.parse(feesListRoot.getAttribute('data-units-map') || '[]');
	} catch (e) {
		unitsMap = [];
	}

	const currentSection = feesListRoot.getAttribute('data-current-section') || '';
	const classSelect    = document.getElementById('filter_class');
	const sectionSelect  = document.getElementById('filter_section');

	function populateFeeSections(selectedClass, selectedSecName) {
		selectedSecName = selectedSecName || '';
		if (!sectionSelect) return;
		sectionSelect.innerHTML = '<option value="">All Sections</option>';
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

	if (classSelect && sectionSelect) {
		populateFeeSections(classSelect.value, currentSection);
		classSelect.addEventListener('change', function () {
			populateFeeSections(this.value, '');
		});
	}

	// Edit Modal Logic
	const modal          = document.getElementById('ifs_educore_edit_fee_modal');
	const closeModalBtn  = document.getElementById('ifs_educore_close_fee_modal');
	const cancelModalBtn = document.getElementById('ifs_educore_cancel_fee_edit');
	const editForm       = document.getElementById('ifs_educore_edit_fee_form');

	function hideModal() {
		if (modal) modal.classList.remove('is-visible');
	}

	if (closeModalBtn) closeModalBtn.addEventListener('click', hideModal);
	if (cancelModalBtn) cancelModalBtn.addEventListener('click', hideModal);

	const netInput     = document.getElementById('edit_net_payable');
	const paidInput    = document.getElementById('edit_paid_amount');
	const dueInput     = document.getElementById('edit_due_amount');
	const statusSelect = document.getElementById('edit_payment_status');

	function updateModalCalculations() {
		const net  = parseFloat(netInput.value) || 0;
		const paid = parseFloat(paidInput.value) || 0;
		const due  = Math.max(0, net - paid);

		dueInput.value = due.toFixed(2);

		if (paid >= net && net > 0) {
			statusSelect.value = 'Paid';
		} else if (paid > 0 && paid < net) {
			statusSelect.value = 'Partial';
		} else {
			statusSelect.value = 'Unpaid';
		}
	}

	if (netInput && paidInput) {
		netInput.addEventListener('input', updateModalCalculations);
		paidInput.addEventListener('input', updateModalCalculations);
	}

	document.addEventListener('click', function (e) {
		const editBtn = e.target.closest('.btn-trigger-edit-fee');
		if (!editBtn || !modal) return;

		const id         = editBtn.getAttribute('data-id');
		const className  = editBtn.getAttribute('data-class');
		const type       = editBtn.getAttribute('data-type');
		const month      = editBtn.getAttribute('data-month');
		const year       = editBtn.getAttribute('data-year');
		const amount     = editBtn.getAttribute('data-amount');
		const fine       = editBtn.getAttribute('data-fine');
		const discount   = editBtn.getAttribute('data-discount');
		const net        = editBtn.getAttribute('data-net');
		const paid       = editBtn.getAttribute('data-paid');
		const due        = editBtn.getAttribute('data-due');
		const status     = editBtn.getAttribute('data-status');

		document.getElementById('edit_fee_id').value         = id;
		document.getElementById('edit_fee_class').value      = className;
		document.getElementById('edit_fee_month').value      = month;
		document.getElementById('edit_fee_year').value       = year;
		document.getElementById('edit_fee_amount').value     = amount;
		document.getElementById('edit_fee_fine').value       = fine;
		document.getElementById('edit_fee_discount').value   = discount;
		document.getElementById('edit_net_payable').value    = net;
		document.getElementById('edit_paid_amount').value    = paid;
		document.getElementById('edit_due_amount').value     = due;
		document.getElementById('edit_payment_status').value = status;

		const feeTypeSelect = document.getElementById('edit_fee_type');
		if (feeTypeSelect) {
			feeTypeSelect.innerHTML = '<option value="">-- Loading Categories... --</option>';

			const catData = new FormData();
			catData.append('action', 'ifs_educore_get_fee_types_by_class');
			catData.append('security', educoreFeesVars.nonce);
			catData.append('class_name', className);

			fetch(educoreFeesVars.ajax_url, {
				method: 'POST',
				body: catData,
				credentials: 'same-origin'
			})
				.then(function (r) {
					return r.json();
				})
				.then(function (response) {
					if (response.success && response.data && Array.isArray(response.data.fee_types) && response.data.fee_types.length > 0) {
						let options = '<option value="">-- Select Fee Category --</option>';
						let matched = false;
						response.data.fee_types.forEach(function (item) {
							const isSelected = item.fee_title === type ? ' selected' : '';
							if (isSelected) matched = true;
							options += '<option value="' + item.fee_title + '" data-amount="' + item.amount + '"' + isSelected + '>' + item.fee_title + ' (৳' + parseFloat(item.amount).toFixed(2) + ')</option>';
						});
						if (!matched && type) {
							options += '<option value="' + type + '" selected>' + type + ' (Custom/Legacy)</option>';
						}
						feeTypeSelect.innerHTML = options;
					} else {
						feeTypeSelect.innerHTML = '<option value="' + type + '" selected>' + type + '</option>';
					}
				})
				.catch(function () {
					feeTypeSelect.innerHTML = '<option value="' + type + '" selected>' + type + '</option>';
				});
		}

		modal.classList.add('is-visible');
	});

	const feeTypeEl = document.getElementById('edit_fee_type');
	if (feeTypeEl) {
		feeTypeEl.addEventListener('change', function () {
			const opt = this.options[this.selectedIndex];
			if (!opt) return;
			const newAmt = parseFloat(opt.getAttribute('data-amount'));
			if (!isNaN(newAmt)) {
				document.getElementById('edit_fee_amount').value = newAmt.toFixed(2);
				document.getElementById('edit_net_payable').value = newAmt.toFixed(2);
				updateModalCalculations();
			}
		});
	}

	if (editForm) {
		editForm.addEventListener('submit', function (e) {
			e.preventDefault();

			const submitBtn    = document.getElementById('ifs_educore_save_fee_edit_btn');
			const originalText = submitBtn.innerHTML;
			submitBtn.disabled = true;
			submitBtn.textContent = 'Saving...';

			const formData = new FormData();
			formData.append('action', 'ifs_educore_update_fee_invoice');
			formData.append('security', document.getElementById('edit_fee_nonce_field').value);
			formData.append('fee_id', document.getElementById('edit_fee_id').value);
			formData.append('fee_type', document.getElementById('edit_fee_type').value);
			formData.append('fee_month', document.getElementById('edit_fee_month').value);
			formData.append('fee_year', document.getElementById('edit_fee_year').value);
			formData.append('amount', document.getElementById('edit_fee_amount').value);
			formData.append('late_fine', document.getElementById('edit_fee_fine').value);
			formData.append('discount', document.getElementById('edit_fee_discount').value);
			formData.append('net_payable', document.getElementById('edit_net_payable').value);
			formData.append('paid_amount', document.getElementById('edit_paid_amount').value);
			formData.append('due_amount', document.getElementById('edit_due_amount').value);
			formData.append('payment_status', document.getElementById('edit_payment_status').value);

			fetch(educoreFeesVars.ajax_url, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			})
				.then(function (response) {
					return response.json();
				})
				.then(function (data) {
					submitBtn.disabled = false;
					submitBtn.innerHTML = originalText;

					if (data && data.success) {
						hideModal();
						const url = new URL(window.location.href);
						url.searchParams.set('msg', 'updated');
						window.location.href = url.toString();
					} else {
						alert((data && data.data && data.data.message) || 'Error occurred while updating fee invoice.');
					}
				})
				.catch(function (err) {
					submitBtn.disabled = false;
					submitBtn.innerHTML = originalText;
					console.error('AJAX Error:', err);
					alert('Connection/Server error while updating invoice.');
				});
		});
	}
});

/* ==========================================================================
   2. Fee Collection Engine, Auto Late Fine, Waiver & Past Dues (fees-collect.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const collectForm = document.getElementById('ifs_educore_fee_collect_form');
	if (!collectForm || typeof educoreFeesVars === 'undefined' || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	const nonce = educoreFeesVars.nonce;
	let activeStudentWaiverPct = 0;
	let activeStudentFeeStartDate = '';
	let searchDebounceTimer;

	const monthMap = {
		'January': 1, 'February': 2, 'March': 3, 'April': 4, 'May': 5, 'June': 6,
		'July': 7, 'August': 8, 'September': 9, 'October': 10, 'November': 11, 'December': 12
	};

	function enforceBillingMonthRestrictions() {
		const $monthSelect = $('#ifs_educore_fee_month_select');
		const selectedYear = parseInt($('#ifs_educore_fee_year_input').val(), 10) || 0;

		if (!activeStudentFeeStartDate) {
			$monthSelect.find('option').prop('disabled', false);
			return;
		}

		const parts = activeStudentFeeStartDate.split('-');
		if (parts.length >= 2) {
			const startYear  = parseInt(parts[0], 10) || 0;
			const startMonth = parseInt(parts[1], 10) || 1;

			$monthSelect.find('option').each(function () {
				const mVal = $(this).val();
				const mNum = monthMap[mVal] || 1;
				let shouldDisable = false;

				if (selectedYear < startYear) {
					shouldDisable = true;
				} else if (selectedYear === startYear && mNum < startMonth) {
					shouldDisable = true;
				}

				$(this).prop('disabled', shouldDisable);
			});

			const currentSelectedOpt = $monthSelect.find('option:selected');
			if (currentSelectedOpt.prop('disabled')) {
				const firstEnabled = $monthSelect.find('option:not(:disabled)').first();
				if (firstEnabled.length > 0) {
					$monthSelect.val(firstEnabled.val());
				}
			}
		}
	}

	function reloadCurrentStudentInfo() {
		const stId        = $('#ifs_educore_fee_student_select').val();
		const targetMonth = $('#ifs_educore_fee_month_select').val();
		const targetYear  = $('#ifs_educore_fee_year_input').val();

		if (!stId) return;

		$.ajax({
			url: educoreFeesVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_single_student_waiver_info',
				security: nonce,
				student_id: stId,
				target_month: targetMonth,
				target_year: targetYear
			},
			success: function (response) {
				if (response.success && response.data) {
					applyStudentDetails(response.data);
				}
			}
		});
	}

	$('#ifs_educore_live_id_search').on('input', function () {
		const searchUid = $(this).val().trim();
		clearTimeout(searchDebounceTimer);

		if (searchUid.length < 2) return;

		searchDebounceTimer = setTimeout(function () {
			const targetMonth = $('#ifs_educore_fee_month_select').val();
			const targetYear  = $('#ifs_educore_fee_year_input').val();

			$.ajax({
				url: educoreFeesVars.ajax_url,
				type: 'POST',
				data: {
					action: 'ifs_educore_get_single_student_waiver_info',
					security: nonce,
					search_uid: searchUid,
					target_month: targetMonth,
					target_year: targetYear
				},
				success: function (response) {
					if (response.success && response.data) {
						const d = response.data;
						$('#ifs_educore_fee_class_filter').val(d.class_name);
						loadFeeTypesAndFine(d.class_name, function () {
							loadSectionsAndSelect(d.class_name, d.section_name, d.id, function () {
								applyStudentDetails(d);
							});
						});
					}
				}
			});
		}, 300);
	});

	$('#ifs_educore_fee_class_filter').on('change', function () {
		const selectedClass = $(this).val();
		loadSectionsAndSelect(selectedClass, '', 0);
		loadFeeTypesAndFine(selectedClass);
	});

	$('#ifs_educore_fee_month_select, #ifs_educore_fee_year_input').on('change', function () {
		const selectedClass = $('#ifs_educore_fee_class_filter').val();
		enforceBillingMonthRestrictions();
		if (selectedClass) {
			loadFeeTypesAndFine(selectedClass);
		}
		reloadCurrentStudentInfo();
	});

	function loadFeeTypesAndFine(className, callback) {
		const $feeTypeSelect = $('#ifs_educore_fee_type_select');
		const billingMonth   = $('#ifs_educore_fee_month_select').val();
		const billingYear    = $('#ifs_educore_fee_year_input').val();

		if (!className) {
			$feeTypeSelect.html('<option value="">-- Select Class or Student First --</option>');
			$('#ifs_educore_fee_amount').val('0.00');
			$('#ifs_educore_fee_fine').val('0.00');
			applyWaiverDiscount();
			if (typeof callback === 'function') callback();
			return;
		}

		$feeTypeSelect.html('<option value="">-- Loading Fee Categories... --</option>');

		$.ajax({
			url: educoreFeesVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_fee_types_by_class',
				security: nonce,
				class_name: className,
				billing_month: billingMonth,
				billing_year: billingYear
			},
			success: function (response) {
				if (response.success && response.data) {
					const resData = response.data;

					if (resData.fee_types && resData.fee_types.length > 0) {
						let options = '<option value="">-- Select Fee Category --</option>';
						$.each(resData.fee_types, function (i, item) {
							options += '<option value="' + item.fee_title + '" data-amount="' + item.amount + '" data-period="' + item.period_type + '">' + item.fee_title + ' (৳' + parseFloat(item.amount).toFixed(2) + ' - ' + item.period_type + ')</option>';
						});
						$feeTypeSelect.html(options);

						const firstAmount = parseFloat(resData.fee_types[0].amount) || 0;
						$feeTypeSelect.prop('selectedIndex', 1);
						$('#ifs_educore_fee_amount').val(firstAmount.toFixed(2));

						let calculatedFine = parseFloat(resData.late_fine) || 0;
						if (resData.fine_type === 'Percentage') {
							const curBase = parseFloat($('#ifs_educore_fee_amount').val()) || 0;
							calculatedFine = (curBase * parseFloat(resData.fine_amount)) / 100;
						}
						$('#ifs_educore_fee_fine').val(calculatedFine.toFixed(2));
					} else {
						$feeTypeSelect.html('<option value="">No Fee Settings Configured for this Class</option>');
						$('#ifs_educore_fee_amount').val('0.00');
						$('#ifs_educore_fee_fine').val('0.00');
					}
				}
				applyWaiverDiscount();
				if (typeof callback === 'function') callback();
			},
			error: function () {
				$feeTypeSelect.html('<option value="">-- Error Loading Fee Categories --</option>');
				if (typeof callback === 'function') callback();
			}
		});
	}

	$('#ifs_educore_fee_type_select').on('change', function () {
		const selectedOpt    = $(this).find(':selected');
		const selectedAmount = selectedOpt.data('amount');

		if (typeof selectedAmount !== 'undefined' && selectedAmount !== '') {
			$('#ifs_educore_fee_amount').val(parseFloat(selectedAmount).toFixed(2));
		} else {
			$('#ifs_educore_fee_amount').val('0.00');
		}
		applyWaiverDiscount();
	});

	$('#ifs_educore_fee_section_filter').on('change', function () {
		const selectedClass   = $('#ifs_educore_fee_class_filter').val();
		const selectedSection = $(this).val();
		reloadFeeStudents(selectedClass, selectedSection, 0);
	});

	function loadSectionsAndSelect(selectedClass, targetSection, selectStudentId, callback) {
		const $sectionSelect = $('#ifs_educore_fee_section_filter');
		$sectionSelect.html('<option value="">-- All Sections --</option>');

		if (!selectedClass) {
			reloadFeeStudents('', '', 0);
			if (typeof callback === 'function') callback();
			return;
		}

		$.ajax({
			url: educoreFeesVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_sections_by_class_fee',
				security: nonce,
				class_name: selectedClass
			},
			success: function (response) {
				if (response.success && response.data.length > 0) {
					let secOptions = '<option value="">-- All Sections --</option>';
					$.each(response.data, function (i, sec) {
						const isSelected = sec === targetSection ? 'selected' : '';
						secOptions += '<option value="' + sec + '"' + isSelected + '>' + sec + '</option>';
					});
					$sectionSelect.html(secOptions);
				}
				reloadFeeStudents(selectedClass, targetSection, selectStudentId, callback);
			}
		});
	}

	function reloadFeeStudents(selectedClass, selectedSection, selectStudentId, callback) {
		const $studentSelect = $('#ifs_educore_fee_student_select');
		$studentSelect.html('<option value="">-- Loading Active Students... --</option>');

		$.ajax({
			url: educoreFeesVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_students_for_fee_collect',
				security: nonce,
				class_name: selectedClass,
				section_name: selectedSection
			},
			success: function (response) {
				if (response.success && response.data.length > 0) {
					let options = '<option value="">-- Search & Select Active Student --</option>';
					$.each(response.data, function (index, student) {
						const isSelected = selectStudentId && student.id === selectStudentId ? 'selected' : '';
						options += '<option value="' + student.id + '" data-uid="' + student.student_id + '"' + isSelected + '>[Roll: ' + student.roll_no + '] - ' + student.full_name + ' (ID: ' + student.student_id + ') | ' + student.class_info + '</option>';
					});
					$studentSelect.html(options);

					if (selectStudentId) {
						$studentSelect.val(selectStudentId).trigger('change');
					}
				} else {
					$studentSelect.html('<option value="">No Active Students Found in Class</option>');
				}

				if (typeof callback === 'function') {
					callback();
				}
			}
		});
	}

	$('#ifs_educore_fee_student_select').on('change', function () {
		const stId        = $(this).val();
		const $strip      = $('#ifs_educore_student_info_strip');
		const targetMonth = $('#ifs_educore_fee_month_select').val();
		const targetYear  = $('#ifs_educore_fee_year_input').val();

		if (!stId) {
			$strip.hide();
			activeStudentWaiverPct = 0;
			activeStudentFeeStartDate = '';
			$('#ifs_educore_fee_previous_due').val('0.00');
			enforceBillingMonthRestrictions();
			calculateLedgerMetrics(true);
			return;
		}

		$.ajax({
			url: educoreFeesVars.ajax_url,
			type: 'POST',
			data: {
				action: 'ifs_educore_get_single_student_waiver_info',
				security: nonce,
				student_id: stId,
				target_month: targetMonth,
				target_year: targetYear
			},
			success: function (response) {
				if (response.success && response.data) {
					const d = response.data;
					applyStudentDetails(d);
					if (!$('#ifs_educore_fee_class_filter').val() || $('#ifs_educore_fee_class_filter').val() !== d.class_name) {
						$('#ifs_educore_fee_class_filter').val(d.class_name);
						loadFeeTypesAndFine(d.class_name);
					}
				}
			}
		});
	});

	function applyStudentDetails(d) {
		const $strip = $('#ifs_educore_student_info_strip');
		$('#ifs_educore_strip_student_name').text(d.full_name + ' (ID: ' + d.student_id + ')');

		let displayClassName = d.class_name;
		if (!/^class\s+/i.test(displayClassName)) {
			displayClassName = 'Class ' + displayClassName;
		}
		$('#ifs_educore_strip_student_class').text(displayClassName + ' [' + d.shift + '] | Roll: #' + d.roll_no);

		activeStudentFeeStartDate = d.fee_start_date || '';
		if (activeStudentFeeStartDate) {
			$('#ifs_educore_strip_fee_start_badge').text('Fee Starts From: ' + d.fee_start_display).show();
		} else {
			$('#ifs_educore_strip_fee_start_badge').hide();
		}

		enforceBillingMonthRestrictions();

		const prevDue = parseFloat(d.previous_due) || 0;
		$('#ifs_educore_fee_previous_due').val(prevDue.toFixed(2));

		if (prevDue > 0) {
			$('#ifs_educore_strip_due_text').text('Outstanding Arrears / Prior Due: ৳' + prevDue.toFixed(2));
			$('#ifs_educore_strip_due_badge').show();

			if (d.due_breakdown_items && d.due_breakdown_items.length > 0) {
				let tableHtml = '<div style="border:1px solid #fecaca; border-radius:8px; overflow:hidden; background:#ffffff;">' +
					'<div style="background:#fee2e2; color:#991b1b; padding:8px 12px; font-weight:800; font-size:12px; display:flex; justify-content:space-between; align-items:center;">' +
					'<span>Prior Due & Unbilled Months Statement</span>' +
					'<span>Total Arrears: ৳' + prevDue.toFixed(2) + '</span>' +
					'</div>' +
					'<table style="width:100%; border-collapse:collapse; font-size:12px; text-align:left;">' +
					'<thead>' +
					'<tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">' +
					'<th style="padding:6px 10px;">Fee Category</th>' +
					'<th style="padding:6px 10px;">Month & Year</th>' +
					'<th style="padding:6px 10px;">Status</th>' +
					'<th style="padding:6px 10px; text-align:right;">Due Amount (৳)</th>' +
					'</tr>' +
					'</thead>' +
					'<tbody>';

				d.due_breakdown_items.forEach(function (item) {
					const statusBadge = item.status === 'Unbilled Month'
						? '<span style="background:#fef3c7; color:#92400e; padding:2px 6px; border-radius:4px; font-size:10.5px; font-weight:700;">Unbilled Month</span>'
						: '<span style="background:#fee2e2; color:#b91c1c; padding:2px 6px; border-radius:4px; font-size:10.5px; font-weight:700;">Unpaid Invoice</span>';

					tableHtml += '<tr style="border-bottom:1px solid #f1f5f9;">' +
						'<td style="padding:6px 10px; font-weight:600; color:#0f172a;">' + item.fee_title + '</td>' +
						'<td style="padding:6px 10px; color:#334155;">' + item.month + ' ' + item.year + '</td>' +
						'<td style="padding:6px 10px;">' + statusBadge + '</td>' +
						'<td style="padding:6px 10px; text-align:right; font-weight:700; color:#b91c1c;">৳' + parseFloat(item.amount).toFixed(2) + '</td>' +
						'</tr>';
				});

				tableHtml += '</tbody>' +
					'<tfoot>' +
					'<tr style="background:#f8fafc; font-weight:800; border-top:1px solid #e2e8f0;">' +
					'<td colspan="3" style="padding:8px 10px; text-align:right; color:#475569;">Total Prior Arrears:</td>' +
					'<td style="padding:8px 10px; text-align:right; color:#b91c1c; font-size:13px;">৳' + prevDue.toFixed(2) + '</td>' +
					'</tr>' +
					'</tfoot>' +
					'</table>' +
					'</div>';

				$('#ifs_educore_strip_due_details').html(tableHtml).show();
			} else {
				$('#ifs_educore_strip_due_details').hide();
			}
		} else {
			$('#ifs_educore_strip_due_badge').hide();
			$('#ifs_educore_strip_due_details').hide();
		}

		activeStudentWaiverPct = parseFloat(d.waiver_percentage) || 0;

		if (activeStudentWaiverPct > 0) {
			const refTxt = d.staff_ref_name ? ' | Ref: ' + d.staff_ref_name : '';
			$('#ifs_educore_strip_waiver_text').text(activeStudentWaiverPct + '% Waiver Active' + refTxt);
			$('#ifs_educore_strip_waiver_badge').show();
		} else {
			$('#ifs_educore_strip_waiver_badge').hide();
		}

		$strip.slideDown(200);
		applyWaiverDiscount();
	}

	$('#btn_clear_past_due').on('click', function (e) {
		e.preventDefault();
		$('#ifs_educore_fee_previous_due').val('0.00');
		calculateLedgerMetrics(true);
	});

	const amtInput     = document.getElementById('ifs_educore_fee_amount');
	const fineInput    = document.getElementById('ifs_educore_fee_fine');
	const prevDueInput = document.getElementById('ifs_educore_fee_previous_due');
	const discInput    = document.getElementById('ifs_educore_fee_discount');
	const netInput     = document.getElementById('ifs_educore_fee_net');
	const paidInput    = document.getElementById('ifs_educore_fee_paid');
	const dueInput     = document.getElementById('ifs_educore_fee_due');
	const discBtns     = document.querySelectorAll('.ifs-educore-discount-btn');

	function applyWaiverDiscount() {
		const baseAmount = parseFloat(amtInput.value) || 0;
		if (activeStudentWaiverPct > 0 && baseAmount > 0) {
			const autoDiscount = (baseAmount * activeStudentWaiverPct) / 100;
			discInput.value = autoDiscount.toFixed(2);
		}
		calculateLedgerMetrics(true);
	}

	function calculateLedgerMetrics(updatePaidField) {
		if (typeof updatePaidField === 'undefined') {
			updatePaidField = false;
		}

		const baseAmount  = parseFloat(amtInput.value) || 0;
		const lateFine    = parseFloat(fineInput.value) || 0;
		const previousDue = parseFloat(prevDueInput.value) || 0;
		const discount    = parseFloat(discInput.value) || 0;

		const grossTotal = baseAmount + lateFine + previousDue;
		const netPayable = Math.max(0, grossTotal - discount);
		netInput.value = netPayable.toFixed(2);

		if (updatePaidField) {
			paidInput.value = netPayable.toFixed(2);
		}

		const paidValue      = parseFloat(paidInput.value) || 0;
		const outstandingDue = Math.max(0, netPayable - paidValue);
		dueInput.value     = outstandingDue.toFixed(2);
	}

	discBtns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			const pct                = parseFloat(this.getAttribute('data-pct')) || 0;
			const baseAmount         = parseFloat(amtInput.value) || 0;
			const calculatedDiscount = (baseAmount * pct) / 100;
			discInput.value          = calculatedDiscount.toFixed(2);
			calculateLedgerMetrics(true);
		});
	});

	if (amtInput && fineInput && prevDueInput && discInput && paidInput) {
		amtInput.addEventListener('input', function () {
			if (activeStudentWaiverPct > 0) {
				applyWaiverDiscount();
			} else {
				calculateLedgerMetrics(true);
			}
		});
		fineInput.addEventListener('input', function () { calculateLedgerMetrics(true); });
		prevDueInput.addEventListener('input', function () { calculateLedgerMetrics(true); });
		discInput.addEventListener('input', function () { calculateLedgerMetrics(false); });
		paidInput.addEventListener('input', function () { calculateLedgerMetrics(false); });
	}
});