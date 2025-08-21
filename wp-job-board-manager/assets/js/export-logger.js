jQuery(document).ready(function($) {
    // Function to log export activity
    window.logExportActivity = function(exportType, reportType, dateRange) {
        $.post(exportLogger.ajax_url, {
            action: 'log_export_activity',
            export_type: exportType,
            report_type: reportType,
            date_range: dateRange,
            nonce: exportLogger.nonce
        }).done(function(response) {
            if (response.success) {
                console.log('Export activity logged successfully');
            } else {
                console.error('Failed to log export activity:', response.data);
            }
        }).fail(function() {
            console.error('AJAX request failed');
        });
    };
    
    // Helper function to get current date range text
    window.getDateRangeText = function() {
        const fromDate = $('#start_date').val();
        const toDate = $('#end_date').val();
        const preset = $('#date_range_preset').find('option:selected').text();
        
        if (fromDate && toDate) {
            return `${fromDate} to ${toDate}`;
        } else if (preset && preset.trim().toLowerCase() !== 'select') {
            return preset;
        }
        return null;
    };
    
    // Helper function to get current report title
    window.getReportTitle = function() {
        return $('#report_title').val() || 'Report';
    };
});