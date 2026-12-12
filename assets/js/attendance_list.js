/**
 * Team Attendance list — DataTables + auto-filter + Excel / Print
 */
(function () {
    if (!window.jQuery || !jQuery.fn.DataTable || !document.getElementById('attendanceTable')) {
        return;
    }

    var filterState = {
        date_from: '',
        date_to: '',
        user_id: '',
        attendance_status: '',
        q: ''
    };

    function readFilters() {
        filterState.date_from = jQuery('#flt_date_from').val() || '';
        filterState.date_to = jQuery('#flt_date_to').val() || '';
        filterState.user_id = jQuery('#flt_user_id').val() || '';
        filterState.attendance_status = jQuery('#flt_att_status').val() || '';
    }

    if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
        window.CrmSelect2.init(jQuery('#attFilterCard'));
    }

    var table = jQuery('#attendanceTable').DataTable({
        processing: true,
        serverSide: false,
        paging: true,
        scrollX: false,
        pageLength: 25,
        order: [],
        ajax: {
            url: window.ATTENDANCE_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.date_from = filterState.date_from || '';
                d.date_to = filterState.date_to || '';
                d.user_id = filterState.user_id || '';
                d.attendance_status = filterState.attendance_status || '';
                d.q = filterState.q || '';
            },
            dataSrc: 'data'
        },
        columnDefs: [
            { orderable: false, searchable: false, targets: [0, 7] },
            { className: 'text-center', targets: [0, 3, 4, 5, 6, 7] },
            { width: '46px', targets: 0 },
            { width: '60px', targets: 7 }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching attendance found',
            emptyTable: 'No attendance yet',
            paginate: {
                previous: '<i class="fa-solid fa-chevron-left"></i>',
                next: '<i class="fa-solid fa-chevron-right"></i>'
            }
        },
        dom: '<"crm-dt-toolbar"<"crm-dt-left"l><"crm-dt-right"f>>rt<"crm-dt-footer"<"crm-dt-info"i><"crm-dt-pager"p>>',
        drawCallback: function () {
            var api = this.api();
            var info = api.page.info();
            api.column(0, { page: 'current' }).nodes().each(function (cell, i) {
                cell.innerHTML = '<span class="crm-sr">' + (info.start + i + 1) + '</span>';
            });
            jQuery(api.table().container()).find('.dataTables_filter input')
                .attr('placeholder', 'Search...')
                .addClass('crm-dt-search');
        }
    });

    function setFilterVisible(show) {
        var card = document.getElementById('attFilterCard');
        var btn = document.getElementById('attFilterToggle');
        if (!card || !btn) return;
        if (show) {
            card.removeAttribute('hidden');
            btn.classList.add('is-active');
            btn.setAttribute('aria-expanded', 'true');
        } else {
            card.setAttribute('hidden', 'hidden');
            btn.classList.remove('is-active');
            btn.setAttribute('aria-expanded', 'false');
        }
    }

    function closeSettingsMenu() {
        var wrap = document.getElementById('attSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('attSettingsBtn');
        if (menu) menu.setAttribute('hidden', 'hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        wrap.classList.remove('is-open');
    }

    function toggleSettingsMenu() {
        var wrap = document.getElementById('attSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('attSettingsBtn');
        if (!menu || !btn) return;
        var open = !menu.hasAttribute('hidden');
        if (open) closeSettingsMenu();
        else {
            menu.removeAttribute('hidden');
            btn.setAttribute('aria-expanded', 'true');
            wrap.classList.add('is-open');
        }
    }

    function cellPlainText(html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = html == null ? '' : String(html);
        return String(tmp.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function exportExcel() {
        closeSettingsMenu();
        var headers = ['Sr.', 'Date', 'Team Person', 'Status', 'Punch In', 'Punch Out', 'Working Hours'];
        var rows = [];
        table.rows({ search: 'applied' }).every(function (rowIdx) {
            var d = this.data() || [];
            var line = [];
            for (var c = 0; c < 7; c++) {
                line.push(c === 0 ? String(rowIdx + 1) : cellPlainText(d[c]));
            }
            rows.push(line);
        });
        function csvEscape(v) {
            var s = String(v == null ? '' : v);
            if (/[",\n\r]/.test(s)) return '"' + s.replace(/"/g, '""') + '"';
            return s;
        }
        var lines = [headers.map(csvEscape).join(',')];
        rows.forEach(function (r) { lines.push(r.map(csvEscape).join(',')); });
        var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'attendance-export-' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '.csv';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
        if (window.toastr) toastr.success('Excel export downloaded.');
    }

    function printList() {
        closeSettingsMenu();
        var headers = ['Sr.', 'Date', 'Team Person', 'Status', 'Punch In', 'Punch Out', 'Working Hours'];
        var bodyRows = [];
        table.rows({ search: 'applied' }).every(function (rowIdx) {
            var d = this.data() || [];
            var tds = '';
            for (var c = 0; c < 7; c++) {
                var txt = c === 0 ? String(rowIdx + 1) : cellPlainText(d[c]);
                tds += '<td>' + jQuery('<div/>').text(txt).html() + '</td>';
            }
            bodyRows.push('<tr>' + tds + '</tr>');
        });
        var win = window.open('', '_blank');
        if (!win) {
            if (window.toastr) toastr.error('Please allow pop-ups to print.');
            return;
        }
        win.document.write(
            '<!DOCTYPE html><html><head><title>Attendance</title>' +
            '<style>body{font-family:Calibri,Arial,sans-serif;padding:16px;color:#0f172a}' +
            'h1{font-size:18px;margin:0 0 12px}table{width:100%;border-collapse:collapse;font-size:12px}' +
            'th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left}th{background:#f1f5f9}</style></head><body>' +
            '<h1>Team Attendance</h1><table><thead><tr>' +
            headers.map(function (h) { return '<th>' + h + '</th>'; }).join('') +
            '</tr></thead><tbody>' + bodyRows.join('') + '</tbody></table>' +
            '<script>window.onload=function(){window.print();};<\/script></body></html>'
        );
        win.document.close();
    }

    jQuery('#attFilterToggle').on('click', function () {
        var card = document.getElementById('attFilterCard');
        setFilterVisible(card ? card.hasAttribute('hidden') : false);
    });
    jQuery('#attSettingsBtn').on('click', function (e) {
        e.stopPropagation();
        toggleSettingsMenu();
    });
    document.addEventListener('click', function (e) {
        var wrap = document.getElementById('attSettingsMenu');
        if (wrap && !wrap.contains(e.target)) closeSettingsMenu();
    });
    jQuery('#attExportBtn').on('click', exportExcel);
    jQuery('#attPrintBtn').on('click', printList);

    jQuery('#attFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });
    jQuery('#attFilterReset').on('click', function () {
        var form = document.getElementById('attFilterForm');
        if (form) form.reset();
        filterState = { date_from: '', date_to: '', user_id: '', attendance_status: '', q: '' };
        if (jQuery('#flt_user_id').length) jQuery('#flt_user_id').val('').trigger('change');
        if (jQuery('#flt_att_status').length) jQuery('#flt_att_status').val('').trigger('change');
        table.ajax.reload();
    });

    // Delete attendance record
    jQuery('#attendanceTable').on('click', '.js-att-delete', function () {
        var btn = jQuery(this);
        var id = btn.data('id');
        var name = btn.data('name') || '';
        if (!confirm('Delete attendance record' + (name ? ' for ' + name : '') + '?')) return;
        jQuery.ajax({
            url: window.ATTENDANCE_AJAX_URL,
            type: 'POST',
            data: { action: 'delete', id: id },
            dataType: 'json',
            success: function (resp) {
                if (resp && resp.success) {
                    table.ajax.reload(null, false);
                    if (window.toastr) toastr.success(resp.message || 'Deleted successfully.');
                } else {
                    if (window.toastr) toastr.error(resp.message || 'Delete failed.');
                }
            },
            error: function () {
                if (window.toastr) toastr.error('Server error.');
            }
        });
    });
})();

