<?php
$parent = '../'; // Adjust the path as needed

require_once $parent . 'modules/auth.php';
include $parent . 'modules/navigationBar.php';
include $parent . 'modules/function.php';
require_login();

// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?= link_list() ?>
    <title>DELIVERY DASHBOARD</title>
    <style>
        .form-container {
            max-width: 35rem;
            margin: 0 auto;
        }

        .bar-desc-qty-add {
            display: grid;
            grid-template-columns: 19% 37% 19% 19%;
            gap: 2%;
        }

        .summary-type {
            background: #f7f7f7;
            border: 1px solid #ddd;
            padding: .5rem .75rem;
            font-weight: 700;
        }

        .summary-brand-row {
            background: #eef6ff;
            font-weight: 600;
        }

        .summary-type-row {
            background: #e9ecef;
            font-weight: 700;
        }

        .summary-brand {
            border-left: 3px solid #ddd;
            padding: .25rem .75rem .25rem 1rem;
            color: #444;
        }

        .muted {
            color: #777;
            font-style: italic;
        }

        .filters-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .75rem;
            align-items: end;
        }

        .full-w {
            width: 100%;
        }

        .tr-mono td {
            font-variant-numeric: tabular-nums;
        }

        .ta-r {
            text-align: right;
        }

        .ta-c {
            text-align: center;
        }

        .fw-600 {
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('report') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">REPORT</h1>
            </div>

            <div>
                <!-- Filters row 1 -->
                <div class="grid cols-4">
                    <?= select_4_sameval('category', 'PRODUCT CATEGORY') ?>
                    <?= select_4_sameval('type', 'PRODUCT TYPE') ?>
                    <?= input_4('total-stock', 'TOTAL STOCK', '', 'readonly') ?>

                    <a href="preview_all.php" class="submit-button" style="width: 15rem; margin-top: 1.25rem;" target="blank">
                        PREVIEW ALL
                    </a>
                    <a href="preview_details.php" id="preview-details" class="submit-button" style="width: 15rem; margin-top: 1.25rem;" target="blank">
                        PREVIEW DETAILS
                    </a>
                </div>

                <!-- Filters row 2 (BARCODE LOOKUP) -->
                <div class="filters-row" style="margin-top:.75rem;">
                    <?= input_4('barcode', 'BARCODE', '') ?>
                    <button id="check-barcode" class="submit-button" style="height: 2.6rem;">CHECK BARCODE</button>
                    <div class="muted" style="line-height:2.6rem;">Tip: scan a barcode then press Enter</div>
                    <div></div>
                </div>

                <div class="res-table" style="margin-top:.75rem;">
                    <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-products">
                        <thead>
                            <tr>
                                <th style="border:1px solid #ccc; padding:8px;">BARCODE</th>
                                <th style="border:1px solid #ccc; padding:8px;">CODE</th>
                                <th style="border:1px solid #ccc; padding:8px;">DESCRIPTION</th>
                                <th style="border:1px solid #ccc; padding:8px;">BRAND</th>
                                <th style="border:1px solid #ccc; padding:8px;">STOCK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th colspan="5" style="text-align: center; padding: 1rem;">SELECT CATEGORY OR TYPE</th>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <?= script_list() ?>

    <!-- CATEGORY / TYPE LOADING + DEPENDENT FILTERING -->
    <script>
        /**
         * We now support:
         * - category: [{id, value}]
         * - type:     [{id, value, parent_id}]  (parent_id === category.id)
         */
        const CATEGORY_TO_SELECT_ID = {
            category: 'category',
            type: 'type'
        };

        let CATEGORY_CACHE = {
            category: [], // [{id,value}]
            type: [] // [{id,value,parent_id}]
        };

        function appendOption(sel, {
            value,
            text,
            disabled = false,
            selected = false
        }) {
            const opt = document.createElement('option');
            opt.value = String(value);
            opt.textContent = String(text);
            if (disabled) opt.disabled = true;
            if (selected) opt.selected = true;
            sel.appendChild(opt);
        }

        function setOptionsFromObjects(selectId, items, placeholderText) {
            const sel = document.getElementById(selectId);
            if (!sel) return;
            sel.innerHTML = '';
            appendOption(sel, {
                value: '',
                text: placeholderText || '-- Select --',
                disabled: true,
                selected: true
            });
            for (const it of items) appendOption(sel, {
                value: it.id,
                text: it.value
            });
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, "&amp;").replace(/</g, "&lt;")
                .replace(/>/g, "&gt;").replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        async function loadProductInfoCategories() {
            const categories = Object.keys(CATEGORY_TO_SELECT_ID); // ["category","type"]
            const url = '../modules/inventory/getProductCategory.php?categories=' + encodeURIComponent(categories.join(','));

            try {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    console.error('Category fetch failed:', data);
                    return;
                }

                const map = data.data || {};
                CATEGORY_CACHE.category = Array.isArray(map.category) ? map.category : [];
                CATEGORY_CACHE.type = Array.isArray(map.type) ? map.type : [];

                setOptionsFromObjects('category', CATEGORY_CACHE.category, '-- Select CATEGORY --');
                setOptionsFromObjects('type', [], '-- Select TYPE --');
            } catch (e) {
                console.error('Network error loading categories:', e);
            }
        }
        document.addEventListener('DOMContentLoaded', loadProductInfoCategories);

        function filterTypesByCategory(categoryId) {
            const catIdNum = Number(categoryId);
            const filtered = CATEGORY_CACHE.type.filter(t => Number(t.parent_id || 0) === catIdNum);
            setOptionsFromObjects('type', filtered, '-- Select TYPE --');
        }
    </script>

    <!-- TABLE / SUMMARY + BARCODE RENDERING -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const categorySelect = document.getElementById('category');
            const typeSelect = document.getElementById('type');
            const tableBody = document.querySelector('#list-of-products tbody');
            const totalStockInput = document.getElementById('total-stock');
            const previewDetailsLink = document.getElementById('preview-details');
            const barcodeInput = document.getElementById('barcode');
            const checkBarcodeBtn = document.getElementById('check-barcode');

            function setLoading(message = 'Loading…') {
                tableBody.innerHTML =
                    `<tr><td colspan="5" class="ta-c" style="padding:10px;">${escapeHtml(message)}</td></tr>`;
            }

            function setInfo(message) {
                tableBody.innerHTML =
                    `<tr><td colspan="5" class="ta-c muted" style="padding:10px;">${escapeHtml(message)}</td></tr>`;
            }

            function clearTable() {
                tableBody.innerHTML = '';
            }

            // ---------- Basic row renderer for products (with STOCK column) ----------
            function renderRows(products) {
                if (!Array.isArray(products) || products.length === 0) {
                    setInfo('No items found.');
                    return;
                }
                const rowsHtml = products.map(p => {
                    const barcode = p.barcode ?? '';
                    const code = p.code ?? '';
                    const description = p.description ?? p.product_name ?? '';
                    const brand = p.brand ?? '';
                    const remaining = Number(p.remaining ?? p.stock_in ?? 0);
                    return `
                <tr class="tr-mono">
                  <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(barcode)}</td>
                  <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(code)}</td>
                  <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(description)}</td>
                  <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(brand)}</td>
                  <td style="border:1px solid #ccc; padding:8px;" class="ta-r fw-600">${escapeHtml(remaining)}</td>
                </tr>`;
                }).join('');
                tableBody.innerHTML = rowsHtml;
            }

            // ---------- API helpers ----------
            async function fetchPerTypeReport(typeName) {
                const res = await fetch(`../modules/inventory/getReportInventoryPerType.php?type=${encodeURIComponent(typeName)}`, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}: ${await res.text()}`);
                return res.json();
            }
            async function fetchByBarcode(barcode) {
                const res = await fetch(`../modules/inventory/getReportInventoryByBarcode.php?barcode=${encodeURIComponent(barcode)}`, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}: ${await res.text()}`);
                return res.json();
            }

            // ---------- Per-Type table ----------
            async function fetchAndRenderType(typeValue) {
                if (!typeValue) {
                    setInfo('Select a TYPE to view items.');
                    totalStockInput.value = '';
                    return;
                }
                setLoading('Loading type…');
                try {
                    const t = CATEGORY_CACHE.type.find(x => String(x.id) === String(typeValue));
                    const typeName = t ? t.value : '';
                    if (!typeName) throw new Error('Type not found.');

                    const data = await fetchPerTypeReport(typeName);
                    if (data.error) throw new Error(data.message || 'Unknown server error');

                    renderRows(data.products || []);
                    totalStockInput.value = data.totals?.remaining ?? 0;
                    previewDetailsLink.href = `preview_details.php?type=${encodeURIComponent(typeName)}`;
                } catch (err) {
                    console.error('Failed to load products:', err);
                    tableBody.innerHTML = `<tr><td colspan="5" style="padding:10px; color:#b00; text-align:center;">Failed to load. Please try again.</td></tr>`;
                }
            }
            window.fetchAndRenderType = fetchAndRenderType;

            // ---------- Category summary: type → brand → products ----------
            async function renderCategorySummary(categoryId) {
                const typesUnder = CATEGORY_CACHE.type.filter(t => Number(t.parent_id || 0) === Number(categoryId));
                if (typesUnder.length === 0) {
                    setInfo('No types under this category.');
                    totalStockInput.value = '';
                    return;
                }

                setLoading('Building summary…');
                let grandRemaining = 0;

                try {
                    // Build structure for each type: brands => { subtotal, products[] }
                    const typeGroups = await Promise.all(typesUnder.map(async (t) => {
                        const rep = await fetchPerTypeReport(t.value);
                        const products = Array.isArray(rep.products) ? rep.products : [];
                        const typeSubtotal = Number(rep.totals?.remaining ?? 0);
                        grandRemaining += typeSubtotal;

                        // Group by brand with their products
                        const byBrand = new Map(); // brand => { subtotal, products[] }
                        for (const p of products) {
                            const brand = (p.brand ?? '').trim() || '(No Brand)';
                            const remaining = Number(p.remaining ?? p.stock_in ?? 0);
                            if (!byBrand.has(brand)) byBrand.set(brand, {
                                subtotal: 0,
                                products: []
                            });
                            const bucket = byBrand.get(brand);
                            bucket.subtotal += remaining;
                            bucket.products.push(p);
                        }

                        // Sort brands by subtotal desc, and sort products by description -> code
                        const brands = Array.from(byBrand.entries()).map(([brand, info]) => {
                            info.products.sort((a, b) => {
                                const ad = (a.description ?? '').localeCompare(b.description ?? '');
                                if (ad !== 0) return ad;
                                return (a.code ?? '').localeCompare(b.code ?? '');
                            });
                            return {
                                brand,
                                subtotal: info.subtotal,
                                products: info.products
                            };
                        }).sort((a, b) => b.subtotal - a.subtotal);

                        return {
                            typeId: t.id,
                            typeName: t.value,
                            subtotal: typeSubtotal,
                            brands
                        };
                    }));

                    // Render rows:
                    // - Type header row (colspan=5)
                    // - Brand subtotal row (brand in BRAND col, subtotal in STOCK col)
                    // - Product rows for that brand
                    let html = '';
                    for (const tg of typeGroups) {
                        html += `
                    <tr class="summary-type-row">
                        <td colspan="4" style="border:1px solid #ccc; padding:8px;">${escapeHtml(tg.typeName)}</td>
                        <td class="ta-r fw-600" style="border:1px solid #ccc; padding:8px;">${escapeHtml(tg.subtotal)}</td>
                    </tr>
                `;
                        if (tg.brands.length === 0) {
                            html += `
                        <tr>
                            <td colspan="5" class="muted" style="border:1px solid #ccc; padding:8px;">No brands</td>
                        </tr>
                    `;
                        } else {
                            for (const br of tg.brands) {
                                // Brand subtotal row
                                // Brand subtotal row (FIXED: brand spans BARCODE→BRAND)
                                html += `
                                    <tr class="summary-brand-row">
                                        <td colspan="4" style="border:1px solid #ccc; padding:8px; font-weight:700;">
                                            ${escapeHtml(br.brand)}
                                        </td>
                                        <td class="ta-r fw-600" style="border:1px solid #ccc; padding:8px;">
                                            ${escapeHtml(br.subtotal)}
                                        </td>
                                    </tr>
                                `;

                                // Products under this brand
                                for (const p of br.products) {
                                    const remaining = Number(p.remaining ?? p.stock_in ?? 0);
                                    html += `
                                <tr class="tr-mono">
                                    <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(p.barcode ?? '')}</td>
                                    <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(p.code ?? '')}</td>
                                    <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(p.description ?? p.product_name ?? '')}</td>
                                    <td style="border:1px solid #ccc; padding:8px;">${escapeHtml(p.brand ?? '')}</td>
                                    <td class="ta-r" style="border:1px solid #ccc; padding:8px;">${escapeHtml(remaining)}</td>
                                </tr>
                            `;
                                }
                            }
                        }
                    }

                    tableBody.innerHTML = html || `<tr><td colspan="5" class="muted ta-c" style="padding:10px;">No data.</td></tr>`;
                    totalStockInput.value = grandRemaining;
                    previewDetailsLink.href = `preview_details.php?category=${encodeURIComponent(categoryId)}`;
                } catch (e) {
                    console.error(e);
                    tableBody.innerHTML = `<tr><td colspan="5" style="padding:10px; color:#b00; text-align:center;">Failed to build summary.</td></tr>`;
                    totalStockInput.value = '';
                }
            }
            window.renderCategorySummary = renderCategorySummary;

            // ---------- Barcode search (Enter or blur only) ----------
            async function handleBarcodeLookup() {
                const barcode = (barcodeInput?.value || '').trim();
                if (!barcode) {
                    tableBody.innerHTML = `<tr><th colspan="5" class="ta-c" style="padding: 1rem;">SELECT CATEGORY OR TYPE</th></tr>`;
                    totalStockInput.value = '';
                    previewDetailsLink.href = `preview_details.php`;
                    return;
                }
                // Clear selects to indicate "barcode mode"
                if (categorySelect) categorySelect.value = '';
                if (typeSelect) typeSelect.value = '';

                setLoading('Checking barcode…');
                try {
                    const data = await fetchByBarcode(barcode);
                    if (data.error === true || data.success === false) throw new Error(data.message || 'Not found');

                    const products = Array.isArray(data.products) ? data.products : (data.product ? [data.product] : []);
                    renderRows(products);
                    totalStockInput.value = data.totals?.remaining ?? (products[0]?.remaining ?? 0);
                    previewDetailsLink.href = `preview_details.php?barcode=${encodeURIComponent(barcode)}`;
                } catch (err) {
                    console.error(err);
                    tableBody.innerHTML = `<tr><td colspan="5" style="padding:10px; color:#b00; text-align:center;">Barcode not found or server error.</td></tr>`;
                    totalStockInput.value = '';
                }
            }

            // ---------- Listeners ----------
            categorySelect.addEventListener('change', (e) => {
                const catId = e.target.value;
                filterTypesByCategory(catId);
                const selectedTypeId = typeSelect.value;
                if (!selectedTypeId) {
                    renderCategorySummary(catId);
                }
            });

            typeSelect.addEventListener('change', (e) => {
                const typeId = e.target.value;
                if (typeId) {
                    fetchAndRenderType(typeId);
                } else {
                    const catId = categorySelect.value;
                    if (catId) renderCategorySummary(catId);
                    else {
                        tableBody.innerHTML = `<tr><th colspan="5" class="ta-c" style="padding: 1rem;">SELECT CATEGORY OR TYPE</th></tr>`;
                        totalStockInput.value = '';
                    }
                }
            });

            checkBarcodeBtn?.addEventListener('click', handleBarcodeLookup);
            barcodeInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleBarcodeLookup();
                }
            });
            barcodeInput?.addEventListener('blur', () => {
                if (barcodeInput.value.trim() !== '') handleBarcodeLookup();
            });

            // Initial render if preselected
            if (categorySelect.value && !typeSelect.value) {
                renderCategorySummary(categorySelect.value);
            } else if (typeSelect.value) {
                fetchAndRenderType(typeSelect.value);
            }
        });
    </script>

</body>

</html>