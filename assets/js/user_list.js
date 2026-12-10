/**
 * Staff Users list — Filter toggle, Department → Designation cascade & live filtering
 */
(function () {
    if (window.toastr) {
        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3500 };
    }
    var form = document.getElementById('userFilterForm');
    if (!form || !window.jQuery) {
        return;
    }

    var $ = window.jQuery;
    var desigList = Array.isArray(window.USER_DESIGNATIONS_CASCADE) ? window.USER_DESIGNATIONS_CASCADE : [];
    var initialDesig = String(window.USER_SELECTED_DESIG || '');

    function setFilterVisible(show) {
        var card = document.getElementById('userFilterCard');
        var btn = document.getElementById('userFilterToggle');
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

    function fillDesignations(deptId, selectedId) {
        var $desig = $('#flt_designation_id');
        if (!$desig.length) return;
        if (window.CrmSelect2 && typeof window.CrmSelect2.destroy === 'function') {
            window.CrmSelect2.destroy($desig);
        }
        $desig.empty().append('<option value="">All</option>');
        desigList.forEach(function (it) {
            if (deptId && String(it.department_id) !== String(deptId)) return;
            $desig.append($('<option></option>').attr('value', it.id).text(it.name));
        });
        $desig.val(selectedId && $desig.find('option[value="' + selectedId + '"]').length ? String(selectedId) : '');
        if (window.CrmSelect2 && typeof window.CrmSelect2.rebind === 'function') {
            window.CrmSelect2.rebind($desig);
        }
    }

    var usersDt = null;

    function rowMatchesFilter(tr) {
        if (!tr) return true;
        var q = String($('#flt_q').val() || '').trim().toLowerCase();
        var dept = String($('#flt_department_id').val() || '');
        var desig = String($('#flt_designation_id').val() || '');
        var role = String($('#flt_role_id').val() || '');
        var reportsTo = String($('#flt_reports_to').val() || '');

        var $tr = $(tr);
        if (q && String($tr.attr('data-search') || '').indexOf(q) === -1) return false;
        if (dept && String($tr.attr('data-dept') || '') !== dept) return false;
        if (desig && String($tr.attr('data-desig') || '') !== desig) return false;
        if (role && String($tr.attr('data-role') || '') !== role) return false;
        if (reportsTo && String($tr.attr('data-reports-to') || '') !== reportsTo) return false;
        return true;
    }

    function applyLiveFilter() {
        if (usersDt) {
            usersDt.draw();
            return;
        }

        var $rows = $('#usersTable tbody tr.js-user-row');
        if (!$rows.length) return;

        var visibleCount = 0;
        $rows.each(function () {
            var $tr = $(this);
            if (rowMatchesFilter(this)) {
                visibleCount++;
                $tr.removeAttr('hidden').show();
                $tr.find('.js-user-sr').text(visibleCount);
            } else {
                $tr.attr('hidden', 'hidden').hide();
            }
        });
    }

    $(function () {
        if ($.fn && $.fn.DataTable && $('#usersTable').length) {
            if ($.fn.dataTable && $.fn.dataTable.ext && $.fn.dataTable.ext.search) {
                $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                    if (!settings || !settings.nTable || settings.nTable.id !== 'usersTable') {
                        return true;
                    }
                    var rowMeta = settings.aoData && settings.aoData[dataIndex];
                    return rowMatchesFilter(rowMeta ? rowMeta.nTr : null);
                });
            }

            usersDt = $('#usersTable').DataTable({
                paging: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                autoWidth: false,
                scrollX: false,
                order: [],
                columnDefs: [
                    { orderable: false, searchable: false, targets: [0, 7, 8] },
                    { className: 'crm-col-sr text-center', targets: 0 },
                    { className: 'text-center', targets: 7 },
                    { className: 'crm-col-action text-center', targets: 8 },
                    { width: '44px', targets: 0 },
                    { width: '128px', targets: 8 }
                ],
                createdRow: function (row) {
                    $(row).addClass('crm-dt-row');
                },
                language: {
                    search: '',
                    searchPlaceholder: 'Search team person...',
                    lengthMenu: '_MENU_ per page',
                    info: 'Showing _START_–_END_ of _TOTAL_',
                    infoEmpty: 'No records to show',
                    infoFiltered: '(filtered from _MAX_)',
                    zeroRecords: 'No matching team persons found',
                    emptyTable: 'No team persons found',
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
                    $(api.table().container()).find('.dataTables_filter input')
                        .attr('placeholder', 'Search team person...')
                        .addClass('crm-dt-search');
                }
            });
        }

        fillDesignations($('#flt_department_id').val() || '', initialDesig);
        if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
            window.CrmSelect2.init($(form));
        }

        // Prevent GET reload on form submit; all filters except Record Status run live client-side
        $(form).on('submit', function (e) {
            e.preventDefault();
            applyLiveFilter();
        });

        $('#userFilterToggle').on('click', function () {
            var card = document.getElementById('userFilterCard');
            setFilterVisible(card ? card.hasAttribute('hidden') : true);
        });

        $('#flt_department_id').on('change', function () {
            fillDesignations($(this).val() || '', '');
            applyLiveFilter();
        });

        $('#flt_designation_id, #flt_role_id, #flt_reports_to').on('change', function () {
            applyLiveFilter();
        });

        var qTimer = null;
        $('#flt_q').on('input', function () {
            clearTimeout(qTimer);
            qTimer = setTimeout(applyLiveFilter, 120);
        });

        // Status switch requires server query (Active / Deleted / All)
        $('#flt_record_status').on('change', function () {
            form.submit();
        });

        // Portal ul/li dropdown for row Status update
        function resetStatusDropdown(dd) {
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

        function positionStatusDropdown(btn, dd) {
            if (!btn || !dd) return;
            dd.classList.add('is-portal');
            dd.style.position = 'fixed';
            dd.style.zIndex = '10060';
            dd.style.right = 'auto';
            dd.style.bottom = 'auto';
            dd.removeAttribute('hidden');
            var rect = btn.getBoundingClientRect();
            var w = Math.max(dd.offsetWidth || 148, 148);
            var h = dd.offsetHeight || 96;
            var top = rect.bottom + 6;
            if (top + h > window.innerHeight - 8) {
                top = Math.max(8, rect.top - h - 6);
            }
            var left = rect.left;
            if (left + w > window.innerWidth - 8) {
                left = Math.max(8, rect.right - w);
            }
            if (left < 8) left = 8;
            dd.style.top = Math.round(top) + 'px';
            dd.style.left = Math.round(left) + 'px';
            dd.style.minWidth = w + 'px';
        }

        function closeAllStatusMenus(except) {
            $('#usersTable .crm-status-menu.is-open').each(function () {
                if (except && this === except) return;
                $(this).removeClass('is-open');
                resetStatusDropdown(this.querySelector('.crm-status-dropdown'));
                $(this).find('.js-user-status-trigger').attr('aria-expanded', 'false');
            });
        }

        $(document).on('click', '#usersTable .js-user-status-trigger', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var menu = this.closest('.crm-status-menu');
            if (!menu) return;
            var wasOpen = menu.classList.contains('is-open');
            closeAllStatusMenus();
            if (!wasOpen) {
                menu.classList.add('is-open');
                positionStatusDropdown(this, menu.querySelector('.crm-status-dropdown'));
                this.setAttribute('aria-expanded', 'true');
            }
        });

        $(document).on('click', '#usersTable .js-user-status-opt', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $opt = $(this);
            var menu = this.closest('.crm-status-menu');
            if (!menu) return;
            var $menu = $(menu);
            var $btn = $menu.find('.js-user-status-trigger');
            var id = parseInt($menu.attr('data-id') || '0', 10);
            var prevStatus = String($menu.attr('data-status') || 'active');
            var newStatus = String($opt.attr('data-status') || '');
            var statusUrl = window.USER_STATUS_URL || '';

            closeAllStatusMenus();
            if (!id || !newStatus || !statusUrl || newStatus === prevStatus) {
                return;
            }

            $btn.prop('disabled', true);
            $.ajax({
                url: statusUrl,
                type: 'POST',
                dataType: 'json',
                data: { id: id, status: newStatus }
            }).done(function (res) {
                if (res && res.ok) {
                    var finalStatus = String(res.status || newStatus);
                    var isAct = finalStatus === 'active';
                    $menu.attr('data-status', finalStatus);
                    $btn.toggleClass('is-user-active', isAct)
                        .toggleClass('is-user-inactive', !isAct);
                    $btn.find('.js-user-status-label').text(isAct ? 'Active' : 'Inactive');
                    $menu.find('.js-user-status-opt').each(function () {
                        $(this).toggleClass('is-current', $(this).attr('data-status') === finalStatus);
                    });

                    if (window.toastr) {
                        toastr.success(res.message || 'Status updated.');
                    }
                } else {
                    if (window.toastr) {
                        toastr.error((res && res.message) ? res.message : 'Failed to update status.');
                    }
                }
            }).fail(function (xhr) {
                var msg = 'Failed to update status.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                if (window.toastr) {
                    toastr.error(msg);
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).on('click.userStatusOutside', function (e) {
            if (e.target && e.target.closest && e.target.closest('#usersTable .crm-status-menu')) {
                return;
            }
            closeAllStatusMenus();
        });
        $(document).on('keydown.userStatusEsc', function (e) {
            if (e.key === 'Escape') {
                closeAllStatusMenus();
            }
        });
        $(window).on('resize.userStatusMenu', function () {
            closeAllStatusMenus();
        });

        applyLiveFilter();

        // Settings menu (gear)
        function closeSettingsMenu() {
            var wrap = document.getElementById('userSettingsMenu');
            if (!wrap) return;
            var menu = wrap.querySelector('.crm-tool-menu');
            var btn = document.getElementById('userSettingsBtn');
            if (menu) menu.setAttribute('hidden', 'hidden');
            if (btn) btn.setAttribute('aria-expanded', 'false');
            wrap.classList.remove('is-open');
        }
        function toggleSettingsMenu() {
            var wrap = document.getElementById('userSettingsMenu');
            if (!wrap) return;
            var menu = wrap.querySelector('.crm-tool-menu');
            var btn = document.getElementById('userSettingsBtn');
            if (!menu || !btn) return;
            if (!menu.hasAttribute('hidden')) {
                closeSettingsMenu();
            } else {
                menu.removeAttribute('hidden');
                btn.setAttribute('aria-expanded', 'true');
                wrap.classList.add('is-open');
            }
        }

        function getExportRowNodes() {
            if (usersDt) {
                return usersDt.rows({ search: 'applied' }).nodes().toArray();
            }
            var list = [];
            $('#usersTable tbody tr.js-user-row').each(function () {
                if (!$(this).is(':hidden') && !$(this).attr('hidden')) {
                    list.push(this);
                }
            });
            return list;
        }

        function exportUserExcel() {
            closeSettingsMenu();
            var headers = ['Sr', 'Name', 'Emp. Code', 'Username', 'Department', 'Role', 'Reports To', 'Status'];
            var rows = [];
            var sr = 0;
            getExportRowNodes().forEach(function (tr) {
                sr++;
                var cells = $(tr).find('td');
                var line = [String(sr)];
                for (var c = 1; c <= 7; c++) {
                    line.push($.trim($(cells[c]).text()));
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
            var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            var a = document.createElement('a');
            var dt = new Date();
            a.href = URL.createObjectURL(blob);
            a.download = 'staff-users-export-' + dt.getFullYear() + String(dt.getMonth() + 1).padStart(2, '0') + String(dt.getDate()).padStart(2, '0') + '.csv';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
            if (window.toastr) toastr.success('Excel export downloaded.');
        }

        function printUserList() {
            closeSettingsMenu();
            var headers = ['Sr', 'Name', 'Emp. Code', 'Username', 'Department', 'Role', 'Reports To', 'Status'];
            var bodyRows = [];
            var sr = 0;
            getExportRowNodes().forEach(function (tr) {
                sr++;
                var cells = $(tr).find('td');
                var tds = '<td>' + sr + '</td>';
                for (var c = 1; c <= 7; c++) {
                    tds += '<td>' + $('<div/>').text($.trim($(cells[c]).text())).html() + '</td>';
                }
                bodyRows.push('<tr>' + tds + '</tr>');
            });
            var win = window.open('', '_blank');
            if (!win) {
                if (window.toastr) toastr.error('Please allow pop-ups to print.');
                return;
            }
            win.document.write(
                '<!DOCTYPE html><html><head><title>Staff Users</title>' +
                '<style>body{font-family:Calibri,Arial,sans-serif;padding:16px;color:#0f172a}' +
                'h1{font-size:18px;margin:0 0 12px}' +
                'table{width:100%;border-collapse:collapse;font-size:12px}' +
                'th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left}' +
                'th{background:#f1f5f9}@media print{body{padding:0}}</style></head><body>' +
                '<h1>Staff Users</h1>' +
                '<table><thead><tr>' +
                headers.map(function (h) { return '<th>' + h + '</th>'; }).join('') +
                '</tr></thead><tbody>' + bodyRows.join('') + '</tbody></table>' +
                '</body></html>'
            );
            win.document.close();
            win.focus();
            setTimeout(function () { win.print(); }, 250);
        }

        $('#userSettingsBtn').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            toggleSettingsMenu();
        });
        $('#userExportExcel').on('click', function (e) {
            e.preventDefault();
            exportUserExcel();
        });
        $('#userPrintBtn').on('click', function (e) {
            e.preventDefault();
            printUserList();
        });
        $(document).on('click.userSettingsOutside', function (e) {
            var wrap = document.getElementById('userSettingsMenu');
            if (wrap && !wrap.contains(e.target)) {
                closeSettingsMenu();
            }
        });
    });
})();
