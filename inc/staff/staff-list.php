<?php
/**
 * Staff Directory List View
 * File: inc/staff/staff-list.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access lockdown.
}

/**
 * Render Staff Directory List View & Handle Tab Navigation
 */
function educore_staff_list_view() {
	global $wpdb;
	$table_staff = $wpdb->prefix . 'sms_staff';

	$can_access = function_exists( 'educore_staff_user_can_access' ) ? educore_staff_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have permission to view the staff directory.', 'ifsedu-school-management' ) );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$active_tab = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'school_teacher';
	// phpcs:enable

	$tab_to_db_map = array(
		'school_teacher'  => array( 'Teacher', 'Teacher (School)' ),
		'college_teacher' => array( 'Teacher (College)' ),
		'staff'           => array( 'Staff' ),
		'officer'         => array( 'Officer' ),
	);

	$tab_labels = array(
		'school_teacher'  => __( 'School Teachers', 'ifsedu-school-management' ),
		'college_teacher' => __( 'College Teachers', 'ifsedu-school-management' ),
		'staff'           => __( 'Staff Members', 'ifsedu-school-management' ),
		'officer'         => __( 'Officers', 'ifsedu-school-management' ),
	);

	if ( ! array_key_exists( $active_tab, $tab_to_db_map ) ) {
		$active_tab = 'school_teacher';
	}

	$allowed_types = $tab_to_db_map[ $active_tab ];
	$current_label = $tab_labels[ $active_tab ];

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$col_rows   = $wpdb->get_results( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table_staff ) );
	$db_columns = array();
	if ( ! empty( $col_rows ) ) {
		foreach ( $col_rows as $cr ) {
			if ( isset( $cr->Field ) ) {
				$db_columns[] = (string) $cr->Field;
			}
		}
	}

	$order_col          = 'id';
	$allowed_order_cols = array( 'sort_order', 'serial_number', 'position', 'order_no', 'serial', 'id' );

	foreach ( $allowed_order_cols as $col ) {
		if ( in_array( $col, $db_columns, true ) ) {
			$order_col = $col;
			break;
		}
	}

	$placeholders  = implode( ',', array_fill( 0, count( $allowed_types ), '%s' ) );
	$query_string  = "SELECT *, `{$order_col}` AS db_order_number 
					  FROM `{$table_staff}` 
					  WHERE staff_type IN ({$placeholders}) 
					  ORDER BY `{$order_col}` ASC, id DESC";
	$staff_members = $wpdb->get_results( $wpdb->prepare( $query_string, $allowed_types ) );
	// phpcs:enable

	$unique_designations = array();
	if ( ! empty( $staff_members ) ) {
		foreach ( $staff_members as $sm ) {
			$desig = trim( (string) $sm->designation );
			if ( ! empty( $desig ) && ! in_array( $desig, $unique_designations, true ) ) {
				$unique_designations[] = $desig;
			}
		}
		sort( $unique_designations );
	}

	$base_tab_url = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'staff',
		),
		admin_url( 'admin.php' )
	);
	$school_url   = add_query_arg( 'type', 'school_teacher', $base_tab_url );
	$college_url  = add_query_arg( 'type', 'college_teacher', $base_tab_url );
	$staff_url    = add_query_arg( 'type', 'staff', $base_tab_url );
	$officer_url  = add_query_arg( 'type', 'officer', $base_tab_url );
	$add_url      = add_query_arg( 'sub', 'add', $base_tab_url );
	?>

	<div class="ifs-educore-dt-container">

		<!-- Header Title & Action CTA -->
		<div class="ifs-educore-staff-header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
			<h2 class="ifs-educore-staff-main-title" style="margin:0; font-size:20px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
				<span class="dashicons dashicons-groups ifs-educore-staff-title-icon" style="color:#00523c;"></span> 
				<?php esc_html_e( 'Teachers & Staff Directory', 'ifsedu-school-management' ); ?>
			</h2>
			<a href="<?php echo esc_url( $add_url ); ?>" class="ifs-educore-btn-success-primary" style="background:#00523c; color:#fff; padding:8px 16px; border-radius:8px; text-decoration:none; font-weight:700; font-size:13px; box-shadow:0 4px 10px rgba(0,82,60,0.2);">
				+ <?php esc_html_e( 'Add New Staff Member', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<!-- Category Tabs Navigation (4 Tabs) -->
		<div class="ifs-educore-tabs-wrapper-block" style="display:flex; gap:10px; margin-bottom:24px; flex-wrap:wrap;">
			<a href="<?php echo esc_url( $school_url ); ?>" style="padding:8px 16px; border-radius:8px; font-weight:700; font-size:13px; text-decoration:none; display:inline-flex; align-items:center; gap:6px; border:1px solid <?php echo ( 'school_teacher' === $active_tab ) ? '#00523c' : '#e2e8f0'; ?>; background:<?php echo ( 'school_teacher' === $active_tab ) ? '#00523c' : '#f8fafc'; ?>; color:<?php echo ( 'school_teacher' === $active_tab ) ? '#ffffff' : '#64748b'; ?>;">
				<span class="dashicons dashicons-welcome-learn-more" style="font-size:16px; width:16px; height:16px;"></span>
				<?php esc_html_e( 'School Teacher', 'ifsedu-school-management' ); ?>
			</a>

			<a href="<?php echo esc_url( $college_url ); ?>" style="padding:8px 16px; border-radius:8px; font-weight:700; font-size:13px; text-decoration:none; display:inline-flex; align-items:center; gap:6px; border:1px solid <?php echo ( 'college_teacher' === $active_tab ) ? '#00523c' : '#e2e8f0'; ?>; background:<?php echo ( 'college_teacher' === $active_tab ) ? '#00523c' : '#f8fafc'; ?>; color:<?php echo ( 'college_teacher' === $active_tab ) ? '#ffffff' : '#64748b'; ?>;">
				<span class="dashicons dashicons-bank" style="font-size:16px; width:16px; height:16px;"></span>
				<?php esc_html_e( 'College Teacher', 'ifsedu-school-management' ); ?>
			</a>

			<a href="<?php echo esc_url( $staff_url ); ?>" style="padding:8px 16px; border-radius:8px; font-weight:700; font-size:13px; text-decoration:none; display:inline-flex; align-items:center; gap:6px; border:1px solid <?php echo ( 'staff' === $active_tab ) ? '#00523c' : '#e2e8f0'; ?>; background:<?php echo ( 'staff' === $active_tab ) ? '#00523c' : '#f8fafc'; ?>; color:<?php echo ( 'staff' === $active_tab ) ? '#ffffff' : '#64748b'; ?>;">
				<span class="dashicons dashicons-id" style="font-size:16px; width:16px; height:16px;"></span>
				<?php esc_html_e( 'Staff', 'ifsedu-school-management' ); ?>
			</a>

			<a href="<?php echo esc_url( $officer_url ); ?>" style="padding:8px 16px; border-radius:8px; font-weight:700; font-size:13px; text-decoration:none; display:inline-flex; align-items:center; gap:6px; border:1px solid <?php echo ( 'officer' === $active_tab ) ? '#00523c' : '#e2e8f0'; ?>; background:<?php echo ( 'officer' === $active_tab ) ? '#00523c' : '#f8fafc'; ?>; color:<?php echo ( 'officer' === $active_tab ) ? '#ffffff' : '#64748b'; ?>;">
				<span class="dashicons dashicons-businessperson" style="font-size:16px; width:16px; height:16px;"></span>
				<?php esc_html_e( 'Officers', 'ifsedu-school-management' ); ?>
			</a>
		</div>

		<!-- Dynamic Success / Update Notice Alerts -->
		<?php
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$status_msg = '';
		if ( isset( $_GET['msg'] ) ) {
			$status_msg = sanitize_text_field( wp_unslash( $_GET['msg'] ) );
		} elseif ( isset( $_GET['status'] ) ) {
			$status_msg = sanitize_text_field( wp_unslash( $_GET['status'] ) );
		}
		// phpcs:enable

		if ( ! empty( $status_msg ) ) :
			?>
			<?php if ( 'success' === $status_msg ) : ?>
				<div class="notice notice-success is-dismissible" style="padding: 12px 16px; margin: 0 0 20px 0; background: #ecfdf5; border-left: 4px solid #00523c; color: #065f46; border-radius: 8px; font-weight: 600;">
					<p style="margin: 0;"><span class="dashicons dashicons-yes-alt" style="color: #00523c; vertical-align: middle; margin-right: 5px;"></span> <?php esc_html_e( 'Staff record saved successfully.', 'ifsedu-school-management' ); ?></p>
				</div>
			<?php elseif ( 'updated' === $status_msg ) : ?>
				<div class="notice notice-success is-dismissible" style="padding: 12px 16px; margin: 0 0 20px 0; background: #eff6ff; border-left: 4px solid #2563eb; color: #1e40af; border-radius: 8px; font-weight: 600;">
					<p style="margin: 0;"><span class="dashicons dashicons-saved" style="color: #2563eb; vertical-align: middle; margin-right: 5px;"></span> <?php esc_html_e( 'Staff profile updated successfully.', 'ifsedu-school-management' ); ?></p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<!-- Dynamic Metric Cards Section -->
		<div class="ifs-educore-metrics-grid">
			<div class="ifs-educore-metric-card">
				<div class="metric-card-title">
					<span><?php echo esc_html( $current_label ); ?> <?php esc_html_e( 'Overview', 'ifsedu-school-management' ); ?></span>
				</div>
				<div class="metric-card-stats">
					<div class="metric-stat-item">
						<span class="metric-stat-label"><?php esc_html_e( 'Male', 'ifsedu-school-management' ); ?></span>
						<span class="metric-stat-value" id="metric-male-count" style="color: #2563eb;">0</span>
					</div>
					<div class="metric-stat-item">
						<span class="metric-stat-label"><?php esc_html_e( 'Female', 'ifsedu-school-management' ); ?></span>
						<span class="metric-stat-value" id="metric-female-count" style="color: #db2777;">0</span>
					</div>
					<div class="metric-stat-item">
						<span class="metric-stat-label"><?php esc_html_e( 'Total', 'ifsedu-school-management' ); ?></span>
						<span class="metric-stat-value" id="metric-total-count" style="color: #00523c;">0</span>
					</div>
				</div>
			</div>
		</div>

		<!-- Filter & Search Toolbar -->
		<div class="ifs-educore-dt-toolbar">
			<div class="ifs-educore-dt-filter-box">
				<div class="ifs-educore-filter-group">
					<label for="ifs_educore_designation_filter" style="font-weight: 700; color: #475569; font-size: 13px; white-space: nowrap;">
						<span class="dashicons dashicons-filter" style="font-size: 18px; vertical-align: middle; margin-right: 4px;"></span>
						<?php esc_html_e( 'Filter Designation:', 'ifsedu-school-management' ); ?>
					</label>
					<select id="ifs_educore_designation_filter" class="ifs-educore-select-element">
						<option value=""><?php esc_html_e( 'All Designations', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $unique_designations as $desig ) : ?>
							<option value="<?php echo esc_attr( $desig ); ?>"><?php echo esc_html( $desig ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div style="flex-grow:1; max-width: 300px;">
				<input type="text" id="ifs_educore_client_search" class="ifs-educore-search-input" style="width: 100%;" placeholder="<?php esc_attr_e( 'Search by name or ID...', 'ifsedu-school-management' ); ?>">
			</div>
		</div>

		<!-- Main DataTable -->
		<div class="ifs-educore-table-responsive">
			<table id="ifs_educore_staff_main_table" class="ifs-educore-main-table">
				<thead>
					<tr>
						<th style="width: 70px; text-align: center;"><?php esc_html_e( 'Order', 'ifsedu-school-management' ); ?></th>
						<th style="width: 130px;"><?php esc_html_e( 'Staff ID', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Name', 'ifsedu-school-management' ); ?></th>
						<th><?php esc_html_e( 'Designation', 'ifsedu-school-management' ); ?></th>
						<th style="width: 160px;"><?php esc_html_e( 'Employment Type', 'ifsedu-school-management' ); ?></th>
						<th style="text-align: right; white-space: nowrap; width: 220px;"><?php esc_html_e( 'Actions', 'ifsedu-school-management' ); ?></th>
					</tr>
				</thead>
				<tbody id="ifs_educore_table_body">
					<?php
					if ( ! empty( $staff_members ) ) :
						foreach ( $staff_members as $staff ) :
							$staff_id   = absint( $staff->id );
							$view_url   = add_query_arg(
								array(
									'page' => 'school_management_system',
									'tab'  => 'staff',
									'sub'  => 'view',
									'id'   => $staff_id,
								),
								admin_url( 'admin.php' )
							);
							$edit_url   = add_query_arg(
								array(
									'page' => 'school_management_system',
									'tab'  => 'staff',
									'sub'  => 'edit',
									'id'   => $staff_id,
								),
								admin_url( 'admin.php' )
							);
							$delete_url = wp_nonce_url(
								add_query_arg(
									array(
										'page' => 'school_management_system',
										'tab'  => 'staff',
										'sub'  => 'delete',
										'id'   => $staff_id,
									),
									admin_url( 'admin.php' )
								),
								'delete_staff_' . $staff_id
							);

							$order_no         = isset( $staff->db_order_number ) ? absint( $staff->db_order_number ) : 0;
							$full_name        = ! empty( $staff->full_name ) ? $staff->full_name : ( ! empty( $staff->name ) ? $staff->name : '' );
							$display_staff_id = ! empty( $staff->staff_id ) ? strtoupper( (string) $staff->staff_id ) : '—';
							$emp_type_label   = ! empty( $staff->staff_type ) ? $staff->staff_type : ucfirst( $active_tab );
							$designation      = ! empty( $staff->designation ) ? $staff->designation : __( 'Staff Member', 'ifsedu-school-management' );

							$raw_gender   = isset( $staff->gender ) ? strtolower( trim( $staff->gender ) ) : '';
							$first_letter = function_exists( 'mb_substr' ) ? mb_substr( $full_name, 0, 1 ) : substr( $full_name, 0, 1 );
							?>
						<tr class="ifs-educore-data-row" data-designation="<?php echo esc_attr( $designation ); ?>" data-gender="<?php echo esc_attr( $raw_gender ); ?>">
							<td style="text-align:center;">
								<span style="background:#f1f5f9; color:#475569; padding:4px 8px; border-radius:6px; font-weight:700; font-size:12px;"><?php echo esc_html( $order_no ); ?></span>
							</td>
							<td>
								<code style="background:#f8fafc; border:1px solid #e2e8f0; padding:4px 8px; border-radius:4px; color:#0f172a; font-weight:700; font-size:12px;"><?php echo esc_html( $display_staff_id ); ?></code>
							</td>
							<td>
								<div class="ifs-educore-avatar-cell">
									<?php
									if ( ! empty( $staff->profile_image ) || ! empty( $staff->photo_url ) ) :
										$img_src = ! empty( $staff->profile_image ) ? $staff->profile_image : $staff->photo_url;
										?>
										<img src="<?php echo esc_url( $img_src ); ?>" class="ifs-educore-avatar-img" alt="<?php echo esc_attr( $full_name ); ?>">
									<?php else : ?>
										<div class="ifs-educore-avatar-fallback"><?php echo esc_html( strtoupper( $first_letter ) ); ?></div>
									<?php endif; ?>
									<div>
										<strong style="color:#0f172a; font-size:14px;"><?php echo esc_html( $full_name ); ?></strong>
										<?php if ( ! empty( $staff->wp_user_id ) ) : ?>
											<div style="margin-top:2px;">
												<small style="color:#64748b; font-size:11px; font-weight:600;">
													<span class="dashicons dashicons-admin-users" style="font-size: 13px; width: 13px; height: 13px; vertical-align:middle;"></span> 
													<?php printf( esc_html__( 'WP User #%d', 'ifsedu-school-management' ), absint( $staff->wp_user_id ) ); ?>
												</small>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</td>
							<td>
								<span style="color:#475569; font-weight:600; font-size:13px;"><?php echo esc_html( $designation ); ?></span>
							</td>
							<td>
								<span style="background:#eff6ff; color:#2563eb; padding:4px 10px; border-radius:6px; font-weight:700; font-size:11.5px; border:1px solid #bfdbfe;">
									<?php echo esc_html( $emp_type_label ); ?>
								</span>
							</td>
							<td style="text-align: right;">
								<div class="ifs-educore-row-actions">
									<a href="<?php echo esc_url( $view_url ); ?>" class="ifs-educore-btn-action ifs-educore-btn-view" title="<?php esc_attr_e( 'View Profile', 'ifsedu-school-management' ); ?>">
										<svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
										<?php esc_html_e( 'Profile', 'ifsedu-school-management' ); ?>
									</a>
									<a href="<?php echo esc_url( $edit_url ); ?>" class="ifs-educore-btn-action ifs-educore-btn-edit" title="<?php esc_attr_e( 'Edit Record', 'ifsedu-school-management' ); ?>">
										<svg viewBox="0 0 24 24"><path d="M3 17.25V21h4.75L17.81 9.94l-4.75-4.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 4.75 4.75 1.83-1.83z"/></svg>
										<?php esc_html_e( 'Edit', 'ifsedu-school-management' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="ifs-educore-btn-action ifs-educore-btn-delete" title="<?php esc_attr_e( 'Delete Record', 'ifsedu-school-management' ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to completely delete this staff record?', 'ifsedu-school-management' ) ); ?>');">
										<svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
										<?php esc_html_e( 'Delete', 'ifsedu-school-management' ); ?>
									</a>
								</div>
							</td>
						</tr>
							<?php
						endforeach;
					endif;
					?>
				</tbody>
			</table>
		</div>

		<div id="ifs_educore_dt_footer_target" class="ifs-educore-dt-footer-layout">
			<div id="ifs_educore_table_info"><?php esc_html_e( 'Initializing...', 'ifsedu-school-management' ); ?></div>
			<div style="display: flex; gap: 8px;">
				<button type="button" id="ifs_educore_prev_btn" class="ifs-educore-pagination-btn"><?php esc_html_e( 'Previous', 'ifsedu-school-management' ); ?></button>
				<button type="button" id="ifs_educore_next_btn" class="ifs-educore-pagination-btn"><?php esc_html_e( 'Next', 'ifsedu-school-management' ); ?></button>
			</div>
		</div>
	</div>
	<?php
}