<?php
/**
 * Daily Student Attendance Entry Workspace
 * File: inc/attendance/attendance-daily.php
 * Strictly Filtered by Assigned Teacher Subjects & Units from Academic Setup
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access safety buffer.
}

/**
 * AJAX Handler: Fetch Active Students for Attendance Dropdown (Prevents 5,000+ DOM JSON bloat)
 */
function educore_ajax_get_students_for_attendance() {
	check_ajax_referer( 'educore_attendance_nonce', 'nonce' );

	if ( ! educore_has_access( array( 'administrator', 'teacher', 'staff', 'instructor' ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';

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
				"SELECT id, full_name, roll_no, student_id FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
				$class_name,
				$section_name
			)
		);
	} else {
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, roll_no, student_id FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
				$class_name
			)
		);
	}
	// phpcs:enable

	wp_send_json_success( is_array( $students ) ? $students : array() );
}
add_action( 'wp_ajax_educore_get_students_for_attendance', 'educore_ajax_get_students_for_attendance' );

/**
 * Render Daily Student Attendance Entry Workspace & Handle Commit
 *
 * @param array  $classes        Available classes list.
 * @param array  $sections       Available sections list.
 * @param string $filter_class   Currently filtered class.
 * @param string $filter_section Currently filtered section.
 * @param string $filter_date    Currently filtered date.
 */
