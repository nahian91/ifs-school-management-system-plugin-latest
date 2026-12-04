<?php
/**
 * View User Profile & Associated Records View
 * File: inc/users/user-view.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render Detailed User Profile & Associated Records View
 *
 * @param string $base_url Base URL for users navigation.
 */
function ifs_educore_render_user_view( $base_url ) {
	global $wpdb;

	$can_access = function_exists( 'educore_users_user_can_access' )
		? educore_users_user_can_access()
		: ( current_user_can( 'manage_options' ) || current_user_can( 'list_users' ) || current_user_can( 'edit_users' ) );

	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to view system users.', 'ifsedu-school-management' ) );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
	// phpcs:enable

	$target_user = get_userdata( $user_id );
	$back_url    = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'users',
			'sub'  => 'list',
		),
		admin_url( 'admin.php' )
	);

	if ( ! $target_user ) {
		?>
		<div class="ifs-educore-users-root">
			<div class="ifs-educore-bento-card ifs-educore-not-found-card">
				<p class="ifs-educore-not-found-msg">
					<?php esc_html_e( 'Error: The requested user account could not be found.', 'ifsedu-school-management' ); ?>
				</p>
				<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-primary ifs-educore-btn-inline-link">
					<span class="dashicons dashicons-arrow-left-alt"></span>
					<?php esc_html_e( 'Back to Users Directory', 'ifsedu-school-management' ); ?>
				</a>
			</div>
		</div>
		<?php
		return;
	}

	$user_roles   = (array) $target_user->roles;
	$primary_role = ! empty( $user_roles ) ? (string) reset( $user_roles ) : 'none';

	$role_labels = array(
		'administrator'  => __( 'Administrator', 'ifsedu-school-management' ),
		'teacher'        => __( 'Teacher', 'ifsedu-school-management' ),
		'accountant'     => __( 'Accountant', 'ifsedu-school-management' ),
		'staff'          => __( 'Office Staff / Officer', 'ifsedu-school-management' ),
		'governing_body' => __( 'Governing Body', 'ifsedu-school-management' ),
	);
	$display_role_label = isset( $role_labels[ $primary_role ] ) ? $role_labels[ $primary_role ] : ucfirst( $primary_role );

	$user_nickname = get_user_meta( $user_id, 'nickname', true );
	$user_desc     = get_user_meta( $user_id, 'description', true );
	$user_website  = $target_user->user_url;

	$table_staff = $wpdb->prefix . 'sms_staff';
	$table_audit = $wpdb->prefix . 'sms_audit_logs';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$linked_staff    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_staff}` WHERE wp_user_id = %d LIMIT 1", $user_id ) );
	$user_audit_logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table_audit}` WHERE user_id = %d ORDER BY timestamp DESC LIMIT 10", $user_id ) );
	// phpcs:enable
	$user_audit_logs = is_array( $user_audit_logs ) ? $user_audit_logs : array();

	$last_login           = get_user_meta( $user_id, 'educore_last_login', true );
	$last_login_formatted = ! empty( $last_login ) ? date_i18n( 'd M Y, h:i A', strtotime( (string) $last_login ) ) : __( 'Never recorded', 'ifsedu-school-management' );

	$display_name_source = $target_user->display_name ? $target_user->display_name : $target_user->user_login;
	$initial             = function_exists( 'mb_substr' )
		? mb_substr( (string) $display_name_source, 0, 1, 'UTF-8' )
		: substr( (string) $display_name_source, 0, 1 );
	$reg_time            = ! empty( $target_user->user_registered ) ? strtotime( $target_user->user_registered ) : false;
	$reg_date            = $reg_time ? date_i18n( 'd M Y, h:i A', $reg_time ) : '—';
	$edit_user_url       = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'users',
			'sub'  => 'edit',
			'id'   => $user_id,
		),
		admin_url( 'admin.php' )
	);
	?>

	<div class="ifs-educore-user-form-root">
		<div class="ifs-educore-bento-card">

			<div class="ifs-educore-profile-header-card">
				<div class="ifs-educore-profile-identity">
					<div class="ifs-educore-profile-avatar">
						<?php if ( $linked_staff && ! empty( $linked_staff->profile_image ) ) : ?>
							<img src="<?php echo esc_url( (string) $linked_staff->profile_image ); ?>" alt="<?php echo esc_attr( (string) $target_user->display_name ); ?>">
						<?php else : ?>
							<?php echo esc_html( strtoupper( (string) $initial ) ); ?>
						<?php endif; ?>
					</div>
					<div>
						<h3 class="ifs-educore-form-title ifs-educore-profile-title">
							<?php echo esc_html( trim( $target_user->first_name . ' ' . $target_user->last_name ) ?: $target_user->user_login ); ?>
						</h3>
						<span class="ifs-educore-profile-role-pill">
							<?php echo esc_html( $display_role_label ); ?>
						</span>
					</div>
				</div>

				<div>
					<a href="<?php echo esc_url( $edit_user_url ); ?>" class="ifs-educore-btn-primary ifs-educore-btn-inline-link">
						<span class="dashicons dashicons-edit"></span>
						<?php esc_html_e( 'Edit Profile', 'ifsedu-school-management' ); ?>
					</a>
				</div>
			</div>

			<div class="ifs-educore-form-grid">

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Username (Login ID)', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<?php echo esc_html( $target_user->user_login ); ?>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Email Address', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<a href="mailto:<?php echo esc_attr( $target_user->user_email ); ?>" class="ifs-educore-profile-link">
							<?php echo esc_html( $target_user->user_email ); ?>
						</a>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'First Name', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<?php echo esc_html( $target_user->first_name ?: '—' ); ?>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Last Name', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<?php echo esc_html( $target_user->last_name ?: '—' ); ?>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Nickname', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<?php echo esc_html( $user_nickname ?: '—' ); ?>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Website / Profile URL', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box is-url">
						<?php if ( ! empty( $user_website ) ) : ?>
							<a href="<?php echo esc_url( $user_website ); ?>" target="_blank" rel="noopener noreferrer" class="ifs-educore-profile-link">
								<?php echo esc_html( $user_website ); ?>
							</a>
						<?php else : ?>
							—
						<?php endif; ?>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Last System Login', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<?php echo esc_html( $last_login_formatted ); ?>
					</div>
				</div>

				<div class="ifs-educore-field-group">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Account Registration Date', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-profile-meta-box">
						<?php echo esc_html( $reg_date ); ?>
					</div>
				</div>

			</div>

			<?php if ( ! empty( $user_desc ) ) : ?>
				<div class="ifs-educore-bio-section">
					<label class="ifs-educore-field-label"><?php esc_html_e( 'Biographical Info / Notes', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-bio-box">
						<?php echo esc_html( (string) $user_desc ); ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $linked_staff ) : ?>
				<div class="ifs-educore-linked-staff-section">
					<h4 class="ifs-educore-section-heading">
						<?php esc_html_e( 'Linked Staff / HR Profile Details', 'ifsedu-school-management' ); ?>
					</h4>

					<div class="ifs-educore-form-grid">
						<div class="ifs-educore-field-group">
							<label class="ifs-educore-field-label"><?php esc_html_e( 'Staff ID Code', 'ifsedu-school-management' ); ?></label>
							<div class="ifs-educore-profile-meta-box">
								<?php echo esc_html( (string) $linked_staff->staff_id ); ?>
							</div>
						</div>

						<div class="ifs-educore-field-group">
							<label class="ifs-educore-field-label"><?php esc_html_e( 'Designation', 'ifsedu-school-management' ); ?></label>
							<div class="ifs-educore-profile-meta-box">
								<?php echo esc_html( (string) $linked_staff->designation ); ?>
							</div>
						</div>

						<div class="ifs-educore-field-group">
							<label class="ifs-educore-field-label"><?php esc_html_e( 'Phone Number', 'ifsedu-school-management' ); ?></label>
							<div class="ifs-educore-profile-meta-box">
								<?php echo esc_html( (string) $linked_staff->phone ); ?>
							</div>
						</div>

						<div class="ifs-educore-field-group">
							<label class="ifs-educore-field-label"><?php esc_html_e( 'Employment Status', 'ifsedu-school-management' ); ?></label>
							<div class="ifs-educore-profile-meta-box">
								<?php echo esc_html( (string) $linked_staff->status ); ?>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<div class="ifs-educore-audit-trail-section">
				<div class="ifs-educore-audit-header-bar">
					<h4 class="ifs-educore-section-heading">
						<?php esc_html_e( 'User Activity Work History & IP Audit Trail', 'ifsedu-school-management' ); ?>
					</h4>
					<span class="ifs-educore-audit-count-pill">
						<?php
						/* translators: %d: Number of recorded activity log entries */
						printf( esc_html__( 'Total Recorded Actions: %d', 'ifsedu-school-management' ), count( $user_audit_logs ) );
						?>
					</span>
				</div>

				<div class="ifs-educore-table-responsive ifs-educore-audit-table-wrap">
					<table class="ifs-educore-audit-table">
						<thead>
							<tr>
								<th style="width: 45%;"><?php esc_html_e( 'Action Performed & Details', 'ifsedu-school-management' ); ?></th>
								<th style="width: 25%;"><?php esc_html_e( 'Source IP Address', 'ifsedu-school-management' ); ?></th>
								<th style="width: 30%;"><?php esc_html_e( 'Timestamp', 'ifsedu-school-management' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							if ( ! empty( $user_audit_logs ) ) :
								foreach ( $user_audit_logs as $log ) :
									$action_text = isset( $log->action_performed ) ? (string) $log->action_performed : __( 'System Action', 'ifsedu-school-management' );
									$ip_address  = isset( $log->ip_address ) ? (string) $log->ip_address : '127.0.0.1';
									$timestamp   = isset( $log->timestamp ) ? (string) $log->timestamp : current_time( 'mysql' );
									$ts_epoch    = strtotime( $timestamp );

									$tag_class = '';
									if ( false !== stripos( $action_text, 'login' ) || false !== stripos( $action_text, 'auth' ) ) {
										$tag_class = 'is-auth';
									} elseif ( false !== stripos( $action_text, 'update' ) || false !== stripos( $action_text, 'edit' ) ) {
										$tag_class = 'is-update';
									} elseif ( false !== stripos( $action_text, 'delete' ) || false !== stripos( $action_text, 'remove' ) ) {
										$tag_class = 'is-delete';
									}
									?>
									<tr>
										<td class="ifs-educore-audit-action-cell">
											<div class="ifs-educore-audit-action-flex">
												<span class="ifs-educore-audit-tag <?php echo esc_attr( $tag_class ); ?>">
													<?php esc_html_e( 'Audit Log', 'ifsedu-school-management' ); ?>
												</span>
												<span><?php echo esc_html( $action_text ); ?></span>
											</div>
										</td>
										<td class="ifs-educore-audit-ip-cell">
											<code><?php echo esc_html( $ip_address ); ?></code>
										</td>
										<td class="ifs-educore-audit-time-cell">
											<div class="ifs-educore-audit-time-main">
												<?php echo esc_html( $ts_epoch ? date_i18n( 'd M Y, h:i A', $ts_epoch ) : '—' ); ?>
											</div>
											<div class="ifs-educore-audit-time-ago">
												<?php
												/* translators: %s: Relative human time difference */
												echo esc_html( ( $ts_epoch ? human_time_diff( $ts_epoch, current_time( 'timestamp' ) ) : '0 mins' ) . ' ' . __( 'ago', 'ifsedu-school-management' ) );
												?>
											</div>
										</td>
									</tr>
									<?php
								endforeach;
							else :
								?>
								<tr>
									<td colspan="3" class="ifs-educore-audit-empty-cell">
										<span class="dashicons dashicons-clipboard ifs-educore-audit-empty-icon"></span>
										<?php esc_html_e( 'No recorded work history or activity logs found for this user account.', 'ifsedu-school-management' ); ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="ifs-educore-profile-footer-actions">
				<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-primary ifs-educore-btn-inline-link ifs-educore-btn-secondary-back">
					<span class="dashicons dashicons-arrow-left-alt"></span>
					<?php esc_html_e( 'Back to Users List', 'ifsedu-school-management' ); ?>
				</a>
			</div>

		</div>
	</div>
	<?php
}