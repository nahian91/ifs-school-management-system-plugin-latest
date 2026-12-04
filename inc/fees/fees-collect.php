<?php
/**
 * Fee Collection Module Engine with Automated Late Fine Rules, Prior Due Checks & Billing Month Restrictions
 * File: inc/fees/fees-collect.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Helper: Check whether current user is authorized for fee operations.
 */
function educore_fees_user_can_collect() {
	$current_user = wp_get_current_user();
	if ( ! $current_user || ! $current_user->exists() ) {
		return false;
	}
	$roles = (array) $current_user->roles;
	if ( current_user_can( 'manage_options' ) || in_array( 'administrator', $roles, true ) || in_array( 'accountant', $roles, true ) ) {
		return true;
	}
	return function_exists( 'educore_has_access' ) && educore_has_access( array( 'administrator', 'accountant' ) );
}

// 1. AJAX Handler to dynamically load Sections based on Class.
add_action( 'wp_ajax_ifs_educore_get_sections_by_class_fee', 'ifs_educore_get_sections_by_class_fee_handler' );
/**
 * AJAX Handler: Load Sections based on Class
 */
function ifs_educore_get_sections_by_class_fee_handler() {
	check_ajax_referer( 'ifs_educore_fee_nonce', 'security' );

	if ( ! educore_fees_user_can_collect() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_units = $wpdb->prefix . 'sms_academic_units';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$sections = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT section_name FROM `{$table_units}` WHERE (class_name = %s OR class_name = %s) AND section_name != '' ORDER BY sort_order ASC, section_name ASC",
			$class_name,
			$clean_class
		)
	);
	// phpcs:enable

	if ( ! empty( $sections ) && is_array( $sections ) ) {
		usort( $sections, 'strnatcasecmp' );
	}

	wp_send_json_success( is_array( $sections ) ? $sections : array() );
}

// 2. AJAX Handler to fetch configured Fee Categories & Amounts strictly from Fees Settings.
add_action( 'wp_ajax_ifs_educore_get_fee_types_by_class', 'ifs_educore_get_fee_types_by_class_handler' );
/**
 * AJAX Handler: Fetch fee categories and calculate automated late fines.
 */