function educore_daily_attendance_view( $classes, $sections, $filter_class, $filter_section, $filter_date ) {
	global $wpdb;

	$current_user = wp_get_current_user();
	$is_admin     = current_user_can( 'manage_options' );

	// 1. Resolve Exact Assigned Classes & Sections for Non-Admin Teachers.
	$teacher_assigned_classes  = array();
	$teacher_assigned_sections = array();
	$assigned_unit_ids         = array();

	if ( ! $is_admin ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$teacher_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM `{$wpdb->prefix}sms_staff` WHERE status = 'Active' AND (wp_user_id = %d OR email = %s) LIMIT 1",
				$current_user->ID,
				$current_user->user_email
			)
		);
		// phpcs:enable

		if ( $teacher_id ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$allocations = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT u.id AS unit_id, u.class_name, u.section_name, u.sort_order 
					 FROM `{$wpdb->prefix}sms_teacher_subjects` ts
					 INNER JOIN `{$wpdb->prefix}sms_academic_units` u ON ts.class_id = u.id
					 WHERE ts.teacher_id = %d AND u.class_name != ''
					 ORDER BY u.sort_order ASC, CAST(u.class_name AS UNSIGNED) ASC, u.class_name ASC, u.section_name ASC",
					absint( $teacher_id )
				)
			);
			// phpcs:enable

			if ( ! empty( $allocations ) ) {
				foreach ( $allocations as $al ) {
					$assigned_unit_ids[] = absint( $al->unit_id );
					$c_val               = trim( (string) $al->class_name );
					$s_val               = trim( (string) $al->section_name );
					if ( ! empty( $c_val ) && ! in_array( $c_val, $teacher_assigned_classes, true ) ) {
						$teacher_assigned_classes[] = $c_val;
					}
					if ( ! empty( $s_val ) && ! in_array( $s_val, $teacher_assigned_sections, true ) ) {
						$teacher_assigned_sections[] = $s_val;
					}
				}
			}
		}
		$classes = $teacher_assigned_classes;
	}

	// Build sort_order dictionary for classes.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$class_order_rows = $wpdb->get_results( "SELECT class_name, MIN(sort_order) as min_sort FROM `{$wpdb->prefix}sms_academic_units` GROUP BY class_name" );
	// phpcs:enable
	$class_order_map = array();
	if ( ! empty( $class_order_rows ) ) {
		foreach ( $class_order_rows as $cor ) {
			$class_order_map[ $cor->class_name ] = (int) $cor->min_sort;
		}
	}

	if ( ! empty( $classes ) ) {
		usort(
			$classes,
			function ( $a, $b ) use ( $class_order_map ) {
				$order_a = isset( $class_order_map[ $a ] ) ? $class_order_map[ $a ] : 0;
				$order_b = isset( $class_order_map[ $b ] ) ? $class_order_map[ $b ] : 0;
				if ( $order_a !== $order_b ) {
					return $order_a - $order_b;
				}
				return strnatcasecmp( $a, $b );
			}
		);
	}

	// 2. Fetch Academic Units scoped to teacher's assignments or global.
	if ( ! $is_admin && ! empty( $assigned_unit_ids ) ) {
		$assigned_unit_ids = array_map( 'absint', $assigned_unit_ids );
		$unit_placeholders = implode( ',', array_fill( 0, count( $assigned_unit_ids ), '%d' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$all_units = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, class_name, section_name, sort_order FROM `{$wpdb->prefix}sms_academic_units` WHERE id IN ($unit_placeholders) AND section_name != '' ORDER BY sort_order ASC, section_name ASC",
				$assigned_unit_ids
			)
		);
		// phpcs:enable
	} else {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$all_units = $wpdb->get_results( "SELECT id, class_name, section_name, sort_order FROM `{$wpdb->prefix}sms_academic_units` WHERE section_name != '' ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC, section_name ASC" );
		// phpcs:enable
	}

	if ( ! $is_admin && empty( $filter_class ) && ! empty( $classes[0] ) ) {
		$filter_class = $classes[0];
	}
	if ( ! $is_admin && empty( $filter_section ) && ! empty( $all_units ) ) {
		foreach ( $all_units as $unit_row ) {
			if ( $unit_row->class_name === $filter_class && ! empty( $unit_row->section_name ) ) {
				$filter_section = $unit_row->section_name;
				break;
			}
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$filter_student     = isset( $_GET['filter_student'] ) ? absint( wp_unslash( $_GET['filter_student'] ) ) : 0;
	$notice_banner_html = '';

	// 3. Single-Query High-Speed Bulk Attendance Commit (INSERT ... ON DUPLICATE KEY UPDATE).
	if ( isset( $_POST['educore_save_attendance'], $_POST['educore_attendance_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['educore_attendance_nonce'] ) ), 'save_attendance_action' ) ) {
		$attendance_date = isset( $_POST['attendance_date'] ) ? sanitize_text_field( wp_unslash( $_POST['attendance_date'] ) ) : current_time( 'Y-m-d' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_attendance  = isset( $_POST['attendance'] ) && is_array( $_POST['attendance'] ) ? wp_unslash( $_POST['attendance'] ) : array();
		$current_user_id = get_current_user_id();

		$allowed_statuses = array( 'Present', 'Absent', 'Late' );
		$saved_count      = 0;

		if ( ! empty( $raw_attendance ) ) {
			$values_sql_parts = array();
			$values_params    = array();

			foreach ( $raw_attendance as $student_id => $status_val ) {
				$sid = absint( $student_id );
				if ( $sid <= 0 ) {
					continue;
				}
				$status = sanitize_text_field( (string) $status_val );
				if ( ! in_array( $status, $allowed_statuses, true ) ) {
					$status = 'Present';
				}

				$values_sql_parts[] = '(%d, %s, %s, %s, %d)';
				$values_params[]    = $sid;
				$values_params[]    = $attendance_date;
				$values_params[]    = $status;
				$values_params[]    = '';
				$values_params[]    = $current_user_id;
				$saved_count++;
			}

			if ( ! empty( $values_sql_parts ) ) {
				$table_att  = $wpdb->prefix . 'sms_attendance';
				$values_str = implode( ', ', $values_sql_parts );
				$bulk_sql   = "INSERT INTO `{$table_att}` (student_id, attendance_date, status, remarks, recorded_by) 
							   VALUES {$values_str} 
							   ON DUPLICATE KEY UPDATE status = VALUES(status), recorded_by = VALUES(recorded_by)";

				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$wpdb->query( $wpdb->prepare( $bulk_sql, $values_params ) );
				// phpcs:enable

				if ( function_exists( 'educore_log_activity' ) ) {
					educore_log_activity( 'Saved daily attendance for ' . $saved_count . ' students on ' . $attendance_date );
				}
			}
		}

		$notice_banner_html = '<div class="ifs-educore-alert-success"><span class="dashicons dashicons-yes-alt"></span> ' . sprintf(
			/* translators: %d: Number of students whose attendance records were updated */
			esc_html__( 'Attendance records successfully updated for %d students.', 'ifsedu-school-management' ),
			absint( $saved_count )
		) . '</div>';
	}
	?>

	<div class="ifs-educore-attendance-daily-root" 
		 data-units-map="<?php echo esc_attr( wp_json_encode( ! empty( $all_units ) ? $all_units : array() ) ); ?>" 
		 data-filter-section="<?php echo esc_attr( $filter_section ); ?>" 
		 data-filter-student="<?php echo esc_attr( $filter_student ); ?>">

		<?php echo $notice_banner_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

		<!-- Daily Filter Controls Bento Card -->
		<div class="ifs-educore-bento-card no-print">
			<form method="GET" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="ifs-educore-filter-grid">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="attendance">
				<input type="hidden" name="sub" value="daily">

				<div class="ifs-educore-filter-node">
					<label class="ifs-educore-filter-label"><?php esc_html_e( 'Select Target Date', 'ifsedu-school-management' ); ?> *</label>
					<input type="date" name="attendance_date" class="ifs-educore-input" value="<?php echo esc_attr( $filter_date ); ?>" max="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
				</div>

				<div class="ifs-educore-filter-node">
					<label class="ifs-educore-filter-label">
						<?php esc_html_e( 'Academic Class', 'ifsedu-school-management' ); ?> *
						<?php if ( ! $is_admin ) : ?>
							<span class="ifs-educore-filter-sublabel">(<?php esc_html_e( 'Assigned Only', 'ifsedu-school-management' ); ?>)</span>
						<?php endif; ?>
					</label>
					<select name="class_name" id="educore_attendance_class_select" class="ifs-educore-select" required>
						<option value=""><?php esc_html_e( '-- Select Class --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $classes as $cls ) : ?>
							<option value="<?php echo esc_attr( $cls ); ?>" <?php selected( $filter_class, $cls ); ?>><?php echo esc_html( $cls ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="ifs-educore-filter-node">
					<label class="ifs-educore-filter-label">
						<?php esc_html_e( 'Section', 'ifsedu-school-management' ); ?>
						<?php if ( ! $is_admin ) : ?>
							<span class="ifs-educore-filter-sublabel">(<?php esc_html_e( 'Assigned', 'ifsedu-school-management' ); ?>)</span>
						<?php endif; ?>
					</label>
					<select name="section_name" id="educore_attendance_section_select" class="ifs-educore-select">
						<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
					</select>
				</div>

				<div class="ifs-educore-filter-node-wide">
					<label class="ifs-educore-filter-label"><?php esc_html_e( 'Student (Optional)', 'ifsedu-school-management' ); ?></label>
					<select name="filter_student" id="educore_attendance_student_select" class="ifs-educore-select">
						<option value=""><?php esc_html_e( '-- All Students --', 'ifsedu-school-management' ); ?></option>
					</select>
				</div>

				<div>
					<button type="submit" class="ifs-educore-btn-load"><?php esc_html_e( 'Load Students', 'ifsedu-school-management' ); ?></button>
				</div>
			</form>
		</div>

		<?php
		if ( ! empty( $filter_class ) ) {
			if ( ! $is_admin && ! in_array( $filter_class, $classes, true ) ) {
				echo '<div class="ifs-educore-alert-danger"><p style="margin:0;">' . esc_html__( 'You are not authorized to mark attendance for this class.', 'ifsedu-school-management' ) . '</p></div>';
				return;
			}

			$query_sql = "SELECT id, student_id, full_name, roll_no FROM `{$wpdb->prefix}sms_students` WHERE status = 'Active' AND class_name = %s";
			$sql_args  = array( $filter_class );

			if ( ! empty( $filter_section ) ) {
				$query_sql .= ' AND section_name = %s';
				$sql_args[] = $filter_section;
			} elseif ( ! $is_admin && ! empty( $teacher_assigned_sections ) ) {
				$sec_placeholders = implode( ',', array_fill( 0, count( $teacher_assigned_sections ), '%s' ) );
				$query_sql       .= " AND section_name IN ($sec_placeholders)";
				$sql_args         = array_merge( $sql_args, $teacher_assigned_sections );
			}

			if ( 0 < $filter_student ) {
				$query_sql .= ' AND id = %d';
				$sql_args[] = $filter_student;
			}

			$query_sql .= ' ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$students = $wpdb->get_results( $wpdb->prepare( $query_sql, $sql_args ) );
			// phpcs:enable

			if ( $students ) {
				$student_ids  = array_map( 'absint', wp_list_pluck( $students, 'id' ) );
				$placeholders = implode( ',', array_fill( 0, count( $student_ids ), '%d' ) );
				$att_params   = array_merge( array( $filter_date ), $student_ids );

				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$loaded_attendance_states = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT student_id, status FROM `{$wpdb->prefix}sms_attendance` WHERE attendance_date = %s AND student_id IN ($placeholders)",
						$att_params
					),
					OBJECT_K
				);
				// phpcs:enable

				$att_timestamp      = strtotime( $filter_date );
				$att_date_formatted = $att_timestamp ? date_i18n( 'd F, Y', $att_timestamp ) : '—';
				?>
				<div class="ifs-educore-bento-card" style="padding:0; overflow:hidden;">

					<div class="ifs-educore-roster-meta-bar">
						<div class="ifs-educore-roster-title">
							<h4 class="ifs-educore-roster-title-main"><?php esc_html_e( 'Mark Attendance:', 'ifsedu-school-management' ); ?> <span class="ifs-educore-roster-class-highlight"><?php echo esc_html( $filter_class . ( $filter_section ? ' (' . $filter_section . ')' : '' ) ); ?></span></h4>
							<small class="ifs-educore-roster-date-sub"><?php esc_html_e( 'Target Date:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $att_date_formatted ); ?></small>
						</div>

						<div class="ifs-educore-counter-cluster">
							<span class="ifs-educore-counter-badge-total"><?php esc_html_e( 'Total:', 'ifsedu-school-management' ); ?> <span id="cnt-total"><?php echo absint( count( $students ) ); ?></span></span>
							<span class="ifs-educore-counter-badge-present"><?php esc_html_e( 'Present:', 'ifsedu-school-management' ); ?> <span id="cnt-present">0</span></span>
							<span class="ifs-educore-counter-badge-absent"><?php esc_html_e( 'Absent:', 'ifsedu-school-management' ); ?> <span id="cnt-absent">0</span></span>
							<span class="ifs-educore-counter-badge-late"><?php esc_html_e( 'Late:', 'ifsedu-school-management' ); ?> <span id="cnt-late">0</span></span>
						</div>
					</div>

					<div class="ifs-educore-bulk-automation-row no-print">
						<div class="ifs-educore-bulk-label">
							<span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( 'Bulk Operations:', 'ifsedu-school-management' ); ?>
						</div>
						<div class="ifs-educore-bulk-buttons-group">
							<button type="button" class="ifs-educore-bulk-btn ifs-educore-bulk-btn-present" data-target-status="Present"><?php esc_html_e( 'Set All Present', 'ifsedu-school-management' ); ?></button>
							<button type="button" class="ifs-educore-bulk-btn ifs-educore-bulk-btn-absent" data-target-status="Absent"><?php esc_html_e( 'Set All Absent', 'ifsedu-school-management' ); ?></button>
							<button type="button" class="ifs-educore-bulk-btn ifs-educore-bulk-btn-late" data-target-status="Late"><?php esc_html_e( 'Set All Late', 'ifsedu-school-management' ); ?></button>
						</div>
					</div>

					<form method="POST" action="" id="educoreAttendanceSubmitEngine">
						<?php wp_nonce_field( 'save_attendance_action', 'educore_attendance_nonce' ); ?>
						<input type="hidden" name="attendance_date" value="<?php echo esc_attr( $filter_date ); ?>">

						<div style="overflow-x:auto;">
							<table class="ifs-educore-attendance-table">
								<thead>
									<tr>
										<th style="width: 12%;"><?php esc_html_e( 'Roll No', 'ifsedu-school-management' ); ?></th>
										<th style="width: 18%;"><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></th>
										<th style="width: 35%;"><?php esc_html_e( 'Student Name', 'ifsedu-school-management' ); ?></th>
										<th style="width: 35%; text-align:center;"><?php esc_html_e( 'Attendance Status', 'ifsedu-school-management' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									foreach ( $students as $student ) :
										$student_internal_id = absint( $student->id );
										$current_status      = isset( $loaded_attendance_states[ $student_internal_id ] ) ? $loaded_attendance_states[ $student_internal_id ]->status : 'Present';
										?>
									<tr class="student-attendance-row">
										<td><strong class="ifs-educore-roll-strong"># <?php echo esc_html( $student->roll_no ); ?></strong></td>
										<td><code class="ifs-educore-student-id-code"><?php echo esc_html( strtoupper( (string) $student->student_id ) ); ?></code></td>
										<td><span class="ifs-educore-student-name-text"><?php echo esc_html( $student->full_name ); ?></span></td>
										<td style="text-align:center;">
											<div class="att-segmented-group">
												<input type="radio" class="att-radio-input status-radio-node" name="attendance[<?php echo esc_attr( $student_internal_id ); ?>]" id="stu_pres_<?php echo esc_attr( $student_internal_id ); ?>" value="Present" <?php checked( $current_status, 'Present' ); ?>>
												<label class="att-status-pill" for="stu_pres_<?php echo esc_attr( $student_internal_id ); ?>">
													<span class="dashicons dashicons-yes-alt"></span>
													<?php esc_html_e( 'Present', 'ifsedu-school-management' ); ?>
												</label>

												<input type="radio" class="att-radio-input status-radio-node" name="attendance[<?php echo esc_attr( $student_internal_id ); ?>]" id="stu_abs_<?php echo esc_attr( $student_internal_id ); ?>" value="Absent" <?php checked( $current_status, 'Absent' ); ?>>
												<label class="att-status-pill" for="stu_abs_<?php echo esc_attr( $student_internal_id ); ?>">
													<span class="dashicons dashicons-dismiss"></span>
													<?php esc_html_e( 'Absent', 'ifsedu-school-management' ); ?>
												</label>

												<input type="radio" class="att-radio-input status-radio-node" name="attendance[<?php echo esc_attr( $student_internal_id ); ?>]" id="stu_late_<?php echo esc_attr( $student_internal_id ); ?>" value="Late" <?php checked( $current_status, 'Late' ); ?>>
												<label class="att-status-pill" for="stu_late_<?php echo esc_attr( $student_internal_id ); ?>">
													<span class="dashicons dashicons-clock"></span>
													<?php esc_html_e( 'Late', 'ifsedu-school-management' ); ?>
												</label>
											</div>
										</td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<div class="ifs-educore-submit-bar">
							<button type="submit" name="educore_save_attendance" class="ifs-educore-btn-save-att">
								<span class="dashicons dashicons-saved" style="margin-top:2px;"></span> <?php esc_html_e( 'Save Attendance Data', 'ifsedu-school-management' ); ?>
							</button>
						</div>
					</form>
				</div>
				<?php
			} else {
				echo '<div class="ifs-educore-alert-warning"><span class="dashicons dashicons-warning" style="font-size:24px; width:24px; height:24px; margin-bottom:10px; display:block; margin:0 auto;"></span><p style="margin:0;">' . esc_html__( 'No active students found matching current filters.', 'ifsedu-school-management' ) . '</p></div>';
			}
		} else {
			echo '<div class="ifs-educore-alert-info"><span class="dashicons dashicons-info" style="font-size:24px; width:24px; height:24px; margin-bottom:10px; display:block; margin:0 auto;"></span><p style="margin:0;">' . esc_html__( 'Select a Target Date and Academic Class above to load the attendance workspace.', 'ifsedu-school-management' ) . '</p></div>';
		}
		?>
	</div>
	<?php
}