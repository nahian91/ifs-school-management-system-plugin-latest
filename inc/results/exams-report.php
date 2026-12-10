<?php
/**
 * Enterprise Academic Progress Transcript & Tabulation Sheet Engine
 * File: inc/results/exams-report.php
 * Text Domain: ifsedu-school-management
 * Layout: Formal NCTB & Cumulative Term Academic Transcript Specification
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'educore_report_get_table' ) ) {
	/**
	 * Resolve database table name for reports module.
	 *
	 * @param string $key Table short key.
	 * @return string Full table name.
	 */
	function educore_report_get_table( $key ) {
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

if ( ! function_exists( 'educore_report_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized to generate exam reports.
	 */
	function educore_report_user_can_access() {
		global $wpdb;
		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true ) ) {
			return true;
		}
		if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'teacher', 'staff', 'operator', 'instructor', 'academic_coordinator' ) ) ) {
			return true;
		}
		$table_staff = educore_report_get_table( 'staff' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! empty( $current_user->user_email ) ) {
			$staff_exists = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM `{$table_staff}` WHERE status = %s AND (wp_user_id = %d OR email = %s) LIMIT 1",
					'Active',
					$current_user->ID,
					$current_user->user_email
				)
			);
		} else {
			$staff_exists = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM `{$table_staff}` WHERE status = %s AND wp_user_id = %d LIMIT 1",
					'Active',
					$current_user->ID
				)
			);
		}
		// phpcs:enable
		return $staff_exists > 0;
	}
}

if ( ! function_exists( 'educore_get_next_promoted_class_label' ) ) {
	/**
	 * Dynamically resolve the next class label for promotion display.
	 *
	 * @param string $current_class Current class name.
	 * @return string Next class name.
	 */
	function educore_get_next_promoted_class_label( $current_class ) {
		$clean = trim( str_ireplace( 'Class ', '', (string) $current_class ) );
		$map   = array(
			'play'    => 'Nursery',
			'nursery' => 'KG',
			'kg'      => 'One',
			'1'       => 'Two',
			'one'     => 'Two',
			'2'       => 'Three',
			'two'     => 'Three',
			'3'       => 'Four',
			'three'   => 'Four',
			'4'       => 'Five',
			'four'    => 'Five',
			'5'       => 'Six',
			'five'    => 'Six',
			'6'       => 'Seven',
			'six'     => 'Seven',
			'7'       => 'Eight',
			'seven'   => 'Eight',
			'8'       => 'Nine',
			'eight'   => 'Nine',
			'9'       => 'Ten',
			'nine'    => 'Ten',
			'10'      => 'SSC Candidate / XI',
			'ten'     => 'SSC Candidate / XI',
			'11'      => 'Twelve',
			'eleven'  => 'Twelve',
		);

		$key = strtolower( $clean );
		if ( isset( $map[ $key ] ) ) {
			return $map[ $key ];
		}
		if ( is_numeric( $clean ) ) {
			return 'Class ' . ( (int) $clean + 1 );
		}
		return __( 'Next Class', 'ifsedu-school-management' );
	}
}

if ( ! function_exists( 'educore_format_ordinal_rank' ) ) {
	/**
	 * Convert integer rank to ordinal format (1st, 2nd, 3rd, 14th).
	 *
	 * @param int $number Rank position.
	 * @return string Ordinal string.
	 */
	function educore_format_ordinal_rank( $number ) {
		$number = (int) $number;
		if ( $number <= 0 ) {
			return '—';
		}
		$ends = array( 'th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th' );
		if ( ( ( $number % 100 ) >= 11 ) && ( ( $number % 100 ) <= 13 ) ) {
			return $number . 'th';
		}
		return $number . $ends[ $number % 10 ];
	}
}

// --------------------------------------------------------------------------
// 1. AJAX HANDLERS FOR DYNAMIC FILTERING
// --------------------------------------------------------------------------

add_action( 'wp_ajax_ifs_educore_get_sections_by_class', 'ifs_educore_get_sections_by_class_report_handler' );
/**
 * AJAX Handler: Load sections for a given class in reports.
 */
function ifs_educore_get_sections_by_class_report_handler() {
	check_ajax_referer( 'ifs_educore_report_nonce', 'security' );

	if ( ! educore_report_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_units = educore_report_get_table( 'academic_units' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$sections = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT section_name FROM `{$table_units}` WHERE (class_name = %s OR class_name = %s) AND section_name != %s ORDER BY sort_order ASC, section_name ASC",
			$class_name,
			$clean_class,
			''
		)
	);
	// phpcs:enable

	wp_send_json_success( is_array( $sections ) ? $sections : array() );
}

add_action( 'wp_ajax_ifs_educore_get_students_by_class', 'ifs_educore_get_students_by_class_report_handler' );
/**
 * AJAX Handler: Load active students by class and section for reports.
 */
function ifs_educore_get_students_by_class_report_handler() {
	check_ajax_referer( 'ifs_educore_report_nonce', 'security' );

	if ( ! educore_report_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students = educore_report_get_table( 'students' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! empty( $section_name ) ) {
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, student_id, roll_no FROM `{$table_students}` WHERE status = %s AND (class_name = %s OR class_name = %s) AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 1000",
				'Active',
				$class_name,
				$clean_class,
				$section_name
			)
		);
	} else {
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, student_id, roll_no FROM `{$table_students}` WHERE status = %s AND (class_name = %s OR class_name = %s) ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 1000",
				'Active',
				$class_name,
				$clean_class
			)
		);
	}
	// phpcs:enable

	wp_send_json_success( is_array( $students ) ? $students : array() );
}

// --------------------------------------------------------------------------
// 2. MAIN REPORT ENGINE VIEW
// --------------------------------------------------------------------------

/**
 * Render Academic Progress Transcript & Tabulation Sheet View
 */
