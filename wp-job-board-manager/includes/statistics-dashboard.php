<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'statistics-functions.php';

function wp_job_board_statistics_dashboard_page() {
    $candidate_by_job_location = get_top_locations();
    $total_count_of_candidates_job_locations = count(get_all_candidates());
    $candidate_by_job_category = get_top_candidate_categories();
    $total_count_of_candidate_by_job_category = get_top_candidate_categories_total();
    $candidate_by_desired_job = get_top_desired_jobs();
    $total_count_of_candidate_by_desired_job = get_total_applications_in_top_jobs();
    $employer_by_category = get_top_employers_by_category();
    $total_count_of_employer_by_category = get_top_categories_total_jobs();
    $job_top_seeker_accounts = get_job_seeker_accounts(5);
    $job_all_seeker_accounts = get_job_seeker_accounts(null);
    $current_language = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'default';
    $page_title = ($current_language == 'fr') ? "Statistiques" : 'Statistics';
    $employer_txt = ($current_language == 'fr') ? "Employeur" : "Employers";
    $candidate_txt = ($current_language == 'fr') ? "Candidat" : "Candidate";
    $category_txt = ($current_language == 'fr') ? "Catégorie" : "Category";
    $location_txt = ($current_language == 'fr') ? "Emplacement d'emploi" : "Job Locations";
    $job_category_txt = ($current_language == 'fr') ? "Catégorie d'emploi" : "Category";
    $desired_job_txt = ($current_language == 'fr') ? "Emploi souhaité" : "Desired Jobs";
    $by_txt = ($current_language == 'fr') ? "par" : "by";
    $type_txt = ($current_language == 'fr') ? "Taper" : "Count";
    $view_report_txt = ($current_language == 'fr') ? "Afficher le rapport" : "View Report";
    $select_txt = ($current_language == 'fr') ? "Sélectionner" : "Select";
    $job_txt = ($current_language == 'fr') ? "Emploi" : "Job";
    $name_txt = ($current_language == 'fr') ? "Nom" : "Name";
    $job_title_txt = ($current_language == 'fr') ? "Titre d'emploi" : "Job Title";
    $status_txt = ($current_language == 'fr') ? "Statut" : "Status";
    $jobSeekerAccounts_txt = ($current_language == 'fr') ? "Comptes chercheurs" : "Job Seeker Accounts";
    
    // Base report URL parameters
    $base_report_params = array(
        'page' => 'statistics-dashboard',
        'action' => 'view-reports'
    );
    
    // URLs for each statistics box
    $employer_report_url = add_query_arg(array_merge($base_report_params, array('type' => 'employer-by-category')), admin_url('admin.php'));
    $location_report_url = add_query_arg(array_merge($base_report_params, array(
        'type' => 'candidate-by-location'
    )), admin_url('admin.php'));
    $category_report_url = add_query_arg(array_merge($base_report_params, array('type' => 'candidate-by-job-category')), admin_url('admin.php'));
    $job_seeker_accounts_url = add_query_arg(array_merge($base_report_params, array('type' => 'job-seeker-accounts')), admin_url('admin.php'));
    $desired_job_report_url = add_query_arg(array_merge($base_report_params, array('type' => 'candidate-by-desired-job')), admin_url('admin.php'));
    
    $report_url = add_query_arg($base_report_params, admin_url('admin.php'));
    $report_type = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'N/A';
    $type_filter = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
    $location_filter = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : '';

    // Fetch candidates based on the type and location filters
    if ($type_filter == 'candidate-by-location') {
        if ($location_filter) {
            $candidates = get_candidates_by_location($location_filter);
        } else {
            $candidates = get_all_candidates();
        }
    }

    $employer_category_filter = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

    // Fetch employers based on the type and category filters
    if ($type_filter == 'employer-by-category') {
        if ($employer_category_filter) {
            $employers = get_employers_by_category($employer_category_filter);
        } else {
            $employers = get_all_employers();
        }
    }

    $candidates_category_filter = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

    // Fetch candidates based on the category filter or all candidates
    if ($type_filter == 'candidate-by-job-category') {
        if ($candidates_category_filter) {
            $candidates_catagories = get_candidates_by_category($candidates_category_filter);
        } else {
            $candidates_catagories = get_all_candidates_by_catagory();
        }
    }

    $job_id_filter = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;

    // Fetch applicants based on the job ID filter or all applicants
    if ($type_filter == 'job-seeker-accounts') {
        $job_all_seeker_accounts = get_job_seeker_accounts(null);
    }
    // Date filter parameters
    $start_date = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : null;
    $end_date = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : null;
    $date_range = isset($_GET['date_range']) ? sanitize_text_field($_GET['date_range']) : 'custom';

    // Handle preset date ranges
    if ($date_range && $date_range !== 'custom') {
        $now = current_time('timestamp');
        switch ($date_range) {
            case 'today':
                $start_date = date('Y-m-d 00:00:00', $now);
                $end_date = date('Y-m-d 23:59:59', $now);
                break;
            case 'yesterday':
                $start_date = date('Y-m-d 00:00:00', strtotime('-1 day', $now));
                $end_date = date('Y-m-d 23:59:59', strtotime('-1 day', $now));
                break;
            case 'last7':
                $start_date = date('Y-m-d 00:00:00', strtotime('-6 days', $now));
                $end_date = date('Y-m-d 23:59:59', $now);
                break;
            case 'last30':
                $start_date = date('Y-m-d 00:00:00', strtotime('-29 days', $now));
                $end_date = date('Y-m-d 23:59:59', $now);
                break;
            case 'lastmonth':
                $start_date = date('Y-m-01 00:00:00', strtotime('-1 month', $now));
                $end_date = date('Y-m-t 23:59:59', strtotime('-1 month', $now));
                break;
            case 'thismonth':
                $start_date = date('Y-m-01 00:00:00', $now);
                $end_date = date('Y-m-d 23:59:59', $now);
                break;
            case 'ytd':
                $start_date = date('Y-01-01 00:00:00', $now);
                $end_date = date('Y-m-d 23:59:59', $now);
                break;
        }
    }

    ?>
    <div class="wrap" id="statistics-dashboard">
        <h1><?php _e($page_title, 'wp-job-board-manager'); ?></h1>
        
        
        <div class="pt-3 root_stat_boxs" style="display: flex; flex-wrap: wrap; gap: 20px;">
            <div class="root_stat_box m-0" style="flex: 1 1 200px; min-width: 220px;">
            <a href="<?php echo esc_url($employer_report_url); ?>" class="statistics-box-link">
                <div class="statistics-box">
                <div class="statistics-box-inr" style="text-align: center;">
                    <h6><?php echo esc_html($total_count_of_employer_by_category); ?></h6>
                    <h3>
                    <span><?php _e($employer_txt . ' ' . $by_txt, 'wp-job-board-manager'); ?> </span>
                    <?php _e($category_txt, 'wp-job-board-manager'); ?>
                    </h3>
                </div>
                </div>
            </a>
            </div>
            <div class="root_stat_box m-0" style="flex: 1 1 200px; min-width: 220px;">
            <a href="<?php echo esc_url($location_report_url); ?>" class="statistics-box-link">
                <div class="statistics-box candidate-location">
                <div class="statistics-box-inr" style="text-align: center;">
                    <h6><?php echo esc_html($total_count_of_candidates_job_locations); ?></h6>
                    <h3>
                    <span><?php _e($candidate_txt . ' ' . $by_txt, 'wp-job-board-manager'); ?> </span>
                    <?php _e($location_txt, 'wp-job-board-manager'); ?>
                    </h3>
                </div>
                </div>
            </a>
            </div>
            <div class="root_stat_box m-0" style="flex: 1 1 200px; min-width: 220px;">
            <a href="<?php echo esc_url($category_report_url); ?>" class="statistics-box-link">
                <div class="statistics-box candidate-category">
                <div class="statistics-box-inr" style="text-align: center;">
                    <h6><?php echo esc_html($total_count_of_candidate_by_job_category); ?></h6>
                    <h3>
                    <span><?php _e($candidate_txt . ' ' . $by_txt, 'wp-job-board-manager'); ?> </span>
                    <?php _e($category_txt, 'wp-job-board-manager'); ?>
                    </h3>
                </div>
                </div>
            </a>
            </div>
            <div class="root_stat_box m-0" style="flex: 1 1 200px; min-width: 220px;">
            <a href="<?php echo esc_url($job_seeker_accounts_url); ?>" class="statistics-box-link">
                <div class="statistics-box job-seeker-accounts">
                <div class="statistics-box-inr" style="text-align: center;">
                    <h6><?php echo count($job_all_seeker_accounts); ?></h6>
                    <h3>
                    <span><?php echo ($current_language == 'fr') ? 'Comptes' : 'Job Seeker'; ?> </span>
                    <?php echo ($current_language == 'fr') ? 'chercheurs' : 'Accounts'; ?>
                    </h3>
                </div>
                </div>
            </a>
            </div>
            <div class="root_stat_box m-0" style="flex: 1 1 200px; min-width: 220px;">
            <a href="<?php echo esc_url($desired_job_report_url); ?>" class="statistics-box-link">
                <div class="statistics-box candidate-desired-job">
                <div class="statistics-box-inr" style="text-align: center;">
                    <h6><?php echo esc_html($total_count_of_candidate_by_desired_job); ?></h6>
                    <h3>
                    <span><?php _e($candidate_txt . ' ' . $by_txt, 'wp-job-board-manager'); ?> </span>
                    <?php _e($desired_job_txt, 'wp-job-board-manager'); ?>
                    </h3>
                </div>
                </div>
            </a>
            </div>
        </div>
        
        <?php if($report_type=='view-reports'){ ?>
            <?php if ($type_filter == 'employer-by-category') { 
                global $wpdb; 
                
                $company_id = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;
                $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
                
                // Display date filter form
                display_stat_date_filter_form('employer-by-category');
                
                if ($company_id && $category_id) {
                    $company = $wpdb->get_row($wpdb->prepare(
                        "SELECT company_name FROM {$wpdb->prefix}wpjb_company WHERE id = %d", 
                        $company_id
                    ), ARRAY_A);
                    
                    $category = $wpdb->get_row($wpdb->prepare(
                        "SELECT title FROM {$wpdb->prefix}wpjb_tag WHERE id = %d", 
                        $category_id
                    ), ARRAY_A);
                    
                    $jobs = WPJB_Statistics::get_instance()->get_jobs_by_company_and_category($company_id, $category_id, $start_date, $end_date);
                    ?>
                    <div class="mt-2">
                        <h2><?php echo esc_html($company['company_name'] . ' - ' . $category['title']); ?></h2>
                        <input type="hidden" value="<?php echo esc_html($company['company_name'] . ' - ' . $category['title']); ?>" id="report_title">
                        <p class="job-count"><?php echo count($jobs) . ' ' . __('jobs found', 'wp-job-board-manager'); ?></p>
                        
                        <table id="jobDetailsTable" class="details-report-table statistics-report-table display responsive">
                            <thead>
                                <tr>
                                <th><?php echo ($current_language == 'fr') ? 'Identifiant' : __('ID', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Titre de l\'emploi' : __('Job Title', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Date de création' : __('Created Date', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Statut' : __('Status', 'wp-job-board-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (!empty($jobs)) {
                                    $counter = 1;
                                    foreach ($jobs as $job) {
                                        echo '<tr>';
                                        echo '<td>'. $counter++ .'</td>';
                                        echo '<td>' . esc_html($job['job_title']) . '</td>';
                                        echo '<td>' . (!empty($job['created_date']) ? date('Y-m-d', strtotime($job['created_date'])) : 'N/A') . '</td>';
                                        echo '<td>' . ($job['calculated_status'] == 'active' ? __('Active', 'wp-job-board-manager') : __('Expired', 'wp-job-board-manager')) . '</td>';
                                        echo '</tr>';
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { 
                    $result = WPJB_Statistics::get_instance()->get_employers_by_category($category_id, $company_id, $start_date, $end_date);
                    $employers = $result['employers'];
                    $total_jobs = $result['total_jobs'];
                    ?>
                    <script>
                        const dropdownTitle = "<?php echo esc_js("{$select_txt} {$employer_txt} {$by_txt} {$category_txt}"); ?>";
                        var dropdownRow = 2;
                    </script>
                    <div class="statistics-page-title pt-1">
                        <h1><?php _e($employer_txt . ' ' . $by_txt . ' ' . $category_txt, 'wp-job-board-manager'); ?>
                        <?php 
                        $display_date_range_label = display_date_range_label($date_range, $start_date, $end_date);
                        if (!empty($display_date_range_label)) {
                            // Initial total includes ALL jobs (will be updated by JS when filtered)
                            echo '<span><i class="fa-solid fa-calendar-days"></i> ' . $display_date_range_label . ' - ' . __('Total Jobs', 'wp-job-board-manager') . ': ' . $total_jobs . '</span>';
                        }
                        ?>
                        </h1>
                        <input type="hidden" value="<?php _e($employer_txt . ' ' . $by_txt . ' ' . $category_txt, 'wp-job-board-manager'); ?>" id="report_title">
                    </div>
                    
                    <div class="pt-4 mt-3">
                        <table id="statisticsReportTable" class="statistics-report-table display responsive">
                            <thead>
                                <tr>
                                    <th><?php echo ($current_language == 'fr') ? 'Identifiant' : __('ID', 'wp-job-board-manager'); ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Employeur' : __('Employer', 'wp-job-board-manager'); ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Catégorie' : __('Category', 'wp-job-board-manager'); ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Nombre d\'emplois' : __('Job Count', 'wp-job-board-manager'); ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Action' : __('Action', 'wp-job-board-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (!empty($employers)) {
                                    $counter = 1;
                                    foreach ($employers as $employer) {
                                        $report_url = add_query_arg(array(
                                            'page' => 'statistics-dashboard',
                                            'action' => 'view-reports',
                                            'type' => 'employer-by-category',
                                            'company_id' => $employer['company_id'],
                                            'category_id' => $employer['category_id'],
                                            'start_date' => $start_date,
                                            'end_date' => $end_date,
                                            'date_range' => $date_range
                                        ), admin_url('admin.php'));
                                        echo '<tr>';
                                        echo '<td>'. $counter++ .'</td>';
                                        echo '<td>' . esc_html($employer['company_name']) . '</td>';
                                        echo '<td>' . esc_html($employer['category']) . '</td>';
                                        echo '<td>' . esc_html($employer['total_jobs']) . '</td>';
                                        echo '<td class="text-right">';
                                        echo '<a class="btn job-board-btn" href="' . esc_url($report_url) . '">';
                                        _e($view_report_txt, 'wp-job-board-manager');
                                        echo '</a>';
                                        echo '</td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr>';
                                    echo '<td>1</td>';
                                    echo '<td></td>';
                                    echo '<td></td>';
                                    echo '<td></td>';
                                    echo '<td class="text-center">' . __('No data available', 'wp-job-board-manager') . '</td>';
                                    echo '</tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            <?php } ?>
            
            <?php if ($type_filter == 'candidate-by-location') { ?>
                <?php
                $location = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : null;
                $decoded_location = $location ? urldecode($location) : null;
                display_stat_date_filter_form('candidate-by-location');
                $candidates = WPJB_Statistics::get_instance()->get_candidates_by_job_location($decoded_location, $start_date, $end_date);
                $actual_count = WPJB_Statistics::get_instance()->get_candidates_count_by_job_location($decoded_location, $start_date, $end_date);
                $display_date_range_label = display_date_range_label($date_range, $start_date, $end_date);
                ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($candidate_txt . ' ' . $by_txt . ' ' . $location_txt, 'wp-job-board-manager');
                    echo '<span>';
                    if (!empty($display_date_range_label)) {
                        echo '<i class="fa-solid fa-calendar-days"></i> ' . $display_date_range_label . ' <i class="fa-solid fa-circle"></i> ';
                    }
                    echo count($candidates) . ' Candidates</span>'; ?></h1>
                    <input type="hidden" value="<?php _e($candidate_txt . ' ' . $by_txt . ' ' . $location_txt, 'wp-job-board-manager'); ?>" id="report_title">
                </div>
                <div class="mt-2">
                    <table id="statisticsReportTable" class="statistics-report-table display responsive">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <?php if (!$decoded_location): ?>
                                    <th><?php echo ($current_language == 'fr') ? 'Lieu de travail' : __('Job Location', 'wp-job-board-manager'); ?></th>
                                    <th><?php echo ($current_language == 'fr') ? "Titre d'emploi" : __('Job Title', 'wp-job-board-manager'); ?></th>
                                    <th>Created Date</th>
                                <?php endif; ?>
                                <th><?php _e($candidate_txt . ' ' . $name_txt, 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Téléphone' : __('Phone', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Titre' : __('Headline', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'E-mail' : __('Email', 'wp-job-board-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (!empty($candidates)) {
                                $counter = 1;
                                foreach ($candidates as $candidate) {
                                    echo '<tr>';
                                    echo '<td>'. $counter++ .'</td>';
                                    if (!$decoded_location) {
                                        echo '<td>' . esc_html($candidate['job_city']) . '</td>';
                                        echo '<td>' . esc_html($candidate['job_title']) . '</td>';
                                        echo '<td>' . (!empty($candidate['job_created_at']) ? date('Y-m-d', strtotime($candidate['job_created_at'])) : 'N/A') . '</td>';
                                    }
                                    echo '<td>' . esc_html($candidate['fullname']) . '</td>';
                                    echo '<td>' . esc_html($candidate['phone']) . '</td>';
                                    echo '<td>' . esc_html($candidate['headline']) . '</td>';
                                    echo '<td>' . esc_html($candidate['user_email']) . '</td>';
                                    echo '</tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js("{$select_txt} {$location_txt}"); ?>";
                    var dropdownRow = 1;
                </script>
            <?php } ?>
            
            <?php if ($type_filter == 'candidate-by-job-category') {
                display_stat_date_filter_form('candidate-by-job-category');
                $candidates_catagories = WPJB_Statistics::get_instance()->get_candidates_by_category($candidates_category_filter, $start_date, $end_date);
                $display_date_range_label = display_date_range_label($date_range, $start_date, $end_date);
                ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($candidate_txt . ' ' . $by_txt . ' ' . $category_txt, 'wp-job-board-manager');
                    echo '<span>';
                    if (!empty($display_date_range_label)) {
                        echo '<i class="fa-solid fa-calendar-days"></i> ' . $display_date_range_label . ' <i class="fa-solid fa-circle"></i> ';
                    }
                    echo count($candidates_catagories) . ' Candidates</span>'; ?></h1>
                    <input type="hidden" value="<?php _e($candidate_txt . ' ' . $by_txt . ' ' . $category_txt, 'wp-job-board-manager'); ?>" id="report_title">
                </div>
                <div class="mt-2">
                    <table id="statisticsReportTable" class="statistics-report-table display responsive">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <?php if (!$candidates_category_filter): ?>
                                    <th><?php _e($category_txt, 'wp-job-board-manager'); ?></th>
                                <?php endif; ?>
                                <th><?php echo ($current_language == 'fr') ? 'Nom' : __('Name', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Téléphone' : __('Phone', 'wp-job-board-manager'); ?></th>
                                <th>Created At</th>
                                <th><?php echo ($current_language == 'fr') ? 'Titre' : __('Headline', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Lieu' : __('Location', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'E-mail' : __('Email', 'wp-job-board-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (!empty($candidates_catagories)) {
                                $counter = 1;
                                foreach ($candidates_catagories as $candidate_category_list) {
                                    echo '<tr>';
                                    echo '<td>'. $counter++ .'</td>';
                                    if (!$candidates_category_filter) {
                                        echo '<td>' . esc_html($candidate_category_list['category']) . '</td>';
                                    }
                                    echo '<td>' . esc_html($candidate_category_list['fullname']) . '</td>';
                                    echo '<td>' . esc_html($candidate_category_list['phone']) . '</td>';
                                    echo '<td>' . (!empty($candidate_category_list['created_at']) ? date('Y-m-d', strtotime($candidate_category_list['created_at'])) : 'N/A') . '</td>';
                                    echo '<td>' . esc_html($candidate_category_list['headline']) . '</td>';
                                    echo '<td>' . esc_html($candidate_category_list['candidate_location']) . '</td>';
                                    echo '<td>' . esc_html($candidate_category_list['user_email']) . '</td>';
                                    echo '</tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js("{$select_txt} {$category_txt}"); ?>";
                    var dropdownRow = 1;
                </script>
            <?php } ?>
            
            <?php if ($type_filter == 'job-seeker-accounts') { 
                display_stat_date_filter_form('job-seeker-accounts');
                //$applicants = WPJB_Statistics::get_instance()->get_applicants_by_job_title($job_id_filter, $start_date, $end_date);
                $job_all_seeker_accounts = WPJB_Statistics::get_instance()->get_job_seeker_accounts(null, $start_date, $end_date);
                $display_date_range_label = display_date_range_label($date_range, $start_date, $end_date);
                ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($jobSeekerAccounts_txt, 'wp-job-board-manager'); 
                        echo '<span>';
                        if (!empty($display_date_range_label)) {
                            echo '<i class="fa-solid fa-calendar-days"></i> ' . $display_date_range_label . ' <i class="fa-solid fa-circle"></i> ';
                        }
                        echo count($job_all_seeker_accounts) . ' Candidates</span>';
                    ?></h1>
                    <input type="hidden" value="<?php _e($jobSeekerAccounts_txt, 'wp-job-board-manager'); ?>" id="report_title">
                </div>
                <div class="mt-2 job-seeker-accounts">
                    <table id="statisticsReportTable" class="statistics-report-table display responsive">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th><?php echo ($current_language == 'fr') ? 'Nom' : 'Name'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Téléphone' : 'Phone'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'E-mail' : 'Email'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'emplacement' : 'location'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Créé à' : 'Created At'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Statut' : 'Status'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($job_all_seeker_accounts)) {
                                $counter = 1;
                                foreach ($job_all_seeker_accounts as $applicant) {
                                    echo '<tr>';
                                    echo '<td>'. $counter++ .'</td>';
                                    echo '<td>' . esc_html($applicant['fullname']) . '</td>';
                                    echo '<td>' . esc_html($applicant['phone']) . '</td>';
                                    echo '<td>' . esc_html($applicant['user_email']) . '</td>';
                                    echo '<td>' . esc_html($applicant['location']) . '</td>';
                                    echo '<td>' . (!empty($applicant['created_at']) ? date('Y-m-d', strtotime($applicant['created_at'])) : 'N/A') . '</td>';
                                    echo '<td>' . ($applicant['is_active'] == 1 ? 'Active' : 'Inactive') .', ' .($applicant['is_public'] == 1 ? 'Public' : 'Private') .'</td>';
                                    echo '</tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js("{$select_txt} {$job_txt}"); ?>";
                    var dropdownRow = 1;
                </script>
            <?php } ?>
            <?php if ($type_filter == 'candidate-by-desired-job') { 
                display_stat_date_filter_form('candidate-by-desired-job');
                $applicants = WPJB_Statistics::get_instance()->get_applicants_by_job_title($job_id_filter, $start_date, $end_date);
                $display_date_range_label = display_date_range_label($date_range, $start_date, $end_date);
                ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($candidate_txt . ' ' . $by_txt . ' ' . $desired_job_txt, 'wp-job-board-manager');
                        echo '<span>';
                        if (!empty($display_date_range_label)) {
                            echo '<i class="fa-solid fa-calendar-days"></i> ' . $display_date_range_label . ' <i class="fa-solid fa-circle"></i> ';
                        }
                        echo count($applicants) . ' Candidates</span>';
                    ?></h1>
                    <input type="hidden" value="<?php _e($candidate_txt . ' ' . $by_txt . ' ' . $desired_job_txt, 'wp-job-board-manager'); ?>" id="report_title">
                </div>
                <div class="mt-2">
                    <table id="statisticsReportTable" class="statistics-report-table display responsive">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <?php if (!$job_id_filter): ?>
                                    <th><?php echo ($current_language == 'fr') ? 'Intitulé du poste' : __('Job Title', 'wp-job-board-manager'); ?></th>
                                <?php endif; ?>
                                <th><?php echo ($current_language == 'fr') ? 'Nom du candidat' : __('Applicant Name', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Postulé le' : __('Applied At', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'E-mail' : __('Email', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Nom de l\'entreprise' : __('Company Name', 'wp-job-board-manager'); ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'E-mail de l\'entreprise' : __('Company Email', 'wp-job-board-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (!empty($applicants)) {
                                $counter = 1;
                                foreach ($applicants as $applicant) {
                                    echo '<tr>';
                                    echo '<td>'. $counter++ .'</td>';
                                    if (!$job_id_filter) {
                                        echo '<td>' . (!empty($applicant['job_title']) ? esc_html($applicant['job_title']) : '') . '</td>';
                                    }
                                    echo '<td>' . esc_html($applicant['applicant_name']) . '</td>';
                                    echo '<td>' . (!empty($applicant['created_date']) ? date('Y-m-d', strtotime($applicant['created_date'])) : 'N/A') . '</td>';
                                    echo '<td>' . esc_html($applicant['email']) . '</td>';
                                    echo '<td>' . esc_html($applicant['company_name']) . '</td>';
                                    echo '<td>' . esc_html($applicant['company_email']) . '</td>';
                                    echo '</tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js("{$select_txt} {$job_txt}"); ?>";
                    var dropdownRow = 1;
                </script>
            <?php } ?>
        <?php } else { ?>
            <div class="row pt-4">
                <div class="col-md-6 dash-statistics-box dash-employers-box">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($employer_txt . ' ' . $by_txt . ' ' . $job_category_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($total_count_of_employer_by_category); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8">
                            <thead>
                                <tr class='job-board-table-header'>
                                    <th><?php _e($employer_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e($category_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e($type_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e('Action', 'wp-job-board-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (!empty($employer_by_category)) {
                                    foreach ($employer_by_category as $employer) {
                                        $report_url = add_query_arg(array(
                                            'page' => 'statistics-dashboard',
                                            'action' => 'view-reports',
                                            'type' => 'employer-by-category',
                                            'company_id' => $employer['company_id'],
                                            'category_id' => $employer['category_id']
                                        ), admin_url('admin.php'));
                                        ?>
                                        <tr class='job-board-table-body'>
                                            <td><?php echo esc_html($employer['company_name']); ?></td>
                                            <td><?php echo esc_html($employer['category']); ?></td>
                                            <td><?php echo esc_html($employer['total_jobs']); ?></td>
                                            <td class="text-right">
                                                <a class="btn" href="<?php echo esc_url($report_url); ?>">
                                                    <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="4" class="text-center">
                                            <?php _e('No data available', 'wp-job-board-manager'); ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array(
                                'page' => 'statistics-dashboard',
                                'action' => 'view-reports',
                                'type' => 'employer-by-category'
                            ), admin_url('admin.php'))); ?>" class="btn">
                                <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 dash-statistics-box">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($candidate_txt . ' ' . $by_txt . ' ' . $location_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($total_count_of_candidates_job_locations); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8">
                            <thead>
                                <tr class='job-board-table-header'>
                                    <th><?php _e($location_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e($type_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e('Action', 'wp-job-board-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (!empty($candidate_by_job_location)) {
                                    foreach ($candidate_by_job_location as $location) {
                                        $location_url = add_query_arg(array(
                                            'page' => 'statistics-dashboard',
                                            'action' => 'view-reports',
                                            'type' => 'candidate-by-location',
                                            'location' => urlencode($location['job_city']) 
                                        ), admin_url('admin.php'));
                                        ?>
                                        <tr class='job-board-table-body'>
                                            <td><?php echo esc_html($location['job_city']); ?></td>
                                            <td><?php echo esc_html($location['total']); ?></td>
                                            <td class="text-right">
                                                <a class="btn" href="<?php echo esc_url($location_url); ?>">
                                                    <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="3" class="text-center">
                                            <?php _e('No data available', 'wp-job-board-manager'); ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array(
                                'page' => 'statistics-dashboard',
                                'action' => 'view-reports',
                                'type' => 'candidate-by-location'
                            ), admin_url('admin.php'))); ?>" class="btn">
                                <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 dash-statistics-box">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($candidate_txt . ' ' . $by_txt . ' ' . $job_category_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($total_count_of_candidate_by_job_category); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8">
                            <thead>
                                <tr class='job-board-table-header'>
                                    <th><?php _e($job_category_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e($type_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e('Action', 'wp-job-board-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (!empty($candidate_by_job_category)) {
                                    foreach ($candidate_by_job_category as $candidate_category) { 
                                        $category_url = add_query_arg(array('type' => 'candidate-by-job-category','category_id' => $candidate_category['id']), $report_url);
                                        ?>
                                        <tr class='job-board-table-body'>
                                            <td><?php echo esc_html($candidate_category['category']); ?></td>
                                            <td><?php echo esc_html($candidate_category['total']); ?></td>
                                            <td class="text-right">
                                                <a class="btn" href="<?php echo esc_url($category_url); ?>">
                                                    <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php 
                                    } 
                                } else { 
                                    ?>
                                    <tr>
                                        <td colspan="3" class="text-center">
                                            <?php _e('No data available', 'wp-job-board-manager'); ?>
                                        </td>
                                    </tr>
                                    <?php 
                                } 
                                ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array('type' => 'candidate-by-job-category'), $report_url)); ?>" class="btn">
                                <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 dash-statistics-box">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($jobSeekerAccounts_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo count($job_all_seeker_accounts); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8">
                            <thead>
                                <tr class='job-board-table-header'>
                                    <th><?php echo ($current_language == 'fr') ? 'Nom' : 'Name'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Téléphone' : 'Phone'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Créé à' : 'Created At'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (!empty($job_top_seeker_accounts)) {
                                    foreach ($job_top_seeker_accounts as $job_seeker) { ?>
                                        <tr class='job-board-table-body'>
                                            <td><?php echo !empty($job_seeker['fullname']) ? esc_html($job_seeker['fullname']) : '-'; ?></td>
                                            <td><?php echo !empty($job_seeker['phone']) ? esc_html($job_seeker['phone']) : '-'; ?></td>
                                            <td><?php echo !empty($job_seeker['created_at']) ? esc_html(date('Y-m-d', strtotime($job_seeker['created_at']))) : '-'; ?></td>
                                        </tr>
                                        <?php 
                                    } 
                                } else { 
                                    ?>
                                    <tr>
                                        <td colspan="3" class="text-center">
                                            <?php _e('No data available', 'wp-job-board-manager'); ?>
                                        </td>
                                    </tr>
                                    <?php 
                                } 
                                ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array('type' => 'job-seeker-accounts'), $report_url)); ?>" class="btn">
                                <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 dash-statistics-box">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($candidate_txt . ' ' . $by_txt . ' ' . $desired_job_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($total_count_of_candidate_by_desired_job); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8">
                            <thead>
                                <tr class='job-board-table-header'>
                                    <th><?php _e($desired_job_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e($type_txt, 'wp-job-board-manager'); ?></th>
                                    <th><?php _e('Action', 'wp-job-board-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (!empty($candidate_by_desired_job)) {
                                    foreach ($candidate_by_desired_job as $job) { 
                                        $job_url = add_query_arg(array('type' => 'candidate-by-desired-job', 'job_id' => $job['job_id']), $report_url);
                                        ?>
                                        <tr class='job-board-table-body'>
                                            <td><?php echo esc_html($job['job_title']); ?></td>
                                            <td><?php echo esc_html($job['total_applications']); ?></td>
                                            <td class="text-right">
                                                <a class="btn" href="<?php echo esc_url($job_url); ?>">
                                                    <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php 
                                    } 
                                } else { 
                                    ?>
                                    <tr>
                                        <td colspan="3" class="text-center">
                                            <?php _e('No data available', 'wp-job-board-manager'); ?>
                                        </td>
                                    </tr>
                                    <?php 
                                } 
                                ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array('type' => 'candidate-by-desired-job'), $report_url)); ?>" class="btn">
                                <?php _e($view_report_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
    <?php
}
// In the date filter form section, add hidden fields for the category filter
function display_stat_date_filter_form($type_filter) {
    global $start_date, $end_date, $date_range, $report_url;
    
    $presets = array(
        '' => __('Select', 'wp-job-board-manager'),
        'today' => __('Today', 'wp-job-board-manager'),
        'yesterday' => __('Yesterday', 'wp-job-board-manager'),
        'last7' => __('Last 7 Days', 'wp-job-board-manager'),
        'last30' => __('Last 30 Days', 'wp-job-board-manager'),
        'lastmonth' => __('Last Month', 'wp-job-board-manager'),
        'thismonth' => __('This Month', 'wp-job-board-manager'),
        'ytd' => __('Year to Date', 'wp-job-board-manager')
    );
    
    // Get current URL parameters
    $current_params = $_GET;
    
    // Create filter URL with all current parameters
    $filter_url = add_query_arg($current_params, admin_url('admin.php'));
    
    // Create reset URL
    $reset_url = remove_query_arg(['start_date', 'end_date', 'date_range'], $filter_url);
    ?>
    
    <div class="date-filter-container" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
        <!-- Preset date ranges (left side) -->
        <div style="display: flex; align-items: center; gap: 15px;">
            <div>
            <?php $date_range = isset($_GET['date_range']) ? sanitize_text_field($_GET['date_range']) : 'custom'; ?>
                <label for="date_range_preset"><?php _e('Date Range:', 'wp-job-board-manager'); ?></label>
                <select name="date_range" id="date_range_preset" style="width: 200px;" onchange="if(this.value!=='') window.location.href=this.value">
                    <?php foreach ($presets as $value => $label): 
                        $url = $value ? add_query_arg(['date_range' => $value], $reset_url) : $reset_url;
                    ?>
                        <option value="<?php echo esc_url($url); ?>" <?php selected($date_range, $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <!-- Custom date range (right side) - Always visible -->
        <div id="custom_date_fields" style="display: flex; gap: 10px; align-items: center;">
            <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" style="display: flex; gap: 10px; align-items: center;">
                <?php foreach ($current_params as $key => $value): ?>
                    <?php if ($key !== 'start_date' && $key !== 'end_date' && $key !== 'date_range'): ?>
                        <input type="hidden" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <input type="hidden" name="date_range" value="custom">
                <div>
                    <?php $start_date_display = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : null; ?>
                    <label for="start_date"><?php _e('From:', 'wp-job-board-manager'); ?></label>
                    <input type="date" name="start_date" id="start_date" value="<?php echo esc_attr($start_date_display); ?>" style="width: 150px;">
                </div>
                <div>
                    <?php $end_date_display = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : null; ?>
                    <label for="end_date"><?php _e('To:', 'wp-job-board-manager'); ?></label>
                    <input type="date" name="end_date" id="end_date" value="<?php echo esc_attr($end_date_display); ?>" style="width: 150px;">
                </div>
                <div>
                    <button type="submit" class="button button-primary"><?php _e('Filter', 'wp-job-board-manager'); ?></button>
                </div>
                <div>
                    <a href="<?php echo esc_url($reset_url); ?>" class="button"><?php _e('Clear', 'wp-job-board-manager'); ?></a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Handle preset dropdown change
        $('#date_range_preset').change(function() {
            if (this.value !== '') {
                window.location.href = this.value;
            }
        });
        
        // Preserve the selected category when date range changes
        $('.report_category_value').on('change', function() {
            const selectedValue = $(this).val();
            if (selectedValue && selectedValue !== '0') {
                // Update all date range links to include the selected category
                $('#date_range_preset option').each(function() {
                    const url = new URL(this.value);
                    url.searchParams.set('category_id', selectedValue);
                    this.value = url.toString();
                });
            }
        });
    });
    </script>
    <?php
}
function display_date_range_label($date_range, $from_date, $to_date) {
    switch ($date_range) {
        case 'today':
            return 'Today';
        case 'yesterday':
            return 'Yesterday';
        case 'last7':
            return 'Last 7 Days';
        case 'last30':
            return 'Last 30 Days';
        case 'lastmonth':
            return 'Last Month';
        case 'thismonth':
            return 'This Month';
        case 'ytd':
            return 'Year to Date';
    }
    if (!empty($from_date) && !empty($to_date)) {
        $from = date('d/m/Y', strtotime($from_date));
        $to = date('d/m/Y', strtotime($to_date));
        return "$from - $to";
    }
    return '';
}