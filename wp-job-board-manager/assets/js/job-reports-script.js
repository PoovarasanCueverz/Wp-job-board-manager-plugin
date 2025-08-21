jQuery(document).ready(function($) {
    function getDateRangeText() {
        const fromDate = $('#start_date').val();
        const toDate = $('#end_date').val();
        const preset = $('#date_range_preset').find('option:selected').text();
        
        if (fromDate && toDate) {
            return `${fromDate} to ${toDate}`;
        } else if (preset && preset.trim().toLowerCase() !== 'select') {
            return preset;
        }
        return null;
    }

    // Helper function to get report title
    function getReportTitle() {
        return $('#report_title').val() || 'Job Report';
    }

    // Initialize DataTable with proper configuration
    var jobReportsTable = $("#jobReportsTable").DataTable({
        responsive: true,
        autoWidth: true,
        columnDefs: [
            { targets: "_all", className: "dt-responsive" }
        ],
        dom: "<'report_table_top'<'row report_table_top_inr'<'col-6 toolbar'><'col-6 export-btn text-right'B>>" +
            "<'report_table_second row'<'col-6 search-row'f><'col-6 report_table_length'il'>>>" +
            "rt" + 
            "<'report_table_bottom'<'row'<'col-6'><'col-md-6 btm_table_right' p>>>",
        buttons: [
            {
                extend: 'pdfHtml5',
                text: 'Export to PDF',
                title: '', 
                orientation: 'portrait',
                pageSize: 'A4',
                filename: function () {
                    const reportTitle = getReportTitle();
                    const fromDate = $('#start_date').val();
                    const toDate = $('#end_date').val();
                    const preset = $('#date_range_preset').find('option:selected').text();
            
                    let parts = [reportTitle];            
                    if (fromDate && toDate) {
                        parts.push(`${fromDate}_to_${toDate}`);
                    } else if (preset && preset.trim().toLowerCase() !== 'select') {
                        parts.push(preset.replace(/\s+/g, '_'));
                    }
            
                    return parts.join('_').replace(/\s+/g, '_'); 
                },
                exportOptions: {
                    columns: ':visible',
                    modifier: {
                        search: 'applied',
                        order: 'applied'
                    }
                },
                customize: function (doc) {
                    // Log export activity 
                    if (typeof exportLogger !== 'undefined') {
                        $.post(exportLogger.ajax_url, {
                            action: 'log_export_activity',
                            export_type: 'PDF',
                            report_type: getReportTitle(),
                            date_range: getDateRangeText(),
                            nonce: exportLogger.nonce
                        });
                    }

                    const reportTitle = getReportTitle();
                    const selectedValue = $('.report_category_value').val();
                    const selectedText = $('.report_category_value option:selected').text().trim();
                    const fromDate = $('#start_date').val();
                    const toDate = $('#end_date').val();
                    const preset = $('#date_range_preset').find('option:selected').text();
            
                    let dateInfo = '';
                    if (fromDate && toDate) {
                        dateInfo = `Date Range: ${fromDate} to ${toDate}`;
                    } else if (preset && preset.trim().toLowerCase() !== 'select') {
                        dateInfo = `Date Range: ${preset}`;
                    }
            
                    let fullTitle = reportTitle;
                    if (selectedValue !== '0') {
                        fullTitle += ` - ${selectedText}`;
                    }
                    if (dateInfo) {
                        fullTitle += ` | ${dateInfo}`;
                    }
            
                    // Add title to top of PDF
                    doc.content.splice(0, 0, {
                        text: fullTitle,
                        margin: [0, 0, 0, 12],
                        alignment: 'center',
                        fontSize: 14
                    });
            
                    // Adjust column widths dynamically
                    const colCount = $('#jobReportsTable thead th:visible').length;
                    const colWidth = 100 / colCount + '%';
                    doc.content[1].table.widths = Array(colCount).fill(colWidth);
            
                    // Style
                    doc.defaultStyle.fontSize = 9;
                    doc.styles.tableHeader.fontSize = 10;
                    doc.pageMargins = [20, 40, 20, 40];
                }
            },
            {
                extend: 'excelHtml5',
                text: 'Export to Excel',
                title: '', 
                filename: function () {
                    const reportTitle = getReportTitle();
                    const fromDate = $('#start_date').val();
                    const toDate = $('#end_date').val();
                    const preset = $('#date_range_preset').find('option:selected').text();
            
                    let parts = [reportTitle];            
                    if (fromDate && toDate) {
                        parts.push(`${fromDate}_to_${toDate}`);
                    } else if (preset && preset.trim().toLowerCase() !== 'select') {
                        parts.push(preset.replace(/\s+/g, '_'));
                    }
            
                    return parts.join('_').replace(/\s+/g, '_');
                },
                exportOptions: {
                    columns: ':visible',
                    modifier: {
                        search: 'applied',
                        order: 'applied'
                    }
                },
                customize: function (xlsx) {
                    // Log export activity FIRST
                    if (typeof exportLogger !== 'undefined') {
                        $.post(exportLogger.ajax_url, {
                            action: 'log_export_activity',
                            export_type: 'Excel',
                            report_type: getReportTitle(),
                            date_range: getDateRangeText(),
                            nonce: exportLogger.nonce
                        });
                    }

                    const reportTitle = getReportTitle();
                    const selectedValue = $('.report_category_value').val();
                    const selectedText = $('.report_category_value option:selected').text().trim();
                    const fromDate = $('#start_date').val();
                    const toDate = $('#end_date').val();
                    const preset = $('#date_range_preset').find('option:selected').text();
            
                    let dateInfo = '';
                    if (fromDate && toDate) {
                        dateInfo = `Date Range: ${fromDate} to ${toDate}`;
                    } else if (preset && preset.trim().toLowerCase() !== 'select') {
                        dateInfo = `Date Range: ${preset}`;
                    }
            
                    let fullTitle = reportTitle;
                    if (selectedValue !== '0') {
                        fullTitle += ` - ${selectedText}`;
                    }
                    if (dateInfo) {
                        fullTitle += ` | ${dateInfo}`;
                    }
            
                    const sheet = xlsx.xl.worksheets['sheet1.xml'];
                    const sheetData = sheet.getElementsByTagName('sheetData')[0];
                    const rows = sheetData.getElementsByTagName('row');
            
                    // Shift all existing rows down by 1
                    for (let i = rows.length - 1; i >= 0; i--) {
                        const row = rows[i];
                        const oldIndex = parseInt(row.getAttribute('r'));
                        const newIndex = oldIndex + 1;
                        row.setAttribute('r', newIndex);
            
                        const cells = row.getElementsByTagName('c');
                        for (let j = 0; j < cells.length; j++) {
                            const cell = cells[j];
                            const cellRef = cell.getAttribute('r');
                            if (cellRef) {
                                const col = cellRef.match(/[A-Z]+/)[0];
                                cell.setAttribute('r', col + newIndex);
                            }
                        }
                    }
            
                    // Insert custom header
                    const headerRow = sheet.createElement('row');
                    headerRow.setAttribute('r', '1');
                    headerRow.innerHTML = `
                        <c t="inlineStr" r="A1">
                            <is><t>${fullTitle}</t></is>
                        </c>`;
                    sheetData.insertBefore(headerRow, sheetData.firstChild);
                }
            }
        ],
        language: {
            paginate: {
                next: '<i class="fas fa-angle-double-right"></i>',
                previous: '<i class="fas fa-angle-double-left"></i>'  
            },
            search: "",
            searchPlaceholder: "Search here...",
            lengthMenu: " _MENU_ Records per page"
        }
    });

    
    var jobReportsFilter = $('<select class="form-control report_category_value"><option value="0">' + (typeof dropdownTitle !== 'undefined' ? dropdownTitle : 'All Categories') + '</option></select>')
        .on("change", function () {
            jobReportsTable.column(1).search($(this).val()).draw();
        });

    
    jobReportsTable.column(1).data().unique().sort().each(function (d) {
        jobReportsFilter.append('<option value="' + d + '">' + d + '</option>');
    });

    
    $(".toolbar").html(jobReportsFilter);

    
    $("#jobReportsTable_filter").appendTo($(".report_table_second .search-row"));
    $("#jobReportsTable_length").appendTo($(".report_table_second .report_table_length"));

    
    let searchBox = $("#jobReportsTable_filter input");
    searchBox.addClass("form-control").wrap('<div class="search-wrapper"></div>');
    $(".search-wrapper").prepend('<i class="fa-solid fa-magnifying-glass"></i>');
});