/**
 * Product Stock History list
 */
(function () {
    if (!(window.jQuery && jQuery.fn.DataTable && document.getElementById('productStockHistoryTable'))) {
        return;
    }

    var filterState = {
        warehouse_id: '',
        product_category_id: '',
        product_subcategory_id: '',
        product_id: '',
        date_from: '',
        date_to: '',
        q: '',
        record_status: 'active'
    };

    function fillSelect($el, items, placeholder) {
        var html = '<option value="">' + placeholder + '</option>';
        (items || []).forEach(function (it) {
            html += '<option value="' + it.id + '">' + $('<div/>').text(it.name).html() + '</option>';
        });
        $el.html(html);
    }

    function loadOptions(type, parentId, $target, placeholder, extra) {
        var data = Object.assign({ type: type, parent_id: parentId || 0 }, extra || {});
        return jQuery.getJSON(window.INVENTORY_OPTIONS_URL, data).done(function (res) {
            fillSelect($target, (res && res.items) || [], placeholder);
        });
    }

    function readFilters() {
        filterState.warehouse_id = (jQuery('#flt_warehouse_id').val() || '').toString();
        filterState.product_category_id = (jQuery('#flt_product_category_id').val() || '').toString();
        filterState.product_subcategory_id = (jQuery('#flt_product_subcategory_id').val() || '').toString();
        filterState.product_id = (jQuery('#flt_product_id').val() || '').toString();
        filterState.date_from = (jQuery('#flt_date_from').val() || '').toString();
        filterState.date_to = (jQuery('#flt_date_to').val() || '').toString();
        filterState.q = (jQuery('#flt_q').val() || '').toString().trim();
        filterState.record_status = (jQuery('#flt_record_status').val() || 'active').toString();
    }

    var table = jQuery('#productStockHistoryTable').DataTable({
        processing: false,
        serverSide: false,
        autoWidth: false,
        scrollX: false,
        pageLength: 25,
        order: [[7, 'desc']],
        ajax: {
            url: window.STOCK_HISTORY_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.warehouse_id = filterState.warehouse_id;
                d.product_category_id = filterState.product_category_id;
                d.product_subcategory_id = filterState.product_subcategory_id;
                d.product_id = filterState.product_id;
                d.date_from = filterState.date_from;
                d.date_to = filterState.date_to;
                d.q = filterState.q;
                d.record_status = filterState.record_status;
            },
            dataSrc: 'data'
        },
        columns: [
            { data: 'warehouse_name' },
            { data: 'category_name' },
            { data: 'subcategory_name' },
            { data: 'product_name' },
            { data: 'quantity', className: 'text-center' },
            { data: 'credit', className: 'text-center' },
            { data: 'debit', className: 'text-center' },
            { data: 'entry_date', className: 'crm-col-date text-center' },
            { data: 'remark' },
            { data: 'action', orderable: false, searchable: false, className: 'crm-col-action text-center' }
        ],
        columnDefs: [
            { width: '115px', targets: 0 },
            { width: '120px', targets: 1 },
            { width: '120px', targets: 2 },
            { width: '68px', targets: 4 },
            { width: '60px', targets: 5 },
            { width: '56px', targets: 6 },
            { width: '92px', targets: 7 },
            { width: '60px', targets: 9 },
            {
                targets: [8, 9],
                render: function (data) {
                    return data == null ? '' : data;
                }
            }
        ],
        createdRow: function (row, data) {
            var cls = (data && data.DT_RowClass) ? String(data.DT_RowClass) : '';
            if (!cls) return;
            cls.split(/\s+/).forEach(function (c) {
                if (c) row.classList.add(c);
            });
        },
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching stock history',
            emptyTable: 'No stock history yet',
            paginate: {
                previous: '<i class="fa-solid fa-chevron-left"></i>',
                next: '<i class="fa-solid fa-chevron-right"></i>'
            }
        },
        dom: '<"crm-dt-toolbar"<"crm-dt-left"l><"crm-dt-right"f>>rt<"crm-dt-footer"<"crm-dt-info"i><"crm-dt-pager"p>>',
        drawCallback: function () {
            var api = this.api();
            jQuery(api.table().container()).find('.dataTables_filter input')
                .attr('placeholder', 'Search history...')
                .addClass('crm-dt-search');
        }
    });

    function setFilterVisible(show) {
        var card = document.getElementById('stockHistFilterCard');
        var btn = document.getElementById('stockHistFilterToggle');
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

    jQuery('#stockHistFilterToggle').on('click', function () {
        var card = document.getElementById('stockHistFilterCard');
        setFilterVisible(card && card.hasAttribute('hidden'));
    });

    jQuery('#flt_product_category_id').on('change', function () {
        var catId = jQuery(this).val() || 0;
        loadOptions('subcategory', catId, jQuery('#flt_product_subcategory_id'), 'All Sub Categories');
        loadOptions('product', 0, jQuery('#flt_product_id'), 'All Products', { category_id: catId, subcategory_id: 0 });
    });

    jQuery('#flt_product_subcategory_id').on('change', function () {
        var catId = jQuery('#flt_product_category_id').val() || 0;
        var subId = jQuery(this).val() || 0;
        loadOptions('product', 0, jQuery('#flt_product_id'), 'All Products', {
            category_id: catId,
            subcategory_id: subId
        });
    });

    jQuery('#stockHistFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });

    jQuery('#stockHistFilterReset').on('click', function () {
        jQuery('#stockHistFilterForm')[0].reset();
        if (jQuery('#flt_record_status').length) {
            jQuery('#flt_record_status').val('active');
        }
        fillSelect(jQuery('#flt_product_subcategory_id'), [], 'All Sub Categories');
        fillSelect(jQuery('#flt_product_id'), [], 'All Products');
        readFilters();
        table.ajax.reload();
    });

    function closeActionMenus() {
        jQuery('#productStockHistoryTable .crm-action-menu').removeClass('is-open')
            .find('.crm-action-dropdown').attr('hidden', 'hidden');
        jQuery('#productStockHistoryTable .crm-action-dots').attr('aria-expanded', 'false');
    }

    function ajaxAction(href, okMsg) {
        var url = href + (href.indexOf('?') >= 0 ? '&' : '?') + 'ajax=1';
        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    if (window.toastr) toastr.success(data.message || okMsg);
                    table.ajax.reload(null, false);
                } else if (window.toastr) {
                    toastr.error((data && (data.message || data.error)) || 'Action failed.');
                }
            })
            .catch(function () {
                if (window.toastr) toastr.error('Network error.');
            });
    }

    jQuery(document).on('click', '#productStockHistoryTable .crm-action-dots', function (e) {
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

    jQuery(document).on('click', '#productStockHistoryTable .crm-action-dropdown', function (e) {
        e.stopPropagation();
    });

    jQuery(document).on('click', '#productStockHistoryTable .btn-delete', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var href = this.getAttribute('href');
        var name = this.getAttribute('data-name') || 'this stock history';
        var go = function () { ajaxAction(href, 'Stock history soft-deleted. Stock reversed.'); };
        if (window.ConfirmDelete && typeof ConfirmDelete.ask === 'function') {
            ConfirmDelete.ask(
                'Soft-delete "' + name + '"? Stock will be reversed. You can restore it later from Inactive.',
                go,
                { title: 'Soft Delete?', yesLabel: 'Yes, Soft Delete' }
            );
        } else if (window.confirm('Soft-delete ' + name + '? Stock will be reversed.')) {
            go();
        }
    });

    jQuery(document).on('click', '#productStockHistoryTable .btn-restore', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var href = this.getAttribute('href');
        var name = this.getAttribute('data-name') || 'this stock history';
        var go = function () { ajaxAction(href, 'Stock history restored.'); };
        if (window.ConfirmDelete && typeof ConfirmDelete.ask === 'function') {
            ConfirmDelete.ask(
                'Restore "' + name + '"? Stock movement will be applied again.',
                go,
                {
                    title: 'Restore?',
                    yesHtml: '<i class="fa-solid fa-rotate-left"></i> Yes, Restore',
                    iconClass: 'fa-solid fa-rotate-left',
                    tone: 'brand'
                }
            );
        } else if (window.confirm('Restore ' + name + '?')) {
            go();
        }
    });

})();
