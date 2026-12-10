/**
 * Create Product Stock History
 * Way 1: Select Product → Category + Sub Category auto fill
 * Way 2: Category → Sub Category → Product list filter
 * Works with global CrmSelect2.
 */
(function () {
    if (!(window.jQuery && document.getElementById('stockEntryForm'))) {
        return;
    }

    var prefill = window.STOCK_FORM_PREFILL || {};
    var allProducts = Array.isArray(window.STOCK_PRODUCTS) ? window.STOCK_PRODUCTS : [];
    var syncingFromProduct = false;

    function setSelectValue($el, value) {
        var v = value == null || value === '' ? '' : String(value);
        $el.val(v);
        if (window.CrmSelect2 && typeof window.CrmSelect2.rebind === 'function') {
            window.CrmSelect2.rebind($el);
            $el.val(v);
        }
        // Update Select2 display without re-entering our change handlers
        $el.trigger('change.select2');
    }

    function fillSelect($el, items, placeholder, selected) {
        var html = '<option value="">' + placeholder + '</option>';
        (items || []).forEach(function (it) {
            var sel = String(it.id) === String(selected || '') ? ' selected' : '';
            var attrs = '';
            if (it.category_id != null) {
                attrs += ' data-category-id="' + it.category_id + '"';
            }
            if (it.subcategory_id != null) {
                attrs += ' data-subcategory-id="' + it.subcategory_id + '"';
            }
            html += '<option value="' + it.id + '"' + attrs + sel + '>'
                + $('<div/>').text(it.name).html() + '</option>';
        });
        if (window.CrmSelect2 && typeof window.CrmSelect2.destroy === 'function') {
            window.CrmSelect2.destroy($el);
        }
        $el.html(html);
        setSelectValue($el, selected || '');
    }

    function findProduct(id) {
        id = parseInt(id || '0', 10) || 0;
        for (var i = 0; i < allProducts.length; i++) {
            if (parseInt(allProducts[i].id, 10) === id) {
                return allProducts[i];
            }
        }
        return null;
    }

    function filteredProducts(catId, subId) {
        catId = parseInt(catId || '0', 10) || 0;
        subId = parseInt(subId || '0', 10) || 0;
        if (!catId && !subId) {
            return allProducts.slice();
        }
        return allProducts.filter(function (p) {
            if (catId && parseInt(p.category_id, 10) !== catId) return false;
            if (subId && parseInt(p.subcategory_id, 10) !== subId) return false;
            return true;
        });
    }

    function refreshProducts(selected) {
        var catId = jQuery('#product_category_id').val() || 0;
        var subId = jQuery('#product_subcategory_id').val() || 0;
        var list = filteredProducts(catId, subId);
        var selId = parseInt(selected || '0', 10) || 0;
        if (selId) {
            var exists = list.some(function (p) { return parseInt(p.id, 10) === selId; });
            if (!exists) {
                var p = findProduct(selId);
                if (p) list.push(p);
            }
        }
        fillSelect(jQuery('#product_id'), list, 'Select Product', selected || '');
    }

    function loadSubcategories(catId, selected, thenFn) {
        if (!catId) {
            fillSelect(jQuery('#product_subcategory_id'), [], 'Select Product Subcategory', '');
            if (typeof thenFn === 'function') thenFn();
            return;
        }
        jQuery.getJSON(window.INVENTORY_OPTIONS_URL, {
            type: 'subcategory',
            parent_id: catId
        }).done(function (res) {
            fillSelect(
                jQuery('#product_subcategory_id'),
                (res && res.items) || [],
                'Select Product Subcategory',
                selected
            );
            if (typeof thenFn === 'function') thenFn();
        }).fail(function () {
            fillSelect(jQuery('#product_subcategory_id'), [], 'Select Product Subcategory', '');
            if (typeof thenFn === 'function') thenFn();
        });
    }

    /** Way 1: Product → auto Category + Sub Category */
    function applyCategoryFromProduct(productId) {
        var p = findProduct(productId);
        if (!p) {
            var $opt = jQuery('#product_id option:selected');
            p = {
                category_id: parseInt($opt.attr('data-category-id') || '0', 10) || 0,
                subcategory_id: parseInt($opt.attr('data-subcategory-id') || '0', 10) || 0
            };
        }
        var catId = parseInt(p.category_id, 10) || 0;
        var subId = parseInt(p.subcategory_id, 10) || 0;
        if (!catId) return;

        syncingFromProduct = true;
        setSelectValue(jQuery('#product_category_id'), catId);
        loadSubcategories(catId, subId, function () {
            refreshProducts(productId);
            syncingFromProduct = false;
        });
    }

    /** Way 2: Category change → load Sub + filter Product */
    jQuery('#product_category_id').on('change', function () {
        if (syncingFromProduct) return;
        var catId = jQuery(this).val() || 0;
        loadSubcategories(catId, '');
        refreshProducts('');
    });

    /** Way 2: Sub Category change → filter Product */
    jQuery('#product_subcategory_id').on('change', function () {
        if (syncingFromProduct) return;
        refreshProducts('');
    });

    /** Way 1: Product change → auto cat/sub */
    jQuery('#product_id').on('change', function () {
        if (syncingFromProduct) return;
        var prodId = jQuery(this).val() || 0;
        if (prodId) {
            applyCategoryFromProduct(prodId);
        }
    });

    // Init — show all products first (direct select allowed)
    var catId = prefill.product_category_id || 0;
    var subId = prefill.product_subcategory_id || 0;
    var prodId = prefill.product_id || parseInt(jQuery('#product_id').val() || '0', 10) || 0;

    fillSelect(jQuery('#product_id'), allProducts, 'Select Product', prodId || '');

    if (prodId) {
        applyCategoryFromProduct(prodId);
    } else if (catId) {
        setSelectValue(jQuery('#product_category_id'), catId);
        loadSubcategories(catId, subId, function () {
            refreshProducts(prodId);
        });
    }
})();
