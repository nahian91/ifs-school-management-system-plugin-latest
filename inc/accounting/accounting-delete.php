<?php
/**
 * Accounting Entry Deletion Handler
 * File: inc/accounting/accounting-delete.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access safety buffer.
}

/**
 * Helper: Check whether current user is authorized to delete accounting entries.
 */
function educore_acct_delete_user_can_access() {
	global $wpdb;
	$current_user = wp_get_current_user();
	if ( ! $current_user || ! $current_user->exists() ) {
		return false;
	}
	if ( current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true ) ) {
		return true;
	}
	if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'accountant', 'accounts_officer', 'finance' ) ) ) {
		return true;
	}
	$table_staff = $wpdb->prefix . 'sms_staff';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$staff_row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT designation, staff_type FROM `{$table_staff}` WHERE status = 'Active' AND (wp_user_id = %d OR email = %s) LIMIT 1",
			$current_user->ID,
			$current_user->user_email
		)
	);
	// phpcs:enable
	if ( $staff_row ) {
		$desig = strtolower( (string) ( $staff_row->designation . ' ' . $staff_row->staff_type ) );
		if ( false !== strpos( $desig, 'account' ) || false !== strpos( $desig, 'finance' ) || false !== strpos( $desig, 'cash' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Helper: Delete local uploaded voucher attachment file if inside WordPress uploads dir.
 *
 * @param string $attachment_url Attachment URL.
 */
function educore_acct_maybe_remove_local_file( $attachment_url ) {
	if ( empty( $attachment_url ) ) {
		return;
	}
	$upload_dir = wp_get_upload_dir();
	if ( empty( $upload_dir['baseurl'] ) || empty( $upload_dir['basedir'] ) ) {
		return;
	}
	if ( 0 === strpos( $attachment_url, $upload_dir['baseurl'] ) ) {
		$rel_path  = ltrim( substr( $attachment_url, strlen( $upload_dir['baseurl'] ) ), '/' );
		$full_path = wp_normalize_path( trailingslashit( $upload_dir['basedir'] ) . $rel_path );
		$base_path = wp_normalize_path( trailingslashit( $upload_dir['basedir'] ) );

		if ( 0 === strpos( $full_path, $base_path ) && file_exists( $full_path ) ) {
			wp_delete_file( $full_path );
		}
	}
}

/**
 * Handle Accounting Ledger Entry Deletion & Secure Redirection
 */
function educore_accounting_delete_handler() {
	global $wpdb;

	if ( ! educore_acct_delete_user_can_access() ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to delete accounting records.', 'ifsedu-school-management' ) );
	}

	$table_accounting = $wpdb->prefix . 'sms_accounting';

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$delete_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$nonce     = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	// phpcs:enable

	if ( $delete_id > 0 && ! empty( $nonce ) && wp_verify_nonce( $nonce, 'delete_acct_' . $delete_id ) ) {

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$entry = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT voucher_no, title, amount, attachment_url FROM `{$table_accounting}` WHERE id = %d LIMIT 1",
				$delete_id
			)
		);

		if ( $entry ) {
			if ( function_exists( 'educore_log_activity' ) ) {
				/* translators: 1: Voucher number, 2: Voucher title, 3: Amount */
				educore_log_activity( sprintf( __( 'Deleted Accounting Ledger Entry: (%1$s) %2$s - Amount: %3$.2f', 'ifsedu-school-management' ), $entry->voucher_no, $entry->title, $entry->amount ) );
			}

			$deleted = $wpdb->delete( $table_accounting, array( 'id' => $delete_id ), array( '%d' ) );

			if ( $deleted && ! empty( $entry->attachment_url ) ) {
				educore_acct_maybe_remove_local_file( (string) $entry->attachment_url );
			}
		}
		// phpcs:enable

		$redirect_url = add_query_arg(
			array(
				'page' => 'school_management_system',
				'tab'  => 'accounting',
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
	} else {
		wp_die( esc_html__( 'Security check failed or invalid transaction entry ID.', 'ifsedu-school-management' ) );
	}
}