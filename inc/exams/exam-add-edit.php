<?php
/**
 * Add / Edit Examination Scheme View & Controller
 * File: inc/exams/exam-add-edit.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensure `sms_exams` table has term weightage & contribution columns safely.
 *
 * @param string $table_exams Exams table name.
 */
function educore_exam_ensure_weightage_columns( $table_exams ) {
	if ( '1' === get_option( 'educore_exam_weightage_cols_ready', '0' ) ) {
		return;
	}

	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$col_w = $wpdb->get_results( $wpdb->prepare( "SHOW COLUMNS FROM `{$table_exams}` LIKE %s", 'weightage_pct' ) );
	if ( empty( $col_w ) ) {
		$wpdb->query( "ALTER TABLE `{$table_exams}` ADD COLUMN weightage_pct DECIMAL(5,2) DEFAULT 100.00 NOT NULL AFTER fee_clear_month" );
	}
	$col_c = $wpdb->get_results( $wpdb->prepare( "SHOW COLUMNS FROM `{$table_exams}` LIKE %s", 'enable_term_contrib' ) );
	if ( empty( $col_c ) ) {
		$wpdb->query( "ALTER TABLE `{$table_exams}` ADD COLUMN enable_term_contrib VARCHAR(10) DEFAULT 'no' NOT NULL AFTER weightage_pct" );
	}
	$col_j = $wpdb->get_results( $wpdb->prepare( "SHOW COLUMNS FROM `{$table_exams}` LIKE %s", 'term_weights_json' ) );
	if ( empty( $col_j ) ) {
		$wpdb->query( "ALTER TABLE `{$table_exams}` ADD COLUMN term_weights_json LONGTEXT DEFAULT NULL AFTER enable_term_contrib" );
	}
	// phpcs:enable

	update_option( 'educore_exam_weightage_cols_ready', '1' );
}

/**
 * Render Add/Edit Examination Scheme View & Handle Form Submission
 */
