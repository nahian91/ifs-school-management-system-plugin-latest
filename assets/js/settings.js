/* ==========================================================================
   1. 12-Month Holiday Calendar & Reason Modal (inc/settings/academics.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const academicsRoot = document.querySelector('.ifs-educore-academics-root');
	if (!academicsRoot) {
		return;
	}

	let offDaysMap = {};
	try {
		offDaysMap = JSON.parse(academicsRoot.getAttribute('data-off-days') || '{}') || {};
	} catch (e) {
		offDaysMap = {};
	}

	let currentSelectedDate = '';

	const modal          = document.getElementById('ifs_holiday_modal');
	const closeBtn       = document.getElementById('ifs_close_holiday_modal');
	const cancelBtn      = document.getElementById('ifs_cancel_holiday_btn');
	const saveBtn        = document.getElementById('ifs_save_holiday_btn');

	const displayDateEl    = document.getElementById('modal_display_date');
	const displayWeekdayEl = document.getElementById('modal_display_weekday');
	const displayBadgeEl   = document.getElementById('modal_display_badge');
	const statusSelect     = document.getElementById('modal_day_status');
	const reasonInput      = document.getElementById('modal_holiday_reason');
	const reasonWrap     = document.getElementById('modal_reason_wrap');

	const switchOpen       = document.getElementById('ifs_switch_open');
	const switchOff        = document.getElementById('ifs_switch_off');
	const hiddenJsonInput  = document.getElementById('ifs_academic_off_dates_json');
	const totalOffDaysPill = document.getElementById('ifs_total_off_days_pill');

	function updateModalState(status) {
		if (status === 'off') {
			statusSelect.value = 'off';
			switchOff.classList.add('active');
			switchOpen.classList.remove('active');
			reasonWrap.style.display = 'block';
			displayBadgeEl.textContent = 'Holiday / Off';
			displayBadgeEl.className = 'ifs-educore-date-badge ifs-educore-badge-off';
		} else {
			statusSelect.value = 'open';
			switchOpen.classList.add('active');
			switchOff.classList.remove('active');
			reasonWrap.style.display = 'none';
			displayBadgeEl.textContent = 'Academic Day';
			displayBadgeEl.className = 'ifs-educore-date-badge ifs-educore-badge-open';
		}
	}

	if (switchOpen && switchOff) {
		switchOpen.addEventListener('click', function () {
			updateModalState('open');
		});
		switchOff.addEventListener('click', function () {
			updateModalState('off');
		});
	}

	academicsRoot.querySelectorAll('.ifs-educore-cal-day-cell:not(.ifs-educore-is-empty)').forEach(function (cell) {
		cell.addEventListener('click', function () {
			const dateStr = this.getAttribute('data-date');
			currentSelectedDate = dateStr;

			const dObj        = new Date(dateStr + 'T00:00:00');
			const weekdayName = dObj.toLocaleDateString(undefined, { weekday: 'long' });

			if (displayDateEl) displayDateEl.textContent = dateStr;
			if (displayWeekdayEl) displayWeekdayEl.textContent = weekdayName;

			const isOff = Object.prototype.hasOwnProperty.call(offDaysMap, dateStr);
			if (isOff) {
				updateModalState('off');
				if (reasonInput) reasonInput.value = offDaysMap[dateStr];
			} else {
				updateModalState('open');
				if (reasonInput) reasonInput.value = '';
			}

			if (modal) modal.style.display = 'flex';
		});
	});

	function closeModal() {
		if (modal) modal.style.display = 'none';
	}

	if (closeBtn) closeBtn.addEventListener('click', closeModal);
	if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
	if (modal) {
		modal.addEventListener('click', function (e) {
			if (e.target === modal) closeModal();
		});
	}

	academicsRoot.querySelectorAll('.ifs-educore-reason-preset-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (reasonInput) reasonInput.value = this.textContent.trim();
		});
	});

	if (saveBtn) {
		saveBtn.addEventListener('click', function () {
			if (!currentSelectedDate) return;
			const status = statusSelect.value;
			const reason = reasonInput ? reasonInput.value.trim() : '';

			if (status === 'off') {
				offDaysMap[currentSelectedDate] = reason !== '' ? reason : 'Holiday';
				const cell = academicsRoot.querySelector('.ifs-educore-cal-day-cell[data-date="' + currentSelectedDate + '"]');
				if (cell) {
					cell.classList.add('ifs-educore-is-off-day');
					cell.setAttribute('title', currentSelectedDate + ' (' + offDaysMap[currentSelectedDate] + ')');
				}
			} else {
				delete offDaysMap[currentSelectedDate];
				const cell = academicsRoot.querySelector('.ifs-educore-cal-day-cell[data-date="' + currentSelectedDate + '"]');
				if (cell) {
					cell.classList.remove('ifs-educore-is-off-day');
					cell.setAttribute('title', currentSelectedDate);
				}
			}

			if (hiddenJsonInput) hiddenJsonInput.value = JSON.stringify(offDaysMap);
			const count = Object.keys(offDaysMap).length;
			if (totalOffDaysPill) {
				totalOffDaysPill.textContent = count + ' Total Off Days';
			}
			closeModal();
		});
	}
});

/* ==========================================================================
   2. Fee Structure Repeater & Directory Search Filter (inc/settings/fees.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const feesRoot = document.querySelector('.ifs-educore-fees-settings-container');
	if (!feesRoot) {
		return;
	}

	const canvas      = document.getElementById('ifs_fee_repeater_canvas');
	const addBtn      = document.getElementById('ifs_add_fee_row_btn');
	const filterInput = document.getElementById('ifs_fee_filter_input');

	if (addBtn && canvas) {
		addBtn.addEventListener('click', function () {
			const rows = canvas.querySelectorAll('.ifs-educore-fees-repeater-row');
			if (rows.length > 0) {
				const newRow = rows[0].cloneNode(true);
				newRow.querySelectorAll('input').forEach(function (inp) {
					inp.value = '';
				});
				const selectEl = newRow.querySelector('select');
				if (selectEl) {
					selectEl.selectedIndex = 0;
				}
				canvas.appendChild(newRow);
			}
		});

		canvas.addEventListener('click', function (e) {
			const removeBtn = e.target.closest('.btn-remove-row');
			if (removeBtn) {
				const rows = canvas.querySelectorAll('.ifs-educore-fees-repeater-row');
				if (rows.length > 1) {
					removeBtn.closest('.ifs-educore-fees-repeater-row').remove();
				} else {
					alert('At least one fee row is required.');
				}
			}
		});
	}

	if (filterInput) {
		filterInput.addEventListener('input', function () {
			const q = this.value.toLowerCase().trim();
			feesRoot.querySelectorAll('.fee-row').forEach(function (r) {
				const text = r.getAttribute('data-search') || '';
				r.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
			});
		});
	}
});

/* ==========================================================================
   3. General Profile Logo & Signature Media Uploaders (inc/settings/general.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const generalRoot = document.querySelector('.ifs-educore-general-root');
	if (!generalRoot || typeof jQuery === 'undefined' || typeof wp === 'undefined' || !wp.media) {
		return;
	}

	const $ = jQuery;

	function setupMediaUploader(btnSelector, inputSelector, previewSelector, removeBtnSelector, modalTitle) {
		let mediaFrame;
		$(btnSelector).on('click', function (e) {
			e.preventDefault();
			if (mediaFrame) {
				mediaFrame.open();
				return;
			}
			mediaFrame = wp.media({
				title: modalTitle,
				button: { text: 'Use Selected Image' },
				multiple: false
			});
			mediaFrame.on('select', function () {
				const attachment = mediaFrame.state().get('selection').first().toJSON();
				$(inputSelector).val(attachment.url);
				$(previewSelector).html('<img src="' + attachment.url + '" alt="Preview">');
				$(removeBtnSelector).show();
			});
			mediaFrame.open();
		});

		$(removeBtnSelector).on('click', function (e) {
			e.preventDefault();
			$(inputSelector).val('');
			$(previewSelector).html('<span class="dashicons dashicons-format-image ifs-educore-preview-placeholder-icon"></span>');
			$(this).hide();
		});
	}

	setupMediaUploader('#ifs_upload_logo_btn', '#ifs_school_logo_input', '#ifs_logo_preview', '#ifs_remove_logo_btn', 'Select Institutional Logo');
	setupMediaUploader('#ifs_upload_sig_btn', '#ifs_principal_sig_input', '#ifs_sig_preview', '#ifs_remove_sig_btn', 'Select Principal Signature Image');
});