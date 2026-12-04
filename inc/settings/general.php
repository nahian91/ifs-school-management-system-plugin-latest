<?php
/**
 * Institutional General Profile & Identity Settings Module
 * File: inc/settings/general.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render General Settings View & Handle Form Submission
 *
 * @param string $base_url Base URL for settings subtabs.
 */
function educore_render_settings_general_view( $base_url ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient administrative permissions to manage general settings.', 'ifsedu-school-management' ) );
	}

	$settings_updated = false;
	$req_method       = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

	if ( 'POST' === $req_method && isset( $_POST['educore_save_general_settings'] ) ) {
		if ( ! isset( $_POST['educore_settings_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['educore_settings_nonce'] ) ), 'save_settings_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'ifsedu-school-management' ) );
		}

		$school_name    = isset( $_POST['school_name'] ) ? sanitize_text_field( wp_unslash( $_POST['school_name'] ) ) : '';
		$school_tagline = isset( $_POST['school_tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['school_tagline'] ) ) : '';
		$school_phone   = isset( $_POST['school_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['school_phone'] ) ) : '';
		$school_email   = isset( $_POST['school_email'] ) ? sanitize_email( wp_unslash( $_POST['school_email'] ) ) : '';
		$school_address = isset( $_POST['school_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['school_address'] ) ) : '';
		$school_logo    = isset( $_POST['school_logo'] ) ? esc_url_raw( wp_unslash( $_POST['school_logo'] ) ) : '';
		$principal_sig  = isset( $_POST['principal_sig'] ) ? esc_url_raw( wp_unslash( $_POST['principal_sig'] ) ) : '';

		update_option( 'educore_school_name', $school_name );
		update_option( 'educore_school_tagline', $school_tagline );
		update_option( 'educore_school_phone', $school_phone );
		update_option( 'educore_school_email', $school_email );
		update_option( 'educore_school_address', $school_address );
		update_option( 'educore_school_logo', $school_logo );
		update_option( 'educore_principal_sig', $principal_sig );

		if ( function_exists( 'educore_log_activity' ) ) {
			educore_log_activity( __( 'Updated general institutional settings profile.', 'ifsedu-school-management' ) );
		}

		$settings_updated = true;
	}

	$school_name    = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_tagline = get_option( 'educore_school_tagline', '' );
	$school_phone   = get_option( 'educore_school_phone', '' );
	$school_email   = get_option( 'educore_school_email', '' );
	$school_address = get_option( 'educore_school_address', '' );
	$school_logo    = get_option( 'educore_school_logo', '' );
	$principal_sig  = get_option( 'educore_principal_sig', '' );
	?>

	<div class="ifs-educore-general-root">
		<?php if ( $settings_updated ) : ?>
			<div class="ifs-educore-alert">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'General settings updated successfully.', 'ifsedu-school-management' ); ?>
			</div>
		<?php endif; ?>

		<div class="ifs-educore-settings-card">
			<form method="POST" action="">
				<?php wp_nonce_field( 'save_settings_action', 'educore_settings_nonce' ); ?>

				<!-- Row 1: Name & Motto -->
				<div class="ifs-educore-grid-row">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-label">
							<?php esc_html_e( 'Official Institution Name', 'ifsedu-school-management' ); ?> <span class="required">*</span>
						</label>
						<input type="text" name="school_name" class="ifs-educore-input" value="<?php echo esc_attr( $school_name ); ?>" required>
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-label">
							<?php esc_html_e( 'Motto / Tagline', 'ifsedu-school-management' ); ?>
						</label>
						<input type="text" name="school_tagline" class="ifs-educore-input" value="<?php echo esc_attr( $school_tagline ); ?>" placeholder="<?php esc_attr_e( 'e.g. Education for Enlightenment', 'ifsedu-school-management' ); ?>">
					</div>
				</div>

				<!-- Row 2: Phone & Email -->
				<div class="ifs-educore-grid-row">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-label">
							<?php esc_html_e( 'Official Phone Number', 'ifsedu-school-management' ); ?>
						</label>
						<input type="text" name="school_phone" class="ifs-educore-input" value="<?php echo esc_attr( $school_phone ); ?>" placeholder="<?php esc_attr_e( 'e.g. +8801234567890', 'ifsedu-school-management' ); ?>">
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-label">
							<?php esc_html_e( 'Official Email Address', 'ifsedu-school-management' ); ?>
						</label>
						<input type="email" name="school_email" class="ifs-educore-input" value="<?php echo esc_attr( $school_email ); ?>" placeholder="<?php esc_attr_e( 'e.g. info@school.edu', 'ifsedu-school-management' ); ?>">
					</div>
				</div>

				<!-- Row 3: Physical Address -->
				<div class="ifs-educore-grid-row">
					<div class="ifs-educore-field-node" style="grid-column: span 2;">
						<label class="ifs-educore-label">
							<?php esc_html_e( 'Institutional Address', 'ifsedu-school-management' ); ?>
						</label>
						<textarea name="school_address" class="ifs-educore-input" rows="3" placeholder="<?php esc_attr_e( 'Enter full physical street address...', 'ifsedu-school-management' ); ?>"><?php echo esc_textarea( $school_address ); ?></textarea>
					</div>
				</div>

				<!-- Row 4: Institutional Logo & Principal Signature -->
				<div class="ifs-educore-grid-row">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-label"><?php esc_html_e( 'Institutional Logo', 'ifsedu-school-management' ); ?></label>
						<div class="ifs-educore-uploader-card">
							<div class="ifs-educore-preview-box" id="ifs_logo_preview">
								<?php if ( ! empty( $school_logo ) ) : ?>
									<img src="<?php echo esc_url( $school_logo ); ?>" alt="<?php esc_attr_e( 'School Logo', 'ifsedu-school-management' ); ?>">
								<?php else : ?>
									<span class="dashicons dashicons-format-image ifs-educore-preview-placeholder-icon"></span>
								<?php endif; ?>
							</div>
							<input type="hidden" name="school_logo" id="ifs_school_logo_input" value="<?php echo esc_url( $school_logo ); ?>">
							<div class="ifs-educore-uploader-actions">
								<button type="button" class="ifs-educore-btn-upload" id="ifs_upload_logo_btn">
									<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select Logo', 'ifsedu-school-management' ); ?>
								</button>
								<?php $logo_remove_style = empty( $school_logo ) ? 'display:none;' : ''; ?>
								<button type="button" class="ifs-educore-btn-remove" id="ifs_remove_logo_btn" style="<?php echo esc_attr( $logo_remove_style ); ?>">
									<?php esc_html_e( 'Remove', 'ifsedu-school-management' ); ?>
								</button>
							</div>
						</div>
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-label"><?php esc_html_e( 'Principal / Authority Signature', 'ifsedu-school-management' ); ?></label>
						<div class="ifs-educore-uploader-card">
							<div class="ifs-educore-preview-box" id="ifs_sig_preview">
								<?php if ( ! empty( $principal_sig ) ) : ?>
									<img src="<?php echo esc_url( $principal_sig ); ?>" alt="<?php esc_attr_e( 'Principal Signature', 'ifsedu-school-management' ); ?>">
								<?php else : ?>
									<span class="dashicons dashicons-edit ifs-educore-preview-placeholder-icon"></span>
								<?php endif; ?>
							</div>
							<input type="hidden" name="principal_sig" id="ifs_principal_sig_input" value="<?php echo esc_url( $principal_sig ); ?>">
							<div class="ifs-educore-uploader-actions">
								<button type="button" class="ifs-educore-btn-upload" id="ifs_upload_sig_btn">
									<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select Signature', 'ifsedu-school-management' ); ?>
								</button>
								<?php $sig_remove_style = empty( $principal_sig ) ? 'display:none;' : ''; ?>
								<button type="button" class="ifs-educore-btn-remove" id="ifs_remove_sig_btn" style="<?php echo esc_attr( $sig_remove_style ); ?>">
									<?php esc_html_e( 'Remove', 'ifsedu-school-management' ); ?>
								</button>
							</div>
						</div>
					</div>
				</div>

				<div class="ifs-educore-submit-section">
					<button type="submit" name="educore_save_general_settings" class="ifs-educore-btn-submit">
						<span class="dashicons dashicons-saved"></span>
						<?php esc_html_e( 'Save General Settings', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>
	<?php
}