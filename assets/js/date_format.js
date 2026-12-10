/**
 * Global DD-MM-YYYY date inputs (flatpickr)
 * Targets: .js-date and legacy input[type=date]
 */
(function () {
    'use strict';

    function parseUserDate(datestr) {
        var s = String(datestr || '').trim();
        if (!s) {
            return undefined;
        }
        // DD-MM-YYYY / DD/MM/YYYY / DD.MM.YYYY
        var m = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);
        if (m) {
            var d = parseInt(m[1], 10);
            var mo = parseInt(m[2], 10);
            var y = parseInt(m[3], 10);
            if (mo < 1 || mo > 12 || d < 1 || d > 31) {
                return undefined;
            }
            var dt = new Date(y, mo - 1, d);
            if (dt.getFullYear() === y && dt.getMonth() === mo - 1 && dt.getDate() === d) {
                return dt;
            }
            return undefined;
        }
        // YYYY-MM-DD
        m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (m) {
            var y2 = parseInt(m[1], 10);
            var mo2 = parseInt(m[2], 10);
            var d2 = parseInt(m[3], 10);
            var dt2 = new Date(y2, mo2 - 1, d2);
            if (dt2.getFullYear() === y2 && dt2.getMonth() === mo2 - 1 && dt2.getDate() === d2) {
                return dt2;
            }
        }
        return undefined;
    }

    function formatUserDate(date) {
        if (!(date instanceof Date) || isNaN(date.getTime())) {
            return '';
        }
        var d = date.getDate();
        var m = date.getMonth() + 1;
        var y = date.getFullYear();
        return (d < 10 ? '0' : '') + d + '-' + (m < 10 ? '0' : '') + m + '-' + y;
    }

    function stripSelect2($sel) {
        if (!$sel || !$sel.length) {
            return;
        }
        $sel.addClass('no-select2');
        if ($sel.data('select2')) {
            try {
                $sel.select2('destroy');
            } catch (e) { /* ignore */ }
        }
        $sel.removeClass('select2-hidden-accessible')
            .removeAttr('data-select2-id')
            .removeAttr('aria-hidden')
            .removeAttr('tabindex')
            .css({ display: '', width: '', height: '', position: '', opacity: '', visibility: '' });
        var $wrap = $sel.next('.select2-container');
        if ($wrap.length) {
            $wrap.remove();
        }
        $sel.parent().find('> .select2-container').remove();
    }

    function polishCalendar(instance) {
        if (!instance || !instance.calendarContainer) {
            return;
        }
        instance.calendarContainer.classList.add('crm-fp');

        var yearInput = instance.currentYearElement;
        if (yearInput) {
            yearInput.removeAttribute('readonly');
            yearInput.setAttribute('inputmode', 'numeric');
            yearInput.setAttribute('title', 'Year');
        }

        var monthSelect = instance.monthsDropdownContainer;
        if (monthSelect) {
            monthSelect.classList.add('no-select2');
            monthSelect.setAttribute('title', 'Select month');
            monthSelect.style.pointerEvents = 'auto';
            // Undo Select2 if global init already wrapped this control
            if (window.jQuery) {
                stripSelect2(window.jQuery(monthSelect));
            }
        }
    }

    function initDateInputs(root) {
        if (typeof flatpickr === 'undefined') {
            return;
        }
        var scope = root && root.querySelectorAll ? root : document;
        var nodes = scope.querySelectorAll('input.js-date, input[type="date"]');

        nodes.forEach(function (el) {
            if (el._flatpickr) {
                polishCalendar(el._flatpickr);
                return;
            }
            // Force text so browser never shows locale MM/DD/YYYY native picker
            if (el.getAttribute('type') === 'date') {
                el.setAttribute('type', 'text');
            }
            el.setAttribute('placeholder', el.getAttribute('placeholder') || 'DD-MM-YYYY');
            el.setAttribute('autocomplete', 'off');
            el.setAttribute('inputmode', 'numeric');
            el.classList.add('js-date');

            flatpickr(el, {
                dateFormat: 'd-m-Y',
                allowInput: true,
                disableMobile: true,
                altInput: false,
                clickOpens: true,
                // Keep calendar outside overflow:hidden cards so month/year selects work
                appendTo: document.body,
                position: 'auto',
                monthSelectorType: 'dropdown',
                shorthandCurrentMonth: false,
                parseDate: function (datestr) {
                    return parseUserDate(datestr);
                },
                formatDate: function (date) {
                    return formatUserDate(date);
                },
                onReady: function (selectedDates, dateStr, instance) {
                    polishCalendar(instance);
                },
                onOpen: function (selectedDates, dateStr, instance) {
                    polishCalendar(instance);
                },
                onMonthChange: function (selectedDates, dateStr, instance) {
                    polishCalendar(instance);
                },
                onClose: function (selectedDates, dateStr, instance) {
                    // Commit typed DD-MM-YYYY when calendar closes
                    var raw = (instance.input && instance.input.value) ? String(instance.input.value).trim() : '';
                    if (!raw) {
                        instance.clear(false);
                        return;
                    }
                    var parsed = parseUserDate(raw);
                    if (parsed) {
                        instance.setDate(parsed, true);
                    } else if (selectedDates && selectedDates[0]) {
                        instance.setDate(selectedDates[0], true);
                    }
                }
            });
        });

        var dtNodes = (root || document).querySelectorAll('.js-datetime');
        dtNodes.forEach(function (el) {
            if (!el || el.dataset.crmDtpBound === '1') {
                return;
            }
            el.dataset.crmDtpBound = '1';
            if (el.getAttribute('type') !== 'text') {
                el.setAttribute('type', 'text');
            }
            el.setAttribute('autocomplete', 'off');
            el.style.cursor = 'pointer';
            el.addEventListener('click', function (e) {
                if (!el.classList.contains('js-datetime')) return;
                e.stopPropagation();
                openClockDateTimePicker(el);
            });
            el.addEventListener('focus', function () {
                if (!el.classList.contains('js-datetime')) return;
                if (!activeDtp || activeDtp.input !== el) {
                    openClockDateTimePicker(el);
                }
            });
        });
    }

    var activeDtp = null;
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    function parseDateTimeVal(val) {
        var now = new Date();
        var state = {
            year: now.getFullYear(),
            month: now.getMonth(),
            day: now.getDate(),
            hour12: 9,
            minute: 30,
            ampm: 'AM',
            mode: 'hour'
        };
        var s = String(val || '').trim();
        var m = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\s+(\d{1,2}):(\d{2})\s*(AM|PM)?$/i);
        if (m) {
            state.day = parseInt(m[1], 10);
            state.month = Math.max(0, Math.min(11, parseInt(m[2], 10) - 1));
            state.year = parseInt(m[3], 10);
            var h = parseInt(m[4], 10);
            state.minute = Math.max(0, Math.min(59, parseInt(m[5], 10)));
            var ap = (m[6] || '').toUpperCase();
            if (!ap) {
                ap = h >= 12 ? 'PM' : 'AM';
                h = h % 12;
                if (h === 0) h = 12;
            }
            state.hour12 = (h >= 1 && h <= 12) ? h : 12;
            state.ampm = ap === 'PM' ? 'PM' : 'AM';
        }
        return state;
    }

    function formatDateTimeState(st) {
        var dd = (st.day < 10 ? '0' : '') + st.day;
        var mm = (st.month + 1 < 10 ? '0' : '') + (st.month + 1);
        var hh = (st.hour12 < 10 ? '0' : '') + st.hour12;
        var mi = (st.minute < 10 ? '0' : '') + st.minute;
        return dd + '-' + mm + '-' + st.year + ' ' + hh + ':' + mi + ' ' + st.ampm;
    }

    function closeClockDateTimePicker() {
        if (activeDtp && activeDtp.pop && activeDtp.pop.parentNode) {
            activeDtp.pop.parentNode.removeChild(activeDtp.pop);
        }
        activeDtp = null;
    }
    window.CrmCloseClockDtp = closeClockDateTimePicker;

    document.addEventListener('click', function (e) {
        if (!activeDtp) return;
        if (activeDtp.pop.contains(e.target) || e.target === activeDtp.input) return;
        closeClockDateTimePicker();
    });

    function openClockDateTimePicker(input) {
        closeClockDateTimePicker();
        var st = parseDateTimeVal(input.value);
        var viewYear = st.year;
        var viewMonth = st.month;

        var pop = document.createElement('div');
        pop.className = 'crm-dtp-pop';
        pop.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        var cal = document.createElement('div');
        cal.className = 'crm-dtp-cal';
        var clockWrap = document.createElement('div');
        clockWrap.className = 'crm-dtp-clock-wrap';

        pop.appendChild(cal);
        pop.appendChild(clockWrap);
        document.body.appendChild(pop);

        activeDtp = { input: input, pop: pop };

        function commitVal() {
            input.value = formatDateTimeState(st);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function renderCalendar() {
            cal.innerHTML = '';
            var head = document.createElement('div');
            head.className = 'crm-dtp-cal-head';

            var prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'crm-dtp-nav';
            prevBtn.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
            prevBtn.onclick = function () {
                viewMonth--;
                if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                renderCalendar();
            };

            var titleWrap = document.createElement('div');
            titleWrap.className = 'crm-dtp-cal-title';
            var mSel = document.createElement('select');
            mSel.className = 'no-select2';
            MONTHS.forEach(function (mn, idx) {
                var opt = document.createElement('option');
                opt.value = String(idx);
                opt.textContent = mn;
                if (idx === viewMonth) opt.selected = true;
                mSel.appendChild(opt);
            });
            mSel.onchange = function () { viewMonth = parseInt(this.value, 10); renderCalendar(); };

            var yInp = document.createElement('input');
            yInp.type = 'number';
            yInp.value = String(viewYear);
            yInp.onchange = function () {
                var v = parseInt(this.value, 10);
                if (v >= 1970 && v <= 2100) { viewYear = v; renderCalendar(); }
            };

            titleWrap.appendChild(mSel);
            titleWrap.appendChild(yInp);

            var nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'crm-dtp-nav';
            nextBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
            nextBtn.onclick = function () {
                viewMonth++;
                if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                renderCalendar();
            };

            head.appendChild(prevBtn);
            head.appendChild(titleWrap);
            head.appendChild(nextBtn);
            cal.appendChild(head);

            var wds = document.createElement('div');
            wds.className = 'crm-dtp-weekdays';
            ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].forEach(function (w) {
                var sp = document.createElement('span');
                sp.textContent = w;
                wds.appendChild(sp);
            });
            cal.appendChild(wds);

            var grid = document.createElement('div');
            grid.className = 'crm-dtp-days';
            var firstDay = new Date(viewYear, viewMonth, 1).getDay();
            var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            var prevDays = new Date(viewYear, viewMonth, 0).getDate();
            var today = new Date();

            for (var i = 0; i < 42; i++) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'crm-dtp-day';
                var dNum, dMonth = viewMonth, dYear = viewYear, isOther = false;
                if (i < firstDay) {
                    dNum = prevDays - firstDay + 1 + i;
                    dMonth = viewMonth - 1;
                    if (dMonth < 0) { dMonth = 11; dYear--; }
                    isOther = true;
                } else if (i >= firstDay + daysInMonth) {
                    dNum = i - (firstDay + daysInMonth) + 1;
                    dMonth = viewMonth + 1;
                    if (dMonth > 11) { dMonth = 0; dYear++; }
                    isOther = true;
                } else {
                    dNum = i - firstDay + 1;
                }
                btn.textContent = String(dNum);
                if (isOther) btn.classList.add('is-other');
                if (dYear === today.getFullYear() && dMonth === today.getMonth() && dNum === today.getDate()) {
                    btn.classList.add('is-today');
                }
                if (dYear === st.year && dMonth === st.month && dNum === st.day) {
                    btn.classList.add('is-selected');
                }
                (function (y, mo, da) {
                    btn.onclick = function () {
                        st.year = y; st.month = mo; st.day = da;
                        viewYear = y; viewMonth = mo;
                        commitVal();
                        renderCalendar();
                    };
                })(dYear, dMonth, dNum);
                grid.appendChild(btn);
            }
            cal.appendChild(grid);
        }

        function renderClock() {
            clockWrap.innerHTML = '';
            var bar = document.createElement('div');
            bar.className = 'crm-dtp-time-bar';

            var hBtn = document.createElement('button');
            hBtn.type = 'button';
            hBtn.className = 'crm-dtp-seg' + (st.mode === 'hour' ? ' is-active' : '');
            hBtn.textContent = (st.hour12 < 10 ? '0' : '') + st.hour12;
            hBtn.onclick = function () { st.mode = 'hour'; renderClock(); };

            var colon = document.createElement('span');
            colon.textContent = ':';
            colon.style.fontWeight = '700';

            var mBtn = document.createElement('button');
            mBtn.type = 'button';
            mBtn.className = 'crm-dtp-seg' + (st.mode === 'minute' ? ' is-active' : '');
            mBtn.textContent = (st.minute < 10 ? '0' : '') + st.minute;
            mBtn.onclick = function () { st.mode = 'minute'; renderClock(); };

            var apWrap = document.createElement('div');
            apWrap.className = 'crm-dtp-ampm';
            ['AM', 'PM'].forEach(function (ap) {
                var b = document.createElement('button');
                b.type = 'button';
                b.textContent = ap;
                if (st.ampm === ap) b.className = 'is-active';
                b.onclick = function () { st.ampm = ap; commitVal(); renderClock(); };
                apWrap.appendChild(b);
            });

            bar.appendChild(hBtn);
            bar.appendChild(colon);
            bar.appendChild(mBtn);
            bar.appendChild(apWrap);
            clockWrap.appendChild(bar);

            var dial = document.createElement('div');
            dial.className = 'crm-dtp-dial';
            var center = document.createElement('div');
            center.className = 'crm-dtp-center';
            var hand = document.createElement('div');
            hand.className = 'crm-dtp-hand';
            var angle = st.mode === 'hour' ? (st.hour12 % 12) * 30 : st.minute * 6;
            hand.style.transform = 'translate(-50%, -100%) rotate(' + angle + 'deg)';
            dial.appendChild(center);
            dial.appendChild(hand);

            var radius = 68;
            var cx = 88, cy = 88;
            for (var i = 0; i < 12; i++) {
                var val = st.mode === 'hour' ? (i === 0 ? 12 : i) : (i * 5);
                var deg = i * 30;
                var rad = (deg - 90) * Math.PI / 180;
                var x = cx + radius * Math.cos(rad);
                var y = cy + radius * Math.sin(rad);
                var num = document.createElement('button');
                num.type = 'button';
                num.className = 'crm-dtp-num';
                if ((st.mode === 'hour' && st.hour12 === val) || (st.mode === 'minute' && st.minute === val)) {
                    num.classList.add('is-active');
                }
                num.style.left = x + 'px';
                num.style.top = y + 'px';
                num.textContent = st.mode === 'hour' ? String(val) : (val < 10 ? '0' + val : String(val));
                (function (v) {
                    num.onclick = function () {
                        if (st.mode === 'hour') {
                            st.hour12 = v;
                            st.mode = 'minute';
                        } else {
                            st.minute = v;
                        }
                        commitVal();
                        renderClock();
                    };
                })(val);
                dial.appendChild(num);
            }
            clockWrap.appendChild(dial);

            var acts = document.createElement('div');
            acts.className = 'crm-dtp-actions';
            var clr = document.createElement('button');
            clr.type = 'button';
            clr.textContent = 'Clear';
            clr.onclick = function () {
                input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
                closeClockDateTimePicker();
            };
            var ok = document.createElement('button');
            ok.type = 'button';
            ok.className = 'is-ok';
            ok.textContent = 'Done';
            ok.onclick = function () {
                commitVal();
                closeClockDateTimePicker();
            };
            acts.appendChild(clr);
            acts.appendChild(ok);
            clockWrap.appendChild(acts);
        }

        renderCalendar();
        renderClock();

        var rect = input.getBoundingClientRect();
        var popW = pop.offsetWidth || 480;
        var popH = pop.offsetHeight || 290;
        var left = Math.min(rect.left, window.innerWidth - popW - 12);
        left = Math.max(12, left);
        var top = rect.bottom + 6;
        if (top + popH > window.innerHeight - 12 && rect.top - popH - 6 > 12) {
            top = rect.top - popH - 6;
        }
        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
    }

    function boot() {
        initDateInputs(document);
        // Select2 runs after us — strip any wrap it applied to month dropdowns
        setTimeout(function () {
            if (!window.jQuery) {
                return;
            }
            window.jQuery('.flatpickr-monthDropdown-months, .flatpickr-calendar select').each(function () {
                stripSelect2(window.jQuery(this));
            });
        }, 0);
        setTimeout(function () {
            if (!window.jQuery) {
                return;
            }
            window.jQuery('.flatpickr-monthDropdown-months, .flatpickr-calendar select').each(function () {
                stripSelect2(window.jQuery(this));
            });
        }, 300);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.CrmInitDates = initDateInputs;
})();
