<?php
/**
 * Enterprise Core Students Directory & Interactive Server-Side Workspace
 * Database Scope: sms_students & sms_academic_units
 * File: inc/students/student-list.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access safety buffer.
}

/**
 * Helper: Build HTML rows for Student Directory Table (Shared by Initial Load & AJAX)
 */
function educore_render_student_table_rows_html( $students_records, $is_admin = false ) {
	ob_start();
	if ( ! empty( $students_records ) ) :
		foreach ( $students_records as $student ) :
			$view_url = add_query_arg(
				array(
					'page' => 'school_management_system',
					'tab'  => 'students',
					'sub'  => 'view',
					'id'   => absint( $student->id ),
				),
				admin_url( 'admin.php' )
			);

			$edit_url = add_query_arg(
				array(
					'page' => 'school_management_system',
					'tab'  => 'students',
					'sub'  => 'edit',
					'id'   => absint( $student->id ),
				),
				admin_url( 'admin.php' )
			);

			$delete_url = wp_nonce_url(
				add_query_arg(
					array(
						'page' => 'school_management_system',
						'tab'  => 'students',
						'sub'  => 'delete',
						'id'   => absint( $student->id ),
					),
					admin_url( 'admin.php' )
				),
				'delete_student_' . $student->id
			);

			$gender_style  = ( 'male' === strtolower( trim( $student->gender ) ) ) ? 'gender-male' : 'gender-female';
			$phone_display = ! empty( $student->student_phone ) ? $student->student_phone : $student->guardian_phone;
			$first_letter  = function_exists( 'mb_substr' ) ? mb_substr( $student->full_name, 0, 1 ) : substr( $student->full_name, 0, 1 );
			?>
			<tr class="ifs-educore-data-row" data-id="<?php echo esc_attr( $student->id ); ?>">
				<td><code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; border:1px solid #cbd5e1; font-weight:700; color:#0f172a;"><?php echo esc_html( $student->student_id ); ?></code></td>
				<td>
					<div class="ifs-educore-avatar-cell">
						<?php if ( ! empty( $student->photo_url ) ) : ?>
							<img src="<?php echo esc_url( $student->photo_url ); ?>" class="ifs-educore-avatar-img" alt="<?php echo esc_attr( $student->full_name ); ?>">
						<?php else : ?>
							<div class="ifs-educore-avatar-fallback"><?php echo esc_html( strtoupper( $first_letter ) ); ?></div>
						<?php endif; ?>
						<div>
							<div style="font-weight: 700; color: #0f172a;"><?php echo esc_html( $student->full_name ); ?></div>
						</div>
					</div>
				</td>
				<td>
					<div style="font-weight: 600; color:#00523c;"><?php echo esc_html( $student->class_name ); ?></div>
					<small style="color: #64748b; font-size: 11.5px;">
						<?php
						/* translators: %s: Section name */
						echo esc_html( sprintf( __( 'Section: %s', 'ifsedu-school-management' ), ! empty( $student->section_name ) ? $student->section_name : __( 'N/A', 'ifsedu-school-management' ) ) );
						?>
					</small>
				</td>
				<td style="font-weight: 800; color: #334155;">
					#<?php echo esc_html( $student->roll_no ); ?>
				</td>
				<td>
					<span class="ifs-educore-badge-gender <?php echo esc_attr( $gender_style ); ?>">
						<?php echo esc_html( ucfirst( $student->gender ) ); ?>
					</span>
				</td>
				<td>
					<div style="font-weight: 600; color:#1e293b;"><?php echo esc_html( $student->guardian_name ? $student->guardian_name : $student->father_name ); ?></div>
					<div style="font-size: 12px; color: #64748b;"><span class="dashicons dashicons-phone" style="font-size: 12px; width:12px; height:12px; vertical-align:middle;"></span> <?php echo esc_html( $phone_display ); ?></div>
				</td>
				<td style="text-align: right;" class="ifs-educore-action-col no-print">
					<div class="ifs-educore-row-actions">
						<a href="<?php echo esc_url( $view_url ); ?>" class="ifs-educore-btn-action ifs-educore-btn-view" title="<?php esc_attr_e( 'View Profile', 'ifsedu-school-management' ); ?>">
							<svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
							<?php esc_html_e( 'Profile', 'ifsedu-school-management' ); ?>
						</a>

						<?php if ( $is_admin ) : ?>
							<a href="<?php echo esc_url( $edit_url ); ?>" class="ifs-educore-btn-action ifs-educore-btn-edit" title="<?php esc_attr_e( 'Edit Record', 'ifsedu-school-management' ); ?>">
								<svg viewBox="0 0 24 24"><path d="M3 17.25V21h4.75L17.81 9.94l-4.75-4.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 4.75 4.75 1.83-1.83z"/></svg>
								<?php esc_html_e( 'Edit', 'ifsedu-school-management' ); ?>
							</a>

							<a href="<?php echo esc_url( $delete_url ); ?>" class="ifs-educore-btn-action ifs-educore-btn-delete" title="<?php esc_attr_e( 'Delete Record', 'ifsedu-school-management' ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to completely delete this student file?', 'ifsedu-school-management' ) ); ?>');">
								<svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
								<?php esc_html_e( 'Delete', 'ifsedu-school-management' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</td>
			</tr>
			<?php
		endforeach;
	else :
		?>
		<tr>
			<td colspan="7" style="text-align: center; padding: 30px; color: #64748b; font-weight: 600;">
				<?php esc_html_e( 'No matching student records found.', 'ifsedu-school-management' ); ?>
			</td>
		</tr>
		<?php
	endif;
	return ob_get_clean();
}

/**
 * Helper: Build WHERE clause & parameters for student queries
 */
function educore_build_student_filter_sql( $class_name = '', $section_name = '', $search = '' ) {
	global $wpdb;
	$where_clauses = array( "status = 'Active'" );
	$params        = array();

	if ( '' !== $class_name ) {
		$where_clauses[] = 'class_name = %s';
		$params[]        = $class_name;
	}

	if ( '' !== $section_name ) {
		$where_clauses[] = 'section_name = %s';
		$params[]        = $section_name;
	}

	if ( '' !== $search ) {
		$like_term       = '%' . $wpdb->esc_like( $search ) . '%';
		$where_clauses[] = '(student_id LIKE %s OR full_name LIKE %s OR guardian_phone LIKE %s OR student_phone LIKE %s OR CAST(roll_no AS CHAR) LIKE %s)';
		$params[]        = $like_term;
		$params[]        = $like_term;
		$params[]        = $like_term;
		$params[]        = $like_term;
		$params[]        = $like_term;
	}

	return array(
		'where_sql' => implode( ' AND ', $where_clauses ),
		'params'    => $params,
	);
}

/**
 * Helper: Get Boys, Girls & Total counts for current filter
 */
function educore_get_student_gender_counts( $class_name = '', $section_name = '', $search = '' ) {
	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';
	$filter         = educore_build_student_filter_sql( $class_name, $section_name, $search );
	$where_sql      = $filter['where_sql'];
	$params         = $filter['params'];

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( ! empty( $params ) ) {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT LOWER(TRIM(gender)) AS gender_key, COUNT(id) AS cnt 
				 FROM `{$table_students}` 
				 WHERE {$where_sql} 
				 GROUP BY gender_key",
				$params
			)
		);
	} else {
		$rows = $wpdb->get_results(
			"SELECT LOWER(TRIM(gender)) AS gender_key, COUNT(id) AS cnt 
			 FROM `{$table_students}` 
			 WHERE {$where_sql} 
			 GROUP BY gender_key"
		);
	}
	// phpcs:enable

	$boys  = 0;
	$girls = 0;
	$total = 0;

	if ( ! empty( $rows ) ) {
		foreach ( $rows as $r ) {
			$c = (int) $r->cnt;
			if ( 'male' === $r->gender_key ) {
				$boys += $c;
			} elseif ( 'female' === $r->gender_key ) {
				$girls += $c;
			}
			$total += $c;
		}
	}

	return array(
		'boys'  => $boys,
		'girls' => $girls,
		'total' => $total,
	);
}

