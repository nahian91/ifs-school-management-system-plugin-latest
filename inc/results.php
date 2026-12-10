<?php
/**
 * Academic Results & Evaluation Matrix Module Router
 * File: inc/results.php
 * Subtabs: Marks Entry Matrix, Mark Report, Progress & Tabulation Sheet, Merit List & Positions
 * Custom Prefixes Applied: dpt-, afdp-
 * Text Domain: ifsedu-school-management
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enqueue Results Module CSS & JS (results.css & results.js)
 *
 * @param string $hook Current admin page hook.
 */
function educore_enqueue_results_module_assets( string $hook ): void {
	if ( strpos( $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable

	if ( 'results' === $current_tab || 'school_management_system_results' === $current_page ) {
		if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
			wp_enqueue_style(
				'educore-results-css',
				EDUCORE_URL . 'assets/css/results.css',
				array(),
				EDUCORE_VERSION
			);

			wp_enqueue_script(
				'educore-results-js',
				EDUCORE_URL . 'assets/js/results.js',
				array( 'jquery' ),
				EDUCORE_VERSION,
				true
			);

			wp_localize_script(
				'educore-results-js',
				'educoreResultsVars',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'educore_results_nonce' ),
				)
			);
		}
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_results_module_assets' );

// Load Modular Dependency Sub-Files.
$educore_results_dir = defined( 'EDUCORE_PATH' ) ? EDUCORE_PATH . 'inc/results/' : plugin_dir_path( __FILE__ ) . 'results/';

$educore_result_subfiles = array(
	'exams-marks.php',
	'exams-mark-report.php',
	'exams-report.php',
	'exams-merit.php',
);

foreach ( $educore_result_subfiles as $educore_res_file ) {
	$educore_res_path = $educore_results_dir . $educore_res_file;
	if ( file_exists( $educore_res_path ) ) {
		require_once $educore_res_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Results Error: Missing file ' . $educore_res_path );
	}
}

/**
 * Main Results Tab View Router
 */
function educore_results_tab(): void {
	global $wpdb;

	$current_user = wp_get_current_user();
	if ( ! $current_user || ! $current_user->exists() ) {
		wp_die( esc_html__( 'You must be logged in to access examination marks & results.', 'ifsedu-school-management' ) );
	}

	$table_staff = $wpdb->prefix . 'sms_staff';
	$user_email  = ! empty( $current_user->user_email ) ? $current_user->user_email : '';

	// 1. Strict Procedural Role Capability Validations.
	$is_admin = current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true );

	$is_staff = false;
	if ( function_exists( 'educore_has_access' ) ) {
		$is_staff = educore_has_access( array( 'teacher', 'staff', 'operator', 'instructor', 'academic_coordinator' ) );
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	if ( ! $is_staff && ! $is_admin ) {
		if ( ! empty( $user_email ) ) {
			$staff_exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM `{$table_staff}` WHERE status = 'Active' AND (wp_user_id = %d OR email = %s) LIMIT 1",
					$current_user->ID,
					$user_email
				)
			);
		} else {
			$staff_exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM `{$table_staff}` WHERE status = 'Active' AND wp_user_id = %d LIMIT 1",
					$current_user->ID
				)
			);
		}
		if ( $staff_exists ) {
			$is_staff = true;
		}
	}
	// phpcs:enable

	if ( ! $is_admin && ! $is_staff ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access examination marks & results.', 'ifsedu-school-management' ) );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$sub_tab = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'marks';
	// phpcs:enable

	$allowed_teacher_tabs = array( 'marks', 'mark-report', 'report' );
	if ( ! $is_admin && ! in_array( $sub_tab, $allowed_teacher_tabs, true ) ) {
		$sub_tab = 'marks';
	}

	$assigned_teacher_info = array();
	if ( ! $is_admin ) {
		$table_teacher_subjects = $wpdb->prefix . 'sms_teacher_subjects';
		$table_subjects         = $wpdb->prefix . 'sms_subjects';
		$table_units            = $wpdb->prefix . 'sms_academic_units';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( ! empty( $user_email ) ) {
			$teacher_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM `{$table_staff}` WHERE status = 'Active' AND (wp_user_id = %d OR email = %s) LIMIT 1",
					$current_user->ID,
					$user_email
				)
			);
		} else {
			$teacher_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM `{$table_staff}` WHERE status = 'Active' AND wp_user_id = %d LIMIT 1",
					$current_user->ID
				)
			);
		}

		if ( $teacher_id ) {
			$assigned_teacher_info = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT u.class_name, u.section_name, s.subject_name, s.subject_code 
					 FROM `{$table_teacher_subjects}` ts
					 INNER JOIN `{$table_units}` u ON ts.class_id = u.id
					 INNER JOIN `{$table_subjects}` s ON ts.subject_id = s.id
					 WHERE ts.teacher_id = %d AND u.class_name != ''
					 ORDER BY CAST(u.class_name AS UNSIGNED) ASC, u.class_name ASC, s.subject_name ASC",
					$teacher_id
				)
			);
		}
		// phpcs:enable
	}

	$marks_url       = admin_url( 'admin.php?page=school_management_system&tab=results&sub=marks' );
	$mark_report_url = admin_url( 'admin.php?page=school_management_system&tab=results&sub=mark-report' );
	$report_url      = admin_url( 'admin.php?page=school_management_system&tab=results&sub=report' );
	$merit_url       = admin_url( 'admin.php?page=school_management_system&tab=results&sub=merit' );
	?>

	<div class="dpt-results-nav-root">

		<!-- Top Sub-Navigation Menu Bar -->
		<div class="afdp-results-nav-bar no-print">
			<div class="dpt-nav-button-group">
				<a href="<?php echo esc_url( $marks_url ); ?>" 
				   class="dpt-nav-link <?php echo ( 'marks' === $sub_tab ) ? 'dpt-nav-link-active' : 'dpt-nav-link-inactive'; ?>">
					<span class="dashicons dashicons-edit"></span>
					<?php esc_html_e( 'Marks Entry Matrix', 'ifsedu-school-management' ); ?>
				</a>

				<a href="<?php echo esc_url( $mark_report_url ); ?>" 
				   class="dpt-nav-link <?php echo ( 'mark-report' === $sub_tab ) ? 'dpt-nav-link-active' : 'dpt-nav-link-inactive'; ?>">
					<span class="dashicons dashicons-media-document"></span>
					<?php esc_html_e( 'Mark Report', 'ifsedu-school-management' ); ?>
				</a>

				<a href="<?php echo esc_url( $report_url ); ?>" 
				   class="dpt-nav-link <?php echo ( 'report' === $sub_tab ) ? 'dpt-nav-link-active' : 'dpt-nav-link-inactive'; ?>">
					<span class="dashicons dashicons-clipboard"></span>
					<?php esc_html_e( 'Progress & Tabulation Sheet', 'ifsedu-school-management' ); ?>
				</a>

				<?php if ( $is_admin ) : ?>
					<a href="<?php echo esc_url( $merit_url ); ?>" 
					   class="dpt-nav-link <?php echo ( 'merit' === $sub_tab ) ? 'dpt-nav-link-active' : 'dpt-nav-link-inactive'; ?>">
						<span class="dashicons dashicons-awards"></span>
						<?php esc_html_e( 'Merit List & Positions', 'ifsedu-school-management' ); ?>
					</a>
				<?php endif; ?>
			</div>

			<div>
				<?php if ( ! $is_admin && ! empty( $assigned_teacher_info ) ) : ?>
					<span class="dpt-assigned-context-pill">
						<span class="dashicons dashicons-welcome-learn-more"></span>
						<?php
						printf(
							/* translators: %d: Number of subject allocations assigned to the teacher */
							esc_html__( 'Assigned Subjects: %d Allocations', 'ifsedu-school-management' ),
							count( $assigned_teacher_info )
						);
						?>
					</span>
				<?php endif; ?>
			</div>
		</div>

		<!-- System Sub-View Execution Core -->
		<div class="dpt-module-viewport-container">
			<?php
			switch ( $sub_tab ) {
				case 'mark-report':
					if ( function_exists( 'educore_exam_mark_report_view' ) ) {
						educore_exam_mark_report_view();
					} else {
						echo '<div class="afdp-notice-card">' . esc_html__( 'Mark Report module is initializing.', 'ifsedu-school-management' ) . '</div>';
					}
					break;

				case 'report':
					if ( function_exists( 'educore_exams_report_view' ) ) {
						educore_exams_report_view();
					} else {
						echo '<div class="afdp-notice-card">' . esc_html__( 'Progress & Tabulation Sheet module is initializing.', 'ifsedu-school-management' ) . '</div>';
					}
					break;

				case 'merit':
					if ( $is_admin ) {
						if ( function_exists( 'educore_merit_list_view' ) ) {
							educore_merit_list_view();
						} else {
							echo '<div class="afdp-notice-card">' . esc_html__( 'Merit List module is initializing.', 'ifsedu-school-management' ) . '</div>';
						}
					}
					break;

				case 'marks':
				default:
					if ( function_exists( 'educore_exams_marks_view' ) ) {
						educore_exams_marks_view();
					} else {
						echo '<div class="afdp-notice-card">' . esc_html__( 'Marks Entry Matrix module is initializing.', 'ifsedu-school-management' ) . '</div>';
					}
					break;
			}
			?>
		</div>
	</div>
	<?php
}