<?php
/**
 * Notice & Event Deletion Handler
 * File: inc/notices/notice-delete.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Notice & Event Deletion Action Handler
 *
 * @param string $type Content type ('notice' or 'events').
 */
function educore_notice_events_delete_action( $type = 'notice' ) {
	global $wpdb;
	$table_notices = $wpdb->prefix . 'sms_notices';

	$can_access = function_exists( 'educore_notices_user_can_access' ) ? educore_notices_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ) );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	$_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	// phpcs:enable

	if ( $id > 0 && wp_verify_nonce( $_nonce, 'delete_item_' . $id ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$existing_item = $wpdb->get_row( $wpdb->prepare( "SELECT title, notice_type FROM `{$table_notices}` WHERE id = %d LIMIT 1", $id ) );
		$deleted       = $wpdb->delete( $table_notices, array( 'id' => $id ), array( '%d' ) );
		// phpcs:enable

		if ( $deleted && function_exists( 'educore_log_activity' ) ) {
			$item_title = ( $existing_item && ! empty( $existing_item->title ) ) ? (string) $existing_item->title : '#' . $id;
			/* translators: %s: Notice or event title */
			educore_log_activity( sprintf( __( 'Deleted notice/event record: %s', 'ifsedu-school-management' ), $item_title ) );
		}
	}

	$slug       = ( 'events' === $type || 'event' === $type ) ? 'events' : 'notice';
	$target_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=' . $slug . '&sub=list' );

	if ( function_exists( 'educore_safe_redirect' ) ) {
		educore_safe_redirect( $target_url );
	} elseif ( ! headers_sent() ) {
		wp_safe_redirect( $target_url );
		exit;
	} else {
		echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $target_url ) ) . ';</script>';
		exit;
	}
}