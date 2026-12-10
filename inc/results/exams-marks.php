<?php
/**
 * High-End Marks Entry Matrix & Grading Evaluation Engine
 * File: inc/results/exams-marks.php
 * Text Domain: ifsedu-school-management
 * Architecture: Neo-Bento Interface with Real-time Auto Grading, Live Exam Attendance Linkage & Strict Attendance Lockout State
 * Teacher Scope: Restricts Class/Section/Subject dropdowns to `sms_teacher_subjects` for logged-in Teachers.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_marks_get_table' ) ) {
	/**
	 * Helper: Defensive table name resolver for results module
	 *
	 * @param string $key Table short key.
	 * @return string Full table name.
	 */
	function educore_marks_get_table( string $key ): string {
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

if ( ! function_exists( 'educore_marks_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized for marks entry & grading.
	 */
	function educore_marks_user_can_access(): bool {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'teacher', 'staff', 'operator', 'instructor', 'academic_coordinator' ) ) ) {
			return true;
		}
		global $wpdb;
		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return false;
		}
		$table_staff = educore_marks_get_table( 'staff' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! empty( $current_user->user_email ) ) {
			$staff_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND (wp_user_id = %d OR email = %s) LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID,
					$current_user->user_email
				)
			);
		} else {
			$staff_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND wp_user_id = %d LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID
				)
			);
		}
		// phpcs:enable
		return $staff_id > 0;
	}
}

if ( ! function_exists( 'educore_ensure_results_schema_columns' ) ) {
	/**
	 * Ensure `section_name` and `component_marks` columns exist on `sms_results` so inserts never fail.
	 */
	function educore_ensure_results_schema_columns(): void {
		static $checked = false;
		if ( $checked ) {
			return;
		}
		$checked = true;

		global $wpdb;
		$table_results = educore_marks_get_table( 'results' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$has_section = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM `{$table_results}` LIKE %s", 'section_name' ) );
		if ( empty( $has_section ) ) {
			$wpdb->query( "ALTER TABLE `{$table_results}` ADD COLUMN `section_name` varchar(50) DEFAULT '' NOT NULL AFTER `class_name`" );
		}

		$has_comp = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM `{$table_results}` LIKE %s", 'component_marks' ) );
		if ( empty( $has_comp ) ) {
			$wpdb->query( "ALTER TABLE `{$table_results}` ADD COLUMN `component_marks` longtext DEFAULT NULL AFTER `practical_marks`" );
		}
		// phpcs:enable
	}
}

// --------------------------------------------------------------------------
// 1. AJAX HANDLERS (Filtered by Exam, Class, Section & Teacher Assignments)
// --------------------------------------------------------------------------
add_action( 'wp_ajax_ifs_educore_get_classes_by_exam_marks', 'ifs_educore_get_classes_by_exam_marks_handler' );
/**
 * AJAX Handler: Get classes filtered by exam and teacher assignment.
 */
function ifs_educore_get_classes_by_exam_marks_handler(): void {
	check_ajax_referer( 'ifs_educore_marks_nonce', 'security' );

	if ( ! educore_marks_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$current_user           = wp_get_current_user();
	$is_admin               = current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true );
	$table_staff            = educore_marks_get_table( 'staff' );
	$table_exams            = educore_marks_get_table( 'exams' );
	$table_units            = educore_marks_get_table( 'academic_units' );
	$table_teacher_subjects = educore_marks_get_table( 'teacher_subjects' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$exam_id = isset( $_POST['exam_id'] ) ? absint( wp_unslash( $_POST['exam_id'] ) ) : 0;
	// phpcs:enable

	if ( $exam_id <= 0 ) {
		wp_send_json_success( array() );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$raw_exam_classes = $wpdb->get_var( $wpdb->prepare( 'SELECT class_name FROM %i WHERE id = %d LIMIT 1', $table_exams, $exam_id ) );
	if ( empty( $raw_exam_classes ) ) {
		wp_send_json_success( array() );
	}

	$exam_classes = array_map( 'trim', explode( ',', (string) $raw_exam_classes ) );

	$class_order_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT class_name, MIN(sort_order) as min_sort FROM %i GROUP BY class_name', $table_units ) );
	$class_order_map  = array();
	if ( ! empty( $class_order_rows ) ) {
		foreach ( $class_order_rows as $cor ) {
			$class_order_map[ $cor->class_name ] = (int) $cor->min_sort;
		}
	}

	if ( ! $is_admin ) {
		if ( ! empty( $current_user->user_email ) ) {
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND (wp_user_id = %d OR email = %s) LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID,
					$current_user->user_email
				)
			);
		} else {
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND wp_user_id = %d LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID
				)
			);
		}

		if ( $teacher_id > 0 ) {
			$teacher_classes = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT u.class_name 
					 FROM %i ts
					 INNER JOIN %i u ON ts.class_id = u.id 
					 WHERE ts.teacher_id = %d',
					$table_teacher_subjects,
					$table_units,
					$teacher_id
				)
			);
			$exam_classes    = array_intersect( $exam_classes, array_map( 'trim', (array) $teacher_classes ) );
		}
	}
	// phpcs:enable

	$exam_classes = array_values( array_unique( array_filter( $exam_classes ) ) );

	usort(
		$exam_classes,
		static function ( $a, $b ) use ( $class_order_map ): int {
			$order_a = $class_order_map[ $a ] ?? 0;
			$order_b = $class_order_map[ $b ] ?? 0;
			if ( $order_a !== $order_b ) {
				return $order_a <=> $order_b;
			}
			return strnatcasecmp( $a, $b );
		}
	);

	wp_send_json_success( array_values( $exam_classes ) );
}

add_action( 'wp_ajax_ifs_educore_get_sections_by_class_marks', 'ifs_educore_get_sections_by_class_marks_handler' );
/**
 * AJAX Handler: Get sections filtered by class and teacher allocation.
 */
function ifs_educore_get_sections_by_class_marks_handler(): void {
	check_ajax_referer( 'ifs_educore_marks_nonce', 'security' );

	if ( ! educore_marks_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$current_user           = wp_get_current_user();
	$is_admin               = current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true );
	$table_staff            = educore_marks_get_table( 'staff' );
	$table_units            = educore_marks_get_table( 'academic_units' );
	$table_teacher_subjects = educore_marks_get_table( 'teacher_subjects' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( ! $is_admin ) {
		if ( ! empty( $current_user->user_email ) ) {
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND (wp_user_id = %d OR email = %s) LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID,
					$current_user->user_email
				)
			);
		} else {
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND wp_user_id = %d LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID
				)
			);
		}

		if ( $teacher_id > 0 ) {
			$sections = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT u.section_name 
					 FROM %i ts
					 INNER JOIN %i u ON ts.class_id = u.id 
					 WHERE ts.teacher_id = %d AND u.class_name = %s AND u.section_name != %s 
					 ORDER BY u.sort_order ASC, u.section_name ASC',
					$table_teacher_subjects,
					$table_units,
					$teacher_id,
					$class_name,
					''
				)
			);
			wp_send_json_success( is_array( $sections ) ? $sections : array() );
		}
	}

	$sections = $wpdb->get_col(
		$wpdb->prepare(
			'SELECT DISTINCT section_name FROM %i WHERE class_name = %s AND section_name != %s ORDER BY sort_order ASC, section_name ASC',
			$table_units,
			$class_name,
			''
		)
	);
	// phpcs:enable

	wp_send_json_success( is_array( $sections ) ? $sections : array() );
}

add_action( 'wp_ajax_ifs_educore_get_subjects_for_marks_matrix', 'ifs_educore_get_subjects_for_marks_matrix_handler' );
/**
 * AJAX Handler: Get subjects for the marks matrix.
 */
