<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include $parent . 'modules/navigationBar.php';
include $parent . 'modules/function.php';
require_login();

include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

$barcode = $_GET['barcode'] ?? '';
$barcode = htmlspecialchars($barcode);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <?= link_list() ?>
    <title>ADD PRODUCT</title>
    <style>
        .form-container {
            max-width: 35rem;
            margin: 0 auto;
        }

        .hint {
            font-size: .8rem;
            opacity: .75;
        }

        .barcode-actions {
            display: flex;
            align-items: center;
            gap: .75rem;
            margin-top: .5rem;
        }

        .barcode-actions .btn,
        .barcode-actions button {
            white-space: nowrap;
        }

        .cols-7-3 {
            display: grid;
            grid-template-columns: 69% 29%;
            gap: 2%
        }

        #generate-barcode {
            margin-top: 1rem;
        }
    </style>
</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <?= sidebar('add-product') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">ADD PRODUCT</h1>
            </div>

            <div class="form-container">
                <div class="grid cols-3">
                    <div></div>
                    <?= submit_button('new-product', 'NEW', '') ?>
                    <?= submit_button('save-product', 'SAVE', '') ?>
                </div>

                <!-- BARCODE -->
                <div class="cols-7-3">
                    <?= input_4('barcode', 'BARCODE:', 'text', 'maxlength="50" required', '', '' . $barcode) ?>
                    <?= submit_button('generate-barcode', 'GENERATE', '') ?>
                </div>

                <?= input_4('code', 'ITEM CODE:', '', 'maxlength="50"') ?>
                <?= input_4('description', 'DESCRIPTION', '', 'maxlength="50" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"') ?>

                <?= select_with_add_button('unit_measure', 'UNIT MEASURE', 'unit-measure', "openAddCategoryModal('unit_measure')", ['pcs', 'pck', 'box']) ?>
                <?= select_with_add_button('brand', 'BRAND', 'product-brand', "openAddCategoryModal('brand')") ?>
                <?= select_with_add_button('category', 'CATEGORY', 'product-category', "openAddCategoryModal('category')") ?>
                <?= select_with_add_button('type', 'TYPE', 'product-type', "openAddCategoryModal('type')") ?>
                <?= select_with_add_button('supplier_name', 'SUPPLIER NAME', 'suppller-name', "openAddCategoryModal('supplier_name')") ?>

                <div class="grid cols-3">
                    <?= input_4('min_stock', 'MIN STOCK:', 'number', 'min="0" step="1" value="0"') ?>
                    <?= input_4('max_stock', 'MAX STOCK:', 'number', 'min="0" step="1" value="0"') ?>
                    <?= input_4('no_of_days', 'NO OF DAYS:', 'number', 'min="0" step="1" value="0"') ?>
                </div>
            </div>
        </main>
    </div>

    <!-- ADD CATEGORY MODAL -->
    <div id="add-product-category" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <p>ADD <span id="category-name-modal"></span> CATEGORY</p>
                <span class="close" onclick="closeModal('add-product-category')">&times;</span>
            </div>
            <div class="modal-body">
                <input class="hidden" name="category" id="product-category-input">
                <?= input_4('value', 'VALUE:', 'maxlength="50" required') ?>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('add-product-category')") ?>
                    <?= submit_button('save-patient-swo', 'SAVE', "saveDelivery()") ?>
                </div>
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <script>
        // ---------------------------------------------
        // Constants / Maps
        // ---------------------------------------------
        const CATEGORY_TO_SELECT_ID = {
            unit_measure: 'unit-measure',
            brand: 'product-brand',
            type: 'product-type',
            category: 'product-category',
            supplier_name: 'suppller-name'
        };
        const SELECT_IDS = {
            ...CATEGORY_TO_SELECT_ID
        };

        // ---------------------------------------------
        // Modal helpers
        // ---------------------------------------------
        function openAddCategoryModal(type) {
            openModal('add-product-category');
            get('#product-category-input').value = '';
            get('#value').value = '';
            get('#product-category-input').value = type;
            document.getElementById('category-name-modal').innerText = type.toUpperCase();
        }

        async function saveDelivery() {
            const btn = document.getElementById('save-patient-swo');
            const categoryEl = document.getElementById('product-category-input');
            const valueEl = document.getElementById('value');
            const category = (categoryEl?.value || '').trim();
            const value = (valueEl?.value || '').trim();
            if (!category || !value) return alert('Category and Value are required.');

            let parent_id = null;
            if (category === 'type') {
                const categorySelect = document.getElementById('product-category');
                if (!categorySelect) return alert('Select a category before adding a type.');
                const selectedOption = categorySelect.options[categorySelect.selectedIndex];
                parent_id = parseInt(selectedOption?.dataset?.id || 0, 10);
                if (!parent_id) return alert('Please select a valid category for the new type.');
            }

            const payload = {
                category,
                value
            };
            if (parent_id !== null) payload.parent_id = parent_id;

            const sel = document.getElementById(CATEGORY_TO_SELECT_ID[category]);
            if (sel) {
                const wanted = value.toLowerCase();
                for (const opt of sel.options) {
                    if (opt.value.toLowerCase() === wanted) {
                        sel.value = opt.value;
                        sel.dispatchEvent(new Event('change'));
                        if (typeof closeModal === 'function') closeModal('add-product-category');
                        alert('Value already exists.');
                        return;
                    }
                }
            }

            try {
                btn.disabled = true;
                btn.textContent = 'Saving...';
                const res = await fetch('../modules/inventory/addProductCategory.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    console.error('Server response:', data);
                    alert('Save failed: ' + (data.error || 'Unknown error'));
                    return;
                }
                await refreshCategory(category, value, data.id);
                valueEl.value = '';
                if (typeof closeModal === 'function') closeModal('add-product-category');
            } catch (e) {
                console.error(e);
                alert('Network error while saving.');
            } finally {
                btn.disabled = false;
                btn.textContent = 'SAVE';
            }
        }

        // ---------------------------------------------
        // Select utilities (PLACEHOLDER-SAFE)
        // ---------------------------------------------
        function setOptions(selectId, items, placeholderText = '', preselectValue = null, preselectId = null) {
            const sel = document.getElementById(selectId);
            if (!sel) return;

            sel.innerHTML = '';
            const ph = document.createElement('option');
            ph.value = '';
            ph.textContent = placeholderText || '-- Select --';
            ph.disabled = true;
            ph.selected = true;
            sel.appendChild(ph);

            for (const item of items) {
                const opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.value;
                if (item.id !== undefined) opt.dataset.id = item.id;
                if (item.parent_id !== undefined) opt.dataset.parentId = item.parent_id;
                sel.appendChild(opt);
            }

            // cache raw type options for filtering by category
            if (selectId === 'product-type') {
                sel._allOptions = Array.from(sel.options)
                    .filter(o => o.dataset.id)
                    .map(o => ({
                        id: parseInt(o.dataset.id, 10),
                        value: o.value,
                        parent_id: parseInt(o.dataset.parentId || 0, 10)
                    }));
            }

            if (preselectId) {
                for (const opt of sel.options) {
                    if (parseInt(opt.dataset.id, 10) === preselectId) {
                        sel.value = opt.value;
                        break;
                    }
                }
            } else if (preselectValue) {
                for (const opt of sel.options) {
                    if (opt.value.toLowerCase() === String(preselectValue).toLowerCase()) {
                        sel.value = opt.value;
                        break;
                    }
                }
            }
            sel.dispatchEvent(new Event('change'));
        }

        async function loadProductInfoCategories() {
            const categories = Object.keys(CATEGORY_TO_SELECT_ID);
            const url = '../modules/inventory/getProductCategory.php?categories=' + encodeURIComponent(categories.join(','));
            try {
                const res = await fetch(url, {
                    headers: {
                        Accept: 'application/json'
                    }
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    console.error('Category fetch failed', data);
                    return;
                }
                const map = data.data || {};
                for (const cat of categories) {
                    const selectId = CATEGORY_TO_SELECT_ID[cat];
                    const list = Array.isArray(map[cat]) ? map[cat] : [];
                    setOptions(selectId, list, '-- Select ' + cat.replace(/_/g, ' ').toUpperCase() + ' --');
                }
            } catch (e) {
                console.error('Network error loading categories', e);
            }
        }

        async function refreshCategory(cat, preselectValue = null, preselectId = null) {
            if (!cat) return;
            const url = '../modules/inventory/getProductCategory.php?category=' + encodeURIComponent(cat);
            try {
                const res = await fetch(url, {
                    headers: {
                        Accept: 'application/json'
                    }
                });
                const data = await res.json();
                if (!res.ok || !data.success) return;

                const list = Array.isArray(data.data[cat]) ? data.data[cat] : [];
                const selectId = CATEGORY_TO_SELECT_ID[cat];
                const sel = document.getElementById(selectId);
                if (!sel) return;

                // Non-destructive add (keeps placeholder as first option)
                for (const item of list) {
                    const exists = Array.from(sel.options).some(o => o.value === item.value);
                    if (!exists) {
                        const opt = document.createElement('option');
                        opt.value = item.value;
                        opt.textContent = item.value;
                        if (item.id !== undefined) opt.dataset.id = item.id;
                        if (item.parent_id !== undefined) opt.dataset.parentId = item.parent_id;
                        sel.appendChild(opt);
                    }
                }

                if (preselectId) {
                    for (const opt of sel.options) {
                        if (parseInt(opt.dataset.id, 10) === preselectId) {
                            sel.value = opt.value;
                            break;
                        }
                    }
                } else if (preselectValue) {
                    for (const opt of sel.options) {
                        if (opt.value.toLowerCase() === String(preselectValue).toLowerCase()) {
                            sel.value = opt.value;
                            break;
                        }
                    }
                }

                sel.dispatchEvent(new Event('change'));

                if (cat === 'type') {
                    sel._allOptions = Array.from(sel.options)
                        .filter(o => o.dataset.id)
                        .map(o => ({
                            id: parseInt(o.dataset.id, 10),
                            value: o.value,
                            parent_id: parseInt(o.dataset.parentId || 0, 10)
                        }));
                }
            } catch (e) {
                console.error('refreshCategory failed:', e);
            }
        }

        // ---------------------------------------------
        // Category -> Type filtering (existing behavior)
        // ---------------------------------------------
        document.getElementById('product-category')?.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            if (!selected) return;
            const categoryId = parseInt(selected.dataset.id || 0, 10);

            const typeSelect = document.getElementById('product-type');
            if (!typeSelect) return;

            const all = typeSelect._allOptions || [];
            typeSelect.innerHTML = '';
            const ph = document.createElement('option');
            ph.value = '';
            ph.textContent = '-- Select TYPE --';
            ph.disabled = true;
            ph.selected = true;
            typeSelect.appendChild(ph);

            const filtered = all.filter(opt => opt.parent_id === categoryId);
            for (const opt of filtered) {
                const o = document.createElement('option');
                o.value = opt.value;
                o.textContent = opt.value;
                o.dataset.id = opt.id;
                o.dataset.parentId = opt.parent_id;
                typeSelect.appendChild(o);
            }
        });

        // ---------------------------------------------
        // Small helpers for safe selection order
        // ---------------------------------------------
        function selectIfExists(selectEl, value) {
            if (!selectEl) return false;
            const wanted = String(value || '').trim().toLowerCase();
            if (!wanted) return false;
            for (const opt of selectEl.options) {
                if (String(opt.value).trim().toLowerCase() === wanted) {
                    selectEl.value = opt.value;
                    return true;
                }
            }
            return false;
        }

        function resetSelect(selectEl, placeholderText = null) {
            if (!selectEl) return;
            selectEl.selectedIndex = 0;
            if (placeholderText && selectEl.options[0]) {
                selectEl.options[0].textContent = placeholderText;
            }
        }

        // ---------------------------------------------
        // Barcode search UX
        // ---------------------------------------------
        function showBarcodeLoading() {
            let spinner = document.getElementById('barcode-loading');
            if (!spinner) {
                spinner = document.createElement('span');
                spinner.id = 'barcode-loading';
                spinner.textContent = ' Loading...';
                spinner.style.fontSize = '0.9rem';
                spinner.style.opacity = '0.8';
                const input = document.getElementById('barcode');
                input?.parentNode?.insertBefore(spinner, input.nextSibling);
            }
        }

        function hideBarcodeLoading() {
            const spinner = document.getElementById('barcode-loading');
            if (spinner) spinner.remove();
        }

        let _fetching = false;
        async function fetchByBarcode(barcode) {
            if (!barcode || _fetching) return;
            _fetching = true;
            showBarcodeLoading();
            try {
                const res = await fetch('../modules/inventory/getProductByBarcode.php?barcode=' + encodeURIComponent(barcode), {
                    headers: {
                        Accept: 'application/json'
                    }
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    fillProductForm(null);
                    if (res.status !== 404) alert('Lookup failed: ' + (data.error || `HTTP ${res.status}`));
                    return;
                }
                fillProductForm(data.data);
            } catch (e) {
                console.error('Network error:', e);
                alert('Network error while searching barcode.');
            } finally {
                hideBarcodeLoading();
                _fetching = false;
            }
        }

        function debounce(fn, delay = 300) {
            let t;
            return (...args) => {
                clearTimeout(t);
                t = setTimeout(() => fn(...args), delay);
            };
        }

        (function attachBarcodeListeners() {
            const input = document.getElementById('barcode');
            if (!input) return;
            let lastQueried = '';

            input.addEventListener('keydown', e => {
                if (e.key === 'Enter') {
                    const val = input.value.trim();
                    if (!val) return;
                    lastQueried = val;
                    fetchByBarcode(val);
                }
            });

            input.addEventListener('blur', () => {
                const val = input.value.trim();
                if (!val) return;
                if (val !== lastQueried) lastQueried = val;
                fetchByBarcode(val);
            });

            const autoSearch = debounce(() => {
                const val = input.value.trim();
                if (val && (val.length >= 3 || val.length >= 12)) {
                    if (val !== lastQueried) {
                        lastQueried = val;
                        fetchByBarcode(val);
                    }
                }
            }, 300);
            input.addEventListener('input', autoSearch);
            input.addEventListener('paste', () => setTimeout(autoSearch, 0));

            window.__setBarcodeWithoutSearch = function(val) {
                input.value = val;
                lastQueried = val; // prevent immediate auto-search
            };
        })();

        // ---------------------------------------------
        // EAN-13 generator (client-side)
        // ---------------------------------------------
        function ean13CheckDigit(twelveDigits) {
            let sum = 0;
            for (let i = 0; i < 12; i++) {
                const n = parseInt(twelveDigits[i], 10);
                sum += (i % 2 === 0) ? n : n * 3;
            }
            return String((10 - (sum % 10)) % 10);
        }

        function random12Digits() {
            let s = String(Math.floor(Math.random() * 9) + 1);
            for (let i = 0; i < 11; i++) s += Math.floor(Math.random() * 10);
            return s;
        }

        function generateEAN13() {
            const base = random12Digits();
            return base + ean13CheckDigit(base);
        }
        document.getElementById('generate-barcode').addEventListener('click', () => {
            const code = generateEAN13();
            if (typeof window.__setBarcodeWithoutSearch === 'function') {
                window.__setBarcodeWithoutSearch(code);
            } else {
                const el = document.getElementById('barcode');
                if (el) el.value = code;
            }
            fillProductForm(null);
        });

        // ---------------------------------------------
        // NEW / SAVE actions
        // ---------------------------------------------
        function nnInt(v) {
            const n = parseInt(String(v || '0'), 10);
            return isNaN(n) || n < 0 ? 0 : n;
        }

        document.getElementById('new-product').addEventListener('click', () => {
            get('#barcode').value = '';
            get('#code').value = '';
            get('#description').value = '';

            // reset selects
            for (const key of Object.keys(SELECT_IDS)) {
                const sel = document.getElementById(SELECT_IDS[key]);
                if (!sel) continue;
                if (key === 'type') {
                    sel.innerHTML = '';
                    const ph = document.createElement('option');
                    ph.value = '';
                    ph.textContent = '-- Select TYPE --';
                    ph.disabled = true;
                    ph.selected = true;
                    sel.appendChild(ph);
                } else {
                    sel.selectedIndex = 0;
                }
                sel.dispatchEvent(new Event('change'));
            }
            get('#min_stock').value = '0';
            get('#max_stock').value = '0';
            get('#no_of_days').value = '0';
        });

        document.getElementById('save-product').addEventListener('click', async () => {
            const barcode = get('#barcode').value.trim();
            if (!barcode) return alert('BARCODE is required.');

            const minVal = nnInt(get('#min_stock').value);
            const maxVal = nnInt(get('#max_stock').value);
            const daysVal = nnInt(get('#no_of_days').value);

            if (maxVal > 0 && minVal > maxVal) {
                return alert('MIN STOCK cannot be greater than MAX STOCK.');
            }

            const payload = new FormData();
            payload.append('barcode', barcode);
            payload.append('code', get('#code').value.trim());
            payload.append('description', get('#description').value.trim().toUpperCase());
            for (const key of Object.keys(SELECT_IDS)) {
                payload.append(key, get(`#${SELECT_IDS[key]}`).value);
            }
            payload.append('min_stock', String(minVal));
            payload.append('max_stock', String(maxVal));
            payload.append('no_of_days', String(daysVal));

            try {
                const res = await fetch('../modules/inventory/saveProduct.php', {
                    method: 'POST',
                    body: payload
                });
                const data = await res.json();
                if (data.success) {
                    alert(`${data.mode === 'insert' ? 'Inserted' : 'Updated'} successfully!\nID: ${data.id}`);
                    // clear form
                    get('#barcode').value = '';
                    get('#code').value = '';
                    get('#description').value = '';
                    for (const key of Object.keys(SELECT_IDS)) {
                        const sel = document.getElementById(SELECT_IDS[key]);
                        if (sel) {
                            if (key === 'type') {
                                sel.innerHTML = '';
                                const ph = document.createElement('option');
                                ph.value = '';
                                ph.textContent = '-- Select TYPE --';
                                ph.disabled = true;
                                ph.selected = true;
                                sel.appendChild(ph);
                            } else {
                                sel.selectedIndex = 0;
                            }
                            sel.dispatchEvent(new Event('change'));
                        }
                    }
                    get('#min_stock').value = '0';
                    get('#max_stock').value = '0';
                    get('#no_of_days').value = '0';
                } else {
                    alert('Failed: ' + (data.message || 'Unknown error'));
                }
            } catch (err) {
                console.error(err);
                alert('Network error while saving product.');
            }
        });

        // ---------------------------------------------
        // FILL FORM (fixed ordering: Category -> Type)
        // ---------------------------------------------
        function fillProductForm(row) {
            const codeEl = document.getElementById('code');
            const descEl = document.getElementById('description');
            const min_stock = document.getElementById('min_stock');
            const max_stock = document.getElementById('max_stock');
            const no_of_days = document.getElementById('no_of_days');

            const unitSel = document.getElementById('unit-measure');
            const brandSel = document.getElementById('product-brand');
            const catSel = document.getElementById('product-category');
            const typeSel = document.getElementById('product-type');
            const suppSel = document.getElementById('suppller-name');

            if (!row) {
                if (codeEl) codeEl.value = '';
                if (descEl) descEl.value = '';

                resetSelect(unitSel, '-- Select UNIT MEASURE --');
                resetSelect(brandSel, '-- Select BRAND --');
                resetSelect(catSel, '-- Select CATEGORY --');

                // type depends on category: build placeholder
                typeSel.innerHTML = '';
                const ph = document.createElement('option');
                ph.value = '';
                ph.textContent = '-- Select TYPE --';
                ph.disabled = true;
                ph.selected = true;
                typeSel.appendChild(ph);

                resetSelect(suppSel, '-- Select SUPPLIER NAME --');

                if (min_stock) min_stock.value = '0';
                if (max_stock) max_stock.value = '0';
                if (no_of_days) no_of_days.value = '0';
                return;
            }

            // basic fields
            if (codeEl) codeEl.value = row.code ?? '';
            if (descEl) descEl.value = (row.description ?? '').toUpperCase();

            // simple selects (choose only if exists)
            selectIfExists(unitSel, row.unit_measure) || resetSelect(unitSel);
            selectIfExists(brandSel, row.brand) || resetSelect(brandSel);
            selectIfExists(suppSel, row.supplier_name) || resetSelect(suppSel);

            // CATEGORY first (this triggers type filtering)
            const categoryWasSet = selectIfExists(catSel, row.category);
            if (categoryWasSet) {
                catSel.dispatchEvent(new Event('change'));
            } else {
                resetSelect(catSel);
                // rebuild type placeholder
                typeSel.innerHTML = '';
                const tph = document.createElement('option');
                tph.value = '';
                tph.textContent = '-- Select TYPE --';
                tph.disabled = true;
                tph.selected = true;
                typeSel.appendChild(tph);
            }

            // after category change rebuilt the type list, pick the type *if it exists* under that category
            setTimeout(() => {
                const picked = selectIfExists(typeSel, row.type);
                if (!picked) resetSelect(typeSel); // keep placeholder if not in filtered list
            }, 0);

            // numerics
            if (min_stock) min_stock.value = String(row.min_stock ?? '0');
            if (max_stock) max_stock.value = String(row.max_stock ?? '0');
            if (no_of_days) no_of_days.value = String(row.no_of_days ?? '0');
        }

        // ---------------------------------------------
        // Init
        // ---------------------------------------------
        async function initPage() {
            await loadProductInfoCategories();
            const prefill = (document.getElementById('barcode')?.value || '').trim();
            if (prefill) {
                fetchByBarcode(prefill);
            }
        }
        document.addEventListener('DOMContentLoaded', initPage);
    </script>
</body>

</html>