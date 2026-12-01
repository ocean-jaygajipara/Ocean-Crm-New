/**
 * Staff user add/edit — location + department/designation cascade
 */
(function () {
    if (!(window.jQuery && document.querySelector('form.employee-form'))) {
        return;
    }
    var $ = window.jQuery;
    var data = window.USER_FORM_CASCADE || {};
    var sel = window.USER_FORM_SELECTED || {};

    function fillSelect($el, items, parentKey, parentVal, selectedId) {
        if (!$el.length) return;
        if (window.CrmSelect2 && typeof window.CrmSelect2.destroy === 'function') {
            window.CrmSelect2.destroy($el);
        }
        var html = '<option value="0">Select</option>';
        (items || []).forEach(function (it) {
            if (parentKey && String(it[parentKey]) !== String(parentVal)) return;
            var s = String(it.id) === String(selectedId) ? ' selected' : '';
            html += '<option value="' + it.id + '"' + s + '>' + $('<div/>').text(it.name).html() + '</option>';
        });
        $el.html(html);
        if (window.CrmSelect2 && typeof window.CrmSelect2.rebind === 'function') {
            window.CrmSelect2.rebind($el);
        }
    }

    function refreshLoc(from) {
        var c = $('#country_id').val() || '';
        var s = $('#state_id').val() || '';
        var ci = $('#city_id').val() || '';
        if (from === 'country' || from === 'init') {
            fillSelect($('#state_id'), data.states, 'country_id', c, from === 'init' ? sel.state_id : 0);
            if (from !== 'init') {
                s = '';
                ci = '';
            }
        }
        if (from === 'country' || from === 'state' || from === 'init') {
            fillSelect(
                $('#city_id'),
                data.cities,
                'state_id',
                from === 'init' ? (sel.state_id || s) : s,
                from === 'init' ? sel.city_id : 0
            );
            if (from !== 'init') ci = '';
        }
        if (from === 'country' || from === 'state' || from === 'city' || from === 'init') {
            fillSelect(
                $('#area_id'),
                data.areas,
                'city_id',
                from === 'init' ? (sel.city_id || ci) : ci,
                from === 'init' ? sel.area_id : 0
            );
        }
    }

    function refreshDesignation(from) {
        var dept = $('#department_id').val() || '';
        fillSelect(
            $('#designation_id'),
            data.designations,
            'department_id',
            dept,
            from === 'init' ? sel.designation_id : 0
        );
    }

    $(function () {
        if (window.CrmSelect2 && typeof window.CrmSelect2.init === 'function') {
            window.CrmSelect2.init($('form.employee-form'));
        }
        refreshLoc('init');
        refreshDesignation('init');
        $(document).on('change', '#country_id', function () { refreshLoc('country'); });
        $(document).on('change', '#state_id', function () { refreshLoc('state'); });
        $(document).on('change', '#city_id', function () { refreshLoc('city'); });
        $(document).on('change', '#department_id', function () { refreshDesignation('dept'); });

        if (typeof window.autosize === 'function') {
            window.autosize($('#address'));
        }

        // Admin can see password; toggle hide/show
        $(document).on('click', '#pwdShowToggle', function () {
            var $inp = $('#password');
            var $icon = $(this).find('i');
            if (!$inp.length) return;
            if ($inp.attr('type') === 'text') {
                $inp.attr('type', 'password');
                $icon.removeClass('fa-eye-slash').addClass('fa-eye');
            } else {
                $inp.attr('type', 'text');
                $icon.removeClass('fa-eye').addClass('fa-eye-slash');
            }
        });
    });
})();
