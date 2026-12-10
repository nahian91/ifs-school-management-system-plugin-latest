<?php
/**
 * Enterprise Bangladesh NCTB Standard Question Paper Generator & Bank Engine
 * File: inc/exams/exam-questions.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Helper: Check whether user can access Question Paper engine.
 */
function educore_qp_user_can_access() {
	if ( function_exists( 'educore_exams_user_can_access' ) ) {
		return educore_exams_user_can_access();
	}
	return current_user_can( 'manage_options' );
}

/**
 * Helper: Safe sanitization for question stems/options allowing basic math/text formatting.
 *
 * @param string $raw Raw input text.
 * @return string Sanitized text.
 */
function educore_qp_sanitize_question_text( $raw ) {
	$allowed = array(
		'b'      => array(),
		'strong' => array(),
		'i'      => array(),
		'em'     => array(),
		'u'      => array(),
		'sup'    => array(),
		'sub'    => array(),
		'br'     => array(),
	);
	return trim( wp_kses( (string) $raw, $allowed ) );
}

// --------------------------------------------------------------------------
// 1. AJAX HANDLERS
// --------------------------------------------------------------------------

add_action( 'wp_ajax_ifs_educore_get_subjects_for_qp', 'ifs_educore_get_subjects_for_qp_handler' );
/**
 * AJAX Handler: Auto-load subjects and marks setup for chosen Class
 */
function ifs_educore_get_subjects_for_qp_handler() {
	check_ajax_referer( 'ifs_educore_qp_ajax_nonce', 'security' );

	if ( ! educore_qp_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_subjects = $wpdb->prefix . 'sms_subjects';
	$table_units    = $wpdb->prefix . 'sms_academic_units';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$subjects = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT DISTINCT s.id, s.subject_name, s.subject_code, s.total_marks, s.cq_marks, s.mcq_marks 
			 FROM `{$table_subjects}` s 
			 INNER JOIN `{$table_units}` u ON s.class_id = u.id 
			 WHERE (u.class_name = %s OR u.class_name = %s) 
			 ORDER BY s.subject_order ASC, s.subject_name ASC",
			$class_name,
			$clean_class
		)
	);
	// phpcs:enable

	wp_send_json_success( is_array( $subjects ) ? $subjects : array() );
}

add_action( 'wp_ajax_ifs_educore_load_saved_question_paper', 'ifs_educore_load_saved_question_paper_handler' );
/**
 * AJAX Handler: Load full question data for editing/re-printing
 */
