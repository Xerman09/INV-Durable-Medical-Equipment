<?php
$parent = '../'; // Adjust the path if needed

require_once $parent . 'modules/auth.php';
include $parent . 'modules/navigationBar.php';
include $parent . 'modules/function.php';
require_login();

include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <?= link_list() ?>
    <title>PRODUCT LIST</title>
    <style>
        .muted { color:#6b7280; font-style:italic; }
        .pill { display:inline-block; padding:.125rem .5rem; border-radius:.5rem; background:#f1f5f9; border:1px solid #e2e8f0; font-size:.8rem; }
        .tr-mono td { font-variant-numeric: tabular-nums; }
        .ta-r { text-align:right; }
        .ta-c { text-align:center; }
        .fw-600 { font-weight:600; }
        .res-table { overflow:auto; }
        .table-1 th, .table-1 td { border:1px solid #ccc; padding:8px; }
        .toolbar { display:flex; gap:.75rem; align-items:end; justify-content:space-between; margin:.5rem 0; flex-wrap:wrap; }
        .toolbar-left { display:flex; gap:.5rem; align-items:end; }
        .btn-secondary { background:#f3f4f6; border:1px solid #e5e7eb; padding:.5rem .75rem; border-radius:.5rem; cursor:pointer; }
        .btn-secondary:hover { background:#e5e7eb; }
    </style>
</head>

<body>
<div class="dashboard-container" id="dashboardContainer">
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?= sidebar('products') ?>
    <?= navbar() ?>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">PRODUCT LIST</h1>
        </div>

        <!-- Toolbar: Filter + Add -->
        <div class="toolbar">
            <div class="toolbar-left">
                <?= input_4('search', 'FILTER (Code/Description/Brand)', '', 'placeholder="Type and press Enter"') ?>
                <button id="apply-filter" class="submit-button" style="height:2.6rem;">APPLY</button>
                <button id="clear-filter" class="btn-secondary" style="height:2.6rem;">Clear</button>
            </div>
            <a href="add_product.php" class="submit-button" style="height:2.6rem;">+ ADD PRODUCT</a>
        </div>

        <!-- Table -->
        <div class="res-table" style="margin-top:.25rem;">
            <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-products">
                <thead>
                    <tr>
                        <th>BARCODE</th>
                        <th>CODE</th>
                        <th>DESCRIPTION</th>
                        <th>BRAND</th>
                        <th>UNIT</th>
                        <th>MIN</th>
                        <th>MAX</th>
                        <th>NO OF DAYS</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th colspan="9" class="ta-c" style="padding:1rem;">Loading products…</th>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div id="pager" style="display:flex; gap:.5rem; align-items:center; margin-top:.5rem;">
            <button id="prev-page" class="submit-button" style="height:2.2rem;">Prev</button>
            <span id="page-info" class="pill">Page 1</span>
            <button id="next-page" class="submit-button" style="height:2.2rem;">Next</button>
            <span id="total-info" class="muted"></span>
        </div>
    </main>
</div>

<?= script_list() ?>

<script>
// Backend endpoint
const API_LIST = '../modules/inventory/listProducts.php'; // now supports ?q=

function escapeHtml(str) {
    return String(str)
        .replace(/&/g,"&amp;").replace(/</g,"&lt;")
        .replace(/>/g,"&gt;").replace(/"/g,"&quot;")
        .replace(/'/g,"&#039;");
}

document.addEventListener('DOMContentLoaded', () => {
    const tbody       = document.querySelector('#list-of-products tbody');
    const searchInp   = document.getElementById('search');
    const applyBtn    = document.getElementById('apply-filter');
    const clearBtn    = document.getElementById('clear-filter');

    // pager
    let page = 1;
    const limit = 10; // show only 10 items per page
    let total = 0;
    const prevBtn  = document.getElementById('prev-page');
    const nextBtn  = document.getElementById('next-page');
    const pageInfo = document.getElementById('page-info');
    const totalInfo= document.getElementById('total-info');

    function setInfo(msg, isError=false) {
        tbody.innerHTML = `<tr><td colspan="9" class="ta-c ${isError?'':'muted'}" style="padding:10px;">${escapeHtml(msg)}</td></tr>`;
    }
    function setLoading(msg='Loading products…') { setInfo(msg); }
    function updatePager() {
        const totalPages = Math.max(1, Math.ceil(total / limit));
        if (page > totalPages) page = totalPages;
        pageInfo.textContent = `Page ${page} / ${totalPages}`;
        totalInfo.textContent = total ? `(${total} items)` : '';
        prevBtn.disabled = (page <= 1);
        nextBtn.disabled = (page >= totalPages);
    }

    function renderRows(list) {
        if (!Array.isArray(list) || list.length === 0) {
            setInfo('No products found.');
            return;
        }
        const rows = list.map(p => {
            const remaining = Number(p.remaining ?? p.stock ?? 0);
            return `
                <tr class="tr-mono">
                    <td>
                        <a href="add_product.php?barcode=${escapeHtml(p.barcode ?? '')}" style="text-decoration:underline; color:darkblue;">
                            <u>${escapeHtml(p.barcode ?? '')}</u>
                        </a>
                    </td>
                    <td>${escapeHtml(p.code ?? '')}</td>
                    <td>${escapeHtml(p.description ?? p.product_name ?? '')}</td>
                    <td>${escapeHtml(p.brand ?? '')}</td>
                    <td>${escapeHtml(p.unit_measure ?? '')}</td>
                    <td class="ta-r">${escapeHtml(p.min_stock ?? 0)}</td>
                    <td class="ta-r">${escapeHtml(p.max_stock ?? 0)}</td>
                    <td class="ta-r">${escapeHtml(p.no_of_days ?? 0)}</td>
                </tr>`;
        }).join('');
        tbody.innerHTML = rows;
    }

    async function fetchList({ page=1, limit=10, q='' }) {
        const params = new URLSearchParams({ page:String(page), limit:String(limit) });
        if (q) params.set('q', q);
        const res = await fetch(`${API_LIST}?${params.toString()}`, {
            headers: { 'Accept':'application/json' }
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}: ${await res.text()}`);
        return res.json();
    }

    async function loadPage(newPage=1) {
        page = Math.max(1, newPage);
        setLoading();
        try {
            const q = (searchInp.value || '').trim();
            const data = await fetchList({ page, limit, q });
            const list = Array.isArray(data.products) ? data.products : [];
            renderRows(list);

            total = Number(data.total ?? list.length);
            updatePager();
        } catch (e) {
            console.error(e);
            setInfo('Failed to load products. Please try again.', true);
            total = 0; updatePager();
        }
    }

    // Listeners
    prevBtn.addEventListener('click', () => { if (page > 1) loadPage(page - 1); });
    nextBtn.addEventListener('click', () => { loadPage(page + 1); });

    applyBtn.addEventListener('click', () => loadPage(1));
    clearBtn.addEventListener('click', () => { searchInp.value = ''; loadPage(1); });
    searchInp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); loadPage(1); }
    });

    // Initial load
    updatePager();
    loadPage(1);
});
</script>

</body>
</html>