function ifs_educore_get_subjects_for_marks_matrix_handler(): void {
	check_ajax_referer( 'ifs_educore_marks_nonce', 'security' );

	if ( ! educore_marks_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$current_user           = wp_get_current_user();
	$is_admin               = current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true );
	$table_exams            = educore_marks_get_table( 'exams' );
	$table_subjects         = educore_marks_get_table( 'subjects' );
	$table_units            = educore_marks_get_table( 'academic_units' );
	$table_results          = educore_marks_get_table( 'results' );
	$table_students         = educore_marks_get_table( 'students' );
	$table_staff            = educore_marks_get_table( 'staff' );
	$table_teacher_subjects = educore_marks_get_table( 'teacher_subjects' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$exam_id      = isset( $_POST['exam_id'] ) ? absint( wp_unslash( $_POST['exam_id'] ) ) : 0;
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$exam_subject_ids = array();
	if ( $exam_id > 0 ) {
		$subject_json = $wpdb->get_var( $wpdb->prepare( 'SELECT subject_ids FROM %i WHERE id = %d LIMIT 1', $table_exams, $exam_id ) );
		if ( ! empty( $subject_json ) ) {
			$decoded_map = json_decode( (string) $subject_json, true );
			if ( isset( $decoded_map[ $class_name ] ) && is_array( $decoded_map[ $class_name ] ) && ! empty( $decoded_map[ $class_name ] ) ) {
				$exam_subject_ids = array_map( 'absint', $decoded_map[ $class_name ] );
			}
		}
	}

	$subjects = array();
	if ( ! $is_admin ) {
		$teacher_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE status = %s AND (wp_user_id = %d OR email = %s) LIMIT 1',
				$table_staff,
				'Active',
				$current_user->ID,
				(string) $current_user->user_email
			)
		);
		if ( $teacher_id > 0 ) {
			$subjects = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DISTINCT s.id, s.subject_name, s.subject_code, s.subject_order, s.total_marks, s.pass_marks, s.cq_marks, s.cq_pass, s.mcq_marks, s.mcq_pass, s.practical_marks, s.practical_pass, s.breakdown_data 
					 FROM %i ts
					 INNER JOIN %i s ON ts.subject_id = s.id 
					 INNER JOIN %i u ON ts.class_id = u.id 
					 WHERE ts.teacher_id = %d AND u.class_name = %s 
					 ORDER BY s.subject_order ASC, s.subject_name ASC',
					$table_teacher_subjects,
					$table_subjects,
					$table_units,
					$teacher_id,
					$class_name
				)
			);
		}
	} else {
		if ( ! empty( $section_name ) ) {
			$subjects = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DISTINCT s.id, s.subject_name, s.subject_code, s.subject_order, s.total_marks, s.pass_marks, s.cq_marks, s.cq_pass, s.mcq_marks, s.mcq_pass, s.practical_marks, s.practical_pass, s.breakdown_data 
					 FROM %i s 
					 INNER JOIN %i u ON s.class_id = u.id 
					 WHERE u.class_name = %s AND u.section_name = %s 
					 ORDER BY s.subject_order ASC, s.subject_name ASC',
					$table_subjects,
					$table_units,
					$class_name,
					$section_name
				)
			);
		}

		if ( empty( $subjects ) ) {
			$subjects = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DISTINCT s.id, s.subject_name, s.subject_code, s.subject_order, s.total_marks, s.pass_marks, s.cq_marks, s.cq_pass, s.mcq_marks, s.mcq_pass, s.practical_marks, s.practical_pass, s.breakdown_data 
					 FROM %i s 
					 INNER JOIN %i u ON s.class_id = u.id 
					 WHERE u.class_name = %s 
					 ORDER BY s.subject_order ASC, s.subject_name ASC',
					$table_subjects,
					$table_units,
					$class_name
				)
			);
		}
	}

	if ( ! empty( $exam_subject_ids ) && ! empty( $subjects ) ) {
		$subjects = array_values(
			array_filter(
				$subjects,
				static function ( $sub ) use ( $exam_subject_ids ): bool {
					return in_array( (int) $sub->id, $exam_subject_ids, true );
				}
			)
		);
	}

	if ( ! empty( $section_name ) ) {
		$total_students = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE status = %s AND class_name = %s AND section_name = %s',
				$table_students,
				'Active',
				$class_name,
				$section_name
			)
		);
	} else {
		$total_students = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE status = %s AND class_name = %s',
				$table_students,
				'Active',
				$class_name
			)
		);
	}

	$counts_map = array();
	if ( $exam_id > 0 ) {
		if ( ! empty( $section_name ) ) {
			$c_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT r.subject_name, COUNT(r.id) AS cnt FROM %i r INNER JOIN %i st ON r.student_id = st.id WHERE r.exam_id = %d AND r.class_name = %s AND st.section_name = %s GROUP BY r.subject_name',
					$table_results,
					$table_students,
					$exam_id,
					$class_name,
					$section_name
				)
			);
		} else {
			$c_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT subject_name, COUNT(id) AS cnt FROM %i WHERE exam_id = %d AND class_name = %s GROUP BY subject_name',
					$table_results,
					$exam_id,
					$class_name
				)
			);
		}
		if ( ! empty( $c_rows ) ) {
			foreach ( $c_rows as $cr ) {
				$counts_map[ trim( strtolower( (string) $cr->subject_name ) ) ] = (int) $cr->cnt;
			}
		}
	}
	// phpcs:enable

	$unique_subjects = array();
	$seen_sub_names  = array();
	if ( ! empty( $subjects ) ) {
		foreach ( $subjects as $s_item ) {
			$s_norm = trim( strtolower( (string) $s_item->subject_name ) );
			if ( ! in_array( $s_norm, $seen_sub_names, true ) ) {
				$seen_sub_names[]       = $s_norm;
				$s_item->entered_count  = $counts_map[ $s_norm ] ?? 0;
				$s_item->total_students = $total_students;
				$unique_subjects[]      = $s_item;
			}
		}
	}

	wp_send_json_success( $unique_subjects );
}

// --------------------------------------------------------------------------
// 2. STANDARD BD NCTB GRADING FUNCTION
// --------------------------------------------------------------------------
if ( ! function_exists( 'educore_calculate_grade' ) ) {
	/**
	 * Calculate Standard Bangladeshi NCTB Grade and GPA.
	 *
	 * @param float $obtained Obtained marks.
	 * @param float $total    Total marks.
	 * @return array Grade letter and GPA.
	 */
	function educore_calculate_grade( float $obtained, float $total = 100.00 ): array {
		$total = $total > 0 ? $total : 100.00;
		$pct   = ( $obtained / $total ) * 100;

		if ( $pct >= 80 ) {
			return array( 'A+', 5.00 );
		} elseif ( $pct >= 70 ) {
			return array( 'A', 4.00 );
		} elseif ( $pct >= 60 ) {
			return array( 'A-', 3.50 );
		} elseif ( $pct >= 50 ) {
			return array( 'B', 3.00 );
		} elseif ( $pct >= 40 ) {
			return array( 'C', 2.00 );
		} elseif ( $pct >= 33 ) {
			return array( 'D', 1.00 );
		} else {
			return array( 'F', 0.00 );
		}
	}
}

// --------------------------------------------------------------------------
// 3. MAIN MARKS ENTRY MATRIX VIEW
// --------------------------------------------------------------------------
/**
 * Render Marks Entry Matrix & Evaluation View.
 */
