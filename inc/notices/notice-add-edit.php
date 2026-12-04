<?php
/**
 * Institutional Notice & Event Add/Edit Command Console (WP Media Uploader Enabled)
 * File: inc/notices/add-edit.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render Add/Edit Notice & Event View & Handle Submission
 *
 * @param string $type Content type ('notice' or 'events').
 */
function educore_notice_events_add_edit_view( $type = 'notice' ) {
	global $wpdb;
	$table_notices = $wpdb->prefix . 'sms_notices';

	$can_access = function_exists( 'educore_notices_user_can_access' ) ? educore_notices_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'Unauthorized access privilege level.', 'ifsedu-school-management' ) );
	}

	wp_enqueue_media();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$is_edit = isset( $_GET['sub'] ) && 'edit' === $_GET['sub'];
	$id      = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	// phpcs:enable

	$item = null;
	if ( $is_edit && 0 < $id ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_notices}` WHERE id = %d", $id ) );
		// phpcs:enable
	}

	$alert_message = '';
	$alert_type    = '';

	$post_nonce = isset( $_POST['educore_item_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['educore_item_nonce'] ) ) : '';
	if ( isset( $_POST['educore_save_item'] ) && wp_verify_nonce( $post_nonce, 'save_item_action' ) ) {
		$attachment_url = isset( $_POST['attachment_url'] ) ? esc_url_raw( wp_unslash( $_POST['attachment_url'] ) ) : ( $item->attachment_url ?? '' );
		$featured_image = isset( $_POST['featured_image'] ) ? esc_url_raw( wp_unslash( $_POST['featured_image'] ) ) : ( $item->featured_image ?? '' );

		$raw_notice_type  = isset( $_POST['notice_type'] ) ? sanitize_text_field( wp_unslash( $_POST['notice_type'] ) ) : 'Notice';
		$form_type        = ( 'events' === $type || 'event' === $type ) ? 'Event' : $raw_notice_type;
		$title            = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$priority_val     = isset( $_POST['priority'] ) ? sanitize_text_field( wp_unslash( $_POST['priority'] ) ) : 'Normal';
		$target_audience  = isset( $_POST['target_audience'] ) ? sanitize_text_field( wp_unslash( $_POST['target_audience'] ) ) : 'All';
		$event_date_val   = ! empty( $_POST['event_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_date'] ) ) : current_time( 'Y-m-d' );
		$description_body = isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : '';
		$status           = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'Published';

		$data = array(
			'title'           => $title,
			'notice_type'     => $form_type,
			'priority'        => $priority_val,
			'target_audience' => $target_audience,
			'description'     => $description_body,
			'content'         => $description_body,
			'event_date'      => $event_date_val,
			'publish_date'    => $event_date_val,
			'attachment_url'  => $attachment_url,
			'featured_image'  => $featured_image,
			'item_type'       => ( 'events' === $type || 'event' === $type ) ? 'event' : 'notice',
			'created_by'      => get_current_user_id(),
			'status'          => $status,
		);

		if ( $is_edit && 0 < $id ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->update( $table_notices, $data, array( 'id' => $id ) );
			// phpcs:enable

			if ( function_exists( 'educore_log_activity' ) ) {
				/* translators: %d: Item ID */
				educore_log_activity( sprintf( __( 'Updated notice/event record ID #%d', 'ifsedu-school-management' ), $id ) );
			}

			$alert_message = esc_html__( 'Record updated successfully.', 'ifsedu-school-management' );
			$alert_type    = 'success';
			$item          = (object) array_merge( (array) $item, $data );
		} else {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->insert( $table_notices, $data );
			// phpcs:enable

			if ( function_exists( 'educore_log_activity' ) ) {
				/* translators: %s: Title */
				educore_log_activity( sprintf( __( 'Published new announcement/event: %s', 'ifsedu-school-management' ), $title ) );
			}

			$alert_message = esc_html__( 'Published successfully.', 'ifsedu-school-management' );
			$alert_type    = 'success';
			$_POST         = array();
			$item          = null;
		}
	}

	$back_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=' . ( ( 'events' === $type || 'event' === $type ) ? 'events' : 'notice' ) . '&sub=list' );
	?>

	<div class="ifs-educore-editor-root">
		<div class="ifs-educore-top-action-bar">
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-back">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<?php esc_html_e( 'Back to List', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<?php if ( ! empty( $alert_message ) ) : ?>
			<div class="ifs-educore-alert-node ifs-educore-alert-<?php echo esc_attr( $alert_type ); ?>">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php echo esc_html( $alert_message ); ?>
			</div>
		<?php endif; ?>

		<div class="ifs-educore-form-bento-card">
			<div class="ifs-educore-form-header">
				<h3 class="ifs-educore-form-title">
					<span class="dashicons <?php echo $is_edit ? 'dashicons-edit' : 'dashicons-plus-alt'; ?>"></span>
					<?php echo $is_edit ? esc_html__( 'Edit Record Details', 'ifsedu-school-management' ) : esc_html__( 'Add New Announcement / Event', 'ifsedu-school-management' ); ?>
				</h3>
			</div>

			<form method="POST" action="">
				<?php wp_nonce_field( 'save_item_action', 'educore_item_nonce' ); ?>

				<div class="ifs-educore-grid-row <?php echo ( 'events' !== $type ) ? 'ifs-educore-cols-8-4' : 'ifs-educore-cols-12'; ?>">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label">
							<?php esc_html_e( 'Title', 'ifsedu-school-management' ); ?> <span class="ifs-educore-required">*</span>
						</label>
						<input type="text" name="title" class="ifs-educore-input-control" value="<?php echo $item ? esc_attr( $item->title ) : ''; ?>" placeholder="Enter notice or event heading..." required>
					</div>

					<?php if ( 'events' !== $type ) : ?>
						<div class="ifs-educore-field-node">
							<label class="ifs-educore-field-label"><?php esc_html_e( 'Category Type', 'ifsedu-school-management' ); ?></label>
							<select name="notice_type" class="ifs-educore-select-control">
								<option value="Notice" <?php selected( $item ? ( $item->notice_type ?? $item->category ) : '', 'Notice' ); ?>>General Notice</option>
								<option value="Holiday" <?php selected( $item ? ( $item->notice_type ?? $item->category ) : '', 'Holiday' ); ?>>Holiday Notice</option>
								<option value="Exam" <?php selected( $item ? ( $item->notice_type ?? $item->category ) : '', 'Exam' ); ?>>Exam Notice</option>
							</select>
						</div>
					<?php endif; ?>
				</div>

				<div class="ifs-educore-grid-row ifs-educore-cols-3">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Target Audience', 'ifsedu-school-management' ); ?></label>
						<select name="target_audience" class="ifs-educore-select-control">
							<option value="All" <?php selected( $item ? $item->target_audience : '', 'All' ); ?>>All Stakeholders</option>
							<option value="Students" <?php selected( $item ? $item->target_audience : '', 'Students' ); ?>>Students Only</option>
							<option value="Teachers" <?php selected( $item ? $item->target_audience : '', 'Teachers' ); ?>>Teachers Only</option>
						</select>
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Priority Level', 'ifsedu-school-management' ); ?></label>
						<select name="priority" class="ifs-educore-select-control">
							<option value="Normal" <?php selected( $item ? $item->priority : '', 'Normal' ); ?>>Normal</option>
							<option value="High" <?php selected( $item ? $item->priority : '', 'High' ); ?>>High</option>
							<option value="Urgent" <?php selected( $item ? $item->priority : '', 'Urgent' ); ?>>Urgent</option>
						</select>
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label">
							<?php echo ( 'events' === $type ) ? esc_html__( 'Event Date', 'ifsedu-school-management' ) : esc_html__( 'Effective Date', 'ifsedu-school-management' ); ?>
						</label>
						<input type="date" name="event_date" class="ifs-educore-input-control" value="<?php echo $item ? esc_attr( ! empty( $item->event_date ) && '1970-01-01' !== $item->event_date ? $item->event_date : ( ! empty( $item->publish_date ) ? $item->publish_date : '' ) ) : esc_attr( current_time( 'Y-m-d' ) ); ?>">
					</div>
				</div>

				<div class="ifs-educore-grid-row ifs-educore-cols-12">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Description Details', 'ifsedu-school-management' ); ?></label>
						<div class="ifs-educore-editor-wrapper">
							<?php
							wp_editor(
								$item ? ( ! empty( $item->description ) ? $item->description : $item->content ) : '',
								'description',
								array(
									'textarea_rows' => 8,
									'quicktags'     => true,
									'tinymce'       => true,
								)
							);
							?>
						</div>
					</div>
				</div>

				<div class="ifs-educore-grid-row ifs-educore-cols-3">
					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Featured Banner Image', 'ifsedu-school-management' ); ?></label>
						<div class="ifs-educore-uploader-group">
							<div class="ifs-educore-media-preview-wrap" id="featured_image_preview_container">
								<?php if ( $item && ! empty( $item->featured_image ) ) : ?>
									<img src="<?php echo esc_url( $item->featured_image ); ?>" alt="Preview">
								<?php else : ?>
									<span class="dashicons dashicons-format-image ifs-educore-media-placeholder"></span>
								<?php endif; ?>
							</div>
							<input type="hidden" name="featured_image" id="featured_image_input" value="<?php echo $item ? esc_attr( $item->featured_image ) : ''; ?>">
							<div class="ifs-educore-media-btn-row">
								<button type="button" class="ifs-educore-btn-media" id="upload_featured_image_btn">
									<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select Image', 'ifsedu-school-management' ); ?>
								</button>
								<button type="button" class="ifs-educore-btn-media-remove" id="remove_featured_image_btn" style="<?php echo ( $item && ! empty( $item->featured_image ) ) ? '' : 'display:none;'; ?>">
									<span class="dashicons dashicons-trash"></span>
								</button>
							</div>
						</div>
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Attachment Document (PDF / File)', 'ifsedu-school-management' ); ?></label>
						<div class="ifs-educore-uploader-group">
							<div class="ifs-educore-media-preview-wrap" id="attachment_url_preview_container" style="background: #f1f5f9;">
								<?php if ( $item && ! empty( $item->attachment_url ) ) : ?>
									<div class="ifs-educore-attachment-preview-box">
										📄 <?php echo esc_html( basename( $item->attachment_url ) ); ?>
									</div>
								<?php else : ?>
									<span class="dashicons dashicons-media-document ifs-educore-media-placeholder"></span>
								<?php endif; ?>
							</div>
							<input type="hidden" name="attachment_url" id="attachment_url_input" value="<?php echo $item ? esc_attr( $item->attachment_url ) : ''; ?>">
							<div class="ifs-educore-media-btn-row">
								<button type="button" class="ifs-educore-btn-media" id="upload_attachment_url_btn">
									<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select File', 'ifsedu-school-management' ); ?>
								</button>
								<button type="button" class="ifs-educore-btn-media-remove" id="remove_attachment_url_btn" style="<?php echo ( $item && ! empty( $item->attachment_url ) ) ? '' : 'display:none;'; ?>">
									<span class="dashicons dashicons-trash"></span>
								</button>
							</div>
						</div>
					</div>

					<div class="ifs-educore-field-node">
						<label class="ifs-educore-field-label"><?php esc_html_e( 'Publication Status', 'ifsedu-school-management' ); ?></label>
						<select name="status" class="ifs-educore-select-control">
							<option value="Published" <?php selected( $item ? $item->status : '', 'Published' ); ?>>Published</option>
							<option value="Draft" <?php selected( $item ? $item->status : '', 'Draft' ); ?>>Draft</option>
						</select>
					</div>
				</div>

				<div class="ifs-educore-submit-action">
					<button type="submit" name="educore_save_item" class="ifs-educore-btn-primary">
						<span class="dashicons dashicons-saved"></span>
						<?php esc_html_e( 'Save & Publish Record', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>
	<?php
}