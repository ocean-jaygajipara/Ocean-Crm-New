/**
 * Product Stock list — load all on open; filters optional
 */
(function () {
    if (!(window.jQuery && jQuery.fn.DataTable && document.getElementById('productStockTable'))) {
        return;
    }

    var filterState = {
        warehouse_id: '',
        product_category_id: '',
        product_subcategory_id: '',
        product_id: '',
        q: ''
    };

    function fillSelect($el, items, placeholder, selected) {
        var html = '<option value="">' + placeholder + '</option>';
        (items || []).forEach(function (it) {
            var sel = String(it.id) === String(selected || '') ? ' selected' : '';
            html += '<option value="' + it.id + '"' + sel + '>' + $('<div/>').text(it.name).html() + '</option>';
        });
        $el.html(html);
    }

    function loadOptions(type, parentId, $target, placeholder, extra) {
        var data = Object.assign({ type: type, parent_id: parentId || 0 }, extra || {});
        return jQuery.getJSON(window.INVENTORY_OPTIONS_URL, data).done(function (res) {
            fillSelect($target, (res && res.items) || [], placeholder, '');
        });
    }

    function readFilters() {
        filterState.warehouse_id = (jQuery('#flt_warehouse_id').val() || '').toString();
        filterState.product_category_id = (jQuery('#flt_product_category_id').val() || '').toString();
        filterState.product_subcategory_id = (jQuery('#flt_product_subcategory_id').val() || '').toString();
        filterState.product_id = (jQuery('#flt_product_id').val() || '').toString();
        filterState.q = (jQuery('#flt_q').val() || '').toString().trim();
    }

    var table = jQuery('#productStockTable').DataTable({
        processing: false,
        serverSide: false,
        autoWidth: false,
        scrollX: false,
        pageLength: 25,
        order: [[0, 'asc']],
        ajax: {
            url: window.PRODUCT_STOCK_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.warehouse_id = filterState.warehouse_id;
                d.product_category_id = filterState.product_category_id;
                d.product_subcategory_id = filterState.product_subcategory_id;
                d.product_id = filterState.product_id;
                d.q = filterState.q;
            },
            dataSrc: 'data'
        },
        columns: [
            { data: 'warehouse_name' },
            { data: 'category_name' },
            { data: 'subcategory_name' },
            { data: 'product_name' },
            { data: 'product_code' },
            { data: 'qty', className: 'text-center', orderable: false },
            { data: 'min_stock', className: 'text-center' },
            { data: 'max_stock', className: 'text-center' }
        ],
        columnDefs: [
            { width: '130px', targets: 5 }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching stock records',
            emptyTable: 'No stock records yet',
            paginate: {
                previous: '<i class="fa-solid fa-chevron-left"></i>',
                next: '<i class="fa-solid fa-chevron-right"></i>'
            }
        },
        dom: '<"crm-dt-toolbar"<"crm-dt-left"l><"crm-dt-right"f>>rt<"crm-dt-footer"<"crm-dt-info"i><"crm-dt-pager"p>>',
        drawCallback: function () {
            var api = this.api();
            jQuery(api.table().container()).find('.dataTables_filter input')
                .attr('placeholder', 'Search stock...')
                .addClass('crm-dt-search');
        }
    });

    function setFilterVisible(show) {
        var card = document.getElementById('stockFilterCard');
        var btn = document.getElementById('stockFilterToggle');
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

    jQuery('#stockFilterToggle').on('click', function () {
        var card = document.getElementById('stockFilterCard');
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

    jQuery('#stockFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });

    jQuery('#stockFilterReset').on('click', function () {
        jQuery('#stockFilterForm')[0].reset();
        fillSelect(jQuery('#flt_product_subcategory_id'), [], 'All Sub Categories');
        fillSelect(jQuery('#flt_product_id'), [], 'All Products');
        filterState = {
            warehouse_id: '',
            product_category_id: '',
            product_subcategory_id: '',
            product_id: '',
            q: ''
        };
        table.ajax.reload();
    });

})();