function ifs_educore_get_fee_types_by_class_handler() {
	check_ajax_referer( 'ifs_educore_fee_nonce', 'security' );

	if ( ! educore_fees_user_can_collect() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_fee_types = $wpdb->prefix . 'sms_fee_types';
	$table_late_cfg  = $wpdb->prefix . 'sms_late_fee_config';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name    = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$billing_month = isset( $_POST['billing_month'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_month'] ) ) : gmdate( 'F' );
	$billing_year  = isset( $_POST['billing_year'] ) ? absint( wp_unslash( $_POST['billing_year'] ) ) : (int) gmdate( 'Y' );
	// phpcs:enable

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	$fee_types = array();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( ! empty( $class_name ) ) {
		$fee_types = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, fee_title, amount, period_type FROM `{$table_fee_types}` WHERE class_name = %s OR class_name = %s ORDER BY id ASC",
				$class_name,
				$clean_class
			)
		);
	}

	$calculated_fine = 0.00;
	$late_cfg        = $wpdb->get_row( "SELECT * FROM `{$table_late_cfg}` LIMIT 1" );
	// phpcs:enable

	if ( $late_cfg && 'active' === strtolower( (string) $late_cfg->status ) ) {
		$today_timestamp = time();
		$month_num       = gmdate( 'm', strtotime( $billing_month . ' 1' ) );
		$due_date_str    = sprintf( '%04d-%02d-%02d', $billing_year, $month_num, absint( $late_cfg->fine_start_date ) );
		$due_timestamp   = strtotime( $due_date_str );

		if ( $due_timestamp && $today_timestamp > $due_timestamp ) {
			$overdue_days = floor( ( $today_timestamp - $due_timestamp ) / DAY_IN_SECONDS );

			if ( $overdue_days > absint( $late_cfg->grace_days ) ) {
				$effective_days = $overdue_days - absint( $late_cfg->grace_days );
				$fine_type      = $late_cfg->fine_type;
				$rate_val       = floatval( $late_cfg->fine_amount );
				$max_cap        = floatval( $late_cfg->max_fine_cap );

				if ( 'Fixed' === $fine_type ) {
					$calculated_fine = $rate_val;
				} elseif ( 'Daily' === $fine_type ) {
					$calculated_fine = $rate_val * $effective_days;
				} elseif ( 'Percentage' === $fine_type ) {
					$calculated_fine = $rate_val;
				}

				if ( $max_cap > 0 && $calculated_fine > $max_cap ) {
					$calculated_fine = $max_cap;
				}
			}
		}
	}

	wp_send_json_success(
		array(
			'fee_types'   => is_array( $fee_types ) ? $fee_types : array(),
			'late_fine'   => $calculated_fine,
			'fine_type'   => $late_cfg ? $late_cfg->fine_type : 'Fixed',
			'fine_amount' => $late_cfg ? floatval( $late_cfg->fine_amount ) : 0.00,
			'grace_days'  => $late_cfg ? absint( $late_cfg->grace_days ) : 0,
			'start_date'  => $late_cfg ? absint( $late_cfg->fine_start_date ) : 12,
		)
	);
}

// 3. AJAX Handler to dynamically filter student list by Class & Section.
add_action( 'wp_ajax_ifs_educore_get_students_for_fee_collect', 'ifs_educore_get_students_for_fee_collect_handler' );
/**
 * AJAX Handler: Filter active student list by Class and Section.
 */
function ifs_educore_get_students_for_fee_collect_handler() {
	check_ajax_referer( 'ifs_educore_fee_nonce', 'security' );

	if ( ! educore_fees_user_can_collect() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	// phpcs:enable

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( empty( $class_name ) ) {
		$students = $wpdb->get_results(
			"SELECT id, full_name, student_id, roll_no, class_name, section_name, shift, admission_date, fee_start_date, waiver_percentage, waiver_staff_id 
			 FROM `{$table_students}` WHERE status = 'Active' 
			 ORDER BY class_name ASC, CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 250"
		);
	} else {
		if ( ! empty( $section_name ) ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, full_name, student_id, roll_no, class_name, section_name, shift, admission_date, fee_start_date, waiver_percentage, waiver_staff_id 
					 FROM `{$table_students}` WHERE status = 'Active' AND (class_name = %s OR class_name = %s) AND section_name = %s 
					 ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 400",
					$class_name,
					$clean_class,
					$section_name
				)
			);
		} else {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, full_name, student_id, roll_no, class_name, section_name, shift, admission_date, fee_start_date, waiver_percentage, waiver_staff_id 
					 FROM `{$table_students}` WHERE status = 'Active' AND (class_name = %s OR class_name = %s) 
					 ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$class_name,
					$clean_class
				)
			);
		}
	}
	// phpcs:enable

	$data = array();
	if ( ! empty( $students ) ) {
		foreach ( $students as $s ) {
			$sec_str   = ! empty( $s->section_name ) ? ' (' . $s->section_name . ')' : '';
			$shift_str = ( ! empty( $s->shift ) && 'No Shift' !== $s->shift ) ? ' [' . $s->shift . ']' : '';
			$data[]    = array(
				'id'                => absint( $s->id ),
				'full_name'         => esc_html( $s->full_name ),
				'student_id'        => esc_html( strtoupper( (string) $s->student_id ) ),
				'roll_no'           => esc_html( $s->roll_no ),
				'class_name'        => esc_html( $s->class_name ),
				'section_name'      => esc_html( $s->section_name ? $s->section_name : '' ),
				'class_info'        => esc_html( $s->class_name . $sec_str . $shift_str ),
				'admission_date'    => esc_html( $s->admission_date ? $s->admission_date : '' ),
				'fee_start_date'    => esc_html( $s->fee_start_date ? $s->fee_start_date : ( $s->admission_date ? $s->admission_date : '' ) ),
				'waiver_percentage' => floatval( $s->waiver_percentage ?? 0 ),
				'waiver_staff_id'   => absint( $s->waiver_staff_id ?? 0 ),
			);
		}
	}

	wp_send_json_success( $data );
}

// 4. AJAX Handler to fetch details of a single student, missing unbilled months & recorded past dues.
add_action( 'wp_ajax_ifs_educore_get_single_student_waiver_info', 'ifs_educore_get_single_student_waiver_info_handler' );
/**
 * AJAX Handler: Fetch student waiver details, unbilled months, and past dues.
 */
