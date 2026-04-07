<?php
$parent = '../';

require_once $parent . 'modules/auth.php';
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
  <title>RECEIVING LIST</title>
  <style>
    .search-container{ position:relative; margin:.4rem 0 1rem }
    .search-input{ width:100%; padding:.7rem .9rem .7rem 2.3rem; border:1px solid #e5e7eb; border-radius:10px; background:#fff; }
    .search-icon{ position:absolute; top:50%; left:12px; transform:translateY(-50%); color:#9ca3af; }
    .filters{ display:grid; grid-template-columns: 220px 220px 280px auto; gap:10px; align-items:end }
    .filters input{ width:100%; padding:.55rem .7rem; border:1px solid #e5e7eb; border-radius:10px; }
    .label-pill{ display:inline-block; padding:.22rem .6rem; border-radius:999px; background:#f3f4f6; border:1px solid #e5e7eb; font-size:.85rem; color:#374151; }
    .btn{ padding:.6rem 1rem; border-radius:10px; border:1px solid #e5e7eb; background:#111827; color:#fff; }
    .btn:disabled{ opacity:.6; cursor:not-allowed }
    .table{ width:100%; border-collapse:separate; border-spacing:0; background:#fff; border-radius:12px; overflow:hidden; }
    .table thead th{ background:#e6f0fb; color:#1f2937; font-weight:700; padding:12px; border-bottom:1px solid #dbeafe; }
    .table tbody td{ padding:12px; border-bottom:1px solid #f0f2f5; }
    .table tbody tr:nth-child(even){ background:#fafbff; }
    .table tbody tr:hover{ background:#f3f6ff; }
    th[data-column]{ cursor:pointer; user-select:none }
    .action-group{ display:flex; gap:8px; justify-content:center; }
    .chip{ display:inline-flex; align-items:center; gap:6px; padding:.35rem .7rem; border-radius:999px; border:1px solid #e5e7eb; background:#fff; color:#111827; text-decoration:none; }
    .chip:hover{ background:#f3f4f6; }
    .pager{ display:flex; justify-content:space-between; align-items:center; margin-top:10px; }
    .pager button{ border:1px solid #e5e7eb; background:#fff; padding:.4rem .7rem; border-radius:8px; }
    .txt-ctr{ text-align:center }
  </style>
</head>
<body>
<div class="dashboard-container" id="dashboardContainer">
  <div class="mobile-overlay" id="mobileOverlay"></div>
  <?= sidebar('receiving-list', 'receiving-list') ?>
  <?= navbar() ?>

  <main class="main-content">
    <div class="page-header">
      <h1 class="page-title">RECEIVING LIST</h1>
      <p class="page-subtitle" style="color:#6b7280;margin-top:2px">Supplier invoices for this account.</p>
    </div>

    <div class="search-container">
      <i class="fas fa-search search-icon"></i>
      <input id="searchInvoice" class="search-input" placeholder="Search (invoice no, supplier, created by)..." />
    </div>

    <div class="filters">
      <div>
        <div class="label-pill">Date From</div>
        <input id="dateFrom" type="date">
      </div>
      <div>
        <div class="label-pill">Date To</div>
        <input id="dateTo" type="date">
      </div>
      <div>
        <div class="label-pill">Created By</div>
        <input id="createdBy" placeholder="username / name">
      </div>
      <div style="text-align:right">
        <button class="btn" onclick="resetFilters()">Reset</button>
      </div>
    </div>

    <div style="margin-top:14px;overflow:auto;">
      <table class="table" id="list-of-receiving">
        <thead>
        <tr>
          <th data-column="invoice_no" class="txt-ctr">INVOICE NO</th>
          <th data-column="supplier">SUPPLIER</th>
          <th data-column="date" class="txt-ctr">DATE</th>
          <th data-column="created_by" class="txt-ctr">CREATED BY</th>
          <th class="txt-ctr">ACTION</th>
        </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <div class="pager" id="pager"></div>
  </main>
</div>

<?= script_list() ?>
<script>
  // ---- helpers (format) ----
  const dateFmt = new Intl.DateTimeFormat(undefined, { year:'numeric', month:'short', day:'numeric' });
  function toDate(v){
    if (!v) return null;
    if (/^\d{4}-\d{2}-\d{2}($|\s)/.test(v)) {
      const t = v.trim().length>10 ? v.replace(' ','T') : `${v}T00:00:00`;
      const d = new Date(t); return isNaN(d)?null:d;
    }
    const d = new Date(v); return isNaN(d)?null:d;
  }
  function prettyDate(v){ const d = toDate(v); return d?dateFmt.format(d): (v||''); }

  // ---- state ----
  let rows=[], filtered=[], page=1, perPage=12, sort={column:'date',asc:false};

  // ---- boot ----
  document.addEventListener('DOMContentLoaded', () => {
    ['searchInvoice','dateFrom','dateTo','createdBy'].forEach(id=>{
      const el = document.getElementById(id);
      el.addEventListener(el.type==='date'?'change':'input', ()=>applyAndRender(1));
    });
    document.querySelectorAll('#list-of-receiving thead th[data-column]').forEach(th=>{
      th.addEventListener('click', ()=>{
        const c = th.getAttribute('data-column');
        if (sort.column===c) sort.asc=!sort.asc; else { sort.column=c; sort.asc=true; }
        applyAndRender(1); updateSortIndicators();
      });
    });
    fetch('../modules/receiving/getReceivingList.php')
      .then(r=>r.json())
      .then(j=>{
        if(j.status!=='success'){ alert(j.message||'Failed to load'); return; }
        rows = Array.isArray(j.data)? j.data : [];
        applyAndRender(1);
      })
      .catch(e=>{ console.error(e); alert('Server error'); });
  });

  function resetFilters(){
    ['searchInvoice','dateFrom','dateTo','createdBy'].forEach(id=>document.getElementById(id).value='');
    applyAndRender(1);
  }

  // ---- filter + sort + render ----
  function applyAndRender(p){
    const q  = document.getElementById('searchInvoice').value.trim().toUpperCase();
    const df = document.getElementById('dateFrom').value;
    const dt = document.getElementById('dateTo').value;
    const cb = document.getElementById('createdBy').value.trim().toUpperCase();

    filtered = rows.filter(r=>{
      const inv=String(r.invoice_no||'').toUpperCase();
      const sup=String(r.supplier||'').toUpperCase();
      const by =String(r.created_by||'').toUpperCase();
      const d  = String(r.date||'');
      const tMatch = !q || inv.includes(q) || sup.includes(q) || by.includes(q);
      const byMatch= !cb || by.includes(cb);
      let dMatch = true;
      if (df && d < df) dMatch=false;
      if (dt && d > dt) dMatch=false;
      return tMatch && byMatch && dMatch;
    });

    filtered.sort((a,b)=>{
      const col = sort.column;
      let A=a[col], B=b[col];
      if(col==='date'){ A=toDate(A)?.getTime()??0; B=toDate(B)?.getTime()??0; }
      else{ A=(A||'').toString().toUpperCase(); B=(B||'').toString().toUpperCase(); }
      return (A<B?-1:A>B?1:0)*(sort.asc?1:-1);
    });

    renderTable(p);
    updateSortIndicators();
  }

  function updateSortIndicators(){
    document.querySelectorAll('#list-of-receiving thead th[data-column]').forEach(th=>{
      const col = th.getAttribute('data-column');
      th.textContent = th.textContent.replace(/[\u25B2\u25BC]/g,'').trim();
      if (col===sort.column) th.textContent += sort.asc?' ▲':' ▼';
    });
  }

  function renderTable(p){
    page=p;
    const totalPages = Math.max(1, Math.ceil(filtered.length/perPage));
    const start=(p-1)*perPage, end=start+perPage;
    const list = filtered.slice(start,end);

    const tb = document.querySelector('#list-of-receiving tbody');
    tb.innerHTML='';
    if(!list.length){
      tb.innerHTML = '<tr><td colspan="5" class="txt-ctr">No invoices found.</td></tr>';
    } else {
      list.forEach(r=>{
        const inv = r.invoice_no||'';
        const viewUrl = `invoice_view.php?no=${encodeURIComponent(inv)}`;
        const prevUrl = `preview_invoice.php?no=${encodeURIComponent(inv)}`;
        tb.insertAdjacentHTML('beforeend', `
          <tr>
            <td class="txt-ctr">
              <a class="chip" href="${viewUrl}" title="Open details" target="_blank"><strong>${inv}</strong></a>
            </td>
            <td>${r.supplier||''}</td>
            <td class="txt-ctr">${prettyDate(r.date)}</td>
            <td class="txt-ctr">${r.created_by||''}</td>
            <td class="txt-ctr">
              <div class="action-group">
                <a class="chip" href="${viewUrl}" target="_blank"><i class="fa-regular fa-eye"></i> View</a>
                <a class="chip" href="${prevUrl}" target="_blank"><i class="fa-solid fa-print"></i> Preview</a>
              </div>
            </td>
          </tr>
        `);
      });
    }

    const pg = document.getElementById('pager');
    pg.innerHTML = `
      <div></div>
      <div style="display:flex;align-items:center;gap:6px">
        <button onclick="renderTable(1)" ${p===1?'disabled':''}>⏮</button>
        <button onclick="renderTable(${p-1})" ${p===1?'disabled':''}>◀</button>
        <span>Page ${p} of ${totalPages}</span>
        <button onclick="renderTable(${p+1})" ${p===totalPages?'disabled':''}>▶</button>
        <button onclick="renderTable(${totalPages})" ${p===totalPages?'disabled':''}>⏭</button>
      </div>
      <div>Total: ${filtered.length} invoice(s)</div>
    `;
  }
</script>
</body>
</html>