/**
 * Helper: Query Students with Server-Side Pagination & Filters
 */
function educore_query_students_paginated( $args = array() ) {
	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';

	$paged        = isset( $args['paged'] ) ? max( 1, absint( $args['paged'] ) ) : 1;
	$per_page     = isset( $args['per_page'] ) ? max( 1, absint( $args['per_page'] ) ) : 20;
	$class_name   = isset( $args['class_name'] ) ? sanitize_text_field( $args['class_name'] ) : '';
	$section_name = isset( $args['section_name'] ) ? sanitize_text_field( $args['section_name'] ) : '';
	$search       = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';

	$filter    = educore_build_student_filter_sql( $class_name, $section_name, $search );
	$where_sql = $filter['where_sql'];
	$params    = $filter['params'];
	$offset    = ( $paged - 1 ) * $per_page;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( ! empty( $params ) ) {
		$total_count  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(id) FROM `{$table_students}` WHERE {$where_sql}", $params ) );
		$query_params = array_merge( $params, array( $per_page, $offset ) );
		$records      = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, student_id, full_name, class_name, section_name, roll_no, gender, student_phone, guardian_phone, guardian_name, father_name, photo_url 
				 FROM `{$table_students}` 
				 WHERE {$where_sql} 
				 ORDER BY id DESC 
				 LIMIT %d OFFSET %d",
				$query_params
			)
		);
	} else {
		$total_count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM `{$table_students}` WHERE {$where_sql}" );
		$records     = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, student_id, full_name, class_name, section_name, roll_no, gender, student_phone, guardian_phone, guardian_name, father_name, photo_url 
				 FROM `{$table_students}` 
				 WHERE {$where_sql} 
				 ORDER BY id DESC 
				 LIMIT %d OFFSET %d",
				$per_page,
				$offset
			)
		);
	}
	// phpcs:enable

	return array(
		'records'     => $records,
		'total'       => $total_count,
		'total_pages' => max( 1, (int) ceil( $total_count / $per_page ) ),
		'paged'       => $paged,
		'per_page'    => $per_page,
	);
}

