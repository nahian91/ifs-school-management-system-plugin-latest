<?php
/**
 * Standalone Single Examination Scheme Full Details View
 * File: inc/exams/exam-view.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render Standalone Single Examination Scheme Full Details View
 */
function educore_exam_single_view() {
	global $wpdb;

	$can_access = function_exists( 'educore_exams_user_can_access' ) ? educore_exams_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to view examination schemes.', 'ifsedu-school-management' ) );
	}

	$is_admin       = current_user_can( 'manage_options' );
	$table_exams    = $wpdb->prefix . 'sms_exams';
	$table_subjects = $wpdb->prefix . 'sms_subjects';

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$exam_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	// phpcs:enable

	$list_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'exams',
			'sub'  => 'list',
		),
		admin_url( 'admin.php' )
	);

	$edit_url = add_query_arg(
		array(
			'page'   => 'school_management_system',
			'tab'    => 'exams',
			'sub'    => 'add',
			'action' => 'edit',
			'id'     => $exam_id,
		),
		admin_url( 'admin.php' )
	);

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$exam = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d LIMIT 1', $table_exams, $exam_id ) );
	// phpcs:enable

	if ( ! $exam ) {
		?>
		<div class="ifs-educore-exams-root">
			<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; padding:40px 20px; text-align:center; max-width:600px; margin:40px auto; box-shadow:0 4px 15px rgba(0,0,0,0.03);">
				<span class="dashicons dashicons-warning" style="font-size:42px; width:42px; height:42px; color:#dc2626;"></span>
				<h3 style="font-size:18px; font-weight:800; color:#0f172a; margin:14px 0 6px 0;"><?php esc_html_e( 'Examination Scheme Not Found', 'ifsedu-school-management' ); ?></h3>
				<p style="font-weight:600; color:#64748b; font-size:13.5px; margin-bottom:20px;"><?php esc_html_e( 'The requested exam record does not exist or has been removed from the database.', 'ifsedu-school-management' ); ?></p>
				<a href="<?php echo esc_url( $list_url ); ?>" style="display:inline-flex; align-items:center; gap:6px; background:#00523c; color:#fff; text-decoration:none; padding:9px 20px; border-radius:8px; font-weight:700; font-size:13px;">
					<span class="dashicons dashicons-arrow-left-alt"></span> <?php esc_html_e( 'Back to Examination Directory', 'ifsedu-school-management' ); ?>
				</a>
			</div>
		</div>
		<?php
		return;
	}

	$classes_array       = ! empty( $exam->class_name ) ? array_map( 'trim', explode( ',', $exam->class_name ) ) : array();
	$subject_map         = ! empty( $exam->subject_ids ) ? json_decode( $exam->subject_ids, true ) : array();
	$weightage_pct       = isset( $exam->weightage_pct ) ? (float) $exam->weightage_pct : 100.00;
	$enable_term_contrib = isset( $exam->enable_term_contrib ) ? (string) $exam->enable_term_contrib : 'no';
	$term_weights_map    = ! empty( $exam->term_weights_json ) ? json_decode( $exam->term_weights_json, true ) : array();
	$include_attendance  = isset( $exam->include_attendance ) ? (string) $exam->include_attendance : 'yes';
	$min_attendance_pct  = isset( $exam->min_attendance_pct ) ? (float) $exam->min_attendance_pct : 75.00;
	$fee_clear_month     = isset( $exam->fee_clear_month ) ? (string) $exam->fee_clear_month : '';

	$flat_sub_ids = array();
	if ( is_array( $subject_map ) ) {
		foreach ( $subject_map as $c_subs ) {
			if ( is_array( $c_subs ) ) {
				$flat_sub_ids = array_merge( $flat_sub_ids, array_map( 'absint', $c_subs ) );
			}
		}
	}
	$unique_sub_ids          = array_values( array_unique( array_filter( $flat_sub_ids ) ) );
	$total_distinct_subjects = count( $unique_sub_ids );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$subject_dict = array();
	if ( ! empty( $unique_sub_ids ) ) {
		$in_sub_placeholders = implode( ',', array_fill( 0, count( $unique_sub_ids ), '%d' ) );
		$all_subs_raw        = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, subject_name, subject_code FROM `{$table_subjects}` WHERE id IN ({$in_sub_placeholders})",
				$unique_sub_ids
			)
		);
		if ( ! empty( $all_subs_raw ) ) {
			foreach ( $all_subs_raw as $s_row ) {
				$subject_dict[ (int) $s_row->id ] = array(
					'name' => $s_row->subject_name,
					'code' => $s_row->subject_code,
				);
			}
		}
	}

	$exam_dict = array();
	if ( 'yes' === $enable_term_contrib && is_array( $term_weights_map ) && ! empty( $term_weights_map ) ) {
		$term_exam_ids = array_values( array_unique( array_filter( array_map( 'absint', array_keys( $term_weights_map ) ) ) ) );
		if ( ! empty( $term_exam_ids ) ) {
			$in_ex_placeholders = implode( ',', array_fill( 0, count( $term_exam_ids ), '%d' ) );
			$all_exams_raw      = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, exam_name FROM `{$table_exams}` WHERE id IN ({$in_ex_placeholders})",
					$term_exam_ids
				)
			);
			if ( ! empty( $all_exams_raw ) ) {
				foreach ( $all_exams_raw as $ex_item ) {
					$exam_dict[ (int) $ex_item->id ] = $ex_item->exam_name;
				}
			}
		}
	}
	// phpcs:enable

	$start_ts = ! empty( $exam->start_date ) ? strtotime( $exam->start_date ) : false;
	$end_ts   = ! empty( $exam->end_date ) ? strtotime( $exam->end_date ) : false;

	$total_working_days = 0;
	$total_off_days     = 0;
	if ( $start_ts && $end_ts && $end_ts >= $start_ts ) {
		$curr = $start_ts;
		while ( $curr <= $end_ts ) {
			$day_of_week = (int) gmdate( 'w', $curr );
			if ( 5 === $day_of_week || 6 === $day_of_week ) {
				$total_off_days++;
			} else {
				$total_working_days++;
			}
			$curr = strtotime( '+1 day', $curr );
		}
	}

	$school_name = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}
	?>

	<style>
		@media print {
			.ifs-exam-view-wrapper {
				padding: 0 !important;
				margin: 0 !important;
				width: 100% !important;
			}
			.ifs-exam-hero-card,
			.ifs-exam-bento-stat-card,
			.ifs-exam-matrix-card,
			.ifs-class-section-panel {
				box-shadow: none !important;
				page-break-inside: avoid;
				break-inside: avoid;
			}
		}
	</style>

	<div class="ifs-exam-view-wrapper">

		<!-- Top Navigation Actions Bar -->
		<div class="ifs-exam-view-top-bar no-print">
			<a href="<?php echo esc_url( $list_url ); ?>" class="ifs-exam-btn-back">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<?php esc_html_e( 'Back to All Schemes', 'ifsedu-school-management' ); ?>
			</a>

			<div style="display: flex; align-items: center; gap: 10px;">
				<button type="button" onclick="window.print();" class="ifs-exam-btn-print">
					<span class="dashicons dashicons-printer" style="font-size:15px; width:15px; height:15px;"></span>
					<?php esc_html_e( 'Print Scheme Document', 'ifsedu-school-management' ); ?>
				</button>
				<?php if ( $is_admin ) : ?>
					<a href="<?php echo esc_url( $edit_url ); ?>" class="ifs-exam-btn-edit">
						<span class="dashicons dashicons-edit" style="font-size:15px; width:15px; height:15px;"></span>
						<?php esc_html_e( 'Edit Scheme Configuration', 'ifsedu-school-management' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<!-- Hero Header -->
		<div class="ifs-exam-hero-card">
			<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
				<div>
					<h1 class="ifs-exam-hero-title">
						<span class="dashicons dashicons-awards" style="font-size:28px; width:28px; height:28px;"></span>
						<?php echo esc_html( $exam->exam_name ); ?>
					</h1>
					<p class="ifs-exam-hero-subtitle">
						<?php echo esc_html( ! empty( $school_name ) ? $school_name : get_bloginfo( 'name' ) ); ?> &bull; <?php esc_html_e( 'Official Academic Session Scheme', 'ifsedu-school-management' ); ?>
					</p>
				</div>
				<div>
					<?php
					$status_key = strtolower( (string) $exam->status );
					?>
					<span class="ifs-exam-status-tag <?php echo esc_attr( $status_key ); ?>" style="background:#ffffff; color:#0f172a; border:none; padding:6px 16px; font-size:13px;">
						<span class="dashicons dashicons-marker" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
						<?php echo esc_html( $exam->status ); ?>
					</span>
				</div>
			</div>
		</div>

		<!-- Bento Stats Matrix -->
		<div class="ifs-exam-bento-stats">

			<div class="ifs-exam-bento-stat-card">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-calendar-alt" style="color:#00523c; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Examination Window', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value" style="font-size:14px;">
					<?php echo esc_html( ( $start_ts ? date_i18n( 'd M, Y', $start_ts ) : '—' ) . ' to ' . ( $end_ts ? date_i18n( 'd M, Y', $end_ts ) : '—' ) ); ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card" style="border-left: 3.5px solid #2563eb;">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-chart-pie" style="color:#2563eb; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Current Exam Weight', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value" style="color:#2563eb;">
					<?php echo number_format( (float) $weightage_pct, 2 ); ?>% <?php esc_html_e( 'of Total Grade', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-hammer" style="color:#0284c7; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Total Working Days', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value" style="color:#0284c7;">
					<?php echo intval( $total_working_days ); ?> <?php esc_html_e( 'Working Days', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-calendar" style="color:#d97706; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Total Off Days (Weekends)', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value" style="color:#d97706;">
					<?php echo intval( $total_off_days ); ?> <?php esc_html_e( 'Off Days', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card" style="border-left: 3.5px solid #00523c;">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-clock" style="color:#047857; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Attendance Rules', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value" style="font-size:13px; color:#047857;">
					<?php if ( 'yes' === $include_attendance ) : ?>
						<?php printf( esc_html__( 'Min Quota: %s%% required', 'ifsedu-school-management' ), esc_html( (string) $min_attendance_pct ) ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Attendance Quota Disabled', 'ifsedu-school-management' ); ?>
					<?php endif; ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card" style="border-left: 3.5px solid #7c3aed;">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-money-alt" style="color:#7c3aed; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Fees Clearance Rule', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value" style="font-size:13px; color:#7c3aed;">
					<?php echo ! empty( $fee_clear_month ) ? sprintf( esc_html__( 'Cleared up to %s', 'ifsedu-school-management' ), esc_html( $fee_clear_month ) ) : esc_html__( 'No Fee Rule', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-category" style="color:#2563eb; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Applicable Classes', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value">
					<?php echo count( $classes_array ); ?> <?php esc_html_e( 'Academic Classes', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<div class="ifs-exam-bento-stat-card">
				<span class="ifs-exam-stat-label">
					<span class="dashicons dashicons-book" style="color:#7c3aed; font-size:16px; width:16px; height:16px;"></span>
					<?php esc_html_e( 'Subject Coverage', 'ifsedu-school-management' ); ?>
				</span>
				<span class="ifs-exam-stat-value">
					<?php echo intval( $total_distinct_subjects ); ?> <?php esc_html_e( 'Subjects Evaluated', 'ifsedu-school-management' ); ?>
				</span>
			</div>

		</div>

		<?php if ( 'yes' === $enable_term_contrib && ! empty( $term_weights_map ) ) : ?>
			<div class="ifs-exam-matrix-card" style="background: #eff6ff; border-color: #bfdbfe;">
				<div class="ifs-exam-matrix-header" style="border-color: #bfdbfe;">
					<h3 class="ifs-exam-matrix-title" style="color: #1e40af;">
						<span class="dashicons dashicons-analytics" style="color: #1d4ed8;"></span>
						<?php esc_html_e( 'Cumulative Term Mark Contributions', 'ifsedu-school-management' ); ?>
					</h3>
					<span style="font-size: 12px; font-weight: 700; color: #1d4ed8;">
						<?php esc_html_e( 'Multi-Term Weight Allocations', 'ifsedu-school-management' ); ?>
					</span>
				</div>
				<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px;">
					<?php
					foreach ( $term_weights_map as $prev_exam_id => $prev_pct ) :
						$prev_exam_id    = absint( $prev_exam_id );
						$prev_exam_title = isset( $exam_dict[ $prev_exam_id ] ) ? $exam_dict[ $prev_exam_id ] : __( 'Exam #', 'ifsedu-school-management' ) . $prev_exam_id;
						?>
						<div style="background: #ffffff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center;">
							<span style="font-weight: 700; color: #1e3a8a; font-size: 13px;"><?php echo esc_html( $prev_exam_title ); ?></span>
							<span style="background: #dbeafe; color: #1e40af; padding: 3px 8px; border-radius: 6px; font-weight: 800; font-size: 12.5px;"><?php echo number_format( (float) $prev_pct, 2 ); ?>%</span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<!-- Class & Subject Evaluation Breakdown Matrix -->
		<div class="ifs-exam-matrix-card">
			<div class="ifs-exam-matrix-header">
				<h3 class="ifs-exam-matrix-title">
					<span class="dashicons dashicons-networking" style="color:#00523c;"></span>
					<?php esc_html_e( 'Class-Wise Included Examination Subjects', 'ifsedu-school-management' ); ?>
				</h3>
				<span style="font-size:12px; font-weight:700; color:#64748b;">
					<?php esc_html_e( 'Evaluation Matrix', 'ifsedu-school-management' ); ?>
				</span>
			</div>

			<?php
			if ( ! empty( $classes_array ) ) :
				foreach ( $classes_array as $cls ) :
					$sub_ids        = isset( $subject_map[ $cls ] ) && is_array( $subject_map[ $cls ] ) ? $subject_map[ $cls ] : array();
					$count_cls_subs = count( $sub_ids );
					?>
				<div class="ifs-class-section-panel">
					<div class="ifs-class-panel-top">
						<div class="ifs-class-title-badge">
							<span class="dashicons dashicons-welcome-learn-more" style="font-size:18px; width:18px; height:18px;"></span>
							<?php printf( esc_html__( 'Class: %s', 'ifsedu-school-management' ), esc_html( $cls ) ); ?>
						</div>
						<span class="ifs-class-subs-count">
							<?php echo $count_cls_subs > 0 ? sprintf( esc_html__( '%d Subjects Selected', 'ifsedu-school-management' ), $count_cls_subs ) : esc_html__( 'All Enrolled Subjects', 'ifsedu-school-management' ); ?>
						</span>
					</div>

					<div class="ifs-subject-chips-list">
						<?php
						if ( ! empty( $sub_ids ) ) :
							foreach ( $sub_ids as $sid ) :
								$sid    = absint( $sid );
								$s_info = isset( $subject_dict[ $sid ] ) ? $subject_dict[ $sid ] : array( 'name' => '#' . $sid, 'code' => '' );
								?>
							<div class="ifs-subject-chip-node">
								<span><?php echo esc_html( $s_info['name'] ); ?></span>
								<?php if ( ! empty( $s_info['code'] ) ) : ?>
									<code><?php echo esc_html( $s_info['code'] ); ?></code>
								<?php endif; ?>
							</div>
								<?php
							endforeach;
						else :
							?>
							<span style="font-size:13px; color:#64748b; font-style:italic;">
								<span class="dashicons dashicons-info" style="font-size:15px; width:15px; height:15px; vertical-align:middle;"></span>
								<?php esc_html_e( 'All enrolled academic subjects for this class are included under this examination scheme.', 'ifsedu-school-management' ); ?>
							</span>
						<?php endif; ?>
					</div>
				</div>
					<?php
				endforeach;
			else :
				?>
				<div style="padding:30px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px; color:#94a3b8; text-align:center;">
					<span class="dashicons dashicons-warning" style="font-size:24px; width:24px; height:24px; display:block; margin:0 auto 6px auto;"></span>
					<?php esc_html_e( 'No academic classes have been associated with this examination scheme.', 'ifsedu-school-management' ); ?>
				</div>
			<?php endif; ?>

		</div>

	</div>
	<?php
}