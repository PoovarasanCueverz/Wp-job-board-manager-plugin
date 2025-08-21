jQuery(document).ready(function($) {
    // Helper functions to get data for export logging
    function getStatisticsDateRangeText() {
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

    function getStatisticsReportTitle() {
        return $('#report_title').val() || 'Statistics Report';
    }

    // Initialize DataTables for all relevant tables
    function initializeDataTables() {
        if ($('#jobDetailsTable').length) {
            initializeJobDetailsTable();
        } 
        else if ($('#statisticsReportTable').length) {
            initializeStatisticsReportTable();
        }
    }
    
    function initializeJobDetailsTable() {
        $("#jobDetailsTable").DataTable({
            responsive: true,
            autoWidth: true,
            dom: "<'report_table_top details_report_top'<'row report_table_top_inr'<'col-6 search-row'f><'col-6 export-btn text-right'B>>" +
                "<'report_table_second row'<'col-6 report_table_length'l>>>" +
                "rt" + 
                "<'report_table_bottom'<'row'<'col-6'i><'col-md-6 btm_table_right' p>>>",
            buttons: [
                {
                    extend: 'pdfHtml5',
                    text: 'Export to PDF',
                    title: '',
                    orientation: 'portrait',
                    pageSize: 'A4',
                    filename: function () {
                        const reportTitle = getStatisticsReportTitle();
                        let parts = [reportTitle];                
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
                                report_type: getStatisticsReportTitle(),
                                date_range: getStatisticsDateRangeText(),
                                nonce: exportLogger.nonce
                            });
                        }

                        const reportTitle = getStatisticsReportTitle();
                        let fullTitle = reportTitle;
                
                        // Add title to top of PDF
                        doc.content.splice(0, 0, {
                            text: fullTitle,
                            margin: [0, 0, 0, 12],
                            alignment: 'center',
                            fontSize: 14
                        });
                
                        // Adjust column widths dynamically
                        const colCount = $('#jobDetailsTable thead th:visible').length;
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
                        const reportTitle = getStatisticsReportTitle();
                        let parts = [reportTitle];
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
                                report_type: getStatisticsReportTitle(),
                                date_range: getStatisticsDateRangeText(),
                                nonce: exportLogger.nonce
                            });
                        }

                        const reportTitle = getStatisticsReportTitle();
                        const fullTitle = reportTitle;
                    
                        const sheet = xlsx.xl.worksheets['sheet1.xml'];
                        if (!sheet) {
                            console.error('Worksheet "sheet1.xml" not found.');
                            return;
                        }
                    
                        const sheetData = sheet.getElementsByTagName('sheetData')[0];
                        const rows = sheetData.getElementsByTagName('row');
                    
                        // Shift existing rows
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
                    
                        // Namespace
                        const xmlNS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
                    
                        // Fallback to document.implementation.createDocument if ownerDocument is null
                        const doc = sheet.ownerDocument || document.implementation.createDocument(xmlNS, null);
                    
                        const headerRow = doc.createElementNS(xmlNS, 'row');
                        headerRow.setAttribute('r', '1');
                    
                        const cell = doc.createElementNS(xmlNS, 'c');
                        cell.setAttribute('t', 'inlineStr');
                        cell.setAttribute('r', 'A1');
                    
                        const isNode = doc.createElementNS(xmlNS, 'is');
                        const tNode = doc.createElementNS(xmlNS, 't');
                        tNode.textContent = fullTitle;
                    
                        isNode.appendChild(tNode);
                        cell.appendChild(isNode);
                        headerRow.appendChild(cell);
                    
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
        
        // Modify search input icon for this table
        customizeSearchInput('#jobDetailsTable');
    }
    
    function initializeStatisticsReportTable() {
        var statisticsReportTable = $("#statisticsReportTable").DataTable({
            responsive: true,
            autoWidth: true, 
            columnDefs: [
                { targets: "_all", className: "dt-responsive" }
            ],
            dom: "<'report_table_top'<'row report_table_top_inr'<'col-6 toolbar'><'col-6 export-btn text-right'B>>" +
                "<'report_table_second row'<'col-6 search-row'f><'col-6 report_table_length'il>>>" +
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
                        const reportTitle = getStatisticsReportTitle();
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
                        // Log export activity FIRST
                        if (typeof exportLogger !== 'undefined') {
                            $.post(exportLogger.ajax_url, {
                                action: 'log_export_activity',
                                export_type: 'PDF',
                                report_type: getStatisticsReportTitle(),
                                date_range: getStatisticsDateRangeText(),
                                nonce: exportLogger.nonce
                            });
                        }

                        const reportTitle = getStatisticsReportTitle();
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
                        const colCount = $('#statisticsReportTable thead th:visible').length;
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
                        const reportTitle = getStatisticsReportTitle();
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
                                report_type: getStatisticsReportTitle(),
                                date_range: getStatisticsDateRangeText(),
                                nonce: exportLogger.nonce
                            });
                        }

                        const reportTitle = getStatisticsReportTitle();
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
                
                        // Namespace
                        const xmlNS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
                    
                        // Fallback to document.implementation.createDocument if ownerDocument is null
                        const doc = sheet.ownerDocument || document.implementation.createDocument(xmlNS, null);
                    
                        const headerRow = doc.createElementNS(xmlNS, 'row');
                        headerRow.setAttribute('r', '1');
                    
                        const cell = doc.createElementNS(xmlNS, 'c');
                        cell.setAttribute('t', 'inlineStr');
                        cell.setAttribute('r', 'A1');
                    
                        const isNode = doc.createElementNS(xmlNS, 'is');
                        const tNode = doc.createElementNS(xmlNS, 't');
                        tNode.textContent = fullTitle;
                    
                        isNode.appendChild(tNode);
                        cell.appendChild(isNode);
                        headerRow.appendChild(cell);
                    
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
            },
        drawCallback: function(settings) {
            // Update total jobs count when table is redrawn (filtered)
            updateTotalJobsCount(this);

            // Get the current category filter from URL or dropdown
            var urlParams = new URLSearchParams(window.location.search);
            var categoryId = urlParams.get('category_id');
            var selectedCategory = categoryId || $('.report_category_value').val();
            
            if (selectedCategory && selectedCategory !== '0') {
                const columnToFilter = (dropdownRow === 2) ? 2 : 1;
                
                // Only apply the filter if it's not already applied
                if (statisticsReportTable.column(columnToFilter).search() !== selectedCategory) {
                    statisticsReportTable.column(columnToFilter).search(selectedCategory).draw(false);
                }
                
                // Update the dropdown to show the selected value
                $('.report_category_value').val(selectedCategory);
            }
        }
    });
        
        
    if (statisticsReportTable.columns().count() > 1) {
        const columnToFilter = (dropdownRow === 2) ? 2 : 1;
        var label = typeof dropdownTitle !== 'undefined' ? dropdownTitle : 'All Categories';
        var statisticsFilter = $('<select class="form-control report_category_value"><option value="0">' + label + '</option></select>')
            .on("change", function() {
                const selectedValue = $(this).val();
                statisticsReportTable.column(columnToFilter).search(selectedValue).draw();
                
                // Update the URL to include the category filter
                const url = new URL(window.location.href);
                if (selectedValue && selectedValue !== '0') {
                    url.searchParams.set('category_id', selectedValue);
                } else {
                    url.searchParams.delete('category_id');
                }
                window.history.pushState({}, '', url.toString());
            });
        
        statisticsReportTable.column(columnToFilter).data().unique().sort().each(function(d) {
            statisticsFilter.append('<option value="' + d + '">' + d + '</option>');
        });
        
        // Set the initial selected value if there's a category filter in the URL
        var urlParams = new URLSearchParams(window.location.search);
        var categoryId = urlParams.get('category_id');
        if (categoryId) {
            statisticsFilter.val(categoryId);
            statisticsReportTable.column(columnToFilter).search(categoryId).draw();
        }
        
        $(".toolbar").html(statisticsFilter);
    }
    
    // Modify search input icon for this table
    customizeSearchInput('#statisticsReportTable');
}

    function updateTotalJobsCount(table) {
        var api = table.api ? table.api() : $(table).DataTable();
        var total = 0;
        
        // Sum the job counts from the visible rows (column index 3 for job count)
        api.rows({ search: 'applied' }).every(function() {
            var data = this.data();
            total += parseInt(data[3]) || 0;
        });
        
        // Update the total in the title
        var $titleSpan = $('.statistics-page-title h1 span');
        var currentText = $titleSpan.text();
        var newText = currentText.replace(/Total Jobs: \d+/, 'Total Jobs: ' + total);
        $titleSpan.text(newText);
    }
    
    function customizeSearchInput(tableSelector) {
        let searchBox = $(tableSelector + "_filter input");
        let searchLabel = $(tableSelector + "_filter label");
        
        searchBox.addClass("form-control").wrap('<div class="search-wrapper"></div>');
        $(".search-wrapper").prepend('<i class="fa-solid fa-magnifying-glass"></i>');
        
        // Move elements to their proper places
        $(tableSelector + "_filter").appendTo($(tableSelector + "_wrapper .report_table_second .search-row"));
        $(tableSelector + "_length").appendTo($(tableSelector + "_wrapper .report_table_second .report_table_length"));
    }
    
    // Initialize DataTables when page loads
    initializeDataTables();
});