/**
 * AJAX Handler: Server-Side Student Directory Filtering & Pagination
 */
function educore_ajax_fetch_students_list() {
	check_ajax_referer( 'educore_student_nonce', 'nonce' );

	if ( ! educore_has_access( array( 'administrator', 'teacher' ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'ifsedu-school-management' ) ) );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$paged        = isset( $_POST['paged'] ) ? absint( $_POST['paged'] ) : 1;
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	$search       = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
	// phpcs:enable

	$is_admin = current_user_can( 'manage_options' );
	$result   = educore_query_students_paginated(
		array(
			'paged'        => $paged,
			'per_page'     => 20,
			'class_name'   => $class_name,
			'section_name' => $section_name,
			'search'       => $search,
		)
	);

	$counts = educore_get_student_gender_counts( $class_name, $section_name, $search );
	$html   = educore_render_student_table_rows_html( $result['records'], $is_admin );
	$total  = $result['total'];

	if ( 0 === $total ) {
		$info = __( 'No matching student records found', 'ifsedu-school-management' );
	} else {
		$start = ( ( $result['paged'] - 1 ) * $result['per_page'] ) + 1;
		$end   = min( $start + $result['per_page'] - 1, $total );
		$info  = sprintf(
			/* translators: 1: Start row, 2: End row, 3: Total rows */
			__( 'Showing %1$d to %2$d of %3$d students', 'ifsedu-school-management' ),
			$start,
			$end,
			$total
		);
	}

	wp_send_json_success(
		array(
			'html'        => $html,
			'info'        => $info,
			'total'       => $total,
			'total_pages' => $result['total_pages'],
			'boys'        => number_format( $counts['boys'] ),
			'girls'       => number_format( $counts['girls'] ),
			'total_count' => number_format( $counts['total'] ),
		)
	);
}
add_action( 'wp_ajax_educore_fetch_students_list', 'educore_ajax_fetch_students_list' );

/**
 * AJAX Handler: Fetch Full Class/Section Student List for Print View
 */
