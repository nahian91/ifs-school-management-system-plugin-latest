<?php
/**
 * Enterprise Academic Certificate, Testimonial & TC Compiler Engine
 * File: inc/students/student-certificate.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Immediate access layer lockdown.
}

if ( ! function_exists( 'ifs_educore_certificate_user_can_access' ) ) {
	/**
	 * Check whether the current user can access certificate generation tools.
	 *
	 * @return bool
	 */
	function ifs_educore_certificate_user_can_access() {
		if ( function_exists( 'educore_has_access' ) ) {
			return (bool) educore_has_access( array( 'administrator', 'teacher' ) );
		}
		return current_user_can( 'manage_options' );
	}
}

/**
 * AJAX Handler: Fetch Students for Certificate/TC Selector
 */
function educore_ajax_get_students_for_certificate() {
	check_ajax_referer( 'educore_student_nonce', 'security' );

	if ( ! ifs_educore_certificate_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$class_name   = isset( $_POST['class_name'] ) ? sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) : '';
	$section_name = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) : '';
	// phpcs:enable

	$where = array( "status = 'Active'" );
	$args  = array();

	if ( '' !== $class_name ) {
		$where[] = 'class_name = %s';
		$args[]  = $class_name;
	}
	if ( '' !== $section_name ) {
		$where[] = 'section_name = %s';
		$args[]  = $section_name;
	}

	$where_sql = implode( ' AND ', $where );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( ! empty( $args ) ) {
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, student_id, class_name, section_name, roll_no 
				 FROM `{$table_students}` 
				 WHERE {$where_sql} 
				 ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 300",
				$args
			)
		);
	} else {
		$students = $wpdb->get_results(
			"SELECT id, full_name, student_id, class_name, section_name, roll_no 
			 FROM `{$table_students}` 
			 WHERE {$where_sql} 
			 ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 300"
		);
	}
	// phpcs:enable

	wp_send_json_success( is_array( $students ) ? $students : array() );
}
add_action( 'wp_ajax_educore_get_students_for_certificate', 'educore_ajax_get_students_for_certificate' );

/**
 * Render Enterprise Academic Certificate, Testimonial & TC Compiler Engine View
 */
