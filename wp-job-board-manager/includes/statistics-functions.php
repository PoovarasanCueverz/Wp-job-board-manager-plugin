<?php
// includes/statistics-functions.php

if (!defined('ABSPATH')) {
    exit;
}

class WPJB_Statistics {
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
            'usermeta' => $this->table_prefix.'usermeta',
            'tag' => $this->table_prefix.'wpjb_tag',
            'tagged' => $this->table_prefix.'wpjb_tagged',
            'application' => $this->table_prefix.'wpjb_application',
            'job' => $this->table_prefix.'wpjb_job',
            'job_search' => $this->table_prefix.'wpjb_job_search',
            'company' => $this->table_prefix.'wpjb_company',
            'meta_value' => $this->table_prefix.'wpjb_meta_value',
            'job_meta' => $this->table_prefix.'wpjb_meta'
        ];
    }
    
    ////////////////////////
    // Candidate by Location
    ////////////////////////
    
    public function get_top_job_locations($limit = 5) {
        $tables = $this->get_tables();

        $query = $this->wpdb->prepare("
                SELECT mv.value AS job_city, COUNT(DISTINCT a.id) AS total
                FROM {$tables['application']} a
                JOIN {$tables['job']} j ON a.job_id = j.id
                JOIN {$tables['users']} u ON a.user_id = u.id
                JOIN {$tables['usermeta']} um ON u.ID = um.user_id AND um.meta_key = %s
                LEFT JOIN {$tables['meta_value']} mv ON mv.object_id = j.id AND mv.meta_id = 102
                LEFT JOIN {$tables['resume']} r ON a.user_id = r.user_id
                LEFT JOIN {$tables['resume_search']} rs ON r.id = rs.resume_id
                WHERE mv.value IS NOT NULL
                AND mv.value != ''
                AND rs.fullname IS NOT NULL AND rs.fullname != ''
                AND um.meta_value LIKE %s
                AND r.id IS NOT NULL
                GROUP BY mv.value
                ORDER BY total DESC
                LIMIT %d
            ", $this->table_prefix . 'capabilities', '%subscriber%', $limit);

        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_top_job_locations_total() {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT COUNT(DISTINCT a.id) as total 
            FROM {$tables['application']} a
            JOIN {$tables['job']} j ON a.job_id = j.id
            JOIN {$tables['users']} u ON a.user_id = u.id
            JOIN {$tables['usermeta']} um ON u.ID = um.user_id AND um.meta_key = %s
            WHERE j.job_city IS NOT NULL 
            AND um.meta_value LIKE %s
        ", $this->table_prefix . 'capabilities', '%subscriber%');
    
        return $this->wpdb->get_var($query);
    }
    
    public function get_candidates_by_job_location($location = null, $start_date = null, $end_date = null) {
        $tables = $this->get_tables();

        $meta_id = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT id FROM {$tables['job_meta']} WHERE name = %s AND meta_object = %s",
                'job_address_city', 
                'job'      
            )
        );
        
        $where_clauses = [
            "mv.value IS NOT NULL",
            "mv.value != ''",
            "um.meta_value LIKE %s",
            "rs.fullname IS NOT NULL AND rs.fullname != ''"
        ];
        
        $params = ['%subscriber%'];
        
        if ($location) {
            $location = urldecode($location);
            $decoded_location = stripslashes($location);
            $where_clauses[] = "mv.value = %s";
            $params[] = $decoded_location;
        }
        
        // Add date filtering
        if ($start_date && $end_date) {
            $where_clauses[] = "j.job_created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $where_clause = "WHERE " . implode(' AND ', $where_clauses);
        
        $query = "
            SELECT 
                mv.value AS job_city,
                js.title as job_title,
                j.job_created_at,
                r.id as resume_id,
                rs.fullname,
                r.phone,
                r.headline,
                u.user_email
            FROM {$tables['application']} a
            JOIN {$tables['job']} j ON a.job_id = j.id
            JOIN {$tables['job_search']} js ON j.id = js.job_id
            JOIN {$tables['users']} u ON a.user_id = u.id
            JOIN {$tables['usermeta']} um ON u.ID = um.user_id AND um.meta_key = %s
            LEFT JOIN {$tables['resume']} r ON a.user_id = r.user_id
            LEFT JOIN {$tables['resume_search']} rs ON r.id = rs.resume_id
            LEFT JOIN {$tables['meta_value']} mv ON mv.object_id = j.id AND mv.meta_id = $meta_id
            {$where_clause}
            ORDER BY j.job_city, js.title, rs.fullname
        ";
        
        array_unshift($params, $this->table_prefix . 'capabilities');
        return $this->wpdb->get_results($this->wpdb->prepare($query, $params), ARRAY_A);
    }
    
    public function get_candidates_count_by_job_location($location = null) {
        $tables = $this->get_tables();
        
        $where_clauses = [
            "j.job_city IS NOT NULL",
            "j.job_city != ''",
            "um.meta_value LIKE %s"
        ];
        
        $params = ['%subscriber%'];
        
        if ($location) {
            // Decode the URL-encoded location first
            $location = urldecode($location);
            $decoded_location = stripslashes($location);
            // Use LIKE with proper escaping for special characters
            $where_clauses[] = "j.job_city LIKE %s";
            $params[] = $this->wpdb->esc_like($decoded_location);
        }
        
        $where_clause = "WHERE " . implode(' AND ', $where_clauses);
        
        $query = "
            SELECT COUNT(DISTINCT a.id) as total
            FROM {$tables['application']} a
            JOIN {$tables['job']} j ON a.job_id = j.id
            JOIN {$tables['users']} u ON a.user_id = u.id
            JOIN {$tables['usermeta']} um ON u.ID = um.user_id AND um.meta_key = %s
            {$where_clause}
        ";
        
        // Add capabilities meta key as first parameter
        array_unshift($params, $this->table_prefix . 'capabilities');
        
        return $this->wpdb->get_var($this->wpdb->prepare($query, $params));
    }
    
    //////////////////////////////
    // Candidate by Job Category
    //////////////////////////////
    
    public function get_top_candidate_categories($limit = 5) {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT t.id, t.title AS category, COUNT(*) AS total
            FROM {$tables['tagged']} tt
            JOIN {$tables['tag']} t ON tt.tag_id = t.id
            WHERE tt.object = 'resume' AND t.type = 'category'
            GROUP BY t.id, t.title
            ORDER BY total DESC
            LIMIT %d
        ", $limit);

        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_top_candidate_categories_total() {
        $tables = $this->get_tables();
        
        $query = "
            SELECT COUNT(DISTINCT r.id) as overall_total
            FROM {$tables['resume']} r
            JOIN {$tables['tagged']} tt ON r.id = tt.object_id
            JOIN {$tables['tag']} t ON tt.tag_id = t.id
            WHERE tt.object = 'resume' 
            AND t.type = 'category'
        ";

        return $this->wpdb->get_var($query);
    }
    
    public function get_candidates_by_category($category_id = null, $start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clauses = [
            "tt.object = 'resume'",
            "t.type = 'category'"
        ];
        
        $params = [];
        
        if ($category_id) {
            $where_clauses[] = "t.id = %d";
            $params[] = $category_id;
        }
        
        // Add date filtering
        if ($start_date && $end_date) {
            $where_clauses[] = "r.created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $where_clause = "WHERE " . implode(' AND ', $where_clauses);
        
        $query = "
            SELECT 
                r.id as resume_id,
                t.title AS category,
                r.candidate_location,
                rs.fullname, 
                r.phone, 
                r.created_at,
                r.headline, 
                u.user_email
            FROM {$tables['resume']} r
            LEFT JOIN {$tables['resume_search']} rs ON r.id = rs.resume_id
            LEFT JOIN {$tables['users']} u ON r.user_id = u.id
            JOIN {$tables['tagged']} tt ON r.id = tt.object_id
            JOIN {$tables['tag']} t ON tt.tag_id = t.id
            {$where_clause}
            ORDER BY " . ($category_id ? "r.id DESC" : "t.title ASC, r.id DESC");
        
        if ($params) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    
    ////////////////////////////
    // Candidate by Desired Job
    ////////////////////////////
    
    public function get_top_desired_jobs($limit = 5) {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT js.job_id, js.title AS job_title, COUNT(a.id) AS total_applications
            FROM {$tables['application']} AS a
            JOIN {$tables['job']} AS j ON a.job_id = j.id
            JOIN {$tables['job_search']} AS js ON j.id = js.job_id
            GROUP BY js.job_id, js.title
            ORDER BY total_applications DESC
            LIMIT %d
        ", $limit);

        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_total_applications_in_top_jobs() {
        $tables = $this->get_tables();
        
        $query = "
            SELECT SUM(total_applications) AS overall_total FROM (
                SELECT COUNT(a.id) AS total_applications
                FROM {$tables['application']} AS a
                JOIN {$tables['job']} AS j ON a.job_id = j.id
                JOIN {$tables['job_search']} AS js ON j.id = js.job_id
                GROUP BY js.title
                ORDER BY total_applications DESC
            ) as subquery
        ";

        return $this->wpdb->get_var($query);
    }
    
    public function get_applicants_by_job_title($job_id = null, $start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clauses = [];
        $params = [];
        
        if ($job_id) {
            $where_clauses[] = "a.job_id = %d";
            $params[] = $job_id;
        }
        
        // Add date filtering
        if ($start_date && $end_date) {
            $where_clauses[] = "j.job_created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $where_clause = $where_clauses ? "WHERE " . implode(' AND ', $where_clauses) : "";
        
        $query = "
            SELECT 
                j.job_title,
                a.applicant_name,
                j.job_created_at as created_date,
                a.email,
                j.company_name,
                j.company_email
            FROM {$tables['application']} AS a
            INNER JOIN {$tables['job']} AS j ON a.job_id = j.id
            {$where_clause}
            ORDER BY j.job_created_at DESC
        ";
        
        if ($params) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    
    //////////////////////////
    // Employer by Category
    //////////////////////////
    
    public function get_top_employers_by_category($limit = 5) {
        $tables = $this->get_tables();
        
        $query = $this->wpdb->prepare("
            SELECT 
                c.id as company_id,
                c.company_name, 
                t.id as category_id,
                t.title AS category,
                COUNT(DISTINCT j.id) AS total_jobs
            FROM {$tables['company']} c
            JOIN {$tables['job']} j ON c.id = j.employer_id
            JOIN {$tables['tagged']} tt ON j.id = tt.object_id AND tt.object = 'job'
            JOIN {$tables['tag']} t ON tt.tag_id = t.id AND t.type = 'category'
            WHERE j.is_active = 1
            GROUP BY c.id, t.id
            ORDER BY c.company_name ASC, total_jobs DESC
            LIMIT %d
        ", $limit);

        return $this->wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_top_categories_total_jobs() {
        $tables = $this->get_tables();
        
        // Prepare the serialized capability value we're looking for
        $capability_value = serialize(['employer' => true]);
        
        $query = $this->wpdb->prepare("
            SELECT COUNT(DISTINCT user_id) AS total_employers
            FROM {$tables['usermeta']}
            WHERE meta_key = %s
            AND meta_value = %s
        ", $this->table_prefix . 'capabilities', $capability_value);

        return $this->wpdb->get_var($query);
    }
    
    public function get_employers_by_category($category_id = null, $company_id = null, $start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clauses = ["j.is_active = 1"];
        $params = [];
        
        if ($category_id) {
            $where_clauses[] = "t.id = %d";
            $params[] = $category_id;
        }
        
        if ($company_id) {
            $where_clauses[] = "c.id = %d";
            $params[] = $company_id;
        }
        
        // Add date filtering
        if ($start_date && $end_date) {
            $where_clauses[] = "j.job_created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $where_clause = "WHERE " . implode(' AND ', $where_clauses);
        
        // Get the list of employers with their job counts
        $query = "
            SELECT 
                c.id as company_id,
                c.company_name, 
                t.id as category_id,
                t.title AS category,
                COUNT(DISTINCT j.id) AS total_jobs,
                GROUP_CONCAT(DISTINCT j.id) as job_ids
            FROM {$tables['company']} c
            JOIN {$tables['job']} j ON c.id = j.employer_id
            JOIN {$tables['tagged']} tt ON j.id = tt.object_id AND tt.object = 'job'
            JOIN {$tables['tag']} t ON tt.tag_id = t.id AND t.type = 'category'
            {$where_clause}
            GROUP BY c.id, t.id
            ORDER BY c.company_name ASC, t.title ASC
        ";
        
        if ($params) {
            $query = $this->wpdb->prepare($query, $params);
        }
        
        $employers = $this->wpdb->get_results($query, ARRAY_A);
        
        // Calculate total jobs
        $total_jobs = 0;
        foreach ($employers as $employer) {
            $total_jobs += $employer['total_jobs'];
        }
        
        return [
            'employers' => $employers,
            'total_jobs' => $total_jobs
        ];
    }
    
    public function get_jobs_by_company_and_category($company_id, $category_id, $start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        
        $where_clauses = [
            "j.employer_id = %d",
            "t.id = %d"
        ];
        
        $params = [$company_id, $category_id];
        
        // Add date filtering
        if ($start_date && $end_date) {
            $where_clauses[] = "j.job_created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $where_clause = "WHERE " . implode(' AND ', $where_clauses);
        
        $query = $this->wpdb->prepare("
        SELECT 
            j.id as job_id,
            js.title as job_title,
            j.job_created_at as created_date,
            j.is_active,
            j.is_approved,
            j.job_expires_at as expires_at,
            j.is_filled,
            j.is_featured,
            j.company_name,
            CASE 
                WHEN j.job_expires_at < UTC_TIMESTAMP() THEN 'expired'
                ELSE 'active'
            END as calculated_status
        FROM {$tables['job']} j
        JOIN {$tables['job_search']} js ON j.id = js.job_id
        JOIN {$tables['tagged']} tt ON j.id = tt.object_id AND tt.object = 'job'
        JOIN {$tables['tag']} t ON tt.tag_id = t.id AND t.type = 'category'
        {$where_clause}
        ORDER BY j.job_created_at DESC
    ", $params);
        
        return $this->wpdb->get_results($query, ARRAY_A);
    }

    ////////////////////////////
    // Job Seeker Accounts
    ////////////////////////////

    public function get_job_seeker_accounts($limit = null, $start_date = null, $end_date = null) {
        $tables = $this->get_tables();
        global $wpdb;
    
        $where_clauses = ["r.is_active = 1"];
        $params = [];
    
        // Add date filtering
        if ($start_date && $end_date) {
            $where_clauses[] = "r.created_at BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
    
        $where_clause = "WHERE " . implode(' AND ', $where_clauses);
    
        $base_query = "
            SELECT
                r.id,
                r.user_id,
                r.candidate_slug,
                r.created_at,
                rs.fullname,
                rs.location,
                rs.details,
                r.phone,
                r.is_public,
                r.is_active,
                u.user_email
            FROM {$tables['resume']} AS r
            JOIN {$tables['resume_search']} AS rs ON r.id = rs.resume_id
            JOIN {$tables['users']} AS u ON r.user_id = u.ID
            {$where_clause}
            ORDER BY r.created_at DESC
        ";
    
        if ($limit !== null && $limit > 0) {
            $query = $wpdb->prepare($base_query . " LIMIT %d", array_merge($params, [$limit]));
        } else {
            $query = $wpdb->prepare($base_query, $params);
        }
    
        $results = $wpdb->get_results($query, ARRAY_A);
    
        if ($wpdb->last_error) {
            error_log("WordPress Database Error: " . $wpdb->last_error);
            return array();
        }
    
        return $results;
    }
}

// Global functions for backward compatibility
function get_top_locations() {
    return WPJB_Statistics::get_instance()->get_top_job_locations();
}

function get_top_locations_total() {
    return WPJB_Statistics::get_instance()->get_top_job_locations_total();
}

function get_candidates_by_location($location = null) {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_candidates_by_job_location($location, $start_date, $end_date);
}

function get_all_candidates() {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_candidates_by_job_location(null, $start_date, $end_date);
}

function get_top_candidate_categories() {
    return WPJB_Statistics::get_instance()->get_top_candidate_categories();
}

function get_top_candidate_categories_total() {
    return WPJB_Statistics::get_instance()->get_top_candidate_categories_total();
}

function get_candidates_by_category($category_id) {
    return WPJB_Statistics::get_instance()->get_candidates_by_category($category_id);
}

function get_all_candidates_by_catagory() {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_candidates_by_category(null, $start_date, $end_date);
}

function get_top_desired_jobs() {
    return WPJB_Statistics::get_instance()->get_top_desired_jobs();
}

function get_job_seeker_accounts($limit = null, $start_date = null, $end_date = null) {
    return WPJB_Statistics::get_instance()->get_job_seeker_accounts($limit, $start_date, $end_date);
}

function get_total_applications_in_top_jobs() {
    return WPJB_Statistics::get_instance()->get_total_applications_in_top_jobs();
}

function get_applicants_by_job_title($job_id) {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_applicants_by_job_title($job_id, $start_date, $end_date);
}

function get_all_applicants() {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_applicants_by_job_title(null, $start_date, $end_date);
}
function get_top_employers_by_category() {
    return WPJB_Statistics::get_instance()->get_top_employers_by_category();
}

function get_top_categories_total_jobs() {
    return WPJB_Statistics::get_instance()->get_top_categories_total_jobs();
}

function get_employers_by_category($category_id = null, $company_id = null) {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_employers_by_category($category_id, $company_id, $start_date, $end_date);
}

function get_all_employers() {
    return WPJB_Statistics::get_instance()->get_employers_by_category();
}

function get_jobs_by_company_and_category($company_id, $category_id) {
    global $start_date, $end_date;
    return WPJB_Statistics::get_instance()->get_jobs_by_company_and_category($company_id, $category_id, $start_date, $end_date);
}