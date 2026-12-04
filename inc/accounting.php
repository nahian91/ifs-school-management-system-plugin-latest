<?php
/**
 * Master Accounting Module Loader
 * File: inc/accounting.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access safety buffer.
}

/**
 * Enqueue Accounting Module CSS & JS (accounting.css & accounting.js)
 */
function educore_enqueue_accounting_module_assets( $hook ) {
	if ( strpos( $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable

	if ( 'accounting' === $current_tab || 'school_management_system_accounting' === $current_page ) {
		if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
			wp_enqueue_style(
				'educore-accounting-css',
				EDUCORE_URL . 'assets/css/accounting.css',
				array(),
				EDUCORE_VERSION
			);

			wp_enqueue_script(
				'educore-accounting-js',
				EDUCORE_URL . 'assets/js/accounting.js',
				array( 'jquery' ),
				EDUCORE_VERSION,
				true
			);

			wp_localize_script(
				'educore-accounting-js',
				'educoreAccountingVars',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'educore_accounting_nonce' ),
				)
			);
		}
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_accounting_module_assets' );

/**
 * Load All Accounting Sub-Modules
 */
$educore_accounting_dir = plugin_dir_path( __FILE__ ) . 'accounting/';

$educore_accounting_files = array(
	'accounting-delete.php',
	'accounting-add-edit.php',
	'accounting-list.php',
	'accounting-view.php',
	'accounting-tab.php',
);

foreach ( $educore_accounting_files as $educore_file ) {
	$educore_file_path = $educore_accounting_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Accounting Error: Missing file ' . $educore_file_path );
	}
}