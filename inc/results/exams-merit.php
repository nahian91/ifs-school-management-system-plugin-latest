<?php
/**
 * Enterprise Merit List & Position Roster Module
 * File: inc/results/exams-merit.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'educore_merit_get_table' ) ) {
	function educore_merit_get_table( $key ) {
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

if ( ! function_exists( 'educore_merit_user_can_access' ) ) {
	function educore_merit_user_can_access() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( function_exists( 'educore_report_user_can_access' ) ) {
			return educore_report_user_can_access();
		}
		if ( function_exists( 'educore_has_access' ) ) {
			return educore_has_access( array( 'administrator', 'teacher' ) );
		}
		return false;
	}
}

add_action( 'wp_ajax_ifs_educore_get_classes_by_exam_merit', 'ifs_educore_get_classes_by_exam_merit_handler' );
function ifs_educore_get_classes_by_exam_merit_handler() {
	check_ajax_referer( 'ifs_educore_merit_nonce', 'security' );

	if ( ! educore_merit_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_exams = educore_merit_get_table( 'exams' );
	$table_units = educore_merit_get_table( 'academic_units' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$exam_id = isset( $_POST['exam_id'] ) ? absint( wp_unslash( $_POST['exam_id'] ) ) : 0;
	// phpcs:enable

	if ( $exam_id <= 0 ) {
		wp_send_json_success( array() );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$raw_classes = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT class_name FROM %i WHERE id = %d LIMIT 1',
			$table_exams,
			$exam_id
		)
	);

	$classes = array();
	if ( ! empty( $raw_classes ) ) {
		$classes = array_map( 'trim', explode( ',', (string) $raw_classes ) );
		$classes = array_values( array_unique( array_filter( $classes ) ) );
	}

	$class_order_rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT class_name, MIN(sort_order) as min_sort FROM %i GROUP BY class_name',
			$table_units
		)
	);
	// phpcs:enable

	$class_order_map = array();
	if ( ! empty( $class_order_rows ) ) {
		foreach ( $class_order_rows as $cor ) {
			$class_order_map[ (string) $cor->class_name ] = (int) $cor->min_sort;
		}
	}

	usort(
		$classes,
		function ( $a, $b ) use ( $class_order_map ) {
			$order_a = isset( $class_order_map[ $a ] ) ? $class_order_map[ $a ] : 0;
			$order_b = isset( $class_order_map[ $b ] ) ? $class_order_map[ $b ] : 0;
			if ( $order_a !== $order_b ) {
				return $order_a - $order_b;
			}
			return strnatcasecmp( (string) $a, (string) $b );
		}
	);

	wp_send_json_success( array_values( $classes ) );
}

add_action( 'wp_ajax_ifs_educore_get_sections_by_class_merit', 'ifs_educore_get_sections_by_class_merit_handler' );
function ifs_educore_get_sections_by_class_merit_handler() {
	check_ajax_referer( 'ifs_educore_merit_nonce', 'security' );

	if ( ! educore_merit_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_units = educore_merit_get_table( 'academic_units' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	// phpcs:enable

	if ( empty( $class_name ) ) {
		wp_send_json_success( array() );
	}

	$clean_class = trim( str_ireplace( 'Class ', '', $class_name ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$sections = $wpdb->get_col(
		$wpdb->prepare(
			'SELECT DISTINCT section_name FROM %i WHERE (class_name = %s OR class_name = %s) AND section_name != %s ORDER BY sort_order ASC, section_name ASC',
			$table_units,
			$class_name,
			$clean_class,
			''
		)
	);
	// phpcs:enable

	wp_send_json_success( is_array( $sections ) ? $sections : array() );
}

function educore_merit_list_view() {
	global $wpdb;

	if ( ! educore_merit_user_can_access() ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to view academic merit rankings.', 'ifsedu-school-management' ) );
	}

	$table_students = educore_merit_get_table( 'students' );
	$table_exams    = educore_merit_get_table( 'exams' );
	$table_results  = educore_merit_get_table( 'results' );
	$table_units    = educore_merit_get_table( 'academic_units' );

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$filter_exam    = isset( $_GET['exam_id'] ) ? absint( wp_unslash( $_GET['exam_id'] ) ) : 0;
	$filter_class   = isset( $_GET['class_name'] ) ? sanitize_text_field( wp_unslash( $_GET['class_name'] ) ) : '';
	$filter_section = isset( $_GET['section_name'] ) ? sanitize_text_field( wp_unslash( $_GET['section_name'] ) ) : '';
	// phpcs:enable

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$exams = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT id, exam_name, class_name FROM %i ORDER BY id DESC LIMIT 200',
			$table_exams
		)
	);

	$academic_classes = array();
	if ( $filter_exam > 0 ) {
		$exam_row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT class_name FROM %i WHERE id = %d LIMIT 1',
				$table_exams,
				$filter_exam
			)
		);
		if ( ! empty( $exam_row ) && ! empty( $exam_row->class_name ) ) {
			$academic_classes = array_map( 'trim', explode( ',', (string) $exam_row->class_name ) );
			$academic_classes = array_values( array_unique( array_filter( $academic_classes ) ) );
		}
	}

	if ( empty( $academic_classes ) ) {
		$academic_classes = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT class_name FROM %i WHERE class_name != %s ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC',
				$table_units,
				''
			)
		);
	}

	if ( ! empty( $academic_classes ) && is_array( $academic_classes ) ) {
		$academic_classes = array_values( array_unique( $academic_classes ) );
		usort( $academic_classes, 'strnatcasecmp' );
	} else {
		$academic_classes = array();
	}

	$available_sections = array();
	if ( ! empty( $filter_class ) ) {
		$clean_cls_sec      = trim( str_ireplace( 'Class ', '', $filter_class ) );
		$available_sections = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT section_name FROM %i WHERE (class_name = %s OR class_name = %s) AND section_name != %s ORDER BY sort_order ASC, section_name ASC',
				$table_units,
				$filter_class,
				$clean_cls_sec,
				''
			)
		);
	}
	// phpcs:enable

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	$back_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'exams',
			'sub'  => 'list',
		),
		admin_url( 'admin.php' )
	);

	$merit_nonce = wp_create_nonce( 'ifs_educore_merit_nonce' );
	?>

	<style>
		.ifs-educore-roster-logo {
			width: 48px;
			height: 48px;
			max-width: 48px;
			max-height: 48px;
			object-fit: contain;
		}
		.ifs-educore-roster-sig-img {
			max-width: 110px;
			max-height: 36px;
			width: auto;
			height: auto;
			margin: 0 auto 3px auto;
			object-fit: contain;
			display: block;
		}
		@media print {
			body * {
				-webkit-print-color-adjust: exact !important;
				print-color-adjust: exact !important;
				color-adjust: exact !important;
			}
			.ifs-educore-tabulation-container {
				box-shadow: none !important;
				border: none !important;
				padding: 0 !important;
				margin: 0 !important;
				width: 100% !important;
			}
			.ifs-educore-tabulation-table {
				page-break-inside: auto;
				width: 100% !important;
			}
			.ifs-educore-tabulation-table thead {
				display: table-header-group;
			}
			.ifs-educore-tabulation-table tr,
			.ifs-educore-sign-row {
				page-break-inside: avoid;
				break-inside: avoid;
			}
		}
	</style>

	<div class="ifs-educore-merit-root" data-merit-nonce="<?php echo esc_attr( $merit_nonce ); ?>">

		<div class="ifs-educore-header-block no-print">
			<h2>
				<span class="dashicons dashicons-awards" style="color:#00523c; font-size:26px; width:26px; height:26px;"></span>
				<?php esc_html_e( 'Enterprise Merit List & Position Roster', 'ifsedu-school-management' ); ?>
			</h2>
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-secondary">
				<span class="dashicons dashicons-arrow-left-alt" style="font-size:15px; width:15px; height:15px; vertical-align:middle;"></span>
				<?php esc_html_e( 'Back to Exams Directory', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<div class="ifs-educore-bento-filter-card no-print">
			<form method="GET" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" id="educoreMeritFilterForm">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="results">
				<input type="hidden" name="sub" value="merit">

				<div class="ifs-educore-filter-grid">
					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( '1. Select Exam Scheme', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span></label>
						<select name="exam_id" id="ifs_educore_merit_exam_select" class="ifs-educore-select-field" required>
							<option value=""><?php esc_html_e( '-- Choose Exam Scheme --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $exams as $ex ) : ?>
								<option value="<?php echo absint( $ex->id ); ?>" <?php selected( $filter_exam, (int) $ex->id ); ?>>
									<?php echo esc_html( (string) $ex->exam_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( '2. Academic Class', 'ifsedu-school-management' ); ?> <span style="color:#ef4444;">*</span></label>
						<select name="class_name" id="ifs_educore_merit_class_select" class="ifs-educore-select-field" required <?php disabled( empty( $academic_classes ) && 0 === $filter_exam ); ?>>
							<option value=""><?php esc_html_e( '-- Choose Class --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $academic_classes as $cls_name ) : ?>
								<option value="<?php echo esc_attr( (string) $cls_name ); ?>" <?php selected( $filter_class, (string) $cls_name ); ?>>
									<?php echo esc_html( (string) $cls_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ifs-educore-form-group">
						<label class="ifs-educore-form-label"><?php esc_html_e( '3. Section Filter (Optional)', 'ifsedu-school-management' ); ?></label>
						<select name="section_name" id="ifs_educore_merit_section_select" class="ifs-educore-select-field">
							<option value=""><?php esc_html_e( '-- All Sections (Entire Class) --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $available_sections as $sec_val ) : ?>
								<option value="<?php echo esc_attr( (string) $sec_val ); ?>" <?php selected( $filter_section, (string) $sec_val ); ?>>
									<?php echo esc_html( (string) $sec_val ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div>
						<button type="submit" class="ifs-educore-btn-submit-trigger">
							<span class="dashicons dashicons-analytics"></span>
							<?php esc_html_e( 'Generate Roster', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>

		<?php
		if ( $filter_exam > 0 && ! empty( $filter_class ) ) {
			$clean_cls_query = trim( str_ireplace( 'Class ', '', $filter_class ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$exam = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE id = %d LIMIT 1',
					$table_exams,
					$filter_exam
				)
			);

			$aggregated_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT 
						s.id,
						s.full_name,
						s.student_id,
						s.roll_no,
						s.class_name,
						s.section_name,
						SUM(r.obtained_marks) AS total_marks,
						AVG(r.gpa) AS avg_gpa,
						SUM(CASE WHEN UPPER(TRIM(r.grade)) = 'F' OR r.gpa <= 0 THEN 1 ELSE 0 END) AS fail_subjects
					 FROM %i s
					 INNER JOIN %i r ON r.student_id = s.id AND r.exam_id = %d
					 WHERE s.status = %s AND (s.class_name = %s OR s.class_name = %s)
					 GROUP BY s.id, s.full_name, s.student_id, s.roll_no, s.class_name, s.section_name",
					$table_students,
					$table_results,
					$filter_exam,
					'Active',
					$filter_class,
					$clean_cls_query
				)
			);
			// phpcs:enable

			if ( ! empty( $aggregated_rows ) ) {
				$all_ranked_pool = array();

				foreach ( $aggregated_rows as $row ) {
					$has_fail  = ( (int) $row->fail_subjects > 0 );
					$final_gpa = $has_fail ? 0.00 : round( (float) $row->avg_gpa, 2 );

					$all_ranked_pool[] = array(
						'student' => $row,
						'total'   => (float) $row->total_marks,
						'gpa'     => $final_gpa,
						'failed'  => $has_fail,
						'section' => $row->section_name ? trim( (string) $row->section_name ) : '',
					);
				}

				usort(
					$all_ranked_pool,
					function ( $a, $b ) {
						if ( $a['failed'] !== $b['failed'] ) {
							return $a['failed'] ? 1 : -1;
						}
						if ( abs( $b['gpa'] - $a['gpa'] ) > 0.001 ) {
							return ( $b['gpa'] < $a['gpa'] ) ? -1 : 1;
						}
						if ( abs( $b['total'] - $a['total'] ) > 0.001 ) {
							return ( $b['total'] < $a['total'] ) ? -1 : 1;
						}
						return ( (int) $a['student']->roll_no <=> (int) $b['student']->roll_no );
					}
				);

				$class_pos_counter = 1;
				$section_counters  = array();
				$display_roster    = array();

				$sum_passed_gpa     = 0;
				$top_performer_name = '—';

				foreach ( $all_ranked_pool as $item ) {
					if ( $item['failed'] ) {
						continue;
					}

					$sec = $item['section'];
					if ( ! isset( $section_counters[ $sec ] ) ) {
						$section_counters[ $sec ] = 1;
					}

					$item['class_position']   = $class_pos_counter++;
					$item['section_position'] = $section_counters[ $sec ]++;

					if ( empty( $filter_section ) || strcasecmp( $sec, $filter_section ) === 0 ) {
						$sum_passed_gpa += $item['gpa'];
						if ( '—' === $top_performer_name ) {
							$top_performer_name = (string) $item['student']->full_name;
						}
						$display_roster[] = $item;
					}
				}

				$total_passed_count = count( $display_roster );
				$cohort_avg_gpa     = ( $total_passed_count > 0 ) ? number_format( $sum_passed_gpa / $total_passed_count, 2 ) : '0.00';

				if ( ! empty( $display_roster ) ) :
					?>

				<div class="ifs-educore-bento-grid-stats no-print">
					<div class="ifs-educore-stat-card">
						<div class="ifs-educore-stat-icon" style="background: #fefce8; color: #ca8a04;">
							<span class="dashicons dashicons-star-filled" style="font-size:24px; width:24px; height:24px;"></span>
						</div>
						<div class="ifs-educore-stat-meta">
							<span class="ifs-educore-stat-label"><?php esc_html_e( 'Top Performer (Pass List)', 'ifsedu-school-management' ); ?></span>
							<span class="ifs-educore-stat-value" style="color: #854d0e; font-size:15px;"><?php echo esc_html( $top_performer_name ); ?></span>
						</div>
					</div>

					<div class="ifs-educore-stat-card">
						<div class="ifs-educore-stat-icon" style="background: #ecfdf5; color: #047857;">
							<span class="dashicons dashicons-chart-bar" style="font-size:24px; width:24px; height:24px;"></span>
						</div>
						<div class="ifs-educore-stat-meta">
							<span class="ifs-educore-stat-label"><?php esc_html_e( 'Passed Candidates Avg. GPA', 'ifsedu-school-management' ); ?></span>
							<span class="ifs-educore-stat-value" style="color: #047857;"><?php echo esc_html( $cohort_avg_gpa ); ?></span>
						</div>
					</div>

					<div class="ifs-educore-stat-card">
						<div class="ifs-educore-stat-icon" style="background: #f0f9ff; color: #0284c7;">
							<span class="dashicons dashicons-groups" style="font-size:24px; width:24px; height:24px;"></span>
						</div>
						<div class="ifs-educore-stat-meta">
							<span class="ifs-educore-stat-label"><?php esc_html_e( 'Total Passed Students', 'ifsedu-school-management' ); ?></span>
							<span class="ifs-educore-stat-value" style="color: #0284c7;"><?php echo esc_html( (string) $total_passed_count ); ?></span>
						</div>
					</div>
				</div>

				<div style="text-align: right; margin-bottom: 20px;" class="no-print">
					<button type="button" onclick="window.print();" class="ifs-educore-btn-submit-trigger" style="width: auto; padding: 0 28px;">
						<span class="dashicons dashicons-printer"></span>
						<?php esc_html_e( 'Print Official Pass Merit Roster', 'ifsedu-school-management' ); ?>
					</button>
				</div>

				<div class="ifs-educore-tabulation-container">
					<div class="ifs-educore-tabulation-header">
						<div class="ifs-educore-header-brand-row">
							<?php if ( ! empty( $school_logo ) ) : ?>
								<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="ifs-educore-roster-logo" width="48" height="48">
							<?php endif; ?>
							<h3 class="ifs-educore-tabulation-title"><?php echo esc_html( (string) $school_name ); ?></h3>
						</div>
						<?php if ( ! empty( $school_tagline ) ) : ?>
							<div style="font-size: 11.5px; color: #475569; font-weight: 700; margin-bottom: 4px; text-transform: capitalize;">
								<?php echo esc_html( (string) $school_tagline ); ?>
							</div>
						<?php endif; ?>
						<h5 class="ifs-educore-tabulation-sub">
							<?php echo esc_html( $exam ? (string) $exam->exam_name : '' ); ?> &mdash; <?php esc_html_e( 'Official Passed Candidates Merit Roster', 'ifsedu-school-management' ); ?>
						</h5>
						<span style="display: inline-block; background: #f1f5f9; color: #475569; padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-top: 8px; border: 1px solid #cbd5e1;">
							<?php esc_html_e( 'Class:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $filter_class ); ?>
							<?php if ( ! empty( $filter_section ) ) : ?>
								&nbsp;|&nbsp; <?php esc_html_e( 'Section:', 'ifsedu-school-management' ); ?> <?php echo esc_html( $filter_section ); ?>
							<?php else : ?>
								&nbsp;|&nbsp; <?php esc_html_e( 'All Sections Combined', 'ifsedu-school-management' ); ?>
							<?php endif; ?>
						</span>
					</div>

					<div style="overflow-x: auto;">
						<table class="ifs-educore-tabulation-table">
							<thead>
								<tr>
									<th style="width: 10%;"><?php esc_html_e( 'Class Rank', 'ifsedu-school-management' ); ?></th>
									<th style="width: 10%;"><?php esc_html_e( 'Sec. Rank', 'ifsedu-school-management' ); ?></th>
									<th style="width: 8%;"><?php esc_html_e( 'Roll', 'ifsedu-school-management' ); ?></th>
									<th style="width: 13%;"><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></th>
									<th style="text-align: left;"><?php esc_html_e( 'Student Full Name', 'ifsedu-school-management' ); ?></th>
									<th style="width: 10%;"><?php esc_html_e( 'Section', 'ifsedu-school-management' ); ?></th>
									<th style="width: 12%;"><?php esc_html_e( 'Total Score', 'ifsedu-school-management' ); ?></th>
									<th style="width: 10%;"><?php esc_html_e( 'GPA', 'ifsedu-school-management' ); ?></th>
									<th style="width: 11%;"><?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								foreach ( $display_roster as $item ) :
									$s     = $item['student'];
									$c_pos = (int) $item['class_position'];
									$s_pos = (int) $item['section_position'];

									$rank_class = 'rank-norm';
									if ( 1 === $c_pos ) {
										$rank_class = 'rank-gold';
									} elseif ( 2 === $c_pos ) {
										$rank_class = 'rank-silver';
									} elseif ( 3 === $c_pos ) {
										$rank_class = 'rank-bronze';
									}
									?>
								<tr>
									<td>
										<?php if ( $c_pos > 0 ) : ?>
											<span class="ifs-educore-rank-badge <?php echo esc_attr( $rank_class ); ?>">
												<?php if ( 1 === $c_pos ) : ?>🏆<?php endif; ?>
												#<?php echo esc_html( (string) $c_pos ); ?>
											</span>
										<?php else : ?>
											<span style="color: #94a3b8;">—</span>
										<?php endif; ?>
									</td>

									<td>
										<?php if ( $s_pos > 0 ) : ?>
											<span class="ifs-educore-rank-badge <?php echo ( 1 === $s_pos ) ? 'rank-gold' : 'rank-norm'; ?>">
												#<?php echo esc_html( (string) $s_pos ); ?>
											</span>
										<?php else : ?>
											<span style="color: #94a3b8;">—</span>
										<?php endif; ?>
									</td>

									<td><strong>#<?php echo esc_html( (string) $s->roll_no ); ?></strong></td>
									<td><code><?php echo esc_html( strtoupper( (string) $s->student_id ) ); ?></code></td>
									<td style="text-align: left; font-weight: 700; color: #0f172a;"><?php echo esc_html( (string) $s->full_name ); ?></td>
									<td><span style="background: #f1f5f9; padding: 2px 8px; border-radius: 4px; font-weight: 700; font-size: 12px;"><?php echo esc_html( ! empty( $s->section_name ) ? (string) $s->section_name : 'N/A' ); ?></span></td>
									<td><strong><?php echo esc_html( number_format( (float) $item['total'], 2 ) ); ?></strong></td>
									<td style="font-weight: 800; color: #00523c;"><?php echo esc_html( number_format( (float) $item['gpa'], 2 ) ); ?></td>
									<td>
										<span class="ifs-educore-badge-status status-pass">
											<?php esc_html_e( 'PASS', 'ifsedu-school-management' ); ?>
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
								<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" class="ifs-educore-roster-sig-img">
							<?php endif; ?>
							<div class="ifs-educore-sign-line"><?php esc_html_e( 'Headmaster / Principal', 'ifsedu-school-management' ); ?></div>
						</div>
					</div>
				</div>

					<?php
				else :
					echo '<div style="background:#fff; border:1px solid #e2e8f0; padding:20px; border-radius:8px; text-align:center; color:#64748b;">' . esc_html__( 'No passing candidates found matching the selected criteria.', 'ifsedu-school-management' ) . '</div>';
				endif;
			} else {
				echo '<div style="background:#fff; border:1px solid #e2e8f0; padding:20px; border-radius:8px; text-align:center; color:#64748b;">' . esc_html__( 'No evaluated exam records found in this class.', 'ifsedu-school-management' ) . '</div>';
			}
		}
		?>

	</div>
	<?php
}