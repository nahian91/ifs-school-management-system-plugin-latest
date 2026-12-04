<?php
/**
 * Institutional Photo Gallery & Album Management Suite
 * File: inc/notices/gallery.php
 * Text Domain: ifsedu-school-management
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_gallery_get_table' ) ) {
	/**
	 * Helper: Defensive table name resolver for gallery module
	 *
	 * @param string $key Table short key.
	 * @return string Full table name.
	 */
	function educore_gallery_get_table( string $key ): string {
		global $wpdb;
		if ( function_exists( 'educore_get_table_name' ) ) {
			$tbl = educore_get_table_name( $key );
			if ( ! empty( $tbl ) ) {
				return $tbl;
			}
		}
		return $wpdb->prefix . 'sms_' . $key;
	}
}

if ( ! function_exists( 'educore_gallery_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized to manage photo gallery albums.
	 *
	 * @return bool
	 */
	function educore_gallery_user_can_access(): bool {
		if ( function_exists( 'educore_notices_user_can_access' ) ) {
			return (bool) educore_notices_user_can_access();
		}
		return current_user_can( 'manage_options' );
	}
}

/**
 * Gallery Sub-Router
 *
 * @param string $sub_tab Current gallery sub-view action.
 */
function educore_gallery_router( $sub_tab ): void {
	switch ( $sub_tab ) {
		case 'add':
		case 'edit':
			educore_gallery_add_edit_view();
			break;

		case 'view':
			educore_gallery_single_album_view();
			break;

		case 'delete_photo':
			educore_gallery_photo_delete_action();
			break;

		case 'delete':
			educore_gallery_delete_action();
			break;

		case 'list':
		default:
			educore_gallery_list_view();
			break;
	}
}

/**
 * Gallery Albums Directory Listing with Quick-Create Modal
 */
function educore_gallery_list_view(): void {
	global $wpdb;
	$table_albums = educore_gallery_get_table( 'gallery_albums' );
	$table_photos = educore_gallery_get_table( 'gallery_photos' );

	if ( ! educore_gallery_user_can_access() ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ), 403 );
	}

	if ( function_exists( 'wp_enqueue_media' ) ) {
		wp_enqueue_media();
	}

	$saved_message = false;
	$gallery_nonce = isset( $_POST['educore_gallery_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['educore_gallery_nonce'] ) ) : '';
	if ( isset( $_POST['educore_quick_create_album'] ) && wp_verify_nonce( $gallery_nonce, 'quick_create_album_action' ) ) {
		$cover_image       = isset( $_POST['cover_image'] ) ? esc_url_raw( wp_unslash( $_POST['cover_image'] ) ) : '';
		$album_title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$album_category    = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'General';
		$album_description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$album_status      = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'Published';

		if ( ! empty( $album_title ) ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->insert(
				$table_albums,
				array(
					'title'       => $album_title,
					'category'    => $album_category,
					'description' => $album_description,
					'cover_image' => $cover_image,
					'status'      => $album_status,
				)
			);
			// phpcs:enable
			$saved_message = true;
		}
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$albums = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM %i ORDER BY id DESC LIMIT 200',
			$table_albums
		)
	);
	// phpcs:enable
	$albums = is_array( $albums ) ? $albums : array();
	?>

	<div class="ifs-educore-gallery-root">
		<?php if ( $saved_message ) : ?>
			<div class="ifs-educore-alert-success">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'New album created successfully.', 'ifsedu-school-management' ); ?>
			</div>
		<?php endif; ?>

		<div class="ifs-educore-header-bar">
			<h2 class="ifs-educore-page-title">
				<span class="dashicons dashicons-format-gallery"></span> 
				<?php esc_html_e( 'Photo Albums Directory', 'ifsedu-school-management' ); ?>
			</h2>
			<div style="display:flex; gap:10px; align-items:center;">
				<button type="button" class="ifs-educore-btn-primary" id="ifsOpenCreateAlbumModalBtn">
					<span class="dashicons dashicons-plus-alt2"></span>
					<?php esc_html_e( 'Create New Album', 'ifsedu-school-management' ); ?>
				</button>
			</div>
		</div>

		<?php if ( ! empty( $albums ) ) : ?>
			<div class="ifs-educore-bento-grid">
				<?php
				foreach ( $albums as $album ) :
					$album_id   = absint( $album->id );
					$view_url   = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=view&id=' . $album_id );
					$edit_url   = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=edit&id=' . $album_id );
					$delete_url = wp_nonce_url( admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=delete&id=' . $album_id ), 'delete_gallery_' . $album_id );

					// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$photo_count = (int) $wpdb->get_var(
						$wpdb->prepare(
							'SELECT COUNT(id) FROM %i WHERE album_id = %d',
							$table_photos,
							$album_id
						)
					);
					// phpcs:enable

					$cover_src = ! empty( $album->cover_image ) ? (string) $album->cover_image : ( defined( 'EDUCORE_URL' ) ? EDUCORE_URL . 'assets/img/logo.png' : '' );
					?>
				<div class="ifs-educore-album-card">
					<div class="ifs-educore-cover-container">
						<?php if ( ! empty( $cover_src ) ) : ?>
							<img src="<?php echo esc_url( $cover_src ); ?>" class="ifs-educore-cover-img" alt="<?php echo esc_attr( (string) $album->title ); ?>">
						<?php endif; ?>
						<span class="ifs-educore-category-badge">
							<?php echo esc_html( ! empty( $album->category ) ? (string) $album->category : 'General' ); ?>
						</span>
					</div>

					<div class="ifs-educore-card-body">
						<h3 class="ifs-educore-album-title" title="<?php echo esc_attr( (string) $album->title ); ?>"><?php echo esc_html( (string) $album->title ); ?></h3>
						<span class="ifs-educore-photo-count">
							<span class="dashicons dashicons-images-alt2 ifs-educore-photo-count-icon"></span> 
							<?php echo esc_html( (string) $photo_count ); ?> <?php esc_html_e( 'Photos', 'ifsedu-school-management' ); ?>
						</span>
					</div>

					<div class="ifs-educore-card-footer">
						<a href="<?php echo esc_url( $view_url ); ?>" class="ifs-educore-square-btn ifs-educore-btn-view" title="<?php esc_attr_e( 'View Album', 'ifsedu-school-management' ); ?>">
							<span class="dashicons dashicons-visibility"></span>
						</a>
						<a href="<?php echo esc_url( $edit_url ); ?>" class="ifs-educore-square-btn ifs-educore-btn-edit" title="<?php esc_attr_e( 'Edit Album & Photos', 'ifsedu-school-management' ); ?>">
							<span class="dashicons dashicons-edit"></span>
						</a>
						<a href="<?php echo esc_url( $delete_url ); ?>" class="ifs-educore-square-btn ifs-educore-btn-delete" title="<?php esc_attr_e( 'Delete Album', 'ifsedu-school-management' ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this album and all its images?', 'ifsedu-school-management' ) ); ?>');">
							<span class="dashicons dashicons-trash"></span>
						</a>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="ifs-educore-empty-state">
				<span class="dashicons dashicons-format-gallery"></span>
				<h5><?php esc_html_e( 'No photo albums created yet.', 'ifsedu-school-management' ); ?></h5>
			</div>
		<?php endif; ?>

		<!-- Quick Create Album Modal -->
		<dialog id="ifsCreateAlbumModal" class="ifs-educore-modal-dialog">
			<div class="ifs-educore-modal-content">
				<div class="ifs-educore-modal-header">
					<h3 class="ifs-educore-modal-title">
						<span class="dashicons dashicons-format-gallery"></span>
						<?php esc_html_e( 'Quick Create Album', 'ifsedu-school-management' ); ?>
					</h3>
					<button type="button" class="ifs-educore-modal-close" id="ifsCloseCreateModalBtn">&times;</button>
				</div>

				<form method="POST" action="">
					<?php wp_nonce_field( 'quick_create_album_action', 'educore_gallery_nonce' ); ?>

					<div class="ifs-educore-modal-body">
						<div class="ifs-educore-modal-group">
							<label for="modal_album_title"><?php esc_html_e( 'Album Title', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
							<input type="text" name="title" id="modal_album_title" class="ifs-educore-modal-input" placeholder="e.g. Annual Sports Meet 2026" required>
						</div>

						<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
							<div class="ifs-educore-modal-group">
								<label for="modal_album_category"><?php esc_html_e( 'Category', 'ifsedu-school-management' ); ?></label>
								<select name="category" id="modal_album_category" class="ifs-educore-modal-select">
									<option value="Academic">Academic</option>
									<option value="Sports">Sports</option>
									<option value="Cultural">Cultural</option>
									<option value="Campus">Campus & Infrastructure</option>
									<option value="General" selected>General</option>
								</select>
							</div>
							<div class="ifs-educore-modal-group">
								<label for="modal_album_status"><?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?></label>
								<select name="status" id="modal_album_status" class="ifs-educore-modal-select">
									<option value="Published" selected>Published</option>
									<option value="Draft">Draft</option>
								</select>
							</div>
						</div>

						<div class="ifs-educore-modal-group">
							<label for="modal_album_desc"><?php esc_html_e( 'Description (Optional)', 'ifsedu-school-management' ); ?></label>
							<textarea name="description" id="modal_album_desc" class="ifs-educore-modal-textarea" rows="2" placeholder="Brief notes about the event..."></textarea>
						</div>

						<div class="ifs-educore-modal-group">
							<label><?php esc_html_e( 'Cover Image', 'ifsedu-school-management' ); ?></label>
							<div style="display:flex; gap:8px; align-items:center;">
								<input type="text" name="cover_image" id="modal_cover_image_input" class="ifs-educore-modal-input" placeholder="https://..." readonly style="flex:1;">
								<button type="button" class="ifs-educore-btn-secondary" id="modal_upload_cover_btn">
									<?php esc_html_e( 'Choose', 'ifsedu-school-management' ); ?>
								</button>
							</div>
						</div>
					</div>

					<div class="ifs-educore-modal-footer">
						<button type="button" class="ifs-educore-btn-secondary" id="ifsCancelCreateModalBtn"><?php esc_html_e( 'Cancel', 'ifsedu-school-management' ); ?></button>
						<button type="submit" name="educore_quick_create_album" class="ifs-educore-btn-primary"><?php esc_html_e( 'Create Album', 'ifsedu-school-management' ); ?></button>
					</div>
				</form>
			</div>
		</dialog>
	</div>
	<?php
}

