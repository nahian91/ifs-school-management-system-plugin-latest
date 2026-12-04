<?php
/**
 * Academic Staff ID Card Printing Engine
 * File: inc/staff/staff-id-cards.php
 * Target Table: sms_staff
 * Text Domain: ifsedu-school-management
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Lockdown direct access.
}

if ( ! function_exists( 'educore_staff_id_get_table' ) ) {
	/**
	 * Helper: Defensive table name resolver for staff ID card module
	 *
	 * @param string $key Table short key.
	 * @return string Full table name.
	 */
	function educore_staff_id_get_table( string $key ): string {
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

if ( ! function_exists( 'educore_staff_id_user_can_access' ) ) {
	/**
	 * Check whether current user can access Staff ID Card printing engine.
	 */
	function educore_staff_id_user_can_access(): bool {
		if ( function_exists( 'educore_staff_user_can_access' ) ) {
			return (bool) educore_staff_user_can_access();
		}
		return current_user_can( 'manage_options' );
	}
}

/**
 * AJAX Handler: Fetch Staff Names by Staff Type
 */
add_action( 'wp_ajax_ifs_educore_get_staff_names_by_type', 'ifs_educore_get_staff_names_by_type_handler' );
function ifs_educore_get_staff_names_by_type_handler(): void {
	check_ajax_referer( 'ifs_educore_staff_id_nonce', 'security' );

	if ( ! educore_staff_id_user_can_access() ) {
		wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'ifsedu-school-management' ) ) );
	}

	global $wpdb;
	$table_staff = educore_staff_id_get_table( 'staff' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$staff_type = isset( $_POST['staff_type'] ) ? sanitize_text_field( wp_unslash( $_POST['staff_type'] ) ) : '';
	// phpcs:enable

	if ( empty( $staff_type ) ) {
		wp_send_json_success( array() );
	}

	$results = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT id, full_name, index_no FROM %i WHERE staff_type = %s ORDER BY full_name ASC LIMIT 500',
			$table_staff,
			$staff_type
		)
	);

	wp_send_json_success( is_array( $results ) ? $results : array() );
}

/**
 * High-End Academic Staff ID Card Printing Engine
 * Schema: {$wpdb->prefix}sms_staff
 * Dimensions: CR80 Standard (54mm x 86mm)
 */
