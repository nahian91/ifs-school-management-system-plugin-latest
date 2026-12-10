<?php
/**
 * Enterprise Multi-Role Dashboard Dispatcher & Elite Neo-Bento Matrix
 * File: inc/dashboard.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access safety.
}

/**
 * Enqueue Dashboard Specific CSS & JS
 */
function educore_dashboard_enqueue_assets() {
	wp_enqueue_style( 'educore-dashboard-css', EDUCORE_URL . 'assets/css/dashboard.css', array(), EDUCORE_VERSION );
	wp_enqueue_script( 'educore-dashboard-js', EDUCORE_URL . 'assets/js/dashboard.js', array(), EDUCORE_VERSION, true );
}

/**
 * Main Dashboard View Router
 */
function educore_dashboard_view() {
	$current_user = wp_get_current_user();
	if ( ! $current_user || ! $current_user->exists() ) {
		wp_die( esc_html__( 'You must be logged in to view this page.', 'ifsedu-school-management' ) );
	}

	educore_dashboard_enqueue_assets();

	$roles = (array) $current_user->roles;

	// 1. Administrators and Super Admins always have full access.
	if ( in_array( 'administrator', $roles, true ) || current_user_can( 'manage_options' ) ) {
		educore_admin_dashboard_view( $current_user );
		return;
	}

	// 2. Specific ERP Roles check before generic fallbacks.
	if ( in_array( 'accountant', $roles, true ) ) {
		educore_accountant_dashboard_view( $current_user );
	} elseif ( in_array( 'teacher', $roles, true ) || in_array( 'instructor', $roles, true ) ) {
		educore_teacher_dashboard_view( $current_user );
	} else {
		educore_student_guardian_dashboard_view( $current_user );
	}
}

/**
 * Global Shared User Profile Hero Section
 */
function educore_dashboard_render_hero_profile( $user, $role_title, $extra_meta = array() ) {
	global $wpdb;

	$table_staff    = $wpdb->prefix . 'sms_staff';
	$table_students = $wpdb->prefix . 'sms_students';

	$custom_avatar = '';
	$designation   = '';
	$display_name  = $user->display_name;
	$user_email    = ! empty( $user->user_email ) ? $user->user_email : '';

	// 1. Resolve Profile Details from Staff Table.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! empty( $user_email ) ) {
		$staff_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT full_name, designation, profile_image FROM `{$table_staff}` WHERE wp_user_id = %d OR email = %s LIMIT 1",
				$user->ID,
				$user_email
			)
		);
	} else {
		$staff_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT full_name, designation, profile_image FROM `{$table_staff}` WHERE wp_user_id = %d LIMIT 1",
				$user->ID
			)
		);
	}

	if ( $staff_row ) {
		$display_name  = ! empty( $staff_row->full_name ) ? $staff_row->full_name : $display_name;
		$designation   = $staff_row->designation;
		$custom_avatar = $staff_row->profile_image;
	} elseif ( ! empty( $user_email ) ) {
		// 2. Resolve Profile Details from Student Table.
		$student_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT full_name, photo_url, class_name, section_name, roll_no FROM `{$table_students}` WHERE student_email = %s LIMIT 1",
				$user_email
			)
		);
		if ( $student_row ) {
			$display_name  = ! empty( $student_row->full_name ) ? $student_row->full_name : $display_name;
			$custom_avatar = $student_row->photo_url;
			$designation   = sprintf(
				/* translators: 1: Class name, 2: Section name, 3: Student roll number */
				esc_html__( 'Class %1$s (Sec: %2$s, Roll: #%3$d)', 'ifsedu-school-management' ),
				esc_html( $student_row->class_name ),
				esc_html( $student_row->section_name ? $student_row->section_name : 'A' ),
				intval( $student_row->roll_no )
			);
		}
	}
	// phpcs:enable

	if ( empty( $custom_avatar ) ) {
		$custom_avatar = get_avatar_url( $user->ID, array( 'size' => 128 ) );
	}

	$current_hour = (int) current_time( 'G' );
	$greeting     = __( 'Good Morning', 'ifsedu-school-management' );
	if ( $current_hour >= 12 && $current_hour < 17 ) {
		$greeting = __( 'Good Afternoon', 'ifsedu-school-management' );
	} elseif ( $current_hour >= 17 ) {
		$greeting = __( 'Good Evening', 'ifsedu-school-management' );
	}
	?>
	<div class="ifs-educore-dash-hero-green">
		<div class="ifs-educore-profile-flex">
			<img src="<?php echo esc_url( $custom_avatar ); ?>" alt="<?php esc_attr_e( 'User Avatar', 'ifsedu-school-management' ); ?>" class="ifs-educore-profile-avatar">
			<div>
				<span class="ifs-educore-hero-badge"><?php echo esc_html( $role_title ); ?></span>
				<h2 class="ifs-educore-hero-title">
					<?php
					printf(
						/* translators: 1: Greeting phrase, 2: User display name */
						esc_html__( '%1$s, %2$s', 'ifsedu-school-management' ),
						esc_html( $greeting ),
						esc_html( $display_name )
					);
					?>
				</h2>
				<div class="ifs-educore-hero-meta-strip">
					<?php if ( ! empty( $designation ) ) : ?>
						<span class="ifs-educore-hero-meta-item">
							<span class="dashicons dashicons-id"></span>
							<?php echo esc_html( $designation ); ?>
						</span>
					<?php endif; ?>

					<?php foreach ( $extra_meta as $meta_label => $meta_val ) : ?>
						&bull;
						<span class="ifs-educore-hero-meta-item">
							<strong><?php echo esc_html( $meta_label ); ?>:</strong> <?php echo esc_html( $meta_val ); ?>
						</span>
					<?php endforeach; ?>

					&bull;
					<span class="ifs-educore-hero-meta-item ifs-educore-status-badge">
						<span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'ACCOUNT ACTIVE', 'ifsedu-school-management' ); ?>
					</span>
				</div>
			</div>
		</div>

		<div class="ifs-educore-banner-datetime-pill">
			<div class="ifs-educore-banner-date">
				<span class="dashicons dashicons-calendar-alt"></span>
				<?php echo esc_html( date_i18n( 'l, jS F Y' ) ); ?>
			</div>
			<div class="ifs-educore-banner-clock">
				<span class="dashicons dashicons-clock"></span>
				<span id="educoreLiveClock"><?php echo esc_html( current_time( 'H:i:s' ) ); ?></span>
			</div>
		</div>
	</div>
	<?php
}

