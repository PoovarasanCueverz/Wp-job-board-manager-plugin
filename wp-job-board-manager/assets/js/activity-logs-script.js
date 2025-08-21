jQuery(document).ready(function($) {
    console.log('Activity Logs Script Loaded');
    
    function generateActivityLogsFilename(extension) {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        
        return `Activity_logs_${year}-${month}-${day}_${hours}-${minutes}-${seconds}`;
    }

    function getLocalizedText() {
        const exportExcelText = $('#activityLogsTable').data('export-excel') || 'Export to Excel';
        const exportCSVText = $('#activityLogsTable').data('export-csv') || 'Export to CSV';
        const emptyTableText = $('#activityLogsTable').data('empty-table') || 'No data available';
        const zeroRecordsText = $('#activityLogsTable').data('zero-records') || 'No matching records found';
        
        return { exportExcelText, exportCSVText, emptyTableText, zeroRecordsText };
    }

    function extractBadgeText(data, row, column, node) {
        if (column === 2) {
            if (node && $(node).find('.export-type-badge').length) {
                return $(node).find('.export-type-badge').text().trim();
            }
            if (typeof data === 'string') {
                const tempDiv = $('<div>').html(data);
                const badge = tempDiv.find('.export-type-badge').text();
                return badge ? badge.trim() : data.trim();
            }
            return '';
        }
        if (column === 4) {
            if (this && this.s && this.s.type === 'csv') {
                return data ? '"' + data + '"' : '';
            }
            return data || '';
        }
        return (typeof data === 'string' ? data.trim() : '');
    }

    if ($('#activityLogsTable').length) {
        const { exportExcelText, exportCSVText, emptyTableText, zeroRecordsText } = getLocalizedText();
        
        $('#activityLogsTable').DataTable({
            responsive: false, 
            searching: false, 
            paging: false,
            info: false,
            ordering: true,
            order: [[4, "desc"]], 
            dom: "<'report_table_top'<'row report_table_top_inr'<'col-6'><'col-6 export-btn text-right'B>>>" +
                 "rt" + 
                 "<'report_table_bottom'<'row'<'col-6'><'col-md-6 btm_table_right' p>>>",
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: exportExcelText,
                    filename: function() {
                        return generateActivityLogsFilename('xlsx');
                    },
                    title: function() {
                        return $('#report_title').val() || 'Activity Logs';
                    },
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4], 
                        modifier: { search: 'applied', order: 'applied' },
                        format: { body: extractBadgeText }
                    }
                },
                {
                    extend: 'csvHtml5',
                    text: exportCSVText,
                    filename: function() {
                        return generateActivityLogsFilename('csv');
                    },
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4], 
                        modifier: { search: 'applied', order: 'applied' },
                        format: { body: extractBadgeText }
                    },
                    messageTop: function() {
                        return $('#report_title').val() || 'Activity Logs';
                    }
                }
            ],
            columnDefs: [
                {
                    targets: 2,
                    render: function(data, type, row, meta) {
                        const tempDiv = $('<div>').html(data);
                        const badge = tempDiv.find('.export-type-badge').text();
                        return badge ? badge.trim() : (typeof data === 'string' ? data.trim() : '');
                    }
                },
                {
                    targets: "_all",
                    className: "dt-responsive"
                }
            ],
            language: {
                emptyTable: emptyTableText,
                zeroRecords: zeroRecordsText,
                paginate: {
                    next: '<i class="fas fa-angle-double-right"></i>',
                    previous: '<i class="fas fa-angle-double-left"></i>'  
                },
                search: "",
                searchPlaceholder: "Search here...",
                lengthMenu: " _MENU_ Records per page"
            },
            initComplete: function(settings, json) {
                var api = this.api();
                if (api.data().length === 0) {
                    $('.dataTables_empty').html(emptyTableText);
                }
            }
        });

        var table = $('#activityLogsTable').DataTable();
        
        if (table.data().count() === 0) {
            table.clear().draw();
        }
    }
});