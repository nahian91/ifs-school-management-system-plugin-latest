<?php
/**
 * High-End Academic Staff & Teachers Sub-Navigation Engine & Router Matrix
 * File: inc/staff/staff-tabs.php
 * Text Domain: ifsedu-school-management
 * Architecture: Bento Layout Viewports with Integrated Hardware Print Lockdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Immediate access layer lockdown.
}

if ( ! function_exists( 'educore_staff_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized to manage Staff & HR records.
	 */
	function educore_staff_user_can_access() {
		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true ) ) {
			return true;
		}
		if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'administrator', 'hr_manager', 'principal', 'vice_principal' ) ) ) {
			return true;
		}
		return false;
	}
}

if ( ! function_exists( 'educore_staff_maybe_load_subfile' ) ) {
	/**
	 * Safely load a staff sub-module file if present.
	 *
	 * @param string $filename Sub-module filename.
	 */
	function educore_staff_maybe_load_subfile( $filename ) {
		$staff_dir = defined( 'EDUCORE_PATH' ) ? EDUCORE_PATH . 'inc/staff/' : plugin_dir_path( __FILE__ );
		$filepath  = $staff_dir . $filename;
		if ( file_exists( $filepath ) ) {
			require_once $filepath;
		}
	}
}

/**
 * Main Staff Tab Router & Execution Controller
 */
function educore_staff_tab() {
	if ( ! educore_staff_user_can_access() ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access the staff module.', 'ifsedu-school-management' ) );
	}

	$allowed_sub_tabs = array( 'list', 'add', 'edit', 'view', 'id_card', 'id_cards', 'delete' );

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$raw_sub_tab = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'list';
	// phpcs:enable

	$sub_tab = in_array( $raw_sub_tab, $allowed_sub_tabs, true ) ? $raw_sub_tab : 'list';

	$base_admin_url = admin_url( 'admin.php' );
	$all_staff_url  = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'staff',
			'sub'  => 'list',
		),
		$base_admin_url
	);
	$add_staff_url  = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'staff',
			'sub'  => 'add',
		),
		$base_admin_url
	);
	$id_card_url    = add_query_arg(
		array(
			'page' => 'school_management_system',
			'tab'  => 'staff',
			'sub'  => 'id_card',
		),
		$base_admin_url
	);
	?>
	<div class="ifs-educore-staff-nav-root">

		<!-- Top Sub-Navigation Menu Bar (Bento Frame Layer) -->
		<div class="ifs-educore-top-nav-wrapper no-print">
			<div class="ifs-educore-nav-button-group">
				<a href="<?php echo esc_url( $all_staff_url ); ?>" 
				   class="ifs-educore-nav-link <?php echo ( 'list' === $sub_tab ) ? 'ifs-educore-nav-link-active' : 'ifs-educore-nav-link-inactive'; ?>">
					<span class="dashicons dashicons-businessman"></span> <?php esc_html_e( 'All Staff & Teachers', 'ifsedu-school-management' ); ?>
				</a>

				<a href="<?php echo esc_url( $add_staff_url ); ?>" 
				   class="ifs-educore-nav-link <?php echo ( 'add' === $sub_tab ) ? 'ifs-educore-nav-link-active' : 'ifs-educore-nav-link-inactive'; ?>">
					<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( '+ Add New Staff', 'ifsedu-school-management' ); ?>
				</a>

				<a href="<?php echo esc_url( $id_card_url ); ?>" 
				   class="ifs-educore-nav-link <?php echo ( 'id_card' === $sub_tab || 'id_cards' === $sub_tab ) ? 'ifs-educore-nav-link-active' : 'ifs-educore-nav-link-inactive'; ?>">
					<span class="dashicons dashicons-id"></span> <?php esc_html_e( 'Print ID Cards', 'ifsedu-school-management' ); ?>
				</a>
			</div>

			<?php if ( 'edit' === $sub_tab || 'view' === $sub_tab ) : ?>
				<div>
					<span class="ifs-educore-context-badge">
						<span class="dashicons dashicons-edit"></span>
						<?php
						printf(
							/* translators: %s: Action verb (e.g. Edit, View) */
							esc_html__( '%sing Staff Record', 'ifsedu-school-management' ),
							esc_html( ucfirst( $sub_tab ) )
						);
						?>
					</span>
				</div>
			<?php endif; ?>
		</div>

		<!-- System HR/Staff Viewport Execution Core -->
		<div class="ifs-educore-module-viewport-container">
			<?php
			switch ( $sub_tab ) {
				case 'add':
				case 'edit':
					if ( ! function_exists( 'educore_staff_add_edit_view' ) ) {
						educore_staff_maybe_load_subfile( 'staff-add-edit.php' );
					}
					if ( function_exists( 'educore_staff_add_edit_view' ) ) {
						educore_staff_add_edit_view();
					} else {
						echo '<div class="ifs-educore-notice-card"><span class="dashicons dashicons-info"></span> ' . esc_html__( 'Add/Edit Staff module initializing.', 'ifsedu-school-management' ) . '</div>';
					}
					break;

				case 'view':
					if ( ! function_exists( 'educore_staff_profile_view' ) ) {
						educore_staff_maybe_load_subfile( 'staff-profile.php' );
						educore_staff_maybe_load_subfile( 'staff-view.php' );
					}
					if ( function_exists( 'educore_staff_profile_view' ) ) {
						educore_staff_profile_view();
					} elseif ( function_exists( 'educore_staff_view' ) ) {
						educore_staff_view();
					} else {
						echo '<div class="ifs-educore-notice-card"><span class="dashicons dashicons-info"></span> ' . esc_html__( 'Profile view module initializing.', 'ifsedu-school-management' ) . '</div>';
					}
					break;

				case 'id_card':
				case 'id_cards':
					if ( ! function_exists( 'educore_staff_id_cards_view' ) ) {
						educore_staff_maybe_load_subfile( 'staff-id-cards.php' );
						educore_staff_maybe_load_subfile( 'staff-card.php' );
					}
					if ( function_exists( 'educore_staff_id_cards_view' ) ) {
						educore_staff_id_cards_view();
					} elseif ( function_exists( 'educore_staff_card_view' ) ) {
						educore_staff_card_view();
					} else {
						echo '<div class="ifs-educore-notice-card"><span class="dashicons dashicons-info"></span> ' .
							wp_kses(
								sprintf(
									/* translators: %s: Function name */
									__( 'Staff ID Cards module initializing. Please load %s template file.', 'ifsedu-school-management' ),
									'<code>educore_staff_id_cards_view()</code>'
								),
								array( 'code' => array() )
							) . '</div>';
					}
					break;

				case 'delete':
					if ( ! function_exists( 'educore_staff_delete_action' ) ) {
						educore_staff_maybe_load_subfile( 'staff-delete.php' );
					}
					if ( function_exists( 'educore_staff_delete_action' ) ) {
						educore_staff_delete_action();
					}
					break;

				case 'list':
				default:
					if ( ! function_exists( 'educore_staff_list_view' ) ) {
						educore_staff_maybe_load_subfile( 'staff-list.php' );
					}
					if ( function_exists( 'educore_staff_list_view' ) ) {
						educore_staff_list_view();
					} else {
						echo '<div class="ifs-educore-notice-card"><span class="dashicons dashicons-info"></span> ' . esc_html__( 'Staff List View module initializing.', 'ifsedu-school-management' ) . '</div>';
					}
					break;
			}
			?>
		</div>
	</div>
	<?php
}