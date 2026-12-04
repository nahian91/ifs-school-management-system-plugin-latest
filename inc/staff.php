<?php
/**
 * Master Staff & HR Module Loader
 * File: inc/staff.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enqueue Staff & HR Module CSS & JS (staff.css & staff.js)
 *
 * @param string $hook Current admin page hook.
 */
function educore_enqueue_staff_module_assets( $hook ) {
	if ( strpos( $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable

	if ( 'staff' === $current_tab || 'school_management_system_staff' === $current_page ) {
		if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
			wp_enqueue_style(
				'educore-staff-css',
				EDUCORE_URL . 'assets/css/staff.css',
				array(),
				EDUCORE_VERSION
			);

			wp_enqueue_script(
				'educore-staff-js',
				EDUCORE_URL . 'assets/js/staff.js',
				array( 'jquery' ),
				EDUCORE_VERSION,
				true
			);

			wp_localize_script(
				'educore-staff-js',
				'educoreStaffVars',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'educore_staff_nonce' ),
				)
			);
		}
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_staff_module_assets' );

/**
 * Load Staff & HR Sub-Modules
 */
$educore_staff_dir = plugin_dir_path( __FILE__ ) . 'staff/';

$educore_staff_files = array(
	'staff-tabs.php',
	'staff-list.php',
	'staff-add-edit.php',
	'staff-delete.php',
	'staff-view.php',
	'staff-card.php',
);

foreach ( $educore_staff_files as $educore_file ) {
	$educore_file_path = $educore_staff_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Staff Error: Missing file ' . $educore_file_path );
	}
}