function ifs_educore_load_saved_question_paper_handler() {
	check_ajax_referer( 'ifs_educore_qp_ajax_nonce', 'security' );

	if ( ! educore_qp_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_questions = $wpdb->prefix . 'sms_exam_questions';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$paper_id = isset( $_POST['paper_id'] ) ? absint( wp_unslash( $_POST['paper_id'] ) ) : 0;
	// phpcs:enable

	if ( $paper_id <= 0 ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Invalid question paper reference.', 'ifsedu-school-management' ) ) );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$paper = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_questions}` WHERE id = %d LIMIT 1", $paper_id ) );
	// phpcs:enable

	if ( $paper ) {
		$paper->cq_data  = json_decode( (string) $paper->cq_data, true );
		$paper->mcq_data = json_decode( (string) $paper->mcq_data, true );
		wp_send_json_success( $paper );
	}

	wp_send_json_error( array( 'message' => esc_html__( 'Question paper not found.', 'ifsedu-school-management' ) ) );
}

// --------------------------------------------------------------------------
// 2. MAIN VIEW ENGINE
// --------------------------------------------------------------------------

/**
 * Render Question Paper Generator & Bank Engine View
 */
function educore_exam_questions_view() {
	global $wpdb;

	if ( ! educore_qp_user_can_access() ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ) );
	}

	$table_questions = $wpdb->prefix . 'sms_exam_questions';
	$table_exams     = $wpdb->prefix . 'sms_exams';
	$table_units     = $wpdb->prefix . 'sms_academic_units';

	// Auto-create questions table once if not exists.
	if ( '1' !== get_option( 'educore_exam_qp_table_ready', '0' ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$table_check = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_questions ) );
		if ( empty( $table_check ) ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql             = "CREATE TABLE `{$table_questions}` (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				exam_id bigint(20) unsigned NOT NULL,
				class_name varchar(100) NOT NULL,
				question_type varchar(20) DEFAULT 'CQ' NOT NULL,
				subject_name varchar(255) NOT NULL,
				subject_code varchar(50) DEFAULT '' NOT NULL,
				exam_duration varchar(100) NOT NULL,
				total_marks decimal(6,2) DEFAULT 70.00 NOT NULL,
				instructions text NOT NULL,
				cq_data longtext NOT NULL,
				mcq_data longtext NOT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
				PRIMARY KEY  (id),
				KEY exam_id_idx (exam_id),
				KEY class_name_idx (class_name)
			) {$charset_collate};";
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );
		}
		// phpcs:enable
		update_option( 'educore_exam_qp_table_ready', '1' );
	}

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	$notice_msg = '';

	if ( function_exists( 'wp_enqueue_media' ) ) {
		wp_enqueue_media();
	}

	// Handle Delete Action.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['action'] ) && 'delete_paper' === $_GET['action'] && isset( $_GET['id'] ) ) {
		$del_id = absint( $_GET['id'] );
		check_admin_referer( 'delete_question_paper_' . $del_id );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->delete( $table_questions, array( 'id' => $del_id ), array( '%d' ) );
		// phpcs:enable
		if ( function_exists( 'educore_log_activity' ) ) {
			/* translators: %d: Question Paper ID */
			educore_log_activity( sprintf( __( 'Deleted question paper ID: %d', 'ifsedu-school-management' ), $del_id ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'school_management_system', 'tab' => 'exams', 'sub' => 'questions', 'msg' => 'deleted' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	if ( isset( $_GET['msg'] ) && 'deleted' === $_GET['msg'] ) {
		$notice_msg = __( 'Question paper successfully removed.', 'ifsedu-school-management' );
	}
	// phpcs:enable

	// Handle Form Submission (Save & Update).
	$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' === $request_method && isset( $_POST['educore_save_question_paper'] ) ) {
		if ( isset( $_POST['ifs_educore_question_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ifs_educore_question_nonce'] ) ), 'save_question_paper_action' ) ) {

			$paper_id      = isset( $_POST['paper_id'] ) ? absint( $_POST['paper_id'] ) : 0;
			$exam_id       = isset( $_POST['exam_id'] ) ? absint( $_POST['exam_id'] ) : 0;
			$class_name    = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
			$question_type = isset( $_POST['question_type'] ) ? sanitize_text_field( wp_unslash( $_POST['question_type'] ) ) : 'CQ';
			$subject_name  = isset( $_POST['subject_name'] ) ? sanitize_text_field( wp_unslash( $_POST['subject_name'] ) ) : '';
			$subject_code  = isset( $_POST['subject_code'] ) ? sanitize_text_field( wp_unslash( $_POST['subject_code'] ) ) : '';
			$exam_duration = isset( $_POST['exam_duration'] ) ? sanitize_text_field( wp_unslash( $_POST['exam_duration'] ) ) : '২ ঘণ্টা ৩০ মিনিট';
			$total_marks   = isset( $_POST['total_marks'] ) ? floatval( wp_unslash( $_POST['total_marks'] ) ) : 70.00;
			$instructions  = isset( $_POST['instructions'] ) ? sanitize_textarea_field( wp_unslash( $_POST['instructions'] ) ) : '';

			$cq_sections = ( isset( $_POST['cq_section'] ) && is_array( $_POST['cq_section'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['cq_section'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$cq_stems    = ( isset( $_POST['cq_stem'] ) && is_array( $_POST['cq_stem'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['cq_stem'] ) ) : array();
			$cq_images   = ( isset( $_POST['cq_image_url'] ) && is_array( $_POST['cq_image_url'] ) ) ? array_map( 'esc_url_raw', wp_unslash( $_POST['cq_image_url'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$cq_a        = ( isset( $_POST['cq_a'] ) && is_array( $_POST['cq_a'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['cq_a'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$cq_b        = ( isset( $_POST['cq_b'] ) && is_array( $_POST['cq_b'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['cq_b'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$cq_c        = ( isset( $_POST['cq_c'] ) && is_array( $_POST['cq_c'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['cq_c'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$cq_d        = ( isset( $_POST['cq_d'] ) && is_array( $_POST['cq_d'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['cq_d'] ) ) : array();
			$cq_mark_a   = ( isset( $_POST['cq_mark_a'] ) && is_array( $_POST['cq_mark_a'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['cq_mark_a'] ) ) : array();
			$cq_mark_b   = ( isset( $_POST['cq_mark_b'] ) && is_array( $_POST['cq_mark_b'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['cq_mark_b'] ) ) : array();
			$cq_mark_c   = ( isset( $_POST['cq_mark_c'] ) && is_array( $_POST['cq_mark_c'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['cq_mark_c'] ) ) : array();
			$cq_mark_d   = ( isset( $_POST['cq_mark_d'] ) && is_array( $_POST['cq_mark_d'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['cq_mark_d'] ) ) : array();

			$cq_array = array();
			if ( 'CQ' === $question_type ) {
				foreach ( $cq_stems as $i => $stem ) {
					$img_url = isset( $cq_images[ $i ] ) ? $cq_images[ $i ] : '';
					if ( ! empty( trim( (string) $stem ) ) || ! empty( trim( (string) ( $cq_a[ $i ] ?? '' ) ) ) || ! empty( $img_url ) ) {
						$cq_array[] = array(
							'section' => isset( $cq_sections[ $i ] ) ? $cq_sections[ $i ] : '',
							'stem'    => $stem,
							'image'   => $img_url,
							'a'       => isset( $cq_a[ $i ] ) ? $cq_a[ $i ] : '',
							'b'       => isset( $cq_b[ $i ] ) ? $cq_b[ $i ] : '',
							'c'       => isset( $cq_c[ $i ] ) ? $cq_c[ $i ] : '',
							'd'       => isset( $cq_d[ $i ] ) ? $cq_d[ $i ] : '',
							'mark_a'  => isset( $cq_mark_a[ $i ] ) ? $cq_mark_a[ $i ] : 1,
							'mark_b'  => isset( $cq_mark_b[ $i ] ) ? $cq_mark_b[ $i ] : 2,
							'mark_c'  => isset( $cq_mark_c[ $i ] ) ? $cq_mark_c[ $i ] : 3,
							'mark_d'  => isset( $cq_mark_d[ $i ] ) ? $cq_mark_d[ $i ] : 4,
						);
					}
				}
			}

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mcq_q     = ( isset( $_POST['mcq_question'] ) && is_array( $_POST['mcq_question'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['mcq_question'] ) ) : array();
			$mcq_cols  = ( isset( $_POST['mcq_columns'] ) && is_array( $_POST['mcq_columns'] ) ) ? array_map( 'absint', wp_unslash( $_POST['mcq_columns'] ) ) : array();
			$mcq_marks = ( isset( $_POST['mcq_mark'] ) && is_array( $_POST['mcq_mark'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['mcq_mark'] ) ) : array();
			$mcq_ans   = ( isset( $_POST['mcq_answer'] ) && is_array( $_POST['mcq_answer'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['mcq_answer'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mcq_op1   = ( isset( $_POST['mcq_opt_1'] ) && is_array( $_POST['mcq_opt_1'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['mcq_opt_1'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mcq_op2   = ( isset( $_POST['mcq_opt_2'] ) && is_array( $_POST['mcq_opt_2'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['mcq_opt_2'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mcq_op3   = ( isset( $_POST['mcq_opt_3'] ) && is_array( $_POST['mcq_opt_3'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['mcq_opt_3'] ) ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mcq_op4   = ( isset( $_POST['mcq_opt_4'] ) && is_array( $_POST['mcq_opt_4'] ) ) ? array_map( 'educore_qp_sanitize_question_text', wp_unslash( $_POST['mcq_opt_4'] ) ) : array();

			$mcq_array = array();
			if ( 'MCQ' === $question_type ) {
				foreach ( $mcq_q as $i => $q_text ) {
					if ( ! empty( trim( (string) $q_text ) ) ) {
						$col_val = isset( $mcq_cols[ $i ] ) ? absint( $mcq_cols[ $i ] ) : 2;
						if ( ! in_array( $col_val, array( 1, 2, 4 ), true ) ) {
							$col_val = 2;
						}

						$mcq_array[] = array(
							'q'       => $q_text,
							'columns' => $col_val,
							'mark'    => isset( $mcq_marks[ $i ] ) ? $mcq_marks[ $i ] : 1,
							'ans'     => isset( $mcq_ans[ $i ] ) ? $mcq_ans[ $i ] : 'opt1',
							'opt1'    => isset( $mcq_op1[ $i ] ) ? $mcq_op1[ $i ] : '',
							'opt2'    => isset( $mcq_op2[ $i ] ) ? $mcq_op2[ $i ] : '',
							'opt3'    => isset( $mcq_op3[ $i ] ) ? $mcq_op3[ $i ] : '',
							'opt4'    => isset( $mcq_op4[ $i ] ) ? $mcq_op4[ $i ] : '',
						);
					}
				}
			}

			$data = array(
				'exam_id'       => $exam_id,
				'class_name'    => $class_name,
				'question_type' => $question_type,
				'subject_name'  => $subject_name,
				'subject_code'  => $subject_code,
				'exam_duration' => $exam_duration,
				'total_marks'   => $total_marks,
				'instructions'  => $instructions,
				'cq_data'       => wp_json_encode( $cq_array ),
				'mcq_data'      => wp_json_encode( $mcq_array ),
			);

			$formats = array( '%d', '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%s', '%s' );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			if ( $paper_id > 0 ) {
				$wpdb->update( $table_questions, $data, array( 'id' => $paper_id ), $formats, array( '%d' ) );
				$notice_msg = esc_html__( 'Question paper updated successfully.', 'ifsedu-school-management' );
			} else {
				$wpdb->insert( $table_questions, $data, $formats );
				$notice_msg = esc_html__( 'New question paper generated and archived.', 'ifsedu-school-management' );
			}
			// phpcs:enable
		}
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$exams = $wpdb->get_results( "SELECT id, exam_name FROM `{$table_exams}` ORDER BY id DESC LIMIT 200" );

	$raw_classes_data = $wpdb->get_results(
		"SELECT class_name, MIN(sort_order) as min_sort 
		 FROM `{$table_units}` 
		 WHERE class_name IS NOT NULL AND class_name != '' 
		 GROUP BY class_name 
		 ORDER BY min_sort ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC"
	);
	$classes          = array();
	if ( ! empty( $raw_classes_data ) ) {
		foreach ( $raw_classes_data as $cr ) {
			$classes[] = $cr->class_name;
		}
	}

	$saved_papers = $wpdb->get_results(
		"SELECT q.id, q.class_name, q.question_type, q.subject_name, q.subject_code, q.total_marks, q.created_at, e.exam_name 
		 FROM `{$table_questions}` q 
		 LEFT JOIN `{$table_exams}` e ON q.exam_id = e.id 
		 ORDER BY q.id DESC LIMIT 200"
	);
	// phpcs:enable

	$qp_nonce = wp_create_nonce( 'ifs_educore_qp_ajax_nonce' );
	?>

	<style>
		@media print {
			.ifs-educore-qp-split-layout,
			.ifs-educore-preview-sticky-wrapper {
				display: block !important;
				position: static !important;
				width: 100% !important;
				max-width: 100% !important;
				margin: 0 !important;
				padding: 0 !important;
			}
			.nctb-qp-paper {
				box-shadow: none !important;
				border: none !important;
				width: 100% !important;
				max-width: 100% !important;
				margin: 0 !important;
				padding: 0 !important;
			}
			.nctb-cq-item,
			.bd-mcq-item {
				page-break-inside: avoid;
				break-inside: avoid;
			}
		}
	</style>

	<div class="ifs-educore-qp-root" data-qp-nonce="<?php echo esc_attr( $qp_nonce ); ?>">

		<?php if ( ! empty( $notice_msg ) ) : ?>
			<div class="no-print" style="background:#ecfdf5; color:#065f46; border-left:4px solid #00523c; padding:12px 16px; border-radius:8px; font-weight:700; margin-bottom:18px;">
				<span class="dashicons dashicons-yes-alt" style="vertical-align:middle;"></span> <?php echo esc_html( $notice_msg ); ?>
			</div>
		<?php endif; ?>

		<!-- SAVED QUESTION REPOSITORY -->
		<div class="ifs-qp-repo-card no-print">
			<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
				<h4 style="margin:0; font-size:15.5px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:6px;">
					<span class="dashicons dashicons-database" style="color:#00523c;"></span>
					<?php esc_html_e( 'Institutional Question Paper Bank', 'ifsedu-school-management' ); ?>
				</h4>
				<span style="font-size:12px; font-weight:800; background:#f1f5f9; color:#475569; padding:4px 12px; border-radius:999px;">
					<?php echo count( $saved_papers ); ?> <?php esc_html_e( 'Question Papers Stored', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<div style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap:12px; margin-bottom:14px;">
				<input type="text" id="filter_keyword" class="ifs-educore-input" placeholder="<?php esc_attr_e( 'Search paper by subject or exam title...', 'ifsedu-school-management' ); ?>" style="height:36px; font-size:13px;">
				<select id="filter_class_search" class="ifs-educore-select" style="height:36px; font-size:13px;">
					<option value=""><?php esc_html_e( '-- All Classes --', 'ifsedu-school-management' ); ?></option>
					<?php foreach ( $classes as $c ) : ?>
						<option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="filter_type_search" class="ifs-educore-select" style="height:36px; font-size:13px;">
					<option value=""><?php esc_html_e( '-- All Formats --', 'ifsedu-school-management' ); ?></option>
					<option value="CQ"><?php esc_html_e( 'Creative (CQ)', 'ifsedu-school-management' ); ?></option>
					<option value="MCQ"><?php esc_html_e( 'Multiple Choice (MCQ)', 'ifsedu-school-management' ); ?></option>
				</select>
			</div>

			<div style="max-height: 190px; overflow-y:auto; border:1.5px solid #e2e8f0; border-radius:10px;">
				<table class="ifs-educore-table" id="savedPapersTable" style="width:100%; border-collapse:collapse; font-size:13px;">
					<thead>
						<tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0;">
							<th style="padding:8px 12px;"><?php esc_html_e( 'Exam Scheme', 'ifsedu-school-management' ); ?></th>
							<th style="padding:8px 12px;"><?php esc_html_e( 'Class', 'ifsedu-school-management' ); ?></th>
							<th style="padding:8px 12px;"><?php esc_html_e( 'Format', 'ifsedu-school-management' ); ?></th>
							<th style="padding:8px 12px;"><?php esc_html_e( 'Subject', 'ifsedu-school-management' ); ?></th>
							<th style="padding:8px 12px;"><?php esc_html_e( 'Marks', 'ifsedu-school-management' ); ?></th>
							<th style="padding:8px 12px; text-align:right;"><?php esc_html_e( 'Action', 'ifsedu-school-management' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						if ( ! empty( $saved_papers ) ) :
							foreach ( $saved_papers as $sp ) :
								$sp_id = absint( $sp->id );
								?>
							<tr data-class="<?php echo esc_attr( $sp->class_name ); ?>" data-type="<?php echo esc_attr( $sp->question_type ); ?>" data-text="<?php echo esc_attr( strtolower( (string) ( $sp->subject_name . ' ' . $sp->exam_name ) ) ); ?>" style="border-bottom:1px solid #f1f5f9;">
								<td style="padding:8px 12px;"><strong><?php echo esc_html( $sp->exam_name ); ?></strong></td>
								<td style="padding:8px 12px;"><?php echo esc_html( $sp->class_name ); ?></td>
								<td style="padding:8px 12px;"><span style="background:<?php echo 'CQ' === $sp->question_type ? '#eff6ff' : '#f0fdf4'; ?>; color:<?php echo 'CQ' === $sp->question_type ? '#1d4ed8' : '#047857'; ?>; font-weight:800; font-size:11px; padding:2px 6px; border-radius:4px;"><?php echo esc_html( $sp->question_type ); ?></span></td>
								<td style="padding:8px 12px;"><?php echo esc_html( $sp->subject_name . ( $sp->subject_code ? ' (' . $sp->subject_code . ')' : '' ) ); ?></td>
								<td style="padding:8px 12px; font-weight:700;"><?php echo esc_html( floatval( $sp->total_marks ) ); ?></td>
								<td style="padding:8px 12px; text-align:right;">
									<button type="button" class="btn-load-paper" data-id="<?php echo esc_attr( $sp_id ); ?>" style="background:#00523c; color:#fff; border:none; padding:4px 10px; border-radius:5px; font-size:12px; font-weight:700; cursor:pointer;">
										<span class="dashicons dashicons-edit" style="font-size:12px; width:12px; height:12px;"></span> <?php esc_html_e( 'Load', 'ifsedu-school-management' ); ?>
									</button>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=school_management_system&tab=exams&sub=questions&action=delete_paper&id=' . $sp_id ), 'delete_question_paper_' . $sp_id ) ); ?>" 
									   style="color:#dc2626; text-decoration:none; padding:3px 6px; margin-left:4px;"
									   onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this question paper?', 'ifsedu-school-management' ) ); ?>');">
										<span class="dashicons dashicons-trash" style="font-size:14px; width:14px; height:14px;"></span>
									</a>
								</td>
							</tr>
								<?php
							endforeach;
						else :
							?>
							<tr><td colspan="6" style="text-align:center; color:#94a3b8; padding:20px;"><?php esc_html_e( 'No saved question papers in the repository.', 'ifsedu-school-management' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="ifs-educore-qp-split-layout">

			<!-- LEFT PANEL: QUESTION BUILDER FORM -->
			<div class="ifs-qp-builder-card no-print">
				<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
					<h3 style="margin:0; color:#0f172a; font-size:16px; font-weight:800; display:flex; align-items:center; gap:6px;">
						<span class="dashicons dashicons-welcome-write-blog" style="color:#00523c;"></span>
						<?php esc_html_e( 'Question Paper Designer', 'ifsedu-school-management' ); ?>
					</h3>
					<button type="button" id="btnResetForm" style="background:#f1f5f9; border:1px solid #cbd5e1; color:#475569; padding:5px 12px; border-radius:6px; font-weight:700; font-size:12px; cursor:pointer;">
						<span class="dashicons dashicons-plus-alt" style="font-size:13px; width:13px; height:13px;"></span> <?php esc_html_e( 'New Draft', 'ifsedu-school-management' ); ?>
					</button>
				</div>

				<form method="POST" action="" id="dptQuestionForm">
					<?php wp_nonce_field( 'save_question_paper_action', 'ifs_educore_question_nonce' ); ?>
					<input type="hidden" name="paper_id" id="inp_paper_id" value="0">

					<div class="ifs-segmented-ctrl">
						<div class="ifs-segmented-opt is-active" id="opt_type_cq" data-type="CQ">
							<span class="dashicons dashicons-media-document"></span>
							<?php esc_html_e( 'Creative (CQ / সৃজনশীল)', 'ifsedu-school-management' ); ?>
						</div>
						<div class="ifs-segmented-opt" id="opt_type_mcq" data-type="MCQ">
							<span class="dashicons dashicons-editor-ol"></span>
							<?php esc_html_e( 'Objective (MCQ / নৈর্ব্যক্তিক)', 'ifsedu-school-management' ); ?>
						</div>
					</div>
					<input type="hidden" name="question_type" id="inp_question_type" value="CQ">

					<div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
						<div>
							<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Target Exam', 'ifsedu-school-management' ); ?> *</label>
							<select name="exam_id" id="inp_exam_id" class="ifs-educore-select" style="width:100%; height:38px;" required>
								<?php foreach ( $exams as $ex ) : ?>
									<option value="<?php echo absint( $ex->id ); ?>"><?php echo esc_html( $ex->exam_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div>
							<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Academic Class', 'ifsedu-school-management' ); ?> *</label>
							<select name="class_name" id="inp_class_name" class="ifs-educore-select" style="width:100%; height:38px;" required>
								<option value=""><?php esc_html_e( '-- Select Class --', 'ifsedu-school-management' ); ?></option>
								<?php foreach ( $classes as $c ) : ?>
									<option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div style="display:grid; grid-template-columns:2fr 1fr; gap:12px; margin-bottom:12px;">
						<div>
							<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Subject', 'ifsedu-school-management' ); ?> *</label>
							<select name="subject_dropdown" id="inp_subject_dropdown" class="ifs-educore-select" style="width:100%; height:38px;">
								<option value=""><?php esc_html_e( '-- Select Class First --', 'ifsedu-school-management' ); ?></option>
							</select>
							<input type="hidden" name="subject_name" id="inp_subject_name" value="">
						</div>

						<div>
							<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Subject Code', 'ifsedu-school-management' ); ?></label>
							<input type="text" name="subject_code" id="inp_subject_code" class="ifs-educore-input" style="width:100%; height:38px;" placeholder="১০১">
						</div>
					</div>

					<div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
						<div>
							<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Duration', 'ifsedu-school-management' ); ?></label>
							<input type="text" name="exam_duration" id="inp_exam_duration" class="ifs-educore-input" style="width:100%; height:38px;" value="২ ঘণ্টা ৩০ মিনিট">
						</div>

						<div>
							<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Total Marks', 'ifsedu-school-management' ); ?> *</label>
							<input type="number" step="0.5" name="total_marks" id="inp_total_marks" class="ifs-educore-input" style="width:100%; height:38px; font-weight:800; color:#00523c;" value="70">
						</div>
					</div>

					<div style="margin-bottom: 16px;">
						<label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Exam Instructions (Bangla/English)', 'ifsedu-school-management' ); ?></label>
						<textarea name="instructions" id="inp_instructions" class="ifs-educore-textarea" rows="2" style="width:100%; font-size:13px;">[দ্রষ্টব্য: ডান পাশের সংখ্যা প্রশ্নের পূর্ণমান জ্ঞাপক। প্রদত্ত উদ্দীপকগুলো মনোযোগ সহকারে পড়ে সংশ্লিষ্ট প্রশ্নের উত্তর দাও।]</textarea>
					</div>

					<div id="section_cq_builder">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding:6px 0; border-top:1px solid #f1f5f9;">
							<strong style="font-size:13.5px; color:#0f172a;"><?php esc_html_e( 'Creative Questions Structure', 'ifsedu-school-management' ); ?></strong>
							<span style="font-size:12px; font-weight:800; color:#00523c;" id="lbl_cq_count">মোট প্রশ্ন: ০</span>
						</div>

						<div id="cq-repeater-container"></div>

						<button type="button" id="btnAddCQ" style="width:100%; height:38px; background:#f8fafc; border:1.5px dashed #00523c; color:#00523c; font-weight:800; border-radius:8px; cursor:pointer; margin-top:8px;">
							<span class="dashicons dashicons-plus-alt2" style="vertical-align:middle;"></span> <?php esc_html_e( 'Add Creative Question (CQ)', 'ifsedu-school-management' ); ?>
						</button>
					</div>

					<div id="section_mcq_builder" style="display:none;">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding:6px 0; border-top:1px solid #f1f5f9; flex-wrap:wrap; gap:8px;">
							<strong style="font-size:13.5px; color:#0f172a;"><?php esc_html_e( 'MCQ Questions Matrix', 'ifsedu-school-management' ); ?></strong>
							<div style="display:flex; align-items:center; gap:10px;">
								<label style="font-size:12px; font-weight:700; color:#475569;">
									<?php esc_html_e( 'Grid Layout:', 'ifsedu-school-management' ); ?>
									<select id="sel_mcq_page_layout" style="height:28px; font-size:12px; border:1px solid #cbd5e1; border-radius:5px;">
										<option value="2"><?php esc_html_e( '2 Column (A4)', 'ifsedu-school-management' ); ?></option>
										<option value="1"><?php esc_html_e( '1 Column', 'ifsedu-school-management' ); ?></option>
									</select>
								</label>
								<span style="font-size:12px; font-weight:800; color:#00523c;" id="lbl_mcq_count">মোট প্রশ্ন: ০</span>
							</div>
						</div>

						<div id="mcq-repeater-container"></div>

						<button type="button" id="btnAddMCQ" style="width:100%; height:38px; background:#f8fafc; border:1.5px dashed #00523c; color:#00523c; font-weight:800; border-radius:8px; cursor:pointer; margin-top:8px;">
							<span class="dashicons dashicons-plus-alt2" style="vertical-align:middle;"></span> <?php esc_html_e( 'Add Multiple Choice Question (MCQ)', 'ifsedu-school-management' ); ?>
						</button>
					</div>

					<div style="text-align:right; margin-top:24px; border-top:1px solid #f1f5f9; padding-top:16px;">
						<button type="submit" name="educore_save_question_paper" style="width:100%; height:44px; background:#00523c; color:#fff; font-weight:800; font-size:14px; border:none; border-radius:8px; cursor:pointer; box-shadow:0 4px 12px rgba(0,82,60,0.2);">
							<span class="dashicons dashicons-saved" style="vertical-align:middle;"></span> <?php esc_html_e( 'Save & Publish Question Paper', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</form>
			</div>

			<!-- RIGHT PANEL: LIVE DYNAMIC A4 PREVIEW & PRINT -->
			<div class="ifs-educore-preview-sticky-wrapper">
				<div class="ifs-educore-preview-topbar no-print">
					<div style="display:flex; align-items:center; gap:10px;">
						<span style="font-size:13.5px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:6px;">
							<span class="dashicons dashicons-visibility" style="color:#00523c;"></span> <?php esc_html_e( 'A4 Paper Preview', 'ifsedu-school-management' ); ?>
						</span>
						<label style="font-size:12px; font-weight:700; color:#475569; display:inline-flex; align-items:center; gap:4px; cursor:pointer;" id="lblToggleAnsKey">
							<input type="checkbox" id="chkShowAnsKey"> <?php esc_html_e( 'Show Answer Key', 'ifsedu-school-management' ); ?>
						</label>
					</div>
					<button type="button" onclick="window.print();" style="background:#00523c; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
						<span class="dashicons dashicons-printer"></span> <?php esc_html_e( 'Print Question Paper', 'ifsedu-school-management' ); ?>
					</button>
				</div>

				<div class="nctb-qp-paper" id="livePaperPreview">
					<div class="nctb-board-header">
						<div class="nctb-brand-row">
							<?php if ( ! empty( $school_logo ) ) : ?>
								<img src="<?php echo esc_url( $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="nctb-logo-img">
							<?php endif; ?>
							<h2 class="nctb-school-title" id="pv_school_name"><?php echo esc_html( $school_name ); ?></h2>
						</div>
						<?php if ( ! empty( $school_tagline ) ) : ?>
							<div style="font-size: 11.5px; color: #475569; font-weight: 700; margin-bottom: 4px; text-transform: capitalize;">
								<?php echo esc_html( $school_tagline ); ?>
							</div>
						<?php endif; ?>
						<h3 class="nctb-exam-title" id="pv_exam_name"><?php esc_html_e( 'Annual Examination', 'ifsedu-school-management' ); ?></h3>
						<h4 class="nctb-subject-title">
							<span id="pv_class_name"><?php esc_html_e( 'Class', 'ifsedu-school-management' ); ?></span> &mdash; <span id="pv_subject_name"><?php esc_html_e( 'Subject', 'ifsedu-school-management' ); ?></span>
						</h4>
						<div id="pv_code_box" style="font-size: 13px; font-weight: 700; margin-top: 2px;">
							<?php esc_html_e( 'বিষয় কোড:', 'ifsedu-school-management' ); ?> <span id="pv_subject_code">১০১</span>
						</div>
						<div class="nctb-meta-line">
							<span><?php esc_html_e( 'সময়:', 'ifsedu-school-management' ); ?> <span id="pv_duration">২ ঘণ্টা ৩০ মিনিট</span></span>
							<span id="pv_type_badge"><?php esc_html_e( 'সৃজনশীল প্রশ্ন', 'ifsedu-school-management' ); ?></span>
							<span><?php esc_html_e( 'পূর্ণমান:', 'ifsedu-school-management' ); ?> <span id="pv_total_marks">৭০</span></span>
						</div>
					</div>

					<div class="nctb-instructions-box" id="pv_instructions">
						[দ্রষ্টব্য: ডান পাশের সংখ্যা প্রশ্নের পূর্ণমান জ্ঞাপক।]
					</div>

					<div id="pv_cq_wrapper">
						<div id="pv_cq_list"></div>
					</div>

					<div id="pv_mcq_wrapper" style="display:none;">
						<div id="pv_mcq_list" class="bd-mcq-grid"></div>
					</div>
				</div>
			</div>

		</div>

	</div>
	<?php
}