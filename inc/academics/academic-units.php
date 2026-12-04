<?php
/**
 * Academic Class & Section Setup Engine
 * File: inc/academics/class-setup.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render Academic Class & Section Setup View & Handle Operations
 */
function educore_render_class_setup_view() {
	global $wpdb;

	$can_access = function_exists( 'educore_academics_user_can_access' ) ? educore_academics_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to configure academic units.', 'ifsedu-school-management' ) );
	}

	$table_units = $wpdb->prefix . 'sms_academic_units';
	$base_url    = add_query_arg(
		array(
			'page'   => 'school_management_system',
			'tab'    => 'academics',
			'subtab' => 'units',
		),
		admin_url( 'admin.php' )
	);

	// 1. STATE SETUP FOR EDIT MODE
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$get_action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$get_id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	// phpcs:enable

	$is_edit  = ( 'edit_unit' === $get_action && 0 < $get_id );
	$edit_row = null;

	if ( $is_edit ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$edit_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_units}` WHERE id = %d LIMIT 1", $get_id ) );
		// phpcs:enable
		if ( ! $edit_row ) {
			$is_edit = false;
		}
	}

	// 2. HANDLE DELETE ACTION
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( 'delete_unit' === $get_action && 0 < $get_id ) {
		$del_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( wp_verify_nonce( $del_nonce, 'delete_unit_action_' . $get_id ) ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->delete( $table_units, array( 'id' => $get_id ), array( '%d' ) );
			// phpcs:enable

			if ( function_exists( 'educore_log_activity' ) ) {
				/* translators: %d: Academic Unit ID */
				educore_log_activity( sprintf( __( 'Deleted academic unit ID #%d', 'ifsedu-school-management' ), absint( $get_id ) ) );
			}

			$redirect_target = add_query_arg( array( 'status' => 'deleted' ), $base_url );

			if ( ! headers_sent() ) {
				wp_safe_redirect( $redirect_target );
				exit;
			} else {
				echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $redirect_target ) ) . ';</script>';
				exit;
			}
		}
	}
	// phpcs:enable

	// 3. HANDLE FORM SUBMIT (Add / Update)
	$req_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' === $req_method && isset( $_POST['save_class_row'] ) ) {
		if ( isset( $_POST['class_setup_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['class_setup_nonce'] ) ), 'class_setup_action' ) ) {
			$class_name   = isset( $_POST['class_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['class_name'] ) ) ) : '';
			$section_name = isset( $_POST['section_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['section_name'] ) ) ) : '';
			$sort_order   = isset( $_POST['sort_order'] ) ? absint( wp_unslash( $_POST['sort_order'] ) ) : 0;
			$row_id       = isset( $_POST['row_id'] ) ? absint( wp_unslash( $_POST['row_id'] ) ) : 0;

			if ( ! empty( $class_name ) ) {
				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				if ( 0 < $row_id ) {
					$is_duplicate = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT id FROM `{$table_units}` WHERE class_name = %s AND section_name = %s AND id != %d LIMIT 1",
							$class_name,
							$section_name,
							$row_id
						)
					);
				} else {
					$is_duplicate = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT id FROM `{$table_units}` WHERE class_name = %s AND section_name = %s LIMIT 1",
							$class_name,
							$section_name
						)
					);
				}
				// phpcs:enable

				if ( ! $is_duplicate ) {
					$data   = array(
						'class_name'   => $class_name,
						'section_name' => $section_name,
						'sort_order'   => $sort_order,
					);
					$format = array( '%s', '%s', '%d' );

					// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
					if ( 0 < $row_id ) {
						$wpdb->update( $table_units, $data, array( 'id' => $row_id ), $format, array( '%d' ) );
						if ( function_exists( 'educore_log_activity' ) ) {
							/* translators: 1: Class name, 2: Section name */
							educore_log_activity( sprintf( __( 'Updated academic unit: Class %1$s (%2$s)', 'ifsedu-school-management' ), $class_name, $section_name ) );
						}
						$redirect_target = add_query_arg( array( 'status' => 'updated' ), $base_url );
					} else {
						$wpdb->insert( $table_units, $data, $format );
						if ( function_exists( 'educore_log_activity' ) ) {
							/* translators: 1: Class name, 2: Section name */
							educore_log_activity( sprintf( __( 'Created academic unit: Class %1$s (%2$s)', 'ifsedu-school-management' ), $class_name, $section_name ) );
						}
						$redirect_target = add_query_arg( array( 'status' => 'success' ), $base_url );
					}
					// phpcs:enable

					if ( ! headers_sent() ) {
						wp_safe_redirect( $redirect_target );
						exit;
					} else {
						echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $redirect_target ) ) . ';</script>';
						exit;
					}
				} else {
					echo '<div class="ifs-educore-alert-node ifs-educore-alert-warning">' . esc_html__( 'This Class and Section combination already exists.', 'ifsedu-school-management' ) . '</div>';
				}
			}
		}
	}

	// 4. FETCH STRATEGY
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$classes = $wpdb->get_results(
		"SELECT * FROM `{$table_units}` 
		 ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC, section_name ASC"
	);
	// phpcs:enable

	if ( ! empty( $classes ) && is_array( $classes ) ) {
		usort(
			$classes,
			function ( $a, $b ) {
				$order_a = isset( $a->sort_order ) ? (int) $a->sort_order : 0;
				$order_b = isset( $b->sort_order ) ? (int) $b->sort_order : 0;

				if ( $order_a !== $order_b ) {
					return $order_a - $order_b;
				}

				$res = strnatcasecmp( (string) $a->class_name, (string) $b->class_name );
				if ( 0 === $res ) {
					return strnatcasecmp( (string) $a->section_name, (string) $b->section_name );
				}
				return $res;
			}
		);
	}

	$unique_class_names = array();
	if ( ! empty( $classes ) && is_array( $classes ) ) {
		foreach ( $classes as $cls_item ) {
			$c_val = trim( (string) $cls_item->class_name );
			if ( ! empty( $c_val ) && ! in_array( $c_val, $unique_class_names, true ) ) {
				$unique_class_names[] = $c_val;
			}
		}
	}
	?>

	<div class="ifs-educore-class-setup-root">
		<div class="ifs-educore-bento-box">
			<h5 class="ifs-educore-bento-subheading"><?php echo $is_edit ? esc_html__( 'Edit Academic Unit', 'ifsedu-school-management' ) : esc_html__( 'Add Academic Unit (Class & Section)', 'ifsedu-school-management' ); ?></h5>
			<form method="POST" action="<?php echo esc_url( $base_url ); ?>">
				<?php wp_nonce_field( 'class_setup_action', 'class_setup_nonce' ); ?>
				<input type="hidden" name="row_id" value="<?php echo esc_attr( $get_id ); ?>">

				<div class="ifs-educore-form-flex-wrap">
					<div class="ifs-educore-field-col-class">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Class Name', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<input type="text" name="class_name" class="ifs-educore-field-input" placeholder="<?php esc_attr_e( 'e.g. 1, 2, Class 9', 'ifsedu-school-management' ); ?>" value="<?php echo $edit_row ? esc_attr( $edit_row->class_name ) : ''; ?>" required>
					</div>

					<div class="ifs-educore-field-col-section">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Section Name', 'ifsedu-school-management' ); ?></label>
						<input type="text" name="section_name" class="ifs-educore-field-input" placeholder="<?php esc_attr_e( 'e.g. Section A, Science, Rose', 'ifsedu-school-management' ); ?>" value="<?php echo $edit_row ? esc_attr( $edit_row->section_name ) : ''; ?>">
					</div>

					<div class="ifs-educore-field-col-order">
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Order Class', 'ifsedu-school-management' ); ?></label>
						<input type="number" name="sort_order" class="ifs-educore-field-input" placeholder="<?php esc_attr_e( 'e.g. 1', 'ifsedu-school-management' ); ?>" value="<?php echo ( $edit_row && isset( $edit_row->sort_order ) ) ? esc_attr( $edit_row->sort_order ) : '0'; ?>" min="0" step="1">
					</div>

					<div>
						<button type="submit" name="save_class_row" class="ifs-educore-btn-action-trigger">
							<span class="dashicons <?php echo $is_edit ? 'dashicons-edit' : 'dashicons-plus-alt2'; ?>"></span> 
							<?php echo $is_edit ? esc_html__( 'Update Unit', 'ifsedu-school-management' ) : esc_html__( 'Add Unit', 'ifsedu-school-management' ); ?>
						</button>
						<?php if ( $is_edit ) : ?>
							<a href="<?php echo esc_url( $base_url ); ?>" class="ifs-educore-cancel-link"><?php esc_html_e( 'Cancel', 'ifsedu-school-management' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>

		<div class="ifs-educore-bento-box">
			<div class="ifs-educore-header-flex-between">
				<h5 class="ifs-educore-bento-subheading" style="margin:0; border:none; padding:0;"><?php esc_html_e( 'Configured Academic Units', 'ifsedu-school-management' ); ?></h5>

				<div style="display:flex; align-items:center; gap:12px;">
					<select id="ifs_educore_unit_class_filter" class="ifs-educore-filter-select">
						<option value="all"><?php esc_html_e( 'All Classes Filter', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $unique_class_names as $cname ) : ?>
							<option value="<?php echo esc_attr( $cname ); ?>"><?php echo esc_html( $cname ); ?></option>
						<?php endforeach; ?>
					</select>

					<span class="ifs-educore-count-pill" id="ifs_educore_unit_count_pill">
						<?php echo absint( count( $classes ) ); ?> <?php esc_html_e( 'Units Configured', 'ifsedu-school-management' ); ?>
					</span>
				</div>
			</div>

			<div class="ifs-educore-responsive-datatable">
				<table class="ifs-educore-architecture-table" id="ifs_educore_units_table">
					<thead>
						<tr>
							<th style="width: 15%;"><?php esc_html_e( 'Order', 'ifsedu-school-management' ); ?></th>
							<th style="width: 35%;"><?php esc_html_e( 'Class Name', 'ifsedu-school-management' ); ?></th>
							<th style="width: 30%;"><?php esc_html_e( 'Section Name', 'ifsedu-school-management' ); ?></th>
							<th style="width: 20%; text-align: right;"><?php esc_html_e( 'Actions', 'ifsedu-school-management' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						if ( ! empty( $classes ) ) :
							foreach ( $classes as $cls ) :
								$cls_internal_id = absint( $cls->id );
								$edit_link       = add_query_arg(
									array(
										'action' => 'edit_unit',
										'id'     => $cls_internal_id,
									),
									$base_url
								);
								$delete_link     = wp_nonce_url(
									add_query_arg(
										array(
											'action' => 'delete_unit',
											'id'     => $cls_internal_id,
										),
										$base_url
									),
									'delete_unit_action_' . $cls_internal_id
								);
								$display_order   = isset( $cls->sort_order ) ? (int) $cls->sort_order : 0;
								?>
							<tr data-class-name="<?php echo esc_attr( $cls->class_name ); ?>">
								<td>
									<span class="ifs-educore-order-pill"><?php echo esc_html( $display_order ); ?></span>
								</td>
								<td style="font-weight: 700; color: #0f172a;"><?php echo esc_html( $cls->class_name ); ?></td>
								<td>
									<?php if ( ! empty( $cls->section_name ) ) : ?>
										<span class="ifs-educore-section-tag"><?php echo esc_html( $cls->section_name ); ?></span>
									<?php else : ?>
										<span class="ifs-educore-na-text"><?php esc_html_e( 'N/A', 'ifsedu-school-management' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="ifs-educore-actions-cell">
									<a href="<?php echo esc_url( $edit_link ); ?>" class="ifs-educore-square-btn ifs-educore-btn-edit" title="<?php esc_attr_e( 'Edit Unit', 'ifsedu-school-management' ); ?>"><span class="dashicons dashicons-edit"></span></a>
									<a href="<?php echo esc_url( $delete_link ); ?>" class="ifs-educore-square-btn ifs-educore-btn-delete" title="<?php esc_attr_e( 'Delete Unit', 'ifsedu-school-management' ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this academic unit?', 'ifsedu-school-management' ) ); ?>');"><span class="dashicons dashicons-trash"></span></a>
								</td>
							</tr>
								<?php
							endforeach;
						else :
							?>
							<tr><td colspan="4" class="ifs-educore-empty-cell"><?php esc_html_e( 'No academic units configured yet.', 'ifsedu-school-management' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<?php
}