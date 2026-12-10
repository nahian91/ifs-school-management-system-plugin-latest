<?php
/**
 * Database Schema & Auto-Migration Engine
 *
 * Handles creation and updates of all 20 custom database tables
 * using WordPress dbDelta with high-scale indexing for 3,000-5,000+ students.
 *
 * @package IFSEdu_School_Management
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Execute Global Database Migration (Strict dbDelta Compliant)
 */
function educore_execute_database_migration() {
	global $wpdb;
	$charset_collate = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	// 1. Students Table (Optimized with Composite Indexes for 5,000+ Students)
	$table_students = $wpdb->prefix . 'sms_students';
	$sql_students   = "CREATE TABLE {$table_students} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		student_id varchar(50) NOT NULL,
		full_name varchar(255) NOT NULL,
		class_name varchar(50) NOT NULL,
		section_name varchar(50) DEFAULT '' NOT NULL,
		shift varchar(50) DEFAULT 'No Shift' NOT NULL,
		roll_no int(11) NOT NULL,
		admission_date date DEFAULT '1970-01-01' NOT NULL,
		fee_start_date date DEFAULT NULL,
		birth_reg_no varchar(50) DEFAULT '' NOT NULL,
		dob date DEFAULT '1970-01-01' NOT NULL,
		birth_place varchar(100) DEFAULT '' NOT NULL,
		gender varchar(20) DEFAULT 'Male' NOT NULL,
		blood_group varchar(10) DEFAULT '' NOT NULL,
		religion varchar(50) DEFAULT 'Islam' NOT NULL,
		nationality varchar(50) DEFAULT 'Bangladeshi' NOT NULL,
		student_email varchar(100) DEFAULT '' NOT NULL,
		student_phone varchar(50) DEFAULT '' NOT NULL,
		quota varchar(50) DEFAULT 'General' NOT NULL,
		waiver_staff_id bigint(20) DEFAULT 0 NOT NULL,
		waiver_percentage decimal(5,2) DEFAULT 0.00 NOT NULL,
		father_name varchar(255) DEFAULT '' NOT NULL,
		father_nid varchar(50) DEFAULT '' NOT NULL,
		father_phone varchar(50) DEFAULT '' NOT NULL,
		father_profession varchar(100) DEFAULT '' NOT NULL,
		mother_name varchar(255) DEFAULT '' NOT NULL,
		mother_nid varchar(50) DEFAULT '' NOT NULL,
		mother_phone varchar(50) DEFAULT '' NOT NULL,
		mother_profession varchar(100) DEFAULT '' NOT NULL,
		guardian_name varchar(255) NOT NULL,
		guardian_phone varchar(50) NOT NULL,
		guardian_relation varchar(50) DEFAULT '' NOT NULL,
		guardian_nid varchar(50) DEFAULT '' NOT NULL,
		guardian_income varchar(50) DEFAULT '' NOT NULL,
		prev_school_name varchar(255) DEFAULT '' NOT NULL,
		prev_eiin varchar(50) DEFAULT '' NOT NULL,
		prev_class varchar(50) DEFAULT '' NOT NULL,
		prev_gpa varchar(20) DEFAULT '' NOT NULL,
		address text NOT NULL,
		permanent_address text NOT NULL,
		residential_status varchar(50) DEFAULT 'Non-Residential' NOT NULL,
		co_curricular text NOT NULL,
		photo_url text DEFAULT NULL,
		status varchar(30) DEFAULT 'Active' NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY student_id (student_id),
		KEY class_section_roll (class_name, section_name, roll_no),
		KEY status_class_sec_roll (status, class_name, section_name, roll_no),
		KEY full_name_idx (full_name(100)),
		KEY guardian_phone_idx (guardian_phone),
		KEY shift_idx (shift),
		KEY waiver_staff_idx (waiver_staff_id),
		KEY status_idx (status)
	) {$charset_collate};";
	dbDelta( $sql_students );

	// 2. Staff Table
	$table_staff = $wpdb->prefix . 'sms_staff';
	$sql_staff   = "CREATE TABLE {$table_staff} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		wp_user_id bigint(20) DEFAULT NULL,
		staff_id varchar(50) NOT NULL,
		full_name varchar(255) NOT NULL,
		name_bn varchar(255) DEFAULT '' NOT NULL,
		father_name varchar(255) DEFAULT '' NOT NULL,
		mother_name varchar(255) DEFAULT '' NOT NULL,
		designation varchar(100) NOT NULL,
		staff_type varchar(50) DEFAULT '' NOT NULL,
		pay_grade varchar(50) DEFAULT '' NOT NULL,
		index_no varchar(50) DEFAULT '' NOT NULL,
		nid_no varchar(50) DEFAULT '' NOT NULL,
		dob date DEFAULT '1970-01-01' NOT NULL,
		gender varchar(20) DEFAULT 'Male' NOT NULL,
		phone varchar(50) NOT NULL,
		whatsapp_no varchar(50) DEFAULT '' NOT NULL,
		email varchar(100) NOT NULL,
		blood_group varchar(10) DEFAULT '' NOT NULL,
		quota_type varchar(50) DEFAULT 'General' NOT NULL,
		joining_date date DEFAULT '1970-01-01' NOT NULL,
		salary decimal(10,2) DEFAULT 0.00 NOT NULL,
		subject_expert varchar(255) DEFAULT '' NOT NULL,
		highest_degree varchar(255) DEFAULT '' NOT NULL,
		emergency_name varchar(255) DEFAULT '' NOT NULL,
		emergency_phone varchar(50) DEFAULT '' NOT NULL,
		emergency_relation varchar(50) DEFAULT '' NOT NULL,
		bank_name varchar(255) DEFAULT '' NOT NULL,
		bank_acc_no varchar(100) DEFAULT '' NOT NULL,
		bank_routing varchar(50) DEFAULT '' NOT NULL,
		address text NOT NULL,
		permanent_address text NOT NULL,
		linkedin_url varchar(255) DEFAULT '' NOT NULL,
		facebook_url varchar(255) DEFAULT '' NOT NULL,
		website_url varchar(255) DEFAULT '' NOT NULL,
		profile_image varchar(255) DEFAULT '' NOT NULL,
		order_number int(11) DEFAULT 0 NOT NULL,
		status varchar(30) DEFAULT 'Active' NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY staff_id (staff_id),
		KEY status_idx (status),
		KEY wp_user_idx (wp_user_id)
	) {$charset_collate};";
	dbDelta( $sql_staff );

	// 2b. Staff Attendance Table
	$table_staff_att = $wpdb->prefix . 'sms_staff_attendance';
	$sql_staff_att   = "CREATE TABLE {$table_staff_att} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		staff_id bigint(20) NOT NULL,
		attendance_date date NOT NULL,
		status varchar(20) DEFAULT 'Present' NOT NULL,
		remarks text DEFAULT NULL,
		recorded_by bigint(20) NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY staff_date_uniq (staff_id, attendance_date),
		KEY attendance_date (attendance_date)
	) {$charset_collate};";
	dbDelta( $sql_staff_att );

	// 3. Student Attendance Table
	$table_attendance = $wpdb->prefix . 'sms_attendance';
	$sql_attendance   = "CREATE TABLE {$table_attendance} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		student_id bigint(20) NOT NULL,
		attendance_date date NOT NULL,
		status varchar(20) DEFAULT 'Present' NOT NULL,
		remarks text NOT NULL,
		recorded_by bigint(20) NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY student_date_uniq (student_id, attendance_date),
		KEY date_status_idx (attendance_date, status)
	) {$charset_collate};";
	dbDelta( $sql_attendance );

	// 4. Staff Duty Proxies Table
	$table_staff_proxies = $wpdb->prefix . 'sms_staff_proxies';
	$sql_proxies         = "CREATE TABLE {$table_staff_proxies} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		staff_id bigint(20) NOT NULL,
		proxy_date date NOT NULL,
		period_slot varchar(100) NOT NULL,
		original_teacher varchar(255) NOT NULL,
		class_section varchar(100) NOT NULL,
		status varchar(30) DEFAULT 'Pending' NOT NULL,
		PRIMARY KEY  (id),
		KEY staff_proxy_idx (staff_id),
		KEY proxy_date_idx (proxy_date)
	) {$charset_collate};";
	dbDelta( $sql_proxies );

	// 5. Fees Table
	$table_fees = $wpdb->prefix . 'sms_fees';
	$sql_fees   = "CREATE TABLE {$table_fees} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		invoice_id varchar(50) NOT NULL,
		student_id bigint(20) NOT NULL,
		fee_month varchar(20) NOT NULL,
		fee_year varchar(10) NOT NULL,
		fee_type varchar(50) DEFAULT 'Tuition Fee' NOT NULL,
		amount decimal(10,2) DEFAULT 0.00 NOT NULL,
		late_fine decimal(10,2) DEFAULT 0.00 NOT NULL,
		discount decimal(10,2) DEFAULT 0.00 NOT NULL,
		net_payable decimal(10,2) DEFAULT 0.00 NOT NULL,
		paid_amount decimal(10,2) DEFAULT 0.00 NOT NULL,
		due_amount decimal(10,2) DEFAULT 0.00 NOT NULL,
		payment_status varchar(20) DEFAULT 'Unpaid' NOT NULL,
		payment_method varchar(30) DEFAULT 'Cash' NOT NULL,
		transaction_id varchar(100) DEFAULT '' NOT NULL,
		remarks text DEFAULT NULL,
		payment_date datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		collected_by bigint(20) NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY invoice_id (invoice_id),
		KEY student_period_idx (student_id, fee_year, fee_month),
		KEY student_status_idx (student_id, payment_status),
		KEY status_period_idx (payment_status, fee_year, fee_month),
		KEY payment_date (payment_date)
	) {$charset_collate};";
	dbDelta( $sql_fees );

	// 6. Exams Table
	$table_exams = $wpdb->prefix . 'sms_exams';
	$sql_exams   = "CREATE TABLE {$table_exams} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		exam_name varchar(255) NOT NULL,
		class_name varchar(255) NOT NULL,
		subject_ids longtext NOT NULL,
		start_date date NOT NULL,
		end_date date NOT NULL,
		att_start_date date DEFAULT NULL,
		att_end_date date DEFAULT NULL,
		min_attendance_pct decimal(5,2) DEFAULT 75.00 NOT NULL,
		total_working_days int(11) DEFAULT 0 NOT NULL,
		include_attendance varchar(10) DEFAULT 'yes' NOT NULL,
		fee_clear_month varchar(30) DEFAULT '' NOT NULL,
		weightage_pct decimal(5,2) DEFAULT 100.00 NOT NULL,
		enable_term_contrib varchar(10) DEFAULT 'no' NOT NULL,
		term_weights_json longtext NOT NULL,
		status varchar(30) DEFAULT 'Upcoming' NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY status_idx (status),
		KEY date_range_idx (start_date, end_date),
		KEY att_date_range_idx (att_start_date, att_end_date)
	) {$charset_collate};";
	dbDelta( $sql_exams );

	// 7. Results Table
	$table_results = $wpdb->prefix . 'sms_results';
	$sql_results   = "CREATE TABLE {$table_results} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		exam_id bigint(20) NOT NULL,
		student_id bigint(20) NOT NULL,
		class_name varchar(50) DEFAULT '' NOT NULL,
		subject_name varchar(100) NOT NULL,
		total_marks decimal(5,2) DEFAULT 100.00 NOT NULL,
		obtained_marks decimal(5,2) DEFAULT 0.00 NOT NULL,
		mcq_marks decimal(5,2) DEFAULT 0.00 NOT NULL,
		cq_marks decimal(5,2) DEFAULT 0.00 NOT NULL,
		practical_marks decimal(5,2) DEFAULT 0.00 NOT NULL,
		grade varchar(10) DEFAULT '' NOT NULL,
		gpa decimal(4,2) DEFAULT 0.00 NOT NULL,
		evaluated_by bigint(20) NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY exam_student_subject_uniq (exam_id, student_id, subject_name),
		KEY student_exam_idx (student_id, exam_id),
		KEY exam_class_idx (exam_id, class_name)
	) {$charset_collate};";
	dbDelta( $sql_results );

	// 8. Audit Logs Table
	$table_audit = $wpdb->prefix . 'sms_audit_logs';
	$sql_audit   = "CREATE TABLE {$table_audit} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		user_id bigint(20) NOT NULL,
		user_role varchar(50) NOT NULL,
		action_performed text NOT NULL,
		ip_address varchar(45) NOT NULL,
		timestamp datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY user_id_idx (user_id),
		KEY timestamp_idx (timestamp)
	) {$charset_collate};";
	dbDelta( $sql_audit );

	// 9. Academic Units Table
	$table_academic_units = $wpdb->prefix . 'sms_academic_units';
	$sql_academic_units   = "CREATE TABLE {$table_academic_units} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		unit_type varchar(50) NOT NULL,
		class_name varchar(100) NOT NULL,
		section_name varchar(100) DEFAULT '' NOT NULL,
		dept_name varchar(100) DEFAULT '' NOT NULL,
		sort_order int(11) DEFAULT 0 NOT NULL,
		PRIMARY KEY  (id),
		KEY unit_class_idx (unit_type, class_name)
	) {$charset_collate};";
	dbDelta( $sql_academic_units );

	// 10. Subjects Table
	$table_subjects = $wpdb->prefix . 'sms_subjects';
	$sql_subjects   = "CREATE TABLE {$table_subjects} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		class_id bigint(20) NOT NULL,
		subject_name varchar(150) NOT NULL,
		subject_code varchar(50) DEFAULT '' NOT NULL,
		subject_order int(11) DEFAULT 0 NOT NULL,
		subject_type varchar(20) DEFAULT 'Mandatory' NOT NULL,
		total_marks decimal(5,2) DEFAULT 100.00 NOT NULL,
		pass_marks decimal(5,2) DEFAULT 33.00 NOT NULL,
		cq_marks decimal(5,2) DEFAULT 70.00 NOT NULL,
		cq_pass decimal(5,2) DEFAULT 23.00 NOT NULL,
		mcq_marks decimal(5,2) DEFAULT 30.00 NOT NULL,
		mcq_pass decimal(5,2) DEFAULT 10.00 NOT NULL,
		practical_marks decimal(5,2) DEFAULT 0.00 NOT NULL,
		practical_pass decimal(5,2) DEFAULT 0.00 NOT NULL,
		breakdown_data longtext DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY class_id_idx (class_id)
	) {$charset_collate};";
	dbDelta( $sql_subjects );

	// 11. Routine Table
	$table_routine = $wpdb->prefix . 'sms_routine';
	$sql_routine   = "CREATE TABLE {$table_routine} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		class_id bigint(20) unsigned NOT NULL,
		section_id bigint(20) unsigned DEFAULT 0 NOT NULL,
		subject_id bigint(20) unsigned NOT NULL,
		teacher_id bigint(20) unsigned DEFAULT 0 NOT NULL,
		day_name varchar(15) NOT NULL,
		shift varchar(50) DEFAULT 'Day' NOT NULL,
		start_time time NOT NULL,
		end_time time NOT NULL,
		room_no varchar(50) DEFAULT '' NOT NULL,
		academic_year varchar(20) DEFAULT '' NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY class_section_idx (class_id, section_id),
		KEY subject_id_idx (subject_id),
		KEY teacher_id_idx (teacher_id),
		KEY day_time_idx (day_name, start_time, end_time)
	) {$charset_collate};";
	dbDelta( $sql_routine );

	// 12. Teacher-Subjects Mapping Table
	$table_teacher_subjects = $wpdb->prefix . 'sms_teacher_subjects';
	$sql_teacher_subjects   = "CREATE TABLE {$table_teacher_subjects} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		teacher_id bigint(20) NOT NULL,
		subject_id bigint(20) NOT NULL,
		class_id bigint(20) NOT NULL,
		assigned_date datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY teacher_idx (teacher_id),
		KEY subject_idx (subject_id),
		KEY class_idx (class_id)
	) {$charset_collate};";
	dbDelta( $sql_teacher_subjects );

	// 13. Accounting Table
	$table_accounting = $wpdb->prefix . 'sms_accounting';
	$sql_accounting   = "CREATE TABLE {$table_accounting} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		voucher_no varchar(50) NOT NULL,
		entry_type varchar(20) DEFAULT 'Income' NOT NULL,
		category_name varchar(100) NOT NULL,
		title varchar(255) NOT NULL,
		party_name varchar(150) DEFAULT '' NOT NULL,
		amount decimal(10,2) DEFAULT 0.00 NOT NULL,
		payment_method varchar(50) DEFAULT 'Cash' NOT NULL,
		entry_date date NOT NULL,
		note text NOT NULL,
		attachment_url text DEFAULT NULL,
		created_by bigint(20) NOT NULL,
		PRIMARY KEY  (id),
		KEY entry_type_date_idx (entry_type, entry_date),
		KEY entry_date_idx (entry_date)
	) {$charset_collate};";
	dbDelta( $sql_accounting );

	// 14. Notices & Events Table
	$table_notices = $wpdb->prefix . 'sms_notices';
	$sql_notices   = "CREATE TABLE {$table_notices} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		title varchar(255) NOT NULL,
		notice_type varchar(50) DEFAULT 'General' NOT NULL,
		priority varchar(20) DEFAULT 'Normal' NOT NULL,
		target_audience varchar(50) DEFAULT 'All' NOT NULL,
		description text NOT NULL,
		event_date date DEFAULT NULL,
		publish_date date DEFAULT NULL,
		attachment_url text DEFAULT NULL,
		created_by bigint(20) NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		status varchar(20) DEFAULT 'Published' NOT NULL,
		featured_image varchar(255) DEFAULT '' NOT NULL,
		item_type varchar(30) DEFAULT 'notice' NOT NULL,
		content longtext NOT NULL,
		PRIMARY KEY  (id),
		KEY notice_type_idx (notice_type),
		KEY item_type_idx (item_type),
		KEY status_idx (status),
		KEY publish_date_idx (publish_date)
	) {$charset_collate};";
	dbDelta( $sql_notices );

	// 15. Exam Questions Table
	$table_questions = $wpdb->prefix . 'sms_exam_questions';
	$sql_questions   = "CREATE TABLE {$table_questions} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		exam_id bigint(20) NOT NULL,
		class_name varchar(50) NOT NULL,
		question_type varchar(20) DEFAULT 'CQ' NOT NULL,
		subject_name varchar(150) NOT NULL,
		subject_code varchar(50) DEFAULT '' NOT NULL,
		exam_duration varchar(50) DEFAULT '২ ঘণ্টা ৩০ মিনিট' NOT NULL,
		total_marks decimal(5,2) DEFAULT 70.00 NOT NULL,
		instructions text NOT NULL,
		cq_data longtext NOT NULL,
		mcq_data longtext NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY exam_class_idx (exam_id, class_name),
		KEY qtype_idx (question_type)
	) {$charset_collate};";
	dbDelta( $sql_questions );

	// 16. Gallery Albums Table
	$table_albums = $wpdb->prefix . 'sms_gallery_albums';
	$sql_albums   = "CREATE TABLE {$table_albums} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		title varchar(255) NOT NULL,
		category varchar(100) DEFAULT 'General' NOT NULL,
		description text DEFAULT NULL,
		cover_image text DEFAULT NULL,
		status varchar(20) DEFAULT 'Published' NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id)
	) {$charset_collate};";
	dbDelta( $sql_albums );

	// 17. Gallery Photos Table
	$table_photos = $wpdb->prefix . 'sms_gallery_photos';
	$sql_photos   = "CREATE TABLE {$table_photos} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		album_id bigint(20) NOT NULL,
		image_url text NOT NULL,
		caption varchar(255) DEFAULT '' NOT NULL,
		uploaded_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY album_idx (album_id)
	) {$charset_collate};";
	dbDelta( $sql_photos );

	// 18. Fee Types / Structure Table
	$table_fee_types = $wpdb->prefix . 'sms_fee_types';
	$sql_fee_types   = "CREATE TABLE {$table_fee_types} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		class_name varchar(50) NOT NULL,
		fee_title varchar(150) NOT NULL,
		amount decimal(10,2) DEFAULT 0.00 NOT NULL,
		period_type varchar(50) DEFAULT 'Monthly' NOT NULL,
		PRIMARY KEY  (id),
		KEY class_name_idx (class_name)
	) {$charset_collate};";
	dbDelta( $sql_fee_types );

	// 19. Late Fee Configuration Table
	$table_late_cfg = $wpdb->prefix . 'sms_late_fee_config';
	$sql_late_cfg   = "CREATE TABLE {$table_late_cfg} (
		id bigint(20) NOT NULL AUTO_INCREMENT,
		fine_type varchar(30) DEFAULT 'Fixed' NOT NULL,
		fine_amount decimal(10,2) DEFAULT 50.00 NOT NULL,
		grace_days int(11) DEFAULT 5 NOT NULL,
		fine_start_date int(11) DEFAULT 12 NOT NULL,
		max_fine_cap decimal(10,2) DEFAULT 500.00 NOT NULL,
		status varchar(20) DEFAULT 'Active' NOT NULL,
		PRIMARY KEY  (id)
	) {$charset_collate};";
	dbDelta( $sql_late_cfg );

	// 20. Exam Routine Table
	$table_exam_routine = $wpdb->prefix . 'sms_exam_routine';
	$sql_exam_routine   = "CREATE TABLE {$table_exam_routine} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		exam_id bigint(20) unsigned NOT NULL,
		class_id bigint(20) unsigned NOT NULL,
		subject_id bigint(20) unsigned NOT NULL,
		exam_date date NOT NULL,
		start_time time NOT NULL,
		end_time time NOT NULL,
		room_no varchar(50) DEFAULT '' NOT NULL,
		created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
		PRIMARY KEY  (id),
		KEY exam_id_idx (exam_id),
		KEY class_id_idx (class_id),
		KEY subject_id_idx (subject_id),
		KEY exam_date_idx (exam_date)
	) {$charset_collate};";
	dbDelta( $sql_exam_routine );

	// Update DB Version.
	$db_version = defined( 'EDUCORE_VERSION' ) ? EDUCORE_VERSION : '1.0';
	update_option( 'educore_db_version', $db_version );
}

/**
 * Auto-run DB Migration on Plugin Update in Admin
 */
if ( ! function_exists( 'educore_check_database_version' ) ) {
	function educore_check_database_version() {
		if ( ! is_admin() ) {
			return;
		}
		$current_ver = get_option( 'educore_db_version', '0' );
		$target_ver  = defined( 'EDUCORE_VERSION' ) ? EDUCORE_VERSION : '1.0';
		if ( version_compare( (string) $current_ver, (string) $target_ver, '<' ) ) {
			educore_execute_database_migration();
		}
	}
	add_action( 'plugins_loaded', 'educore_check_database_version' );
}