function educore_staff_id_cards_view(): void {
	global $wpdb;

	if ( ! educore_staff_id_user_can_access() ) {
		wp_die( esc_html__( 'You do not have permission to access staff ID cards.', 'ifsedu-school-management' ) );
	}

	$table_staff = educore_staff_id_get_table( 'staff' );

	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_staff ) ) !== $table_staff ) {
		?>
		<div class="ifs-educore-id-db-error-alert" style="padding:14px; background:#fef2f2; border-left:4px solid #dc2626; color:#991b1b; font-weight:700; border-radius:8px; margin-top:20px;">
			Database Error: Table <code><?php echo esc_html( $table_staff ); ?></code> does not exist.
		</div>
		<?php
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$is_loaded     = isset( $_GET['load_staff'] ) && '1' === $_GET['load_staff'];
	$selected_type = isset( $_GET['staff_type'] ) ? sanitize_text_field( wp_unslash( $_GET['staff_type'] ) ) : '';
	$selected_id   = isset( $_GET['staff_id'] ) ? absint( wp_unslash( $_GET['staff_id'] ) ) : 0;
	$search_query  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	// phpcs:enable

	$staff_types = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT DISTINCT staff_type FROM %i WHERE staff_type != %s ORDER BY staff_type ASC',
			$table_staff,
			''
		)
	);

	$type_staff_members = array();
	if ( ! empty( $selected_type ) ) {
		$type_staff_members = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, full_name, index_no FROM %i WHERE staff_type = %s ORDER BY full_name ASC LIMIT 500',
				$table_staff,
				$selected_type
			)
		);
	}

	$staff_members = array();

	if ( $is_loaded || ! empty( $selected_type ) || ! empty( $search_query ) || $selected_id > 0 ) {
		$where_clauses = array( '1=1' );
		$params        = array();

		if ( ! empty( $selected_type ) ) {
			$where_clauses[] = 'staff_type = %s';
			$params[]        = $selected_type;
		}

		if ( $selected_id > 0 ) {
			$where_clauses[] = 'id = %d';
			$params[]        = $selected_id;
		}

		if ( ! empty( $search_query ) ) {
			$where_clauses[] = '(full_name LIKE %s OR designation LIKE %s OR phone LIKE %s OR index_no LIKE %s OR nid_no LIKE %s)';
			$like_s          = '%' . $wpdb->esc_like( $search_query ) . '%';
			$params[]        = $like_s;
			$params[]        = $like_s;
			$params[]        = $like_s;
			$params[]        = $like_s;
			$params[]        = $like_s;
		}

		$where_sql = implode( ' AND ', $where_clauses );
		$sql       = "SELECT * FROM `{$table_staff}` WHERE {$where_sql} ORDER BY order_number ASC, id DESC LIMIT 300";

		if ( ! empty( $params ) ) {
			$staff_members = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		} else {
			$staff_members = $wpdb->get_results( $sql );
		}
	}

	$school_name   = get_option( 'educore_school_name', get_bloginfo( 'name' ) );
	$school_logo   = get_option( 'educore_school_logo', '' );
	$principal_sig = get_option( 'educore_principal_sig', '' );

	if ( empty( $school_name ) || 'WordPress' === $school_name ) {
		$school_name = get_bloginfo( 'name' );
	}

	$ajax_nonce = wp_create_nonce( 'ifs_educore_staff_id_nonce' );
	?>

	<div class="ifs-educore-id-cards-root" data-staff-id-nonce="<?php echo esc_attr( $ajax_nonce ); ?>">
		<!-- Top Navigation & Control Panel -->
		<div class="ifs-educore-bento-filter-card no-print">
			<form method="get" class="ifs-educore-filter-single-row">
				<input type="hidden" name="page" value="school_management_system">
				<input type="hidden" name="tab" value="staff">
				<input type="hidden" name="sub" value="id_card">

				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="staff_type_select">
						<span class="dashicons dashicons-category" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
						<?php esc_html_e( '1. Staff Type', 'ifsedu-school-management' ); ?>
					</label>
					<select name="staff_type" id="staff_type_select" class="ifs-educore-select" onchange="ifsEducoreFetchStaffNames(this.value)">
						<option value=""><?php esc_html_e( '-- All Staff Types --', 'ifsedu-school-management' ); ?></option>
						<?php if ( ! empty( $staff_types ) ) : ?>
							<?php foreach ( $staff_types as $st ) : ?>
								<option value="<?php echo esc_attr( $st->staff_type ); ?>" <?php selected( $selected_type, $st->staff_type ); ?>>
									<?php echo esc_html( ucfirst( $st->staff_type ) ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</div>

				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="staff_name_select">
						<span class="dashicons dashicons-businessman" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
						<?php esc_html_e( '2. Specific Member', 'ifsedu-school-management' ); ?>
					</label>
					<select name="staff_id" id="staff_name_select" class="ifs-educore-select" <?php echo empty( $selected_type ) ? 'disabled' : ''; ?>>
						<option value=""><?php esc_html_e( '-- All Persons --', 'ifsedu-school-management' ); ?></option>
						<?php
						if ( ! empty( $type_staff_members ) ) :
							foreach ( $type_staff_members as $person ) :
								$person_id = absint( $person->id );
								?>
								<option value="<?php echo absint( $person_id ); ?>" <?php selected( $selected_id, $person_id ); ?>>
									<?php echo esc_html( $person->full_name . ( $person->index_no ? ' (' . $person->index_no . ')' : '' ) ); ?>
								</option>
								<?php
							endforeach;
						endif;
						?>
					</select>
				</div>

				<div class="ifs-educore-form-group">
					<label class="ifs-educore-form-label" for="staff_search_input">
						<span class="dashicons dashicons-search" style="font-size:14px; width:14px; height:14px; color:#00523c;"></span>
						<?php esc_html_e( '3. Search', 'ifsedu-school-management' ); ?>
					</label>
					<input type="text" name="s" id="staff_search_input" class="ifs-educore-input" placeholder="<?php esc_attr_e( 'Phone, index, NID...', 'ifsedu-school-management' ); ?>" value="<?php echo esc_attr( $search_query ); ?>">
				</div>

				<div class="ifs-action-item">
					<button type="submit" name="load_staff" value="1" class="ifs-educore-btn-primary">
						<span class="dashicons dashicons-filter"></span> <?php esc_html_e( 'Filter & Load', 'ifsedu-school-management' ); ?>
					</button>
				</div>

				<div class="ifs-action-item">
					<?php if ( ! $is_loaded && empty( $selected_type ) && empty( $search_query ) && 0 === $selected_id ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=staff&sub=id_card&load_staff=1' ) ); ?>" class="ifs-educore-btn-secondary">
							<span class="dashicons dashicons-groups"></span> <?php esc_html_e( 'Load All', 'ifsedu-school-management' ); ?>
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=staff&sub=id_card' ) ); ?>" class="ifs-educore-btn-secondary">
							<?php esc_html_e( 'Reset', 'ifsedu-school-management' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</form>

			<?php if ( ! empty( $staff_members ) ) : ?>
				<div style="display: flex; gap: 10px; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 16px; margin-top: 16px;">
					<button type="button" class="ifs-educore-btn-secondary" onclick="ifsEducoreToggleSelectAll(this)">
						<span class="dashicons dashicons-editor-ul"></span> <?php esc_html_e( 'Toggle Select All', 'ifsedu-school-management' ); ?>
					</button>
					<button type="button" class="ifs-educore-btn-primary" onclick="window.print();">
						<span class="dashicons dashicons-printer"></span> <?php esc_html_e( 'Print Selected Cards', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			<?php endif; ?>
		</div>

		<!-- Cards Layout Grid -->
		<?php if ( ! empty( $staff_members ) ) : ?>
			<div class="ifs-educore-id-cards-grid" id="ifsEducoreIDCardsGrid">
				<?php
				foreach ( $staff_members as $staff ) :
					$staff_internal_id = absint( $staff->id );
					$photo_url         = ! empty( $staff->profile_image ) ? $staff->profile_image : '';
					$staff_code        = ! empty( $staff->index_no ) ? $staff->index_no : 'STF-' . str_pad( (string) $staff_internal_id, 4, '0', STR_PAD_LEFT );

					$join_ts      = ( ! empty( $staff->joining_date ) && '1970-01-01' !== $staff->joining_date ) ? strtotime( $staff->joining_date ) : false;
					$joining_date = $join_ts ? date_i18n( 'M Y', $join_ts ) : 'N/A';

					$blood_group = ! empty( $staff->blood_group ) ? $staff->blood_group : 'N/A';
					$full_name   = ! empty( $staff->full_name ) ? $staff->full_name : 'Staff Member';
					$phone       = ! empty( $staff->phone ) ? $staff->phone : 'N/A';
					?>

					<div class="ifs-educore-card-wrapper" id="card-wrap-<?php echo absint( $staff_internal_id ); ?>">
						<label class="ifs-educore-card-checkbox-label no-print">
							<input type="checkbox" class="ifs-educore-card-select-cb" checked data-target="card-wrap-<?php echo absint( $staff_internal_id ); ?>" onchange="ifsEducoreSyncCardPrintState(this)">
							<?php esc_html_e( 'Print Card', 'ifsedu-school-management' ); ?>
						</label>

						<div class="ifs-educore-id-card-unit">
							<div class="ifs-educore-card-header">
								<?php if ( ! empty( $school_logo ) ) : ?>
									<img src="<?php echo esc_url( $school_logo ); ?>" alt="Logo" class="ifs-educore-staff-logo">
								<?php endif; ?>
								<div class="ifs-educore-inst-name"><?php echo esc_html( $school_name ); ?></div>
							</div>

							<div class="ifs-educore-photo-box">
								<?php if ( $photo_url ) : ?>
									<img src="<?php echo esc_url( $photo_url ); ?>" alt="Photo">
								<?php else : ?>
									<span class="dashicons dashicons-admin-users" style="font-size: 32px; width: 32px; height: 32px; color: #cbd5e1;"></span>
								<?php endif; ?>
							</div>

							<div class="ifs-educore-card-body">
								<div class="ifs-educore-info-name"><?php echo esc_html( $full_name ); ?></div>
								<div class="ifs-educore-info-designation"><?php echo esc_html( ! empty( $staff->designation ) ? $staff->designation : 'Staff Member' ); ?></div>

								<table class="ifs-educore-info-table">
									<tr>
										<td class="lbl"><?php esc_html_e( 'ID No:', 'ifsedu-school-management' ); ?></td>
										<td class="val"><?php echo esc_html( $staff_code ); ?></td>
									</tr>
									<tr>
										<td class="lbl"><?php esc_html_e( 'Phone:', 'ifsedu-school-management' ); ?></td>
										<td class="val"><?php echo esc_html( $phone ); ?></td>
									</tr>
									<tr>
										<td class="lbl"><?php esc_html_e( 'Joined:', 'ifsedu-school-management' ); ?></td>
										<td class="val"><?php echo esc_html( $joining_date ); ?></td>
									</tr>
									<tr>
										<td class="lbl"><?php esc_html_e( 'Blood:', 'ifsedu-school-management' ); ?></td>
										<td class="val" style="color:#dc2626;"><?php echo esc_html( $blood_group ); ?></td>
									</tr>
								</table>
							</div>

							<div class="ifs-educore-card-footer">
								<div class="ifs-educore-barcode-sim">||| ||||| || |||</div>
								<div class="ifs-educore-sign-block">
									<?php if ( ! empty( $principal_sig ) ) : ?>
										<img src="<?php echo esc_url( $principal_sig ); ?>" alt="Signature" class="ifs-educore-staff-sig-img">
									<?php endif; ?>
									<div class="ifs-educore-sign-line"></div>
									<div class="ifs-educore-sign-text"><?php esc_html_e( 'Authority Sign', 'ifsedu-school-management' ); ?></div>
								</div>
							</div>
						</div>
					</div>

				<?php endforeach; ?>
			</div>
		<?php elseif ( $is_loaded || ! empty( $selected_type ) || ! empty( $search_query ) || $selected_id > 0 ) : ?>
			<div class="ifs-educore-empty-state-card">
				<span class="dashicons dashicons-id-alt" style="font-size: 48px; width: 48px; height: 48px; color: #cbd5e1;"></span>
				<h3 style="margin: 12px 0 6px 0; color: #0f172a; font-weight:700;"><?php esc_html_e( 'No Staff Records Found', 'ifsedu-school-management' ); ?></h3>
				<p style="color: #64748b; margin: 0;"><?php echo sprintf( esc_html__( 'No matching records were found in %s for your filter criteria.', 'ifsedu-school-management' ), '<code>' . esc_html( $table_staff ) . '</code>' ); ?></p>
			</div>
		<?php else : ?>
			<div class="ifs-educore-idle-state-card">
				<span class="dashicons dashicons-groups" style="font-size: 52px; width: 52px; height: 52px; color: #00523c; opacity: 0.8;"></span>
				<h3 style="margin: 16px 0 8px 0; color: #0f172a; font-weight:700; font-size:18px;"><?php esc_html_e( 'Staff ID Card Printing Panel', 'ifsedu-school-management' ); ?></h3>
				<p style="color: #64748b; max-width: 460px; margin: 0 auto 20px auto; font-size:14px; line-height:1.5;">
					<?php esc_html_e( 'Select a staff type (e.g. Office, Teacher) to view specific names, or click Load All Staff to preview and print CR80 standard physical ID cards.', 'ifsedu-school-management' ); ?>
				</p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=school_management_system&tab=staff&sub=id_card&load_staff=1' ) ); ?>" class="ifs-educore-btn-primary">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Load All Staff Records', 'ifsedu-school-management' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
	<?php
}