<?php
/**
 * Enterprise Academic Admit Card Engine & Precision Print Compiler with Financial Clearance & Attendance Calculation
 * File: inc/students/student-admit-card.php
 * Text Domain: ifsedu-school-management
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'educore_admit_get_table' ) ) {
	/**
	 * Helper: Defensive table name resolver for admit card module
	 *
	 * @param string $key Table suffix key.
	 * @return string
	 */
	function educore_admit_get_table( string $key ): string {
		global $wpdb;
		if ( function_exists( 'educore_get_table_name' ) ) {
			$tbl = educore_get_table_name( $key );
			if ( ! empty( $tbl ) ) {
				return (string) $tbl;
			}
		}
		return $wpdb->prefix . 'sms_' . $key;
	}
}

if ( ! function_exists( 'ifs_educore_admit_user_can_access' ) ) {
	/**
	 * Helper: Check whether current user can access the admit card compiler.
	 *
	 * @return bool
	 */
	function ifs_educore_admit_user_can_access(): bool {
		if ( function_exists( 'educore_has_access' ) ) {
			return (bool) educore_has_access( array( 'administrator', 'teacher' ) );
		}
		return current_user_can( 'manage_options' );
	}
}

// --------------------------------------------------------------------------
// 0. AJAX HANDLERS FOR DYNAMIC SELECTORS
// --------------------------------------------------------------------------
add_action( 'wp_ajax_ifs_educore_get_sections_by_class_admit', 'ifs_educore_get_sections_by_class_admit_handler' );

/**
 * AJAX Handler: Get sections by class for admit card generator.
 */
function ifs_educore_get_sections_by_class_admit_handler(): void {
	check_ajax_referer( 'educore_student_nonce', 'security' );

	if ( ! ifs_educore_admit_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_units = educore_admit_get_table( 'academic_units' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( '' === $class_name ) {
		wp_send_json_success( array() );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$sections = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT section_name FROM `{$table_units}` WHERE class_name = %s AND section_name != '' ORDER BY sort_order ASC, section_name ASC",
			$class_name
		)
	);
	// phpcs:enable

	wp_send_json_success( is_array( $sections ) ? $sections : array() );
}

add_action( 'wp_ajax_ifs_educore_get_students_by_class_admit', 'ifs_educore_get_students_by_class_admit_handler' );

/**
 * AJAX Handler: Get students by class and section for admit card generator.
 */
function ifs_educore_get_students_by_class_admit_handler(): void {
	check_ajax_referer( 'educore_student_nonce', 'security' );

	if ( ! ifs_educore_admit_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students = educore_admit_get_table( 'students' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	// phpcs:enable

	if ( '' === $class_name ) {
		wp_send_json_success( array() );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( '' !== $section_name ) {
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, student_id, roll_no FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
				$class_name,
				$section_name
			)
		);
	} else {
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, student_id, roll_no FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
				$class_name
			)
		);
	}
	// phpcs:enable

	wp_send_json_success( is_array( $students ) ? $students : array() );
}

// --------------------------------------------------------------------------
// 1. MAIN ADMIT CARD COMPILER VIEW
// --------------------------------------------------------------------------
/**
 * Render Academic Admit Card Compiler View
 */
