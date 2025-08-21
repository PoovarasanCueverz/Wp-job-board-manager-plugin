<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'export-logs-functions.php';

function wp_job_board_activity_logs_dashboard_page() {
    // Security check
    if (!current_user_can('manage_options')) {
        return;
    }
    
    $export_logs = WP_Job_Board_Export_Logs::get_instance();
    
    // Pagination
    $per_page = 20;
    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $offset = ($current_page - 1) * $per_page;
    
    // Get logs and stats
    $logs = $export_logs->get_export_logs($per_page, $offset);
    $total_logs = $export_logs->get_export_logs_count();
    $stats = $export_logs->get_export_statistics();
    
    // Calculate pagination
    $total_pages = ceil($total_logs / $per_page);
    
    // Current language for translations
    $current_language = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'default';
    $page_title = ($current_language == 'fr') ? "Journaux d'activité d'exportation" : 'Activity Logs';
    
    // Enqueue the new CSS file
    wp_enqueue_style('activity-logs-style', plugin_dir_url(__FILE__) . '../assets/activity-logs-style.css', array(), '1.0.0');
    
    ?>
    <div class="wrap activity-logs-page" id="activity-logs-dashboard">
        <h1><?php echo esc_html($page_title); ?></h1>
        
        <input type="hidden" value="<?php echo esc_attr($page_title); ?>" id="report_title">
        
        <!-- Activity Logs Table -->
        <div class="dash-statistics-box">
            <div class="dash-statistics-box-inr">
                <table id="activityLogsTable" class="activity-logs-table display responsive" style="width:100%"
                       data-export-excel="<?php echo ($current_language == 'fr') ? 'Exporter vers Excel' : 'Export to Excel'; ?>"
                       data-export-csv="<?php echo ($current_language == 'fr') ? 'Exporter vers CSV' : 'Export to CSV'; ?>"
                       data-empty-table="<?php echo ($current_language == 'fr') ? 'Aucune donnée disponible' : 'No data available'; ?>"
                       data-zero-records="<?php echo ($current_language == 'fr') ? 'Aucun enregistrement correspondant trouvé' : 'No matching records found'; ?>">
                    <thead>
                        <tr>
                            <th><?php echo ($current_language == 'fr') ? 'S.No' : 'S.No'; ?></th>
                            <th><?php echo ($current_language == 'fr') ? "Nom d'utilisateur" : 'User Name'; ?></th>
                            <th><?php echo ($current_language == 'fr') ? 'Type' : 'Type'; ?></th>
                            <th><?php echo ($current_language == 'fr') ? 'Informations demandées' : 'Requested Information'; ?></th>
                            <th><?php echo ($current_language == 'fr') ? 'Date et heure' : 'Date Time'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $index => $log): ?>
                                <tr>
                                    <td><?php echo esc_html($offset + $index + 1); ?></td>
                                    <td><?php echo esc_html($log['user_name']); ?></td>
                                    <td>
                                        <span class="export-type-badge <?php echo strtolower($log['export_type']); ?>">
                                            <?php echo esc_html($log['export_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($log['report_type']); ?></td>
                                    <td><?php echo esc_html(date('Y-m-d H:i:s', strtotime($log['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="activity-pagination">
                <?php
                $base_url = admin_url('admin.php?page=activity-logs-dashboard');
                
                echo paginate_links(array(
                    'base' => add_query_arg('paged', '%#%', $base_url),
                    'format' => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total' => $total_pages,
                    'current' => $current_page,
                    'show_all' => false,
                    'end_size' => 1,
                    'mid_size' => 2,
                    'type' => 'list',
                ));
                ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}