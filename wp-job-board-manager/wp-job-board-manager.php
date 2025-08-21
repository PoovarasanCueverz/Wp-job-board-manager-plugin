<?php



/**



 * Plugin Name: WP Job Board Manager



 * Description: A custom WordPress plugin for managing WP Job Board.



 * Version: 1.0



 * Author: Allea Solutions



 */







// Exit if accessed directly.



if (!defined('ABSPATH')) {



    exit;
}



require_once ABSPATH . '/wp-load.php';



require_once plugin_dir_path(__FILE__) . 'config.php';



require_once plugin_dir_path(__FILE__) . 'last-login.php';
require_once plugin_dir_path(__FILE__) . 'includes/statistics-dashboard.php';
require_once plugin_dir_path(__FILE__) . 'includes/job-reports-dashboard.php';
require_once plugin_dir_path(__FILE__) . 'includes/export-logs-functions.php';
require_once plugin_dir_path(__FILE__) . 'includes/activity-logs-dashboard.php';
require_once plugin_dir_path(__FILE__) . 'includes/ajax-export-handler.php';


class WP_Job_Board_Manager

{







    public function __construct()

    {

        //Function to load plugin functionalities



        add_action('init', array($this, 'init'));
        
        //Function to check plugin dependencies



        add_action('admin_init', array($this, 'check_dependencies'));
        
        //Plugin Activation hooks



        register_activation_hook(__FILE__, array($this, 'plugin_activation'));
        
        //Plugin Deactivation hooks



        register_deactivation_hook(__FILE__, array($this, 'plugin_deactivation'));
        
        //Function to add Admin menu



        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        //Function to add Admin enqueue scripts
        add_action('admin_enqueue_scripts', array($this, 'enqueue_styles'));
        
        // Existing AJAX handlers
        add_action('wp_ajax_send_job_remainder_mail', array($this, 'send_job_remainder_mail'));



        add_action('wp_ajax_nopriv_send_job_remainder_mail', array($this, 'send_job_remainder_mail'));





        add_action('wp_ajax_send_subscriber_email_notification', array($this, 'send_subscriber_email_notification'));



        add_action('wp_ajax_nopriv_send_subscriber_email_notification', array($this, 'send_subscriber_email_notification'));
        
        // NEW: Export logging AJAX handlers
        add_action('wp_ajax_log_export_activity', array($this, 'handle_export_log'));
        add_action('wp_ajax_nopriv_log_export_activity', array($this, 'handle_export_log'));
    }

