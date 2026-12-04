<?php
/**
 * Master Students & Admissions Module Loader
 * File: inc/students.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enqueue Master Student Module CSS & JS (student.css & student.js)
 */
function educore_enqueue_student_module_assets( $hook ) {
	if ( strpos( $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( 'students' === $current_tab || 'school_management_system_students' === $current_page ) {
		wp_enqueue_style(
			'educore-student-css',
			EDUCORE_URL . 'assets/css/student.css',
			array(),
			EDUCORE_VERSION
		);

		wp_enqueue_script(
			'educore-student-js',
			EDUCORE_URL . 'assets/js/student.js',
			array( 'jquery' ),
			EDUCORE_VERSION,
			true
		);

		wp_localize_script(
			'educore-student-js',
			'educoreStudentVars',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'educore_student_nonce' ),
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_student_module_assets' );

/**
 * Load All Student Sub-Modules
 */
$educore_students_dir = plugin_dir_path( __FILE__ ) . 'students/';

$educore_student_files = array(
	'student-delete.php',
	'student-tabs.php',
	'student-list.php',
	'student-add-edit.php',
	'student-view.php',
	'student-admit-card.php',
	'student-id-card.php',
	'student-certificate.php',
	'student-promotion.php',
);

foreach ( $educore_student_files as $educore_file ) {
	$educore_file_path = $educore_students_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Students Error: Missing file ' . $educore_file_path );
	}
}