function educore_ajax_fetch_students_for_print() {
	check_ajax_referer( 'educore_student_nonce', 'nonce' );

	if ( ! educore_has_access( array( 'administrator', 'teacher' ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	// phpcs:enable

	if ( '' === $class_name ) {
		wp_send_json_error( array( 'message' => __( 'Please select a class first.', 'ifsedu-school-management' ) ) );
	}

	$filter    = educore_build_student_filter_sql( $class_name, $section_name, '' );
	$where_sql = $filter['where_sql'];
	$params    = $filter['params'];

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$records = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, full_name, class_name, section_name, roll_no, student_phone, guardian_phone 
			 FROM `{$table_students}` 
			 WHERE {$where_sql} 
			 ORDER BY id ASC 
			 LIMIT 1000",
			$params
		)
	);
	// phpcs:enable

	$counts      = educore_get_student_gender_counts( $class_name, $section_name, '' );
	$school_name = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	ob_start();
	?>
	<div class="ifs-educore-print-sheet-header">
		<h2 style="margin:0 0 4px 0; font-size:20px; font-weight:800; color:#0f172a;"><?php echo esc_html( $school_name ); ?></h2>
		<p style="margin:0 0 8px 0; font-size:13px; font-weight:700; color:#00523c;">
			<?php
			echo esc_html( $class_name );
			if ( '' !== $section_name ) {
				echo esc_html( ' — Section: ' . $section_name );
			}
			?>
		</p>
		<div style="font-size:12px; color:#475569; font-weight:600;">
			<?php
			printf(
				/* translators: 1: Boys count, 2: Girls count, 3: Total count */
				esc_html__( 'Total Students: %3$d (Boys: %1$d | Girls: %2$d)', 'ifsedu-school-management' ),
				intval( $counts['boys'] ),
				intval( $counts['girls'] ),
				intval( $counts['total'] )
			);
			?>
		</div>
	</div>

	<table class="ifs-educore-print-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Roll No', 'ifsedu-school-management' ); ?></th>
				<th><?php esc_html_e( 'Name', 'ifsedu-school-management' ); ?></th>
				<th><?php esc_html_e( 'Class', 'ifsedu-school-management' ); ?></th>
				<th><?php esc_html_e( 'Section', 'ifsedu-school-management' ); ?></th>
				<th><?php esc_html_e( 'Contact Number', 'ifsedu-school-management' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! empty( $records ) ) : ?>
				<?php foreach ( $records as $st ) : ?>
					<?php
					$contact_no = ! empty( $st->guardian_phone ) ? $st->guardian_phone : $st->student_phone;
					$sec_label  = ! empty( $st->section_name ) ? $st->section_name : '—';
					?>
					<tr>
						<td><strong><?php echo esc_html( $st->roll_no ); ?></strong></td>
						<td><strong><?php echo esc_html( $st->full_name ); ?></strong></td>
						<td><?php echo esc_html( $st->class_name ); ?></td>
						<td><?php echo esc_html( $sec_label ); ?></td>
						<td><?php echo esc_html( $contact_no ? $contact_no : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr><td colspan="5" style="text-align:center; padding:20px;"><?php esc_html_e( 'No students found.', 'ifsedu-school-management' ); ?></td></tr>
			<?php endif; ?>
		</tbody>
	</table>
	<?php
	$print_html = ob_get_clean();

	wp_send_json_success( array( 'html' => $print_html ) );
}
add_action( 'wp_ajax_educore_fetch_students_for_print', 'educore_ajax_fetch_students_for_print' );

/**
 * Render Enterprise Core Students Directory & Interactive Workspace
 */
function educore_students_list_view() {
	if ( ! educore_has_access( array( 'administrator', 'teacher' ) ) ) {
		wp_die( esc_html__( 'You do not have sufficient administrative permissions to access the student directory.', 'ifsedu-school-management' ) );
	}

	global $wpdb;
	$table_units = $wpdb->prefix . 'sms_academic_units';
	$is_admin    = current_user_can( 'manage_options' );

	// 1. Fetch Classes & Sections Map with sort_order Priority.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$raw_units = $wpdb->get_results(
		"SELECT class_name, section_name, dept_name, sort_order 
		 FROM `{$table_units}` 
		 WHERE class_name != '' 
		 ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC, section_name ASC"
	);
	// phpcs:enable

	$class_section_map = array();
	$class_order_map   = array();
	$available_classes = array();

	if ( ! empty( $raw_units ) ) {
		foreach ( $raw_units as $unit ) {
			$c_name = trim( $unit->class_name );
			$s_ord  = isset( $unit->sort_order ) ? (int) $unit->sort_order : 0;

			if ( ! isset( $class_order_map[ $c_name ] ) || $s_ord < $class_order_map[ $c_name ] ) {
				$class_order_map[ $c_name ] = $s_ord;
			}

			if ( ! isset( $class_section_map[ $c_name ] ) ) {
				$class_section_map[ $c_name ] = array();
				$available_classes[]          = $c_name;
			}
			if ( ! empty( $unit->section_name ) ) {
				$class_section_map[ $c_name ][] = trim( $unit->section_name );
			}
			if ( ! empty( $unit->dept_name ) ) {
				$class_section_map[ $c_name ][] = trim( $unit->dept_name );
			}
		}

		foreach ( $class_section_map as $c_name => $secs ) {
			$class_section_map[ $c_name ] = array_values( array_unique( array_filter( $secs ) ) );
			usort( $class_section_map[ $c_name ], 'strnatcasecmp' );
		}

		$available_classes = array_values( array_unique( $available_classes ) );
		usort(
			$available_classes,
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

	// 2. Total Boys & Girls Overview Counts.
	$counts = educore_get_student_gender_counts();

	// 3. Initial Page 1 Query (Only 20 rows loaded initially).
	$initial_data     = educore_query_students_paginated(
		array(
			'paged'    => 1,
			'per_page' => 20,
		)
	);
	$students_records = $initial_data['records'];
	$total_rows       = $initial_data['total'];
	$total_pages      = $initial_data['total_pages'];
	?>

	<style id="ifs-educore-student-list-print-styles">
		.ifs-educore-overview-summary-bar {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-left: 4px solid #00523c;
			border-radius: 12px;
			padding: 16px 24px;
			margin-bottom: 20px;
			display: flex;
			align-items: center;
			justify-content: space-between;
			flex-wrap: wrap;
			gap: 20px;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
		}
		.ifs-educore-summary-stats-group {
			display: flex;
			align-items: center;
			gap: 32px;
			flex-wrap: wrap;
		}
		.ifs-educore-summary-stat-block {
			display: flex;
			flex-direction: column;
		}
		.ifs-educore-btn-print-list {
			height: 38px;
			padding: 0 16px;
			background: #00523c;
			color: #ffffff;
			border: none;
			border-radius: 8px;
			font-size: 13px;
			font-weight: 700;
			cursor: pointer;
			display: inline-flex;
			align-items: center;
			gap: 6px;
			transition: background 0.2s ease, opacity 0.2s ease;
		}
		.ifs-educore-btn-print-list:hover:not(:disabled) {
			background: #065f46;
		}
		.ifs-educore-btn-print-list:disabled {
			background: #94a3b8;
			cursor: not-allowed;
			opacity: 0.65;
		}
		#ifs_educore_print_sheet_container {
			display: none;
		}
		@media print {
			body.ifs-printing-class-sheet * {
				visibility: hidden !important;
			}
			body.ifs-printing-class-sheet #ifs_educore_print_sheet_container,
			body.ifs-printing-class-sheet #ifs_educore_print_sheet_container * {
				visibility: visible !important;
			}
			body.ifs-printing-class-sheet #ifs_educore_print_sheet_container {
				display: block !important;
				position: fixed !important;
				top: 0 !important;
				left: 0 !important;
				width: 100% !important;
				padding: 15px 20px !important;
				margin: 0 !important;
				background: #ffffff !important;
				z-index: 999999 !important;
			}
			.ifs-educore-print-sheet-header {
				text-align: center;
				border-bottom: 2px solid #0f172a;
				padding-bottom: 10px;
				margin-bottom: 14px;
			}
			.ifs-educore-print-table {
				width: 100%;
				border-collapse: collapse;
				font-size: 12px;
			}
			.ifs-educore-print-table th,
			.ifs-educore-print-table td {
				border: 1px solid #cbd5e1;
				padding: 7px 9px;
				text-align: left;
			}
			.ifs-educore-print-table th {
				background: #f1f5f9 !important;
				font-weight: 800;
				-webkit-print-color-adjust: exact;
				print-color-adjust: exact;
			}
		}
	</style>

	<div class="ifs-educore-dt-container" 
		 data-class-map="<?php echo esc_attr( wp_json_encode( $class_section_map ) ); ?>" 
		 data-total-pages="<?php echo esc_attr( $total_pages ); ?>">

		<!-- Dynamic Success / Update Notice Alerts -->
		<?php
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$status_msg = '';
		if ( isset( $_GET['msg'] ) ) {
			$status_msg = sanitize_text_field( wp_unslash( $_GET['msg'] ) );
		} elseif ( isset( $_GET['status'] ) ) {
			$status_msg = sanitize_text_field( wp_unslash( $_GET['status'] ) );
		}
		// phpcs:enable

		if ( ! empty( $status_msg ) ) :
			?>
			<?php if ( 'success' === $status_msg ) : ?>
				<div class="notice notice-success is-dismissible" style="padding: 12px 16px; margin: 0 0 20px 0; background: #ecfdf5; border-left: 4px solid #00523c; color: #065f46; border-radius: 8px; font-weight: 600;">
					<p style="margin: 0;"><span class="dashicons dashicons-yes-alt" style="color: #00523c; vertical-align: middle; margin-right: 5px;"></span> <?php esc_html_e( 'Student record saved successfully.', 'ifsedu-school-management' ); ?></p>
				</div>
			<?php elseif ( 'updated' === $status_msg ) : ?>
				<div class="notice notice-success is-dismissible" style="padding: 12px 16px; margin: 0 0 20px 0; background: #eff6ff; border-left: 4px solid #2563eb; color: #1e40af; border-radius: 8px; font-weight: 600;">
					<p style="margin: 0;"><span class="dashicons dashicons-saved" style="color: #2563eb; vertical-align: middle; margin-right: 5px;"></span> <?php esc_html_e( 'Student profile updated successfully.', 'ifsedu-school-management' ); ?></p>
				</div>
			<?php elseif ( 'deleted' === $status_msg ) : ?>
				<div class="notice notice-success is-dismissible" style="padding: 12px 16px; margin: 0 0 20px 0; background: #fef2f2; border-left: 4px solid #dc2626; color: #991b1b; border-radius: 8px; font-weight: 600;">
					<p style="margin: 0;"><span class="dashicons dashicons-trash" style="color: #dc2626; vertical-align: middle; margin-right: 5px;"></span> <?php esc_html_e( 'Student record deleted successfully.', 'ifsedu-school-management' ); ?></p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<!-- Total Boys & Girls Overview Bar -->
		<div class="ifs-educore-overview-summary-bar no-print">
			<div class="ifs-educore-summary-stats-group">
				<div class="ifs-educore-summary-stat-block">
					<span class="metric-stat-label"><?php esc_html_e( 'Total Boys', 'ifsedu-school-management' ); ?></span>
					<span class="metric-stat-value" id="ifs_educore_boys_count" style="color: #2563eb;"><?php echo esc_html( number_format( $counts['boys'] ) ); ?></span>
				</div>
				<div class="ifs-educore-summary-stat-block">
					<span class="metric-stat-label"><?php esc_html_e( 'Total Girls', 'ifsedu-school-management' ); ?></span>
					<span class="metric-stat-value" id="ifs_educore_girls_count" style="color: #db2777;"><?php echo esc_html( number_format( $counts['girls'] ) ); ?></span>
				</div>
				<div class="ifs-educore-summary-stat-block">
					<span class="metric-stat-label"><?php esc_html_e( 'Total Students', 'ifsedu-school-management' ); ?></span>
					<span class="metric-stat-value" id="ifs_educore_total_count" style="color: #00523c;"><?php echo esc_html( number_format( $counts['total'] ) ); ?></span>
				</div>
			</div>

			<button type="button" id="ifs_educore_print_class_list_btn" class="ifs-educore-btn-print-list" disabled title="<?php esc_attr_e( 'Select a class first to print', 'ifsedu-school-management' ); ?>">
				<span class="dashicons dashicons-printer"></span>
				<?php esc_html_e( 'Print Class / List', 'ifsedu-school-management' ); ?>
			</button>
		</div>

		<!-- Filter & Search Toolbar -->
		<div class="ifs-educore-dt-toolbar no-print">
			<div class="ifs-educore-dt-filter-box">
				<div class="ifs-educore-filter-group">
					<label for="ifs_educore_class_custom_filter" style="font-weight: 700; color: #475569; font-size: 13px; white-space: nowrap;">
						<span class="dashicons dashicons-filter" style="font-size: 18px; vertical-align: middle; margin-right: 4px;"></span>
						<?php esc_html_e( 'Filter Class:', 'ifsedu-school-management' ); ?>
					</label>
					<select id="ifs_educore_class_custom_filter" class="ifs-educore-select-element">
						<option value=""><?php esc_html_e( 'Show All Classes', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $available_classes as $class_name ) : ?>
							<option value="<?php echo esc_attr( $class_name ); ?>"><?php echo esc_html( $class_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="ifs-educore-filter-group">
					<label for="ifs_educore_section_custom_filter" style="font-weight: 700; color: #475569; font-size: 13px; white-space: nowrap;">
						<?php esc_html_e( 'Section:', 'ifsedu-school-management' ); ?>
					</label>
					<select id="ifs_educore_section_custom_filter" class="ifs-educore-select-element" disabled>
						<option value=""><?php esc_html_e( 'Select Class First', 'ifsedu-school-management' ); ?></option>
					</select>
				</div>
			</div>

			<div id="ifs_educore_dt_search_target">
				<input type="text" id="ifs_educore_client_search" class="ifs-educore-search-input" placeholder="<?php esc_attr_e( 'Search student name, ID, roll, phone...', 'ifsedu-school-management' ); ?>">
			</div>
		</div>

		<!-- Main DataTable (Server-Side Paginated HTML) -->
		<div class="ifs-educore-table-responsive no-print">
			<table id="ifs_educore_students_main_table" class="ifs-educore-main-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Student ID', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Student Name', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Academic Class', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Roll No', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Gender', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Guardian Contact', 'ifsedu-school-management' ); ?></th>
						<th style="text-align: right; white-space: nowrap;" class="no-print"><?php esc_html_e( 'Actions', 'ifsedu-school-management' ); ?></th>
					</tr>
				</thead>
				<tbody id="ifs_educore_table_body">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo educore_render_student_table_rows_html( $students_records, $is_admin );
					?>
				</tbody>
			</table>
		</div>

		<div id="ifs_educore_dt_footer_target" class="ifs-educore-dt-footer-layout no-print">
			<div id="ifs_educore_table_info">
				<?php
				if ( 0 === $total_rows ) {
					esc_html_e( 'No matching student records found', 'ifsedu-school-management' );
				} else {
					printf(
						/* translators: 1: Start row, 2: End row, 3: Total rows */
						esc_html__( 'Showing %1$d to %2$d of %3$d students', 'ifsedu-school-management' ),
						1,
						intval( min( 20, $total_rows ) ),
						intval( $total_rows )
					);
				}
				?>
			</div>
			<div style="display: flex; gap: 8px;">
				<button type="button" id="ifs_educore_prev_btn" class="ifs-educore-pagination-btn" disabled><?php esc_html_e( 'Previous', 'ifsedu-school-management' ); ?></button>
				<button type="button" id="ifs_educore_next_btn" class="ifs-educore-pagination-btn" <?php echo ( $total_pages <= 1 ) ? 'disabled' : ''; ?>><?php esc_html_e( 'Next', 'ifsedu-school-management' ); ?></button>
			</div>
		</div>

		<!-- Dedicated Full Class/Section Print Container -->
		<div id="ifs_educore_print_sheet_container"></div>
	</div>
	<?php
}