<?php
/**
 * Academic Student Promotion & Roll Re-assignment Engine
 * File: inc/students/student-promotion.php
 * Text Domain: ifsedu-school-management
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_promotion_get_table' ) ) {
	/**
	 * Helper: Defensive table name resolver for promotion module
	 *
	 * @param string $key Table suffix key.
	 * @return string
	 */
	function educore_promotion_get_table( string $key ): string {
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

// --------------------------------------------------------------------------
// 1. AJAX HANDLERS FOR DYNAMIC SELECTORS
// --------------------------------------------------------------------------
add_action( 'wp_ajax_ifs_educore_get_target_sections_promotion', 'ifs_educore_get_target_sections_promotion_handler' );

/**
 * AJAX Handler: Fetch target sections by class for student promotion.
 */
function ifs_educore_get_target_sections_promotion_handler(): void {
	check_ajax_referer( 'educore_student_nonce', 'security' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_units = educore_promotion_get_table( 'academic_units' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( '' === $class_name ) {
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

	wp_send_json_success( is_array( $sections ) ? $sections : array() );
}

/**
 * Render Academic Student Promotion & Roll Re-assignment Workspace View & Handle Execution
 */
function educore_student_promotion_view(): void {
	global $wpdb;
	$table_students = educore_promotion_get_table( 'students' );
	$table_exams    = educore_promotion_get_table( 'exams' );
	$table_results  = educore_promotion_get_table( 'results' );
	$table_units    = educore_promotion_get_table( 'academic_units' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to promote students.', 'ifsedu-school-management' ), 403 );
	}

	$raw_req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$current_uri = remove_query_arg( array( 'status', 'msg' ), $raw_req_uri );
	$base_url    = esc_url_raw( $current_uri );
	$notice_msg  = '';

	// --------------------------------------------------------------------------
	// 2. BULK PROMOTION EXECUTION ENGINE
	// --------------------------------------------------------------------------
	$req_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' === $req_method && isset( $_POST['educore_execute_promotion'] ) ) {
		if ( isset( $_POST['ifs_educore_promotion_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ifs_educore_promotion_nonce'] ) ), 'execute_promotion_action' ) ) {
			$target_class   = isset( $_POST['target_class'] ) ? sanitize_text_field( wp_unslash( $_POST['target_class'] ) ) : '';
			$selected_stids = ( isset( $_POST['promote_student'] ) && is_array( $_POST['promote_student'] ) ) ? array_unique( array_map( 'absint', wp_unslash( $_POST['promote_student'] ) ) ) : array();
			$new_rolls      = ( isset( $_POST['new_roll'] ) && is_array( $_POST['new_roll'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['new_roll'] ) ) : array();
			$new_sections   = ( isset( $_POST['new_section'] ) && is_array( $_POST['new_section'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['new_section'] ) ) : array();

			$valid_stids = array_values(
				array_filter(
					$selected_stids,
					static function ( int $id ): bool {
						return $id > 0;
					}
				)
			);

			if ( '' !== $target_class && ! empty( $valid_stids ) ) {
				$promoted_count = 0;
				$tx_failed      = false;

				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( 'START TRANSACTION' );

				foreach ( $valid_stids as $st_id ) {
					$roll_val    = isset( $new_rolls[ $st_id ] ) ? (int) $new_rolls[ $st_id ] : 0;
					$section_val = isset( $new_sections[ $st_id ] ) ? sanitize_text_field( $new_sections[ $st_id ] ) : '';

					$updated = $wpdb->update(
						$table_students,
						array(
							'class_name'   => $target_class,
							'section_name' => $section_val,
							'roll_no'      => $roll_val,
						),
						array( 'id' => $st_id ),
						array( '%s', '%s', '%d' ),
						array( '%d' )
					);

					if ( false === $updated ) {
						$tx_failed = true;
						break;
					}
					$promoted_count++;
				}

				if ( $tx_failed ) {
					$wpdb->query( 'ROLLBACK' );
					$promoted_count = 0;
				} else {
					$wpdb->query( 'COMMIT' );
				}
				// phpcs:enable

				if ( $promoted_count > 0 ) {
					if ( function_exists( 'educore_log_activity' ) ) {
						educore_log_activity(
							sprintf(
								/* translators: 1: Number of promoted students, 2: Target class name */
								__( 'Promoted %1$d students to Class %2$s', 'ifsedu-school-management' ),
								$promoted_count,
								$target_class
							)
						);
					}

					$notice_msg = sprintf(
						/* translators: 1: Number of promoted students, 2: Target class name */
						esc_html__( 'Successfully promoted %1$d student(s) to Class %2$s.', 'ifsedu-school-management' ),
						$promoted_count,
						esc_html( $target_class )
					);
				}
			}
		}
	}

	// --------------------------------------------------------------------------
	// 3. QUERY CONTEXT & FILTERS
	// --------------------------------------------------------------------------
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$filter_exam    = isset( $_GET['exam_id'] ) ? absint( $_GET['exam_id'] ) : 0;
	$filter_class   = isset( $_GET['class_name'] ) ? sanitize_text_field( wp_unslash( $_GET['class_name'] ) ) : '';
	$filter_section = isset( $_GET['section_name'] ) ? sanitize_text_field( wp_unslash( $_GET['section_name'] ) ) : '';
	// phpcs:enable

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$exams = $wpdb->get_results(
		"SELECT id, exam_name, start_date, att_start_date FROM `{$table_exams}` ORDER BY id DESC"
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

	$academic_classes = array();
	foreach ( $raw_classes_data as $c_row ) {
		$c_name = trim( (string) $c_row->class_name );
		if ( '' !== $c_name && ! in_array( $c_name, $academic_classes, true ) ) {
			$academic_classes[] = $c_name;
		}
	}

	$available_sections = array();
	if ( '' !== $filter_class ) {
		$clean_class = trim( str_ireplace( 'Class ', '', $filter_class ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$available_sections = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT section_name FROM `{$table_units}` WHERE (class_name = %s OR class_name = %s) AND section_name != '' ORDER BY sort_order ASC, section_name ASC",
				$filter_class,
				$clean_class
			)
		);
		// phpcs:enable
		$available_sections = is_array( $available_sections ) ? $available_sections : array();
	}

	// --------------------------------------------------------------------------
	// 4. COMPUTE MERIT POSITIONS & PASS/FAIL (BATCH QUERY - ZERO N+1)
	// --------------------------------------------------------------------------
	$display_candidates = array();

	if ( 0 < $filter_exam && '' !== $filter_class ) {
		$clean_class = trim( str_ireplace( 'Class ', '', $filter_class ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( '' !== $filter_section ) {
			$class_students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, full_name, student_id, roll_no, class_name, section_name FROM `{$table_students}` WHERE status = 'Active' AND (class_name = %s OR class_name = %s) AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC",
					$filter_class,
					$clean_class,
					$filter_section
				)
			);
		} else {
			$class_students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, full_name, student_id, roll_no, class_name, section_name FROM `{$table_students}` WHERE status = 'Active' AND (class_name = %s OR class_name = %s) ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC",
					$filter_class,
					$clean_class
				)
			);
		}

		$class_students = is_array( $class_students ) ? $class_students : array();

		if ( ! empty( $class_students ) ) {
			$student_ids_list = array_map( 'absint', wp_list_pluck( $class_students, 'id' ) );
			$ids_placeholder  = implode( ',', array_fill( 0, count( $student_ids_list ), '%d' ) );

			$batch_sql    = "SELECT student_id, obtained_marks, grade, gpa FROM `{$table_results}` WHERE exam_id = %d AND student_id IN ($ids_placeholder)";
			$batch_params = array_merge( array( $filter_exam ), $student_ids_list );
			$all_results  = $wpdb->get_results( $wpdb->prepare( $batch_sql, $batch_params ) );
			// phpcs:enable

			$results_by_student = array();
			if ( ! empty( $all_results ) && is_array( $all_results ) ) {
				foreach ( $all_results as $res_row ) {
					$results_by_student[ (int) $res_row->student_id ][] = $res_row;
				}
			}

			$candidate_pool = array();

			foreach ( $class_students as $s ) {
				$sid     = (int) $s->id;
				$results = isset( $results_by_student[ $sid ] ) ? $results_by_student[ $sid ] : array();

				if ( empty( $results ) ) {
					continue;
				}

				$total_obt = 0.0;
				$sum_gpa   = 0.0;
				$sub_count = count( $results );
				$has_fail  = false;

				foreach ( $results as $res ) {
					$total_obt += (float) $res->obtained_marks;
					$sum_gpa   += (float) $res->gpa;
					if ( 'F' === strtoupper( trim( (string) $res->grade ) ) || (float) $res->gpa <= 0.0 ) {
						$has_fail = true;
					}
				}

				$avg_gpa   = ( 0 < $sub_count ) ? ( $sum_gpa / $sub_count ) : 0.0;
				$final_gpa = $has_fail ? 0.00 : round( $avg_gpa, 2 );

				$candidate_pool[] = array(
					'student' => $s,
					'total'   => $total_obt,
					'gpa'     => $final_gpa,
					'failed'  => $has_fail,
					'section' => $s->section_name ? trim( (string) $s->section_name ) : '',
				);
			}

			usort(
				$candidate_pool,
				static function ( $a, $b ): int {
					if ( $a['failed'] !== $b['failed'] ) {
						return $a['failed'] ? 1 : -1;
					}
					if ( $b['gpa'] !== $a['gpa'] ) {
						return ( $b['gpa'] < $a['gpa'] ) ? -1 : 1;
					}
					return ( $b['total'] < $a['total'] ) ? -1 : 1;
				}
			);

			$class_pos_counter = 1;
			$section_counters  = array();

			foreach ( $candidate_pool as $item ) {
				$sec = $item['section'];
				if ( ! isset( $section_counters[ $sec ] ) ) {
					$section_counters[ $sec ] = 1;
				}

				if ( ! $item['failed'] ) {
					$item['class_position']   = $class_pos_counter++;
					$item['section_position'] = $section_counters[ $sec ]++;
				} else {
					$item['class_position']   = 0;
					$item['section_position'] = 0;
				}

				$display_candidates[] = $item;
			}
		}
	}
	?>

	<div class="ifs-educore-promotion-root">

		<?php if ( '' !== $notice_msg ) : ?>
			<div class="notice notice-success is-dismissible ifs-educore-promo-notice">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php echo esc_html( $notice_msg ); ?>
			</div>
		<?php endif; ?>

		<!-- Step 1: Exam & Source Cohort Selection (Neo-Bento Layout) -->
		<div class="ifs-educore-bento-filter-card">
			<form method="GET" action="<?php echo esc_url( $base_url ); ?>" id="ifs_educore_promotion_filter_form">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="students">
				<input type="hidden" name="sub" value="promotion">

				<div class="ifs-educore-filter-grid">
					<!-- Exam Selection -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_prom_exam_select">
							<span class="dashicons dashicons-calendar-alt ifs-educore-promo-label-icon"></span>
							<?php esc_html_e( '1. Evaluation Exam', 'ifsedu-school-management' ); ?> <span class="ifs-educore-promo-req-asterisk">*</span>
						</label>
						<select name="exam_id" id="ifs_educore_prom_exam_select" class="ifs-educore-select" required>
							<option value=""><?php esc_html_e( '-- Choose Exam --', 'ifsedu-school-management' ); ?></option>
							<?php
							foreach ( $exams as $ex ) :
								$ex_y     = ! empty( $ex->start_date ) ? substr( (string) $ex->start_date, 0, 4 ) : ( ! empty( $ex->att_start_date ) ? substr( (string) $ex->att_start_date, 0, 4 ) : (string) current_time( 'Y' ) );
								$ex_label = trim( (string) $ex->exam_name ) . ' (' . $ex_y . ')';
								?>
								<option value="<?php echo (int) $ex->id; ?>" <?php selected( $filter_exam, (int) $ex->id ); ?>>
									<?php echo esc_html( $ex_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<!-- Source Class Selection -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_source_class_select">
							<span class="dashicons dashicons-welcome-learn-more ifs-educore-promo-label-icon"></span>
							<?php esc_html_e( '2. Source Class', 'ifsedu-school-management' ); ?> <span class="ifs-educore-promo-req-asterisk">*</span>
						</label>
						<select name="class_name" id="ifs_educore_source_class_select" class="ifs-educore-select" required>
							<option value=""><?php esc_html_e( '-- Choose Class --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $academic_classes as $cls_name ) : ?>
								<option value="<?php echo esc_attr( $cls_name ); ?>" <?php selected( $filter_class, $cls_name ); ?>>
									<?php echo esc_html( preg_match( '/^class\s+/i', $cls_name ) ? $cls_name : 'Class ' . $cls_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<!-- Source Section Selection -->
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label" for="ifs_educore_source_section_select">
							<span class="dashicons dashicons-groups ifs-educore-promo-label-icon"></span>
							<?php esc_html_e( '3. Section (Optional)', 'ifsedu-school-management' ); ?>
						</label>
						<select name="section_name" id="ifs_educore_source_section_select" class="ifs-educore-select">
							<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $available_sections as $sec_val ) : ?>
								<option value="<?php echo esc_attr( $sec_val ); ?>" <?php selected( $filter_section, $sec_val ); ?>>
									<?php echo esc_html( $sec_val ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<!-- Fetch Button -->
					<div>
						<button type="submit" class="ifs-educore-btn-load">
							<span class="dashicons dashicons-search"></span>
							<?php esc_html_e( 'Load Merit', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>

		<!-- Step 2: Promotion Processing Matrix Table -->
		<?php if ( 0 < $filter_exam && '' !== $filter_class ) : ?>
			<div class="ifs-educore-bento-card">
				<form method="POST" action="">
					<?php wp_nonce_field( 'execute_promotion_action', 'ifs_educore_promotion_nonce' ); ?>

					<!-- Target Class & Section Configuration Strip -->
					<div class="ifs-educore-promotion-target-bar">
						<div class="ifs-educore-promo-target-fields">
							<div>
								<label class="ifs-educore-form-label ifs-educore-promo-target-label" for="ifs_educore_target_class_dropdown">
									<?php esc_html_e( 'Promote To Next Class', 'ifsedu-school-management' ); ?>
									<span class="ifs-educore-promo-req-asterisk">*</span>
								</label>
								<select name="target_class" id="ifs_educore_target_class_dropdown" class="ifs-educore-select ifs-educore-promo-target-select" required>
									<option value=""><?php esc_html_e( '-- Choose Target Class --', 'ifsedu-school-management' ); ?></option>
									<?php foreach ( $academic_classes as $cls_name ) : ?>
										<option value="<?php echo esc_attr( $cls_name ); ?>">
											<?php echo esc_html( preg_match( '/^class\s+/i', $cls_name ) ? $cls_name : 'Class ' . $cls_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div>
								<label class="ifs-educore-form-label ifs-educore-promo-target-label" for="ifs_educore_bulk_target_section">
									<?php esc_html_e( 'Assign Section (Optional)', 'ifsedu-school-management' ); ?>
								</label>
								<select name="bulk_target_section" id="ifs_educore_bulk_target_section" class="ifs-educore-select ifs-educore-promo-section-select">
									<option value=""><?php esc_html_e( '-- Select Class First --', 'ifsedu-school-management' ); ?></option>
								</select>
							</div>
						</div>

						<div class="ifs-educore-promo-target-actions">
							<button type="button" id="ifs_educore_btn_autofill_rolls" class="ifs-educore-select ifs-educore-promo-autofill-btn">
								<span class="dashicons dashicons-sort"></span> <?php esc_html_e( 'Auto-Assign Rolls by Merit', 'ifsedu-school-management' ); ?>
							</button>

							<button type="submit" name="educore_execute_promotion" class="ifs-educore-btn-load ifs-educore-promo-submit-btn">
								<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Execute Promotion', 'ifsedu-school-management' ); ?>
							</button>
						</div>
					</div>

					<div class="ifs-educore-promo-table-wrap">
						<table class="ifs-educore-promotion-table" id="ifs_educore_promotion_table">
							<thead>
								<tr>
									<th style="width: 4%;"><input type="checkbox" id="ifs_educore_check_all_promoted"></th>
									<th style="width: 7%;"><?php esc_html_e( 'Class Rank', 'ifsedu-school-management' ); ?></th>
									<th style="width: 7%;"><?php esc_html_e( 'Sec Rank', 'ifsedu-school-management' ); ?></th>
									<th style="width: 7%;"><?php esc_html_e( 'Curr Roll', 'ifsedu-school-management' ); ?></th>
									<th style="width: 11%;"><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></th>
									<th style="text-align:left;"><?php esc_html_e( 'Student Name', 'ifsedu-school-management' ); ?></th>
									<th style="width: 10%;"><?php esc_html_e( 'Total Marks', 'ifsedu-school-management' ); ?></th>
									<th style="width: 8%;"><?php esc_html_e( 'GPA', 'ifsedu-school-management' ); ?></th>
									<th style="width: 9%;"><?php esc_html_e( 'Exam Status', 'ifsedu-school-management' ); ?></th>
									<th style="width: 11%;"><?php esc_html_e( 'New Roll No.', 'ifsedu-school-management' ); ?> <span class="ifs-educore-promo-req-asterisk">*</span></th>
									<th style="width: 11%;"><?php esc_html_e( 'New Section', 'ifsedu-school-management' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								if ( ! empty( $display_candidates ) ) :
									foreach ( $display_candidates as $item ) :
										$s      = $item['student'];
										$failed = $item['failed'];
										$c_pos  = $item['class_position'];
										$s_pos  = $item['section_position'];
										?>
									<tr class="<?php echo $failed ? 'row-failed' : 'row-passed'; ?>">
										<td>
											<input type="checkbox" name="promote_student[]" value="<?php echo esc_attr( (string) $s->id ); ?>" class="st-promote-check" <?php echo ! $failed ? 'checked' : ''; ?>>
										</td>
										<td>
											<?php if ( ! $failed && 0 < $c_pos ) : ?>
												<span class="ifs-educore-rank-badge <?php echo 3 >= $c_pos ? 'top' : ''; ?>">#<?php echo esc_html( (string) $c_pos ); ?></span>
											<?php else : ?>
												<span class="ifs-educore-promo-muted">—</span>
											<?php endif; ?>
										</td>
										<td>
											<?php if ( ! $failed && 0 < $s_pos ) : ?>
												<span class="ifs-educore-rank-badge">#<?php echo esc_html( (string) $s_pos ); ?></span>
											<?php else : ?>
												<span class="ifs-educore-promo-muted">—</span>
											<?php endif; ?>
										</td>
										<td><strong>#<?php echo esc_html( (string) $s->roll_no ); ?></strong></td>
										<td><code><?php echo esc_html( strtoupper( (string) $s->student_id ) ); ?></code></td>
										<td class="ifs-educore-promo-student-name"><?php echo esc_html( (string) $s->full_name ); ?></td>
										<td><strong><?php echo esc_html( (string) (float) $item['total'] ); ?></strong></td>
										<td class="ifs-educore-promo-gpa-val <?php echo $failed ? 'is-fail' : 'is-pass'; ?>"><?php echo esc_html( number_format( (float) $item['gpa'], 2 ) ); ?></td>
										<td>
											<span class="ifs-educore-status-pill <?php echo $failed ? 'status-fail' : 'status-pass'; ?>">
												<?php echo $failed ? esc_html__( 'FAIL', 'ifsedu-school-management' ) : esc_html__( 'PASS', 'ifsedu-school-management' ); ?>
											</span>
										</td>
										<td>
											<input type="number" name="new_roll[<?php echo esc_attr( (string) $s->id ); ?>]"
												   class="ifs-educore-cell-input-sm st-new-roll"
												   value="<?php echo ! $failed ? esc_attr( (string) $c_pos ) : esc_attr( (string) $s->roll_no ); ?>"
												   data-merit-pos="<?php echo esc_attr( (string) ( 0 < $c_pos ? $c_pos : 999 ) ); ?>">
										</td>
										<td>
											<input type="text" name="new_section[<?php echo esc_attr( (string) $s->id ); ?>]"
												   class="ifs-educore-cell-input-sm st-new-section"
												   value="<?php echo esc_attr( (string) $s->section_name ); ?>"
												   placeholder="<?php esc_attr_e( 'Section', 'ifsedu-school-management' ); ?>">
										</td>
									</tr>
										<?php
									endforeach;
								else :
									?>
									<tr>
										<td colspan="11" class="ifs-educore-promo-empty-cell">
											<?php esc_html_e( 'No student examination results found matching the selected class and exam.', 'ifsedu-school-management' ); ?>
										</td>
									</tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</form>
			</div>
		<?php endif; ?>

	</div>
	<?php
}