function educore_exam_add_edit_view() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die(
			esc_html__( 'You do not have sufficient permissions to configure examinations.', 'ifsedu-school-management' ),
			403
		);
	}

	global $wpdb;

	$table_exams    = $wpdb->prefix . 'sms_exams';
	$table_units    = $wpdb->prefix . 'sms_academic_units';
	$table_subjects = $wpdb->prefix . 'sms_subjects';

	if ( function_exists( 'educore_get_table_name' ) ) {
		$tbl_ex = educore_get_table_name( 'exams' );
		if ( ! empty( $tbl_ex ) ) {
			$table_exams = $tbl_ex;
		}
		$tbl_un = educore_get_table_name( 'academic_units' );
		if ( ! empty( $tbl_un ) ) {
			$table_units = $tbl_un;
		}
		$tbl_sb = educore_get_table_name( 'subjects' );
		if ( ! empty( $tbl_sb ) ) {
			$table_subjects = $tbl_sb;
		}
	}

	educore_exam_ensure_weightage_columns( $table_exams );

	$list_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'exams',
			'sub'  => 'list',
		),
		admin_url( 'admin.php' )
	);

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$get_action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$get_id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	// phpcs:enable

	$is_edit   = ( 'edit' === $get_action && $get_id > 0 );
	$edit_exam = null;

	$edit_exam_title     = '';
	$edit_exam_year      = current_time( 'Y' );
	$selected_classes    = array();
	$selected_subjects   = array();
	$att_start_default   = gmdate( 'Y-01-01' );
	$att_end_default     = current_time( 'Y-m-d' );
	$min_att_pct         = 75.00;
	$total_work_days     = 0;
	$include_att         = 'yes';
	$fee_clear_month     = '';
	$weightage_pct       = 100.00;
	$enable_term_contrib = 'no';
	$term_weights_saved  = array();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$all_existing_exams = $wpdb->get_results( "SELECT id, exam_name FROM `{$table_exams}` ORDER BY id DESC LIMIT 200" );

	if ( $is_edit ) {
		$edit_exam = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM `{$table_exams}` WHERE id = %d LIMIT 1",
				$get_id
			)
		);

		if ( $edit_exam ) {
			$parts = explode( ' - ', (string) $edit_exam->exam_name );
			if ( count( $parts ) > 1 && is_numeric( end( $parts ) ) ) {
				$edit_exam_year  = (string) array_pop( $parts );
				$edit_exam_title = implode( ' - ', $parts );
			} else {
				$edit_exam_title = (string) $edit_exam->exam_name;
			}

			if ( ! empty( $edit_exam->class_name ) ) {
				$selected_classes = array_map( 'trim', explode( ',', (string) $edit_exam->class_name ) );
			}

			if ( ! empty( $edit_exam->subject_ids ) ) {
				$decoded_sub       = json_decode( (string) $edit_exam->subject_ids, true );
				$selected_subjects = is_array( $decoded_sub ) ? $decoded_sub : array();
			}

			$att_start_default   = ! empty( $edit_exam->att_start_date ) ? (string) $edit_exam->att_start_date : (string) $edit_exam->start_date;
			$att_end_default     = ! empty( $edit_exam->att_end_date ) ? (string) $edit_exam->att_end_date : (string) $edit_exam->end_date;
			$min_att_pct         = isset( $edit_exam->min_attendance_pct ) ? (float) $edit_exam->min_attendance_pct : 75.00;
			$total_work_days     = isset( $edit_exam->total_working_days ) ? absint( $edit_exam->total_working_days ) : 0;
			$include_att         = isset( $edit_exam->include_attendance ) ? (string) $edit_exam->include_attendance : 'yes';
			$fee_clear_month     = isset( $edit_exam->fee_clear_month ) ? (string) $edit_exam->fee_clear_month : '';
			$weightage_pct       = isset( $edit_exam->weightage_pct ) ? (float) $edit_exam->weightage_pct : 100.00;
			$enable_term_contrib = isset( $edit_exam->enable_term_contrib ) ? (string) $edit_exam->enable_term_contrib : 'no';

			if ( ! empty( $edit_exam->term_weights_json ) ) {
				$decoded_tw         = json_decode( (string) $edit_exam->term_weights_json, true );
				$term_weights_saved = is_array( $decoded_tw ) ? $decoded_tw : array();
			}
		} else {
			$is_edit = false;
		}
	}
	// phpcs:enable

	// Handle Save / Update Form Submission.
	$req_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

	if ( 'POST' === $req_method && isset( $_POST['educore_exam_action'] ) && 'save_exam' === $_POST['educore_exam_action'] ) {
		$nonce = isset( $_POST['ifs_educore_exam_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ifs_educore_exam_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'save_exam_action' ) ) {
			wp_die(
				esc_html__( 'Security verification failed. Please refresh the page and try again.', 'ifsedu-school-management' ),
				403
			);
		}

		$exam_id_input    = isset( $_POST['exam_id'] ) ? absint( wp_unslash( $_POST['exam_id'] ) ) : 0;
		$exam_title_input = isset( $_POST['exam_title'] ) ? sanitize_text_field( wp_unslash( $_POST['exam_title'] ) ) : '';
		$exam_year_input  = isset( $_POST['exam_year'] ) ? sanitize_text_field( wp_unslash( $_POST['exam_year'] ) ) : current_time( 'Y' );
		$full_exam_name   = ! empty( $exam_year_input ) ? $exam_title_input . ' - ' . $exam_year_input : $exam_title_input;

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$class_names_input = ( isset( $_POST['class_name'] ) && is_array( $_POST['class_name'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['class_name'] ) ) : array();
		$class_name        = ! empty( $class_names_input ) ? implode( ', ', $class_names_input ) : '';

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_subjects_input = ( isset( $_POST['exam_subjects'] ) && is_array( $_POST['exam_subjects'] ) ) ? wp_unslash( $_POST['exam_subjects'] ) : array();
		$sanitized_subjects = array();
		foreach ( $raw_subjects_input as $cls_key => $sub_ids ) {
			if ( is_array( $sub_ids ) ) {
				$sanitized_subjects[ sanitize_text_field( (string) $cls_key ) ] = array_map( 'absint', $sub_ids );
			}
		}
		$subject_ids_json = wp_json_encode( $sanitized_subjects );

		$start_date = ! empty( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : current_time( 'Y-m-d' );
		$end_date   = ! empty( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : current_time( 'Y-m-d' );

		$raw_att_start = ! empty( $_POST['att_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['att_start_date'] ) ) : $start_date;
		$raw_att_end   = ! empty( $_POST['att_end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['att_end_date'] ) ) : $end_date;

		$att_start_date = ( false !== strpos( $raw_att_start, '/' ) ) ? gmdate( 'Y-m-d', strtotime( str_replace( '/', '-', $raw_att_start ) ) ) : $raw_att_start;
		$att_end_date   = ( false !== strpos( $raw_att_end, '/' ) ) ? gmdate( 'Y-m-d', strtotime( str_replace( '/', '-', $raw_att_end ) ) ) : $raw_att_end;

		$min_att_pct         = isset( $_POST['min_attendance_pct'] ) ? (float) wp_unslash( $_POST['min_attendance_pct'] ) : 75.00;
		$include_att         = isset( $_POST['include_attendance'] ) ? 'yes' : 'no';
		$fee_clear_month     = isset( $_POST['fee_clear_month'] ) ? sanitize_text_field( wp_unslash( $_POST['fee_clear_month'] ) ) : '';
		$weightage_pct       = isset( $_POST['weightage_pct'] ) ? (float) wp_unslash( $_POST['weightage_pct'] ) : 100.00;
		$enable_term_contrib = isset( $_POST['enable_term_contrib'] ) ? 'yes' : 'no';
		$status              = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'Upcoming';

		// Support both parallel arrays (term_exam_ids[] / term_percentages[]) and legacy nested array format.
		$sanitized_term_weights = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_term_ids  = ( isset( $_POST['term_exam_ids'] ) && is_array( $_POST['term_exam_ids'] ) ) ? array_map( 'absint', wp_unslash( $_POST['term_exam_ids'] ) ) : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_term_pcts = ( isset( $_POST['term_percentages'] ) && is_array( $_POST['term_percentages'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['term_percentages'] ) ) : array();

		if ( ! empty( $raw_term_ids ) ) {
			foreach ( $raw_term_ids as $idx => $t_id ) {
				$t_pct = isset( $raw_term_pcts[ $idx ] ) ? (float) $raw_term_pcts[ $idx ] : 0.00;
				if ( $t_id > 0 && $t_pct > 0 ) {
					$sanitized_term_weights[ $t_id ] = $t_pct;
				}
			}
		} elseif ( isset( $_POST['term_weights'] ) && is_array( $_POST['term_weights'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_term_weights = wp_unslash( $_POST['term_weights'] );
			$collected_ids    = array();
			$collected_pcts   = array();
			foreach ( $raw_term_weights as $tw_item ) {
				if ( isset( $tw_item['exam_id'] ) && isset( $tw_item['percentage'] ) ) {
					$t_id  = absint( $tw_item['exam_id'] );
					$t_pct = floatval( $tw_item['percentage'] );
					if ( $t_id > 0 && $t_pct > 0 ) {
						$sanitized_term_weights[ $t_id ] = $t_pct;
					}
				} elseif ( isset( $tw_item['exam_id'] ) ) {
					$collected_ids[] = absint( $tw_item['exam_id'] );
				} elseif ( isset( $tw_item['percentage'] ) ) {
					$collected_pcts[] = floatval( $tw_item['percentage'] );
				}
			}
			if ( ! empty( $collected_ids ) ) {
				foreach ( $collected_ids as $idx => $t_id ) {
					$t_pct = $collected_pcts[ $idx ] ?? 0.00;
					if ( $t_id > 0 && $t_pct > 0 ) {
						$sanitized_term_weights[ $t_id ] = $t_pct;
					}
				}
			}
		}
		$term_weights_json = wp_json_encode( $sanitized_term_weights );

		$total_working_days = 0;
		if ( 'yes' === $include_att && ! empty( $att_start_date ) && ! empty( $att_end_date ) ) {
			try {
				$begin    = new DateTime( $att_start_date );
				$end      = new DateTime( $att_end_date );
				$end->modify( '+1 day' );
				$interval = new DateInterval( 'P1D' );
				$period   = new DatePeriod( $begin, $interval, $end );

				$calculated_days = 0;
				foreach ( $period as $dt ) {
					if ( '5' !== $dt->format( 'N' ) ) {
						$calculated_days++;
					}
				}
				$total_working_days = max( 1, $calculated_days );
			} catch ( Exception $e ) {
				$total_working_days = 1;
			}
		}

		$data   = array(
			'exam_name'           => $full_exam_name,
			'class_name'          => $class_name,
			'subject_ids'         => $subject_ids_json,
			'start_date'          => $start_date,
			'end_date'            => $end_date,
			'att_start_date'      => $att_start_date,
			'att_end_date'        => $att_end_date,
			'min_attendance_pct'  => $min_att_pct,
			'total_working_days'  => $total_working_days,
			'include_attendance'  => $include_att,
			'fee_clear_month'     => $fee_clear_month,
			'weightage_pct'       => $weightage_pct,
			'enable_term_contrib' => $enable_term_contrib,
			'term_weights_json'   => $term_weights_json,
			'status'              => $status,
		);
		$format = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%d', '%s', '%s', '%f', '%s', '%s', '%s' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( $exam_id_input > 0 ) {
			$wpdb->update( $table_exams, $data, array( 'id' => $exam_id_input ), $format, array( '%d' ) );
			$target_id = $exam_id_input;

			if ( function_exists( 'educore_log_activity' ) ) {
				educore_log_activity(
					sprintf(
						/* translators: %s: Exam Name */
						__( 'Updated Examination Scheme: %s', 'ifsedu-school-management' ),
						$full_exam_name
					)
				);
			}
			$redirect_target = add_query_arg( array( 'status' => 'updated' ), $list_url );
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$format[]           = '%s';
			$wpdb->insert( $table_exams, $data, $format );
			$target_id = (int) $wpdb->insert_id;

			if ( function_exists( 'educore_log_activity' ) ) {
				educore_log_activity(
					sprintf(
						/* translators: %s: Exam Name */
						__( 'Created Examination Scheme: %s', 'ifsedu-school-management' ),
						$full_exam_name
					)
				);
			}
			$redirect_target = add_query_arg( array( 'status' => 'success' ), $list_url );
		}
		// phpcs:enable

		if ( defined( 'EDUCORE_CACHE_GROUP' ) ) {
			wp_cache_delete( 'educore_exam_scheme_' . $target_id, EDUCORE_CACHE_GROUP );
			wp_cache_delete( 'educore_admin_metrics_' . current_time( 'YmdH' ), EDUCORE_CACHE_GROUP );
		}

		if ( function_exists( 'educore_safe_redirect' ) ) {
			educore_safe_redirect( $redirect_target );
		} else {
			wp_safe_redirect( $redirect_target );
			exit;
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

	$all_subjects_raw = $wpdb->get_results(
		"SELECT s.id, s.subject_name, s.subject_code, u.class_name 
		 FROM `{$table_subjects}` s 
		 INNER JOIN `{$table_units}` u ON s.class_id = u.id 
		 ORDER BY u.sort_order ASC, s.subject_order ASC, s.subject_name ASC"
	);
	// phpcs:enable

	$class_list = array();
	if ( ! empty( $raw_classes_data ) && is_array( $raw_classes_data ) ) {
		foreach ( $raw_classes_data as $c_row ) {
			$c_name = trim( (string) $c_row->class_name );
			if ( ! empty( $c_name ) && ! in_array( $c_name, $class_list, true ) ) {
				$class_list[] = $c_name;
			}
		}
	}

	$class_subjects_map = array();
	if ( ! empty( $all_subjects_raw ) ) {
		foreach ( $all_subjects_raw as $sub_item ) {
			$cn = trim( (string) $sub_item->class_name );
			if ( ! isset( $class_subjects_map[ $cn ] ) ) {
				$class_subjects_map[ $cn ] = array();
			}
			$exists_sub = false;
			foreach ( $class_subjects_map[ $cn ] as $es ) {
				if ( $es['id'] === (int) $sub_item->id || 0 === strcasecmp( (string) $es['name'], (string) $sub_item->subject_name ) ) {
					$exists_sub = true;
					break;
				}
			}
			if ( ! $exists_sub ) {
				$class_subjects_map[ $cn ][] = array(
					'id'   => (int) $sub_item->id,
					'name' => (string) $sub_item->subject_name,
					'code' => (string) $sub_item->subject_code,
				);
			}
		}
	}

	$months_list = array(
		'January'   => __( 'January', 'ifsedu-school-management' ),
		'February'  => __( 'February', 'ifsedu-school-management' ),
		'March'     => __( 'March', 'ifsedu-school-management' ),
		'April'     => __( 'April', 'ifsedu-school-management' ),
		'May'       => __( 'May', 'ifsedu-school-management' ),
		'June'      => __( 'June', 'ifsedu-school-management' ),
		'July'      => __( 'July', 'ifsedu-school-management' ),
		'August'    => __( 'August', 'ifsedu-school-management' ),
		'September' => __( 'September', 'ifsedu-school-management' ),
		'October'   => __( 'October', 'ifsedu-school-management' ),
		'November'  => __( 'November', 'ifsedu-school-management' ),
		'December'  => __( 'December', 'ifsedu-school-management' ),
	);
	?>

	<div class="ifs-educore-exam-card">
		<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9; padding-bottom:16px; margin-bottom:24px;">
			<h3 style="margin:0; font-size:18px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
				<span class="dashicons dashicons-edit" style="color:#00523c;"></span>
				<?php echo $is_edit ? esc_html__( 'Edit Examination Scheme', 'ifsedu-school-management' ) : esc_html__( 'Create New Examination Scheme', 'ifsedu-school-management' ); ?>
			</h3>
			<a href="<?php echo esc_url( $list_url ); ?>" style="text-decoration:none; color:#475569; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:4px;">
				<span class="dashicons dashicons-arrow-left-alt"></span> <?php esc_html_e( 'Back to List', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<form method="POST" action="" id="educoreExamForm">
			<?php wp_nonce_field( 'save_exam_action', 'ifs_educore_exam_nonce' ); ?>
			<input type="hidden" name="educore_exam_action" value="save_exam">
			<input type="hidden" name="exam_id" value="<?php echo $is_edit ? absint( (int) $edit_exam->id ) : 0; ?>">

			<div style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap:16px;">
				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="exam_title">
						<?php esc_html_e( 'Exam Title', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
					</label>
					<input type="text" name="exam_title" id="exam_title" class="ifs-educore-input-field" placeholder="<?php esc_attr_e( 'e.g. First Term / Final Exam', 'ifsedu-school-management' ); ?>" value="<?php echo esc_attr( $edit_exam_title ); ?>" required>
				</div>
				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="exam_year">
						<?php esc_html_e( 'Academic Year', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
					</label>
					<input type="number" name="exam_year" id="exam_year" class="ifs-educore-input-field" min="2020" max="2099" value="<?php echo esc_attr( $edit_exam_year ); ?>" required>
				</div>
				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="weightage_pct">
						<?php esc_html_e( 'Current Exam Weight (%)', 'ifsedu-school-management' ); ?>
					</label>
					<input type="number" step="0.01" min="0" max="100" name="weightage_pct" id="weightage_pct" class="ifs-educore-input-field" value="<?php echo esc_attr( (string) $weightage_pct ); ?>" placeholder="100">
					<small style="color:#64748b; font-size:11px; display:block; margin-top:3px;"><?php esc_html_e( 'e.g. 80 for 80%', 'ifsedu-school-management' ); ?></small>
				</div>
			</div>

			<div class="ifs-term-contrib-card <?php echo ( 'yes' !== $enable_term_contrib ) ? 'is-disabled' : ''; ?>" id="termContribCard">
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #bfdbfe; padding-bottom:10px;">
					<div>
						<strong style="color:#1d4ed8; font-size:13.5px; text-transform:capitalize; display:flex; align-items:center; gap:6px;">
							<span class="dashicons dashicons-analytics"></span>
							<?php esc_html_e( 'Cumulative Term Mark Contribution (%)', 'ifsedu-school-management' ); ?>
						</strong>
					</div>
					<div>
						<label style="font-weight:700; font-size:13px; color:#1e40af; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
							<input type="checkbox" name="enable_term_contrib" id="enableTermContribCheckbox" value="yes" <?php checked( $enable_term_contrib, 'yes' ); ?> style="width:16px; height:16px; accent-color:#1d4ed8; cursor:pointer;">
							<?php esc_html_e( 'Enable Mark % Contribution from Previous Exams', 'ifsedu-school-management' ); ?>
						</label>
					</div>
				</div>

				<div id="termContribFieldsWrapper" style="display: <?php echo ( 'yes' === $enable_term_contrib ) ? 'block' : 'none'; ?>;">
					<small style="color:#475569; font-size:12px; display:block; margin-bottom:12px;">
						<?php esc_html_e( 'Configure how much percentage (%) marks from other exams contribute toward this final exam (e.g., 1st Term 10%, 2nd Term 10%).', 'ifsedu-school-management' ); ?>
					</small>

					<div id="termRepeaterContainer">
						<?php
						if ( ! empty( $term_weights_saved ) && is_array( $term_weights_saved ) ) {
							foreach ( $term_weights_saved as $s_ex_id => $s_pct ) {
								?>
								<div class="ifs-term-repeater-row">
									<select name="term_exam_ids[]" class="ifs-educore-select-field" style="flex:2;">
										<option value=""><?php esc_html_e( '-- Select Exam --', 'ifsedu-school-management' ); ?></option>
										<?php
										foreach ( $all_existing_exams as $ex_item ) :
											if ( $get_id && (int) $ex_item->id === (int) $get_id ) {
												continue;
											}
											?>
											<option value="<?php echo absint( $ex_item->id ); ?>" <?php selected( $s_ex_id, $ex_item->id ); ?>>
												<?php echo esc_html( $ex_item->exam_name ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<div style="flex:1; display:flex; align-items:center; gap:6px;">
										<input type="number" step="0.01" min="0" max="100" name="term_percentages[]" class="ifs-educore-input-field term-weight-input" value="<?php echo esc_attr( (string) $s_pct ); ?>" placeholder="10">
										<span style="font-weight:700; color:#475569;">%</span>
									</div>
									<button type="button" class="ifs-class-btn-toggle btn-remove-term-row" style="background:#fee2e2; color:#b91c1c; border-color:#fca5a5;">
										<span class="dashicons dashicons-trash" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span>
									</button>
								</div>
								<?php
							}
						}
						?>
					</div>

					<button type="button" id="btnAddTermRow" class="ifs-class-btn-toggle" style="margin-top:8px; background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;">
						<span class="dashicons dashicons-plus-alt2" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span>
						<?php esc_html_e( 'Add Exam Contribution', 'ifsedu-school-management' ); ?>
					</button>

					<div class="ifs-weight-validation-banner">
						<span><?php esc_html_e( 'Current Exam Calculated Weight (100% minus repeater):', 'ifsedu-school-management' ); ?></span>
						<span><strong id="displayCurrentExamWeight">100</strong>%</span>
					</div>
				</div>
			</div>

			<div class="ifs-educore-form-group">
				<label class="ifs-educore-form-label"><?php esc_html_e( 'Applicable Classes', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span></label>

				<div class="ifs-class-selector-panel">
					<div class="ifs-class-panel-toolbar">
						<input type="text" id="classSearchInput" class="ifs-class-search-input" placeholder="<?php esc_attr_e( 'Search class...', 'ifsedu-school-management' ); ?>" autocomplete="off">

						<div class="ifs-class-toolbar-actions">
							<span class="ifs-class-count-badge" id="selectedClassCountBadge">0 Selected</span>
							<button type="button" class="ifs-class-btn-toggle" id="btnToggleAllClasses"><?php esc_html_e( 'Select All', 'ifsedu-school-management' ); ?></button>
						</div>
					</div>

					<div class="ifs-class-grid" id="classGridContainer">
						<?php
						if ( ! empty( $class_list ) ) :
							foreach ( $class_list as $cls_name ) :
								$is_checked = in_array( $cls_name, $selected_classes, true );
								?>
							<label class="ifs-class-card <?php echo $is_checked ? 'is-active' : ''; ?>" data-class-text="<?php echo esc_attr( strtolower( $cls_name ) ); ?>">
								<input type="checkbox" name="class_name[]" value="<?php echo esc_attr( $cls_name ); ?>" class="cb-class" <?php checked( $is_checked ); ?>>
								<span class="ifs-class-name"><?php echo esc_html( $cls_name ); ?></span>
							</label>
								<?php
							endforeach;
						else :
							?>
							<div style="font-size:13px; color:#ef4444; padding: 12px; font-weight:700; grid-column: 1 / -1; text-align: center;">
								<?php esc_html_e( 'No classes configured yet in Academic Setup.', 'ifsedu-school-management' ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="ifs-educore-form-group">
				<label class="ifs-educore-form-label"><?php esc_html_e( 'Class-Wise Included Exam Subjects', 'ifsedu-school-management' ); ?></label>
				<small style="color:#64748b; font-size:12px; display:block; margin-top:-4px; margin-bottom:8px;">
					<?php esc_html_e( 'Select which specific subjects are evaluated in this exam for each chosen class.', 'ifsedu-school-management' ); ?>
				</small>

				<div class="ifs-subject-choice-wrapper" id="ifs_class_subjects_container">
					<?php
					if ( ! empty( $class_list ) ) :
						foreach ( $class_list as $cls_name ) :
							$cls_subs           = $class_subjects_map[ $cls_name ] ?? array();
							$saved_subs_for_cls = $selected_subjects[ $cls_name ] ?? array();
							$is_cls_active      = in_array( $cls_name, $selected_classes, true );
							?>
						<div class="ifs-class-subject-box" data-class-box="<?php echo esc_attr( $cls_name ); ?>" style="display: <?php echo $is_cls_active ? 'block' : 'none'; ?>;">
							<div class="ifs-class-subject-header">
								<strong style="color:#0f172a; font-size:13.5px;"><?php printf( esc_html__( 'Class: %s', 'ifsedu-school-management' ), esc_html( $cls_name ) ); ?></strong>
								<?php if ( ! empty( $cls_subs ) ) : ?>
									<button type="button" class="btn-toggle-class-subjects" data-class-target="<?php echo esc_attr( $cls_name ); ?>" style="background:none; border:none; color:#00523c; font-size:11.5px; font-weight:700; cursor:pointer;">
										<?php esc_html_e( 'Select All Subjects', 'ifsedu-school-management' ); ?>
									</button>
								<?php endif; ?>
							</div>

							<div class="ifs-subject-chips-grid">
								<?php
								if ( ! empty( $cls_subs ) ) :
									foreach ( $cls_subs as $s_item ) :
										$is_sub_checked = empty( $selected_subjects ) || in_array( $s_item['id'], $saved_subs_for_cls, true );
										?>
									<label class="ifs-subject-chip <?php echo $is_sub_checked ? 'is-active' : ''; ?>">
										<input type="checkbox" name="exam_subjects[<?php echo esc_attr( $cls_name ); ?>][]" value="<?php echo esc_attr( (string) $s_item['id'] ); ?>" class="cb-sub-choice" <?php checked( $is_sub_checked ); ?>>
										<span><?php echo esc_html( $s_item['name'] . ( ! empty( $s_item['code'] ) ? ' (' . $s_item['code'] . ')' : '' ) ); ?></span>
									</label>
										<?php
									endforeach;
								else :
									?>
									<span style="font-size:12px; color:#94a3b8; font-style:italic;">
										<?php esc_html_e( 'No subjects configured for this class yet in Academics -> Class Wise Subjects.', 'ifsedu-school-management' ); ?>
									</span>
								<?php endif; ?>
							</div>
						</div>
							<?php
						endforeach;
					endif;
					?>
				</div>
			</div>

			<div class="ifs-attendance-range-card <?php echo ( 'yes' !== $include_att ) ? 'is-disabled' : ''; ?>" id="attendanceSettingsCard">
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #bbf7d0; padding-bottom:10px;">
					<div>
						<strong style="color:#00523c; font-size:13.5px; text-transform:capitalize; display:flex; align-items:center; gap:6px;">
							<span class="dashicons dashicons-calendar-alt"></span>
							<?php esc_html_e( 'Attendance Percentage & Days Calculation', 'ifsedu-school-management' ); ?>
						</strong>
					</div>
					<div>
						<label style="font-weight:700; font-size:13px; color:#065f46; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
							<input type="checkbox" name="include_attendance" id="includeAttendanceCheckbox" value="yes" <?php checked( $include_att, 'yes' ); ?> style="width:16px; height:16px; accent-color:#00523c; cursor:pointer;">
							<?php esc_html_e( 'Calculate Attendance Percentage in Report Cards', 'ifsedu-school-management' ); ?>
						</label>
					</div>
				</div>

				<div id="attendanceFieldsWrapper" style="display: <?php echo ( 'yes' === $include_att ) ? 'block' : 'none'; ?>;">
					<small style="color:#475569; font-size:12px; display:block; margin-bottom:12px;">
						<?php esc_html_e( 'Specifies the working date range and minimum attendance quota. Total Working Days and Minimum Required Days are auto-calculated dynamically.', 'ifsedu-school-management' ); ?>
					</small>

					<div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:14px;">
						<div>
							<label class="ifs-educore-form-label" style="font-size:12px; color:#065f46;" for="att_start_date">
								<?php esc_html_e( 'Attendance Count Starts From', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
							</label>
							<input type="date" name="att_start_date" id="att_start_date" class="ifs-educore-input-field" value="<?php echo esc_attr( $att_start_default ); ?>">
						</div>

						<div>
							<label class="ifs-educore-form-label" style="font-size:12px; color:#065f46;" for="att_end_date">
								<?php esc_html_e( 'Attendance Count Ends On', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
							</label>
							<input type="date" name="att_end_date" id="att_end_date" class="ifs-educore-input-field" value="<?php echo esc_attr( $att_end_default ); ?>">
						</div>
					</div>

					<div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:16px; align-items: center;">
						<div>
							<label class="ifs-educore-form-label" style="font-size:12px; color:#065f46;" for="min_attendance_pct_input">
								<?php esc_html_e( 'Minimum Attendance Quota (%)', 'ifsedu-school-management' ); ?>
							</label>
							<input type="number" step="0.01" min="0" max="100" name="min_attendance_pct" id="min_attendance_pct_input" class="ifs-educore-input-field" value="<?php echo esc_attr( (string) $min_att_pct ); ?>" placeholder="75.00">
						</div>

						<div>
							<label class="ifs-educore-form-label" style="font-size:12px; color:#065f46;">
								<?php esc_html_e( 'Min. Days Required', 'ifsedu-school-management' ); ?>
							</label>
							<div style="background: #ffffff; border: 1.5px solid #bbf7d0; border-radius: 8px; height: 44px; display: flex; align-items: center; padding: 0 14px; font-weight: 800; color: #0284c7; font-size: 15px;">
								<span id="displayMinDaysRequired">0</span>&nbsp;<?php esc_html_e( 'Days', 'ifsedu-school-management' ); ?>
							</div>
						</div>

						<div>
							<label class="ifs-educore-form-label" style="font-size:12px; color:#065f46;">
								<?php esc_html_e( 'Total Working Days', 'ifsedu-school-management' ); ?>
							</label>
							<div style="background: #ffffff; border: 1.5px solid #bbf7d0; border-radius: 8px; height: 44px; display: flex; align-items: center; padding: 0 14px; font-weight: 800; color: #047857; font-size: 15px;">
								<span id="displayWorkingDaysCount">0</span>&nbsp;<?php esc_html_e( 'Days', 'ifsedu-school-management' ); ?>
							</div>
							<input type="hidden" name="total_working_days" id="total_working_days_hidden" value="<?php echo esc_attr( (string) $total_work_days ); ?>">
						</div>
					</div>
				</div>
			</div>

			<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:16px;">
				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="start_date">
						<?php esc_html_e( 'Exam Start Date', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
					</label>
					<input type="date" name="start_date" id="start_date" class="ifs-educore-input-field" value="<?php echo $is_edit ? esc_attr( (string) $edit_exam->start_date ) : esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
				</div>

				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="end_date">
						<?php esc_html_e( 'Exam End Date', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span>
					</label>
					<input type="date" name="end_date" id="end_date" class="ifs-educore-input-field" value="<?php echo $is_edit ? esc_attr( (string) $edit_exam->end_date ) : esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
				</div>

				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="fee_clear_month">
						<?php esc_html_e( 'Fees Clearance Month', 'ifsedu-school-management' ); ?>
					</label>
					<select name="fee_clear_month" id="fee_clear_month" class="ifs-educore-select-field">
						<option value=""><?php esc_html_e( '-- No Clearance Rule --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $months_list as $m_key => $m_label ) : ?>
							<option value="<?php echo esc_attr( $m_key ); ?>" <?php selected( $fee_clear_month, $m_key ); ?>>
								<?php printf( esc_html__( 'Up to %s', 'ifsedu-school-management' ), esc_html( $m_label ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div style="display:grid; grid-template-columns: 1fr; gap:16px; max-width: 300px;">
				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="status">
						<?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?>
					</label>
					<select name="status" id="status" class="ifs-educore-select-field">
						<option value="Upcoming" <?php selected( $is_edit ? (string) $edit_exam->status : '', 'Upcoming' ); ?>><?php esc_html_e( 'Upcoming', 'ifsedu-school-management' ); ?></option>
						<option value="Ongoing" <?php selected( $is_edit ? (string) $edit_exam->status : '', 'Ongoing' ); ?>><?php esc_html_e( 'Ongoing', 'ifsedu-school-management' ); ?></option>
						<option value="Completed" <?php selected( $is_edit ? (string) $edit_exam->status : '', 'Completed' ); ?>><?php esc_html_e( 'Completed', 'ifsedu-school-management' ); ?></option>
					</select>
				</div>
			</div>

			<div style="margin-top:24px; text-align:right;">
				<button type="submit" class="ifs-educore-btn-save">
					<span class="dashicons dashicons-saved"></span>
					<?php echo $is_edit ? esc_html__( 'Update Exam Scheme', 'ifsedu-school-management' ) : esc_html__( 'Save Exam Scheme', 'ifsedu-school-management' ); ?>
				</button>
			</div>
		</form>
	</div>

	<script type="text/template" id="termRowTemplate">
		<div class="ifs-term-repeater-row">
			<select name="term_exam_ids[]" class="ifs-educore-select-field" style="flex:2;">
				<option value=""><?php esc_html_e( '-- Select Exam --', 'ifsedu-school-management' ); ?></option>
				<?php
				foreach ( $all_existing_exams as $ex_item ) :
					if ( $get_id && (int) $ex_item->id === (int) $get_id ) {
						continue;
					}
					?>
					<option value="<?php echo absint( $ex_item->id ); ?>"><?php echo esc_html( $ex_item->exam_name ); ?></option>
				<?php endforeach; ?>
			</select>
			<div style="flex:1; display:flex; align-items:center; gap:6px;">
				<input type="number" step="0.01" min="0" max="100" name="term_percentages[]" class="ifs-educore-input-field term-weight-input" value="10" placeholder="10">
				<span style="font-weight:700; color:#475569;">%</span>
			</div>
			<button type="button" class="ifs-class-btn-toggle btn-remove-term-row" style="background:#fee2e2; color:#b91c1c; border-color:#fca5a5;">
				<span class="dashicons dashicons-trash" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span>
			</button>
		</div>
	</script>
	<?php
}