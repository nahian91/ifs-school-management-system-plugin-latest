<?php
/**
 * Shared Academic Module Header Component
 * File: inc/academics/academic-header.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'educore_render_academics_header' ) ) {
	/**
	 * Render shared header banner for the active Academics sub-tab.
	 *
	 * @param string $current_subtab Active sub-tab key.
	 * @param string $base_url       Base Academics tab URL.
	 */
	function educore_render_academics_header( $current_subtab = 'units', $base_url = '' ) {
		if ( function_exists( 'educore_academics_user_can_access' ) && ! educore_academics_user_can_access() ) {
			return;
		}

		$subtab_meta = array(
			'units'              => array(
				'title'    => __( 'Classes & Sections Setup', 'ifsedu-school-management' ),
				'subtitle' => __( 'Configure academic classes, sections, shifts, and structural units.', 'ifsedu-school-management' ),
				'icon'     => 'dashicons-category',
			),
			'subjects'           => array(
				'title'    => __( 'Class Wise Subjects', 'ifsedu-school-management' ),
				'subtitle' => __( 'Manage subject curriculum, codes, and marks distribution by class.', 'ifsedu-school-management' ),
				'icon'     => 'dashicons-book',
			),
			'teacher_subjects'   => array(
				'title'    => __( 'Teacher Wise Subjects', 'ifsedu-school-management' ),
				'subtitle' => __( 'Assign teachers to subjects, classes, and sections.', 'ifsedu-school-management' ),
				'icon'     => 'dashicons-businessman',
			),
			'routine'            => array(
				'title'    => __( 'Class Routine Builder', 'ifsedu-school-management' ),
				'subtitle' => __( 'Schedule weekly periods, rooms, and faculty allocations.', 'ifsedu-school-management' ),
				'icon'     => 'dashicons-calendar-alt',
			),
			'available_teachers' => array(
				'title'    => __( 'Available Teachers Finder', 'ifsedu-school-management' ),
				'subtitle' => __( 'Check free or available teachers by day and period slot.', 'ifsedu-school-management' ),
				'icon'     => 'dashicons-clock',
			),
		);

		$meta = isset( $subtab_meta[ $current_subtab ] ) ? $subtab_meta[ $current_subtab ] : $subtab_meta['units'];
		?>
		<div class="dpt-bento-card afdp-bento-header-card">
			<div class="afdp-header-content">
				<h3 class="afdp-header-title">
					<span class="dashicons <?php echo esc_attr( $meta['icon'] ); ?>"></span>
					<?php echo esc_html( $meta['title'] ); ?>
				</h3>
				<p class="afdp-header-desc"><?php echo esc_html( $meta['subtitle'] ); ?></p>
			</div>
		</div>
		<?php
	}
}