<?php
/**
 * Render Core Student Comprehensive Profile Single View
 * Architecture: Neo-Bento Dashboard with Interactive Tab Matrix
 * Database Scope: sms_students, sms_results, sms_exams, sms_fees, sms_attendance, sms_staff
 * File: inc/students/student-view.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access safety buffer.
}

if ( ! function_exists( 'educore_student_view_get_table' ) ) {
	/**
	 * Resolve database table name for student profile module.
	 *
	 * @param string $key Table short key.
	 * @return string Full table name.
	 */
	function educore_student_view_get_table( $key ) {
		global $wpdb;
		if ( function_exists( 'educore_get_table_name' ) ) {
			$tbl = educore_get_table_name( $key );
			if ( ! empty( $tbl ) ) {
				return $tbl;
			}
		}
		return $wpdb->prefix . 'sms_' . $key;
	}
}

/**
 * Render Core Student Comprehensive Profile Single View & Dashboard
 */
function educore_student_profile_view() {
	if ( ! function_exists( 'educore_has_access' ) || ! educore_has_access( array( 'administrator', 'teacher' ) ) ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient administrative permissions to access this page.', 'ifsedu-school-management' ) );
		}
	}

	global $wpdb;
	$is_admin = current_user_can( 'manage_options' );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$student_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	if ( ! $student_id ) {
		echo '<div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:16px; border-radius:12px; margin:20px 20px 20px 0; font-weight:700;">' . esc_html__( 'Invalid student ID provided.', 'ifsedu-school-management' ) . '</div>';
		return;
	}

	$table_students   = educore_student_view_get_table( 'students' );
	$results_table    = educore_student_view_get_table( 'results' );
	$exams_table      = educore_student_view_get_table( 'exams' );
	$fees_table       = educore_student_view_get_table( 'fees' );
	$attendance_table = educore_student_view_get_table( 'attendance' );
	$staff_table      = educore_student_view_get_table( 'staff' );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$student = $wpdb->get_row(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE id = %d LIMIT 1',
			$table_students,
			$student_id
		)
	);

	if ( ! $student ) {
		echo '<div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:16px; border-radius:12px; margin:20px 20px 20px 0; font-weight:700;">' . esc_html__( 'Student record not found in system database.', 'ifsedu-school-management' ) . '</div>';
		return;
	}

	// Query Referred Staff Member for Financial Waiver if assigned.
	$referred_staff_name = '—';
	if ( ! empty( $student->waiver_staff_id ) && 0 < (int) $student->waiver_staff_id ) {
		$staff_row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT full_name, designation, staff_type FROM %i WHERE id = %d LIMIT 1',
				$staff_table,
				(int) $student->waiver_staff_id
			)
		);
		if ( $staff_row ) {
			$referred_staff_name = (string) $staff_row->full_name . ' (' . (string) $staff_row->designation . ' - ' . (string) $staff_row->staff_type . ')';
		}
	}

	// Query exam results.
	$exam_results = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT r.id, r.exam_id, r.subject_name, r.total_marks, r.obtained_marks, r.grade, r.gpa, e.exam_name 
			 FROM %i r 
			 LEFT JOIN %i e ON r.exam_id = e.id 
			 WHERE r.student_id = %d 
			 ORDER BY r.id DESC',
			$results_table,
			$exams_table,
			(int) $student->id
		)
	);

	// Fast SQL Financial Aggregation + Recent 50 Invoices.
	$fee_totals = $wpdb->get_row(
		$wpdb->prepare(
			'SELECT COALESCE(SUM(paid_amount), 0) AS total_paid, COALESCE(SUM(due_amount), 0) AS total_due 
			 FROM %i 
			 WHERE student_id = %d',
			$fees_table,
			(int) $student->id
		)
	);
	$total_paid = $fee_totals ? floatval( $fee_totals->total_paid ) : 0.00;
	$total_due  = $fee_totals ? floatval( $fee_totals->total_due ) : 0.00;

	$fee_ledgers = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT invoice_id, fee_month, fee_year, fee_type, net_payable, paid_amount, due_amount, payment_status 
			 FROM %i 
			 WHERE student_id = %d 
			 ORDER BY id DESC 
			 LIMIT 50',
			$fees_table,
			(int) $student->id
		)
	);

	// Overall Attendance Ratio via SQL Aggregation + Recent 30 Logs.
	$att_stats = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT 
				COUNT(id) AS total_days,
				SUM(CASE WHEN LOWER(TRIM(status)) = 'present' THEN 1 ELSE 0 END) AS total_present
			 FROM %i 
			 WHERE student_id = %d",
			$attendance_table,
			(int) $student->id
		)
	);
	$total_days       = $att_stats ? intval( $att_stats->total_days ) : 0;
	$total_present    = $att_stats ? intval( $att_stats->total_present ) : 0;
	$attendance_ratio = 0 < $total_days ? round( ( $total_present / $total_days ) * 100, 1 ) : 0;

	$attendance_logs = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT attendance_date, status 
			 FROM %i 
			 WHERE student_id = %d 
			 ORDER BY attendance_date DESC 
			 LIMIT 30',
			$attendance_table,
			(int) $student->id
		)
	);
	// phpcs:enable

	$back_url = admin_url( 'admin.php?page=school_management_system&tab=students&sub=list' );
	$edit_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'students',
			'sub'  => 'edit',
			'id'   => absint( $student->id ),
		),
		admin_url( 'admin.php' )
	);

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_address = get_option( 'educore_school_address', '' );
	$school_phone   = get_option( 'educore_school_phone', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );
	$principal_name = get_option( 'educore_principal_name', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	$name_for_letter = ! empty( $student->full_name ) ? (string) $student->full_name : 'S';
	$first_letter    = function_exists( 'mb_substr' ) ? mb_substr( $name_for_letter, 0, 1, 'utf-8' ) : substr( $name_for_letter, 0, 1 );
	?>

	<style id="educore-student-profile-print-styles">
		.ifs-educore-print-school-banner,
		.ifs-educore-print-sign-footer {
			display: none;
		}
		.ifs-educore-avatar-img {
			width: 86px;
			height: 86px;
			max-width: 86px;
			max-height: 86px;
			border-radius: 16px;
			object-fit: cover;
			border: 2.5px solid #ffffff;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
		}
		.ifs-educore-print-logo {
			width: 48px;
			height: 48px;
			max-width: 48px;
			max-height: 48px;
			object-fit: contain;
		}
	</style>

	<div class="ifs-educore-profile-wrapper" id="ifsPrintableStudentProfile">
		<!-- Printable Institution Header -->
		<div class="ifs-educore-print-school-banner" style="padding:12px 16px; margin-bottom:14px; border:1.5px solid #00523c; border-radius:10px; background:#f8fafc;">
			<div style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
				<div style="display:flex; align-items:center; gap:12px;">
					<?php if ( ! empty( $school_logo ) ) : ?>
						<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="ifs-educore-print-logo" width="48" height="48">
					<?php endif; ?>
					<div>
						<h2 style="margin:0; font-size:18px; font-weight:800; color:#00523c; line-height:1.2;"><?php echo esc_html( (string) $school_name ); ?></h2>
						<?php if ( ! empty( $school_address ) || ! empty( $school_phone ) ) : ?>
							<div style="font-size:11px; color:#475569; font-weight:600; margin-top:2px;">
								<?php echo esc_html( (string) $school_address ); ?>
								<?php if ( ! empty( $school_phone ) ) : ?>
									&nbsp;|&nbsp; <?php esc_html_e( 'Tel:', 'ifsedu-school-management' ); ?> <?php echo esc_html( (string) $school_phone ); ?>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
				<div style="text-align:right;">
					<div style="background:#00523c; color:#ffffff; padding:4px 10px; border-radius:6px; font-size:10.5px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px;">
						<?php esc_html_e( 'Student Dossier', 'ifsedu-school-management' ); ?>
					</div>
					<div style="font-size:10px; color:#64748b; font-weight:700; margin-top:4px;">
						<?php printf( esc_html__( 'Printed: %s', 'ifsedu-school-management' ), esc_html( date_i18n( 'M d, Y' ) ) ); ?>
					</div>
				</div>
			</div>
		</div>

		<!-- Action Bar -->
		<div class="ifs-educore-action-bar no-print">
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn ifs-educore-btn-secondary">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<?php esc_html_e( 'Back to Directory', 'ifsedu-school-management' ); ?>
			</a>
			<div style="display:flex; gap:10px;">
				<button type="button" id="ifs_educore_print_profile_btn" class="ifs-educore-btn ifs-educore-btn-secondary">
					<span class="dashicons dashicons-printer"></span>
					<?php esc_html_e( 'Print Profile', 'ifsedu-school-management' ); ?>
				</button>
				<?php if ( $is_admin ) : ?>
					<a href="<?php echo esc_url( $edit_url ); ?>" class="ifs-educore-btn ifs-educore-btn-primary">
						<span class="dashicons dashicons-edit"></span>
						<?php esc_html_e( 'Edit Profile', 'ifsedu-school-management' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<!-- Banner Card -->
		<div class="ifs-educore-profile-header-card">
			<div class="ifs-educore-hero-flex">
				<div>
					<?php if ( ! empty( $student->photo_url ) ) : ?>
						<img src="<?php echo esc_url( (string) $student->photo_url ); ?>" alt="<?php echo esc_attr( (string) $student->full_name ); ?>" class="ifs-educore-avatar-img" width="86" height="86">
					<?php else : ?>
						<div class="ifs-educore-avatar-placeholder">
							<?php echo esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first_letter, 'utf-8' ) : strtoupper( $first_letter ) ); ?>
						</div>
					<?php endif; ?>
				</div>

				<div>
					<div style="display:flex; align-items:center; gap:12px; margin-bottom:10px;">
						<h2 style="margin:0; font-size:26px; font-weight:800; color:#ffffff;"><?php echo esc_html( (string) $student->full_name ); ?></h2>
						<span style="background:#ffffff; color:#0f172a; padding:3px 12px; border-radius:20px; font-size:12px; font-weight:800;">
							<?php echo esc_html( ucfirst( (string) $student->status ) ); ?>
						</span>
					</div>

					<div style="display:flex; gap:8px; flex-wrap:wrap;">
						<div class="ifs-educore-glass-id-badge"><strong><?php esc_html_e( 'ID:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( strtoupper( (string) $student->student_id ) ); ?></div>
						<div class="ifs-educore-glass-id-badge"><strong><?php esc_html_e( 'Class:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( (string) $student->class_name ); ?></div>
						<div class="ifs-educore-glass-id-badge"><strong><?php esc_html_e( 'Roll:', 'ifsedu-school-management' ); ?></strong> #<?php echo esc_html( (string) $student->roll_no ); ?></div>
						<?php if ( ! empty( $student->section_name ) ) : ?>
							<div class="ifs-educore-glass-id-badge"><strong><?php esc_html_e( 'Section:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( (string) $student->section_name ); ?></div>
						<?php endif; ?>
						<?php if ( ! empty( $student->shift ) && 'No Shift' !== $student->shift ) : ?>
							<div class="ifs-educore-glass-id-badge"><strong><?php esc_html_e( 'Shift:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( (string) $student->shift ); ?></div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<!-- Micro Stats -->
		<div class="ifs-educore-bento-grid">
			<div class="ifs-educore-bento-card">
				<div class="ifs-educore-bento-icon" style="background:#eff6ff; color:#2563eb;"><span class="dashicons dashicons-clipboard"></span></div>
				<div>
					<div style="font-size:11.5px; color:#64748b; font-weight:800; text-transform:capitalize;"><?php esc_html_e( 'Exams Evaluated', 'ifsedu-school-management' ); ?></div>
					<div style="font-size:22px; font-weight:800; color:#0f172a;">
						<?php
						$unique_exams = ! empty( $exam_results ) ? array_unique( array_column( $exam_results, 'exam_id' ) ) : array();
						echo esc_html( (string) count( $unique_exams ) );
						?>
					</div>
				</div>
			</div>

			<div class="ifs-educore-bento-card">
				<div class="ifs-educore-bento-icon" style="background:#ecfdf5; color:#059669;"><span class="dashicons dashicons-yes-alt"></span></div>
				<div>
					<div style="font-size:11.5px; color:#64748b; font-weight:800; text-transform:capitalize;"><?php esc_html_e( 'Attendance Ratio', 'ifsedu-school-management' ); ?></div>
					<div style="font-size:22px; font-weight:800; color:#059669;"><?php echo esc_html( (string) $attendance_ratio ); ?>%</div>
				</div>
			</div>

			<div class="ifs-educore-bento-card">
				<div class="ifs-educore-bento-icon" style="background:#f0fdf4; color:#00523c;"><span class="dashicons dashicons-money-alt"></span></div>
				<div>
					<div style="font-size:11.5px; color:#64748b; font-weight:800; text-transform:capitalize;"><?php esc_html_e( 'Total Fees Paid', 'ifsedu-school-management' ); ?></div>
					<div style="font-size:22px; font-weight:800; color:#00523c;">৳<?php echo esc_html( number_format( $total_paid, 2 ) ); ?></div>
				</div>
			</div>

			<div class="ifs-educore-bento-card">
				<div class="ifs-educore-bento-icon" style="background:#fef2f2; color:#dc2626;"><span class="dashicons dashicons-warning"></span></div>
				<div>
					<div style="font-size:11.5px; color:#64748b; font-weight:800; text-transform:capitalize;"><?php esc_html_e( 'Total Due Balance', 'ifsedu-school-management' ); ?></div>
					<div style="font-size:22px; font-weight:800; color:#dc2626;">৳<?php echo esc_html( number_format( $total_due, 2 ) ); ?></div>
				</div>
			</div>
		</div>

		<!-- Navigation Tabs -->
		<div class="ifs-educore-profile-tabs no-print">
			<button type="button" class="nav-link active" data-target="ifs_educore_details_tab">
				<span class="dashicons dashicons-admin-users"></span>
				<?php esc_html_e( 'Personal & Academic Info', 'ifsedu-school-management' ); ?>
			</button>
			<button type="button" class="nav-link" data-target="ifs_educore_parents_tab">
				<span class="dashicons dashicons-groups"></span>
				<?php esc_html_e( 'Parents & Guardian', 'ifsedu-school-management' ); ?>
			</button>
			<button type="button" class="nav-link" data-target="ifs_educore_waiver_tab">
				<span class="dashicons dashicons-tag"></span>
				<?php esc_html_e( 'Financial Waiver', 'ifsedu-school-management' ); ?>
			</button>
			<button type="button" class="nav-link" data-target="ifs_educore_history_tab">
				<span class="dashicons dashicons-welcome-learn-more"></span>
				<?php esc_html_e( 'Previous History & Misc', 'ifsedu-school-management' ); ?>
			</button>
			<button type="button" class="nav-link" data-target="ifs_educore_results_tab">
				<span class="dashicons dashicons-awards"></span>
				<?php esc_html_e( 'Academic Results', 'ifsedu-school-management' ); ?>
			</button>
			<button type="button" class="nav-link" data-target="ifs_educore_payments_tab">
				<span class="dashicons dashicons-tickets-alt"></span>
				<?php esc_html_e( 'Fee History', 'ifsedu-school-management' ); ?>
			</button>
			<button type="button" class="nav-link" data-target="ifs_educore_attendance_tab">
				<span class="dashicons dashicons-calendar-alt"></span>
				<?php esc_html_e( 'Attendance Logs', 'ifsedu-school-management' ); ?>
			</button>
		</div>

		<!-- Tab Workspace -->
		<div class="ifs-educore-tab-workspace">

			<!-- 1. Personal & Academic Info Tab -->
			<div id="ifs_educore_details_tab" class="ifs-educore-tab-content-block">
				<div class="ifs-educore-grid-2col">
					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-welcome-learn-more"></span> <?php esc_html_e( 'Academic Information', 'ifsedu-school-management' ); ?></div>
						<table class="ifs-educore-profile-table">
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Student Unique ID', 'ifsedu-school-management' ); ?></td><td style="font-weight:700; color:#0f172a;"><?php echo esc_html( strtoupper( (string) $student->student_id ) ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Academic Class', 'ifsedu-school-management' ); ?></td><td style="font-weight:700; color:#00523c;"><?php echo esc_html( (string) $student->class_name ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Section / Group', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->section_name ) ? esc_html( (string) $student->section_name ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Academic Shift', 'ifsedu-school-management' ); ?></td><td><span style="font-weight:700; color:#00523c;"><?php echo ! empty( $student->shift ) ? esc_html( (string) $student->shift ) : esc_html__( 'No Shift', 'ifsedu-school-management' ); ?></span></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Roll Number', 'ifsedu-school-management' ); ?></td><td style="font-weight:700;">#<?php echo esc_html( (string) $student->roll_no ); ?></td></tr>
							<tr>
								<td class="ifs-educore-label-bg"><?php esc_html_e( 'Admission Date', 'ifsedu-school-management' ); ?></td>
								<td>
									<?php
									$adm_time = ( ! empty( $student->admission_date ) && '0000-00-00' !== $student->admission_date && '1970-01-01' !== $student->admission_date ) ? strtotime( (string) $student->admission_date ) : false;
									echo esc_html( $adm_time ? date_i18n( 'd M Y', $adm_time ) : '—' );
									?>
								</td>
							</tr>
							<tr>
								<td class="ifs-educore-label-bg"><?php esc_html_e( 'Fee Start Date', 'ifsedu-school-management' ); ?></td>
								<td style="font-weight:700; color:#2563eb;">
									<?php
									$fee_start_time = ( ! empty( $student->fee_start_date ) && '0000-00-00' !== $student->fee_start_date ) ? strtotime( (string) $student->fee_start_date ) : false;
									echo esc_html( $fee_start_time ? date_i18n( 'd M Y', $fee_start_time ) : esc_html__( 'From Admission', 'ifsedu-school-management' ) );
									?>
								</td>
							</tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Residential Status', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->residential_status ) ? esc_html( (string) $student->residential_status ) : esc_html__( 'Non-Residential', 'ifsedu-school-management' ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?></td><td><span style="font-weight:700; color:<?php echo ( 'active' === strtolower( (string) $student->status ) ) ? '#059669' : '#dc2626'; ?>;"><?php echo esc_html( ucfirst( (string) $student->status ) ); ?></span></td></tr>
						</table>
					</div>

					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-id-alt"></span> <?php esc_html_e( 'Basic Identity Profile', 'ifsedu-school-management' ); ?></div>
						<table class="ifs-educore-profile-table">
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Full Name (English)', 'ifsedu-school-management' ); ?></td><td style="font-weight:700;"><?php echo esc_html( (string) $student->full_name ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Birth Reg. Number', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->birth_reg_no ) ? esc_html( (string) $student->birth_reg_no ) : '—'; ?></td></tr>
							<tr>
								<td class="ifs-educore-label-bg"><?php esc_html_e( 'Date of Birth', 'ifsedu-school-management' ); ?></td>
								<td>
									<?php
									$dob_time = ( ! empty( $student->dob ) && '0000-00-00' !== $student->dob && '1970-01-01' !== $student->dob ) ? strtotime( (string) $student->dob ) : false;
									echo esc_html( $dob_time ? date_i18n( 'd M Y', $dob_time ) : '—' );
									?>
								</td>
							</tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Birth District', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->birth_place ) ? esc_html( (string) $student->birth_place ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Gender', 'ifsedu-school-management' ); ?></td><td><?php echo esc_html( ucfirst( (string) $student->gender ) ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Blood Group', 'ifsedu-school-management' ); ?></td><td><strong style="color:#dc2626;"><?php echo ! empty( $student->blood_group ) ? esc_html( (string) $student->blood_group ) : '—'; ?></strong></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Religion', 'ifsedu-school-management' ); ?></td><td><?php echo esc_html( (string) $student->religion ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Nationality', 'ifsedu-school-management' ); ?></td><td><?php echo esc_html( (string) $student->nationality ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Quota Category', 'ifsedu-school-management' ); ?></td><td><?php echo esc_html( (string) $student->quota ); ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Student Mobile', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->student_phone ) ? esc_html( (string) $student->student_phone ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Student Email', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->student_email ) ? esc_html( (string) $student->student_email ) : '—'; ?></td></tr>
						</table>
					</div>
				</div>

				<div class="ifs-educore-grid-2col" style="margin-bottom: 0;">
					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-location"></span> <?php esc_html_e( 'Present Address', 'ifsedu-school-management' ); ?></div>
						<div style="padding:14px 16px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; color:#334155; font-size:13px; line-height:1.55; min-height:54px;">
							<?php echo ! empty( $student->address ) ? nl2br( esc_html( (string) $student->address ) ) : esc_html__( 'No registered present address found.', 'ifsedu-school-management' ); ?>
						</div>
					</div>
					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-admin-home"></span> <?php esc_html_e( 'Permanent Address', 'ifsedu-school-management' ); ?></div>
						<div style="padding:14px 16px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; color:#334155; font-size:13px; line-height:1.55; min-height:54px;">
							<?php echo ! empty( $student->permanent_address ) ? nl2br( esc_html( (string) $student->permanent_address ) ) : esc_html__( 'Same as present address or not provided.', 'ifsedu-school-management' ); ?>
						</div>
					</div>
				</div>
			</div>

			<!-- 2. Parents & Guardian Tab -->
			<div id="ifs_educore_parents_tab" class="ifs-educore-tab-content-block" style="display:none;">
				<div class="ifs-educore-grid-2col">
					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-businessman"></span> <?php esc_html_e( 'Father Information', 'ifsedu-school-management' ); ?></div>
						<table class="ifs-educore-profile-table">
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Father Name (English)', 'ifsedu-school-management' ); ?></td><td style="font-weight:700;"><?php echo ! empty( $student->father_name ) ? esc_html( (string) $student->father_name ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Father NID', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->father_nid ) ? esc_html( (string) $student->father_nid ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Father Phone', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->father_phone ) ? esc_html( (string) $student->father_phone ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Father Profession', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->father_profession ) ? esc_html( (string) $student->father_profession ) : '—'; ?></td></tr>
						</table>
					</div>

					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-businesswoman"></span> <?php esc_html_e( 'Mother Information', 'ifsedu-school-management' ); ?></div>
						<table class="ifs-educore-profile-table">
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Mother Name (English)', 'ifsedu-school-management' ); ?></td><td style="font-weight:700;"><?php echo ! empty( $student->mother_name ) ? esc_html( (string) $student->mother_name ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Mother NID', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->mother_nid ) ? esc_html( (string) $student->mother_nid ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Mother Phone', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->mother_phone ) ? esc_html( (string) $student->mother_phone ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Mother Profession', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->mother_profession ) ? esc_html( (string) $student->mother_profession ) : '—'; ?></td></tr>
						</table>
					</div>
				</div>

				<div style="margin-top: 10px;">
					<div class="ifs-educore-section-title"><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Legal Guardian Details (SMS Notifications Contact)', 'ifsedu-school-management' ); ?></div>
					<table class="ifs-educore-profile-table">
						<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Guardian Name', 'ifsedu-school-management' ); ?></td><td style="font-weight:700; color:#0f172a;"><?php echo ! empty( $student->guardian_name ) ? esc_html( (string) $student->guardian_name ) : esc_html( (string) $student->father_name ); ?></td></tr>
						<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Guardian Phone (SMS)', 'ifsedu-school-management' ); ?></td><td style="font-weight:700; color:#00523c;"><?php echo ! empty( $student->guardian_phone ) ? esc_html( (string) $student->guardian_phone ) : '—'; ?></td></tr>
						<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Relation with Student', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->guardian_relation ) ? esc_html( (string) $student->guardian_relation ) : esc_html__( 'Father', 'ifsedu-school-management' ); ?></td></tr>
						<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Guardian NID / Annual Income', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->guardian_nid ) ? esc_html( (string) $student->guardian_nid ) : ( ! empty( $student->guardian_income ) ? esc_html( (string) $student->guardian_income ) : '—' ); ?></td></tr>
					</table>
				</div>
			</div>

			<!-- 3. Financial Waiver Tab -->
			<div id="ifs_educore_waiver_tab" class="ifs-educore-tab-content-block" style="display:none;">
				<div class="ifs-educore-section-title"><span class="dashicons dashicons-tag"></span> <?php esc_html_e( 'Financial Waiver & Faculty Reference Details', 'ifsedu-school-management' ); ?></div>

				<div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:20px; margin-bottom:16px;">
					<table class="ifs-educore-profile-table">
						<tr>
							<td class="ifs-educore-label-bg"><?php esc_html_e( 'All-Time Waiver / Discount', 'ifsedu-school-management' ); ?></td>
							<td>
								<span style="font-size:20px; font-weight:800; color:#00523c;">
									<?php echo esc_html( number_format( (float) ( $student->waiver_percentage ?? 0 ), 2 ) ); ?>%
								</span>
								<small style="color:#166534; font-weight:600; display:block; margin-top:2px;">
									<?php esc_html_e( 'Automatically applied to all monthly tuition fee invoices.', 'ifsedu-school-management' ); ?>
								</small>
							</td>
						</tr>
						<tr>
							<td class="ifs-educore-label-bg"><?php esc_html_e( 'Referred Teacher / Staff', 'ifsedu-school-management' ); ?></td>
							<td style="font-weight:700; color:#0f172a; font-size:13.5px;">
								<?php echo esc_html( $referred_staff_name ); ?>
							</td>
						</tr>
						<tr>
							<td class="ifs-educore-label-bg"><?php esc_html_e( 'Fee Effective Start Date', 'ifsedu-school-management' ); ?></td>
							<td style="font-weight:700; color:#2563eb;">
								<?php
								$fee_date_time = ( ! empty( $student->fee_start_date ) && '0000-00-00' !== $student->fee_start_date ) ? strtotime( (string) $student->fee_start_date ) : false;
								echo esc_html( $fee_date_time ? date_i18n( 'd F, Y', $fee_date_time ) : esc_html__( 'From Admission Date', 'ifsedu-school-management' ) );
								?>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<!-- 4. Previous History & Misc Tab -->
			<div id="ifs_educore_history_tab" class="ifs-educore-tab-content-block" style="display:none;">
				<div class="ifs-educore-grid-2col">
					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-building"></span> <?php esc_html_e( 'Previous Academic Background', 'ifsedu-school-management' ); ?></div>
						<table class="ifs-educore-profile-table">
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Previous School Name', 'ifsedu-school-management' ); ?></td><td style="font-weight:700;"><?php echo ! empty( $student->prev_school_name ) ? esc_html( (string) $student->prev_school_name ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Previous Institute EIIN', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->prev_eiin ) ? esc_html( (string) $student->prev_eiin ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Last Passed Class', 'ifsedu-school-management' ); ?></td><td><?php echo ! empty( $student->prev_class ) ? esc_html( (string) $student->prev_class ) : '—'; ?></td></tr>
							<tr><td class="ifs-educore-label-bg"><?php esc_html_e( 'Obtained GPA / Marks', 'ifsedu-school-management' ); ?></td><td style="font-weight:700; color:#00523c;"><?php echo ! empty( $student->prev_gpa ) ? esc_html( (string) $student->prev_gpa ) : '—'; ?></td></tr>
						</table>
					</div>

					<div>
						<div class="ifs-educore-section-title"><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'Co-Curricular & Extracurricular Activities', 'ifsedu-school-management' ); ?></div>
						<div style="padding:18px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:12px;">
							<?php
							if ( ! empty( $student->co_curricular ) ) :
								$activities = explode( ',', (string) $student->co_curricular );
								?>
								<div style="display:flex; flex-wrap:wrap; gap:8px;">
									<?php foreach ( $activities as $act ) : ?>
										<span style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-weight:700; padding:6px 14px; border-radius:20px; font-size:12px;">
											<span class="dashicons dashicons-yes" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span> <?php echo esc_html( trim( $act ) ); ?>
										</span>
									<?php endforeach; ?>
								</div>
							<?php else : ?>
								<p style="color:#94a3b8; margin:0;"><?php esc_html_e( 'No co-curricular activities selected.', 'ifsedu-school-management' ); ?></p>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>

			<!-- 5. Results Tab -->
			<div id="ifs_educore_results_tab" class="ifs-educore-tab-content-block" style="display:none;">
				<div class="ifs-educore-section-title"><?php esc_html_e( 'Academic Marks Matrix', 'ifsedu-school-management' ); ?></div>

				<?php
				$grouped_results = array();
				if ( ! empty( $exam_results ) ) {
					foreach ( $exam_results as $res ) {
						$grouped_results[ (string) $res->exam_name ][] = $res;
					}
				}

				if ( ! empty( $grouped_results ) ) :
					foreach ( $grouped_results as $exam_title => $results ) :
						$total_obtained = 0;
						$total_max      = 0;
						$sum_gpa        = 0;
						$has_failed     = false;

						foreach ( $results as $r ) {
							$total_obtained += floatval( $r->obtained_marks );
							$total_max      += floatval( $r->total_marks );
							$sum_gpa        += floatval( $r->gpa );
							if ( 'F' === strtoupper( trim( (string) $r->grade ) ) ) {
								$has_failed = true;
							}
						}

						$sub_count    = count( $results );
						$avg_gpa      = 0 < $sub_count ? ( $sum_gpa / $sub_count ) : 0;
						$final_gpa    = $has_failed ? '0.00' : number_format( $avg_gpa, 2 );
						$pass_status  = $has_failed ? esc_html__( 'Failed', 'ifsedu-school-management' ) : esc_html__( 'Passed', 'ifsedu-school-management' );
						$status_color = $has_failed ? '#dc2626' : '#059669';
						?>
					<div class="ifs-educore-exam-card">
						<div class="ifs-educore-exam-header">
							<div class="ifs-educore-exam-title">
								<span class="dashicons dashicons-awards" style="color: #00523c;"></span>
								<?php echo esc_html( (string) $exam_title ); ?>
							</div>
							<span style="font-size: 12px; font-weight: 700; color: #64748b; background: #e2e8f0; padding: 4px 12px; border-radius: 20px;">
								<?php echo esc_html( (string) $sub_count ); ?> <?php esc_html_e( 'Subjects Evaluated', 'ifsedu-school-management' ); ?>
							</span>
						</div>

						<div style="overflow-x:auto;">
							<table class="ifs-educore-data-responsive-table" style="border: none; border-radius: 0;">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Subject Title', 'ifsedu-school-management' ); ?></th>
										<th><?php esc_html_e( 'Total Marks', 'ifsedu-school-management' ); ?></th>
										<th><?php esc_html_e( 'Obtained Marks', 'ifsedu-school-management' ); ?></th>
										<th><?php esc_html_e( 'Grade', 'ifsedu-school-management' ); ?></th>
										<th><?php esc_html_e( 'GPA', 'ifsedu-school-management' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									foreach ( $results as $res ) :
										$is_f = 'F' === strtoupper( trim( (string) $res->grade ) );
										?>
										<tr>
											<td><strong style="color:#0f172a;"><?php echo esc_html( (string) $res->subject_name ); ?></strong></td>
											<td><?php echo esc_html( (string) floatval( $res->total_marks ) ); ?></td>
											<td><strong style="color:<?php echo esc_attr( $is_f ? '#dc2626' : '#0f172a' ); ?>;"><?php echo esc_html( (string) floatval( $res->obtained_marks ) ); ?></strong></td>
											<td><span style="background:<?php echo esc_attr( $is_f ? '#fef2f2' : '#f1f5f9' ); ?>; color:<?php echo esc_attr( $is_f ? '#dc2626' : 'inherit' ); ?>; padding:3px 8px; border-radius:4px; font-weight:700; border:1px solid <?php echo esc_attr( $is_f ? '#fecaca' : '#cbd5e1' ); ?>;"><?php echo esc_html( (string) $res->grade ); ?></span></td>
											<td><strong style="color:<?php echo esc_attr( $is_f ? '#dc2626' : '#2563eb' ); ?>;"><?php echo esc_html( number_format( floatval( $res->gpa ), 2 ) ); ?></strong></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<div class="ifs-educore-exam-summary">
							<div class="ifs-educore-summary-item">
								<span class="ifs-educore-summary-label"><?php esc_html_e( 'Total Marks', 'ifsedu-school-management' ); ?></span>
								<span class="ifs-educore-summary-value" style="color: #0f172a;"><?php echo esc_html( (string) $total_obtained ); ?> / <?php echo esc_html( (string) $total_max ); ?></span>
							</div>
							<div class="ifs-educore-summary-item">
								<span class="ifs-educore-summary-label"><?php esc_html_e( 'Final GPA', 'ifsedu-school-management' ); ?></span>
								<span class="ifs-educore-summary-value"><?php echo esc_html( (string) $final_gpa ); ?></span>
							</div>
							<div class="ifs-educore-summary-item">
								<span class="ifs-educore-summary-label"><?php esc_html_e( 'Exam Status', 'ifsedu-school-management' ); ?></span>
								<span class="ifs-educore-summary-value" style="color: <?php echo esc_attr( $status_color ); ?>;"><?php echo esc_html( (string) $pass_status ); ?></span>
							</div>
						</div>
					</div>
						<?php
					endforeach;
				else :
					?>
					<div style="text-align:center; color:#94a3b8; padding:40px; background:#f8fafc; border-radius:12px; border:1px dashed #cbd5e1;">
						<span class="dashicons dashicons-welcome-learn-more" style="font-size: 32px; width:32px; height:32px; opacity:0.5; margin-bottom:12px;"></span><br>
						<?php esc_html_e( 'No examination records evaluated for this student yet.', 'ifsedu-school-management' ); ?>
					</div>
				<?php endif; ?>
			</div>

			<!-- 6. Payments Tab -->
			<div id="ifs_educore_payments_tab" class="ifs-educore-tab-content-block" style="display:none;">
				<div class="ifs-educore-section-title"><?php esc_html_e( 'Fee Payment History & Invoices (Recent 50)', 'ifsedu-school-management' ); ?></div>
				<div style="overflow-x:auto;">
					<table class="ifs-educore-data-responsive-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Invoice ID', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Period', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Fee Type', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Net Payable', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Paid Amount', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Due Balance', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							if ( ! empty( $fee_ledgers ) ) :
								foreach ( $fee_ledgers as $fee ) :
									$pay_status   = strtolower( trim( (string) $fee->payment_status ) );
									$status_class = ( 'paid' === $pay_status ) ? 'ifs-educore-status-paid' : ( ( 'partial' === $pay_status ) ? 'ifs-educore-status-partial' : 'ifs-educore-status-unpaid' );
									?>
								<tr>
									<td><code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; border:1px solid #cbd5e1; font-weight:700; color:#0f172a;"><?php echo esc_html( (string) $fee->invoice_id ); ?></code></td>
									<td><?php echo esc_html( (string) $fee->fee_month . ' / ' . (string) $fee->fee_year ); ?></td>
									<td><?php echo esc_html( (string) $fee->fee_type ); ?></td>
									<td>৳<?php echo esc_html( number_format( (float) $fee->net_payable, 2 ) ); ?></td>
									<td style="color:#00523c; font-weight:800;">৳<?php echo esc_html( number_format( (float) $fee->paid_amount, 2 ) ); ?></td>
									<td style="color:#dc2626; font-weight:700;">৳<?php echo esc_html( number_format( (float) $fee->due_amount, 2 ) ); ?></td>
									<td><span class="ifs-educore-badge-status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( ucfirst( (string) $fee->payment_status ) ); ?></span></td>
								</tr>
									<?php
								endforeach;
							else :
								?>
								<tr><td colspan="7" style="text-align:center; color:#94a3b8; padding:30px;"><?php esc_html_e( 'No fee collection logs found.', 'ifsedu-school-management' ); ?></td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<!-- 7. Attendance Tab -->
			<div id="ifs_educore_attendance_tab" class="ifs-educore-tab-content-block" style="display:none;">
				<div class="ifs-educore-section-title"><?php esc_html_e( 'Daily Attendance Audit Logs (Recent 30 Days)', 'ifsedu-school-management' ); ?></div>
				<div style="overflow-x:auto;">
					<table class="ifs-educore-data-responsive-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Date', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Day', 'ifsedu-school-management' ); ?></th>
								<th><?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							if ( ! empty( $attendance_logs ) ) :
								foreach ( $attendance_logs as $att ) :
									$status_lower = strtolower( trim( (string) $att->status ) );
									$badge_color  = ( 'present' === $status_lower ) ? '#059669' : ( ( 'late' === $status_lower ) ? '#d97706' : '#dc2626' );
									$att_time     = ! empty( $att->attendance_date ) ? strtotime( (string) $att->attendance_date ) : false;
									?>
								<tr>
									<td><strong><?php echo esc_html( $att_time ? date_i18n( 'd F, Y', $att_time ) : '—' ); ?></strong></td>
									<td><?php echo esc_html( $att_time ? date_i18n( 'l', $att_time ) : '—' ); ?></td>
									<td><strong style="color:<?php echo esc_attr( $badge_color ); ?>;"><?php echo esc_html( ucfirst( (string) $att->status ) ); ?></strong></td>
								</tr>
									<?php
								endforeach;
							else :
								?>
								<tr><td colspan="3" style="text-align:center; color:#94a3b8; padding:30px;"><?php esc_html_e( 'No daily attendance records logged.', 'ifsedu-school-management' ); ?></td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

		</div>

		<!-- Printable Signature Footer -->
		<div class="ifs-educore-print-sign-footer" style="margin-top:34px; padding-top:12px;">
			<div style="display:flex; justify-content:space-between; align-items:flex-end; gap:24px; text-align:center;">
				<div style="flex:1;">
					<div style="border-top:1px solid #334155; padding-top:4px; font-size:11px; font-weight:700; color:#1e293b;">
						<?php esc_html_e( 'Class Teacher Signature', 'ifsedu-school-management' ); ?>
					</div>
				</div>
				<div style="flex:1;">
					<div style="border-top:1px solid #334155; padding-top:4px; font-size:11px; font-weight:700; color:#1e293b;">
						<?php esc_html_e( 'Guardian Signature', 'ifsedu-school-management' ); ?>
					</div>
				</div>
				<div style="flex:1;">
					<?php if ( ! empty( $principal_sig ) ) : ?>
						<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" style="max-width:105px; max-height:32px; object-fit:contain; display:block; margin:0 auto 3px auto;">
					<?php endif; ?>
					<?php if ( ! empty( $principal_name ) ) : ?>
						<div style="font-size:10.5px; font-weight:700; color:#0f172a; margin-bottom:2px;">(<?php echo esc_html( (string) $principal_name ); ?>)</div>
					<?php endif; ?>
					<div style="border-top:1px solid #334155; padding-top:4px; font-size:11px; font-weight:700; color:#1e293b;">
						<?php esc_html_e( 'Principal / Headmaster', 'ifsedu-school-management' ); ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<script>
	(function() {
		document.addEventListener('DOMContentLoaded', function() {
			var tabButtons = document.querySelectorAll('.ifs-educore-profile-tabs .nav-link');
			var tabContents = document.querySelectorAll('.ifs-educore-tab-content-block');

			tabButtons.forEach(function(btn) {
				btn.addEventListener('click', function() {
					var targetId = this.getAttribute('data-target');
					tabButtons.forEach(function(b) { b.classList.remove('active'); });
					this.classList.add('active');

					tabContents.forEach(function(pane) {
						pane.style.display = (pane.id === targetId) ? 'block' : 'none';
					});
				});
			});

			var printBtn = document.getElementById('ifs_educore_print_profile_btn');
			if (printBtn) {
				printBtn.addEventListener('click', function(e) {
					e.preventDefault();
					e.stopImmediatePropagation();

					var sourceEl = document.getElementById('ifsPrintableStudentProfile');
					if (!sourceEl) {
						window.print();
						return;
					}

					var oldFrame = document.getElementById('educore-student-profile-print-frame');
					if (oldFrame) {
						oldFrame.remove();
					}

					var iframe = document.createElement('iframe');
					iframe.id = 'educore-student-profile-print-frame';
					iframe.style.position = 'fixed';
					iframe.style.right = '0';
					iframe.style.bottom = '0';
					iframe.style.width = '1px';
					iframe.style.height = '1px';
					iframe.style.opacity = '0.01';
					iframe.style.border = '0';
					document.body.appendChild(iframe);

					var clone = sourceEl.cloneNode(true);
					clone.querySelectorAll('.no-print, .dashicons').forEach(function(el) {
						el.remove();
					});

					var banner = clone.querySelector('.ifs-educore-print-school-banner');
					if (banner) {
						banner.style.display = 'block';
					}

					var footerSign = clone.querySelector('.ifs-educore-print-sign-footer');
					if (footerSign) {
						footerSign.style.display = 'block';
					}

					var activeBlock = null;
					clone.querySelectorAll('.ifs-educore-tab-content-block').forEach(function(blk) {
						var disp = (blk.style.display || '').toLowerCase();
						if (!activeBlock && disp !== 'none') {
							activeBlock = blk;
						}
					});

					clone.querySelectorAll('.ifs-educore-tab-content-block').forEach(function(blk, idx) {
						if (activeBlock) {
							blk.style.display = (blk.id === activeBlock.id) ? 'block' : 'none';
						} else {
							blk.style.display = (idx === 0) ? 'block' : 'none';
						}
					});

					var printCss = [
						'@page { size: A4 portrait; margin: 8mm 10mm; }',
						'*, *::before, *::after { box-sizing: border-box; }',
						'body { font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; background: #ffffff; margin: 0; padding: 0; font-size: 12px; line-height: 1.4; -webkit-print-color-adjust: exact; print-color-adjust: exact; }',
						'.ifs-educore-profile-wrapper { max-width: 100%; width: 100%; margin: 0; padding: 0; }',
						'.ifs-educore-profile-header-card { background: linear-gradient(135deg, #00523c 0%, #047857 100%); color: #ffffff; border-radius: 12px; padding: 16px 20px; margin-bottom: 12px; border: 1px solid #00523c; }',
						'.ifs-educore-hero-flex { display: flex; align-items: center; gap: 16px; }',
						'.ifs-educore-avatar-img { width: 78px; height: 78px; border-radius: 14px; object-fit: cover; border: 2px solid #ffffff; flex-shrink: 0; }',
						'.ifs-educore-avatar-placeholder { width: 78px; height: 78px; border-radius: 14px; background: rgba(255,255,255,0.2); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 800; flex-shrink: 0; }',
						'.ifs-educore-glass-id-badge { display: inline-block; background: rgba(255,255,255,0.16); color: #ffffff; padding: 3px 10px; border-radius: 6px; font-size: 11px; margin-right: 6px; margin-top: 4px; border: 1px solid rgba(255,255,255,0.25); }',
						'.ifs-educore-bento-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }',
						'.ifs-educore-bento-card { display: flex; align-items: center; gap: 10px; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 11px; background: #f8fafc; }',
						'.ifs-educore-bento-icon { width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 800; }',
						'.ifs-educore-tab-workspace { background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 14px 16px; }',
						'.ifs-educore-grid-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 12px; }',
						'.ifs-educore-section-title { font-size: 12.5px; font-weight: 800; color: #00523c; margin: 6px 0 8px 0; padding-bottom: 4px; border-bottom: 1.5px solid #e2e8f0; text-transform: uppercase; letter-spacing: 0.3px; }',
						'.ifs-educore-profile-table { width: 100%; border-collapse: collapse; font-size: 11px; }',
						'.ifs-educore-profile-table td { border: 1px solid #cbd5e1; padding: 4.5px 7px; vertical-align: middle; }',
						'.ifs-educore-label-bg { width: 42%; background: #f8fafc; font-weight: 700; color: #334155; }',
						'.ifs-educore-data-responsive-table { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 10px; }',
						'.ifs-educore-data-responsive-table th, .ifs-educore-data-responsive-table td { border: 1px solid #cbd5e1; padding: 4.5px 7px; text-align: left; }',
						'.ifs-educore-data-responsive-table th { background: #f1f5f9; font-weight: 800; color: #0f172a; }',
						'.ifs-educore-exam-card { border: 1px solid #cbd5e1; border-radius: 10px; margin-bottom: 12px; overflow: hidden; }',
						'.ifs-educore-exam-header { display: flex; justify-content: space-between; align-items: center; background: #f8fafc; padding: 8px 12px; border-bottom: 1px solid #cbd5e1; font-weight: 800; }',
						'.ifs-educore-exam-summary { display: flex; justify-content: space-between; background: #f8fafc; padding: 7px 12px; border-top: 1px solid #cbd5e1; font-size: 11px; font-weight: 700; }',
						'img.ifs-educore-print-logo { width: 46px; height: 46px; max-width: 46px; max-height: 46px; object-fit: contain; }',
						'tr, .ifs-educore-bento-card, .ifs-educore-exam-card, .ifs-educore-print-sign-footer { page-break-inside: avoid; break-inside: avoid; }'
					].join('\n');

					var printHtml = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Student Profile</title><style>' + printCss + '</style></head><body>' + clone.outerHTML + '</body></html>';

					var doc = iframe.contentWindow.document;
					doc.open();
					doc.write(printHtml);
					doc.close();

					setTimeout(function() {
						iframe.contentWindow.focus();
						iframe.contentWindow.print();
					}, 350);
				});
			}
		});
	})();
	</script>
	<?php
}