/**
 * Single Album Photo Grid View with Image Lightbox Modal
 */
function educore_gallery_single_album_view(): void {
	global $wpdb;
	$table_albums = educore_gallery_get_table( 'gallery_albums' );
	$table_photos = educore_gallery_get_table( 'gallery_photos' );

	if ( ! educore_gallery_user_can_access() ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ), 403 );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$album_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	// phpcs:enable

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$album = $wpdb->get_row(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE id = %d',
			$table_albums,
			$album_id
		)
	);
	// phpcs:enable

	if ( ! $album ) {
		?>
		<div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:18px; border-radius:12px; font-weight:700; display:flex; align-items:center; gap:8px;">
			<span class="dashicons dashicons-dismiss"></span>
			<?php esc_html_e( 'Album not found or has been deleted.', 'ifsedu-school-management' ); ?>
		</div>
		<?php
		return;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$photos = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM %i WHERE album_id = %d ORDER BY id DESC LIMIT 300',
			$table_photos,
			$album_id
		)
	);
	// phpcs:enable
	$photos   = is_array( $photos ) ? $photos : array();
	$back_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=list' );
	$edit_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=edit&id=' . $album_id );
	?>

	<div class="ifs-educore-single-root">
		<div class="ifs-educore-top-action-bar">
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-back">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<?php esc_html_e( 'Back to Album Directory', 'ifsedu-school-management' ); ?>
			</a>
			<a href="<?php echo esc_url( $edit_url ); ?>" class="ifs-educore-btn-action">
				<span class="dashicons dashicons-edit"></span>
				<?php esc_html_e( 'Edit / Upload More Photos', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<div class="ifs-educore-album-detail-card">
			<h3 class="ifs-educore-album-header-title"><?php echo esc_html( (string) $album->title ); ?></h3>
			<div class="ifs-educore-album-meta-row">
				<span><strong><?php esc_html_e( 'Category:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( (string) $album->category ); ?></span>
				<span>•</span>
				<span><strong><?php esc_html_e( 'Total Photos:', 'ifsedu-school-management' ); ?></strong> <?php echo (int) count( $photos ); ?></span>
			</div>
			<?php if ( ! empty( $album->description ) ) : ?>
				<p class="ifs-educore-album-desc-text"><?php echo esc_html( (string) $album->description ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $photos ) ) : ?>
			<div class="ifs-educore-photo-grid">
				<?php foreach ( $photos as $photo ) : ?>
					<div class="ifs-educore-photo-card ifs-trigger-lightbox" data-img="<?php echo esc_url( (string) $photo->image_url ); ?>">
						<img src="<?php echo esc_url( (string) $photo->image_url ); ?>" alt="<?php esc_attr_e( 'Gallery Photo', 'ifsedu-school-management' ); ?>">
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="ifs-educore-empty-photos-box">
				<?php esc_html_e( 'This album contains no photos yet.', 'ifsedu-school-management' ); ?>
			</div>
		<?php endif; ?>

		<!-- Lightbox Image Modal -->
		<dialog id="ifsLightboxModal" class="ifs-lightbox-dialog">
			<div class="ifs-lightbox-content">
				<button type="button" class="ifs-lightbox-close" id="ifsCloseLightboxBtn">&times;</button>
				<img src="" id="ifsLightboxImg" alt="Enlarged Photo">
			</div>
		</dialog>
	</div>
	<?php
}