function educore_exams_marks_view(): void {
	global $wpdb;
	$current_user = wp_get_current_user();

	if ( ! educore_marks_user_can_access() ) {
		wp_die(
			esc_html__( 'You do not have sufficient permissions to enter examination marks.', 'ifsedu-school-management' ),
			403
		);
	}

	educore_ensure_results_schema_columns();

	$table_students         = educore_marks_get_table( 'students' );
	$table_exams            = educore_marks_get_table( 'exams' );
	$table_results          = educore_marks_get_table( 'results' );
	$table_units            = educore_marks_get_table( 'academic_units' );
	$table_subjects         = educore_marks_get_table( 'subjects' );
	$table_staff            = educore_marks_get_table( 'staff' );
	$table_teacher_subjects = educore_marks_get_table( 'teacher_subjects' );
	$table_exam_att         = educore_marks_get_table( 'exam_attendance' );

	$is_admin   = current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true );
	$notice_msg = '';

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$filter_exam    = isset( $_REQUEST['exam_id'] ) ? absint( wp_unslash( $_REQUEST['exam_id'] ) ) : 0;
	$filter_class   = isset( $_REQUEST['class_name'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['class_name'] ) ) : '';
	$filter_section = isset( $_REQUEST['section_name'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['section_name'] ) ) : '';
	$filter_subject = isset( $_REQUEST['subject_name'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['subject_name'] ) ) : '';
	// phpcs:enable

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$has_exam_att_table = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_exam_att ) ) === $table_exam_att );

	$class_order_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT class_name, MIN(sort_order) as min_sort FROM %i GROUP BY class_name', $table_units ) );
	$class_order_map  = array();
	if ( ! empty( $class_order_rows ) ) {
		foreach ( $class_order_rows as $cor ) {
			$class_order_map[ $cor->class_name ] = (int) $cor->min_sort;
		}
	}

	$teacher_assigned_classes = array();
	$teacher_assigned_subs    = array();
	$teacher_id               = 0;

	if ( ! $is_admin ) {
		if ( ! empty( $current_user->user_email ) ) {
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND (wp_user_id = %d OR email = %s) LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID,
					$current_user->user_email
				)
			);
		} else {
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE status = %s AND wp_user_id = %d LIMIT 1',
					$table_staff,
					'Active',
					$current_user->ID
				)
			);
		}

		if ( $teacher_id > 0 ) {
			$allocations = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DISTINCT u.class_name, u.section_name, s.subject_name 
					 FROM %i ts
					 INNER JOIN %i u ON ts.class_id = u.id 
					 INNER JOIN %i s ON ts.subject_id = s.id 
					 WHERE ts.teacher_id = %d 
					 ORDER BY u.sort_order ASC, CAST(u.class_name AS UNSIGNED) ASC, u.class_name ASC, s.subject_order ASC',
					$table_teacher_subjects,
					$table_units,
					$table_subjects,
					$teacher_id
				)
			);

			if ( ! empty( $allocations ) ) {
				foreach ( $allocations as $al ) {
					$c_val = trim( (string) $al->class_name );
					$s_val = trim( (string) $al->subject_name );
					if ( ! empty( $c_val ) && ! in_array( $c_val, $teacher_assigned_classes, true ) ) {
						$teacher_assigned_classes[] = $c_val;
					}
					if ( ! empty( $s_val ) ) {
						$teacher_assigned_subs[ $c_val ][] = $s_val;
					}
				}
			}
		}
	}

	$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' === $request_method && isset( $_POST['educore_save_marks_matrix'] ) ) {
		$nonce_field = isset( $_POST['ifs_educore_marks_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ifs_educore_marks_nonce'] ) ) : '';

		if ( wp_verify_nonce( $nonce_field, 'save_marks_action' ) ) {

			if ( ! $is_admin && ! empty( $teacher_assigned_classes ) && ( ! in_array( $filter_class, $teacher_assigned_classes, true ) || ! in_array( $filter_subject, (array) ( $teacher_assigned_subs[ $filter_class ] ?? array() ), true ) ) ) {
				wp_die(
					esc_html__( 'Security Check: You are not authorized to submit marks for this class/subject allocation.', 'ifsedu-school-management' ),
					403
				);
			}

			$total_marks  = isset( $_POST['total_marks_limit'] ) ? (float) wp_unslash( $_POST['total_marks_limit'] ) : 100.00;
			$pass_marks   = isset( $_POST['pass_marks_limit'] ) ? (float) wp_unslash( $_POST['pass_marks_limit'] ) : 33.00;
			$cq_lim_post  = isset( $_POST['cq_marks_limit'] ) ? (float) wp_unslash( $_POST['cq_marks_limit'] ) : 70.00;
			$mcq_lim_post = isset( $_POST['mcq_marks_limit'] ) ? (float) wp_unslash( $_POST['mcq_marks_limit'] ) : 30.00;
			$pr_lim_post  = isset( $_POST['pr_marks_limit'] ) ? (float) wp_unslash( $_POST['pr_marks_limit'] ) : 0.00;

			$cq_pass  = isset( $_POST['cq_pass_limit'] ) ? (float) wp_unslash( $_POST['cq_pass_limit'] ) : 0.00;
			$mcq_pass = isset( $_POST['mcq_pass_limit'] ) ? (float) wp_unslash( $_POST['mcq_pass_limit'] ) : 0.00;
			$pr_pass  = isset( $_POST['pr_pass_limit'] ) ? (float) wp_unslash( $_POST['pr_pass_limit'] ) : 0.00;

			$is_custom_breakdown = isset( $_POST['is_custom_breakdown'] ) && '1' === $_POST['is_custom_breakdown'];
			$custom_comp_totals  = isset( $_POST['custom_comp_total'] ) && is_array( $_POST['custom_comp_total'] ) ? array_map( 'floatval', wp_unslash( $_POST['custom_comp_total'] ) ) : array();
			$custom_comp_passes  = isset( $_POST['custom_comp_pass'] ) && is_array( $_POST['custom_comp_pass'] ) ? array_map( 'floatval', wp_unslash( $_POST['custom_comp_pass'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$custom_student_vals = isset( $_POST['custom_comp_val'] ) && is_array( $_POST['custom_comp_val'] ) ? wp_unslash( $_POST['custom_comp_val'] ) : array();

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_cq = ( isset( $_POST['cq_marks'] ) && is_array( $_POST['cq_marks'] ) ) ? wp_unslash( $_POST['cq_marks'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_mcq = ( isset( $_POST['mcq_marks'] ) && is_array( $_POST['mcq_marks'] ) ) ? wp_unslash( $_POST['mcq_marks'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_pr = ( isset( $_POST['practical_marks'] ) && is_array( $_POST['practical_marks'] ) ) ? wp_unslash( $_POST['practical_marks'] ) : array();

			$saved_count = 0;
			if ( $filter_exam > 0 && ! empty( $filter_class ) && ! empty( $filter_subject ) ) {

				$live_att_check     = array();
				$enforce_exam_att   = false;
				if ( $has_exam_att_table ) {
					$att_rows_check = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT student_id, status FROM %i WHERE exam_id = %d AND class_name = %s AND subject_name = %s',
							$table_exam_att,
							$filter_exam,
							$filter_class,
							$filter_subject
						)
					);
					if ( ! empty( $att_rows_check ) ) {
						$enforce_exam_att = true;
						foreach ( $att_rows_check as $ar ) {
							$live_att_check[ (int) $ar->student_id ] = (string) $ar->status;
						}
					}
				}

				// Batch load existing result IDs to avoid N+1 SELECT queries inside the student loop.
				$existing_res_map = array();
				$existing_rows    = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT id, student_id FROM %i WHERE exam_id = %d AND subject_name = %s',
						$table_results,
						$filter_exam,
						$filter_subject
					)
				);
				if ( ! empty( $existing_rows ) ) {
					foreach ( $existing_rows as $er ) {
						$existing_res_map[ (int) $er->student_id ] = (int) $er->id;
					}
				}

				$target_students_sql = 'SELECT id FROM %i WHERE status = %s AND class_name = %s';
				$target_params       = array( $table_students, 'Active', $filter_class );
				if ( ! empty( $filter_section ) ) {
					$target_students_sql .= ' AND section_name = %s';
					$target_params[]      = $filter_section;
				}
				$enrolled_student_ids = $wpdb->get_col( $wpdb->prepare( $target_students_sql, ...$target_params ) );

				if ( ! empty( $enrolled_student_ids ) ) {
					foreach ( $enrolled_student_ids as $s_id_str ) {
						$s_id_int = absint( $s_id_str );
						if ( $s_id_int <= 0 ) {
							continue;
						}

						if ( $enforce_exam_att && ! isset( $live_att_check[ $s_id_int ] ) ) {
							continue;
						}

						$is_absent_db = ( $enforce_exam_att && isset( $live_att_check[ $s_id_int ] ) && 'Absent' === $live_att_check[ $s_id_int ] );
						if ( $is_absent_db ) {
							$obtained   = 0.00;
							$has_failed = false;
							$grade      = 'A';
							$gpa        = 0.00;
							$cq_val     = 0.00;
							$mcq_val    = 0.00;
							$pr_val     = 0.00;
							$comp_json  = '';
						} else {
							$obtained   = 0.00;
							$has_failed = false;
							$comp_json  = '';

							$cq_val  = 0.00;
							$mcq_val = 0.00;
							$pr_val  = 0.00;

							if ( $is_custom_breakdown && isset( $custom_student_vals[ $s_id_int ] ) && is_array( $custom_student_vals[ $s_id_int ] ) ) {
								$comp_saved_data = array();
								$has_custom_any  = false;
								foreach ( $custom_student_vals[ $s_id_int ] as $comp_k => $comp_val ) {
									if ( '' === trim( (string) $comp_val ) ) {
										continue;
									}
									$has_custom_any = true;
									$c_val          = (float) $comp_val;
									$c_max          = isset( $custom_comp_totals[ $comp_k ] ) ? (float) $custom_comp_totals[ $comp_k ] : 100.00;
									$c_pass         = isset( $custom_comp_passes[ $comp_k ] ) ? (float) $custom_comp_passes[ $comp_k ] : 0.00;

									$c_val_clamped = max( 0.00, min( $c_val, $c_max ) );
									$obtained     += $c_val_clamped;

									if ( $c_pass > 0 && $c_val_clamped < $c_pass ) {
										$has_failed = true;
									}

									$comp_saved_data[ sanitize_text_field( (string) $comp_k ) ] = $c_val_clamped;
								}
								if ( ! $has_custom_any && ! isset( $existing_res_map[ $s_id_int ] ) ) {
									continue;
								}
								$comp_json = wp_json_encode( $comp_saved_data );
								$obtained  = min( $obtained, $total_marks );
							} else {
								$has_any_input = false;
								if ( isset( $raw_cq[ $s_id_int ] ) && '' !== trim( (string) $raw_cq[ $s_id_int ] ) ) {
									$cq_raw        = (float) $raw_cq[ $s_id_int ];
									$cq_val        = max( 0.00, min( $cq_raw, $cq_lim_post ) );
									$has_any_input = true;
								}
								if ( isset( $raw_mcq[ $s_id_int ] ) && '' !== trim( (string) $raw_mcq[ $s_id_int ] ) ) {
									$mcq_raw       = (float) $raw_mcq[ $s_id_int ];
									$mcq_val       = max( 0.00, min( $mcq_raw, $mcq_lim_post ) );
									$has_any_input = true;
								}
								if ( isset( $raw_pr[ $s_id_int ] ) && '' !== trim( (string) $raw_pr[ $s_id_int ] ) ) {
									$pr_raw        = (float) $raw_pr[ $s_id_int ];
									$pr_val        = max( 0.00, min( $pr_raw, $pr_lim_post ) );
									$has_any_input = true;
								}

								if ( ! $has_any_input ) {
									if ( ! isset( $existing_res_map[ $s_id_int ] ) ) {
										continue;
									}
									$cq_val  = 0.00;
									$mcq_val = 0.00;
									$pr_val  = 0.00;
								}

								$obtained = min( $cq_val + $mcq_val + $pr_val, $total_marks );

								if ( $cq_pass > 0 && $cq_val < $cq_pass ) {
									$has_failed = true;
								}
								if ( $mcq_pass > 0 && $mcq_val < $mcq_pass ) {
									$has_failed = true;
								}
								if ( $pr_pass > 0 && $pr_val < $pr_pass ) {
									$has_failed = true;
								}
							}

							if ( $obtained < $pass_marks ) {
								$has_failed = true;
							}

							if ( $has_failed ) {
								$grade = 'F';
								$gpa   = 0.00;
							} else {
								$grade_eval = educore_calculate_grade( $obtained, $total_marks );
								$grade      = (string) $grade_eval[0];
								$gpa        = (float) $grade_eval[1];
							}
						}

						$existing_id = $existing_res_map[ $s_id_int ] ?? 0;

						$data = array(
							'exam_id'         => $filter_exam,
							'student_id'      => $s_id_int,
							'class_name'      => $filter_class,
							'section_name'    => $filter_section,
							'subject_name'    => $filter_subject,
							'total_marks'     => $total_marks,
							'obtained_marks'  => $obtained,
							'cq_marks'        => $cq_val,
							'mcq_marks'       => $mcq_val,
							'practical_marks' => $pr_val,
							'component_marks' => $comp_json,
							'grade'           => $grade,
							'gpa'             => $gpa,
							'evaluated_by'    => absint( $current_user->ID ),
						);

						$format = array( '%d', '%d', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%f', '%s', '%s', '%f', '%d' );

						// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
						if ( $existing_id > 0 ) {
							$wpdb->update( $table_results, $data, array( 'id' => $existing_id ), $format, array( '%d' ) );
						} else {
							$wpdb->insert( $table_results, $data, $format );
						}
						// phpcs:enable
						$saved_count++;
					}
				}

				if ( function_exists( 'educore_log_activity' ) ) {
					educore_log_activity(
						sprintf(
							/* translators: 1: Saved student count, 2: Filter subject */
							__( 'Evaluated and saved marks for %1$d students in %2$s', 'ifsedu-school-management' ),
							$saved_count,
							$filter_subject
						)
					);
				}

				$notice_msg = sprintf(
					esc_html__( 'Successfully evaluated and saved marks for %d students.', 'ifsedu-school-management' ),
					$saved_count
				);
			}
		}
	}

	$exams = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT id, exam_name, class_name, subject_ids FROM %i ORDER BY id DESC LIMIT 200',
			$table_exams
		)
	);

	$academic_classes = array();
	$exam_subject_map = array();

	if ( $filter_exam > 0 ) {
		$exam_row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT class_name, subject_ids FROM %i WHERE id = %d LIMIT 1',
				$table_exams,
				$filter_exam
			)
		);
		if ( ! empty( $exam_row ) ) {
			if ( ! empty( $exam_row->class_name ) ) {
				$parsed_classes = array_map( 'trim', explode( ',', (string) $exam_row->class_name ) );
				if ( ! $is_admin && ! empty( $teacher_assigned_classes ) ) {
					$academic_classes = array_intersect( $parsed_classes, $teacher_assigned_classes );
				} else {
					$academic_classes = $parsed_classes;
				}
				$academic_classes = array_values( array_unique( array_filter( $academic_classes ) ) );

				usort(
					$academic_classes,
					static function ( $a, $b ) use ( $class_order_map ): int {
						$order_a = $class_order_map[ $a ] ?? 0;
						$order_b = $class_order_map[ $b ] ?? 0;
						if ( $order_a !== $order_b ) {
							return $order_a <=> $order_b;
						}
						return strnatcasecmp( $a, $b );
					}
				);
			}

			if ( ! empty( $exam_row->subject_ids ) ) {
				$decoded = json_decode( (string) $exam_row->subject_ids, true );
				if ( is_array( $decoded ) ) {
					$exam_subject_map = $decoded;
				}
			}
		}
	}

	$available_sections = array();
	if ( ! empty( $filter_class ) ) {
		if ( ! empty( $teacher_id ) && ! $is_admin ) {
			$available_sections = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT u.section_name 
					 FROM %i ts
					 INNER JOIN %i u ON ts.class_id = u.id 
					 WHERE ts.teacher_id = %d AND u.class_name = %s AND u.section_name != %s 
					 ORDER BY u.sort_order ASC, u.section_name ASC',
					$table_teacher_subjects,
					$table_units,
					$teacher_id,
					$filter_class,
					''
				)
			);
		} else {
			$available_sections = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT section_name FROM %i WHERE class_name = %s AND section_name != %s ORDER BY sort_order ASC, section_name ASC',
					$table_units,
					$filter_class,
					''
				)
			);
		}
	}

	if ( ! empty( $filter_class ) ) {
		if ( ! empty( $filter_section ) ) {
			$total_class_students = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE status = %s AND class_name = %s AND section_name = %s',
					$table_students,
					'Active',
					$filter_class,
					$filter_section
				)
			);
		} else {
			$total_class_students = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE status = %s AND class_name = %s',
					$table_students,
					'Active',
					$filter_class
				)
			);
		}
	} else {
		$total_class_students = 0;
	}

	$available_subjects = array();
	$active_subject_obj = null;

	if ( ! empty( $filter_class ) ) {
		$raw_subs = array();
		if ( ! empty( $filter_section ) ) {
			$raw_subs = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DISTINCT s.* FROM %i s 
					 INNER JOIN %i u ON s.class_id = u.id 
					 WHERE u.class_name = %s AND u.section_name = %s 
					 ORDER BY s.subject_order ASC, s.subject_name ASC',
					$table_subjects,
					$table_units,
					$filter_class,
					$filter_section
				)
			);
		}

		if ( empty( $raw_subs ) ) {
			if ( ! $is_admin && $teacher_id > 0 ) {
				$raw_subs = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT DISTINCT s.id, s.subject_name, s.subject_code, s.subject_order, s.total_marks, s.pass_marks, s.cq_marks, s.cq_pass, s.mcq_marks, s.mcq_pass, s.practical_marks, s.practical_pass, s.breakdown_data, s.class_id  
						 FROM %i ts
						 INNER JOIN %i s ON ts.subject_id = s.id 
						 INNER JOIN %i u ON ts.class_id = u.id 
						 WHERE ts.teacher_id = %d AND u.class_name = %s 
						 ORDER BY s.subject_order ASC, s.subject_name ASC',
						$table_teacher_subjects,
						$table_subjects,
						$table_units,
						$teacher_id,
						$filter_class
					)
				);
			} else {
				$raw_subs = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT DISTINCT s.* FROM %i s 
						 INNER JOIN %i u ON s.class_id = u.id 
						 WHERE u.class_name = %s 
						 ORDER BY s.subject_order ASC, s.subject_name ASC',
						$table_subjects,
						$table_units,
						$filter_class
					)
				);
			}
		}

		if ( ! empty( $exam_subject_map[ $filter_class ] ) && is_array( $exam_subject_map[ $filter_class ] ) ) {
			$allowed_ids = array_map( 'absint', $exam_subject_map[ $filter_class ] );
			$raw_subs    = array_values(
				array_filter(
					$raw_subs,
					static function ( $sub ) use ( $allowed_ids ): bool {
						return in_array( (int) $sub->id, $allowed_ids, true );
					}
				)
			);
		}

		$entered_counts_map = array();
		if ( $filter_exam > 0 ) {
			if ( ! empty( $filter_section ) ) {
				$ec_rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT r.subject_name, COUNT(DISTINCT st.id) AS cnt
						 FROM %i st
						 INNER JOIN %i r ON r.student_id = st.id AND r.exam_id = %d AND r.obtained_marks IS NOT NULL AND r.obtained_marks != %s
						 WHERE st.status = %s AND st.class_name = %s AND st.section_name = %s
						 GROUP BY r.subject_name',
						$table_students,
						$table_results,
						$filter_exam,
						'',
						'Active',
						$filter_class,
						$filter_section
					)
				);
			} else {
				$ec_rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT r.subject_name, COUNT(DISTINCT st.id) AS cnt
						 FROM %i st
						 INNER JOIN %i r ON r.student_id = st.id AND r.exam_id = %d AND r.obtained_marks IS NOT NULL AND r.obtained_marks != %s
						 WHERE st.status = %s AND st.class_name = %s
						 GROUP BY r.subject_name',
						$table_students,
						$table_results,
						$filter_exam,
						'',
						'Active',
						$filter_class
					)
				);
			}
			if ( ! empty( $ec_rows ) ) {
				foreach ( $ec_rows as $ecr ) {
					$entered_counts_map[ trim( strtolower( (string) $ecr->subject_name ) ) ] = (int) $ecr->cnt;
				}
			}
		}

		$seen_names = array();
		if ( ! empty( $raw_subs ) ) {
			foreach ( $raw_subs as $s_item ) {
				$norm_name = trim( strtolower( (string) $s_item->subject_name ) );
				if ( ! in_array( $norm_name, $seen_names, true ) ) {
					$seen_names[]           = $norm_name;
					$s_item->entered_count  = $entered_counts_map[ $norm_name ] ?? 0;
					$s_item->total_students = $total_class_students;
					$available_subjects[]   = $s_item;
				}
			}
		}

		if ( ! empty( $filter_subject ) && ! empty( $available_subjects ) ) {
			foreach ( $available_subjects as $sub_item ) {
				if ( $sub_item->subject_name === $filter_subject ) {
					$active_subject_obj = $sub_item;
					break;
				}
			}
		}
	}

	$custom_breakdown_components = array();
	if ( $active_subject_obj && ! empty( $active_subject_obj->breakdown_data ) ) {
		$parsed_bd = json_decode( (string) $active_subject_obj->breakdown_data, true );
		if ( is_array( $parsed_bd ) && ! empty( $parsed_bd ) ) {
			$custom_breakdown_components = $parsed_bd;
		}
	}
	$has_custom_breakdown = ! empty( $custom_breakdown_components );

	$tot_limit = $active_subject_obj ? (float) $active_subject_obj->total_marks : 100.00;
	$pass_lim  = $active_subject_obj ? (float) $active_subject_obj->pass_marks : 33.00;
	$cq_lim    = $active_subject_obj ? (float) $active_subject_obj->cq_marks : 70.00;
	$cq_p_lim  = $active_subject_obj ? (float) $active_subject_obj->cq_pass : 23.00;
	$mcq_lim   = $active_subject_obj ? (float) $active_subject_obj->mcq_marks : 30.00;
	$mcq_p_lim = $active_subject_obj ? (float) $active_subject_obj->mcq_pass : 10.00;
	$pr_lim    = $active_subject_obj ? (float) $active_subject_obj->practical_marks : 0.00;
	$pr_p_lim  = $active_subject_obj ? (float) $active_subject_obj->practical_pass : 0.00;

	$students_list    = array();
	$saved_marks      = array();
	$exam_att_map     = array();
	$enforce_exam_att = false;

	if ( $filter_exam > 0 && ! empty( $filter_class ) && ! empty( $filter_subject ) ) {
		if ( ! empty( $filter_section ) ) {
			$students_list = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, full_name, student_id, roll_no, class_name, section_name 
					 FROM %i 
					 WHERE status = %s AND class_name = %s AND section_name = %s 
					 ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC',
					$table_students,
					'Active',
					$filter_class,
					$filter_section
				)
			);
		} else {
			$students_list = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, full_name, student_id, roll_no, class_name, section_name 
					 FROM %i 
					 WHERE status = %s AND class_name = %s 
					 ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC',
					$table_students,
					'Active',
					$filter_class
				)
			);
		}

		$existing_results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT student_id, cq_marks, mcq_marks, practical_marks, component_marks, obtained_marks, total_marks, grade, gpa 
				 FROM %i 
				 WHERE exam_id = %d AND class_name = %s AND subject_name = %s',
				$table_results,
				$filter_exam,
				$filter_class,
				$filter_subject
			),
			OBJECT_K
		);

		if ( ! empty( $existing_results ) ) {
			$saved_marks = $existing_results;
		}

		if ( $has_exam_att_table ) {
			$exam_att_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT student_id, status FROM %i WHERE exam_id = %d AND class_name = %s AND subject_name = %s',
					$table_exam_att,
					$filter_exam,
					$filter_class,
					$filter_subject
				)
			);
			if ( ! empty( $exam_att_rows ) ) {
				$enforce_exam_att = true;
				foreach ( $exam_att_rows as $ear ) {
					$exam_att_map[ (int) $ear->student_id ] = (string) $ear->status;
				}
			}
		}
	}
	// phpcs:enable

	$marks_nonce = wp_create_nonce( 'ifs_educore_marks_nonce' );
	$storage_key = 'educore_marks_draft_' . $filter_exam . '_' . sanitize_key( $filter_class ) . '_' . sanitize_key( $filter_section ) . '_' . sanitize_key( $filter_subject );
	?>

	<div class="ifs-educore-marks-root"
		 data-marks-nonce="<?php echo esc_attr( $marks_nonce ); ?>"
		 data-storage-key="<?php echo esc_attr( $storage_key ); ?>">

		<?php if ( ! empty( $notice_msg ) ) : ?>
			<div class="notice notice-success is-dismissible" style="padding:12px; margin:0 0 16px 0; font-weight:700; border-left:4px solid #00523c; background:#ecfdf5; color:#065f46; border-radius:8px;">
				<span class="dashicons dashicons-yes-alt" style="vertical-align:middle; margin-right:4px;"></span>
				<?php echo esc_html( $notice_msg ); ?>
			</div>
		<?php endif; ?>

		<!-- Search & Selection Bento Filter Card -->
		<div class="ifs-educore-bento-filter-card">
			<form method="GET" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" id="educoreMarksFilterForm">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="results">
				<input type="hidden" name="sub" value="marks">

				<div class="ifs-educore-filter-grid">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_marks_exam_select">
							<span class="dashicons dashicons-calendar-alt" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '1. Select Exam', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
						</label>
						<select name="exam_id" id="ifs_educore_marks_exam_select" class="ifs-educore-select" required>
							<option value=""><?php esc_html_e( '-- Choose Exam --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $exams as $ex ) : ?>
								<option value="<?php echo (int) $ex->id; ?>" <?php selected( $filter_exam, (int) $ex->id ); ?>>
									<?php echo esc_html( (string) $ex->exam_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_marks_class_select">
							<span class="dashicons dashicons-welcome-learn-more" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '2. Exam Class', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
						</label>
						<select name="class_name" id="ifs_educore_marks_class_select" class="ifs-educore-select" required <?php disabled( empty( $academic_classes ) && empty( $filter_exam ) ); ?>>
							<option value=""><?php esc_html_e( '-- Choose Class --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $academic_classes as $cls_name ) : ?>
								<option value="<?php echo esc_attr( $cls_name ); ?>" <?php selected( $filter_class, $cls_name ); ?>>
									<?php echo esc_html( $cls_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_marks_section_select">
							<span class="dashicons dashicons-groups" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '3. Section / Stream', 'ifsedu-school-management' ); ?>
						</label>
						<select name="section_name" id="ifs_educore_marks_section_select" class="ifs-educore-select">
							<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $available_sections as $sec_name ) : ?>
								<option value="<?php echo esc_attr( $sec_name ); ?>" <?php selected( $filter_section, $sec_name ); ?>>
									<?php echo esc_html( $sec_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_marks_subject_select">
							<span class="dashicons dashicons-book" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
							<?php esc_html_e( '4. Subject', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
						</label>
						<select name="subject_name" id="ifs_educore_marks_subject_select" class="ifs-educore-select" required>
							<option value=""><?php esc_html_e( '-- Choose Subject --', 'ifsedu-school-management' ); ?></option>
							<?php
							$completed_options = '';
							$pending_options   = '';

							foreach ( $available_subjects as $sub_item ) {
								$is_completed = ( $total_class_students > 0 && $sub_item->entered_count >= $total_class_students );
								$status_badge = sprintf( ' [%d/%d Entered]', (int) $sub_item->entered_count, (int) $total_class_students );
								$label_text   = $sub_item->subject_name . ( ! empty( $sub_item->subject_code ) ? ' (' . $sub_item->subject_code . ')' : '' ) . $status_badge;

								$opt_html = sprintf(
									'<option value="%s" %s>%s</option>',
									esc_attr( (string) $sub_item->subject_name ),
									selected( $filter_subject, (string) $sub_item->subject_name, false ),
									esc_html( $label_text )
								);

								if ( $is_completed ) {
									$completed_options .= $opt_html;
								} else {
									$pending_options .= $opt_html;
								}
							}

							if ( ! empty( $pending_options ) ) {
								echo '<optgroup label="' . esc_attr__( 'Pending Entries', 'ifsedu-school-management' ) . '">' . $pending_options . '</optgroup>';
							}
							if ( ! empty( $completed_options ) ) {
								echo '<optgroup label="' . esc_attr__( 'Completed Entries', 'ifsedu-school-management' ) . '">' . $completed_options . '</optgroup>';
							}
							?>
						</select>
					</div>

					<div>
						<button type="submit" class="ifs-educore-btn-load">
							<span class="dashicons dashicons-filter" style="font-size:15px; width:15px; height:15px;"></span>
							<?php esc_html_e( 'Load', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>

		<!-- Marks Entry Matrix Table -->
		<?php
		if ( $filter_exam > 0 && ! empty( $filter_class ) && ! empty( $filter_subject ) ) :
			$matrix_action_url = add_query_arg(
				array(
					'page'         => 'school_management_system',
					'tab'          => 'results',
					'sub'          => 'marks',
					'exam_id'      => $filter_exam,
					'class_name'   => $filter_class,
					'section_name' => $filter_section,
					'subject_name' => $filter_subject,
				),
				admin_url( 'admin.php' )
			);
			?>
			<div class="ifs-educore-bento-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:24px; box-shadow:0 4px 15px rgba(0,0,0,0.02);">
				<form method="POST" id="educoreMarksMatrixForm" action="<?php echo esc_url( $matrix_action_url ); ?>">
					<?php wp_nonce_field( 'save_marks_action', 'ifs_educore_marks_nonce' ); ?>
					<input type="hidden" name="exam_id" value="<?php echo esc_attr( (string) $filter_exam ); ?>">
					<input type="hidden" name="class_name" value="<?php echo esc_attr( $filter_class ); ?>">
					<input type="hidden" name="section_name" value="<?php echo esc_attr( $filter_section ); ?>">
					<input type="hidden" name="subject_name" value="<?php echo esc_attr( $filter_subject ); ?>">
					<input type="hidden" name="is_custom_breakdown" id="is_custom_breakdown" value="<?php echo $has_custom_breakdown ? '1' : '0'; ?>">

					<input type="hidden" name="total_marks_limit" id="total_marks_limit" value="<?php echo esc_attr( (string) $tot_limit ); ?>">
					<input type="hidden" name="pass_marks_limit" id="pass_marks_limit" value="<?php echo esc_attr( (string) $pass_lim ); ?>">
					<input type="hidden" name="cq_marks_limit" id="cq_marks_limit" value="<?php echo esc_attr( (string) $cq_lim ); ?>">
					<input type="hidden" name="cq_pass_limit" id="cq_pass_limit" value="<?php echo esc_attr( (string) $cq_p_lim ); ?>">
					<input type="hidden" name="mcq_marks_limit" id="mcq_marks_limit" value="<?php echo esc_attr( (string) $mcq_lim ); ?>">
					<input type="hidden" name="mcq_pass_limit" id="mcq_pass_limit" value="<?php echo esc_attr( (string) $mcq_p_lim ); ?>">
					<input type="hidden" name="pr_marks_limit" id="pr_marks_limit" value="<?php echo esc_attr( (string) $pr_lim ); ?>">
					<input type="hidden" name="pr_pass_limit" id="pr_pass_limit" value="<?php echo esc_attr( (string) $pr_p_lim ); ?>">

					<?php if ( $has_custom_breakdown ) : ?>
						<?php
						foreach ( $custom_breakdown_components as $comp ) :
							$c_name = sanitize_text_field( (string) $comp['name'] );
							$c_tot  = (float) $comp['total'];
							$c_pas  = (float) $comp['pass'];
							?>
							<input type="hidden" name="custom_comp_total[<?php echo esc_attr( $c_name ); ?>]" class="custom-comp-tot-limit" data-comp="<?php echo esc_attr( $c_name ); ?>" value="<?php echo esc_attr( (string) $c_tot ); ?>">
							<input type="hidden" name="custom_comp_pass[<?php echo esc_attr( $c_name ); ?>]" class="custom-comp-pass-limit" data-comp="<?php echo esc_attr( $c_name ); ?>" value="<?php echo esc_attr( (string) $c_pas ); ?>">
						<?php endforeach; ?>
					<?php endif; ?>

					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #e2e8f0;">
						<div>
							<strong style="font-size:16px; color:#0f172a;"><?php echo esc_html( $filter_subject ); ?></strong>
							<span style="font-size:12px; color:#64748b; margin-left:8px;">(Total: <?php echo esc_html( (string) $tot_limit ); ?> | Pass: <?php echo esc_html( (string) $pass_lim ); ?>)</span>
						</div>
						<div>
							<button type="submit" name="educore_save_marks_matrix" class="ifs-educore-btn-submit" style="background:#00523c; color:#fff; border:none; padding:9px 20px; border-radius:8px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
								<span class="dashicons dashicons-saved"></span>
								<?php esc_html_e( 'Save All Marks', 'ifsedu-school-management' ); ?>
							</button>
						</div>
					</div>

					<div style="overflow-x:auto;">
						<table class="ifs-educore-matrix-table" id="dptMarksEntryTable" style="width:100%; border-collapse:collapse; font-size:13px;">
							<thead>
								<tr style="background:#f8fafc; text-align:center; border-bottom:2px solid #e2e8f0;">
									<th style="padding:10px; width: 6%;"><?php esc_html_e( 'Roll', 'ifsedu-school-management' ); ?></th>
									<th style="padding:10px; width: 12%;"><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></th>
									<th style="padding:10px; text-align: left; width: 22%;"><?php esc_html_e( 'Student Name', 'ifsedu-school-management' ); ?></th>

									<?php if ( $has_custom_breakdown ) : ?>
										<?php foreach ( $custom_breakdown_components as $comp ) : ?>
											<th style="padding:10px;">
												<?php echo esc_html( (string) $comp['name'] ); ?><br>
												<span class="lbl-comp-summary" data-comp="<?php echo esc_attr( (string) $comp['name'] ); ?>" style="font-size:10px; color:#64748b; font-weight:600;">
													Max: <?php echo (float) $comp['total']; ?> | &ge; <?php echo (float) $comp['pass']; ?>
												</span>
											</th>
										<?php endforeach; ?>
									<?php else : ?>
										<?php if ( $mcq_lim > 0 ) : ?>
											<th style="padding:10px; width: 14%;">
												<?php esc_html_e( 'MCQ', 'ifsedu-school-management' ); ?><br>
												<span class="lbl-mcq-summary" style="font-size:10px; color:#64748b; font-weight:600;">Max: <?php echo esc_html( (string) $mcq_lim ); ?> | &ge; <?php echo esc_html( (string) $mcq_p_lim ); ?></span>
											</th>
										<?php endif; ?>

										<?php if ( $cq_lim > 0 ) : ?>
											<th style="padding:10px; width: 14%;">
												<?php esc_html_e( 'CQ Theory', 'ifsedu-school-management' ); ?><br>
												<span class="lbl-cq-summary" style="font-size:10px; color:#64748b; font-weight:600;">Max: <?php echo esc_html( (string) $cq_lim ); ?> | &ge; <?php echo esc_html( (string) $cq_p_lim ); ?></span>
											</th>
										<?php endif; ?>

										<?php if ( $pr_lim > 0 ) : ?>
											<th style="padding:10px; width: 14%;">
												<?php esc_html_e( 'Practical', 'ifsedu-school-management' ); ?><br>
												<span class="lbl-pr-summary" style="font-size:10px; color:#64748b; font-weight:600;">Max: <?php echo esc_html( (string) $pr_lim ); ?> | &ge; <?php echo esc_html( (string) $pr_p_lim ); ?></span>
											</th>
										<?php endif; ?>
									<?php endif; ?>

									<th style="padding:10px; width: 10%;"><?php esc_html_e( 'Total', 'ifsedu-school-management' ); ?></th>
									<th style="padding:10px; width: 8%;"><?php esc_html_e( 'Grade', 'ifsedu-school-management' ); ?></th>
									<th style="padding:10px; width: 8%;"><?php esc_html_e( 'GPA', 'ifsedu-school-management' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								if ( ! empty( $students_list ) ) :
									foreach ( $students_list as $s ) :
										$student_internal_id = absint( (int) $s->id );
										$curr_res            = $saved_marks[ $student_internal_id ] ?? null;

										$exam_att_status = $enforce_exam_att ? ( $exam_att_map[ $student_internal_id ] ?? '' ) : 'Present';
										$is_absent       = ( $enforce_exam_att && 'Absent' === $exam_att_status );
										$is_unrecorded   = ( $enforce_exam_att && '' === $exam_att_status );

										if ( $is_absent ) {
											$curr_tot = '0.00';
											$curr_grd = 'A';
											$curr_gpa = '0.00';
											$is_fail  = false;
										} elseif ( $curr_res && isset( $curr_res->obtained_marks ) && '' !== trim( (string) $curr_res->obtained_marks ) ) {
											$curr_tot = number_format( (float) $curr_res->obtained_marks, 2, '.', '' );
											$curr_grd = esc_html( (string) $curr_res->grade );
											$curr_gpa = number_format( (float) $curr_res->gpa, 2 );
											$is_fail  = ( 'F' === $curr_grd );
										} else {
											$curr_tot = '—';
											$curr_grd = 'N/A';
											$curr_gpa = '—';
											$is_fail  = false;
										}

										$student_comp_marks = array();
										if ( $curr_res && ! empty( $curr_res->component_marks ) ) {
											$decoded_cm = json_decode( (string) $curr_res->component_marks, true );
											if ( is_array( $decoded_cm ) ) {
												$student_comp_marks = $decoded_cm;
											}
										}
										?>
								<tr data-student-id="<?php echo esc_attr( (string) $student_internal_id ); ?>" class="<?php echo $is_absent ? 'ifs-absent-row-dimmed' : ( $is_unrecorded ? 'ifs-unrecorded-row-dimmed' : '' ); ?>" style="border-bottom:1px solid #f1f5f9; text-align:center;">
									<td style="padding:10px;"><strong>#<?php echo esc_html( (string) $s->roll_no ); ?></strong></td>
									<td style="padding:10px;"><code><?php echo esc_html( strtoupper( (string) $s->student_id ) ); ?></code></td>
									<td style="padding:10px; text-align: left; font-weight: 700; color: #0f172a;">
										<?php echo esc_html( (string) $s->full_name ); ?>
										<?php if ( $is_absent ) : ?>
											<span style="background:#fee2e2; color:#dc2626; font-size:10px; font-weight:800; padding:1px 6px; border-radius:4px; margin-left:6px;"><?php esc_html_e( 'ABSENT (A)', 'ifsedu-school-management' ); ?></span>
										<?php elseif ( $is_unrecorded ) : ?>
											<span style="background:#fef3c7; color:#d97706; font-size:10px; font-weight:800; padding:1px 6px; border-radius:4px; margin-left:6px;"><?php esc_html_e( 'ATTENDANCE PENDING', 'ifsedu-school-management' ); ?></span>
										<?php endif; ?>
									</td>

										<?php if ( $has_custom_breakdown ) : ?>
											<?php
											foreach ( $custom_breakdown_components as $comp ) :
												$comp_name = (string) $comp['name'];
												if ( $is_absent || $is_unrecorded ) {
													$val_c = 0.00;
												} else {
													$val_c = ( $curr_res && isset( $student_comp_marks[ $comp_name ] ) && '' !== trim( (string) $student_comp_marks[ $comp_name ] ) ) ? (float) $student_comp_marks[ $comp_name ] : '';
												}
												?>
											<td style="padding:10px;">
												<input type="number" step="0.5" min="0" max="<?php echo (float) $comp['total']; ?>" 
													   name="custom_comp_val[<?php echo esc_attr( (string) $student_internal_id ); ?>][<?php echo esc_attr( $comp_name ); ?>]" 
													   class="ifs-educore-mark-cell-input inp-custom-comp" 
													   data-comp="<?php echo esc_attr( $comp_name ); ?>" 
													   data-max="<?php echo (float) $comp['total']; ?>" 
													   value="<?php echo esc_attr( ( $is_absent || $is_unrecorded ) ? '0' : ( '' !== $val_c ? (string) $val_c : '' ) ); ?>" 
													   placeholder="0" 
													   <?php disabled( $is_absent || $is_unrecorded ); ?>
													   style="width:75px; height:34px; text-align:center; border:1px solid #cbd5e1; border-radius:6px;">
											</td>
											<?php endforeach; ?>
										<?php else : ?>
											<?php
											if ( $is_absent || $is_unrecorded ) {
												$curr_cq  = 0.00;
												$curr_mcq = 0.00;
												$curr_pr  = 0.00;
											} else {
												$curr_cq  = ( $curr_res && '' !== trim( (string) $curr_res->cq_marks ) ) ? (float) $curr_res->cq_marks : '';
												$curr_mcq = ( $curr_res && '' !== trim( (string) $curr_res->mcq_marks ) ) ? (float) $curr_res->mcq_marks : '';
												$curr_pr  = ( $curr_res && '' !== trim( (string) $curr_res->practical_marks ) ) ? (float) $curr_res->practical_marks : '';
											}
											?>
											<?php if ( $mcq_lim > 0 ) : ?>
											<td style="padding:10px;">
												<input type="number" step="0.5" min="0" max="<?php echo esc_attr( (string) $mcq_lim ); ?>" 
													   name="mcq_marks[<?php echo esc_attr( (string) $student_internal_id ); ?>]" 
													   class="ifs-educore-mark-cell-input inp-mcq" 
													   data-max="<?php echo esc_attr( (string) $mcq_lim ); ?>" 
													   value="<?php echo esc_attr( ( $is_absent || $is_unrecorded ) ? '0' : ( '' !== $curr_mcq ? (string) $curr_mcq : '' ) ); ?>" 
													   placeholder="0" 
													   <?php disabled( $is_absent || $is_unrecorded ); ?>
													   style="width:75px; height:34px; text-align:center; border:1px solid #cbd5e1; border-radius:6px;">
											</td>
											<?php endif; ?>

											<?php if ( $cq_lim > 0 ) : ?>
											<td style="padding:10px;">
												<input type="number" step="0.5" min="0" max="<?php echo esc_attr( (string) $cq_lim ); ?>" 
													   name="cq_marks[<?php echo esc_attr( (string) $student_internal_id ); ?>]" 
													   class="ifs-educore-mark-cell-input inp-cq" 
													   data-max="<?php echo esc_attr( (string) $cq_lim ); ?>" 
													   value="<?php echo esc_attr( ( $is_absent || $is_unrecorded ) ? '0' : ( '' !== $curr_cq ? (string) $curr_cq : '' ) ); ?>" 
													   placeholder="0" 
													   <?php disabled( $is_absent || $is_unrecorded ); ?>
													   style="width:75px; height:34px; text-align:center; border:1px solid #cbd5e1; border-radius:6px;">
											</td>
											<?php endif; ?>

											<?php if ( $pr_lim > 0 ) : ?>
											<td style="padding:10px;">
												<input type="number" step="0.5" min="0" max="<?php echo esc_attr( (string) $pr_lim ); ?>" 
													   name="practical_marks[<?php echo esc_attr( (string) $student_internal_id ); ?>]" 
													   class="ifs-educore-mark-cell-input inp-pr" 
													   data-max="<?php echo esc_attr( (string) $pr_lim ); ?>" 
													   value="<?php echo esc_attr( ( $is_absent || $is_unrecorded ) ? '0' : ( '' !== $curr_pr ? (string) $curr_pr : '' ) ); ?>" 
													   placeholder="0" 
													   <?php disabled( $is_absent || $is_unrecorded ); ?>
													   style="width:75px; height:34px; text-align:center; border:1px solid #cbd5e1; border-radius:6px;">
											</td>
											<?php endif; ?>
										<?php endif; ?>

									<td style="padding:10px;"><strong class="cell-total-obt" style="font-size: 14px; color: #0f172a;"><?php echo esc_html( $curr_tot ); ?></strong></td>

									<td style="padding:10px;">
										<span class="cell-grade" style="display:inline-block; padding:3px 8px; border-radius:4px; font-weight:700; font-size:12px; background:<?php echo ( 'N/A' === $curr_grd ) ? '#f1f5f9' : ( $is_fail ? '#fee2e2' : '#ecfdf5' ); ?>; color:<?php echo ( 'N/A' === $curr_grd ) ? '#64748b' : ( $is_fail ? '#dc2626' : '#047857' ); ?>;">
											<?php echo esc_html( $curr_grd ); ?>
										</span>
									</td>

									<td style="padding:10px;"><strong class="cell-gpa" style="color: <?php echo ( '—' === $curr_gpa ) ? '#64748b' : ( $is_fail ? '#dc2626' : '#00523c' ); ?>;"><?php echo esc_html( $curr_gpa ); ?></strong></td>
								</tr>
										<?php
									endforeach;
								else :
									?>
									<tr>
										<td colspan="10" style="padding: 40px; color: #94a3b8; text-align:center;">
											<?php esc_html_e( 'No active students found matching the selected academic parameters.', 'ifsedu-school-management' ); ?>
										</td>
									</tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

					<?php if ( ! empty( $students_list ) ) : ?>
						<div style="text-align: right; margin-top: 20px;">
							<button type="submit" name="educore_save_marks_matrix" class="ifs-educore-btn-submit" style="background:#00523c; color:#fff; border:none; padding:10px 24px; border-radius:8px; font-weight:700; cursor:pointer;">
								<span class="dashicons dashicons-saved"></span>
								<?php esc_html_e( 'Save All Marks', 'ifsedu-school-management' ); ?>
							</button>
						</div>
					<?php endif; ?>
				</form>
			</div>
		<?php endif; ?>

	</div>
	<?php
}