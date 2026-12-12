/**
 * Customer list — DataTable + filters + three-dot actions
 */
(function () {
    // Toast handled globally by assets/js/global_toast.js (?msg= / CUSTOMER_TOAST_MSG)
    if (!(window.jQuery && jQuery.fn.DataTable && document.getElementById('customerTable'))) {
        return;
    }

    var filterState = {
        customer_type_id: '',
        country_id: '',
        state_id: '',
        city_id: '',
        record_status: 'active',
        q: ''
    };

    if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
        window.CrmSelect2.init(jQuery('#customerFilterForm'));
    }
    if (window.CrmLocationCascade) {
        window.CrmLocationCascade.bind({
            country: '#flt_country_id',
            state: '#flt_state_id',
            city: '#flt_city_id',
            selected: {},
            emptyLabel: 'All'
        });
    }

    function readFilters() {
        filterState.customer_type_id = (jQuery('#flt_customer_type_id').val() || '').toString();
        filterState.country_id = (jQuery('#flt_country_id').val() || '').toString();
        filterState.state_id = (jQuery('#flt_state_id').val() || '').toString();
        filterState.city_id = (jQuery('#flt_city_id').val() || '').toString();
        filterState.record_status = (jQuery('#flt_record_status').val() || 'active').toString();
        filterState.q = (jQuery('#flt_q').val() || '').toString().trim();
    }

    var table = jQuery('#customerTable').DataTable({
        processing: false,
        serverSide: false,
        autoWidth: false,
        scrollX: false,
        pageLength: 10,
        order: [[1, 'desc']],
        ajax: {
            url: window.CUSTOMER_AJAX_URL,
            type: 'POST',
            data: function (d) {
                d.customer_type_id = filterState.customer_type_id || '';
                d.country_id = filterState.country_id || '';
                d.state_id = filterState.state_id || '';
                d.city_id = filterState.city_id || '';
                d.record_status = filterState.record_status || 'active';
                d.q = filterState.q || '';
            },
            dataSrc: 'data'
        },
        columnDefs: [
            { orderable: false, searchable: false, targets: [0, 7] },
            { className: 'text-center', targets: [0, 6, 7] },
            { width: '42px', targets: 0 },
            { width: '78px', targets: 7 }
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search...',
            lengthMenu: '_MENU_ per page',
            info: 'Showing _START_–_END_ of _TOTAL_',
            zeroRecords: 'No matching customers found',
            emptyTable: 'No customers yet',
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
                .attr('placeholder', 'Search customers...')
                .addClass('crm-dt-search');
        }
    });

    function setFilterVisible(show) {
        var card = document.getElementById('customerFilterCard');
        var btn = document.getElementById('customerFilterToggle');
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
        var wrap = document.getElementById('customerSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('customerSettingsBtn');
        if (menu) menu.setAttribute('hidden', 'hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        wrap.classList.remove('is-open');
    }

    function toggleSettingsMenu() {
        var wrap = document.getElementById('customerSettingsMenu');
        if (!wrap) return;
        var menu = wrap.querySelector('.crm-tool-menu');
        var btn = document.getElementById('customerSettingsBtn');
        if (!menu || !btn) return;
        var open = !menu.hasAttribute('hidden');
        if (open) {
            closeSettingsMenu();
        } else {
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

    function exportCustomerExcel() {
        closeSettingsMenu();
        var headers = ['Sr.', 'Customer Code', 'Type', 'Name', 'Company', 'Phone / City', 'Status'];
        var rows = [];
        table.rows({ search: 'applied' }).every(function (rowIdx) {
            var d = this.data() || [];
            var line = [];
            for (var c = 0; c < 7; c++) {
                line.push(cellPlainText(d[c]));
            }
            line[0] = String(rowIdx + 1);
            rows.push(line);
        });
        function csvEscape(v) {
            var s = String(v == null ? '' : v);
            if (/[",\n\r]/.test(s)) return '"' + s.replace(/"/g, '""') + '"';
            return s;
        }
        var lines = [headers.map(csvEscape).join(',')];
        rows.forEach(function (r) { lines.push(r.map(csvEscape).join(',')); });
        var bom = '\uFEFF';
        var blob = new Blob([bom + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        var a = document.createElement('a');
        var stamp = new Date();
        var y = stamp.getFullYear();
        var m = String(stamp.getMonth() + 1).padStart(2, '0');
        var day = String(stamp.getDate()).padStart(2, '0');
        a.href = URL.createObjectURL(blob);
        a.download = 'customer-export-' + y + m + day + '.csv';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
        if (window.toastr) toastr.success('Excel export downloaded.');
    }

    function printCustomerList() {
        closeSettingsMenu();
        var headers = ['Sr.', 'Customer Code', 'Type', 'Name', 'Company', 'Phone / City', 'Status'];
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
            '<!DOCTYPE html><html><head><title>Customer List</title>' +
            '<style>' +
            'body{font-family:Calibri,Arial,sans-serif;padding:16px;color:#0f172a}' +
            'h1{font-size:18px;margin:0 0 12px}' +
            'table{width:100%;border-collapse:collapse;font-size:12px}' +
            'th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left}' +
            'th{background:#f1f5f9}' +
            '@media print{body{padding:0}}' +
            '</style></head><body>' +
            '<h1>Customer List</h1>' +
            '<table><thead><tr>' +
            headers.map(function (h) { return '<th>' + h + '</th>'; }).join('') +
            '</tr></thead><tbody>' + bodyRows.join('') + '</tbody></table>' +
            '</body></html>'
        );
        win.document.close();
        win.focus();
        setTimeout(function () { win.print(); }, 250);
    }

    setFilterVisible(false);
    jQuery('#customerFilterToggle').on('click', function () {
        var card = document.getElementById('customerFilterCard');
        setFilterVisible(!(card && !card.hasAttribute('hidden')));
    });

    jQuery('#customerSettingsBtn').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        toggleSettingsMenu();
    });
    jQuery('#customerExportExcel').on('click', function (e) {
        e.preventDefault();
        exportCustomerExcel();
    });
    jQuery('#customerPrintBtn').on('click', function (e) {
        e.preventDefault();
        printCustomerList();
    });

    jQuery('#customerFilterForm').on('submit', function (e) {
        e.preventDefault();
        readFilters();
        table.ajax.reload();
    });
    jQuery('#customerFilterReset').on('click', function () {
        var form = document.getElementById('customerFilterForm');
        if (form) form.reset();
        if (window.CrmLocationCascade) {
            window.CrmLocationCascade.clearCache();
            window.CrmLocationCascade.bind({
                country: '#flt_country_id',
                state: '#flt_state_id',
                city: '#flt_city_id',
                selected: {},
                emptyLabel: 'All'
            });
        }
        filterState = { customer_type_id: '', country_id: '', state_id: '', city_id: '', record_status: 'active', q: '' };
        if (jQuery('#flt_record_status').length) jQuery('#flt_record_status').val('active').trigger('change');
        if (jQuery('#flt_customer_type_id').length) jQuery('#flt_customer_type_id').val('').trigger('change');
        table.ajax.reload();
    });

    function resetActionDropdown(dd) {
        if (!dd) return;
        dd.setAttribute('hidden', 'hidden');
        dd.classList.remove('is-portal');
        dd.style.position = '';
        dd.style.top = '';
        dd.style.left = '';
        dd.style.right = '';
        dd.style.bottom = '';
        dd.style.zIndex = '';
        dd.style.minWidth = '';
    }

    function positionActionDropdown(btn, dd) {
        if (!btn || !dd) return;
        dd.classList.add('is-portal');
        dd.style.position = 'fixed';
        dd.style.zIndex = '10060';
        dd.style.right = 'auto';
        dd.style.bottom = 'auto';
        dd.removeAttribute('hidden');
        var rect = btn.getBoundingClientRect();
        var w = Math.max(dd.offsetWidth || 168, 168);
        var h = dd.offsetHeight || 160;
        var top = rect.bottom + 6;
        if (top + h > window.innerHeight - 8) {
            top = Math.max(8, rect.top - h - 6);
        }
        var left = rect.right - w;
        if (left < 8) left = 8;
        if (left + w > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - w - 8);
        }
        dd.style.top = Math.round(top) + 'px';
        dd.style.left = Math.round(left) + 'px';
        dd.style.minWidth = w + 'px';
    }

    function closeAllActionMenus(except) {
        jQuery('#customerTable .crm-action-menu.is-open').each(function () {
            if (except && this === except) return;
            jQuery(this).removeClass('is-open');
            resetActionDropdown(this.querySelector('.crm-action-dropdown'));
            jQuery(this).find('.crm-action-dots').attr('aria-expanded', 'false');
        });
    }
    jQuery('#customerTable').on('click', '.crm-action-dots', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (e.stopImmediatePropagation) e.stopImmediatePropagation();
        var menu = this.closest('.crm-action-menu');
        if (!menu) return;
        var open = menu.classList.contains('is-open');
        closeAllActionMenus();
        if (!open) {
            menu.classList.add('is-open');
            positionActionDropdown(this, menu.querySelector('.crm-action-dropdown'));
            this.setAttribute('aria-expanded', 'true');
        }
    });
    jQuery(window).on('resize.customerActionMenu', function () {
        closeAllActionMenus();
    });
    jQuery(document).on('click.customerActionOutside', function (e) {
        var settingsWrap = document.getElementById('customerSettingsMenu');
        if (settingsWrap && !settingsWrap.contains(e.target)) {
            closeSettingsMenu();
        }
        if (e.target.closest && e.target.closest('#customerTable .crm-action-menu')) {
            return;
        }
        closeAllActionMenus();
    });

    function ajaxAction(url, fallbackMsg) {
        var sep = url.indexOf('?') >= 0 ? '&' : '?';
        fetch(url + sep + 'ajax=1', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.ok) {
                    if (window.toastr) toastr.success(data.message || fallbackMsg);
                    table.ajax.reload(null, false);
                } else if (window.toastr) {
                    toastr.error(data.message || 'Action failed.');
                }
            })
            .catch(function () {
                if (window.toastr) toastr.error('Network error.');
            });
    }

    document.addEventListener('click', function (e) {
        var delBtn = e.target.closest('#customerTable .btn-delete[data-ajax="1"]');
        if (delBtn) {
            e.preventDefault();
            closeAllActionMenus();
            var href = delBtn.getAttribute('href');
            var name = delBtn.getAttribute('data-name') || 'customer';
            var go = function () { ajaxAction(href, 'Customer deleted.'); };
            if (window.ConfirmDelete && typeof ConfirmDelete.ask === 'function') {
                ConfirmDelete.ask(
                    'Delete "' + name + '"? This will soft-delete it. You can restore later from Inactive.',
                    go,
                    { title: 'Are you sure?', yesLabel: 'Yes, delete it!', cancelLabel: 'No, cancel please!' }
                );
            }
            return;
        }
        var restoreBtn = e.target.closest('#customerTable .btn-restore[data-ajax="1"]');
        if (!restoreBtn) return;
        e.preventDefault();
        closeAllActionMenus();
        var rh = restoreBtn.getAttribute('href');
        var rn = restoreBtn.getAttribute('data-name') || 'customer';
        var restore = function () { ajaxAction(rh, 'Customer restored.'); };
        if (window.ConfirmDelete && typeof ConfirmDelete.ask === 'function') {
            ConfirmDelete.ask(
                'Restore "' + rn + '" back to active?',
                restore,
                {
                    title: 'Are you sure?',
                    yesHtml: '<i class="fa-solid fa-rotate-left"></i> Yes, Restore',
                    cancelLabel: 'No, cancel please!',
                    iconClass: 'fa-solid fa-rotate-left'
                }
            );
        }
    }, true);

    /* ── Customer Follow-Up ─────────────────────────────── */
    var CUST_FU_URL = window.CUSTOMER_FOLLOWUP_URL || '';
    if (!CUST_FU_URL) return;

    function openCustModal(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.removeAttribute('hidden');
        el.setAttribute('aria-hidden', 'false');
    }
    function closeCustModal(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.setAttribute('hidden', 'hidden');
        el.setAttribute('aria-hidden', 'true');
    }

    // Add Follow-Up button
    jQuery(document).on('click', '.js-cust-add-followup', function () {
        closeAllActionMenus();
        var id = jQuery(this).data('id');
        var code = jQuery(this).data('code') || '';
        var name = jQuery(this).data('name') || '';
        jQuery('#custFuCustomerId').val(id);
        jQuery('#custFuInfo').html('<strong>' + jQuery('<span/>').text(code).html() + '</strong> — ' + jQuery('<span/>').text(name).html());
        jQuery('#custFollowupForm')[0].reset();
        jQuery('#custFuCustomerId').val(id);
        openCustModal('custFollowupModal');
    });
    jQuery(document).on('click', '[data-close-cust-fu]', function () {
        closeCustModal('custFollowupModal');
    });

    // Submit Add Follow-Up
    jQuery('#custFollowupForm').on('submit', function (e) {
        e.preventDefault();
        var $form = jQuery(this);
        var fd = new FormData($form[0]);
        jQuery.ajax({
            url: CUST_FU_URL,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.ok) {
                    if (window.toastr) toastr.success(res.message || 'Follow-up added.');
                    closeCustModal('custFollowupModal');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error(res.message || res.error || 'Error.');
                }
            },
            error: function () { if (window.toastr) toastr.error('Network error.'); }
        });
    });

    // Follow-Up List button
    var _custFuListId = 0;
    var _custFuListCode = '';
    var _custFuListName = '';
    jQuery(document).on('click', '.js-cust-fulist', function () {
        closeAllActionMenus();
        _custFuListId = jQuery(this).data('id');
        _custFuListCode = jQuery(this).data('code') || '';
        _custFuListName = jQuery(this).data('name') || '';
        jQuery('#custFuListTitle').text('Follow-Up History');
        jQuery('#custFuListInfo').html('<strong>' + jQuery('<span/>').text(_custFuListCode).html() + '</strong> — ' + jQuery('<span/>').text(_custFuListName).html());
        jQuery('#custFuListContent').html('<p class="crm-view-empty">Loading...</p>');
        openCustModal('custFuListModal');
        loadCustFuList(_custFuListId);
    });
    jQuery(document).on('click', '[data-close-cust-fulist]', function () {
        closeCustModal('custFuListModal');
    });
    jQuery('#custFuListAddBtn').on('click', function () {
        closeCustModal('custFuListModal');
        jQuery('#custFuCustomerId').val(_custFuListId);
        jQuery('#custFuInfo').html('<strong>' + jQuery('<span/>').text(_custFuListCode).html() + '</strong> — ' + jQuery('<span/>').text(_custFuListName).html());
        jQuery('#custFollowupForm')[0].reset();
        jQuery('#custFuCustomerId').val(_custFuListId);
        openCustModal('custFollowupModal');
    });

    function loadCustFuList(customerId) {
        jQuery.ajax({
            url: CUST_FU_URL,
            type: 'POST',
            data: { action: 'list', customer_id: customerId },
            dataType: 'json',
            success: function (res) {
                if (res.ok) {
                    jQuery('#custFuListContent').html(res.html);
                } else {
                    jQuery('#custFuListContent').html('<p class="crm-view-empty">Could not load follow-ups.</p>');
                }
            },
            error: function () {
                jQuery('#custFuListContent').html('<p class="crm-view-empty">Network error.</p>');
            }
        });
    }

    // Response modal
    jQuery(document).on('click', '[data-close-cust-resp]', function () {
        closeCustModal('custFuResponseModal');
    });
    jQuery('#custRespAction').on('change', function () {
        var val = jQuery(this).val();
        var show = val === 'Next Follow-up' || val === 'End Follow up';
        if (show) {
            jQuery('#custRespStatusWrap').removeAttr('hidden');
        } else {
            jQuery('#custRespStatusWrap').attr('hidden', 'hidden');
        }
    });
    jQuery('#custResponseForm').on('submit', function (e) {
        e.preventDefault();
        var action = jQuery('#custRespAction').val();
        if ((action === 'Next Follow-up' || action === 'End Follow up') && !parseInt(jQuery('#custRespStatus').val())) {
            if (window.toastr) toastr.error('Please select a Follow-Up Status.');
            return;
        }
        var fd = new FormData(this);
        jQuery.ajax({
            url: CUST_FU_URL,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.ok) {
                    if (window.toastr) toastr.success(res.message || 'Response saved.');
                    closeCustModal('custFuResponseModal');
                    table.ajax.reload(null, false);
                } else {
                    if (window.toastr) toastr.error(res.message || res.error || 'Error.');
                }
            },
            error: function () { if (window.toastr) toastr.error('Network error.'); }
        });
    });
})();
