<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'job-reports-functions.php';

function wp_job_board_reports_dashboard_page(){
    // Security check
    if (!current_user_can('manage_options')) {
        return;
    }

    // Define report URLs
    $jobs_filled_url = add_query_arg([
        'page' => 'job-reports-dashboard',
        'action' => 'view-reports',
        'type' => 'jobs-filled'
    ], admin_url('admin.php'));

    $new_jobs_url = add_query_arg([
        'page' => 'job-reports-dashboard',
        'action' => 'view-reports',
        'type' => 'new-jobs'
    ], admin_url('admin.php'));

    $employers_url = add_query_arg([
        'page' => 'job-reports-dashboard',
        'action' => 'view-reports',
        'type' => 'employers-list'
    ], admin_url('admin.php'));

    // Get overall counts (unfiltered)
    $overall_jobs_filled_count = get_jobs_filled_count();
    $overall_new_jobs_count = get_new_jobs_count();
    $overall_employers_count = get_employers_count();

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

    // New statistics counts with date filtering
    $jobs_filled_count = get_jobs_filled_count($start_date, $end_date);
    $new_jobs_count = get_new_jobs_count($start_date, $end_date);
    $employers_count = get_employers_count($start_date, $end_date);

    // Get detailed data when viewing reports
    $type_filter = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';

    if ($type_filter == 'jobs-filled') {
        $jobs_filled = get_jobs_filled($start_date, $end_date);
    } elseif ($type_filter == 'new-jobs') {
        $new_jobs = get_new_jobs($start_date, $end_date);
    } elseif ($type_filter == 'employers-list') {
        $employers_list = get_all_employers_list($start_date, $end_date);
    }

    $current_language = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'default';
    $page_title = ($current_language == 'fr') ? "Rapports de tâches" : 'Job Reports';
    $overall_txt = ($current_language == 'fr') ? "Voir tout" : "See All";
    $JobsFilled_txt = ($current_language == 'fr') ? "Emplois pourvus" : "Jobs Filled";
    $JobsListings_txt = ($current_language == 'fr') ? "Offres d'emploi" : "Jobs Listings";
    $employer_txt = ($current_language == 'fr') ? "Employeur" : "Employers";
    $JobsFilledReport = ($current_language == 'fr') ? "Rapport sur les emplois pourvus" : "Jobs Filled Report";
    $JobsListingsReport = ($current_language == 'fr') ? "Rapport sur les offres d'emploi" : "Jobs Listings Report";
    $EmployersReport = ($current_language == 'fr') ? "Rapport des employeurs" : "Employers Report";

    $params = array(
        'page' => 'job-reports-dashboard',
        'action' => 'view-reports'
    );
    $report_url = add_query_arg($params, admin_url('admin.php'));
    $report_type = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'N/A';
?>

    <div class="wrap" id="job-reports-dashboard">
        <h1><?php _e($page_title, 'wp-job-board-manager'); ?></h1>

        <!-- Statistics boxes - always clickable -->
        <div class="row pt-4">
            <!-- Jobs Filled Box -->
            <div class="col-md-4 m-0">
                <a href="<?php echo esc_url($jobs_filled_url); ?>" class="statistics-box-link">
                    <div class="statistics-box jobs-filled">
                        <div class="statistics-box-inr">
                            <h3><?php _e($JobsFilled_txt, 'wp-job-board-manager'); ?></h3>
                            <h6><?php echo esc_html($overall_jobs_filled_count); ?></h6>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Jobs Listings Box -->
            <div class="col-md-4 m-0">
                <a href="<?php echo esc_url($new_jobs_url); ?>" class="statistics-box-link">
                    <div class="statistics-box new-jobs">
                        <div class="statistics-box-inr">
                            <h3><?php _e($JobsListings_txt, 'wp-job-board-manager'); ?></h3>
                            <h6><?php echo esc_html($overall_new_jobs_count); ?></h6>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Employers Box -->
            <div class="col-md-4 m-0">
                <a href="<?php echo esc_url($employers_url); ?>" class="statistics-box-link">
                    <div class="statistics-box employers">
                        <div class="statistics-box-inr">
                            <h3><?php _e($employer_txt, 'wp-job-board-manager'); ?></h3>
                            <h6><?php echo esc_html($overall_employers_count); ?></h6>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <?php if ($report_type == 'view-reports') { ?>
            <?php if ($type_filter == 'jobs-filled') { ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($JobsFilledReport, 'wp-job-board-manager'); ?></h1>
                    <input type="hidden" value="<?php _e($JobsFilledReport, 'wp-job-board-manager'); ?>" id="report_title">
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js(__('Select Job', 'wp-job-board-manager')); ?>";
                </script>
                <?php display_date_filter_form('jobs-filled'); ?>

                <div class="">
                    <table id="jobReportsTable" class="job-reports-table display responsive" style="width:100%">
                        <thead>
                            <tr>
                                <th><?php echo ($current_language == 'fr') ? 'ID de travail' : 'Job ID'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? "Titre d'emploi" : 'Job Title'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Entreprise' : 'Company'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Emplacement' : 'Location'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Catégories' : 'Categories'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Créé à' : 'Created At'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Pourvu le' : 'Filled At'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Candidatures' : 'Applications'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Statut' : 'Status'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($jobs_filled)): ?>
                                <?php foreach ($jobs_filled as $job): ?>
                                    <tr>
                                        <td><?php echo !empty($job['id']) ? esc_html($job['id']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['job_title']) ? esc_html($job['job_title']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['company_name']) ? esc_html($job['company_name']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['job_address']) ? esc_html($job['job_address']) : '-'; ?></td>
                                        <td><?php echo !empty($job['categories']) ? esc_html($job['categories']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['job_created_at']) ? esc_html($job['job_created_at']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['filled_at']) ? esc_html($job['filled_at']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['applications_count']) ? esc_html($job['applications_count']) : '0'; ?></td>
                                        <td><?php echo !empty($job['display_status']) ? esc_html($job['display_status']) : 'N/A'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                    jQuery(document).ready(function($) {
                        var table = $('#jobReportsTable').DataTable({
                            responsive: true,
                            dom: 'Bfrtip',
                            buttons: [
                                'copy', 'csv', 'excel', 'pdf', 'print'
                            ],
                            language: {
                                emptyTable: "<?php _e('No data available for the selected date range', 'wp-job-board-manager'); ?>",
                                zeroRecords: "<?php _e('No matching records found', 'wp-job-board-manager'); ?>"
                            }
                        });

                        <?php if (empty($jobs_filled)): ?>
                            table.clear().draw();
                        <?php endif; ?>
                    });
                </script>
            <?php } ?>

            <?php if ($type_filter == 'new-jobs') { ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($JobsListingsReport, 'wp-job-board-manager'); ?></h1>
                    <input type="hidden" value="Jobs Listings Report" id="report_title">
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js(__('Select Job', 'wp-job-board-manager')); ?>";
                </script>
                <?php display_date_filter_form('new-jobs'); ?>

                <div class="pt-4 mt-3">
                    <table id="jobReportsTable" class="job-reports-table display responsive" style="width:100%">
                        <thead>
                            <tr>
                                <th><?php echo ($current_language == 'fr') ? 'ID de travail' : 'Job ID'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? "Titre d'emploi" : 'Job Title'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Entreprise' : 'Company'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Emplacement' : 'Location'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Catégories' : 'Categories'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Créé à' : 'Created At'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Statut' : 'Status'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($new_jobs)): ?>
                                <?php foreach ($new_jobs as $job):
                                    $current_date = current_time('timestamp');
                                    $expiry_date = !empty($job['job_expires_at']) ? strtotime($job['job_expires_at']) : 0;
                                    $status = ($expiry_date > 0 && $current_date > $expiry_date) ? 'Expired' : 'Active';
                                ?>
                                    <tr>
                                        <td><?php echo !empty($job['id']) ? esc_html($job['id']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['job_title']) ? esc_html($job['job_title']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['company_name']) ? esc_html($job['company_name']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['job_address']) ? esc_html($job['job_address']) : '-'; ?></td>
                                        <td><?php echo !empty($job['categories']) ? esc_html($job['categories']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($job['job_created_at']) ? esc_html($job['job_created_at']) : 'N/A'; ?></td>
                                        <td><?php echo esc_html($status); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                    jQuery(document).ready(function($) {
                        var table = $('#jobReportsTable').DataTable({
                            responsive: true,
                            dom: 'Bfrtip',
                            buttons: [
                                'copy', 'csv', 'excel', 'pdf', 'print'
                            ],
                            language: {
                                emptyTable: "<?php _e('No data available for the selected date range', 'wp-job-board-manager'); ?>",
                                zeroRecords: "<?php _e('No matching records found', 'wp-job-board-manager'); ?>"
                            }
                        });

                        <?php if (empty($new_jobs)): ?>
                            table.clear().draw();
                        <?php endif; ?>
                    });
                </script>
            <?php } ?>


            <?php if ($type_filter == 'employers-list') { ?>
                <div class="statistics-page-title pt-1">
                    <h1><?php _e($EmployersReport, 'wp-job-board-manager'); ?></h1>
                    <input type="hidden" value="Employers Report" id="report_title">
                </div>
                <script>
                    const dropdownTitle = "<?php echo esc_js(__('Select Company', 'wp-job-board-manager')); ?>";
                </script>
                <?php display_date_filter_form('employers-list'); ?>

                <div class="pt-4 mt-3">
                    <table id="jobReportsTable" class="job-reports-table display responsive" style="width:100%">
                        <thead>
                            <tr>
                                <th><?php echo ($current_language == 'fr') ? 'ID de l’entreprise' : 'Company ID'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Nom de l’entreprise' : 'Company Name'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Représentant' : 'Representative'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'E-mail' : 'Email'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Inscrit le' : 'Registered At'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Offres actives' : 'Active Jobs'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Offres totales' : 'Total Jobs'; ?></th>
                                <th><?php echo ($current_language == 'fr') ? 'Statut' : 'Status'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($employers_list)): ?>
                                <?php foreach ($employers_list as $employer): ?>
                                    <tr>
                                        <td><?php echo !empty($employer['id']) ? esc_html($employer['id']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($employer['company_name']) ? esc_html($employer['company_name']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($employer['representative']) ? esc_html($employer['representative']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($employer['representative_mail']) ? esc_html($employer['representative_mail']) : 'N/A'; ?></td>
                                        <td><?php echo !empty($employer['registered_at']) ? esc_html(date('Y-m-d', strtotime($employer['registered_at']))) : 'N/A'; ?></td>
                                        <td><?php echo !empty($employer['active_jobs']) ? esc_html($employer['active_jobs']) : '0'; ?></td>
                                        <td><?php echo !empty($employer['total_jobs']) ? esc_html($employer['total_jobs']) : '0'; ?></td>
                                        <td><?php $status = '';
                                                if ($employer['is_active'] == 0) {
                                                    $status = 'Inactive';
                                                } elseif ($employer['is_active'] == 1 && $employer['is_verified'] == 0) {
                                                    $status = 'Active';
                                                } elseif ($employer['is_active'] == 1 && $employer['is_verified'] == 1) {
                                                    $status = 'Active';
                                                }
                                                echo $status; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                    jQuery(document).ready(function($) {
                        var table = $('#jobReportsTable').DataTable({
                            responsive: true,
                            dom: 'Bfrtip',
                            buttons: [
                                'copy', 'csv', 'excel', 'pdf', 'print'
                            ],
                            language: {
                                emptyTable: "<?php _e('No data available for the selected date range', 'wp-job-board-manager'); ?>",
                                zeroRecords: "<?php _e('No matching records found', 'wp-job-board-manager'); ?>"
                            }
                        });

                        <?php if (empty($employers_list)): ?>
                            table.clear().draw();
                        <?php endif; ?>
                    });
                </script>
            <?php } ?>

        <?php } else { ?>
            <!-- First row with two tables -->
            <div class="row pt-4" style="display: flex; flex-wrap: wrap;">
                <!-- Jobs Filled Box -->
                <div class="col-md-6 dash-statistics-box" style="flex: 0 0 50%; padding: 0 10px; box-sizing: border-box;">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($JobsFilled_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($static_jobs_filled_count); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th><?php echo ($current_language == 'fr') ? 'ID de travail' : 'Job ID'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? "Titre d'emploi" : 'Job Title'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Entreprise' : 'Company'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Rempli à' : 'Filled At'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $top_filled_jobs = array_slice(get_jobs_filled(), 0, 5);
                                if (!empty($top_filled_jobs)):
                                    foreach ($top_filled_jobs as $job):
                                ?>
                                        <tr>
                                            <td><?php echo esc_html($job['id'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($job['job_title'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($job['company_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($job['filled_at'] ?? 'N/A'); ?></td>
                                        </tr>
                                    <?php
                                    endforeach;
                                else:
                                    ?>
                                    <tr>
                                        <td colspan="4"><?php _e('No data available', 'wp-job-board-manager'); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array('type' => 'jobs-filled', 'action' => 'view-reports'), $report_url)); ?>" class="btn">
                                <?php _e($overall_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Jobs Listings Box -->
                <div class="col-md-6 dash-statistics-box" style="flex: 0 0 50%; padding: 0 10px; box-sizing: border-box;">
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($JobsListings_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($static_new_jobs_count); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th><?php echo ($current_language == 'fr') ? 'ID de travail' : 'Job ID'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? "Titre d'emploi" : 'Job Title'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Entreprise' : 'Company'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Créé à' : 'Created At'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $top_new_jobs = array_slice(get_new_jobs(), 0, 5);
                                if (!empty($top_new_jobs)):
                                    foreach ($top_new_jobs as $job):
                                ?>
                                        <tr>
                                            <td><?php echo esc_html($job['id'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($job['job_title'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($job['company_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($job['job_created_at'] ?? 'N/A'); ?></td>
                                        </tr>
                                    <?php
                                    endforeach;
                                else:
                                    ?>
                                    <tr>
                                        <td colspan="4"><?php _e('No data available', 'wp-job-board-manager'); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array('type' => 'new-jobs', 'action' => 'view-reports'), $report_url)); ?>" class="btn">
                                <?php _e($overall_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Second row with one table -->
            <div class="row pt-4" style="display: flex; flex-wrap: wrap;">
                <div class="col-md-12 dash-statistics-box" style="flex: 0 0 50%; padding: 0 10px; box-sizing: border-box;">
                    <!-- Employers Box -->
                    <div class="dash-statistics-box-inr">
                        <div class="dash-statistics-title">
                            <h2><?php _e($employer_txt, 'wp-job-board-manager'); ?></h2>
                            <h6><?php echo esc_html($static_employers_count); ?></h6>
                        </div>
                        <table cellspacing="0" cellpadding="8" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th><?php echo ($current_language == 'fr') ? "Identifiant de l'entreprise" : 'Company ID'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Nom de l’entreprise' : 'Company Name'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Représentant' : 'Representative'; ?></th>
                                    <th><?php echo ($current_language == 'fr') ? 'Inscrit à' : 'Registered At'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $top_employers = array_slice(get_all_employers_list(), 0, 5);
                                if (!empty($top_employers)):
                                    foreach ($top_employers as $employer):
                                ?>
                                        <tr>
                                            <td><?php echo esc_html($employer['id'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($employer['company_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo esc_html($employer['representative'] ?? 'N/A'); ?></td>
                                            <td><?php echo !empty($employer['registered_at']) ? esc_html(date('Y-m-d', strtotime($employer['registered_at']))) : 'N/A'; ?></td>
                                        </tr>
                                    <?php
                                    endforeach;
                                else:
                                    ?>
                                    <tr>
                                        <td colspan="4"><?php _e('No data available', 'wp-job-board-manager'); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="dash-bottom-btn">
                            <a href="<?php echo esc_url(add_query_arg(array('type' => 'employers-list', 'action' => 'view-reports'), $report_url)); ?>" class="btn">
                                <?php _e($overall_txt, 'wp-job-board-manager'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
<?php
}

function display_date_filter_form($type_filter) {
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
        });
    </script>
<?php
}
