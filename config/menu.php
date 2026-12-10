<?php
/**
 * Menu Configuration & Dynamic Router Interface
 *
 * Handles ERP tab mapping, WordPress admin menu/submenu registration,
 * sidebar layout rendering, and default WP menu restrictions.
 *
 * @package IFSEdu_School_Management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * 1. Data Map Configuration for ERP Tabs
 */
function educore_get_tabs_config() {
	$tabs = array(
		'dashboard'  => array(
			'label' => __( 'Dashboard', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 544 512"><path d="M528 0H16C7.2 0 0 7.2 0 16v480c0 8.8 7.2 16 16 16h512c8.8 0 16-7.2 16-16V16c0-8.8-7.2-16-16-16zM272 248v-88c0-4.4 3.6-8 8-8h184c4.4 0 8 3.6 8 8v88c0 4.4-3.6 8-8 8H280c-4.4 0-8-3.6-8-8zm0 176v-88c0-4.4 3.6-8 8-8h184c4.4 0 8 3.6 8 8v88c0 4.4-3.6 8-8 8H280c-4.4 0-8-3.6-8-8zM72 152c0-4.4 3.6-8 8-8h112c4.4 0 8 3.6 8 8v208c0 4.4-3.6 8-8 8H80c-4.4 0-8-3.6-8-8V152z"/></svg>',
			'roles' => array(),
		),
		'students'   => array(
			'label' => __( 'Students', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512"><path d="M320 32c-8.1 0-16.1 1.4-23.7 4.1L15.8 137.4C6.3 140.9 0 149.9 0 160s6.3 19.1 15.8 22.6l57.9 20.9C57.3 229.3 48 259.8 48 291.9v28.1c0 28.4-10.8 57.7-22.3 80.8-6.5 13-13.9 25.8-22.5 37.6-4.1 5.6-3.8 13.3 .9 18.6s12.5 5.5 18.6 1c43.6-32.3 75.3-78.8 89.6-132.3L320 380c103.5 0 197.5-44.5 259.5-114.7l44.6-16.1c9.5-3.5 15.8-12.5 15.8-22.6s-6.3-19.1-15.8-22.6L343.7 36.1C336.1 33.4 328.1 32 320 32zM128 408c0 35.3 86 72 192 72s192-36.7 192-72L496.7 262.6C454.4 316.5 390 348 320 348S185.6 316.5 143.3 262.6L128 408z"/></svg>',
			'roles' => array( 'administrator', 'teacher' ),
		),
		'attendance' => array(
			'label' => __( 'Attendance', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M152 24c0-13.3-10.7-24-24-24s-24 10.7-24 24V64H64C28.7 64 0 92.7 0 128v16 48V448c0 35.3 28.7 64 64 64H384c35.3 0 64-28.7 64-64V192 144 128c0-35.3-28.7-64-64-64H344V24c0-13.3-10.7-24-24-24s-24 10.7-24 24V64H152V24zM48 192h352v256c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16V192zm278.6 57.4c-12.5-12.5-32.8-12.5-45.3 0L192 338.7l-57.4-57.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3l80 80c12.5 12.5 32.8 12.5 45.3 0l112-112c12.5-12.5 12.5-32.8 0-45.3z"/></svg>',
			'roles' => array( 'administrator', 'teacher' ),
		),
		'fees'       => array(
			'label' => __( 'Fee Collection', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><path d="M64 64C28.7 64 0 92.7 0 128v256c0 35.3 28.7 64 64 64H512c35.3 0 64-28.7 64-64V128c0-35.3-28.7-64-64-64H64zm64 320H64V320c35.3 0 64 28.7 64 64zM64 192V128h64c0 35.3-28.7 64-64 64zM448 384c-35.3 0-64-28.7-64-64v64H448zm64-192c-35.3 0-64-28.7-64-64h64v64zM288 160a96 96 0 1 1 0 192 96 96 0 1 1 0-192z"/></svg>',
			'roles' => array( 'administrator', 'accountant' ),
		),
		'accounting' => array(
			'label' => __( 'Accounting & Ledger', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M64 32C28.7 32 0 60.7 0 96V416c0 35.3 28.7 64 64 64H448c35.3 0 64-28.7 64-64V96c0-35.3-28.7-64-64-64H64zM336 96c17.7 0 32 14.3 32 32s-14.3 32-32 32s-32-14.3-32-32s14.3-32 32-32zm0 128c17.7 0 32 14.3 32 32s-14.3 32-32 32s-32-14.3-32-32s14.3-32 32-32zM128 288h96c13.3 0 24 10.7 24 24s-10.7 24-24 24H128c-13.3 0-24-10.7-24-24s10.7-24 24-24zm0-96h96c13.3 0 24 10.7 24 24s-10.7 24-24 24H128c-13.3 0-24-10.7-24-24s10.7-24 24-24zm0-96h96c13.3 0 24 10.7 24 24s-10.7 24-24 24H128c-13.3 0-24-10.7-24-24s10.7-24 24-24z"/></svg>',
			'roles' => array( 'administrator', 'accountant' ),
		),
		'exams'      => array(
			'label' => __( 'Exams Setup', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M152.1 38.2c9.9 8.9 10.7 24 1.8 33.9l-72 80c-4.8 5.3-11.2 8.1-18.1 7.8s-13.1-3.6-17.5-9L14.4 115.1c-8.2-10-6.8-24.8 3.2-33s24.8-6.8 33 3.2l16 19.5 51.5-57.3c8.9-9.9 24-10.7 33.9-1.8zM416 128H256c-17.7 0-32-14.3-32-32s14.3-32 32-32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32zM152.1 198.2c9.9 8.9 10.7 24 1.8 33.9l-72 80c-4.8 5.3-11.2 8.1-18.1 7.8s-13.1-3.6-17.5-9L14.4 275.1c-8.2-10-6.8-24.8 3.2-33s24.8-6.8 33 3.2l16 19.5 51.5-57.3c8.9-9.9 24-10.7 33.9-1.8zM416 288H256c-17.7 0-32-14.3-32-32s14.3-32 32-32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32zM152.1 358.2c9.9 8.9 10.7 24 1.8 33.9l-72 80c-4.8 5.3-11.2 8.1-18.1 7.8s-13.1-3.6-17.5-9L14.4 435.1c-8.2-10-6.8-24.8 3.2-33s24.8-6.8 33 3.2l16 19.5 51.5-57.3c8.9-9.9 24-10.7 33.9-1.8zM416 448H256c-17.7 0-32-14.3-32-32s14.3-32 32-32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'results'    => array(
			'label' => __( 'Results & Marks', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><path d="M400 0H176c-26.5 0-48 21.5-48 48v416c0 26.5 21.5 48 48 48h224c26.5 0 48-21.5 48-48V48c0-26.5-21.5-48-48-48zm-16 416H192v-32h192v32zm0-96H192v-32h192v32zm0-96H192v-32h192v32zm0-96H192V96h192v32zM547.6 156.4L502.2 111c-12.5-12.5-32.8-12.5-45.3 0l-26.9 26.9 71.9 71.9 26.9-26.9c12.5-12.5 12.5-32.8-1.2-46.5zM28.4 156.4l45.4-45.4c12.5-12.5 32.8-12.5 45.3 0l26.9 26.9-71.9 71.9-26.9-26.9c-12.5-12.5-12.5-32.8 1.2-46.5z"/></svg>',
			'roles' => array( 'administrator', 'teacher' ),
		),
		'staff'      => array(
			'label' => __( 'Teachers & Staff', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512"><path d="M224 256A128 128 0 1 0 224 0a128 128 0 1 0 0 256zm-45.7 48C79.8 304 0 383.8 0 482.3C0 498.7 13.3 512 29.7 512H322.8c-3.1-8.8-3.7-18.4-1.4-27.8l15-60.1c2.8-11.3 8.6-21.5 16.8-29.7l40.3-40.3c-32.1-31-75.7-50.1-123.9-50.1H178.3zm435.5-68.3c-15.6-15.6-40.9-15.6-56.6 0l-29.4 29.4 71 71 29.4-29.4c15.6-15.6 15.6-40.9 0-56.6l-14.4-14.4zM375.9 417c-4.1 4.1-7 9.2-8.4 14.9l-15 60.1c-1.4 5.5 .2 11.2 4.2 15.2s9.7 5.6 15.2 4.2l60.1-15c5.6-1.4 10.8-4.3 14.9-8.4L576.1 358.7l-71-71L375.9 417z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'academics'  => array(
			'label' => __( 'Academic Setup', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M96 0C43 0 0 43 0 96V416c0 53 43 96 96 96H384h32c17.7 0 32-14.3 32-32s-14.3-32-32-32V384c17.7 0 32-14.3 32-32V32c0-17.7-14.3-32-32-32H384 96zm0 384H352v64H96c-17.7 0-32-14.3-32-32s14.3-32 32-32zm32-240c0-8.8 7.2-16 16-16H336c8.8 0 16 7.2 16 16s-7.2 16-16 16H144c-8.8 0-16-7.2-16-16zm16 48H336c8.8 0 16 7.2 16 16s-7.2 16-16 16H144c-8.8 0-16-7.2-16-16s7.2-16 16-16z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'notices'    => array(
			'label' => __( 'Notices & Events', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M160 368c26.5 0 48 21.5 48 48v16l72.5-54.4c8.3-6.2 18.4-9.6 28.8-9.6H448c8.8 0 16-7.2 16-16V64c0-8.8-7.2-16-16-16H64c-8.8 0-16 7.2-16 16V352c0 8.8 7.2 16 16 16h96zm48 124l-.2 .2-5.1 3.8-17.1 12.8c-4.8 3.6-11.3 4.2-16.8 1.5s-8.8-8.2-8.8-14.3V474.7v-4.5V416H160c-53 0-96-43-96-96V64C64 11 107-32 160-32H448c53 0 96 43 96 96V352c0 53-43 96-96 96H309.3L208 504z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'reports'    => array(
			'label' => __( 'Reports', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><path d="M336 0H48C21.5 0 0 21.5 0 48v416c0 26.5 21.5 48 48 48h288c26.5 0 48-21.5 48-48V48c0-26.5-21.5-48-48-48zM144 432H96v-48h48v48zm0-96H96v-48h48v48zm0-96H96v-48h48v48zm144 192H176v-48h112v48zm0-96H176v-48h112v48zm0-96H176v-48h112v48zm0-112H96V80h192v48z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'users'      => array(
			'label' => __( 'Users & Roles', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512"><path d="M144 0a80 80 0 1 1 0 160A80 80 0 1 1 144 0zM512 0a80 80 0 1 1 0 160A80 80 0 1 1 512 0zM0 298.7C0 239.8 47.8 192 106.7 192h74.7c58.9 0 106.7 47.8 106.7 106.7V352H0v-53.3zM352 352v-53.3c0-58.9 47.8-106.7 106.7-106.7h74.7c58.9 0 106.7 47.8 106.7 106.7V352H352zM320 256a64 64 0 1 0 0-128 64 64 0 1 0 0 128zm-96 160c0-35.3 28.7-64 64-64h64c35.3 0 64 28.7 64 64v32H224v-32z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'settings'   => array(
			'label' => __( 'Settings', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M487.4 315.7l-42.6-24.6c2.3-14.2 3.5-28.7 3.5-43.1s-1.2-28.9-3.5-43.1l42.6-24.6c11.5-6.6 15.4-21.3 8.7-32.8L447.5 61.2c-6.6-11.5-21.3-15.4-32.8-8.7L372 77.1c-22.1-14.8-46.7-26.3-72.9-33.8L292.8 12C291.1 5.2 285 0 278.1 0h-44.2c-6.9 0-13 5.2-14.7 12L213 43.3c-26.2 7.5-50.8 19-72.9 33.8l-42.7-24.6c-11.5-6.7-26.2-2.8-32.8 8.7L16.1 147.3c-6.7 11.5-2.8 26.2 8.7 32.8l42.6 24.6c-2.3 14.2-3.5 28.7-3.5 43.1s1.2 28.9 3.5 43.1l-42.6 24.6c-11.5 6.6-15.4 21.3-8.7 32.8l48.6 84.3c6.6 11.5 21.3 15.4 32.8 8.7l42.7-24.6c22.1 14.8 46.7 26.3 72.9 33.8L219.2 500c1.7 6.8 7.8 12 14.7 12h44.2c6.9 0 13-5.2 14.7-12l6.3-31.3c26.2-7.5 50.8-19 72.9-33.8l42.7 24.6c11.5 6.7 26.2 2.8 32.8-8.7l48.6-84.3c6.7-11.5 2.8-26.2-8.7-32.9zM256 336c-44.2 0-80-35.8-80-80s35.8-80 80-80 80 35.8 80 80-35.8 80-80 80z"/></svg>',
			'roles' => array( 'administrator' ),
		),
		'logout'     => array(
			'label' => __( 'Log Out', 'ifsedu-school-management' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M160 96c17.7 0 32-14.3 32-32s-14.3-32-32-32H96C43 32 0 75 0 128v256c0 53 43 96 96 96h64c17.7 0 32-14.3 32-32s-14.3-32-32-32H96c-17.7 0-32-14.3-32-32V128c0-17.7 14.3-32 32-32h64zm273 135L313 111c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3l123 123H192c-17.7 0-32 14.3-32 32s14.3 32 32 32h198.7L267.7 401.7c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0l120-120c12.5-12.5 12.5-32.8 0-45.3z"/></svg>',
			'roles' => array(),
		),
	);

	if ( ! educore_is_settings_manager() ) {
		unset( $tabs['settings'] );
	}

	return $tabs;
}

/**
 * 2. Mount Core Dashboard Admin Navigation Routing Nodes
 */
function educore_mount_core_erp_menu() {
	add_menu_page(
		__( 'EduCore - School Management System', 'ifsedu-school-management' ),
		__( 'School ERP', 'ifsedu-school-management' ),
		'read',
		'school_management_system',
		'educore_render_dynamic_router_interface',
		'dashicons-welcome-learn-more',
		20
	);

	$tabs = educore_get_tabs_config();

	foreach ( $tabs as $slug => $config ) {
		if ( 'logout' === $slug ) {
			continue;
		}

		$cap = ( array( 'administrator' ) === (array) $config['roles'] ) ? 'manage_options' : 'read';

		add_submenu_page(
			'school_management_system',
			$config['label'] . ' - ' . __( 'School ERP', 'ifsedu-school-management' ),
			$config['label'],
			$cap,
			'school_management_system_' . $slug,
			'educore_render_dynamic_router_interface'
		);
	}
}
add_action( 'admin_menu', 'educore_mount_core_erp_menu' );

/**
 * 3. Component Render Router Module Interface with Sidebar Toggle
 */
function educore_render_dynamic_router_interface() {
	$all_tabs = educore_get_tabs_config();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

	if ( empty( $active_tab ) && isset( $_GET['page'] ) ) {
		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		if ( strpos( $page, 'school_management_system_' ) === 0 ) {
			$active_tab = str_replace( 'school_management_system_', '', $page );
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( empty( $active_tab ) || ! array_key_exists( $active_tab, $all_tabs ) ) {
		$active_tab = 'dashboard';
	}

	if ( 'settings' === $active_tab && ! educore_is_settings_manager() ) {
		echo '<div class="notice notice-error" style="margin:20px 20px 20px 0;"><p>' . esc_html__( 'Access Denied: You do not possess the required privilege level for this module.', 'ifsedu-school-management' ) . '</p></div>';
		return;
	}

	if ( ! educore_has_access( $all_tabs[ $active_tab ]['roles'] ) ) {
		echo '<div class="notice notice-error" style="margin:20px 20px 20px 0;"><p>' . esc_html__( 'Access Denied: You do not possess the required privilege level for this module.', 'ifsedu-school-management' ) . '</p></div>';
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$action_param  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$sub_param     = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : '';
	$print_actions = array( 'print', 'id_card', 'admit_card', 'receipt', 'marksheet', 'invoice', 'testimonial', 'tc' );
	$is_print_mode = in_array( $action_param, $print_actions, true )
		|| ( in_array( $sub_param, $print_actions, true ) && isset( $_GET['print_mode'] ) )
		|| isset( $_GET['print_mode'] );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	global $wpdb;
	$user_id       = get_current_user_id();
	$display_name  = '';
	$designation   = '';
	$custom_avatar = '';

	$table_staff = $wpdb->prefix . 'sms_staff';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$staff_row = $wpdb->get_row( $wpdb->prepare( "SELECT full_name, designation, profile_image FROM `{$table_staff}` WHERE wp_user_id = %d LIMIT 1", $user_id ) );
	// phpcs:enable

	if ( $staff_row ) {
		$display_name  = $staff_row->full_name;
		$designation   = $staff_row->designation;
		$custom_avatar = $staff_row->profile_image;
	}

	if ( empty( $custom_avatar ) ) {
		$settings_logo = get_option( 'educore_school_logo', '' );
		if ( ! empty( $settings_logo ) ) {
			$custom_avatar = $settings_logo;
		}
	}

	if ( empty( $display_name ) ) {
		$current_user = wp_get_current_user();
		$display_name = ( $current_user && $current_user->display_name ) ? $current_user->display_name : __( 'Staff Member', 'ifsedu-school-management' );
	}
	if ( empty( $designation ) ) {
		$designation = __( 'School Administrator', 'ifsedu-school-management' );
	}
	?>

	<div id="educore-wrapper" class="school-management-system <?php echo $is_print_mode ? 'educore-print' : ''; ?>">

		<?php if ( ! $is_print_mode ) : ?>
			<aside class="educore-sidebar-container" id="educoreSidebar">
				<div class="educore-author-profile">
					<div class="profile-avatar">
						<?php
						if ( ! empty( $custom_avatar ) ) {
							echo '<img src="' . esc_url( $custom_avatar ) . '" alt="' . esc_attr( $display_name ) . '" />';
						} else {
							$default_avatar_url = EDUCORE_URL . 'assets/img/logo.png';
							echo '<img src="' . esc_url( $default_avatar_url ) . '" alt="' . esc_attr( $display_name ) . '" />';
						}
						?>
					</div>
					<div class="profile-meta">
						<h4 class="profile-name" title="<?php echo esc_attr( $display_name ); ?>"><?php echo esc_html( $display_name ); ?></h4>
						<span class="profile-designation"><?php echo esc_html( $designation ); ?></span>
					</div>
					<button type="button" class="educore-sidebar-toggle-btn" id="educoreToggleSidebar" title="<?php esc_attr_e( 'Toggle Sidebar Width', 'ifsedu-school-management' ); ?>">
						<span class="dashicons dashicons-menu-alt3"></span>
					</button>
				</div>

				<ul class="educore-left-tabs">
					<?php
					foreach ( $all_tabs as $slug => $config ) :
						if ( ! educore_has_access( $config['roles'] ) ) {
							continue;
						}
						$active_class = ( $active_tab === $slug ) ? 'active' : '';
						$target_url   = ( 'logout' === $slug )
							? wp_logout_url( admin_url( 'admin.php?page=school_management_system' ) )
							: admin_url( 'admin.php?page=school_management_system&tab=' . $slug );
						?>
						<li class="<?php echo esc_attr( 'tab-' . $slug ); ?>">
							<a class="<?php echo esc_attr( $active_class ); ?>" href="<?php echo esc_url( $target_url ); ?>" title="<?php echo esc_attr( $config['label'] ); ?>">
								<?php echo wp_kses( $config['svg'], educore_get_allowed_svg_html() ); ?>
								<span class="educore-tab-label"><?php echo esc_html( $config['label'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</aside>
			<script>
				(function() {
					var sidebar = document.getElementById('educoreSidebar');
					if (sidebar && localStorage.getItem('educore_sidebar_collapsed') === '1') {
						sidebar.classList.add('collapsed');
					}
					var toggleBtn = document.getElementById('educoreToggleSidebar');
					if (toggleBtn && sidebar) {
						toggleBtn.addEventListener('click', function() {
							setTimeout(function() {
								localStorage.setItem('educore_sidebar_collapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
							}, 50);
						});
					}
				})();
			</script>
		<?php endif; ?>

		<main class="educore-right-box">
			<?php
			$callback = 'educore_' . $active_tab . '_tab';
			if ( function_exists( $callback ) ) {
				call_user_func( $callback );
			} else {
				$alt_callback = 'educore_' . $active_tab . '_view';
				if ( function_exists( $alt_callback ) ) {
					call_user_func( $alt_callback );
				}
			}
			?>

			<?php if ( ! $is_print_mode ) : ?>
				<!-- Footer Copyright Section -->
				<footer class="educore-dashboard-footer no-print" style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0; text-align: center; color: #64748b; font-size: 13px;">
					<p style="margin: 0;">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php esc_html_e( 'Copyright by Infinity flame soft', 'ifsedu-school-management' ); ?></p>
				</footer>
			<?php endif; ?>
		</main>
	</div>
	<?php
}

/**
 * 4. Hide Default WordPress Admin Menu Items for Non-Administrators
 */
function educore_hide_default_wp_admin_menus() {
	if ( ! current_user_can( 'manage_options' ) ) {
		remove_menu_page( 'index.php' );                    // Dashboard
		remove_menu_page( 'edit.php' );                     // Posts
		remove_menu_page( 'upload.php' );                   // Media
		remove_menu_page( 'edit.php?post_type=page' );    // Pages
		remove_menu_page( 'edit-comments.php' );            // Comments
		remove_menu_page( 'themes.php' );                   // Appearance
		remove_menu_page( 'plugins.php' );                  // Plugins
		remove_menu_page( 'users.php' );                    // Users
		remove_menu_page( 'tools.php' );                    // Tools
		remove_menu_page( 'options-general.php' );          // Settings
	}
}
add_action( 'admin_menu', 'educore_hide_default_wp_admin_menus', 999 );