// ==============================================================================
// 1. ADMIN / HEADMASTER DASHBOARD
// ==============================================================================
function educore_admin_dashboard_view( $user ) {
	global $wpdb;
	$table_students   = $wpdb->prefix . 'sms_students';
	$table_staff      = $wpdb->prefix . 'sms_staff';
	$table_accounting = $wpdb->prefix . 'sms_accounting';
	$table_fees       = $wpdb->prefix . 'sms_fees';
	$table_exams      = $wpdb->prefix . 'sms_exams';
	$table_attendance = $wpdb->prefix . 'sms_attendance';
	$table_notices    = $wpdb->prefix . 'sms_notices';

	$today_date     = current_time( 'Y-m-d' );
	$cache_key      = 'educore_admin_dash_metrics_' . $today_date;
	$force_refresh  = isset( $_GET['refresh_metrics'] ) && '1' === sanitize_key( wp_unslash( $_GET['refresh_metrics'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cached_metrics = $force_refresh ? false : get_transient( $cache_key );

	if ( false === $cached_metrics || ! is_array( $cached_metrics ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// Single optimized query for student counts (scales fast for 5,000+ students).
		$student_stats   = $wpdb->get_row(
			"SELECT 
				COUNT(id) AS total_students,
				SUM(CASE WHEN gender IN ('Male', 'M') THEN 1 ELSE 0 END) AS male_students
			 FROM `{$table_students}` WHERE status = 'Active'"
		);
		$total_students  = $student_stats ? (int) $student_stats->total_students : 0;
		$male_students   = $student_stats ? (int) $student_stats->male_students : 0;
		$female_students = max( 0, $total_students - $male_students );

		$total_teachers = (int) $wpdb->get_var( "SELECT COUNT(id) FROM `{$table_staff}` WHERE status = 'Active'" );

		$today_start_dt = $today_date . ' 00:00:00';
		$today_end_dt   = $today_date . ' 23:59:59';

		$present_today  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM `{$table_attendance}` WHERE attendance_date = %s AND status = 'Present'", $today_date ) );
		$attendance_pct = $total_students > 0 ? round( ( $present_today / $total_students ) * 100 ) : 0;
		$absent_today   = max( 0, $total_students - $present_today );

		$month_start_dt = current_time( 'Y-m-01' ) . ' 00:00:00';
		$month_end_dt   = current_time( 'Y-m-t' ) . ' 23:59:59';
		$month_start    = current_time( 'Y-m-01' );
		$month_end      = current_time( 'Y-m-t' );

		// Index-friendly range query on payment_date.
		$fee_summary = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT 
					SUM(CASE WHEN payment_date BETWEEN %s AND %s THEN paid_amount ELSE 0 END) AS today_collection,
					SUM(CASE WHEN payment_date BETWEEN %s AND %s THEN paid_amount ELSE 0 END) AS month_collection,
					SUM(CASE WHEN due_amount > 0 THEN due_amount ELSE 0 END) AS pending_dues
				 FROM `{$table_fees}`",
				$today_start_dt,
				$today_end_dt,
				$month_start_dt,
				$month_end_dt
			)
		);

		$today_fee_collection = $fee_summary ? (float) $fee_summary->today_collection : 0.0;
		$month_collections    = $fee_summary ? (float) $fee_summary->month_collection : 0.0;
		$pending_receivables  = $fee_summary ? (float) $fee_summary->pending_dues : 0.0;

		$month_expenses     = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM `{$table_accounting}` WHERE entry_type = 'Expense' AND entry_date BETWEEN %s AND %s", $month_start, $month_end ) );
		$net_operating_cash = $month_collections - $month_expenses;

		$exams_count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM `{$table_exams}`" );

		$class_attendance_summary = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 
					s.class_name,
					COUNT(s.id) as total_enrolled,
					SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count
				 FROM `{$table_students}` s
				 LEFT JOIN `{$table_attendance}` a 
					ON s.id = a.student_id AND a.attendance_date = %s
				 WHERE s.status = 'Active'
				 GROUP BY s.class_name
				 ORDER BY CAST(s.class_name AS UNSIGNED) ASC, s.class_name ASC
				 LIMIT 15",
				$today_date
			)
		);
		// phpcs:enable

		$cached_metrics = array(
			'total_students'           => $total_students,
			'male_students'            => $male_students,
			'female_students'          => $female_students,
			'total_teachers'           => $total_teachers,
			'present_today'            => $present_today,
			'attendance_pct'           => $attendance_pct,
			'absent_today'             => $absent_today,
			'today_fee_collection'     => $today_fee_collection,
			'month_collections'        => $month_collections,
			'pending_receivables'      => $pending_receivables,
			'month_expenses'           => $month_expenses,
			'net_operating_cash'       => $net_operating_cash,
			'exams_count'              => $exams_count,
			'class_attendance_summary' => $class_attendance_summary,
		);

		set_transient( $cache_key, $cached_metrics, 2 * MINUTE_IN_SECONDS );
	}

	$total_students           = $cached_metrics['total_students'];
	$male_students            = $cached_metrics['male_students'];
	$female_students          = $cached_metrics['female_students'];
	$total_teachers           = $cached_metrics['total_teachers'];
	$present_today            = $cached_metrics['present_today'];
	$attendance_pct           = $cached_metrics['attendance_pct'];
	$absent_today             = $cached_metrics['absent_today'];
	$today_fee_collection     = $cached_metrics['today_fee_collection'];
	$month_collections        = $cached_metrics['month_collections'];
	$pending_receivables      = $cached_metrics['pending_receivables'];
	$month_expenses           = $cached_metrics['month_expenses'];
	$net_operating_cash       = $cached_metrics['net_operating_cash'];
	$exams_count              = $cached_metrics['exams_count'];
	$class_attendance_summary = $cached_metrics['class_attendance_summary'];

	// Lightweight indexed queries (always live).
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$recent_ledger        = $wpdb->get_results( "SELECT invoice_id, fee_type, payment_method, payment_date, paid_amount FROM `{$table_fees}` ORDER BY id DESC LIMIT 5" );
	$upcoming_exams       = $wpdb->get_results( "SELECT id, exam_name, class_name, start_date FROM `{$table_exams}` ORDER BY id DESC LIMIT 4" );
	$recent_admin_notices = $wpdb->get_results( "SELECT id, title, target_audience, event_date, publish_date, created_at FROM `{$table_notices}` ORDER BY id DESC LIMIT 4" );
	// phpcs:enable

	educore_dashboard_render_hero_profile(
		$user,
		__( 'System Administrator', 'ifsedu-school-management' ),
		array(
			__( 'Students', 'ifsedu-school-management' ) => $total_students,
			__( 'Faculty', 'ifsedu-school-management' )  => $total_teachers,
		)
	);
	?>
	<div class="ifs-educore-dash-root">
		<div class="ifs-educore-grid-3">
			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Total Active Students', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large"><?php echo esc_html( number_format( $total_students ) ); ?></div>
						<span class="ifs-educore-stat-hint">
							(<?php echo esc_html( $male_students ); ?> Male / <?php echo esc_html( $female_students ); ?> Female)
						</span>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-blue">
						<span class="dashicons dashicons-groups"></span>
					</div>
				</div>
				<div class="ifs-educore-stat-footer-row">
					<span class="ifs-educore-text-primary"><?php esc_html_e( 'Academic Classes', 'ifsedu-school-management' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=students&sub=list' ) ); ?>" class="ifs-educore-text-blue"><?php esc_html_e( 'Directory &rarr;', 'ifsedu-school-management' ); ?></a>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Attendance Present Today', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large">
							<?php echo esc_html( number_format( $present_today ) ); ?> <span class="ifs-educore-sub-stat-val ifs-educore-text-green">(<?php echo esc_html( $attendance_pct ); ?>%)</span>
						</div>
						<span class="ifs-educore-stat-hint">
							<?php esc_html_e( 'Real-time classroom sync', 'ifsedu-school-management' ); ?>
						</span>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-green">
						<span class="dashicons dashicons-yes-alt"></span>
					</div>
				</div>
				<div class="ifs-educore-stat-footer-row">
					<span class="ifs-educore-text-green"><?php esc_html_e( 'Active Logins', 'ifsedu-school-management' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=attendance&sub=daily' ) ); ?>" class="ifs-educore-text-green"><?php esc_html_e( 'Attendance &rarr;', 'ifsedu-school-management' ); ?></a>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Absent Count Today', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large ifs-educore-text-red">
							<?php echo esc_html( number_format( $absent_today ) ); ?>
						</div>
						<span class="ifs-educore-stat-hint">
							<?php esc_html_e( 'Requires attention/followup', 'ifsedu-school-management' ); ?>
						</span>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-red">
						<span class="dashicons dashicons-warning"></span>
					</div>
				</div>
				<div class="ifs-educore-stat-footer-row">
					<span class="ifs-educore-badge-pill ifs-educore-pill-red"><?php esc_html_e( 'Unexcused', 'ifsedu-school-management' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=attendance&sub=reports' ) ); ?>" class="ifs-educore-text-red"><?php esc_html_e( 'Logs &rarr;', 'ifsedu-school-management' ); ?></a>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Today\'s Fee Collection', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-financial ifs-educore-text-primary">৳<?php echo esc_html( number_format( $today_fee_collection, 2 ) ); ?></div>
						<span class="ifs-educore-stat-hint">
							<?php esc_html_e( 'Daily cash & online inflows', 'ifsedu-school-management' ); ?>
						</span>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-green">
						<span class="dashicons dashicons-money-alt"></span>
					</div>
				</div>
				<div class="ifs-educore-stat-footer-row">
					<span class="ifs-educore-stat-hint"><?php esc_html_e( 'Daily Inflow', 'ifsedu-school-management' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=fees&sub=collect' ) ); ?>" class="ifs-educore-text-primary"><?php esc_html_e( 'Collect Fee &rarr;', 'ifsedu-school-management' ); ?></a>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Pending Dues (Receivables)', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-financial ifs-educore-text-red">৳<?php echo esc_html( number_format( $pending_receivables, 2 ) ); ?></div>
						<span class="ifs-educore-stat-hint">
							<?php esc_html_e( 'Total outstanding student dues', 'ifsedu-school-management' ); ?>
						</span>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-red">
						<span class="dashicons dashicons-shield-alt"></span>
					</div>
				</div>
				<div class="ifs-educore-stat-footer-row">
					<span class="ifs-educore-stat-hint"><?php esc_html_e( 'Outstanding', 'ifsedu-school-management' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=fees&sub=list' ) ); ?>" class="ifs-educore-text-red"><?php esc_html_e( 'Audit Report &rarr;', 'ifsedu-school-management' ); ?></a>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Faculty & Staff Members', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large"><?php echo esc_html( $total_teachers ); ?></div>
						<span class="ifs-educore-stat-hint">
							<?php esc_html_e( 'Active academic personnel', 'ifsedu-school-management' ); ?>
						</span>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-green">
						<span class="dashicons dashicons-businessman"></span>
					</div>
				</div>
				<div class="ifs-educore-stat-footer-row">
					<span class="ifs-educore-text-green"><?php esc_html_e( 'Active Payroll', 'ifsedu-school-management' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=staff' ) ); ?>" class="ifs-educore-text-primary"><?php esc_html_e( 'Faculty List &rarr;', 'ifsedu-school-management' ); ?></a>
				</div>
			</div>
		</div>

		<div class="ifs-educore-bento-grid-4-sub">
			<div class="ifs-educore-sub-stat-box">
				<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Month Collections (Fees)', 'ifsedu-school-management' ); ?></span>
				<span class="ifs-educore-sub-stat-val ifs-educore-text-primary">৳<?php echo esc_html( number_format( $month_collections, 2 ) ); ?></span>
			</div>
			<div class="ifs-educore-sub-stat-box">
				<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Month General Expenses', 'ifsedu-school-management' ); ?></span>
				<span class="ifs-educore-sub-stat-val ifs-educore-text-red">৳<?php echo esc_html( number_format( $month_expenses, 2 ) ); ?></span>
			</div>
			<div class="ifs-educore-sub-stat-box">
				<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Net Operating Cash (Total)', 'ifsedu-school-management' ); ?></span>
				<span class="ifs-educore-sub-stat-val ifs-educore-text-blue">৳<?php echo esc_html( number_format( $net_operating_cash, 2 ) ); ?></span>
			</div>
			<div class="ifs-educore-sub-stat-box">
				<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Examinations Evaluated', 'ifsedu-school-management' ); ?></span>
				<span class="ifs-educore-sub-stat-val"><?php echo esc_html( $exams_count ); ?></span>
			</div>
		</div>

		<!-- Balanced Columns Layout -->
		<div class="ifs-educore-split-layout">
			<div class="ifs-educore-col">
				<div class="ifs-educore-panel-card">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-admin-generic"></span>
							<?php esc_html_e( 'Administrative Command Dock', 'ifsedu-school-management' ); ?>
						</h3>
						<a href="<?php echo esc_url( add_query_arg( 'refresh_metrics', '1' ) ); ?>" class="ifs-educore-view-all-link" title="<?php esc_attr_e( 'Sync Live Metrics', 'ifsedu-school-management' ); ?>">
							&#x21bb; <?php esc_html_e( 'SYNC', 'ifsedu-school-management' ); ?>
						</a>
					</div>
					<div class="ifs-educore-command-dock-grid">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=students&sub=add' ) ); ?>" class="ifs-educore-command-tile">
							<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Admit Student', 'ifsedu-school-management' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=attendance&sub=daily' ) ); ?>" class="ifs-educore-command-tile">
							<span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e( 'Attendance', 'ifsedu-school-management' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=fees&sub=collect' ) ); ?>" class="ifs-educore-command-tile">
							<span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Collect Fee', 'ifsedu-school-management' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=results&sub=marks' ) ); ?>" class="ifs-educore-command-tile">
							<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Marks Matrix', 'ifsedu-school-management' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=students&sub=id_card' ) ); ?>" class="ifs-educore-command-tile">
							<span class="dashicons dashicons-id"></span> <?php esc_html_e( 'ID Cards', 'ifsedu-school-management' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=accounting&sub=add' ) ); ?>" class="ifs-educore-command-tile">
							<span class="dashicons dashicons-cart"></span> <?php esc_html_e( 'Add Expense', 'ifsedu-school-management' ); ?>
						</a>
					</div>
				</div>

				<div class="ifs-educore-panel-card">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-book-alt"></span>
							<?php esc_html_e( 'Recent Financial Ledger Activity', 'ifsedu-school-management' ); ?>
						</h3>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=fees&sub=list' ) ); ?>" class="ifs-educore-view-all-link"><?php esc_html_e( 'VIEW ALL &rarr;', 'ifsedu-school-management' ); ?></a>
					</div>
					<div class="ifs-educore-table-responsive">
						<table class="ifs-educore-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Reference', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Particulars', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Method', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Date', 'ifsedu-school-management' ); ?></th>
									<th class="ifs-educore-table-cell-right"><?php esc_html_e( 'Amount', 'ifsedu-school-management' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								if ( ! empty( $recent_ledger ) ) :
									foreach ( $recent_ledger as $trx ) :
										$payment_timestamp      = strtotime( $trx->payment_date );
										$payment_date_formatted = $payment_timestamp ? date_i18n( 'd M, Y', $payment_timestamp ) : '—';
										?>
									<tr>
										<td><code>#<?php echo esc_html( $trx->invoice_id ); ?></code></td>
										<td>
											<strong><?php echo esc_html( $trx->fee_type ); ?></strong>
											<span class="ifs-educore-stat-hint"><?php esc_html_e( 'Student Fee Ledger', 'ifsedu-school-management' ); ?></span>
										</td>
										<td><span class="ifs-educore-badge-pill"><?php echo esc_html( $trx->payment_method ); ?></span></td>
										<td><?php echo esc_html( $payment_date_formatted ); ?></td>
										<td class="ifs-educore-table-cell-right"><strong class="ifs-educore-text-green">+৳<?php echo esc_html( number_format( (float) $trx->paid_amount, 2 ) ); ?></strong></td>
									</tr>
										<?php
									endforeach;
								else :
									?>
									<tr><td colspan="5" class="ifs-educore-empty-state-td"><?php esc_html_e( 'No recent financial transactions found.', 'ifsedu-school-management' ); ?></td></tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<!-- Academic Examinations Hub -->
				<div class="ifs-educore-panel-card ifs-card-fill">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-welcome-learn-more"></span>
							<?php esc_html_e( 'Examinations & Assessments Hub', 'ifsedu-school-management' ); ?>
						</h3>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=exams' ) ); ?>" class="ifs-educore-view-all-link"><?php esc_html_e( 'MANAGE EXAMS &rarr;', 'ifsedu-school-management' ); ?></a>
					</div>
					<?php if ( ! empty( $upcoming_exams ) ) : ?>
						<div>
							<?php
							foreach ( $upcoming_exams as $exam ) :
								$exam_timestamp      = ! empty( $exam->start_date ) ? strtotime( $exam->start_date ) : false;
								$exam_date_formatted = $exam_timestamp ? date_i18n( 'd M Y', $exam_timestamp ) : esc_html__( 'Active Session', 'ifsedu-school-management' );
								?>
								<div class="ifs-educore-exam-card-item">
									<div>
										<strong class="ifs-educore-sub-stat-val"><?php echo esc_html( $exam->exam_name ); ?></strong>
										<div class="ifs-educore-stat-hint">
											<?php if ( ! empty( $exam->class_name ) ) : ?>
												<?php esc_html_e( 'Class:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $exam->class_name ); ?> &bull; 
											<?php endif; ?>
											<?php echo esc_html( $exam_date_formatted ); ?>
										</div>
									</div>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=results&sub=marks' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact">
										<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Marks', 'ifsedu-school-management' ); ?>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="ifs-educore-empty-msg"><?php esc_html_e( 'No examination records found. Click below to schedule a new term exam.', 'ifsedu-school-management' ); ?></p>
						<div class="ifs-educore-btn-wrap">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=exams&sub=add' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact">
								<span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'Create Examination', 'ifsedu-school-management' ); ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<div class="ifs-educore-col">
				<!-- Class Attendance Overview -->
				<div class="ifs-educore-panel-card">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-chart-bar"></span>
							<?php esc_html_e( 'Class Attendance Overview', 'ifsedu-school-management' ); ?>
						</h3>
						<span class="ifs-educore-badge-pill"><?php echo esc_html( $attendance_pct ); ?>% Overall</span>
					</div>

					<div class="ifs-educore-progress-box">
						<div class="ifs-educore-progress-info">
							<span><?php esc_html_e( 'PRESENT VS TOTAL ENROLLED', 'ifsedu-school-management' ); ?></span>
							<span><?php echo esc_html( $present_today ); ?> / <?php echo esc_html( $total_students ); ?></span>
						</div>
						<div class="ifs-educore-track">
							<div class="ifs-educore-fill-primary" style="--progress-pct: <?php echo esc_attr( min( 100, $attendance_pct ) ); ?>%;"></div>
						</div>
					</div>

					<!-- Class-Wise Breakdown Progress Bars -->
					<h4 class="ifs-educore-sub-stat-label">
						<?php esc_html_e( 'Class-Wise Attendance Ratio', 'ifsedu-school-management' ); ?>
					</h4>
					<?php if ( ! empty( $class_attendance_summary ) ) : ?>
						<div class="ifs-educore-class-bars-wrapper">
							<?php
							foreach ( $class_attendance_summary as $c_stat ) :
								$c_enrolled = (int) $c_stat->total_enrolled;
								$c_present  = (int) $c_stat->present_count;
								$c_pct      = $c_enrolled > 0 ? round( ( $c_present / $c_enrolled ) * 100 ) : 0;
								$c_name     = preg_match( '/^class\s+/i', $c_stat->class_name ) ? $c_stat->class_name : 'Class ' . $c_stat->class_name;
								?>
								<div>
									<div class="ifs-educore-progress-info">
										<span><?php echo esc_html( $c_name ); ?></span>
										<span class="ifs-educore-text-green"><?php echo esc_html( $c_present ); ?>/<?php echo esc_html( $c_enrolled ); ?> (<?php echo esc_html( $c_pct ); ?>%)</span>
									</div>
									<div class="ifs-educore-track-sm">
										<div class="ifs-educore-fill-gradient" style="--progress-pct: <?php echo esc_attr( min( 100, $c_pct ) ); ?>%;"></div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="ifs-educore-empty-msg"><?php esc_html_e( 'No student enrollment records found to compute class breakdown.', 'ifsedu-school-management' ); ?></p>
					<?php endif; ?>
				</div>

				<!-- Institutional Circulars & Notices -->
				<div class="ifs-educore-panel-card">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-bell"></span>
							<?php esc_html_e( 'Institutional Notices & Feeds', 'ifsedu-school-management' ); ?>
						</h3>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=notices&sub=add' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact">
							+ <?php esc_html_e( 'Publish', 'ifsedu-school-management' ); ?>
						</a>
					</div>
					<?php if ( ! empty( $recent_admin_notices ) ) : ?>
						<div>
							<?php
							foreach ( $recent_admin_notices as $notice ) :
								$n_raw_date       = ( ! empty( $notice->event_date ) && '1970-01-01' !== $notice->event_date ) ? $notice->event_date : ( ! empty( $notice->publish_date ) ? $notice->publish_date : $notice->created_at );
								$n_timestamp      = strtotime( $n_raw_date );
								$n_date_formatted = $n_timestamp ? date_i18n( 'd M Y', $n_timestamp ) : '—';
								$n_aud            = ! empty( $notice->target_audience ) ? $notice->target_audience : 'All';
								?>
								<div class="ifs-educore-notice-list-item">
									<div>
										<strong class="ifs-educore-sub-stat-val"><?php echo esc_html( $notice->title ); ?></strong>
										<div class="ifs-educore-stat-hint">
											<span><?php echo esc_html( $n_date_formatted ); ?></span> &bull; 
											<span class="ifs-educore-badge-pill"><?php echo esc_html( $n_aud ); ?></span>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="ifs-educore-empty-msg"><?php esc_html_e( 'No notices published yet.', 'ifsedu-school-management' ); ?></p>
					<?php endif; ?>
				</div>

				<!-- System & Environment Diagnostics -->
				<div class="ifs-educore-panel-card ifs-card-fill ifs-educore-panel-card-muted">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-dashboard"></span>
							<?php esc_html_e( 'System & License Status', 'ifsedu-school-management' ); ?>
						</h3>
						<span class="ifs-educore-online-badge"><?php esc_html_e( 'ONLINE', 'ifsedu-school-management' ); ?></span>
					</div>
					<div class="ifs-educore-system-info">
						<div><strong><?php esc_html_e( 'Software Engine:', 'ifsedu-school-management' ); ?></strong> Educore ERP Enterprise</div>
						<div><strong><?php esc_html_e( 'PHP Version:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( phpversion() ); ?></div>
						<div><strong><?php esc_html_e( 'Database Engine:', 'ifsedu-school-management' ); ?></strong> MySQL <?php echo esc_html( $wpdb->db_version() ); ?></div>
						<div><strong><?php esc_html_e( 'Server Clock:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( current_time( 'Y-m-d H:i:s' ) ); ?></div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

// ==============================================================================
// 2. TEACHER / FACULTY DASHBOARD
// ==============================================================================
function educore_teacher_dashboard_view( $user ) {
	global $wpdb;
	$table_staff            = $wpdb->prefix . 'sms_staff';
	$table_teacher_subjects = $wpdb->prefix . 'sms_teacher_subjects';
	$table_units            = $wpdb->prefix . 'sms_academic_units';
	$table_subjects         = $wpdb->prefix . 'sms_subjects';
	$table_notices          = $wpdb->prefix . 'sms_notices';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$teacher_profile = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, designation, phone FROM `{$table_staff}` WHERE wp_user_id = %d OR email = %s LIMIT 1",
			$user->ID,
			$user->user_email
		)
	);

	$extra_meta = array();
	if ( $teacher_profile ) {
		if ( ! empty( $teacher_profile->designation ) ) {
			$extra_meta[ __( 'Designation', 'ifsedu-school-management' ) ] = $teacher_profile->designation;
		}
		if ( ! empty( $teacher_profile->phone ) ) {
			$extra_meta[ __( 'Phone', 'ifsedu-school-management' ) ] = $teacher_profile->phone;
		}
	}

	$assigned_units_data  = array();
	$unique_classes_count = 0;
	$total_subjects_count = 0;

	if ( $teacher_profile ) {
		$raw_allocations = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 
					ts.id AS assign_id,
					u.id AS class_unit_id,
					u.class_name,
					u.section_name,
					s.id AS subject_id,
					s.subject_name,
					s.subject_code
				 FROM `{$table_teacher_subjects}` ts
				 INNER JOIN `{$table_units}` u ON ts.class_id = u.id
				 INNER JOIN `{$table_subjects}` s ON ts.subject_id = s.id
				 WHERE ts.teacher_id = %d
				 ORDER BY CAST(u.class_name AS UNSIGNED) ASC, u.class_name ASC, u.section_name ASC, s.subject_name ASC",
				$teacher_profile->id
			)
		);

		if ( ! empty( $raw_allocations ) ) {
			$total_subjects_count = count( $raw_allocations );
			foreach ( $raw_allocations as $row ) {
				$group_key = $row->class_name . '|' . $row->section_name;
				if ( ! isset( $assigned_units_data[ $group_key ] ) ) {
					$assigned_units_data[ $group_key ] = array(
						'class_name'   => $row->class_name,
						'section_name' => $row->section_name,
						'unit_id'      => $row->class_unit_id,
						'subjects'     => array(),
					);
				}
				$assigned_units_data[ $group_key ]['subjects'][] = array(
					'id'   => $row->subject_id,
					'name' => $row->subject_name,
					'code' => $row->subject_code,
				);
			}
			$unique_classes_count = count( $assigned_units_data );
		}
	}

	if ( $unique_classes_count > 0 ) {
		$extra_meta[ __( 'Assigned Classes', 'ifsedu-school-management' ) ] = $unique_classes_count . ' Units';
	}

	$teacher_notices = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, title, notice_type, event_date, publish_date, created_at FROM `{$table_notices}` WHERE target_audience IN (%s, %s) ORDER BY id DESC LIMIT 4",
			'All',
			'Teachers'
		)
	);
	// phpcs:enable

	educore_dashboard_render_hero_profile( $user, __( 'Faculty & Teacher Workspace', 'ifsedu-school-management' ), $extra_meta );
	?>
	<div class="ifs-educore-dash-root">
		<div class="ifs-educore-grid-4">
			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Assigned Class Units', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large"><?php echo esc_html( $unique_classes_count ); ?></div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-green">
						<span class="dashicons dashicons-welcome-learn-more"></span>
					</div>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Assigned Subjects', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large"><?php echo esc_html( $total_subjects_count ); ?></div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-blue">
						<span class="dashicons dashicons-book"></span>
					</div>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Academic Term', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-financial ifs-educore-text-green">
							<?php echo esc_html( date_i18n( 'Y' ) . ' Session' ); ?>
						</div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-green">
						<span class="dashicons dashicons-calendar-alt"></span>
					</div>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Faculty Circulars', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-large"><?php echo esc_html( count( $teacher_notices ) ); ?></div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-red">
						<span class="dashicons dashicons-bell"></span>
					</div>
				</div>
			</div>
		</div>

		<div class="ifs-educore-split-layout">
			<div class="ifs-educore-col">
				<div class="ifs-educore-panel-card ifs-card-fill">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-welcome-learn-more"></span>
							<?php esc_html_e( 'Academic Setup: My Assigned Classes & Subjects', 'ifsedu-school-management' ); ?>
						</h3>
					</div>

					<?php if ( ! empty( $assigned_units_data ) ) : ?>
						<div class="ifs-educore-teacher-unit-grid">
							<?php
							foreach ( $assigned_units_data as $unit ) :
								$att_url = add_query_arg(
									array(
										'page'         => 'school_management_system',
										'tab'          => 'attendance',
										'sub'          => 'daily',
										'class_name'   => $unit['class_name'],
										'section_name' => $unit['section_name'],
									),
									admin_url( 'admin.php' )
								);

								$first_sub        = ! empty( $unit['subjects'][0]['name'] ) ? $unit['subjects'][0]['name'] : '';
								$marks_query_args = array(
									'page'         => 'school_management_system',
									'tab'          => 'results',
									'sub'          => 'marks',
									'class_name'   => $unit['class_name'],
									'section_name' => $unit['section_name'],
								);
								if ( $first_sub ) {
									$marks_query_args['subject_name'] = $first_sub;
								}
								$marks_url          = add_query_arg( $marks_query_args, admin_url( 'admin.php' ) );
								$display_class_name = preg_match( '/^class\s+/i', $unit['class_name'] ) ? $unit['class_name'] : 'Class ' . $unit['class_name'];
								?>
								<div class="ifs-educore-teacher-unit-card">
									<div>
										<div class="ifs-educore-panel-header">
											<div>
												<strong class="ifs-educore-sub-stat-val"><?php echo esc_html( $display_class_name ); ?></strong>
												<span class="ifs-educore-stat-hint">
													<?php
													if ( ! empty( $unit['section_name'] ) ) {
														printf(
															/* translators: %s: Section name */
															esc_html__( 'Section: %s', 'ifsedu-school-management' ),
															esc_html( $unit['section_name'] )
														);
													} else {
														esc_html_e( 'All Sections', 'ifsedu-school-management' );
													}
													?>
												</span>
											</div>
											<span class="ifs-educore-badge-pill">
												<?php echo esc_html( count( $unit['subjects'] ) ); ?> <?php esc_html_e( 'Subjects', 'ifsedu-school-management' ); ?>
											</span>
										</div>

										<div class="ifs-educore-btn-wrap">
											<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Assigned Curriculum:', 'ifsedu-school-management' ); ?></span>
											<div class="ifs-educore-subject-tag-list">
												<?php foreach ( $unit['subjects'] as $sub ) : ?>
													<span class="ifs-educore-subject-pill" title="<?php echo esc_attr( $sub['code'] ? 'Code: ' . $sub['code'] : '' ); ?>">
														<span class="dashicons dashicons-book-alt"></span>
														<?php echo esc_html( $sub['name'] ); ?>
													</span>
												<?php endforeach; ?>
											</div>
										</div>
									</div>

									<div class="ifs-educore-teacher-actions-row">
										<a href="<?php echo esc_url( $att_url ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact ifs-educore-w-full">
											<span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e( 'Attendance', 'ifsedu-school-management' ); ?>
										</a>
										<a href="<?php echo esc_url( $marks_url ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact ifs-educore-tile-primary ifs-educore-w-full">
											<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Marks', 'ifsedu-school-management' ); ?>
										</a>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<div class="ifs-educore-empty-box">
							<span class="dashicons dashicons-info ifs-educore-empty-box-icon"></span>
							<p class="ifs-educore-empty-msg">
								<?php esc_html_e( 'No subjects or classes are currently assigned to your teacher account in Academic Setup.', 'ifsedu-school-management' ); ?>
							</p>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<div class="ifs-educore-col">
				<div class="ifs-educore-panel-card ifs-card-fill">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-bell"></span>
							<?php esc_html_e( 'Faculty Circulars & Notices', 'ifsedu-school-management' ); ?>
						</h3>
					</div>
					<?php if ( ! empty( $teacher_notices ) ) : ?>
						<div>
							<?php
							foreach ( $teacher_notices as $n ) :
								$n_category       = ! empty( $n->notice_type ) ? $n->notice_type : 'Notice';
								$n_raw_date       = ( ! empty( $n->event_date ) && '1970-01-01' !== $n->event_date ) ? $n->event_date : ( ! empty( $n->publish_date ) ? $n->publish_date : $n->created_at );
								$n_timestamp      = strtotime( $n_raw_date );
								$n_date_formatted = $n_timestamp ? date_i18n( 'd M Y', $n_timestamp ) : '—';

								$notice_url = add_query_arg(
									array(
										'page' => 'school_management_system',
										'tab'  => 'notices',
										'type' => 'notice',
										'sub'  => 'view',
										'id'   => intval( $n->id ),
									),
									admin_url( 'admin.php' )
								);
								?>
								<div class="ifs-educore-notice-list-item">
									<div>
										<strong class="ifs-educore-sub-stat-val"><?php echo esc_html( $n->title ); ?></strong>
										<div class="ifs-educore-stat-hint">
											<?php echo esc_html( $n_date_formatted ); ?> &bull; 
											<span class="ifs-educore-badge-pill"><?php echo esc_html( $n_category ); ?></span>
										</div>
									</div>
									<a href="<?php echo esc_url( $notice_url ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact">
										<?php esc_html_e( 'Read', 'ifsedu-school-management' ); ?>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="ifs-educore-empty-msg"><?php esc_html_e( 'No notices found.', 'ifsedu-school-management' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<?php
}

// ==============================================================================
// 3. ACCOUNTANT DASHBOARD
// ==============================================================================
function educore_accountant_dashboard_view( $user ) {
	global $wpdb;
	$table_accounting = $wpdb->prefix . 'sms_accounting';
	$table_fees       = $wpdb->prefix . 'sms_fees';
	$table_staff      = $wpdb->prefix . 'sms_staff';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$accountant_profile = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, phone FROM `{$table_staff}` WHERE wp_user_id = %d OR email = %s LIMIT 1",
			$user->ID,
			$user->user_email
		)
	);
	$extra_meta         = array();
	if ( $accountant_profile && ! empty( $accountant_profile->phone ) ) {
		$extra_meta[ __( 'Desk Phone', 'ifsedu-school-management' ) ] = $accountant_profile->phone;
	}

	$today          = current_time( 'Y-m-d' );
	$today_start_dt = $today . ' 00:00:00';
	$today_end_dt   = $today . ' 23:59:59';
	$month_start    = current_time( 'Y-m-01' );
	$month_end      = current_time( 'Y-m-t' );
	$month_start_dt = $month_start . ' 00:00:00';
	$month_end_dt   = $month_end . ' 23:59:59';

	$today_other_income = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM `{$table_accounting}` WHERE entry_type = 'Income' AND entry_date = %s", $today ) );
	$today_fee_income   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(paid_amount) FROM `{$table_fees}` WHERE payment_date BETWEEN %s AND %s", $today_start_dt, $today_end_dt ) );
	$today_income       = $today_other_income + $today_fee_income;

	$month_other_income = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM `{$table_accounting}` WHERE entry_type = 'Income' AND entry_date BETWEEN %s AND %s", $month_start, $month_end ) );
	$month_fee_income   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(paid_amount) FROM `{$table_fees}` WHERE payment_date BETWEEN %s AND %s", $month_start_dt, $month_end_dt ) );
	$month_income       = $month_other_income + $month_fee_income;

	$month_exp = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM `{$table_accounting}` WHERE entry_type = 'Expense' AND entry_date BETWEEN %s AND %s", $month_start, $month_end ) );

	$recent_trans = $wpdb->get_results( "SELECT voucher_no, title, entry_type, amount, entry_date FROM `{$table_accounting}` ORDER BY entry_date DESC, id DESC LIMIT 6" );
	// phpcs:enable

	educore_dashboard_render_hero_profile( $user, __( 'Accounts & Financial Officer', 'ifsedu-school-management' ), $extra_meta );
	?>
	<div class="ifs-educore-dash-root">
		<div class="ifs-educore-grid-3">
			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Today Collected (Fees + Income)', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-financial ifs-educore-text-green">৳<?php echo esc_html( number_format( $today_income, 2 ) ); ?></div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-green">
						<span class="dashicons dashicons-money"></span>
					</div>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Month Collections', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-financial ifs-educore-text-blue">৳<?php echo esc_html( number_format( $month_income, 2 ) ); ?></div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-blue">
						<span class="dashicons dashicons-calendar-alt"></span>
					</div>
				</div>
			</div>

			<div class="ifs-educore-stat-bento">
				<div class="ifs-educore-stat-top-row">
					<div>
						<span class="ifs-educore-sub-stat-label"><?php esc_html_e( 'Month Expenses', 'ifsedu-school-management' ); ?></span>
						<div class="ifs-educore-stat-val-financial ifs-educore-text-red">৳<?php echo esc_html( number_format( $month_exp, 2 ) ); ?></div>
					</div>
					<div class="ifs-educore-stat-icon-badge ifs-educore-pill-red">
						<span class="dashicons dashicons-cart"></span>
					</div>
				</div>
			</div>
		</div>

		<div class="ifs-educore-panel-card">
			<div class="ifs-educore-panel-header">
				<h3 class="ifs-educore-panel-title">
					<span class="dashicons dashicons-list-view"></span>
					<?php esc_html_e( 'Recent Accounting Ledger Records', 'ifsedu-school-management' ); ?>
				</h3>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=accounting&sub=add' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact">
					+ <?php esc_html_e( 'Record Voucher', 'ifsedu-school-management' ); ?>
				</a>
			</div>
			<div class="ifs-educore-table-responsive">
				<table class="ifs-educore-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'ifsedu-school-management' ); ?></th>
							<th><?php esc_html_e( 'Voucher No', 'ifsedu-school-management' ); ?></th>
							<th><?php esc_html_e( 'Title', 'ifsedu-school-management' ); ?></th>
							<th><?php esc_html_e( 'Type', 'ifsedu-school-management' ); ?></th>
							<th class="ifs-educore-table-cell-right"><?php esc_html_e( 'Amount', 'ifsedu-school-management' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						if ( ! empty( $recent_trans ) ) :
							foreach ( $recent_trans as $t ) :
								$trx_timestamp      = strtotime( $t->entry_date );
								$trx_date_formatted = $trx_timestamp ? date_i18n( 'd M Y', $trx_timestamp ) : '—';
								?>
							<tr>
								<td><?php echo esc_html( $trx_date_formatted ); ?></td>
								<td><code><?php echo esc_html( $t->voucher_no ); ?></code></td>
								<td><strong><?php echo esc_html( $t->title ); ?></strong></td>
								<td>
									<span class="ifs-educore-badge-pill <?php echo 'Income' === $t->entry_type ? 'ifs-educore-pill-green' : 'ifs-educore-pill-red'; ?>">
										<?php echo esc_html( $t->entry_type ); ?>
									</span>
								</td>
								<td class="ifs-educore-table-cell-right">
									<strong class="<?php echo 'Income' === $t->entry_type ? 'ifs-educore-text-green' : 'ifs-educore-text-red'; ?>">
										৳<?php echo esc_html( number_format( (float) $t->amount, 2 ) ); ?>
									</strong>
								</td>
							</tr>
								<?php
							endforeach;
						else :
							?>
							<tr><td colspan="5" class="ifs-educore-empty-state-td"><?php esc_html_e( 'No transactions recorded yet.', 'ifsedu-school-management' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<?php
}

// ==============================================================================
// 4. STUDENT / GUARDIAN PORTAL DASHBOARD
// ==============================================================================
function educore_student_guardian_dashboard_view( $user ) {
	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';
	$table_notices  = $wpdb->prefix . 'sms_notices';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$student = null;
	if ( ! empty( $user->user_email ) ) {
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT student_id, full_name, class_name, section_name, roll_no FROM `{$table_students}` WHERE student_email = %s LIMIT 1",
				$user->user_email
			)
		);
	}

	$student_notices = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, title, event_date, publish_date, created_at FROM `{$table_notices}` WHERE target_audience IN (%s, %s) ORDER BY id DESC LIMIT 4",
			'All',
			'Students'
		)
	);
	// phpcs:enable

	$extra_meta = array();
	if ( $student ) {
		$extra_meta[ __( 'Class', 'ifsedu-school-management' ) ]   = $student->class_name;
		$extra_meta[ __( 'Section', 'ifsedu-school-management' ) ] = $student->section_name ? $student->section_name : 'A';
		$extra_meta[ __( 'Roll', 'ifsedu-school-management' ) ]    = '#' . $student->roll_no;
		$extra_meta[ __( 'ID', 'ifsedu-school-management' ) ]      = $student->student_id;
	}

	educore_dashboard_render_hero_profile( $user, __( 'Student & Parent Academic Portal', 'ifsedu-school-management' ), $extra_meta );
	?>
	<div class="ifs-educore-dash-root">
		<div class="ifs-educore-split-layout">
			<div class="ifs-educore-col">
				<div class="ifs-educore-panel-card ifs-card-fill">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-bell"></span>
							<?php esc_html_e( 'School Notices & Announcements', 'ifsedu-school-management' ); ?>
						</h3>
					</div>
					<?php if ( ! empty( $student_notices ) ) : ?>
						<div>
							<?php
							foreach ( $student_notices as $n ) :
								$n_raw_date       = ( ! empty( $n->event_date ) && '1970-01-01' !== $n->event_date ) ? $n->event_date : ( ! empty( $n->publish_date ) ? $n->publish_date : $n->created_at );
								$n_timestamp      = strtotime( $n_raw_date );
								$n_date_formatted = $n_timestamp ? date_i18n( 'd M Y', $n_timestamp ) : '—';

								$notice_url = add_query_arg(
									array(
										'page' => 'school_management_system',
										'tab'  => 'notices',
										'type' => 'notice',
										'sub'  => 'view',
										'id'   => intval( $n->id ),
									),
									admin_url( 'admin.php' )
								);
								?>
								<div class="ifs-educore-notice-list-item">
									<div>
										<strong class="ifs-educore-sub-stat-val"><?php echo esc_html( $n->title ); ?></strong>
										<div class="ifs-educore-stat-hint">
											<?php echo esc_html( $n_date_formatted ); ?>
										</div>
									</div>
									<a href="<?php echo esc_url( $notice_url ); ?>" class="ifs-educore-command-tile ifs-educore-command-row-compact">
										<?php esc_html_e( 'Read', 'ifsedu-school-management' ); ?>
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="ifs-educore-empty-msg"><?php esc_html_e( 'No active notices.', 'ifsedu-school-management' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="ifs-educore-col">
				<div class="ifs-educore-panel-card ifs-card-fill">
					<div class="ifs-educore-panel-header">
						<h3 class="ifs-educore-panel-title">
							<span class="dashicons dashicons-id-alt"></span>
							<?php esc_html_e( 'Student Documents & Cards', 'ifsedu-school-management' ); ?>
						</h3>
					</div>
					<div class="ifs-educore-doc-stack">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=students&sub=id_card' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row">
							<span class="dashicons dashicons-id"></span> 
							<div>
								<strong class="ifs-educore-sub-stat-val"><?php esc_html_e( 'Digital ID Card', 'ifsedu-school-management' ); ?></strong>
								<span class="ifs-educore-stat-hint"><?php esc_html_e( 'Generate & print official school ID', 'ifsedu-school-management' ); ?></span>
							</div>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=students&sub=admit_card' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row">
							<span class="dashicons dashicons-tickets-alt"></span> 
							<div>
								<strong class="ifs-educore-sub-stat-val"><?php esc_html_e( 'Admit Card', 'ifsedu-school-management' ); ?></strong>
								<span class="ifs-educore-stat-hint"><?php esc_html_e( 'Examination entry pass card', 'ifsedu-school-management' ); ?></span>
							</div>
						</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=results&sub=report' ) ); ?>" class="ifs-educore-command-tile ifs-educore-command-row">
							<span class="dashicons dashicons-media-document"></span> 
							<div>
								<strong class="ifs-educore-sub-stat-val"><?php esc_html_e( 'Academic Transcript', 'ifsedu-school-management' ); ?></strong>
								<span class="ifs-educore-stat-hint"><?php esc_html_e( 'Term marksheets & GPA records', 'ifsedu-school-management' ); ?></span>
							</div>
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}