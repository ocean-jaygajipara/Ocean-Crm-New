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

    function applyLiveFilter() {
        var q = String($('#flt_q').val() || '').trim().toLowerCase();
        var dept = String($('#flt_department_id').val() || '');
        var desig = String($('#flt_designation_id').val() || '');
        var role = String($('#flt_role_id').val() || '');
        var reportsTo = String($('#flt_reports_to').val() || '');

        var $rows = $('#usersTable tbody tr.js-user-row');
        if (!$rows.length) return;

        var visibleCount = 0;
        $rows.each(function () {
            var $tr = $(this);
            var ok = true;
            if (q && String($tr.attr('data-search') || '').indexOf(q) === -1) ok = false;
            if (ok && dept && String($tr.attr('data-dept') || '') !== dept) ok = false;
            if (ok && desig && String($tr.attr('data-desig') || '') !== desig) ok = false;
            if (ok && role && String($tr.attr('data-role') || '') !== role) ok = false;
            if (ok && reportsTo && String($tr.attr('data-reports-to') || '') !== reportsTo) ok = false;

            if (ok) {
                visibleCount++;
                $tr.removeAttr('hidden').show();
                $tr.find('.js-user-sr').text(visibleCount);
            } else {
                $tr.attr('hidden', 'hidden').hide();
            }
        });

        var $empty = $('#userNoFilterRows');
        if ($empty.length) {
            if (visibleCount === 0) {
                $empty.removeAttr('hidden').show();
            } else {
                $empty.attr('hidden', 'hidden').hide();
            }
        }
    }

    $(function () {
        fillDesignations($('#flt_department_id').val() || '', initialDesig);
        if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
            window.CrmSelect2.init($(form));
        }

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
    });
})();
