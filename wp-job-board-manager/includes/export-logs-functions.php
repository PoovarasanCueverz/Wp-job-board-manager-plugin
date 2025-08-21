<?php
if (!defined('ABSPATH')) {
    exit;
}

class WP_Job_Board_Export_Logs {
    private static $instance = null;
    private $table_name;
    
    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'wpjb_activity_logs';
    }
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Create export logs table
     */
    public function create_export_logs_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            user_name varchar(255) NOT NULL,
            export_type varchar(50) NOT NULL,
            report_type varchar(255) NOT NULL,
            date_range varchar(255) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Log export activity
     */
    public function log_export_activity($export_type, $report_type, $date_range = null) {
        global $wpdb;
        
        $current_user = wp_get_current_user();
        
        if (!$current_user->ID) {
            return false;
        }
        
        $result = $wpdb->insert(
            $this->table_name,
            array(
                'user_id' => $current_user->ID,
                'user_name' => $current_user->display_name ? $current_user->display_name : $current_user->user_login,
                'export_type' => sanitize_text_field($export_type),
                'report_type' => sanitize_text_field($report_type),
                'date_range' => $date_range ? sanitize_text_field($date_range) : null,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s')
        );
        
        return $result !== false;
    }
    
    /**
     * Get export logs with pagination
     */
    public function get_export_logs($limit = 20, $offset = 0, $search = '') {
        global $wpdb;
        
        $where_clause = '';
        $params = array();
        
        if (!empty($search)) {
            $where_clause = "WHERE user_name LIKE %s OR export_type LIKE %s OR report_type LIKE %s";
            $search_term = '%' . $wpdb->esc_like($search) . '%';
            $params = array($search_term, $search_term, $search_term);
        }
        
        $query = "SELECT * FROM {$this->table_name} {$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;
        
        $prepared_query = $wpdb->prepare($query, $params);
        
        return $wpdb->get_results($prepared_query, ARRAY_A);
    }
    
    /**
     * Get total count of export logs
     */
    public function get_export_logs_count($search = '') {
        global $wpdb;
        
        $where_clause = '';
        $params = array();
        
        if (!empty($search)) {
            $where_clause = "WHERE user_name LIKE %s OR export_type LIKE %s OR report_type LIKE %s";
            $search_term = '%' . $wpdb->esc_like($search) . '%';
            $params = array($search_term, $search_term, $search_term);
        }
        
        $query = "SELECT COUNT(*) FROM {$this->table_name} {$where_clause}";
        
        if (!empty($params)) {
            $prepared_query = $wpdb->prepare($query, $params);
        } else {
            $prepared_query = $query;
        }
        
        return $wpdb->get_var($prepared_query);
    }
    
    /**
     * Get export statistics
     */
    public function get_export_statistics() {
        global $wpdb;
        
        $stats = array();
        
        // Total exports
        $stats['total_exports'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
        
        // Exports by type
        $stats['pdf_exports'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE export_type = 'PDF'");
        $stats['excel_exports'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE export_type = 'Excel'");
        
        // Today's exports
        $stats['today_exports'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE DATE(created_at) = %s",
            current_time('Y-m-d')
        ));
        
        // This month's exports
        $stats['month_exports'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE MONTH(created_at) = %d AND YEAR(created_at) = %d",
            current_time('n'),
            current_time('Y')
        ));
        
        return $stats;
    }
}

// Global function for easy access
function wp_job_board_log_export($export_type, $report_type, $date_range = null) {
    return WP_Job_Board_Export_Logs::get_instance()->log_export_activity($export_type, $report_type, $date_range);
}