function educore_student_certificate_view() {
	if ( ! ifs_educore_certificate_user_can_access() ) {
		wp_die( esc_html__( 'You do not have sufficient administrative permissions to access this page.', 'ifsedu-school-management' ) );
	}

	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';
	$table_units    = $wpdb->prefix . 'sms_academic_units';

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$action     = isset( $_GET['cert_action'] ) ? sanitize_key( wp_unslash( $_GET['cert_action'] ) ) : '';
	$student_id = isset( $_GET['student_id'] ) ? absint( wp_unslash( $_GET['student_id'] ) ) : 0;
	$doc_type   = isset( $_GET['doc_type'] ) ? sanitize_key( wp_unslash( $_GET['doc_type'] ) ) : 'certificate';
	// phpcs:enable

	$allowed_doc_types = array( 'certificate', 'testimonial', 'transfer_certificate' );
	if ( ! in_array( $doc_type, $allowed_doc_types, true ) ) {
		$doc_type = 'certificate';
	}

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	// =========================================================================
	// 1. PRINT & PREVIEW VIEW
	// =========================================================================
	if ( 'print' === $action && 0 < $student_id ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, student_id, full_name, class_name, section_name, roll_no, father_name, mother_name, guardian_name 
				 FROM `{$table_students}` 
				 WHERE id = %d LIMIT 1",
				$student_id
			)
		);
		// phpcs:enable

		if ( ! $student ) {
			echo '<div class="notice notice-error ifs-educore-cert-not-found">' . esc_html__( 'Student record not found in database.', 'ifsedu-school-management' ) . '</div>';
			return;
		}

		if ( function_exists( 'educore_log_activity' ) ) {
			educore_log_activity( 'Compiled ' . $doc_type . ' for student: ' . $student->full_name . ' (' . $student->student_id . ')' );
		}

		$back_url = add_query_arg(
			array(
				'page' => 'school_management_system',
				'tab'  => 'students',
				'sub'  => 'certificate',
			),
			admin_url( 'admin.php' )
		);

		$doc_title = __( 'CERTIFICATE OF ACHIEVEMENT', 'ifsedu-school-management' );
		if ( 'testimonial' === $doc_type ) {
			$doc_title = __( 'ACADEMIC TESTIMONIAL', 'ifsedu-school-management' );
		} elseif ( 'transfer_certificate' === $doc_type ) {
			$doc_title = __( 'TRANSFER CERTIFICATE', 'ifsedu-school-management' );
		}

		$guardian_display = ! empty( $student->father_name ) ? (string) $student->father_name : ( ! empty( $student->guardian_name ) ? (string) $student->guardian_name : '—' );
		$mother_display   = ! empty( $student->mother_name ) ? (string) $student->mother_name : '—';
		$student_uid      = strtoupper( (string) $student->student_id );
		?>

		<div class="cert-print-container">
			<div class="cert-action-bar no-print">
				<button type="button" onclick="window.print();" class="cert-btn cert-btn-primary">
					<span class="dashicons dashicons-printer"></span> <?php esc_html_e( 'Print Document', 'ifsedu-school-management' ); ?>
				</button>
				<a href="<?php echo esc_url( $back_url ); ?>" class="cert-btn cert-btn-secondary">
					<span class="dashicons dashicons-arrow-left-alt"></span> <?php esc_html_e( 'Back to Generator', 'ifsedu-school-management' ); ?>
				</a>
			</div>

			<div class="cert-print-wrapper">
				<div class="cert-header">
					<div class="cert-school-brand-row">
						<?php if ( ! empty( $school_logo ) ) : ?>
							<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="cert-logo-img">
						<?php endif; ?>
						<h1 class="cert-school-name"><?php echo esc_html( (string) $school_name ); ?></h1>
					</div>
					<?php if ( ! empty( $school_tagline ) ) : ?>
						<p class="cert-school-sub"><?php echo esc_html( (string) $school_tagline ); ?></p>
					<?php endif; ?>
					<div class="cert-title-badge"><?php echo esc_html( $doc_title ); ?></div>
				</div>

				<div class="cert-body">
					<div>
						<?php if ( 'testimonial' === $doc_type ) : ?>
							<?php
							printf(
								/* translators: 1: Student Name, 2: Father/Guardian Name, 3: Mother Name, 4: Student ID, 5: Class Name, 6: Section Name, 7: Roll Number */
								esc_html__( 'This is to certify that %1$s, son/daughter of %2$s and %3$s, bearing Student ID %4$s, is/was a bonafide student of this institution in Class %5$s (Section: %6$s, Roll No: %7$s). To the best of my knowledge, he/she bears a good moral character and took an active interest in co-curricular activities. I wish him/her every success and a bright future in all academic and personal pursuits.', 'ifsedu-school-management' ),
								'<span class="highlight">' . esc_html( (string) $student->full_name ) . '</span>',
								'<span class="highlight">' . esc_html( $guardian_display ) . '</span>',
								'<span class="highlight">' . esc_html( $mother_display ) . '</span>',
								'<span class="highlight">' . esc_html( $student_uid ) . '</span>',
								'<span class="highlight">' . esc_html( (string) $student->class_name ) . '</span>',
								'<span class="highlight">' . esc_html( ! empty( $student->section_name ) ? (string) $student->section_name : __( 'N/A', 'ifsedu-school-management' ) ) . '</span>',
								'<span class="highlight">#' . esc_html( (string) $student->roll_no ) . '</span>'
							);
							?>
						<?php elseif ( 'transfer_certificate' === $doc_type ) : ?>
							<?php
							printf(
								/* translators: 1: Student Name, 2: Father/Guardian Name, 3: Class Name, 4: Student ID, 5: Month and Year */
								esc_html__( 'This is to certify that %1$s, son/daughter of %2$s, was a registered regular student of this institution in Class %3$s under Student ID %4$s. He/She has paid all institutional dues up to the month of %5$s. He/She is granted this Transfer Certificate on personal grounds/guardian\'s formal request. His/Her conduct and character during the academic stay were satisfactory.', 'ifsedu-school-management' ),
								'<span class="highlight">' . esc_html( (string) $student->full_name ) . '</span>',
								'<span class="highlight">' . esc_html( $guardian_display ) . '</span>',
								'<span class="highlight">' . esc_html( (string) $student->class_name ) . '</span>',
								'<span class="highlight">' . esc_html( $student_uid ) . '</span>',
								'<span class="highlight">' . esc_html( (string) date_i18n( 'F Y' ) ) . '</span>'
							);
							?>
						<?php else : ?>
							<?php
							printf(
								/* translators: 1: Student Name, 2: Student ID, 3: Roll Number, 4: Class Name */
								esc_html__( 'This Certificate of Academic Excellence is proudly presented to %1$s (Student ID: %2$s, Roll No: %3$s) in recognition of exemplary discipline, dedication, and commendable performance in Class %4$s during the academic session. We appreciate the outstanding efforts and wish for continued academic distinction.', 'ifsedu-school-management' ),
								'<span class="highlight">' . esc_html( (string) $student->full_name ) . '</span>',
								'<span class="highlight">' . esc_html( $student_uid ) . '</span>',
								'<span class="highlight">#' . esc_html( (string) $student->roll_no ) . '</span>',
								'<span class="highlight">' . esc_html( (string) $student->class_name ) . '</span>'
							);
							?>
						<?php endif; ?>
					</div>
				</div>

				<div class="cert-seal-box"><?php echo esc_html( "Official\nSeal" ); ?></div>

				<div class="cert-footer">
					<div class="cert-sign-col">
						<div class="cert-sign-line"><?php esc_html_e( 'Class Teacher', 'ifsedu-school-management' ); ?></div>
					</div>
					<div class="cert-date">
						<?php
						printf(
							/* translators: %s: Formatted date of issue */
							esc_html__( 'Date of Issue: %s', 'ifsedu-school-management' ),
							esc_html( (string) date_i18n( 'd F, Y' ) )
						);
						?>
					</div>
					<div class="cert-sign-col">
						<?php if ( ! empty( $principal_sig ) ) : ?>
							<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" class="cert-sig-img">
						<?php endif; ?>
						<div class="cert-sign-line"><?php esc_html_e( 'Principal / Headmaster', 'ifsedu-school-management' ); ?></div>
					</div>
				</div>
			</div>
		</div>

		<?php
		return;
	}

	// =========================================================================
	// 2. FORM FILTER VIEW (DEFAULT)
	// =========================================================================
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$raw_units = $wpdb->get_results(
		"SELECT class_name, section_name, dept_name, sort_order 
		 FROM `{$table_units}` 
		 WHERE class_name != '' 
		 ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC, section_name ASC"
	);
	// phpcs:enable

	$raw_units         = is_array( $raw_units ) ? $raw_units : array();
	$unique_classes    = array();
	$class_order_map   = array();
	$class_section_map = array();

	if ( ! empty( $raw_units ) ) {
		foreach ( $raw_units as $unit ) {
			$c     = trim( (string) $unit->class_name );
			$s_ord = isset( $unit->sort_order ) ? (int) $unit->sort_order : 0;

			if ( '' === $c ) {
				continue;
			}

			if ( ! isset( $class_order_map[ $c ] ) || $s_ord < $class_order_map[ $c ] ) {
				$class_order_map[ $c ] = $s_ord;
			}

			if ( ! isset( $class_section_map[ $c ] ) ) {
				$class_section_map[ $c ] = array();
				$unique_classes[]        = $c;
			}
			if ( ! empty( $unit->section_name ) ) {
				$class_section_map[ $c ][] = trim( (string) $unit->section_name );
			}
			if ( ! empty( $unit->dept_name ) ) {
				$class_section_map[ $c ][] = trim( (string) $unit->dept_name );
			}
		}

		foreach ( $class_section_map as $c => $secs ) {
			$class_section_map[ $c ] = array_values( array_unique( array_filter( $secs ) ) );
			usort( $class_section_map[ $c ], 'strnatcasecmp' );
		}

		$unique_classes = array_values( array_unique( $unique_classes ) );
		usort(
			$unique_classes,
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

	// Initial limited list for dropdown (AJAX filters dynamically on class/section change).
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$students = $wpdb->get_results( "SELECT id, full_name, student_id, class_name, section_name, roll_no FROM `{$table_students}` WHERE status='Active' ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 200" );
	// phpcs:enable
	$students = is_array( $students ) ? $students : array();
	?>

	<div class="ifs-educore-cert-root" data-class-map="<?php echo esc_attr( wp_json_encode( $class_section_map ) ); ?>">
		<div class="ifs-educore-bento-card">
			<div class="ifs-educore-cert-form-header">
				<span class="dashicons dashicons-awards ifs-educore-cert-award-icon"></span>
				<h2><?php esc_html_e( 'Academic Document & Certificate Compiler', 'ifsedu-school-management' ); ?></h2>
				<p><?php esc_html_e( 'Select the document type and student credentials to compile an official certificate.', 'ifsedu-school-management' ); ?></p>
			</div>

			<form method="GET" action="">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="students">
				<input type="hidden" name="sub" value="certificate">
				<input type="hidden" name="cert_action" value="print">
				<input type="hidden" name="action" value="print">

				<div class="ifs-educore-cert-grid-2">
					<!-- 1. Document Type -->
					<div class="ifs-educore-cert-field-group">
						<label class="ifs-educore-cert-field-label" for="cert_doc_type">
							<?php esc_html_e( '1. Select Document Type', 'ifsedu-school-management' ); ?>
							<span class="ifs-educore-cert-req-asterisk">*</span>
						</label>
						<select id="cert_doc_type" name="doc_type" class="ifs-educore-cert-select-input" required>
							<option value="certificate">🎓 <?php esc_html_e( 'Certificate of Achievement', 'ifsedu-school-management' ); ?></option>
							<option value="testimonial">📜 <?php esc_html_e( 'Academic Testimonial / Character Certificate', 'ifsedu-school-management' ); ?></option>
							<option value="transfer_certificate">📄 <?php esc_html_e( 'Transfer Certificate (TC)', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>

					<!-- 2. Class -->
					<div class="ifs-educore-cert-field-group">
						<label class="ifs-educore-cert-field-label" for="cert_class"><?php esc_html_e( '2. Filter By Class', 'ifsedu-school-management' ); ?></label>
						<select id="cert_class" class="ifs-educore-cert-select-input">
							<option value=""><?php esc_html_e( '-- All Classes --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $unique_classes as $cls ) : ?>
								<option value="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $cls ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<!-- 3. Section -->
					<div class="ifs-educore-cert-field-group">
						<label class="ifs-educore-cert-field-label" for="cert_section"><?php esc_html_e( '3. Filter By Section', 'ifsedu-school-management' ); ?></label>
						<select id="cert_section" class="ifs-educore-cert-select-input" disabled>
							<option value=""><?php esc_html_e( 'Select Class First', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>

					<!-- 4. Target Student Selector -->
					<div class="ifs-educore-cert-field-group">
						<label class="ifs-educore-cert-field-label" for="cert_student">
							<?php esc_html_e( '4. Select Target Student', 'ifsedu-school-management' ); ?>
							<span class="ifs-educore-cert-req-asterisk">*</span>
						</label>
						<select id="cert_student" name="student_id" class="ifs-educore-cert-select-input" required>
							<option value=""><?php esc_html_e( '-- Choose Student --', 'ifsedu-school-management' ); ?></option>
							<?php foreach ( $students as $s ) : ?>
								<option value="<?php echo esc_attr( (string) absint( $s->id ) ); ?>">
									<?php echo esc_html( sprintf( '[Roll: %1$s] %2$s (%3$s - %4$s)', (string) $s->roll_no, (string) $s->full_name, strtoupper( (string) $s->student_id ), (string) $s->class_name ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<button type="submit" class="ifs-educore-cert-submit-btn">
					<span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Compile & Preview Document', 'ifsedu-school-management' ); ?>
				</button>
			</form>
		</div>
	</div>
	<?php
}