/**
 * Dispatch form — CKEditor, stock display/add modal, validation + single-submit lock
 */
(function () {
    var form = document.getElementById('dispatchForm');
    if (!form) {
        return;
    }

    var el = document.getElementById('remarks');
    var editorInstance = null;
    var submitLock = false;
    var stockUrl = form.getAttribute('data-stock-url') || '';
    var addStockUrl = form.getAttribute('data-add-stock-url') || '';
    var todayStr = form.getAttribute('data-today') || '';
    var isCreate = form.getAttribute('data-is-create') === '1';
    var warehouseSel = form.querySelector('#warehouse_id');
    var productsSection = document.getElementById('dispatchProductsSection');
    var warehouseStockLabel = document.getElementById('dispatchWarehouseStockLabel');
    var warehouseNameLabel = document.getElementById('dispatchWarehouseNameLabel');
    var lastToastKey = '';
    var lastToastAt = 0;

    var addModal = document.getElementById('dispatchAddStockModal');
    var addStockForm = document.getElementById('dispatchAddStockForm');
    var addStockSaving = false;

    function toastError(msg) {
        var now = Date.now();
        if (msg === lastToastKey && now - lastToastAt < 1200) {
            return;
        }
        lastToastKey = msg;
        lastToastAt = now;
        if (window.toastr) {
            toastr.error(msg);
        } else {
            alert(msg);
        }
    }

    function toastWarning(msg) {
        if (window.toastr) {
            toastr.warning(msg);
        }
    }

    function toastSuccess(msg) {
        if (window.toastr) {
            toastr.success(msg);
        }
    }

    function fmtQty(n) {
        if (!isFinite(n)) {
            return '—';
        }
        if (Math.abs(n - Math.round(n)) < 0.00001) {
            return String(Math.round(n));
        }
        return String(parseFloat(n.toFixed(3)));
    }

    function stockKey(pid, vid) {
        return String(pid || 0) + ':' + String(vid || 0);
    }

    function escapeHtml(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function rowNeedQty(row) {
        var qtyInp = row.querySelector('.js-dispatch-qty');
        return qtyInp ? (parseFloat(qtyInp.value || '0') || 0) : 0;
    }

    function updateAddBtn(td, qty) {
        if (!td) return;
        var btn = td.querySelector('.js-add-stock-btn');
        if (!btn) return;
        var wh = warehouseSel ? (parseInt(warehouseSel.value || '0', 10) || 0) : 0;
        // Add button only when stock is missing / zero
        var show = isCreate && wh > 0 && isFinite(qty) && qty <= 0;
        btn.hidden = !show;
    }

    function setStockCell(td, qty) {
        if (!td) return;
        var label = td.querySelector('.js-stock-label');
        if (!label) return;
        if (!isFinite(qty)) {
            td.setAttribute('data-stock', 'NaN');
            label.textContent = '—';
            label.style.color = '#94a3b8';
            label.style.fontWeight = '500';
            updateAddBtn(td, NaN);
            return;
        }
        td.setAttribute('data-stock', String(qty));
        label.textContent = fmtQty(qty);
        if (qty <= 0) {
            label.style.color = '#dc2626';
            label.style.fontWeight = '700';
        } else if (qty < 5) {
            label.style.color = '#ea580c';
            label.style.fontWeight = '700';
        } else {
            label.style.color = '#16a34a';
            label.style.fontWeight = '700';
        }
        updateAddBtn(td, qty);
    }

    function clearStockCells() {
        form.querySelectorAll('.js-current-stock').forEach(function (td) {
            setStockCell(td, NaN);
        });
    }

    function collectPairs() {
        var seen = {};
        var pairs = [];
        form.querySelectorAll('.js-dispatch-item-row').forEach(function (row) {
            var pid = parseInt(row.getAttribute('data-product-id') || '0', 10) || 0;
            var vid = parseInt(row.getAttribute('data-variant-id') || '0', 10) || 0;
            if (pid <= 0) return;
            var key = stockKey(pid, vid);
            if (seen[key]) return;
            seen[key] = true;
            pairs.push({ product_id: pid, variant_id: vid });
        });
        return pairs;
    }

    function setProductsVisible(show) {
        if (productsSection) {
            productsSection.hidden = !show;
        }
        if (warehouseStockLabel) {
            warehouseStockLabel.hidden = !show;
        }
        form.querySelectorAll('.js-dispatch-qty').forEach(function (inp) {
            inp.disabled = !show;
            if (show) {
                inp.setAttribute('required', 'required');
            } else {
                inp.removeAttribute('required');
            }
        });
    }

    function updateWarehouseNameLabel() {
        if (!warehouseNameLabel || !warehouseSel) return;
        var name = '—';
        if (warehouseSel.selectedOptions && warehouseSel.selectedOptions[0] && warehouseSel.value) {
            name = (warehouseSel.selectedOptions[0].textContent || '').trim() || '—';
        }
        warehouseNameLabel.textContent = name;
    }

    function onWarehouseChange() {
        if (!isCreate) {
            loadStock();
            return;
        }
        var wh = warehouseSel ? (parseInt(warehouseSel.value || '0', 10) || 0) : 0;
        if (wh <= 0) {
            setProductsVisible(false);
            clearStockCells();
            updateWarehouseNameLabel();
            return;
        }
        setProductsVisible(true);
        updateWarehouseNameLabel();
        loadStock();
    }

    function loadStock() {
        if (!isCreate || !stockUrl || !warehouseSel) {
            return;
        }
        var wh = parseInt(warehouseSel.value || '0', 10) || 0;
        if (wh <= 0) {
            clearStockCells();
            return;
        }
        var pairs = collectPairs();
        if (pairs.length === 0) {
            clearStockCells();
            return;
        }
        var url = stockUrl
            + (stockUrl.indexOf('?') >= 0 ? '&' : '?')
            + 'warehouse_id=' + encodeURIComponent(String(wh))
            + '&items=' + encodeURIComponent(JSON.stringify(pairs));

        fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    clearStockCells();
                    return;
                }
                var stock = data.stock || {};
                form.querySelectorAll('.js-dispatch-item-row').forEach(function (row) {
                    var pid = parseInt(row.getAttribute('data-product-id') || '0', 10) || 0;
                    var vid = parseInt(row.getAttribute('data-variant-id') || '0', 10) || 0;
                    var key = stockKey(pid, vid);
                    var qty = stock[key] ? parseFloat(stock[key].qty) : 0;
                    if (!isFinite(qty)) qty = 0;
                    setStockCell(row.querySelector('.js-current-stock'), qty);
                });
                validateStock(false);
            })
            .catch(function () {
                clearStockCells();
            });
    }

    function validateStock(hardToast) {
        if (!isCreate) {
            return true;
        }
        var wh = warehouseSel ? (parseInt(warehouseSel.value || '0', 10) || 0) : 0;
        if (wh <= 0) {
            return true;
        }

        var need = {};
        var names = {};
        var stocks = {};
        var rows = form.querySelectorAll('.js-dispatch-item-row');
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var pid = parseInt(row.getAttribute('data-product-id') || '0', 10) || 0;
            var vid = parseInt(row.getAttribute('data-variant-id') || '0', 10) || 0;
            if (pid <= 0) continue;
            var key = stockKey(pid, vid);
            var qty = rowNeedQty(row);
            need[key] = (need[key] || 0) + qty;
            if (!names[key]) {
                names[key] = row.getAttribute('data-product-name') || ('Product #' + pid);
            }
            var td = row.querySelector('.js-current-stock');
            var stockAttr = td ? td.getAttribute('data-stock') : 'NaN';
            if (stockAttr === 'NaN' || stockAttr === null) {
                stocks[key] = NaN;
            } else {
                stocks[key] = parseFloat(stockAttr);
            }
            if (td) {
                updateAddBtn(td, isFinite(stocks[key]) ? stocks[key] : NaN);
            }
        }

        for (var k in need) {
            if (!Object.prototype.hasOwnProperty.call(need, k)) continue;
            var req = need[k];
            if (req <= 0) continue;
            var avail = stocks[k];
            if (!isFinite(avail)) {
                continue;
            }
            if (req > avail + 0.0001) {
                var msg = names[k] + ': stock insufficient. Available ' + fmtQty(avail)
                    + ', dispatch ' + fmtQty(req) + ' — stock cannot go negative. Use Add Stock.';
                if (hardToast) {
                    toastError(msg);
                } else {
                    toastWarning(msg);
                }
                return false;
            }
        }
        return true;
    }

    function closeAddStockModal() {
        if (!addModal) return;
        addModal.hidden = true;
        addModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('confirm-modal-open');
        addStockSaving = false;
        var btn = document.getElementById('addStockSubmitBtn');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Add Stock';
        }
    }

    function openAddStockModal(row) {
        if (!addModal || !addStockForm || !row) return;
        var wh = warehouseSel ? (parseInt(warehouseSel.value || '0', 10) || 0) : 0;
        if (wh <= 0) {
            toastError('Please select Warehouse first.');
            return;
        }
        var pid = parseInt(row.getAttribute('data-product-id') || '0', 10) || 0;
        var vid = parseInt(row.getAttribute('data-variant-id') || '0', 10) || 0;
        var pname = row.getAttribute('data-product-name') || ('Product #' + pid);
        if (pid <= 0) {
            toastError('Product missing.');
            return;
        }

        var whName = '';
        if (warehouseSel && warehouseSel.selectedOptions && warehouseSel.selectedOptions[0]) {
            whName = warehouseSel.selectedOptions[0].textContent || '';
        }

        var td = row.querySelector('.js-current-stock');
        var cur = td ? parseFloat(td.getAttribute('data-stock') || '0') : 0;
        if (!isFinite(cur)) cur = 0;

        document.getElementById('addStockWarehouseId').value = String(wh);
        document.getElementById('addStockProductId').value = String(pid);
        document.getElementById('addStockVariantId').value = String(vid);
        document.getElementById('addStockQty').value = '';
        document.getElementById('addStockDate').value = todayStr;
        document.getElementById('addStockRemark').value = 'Added from Dispatch';

        var info = document.getElementById('dispatchAddStockInfo');
        if (info) {
            info.innerHTML =
                '<div class="fu-modal-info-row"><span>Warehouse :-</span> <strong>' + escapeHtml(whName) + '</strong></div>' +
                '<div class="fu-modal-info-row"><span>Product :-</span> <strong>' + escapeHtml(pname) + '</strong></div>' +
                '<div class="fu-modal-info-row"><span>Current Stock :-</span> <strong>' + escapeHtml(fmtQty(cur)) + '</strong></div>';
        }
        var sub = document.getElementById('dispatchAddStockSub');
        if (sub) {
            sub.textContent = 'Credit stock for dispatch';
        }

        addModal.hidden = false;
        addModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('confirm-modal-open');
        if (typeof window.CrmInitDates === 'function') {
            window.CrmInitDates(addModal);
        }
        setTimeout(function () {
            var q = document.getElementById('addStockQty');
            if (q) {
                q.focus();
                q.select();
            }
        }, 50);
    }

    function initAddStockModal() {
        if (!addModal || !addStockForm) return;

        addModal.querySelectorAll('[data-close-add-stock]').forEach(function (node) {
            node.addEventListener('click', closeAddStockModal);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && addModal && !addModal.hidden) {
                closeAddStockModal();
            }
        });

        form.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-add-stock-btn');
            if (!btn) return;
            e.preventDefault();
            var row = btn.closest('.js-dispatch-item-row');
            openAddStockModal(row);
        });

        addStockForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (addStockSaving || !addStockUrl) return false;

            var wh = parseInt(document.getElementById('addStockWarehouseId').value || '0', 10) || 0;
            var pid = parseInt(document.getElementById('addStockProductId').value || '0', 10) || 0;
            var vid = parseInt(document.getElementById('addStockVariantId').value || '0', 10) || 0;
            var qty = parseFloat(document.getElementById('addStockQty').value || '0') || 0;
            var entryDate = (document.getElementById('addStockDate').value || '').trim();
            var remark = (document.getElementById('addStockRemark').value || '').trim();

            if (wh <= 0) {
                toastError('Warehouse is required.');
                return false;
            }
            if (pid <= 0) {
                toastError('Product is required.');
                return false;
            }
            if (qty <= 0) {
                toastError('Quantity is required.');
                return false;
            }

            addStockSaving = true;
            var submitBtn = document.getElementById('addStockSubmitBtn');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving…';
            }

            var body = new FormData();
            body.append('warehouse_id', String(wh));
            body.append('product_id', String(pid));
            body.append('variant_id', String(vid));
            body.append('quantity', String(qty));
            body.append('entry_date', entryDate);
            body.append('remark', remark);

            fetch(addStockUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body: body
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !data.ok) {
                        toastError((data && data.error) ? data.error : 'Unable to add stock.');
                        addStockSaving = false;
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="fa-solid fa-check"></i> Add Stock';
                        }
                        return;
                    }
                    toastSuccess(data.message || 'Stock added successfully.');
                    closeAddStockModal();
                    loadStock();
                })
                .catch(function () {
                    toastError('Unable to add stock.');
                    addStockSaving = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fa-solid fa-check"></i> Add Stock';
                    }
                });

            return false;
        });
    }

    function initCk() {
        if (!el || el.getAttribute('data-ck-ready') === '1') return;
        var ClassicEditor = (window.CKEDITOR && CKEDITOR.ClassicEditor)
            || (window.ClassicEditor)
            || null;
        if (!ClassicEditor || typeof ClassicEditor.create !== 'function') {
            return;
        }
        el.setAttribute('data-ck-ready', '1');
        ClassicEditor.create(el, {
            toolbar: ['bold', 'italic', 'link', 'bulletedList', 'numberedList', '|', 'undo', 'redo']
        }).then(function (editor) {
            editorInstance = editor;
        }).catch(function () { /* ignore */ });
    }

    if (warehouseSel) {
        // Native + Select2 (jQuery trigger) — Select2 alone does not always fire native listeners
        warehouseSel.addEventListener('change', onWarehouseChange);
        if (window.jQuery) {
            window.jQuery(warehouseSel).on('change.select2 select2:select select2:clear', onWarehouseChange);
        }
    }
    form.querySelectorAll('.js-dispatch-qty').forEach(function (inp) {
        inp.addEventListener('change', function () { validateStock(true); });
        inp.addEventListener('blur', function () { validateStock(true); });
        inp.addEventListener('input', function () {
            var row = inp.closest('.js-dispatch-item-row');
            if (!row) return;
            var td = row.querySelector('.js-current-stock');
            if (!td) return;
            var stockAttr = td.getAttribute('data-stock');
            var qty = (stockAttr === 'NaN' || stockAttr === null) ? NaN : parseFloat(stockAttr);
            updateAddBtn(td, qty);
        });
    });

    form.addEventListener('submit', function (e) {
        if (submitLock) {
            e.preventDefault();
            return false;
        }

        var soId = parseInt((form.querySelector('[name="sales_order_id"]') || {}).value || '0', 10) || 0;
        if (soId <= 0) {
            e.preventDefault();
            toastError('Sales Order required.');
            return false;
        }

        var wh = parseInt((form.querySelector('#warehouse_id') || {}).value || '0', 10) || 0;
        if (wh <= 0) {
            e.preventDefault();
            toastError('Please select Warehouse.');
            return false;
        }

        var qtyInputs = form.querySelectorAll('input[name="qty[]"]');
        var hasQty = false;
        for (var i = 0; i < qtyInputs.length; i++) {
            if (parseFloat(qtyInputs[i].value || '0') > 0) {
                hasQty = true;
                break;
            }
        }
        if (!hasQty) {
            e.preventDefault();
            toastError('Please enter at least one dispatch quantity.');
            return false;
        }

        for (var j = 0; j < qtyInputs.length; j++) {
            var inp = qtyInputs[j];
            var max = parseFloat(inp.getAttribute('max') || '0');
            var val = parseFloat(inp.value || '0');
            if (max > 0 && val > max + 0.0001) {
                e.preventDefault();
                toastError('Dispatch qty cannot exceed remaining (' + max + ').');
                return false;
            }
        }

        if (!validateStock(true)) {
            e.preventDefault();
            return false;
        }

        if (editorInstance && el) {
            el.value = editorInstance.getData();
        }

        submitLock = true;
        var btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving…';
        }
        return true;
    });

    function boot() {
        initCk();
        initAddStockModal();
        onWarehouseChange();
        // Select2 binds after footer scripts — re-check warehouse value
        setTimeout(onWarehouseChange, 100);
        setTimeout(onWarehouseChange, 400);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
