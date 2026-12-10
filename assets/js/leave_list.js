/**
 * Leave Application list — DataTables + auto-filter + Approve/Reject + Export/Print
 */
(function () {
    if (!window.jQuery || !jQuery.fn.DataTable || !document.getElementById('leaveTable')) {
        return;
    }

    var filterState = {
        date_from: '',
        date_to: '',
        user_id: '',
        leave_type_id: '',
        approval_status: ''
    };

    function readFilters() {
        filterState.date_from = jQuery('#flt_date_from').val() || '';
        filterState.date_to = jQuery('#flt_date_to').val() || '';
        filterState.user_id = jQuery('#flt_user_id').val() || '';
        filterState.leave_type_id = jQuery('#flt_leave_type_id').val() || '';
        filterState.approval_status = jQuery('#flt_approval').val() || '';
    }

    if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
        window.CrmSelect2.init(jQuery('#leaveFilterCard'));
    }

    var table = jQuery('#leaveTable').DataTable({
        processing: true,
        serverSide: false,
        paging: true,
        scrollX: false,
        pageLength: 25,
        order: [],
        ajax: {
            url: window.LEAVE_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.date_from = filterState.date_from || '';
                d.date_to = filterState.date_to || '';
                d.user_id = filterState.user_id || '';
                d.leave_type_id = filterState.leave_type_id || '';
                d.approval_status = filterState.approval_status || '';
            },
            dataSrc: 'data'
        },
        columnDefs: [
            { orderable: false, searchable: false, targets: [0, 7] },
            { className: 'text-center', targets: [0, 6, 7] },
            { width: '46px', targets: 0 },
            { width: '70px', targets: 7 }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching leave applications found',
            emptyTable: 'No leave applications yet',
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
        var card = document.getElementById('leaveFilterCard');
        var btn = document.getElementById('leaveFilterToggle');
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
        var wrap = document.getElementById('leaveSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('leaveSettingsBtn');
        if (menu) menu.setAttribute('hidden', 'hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        wrap.classList.remove('is-open');
    }

    function toggleSettingsMenu() {
        var wrap = document.getElementById('leaveSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('leaveSettingsBtn');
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
        var headers = ['Sr.', 'Team Person', 'Leave Type', 'From Date', 'To Date', 'Reject Reason', 'Status'];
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
        a.download = 'leave-export-' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '.csv';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
        if (window.toastr) toastr.success('Excel export downloaded.');
    }

    function printList() {
        closeSettingsMenu();
        var headers = ['Sr.', 'Team Person', 'Leave Type', 'From Date', 'To Date', 'Reject Reason', 'Status'];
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
            '<!DOCTYPE html><html><head><title>Leave Applications</title>' +
            '<style>body{font-family:Calibri,Arial,sans-serif;padding:16px;color:#0f172a}' +
            'h1{font-size:18px;margin:0 0 12px}table{width:100%;border-collapse:collapse;font-size:12px}' +
            'th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left}th{background:#f1f5f9}</style></head><body>' +
            '<h1>Leave Applications</h1><table><thead><tr>' +
            headers.map(function (h) { return '<th>' + h + '</th>'; }).join('') +
            '</tr></thead><tbody>' + bodyRows.join('') + '</tbody></table>' +
            '<script>window.onload=function(){window.print();};<\/script></body></html>'
        );
        win.document.close();
    }

    jQuery('#leaveFilterToggle').on('click', function () {
        var card = document.getElementById('leaveFilterCard');
        setFilterVisible(card ? card.hasAttribute('hidden') : false);
    });
    jQuery('#leaveSettingsBtn').on('click', function (e) {
        e.stopPropagation();
        toggleSettingsMenu();
    });
    document.addEventListener('click', function (e) {
        var wrap = document.getElementById('leaveSettingsMenu');
        if (wrap && !wrap.contains(e.target)) closeSettingsMenu();
    });
    jQuery('#leaveExportBtn').on('click', exportExcel);
    jQuery('#leavePrintBtn').on('click', printList);

    jQuery('#leaveFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });
    jQuery('#leaveFilterReset').on('click', function () {
        var form = document.getElementById('leaveFilterForm');
        if (form) form.reset();
        filterState = { date_from: '', date_to: '', user_id: '', leave_type_id: '', approval_status: '' };
        if (jQuery('#flt_user_id').length) jQuery('#flt_user_id').val('').trigger('change');
        if (jQuery('#flt_leave_type_id').length) jQuery('#flt_leave_type_id').val('').trigger('change');
        if (jQuery('#flt_approval').length) jQuery('#flt_approval').val('').trigger('change');
        table.ajax.reload();
    });

    // Status dropdown toggle
    jQuery(document).on('click', '.exp-status-btn', function (e) {
        e.stopPropagation();
        var menu = jQuery(this).siblings('.exp-status-menu');
        jQuery('.exp-status-menu').not(menu).attr('hidden', 'hidden');
        menu.is('[hidden]') ? menu.removeAttr('hidden') : menu.attr('hidden', 'hidden');
    });
    jQuery(document).on('click', function () {
        jQuery('.exp-status-menu').attr('hidden', 'hidden');
    });

    // Approve — direct (no remarks)
    jQuery(document).on('click', '.js-leave-pass', function () {
        jQuery('.exp-status-menu').attr('hidden', 'hidden');
        var id = jQuery(this).data('id');
        if (!id) return;
        var fd = new FormData();
        fd.append('id', id);
        fd.append('approval_status', 'approved');
        fd.append('remarks', '');
        fetch(window.LEAVE_STATUS_URL, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || 'Leave approved.');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error((data && data.message) || 'Failed.');
                }
            })
            .catch(function () { if (window.toastr) toastr.error('Network error.'); });
    });

    // Reject — reason required
    jQuery(document).on('click', '.js-leave-reject', function () {
        jQuery('.exp-status-menu').attr('hidden', 'hidden');
        jQuery('#leaveRejectId').val(jQuery(this).data('id'));
        jQuery('#leaveRejectReason').val('');
        jQuery('#leaveRejectModal').removeAttr('hidden');
        jQuery('#leaveRejectReason').focus();
    });
    jQuery('#leaveRejectClose, #leaveRejectCancel').on('click', function () {
        jQuery('#leaveRejectModal').attr('hidden', 'hidden');
    });
    jQuery('#leaveRejectForm').on('submit', function (e) {
        e.preventDefault();
        var reason = jQuery.trim(jQuery('#leaveRejectReason').val() || '');
        if (!reason) {
            if (window.toastr) toastr.error('Rejection reason is required.');
            jQuery('#leaveRejectReason').focus();
            return;
        }
        var fd = new FormData();
        fd.append('id', jQuery('#leaveRejectId').val());
        fd.append('approval_status', 'rejected');
        fd.append('remarks', reason);
        fetch(window.LEAVE_STATUS_URL, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    jQuery('#leaveRejectModal').attr('hidden', 'hidden');
                    if (window.toastr) toastr.success(data.message || 'Leave rejected.');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error((data && data.message) || 'Failed.');
                }
            })
            .catch(function () { if (window.toastr) toastr.error('Network error.'); });
    });

    jQuery(document).on('click', '.js-leave-delete', function () {
        var id = jQuery(this).data('id');
        if (!id || !window.LEAVE_DELETE_URL) return;
        if (!confirm('Are you sure you want to delete this leave application?')) return;
        var fd = new FormData();
        fd.append('id', id);
        fetch(window.LEAVE_DELETE_URL, {
            method: 'POST',
            credentials: 'same-origin',
            body: fd
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || 'Deleted.');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error((data && data.message) || 'Failed.');
                }
            })
            .catch(function () {
                if (window.toastr) toastr.error('Network error.');
            });
    });
})();