function educore_exams_report_view() {
	global $wpdb;

	if ( ! educore_report_user_can_access() ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to generate academic reports.', 'ifsedu-school-management' ), 403 );
	}

	$table_students         = educore_report_get_table( 'students' );
	$table_exams            = educore_report_get_table( 'exams' );
	$table_results          = educore_report_get_table( 'results' );
	$table_units            = educore_report_get_table( 'academic_units' );
	$table_subjects         = educore_report_get_table( 'subjects' );
	$table_staff            = educore_report_get_table( 'staff' );
	$table_exam_att         = educore_report_get_table( 'exam_attendance' );
	$table_attendance       = educore_report_get_table( 'attendance' );
	$table_teacher_subjects = educore_report_get_table( 'teacher_subjects' );

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$active_tab_slug = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'results';
	$active_sub_slug = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'reports';

	$filter_exam    = isset( $_GET['exam_id'] ) ? absint( wp_unslash( $_GET['exam_id'] ) ) : 0;
	$report_type    = isset( $_GET['report_type'] ) ? sanitize_key( wp_unslash( $_GET['report_type'] ) ) : 'individual';
	$filter_class   = isset( $_GET['class_name'] ) ? sanitize_text_field( wp_unslash( $_GET['class_name'] ) ) : '';
	$filter_section = isset( $_GET['section_name'] ) ? sanitize_text_field( wp_unslash( $_GET['section_name'] ) ) : '';
	$filter_student = isset( $_GET['student_id'] ) ? absint( wp_unslash( $_GET['student_id'] ) ) : 0;
	// phpcs:enable

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$has_exam_att_table = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_exam_att ) ) === $table_exam_att );

	$exams = $wpdb->get_results(
		"SELECT id, exam_name, class_name, subject_ids, start_date, end_date, att_start_date, att_end_date FROM `{$table_exams}` ORDER BY id DESC LIMIT 200"
	);

	$exam_class_map = array();
	if ( ! empty( $exams ) ) {
		foreach ( $exams as $ex_item ) {
			$exam_class_map[ (int) $ex_item->id ] = array();
			if ( ! empty( $ex_item->class_name ) ) {
				$classes_array                        = array_map( 'trim', explode( ',', (string) $ex_item->class_name ) );
				$exam_class_map[ (int) $ex_item->id ] = array_filter( $classes_array );
			}
		}
	}

	$all_classes_raw = $wpdb->get_col(
		"SELECT DISTINCT class_name FROM `{$table_units}` WHERE class_name != '' ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC"
	);

	if ( ! empty( $all_classes_raw ) && is_array( $all_classes_raw ) ) {
		$all_classes_raw = array_values( array_unique( $all_classes_raw ) );
		usort( $all_classes_raw, 'strnatcasecmp' );
	} else {
		$all_classes_raw = array();
	}

	$available_sections = array();
	if ( ! empty( $filter_class ) ) {
		$clean_class        = trim( str_ireplace( 'Class ', '', $filter_class ) );
		$available_sections = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT section_name FROM `{$table_units}` WHERE (class_name = %s OR class_name = %s) AND section_name != %s ORDER BY sort_order ASC, section_name ASC",
				$filter_class,
				$clean_class,
				''
			)
		);
	}
	// phpcs:enable

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_address = get_option( 'educore_school_address', '' );
	$school_phone   = get_option( 'educore_school_phone', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );
	$principal_name = get_option( 'educore_principal_name', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	$back_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => $active_tab_slug,
			'sub'  => 'marks',
		),
		admin_url( 'admin.php' )
	);

	$report_nonce    = wp_create_nonce( 'ifs_educore_report_nonce' );
	$export_filename = 'tabulation' === $report_type
		? 'Tabulation_Sheet_' . sanitize_file_name( $filter_class ) . '.xls'
		: 'Academic_Transcript_' . $filter_student . '.xls';
	?>

	<style id="educore-transcript-custom-styles">
		.ifs-educore-report-card-container {
			background: #ffffff;
			border: 4px solid #3f5e29;
			outline: 2px solid #84a968;
			outline-offset: -8px;
			padding: 18px 22px;
			max-width: 960px;
			margin: 0 auto;
			box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
			color: #111827;
			font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
			box-sizing: border-box;
		}
		.ifs-transcript-top-banner {
			text-align: center;
			margin-bottom: 4px;
		}
		.ifs-school-name-text {
			font-size: 20px;
			font-weight: 800;
			color: #2f4820;
			margin: 0 0 2px 0;
			line-height: 1.2;
			letter-spacing: 0.3px;
			text-transform: uppercase;
		}
		.ifs-school-address-text {
			font-size: 11px;
			color: #374151;
			font-weight: 600;
			line-height: 1.25;
		}
		.ifs-transcript-exam-heading {
			font-size: 15.5px;
			font-weight: 800;
			color: #2f4820;
			margin: 3px 0 4px 0;
			line-height: 1.2;
		}
		.ifs-transcript-logo-wrap {
			display: flex;
			justify-content: center;
			align-items: center;
			margin: 3px 0 5px 0;
		}
		.ifs-transcript-logo {
			width: 54px;
			height: 54px;
			max-width: 54px;
			max-height: 54px;
			object-fit: contain;
			display: block;
		}
		.ifs-transcript-header-grid {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			gap: 12px;
			margin-bottom: 6px;
		}
		.ifs-transcript-center-meta {
			flex: 1;
			text-align: center;
		}
		.ifs-transcript-title-line {
			text-align: center;
			font-size: 15px;
			font-weight: 900;
			letter-spacing: 0.6px;
			color: #dc2626;
			margin: 0 0 6px 0;
			text-transform: uppercase;
		}
		.ifs-class-sec-roll-box {
			display: flex;
			justify-content: space-between;
			align-items: center;
			border: 1.5px solid #3f5e29;
			padding: 3px 12px;
			font-size: 11.5px;
			font-weight: 700;
			color: #111827;
			background: #ffffff;
			max-width: 460px;
			margin: 0 auto;
		}
		.ifs-grading-scale-table {
			border-collapse: collapse;
			font-size: 8.5px;
			width: 155px;
			background: #ffffff;
		}
		.ifs-grading-scale-table th,
		.ifs-grading-scale-table td {
			border: 1px solid #4b5563;
			padding: 1px 4px;
			text-align: center;
			line-height: 1.15;
		}
		.ifs-grading-scale-table th {
			background: #eef4e8;
			font-weight: 800;
			color: #1f2937;
		}
		.ifs-meta-info-grid {
			display: grid;
			grid-template-columns: 1.15fr 0.85fr;
			gap: 1px 20px;
			margin-bottom: 6px;
			font-size: 11.5px;
			padding: 2px 4px;
		}
		.ifs-meta-row {
			display: flex;
			align-items: baseline;
			padding: 1px 0;
		}
		.ifs-meta-row .lbl {
			width: 130px;
			font-weight: 700;
			color: #1f2937;
			flex-shrink: 0;
		}
		.ifs-meta-row .val {
			flex: 1;
			color: #111827;
			font-weight: 600;
		}
		.ifs-student-highlight-name {
			color: #dc2626 !important;
			font-weight: 800 !important;
			font-size: 12.5px;
			text-transform: uppercase;
		}
		.ifs-student-highlight-red {
			color: #dc2626 !important;
			font-weight: 700 !important;
		}
		.ifs-transcript-marks-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 5px;
			font-size: 10px;
		}
		.ifs-transcript-marks-table th,
		.ifs-transcript-marks-table td {
			padding: 2.5px 4px;
			border: 1px solid #4b5563;
			text-align: center;
			line-height: 1.2;
		}
		.ifs-transcript-marks-table thead th {
			background: #3f5e29;
			color: #ffffff;
			font-weight: 700;
		}
		.ifs-transcript-marks-table tbody td {
			background: #ffffff;
			color: #111827;
			font-weight: 600;
		}
		.ifs-transcript-marks-table tfoot tr {
			background: #d8e6cc;
			font-weight: 800;
			color: #111827;
		}
		.ifs-attendance-strip {
			display: grid;
			grid-template-columns: repeat(4, 1fr);
			border: 1px solid #4b5563;
			background: #e6f0dc;
			font-size: 10.5px;
			font-weight: 700;
			color: #111827;
			margin-bottom: 5px;
		}
		.ifs-attendance-strip > span {
			padding: 3px 6px;
			border-right: 1px solid #9ca3af;
			text-align: center;
		}
		.ifs-attendance-strip > span:last-child {
			border-right: none;
		}
		.ifs-three-perf-grid {
			display: grid;
			grid-template-columns: 1.15fr 0.75fr 1.1fr;
			gap: 6px;
			margin-bottom: 5px;
			align-items: stretch;
		}
		.ifs-perf-col-box {
			border: 1px solid #4b5563;
			background: #ffffff;
		}
		.ifs-perf-col-header {
			background: #b7cf9f;
			color: #111827;
			font-weight: 800;
			font-size: 10.5px;
			text-align: center;
			padding: 2px 6px;
			border-bottom: 1px solid #4b5563;
		}
		.ifs-perf-col-body {
			padding: 4px 8px;
			font-size: 10px;
		}
		.ifs-eval-item {
			display: flex;
			justify-content: space-between;
			padding: 1px 0;
			color: #111827;
			font-weight: 600;
		}
		.ifs-eval-item strong {
			font-weight: 800;
		}
		.ifs-overall-perf-box {
			border: 1.5px solid #2f4820;
			background: #ffffff;
			margin-bottom: 5px;
		}
		.ifs-overall-perf-title {
			background: #3f5e29;
			color: #ffffff;
			text-align: center;
			font-weight: 800;
			font-size: 10.5px;
			padding: 2.5px 8px;
			letter-spacing: 0.4px;
		}
		.ifs-overall-perf-table {
			width: 100%;
			border-collapse: collapse;
			font-size: 9.5px;
		}
		.ifs-overall-perf-table th,
		.ifs-overall-perf-table td {
			border: 1px solid #4b5563;
			padding: 2px 4px;
			text-align: center;
			font-weight: 700;
		}
		.ifs-overall-perf-table th {
			background: #d8e6cc;
			color: #111827;
			font-weight: 800;
		}
		.ifs-overall-summary-row {
			background: #e6f0dc !important;
			font-weight: 800;
			font-size: 10.5px;
		}
		.ifs-promoted-green-bar {
			display: grid;
			grid-template-columns: 1fr 1fr 1fr;
			background: #3f5e29;
			color: #ffffff;
			font-size: 11px;
			font-weight: 800;
			padding: 4px 10px;
			border: 1px solid #2f4820;
		}
		.ifs-remarks-box {
			border: 1px solid #4b5563;
			border-top: none;
			background: #e6f0dc;
			padding: 4px 8px;
			font-size: 10.5px;
			font-weight: 700;
			color: #111827;
			margin-bottom: 5px;
		}
		.ifs-shortcut-note {
			border: 1px solid #4b5563;
			background: #ffffff;
			padding: 3px 8px;
			font-size: 9px;
			color: #1f2937;
			line-height: 1.25;
			font-weight: 600;
		}
		.ifs-sign-three-grid {
			display: grid;
			grid-template-columns: repeat(3, 1fr);
			gap: 20px;
			margin-top: 30px;
			align-items: end;
			text-align: center;
		}
		.ifs-sign-col {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: flex-end;
		}
		.ifs-sig-img-box {
			max-width: 100px !important;
			max-height: 32px !important;
			width: auto !important;
			height: auto !important;
			margin: 0 auto 2px auto !important;
			object-fit: contain !important;
			display: block !important;
		}
		.ifs-sign-bar {
			width: 85%;
			border-top: 1px solid #111827;
			padding-top: 2px;
			font-size: 10px;
			font-weight: 700;
			color: #111827;
		}
		.ifs-sign-sub {
			font-size: 9px;
			color: #374151;
			font-weight: 600;
			margin-top: 1px;
		}
		.ifs-pub-date-footer {
			text-align: center;
			font-size: 10px;
			color: #111827;
			font-weight: 700;
			margin-top: 10px;
		}
		.ifs-col-hidden {
			display: none !important;
		}

		@media print {
			@page {
				size: A4 portrait;
				margin: 5mm 7mm;
			}
			html,
			body {
				background: #ffffff !important;
				margin: 0 !important;
				padding: 0 !important;
				width: 100% !important;
				-webkit-print-color-adjust: exact !important;
				print-color-adjust: exact !important;
				color-adjust: exact !important;
			}
			.no-print,
			#adminmenumain,
			#wpadminbar,
			.ifs-educore-header-block,
			.ifs-educore-bento-filter-card,
			.ifs-report-actions-bar {
				display: none !important;
			}
			#wpcontent,
			#wpbody,
			#wpbody-content,
			.ifs-educore-report-root {
				margin: 0 !important;
				padding: 0 !important;
				width: 100% !important;
				max-width: 100% !important;
				background: #ffffff !important;
			}
			.ifs-educore-report-card-container,
			.ifs-educore-report-card-container * {
				visibility: visible !important;
				opacity: 1 !important;
				-webkit-print-color-adjust: exact !important;
				print-color-adjust: exact !important;
				color-adjust: exact !important;
			}
			.ifs-educore-report-card-container {
				display: block !important;
				max-width: 100% !important;
				width: 100% !important;
				margin: 0 !important;
				padding: 12px 16px !important;
				box-shadow: none !important;
				border: 4px solid #3f5e29 !important;
				outline: 2px solid #84a968 !important;
				outline-offset: -6px !important;
				page-break-inside: avoid !important;
				break-inside: avoid !important;
			}
			.ifs-transcript-logo {
				width: 50px !important;
				height: 50px !important;
				max-width: 50px !important;
				max-height: 50px !important;
			}
			.ifs-sig-img-box {
				max-width: 95px !important;
				max-height: 28px !important;
			}
			.ifs-transcript-marks-table thead th,
			.ifs-overall-perf-title,
			.ifs-promoted-green-bar {
				background-color: #3f5e29 !important;
				color: #ffffff !important;
			}
			.ifs-perf-col-header {
				background-color: #b7cf9f !important;
				color: #111827 !important;
			}
			.ifs-attendance-strip,
			.ifs-remarks-box,
			.ifs-overall-summary-row {
				background-color: #e6f0dc !important;
				color: #111827 !important;
			}
			.ifs-transcript-marks-table tfoot tr,
			.ifs-overall-perf-table th {
				background-color: #d8e6cc !important;
				color: #111827 !important;
			}
			.ifs-student-highlight-name,
			.ifs-student-highlight-red,
			.ifs-transcript-title-line {
				color: #dc2626 !important;
			}
		}
	</style>

	<div class="ifs-educore-report-root"
		 data-report-nonce="<?php echo esc_attr( $report_nonce ); ?>"
		 data-exam-class-map="<?php echo esc_attr( wp_json_encode( ! empty( $exam_class_map ) ? $exam_class_map : array() ) ); ?>"
		 data-all-classes="<?php echo esc_attr( wp_json_encode( ! empty( $all_classes_raw ) ? $all_classes_raw : array() ) ); ?>"
		 data-current-class="<?php echo esc_attr( $filter_class ); ?>"
		 data-current-section="<?php echo esc_attr( $filter_section ); ?>"
		 data-current-student="<?php echo esc_attr( (string) $filter_student ); ?>"
		 data-export-filename="<?php echo esc_attr( $export_filename ); ?>">

		<div class="ifs-educore-header-block no-print">
			<h2>
				<span class="dashicons dashicons-clipboard" style="color:#00523c;"></span>
				<?php esc_html_e( 'Academic Progress Marksheet & Tabulation Sheet Engine', 'ifsedu-school-management' ); ?>
			</h2>
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-secondary">
				<span class="dashicons dashicons-arrow-left-alt" style="font-size:14px; width:14px; height:14px;"></span>
				<?php esc_html_e( 'Back to Marks Entry', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<!-- Filter Card -->
		<div class="ifs-educore-bento-filter-card no-print">
			<form method="GET" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" id="educoreReportFilterForm">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $active_tab_slug ); ?>">
				<input type="hidden" name="sub" value="<?php echo esc_attr( $active_sub_slug ); ?>">

				<div class="ifs-educore-filter-grid">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_report_exam_select">
							<span class="dashicons dashicons-calendar-alt" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '1. Select Exam', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
						</label>
						<select name="exam_id" id="ifs_educore_report_exam_select" class="ifs-educore-select-field" required>
							<option value=""><?php esc_html_e( '-- Choose Exam --', 'ifsedu-school-management' ); ?></option>
							<?php
							if ( ! empty( $exams ) ) :
								foreach ( $exams as $ex ) :
									$ex_y   = ! empty( $ex->start_date ) ? substr( (string) $ex->start_date, 0, 4 ) : ( ! empty( $ex->att_start_date ) ? substr( (string) $ex->att_start_date, 0, 4 ) : '' );
									$ex_lbl = trim( (string) $ex->exam_name ) . ( $ex_y ? ' (' . $ex_y . ')' : '' );
									?>
									<option value="<?php echo (int) $ex->id; ?>" <?php selected( $filter_exam, (int) $ex->id ); ?>>
										<?php echo esc_html( $ex_lbl ); ?>
									</option>
									<?php
								endforeach;
							endif;
							?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_report_type">
							<span class="dashicons dashicons-media-spreadsheet" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '2. Report Type', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
						</label>
						<select name="report_type" id="ifs_educore_report_type" class="ifs-educore-select-field" required>
							<option value="individual" <?php selected( $report_type, 'individual' ); ?>><?php esc_html_e( 'Academic Transcript (Single)', 'ifsedu-school-management' ); ?></option>
							<option value="tabulation" <?php selected( $report_type, 'tabulation' ); ?>><?php esc_html_e( 'Class Tabulation Sheet', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_class_filter">
							<span class="dashicons dashicons-welcome-learn-more" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '3. Exam Class', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
						</label>
						<select name="class_name" id="ifs_educore_class_filter" class="ifs-educore-select-field" required>
							<option value=""><?php esc_html_e( '-- Select Class --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $all_classes_raw as $cls_item ) : ?>
								<option value="<?php echo esc_attr( (string) $cls_item ); ?>" <?php selected( $filter_class, (string) $cls_item ); ?>>
									<?php echo esc_html( preg_match( '/^class\s+/i', (string) $cls_item ) ? (string) $cls_item : 'Class ' . (string) $cls_item ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_section_filter">
							<span class="dashicons dashicons-groups" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '4. Section', 'ifsedu-school-management' ); ?>
						</label>
						<select name="section_name" id="ifs_educore_section_filter" class="ifs-educore-select-field">
							<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
							<?php
							if ( ! empty( $available_sections ) ) :
								foreach ( $available_sections as $sec_val ) :
									?>
									<option value="<?php echo esc_attr( (string) $sec_val ); ?>" <?php selected( $filter_section, (string) $sec_val ); ?>>
										<?php echo esc_html( (string) $sec_val ); ?>
									</option>
									<?php
								endforeach;
							endif;
							?>
						</select>
					</div>

					<div class="ifs-educore-form-group" id="student_select_box" style="<?php echo ( 'tabulation' === $report_type ) ? 'display:none;' : ''; ?>">
						<label class="ifs-educore-form-label" for="ifs_educore_student_filter">
							<span class="dashicons dashicons-id-alt" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '5. Target Student', 'ifsedu-school-management' ); ?>
						</label>
						<select name="student_id" id="ifs_educore_student_filter" class="ifs-educore-select-field">
							<option value=""><?php esc_html_e( '-- Choose Student --', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>

					<div>
						<button type="submit" class="ifs-educore-btn-submit-trigger">
							<span class="dashicons dashicons-analytics"></span>
							<?php esc_html_e( 'Generate', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>

		<?php
		$clean_filter_class = trim( str_ireplace( 'Class ', '', $filter_class ) );

		// ======================================================================
		// CASE A: INDIVIDUAL ACADEMIC TRANSCRIPT REPORT
		// ======================================================================
		if ( $filter_exam > 0 && 'individual' === $report_type ) {
			if ( empty( $filter_student ) ) {
				echo '<div class="ifs-educore-bento-filter-card no-print" style="text-align:center; color:#64748b; padding:28px;"><strong>' . esc_html__( 'Please select a specific student from the Target Student dropdown to generate the transcript.', 'ifsedu-school-management' ) . '</strong></div>';
			} else {
				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$student = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_students}` WHERE id = %d LIMIT 1", $filter_student ) );
				$exam    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_exams}` WHERE id = %d LIMIT 1", $filter_exam ) );

				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT r.*, 
								MIN(COALESCE(s.subject_order, 999)) AS subject_order,
								MAX(COALESCE(s.cq_marks, 0)) AS cfg_cq_marks,
								MAX(COALESCE(s.mcq_marks, 0)) AS cfg_mcq_marks,
								MAX(COALESCE(s.practical_marks, 0)) AS cfg_pr_marks,
								MAX(s.breakdown_data) AS cfg_breakdown
						 FROM `{$table_results}` r
						 LEFT JOIN `{$table_units}` u ON (u.class_name = r.class_name OR u.class_name = TRIM(REPLACE(r.class_name, %s, %s)))
						 LEFT JOIN `{$table_subjects}` s ON (s.class_id = u.id AND s.subject_name = r.subject_name)
						 WHERE r.exam_id = %d AND r.student_id = %d 
						 GROUP BY r.id
						 ORDER BY subject_order ASC, r.subject_name ASC",
						'Class ',
						'',
						$filter_exam,
						$filter_student
					)
				);

				$highest_marks_map = array();
				$raw_highs         = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT subject_name, MAX(obtained_marks) AS max_obt FROM `{$table_results}` WHERE exam_id = %d GROUP BY subject_name",
						$filter_exam
					)
				);
				if ( ! empty( $raw_highs ) ) {
					foreach ( $raw_highs as $h_row ) {
						$highest_marks_map[ (string) $h_row->subject_name ] = (float) $h_row->max_obt;
					}
				}

				$student_att_map = array();
				if ( $has_exam_att_table ) {
					$raw_att = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT subject_name, status FROM `{$table_exam_att}` WHERE exam_id = %d AND student_id = %d",
							$filter_exam,
							$filter_student
						)
					);
					if ( ! empty( $raw_att ) ) {
						foreach ( $raw_att as $att ) {
							$student_att_map[ (string) $att->subject_name ] = (string) $att->status;
						}
					}
				}

				$student_merit_position = '—';
				$section_merit_position = '—';
				$target_cls_for_rank    = $student && ! empty( $student->class_name ) ? (string) $student->class_name : $filter_class;
				$target_sec_for_rank    = $student && ! empty( $student->section_name ) ? trim( (string) $student->section_name ) : '';
				$clean_rank_cls         = trim( str_ireplace( 'Class ', '', $target_cls_for_rank ) );

				if ( ! empty( $target_cls_for_rank ) ) {
					$class_rank_rows = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT 
								s.id,
								s.roll_no,
								s.section_name,
								SUM(r.obtained_marks) AS tot_marks,
								AVG(r.gpa) AS avg_gpa,
								SUM(CASE WHEN UPPER(TRIM(r.grade)) = 'F' OR r.gpa <= 0 THEN 1 ELSE 0 END) AS fail_cnt
							 FROM `{$table_students}` s
							 INNER JOIN `{$table_results}` r ON r.student_id = s.id AND r.exam_id = %d
							 WHERE s.status = %s AND (s.class_name = %s OR s.class_name = %s)
							 GROUP BY s.id, s.roll_no, s.section_name",
							$filter_exam,
							'Active',
							$target_cls_for_rank,
							$clean_rank_cls
						)
					);
					if ( ! empty( $class_rank_rows ) ) {
						$passed_pool = array();
						foreach ( $class_rank_rows as $cr_row ) {
							if ( (int) $cr_row->fail_cnt === 0 ) {
								$passed_pool[] = array(
									'id'      => (int) $cr_row->id,
									'gpa'     => round( (float) $cr_row->avg_gpa, 2 ),
									'total'   => (float) $cr_row->tot_marks,
									'roll'    => (int) $cr_row->roll_no,
									'section' => trim( (string) $cr_row->section_name ),
								);
							}
						}
						usort(
							$passed_pool,
							function ( $a, $b ) {
								if ( abs( $b['gpa'] - $a['gpa'] ) > 0.001 ) {
									return ( $b['gpa'] < $a['gpa'] ) ? -1 : 1;
								}
								if ( abs( $b['total'] - $a['total'] ) > 0.001 ) {
									return ( $b['total'] < $a['total'] ) ? -1 : 1;
								}
								return ( $a['roll'] <=> $b['roll'] );
							}
						);
						$sec_rank_counter = 0;
						foreach ( $passed_pool as $idx_pos => $p_item ) {
							if ( strcasecmp( $p_item['section'], $target_sec_for_rank ) === 0 ) {
								$sec_rank_counter++;
							}
							if ( $p_item['id'] === $filter_student ) {
								$student_merit_position = educore_format_ordinal_rank( $idx_pos + 1 );
								$section_merit_position = educore_format_ordinal_rank( $sec_rank_counter );
								break;
							}
						}
					}
				}

				$att_start_date = ! empty( $exam->att_start_date ) ? (string) $exam->att_start_date : ( ! empty( $exam->start_date ) ? (string) $exam->start_date : gmdate( 'Y-01-01' ) );
				$att_end_date   = ! empty( $exam->att_end_date ) ? (string) $exam->att_end_date : ( ! empty( $exam->end_date ) ? (string) $exam->end_date : current_time( 'Y-m-d' ) );

				$total_working_days = 0;
				$curr_ts            = strtotime( $att_start_date );
				$end_ts             = strtotime( $att_end_date );
				$cal_year_num       = (int) substr( $att_start_date, 0, 4 );
				$saved_off_days_map = get_option( 'educore_academic_off_dates_' . $cal_year_num, array() );

				while ( $curr_ts && $end_ts && $curr_ts <= $end_ts ) {
					$d_str = gmdate( 'Y-m-d', $curr_ts );
					if ( ! isset( $saved_off_days_map[ $d_str ] ) ) {
						$total_working_days++;
					}
					$curr_ts = strtotime( '+1 day', $curr_ts );
				}
				if ( $total_working_days <= 0 ) {
					$total_working_days = ( ! empty( $exam->total_working_days ) && (int) $exam->total_working_days > 0 ) ? (int) $exam->total_working_days : 1;
				}

				$student_present_days = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(id) FROM `{$table_attendance}` WHERE student_id = %d AND (status = 'Present' OR status = 'Late') AND attendance_date BETWEEN %s AND %s",
						$filter_student,
						$att_start_date,
						$att_end_date
					)
				);
				$student_absent_days = max( 0, $total_working_days - $student_present_days );
				$att_percentage      = $total_working_days > 0 ? round( ( $student_present_days / $total_working_days ) * 100 ) : 0;

				if ( empty( $results ) ) {
					echo '<div class="ifs-educore-bento-filter-card no-print" style="text-align:center; color:#64748b; padding:30px;">' . esc_html__( 'No published marks found for this student in the selected examination.', 'ifsedu-school-management' ) . '</div>';
				} else {
					$total_sub          = count( $results );
					$sum_gpa            = 0;
					$total_marks_all    = 0;
					$obtained_marks_all = 0;

					$sum_ca_full  = 0;
					$sum_mt_obt   = 0;
					$sum_cp_obt   = 0;
					$sum_att_obt  = 0;
					$sum_ex_full  = 0;
					$sum_sub_obt  = 0;
					$sum_obj_obt  = 0;
					$sum_lm_obt   = 0;
					$has_ca_cols  = false;

					$has_failed         = false;
					$any_subject_absent = false;

					$prepared_rows = array();

					foreach ( $results as $r ) {
						$full_m           = (float) $r->total_marks;
						$total_marks_all += $full_m;

						$sub_att    = $student_att_map[ $r->subject_name ] ?? 'Present';
						$row_absent = ( 'Absent' === $sub_att );

						$comp_map = array();
						if ( ! empty( $r->component_marks ) ) {
							$dec = json_decode( (string) $r->component_marks, true );
							if ( is_array( $dec ) ) {
								foreach ( $dec as $ck => $cv ) {
									$comp_map[ strtolower( trim( (string) $ck ) ) ] = (float) $cv;
								}
							}
						}

						$ca_full_m = 0.0;
						$ex_full_m = $full_m;
						if ( ! empty( $r->cfg_breakdown ) ) {
							$bd_list = json_decode( (string) $r->cfg_breakdown, true );
							if ( is_array( $bd_list ) ) {
								$ca_tmp = 0.0;
								$ex_tmp = 0.0;
								foreach ( $bd_list as $bd_item ) {
									$b_name = strtolower( trim( (string) ( $bd_item['name'] ?? '' ) ) );
									$b_tot  = (float) ( $bd_item['total'] ?? 0 );
									if ( in_array( $b_name, array( 'mt', 'm.t', 'monthly test', 'cp', 'c.p', 'class performance', 'att', 'attendance', 'ca', 'class activity' ), true ) ) {
										$ca_tmp += $b_tot;
									} else {
										$ex_tmp += $b_tot;
									}
								}
								if ( $ca_tmp > 0 ) {
									$ca_full_m = $ca_tmp;
									$ex_full_m = ( $ex_tmp > 0 ) ? $ex_tmp : max( 0, $full_m - $ca_tmp );
								}
							}
						}

						$mt_val  = $comp_map['mt'] ?? ( $comp_map['m.t'] ?? ( $comp_map['monthly test'] ?? null ) );
						$cp_val  = $comp_map['cp'] ?? ( $comp_map['c.p'] ?? ( $comp_map['class performance'] ?? null ) );
						$att_val = $comp_map['att'] ?? ( $comp_map['attendance'] ?? null );

						$sub_val = $comp_map['sub'] ?? ( $comp_map['subjective'] ?? ( $comp_map['cq'] ?? ( isset( $r->cq_marks ) && '' !== (string) $r->cq_marks ? (float) $r->cq_marks : null ) ) );
						$obj_val = $comp_map['obj'] ?? ( $comp_map['objective'] ?? ( $comp_map['mcq'] ?? ( isset( $r->mcq_marks ) && '' !== (string) $r->mcq_marks ? (float) $r->mcq_marks : null ) ) );
						$lm_val  = $comp_map['l/m'] ?? ( $comp_map['lab'] ?? ( $comp_map['lap'] ?? ( $comp_map['mock'] ?? ( $comp_map['practical'] ?? ( isset( $r->practical_marks ) && '' !== (string) $r->practical_marks ? (float) $r->practical_marks : 0.0 ) ) ) ) );

						if ( null !== $mt_val || null !== $cp_val || null !== $att_val || $ca_full_m > 0 ) {
							$has_ca_cols = true;
						}

						if ( $row_absent ) {
							$any_subject_absent = true;
						} else {
							$sum_gpa            += (float) $r->gpa;
							$obtained_marks_all += (float) $r->obtained_marks;

							$sum_ca_full += $ca_full_m;
							$sum_mt_obt  += (float) ( $mt_val ?? 0 );
							$sum_cp_obt  += (float) ( $cp_val ?? 0 );
							$sum_att_obt += (float) ( $att_val ?? 0 );
							$sum_ex_full += $ex_full_m;
							$sum_sub_obt += (float) ( $sub_val ?? 0 );
							$sum_obj_obt += (float) ( $obj_val ?? 0 );
							$sum_lm_obt  += (float) ( $lm_val ?? 0 );

							if ( 'F' === strtoupper( trim( (string) $r->grade ) ) || (float) $r->gpa <= 0 ) {
								$has_failed = true;
							}
						}

						$prepared_rows[] = array(
							'raw'        => $r,
							'row_absent' => $row_absent,
							'row_failed' => ( ! $row_absent && ( 'F' === strtoupper( trim( (string) $r->grade ) ) || (float) $r->gpa <= 0 ) ),
							'ca_full'    => $ca_full_m,
							'mt_val'     => $mt_val,
							'cp_val'     => $cp_val,
							'att_val'    => $att_val,
							'ex_full'    => $ex_full_m,
							'sub_val'    => $sub_val,
							'obj_val'    => $obj_val,
							'lm_val'     => $lm_val,
							'highest'    => $highest_marks_map[ (string) $r->subject_name ] ?? 0.0,
						);
					}

					$avg_gpa   = ( $total_sub > 0 ) ? ( $sum_gpa / $total_sub ) : 0;
					$final_gpa = $has_failed ? '0.00' : number_format( $avg_gpa, 2 );

					$final_grade = 'F';
					if ( ! $has_failed ) {
						if ( $avg_gpa >= 5.0 ) {
							$final_grade = 'A+';
						} elseif ( $avg_gpa >= 4.0 ) {
							$final_grade = 'A';
						} elseif ( $avg_gpa >= 3.5 ) {
							$final_grade = 'A-';
						} elseif ( $avg_gpa >= 3.0 ) {
							$final_grade = 'B';
						} elseif ( $avg_gpa >= 2.0 ) {
							$final_grade = 'C';
						} elseif ( $avg_gpa >= 1.0 ) {
							$final_grade = 'D';
						}
					}

					$enable_term_contrib = isset( $exam->enable_term_contrib ) ? (string) $exam->enable_term_contrib : 'no';
					$current_weight_pct  = isset( $exam->weightage_pct ) ? (float) $exam->weightage_pct : 100.0;
					$term_weights_map    = ! empty( $exam->term_weights_json ) ? json_decode( (string) $exam->term_weights_json, true ) : array();
					$overall_terms_data  = array();
					$grand_weighted_obt  = 0.0;
					$grand_weighted_full = 0.0;

					if ( 'yes' === $enable_term_contrib && is_array( $term_weights_map ) && ! empty( $term_weights_map ) ) {
						$prev_ids = array_values( array_filter( array_map( 'absint', array_keys( $term_weights_map ) ) ) );
						if ( ! empty( $prev_ids ) ) {
							$in_prev_ph = implode( ',', array_fill( 0, count( $prev_ids ), '%d' ) );
							$prev_exams = $wpdb->get_results(
								$wpdb->prepare(
									"SELECT id, exam_name FROM `{$table_exams}` WHERE id IN ({$in_prev_ph})",
									$prev_ids
								),
								OBJECT_K
							);
							$prev_sums  = $wpdb->get_results(
								$wpdb->prepare(
									"SELECT exam_id, SUM(obtained_marks) AS obt_sum, SUM(total_marks) AS tot_sum FROM `{$table_results}` WHERE student_id = %d AND exam_id IN ({$in_prev_ph}) GROUP BY exam_id",
									array_merge( array( $filter_student ), $prev_ids )
								),
								OBJECT_K
							);

							foreach ( $term_weights_map as $p_ex_id => $p_pct ) {
								$p_ex_id_int = absint( $p_ex_id );
								$p_pct_flt   = (float) $p_pct;
								$p_title     = isset( $prev_exams[ $p_ex_id_int ] ) ? preg_replace( '/\s*-\s*\d{4}$/', '', (string) $prev_exams[ $p_ex_id_int ]->exam_name ) : 'Term Exam';
								$p_obt       = isset( $prev_sums[ $p_ex_id_int ] ) ? (float) $prev_sums[ $p_ex_id_int ]->obt_sum : 0.0;
								$p_tot       = isset( $prev_sums[ $p_ex_id_int ] ) ? (float) $prev_sums[ $p_ex_id_int ]->tot_sum : 0.0;
								$p_weighted  = round( ( $p_obt * $p_pct_flt ) / 100, 2 );

								$grand_weighted_obt  += $p_weighted;
								$grand_weighted_full += round( ( $p_tot * $p_pct_flt ) / 100, 2 );

								$overall_terms_data[] = array(
									'title'    => strtoupper( $p_title ),
									'pct'      => $p_pct_flt,
									'marks'    => $p_obt,
									'weighted' => $p_weighted,
								);
							}
						}

						$curr_short_title     = preg_replace( '/\s*-\s*\d{4}$/', '', (string) $exam->exam_name );
						$curr_weighted        = round( ( $obtained_marks_all * $current_weight_pct ) / 100, 2 );
						$grand_weighted_obt  += $curr_weighted;
						$grand_weighted_full += round( ( $total_marks_all * $current_weight_pct ) / 100, 2 );

						$overall_terms_data[] = array(
							'title'    => strtoupper( $curr_short_title ),
							'pct'      => $current_weight_pct,
							'marks'    => $obtained_marks_all,
							'weighted' => $curr_weighted,
						);
					}

					$class_teacher_name = '—';
					$has_ct_col         = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM `{$table_units}` LIKE %s", 'class_teacher_id' ) );
					if ( ! empty( $has_ct_col ) ) {
						$ct_val = (string) $wpdb->get_var(
							$wpdb->prepare(
								"SELECT st.full_name FROM `{$table_units}` u INNER JOIN `{$table_staff}` st ON u.class_teacher_id = st.id WHERE (u.class_name = %s OR u.class_name = %s) LIMIT 1",
								$filter_class,
								$clean_filter_class
							)
						);
						if ( ! empty( $ct_val ) ) {
							$class_teacher_name = $ct_val;
						}
					} else {
						$ct_val = (string) $wpdb->get_var(
							$wpdb->prepare(
								"SELECT st.full_name FROM `{$table_teacher_subjects}` ts INNER JOIN `{$table_units}` u ON ts.class_id = u.id INNER JOIN `{$table_staff}` st ON ts.teacher_id = st.id WHERE (u.class_name = %s OR u.class_name = %s) LIMIT 1",
								$filter_class,
								$clean_filter_class
							)
						);
						if ( ! empty( $ct_val ) ) {
							$class_teacher_name = $ct_val;
						}
					}
					// phpcs:enable

					$promoted_class_text = ( $has_failed || $any_subject_absent )
						? __( 'Not Promoted', 'ifsedu-school-management' )
						: educore_get_next_promoted_class_label( $target_cls_for_rank );

					$student_export_name = 'Transcript_' . sanitize_file_name( (string) ( $student->full_name ?? 'Student' ) ) . '_Roll_' . ( $student->roll_no ?? '' ) . '.xls';
					?>

					<div class="ifs-report-actions-bar no-print">
						<div class="ifs-col-toggles-bar">
							<span><span class="dashicons dashicons-visibility" style="vertical-align:middle;"></span> <?php esc_html_e( 'Display Options:', 'ifsedu-school-management' ); ?></span>
							<label><input type="checkbox" id="toggle_col_roll" checked> <?php esc_html_e( 'Roll', 'ifsedu-school-management' ); ?></label>
							<label><input type="checkbox" id="toggle_col_id" checked> <?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></label>
							<label><input type="checkbox" id="toggle_col_name" checked> <?php esc_html_e( 'Name', 'ifsedu-school-management' ); ?></label>
						</div>

						<div style="display:flex; gap:8px;">
							<button type="button" onclick="window.print();" class="ifs-report-action-btn pdf">
								<span class="dashicons dashicons-printer"></span>
								<?php esc_html_e( 'Download / Print Transcript', 'ifsedu-school-management' ); ?>
							</button>
							<button type="button" id="btnExportMarksheetExcel" onclick="educoreExportToExcel('printableMarksheetCard', '<?php echo esc_js( $student_export_name ); ?>');" class="ifs-report-action-btn excel">
								<span class="dashicons dashicons-media-spreadsheet"></span>
								<?php esc_html_e( 'Export Excel (.xls)', 'ifsedu-school-management' ); ?>
							</button>
						</div>
					</div>

					<div class="ifs-educore-report-card-container" id="printableMarksheetCard">

						<div class="ifs-transcript-top-banner">
							<h1 class="ifs-school-name-text"><?php echo esc_html( (string) $school_name ); ?></h1>
							<?php if ( ! empty( $school_address ) || ! empty( $school_phone ) ) : ?>
								<div class="ifs-school-address-text">
									<?php echo esc_html( (string) $school_address ); ?>
									<?php if ( ! empty( $school_phone ) ) : ?>
										| Mobile: <?php echo esc_html( (string) $school_phone ); ?>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<div class="ifs-transcript-exam-heading">
								<?php echo esc_html( $exam ? (string) $exam->exam_name : '' ); ?>
							</div>
							<?php if ( ! empty( $school_logo ) ) : ?>
								<div class="ifs-transcript-logo-wrap">
									<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="ifs-transcript-logo" width="54" height="54">
								</div>
							<?php endif; ?>
						</div>

						<div class="ifs-transcript-header-grid">
							<div style="width: 155px; visibility: hidden;" class="no-print"></div>

							<div class="ifs-transcript-center-meta">
								<div class="ifs-transcript-title-line"><?php esc_html_e( 'ACADEMIC TRANSCRIPT', 'ifsedu-school-management' ); ?></div>
								<div class="ifs-class-sec-roll-box">
									<span><?php esc_html_e( 'Class:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $student ? (string) $student->class_name : $filter_class ); ?></span>
									<span><?php esc_html_e( 'Section :', 'ifsedu-school-management' ); ?> <?php echo esc_html( ! empty( $student->section_name ) ? (string) $student->section_name : '' ); ?></span>
									<span class="col-roll-cell"><?php esc_html_e( 'Roll:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $student ? (string) $student->roll_no : '—' ); ?></span>
								</div>
							</div>

							<div>
								<table class="ifs-grading-scale-table">
									<thead>
										<tr>
											<th>Letter<br>Grade</th>
											<th>Marks<br>Interval</th>
											<th>Grade<br>Point</th>
										</tr>
									</thead>
									<tbody>
										<tr><td>A+</td><td>80-100%</td><td>5.00</td></tr>
										<tr><td>A</td><td>70-79%</td><td>4.00</td></tr>
										<tr><td>A-</td><td>60-69%</td><td>3.50</td></tr>
										<tr><td>B</td><td>50-59%</td><td>3.00</td></tr>
										<tr><td>C</td><td>40-49%</td><td>2.00</td></tr>
										<tr><td>D</td><td>33-39%</td><td>1.00</td></tr>
										<tr><td>F</td><td>Below 32%</td><td>0.00</td></tr>
									</tbody>
								</table>
							</div>
						</div>

						<div class="ifs-meta-info-grid">
							<div>
								<div class="ifs-meta-row col-name-cell">
									<span class="lbl"><?php esc_html_e( 'Name of Student', 'ifsedu-school-management' ); ?></span>
									<span class="val">: <span class="ifs-student-highlight-name"><?php echo esc_html( $student ? (string) $student->full_name : '—' ); ?></span></span>
								</div>
								<div class="ifs-meta-row">
									<span class="lbl"><?php esc_html_e( 'Date of Birth', 'ifsedu-school-management' ); ?></span>
									<span class="val">: <span class="ifs-student-highlight-red"><?php echo esc_html( ( ! empty( $student->dob ) && '1970-01-01' !== $student->dob ) ? gmdate( 'd.m.Y', strtotime( (string) $student->dob ) ) : '—' ); ?></span></span>
								</div>
								<div class="ifs-meta-row">
									<span class="lbl"><?php esc_html_e( "Father's Name", 'ifsedu-school-management' ); ?></span>
									<span class="val">: <?php echo esc_html( ! empty( $student->father_name ) ? (string) $student->father_name : '—' ); ?></span>
								</div>
								<div class="ifs-meta-row">
									<span class="lbl"><?php esc_html_e( "Mother's Name", 'ifsedu-school-management' ); ?></span>
									<span class="val">: <?php echo esc_html( ! empty( $student->mother_name ) ? (string) $student->mother_name : '—' ); ?></span>
								</div>
								<div class="ifs-meta-row">
									<span class="lbl"><?php esc_html_e( 'Class Teacher', 'ifsedu-school-management' ); ?></span>
									<span class="val">: <?php echo esc_html( $class_teacher_name ); ?></span>
								</div>
							</div>
							<div>
								<div class="ifs-meta-row col-id-cell">
									<span class="lbl"><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></span>
									<span class="val">: <?php echo esc_html( $student ? (string) $student->student_id : '—' ); ?></span>
								</div>
								<div class="ifs-meta-row">
									<span class="lbl"><?php esc_html_e( 'Guardian Mobile', 'ifsedu-school-management' ); ?></span>
									<span class="val">: <span class="ifs-student-highlight-red"><?php echo esc_html( ! empty( $student->guardian_phone ) ? (string) $student->guardian_phone : ( ! empty( $student->father_phone ) ? (string) $student->father_phone : '—' ) ); ?></span></span>
								</div>
							</div>
						</div>

						<table class="ifs-transcript-marks-table">
							<thead>
								<tr>
									<th rowspan="2" style="text-align: left; width: 24%;"><?php esc_html_e( 'Name of Subjects', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2"><?php esc_html_e( 'Full Marks', 'ifsedu-school-management' ); ?></th>
									<th colspan="4"><?php esc_html_e( 'Class Activity', 'ifsedu-school-management' ); ?></th>
									<th colspan="4"><?php esc_html_e( 'Evalution Exam', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2"><?php esc_html_e( 'Marks Obt.', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2"><?php esc_html_e( 'Highest Mark', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2"><?php esc_html_e( 'Grade Point', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2"><?php esc_html_e( 'Grade', 'ifsedu-school-management' ); ?></th>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Marks', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'M.T', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'C.P', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Att', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Marks', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Sub', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'Obj', 'ifsedu-school-management' ); ?></th>
									<th><?php esc_html_e( 'L/M', 'ifsedu-school-management' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								$idx = 1;
								foreach ( $prepared_rows as $p_row ) :
									$r          = $p_row['raw'];
									$row_absent = $p_row['row_absent'];
									$row_failed = $p_row['row_failed'];
									?>
								<tr <?php echo $row_absent ? 'style="background:#fef2f2;"' : ''; ?>>
									<td style="text-align: left; font-weight: 700;">
										<?php echo sprintf( '%02d. %s', $idx++, esc_html( (string) $r->subject_name ) ); ?>
										<?php if ( $row_absent ) : ?>
											<span style="color:#dc2626; font-size:9px; font-weight:800;">(Absent)</span>
										<?php endif; ?>
									</td>
									<td><?php echo (float) $r->total_marks; ?></td>

									<?php if ( $row_absent ) : ?>
										<td><?php echo $p_row['ca_full'] > 0 ? (float) $p_row['ca_full'] : ''; ?></td>
										<td style="color:#dc2626; font-weight:800;">A</td>
										<td style="color:#dc2626; font-weight:800;">A</td>
										<td style="color:#dc2626; font-weight:800;">A</td>
										<td><?php echo (float) $p_row['ex_full']; ?></td>
										<td style="color:#dc2626; font-weight:800;">A</td>
										<td style="color:#dc2626; font-weight:800;">A</td>
										<td style="color:#dc2626; font-weight:800;">A</td>
										<td style="color:#dc2626; font-weight:800; background:#fee2e2;">A</td>
										<td><?php echo $p_row['highest'] > 0 ? (float) $p_row['highest'] : ''; ?></td>
										<td style="color:#dc2626; font-weight:800;">0</td>
										<td style="color:#dc2626; font-weight:800;">A</td>
									<?php else : ?>
										<td><?php echo $p_row['ca_full'] > 0 ? (float) $p_row['ca_full'] : ''; ?></td>
										<td><?php echo null !== $p_row['mt_val'] ? (float) $p_row['mt_val'] : ''; ?></td>
										<td><?php echo null !== $p_row['cp_val'] ? (float) $p_row['cp_val'] : ''; ?></td>
										<td><?php echo null !== $p_row['att_val'] ? (float) $p_row['att_val'] : ''; ?></td>

										<td><?php echo (float) $p_row['ex_full']; ?></td>
										<td><?php echo null !== $p_row['sub_val'] ? (float) $p_row['sub_val'] : ''; ?></td>
										<td><?php echo null !== $p_row['obj_val'] && $p_row['obj_val'] > 0 ? (float) $p_row['obj_val'] : ''; ?></td>
										<td><?php echo null !== $p_row['lm_val'] && $p_row['lm_val'] > 0 ? (float) $p_row['lm_val'] : ''; ?></td>

										<td><strong><?php echo isset( $r->obtained_marks ) && '' !== (string) $r->obtained_marks ? (float) $r->obtained_marks : ''; ?></strong></td>
										<td><?php echo $p_row['highest'] > 0 ? (float) $p_row['highest'] : ''; ?></td>
										<td><strong><?php echo isset( $r->gpa ) && '' !== (string) $r->gpa ? number_format( (float) $r->gpa, 2 ) : '0.00'; ?></strong></td>
										<td style="font-weight: 800; color: <?php echo $row_failed ? '#dc2626' : '#111827'; ?>;"><?php echo esc_html( ! empty( $r->grade ) ? (string) $r->grade : '' ); ?></td>
									<?php endif; ?>
								</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<tr>
									<td style="text-align: left; font-weight: 800;"><?php esc_html_e( 'Total Marks', 'ifsedu-school-management' ); ?></td>
									<td><?php echo (float) $total_marks_all; ?></td>
									<td><?php echo $sum_ca_full > 0 ? (float) $sum_ca_full : ''; ?></td>
									<td><?php echo $has_ca_cols ? (float) $sum_mt_obt : ''; ?></td>
									<td><?php echo $has_ca_cols ? (float) $sum_cp_obt : ''; ?></td>
									<td><?php echo $has_ca_cols ? (float) $sum_att_obt : ''; ?></td>
									<td><?php echo (float) $sum_ex_full; ?></td>
									<td><?php echo (float) $sum_sub_obt; ?></td>
									<td><?php echo (float) $sum_obj_obt; ?></td>
									<td><?php echo (float) $sum_lm_obt; ?></td>
									<td><?php echo (float) $obtained_marks_all; ?></td>
									<td></td>
									<td></td>
									<td></td>
								</tr>
							</tfoot>
						</table>

						<div class="ifs-attendance-strip">
							<span><?php esc_html_e( 'Working Day :', 'ifsedu-school-management' ); ?> <?php echo (int) $total_working_days; ?></span>
							<span><?php esc_html_e( 'Present :', 'ifsedu-school-management' ); ?> <?php echo (int) $student_present_days; ?></span>
							<span><?php esc_html_e( 'Absent :', 'ifsedu-school-management' ); ?> <?php echo (int) $student_absent_days; ?></span>
							<span><?php esc_html_e( 'Attendance Percentage(%) :', 'ifsedu-school-management' ); ?> <?php echo esc_html( (string) $att_percentage ); ?>%</span>
						</div>

						<div class="ifs-three-perf-grid">
							<div class="ifs-perf-col-box">
								<div class="ifs-perf-col-header"><?php esc_html_e( 'Annul Performance', 'ifsedu-school-management' ); ?></div>
								<div class="ifs-perf-col-body">
									<div class="ifs-eval-item">
										<span><?php esc_html_e( 'Total Marks Obtained', 'ifsedu-school-management' ); ?></span>
										<strong>: <?php echo (float) $obtained_marks_all; ?></strong>
									</div>
									<div class="ifs-eval-item">
										<span><?php esc_html_e( 'Average Grade Point', 'ifsedu-school-management' ); ?></span>
										<strong>: <?php echo esc_html( $final_gpa ); ?></strong>
									</div>
									<div class="ifs-eval-item">
										<span><?php esc_html_e( 'Average Grade', 'ifsedu-school-management' ); ?></span>
										<strong style="color:<?php echo ( $any_subject_absent || $has_failed ) ? '#dc2626' : '#111827'; ?>;">: <?php echo esc_html( $any_subject_absent ? 'A' : $final_grade ); ?></strong>
									</div>
								</div>
							</div>

							<div class="ifs-perf-col-box">
								<div class="ifs-perf-col-header"><?php esc_html_e( 'Merit Position', 'ifsedu-school-management' ); ?></div>
								<div class="ifs-perf-col-body" style="text-align:center;">
									<div style="font-weight:700; color:#1f2937; margin-bottom:3px;"><?php esc_html_e( 'In this Section', 'ifsedu-school-management' ); ?></div>
									<div style="font-size:12px; font-weight:800; color:#2f4820;"><?php echo esc_html( $section_merit_position ); ?></div>
								</div>
							</div>

							<div class="ifs-perf-col-box">
								<div class="ifs-perf-col-header"><?php esc_html_e( 'Activity Performance', 'ifsedu-school-management' ); ?></div>
								<div class="ifs-perf-col-body">
									<div class="ifs-eval-item">
										<span><?php esc_html_e( 'Student of the week', 'ifsedu-school-management' ); ?></span>
										<strong>: &nbsp;&nbsp;&nbsp;&nbsp; <?php esc_html_e( 'Times', 'ifsedu-school-management' ); ?></strong>
									</div>
									<div class="ifs-eval-item">
										<span><?php esc_html_e( 'Student of the Month', 'ifsedu-school-management' ); ?></span>
										<strong>: &nbsp;&nbsp;&nbsp;&nbsp; <?php esc_html_e( 'Times', 'ifsedu-school-management' ); ?></strong>
									</div>
									<div class="ifs-eval-item">
										<span><?php esc_html_e( 'Major Punishment', 'ifsedu-school-management' ); ?></span>
										<strong>: 0 &nbsp; <?php esc_html_e( 'Times', 'ifsedu-school-management' ); ?></strong>
									</div>
								</div>
							</div>
						</div>

						<?php if ( ! empty( $overall_terms_data ) ) : ?>
							<div class="ifs-overall-perf-box">
								<div class="ifs-overall-perf-title"><?php esc_html_e( 'OVERALL PERFORMANCE', 'ifsedu-school-management' ); ?></div>
								<table class="ifs-overall-perf-table">
									<thead>
										<tr>
											<?php foreach ( $overall_terms_data as $ot_item ) : ?>
												<th colspan="2">
													<?php echo esc_html( $ot_item['title'] ); ?> &nbsp;&nbsp; <?php echo (float) $ot_item['pct']; ?>(%)
												</th>
											<?php endforeach; ?>
										</tr>
										<tr>
											<?php foreach ( $overall_terms_data as $ot_item ) : ?>
												<th><?php esc_html_e( 'MARKS', 'ifsedu-school-management' ); ?></th>
												<th><?php echo (float) $ot_item['pct']; ?>%</th>
											<?php endforeach; ?>
										</tr>
									</thead>
									<tbody>
										<tr>
											<?php foreach ( $overall_terms_data as $ot_item ) : ?>
												<td><?php echo (float) $ot_item['marks']; ?></td>
												<td><?php echo (float) $ot_item['weighted']; ?></td>
											<?php endforeach; ?>
										</tr>
										<?php
										$overall_pct_score = ( $grand_weighted_full > 0 ) ? round( ( $grand_weighted_obt / $grand_weighted_full ) * 100 ) : 0;
										$overall_grade_arr = ( $has_failed || $any_subject_absent ) ? array( 'F', 0.00 ) : ( function_exists( 'educore_calculate_grade' ) ? educore_calculate_grade( $grand_weighted_obt, $grand_weighted_full ) : array( $final_grade, (float) $final_gpa ) );
										?>
										<tr class="ifs-overall-summary-row">
											<td colspan="<?php echo max( 2, count( $overall_terms_data ) * 2 ); ?>" style="text-align:left; padding:3px 10px;">
												<?php esc_html_e( 'TOTAL MARKS(100%)', 'ifsedu-school-management' ); ?> &nbsp;&nbsp; <strong><?php echo (float) $grand_weighted_obt; ?></strong>
												&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
												<?php esc_html_e( 'AVG', 'ifsedu-school-management' ); ?> &nbsp; <strong><?php echo (int) $overall_pct_score; ?></strong>
												&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
												<?php esc_html_e( 'GPA', 'ifsedu-school-management' ); ?> &nbsp; <strong><?php echo esc_html( number_format( (float) $overall_grade_arr[1], 2 ) ); ?></strong>
												&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
												<?php esc_html_e( 'GRADE', 'ifsedu-school-management' ); ?> &nbsp; <strong><?php echo esc_html( (string) $overall_grade_arr[0] ); ?></strong>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						<?php endif; ?>

						<div class="ifs-promoted-green-bar">
							<span><?php esc_html_e( 'Promoted To :', 'ifsedu-school-management' ); ?> <?php echo esc_html( $promoted_class_text ); ?></span>
							<span><?php esc_html_e( 'Position:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $student_merit_position ); ?></span>
							<span><?php esc_html_e( 'Section :', 'ifsedu-school-management' ); ?> <?php echo esc_html( ! empty( $student->section_name ) ? (string) $student->section_name : '' ); ?></span>
						</div>

						<div class="ifs-remarks-box">
							<div style="font-weight:800; margin-bottom:1px;"><?php esc_html_e( 'REMARKS', 'ifsedu-school-management' ); ?></div>
							<div>
								<?php
								if ( $any_subject_absent || $has_failed ) {
									esc_html_e( 'Needs academic improvement and regular attendance.', 'ifsedu-school-management' );
								} else {
									printf(
										'%s - %s',
										esc_html( $final_grade ),
										esc_html__( 'Outstanding performance with excellent academic achievement and conduct.', 'ifsedu-school-management' )
									);
								}
								?>
							</div>
						</div>

						<div class="ifs-shortcut-note">
							<strong><?php esc_html_e( 'Note for shortcut:', 'ifsedu-school-management' ); ?></strong>
							<?php esc_html_e( 'M.T.=Monthly Test, C.P.= Class Performance, Att= Attendance,Sub= Subjective, Obj=Objective,L/M= lab Test, Mock Test, Obt. =Obtained,', 'ifsedu-school-management' ); ?>
						</div>

						<div class="ifs-sign-three-grid">
							<div class="ifs-sign-col">
								<div class="ifs-sign-bar"><?php esc_html_e( "Class Teacher's", 'ifsedu-school-management' ); ?></div>
								<div class="ifs-sign-sub"><?php esc_html_e( 'Signature with Date', 'ifsedu-school-management' ); ?></div>
							</div>
							<div class="ifs-sign-col">
								<div class="ifs-sign-bar"><?php esc_html_e( "Guardian's", 'ifsedu-school-management' ); ?></div>
								<div class="ifs-sign-sub"><?php esc_html_e( 'Signature with Date', 'ifsedu-school-management' ); ?></div>
							</div>
							<div class="ifs-sign-col">
								<?php if ( ! empty( $principal_sig ) ) : ?>
									<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" class="ifs-sig-img-box">
								<?php endif; ?>
								<div class="ifs-sign-bar">
									<?php echo ! empty( $principal_name ) ? '(' . esc_html( (string) $principal_name ) . ')' : esc_html__( 'Principal', 'ifsedu-school-management' ); ?>
								</div>
								<div class="ifs-sign-sub"><?php esc_html_e( 'Principal', 'ifsedu-school-management' ); ?></div>
								<div class="ifs-sign-sub"><?php esc_html_e( 'Contoller of Examinations', 'ifsedu-school-management' ); ?></div>
							</div>
						</div>

						<div class="ifs-pub-date-footer">
							<?php printf( esc_html__( 'Date of Publication of Result : %s', 'ifsedu-school-management' ), esc_html( date_i18n( 'M d, Y' ) ) ); ?>
						</div>

					</div>
					<?php
				}
			}
		}

		// ======================================================================
		// CASE B: CLASS TABULATION SHEET REPORT
		// ======================================================================
		elseif ( $filter_exam > 0 && 'tabulation' === $report_type && ! empty( $filter_class ) ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$exam = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_exams}` WHERE id = %d LIMIT 1", $filter_exam ) );

			if ( ! empty( $filter_section ) ) {
				$students = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, full_name, student_id, roll_no, class_name, section_name FROM `{$table_students}` WHERE status = %s AND (class_name = %s OR class_name = %s) AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC",
						'Active',
						$filter_class,
						$clean_filter_class,
						$filter_section
					)
				);
			} else {
				$students = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, full_name, student_id, roll_no, class_name, section_name FROM `{$table_students}` WHERE status = %s AND (class_name = %s OR class_name = %s) ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC",
						'Active',
						$filter_class,
						$clean_filter_class
					)
				);
			}

			$subjects_objects = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT r.subject_name, 
							MAX(r.total_marks) as total_marks,
							MAX(r.cq_marks) as max_cq,
							MAX(r.mcq_marks) as max_mcq,
							MAX(r.practical_marks) as max_pr,
							MIN(COALESCE(s.subject_order, 999)) as s_order
					 FROM `{$table_results}` r
					 LEFT JOIN `{$table_units}` u ON (u.class_name = r.class_name OR u.class_name = TRIM(REPLACE(r.class_name, %s, %s)))
					 LEFT JOIN `{$table_subjects}` s ON (s.class_id = u.id AND s.subject_name = r.subject_name)
					 WHERE r.exam_id = %d AND (r.class_name = %s OR r.class_name = %s)
					 GROUP BY r.subject_name
					 ORDER BY s_order ASC, r.subject_name ASC",
					'Class ',
					'',
					$filter_exam,
					$filter_class,
					$clean_filter_class
				)
			);

			if ( empty( $subjects_objects ) ) {
				$subjects_objects = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT s.subject_name, 
								MAX(s.total_marks) as total_marks, 
								MAX(s.cq_marks) as max_cq, 
								MAX(s.mcq_marks) as max_mcq, 
								MAX(s.practical_marks) as max_pr, 
								MIN(s.subject_order) as s_order
						 FROM `{$table_subjects}` s
						 INNER JOIN `{$table_units}` u ON s.class_id = u.id
						 WHERE u.class_name = %s OR u.class_name = %s
						 GROUP BY s.subject_name
						 ORDER BY s_order ASC, s.subject_name ASC",
						$filter_class,
						$clean_filter_class
					)
				);
			}

			if ( empty( $students ) || empty( $subjects_objects ) ) {
				$sec_label = ! empty( $filter_section ) ? ' (' . esc_html( (string) $filter_section ) . ')' : '';
				echo '<div class="ifs-educore-bento-filter-card no-print" style="text-align:center; color:#64748b; padding:30px;">' . sprintf( esc_html__( 'No students or subject configurations found for %1$s%2$s in this exam scheme.', 'ifsedu-school-management' ), '<strong>' . esc_html( $filter_class ) . '</strong>', '<strong>' . esc_html( $sec_label ) . '</strong>' ) . '</div>';
			} else {
				$all_student_ids  = array_map( 'absint', wp_list_pluck( $students, 'id' ) );
				$results_map      = array();
				$exam_att_tab_map = array();

				if ( ! empty( $all_student_ids ) ) {
					$in_placeholders = implode( ',', array_fill( 0, count( $all_student_ids ), '%d' ) );

					$raw_tab_results = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT student_id, subject_name, cq_marks, mcq_marks, practical_marks, obtained_marks, grade, gpa 
							 FROM `{$table_results}` 
							 WHERE exam_id = %d AND student_id IN ({$in_placeholders})",
							array_merge( array( $filter_exam ), $all_student_ids )
						)
					);

					if ( ! empty( $raw_tab_results ) ) {
						foreach ( $raw_tab_results as $r_item ) {
							$results_map[ (int) $r_item->student_id ][ (string) $r_item->subject_name ] = $r_item;
						}
					}

					if ( $has_exam_att_table ) {
						$raw_att_results = $wpdb->get_results(
							$wpdb->prepare(
								"SELECT student_id, subject_name, status 
								 FROM `{$table_exam_att}` 
								 WHERE exam_id = %d AND student_id IN ({$in_placeholders})",
								array_merge( array( $filter_exam ), $all_student_ids )
							)
						);

						if ( ! empty( $raw_att_results ) ) {
							foreach ( $raw_att_results as $att_item ) {
								$exam_att_tab_map[ (int) $att_item->student_id ][ (string) $att_item->subject_name ] = (string) $att_item->status;
							}
						}
					}
				}
				// phpcs:enable
				?>

				<div class="ifs-report-actions-bar no-print">
					<div class="ifs-col-toggles-bar">
						<span><span class="dashicons dashicons-visibility" style="vertical-align:middle;"></span> <?php esc_html_e( 'Display Options:', 'ifsedu-school-management' ); ?></span>
						<label><input type="checkbox" id="toggle_col_roll" checked> <?php esc_html_e( 'Roll', 'ifsedu-school-management' ); ?></label>
						<label><input type="checkbox" id="toggle_col_id" checked> <?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></label>
						<label><input type="checkbox" id="toggle_col_name" checked> <?php esc_html_e( 'Name', 'ifsedu-school-management' ); ?></label>
					</div>

					<div style="display:flex; gap:8px;">
						<button type="button" onclick="window.print();" class="ifs-report-action-btn pdf">
							<span class="dashicons dashicons-printer"></span>
							<?php esc_html_e( 'Download / Print PDF', 'ifsedu-school-management' ); ?>
						</button>
						<button type="button" id="btnExportTabulationExcel" onclick="educoreExportToExcel('printableTabulationSheet', '<?php echo esc_js( $export_filename ); ?>');" class="ifs-report-action-btn excel">
							<span class="dashicons dashicons-media-spreadsheet"></span>
							<?php esc_html_e( 'Export Excel (.xls)', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</div>

				<div class="ifs-educore-tabulation-container" id="printableTabulationSheet">
					<div class="ifs-educore-report-header">
						<div class="ifs-educore-header-brand-row">
							<?php if ( ! empty( $school_logo ) ) : ?>
								<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="ifs-educore-header-logo" width="48" height="48">
							<?php endif; ?>
							<h3 class="ifs-educore-header-title"><?php echo esc_html( (string) $school_name ); ?></h3>
						</div>
						<?php if ( ! empty( $school_tagline ) ) : ?>
							<div class="ifs-educore-header-sub"><?php echo esc_html( (string) $school_tagline ); ?></div>
						<?php endif; ?>
						<h5 style="margin: 6px 0 0 0; font-weight: 800; color: #1e293b; font-size: 15px;"><?php echo esc_html( $exam ? (string) $exam->exam_name : '' ); ?> &mdash; <?php esc_html_e( 'Official Academic Tabulation Sheet', 'ifsedu-school-management' ); ?></h5>
						<span style="display: inline-block; background: #f1f5f9; color: #475569; padding: 3px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-top: 6px; border: 1px solid #cbd5e1;">
							<?php echo esc_html( preg_match( '/^class\s+/i', (string) $filter_class ) ? (string) $filter_class : 'Class ' . (string) $filter_class ); ?>
							<?php if ( ! empty( $filter_section ) ) : ?>
								(<?php esc_html_e( 'Section:', 'ifsedu-school-management' ); ?> <?php echo esc_html( (string) $filter_section ); ?>)
							<?php endif; ?>
						</span>
					</div>

					<div class="ifs-educore-tabulation-scroll-wrapper">
						<table class="ifs-educore-tabulation-table" id="exportableTabulationTable">
							<thead>
								<tr>
									<th rowspan="2" class="col-roll-hdr" style="width: 45px;"><?php esc_html_e( 'Roll', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2" class="col-id-hdr" style="width: 85px;"><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2" class="col-name-hdr" style="min-width: 140px; text-align: left;"><?php esc_html_e( 'Student Name', 'ifsedu-school-management' ); ?></th>

									<?php foreach ( $subjects_objects as $sub_col ) : ?>
										<th colspan="4" class="subject-parent-col">
											<?php echo esc_html( (string) $sub_col->subject_name ); ?>
											<span style="font-size:9.5px; font-weight:600; color:#475569; display:block;">(<?php echo (float) $sub_col->total_marks; ?>)</span>
										</th>
									<?php endforeach; ?>

									<th rowspan="2" style="min-width: 65px; background:#e2e8f0;"><?php esc_html_e( 'Total', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2" style="min-width: 55px; background:#e2e8f0;"><?php esc_html_e( 'GPA', 'ifsedu-school-management' ); ?></th>
									<th rowspan="2" style="min-width: 65px; background:#e2e8f0;"><?php esc_html_e( 'Result', 'ifsedu-school-management' ); ?></th>
								</tr>
								<tr>
									<?php foreach ( $subjects_objects as $sub_col ) : ?>
										<th class="ifs-sub-component-hdr" style="width:30px;">MCQ</th>
										<th class="ifs-sub-component-hdr" style="width:30px;">CQ</th>
										<th class="ifs-sub-component-hdr" style="width:30px;">PR</th>
										<th class="ifs-sub-component-hdr" style="width:40px; background:#eef2f6;">Tot (GP)</th>
									<?php endforeach; ?>
								</tr>
							</thead>
							<tbody>
								<?php
								foreach ( $students as $s ) :
									$student_tab_id  = absint( (int) $s->id );
									$student_results = $results_map[ $student_tab_id ] ?? array();
									$student_att_map = $exam_att_tab_map[ $student_tab_id ] ?? array();

									$total_obtained = 0;
									$sum_gpa        = 0;
									$sub_count      = 0;
									$has_failed     = false;
									$has_absent     = false;
									$has_no_data    = empty( $student_results );
									?>
								<tr>
									<td class="col-roll-cell"><strong>#<?php echo esc_html( (string) $s->roll_no ); ?></strong></td>
									<td class="col-id-cell"><code><?php echo esc_html( (string) $s->student_id ); ?></code></td>
									<td class="col-name-cell" style="text-align: left; font-weight: 700; color: #0f172a; white-space: nowrap;"><?php echo esc_html( (string) $s->full_name ); ?></td>

									<?php
									foreach ( $subjects_objects as $sub_col ) :
										$sub_name           = (string) $sub_col->subject_name;
										$sub_attendance     = $student_att_map[ $sub_name ] ?? 'Present';
										$is_sub_absent      = ( 'Absent' === $sub_attendance );
										$has_subject_result = isset( $student_results[ $sub_name ] );

										if ( $is_sub_absent ) {
											$has_absent = true;
											$sub_count++;
											?>
											<td>A</td>
											<td>A</td>
											<td>A</td>
											<td style="background: #fef2f2;">
												<strong>A</strong><br>
												<small style="font-weight: 800; font-size:9.5px; color: #dc2626;">(Absent)</small>
											</td>
											<?php
										} elseif ( $has_subject_result ) {
											$res            = $student_results[ $sub_name ];
											$total_obtained += (float) $res->obtained_marks;
											$sum_gpa        += (float) $res->gpa;
											$sub_count++;

											$sub_failed = ( 'F' === strtoupper( trim( (string) $res->grade ) ) || (float) $res->gpa <= 0 );
											if ( $sub_failed ) {
												$has_failed = true;
											}

											$cq_val  = isset( $res->cq_marks ) && '' !== (string) $res->cq_marks ? (float) $res->cq_marks : '—';
											$mcq_val = isset( $res->mcq_marks ) && '' !== (string) $res->mcq_marks ? (float) $res->mcq_marks : '—';
											$pr_val  = isset( $res->practical_marks ) && '' !== (string) $res->practical_marks ? (float) $res->practical_marks : '—';
											$obt_val = isset( $res->obtained_marks ) && '' !== (string) $res->obtained_marks ? (float) $res->obtained_marks : '—';
											$gr_val  = ! empty( $res->grade ) ? (string) $res->grade : 'N/A';

											$att_tag = '';
											if ( 'Late' === $sub_attendance ) {
												$att_tag = ' <small style="color:#d97706; font-weight:800;">(L)</small>';
											}
											?>
											<td><?php echo esc_html( is_numeric( $mcq_val ) ? (string) $mcq_val : $mcq_val ); ?></td>
											<td><?php echo esc_html( is_numeric( $cq_val ) ? (string) $cq_val : $cq_val ); ?></td>
											<td><?php echo esc_html( is_numeric( $pr_val ) ? (string) $pr_val : $pr_val ); ?></td>
											<td style="background: <?php echo $sub_failed ? '#fef2f2' : '#f0fdf4'; ?>;">
												<strong><?php echo esc_html( is_numeric( $obt_val ) ? (string) $obt_val : $obt_val ); ?></strong><?php echo $att_tag; ?><br>
												<small style="font-weight: 800; font-size:9.5px; color: <?php echo $sub_failed ? '#dc2626' : '#047857'; ?>;">(<?php echo esc_html( $gr_val ); ?>)</small>
											</td>
										<?php } else { ?>
											<td>—</td>
											<td>—</td>
											<td>—</td>
											<td style="color: #64748b; background:#f8fafc;">
												<strong>—</strong>
											</td>
										<?php }
									endforeach;

									if ( $has_no_data ) {
										$display_total = '—';
										$display_gpa   = '—';
										$display_res   = 'NO DATA';
										$res_bg        = '#f1f5f9';
										$res_color     = '#64748b';
										$res_border    = '#cbd5e1';
									} elseif ( $has_absent ) {
										$display_total = 'A';
										$display_gpa   = 'A';
										$display_res   = 'ABSENT';
										$res_bg        = '#fee2e2';
										$res_color     = '#dc2626';
										$res_border    = '#fecaca';
									} else {
										$avg_gpa   = ( $sub_count > 0 ) ? ( $sum_gpa / $sub_count ) : 0;
										$final_gpa = $has_failed ? '0.00' : number_format( $avg_gpa, 2 );

										$display_total = (float) $total_obtained;
										$display_gpa   = (string) $final_gpa;
										$display_res   = $has_failed ? esc_html__( 'FAIL', 'ifsedu-school-management' ) : esc_html__( 'PASS', 'ifsedu-school-management' );
										$res_bg        = $has_failed ? '#fee2e2' : '#ecfdf5';
										$res_color     = $has_failed ? '#dc2626' : '#047857';
										$res_border    = $has_failed ? '#fecaca' : '#a7f3d0';
									}
									?>

									<td style="font-weight: 800; color:#0f172a;"><?php echo esc_html( is_numeric( $display_total ) ? (string) $display_total : $display_total ); ?></td>
									<td style="font-weight: 800; color: <?php echo ( 'A' === $display_gpa || '—' === $display_gpa ) ? '#64748b' : ( $has_failed ? '#dc2626' : '#00523c' ); ?>;"><?php echo esc_html( $display_gpa ); ?></td>
									<td>
										<span style="padding: 2px 6px; border-radius: 12px; font-weight: 800; font-size: 10px; background: <?php echo $res_bg; ?>; color: <?php echo $res_color; ?>; border: 1px solid <?php echo $res_border; ?>;">
											<?php echo $display_res; ?>
										</span>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<div class="ifs-educore-sign-row">
						<div class="ifs-educore-signature-col">
							<div class="ifs-educore-sign-line"><?php esc_html_e( 'Tabulator Signature', 'ifsedu-school-management' ); ?></div>
						</div>
						<div class="ifs-educore-signature-col">
							<div class="ifs-educore-sign-line"><?php esc_html_e( 'Exam Controller', 'ifsedu-school-management' ); ?></div>
						</div>
						<div class="ifs-educore-signature-col">
							<?php if ( ! empty( $principal_sig ) ) : ?>
								<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" class="ifs-sig-img-box">
							<?php endif; ?>
							<div class="ifs-educore-sign-line"><?php esc_html_e( 'Principal / Headmaster', 'ifsedu-school-management' ); ?></div>
						</div>
					</div>
				</div>
				<?php
			}
		}
		?>

	</div>

	<script>
	/**
	 * Dedicated Excel (.xls) Export Engine
	 */
	window.educoreExportToExcel = function(containerId, filename) {
		var container = document.getElementById(containerId);
		if (!container) {
			return;
		}

		var clone = container.cloneNode(true);
		clone.querySelectorAll('.ifs-col-hidden, .no-print, img').forEach(function(el) {
			el.remove();
		});

		clone.querySelectorAll('code').forEach(function(codeEl) {
			var td = codeEl.closest('td');
			if (td) {
				td.style.msoNumberFormat = '\\@';
			}
		});

		var excelTemplate = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' +
			'<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">' +
			'<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>' +
			'<x:Name>Academic_Report</x:Name>' +
			'<x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>' +
			'</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->' +
			'<style>' +
			'body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }' +
			'table { border-collapse: collapse; width: 100%; margin-bottom: 12px; }' +
			'th, td { border: 1px solid #4b5563; padding: 5px 8px; text-align: center; vertical-align: middle; }' +
			'th { background-color: #3f5e29; font-weight: bold; color: #ffffff; }' +
			'.ifs-school-name-text, .ifs-educore-header-title { font-size: 16pt; font-weight: bold; color: #2f4820; }' +
			'.ifs-transcript-title-line { font-size: 13pt; font-weight: bold; color: #dc2626; margin: 8px 0; }' +
			'</style></head><body>' + clone.innerHTML + '</body></html>';

		var blob = new Blob(['\ufeff', excelTemplate], { type: 'application/vnd.ms-excel;charset=utf-8' });
		var downloadUrl = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = downloadUrl;
		a.download = filename || 'Academic_Report.xls';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(downloadUrl);
	};
	</script>
	<?php
}