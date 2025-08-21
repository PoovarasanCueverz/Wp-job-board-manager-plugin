<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'export-logs-functions.php';

class WP_Job_Board_Export_Handler {
    
    public function __construct() {
        add_action('wp_ajax_log_export_activity', array($this, 'handle_export_log'));
        add_action('wp_ajax_nopriv_log_export_activity', array($this, 'handle_export_log'));
    }
    
    /**
     * Handle AJAX request to log export activity
     */
    public function handle_export_log() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'export_log_nonce')) {
            wp_die('Security check failed');
        }
        
        // Check user permissions
        if (!current_user_can('edit_posts')) {
            wp_die('Insufficient permissions');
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
}

// Initialize the handler
new WP_Job_Board_Export_Handler();