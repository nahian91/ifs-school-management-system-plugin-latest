<?php
/**
 * Enterprise Academic ID Card Engine & Precision Print Compiler (Overflow-Protected Vertical Design)
 * File: inc/students/student-id-card.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Immediate access layer lockdown.
}

if ( ! function_exists( 'ifs_educore_id_card_user_can_access' ) ) {
	/**
	 * Check if current user can access student ID card tools.
	 *
	 * @return bool
	 */
	function ifs_educore_id_card_user_can_access() {
		if ( function_exists( 'educore_has_access' ) ) {
			return (bool) educore_has_access( array( 'administrator', 'teacher' ) );
		}
		return current_user_can( 'manage_options' );
	}
}

// --------------------------------------------------------------------------
// 0. AJAX HANDLER FOR DYNAMIC STUDENT SELECTOR
// --------------------------------------------------------------------------
add_action( 'wp_ajax_ifs_educore_get_students_for_id_card', 'ifs_educore_get_students_for_id_card_handler' );

/**
 * AJAX Handler: Get students for ID card generator based on class and section.
 */
function ifs_educore_get_students_for_id_card_handler() {
	check_ajax_referer( 'educore_student_nonce', 'security' );

	if ( ! ifs_educore_id_card_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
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
// 1. MAIN ID CARD COMPILER VIEW
// --------------------------------------------------------------------------
/**
 * Render Academic Student PVC ID Card Generator View
 */
function educore_student_id_card_view() {
	if ( ! ifs_educore_id_card_user_can_access() ) {
		wp_die( esc_html__( 'You do not have sufficient administrative permissions to access this page.', 'ifsedu-school-management' ) );
	}

	global $wpdb;
	$table_students = $wpdb->prefix . 'sms_students';
	$table_units    = $wpdb->prefix . 'sms_academic_units';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$raw_academic_units = $wpdb->get_results( "SELECT class_name, section_name, sort_order FROM `{$table_units}` WHERE class_name IS NOT NULL AND class_name != '' ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC, section_name ASC" );
	// phpcs:enable

	$class_sections_map = array();
	$class_order_map    = array();

	if ( ! empty( $raw_academic_units ) ) {
		foreach ( $raw_academic_units as $unit ) {
			$c_name = trim( (string) $unit->class_name );
			$s_name = trim( (string) $unit->section_name );
			$s_ord  = isset( $unit->sort_order ) ? (int) $unit->sort_order : 0;

			if ( '' === $c_name ) {
				continue;
			}

			if ( ! isset( $class_order_map[ $c_name ] ) || $s_ord < $class_order_map[ $c_name ] ) {
				$class_order_map[ $c_name ] = $s_ord;
			}

			if ( ! isset( $class_sections_map[ $c_name ] ) ) {
				$class_sections_map[ $c_name ] = array();
			}

			if ( '' !== $s_name && ! in_array( $s_name, $class_sections_map[ $c_name ], true ) ) {
				$class_sections_map[ $c_name ][] = $s_name;
			}
		}
	}

	uksort(
		$class_sections_map,
		function ( $a, $b ) use ( $class_order_map ) {
			$order_a = isset( $class_order_map[ $a ] ) ? $class_order_map[ $a ] : 0;
			$order_b = isset( $class_order_map[ $b ] ) ? $class_order_map[ $b ] : 0;
			if ( $order_a !== $order_b ) {
				return $order_a - $order_b;
			}
			return strnatcasecmp( $a, $b );
		}
	);

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$selected_class   = isset( $_GET['class_name'] ) ? sanitize_text_field( wp_unslash( $_GET['class_name'] ) ) : '';
	$selected_section = isset( $_GET['section_name'] ) ? sanitize_text_field( wp_unslash( $_GET['section_name'] ) ) : '';
	$selected_student = isset( $_GET['student_id'] ) ? absint( $_GET['student_id'] ) : 0;
	$code_type        = isset( $_GET['code_type'] ) ? sanitize_key( wp_unslash( $_GET['code_type'] ) ) : 'barcode';
	// phpcs:enable

	$allowed_code_types = array( 'barcode', 'qrcode', 'both' );
	if ( ! in_array( $code_type, $allowed_code_types, true ) ) {
		$code_type = 'barcode';
	}

	$students = array();

	if ( '' !== $selected_class ) {
		$fields = 'id, student_id, full_name, class_name, section_name, roll_no, photo_url, blood_group, guardian_phone, student_phone';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( '' !== $selected_section && 0 < $selected_student ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s AND id = %d ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_section,
					$selected_student
				)
			);
		} elseif ( '' !== $selected_section ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND section_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_section
				)
			);
		} elseif ( 0 < $selected_student ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s AND id = %d ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class,
					$selected_student
				)
			);
		} else {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT {$fields} FROM `{$table_students}` WHERE status = 'Active' AND class_name = %s ORDER BY CAST(roll_no AS UNSIGNED) ASC, roll_no ASC LIMIT 500",
					$selected_class
				)
			);
		}
		// phpcs:enable

		$students = is_array( $students ) ? $students : array();
	}

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}
	?>

	<div class="ifs-educore-id-engine-root"
		 data-class-map="<?php echo esc_attr( wp_json_encode( $class_sections_map ) ); ?>"
		 data-selected-section="<?php echo esc_attr( $selected_section ); ?>">

		<!-- Filter Form Controls -->
		<div class="ifs-educore-bento-card no-print">
			<h4 class="ifs-educore-id-card-heading">
				<span class="dashicons dashicons-id-alt"></span>
				<?php esc_html_e( 'Student PVC ID Card Generator (Overflow-Protected Vertical - 2x3 Ratio)', 'ifsedu-school-management' ); ?>
			</h4>

			<form method="GET" action="" class="ifs-educore-form-grid-wrapper" id="ifs_educore_id_filter_form">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="students">
				<input type="hidden" name="sub" value="id_card">

				<!-- Class Select -->
				<div class="ifs-educore-input-block">
					<label for="ifs_educore_class_select">
						<?php esc_html_e( 'Select Class', 'ifsedu-school-management' ); ?>
						<span class="ifs-educore-req-asterisk">*</span>
					</label>
					<select name="class_name" id="ifs_educore_class_select" required>
						<option value=""><?php esc_html_e( '-- Select Class --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( array_keys( $class_sections_map ) as $c_name ) : ?>
							<option value="<?php echo esc_attr( $c_name ); ?>" <?php selected( $selected_class, $c_name ); ?>>
								<?php echo esc_html( $c_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<!-- Section Select -->
				<div class="ifs-educore-input-block">
					<label for="ifs_educore_section_select"><?php esc_html_e( 'Select Section', 'ifsedu-school-management' ); ?></label>
					<select name="section_name" id="ifs_educore_section_select">
						<option value=""><?php esc_html_e( '-- All Sections --', 'ifsedu-school-management' ); ?></option>
					</select>
				</div>

				<!-- Single Student Select -->
				<div class="ifs-educore-input-block">
					<label for="ifs_educore_student_select"><?php esc_html_e( 'Single Student (Optional)', 'ifsedu-school-management' ); ?></label>
					<select name="student_id" id="ifs_educore_student_select">
						<option value="0"><?php esc_html_e( '-- All Students in Section --', 'ifsedu-school-management' ); ?></option>
						<?php if ( ! empty( $students ) ) : ?>
							<?php foreach ( $students as $st_item ) : ?>
								<option value="<?php echo absint( $st_item->id ); ?>" <?php selected( $selected_student, absint( $st_item->id ) ); ?>>
									<?php echo esc_html( sprintf( '[Roll %1$s] %2$s (%3$s)', $st_item->roll_no, $st_item->full_name, strtoupper( (string) $st_item->student_id ) ) ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</div>

				<!-- Verification Code Type -->
				<div class="ifs-educore-input-block">
					<label for="ifs_educore_code_type_select"><?php esc_html_e( 'Verification Type', 'ifsedu-school-management' ); ?></label>
					<select name="code_type" id="ifs_educore_code_type_select">
						<option value="barcode" <?php selected( $code_type, 'barcode' ); ?>><?php esc_html_e( 'Barcode Only (Code128)', 'ifsedu-school-management' ); ?></option>
						<option value="qrcode" <?php selected( $code_type, 'qrcode' ); ?>><?php esc_html_e( 'QR Code Only (Profile URL)', 'ifsedu-school-management' ); ?></option>
						<option value="both" <?php selected( $code_type, 'both' ); ?>><?php esc_html_e( 'Both (Barcode + QR)', 'ifsedu-school-management' ); ?></option>
					</select>
				</div>

				<!-- Action Buttons -->
				<div class="ifs-educore-action-block">
					<button type="submit" class="ifs-educore-btn ifs-educore-btn-primary">
						<span class="dashicons dashicons-filter"></span>
						<?php esc_html_e( 'Fetch Cards', 'ifsedu-school-management' ); ?>
					</button>
					<?php if ( ! empty( $students ) ) : ?>
						<button type="button" onclick="educorePrintAllCards();" class="ifs-educore-btn ifs-educore-btn-secondary">
							<span class="dashicons dashicons-printer"></span>
							<?php esc_html_e( 'Print Batch (2x3 Ratio)', 'ifsedu-school-management' ); ?>
						</button>
					<?php endif; ?>
				</div>
			</form>
		</div>

		<!-- Output Cards Grid -->
		<?php if ( '' !== $selected_class ) : ?>
			<div id="ifs-educore-printable-id-area">
				<?php if ( ! empty( $students ) ) : ?>
					<div class="ifs-educore-id-cards-container">
						<?php
						foreach ( $students as $student ) :
							$clean_uid   = sanitize_key( (string) $student->student_id );
							$profile_url = site_url( '/student-verify/?uid=' . rawurlencode( (string) $student->student_id ) );
							$wrapper_id  = 'student-card-' . ( '' !== $clean_uid ? $clean_uid : absint( $student->id ) );
							$emergency   = ! empty( $student->guardian_phone ) ? $student->guardian_phone : $student->student_phone;
							?>
							<div class="ifs-educore-id-card-wrapper" id="<?php echo esc_attr( $wrapper_id ); ?>">

								<div class="ifs-educore-id-card-single-action no-print">
									<button type="button" class="ifs-educore-btn-single-print" onclick="educorePrintSingleCard('<?php echo esc_js( $wrapper_id ); ?>');">
										<span class="dashicons dashicons-printer"></span>
										<?php esc_html_e( 'Print ID', 'ifsedu-school-management' ); ?>
									</button>
								</div>

								<div class="ifs-educore-id-card-box">
									<div class="ifs-educore-id-card-header">
										<?php if ( ! empty( $school_logo ) ) : ?>
											<img src="<?php echo esc_url( (string) $school_logo ); ?>" alt="<?php esc_attr_e( 'Logo', 'ifsedu-school-management' ); ?>" class="ifs-educore-header-logo">
										<?php endif; ?>
										<div class="ifs-educore-header-titles">
											<h6><?php echo esc_html( (string) $school_name ); ?></h6>
											<small><?php echo esc_html( ! empty( $school_tagline ) ? (string) $school_tagline : __( 'Student Identity Card', 'ifsedu-school-management' ) ); ?></small>
										</div>
									</div>

									<div class="ifs-educore-id-card-body">
										<div class="ifs-educore-id-photo-frame">
											<?php if ( ! empty( $student->photo_url ) ) : ?>
												<img src="<?php echo esc_url( (string) $student->photo_url ); ?>" alt="<?php echo esc_attr( (string) $student->full_name ); ?>">
											<?php else : ?>
												<div class="ifs-educore-id-photo-empty"><?php esc_html_e( 'NO PHOTO', 'ifsedu-school-management' ); ?></div>
											<?php endif; ?>
										</div>

										<table class="ifs-educore-id-card-table">
											<tr>
												<td class="lbl"><?php esc_html_e( 'ID No:', 'ifsedu-school-management' ); ?></td>
												<td class="val ifs-educore-id-val-code"><?php echo esc_html( (string) $student->student_id ); ?></td>
											</tr>
											<tr>
												<td class="lbl"><?php esc_html_e( 'Name:', 'ifsedu-school-management' ); ?></td>
												<td class="val ifs-educore-id-val-name"><?php echo esc_html( (string) $student->full_name ); ?></td>
											</tr>
											<tr>
												<td class="lbl"><?php esc_html_e( 'Class:', 'ifsedu-school-management' ); ?></td>
												<td class="val"><?php echo esc_html( (string) $student->class_name ); ?></td>
											</tr>
											<tr>
												<td class="lbl"><?php esc_html_e( 'Section:', 'ifsedu-school-management' ); ?></td>
												<td class="val"><?php echo esc_html( $student->section_name ? (string) $student->section_name : __( 'N/A', 'ifsedu-school-management' ) ); ?></td>
											</tr>
											<tr>
												<td class="lbl"><?php esc_html_e( 'Roll No:', 'ifsedu-school-management' ); ?></td>
												<td class="val">#<?php echo esc_html( (string) $student->roll_no ); ?></td>
											</tr>
											<tr>
												<td class="lbl"><?php esc_html_e( 'Emergency:', 'ifsedu-school-management' ); ?></td>
												<td class="val"><?php echo esc_html( (string) $emergency ); ?></td>
											</tr>
										</table>
									</div>

									<div class="ifs-educore-id-code-area">
										<?php if ( 'barcode' === $code_type || 'both' === $code_type ) : ?>
											<div class="ifs-educore-id-barcode-slot">
												<svg class="ifs-educore-barcode-svg" data-barcode="<?php echo esc_attr( strtoupper( (string) $student->student_id ) ); ?>"></svg>
											</div>
										<?php endif; ?>

										<?php if ( 'qrcode' === $code_type || 'both' === $code_type ) : ?>
											<div class="ifs-educore-qrcode-box" data-qrcode="<?php echo esc_url( $profile_url ); ?>"></div>
										<?php endif; ?>
									</div>

									<div class="ifs-educore-id-card-footer">
										<span><?php esc_html_e( 'Blood:', 'ifsedu-school-management' ); ?> <span class="blood-badge"><?php echo esc_html( $student->blood_group ? (string) $student->blood_group : __( 'N/A', 'ifsedu-school-management' ) ); ?></span></span>
										<div class="ifs-educore-footer-signature-container">
											<?php if ( ! empty( $principal_sig ) ) : ?>
												<img src="<?php echo esc_url( (string) $principal_sig ); ?>" alt="<?php esc_attr_e( 'Signature', 'ifsedu-school-management' ); ?>" class="ifs-educore-footer-sig-img">
											<?php endif; ?>
											<span class="sig-title"><?php esc_html_e( 'Principal Signature', 'ifsedu-school-management' ); ?></span>
										</div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="ifs-educore-id-empty-state no-print">
						<span class="dashicons dashicons-warning ifs-educore-id-empty-icon"></span>
						<p class="ifs-educore-id-empty-text"><?php esc_html_e( 'No active student records found for the selected criteria.', 'ifsedu-school-management' ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}