/**
 * Album Create & Edit Form View (WordPress Media Library Enabled)
 */
function educore_gallery_add_edit_view(): void {
	global $wpdb;
	$table_albums = educore_gallery_get_table( 'gallery_albums' );
	$table_photos = educore_gallery_get_table( 'gallery_photos' );

	if ( ! educore_gallery_user_can_access() ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ), 403 );
	}

	wp_enqueue_media();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$is_edit  = isset( $_GET['sub'] ) && 'edit' === $_GET['sub'];
	$album_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	// phpcs:enable

	$album         = null;
	$photos        = array();
	$saved_message = false;

	if ( $is_edit && 0 < $album_id ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$album  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table_albums, $album_id ) );
		$photos = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE album_id = %d ORDER BY id DESC LIMIT 300', $table_photos, $album_id ) );
		// phpcs:enable
		$photos = is_array( $photos ) ? $photos : array();
	}

	$gallery_nonce = isset( $_POST['educore_gallery_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['educore_gallery_nonce'] ) ) : '';
	if ( isset( $_POST['educore_save_gallery'] ) && wp_verify_nonce( $gallery_nonce, 'save_gallery_action' ) ) {
		$cover_image       = isset( $_POST['cover_image'] ) ? esc_url_raw( wp_unslash( $_POST['cover_image'] ) ) : ( $album->cover_image ?? '' );
		$album_title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$album_category    = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'General';
		$album_description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$album_status      = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'Published';

		$album_data = array(
			'title'       => $album_title,
			'category'    => $album_category,
			'description' => $album_description,
			'cover_image' => $cover_image,
			'status'      => $album_status,
		);

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( $is_edit && 0 < $album_id ) {
			$wpdb->update( $table_albums, $album_data, array( 'id' => $album_id ) );
			$current_id = $album_id;
		} else {
			$wpdb->insert( $table_albums, $album_data );
			$current_id = (int) $wpdb->insert_id;
		}

		if ( ! empty( $_POST['gallery_photo_urls'] ) && 0 < $current_id ) {
			$raw_urls   = sanitize_text_field( wp_unslash( $_POST['gallery_photo_urls'] ) );
			$photo_urls = json_decode( stripslashes( $raw_urls ), true );

			if ( is_array( $photo_urls ) && ! empty( $photo_urls ) ) {
				foreach ( $photo_urls as $url ) {
					$clean_url = esc_url_raw( trim( (string) $url ) );
					if ( ! empty( $clean_url ) ) {
						$wpdb->insert( $table_photos, array( 'album_id' => $current_id, 'image_url' => $clean_url ) );

						if ( empty( $cover_image ) ) {
							$cover_image = $clean_url;
							$wpdb->update( $table_albums, array( 'cover_image' => $cover_image ), array( 'id' => $current_id ) );
						}
					}
				}
			}
		}

		$saved_message = true;
		$album         = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table_albums, $current_id ) );
		$photos        = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE album_id = %d ORDER BY id DESC LIMIT 300', $table_photos, $current_id ) );
		// phpcs:enable
		$photos = is_array( $photos ) ? $photos : array();
	}

	$back_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=list' );
	?>

	<div class="ifs-educore-form-root">
		<div class="ifs-educore-top-action-bar">
			<a href="<?php echo esc_url( $back_url ); ?>" class="ifs-educore-btn-back">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<?php esc_html_e( 'Back to Gallery', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<?php if ( $saved_message ) : ?>
			<div class="ifs-educore-alert-success-box">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'Album saved successfully.', 'ifsedu-school-management' ); ?>
			</div>
		<?php endif; ?>

		<div class="ifs-educore-bento-form-card">
			<h3 class="ifs-educore-form-title">
				<?php echo $is_edit ? esc_html__( 'Edit Album Details', 'ifsedu-school-management' ) : esc_html__( 'Create Photo Album', 'ifsedu-school-management' ); ?>
			</h3>

			<form method="POST" action="">
				<?php wp_nonce_field( 'save_gallery_action', 'educore_gallery_nonce' ); ?>

				<div class="ifs-educore-form-row">
					<div class="ifs-educore-form-group" style="margin-bottom:0;">
						<label><?php esc_html_e( 'Album Title', 'ifsedu-school-management' ); ?> *</label>
						<input type="text" name="title" class="ifs-educore-field-input" value="<?php echo $album ? esc_attr( (string) $album->title ) : ''; ?>" required>
					</div>
					<div class="ifs-educore-form-group" style="margin-bottom:0;">
						<label><?php esc_html_e( 'Category', 'ifsedu-school-management' ); ?></label>
						<select name="category" class="ifs-educore-field-select">
							<option value="Academic" <?php selected( $album ? $album->category : '', 'Academic' ); ?>>Academic</option>
							<option value="Sports" <?php selected( $album ? $album->category : '', 'Sports' ); ?>>Sports</option>
							<option value="Cultural" <?php selected( $album ? $album->category : '', 'Cultural' ); ?>>Cultural</option>
							<option value="Campus" <?php selected( $album ? $album->category : '', 'Campus' ); ?>>Campus & Infrastructure</option>
							<option value="General" <?php selected( $album ? $album->category : '', 'General' ); ?>>General</option>
						</select>
					</div>
					<div class="ifs-educore-form-group" style="margin-bottom:0;">
						<label><?php esc_html_e( 'Status', 'ifsedu-school-management' ); ?></label>
						<select name="status" class="ifs-educore-field-select">
							<option value="Published" <?php selected( $album ? $album->status : '', 'Published' ); ?>>Published</option>
							<option value="Draft" <?php selected( $album ? $album->status : '', 'Draft' ); ?>>Draft</option>
						</select>
					</div>
				</div>

				<div class="ifs-educore-form-group">
					<label><?php esc_html_e( 'Description', 'ifsedu-school-management' ); ?></label>
					<textarea name="description" class="ifs-educore-field-textarea" rows="3"><?php echo $album ? esc_textarea( (string) $album->description ) : ''; ?></textarea>
				</div>

				<div class="ifs-educore-form-group">
					<label><?php esc_html_e( 'Cover Image (Thumbnail)', 'ifsedu-school-management' ); ?></label>
					<div class="ifs-educore-cover-flex">
						<input type="text" name="cover_image" id="ifs_cover_image_input" class="ifs-educore-field-input" value="<?php echo $album ? esc_attr( (string) $album->cover_image ) : ''; ?>" readonly style="flex:1;">
						<button type="button" class="ifs-educore-btn-primary" id="ifs_upload_cover_btn" style="box-shadow:none; height:42px; border-radius:9px;">
							<?php esc_html_e( 'Choose Image', 'ifsedu-school-management' ); ?>
						</button>
					</div>
				</div>

				<div class="ifs-educore-upload-bento-node">
					<label class="ifs-educore-upload-bento-label"><?php esc_html_e( 'Upload Photos to Album', 'ifsedu-school-management' ); ?></label>
					<input type="hidden" name="gallery_photo_urls" id="ifs_gallery_photo_urls_input" value="">
					<button type="button" class="ifs-educore-btn-primary" id="ifs_upload_multi_photos_btn" style="box-shadow:none; border-radius:9px;">
						<span class="dashicons dashicons-images-alt2" style="font-size:16px; width:16px; height:16px;"></span> 
						<?php esc_html_e( 'Select Multiple Photos from Media Library', 'ifsedu-school-management' ); ?>
					</button>
					<p class="ifs-educore-upload-hint">
						<?php esc_html_e( 'Hold Ctrl/Cmd to select multiple images simultaneously.', 'ifsedu-school-management' ); ?>
					</p>
					<div id="ifs_selected_previews_container" class="ifs-educore-selected-previews"></div>
				</div>

				<?php if ( $is_edit && ! empty( $photos ) ) : ?>
					<div class="ifs-educore-photos-manage-section">
						<h4 class="ifs-educore-manage-title">
							<?php esc_html_e( 'Manage Existing Photos', 'ifsedu-school-management' ); ?> (<?php echo (int) count( $photos ); ?>)
						</h4>
						<div class="ifs-educore-manage-grid">
							<?php
							foreach ( $photos as $photo ) :
								$photo_del_url = wp_nonce_url(
									admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=delete_photo&photo_id=' . $photo->id . '&album_id=' . $album_id ),
									'delete_photo_' . $photo->id
								);
								?>
								<div class="ifs-educore-manage-photo-card">
									<img src="<?php echo esc_url( (string) $photo->image_url ); ?>" alt="<?php esc_attr_e( 'Gallery Image', 'ifsedu-school-management' ); ?>">
									<a href="<?php echo esc_url( $photo_del_url ); ?>" class="ifs-educore-btn-photo-del" title="<?php esc_attr_e( 'Delete Photo', 'ifsedu-school-management' ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Remove this photo?', 'ifsedu-school-management' ) ); ?>');">
										&times;
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<div style="margin-top:24px; border-top:1px solid #f1f5f9; padding-top:18px;">
					<button type="submit" name="educore_save_gallery" class="ifs-educore-btn-submit">
						<span class="dashicons dashicons-saved"></span>
						<?php echo $is_edit ? esc_html__( 'Update Album', 'ifsedu-school-management' ) : esc_html__( 'Publish Album', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>
	<?php
}

