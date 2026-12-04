<?php
/**
 * Master Notices & Events Module Loader
 * File: inc/notices.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_notices_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized to manage Notices & Events.
	 *
	 * @return bool
	 */
	function educore_notices_user_can_access() {
		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true ) ) {
			return true;
		}
		if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'administrator', 'academic_coordinator', 'principal', 'vice_principal', 'teacher' ) ) ) {
			return true;
		}
		return false;
	}
}

if ( ! function_exists( 'educore_enqueue_notices_module_assets' ) ) {
	/**
	 * Enqueue Notices & Events Module CSS & JS (notices.css & notices.js)
	 *
	 * @param string $hook Current admin page hook.
	 */
	function educore_enqueue_notices_module_assets( $hook ) {
		if ( strpos( $hook, 'school_management_system' ) === false ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:enable

		if ( 'notices' === $current_tab || 'school_management_system_notices' === $current_page ) {
			if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
				wp_enqueue_style(
					'educore-notices-css',
					EDUCORE_URL . 'assets/css/notices.css',
					array(),
					EDUCORE_VERSION
				);

				wp_enqueue_script(
					'educore-notices-js',
					EDUCORE_URL . 'assets/js/notices.js',
					array( 'jquery' ),
					EDUCORE_VERSION,
					true
				);

				wp_localize_script(
					'educore-notices-js',
					'educoreNoticesVars',
					array(
						'ajax_url' => admin_url( 'admin-ajax.php' ),
						'nonce'    => wp_create_nonce( 'educore_notices_nonce' ),
					)
				);
			}
		}
	}
	add_action( 'admin_enqueue_scripts', 'educore_enqueue_notices_module_assets' );
}

$educore_notices_dir = defined( 'EDUCORE_PATH' ) ? EDUCORE_PATH . 'inc/notices/' : plugin_dir_path( __FILE__ ) . 'notices/';

$educore_notice_files = array(
	'notice-tab.php',
	'notice-list.php',
	'notice-add-edit.php',
	'notice-view.php',
	'notice-delete.php',
	'gallery.php',
);

foreach ( $educore_notice_files as $educore_file ) {
	$educore_file_path = $educore_notices_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Notices Error: Missing file ' . $educore_file_path );
	}
}