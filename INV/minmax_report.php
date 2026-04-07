<?php
$parent = '../'; // Adjust the path if needed

require_once $parent . 'modules/auth.php';
include $parent . 'modules/navigationBar.php';
include $parent . 'modules/function.php';
require_login();

// shared UI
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
        .pill.ok{ background:#effdf5; border-color:#bbf7d0; color:#166534; }
        .pill.min{ background:#eef2ff; border-color:#c7d2fe; color:#3730a3; }
        .pill.max{ background:#ecfeff; border-color:#a5f3fc; color:#155e75; }
        .pill.over{ background:#fff7ed; border-color:#fed7aa; color:#9a3412; }
        .pill.reorder{ background:#fef2f2; border-color:#fecaca; color:#991b1b; }
        .tr-mono td { font-variant-numeric: tabular-nums; }
        .ta-r { text-align:right; }
        .ta-c { text-align:center; }
        .res-table { overflow:auto; }
        .table-1 th, .table-1 td { border:1px solid #ccc; padding:8px; }
        .toolbar { display:grid; gap:.75rem; grid-template-columns: 1fr auto; align-items:end; margin:.5rem 0; }
        .toolbar-left { display:flex; gap:.5rem; align-items:end; flex-wrap:wrap; }
        .toolbar-right { display:flex; gap:.5rem; align-items:end; }
        .btn-secondary { background:#f3f4f6; border:1px solid #e5e7eb; padding:.5rem .75rem; border-radius:.5rem; cursor:pointer; }
        .btn-secondary:hover { background:#e5e7eb; }
        .submit-button { cursor:pointer; }
        .input, select { height:2.6rem; padding:.5rem .6rem; border:1px solid #e5e7eb; border-radius:.5rem; }
        .badge { display:inline-block; padding:.15rem .5rem; border-radius:999px; background:#eef2ff; border:1px solid #c7d2fe; color:#3730a3; font-weight:600; }
    </style>
</head>

<body>
<div class="dashboard-container" id="dashboardContainer">
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?= sidebar('minmax-report') ?>
    <?= navbar() ?>

    <main class="main-content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
            <h1 class="page-title" style="margin:0;">MIN MAX REPORT</h1>
            <div class="muted" id="active-filters"></div>
        </div>

        <!-- Toolbar: Filters + Actions -->
        <div class="toolbar">
            <div class="toolbar-left">
                <?= input_4('search', 'FILTER (Code/Description/Brand)', '', 'placeholder="Type and press Enter" class="input"') ?>

                <!-- Status (select) -->
                <div>
                    <label for="status" class="muted" style="display:block;font-size:.85rem;margin-bottom:.25rem;">Status</label>
                    <select id="status" class="input">
                        <option value="">All</option>
                        <option value="OK">OK</option>
                        <option value="REORDER">REORDER</option>
                        <option value="MIN">MIN</option>
                        <option value="MAX">MAX</option>
                        <option value="OVER">OVER</option>
                    </select>
                </div>

                <!-- Supplier (select; same UI pattern as Status) -->
                <div>
                    <label for="supplier" class="muted" style="display:block;font-size:.85rem;margin-bottom:.25rem;">Supplier</label>
                    <select id="supplier" class="input">
                        <option value="">All</option>
                        <!-- options populated from API (products[].supplier_name) -->
                    </select>
                </div>

                <button id="apply-filter" class="submit-button" style="height:2.6rem;">APPLY</button>
                <button id="clear-filter" class="btn-secondary" style="height:2.6rem;">Clear</button>
            </div>

            <div class="toolbar-right">
                <a id="btn-print" class="btn-secondary" target="_blank" style="display:inline-flex;gap:.5rem;align-items:center;text-decoration:none;">
                    <i class="fa-solid fa-print"></i> Preview / Print
                </a>
            </div>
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
                        <th>SUPPLIER</th>
                        <th>UNIT</th>
                        <th class="ta-r">MIN</th>
                        <th class="ta-r">MAX</th>
                        <th class="ta-r">CURR</th>
                        <th class="ta-c">STATUS</th>
                        <th class="ta-r">NO OF DAYS</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th colspan="11" class="ta-c" style="padding:1rem;">Loading products…</th>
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
            <span id="client-flag" class="badge" style="display:none;">client-filter</span>
        </div>
    </main>
</div>

<?= script_list() ?>

<script>
// ---------------- CONFIG ----------------
const API_LIST = '../modules/inventory/productMinMaxReport.php'; // single source

// ---------------- HELPERS ----------------
function escapeHtml(str) {
    return String(str)
        .replace(/&/g,"&amp;").replace(/</g,"&lt;")
        .replace(/>/g,"&gt;").replace(/"/g,"&quot;")
        .replace(/'/g,"&#039;");
}
function statusPill(status) {
    const s = (status || '').toUpperCase();
    const cls =
        s === 'REORDER' ? 'reorder' :
        s === 'MIN'     ? 'min' :
        s === 'MAX'     ? 'max' :
        s === 'OVER'    ? 'over' : 'ok';
    return `<span class="pill ${cls}">${escapeHtml(s || 'OK')}</span>`;
}
function qsParam(name, def='') {
    const url = new URL(window.location.href);
    return url.searchParams.get(name) ?? def;
}
function setQuery(params) {
    const url = new URL(window.location.href);
    Object.entries(params).forEach(([k,v]) => {
        if (v === null || v === undefined || v === '') url.searchParams.delete(k);
        else url.searchParams.set(k, v);
    });
    history.replaceState({}, '', url);
}
function debounce(fn, ms=300){ let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), ms); }; }

// ---------------- STATE ----------------
const tbody       = document.querySelector('#list-of-products tbody');
const searchInp   = document.getElementById('search');
const statusSel   = document.getElementById('status');
const supplierSel = document.getElementById('supplier');
const applyBtn    = document.getElementById('apply-filter');
const clearBtn    = document.getElementById('clear-filter');
const btnPrint    = document.getElementById('btn-print');
const activeFilters = document.getElementById('active-filters');

let page = Math.max(1, parseInt(qsParam('page', '1'), 10) || 1);
let limitBase = 10;
let limit = limitBase;
let total = 0;

const prevBtn  = document.getElementById('prev-page');
const nextBtn  = document.getElementById('next-page');
const pageInfo = document.getElementById('page-info');
const totalInfo= document.getElementById('total-info');
const clientFlag = document.getElementById('client-flag');

let lastFetched = [];
let clientFiltering = false;

// Seed inputs from URL
searchInp.value      = qsParam('q', '');
statusSel.value      = (qsParam('status','')||'').toUpperCase();
const supplierFromQS = qsParam('supplier','');

// ---------------- SUPPLIER SELECT OPTIONS (from products[].supplier_name) ----------------
async function buildSupplierSelectOptions() {
    const params = new URLSearchParams({ page:'1', limit:'1000' });
    const qVal = (searchInp.value||'').trim();
    const sVal = (statusSel.value||'').trim();
    if (qVal) params.set('q', qVal);
    if (sVal) params.set('status', sVal);

    try {
        const res = await fetch(`${API_LIST}?${params.toString()}`, { headers: { 'Accept':'application/json' }});
        if (!res.ok) throw new Error('HTTP '+res.status);
        const j = await res.json();
        const list = Array.isArray(j.products) ? j.products : (Array.isArray(j.data) ? j.data : []);
        const set = new Set();
        list.forEach(p => {
            const nm = (p.supplier_name || '').trim();
            if (nm) set.add(nm);
        });
        const options = ['<option value="">All</option>']
            .concat(Array.from(set).sort().map(nm => `<option value="${escapeHtml(nm)}">${escapeHtml(nm)}</option>`));
        supplierSel.innerHTML = options.join('');
        // Restore supplier from URL (if present)
        if (supplierFromQS) supplierSel.value = supplierFromQS;
    } catch {
        supplierSel.innerHTML = '<option value="">All</option>';
    }
}

// ---------------- RENDERING ----------------
function setInfo(msg, isError=false) {
    tbody.innerHTML = `<tr><td colspan="11" class="ta-c ${isError?'':'muted'}" style="padding:10px;">${escapeHtml(msg)}</td></tr>`;
}
function setLoading(msg='Loading products…') { setInfo(msg); }

function renderRows(list) {
    if (!Array.isArray(list) || list.length === 0) {
        setInfo('No products found.');
        return;
    }
    const rows = list.map(p => {
        const curr = Number(p.current_stock ?? p.remaining ?? 0);
        const unit = p.unit_measure ?? p.unit ?? '';
        const brand= p.brand ?? p.brand_name ?? '';
        const supp = p.supplier_name ?? '';
        return `
            <tr class="tr-mono">
                <td>
                    <a href="add_product.php?barcode=${escapeHtml(p.barcode ?? '')}" style="text-decoration:underline; color:darkblue;">
                        <u>${escapeHtml(p.barcode ?? '')}</u>
                    </a>
                </td>
                <td>${escapeHtml(p.code ?? '')}</td>
                <td>${escapeHtml(p.description ?? p.product_name ?? '')}</td>
                <td>${escapeHtml(brand)}</td>
                <td>${escapeHtml(supp)}</td>
                <td>${escapeHtml(unit)}</td>
                <td class="ta-r">${escapeHtml(p.min_stock ?? 0)}</td>
                <td class="ta-r">${escapeHtml(p.max_stock ?? 0)}</td>
                <td class="ta-r">${curr}</td>
                <td class="ta-c">${statusPill(p.status)}</td>
                <td class="ta-r">${escapeHtml(p.no_of_days ?? 0)}</td>
            </tr>`;
    }).join('');
    tbody.innerHTML = rows;
}

function updatePager() {
    const totalPages = Math.max(1, Math.ceil(total / limit));
    if (page > totalPages) page = totalPages;
    pageInfo.textContent = `Page ${page} / ${totalPages}`;
    totalInfo.textContent = total ? ` (${total} items)` : '';
    prevBtn.disabled = (page <= 1);
    nextBtn.disabled = (page >= totalPages);
    clientFlag.style.display = clientFiltering ? 'inline-block' : 'none';
}
function summarizeFilters() {
    const parts = [];
    const q  = (searchInp.value||'').trim();
    const s  = (statusSel.value||'').trim();
    const sp = (supplierSel.value||'').trim();
    if (q) parts.push(`q="${q}"`);
    if (s) parts.push(`status=${s}`);
    if (sp) parts.push(`supplier=${sp}`);
    activeFilters.textContent = parts.length ? `Filters: ${parts.join(' • ')}` : '';
}

// ---------------- FETCH ----------------
async function fetchList({ page=1, limit=10, q='', status='', supplier='' }) {
    const params = new URLSearchParams({ page:String(page), limit:String(limit) });
    if (q) params.set('q', q);
    if (status) params.set('status', status);
    if (supplier) params.set('supplier', supplier);
    const res = await fetch(`${API_LIST}?${params.toString()}`, { headers: { 'Accept':'application/json' }});
    if (!res.ok) throw new Error(`HTTP ${res.status}: ${await res.text()}`);
    return res.json();
}
function applyClientFilters(list) {
    const s = (statusSel.value||'').trim().toUpperCase();
    const sp= (supplierSel.value||'').trim().toLowerCase();
    if (!s && !sp) return list;

    return list.filter(p => {
        let ok = true;
        if (s)  ok = ok && String(p.status || 'OK').toUpperCase() === s;
        if (sp) ok = ok && String(p.supplier_name || '').toLowerCase() === sp; // exact match since select options
        return ok;
    });
}

async function loadPage(newPage=1) {
    page = Math.max(1, newPage);
    setLoading();
    summarizeFilters();

    const qParam        = (searchInp.value || '').trim();
    const statusParam   = (statusSel.value || '').trim().toUpperCase();
    const supplierParam = (supplierSel.value || '').trim();

    clientFiltering = !!(statusParam || supplierParam);
    limit = clientFiltering ? 100 : limitBase;

    try {
        const data = await fetchList({ page, limit, q: qParam, status: statusParam, supplier: supplierParam });
        let list = Array.isArray(data.products) ? data.products : (Array.isArray(data.data) ? data.data : []);
        lastFetched = list.slice();

        const filtered = applyClientFilters(list);
        renderRows(filtered);

        total = clientFiltering ? filtered.length : Number(data.total ?? list.length);
        updatePager();

        setQuery({ q: qParam || null, status: statusParam || null, supplier: supplierParam || null, page });
        btnPrint.href = `printable_minmax.php?${new URLSearchParams({ q:qParam, status:statusParam, supplier:supplierParam }).toString()}`;
    } catch (e) {
        console.error(e);
        setInfo('Failed to load products. Please try again.', true);
        total = 0; updatePager();
    }
}

// ---------------- EVENTS ----------------
prevBtn.addEventListener('click', () => { if (page > 1) loadPage(page - 1); });
nextBtn.addEventListener('click', () => { loadPage(page + 1); });

applyBtn.addEventListener('click', async () => { await buildSupplierSelectOptions(); loadPage(1); });
clearBtn.addEventListener('click', async () => {
    searchInp.value = '';
    statusSel.value = '';
    supplierSel.value = '';
    await buildSupplierSelectOptions();
    loadPage(1);
});
searchInp.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); applyBtn.click(); } });
statusSel.addEventListener('change', ()=> summarizeFilters());
supplierSel.addEventListener('change', ()=> summarizeFilters());

// ---------------- BOOT ----------------
document.addEventListener('DOMContentLoaded', async () => {
    updatePager();
    await buildSupplierSelectOptions(); // build select options from product payload
    // Set supplier from QS if present (after options loaded)
    if (supplierFromQS) supplierSel.value = supplierFromQS;
    loadPage(page);
    btnPrint.href = `printable_minmax.php`;
});
</script>

</body>
</html>