function ifs_educore_get_single_student_waiver_info_handler() {
	check_ajax_referer( 'ifs_educore_fee_nonce', 'security' );

	if ( ! educore_fees_user_can_collect() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students  = $wpdb->prefix . 'sms_students';
	$table_staff     = $wpdb->prefix . 'sms_staff';
	$table_fees      = $wpdb->prefix . 'sms_fees';
	$table_fee_types = $wpdb->prefix . 'sms_fee_types';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$student_id_num     = isset( $_POST['student_id'] ) ? absint( wp_unslash( $_POST['student_id'] ) ) : 0;
	$search_uid         = isset( $_POST['search_uid'] ) ? sanitize_text_field( wp_unslash( $_POST['search_uid'] ) ) : '';
	$current_target_month = isset( $_POST['target_month'] ) ? sanitize_text_field( wp_unslash( $_POST['target_month'] ) ) : gmdate( 'F' );
	$current_target_year  = isset( $_POST['target_year'] ) ? absint( wp_unslash( $_POST['target_year'] ) ) : (int) gmdate( 'Y' );
	// phpcs:enable

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( $student_id_num > 0 ) {
		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name, student_id, roll_no, class_name, section_name, shift, admission_date, fee_start_date, waiver_percentage, waiver_staff_id FROM `{$table_students}` WHERE id = %d AND status = 'Active' LIMIT 1", $student_id_num ) );
	} elseif ( ! empty( $search_uid ) ) {
		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name, student_id, roll_no, class_name, section_name, shift, admission_date, fee_start_date, waiver_percentage, waiver_staff_id FROM `{$table_students}` WHERE (student_id = %s OR student_id LIKE %s) AND status = 'Active' LIMIT 1", $search_uid, '%' . $wpdb->esc_like( $search_uid ) . '%' ) );
	} else {
		wp_send_json_error( array( 'message' => esc_html__( 'Invalid parameters provided.', 'ifsedu-school-management' ) ) );
	}

	if ( ! $student ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Student not found.', 'ifsedu-school-management' ) ) );
	}

	$staff_ref_name = '';
	$staff_id_val   = absint( $student->waiver_staff_id );
	if ( $staff_id_val > 0 ) {
		$staff_row = $wpdb->get_row( $wpdb->prepare( "SELECT full_name, designation FROM `{$table_staff}` WHERE id = %d LIMIT 1", $staff_id_val ) );
		if ( $staff_row ) {
			$staff_ref_name = $staff_row->full_name . ' (' . $staff_row->designation . ')';
		}
	}

	$effective_fee_start = ! empty( $student->fee_start_date ) ? $student->fee_start_date : ( ! empty( $student->admission_date ) ? $student->admission_date : '' );

	$recorded_invoices = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT invoice_id, fee_type, fee_month, fee_year, amount, discount, net_payable, paid_amount, due_amount, payment_status 
			 FROM `{$table_fees}` 
			 WHERE student_id = %d",
			$student->id
		)
	);

	$recorded_due_total   = 0.00;
	$due_breakdown_items  = array();
	$recorded_paid_months = array();

	if ( ! empty( $recorded_invoices ) ) {
		foreach ( $recorded_invoices as $inv ) {
			$key = strtolower( trim( $inv->fee_month ) ) . '_' . trim( $inv->fee_year );
			if ( 'Paid' === $inv->payment_status || floatval( $inv->due_amount ) <= 0 ) {
				$recorded_paid_months[] = $key;
			} else {
				$due_amt              = floatval( $inv->due_amount );
				$recorded_due_total  += $due_amt;
				$due_breakdown_items[] = array(
					'fee_title' => $inv->fee_type,
					'month'     => ucfirst( $inv->fee_month ),
					'year'      => $inv->fee_year,
					'status'    => 'Unpaid Invoice',
					'amount'    => $due_amt,
				);
			}
		}
	}

	$unbilled_due_total = 0.00;
	$clean_class        = trim( str_ireplace( 'Class ', '', $student->class_name ) );

	$monthly_fee_row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT amount, fee_title FROM `{$table_fee_types}` WHERE (class_name = %s OR class_name = %s) AND period_type = 'Monthly' ORDER BY id ASC LIMIT 1",
			$student->class_name,
			$clean_class
		)
	);
	// phpcs:enable

	$standard_monthly_amt = $monthly_fee_row ? floatval( $monthly_fee_row->amount ) : 0.00;
	$fee_title_name       = $monthly_fee_row ? $monthly_fee_row->fee_title : __( 'Tuition Fee', 'ifsedu-school-management' );
	$waiver_pct           = floatval( $student->waiver_percentage ?? 0 );

	if ( ! empty( $effective_fee_start ) ) {
		$start_ts  = strtotime( gmdate( 'Y-m-01', strtotime( $effective_fee_start ) ) );
		$target_ts = strtotime( gmdate( 'Y-m-01', strtotime( $current_target_month . ' 1, ' . $current_target_year ) ) );

		$cursor_ts = $start_ts;
		while ( $cursor_ts < $target_ts ) {
			$m_name = gmdate( 'F', $cursor_ts );
			$m_year = gmdate( 'Y', $cursor_ts );
			$m_key  = strtolower( $m_name ) . '_' . $m_year;

			if ( ! in_array( $m_key, $recorded_paid_months, true ) ) {
				$month_cost = $standard_monthly_amt;
				if ( $waiver_pct > 0 && $month_cost > 0 ) {
					$month_cost = max( 0, $month_cost - ( ( $month_cost * $waiver_pct ) / 100 ) );
				}

				if ( $month_cost > 0 ) {
					$unbilled_due_total   += $month_cost;
					$due_breakdown_items[] = array(
						'fee_title' => $fee_title_name,
						'month'     => $m_name,
						'year'      => $m_year,
						'status'    => 'Unbilled Month',
						'amount'    => $month_cost,
					);
				}
			}

			$cursor_ts = strtotime( '+1 month', $cursor_ts );
		}
	}

	$total_all_past_dues = $recorded_due_total + $unbilled_due_total;

	wp_send_json_success(
		array(
			'id'                  => absint( $student->id ),
			'full_name'           => esc_html( $student->full_name ),
			'student_id'          => esc_html( strtoupper( (string) $student->student_id ) ),
			'roll_no'             => esc_html( $student->roll_no ),
			'class_name'          => esc_html( $student->class_name ),
			'section_name'        => esc_html( $student->section_name ? $student->section_name : '' ),
			'shift'               => esc_html( $student->shift ? $student->shift : 'No Shift' ),
			'admission_date'      => esc_html( $student->admission_date ? $student->admission_date : '' ),
			'fee_start_date'      => esc_html( $effective_fee_start ),
			'fee_start_display'   => esc_html( $effective_fee_start ? date_i18n( 'F Y', strtotime( $effective_fee_start ) ) : __( 'From Admission', 'ifsedu-school-management' ) ),
			'waiver_percentage'   => $waiver_pct,
			'staff_ref_name'      => esc_html( $staff_ref_name ),
			'previous_due'        => $total_all_past_dues,
			'due_breakdown_items' => $due_breakdown_items,
		)
	);
}

