<?php
/**
 * Master Attendance Module Loader
 * File: inc/attendance.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enqueue Attendance Module CSS & JS (attendance.css & attendance.js)
 */
function educore_enqueue_attendance_module_assets( $hook ) {
	if ( strpos( $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable

	if ( 'attendance' === $current_tab || 'school_management_system_attendance' === $current_page ) {
		wp_enqueue_style(
			'educore-attendance-css',
			EDUCORE_URL . 'assets/css/attendance.css',
			array(),
			EDUCORE_VERSION
		);

		wp_enqueue_script(
			'educore-attendance-js',
			EDUCORE_URL . 'assets/js/attendance.js',
			array( 'jquery' ),
			EDUCORE_VERSION,
			true
		);

		wp_localize_script(
			'educore-attendance-js',
			'educoreAttendanceVars',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'educore_attendance_nonce' ),
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_attendance_module_assets' );

/**
 * Load All Attendance Sub-Modules
 */
$educore_attendance_dir = plugin_dir_path( __FILE__ ) . 'attendance/';

$educore_attendance_files = array(
	'attendance-ajax.php',
	'attendance-daily.php',
	'attendance-monthly.php',
	'attendance-reports.php',
	'attendance-tab.php',
);

foreach ( $educore_attendance_files as $educore_file ) {
	$educore_file_path = $educore_attendance_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Attendance Error: Missing file ' . $educore_file_path );
	}
}