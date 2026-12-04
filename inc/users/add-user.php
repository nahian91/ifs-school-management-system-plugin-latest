<?php
/**
 * Add / Edit User Form View
 * File: inc/users/add-user.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render Add / Edit User Form View
 *
 * @param string $sub_mode          Current mode ('add' or 'edit').
 * @param array  $all_staff_members List of active staff objects.
 * @param string $table_staff       Staff database table name.
 */
function educore_user_add_edit_view( $sub_mode, $all_staff_members, $table_staff ) {
	global $wpdb;

	$can_access = function_exists( 'educore_users_user_can_access' )
		? educore_users_user_can_access()
		: ( current_user_can( 'manage_options' ) || current_user_can( 'edit_users' ) );

	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to manage system users.', 'ifsedu-school-management' ) );
	}

	$edit_user       = null;
	$linked_staff_id = 0;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( 'edit' === $sub_mode && isset( $_GET['id'] ) ) {
		$user_id_to_edit = absint( $_GET['id'] );
		$edit_user       = get_userdata( $user_id_to_edit );

		if ( $edit_user ) {
			if ( in_array( 'administrator', (array) $edit_user->roles, true ) && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You cannot edit administrator profiles.', 'ifsedu-school-management' ) );
			}

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$linked_staff_obj = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM `{$table_staff}` WHERE wp_user_id = %d LIMIT 1", $edit_user->ID ) );
			// phpcs:enable
			if ( $linked_staff_obj ) {
				$linked_staff_id = absint( $linked_staff_obj->id );
			}
		}
	}
	// phpcs:enable

	$current_role = ( $edit_user && ! empty( $edit_user->roles ) ) ? $edit_user->roles[0] : 'teacher';

	$staff_map_js = array();
	if ( ! empty( $all_staff_members ) && is_array( $all_staff_members ) ) {
		foreach ( $all_staff_members as $st_item ) {
			$name_parts = explode( ' ', trim( (string) $st_item->full_name ), 2 );
			$f_name     = isset( $name_parts[0] ) ? $name_parts[0] : '';
			$l_name     = isset( $name_parts[1] ) ? $name_parts[1] : '';

			if ( ! empty( $st_item->email ) && is_email( $st_item->email ) ) {
				$email_parts = explode( '@', $st_item->email );
				$slug_login  = sanitize_user( current( $email_parts ), true );
			} else {
				$slug_login = sanitize_user( strtolower( str_replace( ' ', '_', (string) $st_item->full_name ) ), true );
			}

			$staff_map_js[ absint( $st_item->id ) ] = array(
				'first_name' => $f_name,
				'last_name'  => $l_name,
				'email'      => is_email( $st_item->email ) ? sanitize_email( $st_item->email ) : '',
				'username'   => $slug_login,
			);
		}
	}

	$staff_map_json = wp_json_encode( $staff_map_js );
	?>

	<div class="ifs-educore-user-form-root" data-staff-map="<?php echo esc_attr( $staff_map_json ); ?>">
		<div class="ifs-educore-bento-card">
			<h3 class="ifs-educore-form-title">
				<?php echo $edit_user ? esc_html__( 'Edit User Profile & Credentials', 'ifsedu-school-management' ) : esc_html__( 'Register New System User', 'ifsedu-school-management' ); ?>
			</h3>

			<form method="POST" action="" id="educoreUserForm">
				<?php wp_nonce_field( 'save_user_action', 'ifs_educore_user_nonce' ); ?>
				<input type="hidden" name="edit_user_id" value="<?php echo $edit_user ? esc_attr( $edit_user->ID ) : '0'; ?>">

				<div class="ifs-educore-form-grid">

					<div class="ifs-educore-field-group full-width">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Link with Existing Staff / Teacher Profile (Auto-fills Profile Data)', 'ifsedu-school-management' ); ?></label>
						<select name="staff_link_id" id="educore_staff_linker" class="ifs-educore-select">
							<option value="0"><?php esc_html_e( '-- Choose Staff Profile to Auto-Fill --', 'ifsedu-school-management' ); ?></option>
							<?php if ( ! empty( $all_staff_members ) && is_array( $all_staff_members ) ) : ?>
								<?php foreach ( $all_staff_members as $st ) : ?>
									<option value="<?php echo absint( $st->id ); ?>" <?php selected( $linked_staff_id, absint( $st->id ) ); ?>>
										<?php echo esc_html( $st->full_name . ' (' . $st->designation . ' - ' . $st->phone . ')' ); ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
					</div>

					<div class="ifs-educore-field-group">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Username (Login ID)', 'ifsedu-school-management' ); ?> <span class="ifs-educore-required">*</span></label>
						<input type="text" name="user_login" id="educore_user_login" class="ifs-educore-input <?php echo $edit_user ? 'ifs-educore-input-readonly' : ''; ?>" value="<?php echo $edit_user ? esc_attr( $edit_user->user_login ) : ''; ?>" <?php echo $edit_user ? 'readonly' : 'required'; ?> placeholder="<?php esc_attr_e( 'e.g. teacher_john', 'ifsedu-school-management' ); ?>">
					</div>

					<div class="ifs-educore-field-group">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Email Address', 'ifsedu-school-management' ); ?> <span class="ifs-educore-required">*</span></label>
						<input type="email" name="user_email" id="educore_user_email" class="ifs-educore-input" value="<?php echo $edit_user ? esc_attr( $edit_user->user_email ) : ''; ?>" placeholder="<?php esc_attr_e( 'e.g. user@school.edu.bd', 'ifsedu-school-management' ); ?>" required>
					</div>

					<div class="ifs-educore-field-group">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'First Name', 'ifsedu-school-management' ); ?></label>
						<input type="text" name="first_name" id="educore_first_name" class="ifs-educore-input" value="<?php echo $edit_user ? esc_attr( $edit_user->first_name ) : ''; ?>" placeholder="<?php esc_attr_e( 'e.g. Tanvir', 'ifsedu-school-management' ); ?>">
					</div>

					<div class="ifs-educore-field-group">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Last Name', 'ifsedu-school-management' ); ?></label>
						<input type="text" name="last_name" id="educore_last_name" class="ifs-educore-input" value="<?php echo $edit_user ? esc_attr( $edit_user->last_name ) : ''; ?>" placeholder="<?php esc_attr_e( 'e.g. Ahmed', 'ifsedu-school-management' ); ?>">
					</div>

					<div class="ifs-educore-field-group">
						<label class="ifs-educore-field-label"><?php echo $edit_user ? esc_html__( 'New Password (Leave blank to keep unchanged)', 'ifsedu-school-management' ) : esc_html__( 'Password', 'ifsedu-school-management' ) . ' <span class="ifs-educore-required">*</span>'; ?></label>
						<div class="ifs-educore-password-wrapper">
							<input type="password" name="pass1" id="educore_pass1" class="ifs-educore-input" <?php echo $edit_user ? '' : 'required'; ?> autocomplete="new-password">
							<button type="button" class="ifs-educore-toggle-password" data-target="educore_pass1" title="<?php esc_attr_e( 'Toggle Password Visibility', 'ifsedu-school-management' ); ?>">
								<span class="dashicons dashicons-visibility"></span>
							</button>
						</div>

						<div class="ifs-educore-strength-container">
							<div class="ifs-educore-strength-track">
								<div id="educorePasswordStrengthBar" class="ifs-educore-strength-bar"></div>
							</div>
							<small id="educorePasswordStrengthText" class="ifs-educore-strength-text"></small>
						</div>
					</div>

					<div class="ifs-educore-field-group">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Re-Type Password', 'ifsedu-school-management' ); ?> <?php echo $edit_user ? '' : '<span class="ifs-educore-required">*</span>'; ?></label>
						<div class="ifs-educore-password-wrapper">
							<input type="password" name="pass2" id="educore_pass2" class="ifs-educore-input" <?php echo $edit_user ? '' : 'required'; ?> autocomplete="new-password">
							<button type="button" class="ifs-educore-toggle-password" data-target="educore_pass2" title="<?php esc_attr_e( 'Toggle Password Visibility', 'ifsedu-school-management' ); ?>">
								<span class="dashicons dashicons-visibility"></span>
							</button>
						</div>
						<small id="educorePasswordMatchText" class="ifs-educore-match-text"></small>
					</div>

					<div class="ifs-educore-field-group full-width">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'System Staff Role & Access Level', 'ifsedu-school-management' ); ?> <span class="ifs-educore-required">*</span></label>
						<select name="role" class="ifs-educore-select" required>
							<?php if ( current_user_can( 'manage_options' ) ) : ?>
								<option value="administrator" <?php selected( $current_role, 'administrator' ); ?>>👑 <?php esc_html_e( 'Administrator (Full Access & Settings)', 'ifsedu-school-management' ); ?></option>
							<?php endif; ?>
							<option value="teacher" <?php selected( $current_role, 'teacher' ); ?>>👨‍🏫 <?php esc_html_e( 'Teacher (Students, Attendance & Marks Matrix)', 'ifsedu-school-management' ); ?></option>
							<option value="accountant" <?php selected( $current_role, 'accountant' ); ?>>💼 <?php esc_html_e( 'Accountant (Fees Collection & Accounting Ledger)', 'ifsedu-school-management' ); ?></option>
							<option value="staff" <?php selected( $current_role, 'staff' ); ?>>👔 <?php esc_html_e( 'Office Staff / Officer (General Portal & Records)', 'ifsedu-school-management' ); ?></option>
							<option value="governing_body" <?php selected( $current_role, 'governing_body' ); ?>>🏛️ <?php esc_html_e( 'Governing Body (View-Only Access to All Modules)', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>
				</div>

				<div class="ifs-educore-form-actions">
					<button type="submit" name="educore_save_user_btn" id="educoreSubmitBtn" class="ifs-educore-btn-primary">
						<span class="dashicons dashicons-saved"></span>
						<?php echo $edit_user ? esc_html__( 'Update User Account', 'ifsedu-school-management' ) : esc_html__( 'Create User Account', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>
	<?php
}