<?php
/**
 * Main Academic Configuration Module
 * File: inc/academics.php
 * Theme Aesthetic: Elite Neo-Bento UI Router
 * Custom Prefixes Applied: dpt-, afdp-
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_academics_user_can_access' ) ) {
	/**
	 * Check whether current user is authorized to access the Academics module.
	 *
	 * @return bool
	 */
	function educore_academics_user_can_access() {
		$current_user = wp_get_current_user();
		if ( ! $current_user || ! $current_user->exists() ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || in_array( 'administrator', (array) $current_user->roles, true ) ) {
			return true;
		}
		if ( function_exists( 'educore_has_access' ) && educore_has_access( array( 'administrator', 'academic_coordinator', 'principal', 'vice_principal', 'teacher' ) ) ) {
			return true;
		}
		return false;
	}
}

if ( ! function_exists( 'educore_enqueue_academics_module_assets' ) ) {
	/**
	 * Enqueue Academics Module CSS & JS (academics.css & academics.js)
	 *
	 * @param string $hook Current admin page hook.
	 */
	function educore_enqueue_academics_module_assets( $hook ) {
		if ( false === strpos( $hook, 'school_management_system' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:enable

		if ( 'academics' === $current_tab || 'school_management_system_academics' === $current_page ) {
			if ( defined( 'EDUCORE_URL' ) && defined( 'EDUCORE_VERSION' ) ) {
				wp_enqueue_style(
					'educore-academics-css',
					EDUCORE_URL . 'assets/css/academics.css',
					array(),
					EDUCORE_VERSION
				);

				wp_enqueue_script(
					'educore-academics-js',
					EDUCORE_URL . 'assets/js/academics.js',
					array( 'jquery' ),
					EDUCORE_VERSION,
					true
				);

				wp_localize_script(
					'educore-academics-js',
					'educoreAcademicsVars',
					array(
						'ajax_url' => admin_url( 'admin-ajax.php' ),
						'nonce'    => wp_create_nonce( 'educore_academics_nonce' ),
					)
				);
			}
		}
	}
	add_action( 'admin_enqueue_scripts', 'educore_enqueue_academics_module_assets' );
}

if ( ! function_exists( 'educore_academics_resolve_subfile' ) ) {
	/**
	 * Resolve sub-module file from primary and fallback candidate names.
	 *
	 * @param string $dir        Base directory path.
	 * @param array  $candidates Candidate filenames.
	 * @return string Matched file path or empty string.
	 */
	function educore_academics_resolve_subfile( $dir, array $candidates ) {
		$base_real = realpath( $dir );
		foreach ( $candidates as $name ) {
			$clean_name = ltrim( (string) $name, '/\\' );
			$full       = $dir . $clean_name;
			if ( file_exists( $full ) && is_file( $full ) ) {
				if ( false !== $base_real ) {
					$full_real = realpath( $full );
					if ( false === $full_real || 0 !== strpos( $full_real, $base_real ) ) {
						continue;
					}
				}
				return $full;
			}
		}
		return '';
	}
}

if ( ! function_exists( 'educore_academics_invoke_view' ) ) {
	/**
	 * Invoke the first available view callback from candidate function names.
	 *
	 * @param array  $callbacks Candidate function names.
	 * @param string $base_url  Base tab URL.
	 * @return bool
	 */
	function educore_academics_invoke_view( array $callbacks, $base_url = '' ) {
		foreach ( $callbacks as $fn ) {
			if ( is_string( $fn ) && function_exists( $fn ) ) {
				$args = array();
				try {
					$ref = new ReflectionFunction( $fn );
					if ( $ref->getNumberOfParameters() > 0 ) {
						$args[] = $base_url;
					}
				} catch ( ReflectionException $e ) {
					$args = array();
				}
				call_user_func_array( $fn, $args );
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'educore_academics_tab' ) ) {
	/**
	 * Main Academics Tab Router Engine
	 */
	function educore_academics_tab() {
		if ( ! educore_academics_user_can_access() ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this module.', 'ifsedu-school-management' ) );
		}

		$allowed_subtabs = array( 'units', 'subjects', 'teacher_subjects', 'routine', 'available_teachers' );
		$message_text    = '';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['status'] ) ) {
			$status = sanitize_key( wp_unslash( $_GET['status'] ) );
			if ( 'success' === $status ) {
				$message_text = esc_html__( 'Class added successfully.', 'ifsedu-school-management' );
			} elseif ( 'updated' === $status ) {
				$message_text = esc_html__( 'Class updated successfully.', 'ifsedu-school-management' );
			} elseif ( 'deleted' === $status ) {
				$message_text = esc_html__( 'Record deleted successfully.', 'ifsedu-school-management' );
			} elseif ( 'subjects_added' === $status ) {
				$count        = isset( $_GET['count'] ) ? absint( wp_unslash( $_GET['count'] ) ) : 0;
				$message_text = sprintf(
					esc_html(
						/* translators: %s: number of subjects */
						_n( 'Successfully added %s subject.', 'Successfully added %s subjects.', $count, 'ifsedu-school-management' )
					),
					number_format_i18n( $count )
				);
			}
		}

		$raw_subtab = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( $_GET['subtab'] ) ) : 'units';
		// phpcs:enable

		$current_subtab = in_array( $raw_subtab, $allowed_subtabs, true ) ? $raw_subtab : 'units';
		$academics_dir  = defined( 'EDUCORE_PATH' ) ? EDUCORE_PATH . 'inc/academics/' : plugin_dir_path( __FILE__ ) . 'academics/';
		$base_url       = add_query_arg(
			array(
				'page' => 'school_management_system',
				'tab'  => 'academics',
			),
			admin_url( 'admin.php' )
		);

		$subtab_map = array(
			'units'              => array(
				'files'     => array( 'class-setup.php', 'academic-units.php', 'units.php' ),
				'callbacks' => array( 'educore_render_class_setup_view', 'educore_render_units_view', 'educore_academics_units_view' ),
			),
			'subjects'           => array(
				'files'     => array( 'class-subjects.php', 'subjects.php', 'academic-subjects.php' ),
				'callbacks' => array( 'educore_render_subjects_view', 'educore_academics_subjects_view' ),
			),
			'teacher_subjects'   => array(
				'files'     => array( 'teacher-subjects.php', 'academic-teacher-subjects.php' ),
				'callbacks' => array( 'educore_teacher_subjects_view', 'educore_academics_teacher_subjects_view' ),
			),
			'routine'            => array(
				'files'     => array( 'class-routine.php', 'routine.php', 'academic-routine.php' ),
				'callbacks' => array( 'educore_class_routine_view', 'educore_academics_routine_view' ),
			),
			'available_teachers' => array(
				'files'     => array( 'academic-available-teachers.php', 'available-teachers.php' ),
				'callbacks' => array( 'educore_academics_available_teachers_view' ),
			),
		);

		$config    = isset( $subtab_map[ $current_subtab ] ) ? $subtab_map[ $current_subtab ] : $subtab_map['units'];
		$file_path = educore_academics_resolve_subfile( $academics_dir, $config['files'] );

		if ( $file_path ) {
			require_once $file_path;
		}
		?>

		<div class="ifs-educore-academics-root">

			<?php
			$header_path = educore_academics_resolve_subfile( $academics_dir, array( 'academic-header.php' ) );
			if ( $header_path ) {
				require_once $header_path;
			}
			if ( function_exists( 'educore_render_academics_header' ) ) {
				educore_render_academics_header( $current_subtab, $base_url );
			}
			?>

			<!-- Sub-Tab Navigation -->
			<div class="ifs-educore-tab-nav">
				<a href="<?php echo esc_url( add_query_arg( 'subtab', 'units', $base_url ) ); ?>" class="ifs-educore-tab-link <?php echo 'units' === $current_subtab ? 'ifs-educore-tab-link-active' : ''; ?>">
					<span class="dashicons dashicons-category"></span> <?php esc_html_e( 'Classes Setup', 'ifsedu-school-management' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'subtab', 'subjects', $base_url ) ); ?>" class="ifs-educore-tab-link <?php echo 'subjects' === $current_subtab ? 'ifs-educore-tab-link-active' : ''; ?>">
					<span class="dashicons dashicons-book"></span> <?php esc_html_e( 'Class Wise Subjects', 'ifsedu-school-management' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'subtab', 'teacher_subjects', $base_url ) ); ?>" class="ifs-educore-tab-link <?php echo 'teacher_subjects' === $current_subtab ? 'ifs-educore-tab-link-active' : ''; ?>">
					<span class="dashicons dashicons-businessman"></span> <?php esc_html_e( 'Teacher Wise Subjects', 'ifsedu-school-management' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'subtab', 'routine', $base_url ) ); ?>" class="ifs-educore-tab-link <?php echo 'routine' === $current_subtab ? 'ifs-educore-tab-link-active' : ''; ?>">
					<span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e( 'Class Routine', 'ifsedu-school-management' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'subtab', 'available_teachers', $base_url ) ); ?>" class="ifs-educore-tab-link <?php echo 'available_teachers' === $current_subtab ? 'ifs-educore-tab-link-active' : ''; ?>">
					<span class="dashicons dashicons-clock"></span> <?php esc_html_e( 'Available Teachers', 'ifsedu-school-management' ); ?>
				</a>
			</div>

			<!-- Feedback Notice -->
			<?php if ( ! empty( $message_text ) ) : ?>
				<div class="ifs-educore-alert-node ifs-educore-alert-success">
					<span class="dashicons dashicons-yes-alt"></span>
					<strong><?php esc_html_e( 'Success:', 'ifsedu-school-management' ); ?></strong> <?php echo esc_html( $message_text ); ?>
				</div>
			<?php endif; ?>

			<!-- Subtab Viewport Execution Core -->
			<div class="ifs-educore-subtab-viewport">
				<?php
				if ( ! educore_academics_invoke_view( $config['callbacks'], $base_url ) ) {
					?>
					<div class="ifs-educore-error-banner dpt-bento-card afdp-bento-error-card">
						<span class="dashicons dashicons-warning afdp-error-icon"></span>
						<h4 class="afdp-error-title"><?php esc_html_e( 'Academic Module Not Found', 'ifsedu-school-management' ); ?></h4>
						<p class="afdp-error-desc"><?php esc_html_e( 'The requested subtab view does not exist or has been relocated.', 'ifsedu-school-management' ); ?></p>
					</div>
					<?php
				}
				?>
			</div>

		</div>
		<?php
	}
}