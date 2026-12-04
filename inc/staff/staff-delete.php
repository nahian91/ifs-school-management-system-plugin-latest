<?php
/**
 * Staff Member Deletion Handler
 * File: inc/staff/staff-delete.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_staff_delete_maybe_remove_local_photo' ) ) {
	/**
	 * Safely delete local uploaded staff photo if inside WordPress uploads directory.
	 *
	 * @param string $photo_url Profile image URL.
	 */
	function educore_staff_delete_maybe_remove_local_photo( string $photo_url ): void {
		if ( '' === $photo_url ) {
			return;
		}
		$upload_dir = wp_get_upload_dir();
		if ( empty( $upload_dir['baseurl'] ) || empty( $upload_dir['basedir'] ) ) {
			return;
		}
		if ( 0 === strpos( $photo_url, $upload_dir['baseurl'] ) ) {
			$rel_path  = ltrim( substr( $photo_url, strlen( $upload_dir['baseurl'] ) ), '/' );
			$full_path = wp_normalize_path( trailingslashit( $upload_dir['basedir'] ) . $rel_path );
			$base_path = wp_normalize_path( trailingslashit( $upload_dir['basedir'] ) );

			if ( 0 === strpos( $full_path, $base_path ) && file_exists( $full_path ) ) {
				wp_delete_file( $full_path );
			}
		}
	}
}

/**
 * Handle Staff Member Deletion & Secure Redirection
 */
function educore_staff_delete_action() {
	global $wpdb;

	$can_access = function_exists( 'educore_staff_user_can_access' ) ? educore_staff_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have permission to delete staff profiles.', 'ifsedu-school-management' ) );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$staff_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	// phpcs:enable

	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'delete_staff_' . $staff_id ) ) {
		wp_die( esc_html__( 'Security check failed. You do not have permission to delete this record.', 'ifsedu-school-management' ) );
	}

	if ( $staff_id > 0 ) {
		$table_name = $wpdb->prefix . 'sms_staff';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$staff = $wpdb->get_row( $wpdb->prepare( "SELECT full_name, profile_image FROM `{$table_name}` WHERE id = %d LIMIT 1", $staff_id ) );
		// phpcs:enable

		if ( $staff ) {
			if ( function_exists( 'educore_log_activity' ) ) {
				/* translators: %s: Staff full name */
				educore_log_activity( sprintf( __( 'Deleted staff record: %s', 'ifsedu-school-management' ), $staff->full_name ) );
			}

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$deleted = $wpdb->delete( $table_name, array( 'id' => $staff_id ), array( '%d' ) );
			// phpcs:enable

			if ( $deleted && ! empty( $staff->profile_image ) ) {
				educore_staff_delete_maybe_remove_local_photo( (string) $staff->profile_image );
			}
		}
	}

	$redirect_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'staff',
			'sub'  => 'list',
			'msg'  => 'deleted',
		),
		admin_url( 'admin.php' )
	);

	if ( ! headers_sent() ) {
		wp_safe_redirect( $redirect_url );
		exit;
	} else {
		echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $redirect_url ) ) . ';</script>';
		exit;
	}
}