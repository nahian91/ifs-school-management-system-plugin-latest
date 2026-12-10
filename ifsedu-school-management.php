<?php
/**
 * Plugin Name: IFSEdu - School Management System Latest
 * Description: Standalone, high-performance management system for Schools featuring student admissions, attendance, fees, exams, results, and HR.
 * Version:     1.0
 * Author:      DevNahian
 * License:     GPL-2.0-or-later
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * 1. Constants & Path Definitions
 */
define( 'EDUCORE_VERSION', '1.0' );
define( 'EDUCORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'EDUCORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * 2. Load Core Config & Modular Dependencies
 */
$educore_db_config = EDUCORE_PATH . 'config/database.php';
if ( file_exists( $educore_db_config ) ) {
	require_once $educore_db_config;
	register_activation_hook( __FILE__, 'educore_execute_database_migration' );
}

/**
 * Ensure database schema stays up-to-date across plugin updates without manual reactivation.
 */
function educore_check_database_version() {
	if ( function_exists( 'educore_execute_database_migration' ) ) {
		$installed_ver = get_option( 'educore_db_version', '0' );
		if ( version_compare( $installed_ver, EDUCORE_VERSION, '<' ) ) {
			educore_execute_database_migration();
			update_option( 'educore_db_version', EDUCORE_VERSION );
		}
	}
}
add_action( 'plugins_loaded', 'educore_check_database_version' );

$educore_menu_config = EDUCORE_PATH . 'config/menu.php';
if ( file_exists( $educore_menu_config ) ) {
	require_once $educore_menu_config;
}

function educore_load_modular_dependencies() {
	$files = array(
		'dashboard',
		'students',
		'attendance',
		'fees',
		'exams',
		'results',
		'staff',
		'academics',
		'communication',
		'reports',
		'frontend-bridge',
		'users',
		'settings',
		'notices',
		'accounting',
	);

	foreach ( $files as $file ) {
		$path = EDUCORE_PATH . 'inc/' . $file . '.php';
		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
educore_load_modular_dependencies();

/**
 * Helper: Get allowed ERP backend roles
 */
function educore_get_erp_staff_roles() {
	return apply_filters( 'educore_erp_staff_roles', array( 'administrator', 'teacher', 'accountant' ) );
}

/**
 * Helper: Check if current user is authorized to manage settings
 */
function educore_is_settings_manager() {
	$current_user = wp_get_current_user();
	if ( ! $current_user || ! $current_user->exists() ) {
		return false;
	}

	/**
	 * Filter the capability required to manage Educore settings.
	 * Default: 'manage_options'
	 */
	$required_cap = apply_filters( 'educore_settings_manager_capability', 'manage_options' );

	return current_user_can( $required_cap );
}

/**
 * 3. Role-Based Access Control Core (RBAC Engine)
 */
function educore_has_access( $allowed_roles = array() ) {
	$current_user = wp_get_current_user();
	if ( ! $current_user || ! $current_user->exists() ) {
		return false;
	}

	if ( in_array( 'administrator', (array) $current_user->roles, true ) || current_user_can( 'manage_options' ) ) {
		return true;
	}

	if ( empty( $allowed_roles ) ) {
		$allowed_roles = educore_get_erp_staff_roles();
	}

	foreach ( $allowed_roles as $role ) {
		if ( in_array( $role, (array) $current_user->roles, true ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Helper: Allowed HTML tags for SVG rendering
 */
function educore_get_allowed_svg_html() {
	return array(
		'svg'  => array(
			'xmlns'       => true,
			'viewbox'     => true,
			'viewBox'     => true,
			'width'       => true,
			'height'      => true,
			'fill'        => true,
			'class'       => true,
			'aria-hidden' => true,
		),
		'path' => array(
			'd'    => true,
			'fill' => true,
		),
	);
}

/**
 * 4. Styles & Dynamic Assets Loading Processor
 */
function educore_enqueue_admin_assets( $hook ) {
	if ( strpos( (string) $hook, 'school_management_system' ) === false ) {
		return;
	}

	wp_enqueue_style( 'bootstrap', EDUCORE_URL . 'assets/css/bootstrap.min.css', array(), EDUCORE_VERSION );
	wp_enqueue_style( 'datatables', EDUCORE_URL . 'assets/css/jquery.dataTables.min.css', array(), EDUCORE_VERSION );
	wp_enqueue_style( 'main-style', EDUCORE_URL . 'assets/css/style.css', array(), EDUCORE_VERSION );
	wp_enqueue_style( 'educore-admin-style', EDUCORE_URL . 'assets/css/admin-style.css', array(), EDUCORE_VERSION );

	wp_enqueue_script( 'jquery' );
	wp_enqueue_script( 'bootstrap', EDUCORE_URL . 'assets/js/bootstrap.bundle.min.js', array( 'jquery' ), EDUCORE_VERSION, true );
	wp_enqueue_script( 'datatables', EDUCORE_URL . 'assets/js/jquery.dataTables.min.js', array( 'jquery' ), EDUCORE_VERSION, true );
	wp_enqueue_script( 'datepicker', EDUCORE_URL . 'assets/js/bootstrap-datepicker.js', array( 'jquery' ), EDUCORE_VERSION, true );
	wp_enqueue_script( 'educore-main', EDUCORE_URL . 'assets/js/admin-script.js', array( 'jquery' ), EDUCORE_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'educore_enqueue_admin_assets' );

/**
 * 5. Security Action & Event Logging Engine
 */
function educore_log_activity( $action_description ) {
	global $wpdb;

	$table_name   = $wpdb->prefix . 'sms_audit_logs';
	$current_user = wp_get_current_user();
	$user_id      = ( $current_user && $current_user->exists() ) ? absint( $current_user->ID ) : 0;
	$user_role    = ( $current_user && $current_user->exists() && ! empty( $current_user->roles ) )
		? sanitize_text_field( implode( ', ', (array) $current_user->roles ) )
		: 'guest';

	$ip_address = '0.0.0.0';
	if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$raw_ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		if ( filter_var( $raw_ip, FILTER_VALIDATE_IP ) ) {
			$ip_address = $raw_ip;
		}
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->insert(
		$table_name,
		array(
			'user_id'          => $user_id,
			'user_role'        => $user_role,
			'action_performed' => sanitize_text_field( $action_description ),
			'ip_address'       => $ip_address,
			'timestamp'        => current_time( 'mysql' ),
		),
		array( '%d', '%s', '%s', '%s', '%s' )
	);
	// phpcs:enable
}

/**
 * 6. Dashboard Shell Custom Layout Injection
 */
function educore_inject_dashboard_white_label_layout() {
	$screen = get_current_screen();
	if ( $screen && strpos( (string) $screen->id, 'school_management_system' ) !== false ) {
		?>
		<style>
		#wpadminbar, #adminmenu, #adminmenuback, #adminmenuwrap, #wpfooter { 
			display: none !important; 
		}
		#wpcontent, #wpbody-content { 
			margin-left: 0 !important; 
			padding: 0 !important; 
			width: 100% !important; 
		}
		body.wp-admin { 
			background: #f8fafc; 
			overflow-x: hidden; 
			font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
		}

		.school-management-system { 
			display: flex; 
			position: relative; 
			min-height: 100vh; 
			width: 100%;
		}

		.educore-sidebar-container { 
			width: 250px; 
			flex-shrink: 0; 
			background: #ffffff; 
			border-right: 1px solid #e2e8f0; 
			position: sticky;
			top: 0;
			height: 100vh;
			display: flex;
			flex-direction: column;
			box-sizing: border-box;
			z-index: 99;
			transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
		}

		.educore-sidebar-container.collapsed {
			width: 78px;
		}

		.educore-author-profile { 
			width: 100%;
			display: flex; 
			align-items: center; 
			gap: 12px; 
			padding: 18px 16px; 
			border-bottom: 1px solid #e2e8f0; 
			box-sizing: border-box;
			flex-shrink: 0;
			background: #ffffff;
			position: relative;
		}

		.educore-author-profile .profile-avatar img { 
			width: 44px; 
			height: 44px; 
			border-radius: 50%; 
			border: 2px solid #00523c; 
			object-fit: cover;
			flex-shrink: 0;
		}

		.educore-author-profile .profile-meta { 
			display: flex; 
			flex-direction: column; 
			gap: 2px; 
			overflow: hidden; 
			transition: opacity 0.2s ease, width 0.2s ease; 
			white-space: nowrap; 
		}

		.educore-author-profile .profile-name { 
			margin: 0; 
			font-size: 14px; 
			font-weight: 800; 
			color: #0f172a;
			overflow: hidden; 
			text-overflow: ellipsis; 
		}

		.educore-author-profile .profile-designation { 
			font-size: 11.5px; 
			font-weight: 600; 
			color: #64748b;
			overflow: hidden; 
			text-overflow: ellipsis; 
		}

		.educore-sidebar-toggle-btn { 
			background: transparent; 
			border: none; 
			color: #64748b; 
			cursor: pointer; 
			padding: 4px; 
			border-radius: 6px; 
			display: flex; 
			align-items: center; 
			justify-content: center; 
			margin-left: auto; 
			transition: background-color 0.2s, color 0.2s; 
		}
		.educore-sidebar-toggle-btn:hover { 
			background: #f1f5f9; 
			color: #00523c; 
		}

		.educore-sidebar-container.collapsed .profile-meta,
		.educore-sidebar-container.collapsed .educore-tab-label { 
			display: none !important; 
		}

		.educore-sidebar-container.collapsed .educore-author-profile { 
			justify-content: center; 
			padding: 16px 8px; 
		}
		.educore-sidebar-container.collapsed .educore-sidebar-toggle-btn { 
			position: absolute; 
			bottom: -14px; 
			right: 50%; 
			transform: translateX(50%); 
			background: #ffffff; 
			border: 1px solid #cbd5e1; 
			border-radius: 50%; 
			width: 26px; 
			height: 26px; 
			box-shadow: 0 2px 6px rgba(0,0,0,0.08); 
		}

		.educore-left-tabs { 
			width: 100%;
			margin: 0; 
			padding: 12px 8px; 
			list-style: none; 
			flex: 1;
			overflow-y: auto;
			display: flex;
			flex-direction: column;
			gap: 4px;
			box-sizing: border-box;
			scrollbar-width: thin;
			scrollbar-color: #cbd5e1 transparent;
		}

		.educore-left-tabs li a { 
			display: flex; 
			align-items: center; 
			gap: 12px; 
			padding: 10px 14px; 
			color: #475569; 
			text-decoration: none; 
			font-weight: 700; 
			font-size: 13.5px; 
			border-radius: 10px;
			transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); 
			white-space: nowrap;
		}

		.educore-sidebar-container.collapsed .educore-left-tabs li a {
			justify-content: center;
			padding: 10px;
		}

		.educore-left-tabs li a svg { 
			width: 18px; 
			height: 18px; 
			fill: #64748b; 
			flex-shrink: 0; 
			transition: fill 0.2s ease; 
		}

		.educore-left-tabs li a:hover { 
			background: #f0fdf4; 
			color: #065f46; 
		}
		.educore-left-tabs li a:hover svg { fill: #00523c; }

		.educore-left-tabs li a.active { 
			background: #00523c; 
			color: #ffffff; 
			box-shadow: 0 4px 12px rgba(0, 106, 78, 0.2);
		}
		.educore-left-tabs li a.active svg { fill: #ffffff; }

		.educore-left-tabs li.tab-logout a:hover { 
			background: #fef2f2; 
			color: #dc2626; 
		}
		.educore-left-tabs li.tab-logout a:hover svg { fill: #dc2626; }

		.educore-right-box { 
			flex: 1; 
			background: #f8fafc; 
			padding: 30px 34px; 
			min-width: 0;
			box-sizing: border-box;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
		}

		@media print {
			html, body.wp-admin {
				background: #ffffff !important;
				margin: 0 !important;
				padding: 0 !important;
				overflow: visible !important;
			}
			.educore-sidebar-container, .no-print, .notice, .updated, .error { 
				display: none !important; 
			}
			.school-management-system {
				display: block !important;
				min-height: auto !important;
			}
			.educore-right-box { 
				padding: 0 !important; 
				margin: 0 !important;
				background: #ffffff !important; 
				display: block !important;
				width: 100% !important;
			}
		}
		</style>
		<?php
	}
}
add_action( 'admin_head', 'educore_inject_dashboard_white_label_layout' );

/**
 * 7. Security & Redirection Hooks
 */
function educore_handle_secure_logout_redirection() {
	wp_safe_redirect( home_url() );
	exit;
}
add_action( 'wp_logout', 'educore_handle_secure_logout_redirection' );

/**
 * 8. Enhanced White-Label Login Page
 */
function educore_apply_white_label_login_styles() {
	$custom_logo_url = EDUCORE_URL . 'assets/img/logo.png';
	?>
	<style type="text/css">
		body.login { 
			background: #f1f5f9 !important; 
			font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important; 
			display: flex;
			align-items: center;
			justify-content: center;
			min-height: 100vh;
			margin: 0;
			padding: 20px;
			box-sizing: border-box;
		}
		
		body.login::after {
			content: "";
			clear: both;
			display: table;
		}

		#login { 
			width: 380px !important; 
			padding: 0 !important;
			margin: 0 !important;
			float: none !important;
			display: inline-block;
			vertical-align: middle;
		}

		.login h1 {
			width: 100% !important;
			text-align: center;
		}

		#login h1 a, .login h1 a {
			background-image: url('<?php echo esc_url( $custom_logo_url ); ?>') !important;
			height: 70px !important;
			width: 100% !important;
			background-size: contain !important;
			background-position: center !important;
			margin-bottom: 20px !important;
			background-color: transparent;
		}
		.login form { 
			background: #ffffff !important; 
			border: 1px solid #e2e8f0 !important; 
			box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05) !important; 
			border-radius: 14px !important; 
			padding: 30px !important; 
		}
		.login label {
			color: #334155 !important;
			font-weight: 600 !important;
			font-size: 13.5px !important;
		}
		.login input.input {
			background: #f8fafc !important;
			border: 1px solid #cbd5e1 !important;
			border-radius: 8px !important;
			padding: 10px 12px !important;
			color: #0f172a !important;
			font-size: 14px !important;
			box-shadow: none !important;
			transition: all 0.2s ease;
		}
		.login input.input:focus {
			border-color: #00523c !important;
			background: #ffffff !important;
			box-shadow: 0 0 0 3px rgba(0, 86, 167, 0.15) !important;
		}
		.wp-core-ui .button-primary { 
			background: #00523c !important; 
			border: none !important; 
			border-radius: 8px !important; 
			height: 42px !important; 
			font-weight: 600 !important;
			font-size: 14px !important;
			width: 100% !important;
			transition: background 0.2s ease;
		}
		.wp-core-ui .button-primary:hover {
			background: #004080 !important;
		}
		.login #backtoblog, .login #nav, .privacy-policy-page-link { 
			display: none !important; 
		}
	</style>
	<?php
}
add_action( 'login_enqueue_scripts', 'educore_apply_white_label_login_styles' );

function educore_get_login_logo_url() {
	return home_url();
}
add_filter( 'login_headerurl', 'educore_get_login_logo_url' );

function educore_get_login_logo_title() {
	return get_bloginfo( 'name' );
}
add_filter( 'login_headertext', 'educore_get_login_logo_title' );

/**
 * 9. Captcha Validation Engine (Stateless HMAC-Signed Verification)
 */
function educore_display_mathematical_captcha() {
	$num1 = wp_rand( 1, 9 );
	$num2 = wp_rand( 1, 9 );
	$sum  = $num1 + $num2;
	$time = time();

	$payload = $sum . '|' . $time;
	$token   = hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) ) . ':' . $payload;
	?>
	<div class="educore-captcha-container" style="margin: 15px 0;">
		<label for="educore_captcha_answer" style="display: block; margin-bottom: 4px; font-weight: bold; color: #475569;">
			<?php esc_html_e( 'Security Question', 'ifsedu-school-management' ); ?>
		</label>
		<p style="margin: 0 0 6px 0; color: #64748b; font-size: 13px;">
			<?php
			printf(
				/* translators: 1: First number, 2: Second number */
				esc_html__( 'Calculate: %1$d + %2$d = ?', 'ifsedu-school-management' ),
				intval( $num1 ),
				intval( $num2 )
			);
			?>
		</p>
		<input type="number" name="educore_captcha_answer" id="educore_captcha_answer" class="input" style="width: 100%; border-radius: 6px; border: 1px solid #cbd5e1; padding: 6px 10px;" autocomplete="off" required />
		<input type="hidden" name="educore_captcha_token" value="<?php echo esc_attr( $token ); ?>" />
	</div>
	<?php
}
add_action( 'login_form', 'educore_display_mathematical_captcha' );

function educore_validate_mathematical_captcha( $user, $username, $password ) {
	$req_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( is_wp_error( $user ) || 'POST' !== $req_method || empty( $_POST['log'] ) ) {
		return $user;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$user_answer = isset( $_POST['educore_captcha_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['educore_captcha_answer'] ) ) : '';
	$token       = isset( $_POST['educore_captcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['educore_captcha_token'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	if ( empty( $token ) || strpos( $token, ':' ) === false ) {
		return new WP_Error( 'authentication_failed', __( '<strong>ERROR</strong>: Missing security verification token.', 'ifsedu-school-management' ) );
	}

	list( $hash, $payload ) = explode( ':', $token, 2 );
	$expected_hash          = hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) );

	if ( ! hash_equals( $expected_hash, $hash ) ) {
		return new WP_Error( 'authentication_failed', __( '<strong>ERROR</strong>: Security verification failed. Please try again.', 'ifsedu-school-management' ) );
	}

	if ( strpos( $payload, '|' ) === false ) {
		return new WP_Error( 'authentication_failed', __( '<strong>ERROR</strong>: Invalid security verification payload.', 'ifsedu-school-management' ) );
	}

	list( $correct_answer, $timestamp ) = explode( '|', $payload, 2 );

	if ( ( time() - intval( $timestamp ) ) > 600 ) {
		return new WP_Error( 'authentication_failed', __( '<strong>ERROR</strong>: Security question expired. Please refresh and try again.', 'ifsedu-school-management' ) );
	}

	if ( intval( $user_answer ) !== intval( $correct_answer ) ) {
		return new WP_Error( 'authentication_failed', __( '<strong>ERROR</strong>: Incorrect security verification answer.', 'ifsedu-school-management' ) );
	}

	return $user;
}
add_filter( 'authenticate', 'educore_validate_mathematical_captcha', 25, 3 );

/**
 * 10. Custom Login Redirect (Only redirect ERP Staff to Backend)
 */
function educore_custom_login_redirect( $redirect_to, $request, $user ) {
	if ( isset( $user->roles ) && is_array( $user->roles ) ) {
		if ( array_intersect( educore_get_erp_staff_roles(), $user->roles ) ) {
			return admin_url( 'admin.php?page=school_management_system&tab=dashboard' );
		}
		return home_url();
	}
	return $redirect_to;
}
add_filter( 'login_redirect', 'educore_custom_login_redirect', 10, 3 );

/**
 * 11. Restrict Non-Admin Users & Lock Custom Roles to School ERP
 */
function educore_restrict_backend_access() {
	if ( ! is_user_logged_in() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	if ( current_user_can( 'manage_options' ) ) {
		return;
	}

	global $pagenow;
	$is_allowed_script = in_array( $pagenow, array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php' ), true );
	if ( $is_allowed_script ) {
		return;
	}

	$current_user = wp_get_current_user();
	$user_roles   = (array) $current_user->roles;

	if ( ! array_intersect( educore_get_erp_staff_roles(), $user_roles ) ) {
		wp_safe_redirect( home_url() );
		exit;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$is_erp_page = isset( $_GET['page'] ) && strpos( sanitize_text_field( wp_unslash( $_GET['page'] ) ), 'school_management_system' ) !== false;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( ! $is_erp_page ) {
		wp_safe_redirect( admin_url( 'admin.php?page=school_management_system&tab=dashboard' ) );
		exit;
	}
}
add_action( 'admin_init', 'educore_restrict_backend_access' );