/**
 * Render Fee Collection Module Engine View
 */
function educore_fees_collect_view() {
	global $wpdb;

	if ( ! educore_fees_user_can_collect() ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to collect fees.', 'ifsedu-school-management' ) );
	}

	$table_students = $wpdb->prefix . 'sms_students';
	$table_fees     = $wpdb->prefix . 'sms_fees';
	$table_units    = $wpdb->prefix . 'sms_academic_units';

	$db_error = '';
	$back_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'fees',
			'sub'  => 'list',
		),
		admin_url( 'admin.php' )
	);

	$req_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' === $req_method && isset( $_POST['educore_collect_fee'] ) ) {
		$fee_nonce = isset( $_POST['ifs_educore_fee_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ifs_educore_fee_nonce'] ) ) : '';
		if ( wp_verify_nonce( $fee_nonce, 'collect_fee_action' ) ) {

			$student_id   = isset( $_POST['student_id'] ) ? absint( wp_unslash( $_POST['student_id'] ) ) : 0;
			$amount       = isset( $_POST['amount'] ) ? max( 0, floatval( wp_unslash( $_POST['amount'] ) ) ) : 0;
			$late_fine    = isset( $_POST['late_fine'] ) ? max( 0, floatval( wp_unslash( $_POST['late_fine'] ) ) ) : 0;
			$previous_due = isset( $_POST['previous_due'] ) ? max( 0, floatval( wp_unslash( $_POST['previous_due'] ) ) ) : 0;
			$discount     = isset( $_POST['discount'] ) ? max( 0, floatval( wp_unslash( $_POST['discount'] ) ) ) : 0;
			$paid_amount  = isset( $_POST['paid_amount'] ) ? max( 0, floatval( wp_unslash( $_POST['paid_amount'] ) ) ) : 0;

			$gross_total = $amount + $late_fine + $previous_due;
			$net_payable = max( 0, $gross_total - $discount );
			$due_amount  = max( 0, $net_payable - $paid_amount );

			$payment_status = 'Unpaid';
			if ( $paid_amount >= $net_payable && $net_payable > 0 ) {
				$payment_status = 'Paid';
				$due_amount     = 0;
			} elseif ( $paid_amount > 0 && $paid_amount < $net_payable ) {
				$payment_status = 'Partial';
			}

			$prefix_fee = get_option( 'educore_prefix_fee', 'INV-' );
			if ( empty( $prefix_fee ) ) {
				$prefix_fee = 'INV-';
			}
			$invoice_id = $prefix_fee . gmdate( 'ym' ) . '-' . wp_rand( 10000, 99999 );

			$fee_month = isset( $_POST['fee_month'] ) ? sanitize_text_field( wp_unslash( $_POST['fee_month'] ) ) : '';
			$fee_year  = isset( $_POST['fee_year'] ) ? absint( wp_unslash( $_POST['fee_year'] ) ) : (int) gmdate( 'Y' );
			$fee_type  = isset( $_POST['fee_type'] ) ? sanitize_text_field( wp_unslash( $_POST['fee_type'] ) ) : '';
			$p_method  = isset( $_POST['payment_method'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) : 'Cash';
			$trx_id    = isset( $_POST['transaction_id'] ) ? sanitize_text_field( wp_unslash( $_POST['transaction_id'] ) ) : '';
			$remarks   = isset( $_POST['remarks'] ) ? sanitize_text_field( wp_unslash( $_POST['remarks'] ) ) : '';

			$data = array(
				'invoice_id'     => $invoice_id,
				'student_id'     => $student_id,
				'fee_month'      => $fee_month,
				'fee_year'       => $fee_year,
				'fee_type'       => $fee_type,
				'amount'         => $amount,
				'late_fine'      => $late_fine,
				'discount'       => $discount,
				'net_payable'    => $net_payable,
				'paid_amount'    => $paid_amount,
				'due_amount'     => $due_amount,
				'payment_status' => $payment_status,
				'payment_method' => $p_method,
				'transaction_id' => $trx_id,
				'remarks'        => $remarks,
				'payment_date'   => current_time( 'mysql' ),
				'collected_by'   => get_current_user_id(),
			);

			$format = array(
				'%s', '%d', '%s', '%d', '%s', '%f', '%f', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%d',
			);

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$inserted = $wpdb->insert( "{$table_fees}", $data, $format );
			// phpcs:enable

			if ( $inserted ) {
				if ( function_exists( 'educore_log_activity' ) ) {
					/* translators: 1: Invoice ID, 2: Paid Amount */
					educore_log_activity( sprintf( __( 'Collected fee invoice: (%1$s) Amount: %2$.2f', 'ifsedu-school-management' ), $invoice_id, $paid_amount ) );
				}

				$redirect_url = add_query_arg(
					array(
						'page' => 'school_management_system',
						'tab'  => 'fees',
						'sub'  => 'list',
						'msg'  => 'collected',
					),
					admin_url( 'admin.php' )
				);

				if ( ! headers_sent() ) {
					wp_safe_redirect( $redirect_url );
					exit;
				} else {
					echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $redirect_url ) ) . ';</script>';
					exit;
				}
			} else {
				$db_error = $wpdb->last_error ? $wpdb->last_error : __( 'Failed to record fee entry in database.', 'ifsedu-school-management' );
			}
		} else {
			$db_error = __( 'Security nonce mismatch. Please refresh and try again.', 'ifsedu-school-management' );
		}
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$raw_classes_data = $wpdb->get_results(
		"SELECT class_name, MIN(sort_order) as min_sort 
		 FROM `{$table_units}` 
		 WHERE class_name IS NOT NULL AND class_name != '' 
		 GROUP BY class_name 
		 ORDER BY min_sort ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC"
	);

	// Initial limited list (AJAX & Live ID Search scale to 5,000+ students).
	$students = $wpdb->get_results(
		"SELECT id, full_name, student_id, roll_no, class_name, section_name, shift, admission_date, fee_start_date, waiver_percentage, waiver_staff_id 
		 FROM `{$table_students}` WHERE status = 'Active' 
		 ORDER BY id DESC LIMIT 200"
	);
	// phpcs:enable

	$raw_classes = array();
	if ( ! empty( $raw_classes_data ) && is_array( $raw_classes_data ) ) {
		foreach ( $raw_classes_data as $c_row ) {
			$raw_classes[] = (object) array( 'class_name' => $c_row->class_name );
		}
	}

	$months        = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
	$current_month = gmdate( 'F' );
	$current_year  = gmdate( 'Y' );
	?>

	<div class="ifs-educore-fees-container">

		<!-- Navigation Bar -->
		<div class="ifs-educore-top-bar">
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-back">
				<span class="dashicons dashicons-arrow-left-alt" style="font-size:14px; width:14px; height:14px;"></span>
				<?php esc_html_e( 'Back to Fee Directory', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<?php if ( ! empty( $db_error ) ) : ?>
			<div class="ifs-educore-alert-error">
				<span class="dashicons dashicons-warning" style="font-size:18px; width:18px; height:18px;"></span>
				<span><strong><?php esc_html_e( 'Database Error:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( $db_error ); ?></span>
			</div>
		<?php endif; ?>

		<!-- Main Entry Workspace Bento Box -->
		<div class="ifs-educore-bento-card">

			<form method="POST" action="" id="ifs_educore_fee_collect_form">
				<?php wp_nonce_field( 'collect_fee_action', 'ifs_educore_fee_nonce' ); ?>

				<!-- Live Search + Cascade Category Filter -->
				<div class="ifs-educore-grid-filter-live">

					<!-- 1. Live Instant ID Search -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color:#00523c;">
							<span class="dashicons dashicons-search" style="font-size:13px; width:13px; height:13px; vertical-align:middle;"></span>
							<?php esc_html_e( 'Live ID Search', 'ifsedu-school-management' ); ?>
						</label>
						<input type="text" id="ifs_educore_live_id_search" class="ifs-educore-field-input" placeholder="<?php esc_attr_e( 'Type ID e.g. STU-0001', 'ifsedu-school-management' ); ?>" style="font-weight:700; border-color:#00523c; background:#ffffff; text-transform:capitalize;" autocomplete="off">
					</div>

					<!-- 2. Class Filter -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Class', 'ifsedu-school-management' ); ?></label>
						<select id="ifs_educore_fee_class_filter" class="ifs-educore-field-select" style="font-weight:600;">
							<option value=""><?php esc_html_e( '-- All Classes --', 'ifsedu-school-management' ); ?></option>
							<?php if ( ! empty( $raw_classes ) && is_array( $raw_classes ) ) : ?>
								<?php foreach ( $raw_classes as $cls_obj ) : ?>
									<option value="<?php echo esc_attr( $cls_obj->class_name ); ?>"><?php echo esc_html( $cls_obj->class_name ); ?></option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</div>

					<!-- 3. Section Filter (Dynamic) -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Section', 'ifsedu-school-management' ); ?></label>
						<select id="ifs_educore_fee_section_filter" class="ifs-educore-field-select" style="font-weight:600;">
							<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>

					<!-- 4. Student Dropdown -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Target Student', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<select name="student_id" id="ifs_educore_fee_student_select" class="ifs-educore-field-select" style="font-size:13.5px; font-weight:700;" required>
							<option value=""><?php esc_html_e( '-- Choose Active Student --', 'ifsedu-school-management' ); ?></option>
							<?php
							if ( ! empty( $students ) ) :
								foreach ( $students as $s ) :
									$sec_info   = ! empty( $s->section_name ) ? ' (' . $s->section_name . ')' : '';
									$shift_info = ( ! empty( $s->shift ) && 'No Shift' !== $s->shift ) ? ' [' . $s->shift . ']' : '';
									?>
									<option value="<?php echo esc_attr( $s->id ); ?>" data-uid="<?php echo esc_attr( strtoupper( (string) $s->student_id ) ); ?>">
										<?php
										printf(
											/* translators: 1: Student roll number, 2: Student full name, 3: Student ID, 4: Class name, 5: Section info (optional), 6: Shift info (optional) */
											esc_html__( '[Roll: %1$s] - %2$s (ID: %3$s) | %4$s%5$s%6$s', 'ifsedu-school-management' ),
											esc_html( $s->roll_no ),
											esc_html( $s->full_name ),
											esc_html( strtoupper( (string) $s->student_id ) ),
											esc_html( $s->class_name ),
											esc_html( $sec_info ),
											esc_html( $shift_info )
										);
										?>
									</option>
									<?php
								endforeach;
							endif;
							?>
						</select>
					</div>
				</div>

				<!-- Dynamic Student Waiver, Fee Start Date & Previous Arrears Info Strip -->
				<div id="ifs_educore_student_info_strip" class="ifs-educore-student-quick-strip">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
						<div>
							<strong id="ifs_educore_strip_student_name" style="font-size:15px; color:#065f46;"></strong> 
							<span id="ifs_educore_strip_student_class" style="font-weight:600; margin-left:6px;"></span>
							<span id="ifs_educore_strip_fee_start_badge" style="background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; padding:2px 8px; border-radius:4px; font-size:11.5px; font-weight:700; margin-left:8px;"></span>
						</div>
						<div style="display:flex; gap:8px; align-items:center;">
							<div id="ifs_educore_strip_due_badge" style="display:none; background:#fef2f2; border:1.5px solid #ef4444; padding:4px 12px; border-radius:20px; font-weight:800; color:#dc2626; font-size:12px;">
								<span class="dashicons dashicons-warning" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span>
								<span id="ifs_educore_strip_due_text"></span>
							</div>
							<div id="ifs_educore_strip_waiver_badge" style="display:none; background:#ffffff; border:1.5px solid #059669; padding:4px 12px; border-radius:20px; font-weight:800; color:#059669; font-size:12px;">
								<span class="dashicons dashicons-tag" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span>
								<span id="ifs_educore_strip_waiver_text"></span>
							</div>
						</div>
					</div>
					<div id="ifs_educore_strip_due_details" style="display:none; margin-top:12px;"></div>
				</div>

				<!-- Parameters Grid -->
				<div class="ifs-educore-grid-3" style="margin-bottom: 20px;">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Fee Category Type', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<select name="fee_type" id="ifs_educore_fee_type_select" class="ifs-educore-field-select" required>
							<option value=""><?php esc_html_e( '-- Select Class or Student First --', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Billing Month', 'ifsedu-school-management' ); ?></label>
						<select name="fee_month" id="ifs_educore_fee_month_select" class="ifs-educore-field-select" required>
							<?php foreach ( $months as $m ) : ?>
								<option value="<?php echo esc_attr( $m ); ?>" <?php selected( $current_month, $m ); ?>>
									<?php echo esc_html( $m ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Billing Year', 'ifsedu-school-management' ); ?></label>
						<input type="number" name="fee_year" id="ifs_educore_fee_year_input" class="ifs-educore-field-input" value="<?php echo esc_attr( $current_year ); ?>" required>
					</div>
				</div>

				<!-- Mathematical Ledger & Quick Waiver Panel -->
				<div class="ifs-educore-ledger-panel">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Current Month Fee (৳)', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<input type="number" step="0.01" name="amount" id="ifs_educore_fee_amount" class="ifs-educore-field-input" value="0.00" min="0" required>
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color: #dc2626;"><?php esc_html_e( 'Late Fine (৳)', 'ifsedu-school-management' ); ?></label>
						<input type="number" step="0.01" name="late_fine" id="ifs_educore_fee_fine" class="ifs-educore-field-input" value="0.00" min="0">
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color: #b91c1c;">
							<?php esc_html_e( 'Previous Arrears / Due (৳)', 'ifsedu-school-management' ); ?>
							<button type="button" id="btn_clear_past_due" style="background:none; border:none; color:#2563eb; font-size:10px; cursor:pointer; font-weight:700;"></button>
						</label>
						<input type="number" step="0.01" name="previous_due" id="ifs_educore_fee_previous_due" class="ifs-educore-field-input" value="0.00" min="0" readonly style="border-color:#fca5a5; font-weight:800; color:#b91c1c; background:#fef2f2; cursor:not-allowed;">
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color: #2563eb;"><?php esc_html_e( 'Waiver / Discount (৳)', 'ifsedu-school-management' ); ?></label>
						<input type="number" step="0.01" name="discount" id="ifs_educore_fee_discount" class="ifs-educore-field-input" value="0.00" min="0">
						<div class="ifs-educore-pct-group">
							<button type="button" class="ifs-educore-btn-pct ifs-educore-discount-btn" data-pct="5">5%</button>
							<button type="button" class="ifs-educore-btn-pct ifs-educore-discount-btn" data-pct="10">10%</button>
							<button type="button" class="ifs-educore-btn-pct ifs-educore-discount-btn" data-pct="50">50%</button>
							<button type="button" class="ifs-educore-btn-pct ifs-educore-discount-btn" data-pct="100">100%</button>
						</div>
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color: #047857;"><?php esc_html_e( 'Net Payable (৳)', 'ifsedu-school-management' ); ?></label>
						<input type="number" id="ifs_educore_fee_net" class="ifs-educore-field-input ifs-educore-readonly-net" value="0.00" readonly>
					</div>
				</div>

				<!-- Payment Details Module -->
				<div class="ifs-educore-grid-3" style="margin-bottom: 20px;">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Payment Method', 'ifsedu-school-management' ); ?></label>
						<select name="payment_method" id="payment_method" class="ifs-educore-field-select" required>
							<option value="Cash"><?php esc_html_e( 'Cash Clearing', 'ifsedu-school-management' ); ?></option>
							<option value="bKash"><?php esc_html_e( 'bKash Mobile Banking', 'ifsedu-school-management' ); ?></option>
							<option value="Nagad"><?php esc_html_e( 'Nagad Mobile Banking', 'ifsedu-school-management' ); ?></option>
							<option value="Bank Transfer"><?php esc_html_e( 'Direct Bank Wire', 'ifsedu-school-management' ); ?></option>
							<option value="Cheque"><?php esc_html_e( 'Cheque Payment', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color: #00523c;"><?php esc_html_e( 'Actually Paid (৳)', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<input type="number" step="0.01" name="paid_amount" id="ifs_educore_fee_paid" class="ifs-educore-field-input" style="border-color: #00523c; font-weight: 800; color: #00523c;" value="0.00" min="0" required>
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" style="color: #b45309;"><?php esc_html_e( 'Outstanding Due (৳)', 'ifsedu-school-management' ); ?></label>
						<input type="number" id="ifs_educore_fee_due" class="ifs-educore-field-input ifs-educore-readonly-due" value="0.00" readonly>
					</div>
				</div>

				<!-- Audit Meta Info -->
				<div class="ifs-educore-grid-2" style="margin-bottom: 24px;">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Transaction / Reference ID', 'ifsedu-school-management' ); ?></label>
						<input type="text" name="transaction_id" class="ifs-educore-field-input" placeholder="<?php esc_attr_e( 'e.g. TRX98234723 or Cheque No.', 'ifsedu-school-management' ); ?>">
					</div>
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Notes / Remarks', 'ifsedu-school-management' ); ?></label>
						<input type="text" name="remarks" class="ifs-educore-field-input" placeholder="<?php esc_attr_e( 'e.g. Includes previous month due settlement', 'ifsedu-school-management' ); ?>">
					</div>
				</div>

				<!-- Action Button -->
				<button type="submit" name="educore_collect_fee" class="ifs-educore-btn-submit">
					<span class="dashicons dashicons-saved" style="font-size:20px; width:20px; height:20px;"></span>
					<?php esc_html_e( 'Receive Payment & Generate Receipt', 'ifsedu-school-management' ); ?>
				</button>
			</form>
		</div>

	</div>
	<?php
}