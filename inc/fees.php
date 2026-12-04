<?php
/**
 * EduCore Fee Management Module Loader
 * File: inc/fees.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enqueue Fee Management Module CSS & JS (fees.css & fees.js)
 */
function educore_enqueue_fees_module_assets( $hook ) {
	if ( strpos( $hook, 'school_management_system' ) === false ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable

	if ( 'fees' === $current_tab || 'school_management_system_fees' === $current_page ) {
		if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
			wp_enqueue_style(
				'educore-fees-css',
				EDUCORE_URL . 'assets/css/fees.css',
				array(),
				EDUCORE_VERSION
			);

			wp_enqueue_script(
				'educore-fees-js',
				EDUCORE_URL . 'assets/js/fees.js',
				array( 'jquery' ),
				EDUCORE_VERSION,
				true
			);

			wp_localize_script(
				'educore-fees-js',
				'educoreFeesVars',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'educore_fees_nonce' ),
				)
			);
		}
	}
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_fees_module_assets' );

/**
 * Load All Fee Sub-Modules
 */
$educore_fees_dir = plugin_dir_path( __FILE__ ) . 'fees/';

$educore_fee_files = array(
	'fees-tabs.php',
	'fees-list.php',
	'fees-collect.php',
	'fees-invoice-print.php',
	'fees-view.php',
);

foreach ( $educore_fee_files as $educore_file ) {
	$educore_file_path = $educore_fees_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Fees Error: Missing file ' . $educore_file_path );
	}
}