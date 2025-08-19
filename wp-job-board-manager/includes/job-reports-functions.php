<?php
// includes/job-reports-functions.php

if (!defined('ABSPATH')) {
    exit;
}

class WPJB_Job_Reports {
    private static $instance = null;
    private $wpdb;
    private $table_prefix;
    
    private function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_prefix = $wpdb->prefix;
    }
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    // Common function to get table names
    private function get_tables() {
        return [
            'resume' => $this->table_prefix.'wpjb_resume',
            'resume_search' => $this->table_prefix.'wpjb_resume_search',
            'users' => $this->table_prefix.'users',
            'tag' => $this->table_prefix.'wpjb_tag',
            'tagged' => $this->table_prefix.'wpjb_tagged',
            'application' => $this->table_prefix.'wpjb_application',
            'job' => $this->table_prefix.'wpjb_job',
            'job_search' => $this->table_prefix.'wpjb_job_search',
            'company' => $this->table_prefix.'wpjb_company'
        ];
    }
    
    ////////////////////////
    // Jobs Filled Reports
    ////////////////////////
    
    public function get_jobs_filled_count($start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clause = "WHERE is_filled = 1";
        $params = array();
        
        if ($start_date && $end_date) {
            $where_clause .= " AND job_modified_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query = "SELECT COUNT(*) FROM {$tables['job']} {$where_clause}";
        
        if (!empty($params)) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_var($query);
    }
    
    public function get_jobs_filled($start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clause = "WHERE j.is_filled = 1";
        $params = array();
        
        if ($start_date && $end_date) {
            $where_clause .= " AND j.job_modified_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query = "
                    SELECT
                        j.id,
                        j.job_title,
                        j.job_city,
                        j.job_country,
                        j.job_created_at,
                        j.job_expires_at,
                        j.job_modified_at as filled_at,
                        j.company_name,
                        j.is_active,
                        j.is_filled,
                        j.is_featured,
                        j.is_approved,
                        j.job_address,
                        (SELECT COUNT(*) FROM {$tables['application']} a WHERE a.job_id = j.id) as applications_count,
                        GROUP_CONCAT(DISTINCT t.title SEPARATOR ', ') as categories,
                        (SELECT GROUP_CONCAT(DISTINCT t2.type)
                        FROM {$tables['tagged']} tt2
                        JOIN {$tables['tag']} t2 ON tt2.tag_id = t2.id
                        WHERE tt2.object_id = j.id AND tt2.object = 'job') as job_types,
                        CASE 
                            WHEN j.job_expires_at < NOW() THEN 'Expired'
                            WHEN j.is_active = 1 THEN 'Active'
                            ELSE 'Inactive'
                        END as display_status
                    FROM {$tables['job']} j
                    LEFT JOIN {$tables['tagged']} tt ON j.id = tt.object_id AND tt.object = 'job'
                    LEFT JOIN {$tables['tag']} t ON tt.tag_id = t.id AND t.type = 'category'
                    {$where_clause}
                    GROUP BY j.id
                    ORDER BY j.job_modified_at DESC
                ";
        
        if (!empty($params)) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    ////////////////////////
    // New Jobs Reports
    ////////////////////////
    
    public function get_new_jobs_count($start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clause = "";
        $params = array();
        
        if ($start_date && $end_date) {
            $where_clause = "WHERE job_created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query = "SELECT COUNT(*) FROM {$tables['job']} {$where_clause}";
        
        if (!empty($params)) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_var($query);
    }
    
    public function get_new_jobs($start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clause = "";
        $params = array();
        
        if ($start_date && $end_date) {
            $where_clause = "WHERE j.job_created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query = "
            SELECT
                j.id,
                j.job_title,
                j.job_city,
                j.job_country,
                j.job_created_at,
                j.job_expires_at,
                j.job_modified_at,
                j.company_name,
                j.is_active,
                j.is_filled,
                j.is_featured,
                j.is_approved,
                j.job_address,
                GROUP_CONCAT(DISTINCT t.title SEPARATOR ', ') as categories,
                (SELECT GROUP_CONCAT(DISTINCT t2.type)
                 FROM {$tables['tagged']} tt2
                 JOIN {$tables['tag']} t2 ON tt2.tag_id = t2.id
                 WHERE tt2.object_id = j.id AND tt2.object = 'job') as job_types
            FROM {$tables['job']} j
            LEFT JOIN {$tables['tagged']} tt ON j.id = tt.object_id AND tt.object = 'job'
            LEFT JOIN {$tables['tag']} t ON tt.tag_id = t.id AND t.type = 'category'
            {$where_clause}
            GROUP BY j.id
            ORDER BY j.job_created_at DESC
        ";
        
        if (!empty($params)) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    ////////////////////////
    // Employers Reports
    ////////////////////////
    
    public function get_employers_count($start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clause = "";
        $params = array();
        
        if ($start_date && $end_date) {
            $where_clause = "WHERE u.user_registered BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query = "SELECT COUNT(*) FROM {$tables['company']} c LEFT JOIN {$tables['users']} u ON c.user_id = u.ID {$where_clause}";
        
        if (!empty($params)) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_var($query);
    }
    
    public function get_employers($start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clause = "";
        $params = array();
        
        if ($start_date && $end_date) {
            $where_clause = "WHERE u.user_registered BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query = "
            SELECT
                c.id,
                c.company_name,
                c.is_verified,
                c.is_active,
                u.display_name AS representative,
                u.user_email AS representative_mail,
                u.user_registered AS registered_at,
                COUNT(DISTINCT CASE WHEN j.is_active = 1 THEN j.id END) AS active_jobs,
                COUNT(DISTINCT j.id) AS total_jobs,
                CASE
                    WHEN c.is_verified = 1 THEN 'Verified'
                    WHEN COUNT(DISTINCT j.id) > 0 THEN 'Active'
                    ELSE 'Inactive'
                END AS status
            FROM {$tables['company']} c
            LEFT JOIN {$tables['users']} u ON c.user_id = u.ID
            LEFT JOIN {$tables['job']} j ON c.id = j.employer_id
            {$where_clause}
            GROUP BY c.id
            ORDER BY u.user_registered DESC
        ";
        
        if (!empty($params)) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_results($query, ARRAY_A);
    }

    public function get_top_filled_jobs($limit = 5) {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT
                j.id,
                j.job_title,
                j.company_name,
                j.job_modified_at as filled_at
            FROM {$tables['job']} j
            WHERE j.is_filled = 1
            ORDER BY j.job_modified_at DESC
            LIMIT %d
        ", $limit);
    
        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_top_new_jobs($limit = 5) {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT
                j.id,
                j.job_title,
                j.company_name,
                j.job_created_at
            FROM {$tables['job']} j
            ORDER BY j.job_created_at DESC
            LIMIT %d
        ", $limit);
    
        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_top_employers($limit = 5) {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT
                c.id,
                c.company_name,
                u.display_name AS representative,
                u.user_registered AS registered_at
            FROM {$tables['company']} c
            LEFT JOIN {$tables['users']} u ON c.user_id = u.ID
            ORDER BY u.user_registered DESC
            LIMIT %d
        ", $limit);
    
        return $this->wpdb->get_results($query, ARRAY_A);
    }
}

// Global functions for easy access
function get_jobs_filled_count($start_date = null, $end_date = null) {
    return WPJB_Job_Reports::get_instance()->get_jobs_filled_count($start_date, $end_date);
}

function get_jobs_filled($start_date = null, $end_date = null) {
    return WPJB_Job_Reports::get_instance()->get_jobs_filled($start_date, $end_date);
}

function get_new_jobs_count($start_date = null, $end_date = null) {
    return WPJB_Job_Reports::get_instance()->get_new_jobs_count($start_date, $end_date);
}

function get_new_jobs($start_date = null, $end_date = null) {
    return WPJB_Job_Reports::get_instance()->get_new_jobs($start_date, $end_date);
}

function get_employers_count($start_date = null, $end_date = null) {
    return WPJB_Job_Reports::get_instance()->get_employers_count($start_date, $end_date);
}

function get_all_employers_list($start_date = null, $end_date = null) {
    return WPJB_Job_Reports::get_instance()->get_employers($start_date, $end_date);
}

function get_top_filled_jobs($limit = 5) {
    return WPJB_Job_Reports::get_instance()->get_top_filled_jobs($limit);
}

function get_top_new_jobs($limit = 5) {
    return WPJB_Job_Reports::get_instance()->get_top_new_jobs($limit);
}

function get_top_employers($limit = 5) {
    return WPJB_Job_Reports::get_instance()->get_top_employers($limit);
}