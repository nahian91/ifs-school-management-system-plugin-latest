<?php
/**
 * Academic Subjects Management & Mark Distribution Engine with Dynamic Breakdown Repeater
 * File: inc/academics/class-subjects.php
 * Text Domain: ifsedu-school-management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Render Academic Subjects Management View & Handle Form Actions
 */
function educore_render_subjects_view() {
	global $wpdb;
	$table_units    = $wpdb->prefix . 'sms_academic_units';
	$table_subjects = $wpdb->prefix . 'sms_subjects';

	$can_access = function_exists( 'educore_academics_user_can_access' ) ? educore_academics_user_can_access() : current_user_can( 'manage_options' );
	if ( ! $can_access ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to manage academic subjects.', 'ifsedu-school-management' ) );
	}

	$base_url = add_query_arg(
		array(
			'page'   => 'school_management_system',
			'tab'    => 'academics',
			'subtab' => 'subjects',
		),
		admin_url( 'admin.php' )
	);

	$req_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

	// 1. DIRECT FORM SUBMISSION: SINGLE SUBJECT UPDATE
	if ( 'POST' === $req_method && isset( $_POST['educore_update_single_subject'] ) ) {
		if ( isset( $_POST['edit_subject_nonce_field'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['edit_subject_nonce_field'] ) ), 'ifs_educore_edit_subject_nonce' ) ) {
			$sub_id      = isset( $_POST['subject_id'] ) ? absint( wp_unslash( $_POST['subject_id'] ) ) : 0;
			$unit_keys   = ( isset( $_POST['class_units'] ) && is_array( $_POST['class_units'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['class_units'] ) ) : array();
			$sub_name    = isset( $_POST['subject_name'] ) ? sanitize_text_field( wp_unslash( $_POST['subject_name'] ) ) : '';
			$sub_code    = isset( $_POST['subject_code'] ) ? sanitize_text_field( wp_unslash( $_POST['subject_code'] ) ) : '';
			$sub_order   = isset( $_POST['subject_order'] ) ? intval( wp_unslash( $_POST['subject_order'] ) ) : 0;
			$tot_m       = isset( $_POST['total_marks'] ) ? floatval( wp_unslash( $_POST['total_marks'] ) ) : 100.00;
			$pass_m      = isset( $_POST['pass_marks'] ) ? floatval( wp_unslash( $_POST['pass_marks'] ) ) : 33.00;
			$cq_m        = isset( $_POST['cq_marks'] ) ? floatval( wp_unslash( $_POST['cq_marks'] ) ) : 0.00;
			$cq_p        = isset( $_POST['cq_pass'] ) ? floatval( wp_unslash( $_POST['cq_pass'] ) ) : 0.00;
			$mcq_m       = isset( $_POST['mcq_marks'] ) ? floatval( wp_unslash( $_POST['mcq_marks'] ) ) : 0.00;
			$mcq_p       = isset( $_POST['mcq_pass'] ) ? floatval( wp_unslash( $_POST['mcq_pass'] ) ) : 0.00;
			$pr_m        = isset( $_POST['practical_marks'] ) ? floatval( wp_unslash( $_POST['practical_marks'] ) ) : 0.00;
			$pr_p        = isset( $_POST['practical_pass'] ) ? floatval( wp_unslash( $_POST['practical_pass'] ) ) : 0.00;
			$preset_type = isset( $_POST['preset_type'] ) ? sanitize_text_field( wp_unslash( $_POST['preset_type'] ) ) : 'gen_100';

			$breakdown_json = null;
			if ( 'other' === $preset_type && isset( $_POST['sub_comp_name'] ) && is_array( $_POST['sub_comp_name'] ) ) {
				$components = array();
				$names      = array_map( 'sanitize_text_field', wp_unslash( $_POST['sub_comp_name'] ) );
				$totals     = isset( $_POST['sub_comp_total'] ) && is_array( $_POST['sub_comp_total'] ) ? array_map( 'floatval', wp_unslash( $_POST['sub_comp_total'] ) ) : array();
				$passes     = isset( $_POST['sub_comp_pass'] ) && is_array( $_POST['sub_comp_pass'] ) ? array_map( 'floatval', wp_unslash( $_POST['sub_comp_pass'] ) ) : array();

				foreach ( $names as $idx => $comp_name ) {
					if ( empty( $comp_name ) ) {
						continue;
					}
					$c_max = isset( $totals[ $idx ] ) ? $totals[ $idx ] : 0;
					$c_pas = isset( $passes[ $idx ] ) ? $passes[ $idx ] : 0;

					$components[] = array(
						'name'  => $comp_name,
						'total' => $c_max,
						'pass'  => $c_pas,
					);
				}

				if ( ! empty( $components ) ) {
					$breakdown_json = wp_json_encode( $components );
					$cq_m           = 0.00;
					$cq_p           = 0.00;
					$mcq_m          = 0.00;
					$mcq_p          = 0.00;
					$pr_m           = 0.00;
					$pr_p           = 0.00;
				}
			}

			if ( 0 < $sub_id && ! empty( $unit_keys ) && ! empty( $sub_name ) ) {
				$target_unit_ids = array();
				foreach ( $unit_keys as $ukey ) {
					if ( 0 === strpos( $ukey, 'id:' ) ) {
						$target_unit_ids[] = absint( str_replace( 'id:', '', $ukey ) );
					} elseif ( 0 === strpos( $ukey, 'class:' ) ) {
						$c_name = sanitize_text_field( str_replace( 'class:', '', $ukey ) );
						// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
						$c_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM `{$table_units}` WHERE class_name = %s ORDER BY sort_order ASC, id ASC", $c_name ) );
						// phpcs:enable
						if ( ! empty( $c_ids ) ) {
							$target_unit_ids = array_merge( $target_unit_ids, array_map( 'absint', $c_ids ) );
						}
					}
				}
				$target_unit_ids = array_values( array_unique( array_filter( $target_unit_ids ) ) );

				if ( ! empty( $target_unit_ids ) ) {
					$primary_unit_id = $target_unit_ids[0];

					$update_data = array(
						'class_id'        => $primary_unit_id,
						'subject_name'    => $sub_name,
						'subject_code'    => $sub_code,
						'subject_order'   => $sub_order,
						'total_marks'     => $tot_m,
						'pass_marks'      => $pass_m,
						'cq_marks'        => $cq_m,
						'cq_pass'         => $cq_p,
						'mcq_marks'       => $mcq_m,
						'mcq_pass'        => $mcq_p,
						'practical_marks' => $pr_m,
						'practical_pass'  => $pr_p,
						'breakdown_data'  => $breakdown_json,
					);

					// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$wpdb->update(
						$table_subjects,
						$update_data,
						array( 'id' => $sub_id ),
						array( '%d', '%s', '%s', '%d', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%s' ),
						array( '%d' )
					);
					// phpcs:enable

					for ( $i = 1; $i < count( $target_unit_ids ); $i++ ) {
						$other_unit_id = $target_unit_ids[ $i ];
						// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
						$exists_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$table_subjects}` WHERE class_id = %d AND subject_name = %s LIMIT 1", $other_unit_id, $sub_name ) );
						// phpcs:enable

						if ( ! $exists_id ) {
							$insert_data             = $update_data;
							$insert_data['class_id'] = $other_unit_id;
							// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
							$wpdb->insert(
								$table_subjects,
								$insert_data,
								array( '%d', '%s', '%s', '%d', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%s' )
							);
							// phpcs:enable
						}
					}
				}

				$redirect_target = add_query_arg( array( 'status' => 'updated' ), $base_url );
				if ( ! headers_sent() ) {
					wp_safe_redirect( $redirect_target );
					exit;
				} else {
					echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $redirect_target ) ) . ';</script>';
					exit;
				}
			}
		}
	}

	// 2. REPEATER SUBMISSION (BULK ASSIGN WITH CUSTOM BREAKDOWN)
	if ( 'POST' === $req_method && isset( $_POST['save_subjects_repeater'] ) ) {
		if ( isset( $_POST['subject_setup_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['subject_setup_nonce'] ) ), 'subject_setup_action' ) ) {
			$unit_keys       = ( isset( $_POST['class_units'] ) && is_array( $_POST['class_units'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['class_units'] ) ) : array();
			$subject_name    = ( isset( $_POST['subject_name'] ) && is_array( $_POST['subject_name'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['subject_name'] ) ) : array();
			$subject_code    = ( isset( $_POST['subject_code'] ) && is_array( $_POST['subject_code'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['subject_code'] ) ) : array();
			$subject_order   = ( isset( $_POST['subject_order'] ) && is_array( $_POST['subject_order'] ) ) ? array_map( 'intval', wp_unslash( $_POST['subject_order'] ) ) : array();
			$preset_types    = ( isset( $_POST['distribution_preset'] ) && is_array( $_POST['distribution_preset'] ) ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['distribution_preset'] ) ) : array();
			$total_marks     = ( isset( $_POST['total_marks'] ) && is_array( $_POST['total_marks'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['total_marks'] ) ) : array();
			$pass_marks      = ( isset( $_POST['pass_marks'] ) && is_array( $_POST['pass_marks'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['pass_marks'] ) ) : array();
			$cq_marks        = ( isset( $_POST['cq_marks'] ) && is_array( $_POST['cq_marks'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['cq_marks'] ) ) : array();
			$cq_pass         = ( isset( $_POST['cq_pass'] ) && is_array( $_POST['cq_pass'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['cq_pass'] ) ) : array();
			$mcq_marks       = ( isset( $_POST['mcq_marks'] ) && is_array( $_POST['mcq_marks'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['mcq_marks'] ) ) : array();
			$mcq_pass        = ( isset( $_POST['mcq_pass'] ) && is_array( $_POST['mcq_pass'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['mcq_pass'] ) ) : array();
			$practical_marks = ( isset( $_POST['practical_marks'] ) && is_array( $_POST['practical_marks'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['practical_marks'] ) ) : array();
			$practical_pass  = ( isset( $_POST['practical_pass'] ) && is_array( $_POST['practical_pass'] ) ) ? array_map( 'floatval', wp_unslash( $_POST['practical_pass'] ) ) : array();

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_custom_names = isset( $_POST['sub_comp_name'] ) && is_array( $_POST['sub_comp_name'] ) ? wp_unslash( $_POST['sub_comp_name'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_custom_totals = isset( $_POST['sub_comp_total'] ) && is_array( $_POST['sub_comp_total'] ) ? wp_unslash( $_POST['sub_comp_total'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_custom_passes = isset( $_POST['sub_comp_pass'] ) && is_array( $_POST['sub_comp_pass'] ) ? wp_unslash( $_POST['sub_comp_pass'] ) : array();

			if ( ! empty( $unit_keys ) && ! empty( $subject_name ) ) {
				$target_unit_ids = array();
				foreach ( $unit_keys as $ukey ) {
					if ( 0 === strpos( $ukey, 'id:' ) ) {
						$target_unit_ids[] = absint( str_replace( 'id:', '', $ukey ) );
					} elseif ( 0 === strpos( $ukey, 'class:' ) ) {
						$c_name = sanitize_text_field( str_replace( 'class:', '', $ukey ) );
						// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
						$c_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM `{$table_units}` WHERE class_name = %s ORDER BY sort_order ASC, id ASC", $c_name ) );
						// phpcs:enable
						if ( ! empty( $c_ids ) ) {
							$target_unit_ids = array_merge( $target_unit_ids, array_map( 'absint', $c_ids ) );
						}
					}
				}
				$target_unit_ids = array_values( array_unique( array_filter( $target_unit_ids ) ) );

				$inserted_count = 0;
				if ( ! empty( $target_unit_ids ) ) {
					foreach ( $target_unit_ids as $c_id ) {
						$c_id_int = absint( $c_id );
						if ( 0 >= $c_id_int ) {
							continue;
						}

						foreach ( $subject_name as $index => $name ) {
							$s_name = sanitize_text_field( (string) $name );
							if ( empty( $s_name ) ) {
								continue;
							}

							$s_code      = isset( $subject_code[ $index ] ) ? sanitize_text_field( (string) $subject_code[ $index ] ) : '';
							$s_order     = isset( $subject_order[ $index ] ) ? intval( $subject_order[ $index ] ) : ( $index + 1 );
							$s_preset    = isset( $preset_types[ $index ] ) ? sanitize_text_field( $preset_types[ $index ] ) : 'gen_100';
							$s_total     = ( isset( $total_marks[ $index ] ) && 0 < floatval( $total_marks[ $index ] ) ) ? floatval( $total_marks[ $index ] ) : 100.00;
							$s_pass      = isset( $pass_marks[ $index ] ) ? floatval( $pass_marks[ $index ] ) : 33.00;
							$s_cq        = isset( $cq_marks[ $index ] ) ? floatval( $cq_marks[ $index ] ) : 0.00;
							$s_cq_p      = isset( $cq_pass[ $index ] ) ? floatval( $cq_pass[ $index ] ) : 0.00;
							$s_mcq       = isset( $mcq_marks[ $index ] ) ? floatval( $mcq_marks[ $index ] ) : 0.00;
							$s_mcq_p     = isset( $mcq_pass[ $index ] ) ? floatval( $mcq_pass[ $index ] ) : 0.00;
							$s_practical = isset( $practical_marks[ $index ] ) ? floatval( $practical_marks[ $index ] ) : 0.00;
							$s_pr_p      = isset( $practical_pass[ $index ] ) ? floatval( $practical_pass[ $index ] ) : 0.00;
							$s_breakdown = null;

							if ( 'other' === $s_preset && isset( $raw_custom_names[ $index ] ) && is_array( $raw_custom_names[ $index ] ) ) {
								$c_list = array();
								foreach ( $raw_custom_names[ $index ] as $c_idx => $c_n ) {
									$c_n_clean = sanitize_text_field( (string) $c_n );
									if ( empty( $c_n_clean ) ) {
										continue;
									}
									$c_t = isset( $raw_custom_totals[ $index ][ $c_idx ] ) ? floatval( $raw_custom_totals[ $index ][ $c_idx ] ) : 0;
									$c_p = isset( $raw_custom_passes[ $index ][ $c_idx ] ) ? floatval( $raw_custom_passes[ $index ][ $c_idx ] ) : 0;

									$c_list[] = array(
										'name'  => $c_n_clean,
										'total' => $c_t,
										'pass'  => $c_p,
									);
								}

								if ( ! empty( $c_list ) ) {
									$s_breakdown = wp_json_encode( $c_list );
									$s_cq        = 0.00;
									$s_cq_p      = 0.00;
									$s_mcq       = 0.00;
									$s_mcq_p     = 0.00;
									$s_practical = 0.00;
									$s_pr_p      = 0.00;
								}
							}

							// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
							$wpdb->insert(
								$table_subjects,
								array(
									'class_id'        => $c_id_int,
									'subject_name'    => $s_name,
									'subject_code'    => $s_code,
									'subject_order'   => $s_order,
									'total_marks'     => $s_total,
									'pass_marks'      => $s_pass,
									'cq_marks'        => $s_cq,
									'cq_pass'         => $s_cq_p,
									'mcq_marks'       => $s_mcq,
									'mcq_pass'        => $s_mcq_p,
									'practical_marks' => $s_practical,
									'practical_pass'  => $s_pr_p,
									'breakdown_data'  => $s_breakdown,
								),
								array( '%d', '%s', '%s', '%d', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%s' )
							);
							// phpcs:enable
							$inserted_count++;
						}
					}
				}

				if ( 0 < $inserted_count ) {
					$redirect_target = add_query_arg( array( 'status' => 'subjects_added', 'count' => $inserted_count ), $base_url );
					if ( ! headers_sent() ) {
						wp_safe_redirect( $redirect_target );
						exit;
					} else {
						echo '<script type="text/javascript">window.location.href=' . wp_json_encode( esc_url_raw( $redirect_target ) ) . ';</script>';
						exit;
					}
				}
			}
		}
	}

	// 3. HANDLE DELETE ACTION
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['action'] ) && 'delete_subject' === $_GET['action'] && isset( $_GET['id'] ) ) {
		$delete_id = absint( wp_unslash( $_GET['id'] ) );
		$del_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( 0 < $delete_id && wp_verify_nonce( $del_nonce, 'delete_subject_action_' . $delete_id ) ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->delete( $table_subjects, array( 'id' => $delete_id ), array( '%d' ) );
			// phpcs:enable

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

	// 4. DATA QUERIES
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$all_raw_units = $wpdb->get_results(
		"SELECT id, class_name, section_name, sort_order 
		 FROM `{$table_units}` 
		 WHERE class_name != '' 
		 ORDER BY sort_order ASC, CAST(class_name AS UNSIGNED) ASC, class_name ASC, section_name ASC",
		ARRAY_A
	);
	// phpcs:enable

	$display_units = array();

	if ( ! empty( $all_raw_units ) ) {
		foreach ( $all_raw_units as $unit ) {
			$c_name     = trim( (string) $unit['class_name'] );
			$s_name     = trim( (string) $unit['section_name'] );
			$u_id       = absint( $unit['id'] );
			$sort_order = isset( $unit['sort_order'] ) ? (int) $unit['sort_order'] : 0;

			$label           = $c_name . ( '' !== $s_name ? ' (' . $s_name . ')' : '' );
			$display_units[] = array(
				'key'          => 'id:' . $u_id,
				'label'        => $label,
				'class_name'   => $c_name,
				'section_name' => $s_name,
				'sort_order'   => $sort_order,
			);
		}

		usort(
			$display_units,
			function ( $a, $b ) {
				$order_a = isset( $a['sort_order'] ) ? (int) $a['sort_order'] : 0;
				$order_b = isset( $b['sort_order'] ) ? (int) $b['sort_order'] : 0;

				if ( $order_a !== $order_b ) {
					return $order_a - $order_b;
				}

				$res = strnatcasecmp( $a['class_name'], $b['class_name'] );
				return ( 0 === $res ) ? strnatcasecmp( $a['section_name'], $b['section_name'] ) : $res;
			}
		);
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$subjects_list = $wpdb->get_results(
		"SELECT s.*, u.class_name, u.section_name, u.sort_order AS class_sort_order 
		 FROM `{$table_subjects}` s 
		 LEFT JOIN `{$table_units}` u ON s.class_id = u.id 
		 ORDER BY u.sort_order ASC, CAST(u.class_name AS UNSIGNED) ASC, u.class_name ASC, u.section_name ASC, s.subject_order ASC, s.subject_name ASC"
	);
	// phpcs:enable

	if ( ! empty( $subjects_list ) && is_array( $subjects_list ) ) {
		usort(
			$subjects_list,
			function ( $a, $b ) {
				$c_order_a = isset( $a->class_sort_order ) ? (int) $a->class_sort_order : 0;
				$c_order_b = isset( $b->class_sort_order ) ? (int) $b->class_sort_order : 0;

				if ( $c_order_a !== $c_order_b ) {
					return $c_order_a - $c_order_b;
				}

				$class_a = $a->class_name ?: '';
				$class_b = $b->class_name ?: '';
				$res     = strnatcasecmp( (string) $class_a, (string) $class_b );
				if ( 0 === $res ) {
					$sec_a   = $a->section_name ?: '';
					$sec_b   = $b->section_name ?: '';
					$sec_res = strnatcasecmp( (string) $sec_a, (string) $sec_b );
					if ( 0 === $sec_res ) {
						$order_a = intval( $a->subject_order ?? 0 );
						$order_b = intval( $b->subject_order ?? 0 );
						if ( $order_a === $order_b ) {
							return strnatcasecmp( (string) $a->subject_name, (string) $b->subject_name );
						}
						return ( $order_a < $order_b ) ? -1 : 1;
					}
					return $sec_res;
				}
				return $res;
			}
		);
	}

	$grouped_subjects = array();
	if ( ! empty( $subjects_list ) ) {
		foreach ( $subjects_list as $sub_item ) {
			$c_lbl                      = ! empty( $sub_item->class_name ) ? $sub_item->class_name . ( ! empty( $sub_item->section_name ) ? ' (' . $sub_item->section_name . ')' : '' ) : 'General Class';
			$grouped_subjects[ $c_lbl ][] = $sub_item;
		}
	}
	?>

	<div class="ifs-educore-subjects-container">

		<!-- Status Alerts -->
		<?php
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['status'] ) && 'subjects_added' === $_GET['status'] ) :
			?>
			<div class="ifs-educore-alert-success">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php
				$added_count = isset( $_GET['count'] ) ? absint( wp_unslash( $_GET['count'] ) ) : 0;
				printf( esc_html__( 'Successfully assigned %d subjects across classes.', 'ifsedu-school-management' ), absint( $added_count ) );
				?>
			</div>
		<?php elseif ( isset( $_GET['status'] ) && 'updated' === $_GET['status'] ) : ?>
			<div class="ifs-educore-alert-info">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'Subject evaluation scheme updated successfully.', 'ifsedu-school-management' ); ?>
			</div>
		<?php elseif ( isset( $_GET['status'] ) && 'deleted' === $_GET['status'] ) : ?>
			<div class="ifs-educore-alert-success">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'Academic subject deleted successfully.', 'ifsedu-school-management' ); ?>
			</div>
		<?php endif;
		// phpcs:enable
		?>

		<!-- Assign Subjects Bento Card -->
		<div class="ifs-educore-bento-card">
			<form method="POST" action="<?php echo esc_url( $base_url ); ?>" id="ifs-educore-main-subject-form">
				<?php wp_nonce_field( 'subject_setup_action', 'subject_setup_nonce' ); ?>

				<div style="margin-bottom: 16px;">
					<label class="ifs-educore-form-label"><?php esc_html_e( 'Target Classes', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>

					<div class="ifs-educore-class-selector-panel">
						<div class="ifs-educore-class-panel-toolbar">
							<input type="text" id="classSearchInput" class="ifs-educore-class-search-input" placeholder="<?php esc_attr_e( 'Search classes...', 'ifsedu-school-management' ); ?>" autocomplete="off">

							<div class="ifs-educore-class-toolbar-actions">
								<span class="ifs-educore-class-count-badge" id="selectedClassCountBadge">0 Selected</span>
								<button type="button" class="ifs-educore-class-btn-toggle" id="btnToggleAllClasses"><?php esc_html_e( 'Select All', 'ifsedu-school-management' ); ?></button>
							</div>
						</div>

						<div class="ifs-educore-class-grid" id="classGridContainer">
							<?php
							if ( ! empty( $display_units ) ) :
								foreach ( $display_units as $unit ) :
									?>
								<label class="ifs-educore-class-card" data-class-text="<?php echo esc_attr( strtolower( $unit['label'] ) ); ?>">
									<input type="checkbox" name="class_units[]" value="<?php echo esc_attr( $unit['key'] ); ?>" class="cb-class">
									<span><?php echo esc_html( $unit['label'] ); ?></span>
								</label>
									<?php
								endforeach;
							else :
								?>
								<div style="font-size:12.5px; color:#ef4444; padding: 10px; font-weight:700; grid-column: 1 / -1; text-align: center;">
									<?php esc_html_e( 'No classes configured in Academic Setup.', 'ifsedu-school-management' ); ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<div id="ifs-educore-subject-repeater-canvas">
					<div class="ifs-educore-repeater-row" data-row-index="0">
						<div class="ifs-educore-repeater-grid-top">
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'Subject Title', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
								<input type="text" name="subject_name[]" class="ifs-educore-field-input" placeholder="e.g. Mathematics / English" required>
							</div>
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'Code', 'ifsedu-school-management' ); ?></label>
								<input type="text" name="subject_code[]" class="ifs-educore-field-input" placeholder="e.g. 101">
							</div>
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'Order', 'ifsedu-school-management' ); ?></label>
								<input type="number" name="subject_order[]" class="ifs-educore-field-input f-order" value="1" placeholder="1">
							</div>
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'Distribution Preset', 'ifsedu-school-management' ); ?></label>
								<select name="distribution_preset[]" class="ifs-educore-field-select preset-selector">
									<option value="gen_100">General (70/30)</option>
									<option value="sci_100">Science (50/25/25)</option>
									<option value="lang_100">Language (100 CQ)</option>
									<option value="jun_50">Junior Tier (35/15)</option>
									<option value="other"><?php esc_html_e( 'Other (Custom Breakdown)', 'ifsedu-school-management' ); ?></option>
								</select>
							</div>
							<div>
								<button type="button" class="ifs-educore-btn-remove-row btn-remove-row" disabled>
									<span class="dashicons dashicons-no"></span>
								</button>
							</div>
						</div>

						<div class="ifs-educore-repeater-grid-marks">
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'Total / Pass', 'ifsedu-school-management' ); ?></label>
								<div style="display:flex; gap:6px;">
									<input type="number" step="0.5" name="total_marks[]" class="ifs-educore-field-input f-total" value="100" placeholder="Total" required>
									<input type="number" step="0.5" name="pass_marks[]" class="ifs-educore-field-input f-pass" value="33" placeholder="Pass">
								</div>
							</div>
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'CQ (Total / Pass)', 'ifsedu-school-management' ); ?></label>
								<div style="display:flex; gap:6px;">
									<input type="number" step="0.5" name="cq_marks[]" class="ifs-educore-field-input f-cq" value="70">
									<input type="number" step="0.5" name="cq_pass[]" class="ifs-educore-field-input f-cq-pass" value="23">
								</div>
							</div>
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'MCQ (Total / Pass)', 'ifsedu-school-management' ); ?></label>
								<div style="display:flex; gap:6px;">
									<input type="number" step="0.5" name="mcq_marks[]" class="ifs-educore-field-input f-mcq" value="30">
									<input type="number" step="0.5" name="mcq_pass[]" class="ifs-educore-field-input f-mcq-pass" value="10">
								</div>
							</div>
							<div>
								<label class="ifs-educore-form-label"><?php esc_html_e( 'Practical (Tot / Pass)', 'ifsedu-school-management' ); ?></label>
								<div style="display:flex; gap:6px;">
									<input type="number" step="0.5" name="practical_marks[]" class="ifs-educore-field-input f-pr" value="0">
									<input type="number" step="0.5" name="practical_pass[]" class="ifs-educore-field-input f-pr-pass" value="0">
								</div>
							</div>
						</div>

						<div class="ifs-educore-custom-breakdown-subrepeater">
							<div style="display:grid; grid-template-columns: 1fr 1fr auto; gap:12px; align-items:end; margin-bottom:12px; padding-bottom:10px; border-bottom:1px solid #e2e8f0;">
								<div>
									<label class="ifs-educore-form-label" style="color:#00523c;"><?php esc_html_e( 'Subject Total Marks', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
									<input type="number" step="0.5" class="ifs-educore-field-input custom-main-total" value="100" placeholder="100" required>
								</div>
								<div>
									<label class="ifs-educore-form-label" style="color:#00523c;"><?php esc_html_e( 'Subject Overall Pass Marks', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
									<input type="number" step="0.5" class="ifs-educore-field-input custom-main-pass" value="33" placeholder="33" required>
								</div>
								<div>
									<button type="button" class="ifs-educore-btn-add-subitem">+ Add Component</button>
								</div>
							</div>
							<div style="margin-bottom:6px; display:flex; justify-content:space-between; align-items:center;">
								<small style="font-size:11.5px; font-weight:700; color:#475569; text-transform:capitalize;"><?php esc_html_e( 'Component Breakdown Items', 'ifsedu-school-management' ); ?></small>
								<small style="font-size:11.5px; color:#64748b;" class="custom-sum-indicator">(Sum of items: Total 100 | Pass 33)</small>
							</div>
							<div class="ifs-subitems-container">
								<div class="ifs-educore-sub-item-row">
									<input type="text" name="sub_comp_name[0][]" class="ifs-educore-field-input sub-comp-name" placeholder="Component Name" style="height:34px; font-size:12.5px;" value="Written Examination">
									<input type="number" step="0.5" name="sub_comp_total[0][]" class="ifs-educore-field-input sub-comp-total" placeholder="Max" style="height:34px; font-size:12.5px;" value="60">
									<input type="number" step="0.5" name="sub_comp_pass[0][]" class="ifs-educore-field-input sub-comp-pass" placeholder="Pass" style="height:34px; font-size:12.5px;" value="20">
									<button type="button" class="ifs-educore-btn-del-subitem" title="Remove">&times;</button>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div style="margin-top:14px;">
					<button type="button" id="ifs-educore-btn-add-subject" class="ifs-educore-btn-add-repeater">
						<span class="dashicons dashicons-plus-alt2"></span>
						<?php esc_html_e( 'Add Another Subject Row', 'ifsedu-school-management' ); ?>
					</button>

					<button type="submit" name="save_subjects_repeater" class="ifs-educore-btn-submit">
						<span class="dashicons dashicons-saved"></span>
						<?php esc_html_e( 'Save All Subjects', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			</form>
		</div>

		<!-- Class-Wise Grouped Academic Subjects Directory Card -->
		<div class="ifs-educore-bento-card">
			<div class="ifs-educore-card-header">
				<h5 class="ifs-educore-card-title">
					<span class="dashicons dashicons-list-view"></span>
					<?php esc_html_e( 'Academic Subjects Directory', 'ifsedu-school-management' ); ?>
				</h5>

				<div style="display:flex; align-items:center; gap:10px;">
					<select id="ifs-educore-class-filter" class="ifs-educore-field-select" style="max-width:200px; height:34px;">
						<option value="all"><?php esc_html_e( '-- All Classes Filter --', 'ifsedu-school-management' ); ?></option>
						<?php foreach ( $display_units as $unit ) : ?>
							<option value="<?php echo esc_attr( strtolower( $unit['label'] ) ); ?>"><?php echo esc_html( $unit['label'] ); ?></option>
						<?php endforeach; ?>
					</select>

					<span style="background:#f1f5f9; padding:5px 10px; border-radius:6px; font-size:12px; font-weight:700; color:#475569;" id="ifs-educore-subject-count-pill">
						<?php echo count( $subjects_list ); ?> <?php esc_html_e( 'Subjects', 'ifsedu-school-management' ); ?>
					</span>
				</div>
			</div>

			<div id="ifs-educore-grouped-directory">
				<?php
				if ( ! empty( $grouped_subjects ) ) :
					foreach ( $grouped_subjects as $cls_label => $subs_in_class ) :
						?>
					<div class="ifs-educore-class-group-card" data-group-class="<?php echo esc_attr( strtolower( $cls_label ) ); ?>">
						<div class="ifs-educore-class-group-header">
							<h6 class="ifs-educore-class-group-title">
								<span class="dashicons dashicons-welcome-learn-more" style="color:#00523c;"></span>
								<?php echo esc_html( $cls_label ); ?>
							</h6>
							<span style="font-size:11.5px; font-weight:700; color:#64748b; background:#e2e8f0; padding:2px 8px; border-radius:999px;">
								<?php echo count( $subs_in_class ); ?> Subjects
							</span>
						</div>
						<div style="overflow-x:auto;">
							<table class="ifs-educore-architecture-table">
								<thead>
									<tr>
										<th style="width: 6%; text-align:center;"><?php esc_html_e( 'Order', 'ifsedu-school-management' ); ?></th>
										<th style="width: 32%;"><?php esc_html_e( 'Subject Title & Code', 'ifsedu-school-management' ); ?></th>
										<th style="width: 15%;"><?php esc_html_e( 'Full / Pass', 'ifsedu-school-management' ); ?></th>
										<th style="width: 35%;"><?php esc_html_e( 'Mark Distribution', 'ifsedu-school-management' ); ?></th>
										<th style="width: 12%; text-align:right;"><?php esc_html_e( 'Actions', 'ifsedu-school-management' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									foreach ( $subs_in_class as $sub_item ) :
										$sub_internal_id   = absint( $sub_item->id );
										$delete_url        = wp_nonce_url(
											add_query_arg(
												array(
													'action' => 'delete_subject',
													'id'     => $sub_internal_id,
												),
												$base_url
											),
											'delete_subject_action_' . $sub_internal_id
										);
										$custom_breakdowns = ! empty( $sub_item->breakdown_data ) ? json_decode( $sub_item->breakdown_data, true ) : array();
										?>
										<tr>
											<td style="text-align:center;">
												<span class="ifs-educore-order-badge"><?php echo intval( $sub_item->subject_order ?? 0 ); ?></span>
											</td>
											<td>
												<strong style="color: #0f172a;"><?php echo esc_html( $sub_item->subject_name ); ?></strong>
												<?php if ( ! empty( $sub_item->subject_code ) ) : ?>
													<span class="ifs-educore-code-tag"><?php echo esc_html( $sub_item->subject_code ); ?></span>
												<?php endif; ?>
											</td>
											<td>
												<span class="ifs-educore-marks-badge"><?php echo floatval( $sub_item->total_marks ?? 100 ); ?></span>
												<small style="color:#64748b; font-weight:700;">(Pass: <?php echo floatval( $sub_item->pass_marks ?? 33 ); ?>)</small>
											</td>
											<td>
												<?php if ( ! empty( $custom_breakdowns ) && is_array( $custom_breakdowns ) ) : ?>
													<div style="display:flex; flex-wrap:wrap; gap:4px;">
														<?php foreach ( $custom_breakdowns as $cbk ) : ?>
															<span class="ifs-educore-breakdown-chip" style="background:#f0fdf4; border-color:#bbf7d0; color:#15803d;">
																<?php echo esc_html( $cbk['name'] ); ?>: <strong><?php echo floatval( $cbk['total'] ); ?></strong> <small>(&ge;<?php echo floatval( $cbk['pass'] ); ?>)</small>
															</span>
														<?php endforeach; ?>
													</div>
												<?php else : ?>
													<div class="ifs-educore-breakdown-chip">
														<span>CQ: <strong><?php echo floatval( $sub_item->cq_marks ?? 0 ); ?></strong> <small>(&ge;<?php echo floatval( $sub_item->cq_pass ?? 0 ); ?>)</small></span> |
														<span>MCQ: <strong><?php echo floatval( $sub_item->mcq_marks ?? 0 ); ?></strong> <small>(&ge;<?php echo floatval( $sub_item->mcq_pass ?? 0 ); ?>)</small></span>
														<?php if ( floatval( $sub_item->practical_marks ?? 0 ) > 0 ) : ?>
															| <span>PR: <strong><?php echo floatval( $sub_item->practical_marks ); ?></strong> <small>(&ge;<?php echo floatval( $sub_item->practical_pass ?? 0 ); ?>)</small></span>
														<?php endif; ?>
													</div>
												<?php endif; ?>
											</td>
											<td style="text-align: right;">
												<div style="display:inline-flex; gap:6px;">
													<button type="button" 
															class="ifs-educore-square-btn ifs-educore-btn-edit btn-trigger-edit" 
															data-id="<?php echo esc_attr( $sub_internal_id ); ?>"
															data-unit-id="<?php echo esc_attr( $sub_item->class_id ); ?>"
															data-class-name="<?php echo esc_attr( $sub_item->class_name ); ?>"
															data-name="<?php echo esc_attr( $sub_item->subject_name ); ?>"
															data-code="<?php echo esc_attr( $sub_item->subject_code ); ?>"
															data-order="<?php echo esc_attr( $sub_item->subject_order ?? 0 ); ?>"
															data-total="<?php echo esc_attr( $sub_item->total_marks ?? 100 ); ?>"
															data-pass="<?php echo esc_attr( $sub_item->pass_marks ?? 33 ); ?>"
															data-cq="<?php echo esc_attr( $sub_item->cq_marks ?? 0 ); ?>"
															data-cq-pass="<?php echo esc_attr( $sub_item->cq_pass ?? 0 ); ?>"
															data-mcq="<?php echo esc_attr( $sub_item->mcq_marks ?? 0 ); ?>"
															data-mcq-pass="<?php echo esc_attr( $sub_item->mcq_pass ?? 0 ); ?>"
															data-practical="<?php echo esc_attr( $sub_item->practical_marks ?? 0 ); ?>"
															data-practical-pass="<?php echo esc_attr( $sub_item->practical_pass ?? 0 ); ?>"
															data-breakdown="<?php echo esc_attr( ! empty( $sub_item->breakdown_data ) ? $sub_item->breakdown_data : '' ); ?>"
															title="<?php esc_attr_e( 'Edit Subject Scheme', 'ifsedu-school-management' ); ?>">
														<span class="dashicons dashicons-edit"></span>
													</button>

													<a href="<?php echo esc_url( $delete_url ); ?>" 
													   class="ifs-educore-square-btn ifs-educore-btn-delete" 
													   title="<?php esc_attr_e( 'Delete Subject', 'ifsedu-school-management' ); ?>" 
													   onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to remove this subject?', 'ifsedu-school-management' ) ); ?>');">
														<span class="dashicons dashicons-trash"></span>
													</a>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
						<?php
					endforeach;
				else :
					?>
					<div style="text-align:center; padding: 30px; color: #94a3b8; background:#fff; border:1px solid #e2e8f0; border-radius:12px;">
						<?php esc_html_e( 'No subjects assigned to classes yet.', 'ifsedu-school-management' ); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Edit Subject Dynamic Modal -->
	<div class="ifs-educore-modal-backdrop" id="ifs-educore-edit-modal">
		<div class="ifs-educore-modal-card">
			<div class="ifs-educore-modal-header">
				<h4 class="ifs-educore-modal-title"><?php esc_html_e( 'Edit Subject & Evaluation Scheme', 'ifsedu-school-management' ); ?></h4>
				<button type="button" id="ifs-educore-close-modal" class="ifs-educore-modal-close-btn">&times;</button>
			</div>

			<form id="ifs-educore-edit-subject-form" method="POST" action="<?php echo esc_url( $base_url ); ?>">
				<input type="hidden" id="edit_subject_id" name="subject_id" value="">
				<input type="hidden" name="educore_update_single_subject" value="1">
				<?php wp_nonce_field( 'ifs_educore_edit_subject_nonce', 'edit_subject_nonce_field' ); ?>

				<div style="display:grid; grid-template-columns: 2fr 1fr; gap:12px; margin-bottom: 12px;">
					<div>
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Target Class', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<div class="ifs-educore-class-grid" id="edit_class_checkbox_container" style="max-height: 120px;">
							<?php foreach ( $display_units as $unit ) : ?>
								<label class="ifs-educore-class-card">
									<input type="checkbox" name="class_units[]" class="edit-class-cb" value="<?php echo esc_attr( $unit['key'] ); ?>" data-unit-id="<?php echo esc_attr( str_replace( 'id:', '', $unit['key'] ) ); ?>" data-class-name="<?php echo esc_attr( $unit['class_name'] ); ?>">
									<span><?php echo esc_html( $unit['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
					<div>
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Preset Distribution', 'ifsedu-school-management' ); ?></label>
						<select name="preset_type" class="ifs-educore-field-select" id="edit_preset_selector">
							<option value="gen_100">General (70/30)</option>
							<option value="sci_100">Science (50/25/25)</option>
							<option value="lang_100">Language (100 CQ)</option>
							<option value="jun_50">Junior Tier (35/15)</option>
							<option value="other"><?php esc_html_e( 'Other (Custom Breakdown)', 'ifsedu-school-management' ); ?></option>
						</select>
					</div>
				</div>

				<div style="display:grid; grid-template-columns: 2fr 1fr 1fr; gap:12px; margin-bottom: 12px;">
					<div>
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Subject Name', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
						<input type="text" id="edit_subject_name" name="subject_name" class="ifs-educore-field-input" required>
					</div>
					<div>
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Code', 'ifsedu-school-management' ); ?></label>
						<input type="text" id="edit_subject_code" name="subject_code" class="ifs-educore-field-input">
					</div>
					<div>
						<label class="ifs-educore-form-label"><?php esc_html_e( 'Order', 'ifsedu-school-management' ); ?></label>
						<input type="number" id="edit_subject_order" name="subject_order" class="ifs-educore-field-input" value="0">
					</div>
				</div>

				<div id="edit_modal_standard_grid">
					<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom: 12px;">
						<div>
							<label class="ifs-educore-form-label"><?php esc_html_e( 'Full Marks', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
							<input type="number" step="0.5" id="edit_total_marks" name="total_marks" class="ifs-educore-field-input" required>
						</div>
						<div>
							<label class="ifs-educore-form-label"><?php esc_html_e( 'Overall Pass Marks', 'ifsedu-school-management' ); ?></label>
							<input type="number" step="0.5" id="edit_pass_marks" name="pass_marks" class="ifs-educore-field-input">
						</div>
					</div>

					<div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; margin-bottom: 16px; background:#f8fafc; padding:12px; border-radius:10px; border:1px solid #e2e8f0;">
						<div>
							<label class="ifs-educore-form-label"><?php esc_html_e( 'CQ (Total / Pass)', 'ifsedu-school-management' ); ?></label>
							<div style="display:flex; gap:4px;">
								<input type="number" step="0.5" id="edit_cq_marks" name="cq_marks" class="ifs-educore-field-input" placeholder="CQ">
								<input type="number" step="0.5" id="edit_cq_pass" name="cq_pass" class="ifs-educore-field-input" placeholder="Pass">
							</div>
						</div>
						<div>
							<label class="ifs-educore-form-label"><?php esc_html_e( 'MCQ (Total / Pass)', 'ifsedu-school-management' ); ?></label>
							<div style="display:flex; gap:4px;">
								<input type="number" step="0.5" id="edit_mcq_marks" name="mcq_marks" class="ifs-educore-field-input" placeholder="MCQ">
								<input type="number" step="0.5" id="edit_mcq_pass" name="mcq_pass" class="ifs-educore-field-input" placeholder="Pass">
							</div>
						</div>
						<div>
							<label class="ifs-educore-form-label"><?php esc_html_e( 'Practical (Tot / Pass)', 'ifsedu-school-management' ); ?></label>
							<div style="display:flex; gap:4px;">
								<input type="number" step="0.5" id="edit_practical_marks" name="practical_marks" class="ifs-educore-field-input" placeholder="PR">
								<input type="number" step="0.5" id="edit_practical_pass" name="practical_pass" class="ifs-educore-field-input" placeholder="Pass">
							</div>
						</div>
					</div>
				</div>

				<div id="edit_modal_custom_breakdown" style="display:none; background:#ffffff; border:1.5px solid #00523c; border-radius:8px; padding:12px; margin-bottom:16px;">
					<div style="display:grid; grid-template-columns: 1fr 1fr auto; gap:12px; align-items:end; margin-bottom:12px; padding-bottom:10px; border-bottom:1px solid #e2e8f0;">
						<div>
							<label class="ifs-educore-form-label" style="color:#00523c;"><?php esc_html_e( 'Subject Total Marks', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
							<input type="number" step="0.5" id="edit_custom_main_total" class="ifs-educore-field-input" value="100" placeholder="100">
						</div>
						<div>
							<label class="ifs-educore-form-label" style="color:#00523c;"><?php esc_html_e( 'Subject Overall Pass Marks', 'ifsedu-school-management' ); ?> <span style="color:#dc2626;">*</span></label>
							<input type="number" step="0.5" id="edit_custom_main_pass" class="ifs-educore-field-input" value="33" placeholder="33">
						</div>
						<div>
							<button type="button" id="edit_btn_add_subitem" class="ifs-educore-btn-add-subitem">+ Add Component</button>
						</div>
					</div>
					<div style="margin-bottom:6px; display:flex; justify-content:space-between; align-items:center;">
						<small style="font-size:11.5px; font-weight:700; color:#475569; text-transform:capitalize;"><?php esc_html_e( 'Component Breakdown Items', 'ifsedu-school-management' ); ?></small>
						<small style="font-size:11.5px; color:#64748b;" id="edit_custom_sum_indicator"></small>
					</div>
					<div id="edit_subitems_container"></div>
				</div>

				<div style="display:flex; justify-content:flex-end; gap:10px;">
					<button type="button" class="ifs-educore-square-btn" style="background:#f1f5f9; color:#475569; padding:8px 16px; font-weight:700;" id="ifs-educore-cancel-edit"><?php esc_html_e( 'Cancel', 'ifsedu-school-management' ); ?></button>
					<button type="submit" class="ifs-educore-btn-submit" id="ifs-educore-save-edit-btn">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Update Scheme', 'ifsedu-school-management' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>
	<?php
}