<?php
/**
 * Master Users & Roles Management Module Loader
 * File: inc/users.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_users_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized to manage Users & Roles.
	 *
	 * @return bool
	 */
	function educore_users_user_can_access() {
		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true ) ) {
			return true;
		}
		if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'administrator', 'academic_coordinator', 'principal', 'vice_principal' ) ) ) {
			return true;
		}
		return false;
	}
}

if ( ! function_exists( 'educore_enqueue_users_module_assets' ) ) {
	/**
	 * Enqueue Users & Roles Module CSS & JS (users.css & users.js)
	 *
	 * @param string $hook Current admin page hook.
	 */
	function educore_enqueue_users_module_assets( $hook ) {
		if ( false === strpos( $hook, 'school_management_system' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:enable

		if ( 'users' === $current_tab || 'school_management_system_users' === $current_page ) {
			if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
				wp_enqueue_style(
					'educore-users-css',
					EDUCORE_URL . 'assets/css/users.css',
					array(),
					EDUCORE_VERSION
				);

				wp_enqueue_script(
					'educore-users-js',
					EDUCORE_URL . 'assets/js/users.js',
					array( 'jquery' ),
					EDUCORE_VERSION,
					true
				);

				wp_localize_script(
					'educore-users-js',
					'educoreUsersVars',
					array(
						'ajax_url' => admin_url( 'admin-ajax.php' ),
						'nonce'    => wp_create_nonce( 'educore_users_nonce' ),
					)
				);
			}
		}
	}
	add_action( 'admin_enqueue_scripts', 'educore_enqueue_users_module_assets' );
}

$educore_users_dir  = defined( 'EDUCORE_PATH' ) ? EDUCORE_PATH . 'inc/users/' : plugin_dir_path( __FILE__ ) . 'users/';
$educore_user_files = array(
	'user-tab.php',
	'all-users.php',
	'add-user.php',
	'view-user.php',
);

foreach ( $educore_user_files as $educore_file ) {
	$educore_file_path = $educore_users_dir . $educore_file;
	if ( file_exists( $educore_file_path ) ) {
		require_once $educore_file_path;
	} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( 'EduCore Users Error: Missing file ' . $educore_file_path );
	}
}