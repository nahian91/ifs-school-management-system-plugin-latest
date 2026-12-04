/* ==========================================================================
   1. Voucher Categories, Live Preview & Amount in Words (accounting-add.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const addAcctRoot = document.querySelector('.ifs-educore-add-acct-container');
	if (!addAcctRoot) {
		return;
	}

	const typeSelect     = document.getElementById('ifs_educore_entry_type');
	const categorySelect = document.getElementById('ifs_educore_category_select');
	const partyLabel     = document.getElementById('ifs_educore_party_label');
	const amountInput    = document.getElementById('ifs_educore_amount_input');
	const titleInput     = document.getElementById('ifs_educore_title_input');
	const wordsPreview   = document.getElementById('ifs_educore_words_preview');
	const previewTitle   = document.getElementById('ifs_educore_preview_title');
	const previewAmount  = document.getElementById('ifs_educore_preview_amount');
	const journalModeSel = document.getElementById('ifs_educore_journal_mode');
	const journalPanel   = document.getElementById('ifs_journal_mode_panel');
	const savedCategory  = addAcctRoot.getAttribute('data-saved-category') || '';

	const incomeCategories = [
		'Tuition & Academic Fees',
		'Admission & Registration Fees',
		'Government Grants & Subsidies',
		'Donations & Corporate Sponsorships',
		'Facility & Auditorium Rental',
		'Exam Sheet & Form Sales',
		'Bank Interest & Investments',
		'Miscellaneous Income'
	];

	const expenseCategories = [
		'Staff Salaries & Remunerations',
		'Utility Bills (Electricity, Gas, Water)',
		'Campus Maintenance & Repairs',
		'Office & Laboratory Stationery',
		'Property Lease & Campus Rent',
		'Student Welfare & Sports Events',
		'Software Licenses & IT Hosting',
		'Depreciation & Bank Charges',
		'Miscellaneous Expenses'
	];

	if (journalModeSel && journalPanel) {
		journalModeSel.addEventListener('change', function () {
			if (this.value === 'Double') {
				journalPanel.classList.add('is-active');
			} else {
				journalPanel.classList.remove('is-active');
			}
		});
	}

	function updateCategories() {
		if (!typeSelect || !categorySelect) return;
		const selectedType = typeSelect.value;
		categorySelect.innerHTML = '';

		const activeList = selectedType === 'Income' ? incomeCategories : expenseCategories;

		activeList.forEach(function (cat) {
			const opt = document.createElement('option');
			opt.value = cat;
			opt.textContent = cat;
			if (savedCategory && savedCategory === cat) {
				opt.selected = true;
			}
			categorySelect.appendChild(opt);
		});

		if (selectedType === 'Income') {
			typeSelect.classList.add('type-income-active');
			typeSelect.classList.remove('type-expense-active');
			if (partyLabel) partyLabel.textContent = 'Received From (Payer)';
		} else {
			typeSelect.classList.add('type-expense-active');
			typeSelect.classList.remove('type-income-active');
			if (partyLabel) partyLabel.textContent = 'Paid To / Vendor Name';
		}
	}

	if (typeSelect) {
		typeSelect.addEventListener('change', updateCategories);
		updateCategories();
	}

	function updatePreview() {
		const tVal = titleInput ? titleInput.value.trim() : '';
		const aVal = amountInput ? parseFloat(amountInput.value) || 0 : 0;

		if (previewTitle) previewTitle.textContent = tVal !== '' ? tVal : 'New General Ledger Voucher';
		if (previewAmount) previewAmount.textContent = '৳' + aVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

		const drEl = document.getElementById('matrix_total_dr');
		const crEl = document.getElementById('matrix_total_cr');
		if (drEl) drEl.textContent = '৳' + aVal.toLocaleString('en-IN', { minimumFractionDigits: 2 });
		if (crEl) crEl.textContent = '৳' + aVal.toLocaleString('en-IN', { minimumFractionDigits: 2 });
	}

	if (titleInput) titleInput.addEventListener('input', updatePreview);
	if (amountInput) amountInput.addEventListener('input', updatePreview);
	if (typeSelect) typeSelect.addEventListener('change', updatePreview);
	updatePreview();

	addAcctRoot.querySelectorAll('.ifs-educore-chip-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (!amountInput) return;
			if (this.id === 'ifs_educore_clear_amt') {
				amountInput.value = '';
			} else {
				const addVal = parseFloat(this.getAttribute('data-add')) || 0;
				const curVal = parseFloat(amountInput.value) || 0;
				amountInput.value = (curVal + addVal).toFixed(2);
			}
			amountInput.dispatchEvent(new Event('input'));
			updatePreview();
		});
	});

	function inWords(num) {
		const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen '];
		const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
		const s = num.toString();
		if (s.length > 9) return 'overflow';
		const n = ('000000000' + s).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{1})(\d{2})$/);
		if (!n) return '';
		let str = '';
		str += n[1] != 0 ? (a[Number(n[1])] || b[n[1][0]] + ' ' + a[n[1][1]]) + 'Crore ' : '';
		str += n[2] != 0 ? (a[Number(n[2])] || b[n[2][0]] + ' ' + a[n[2][1]]) + 'Lakh ' : '';
		str += n[3] != 0 ? (a[Number(n[3])] || b[n[3][0]] + ' ' + a[n[3][1]]) + 'Thousand ' : '';
		str += n[4] != 0 ? (a[Number(n[4])] || b[n[4][0]] + ' ' + a[n[4][1]]) + 'Hundred ' : '';
		str += n[5] != 0 ? (str != '' ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5][1]]) : '';
		return str ? str.trim() + ' Taka Only' : '';
	}

	if (amountInput && wordsPreview) {
		amountInput.addEventListener('input', function () {
			const val = Math.floor(parseFloat(this.value) || 0);
			wordsPreview.textContent = val > 0 ? inWords(val) : '';
		});
		if (amountInput.value) {
			const initialVal = Math.floor(parseFloat(amountInput.value) || 0);
			if (initialVal > 0) wordsPreview.textContent = inWords(initialVal);
		}
	}
});