    public function handle_export_log() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'export_log_nonce')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        // Check user permissions
        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }
        
        // Get parameters
        $export_type = sanitize_text_field($_POST['export_type']);
        $report_type = sanitize_text_field($_POST['report_type']);
        $date_range = isset($_POST['date_range']) ? sanitize_text_field($_POST['date_range']) : null;
        
        // Validate export type
        if (!in_array($export_type, array('PDF', 'Excel'))) {
            wp_send_json_error('Invalid export type');
            return;
        }
        
        // Log the export activity
        $result = wp_job_board_log_export($export_type, $report_type, $date_range);
        
        if ($result) {
            wp_send_json_success('Export activity logged successfully');
        } else {
            wp_send_json_error('Failed to log export activity');
        }
    }





    /**



     * Function called during plugin activation



     * 



     * @since    1.0.0



     * @access   public



     */



    public function plugin_activation()

    {



        $this->check_dependencies();



        $this->create_database_table();



        $this->create_database_table_susbcriber();



        $this->create_database_table_records_of_notification();


        $this->create_export_logs_table();



        add_option('selected_language', '');



        add_option('selected_language_subscriber', '');



        // Schedule the event to run my_custom_cron_job() every 30 seconds



        if (!wp_next_scheduled('mail_cron_event')) {



            wp_schedule_event(time(), 'my_custom_interval', 'mail_cron_event');
        }
    }


    public function create_export_logs_table() {
        WP_Job_Board_Export_Logs::get_instance()->create_export_logs_table();
    }







    /**



     * Function called during plugin deactivation



     * 



     * @since    1.0.0



     * @access   public



     */



    public function plugin_deactivation()

    {



        // Nothing to do during deactivation



        // $this->drop_database_table();



    }







    /**



     * Function called when plugin is loaded



     * 



     * @since    1.0.0



     * @access   public



     */



    public function init()

    {







        if ($this->is_wp_job_board_active()) {



            add_action('wp_loaded', array($this, 'plugin_functionality'));
        } else {



            $this->deactivate_plugin_later();
        }
    }







    /**



     * Function used to check the dependency plugin is present



     * 



     * @since    1.0.0



     * @access   public



     */



    public function is_wp_job_board_active()

    {



        // return in_array('wpjobboard/index.php', apply_filters('active_plugins', get_option('active_plugins')));



        return true;
    }







    /**



     * Function for adding plugin functionality



     * 



     * @since    1.0.0



     * @access   public



     */



    public function plugin_functionality()

    {



        // Your plugin functionality goes here



        // This will only be executed when WP Job Board is active



    }







    /**



     * Function for adding plugin menu



     * 



     * @since    1.0.0



     * @access   public



     */



    public function add_admin_menu(){
        add_menu_page(
            'WP Job Board Manager',
            'Job Board Manager',
            'manage_options',
            'wp-job-board-manager',
            array($this, 'render_admin_page'),
            'dashicons-businessman',
            25
        );
        add_submenu_page(
            'wp-job-board-manager', 
            __('Email Management', 'job-board-manager'), 
            __('Email Management', 'job-board-manager'), 
            'edit_posts', 
            'wp-job-board-manager', 
            array($this, 'render_admin_page'),
        );
        add_submenu_page(
            'wp-job-board-manager', 
            __('Statistics', 'job-board-manager'), 
            __('Statistics', 'job-board-manager'), 
            'edit_posts', 
            'statistics-dashboard', 
            'wp_job_board_statistics_dashboard_page'
        );
        add_submenu_page(
            'wp-job-board-manager', 
            __('Job Reports', 'job-board-manager'), 
            __('Job Reports', 'job-board-manager'), 
            'edit_posts', 
            'job-reports-dashboard', 
            'wp_job_board_reports_dashboard_page'
        );
        add_submenu_page(
            'wp-job-board-manager', 
            __('Activity Logs', 'job-board-manager'), 
            __('Activity Logs', 'job-board-manager'), 
            'manage_options', 
            'activity-logs-dashboard', 
            'wp_job_board_activity_logs_dashboard_page'
        );
    }







    /**



     * Function used to render admin main page



     * 



     * @since    1.0.0



     * @access   public



     */


    
    public function render_admin_page()

    {



        require_once plugin_dir_path(__FILE__) . 'includes/manage-content-page.php';
    }







    /**



     * Function for adding plugin styles and scripts



     * 



     * @since    1.0.0



     * @access   public



     */



    public function enqueue_styles() {
        $screen = get_current_screen();
        
        // Check if we're on any of the relevant pages
        $is_statistics_page = strpos($screen->id, 'statistics-dashboard') !== false;
        $is_job_board_page = strpos($screen->id, 'job-board-manager') !== false;
        $is_job_reports_page = strpos($screen->id, 'job-reports-dashboard') !== false;
        $is_activity_logs_page = strpos($screen->id, 'activity-logs-dashboard') !== false;

        if ($is_statistics_page || $is_job_board_page || $is_job_reports_page || $is_activity_logs_page) {
            
            // Enqueue jQuery (only once)
            wp_enqueue_script('wp-jb-jquery', 'https://code.jquery.com/jquery-3.6.0.min.js', [], null, true);
            
            // Bootstrap CSS
            wp_enqueue_style('wp-jb-bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css');
            
            // DataTables CSS
            wp_enqueue_style('wp-jb-datatables', 'https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css');
            wp_enqueue_style('wp-jb-datatables-responsive', 'https://cdn.datatables.net/responsive/2.3.0/css/responsive.dataTables.min.css');
            wp_enqueue_style('wp-jb-datatables-buttons', 'https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css');
            
            // DataTables JS
            wp_enqueue_script('wp-jb-datatables-js', 'https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js', ['wp-jb-jquery'], null, true);
            wp_enqueue_script('wp-jb-datatables-responsive-js', 'https://cdn.datatables.net/responsive/2.3.0/js/dataTables.responsive.min.js', ['wp-jb-datatables-js'], null, true);
            
            // Export buttons dependencies
            wp_enqueue_script('wp-jb-jszip', 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js', [], null, true);
            wp_enqueue_script('wp-jb-datatables-buttons-js', 'https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js', ['wp-jb-datatables-js'], null, true);
            wp_enqueue_script('wp-jb-pdfmake', 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js', [], null, true);
            wp_enqueue_script('wp-jb-vfs_fonts', 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js', ['wp-jb-pdfmake'], null, true);
            wp_enqueue_script('wp-jb-buttons-html5', 'https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js', ['wp-jb-datatables-buttons-js'], null, true);
            wp_enqueue_script('wp-jb-buttons-print', 'https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js', ['wp-jb-datatables-buttons-js'], null, true);
            
            // Font Awesome
            wp_enqueue_style('wp-jb-font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css');
            
            // Custom styles
            wp_enqueue_style('subscriber-email-manager-styles', plugin_dir_url(__FILE__) . 'assets/style.css');
            wp_enqueue_style('wp-jb-statistics-styles', plugin_dir_url(__FILE__) . 'assets/statistics-style.css');
            wp_enqueue_style('wp-jb-job-reports-styles', plugin_dir_url(__FILE__) . 'assets/job-reports-style.css');
            
            // CRITICAL: Enqueue export logger script FIRST with proper dependencies
            wp_enqueue_script('wp-jb-export-logger', plugin_dir_url(__FILE__) . 'assets/js/export-logger.js', 
                array('wp-jb-jquery'), '1.0.1', true);
            
            // CRITICAL: Localize script for AJAX - THIS MUST COME AFTER ENQUEUE
            wp_localize_script('wp-jb-export-logger', 'exportLogger', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('export_log_nonce')
            ));
            
            // Custom scripts
            wp_enqueue_script('wp_job_board_manager', plugin_dir_url(__FILE__) . 'assets/js/clipboard.min.js', array('jquery'));
            
            
            // Job reports specific assets
            if ($is_job_reports_page) {
                wp_enqueue_script('wp-jb-job-reports-script', plugin_dir_url(__FILE__) . 'assets/js/job-reports-script.js', 
                    array('wp-jb-datatables-js', 'wp-jb-datatables-responsive-js', 'wp-jb-datatables-buttons-js', 'wp-jb-export-logger'), 
                    '1.0.1', 
                    true
                );
            }
            // Statistics specific assets
            if ($is_statistics_page) {
                wp_enqueue_script('wp-jb-statistics-script', plugin_dir_url(__FILE__) . 'assets/js/statistics-script.js', 
                    array('wp-jb-datatables-js', 'wp-jb-datatables-responsive-js', 'wp-jb-datatables-buttons-js', 'wp-jb-export-logger'), 
                    '1.0.1', 
                    true
                );
            }
            // Activity logs specific assets
            if ($is_activity_logs_page) {
                wp_enqueue_script('wp-jb-activity-logs-script', plugin_dir_url(__FILE__) . 'assets/js/activity-logs-script.js', 
                    array('wp-jb-datatables-js', 'wp-jb-datatables-responsive-js', 'wp-jb-datatables-buttons-js'), 
                    '1.0', 
                    true
                );
            }
            
            
        }
    }







    /**



     * Function for checking dependencies



     * 



     * @since    1.0.0



     * @access   public



     */



    public function check_dependencies()

    {



        if (!$this->is_wp_job_board_active()) {



            $this->deactivate_plugin_later();
        }
    }







    /**



     * Function called during deactivate plugin 



     * 



     * @since    1.0.0



     * @access   public



     */



    public function deactivate_plugin_later()

    {



        add_action('admin_init', array($this, 'deactivate_plugin_action'));
    }



    /**



     * Function load plugin TextDomain

     * 



     * @since    1.0.0



     * @access   public



     */



    function jobmanager_textdomain()

    {

        load_plugin_textdomain('wp_job_board_manager', false, plugin_dir_url(__FILE__) . '/languages/');
    }



    /**



     * Function called during deactivation of plugin



     * 



     * @since    1.0.0



     * @access   public



     */



    public function deactivate_plugin_action()

    {



        // Display notice before deactivating



        echo '<div class="notice notice-error"><p>' . __('Please activate WP Job Board Plugin to use WP Job Board Manager.', 'wp-job-board-manager') . '</p></div>';



        // Deactivate plugin



        deactivate_plugins(plugin_basename(__FILE__));
    }







    /**



     * Function used to create database for the plugin



     * 



     * @since    1.0.0



     * @access   public



     */



    public function create_database_table()

    {







        global $wpdb;



        $table_name = $wpdb->prefix . CUSTOM_TABLE;



        $charset_collate = $wpdb->get_charset_collate();







        $sql = "CREATE TABLE IF NOT EXISTS $table_name (



            id mediumint(9) NOT NULL AUTO_INCREMENT,



            onoff tinyint(1) DEFAULT 0,



            checkinterval text,



            emailsubject text,



            emailcontent text,



            ccemails text,



            PRIMARY KEY  (id)



        ) $charset_collate;";







        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');



        dbDelta($sql);
    }



    public function create_database_table_susbcriber()

    {



        global $wpdb;



        $table_name = $wpdb->prefix . subscriber_table;



        $charset_collate = $wpdb->get_charset_collate();







        $sql = "CREATE TABLE IF NOT EXISTS $table_name (



            id mediumint(9) NOT NULL AUTO_INCREMENT,



            onoff tinyint(1) DEFAULT 0,



            checkinterval text,



            emailsubject text,



            emailcontent text,



            ccemails text,



            admin_emailcontent text,



            admin_emailsubject text,

			

			admin_checkinterval text,



            admin_notification_email text,



            PRIMARY KEY  (id)



        ) $charset_collate;";







        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');



        dbDelta($sql);
    }





    public function create_database_table_records_of_notification()

    {



        global $wpdb;



        $table_name = $wpdb->prefix . records_of_notification;



        $charset_collate = $wpdb->get_charset_collate();







        $sql = "CREATE TABLE IF NOT EXISTS $table_name (



            id mediumint(9) NOT NULL AUTO_INCREMENT,



            user_id mediumint(9) NOT NULL,



            last_notification_time text,



            PRIMARY KEY  (id)



        ) $charset_collate;";







        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');



        dbDelta($sql);
    }





    /**



     * Function called for deleting table



     * 



     * @since    1.0.0



     * @access   public



     */



    public function drop_database_table()

    {



        global $wpdb;



        $table_name = $wpdb->prefix . CUSTOM_TABLE;



        $wpdb->query("DROP TABLE IF EXISTS $table_name");
    }



    /**



     * Function used to send remainder mail 



     * 



     * @since    1.0.0



     * @access   public



     */



    function send_job_remainder_mail()

    {



        global $wpdb;



        try {



            $job_manager_table = $wpdb->prefix . CUSTOM_TABLE;



            $jobs_table = $wpdb->prefix . JOB_TABLE;



            $posts_table = $wpdb->prefix . POSTS_TABLE;



            $users_table = $wpdb->prefix . USERS_TABLE;





            if (get_option('selected_language') == 'fr') {

                $Id = 2;
            } else if (get_option('selected_language') == 'en') {

                $Id = 1;
            }



            // Fetch existing data

            $email_content_query = $wpdb->prepare(

                "SELECT * FROM $job_manager_table

                WHERE id = %d",

                $Id

            );





            $email_content_result = $wpdb->get_results($email_content_query);





            if (!empty($email_content_result) && $email_content_result[0]->onoff == 1) {



                $interval = 'INTERVAL ' . $email_content_result[0]->checkinterval . ' WEEK';



                // Custom SQL query



                $query = $wpdb->prepare(



                    "SELECT jobs.company_email AS user_email,

                    jobs.id AS job_id,

                    jobs.job_title AS job_title,

                    jobs.post_id AS post_id,

					jobs.job_created_at AS job_created_at,

					jobs.company_name AS company_name

                    

                    FROM $jobs_table jobs



                    JOIN $posts_table posts ON posts.ID = jobs.post_id



                    WHERE DATE(jobs.job_created_at) =  DATE_SUB(CURRENT_DATE, $interval) 



                    AND jobs.is_active = 1



                    AND jobs.company_email IS NOT NULL 



                    AND jobs.company_email != ''"



                );



                //                 echo $query;



                // Execute the query

                $jobs_lists = $wpdb->get_results($query);



                //                 echo '<pre>';

                //                 print_r($jobs_lists);

                //                 die;



                // Convert the array of objects to an array of arrays for comparison

                $jobs_lists = array_map(function ($obj) {

                    return (array) $obj;
                }, $jobs_lists);



                // Remove duplicate entries based on 'user_email'



                //                 $unique_emails = array();



                // 				foreach ($jobs_lists as $key => $job) {

                // 					// Check if the email address of the current job is already present in the $unique_emails array

                // 					if (in_array($job['user_email'], $unique_emails)) {

                // 						// If it's a duplicate, remove the current job entry from $jobs_lists

                // 						unset($jobs_lists[$key]);

                // 					} else {

                // 						// If it's not a duplicate, add the email address to $unique_emails array

                // 						$unique_emails[] = $job['user_email'];

                // 					}

                // 				}



                $jobs_lists = array_values($jobs_lists);



                //                 print_r($jobs_lists);

                //                 die;





                if (!empty($jobs_lists)) {



                    foreach ($jobs_lists as $emails) {



                        $to = $emails['user_email'];



                        $cc = $email_content_result[0]->ccemails; // Add CC email address here



                        $subject = $email_content_result[0]->emailsubject;



                        $message = htmlspecialchars_decode(apply_filters('the_content', $email_content_result[0]->emailcontent));



                        $postid = $emails['post_id'];

                        $post = get_post($postid);



                        $company_name = $emails['company_name'];

                        $job_title = $emails['job_title'];

                        $job_created_at = $emails['job_created_at'];

                        $jobweek = $email_content_result[0]->checkinterval;

                        $job_url = isset($post) ? get_permalink($postid) : '';

                        $job_url_link = '<a href="' . $job_url . '">Click Here</a>';



                        $subject = str_replace(

                            array('[[Company_Name]]', '[[Job_Name]]', '[[Job_Created_Date]]', '[[Job_Week]]', '[[Job_URL]]'),

                            array($company_name, $job_title, $job_created_at, $jobweek, $job_url_link),

                            $subject

                        );



                        $message = str_replace(

                            array('[[Company_Name]]', '[[Job_Name]]', '[[Job_Created_Date]]', '[[Job_Week]]', '[[Job_URL]]'),

                            array($company_name, $job_title, $job_created_at, $jobweek, $job_url_link),

                            $message

                        );



                        //                         						echo '<hr>';

                        //                         						echo 'Subject: ' . $subject .'<br>';

                        //                         						echo 'Body: ' . $message;

                        //                         						echo '<hr>';



                        $headers = array(

                            'Content-Type: text/html; charset=UTF-8',

                            'Bcc: ' . $cc,

                        );





                        $sent = wp_mail($to, $subject, $message, $headers);



                        if ($sent) {

                            $msg = 'Email sent successfully.';
                        } else {

                            throw new Exception('Error sending email.');
                        }
                    }
                } else {



                    $msg = 'Table Empty';
                }

                return $msg;
            }
        } catch (Exception $e) {

            return $e->getMessage();
        }
    }



    // 	function for the subscriber email notification



    function admin_notification_subsciber($user_ids)

    {

        global $wpdb;

        try {



            $subscriber_email_content = $wpdb->prefix . subscriber_table;



            $jobs_resume = $wpdb->prefix . JOB_RESUME;



            $users_meta_table = $wpdb->prefix . USERS_META;



            $users_table = $wpdb->prefix . USERS_TABLE;



            $records_of_notification = $wpdb->prefix . records_of_notification;



            if (get_option('selected_language_subscriber') == 'fr') {

                $Id = 2;
            } else if (get_option('selected_language_subscriber') == 'en') {

                $Id = 1;
            }



            $email_content_query = $wpdb->prepare(

                "SELECT * FROM $subscriber_email_content

WHERE id = %d",

                $Id

            );



            $email_content_result = $wpdb->get_results($email_content_query);



            if (!empty($email_content_result) && $email_content_result[0]->onoff == 1) {



                $query = $wpdb->prepare("

					SELECT u.ID, u.user_login, u.user_email, r.headline AS job_title,

						MAX(CASE WHEN um.meta_key = 'last_login' THEN DATE(FROM_UNIXTIME(um.meta_value)) ELSE NULL END) AS last_login_or_modified_at,

						MAX(CASE WHEN um2.meta_key = 'first_name' THEN um2.meta_value END) AS first_name,

						MAX(CASE WHEN um2.meta_key = 'last_name' THEN um2.meta_value END) AS last_name

					FROM $users_table u

					JOIN $jobs_resume r ON u.ID = r.user_id

					LEFT JOIN $users_meta_table um ON u.ID = um.user_id

					LEFT JOIN $users_meta_table um2 ON u.ID = um2.user_id

					WHERE r.is_active = 1

						AND r.is_public = 1

						AND u.ID IN (" . implode(',', array_map('intval', $user_ids)) . ")

					GROUP BY u.ID, u.user_login, u.user_email

				");



                // Execute the query

                $results = $wpdb->get_results($query, ARRAY_A);



                if (!empty($results)) {



                    foreach ($results as $emails) {

                        $to = $email_content_result[0]->admin_notification_email;

                        $subject = $email_content_result[0]->admin_emailsubject;

                        $message = htmlspecialchars_decode(apply_filters('the_content', $email_content_result[0]->admin_emailcontent));



                        $full_name = $emails['first_name'] . " " . $emails['last_name'];

                        $job_title = $emails['job_title'];

                        $first_name = $emails['first_name'];

                        $last_name = $emails['last_name'];

                        $user_email = $emails['user_email'];



                        $last_login_or_modified_at = $emails['last_login_or_modified_at'];

                        $username = $emails['user_login'];



                        $subject = str_replace(

                            array('[[Full_name]]', '[[Job_title]]', '[[First_name]]', '[[Last_name]]', '[[Email]]', '[[Last_login]]', '[[Username]]'),

                            array($full_name, $job_title, $first_name, $last_name, $user_email, $last_login_or_modified_at, $username),

                            $subject

                        );



                        $message = str_replace(

                            array('[[Full_name]]', '[[Job_title]]', '[[First_name]]', '[[Last_name]]', '[[Email]]', '[[Last_login]]', '[[Username]]'),

                            array($full_name, $job_title, $first_name, $last_name, $user_email, $last_login_or_modified_at, $username),

                            $message

                        );



                        //                         echo '<hr>';

                        //                         echo 'to: ' . $to . '<br>';

                        //                         echo 'Subject: ' . $subject . '<br>';

                        //                         echo 'Body: ' . $message;

                        //                         echo '<hr>';





                        $headers = array(

                            'Content-Type: text/html; charset=UTF-8',

                        );



                        $sent = wp_mail($to, $subject, $message, $headers);
                    }

                    // 					delete the records of those users who logged in and after admin was notified.



                    foreach ($results as $emails) {

                        $user_id = $emails['ID'];

                        $wpdb->query($wpdb->prepare("DELETE FROM $records_of_notification WHERE user_id = %d", $user_id));
                    }
                }



                // 				echo '<pre>';

                // 				echo json_encode($results, JSON_PRETTY_PRINT);

                // 				echo '</pre>';

            }
        } catch (Exception $e) {

            return $e->getMessage();
        }
    }



    function remove_latest_subscriber_from_queue($old_records, $old_interval)

    {

        try {

            // Arrays to hold records

            $notified_records = [];



            // Calculate cutoff date based on current date and old interval

            $cutoff_date = strtotime("-$old_interval months", strtotime('today'));



            // Iterate through old records

            foreach ($old_records as $record) {

                // Convert last notification time to timestamp

                $last_notification_time = strtotime($record['last_notification_time']);



                // Check if last notification time is older than the cutoff date

                if ($last_notification_time > $cutoff_date) {

                    // If yes, put it in the result array

                    $notified_records[] = $record;
                }
            }



            // Return array of records that need to be notified

            return $notified_records;
        } catch (Exception $e) {

            return $e->getMessage();
        }
    }















    function send_subscriber_email_notification()

    {



        global $wpdb;



        try {



            $subscriber_email_content = $wpdb->prefix . subscriber_table;



            $jobs_resume = $wpdb->prefix . JOB_RESUME;



            $users_meta_table = $wpdb->prefix . USERS_META;



            $users_table = $wpdb->prefix . USERS_TABLE;



            $records_of_notification = $wpdb->prefix . records_of_notification;



            if (get_option('selected_language_subscriber') == 'fr') {

                $Id = 2;
            } else if (get_option('selected_language_subscriber') == 'en') {

                $Id = 1;
            }







            // Fetch existing data

            $email_content_query = $wpdb->prepare(

                "SELECT * FROM $subscriber_email_content

WHERE id = %d",

                $Id

            );



            $email_content_result = $wpdb->get_results($email_content_query);



            // 

            // here we are checking the old records first.	

            // 



            $query_for_old = $wpdb->prepare(

                "select * from $records_of_notification"

            );



            $old_recordslist = $wpdb->get_results($query_for_old);



            $old_recordslist = array_map(function ($obj) {

                return (array) $obj;
            }, $old_recordslist);



            $old_recordslist = array_values($old_recordslist);



            $renotificationinterval = $email_content_result[0]->admin_checkinterval;

            $old_interval = 'INTERVAL ' . $renotificationinterval . ' MONTH';



            $old_recordslist_unique = array();



            // Convert $old_recordslist to an associative array with user_id as keys

            foreach ($old_recordslist as $record) {

                $user_id = $record['user_id'];

                $old_recordslist_unique[$user_id] = $record;
            }



            $new_records = array();

            $old_records = array();



            foreach ($old_recordslist_unique as $record) {

                $user_id = $record['user_id'];



                if (get_userdata($user_id)) {

                    $last_notification_time = strtotime($record['last_notification_time']);



                    // Get user's last login time from usermeta

                    // 						$last_login = get_user_meta($user_id, 'last_login', true);



                    $query_for_modifieddate = $wpdb->prepare(

                        "select modified_at from $jobs_resume where user_id = $user_id"

                    );



                    $last_login =  $wpdb->get_results($query_for_modifieddate);



                    $last_login = $last_login[0]->modified_at;



                    // Convert last login time to timestamp format if it's not already

                    if (!is_numeric($last_login)) {

                        $last_login = strtotime($last_login);
                    }



                    if ($last_login === '' || $last_login === false) {

                        // Last login record not present or invalid, consider it as old

                        $old_records[] = $record;
                    } else {

                        // Compare last login with last_notification_time

                        if ($last_login > $last_notification_time) {

                            // Last login is after last notification time, put in new array

                            $new_records[] = $record;
                        } else {

                            // Last login is not after last notification time, put in different array

                            $old_records[] = $record;
                        }
                    }
                } else {

                    $wpdb->query($wpdb->prepare("DELETE FROM $records_of_notification WHERE user_id = %d", $user_id));
                }
            }



            // $new_records contains records with last login after last notification time or no last login record



            $this->admin_notification_subsciber((array_column($new_records, 'user_id')));



            // $old_records contains records with last login not after last notification time

            $getrenotificationaccounts = $this->remove_latest_subscriber_from_queue($old_records, $renotificationinterval);

            $notification_accounts = [];

            foreach ($getrenotificationaccounts as $notification_account) {

                $notification_accounts[$notification_account['user_id']] = true;
            }





            // 				echo "hola";



            // 				echo '<pre>';

            // 				echo json_encode($notification_accounts, JSON_PRETTY_PRINT);

            // 				echo '</pre>';

            // 				die;

            // 				echo '<pre>';

            // 				echo json_encode($old_records, JSON_PRETTY_PRINT);

            // 				echo '</pre>';





            // 

            // here starts the taking in of the subscibers from main resume records.

            // 



            if (!empty($email_content_result) && $email_content_result[0]->onoff == 1) {



                $interval = 'INTERVAL ' . $email_content_result[0]->checkinterval . ' MONTH';



                // Custom SQL query



                $query = $wpdb->prepare(



                    "SELECT u.ID, u.user_login, u.user_email, r.headline AS job_title,

						CASE

							WHEN um.meta_value IS NOT NULL THEN DATE(um.meta_value)

							ELSE DATE(r.modified_at)

						END AS last_login_or_modified_at,

						MAX(CASE WHEN um2.meta_key = 'first_name' THEN um2.meta_value END) AS first_name,

						MAX(CASE WHEN um2.meta_key = 'last_name' THEN um2.meta_value END) AS last_name

					FROM $users_table u

					JOIN $jobs_resume r ON u.ID = r.user_id

					LEFT JOIN $users_meta_table um ON u.ID = um.user_id AND um.meta_key = 'last_login'

					LEFT JOIN $users_meta_table um2 ON u.ID = um2.user_id

					WHERE r.is_active = 1

					AND r.is_public = 1

					AND (

						(um.meta_value IS NULL AND DATE(r.modified_at) = DATE_SUB(CURRENT_DATE(), $interval))

						OR

						(um.meta_value IS NOT NULL AND DATE(um.meta_value) = DATE_SUB(CURRENT_DATE(), $interval))

					)

					GROUP BY u.ID, u.user_login, u.user_email"

                );



                // echo $query;



                // Execute the query

                $jobs_lists = $wpdb->get_results($query);



                $jobs_lists = array_map(function ($obj) {

                    return (array) $obj;
                }, $jobs_lists);



                $jobs_lists = array_values($jobs_lists);



                foreach ($jobs_lists as $key => $job) {

                    if (isset($notification_accounts[$job['ID']])) {

                        unset($jobs_lists[$key]);
                    }
                }



                // Reset array keys after unsetting items

                $jobs_lists = array_values($jobs_lists);



                // 				echo '<pre>';

                // 				echo json_encode($jobs_lists, JSON_PRETTY_PRINT);

                // 				echo '</pre>';

                //              die;



                if (!empty($jobs_lists)) {



                    foreach ($jobs_lists as $emails) {



                        $to = $emails['user_email'];



                        $cc = $email_content_result[0]->ccemails; // Add CC email address here



                        $subject = $email_content_result[0]->emailsubject;



                        $message = htmlspecialchars_decode(apply_filters('the_content', $email_content_result[0]->emailcontent));



                        $full_name = $emails['first_name'] . " " . $emails['last_name'];

                        $job_title = $emails['job_title'];

                        $first_name = $emails['first_name'];

                        $last_name = $emails['last_name'];



                        $last_login_or_modified_at = $emails['last_login_or_modified_at'];

                        $username = $emails['user_login'];



                        $subject = str_replace(

                            array('[[Full_name]]', '[[Job_title]]', '[[First_name]]', '[[Last_name]]', '[[Email]]', '[[Last_login]]', '[[Username]]'),

                            array($full_name, $job_title, $first_name, $last_name, $to, $last_login_or_modified_at, $username),

                            $subject

                        );



                        $message = str_replace(

                            array('[[Full_name]]', '[[Job_title]]', '[[First_name]]', '[[Last_name]]', '[[Email]]', '[[Last_login]]', '[[Username]]'),

                            array($full_name, $job_title, $first_name, $last_name, $to, $last_login_or_modified_at, $username),

                            $message

                        );



                        //                         echo '<hr>';

                        //                         echo 'Subject: ' . $subject .'<br>';

                        //                         echo 'Body: ' . $message;

                        //                         echo '<hr>';					



                        // 						die;



                        $headers = array(

                            'Content-Type: text/html; charset=UTF-8',

                            'Bcc: ' . $cc,

                        );





                        $sent = wp_mail($to, $subject, $message, $headers);



                        if ($sent) {

                            $user_id = $emails['ID'];

                            $last_login_date = date('Y-m-d');



                            // Check if the record with the same user ID exists

                            $existing_record = $wpdb->get_row(

                                $wpdb->prepare(

                                    "SELECT * FROM $records_of_notification WHERE user_id = %d",

                                    $user_id

                                )

                            );



                            if ($existing_record) {

                                // If a record with the same user ID exists, delete it

                                $wpdb->query(

                                    $wpdb->prepare(

                                        "DELETE FROM $records_of_notification WHERE user_id = %d",

                                        $user_id

                                    )

                                );
                            }



                            // Insert the new record

                            $wpdb->query(

                                $wpdb->prepare(

                                    "INSERT INTO $records_of_notification (user_id, last_notification_time) VALUES (%d, %s)",

                                    $user_id,

                                    $last_login_date

                                )

                            );
                        } else {

                            throw new Exception('Error sending email.');
                        }
                    }
                } else {

                    $msg = 'Table Empty';
                }

                return $msg;
            }

            die;
        } catch (Exception $e) {

            return $e->getMessage();
        }
    }
}







/**

 * Function to handle plugin uninstallation

 * 

 * @since    1.0.0

 * @access   public

 */



function wp_job_board_manager_plugin_uninstall()

{



    global $wpdb;



    $table_name = $wpdb->prefix . CUSTOM_TABLE;

    $wpdb->query("DROP TABLE IF EXISTS $table_name");



    $table_name = $wpdb->prefix . subscriber_table;

    $wpdb->query("DROP TABLE IF EXISTS $table_name");
}



// Register the uninstall hook

register_uninstall_hook(__FILE__, 'wp_job_board_manager_plugin_uninstall');



// Instantiate the class

$wp_job_board_manager = new WP_Job_Board_Manager();