function educore_student_admit_card_view(): void {
	if ( ! ifs_educore_admit_user_can_access() ) {
		wp_die(
			esc_html__( 'You do not have sufficient administrative permissions to access this page.', 'ifsedu-school-management' ),
			403
		);
	}

	global $wpdb;
	$table_students   = educore_admit_get_table( 'students' );
	$table_units      = educore_admit_get_table( 'academic_units' );
	$table_exams      = educore_admit_get_table( 'exams' );
	$table_attendance = educore_admit_get_table( 'attendance' );
	$table_fees       = educore_admit_get_table( 'fees' );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$exams = $wpdb->get_results(
		"SELECT id, exam_name, start_date, end_date, att_start_date, att_end_date, fee_clear_month FROM `{$table_exams}` ORDER BY id DESC"
	);

	$raw_classes_data = $wpdb->get_results(
		"SELECT class_name, MIN(sort_order) as min_sort 
		 FROM `{$table_units}` 
		 WHERE class_name IS NOT NULL AND class_name != '' 
		 GROUP BY class_name 
		 ORDER BY min_sort ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC"
	);
	// phpcs:enable

	$exams            = is_array( $exams ) ? $exams : array();
	$raw_classes_data = is_array( $raw_classes_data ) ? $raw_classes_data : array();

	$classes = array();
	foreach ( $raw_classes_data as $c_row ) {
		$c_name = trim( (string) $c_row->class_name );
		if ( '' !== $c_name && ! in_array( $c_name, $classes, true ) ) {
			$classes[] = $c_name;
		}
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$selected_exam_id = isset( $_GET['exam_id'] ) ? absint( wp_unslash( $_GET['exam_id'] ) ) : 0;
	$selected_class   = isset( $_GET['class_name'] ) ? sanitize_text_field( wp_unslash( $_GET['class_name'] ) ) : '';
	$selected_section = isset( $_GET['section_name'] ) ? sanitize_text_field( wp_unslash( $_GET['section_name'] ) ) : '';
	$selected_student = isset( $_GET['student_id'] ) ? absint( wp_unslash( $_GET['student_id'] ) ) : 0;
	// phpcs:enable

	$available_sections = array();
	$available_students = array();
	if ( '' !== $selected_class ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$available_sections = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT section_name FROM `{$table_units}` WHERE class_name = %s AND section_name != '' ORDER BY sort_order ASC, section_name ASC",
				$selected_class
			)
		);

		if ( '' !== $selected_section ) {
			$available_students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, full_name, student_id, roll_no FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_section
				)
			);
		} else {
			$available_students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, full_name, student_id, roll_no FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class
				)
			);
		}
		// phpcs:enable

		$available_sections = is_array( $available_sections ) ? $available_sections : array();
		$available_students = is_array( $available_students ) ? $available_students : array();
	}

	$students        = array();
	$exam_title      = '';
	$exam_year       = (string) current_time( 'Y' );
	$exam_att_start  = '';
	$exam_att_end    = '';
	$fee_clear_month = '';

	if ( $selected_exam_id > 0 ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$exam_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table_exams}` WHERE id = %d LIMIT 1",
				$selected_exam_id
			)
		);
		// phpcs:enable
		if ( $exam_row ) {
			$exam_title      = (string) $exam_row->exam_name;
			$exam_att_start  = ! empty( $exam_row->att_start_date ) ? (string) $exam_row->att_start_date : ( ! empty( $exam_row->start_date ) ? (string) $exam_row->start_date : gmdate( 'Y-01-01' ) );
			$exam_att_end    = ! empty( $exam_row->att_end_date ) ? (string) $exam_row->att_end_date : ( ! empty( $exam_row->end_date ) ? (string) $exam_row->end_date : (string) current_time( 'Y-m-d' ) );
			$fee_clear_month = ! empty( $exam_row->fee_clear_month ) ? (string) $exam_row->fee_clear_month : '';

			if ( '' !== $exam_att_start ) {
				$exam_year = substr( $exam_att_start, 0, 4 );
			} elseif ( ! empty( $exam_row->start_date ) ) {
				$exam_year = substr( (string) $exam_row->start_date, 0, 4 );
			}
		}
	}

	// Calculate Working Days & Attendance Ratio.
	$cal_year_num         = (int) $exam_year;
	$saved_off_days_map   = get_option( 'educore_academic_off_dates_' . $cal_year_num, array() );
	$saved_off_days_map   = is_array( $saved_off_days_map ) ? $saved_off_days_map : array();
	$attendance_threshold = absint( get_option( 'educore_attendance_threshold', 75 ) );

	$total_working_days = 0;
	if ( '' !== $exam_att_start && '' !== $exam_att_end ) {
		$curr_ts = strtotime( $exam_att_start );
		$end_ts  = strtotime( $exam_att_end );

		while ( false !== $curr_ts && false !== $end_ts && $curr_ts <= $end_ts ) {
			$d_str = gmdate( 'Y-m-d', $curr_ts );
			if ( ! isset( $saved_off_days_map[ $d_str ] ) ) {
				$total_working_days++;
			}
			$curr_ts = strtotime( '+1 day', $curr_ts );
		}
	}
	if ( $total_working_days <= 0 ) {
		$total_working_days = 1;
	}

	$target_fields = 'id, student_id, full_name, class_name, section_name, roll_no, photo_url, guardian_phone, father_phone, student_phone';

	if ( '' !== $selected_class && 0 < $selected_exam_id ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( '' !== $selected_section && $selected_student > 0 ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$target_fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s AND id = %d ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_section,
					$selected_student
				)
			);
		} elseif ( '' !== $selected_section ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$target_fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_section
				)
			);
		} elseif ( $selected_student > 0 ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$target_fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND id = %d ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_student
				)
			);
		} else {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$target_fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class
				)
			);
		}
		// phpcs:enable

		$students = is_array( $students ) ? $students : array();
	}

	$attendance_present_counts = array();
	$financial_dues_map        = array();

	if ( ! empty( $students ) ) {
		$student_ids_list = array_map( 'absint', wp_list_pluck( $students, 'id' ) );
		$ids_placeholder  = implode( ',', array_fill( 0, count( $student_ids_list ), '%d' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( '' !== $exam_att_start && '' !== $exam_att_end ) {
			$att_query_sql  = "SELECT student_id, COUNT(id) as present_days 
							   FROM `{$table_attendance}` 
							   WHERE student_id IN ($ids_placeholder) 
								 AND status IN ('Present', 'Late') 
								 AND attendance_date BETWEEN %s AND %s 
							   GROUP BY student_id";
			$att_query_args = array_merge( $student_ids_list, array( $exam_att_start, $exam_att_end ) );
			$att_results    = $wpdb->get_results( $wpdb->prepare( $att_query_sql, $att_query_args ) );

			if ( ! empty( $att_results ) ) {
				foreach ( $att_results as $ar ) {
					$attendance_present_counts[ (int) $ar->student_id ] = absint( $ar->present_days );
				}
			}
		}

		if ( '' !== $fee_clear_month ) {
			$months_order = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
			$target_idx   = array_search( $fee_clear_month, $months_order, true );

			if ( false !== $target_idx ) {
				$valid_months   = array_slice( $months_order, 0, $target_idx + 1 );
				$m_placeholders = implode( ',', array_fill( 0, count( $valid_months ), '%s' ) );

				$fee_query_sql  = "SELECT student_id, SUM(due_amount) as total_due 
								   FROM `{$table_fees}` 
								   WHERE student_id IN ($ids_placeholder) 
									 AND fee_year = %s 
									 AND fee_month IN ($m_placeholders) 
								   GROUP BY student_id 
								   HAVING total_due > 0";
				$fee_query_args = array_merge( $student_ids_list, array( $exam_year ), $valid_months );
				$due_results    = $wpdb->get_results( $wpdb->prepare( $fee_query_sql, $fee_query_args ) );

				if ( ! empty( $due_results ) ) {
					foreach ( $due_results as $dr ) {
						$financial_dues_map[ (int) $dr->student_id ] = (float) $dr->total_due;
					}
				}
			}
		}
		// phpcs:enable
	}

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}
	$curr = function_exists( 'educore_get_currency_symbol' ) ? educore_get_currency_symbol() : '৳';
	?>

	<div class="ifs-educore-admit-engine-root">
		<!-- Filter Form -->
		<div class="ifs-educore-bento-card no-print">
			<h3 class="ifs-educore-admit-heading">
				<span class="dashicons dashicons-tickets-alt"></span>
				<?php esc_html_e( 'Academic Admit Card Compiler', 'ifsedu-school-management' ); ?>
			</h3>

			<form method="GET" action="" class="ifs-educore-form-grid-wrapper">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="students">
				<input type="hidden" name="sub" value="admit_card">

				<div class="ifs-educore-input-block">
					<label for="exam_id"><?php esc_html_e( 'Select Examination', 'ifsedu-school-management' ); ?> <span class="ifs-educore-req-asterisk">*</span></label>
					<select name="exam_id" id="exam_id" required>
						<option value=""><?php esc_html_e( '-- Choose Exam --', 'ifsedu-school-management' ); ?></option>
						<?php
						foreach ( $exams as $ex ) :
							$ex_y     = ! empty( $ex->start_date ) ? substr( (string) $ex->start_date, 0, 4 ) : ( ! empty( $ex->att_start_date ) ? substr( (string) $ex->att_start_date, 0, 4 ) : (string) current_time( 'Y' ) );
							$ex_label = trim( (string) $ex->exam_name ) . ' (' . $ex_y . ')';
							?>
							<option value="<?php echo (int) $ex->id; ?>" <?php selected( $selected_exam_id, (int) $ex->id ); ?>>
								<?php echo esc_html( $ex_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="ifs-educore-input-block">
					<label for="ifs_educore_admit_class_select"><?php esc_html_e( 'Select Class', 'ifsedu-school-management' ); ?> <span class="ifs-educore-req-asterisk">*</span></label>
					<select name="class_name" id="ifs_educore_admit_class_select" required>
						<option value=""><?php esc_html_e( '-- Select Class --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $classes as $cls_name ) : ?>
							<option value="<?php echo esc_attr( $cls_name ); ?>" <?php selected( $selected_class, $cls_name ); ?>>
								<?php echo esc_html( $cls_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="ifs-educore-input-block">
					<label for="ifs_educore_admit_section_select"><?php esc_html_e( 'Select Section', 'ifsedu-school-management' ); ?></label>
					<select name="section_name" id="ifs_educore_admit_section_select">
						<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $available_sections as $sec_name ) : ?>
							<option value="<?php echo esc_attr( $sec_name ); ?>" <?php selected( $selected_section, $sec_name ); ?>>
								<?php echo esc_html( $sec_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="ifs-educore-input-block">
					<label for="ifs_educore_admit_student_select"><?php esc_html_e( 'Single Student (Optional)', 'ifsedu-school-management' ); ?></label>
					<select name="student_id" id="ifs_educore_admit_student_select">
						<option value="0"><?php esc_html_e( '-- All Students in Section --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $available_students as $st_item ) : ?>
							<option value="<?php echo (int) $st_item->id; ?>" <?php selected( $selected_student, (int) $st_item->id ); ?>>
								<?php echo esc_html( sprintf( '[Roll %1$s] %2$s (%3$s)', $st_item->roll_no, $st_item->full_name, strtoupper( (string) $st_item->student_id ) ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="ifs-educore-action-block">
					<button type="submit" class="ifs-educore-btn ifs-educore-btn-primary">
						<span class="dashicons dashicons-filter"></span>
						<?php esc_html_e( 'Compile Cards', 'ifsedu-school-management' ); ?>
					</button>
					<?php if ( ! empty( $students ) ) : ?>
						<button type="button" onclick="window.print();" class="ifs-educore-btn ifs-educore-btn-secondary">
							<span class="dashicons dashicons-printer"></span>
							<?php esc_html_e( 'Print All Cards', 'ifsedu-school-management' ); ?>
						</button>
					<?php endif; ?>
				</div>
			</form>
		</div>

		<!-- Compiled Grid Output Area -->
		<?php if ( '' !== $selected_class && 0 < $selected_exam_id ) : ?>
			<div id="ifs-educore-printable-admit-area">
				<?php if ( ! empty( $students ) ) : ?>
					<div class="ifs-educore-admit-cards-container">
						<?php
						foreach ( $students as $student ) :
							$card_id = 'admit_card_' . (int) $student->id;

							$student_present_days = $attendance_present_counts[ (int) $student->id ] ?? 0;
							$att_percentage       = round( ( $student_present_days / $total_working_days ) * 100, 1 );
							$is_att_eligible      = $att_percentage >= $attendance_threshold;

							$has_fee_due = isset( $financial_dues_map[ (int) $student->id ] );
							$student_due = $has_fee_due ? (float) $financial_dues_map[ (int) $student->id ] : 0.00;
							$is_cleared  = ! $has_fee_due;
							?>
							<div class="ifs-educore-admit-card-wrapper" id="<?php echo esc_attr( $card_id ); ?>">

								<!-- Top Tools Bar -->
								<div class="ifs-educore-admit-card-top-tools no-print">
									<span class="ifs-educore-admit-top-student-label">
										<?php esc_html_e( 'Roll:', 'ifsedu-school-management' ); ?> #<?php echo esc_html( (string) $student->roll_no ); ?> &mdash; <?php echo esc_html( (string) $student->full_name ); ?>
									</span>
									<div class="ifs-educore-admit-top-actions">
										<?php if ( '' !== $fee_clear_month ) : ?>
											<?php if ( $is_cleared ) : ?>
												<span class="ifs-educore-admit-badge-cleared">
													<?php esc_html_e( 'Fee Cleared', 'ifsedu-school-management' ); ?>
												</span>
											<?php else : ?>
												<span class="ifs-educore-admit-badge-hold" title="<?php echo esc_attr( sprintf( /* translators: %s: Due amount */ __( 'Unpaid Dues: %s', 'ifsedu-school-management' ), $curr . number_format( $student_due, 2 ) ) ); ?>">
													<?php esc_html_e( 'HOLD (Unpaid Dues)', 'ifsedu-school-management' ); ?>
												</span>
											<?php endif; ?>
										<?php endif; ?>

										<button type="button" onclick="educorePrintSingleAdmitCard('<?php echo esc_js( $card_id ); ?>');" class="ifs-educore-single-print-btn">
											<span class="dashicons dashicons-printer"></span>
											<?php esc_html_e( 'Print This Card', 'ifsedu-school-management' ); ?>
										</button>
									</div>
								</div>

								<div class="ifs-educore-admit-card-box">
									<!-- Header -->
									<div class="ifs-educore-admit-header">
										<div class="ifs-educore-admit-school-brand-row">
											<?php if ( ! empty( $school_logo ) ) : ?>
												<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="ifs-educore-admit-logo-img">
											<?php endif; ?>
											<h3 class="ifs-educore-admit-school-title"><?php echo esc_html( (string) $school_name ); ?></h3>
										</div>
										<div class="ifs-educore-admit-school-sub">
											<?php echo esc_html( ! empty( $school_tagline ) ? (string) $school_tagline : (string) get_bloginfo( 'description' ) ); ?>
										</div>
										<div class="ifs-educore-admit-title-badge">
											<?php
											printf(
												/* translators: 1: Exam title, 2: Exam year */
												esc_html__( 'ADMIT CARD : %1$s — %2$s', 'ifsedu-school-management' ),
												esc_html( $exam_title ),
												esc_html( $exam_year )
											);
											?>
										</div>
									</div>

									<!-- Body Layout -->
									<div class="ifs-educore-admit-body-layout">
										<div class="ifs-educore-admit-details-column">
											<table class="ifs-educore-admit-table">
												<tr>
													<td class="label-col"><?php esc_html_e( 'Student ID:', 'ifsedu-school-management' ); ?></td>
													<td class="value-col ifs-educore-admit-val-code"><?php echo esc_html( strtoupper( (string) $student->student_id ) ); ?></td>
												</tr>
												<tr>
													<td class="label-col"><?php esc_html_e( 'Candidate Name:', 'ifsedu-school-management' ); ?></td>
													<td class="value-col ifs-educore-admit-val-name"><?php echo esc_html( (string) $student->full_name ); ?></td>
												</tr>
												<tr>
													<td class="label-col"><?php esc_html_e( 'Class & Section:', 'ifsedu-school-management' ); ?></td>
													<td class="value-col">
														<?php echo esc_html( (string) $student->class_name ); ?>
														<?php echo ! empty( $student->section_name ) ? esc_html( ' (Sec: ' . (string) $student->section_name . ')' ) : ''; ?>
													</td>
												</tr>
												<tr>
													<td class="label-col"><?php esc_html_e( 'Roll Number:', 'ifsedu-school-management' ); ?></td>
													<td class="value-col">
														<span class="ifs-educore-admit-roll-pill">
															#<?php echo esc_html( (string) $student->roll_no ); ?>
														</span>
													</td>
												</tr>
												<tr>
													<td class="label-col"><?php esc_html_e( 'Term Attendance:', 'ifsedu-school-management' ); ?></td>
													<td class="value-col">
														<span class="ifs-educore-admit-att-pct <?php echo $is_att_eligible ? 'is-eligible' : 'is-ineligible'; ?>">
															<?php echo esc_html( (string) $att_percentage ); ?>%
														</span>
														<small class="ifs-educore-admit-att-days">
															(<?php echo (int) $student_present_days; ?>/<?php echo (int) $total_working_days; ?> <?php esc_html_e( 'Days', 'ifsedu-school-management' ); ?>)
														</small>
													</td>
												</tr>
												<?php if ( '' !== $fee_clear_month ) : ?>
													<tr>
														<td class="label-col"><?php esc_html_e( 'Financial Clearance:', 'ifsedu-school-management' ); ?></td>
														<td class="value-col">
															<?php if ( $is_cleared ) : ?>
																<span class="ifs-educore-admit-fee-cleared"><?php esc_html_e( 'Cleared (No Dues)', 'ifsedu-school-management' ); ?></span>
															<?php else : ?>
																<span class="ifs-educore-admit-fee-due">
																	<?php
																	/* translators: %s: Formatted due amount */
																	printf( esc_html__( 'Due: %s', 'ifsedu-school-management' ), esc_html( $curr . number_format( $student_due, 2 ) ) );
																	?>
																</span>
															<?php endif; ?>
														</td>
													</tr>
												<?php endif; ?>
												<tr>
													<td class="label-col"><?php esc_html_e( 'Guardian Phone:', 'ifsedu-school-management' ); ?></td>
													<td class="value-col ifs-educore-admit-val-phone">
														<?php echo esc_html( ! empty( $student->guardian_phone ) ? (string) $student->guardian_phone : ( ! empty( $student->father_phone ) ? (string) $student->father_phone : __( 'N/A', 'ifsedu-school-management' ) ) ); ?>
													</td>
												</tr>
											</table>
										</div>

										<div class="ifs-educore-admit-photo-column">
											<div class="ifs-educore-student-photo-frame">
												<?php if ( ! empty( $student->photo_url ) ) : ?>
													<img src="<?php echo esc_url( (string) $student->photo_url ); ?>" alt="<?php echo esc_attr( (string) $student->full_name ); ?>">
												<?php else : ?>
													<span><?php echo esc_html( "AFFIX\nPHOTO\nHERE" ); ?></span>
												<?php endif; ?>
											</div>
										</div>
									</div>

									<!-- Candidate Instructions -->
									<div class="ifs-educore-admit-instructions">
										<strong><?php esc_html_e( 'Important Instructions:', 'ifsedu-school-management' ); ?></strong>
										<ol class="ifs-educore-admit-inst-list">
											<li><?php esc_html_e( 'Candidates must carry this admit card to the examination hall daily.', 'ifsedu-school-management' ); ?></li>
											<li><?php esc_html_e( 'Any unauthorized materials or mobile phones are strictly prohibited.', 'ifsedu-school-management' ); ?></li>
										</ol>
									</div>

									<!-- Signatures -->
									<div class="ifs-educore-signature-container">
										<div class="ifs-educore-signature-item">
											<div class="ifs-educore-signature-line"><?php esc_html_e( 'Controller of Exams', 'ifsedu-school-management' ); ?></div>
										</div>
										<div class="ifs-educore-signature-item">
											<?php if ( ! empty( $principal_sig ) ) : ?>
												<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" class="ifs-educore-admit-sig-img">
											<?php endif; ?>
											<div class="ifs-educore-signature-line"><?php esc_html_e( 'Principal / Headmaster', 'ifsedu-school-management' ); ?></div>
										</div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="ifs-educore-admit-empty-state no-print">
						<span class="dashicons dashicons-warning ifs-educore-admit-empty-icon"></span>
						<p class="ifs-educore-admit-empty-text"><?php esc_html_e( 'No active student records matched this query.', 'ifsedu-school-management' ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}