/**
 * Gallery Photo Single Deletion
 */
function educore_gallery_photo_delete_action(): void {
	global $wpdb;
	$table_photos = educore_gallery_get_table( 'gallery_photos' );

	if ( ! educore_gallery_user_can_access() ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ), 403 );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$photo_id  = isset( $_GET['photo_id'] ) ? absint( wp_unslash( $_GET['photo_id'] ) ) : 0;
	$album_id  = isset( $_GET['album_id'] ) ? absint( wp_unslash( $_GET['album_id'] ) ) : 0;
	$del_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	// phpcs:enable

	if ( 0 < $photo_id && wp_verify_nonce( $del_nonce, 'delete_photo_' . $photo_id ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->delete( $table_photos, array( 'id' => $photo_id ), array( '%d' ) );
		// phpcs:enable
	}

	$redirect_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=edit&id=' . $album_id );
	if ( function_exists( 'educore_safe_redirect' ) ) {
		educore_safe_redirect( $redirect_url );
	} else {
		wp_safe_redirect( $redirect_url );
		exit;
	}
}

/**
 * Gallery Album Complete Deletion
 */
function educore_gallery_delete_action(): void {
	global $wpdb;
	$table_albums = educore_gallery_get_table( 'gallery_albums' );
	$table_photos = educore_gallery_get_table( 'gallery_photos' );

	if ( ! educore_gallery_user_can_access() ) {
		wp_die( esc_html__( 'Permission denied.', 'ifsedu-school-management' ), 403 );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$album_id  = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	$del_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	// phpcs:enable

	if ( 0 < $album_id && wp_verify_nonce( $del_nonce, 'delete_gallery_' . $album_id ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->delete( $table_photos, array( 'album_id' => $album_id ), array( '%d' ) );
		$wpdb->delete( $table_albums, array( 'id' => $album_id ), array( '%d' ) );
		// phpcs:enable
	}

	$redirect_url = admin_url( 'admin.php?page=school_management_system&tab=notices&type=gallery&sub=list' );
	if ( function_exists( 'educore_safe_redirect' ) ) {
		educore_safe_redirect( $redirect_url );
	} else {
		wp_safe_redirect( $redirect_url );
		exit;
	}
}