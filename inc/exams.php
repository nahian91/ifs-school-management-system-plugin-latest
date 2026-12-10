<?php
/**
 * Master Exams Module Loader
 * File: inc/exams.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enqueue Exams Module CSS & JS (exams.css & exams.js)
 */
function educore_enqueue_exams_module_assets( $hook ) {
	if ( strpos( (string) $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable

	if ( 'exams' === $current_tab || 'school_management_system_exams' === $current_page ) {
		if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
			wp_enqueue_style(
				'educore-exams-css',
				EDUCORE_URL . 'assets/css/exams.css',
				array(),
				EDUCORE_VERSION
			);

			wp_enqueue_script(
				'educore-exams-js',
				EDUCORE_URL . 'assets/js/exams.js',
				array( 'jquery' ),
				EDUCORE_VERSION,
				true
			);

			wp_localize_script(
				'educore-exams-js',
				'educoreExamsVars',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'educore_exams_nonce' ),
				)
			);
		}
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_exams_module_assets' );

/**
 * Load Exams Router & Sub-Modules
 */
$educore_exams_file_path = defined( 'EDUCORE_PATH' )
	? EDUCORE_PATH . 'inc/exams/exams-tabs.php'
	: plugin_dir_path( __FILE__ ) . 'exams/exams-tabs.php';

if ( file_exists( $educore_exams_file_path ) ) {
	require_once $educore_exams_file_path;
} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	error_log( 'EduCore Exams Error: Missing file ' . $educore_exams_file_path );
}