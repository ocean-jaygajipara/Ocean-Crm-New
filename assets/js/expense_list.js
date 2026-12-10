/**
 * Expense list — DataTables + auto-filter + Approve/Reject + Export/Print
 */
(function () {
    if (!window.jQuery || !jQuery.fn.DataTable || !document.getElementById('expenseTable')) {
        return;
    }

    var filterState = {
        date_from: '',
        date_to: '',
        user_id: '',
        expense_category_id: '',
        approval_status: ''
    };

    function readFilters() {
        filterState.date_from = jQuery('#flt_date_from').val() || '';
        filterState.date_to = jQuery('#flt_date_to').val() || '';
        filterState.user_id = jQuery('#flt_user_id').val() || '';
        filterState.expense_category_id = jQuery('#flt_cat_id').val() || '';
        filterState.approval_status = jQuery('#flt_approval').val() || '';
    }

    if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
        window.CrmSelect2.init(jQuery('#expFilterCard'));
    }

    var table = jQuery('#expenseTable').DataTable({
        processing: true,
        serverSide: false,
        paging: true,
        scrollX: false,
        pageLength: 25,
        order: [],
        ajax: {
            url: window.EXPENSE_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.date_from = filterState.date_from || '';
                d.date_to = filterState.date_to || '';
                d.user_id = filterState.user_id || '';
                d.expense_category_id = filterState.expense_category_id || '';
                d.approval_status = filterState.approval_status || '';
            },
            dataSrc: 'data'
        },
        columnDefs: [
            { orderable: false, searchable: false, targets: [0, 8] },
            { className: 'text-center', targets: [0, 7] },
            { className: 'crm-col-action text-center', targets: 8 },
            { width: '46px', targets: 0 },
            { width: '96px', targets: 8 }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching expenses found',
            emptyTable: 'No expenses yet',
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
        var card = document.getElementById('expFilterCard');
        var btn = document.getElementById('expFilterToggle');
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
        var wrap = document.getElementById('expSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('expSettingsBtn');
        if (menu) menu.setAttribute('hidden', 'hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        wrap.classList.remove('is-open');
    }

    function toggleSettingsMenu() {
        var wrap = document.getElementById('expSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('expSettingsBtn');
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
        var headers = ['Sr.', 'Date', 'Team Person', 'Category', 'Sub Category', 'Req. Amt.', 'Pass Amt.', 'Status'];
        var rows = [];
        table.rows({ search: 'applied' }).every(function (rowIdx) {
            var d = this.data() || [];
            var line = [];
            for (var c = 0; c < 8; c++) {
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
        a.download = 'expense-export-' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '.csv';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
        if (window.toastr) toastr.success('Excel export downloaded.');
    }

    function printList() {
        closeSettingsMenu();
        var headers = ['Sr.', 'Date', 'Team Person', 'Category', 'Sub Category', 'Req. Amt.', 'Pass Amt.', 'Status'];
        var bodyRows = [];
        table.rows({ search: 'applied' }).every(function (rowIdx) {
            var d = this.data() || [];
            var tds = '';
            for (var c = 0; c < 8; c++) {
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
            '<!DOCTYPE html><html><head><title>Expenses</title>' +
            '<style>body{font-family:Calibri,Arial,sans-serif;padding:16px;color:#0f172a}' +
            'h1{font-size:18px;margin:0 0 12px}table{width:100%;border-collapse:collapse;font-size:12px}' +
            'th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left}th{background:#f1f5f9}</style></head><body>' +
            '<h1>Team Expenses</h1><table><thead><tr>' +
            headers.map(function (h) { return '<th>' + h + '</th>'; }).join('') +
            '</tr></thead><tbody>' + bodyRows.join('') + '</tbody></table>' +
            '<script>window.onload=function(){window.print();};<\/script></body></html>'
        );
        win.document.close();
    }

    jQuery('#expFilterToggle').on('click', function () {
        var card = document.getElementById('expFilterCard');
        setFilterVisible(card ? card.hasAttribute('hidden') : false);
    });
    jQuery('#expSettingsBtn').on('click', function (e) {
        e.stopPropagation();
        toggleSettingsMenu();
    });
    document.addEventListener('click', function (e) {
        var wrap = document.getElementById('expSettingsMenu');
        if (wrap && !wrap.contains(e.target)) closeSettingsMenu();
    });
    jQuery('#expExportBtn').on('click', exportExcel);
    jQuery('#expPrintBtn').on('click', printList);

    jQuery('#expFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });
    jQuery('#expFilterReset').on('click', function () {
        var form = document.getElementById('expFilterForm');
        if (form) form.reset();
        filterState = { date_from: '', date_to: '', user_id: '', expense_category_id: '', approval_status: '' };
        if (jQuery('#flt_user_id').length) jQuery('#flt_user_id').val('').trigger('change');
        if (jQuery('#flt_cat_id').length) jQuery('#flt_cat_id').val('').trigger('change');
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

    // Pass modal
    jQuery(document).on('click', '.js-exp-pass', function () {
        jQuery('.exp-status-menu').attr('hidden', 'hidden');
        var id = jQuery(this).data('id');
        jQuery('#expPassId').val(id);
        jQuery('#expPassAmount').val('');
        jQuery('#expPassModal').removeAttr('hidden');
        jQuery('#expPassAmount').focus();
    });
    jQuery('#expPassClose, #expPassCancel').on('click', function () {
        jQuery('#expPassModal').attr('hidden', 'hidden');
    });
    jQuery('#expPassForm').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData();
        fd.append('id', jQuery('#expPassId').val());
        fd.append('approval_status', 'approved');
        fd.append('pass_amount', jQuery('#expPassAmount').val());
        fetch(window.EXPENSE_STATUS_URL, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                jQuery('#expPassModal').attr('hidden', 'hidden');
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || 'Expense approved.');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error((data && data.message) || 'Failed.');
                }
            })
            .catch(function () { if (window.toastr) toastr.error('Network error.'); });
    });

    // Reject modal
    jQuery(document).on('click', '.js-exp-reject', function () {
        jQuery('.exp-status-menu').attr('hidden', 'hidden');
        jQuery('#expRejectId').val(jQuery(this).data('id'));
        jQuery('#expRejectReason').val('');
        jQuery('#expRejectModal').removeAttr('hidden');
        jQuery('#expRejectReason').focus();
    });
    jQuery('#expRejectClose, #expRejectCancel').on('click', function () {
        jQuery('#expRejectModal').attr('hidden', 'hidden');
    });
    jQuery('#expRejectForm').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData();
        fd.append('id', jQuery('#expRejectId').val());
        fd.append('approval_status', 'rejected');
        fd.append('remarks', jQuery('#expRejectReason').val());
        fetch(window.EXPENSE_STATUS_URL, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                jQuery('#expRejectModal').attr('hidden', 'hidden');
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || 'Expense rejected.');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error((data && data.message) || 'Failed.');
                }
            })
            .catch(function () { if (window.toastr) toastr.error('Network error.'); });
    });

    // Delete
    jQuery(document).on('click', '.js-exp-delete', function () {
        var id = jQuery(this).data('id');
        if (!confirm('Are you sure you want to delete this expense?')) return;
        var fd = new FormData();
        fd.append('id', id);
        fetch(window.EXPENSE_DELETE_URL, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || 'Deleted.');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error((data && data.message) || 'Failed.');
                }
            })
            .catch(function () { if (window.toastr) toastr.error('Network error.'); });
    });
})();

