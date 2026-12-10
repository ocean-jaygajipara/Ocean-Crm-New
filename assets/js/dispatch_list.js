/**
 * Dispatch list — DataTable + filters
 */
(function () {
    if (!(window.jQuery && jQuery.fn.DataTable && document.getElementById('dispatchTable'))) {
        return;
    }

    var filterState = { record_status: 'active', sales_status_id: '', q: '' };

    function readFilters() {
        filterState.record_status = (jQuery('#flt_record_status').val() || 'active').toString();
        filterState.sales_status_id = (jQuery('#flt_sales_status_id').val() || '').toString();
        filterState.q = (jQuery('#flt_q').val() || '').toString().trim();
    }

    var table = jQuery('#dispatchTable').DataTable({
        processing: false,
        serverSide: false,
        autoWidth: false,
        pageLength: 10,
        order: [[1, 'desc']],
        ajax: {
            url: window.DISPATCH_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.record_status = filterState.record_status || 'active';
                d.sales_status_id = filterState.sales_status_id || '';
                d.q = filterState.q || '';
            },
            dataSrc: 'data'
        },
        columnDefs: [
            { orderable: false, searchable: false, targets: [0, 8] },
            { className: 'text-center', targets: [0, 6, 7, 8] },
            { width: '42px', targets: 0 },
            { width: '70px', targets: 6 },
            { width: '78px', targets: 8 }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching dispatches found',
            emptyTable: 'No dispatches yet',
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
                .attr('placeholder', 'Search dispatches...')
                .addClass('crm-dt-search');
        }
    });

    function setFilterVisible(show) {
        var card = document.getElementById('dispatchFilterCard');
        var btn = document.getElementById('dispatchFilterToggle');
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

    jQuery('#dispatchFilterToggle').on('click', function () {
        var card = document.getElementById('dispatchFilterCard');
        setFilterVisible(card && card.hasAttribute('hidden'));
    });

    jQuery('#dispatchFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });

    jQuery('#dispatchFilterReset').on('click', function () {
        jQuery('#dispatchFilterForm')[0].reset();
        if (jQuery('#flt_record_status').length) jQuery('#flt_record_status').val('active');
        readFilters();
        table.ajax.reload();
    });

    function ajaxAction(href, okMsg) {
        var url = href + (href.indexOf('?') >= 0 ? '&' : '?') + 'ajax=1';
        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || okMsg);
                    table.ajax.reload(null, false);
                } else if (window.toastr) {
                    toastr.error((data && data.message) || 'Action failed.');
                }
            })
            .catch(function () {
                if (window.toastr) toastr.error('Network error.');
            });
    }

    function closeActionMenus() {
        jQuery('#dispatchTable .crm-action-menu').removeClass('is-open')
            .find('.crm-action-dropdown').attr('hidden', 'hidden');
        jQuery('#dispatchTable .crm-action-dots').attr('aria-expanded', 'false');
    }

    jQuery(document).on('click', '#dispatchTable .crm-action-dots', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var menu = this.parentNode;
        var open = menu && menu.classList.contains('is-open');
        closeActionMenus();
        if (!open && menu) {
            menu.classList.add('is-open');
            var dd = menu.querySelector('.crm-action-dropdown');
            if (dd) dd.removeAttribute('hidden');
            this.setAttribute('aria-expanded', 'true');
        }
    });

    jQuery(document).on('click', function () {
        closeActionMenus();
    });

    jQuery(document).on('click', '#dispatchTable .crm-action-dropdown', function (e) {
        e.stopPropagation();
    });

    jQuery(document).on('click', '#dispatchTable .btn-delete', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var href = this.getAttribute('href');
        var name = this.getAttribute('data-name') || 'this dispatch';
        var go = function () { ajaxAction(href, 'Dispatch deleted. Stock returned to warehouse.'); };
        if (window.CrmConfirm && typeof window.CrmConfirm.open === 'function') {
            window.CrmConfirm.open({ title: 'Delete Dispatch', message: 'Delete ' + name + '?', confirmText: 'Delete', onConfirm: go });
        } else if (window.confirm('Delete ' + name + '?')) {
            go();
        }
    });

    jQuery(document).on('click', '#dispatchTable .btn-restore', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var href = this.getAttribute('href');
        var name = this.getAttribute('data-name') || 'this dispatch';
        var go = function () { ajaxAction(href, 'Dispatch restored.'); };
        if (window.CrmConfirm && typeof window.CrmConfirm.open === 'function') {
            window.CrmConfirm.open({ title: 'Restore Dispatch', message: 'Restore ' + name + '?', confirmText: 'Restore', onConfirm: go });
        } else if (window.confirm('Restore ' + name + '?')) {
            go();
        }
    });

    jQuery(document).on('click', '#dispatchTable .js-dispatch-set-status', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (!window.DISPATCH_STATUS_URL) {
            return;
        }
        var btn = this;
        var id = parseInt(btn.getAttribute('data-id') || '0', 10);
        var statusId = parseInt(btn.getAttribute('data-status-id') || '0', 10);
        if (!id || !statusId) {
            return;
        }
        btn.disabled = true;
        var body = new FormData();
        body.append('id', String(id));
        body.append('status_id', String(statusId));
        fetch(window.DISPATCH_STATUS_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            body: body
        })
            .then(function (res) {
                return res.json().then(function (data) {
                    return { data: data };
                });
            })
            .then(function (pack) {
                var data = pack.data || {};
                btn.disabled = false;
                jQuery('#dispatchTable .crm-action-menu').removeClass('is-open')
                    .find('.crm-action-dropdown').attr('hidden', 'hidden');
                jQuery('#dispatchTable .crm-action-dots').attr('aria-expanded', 'false');
                if (data.ok) {
                    if (window.toastr) toastr.success(data.message || 'Status updated.');
                    table.ajax.reload(null, false);
                } else if (window.toastr) {
                    toastr.error(data.message || data.error || 'Status update failed.');
                }
            })
            .catch(function () {
                btn.disabled = false;
                if (window.toastr) toastr.error('Network error.');
            });
    });

})();
