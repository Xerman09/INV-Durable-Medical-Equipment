<?php
$parent = '../';

require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// shared UI
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

$invNo = isset($_GET['no']) ? trim($_GET['no']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <?= link_list() ?>
  <title>Invoice <?= htmlspecialchars($invNo ?: '-') ?></title>
  <style>
    .page-wrap{display:grid;gap:14px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px}
    .head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
    .badge{display:inline-block;padding:.2rem .6rem;border-radius:999px;background:#eef2ff;border:1px solid #c7d2fe;color:#3730a3;font-weight:700}
    .muted{color:#6b7280}
    .kv{display:grid;grid-template-columns:9rem auto;gap:8px 12px}
    .kv .label{color:#6b7280}
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{border:1px solid #e5e7eb;padding:10px}
    .table thead th{background:#e6f0fb}
    .table tbody tr:nth-child(even){background:#fcfcfd}
    .txt-ctr{text-align:center}.txt-rt{text-align:right}
    .actions{display:flex;gap:8px;flex-wrap:wrap}
    .btn{padding:.55rem .9rem;border-radius:10px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;text-decoration:none;color:#111}
    .btn.primary{border-color:#2563eb;background:#2563eb;color:#fff}
    .btn.ghost{background:#fff}
    .totals{display:flex;justify-content:flex-end;gap:24px;align-items:baseline}
    .totals .num{font-weight:800;font-size:1.05rem}
  </style>
</head>
<body>
<div class="dashboard-container" id="dashboardContainer">
  <div class="mobile-overlay" id="mobileOverlay"></div>
  <?= sidebar('inventory', 'receiving-list') ?>
  <?= navbar() ?>

  <main class="main-content">
    <div class="page-wrap">

      <!-- Title + actions -->
      <div class="card head-row">
        <div>
          <h1 class="page-title" style="margin:0 0 6px 0;">INVOICE <span class="badge"><?= htmlspecialchars($invNo ?: '-') ?></span></h1>
          <div class="muted" id="subtitle">Loading…</div>
        </div>
        <div class="actions">
          <a class="btn ghost" href="receiving_list.php"><i class="fa-regular fa-circle-left"></i> Back to list</a>
          <a class="btn primary" id="btnPreview" target="_blank"><i class="fa-solid fa-print"></i> Preview / Print</a>
          <button class="btn" id="btnCsv"><i class="fa-solid fa-file-csv"></i> Export CSV</button>
        </div>
      </div>

      <!-- Header details -->
      <div class="card">
        <div class="kv">
          <div class="label">Supplier</div><div id="h_supplier" class="muted">—</div>
          <div class="label">Date</div><div id="h_date" class="muted">—</div>
          <div class="label">Created By</div><div id="h_created" class="muted">—</div>
          <div class="label">Account No</div><div id="h_acc" class="muted">—</div>
        </div>
      </div>

      <!-- Lines -->
      <div class="card">
        <table class="table" id="lines">
          <thead>
          <tr>
            <th class="txt-ctr" style="width:60px">#</th>
            <th>BARCODE</th>
            <th>DESCRIPTION</th>
            <th class="txt-ctr" style="width:90px">QTY</th>
            <th class="txt-rt" style="width:120px">UNIT COST</th>
            <th class="txt-rt" style="width:140px">LINE TOTAL</th>
            <th class="txt-ctr" style="width:190px">DATETIME</th>
          </tr>
          </thead>
          <tbody>
          <tr><td colspan="7" class="txt-ctr" style="padding:12px">Loading…</td></tr>
          </tbody>
        </table>
      </div>

      <!-- Totals -->
      <div class="card totals">
        <div><span class="muted">Total Qty</span> <span class="num" id="t_qty">0</span></div>
        <div><span class="muted">Total Amount</span> <span class="num" id="t_amt">0.00</span></div>
      </div>

    </div>
  </main>
</div>

<?= script_list() ?>
<script>
  // --------- config ---------
  const invNo = <?= json_encode($invNo) ?>;

  // --------- format helpers ---------
  const dateFmt = new Intl.DateTimeFormat(undefined, { year:'numeric', month:'short', day:'numeric' });
  const dtFmt   = new Intl.DateTimeFormat(undefined, { year:'numeric', month:'short', day:'numeric', hour:'numeric', minute:'2-digit' });
  const money   = new Intl.NumberFormat(undefined, { minimumFractionDigits:2, maximumFractionDigits:2 });

  function toDate(v){
    if(!v) return null;
    if(/^\d{4}-\d{2}-\d{2}($|\s)/.test(v)){ const t=v.trim().length>10?v.replace(' ','T'):v+'T00:00:00'; const d=new Date(t); return isNaN(d)?null:d; }
    const d=new Date(v); return isNaN(d)?null:d;
  }
  const D  = v => { const d=toDate(v); return d?dateFmt.format(d):(v||''); }
  const DT = v => { const d=toDate(v); return d?dtFmt.format(d):(v||''); }

  // --------- CSV ---------
  function exportCsv(lines){
    const cols=['#','Barcode','Description','Qty','Unit Cost','Line Total','Datetime'];
    const out=[cols.join(',')]; let i=1;
    lines.forEach(it=>{
      const qty=Number(it.qty||0), uc=Number(it.unit_cost??0), line=qty*uc;
      out.push([
        i++,
        String(it.product_barcode||'').replaceAll(',', ' '),
        String(it.description||'').replaceAll(',', ' '),
        qty,
        uc.toFixed(2),
        line.toFixed(2),
        DT(it.datetime||'')
      ].join(','));
    });
    const blob = new Blob([out.join('\n')], {type:'text/csv'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href=url; a.download=`invoice_${invNo}.csv`; a.click();
    URL.revokeObjectURL(url);
  }

// --------- boot ---------
document.addEventListener('DOMContentLoaded', ()=>{
  // preview link
  document.getElementById('btnPreview').href = `preview_invoice.php?no=${encodeURIComponent(invNo||'')}`;

  if (!invNo){
    document.querySelector('#lines tbody').innerHTML = '<tr><td colspan="7" class="txt-ctr" style="padding:12px;color:#b00">Missing invoice number.</td></tr>';
    return;
  }

  fetch(`../modules/receiving/getInvoiceDetails.php?no=${encodeURIComponent(invNo)}`)
    .then(r=>r.json())
    .then(j=>{
      if (j.status !== 'success'){
        document.querySelector('#lines tbody').innerHTML = '<tr><td colspan="7" class="txt-ctr" style="padding:12px;color:#b00">Invoice not found.</td></tr>';
        return;
      }

      // --- 🧩 decode all %20 into space ---
      const decodeAll = (v) => typeof v === 'string' ? decodeURIComponent(v) : v;
      const h = {};
      for (const k in j.header) h[k] = decodeAll(j.header[k]);
      const items = (Array.isArray(j.lines) ? j.lines : []).map(it => {
        const obj = {};
        for (const k in it) obj[k] = decodeAll(it[k]);
        return obj;
      });
      // -----------------------------------

      // header
      document.getElementById('h_supplier').textContent = h.supplier || '—';
      document.getElementById('h_date').textContent     = D(h.date);
      document.getElementById('h_created').textContent  = h.created_by || '—';
      document.getElementById('h_acc').textContent      = h.acc_no ?? '—';
      document.getElementById('subtitle').textContent   = `${h.supplier || '—'} • ${D(h.date)} • ${h.created_by || '—'}`;

      // lines
      const tb = document.querySelector('#lines tbody'); tb.innerHTML = '';
      let idx=1, tQty=0, tAmt=0;
      items.forEach(it=>{
        const qty = Number(it.qty || 0);
        const uc  = Number(it.unit_cost ?? 0);
        const line= qty * uc;
        tQty += qty; tAmt += line;

        tb.insertAdjacentHTML('beforeend', `
          <tr>
            <td class="txt-ctr">${idx++}</td>
            <td>${it.product_barcode || ''}</td>
            <td>${it.description || ''}</td>
            <td class="txt-ctr">${qty}</td>
            <td class="txt-rt">${money.format(uc)}</td>
            <td class="txt-rt">${money.format(line)}</td>
            <td class="txt-ctr">${DT(it.datetime || '')}</td>
          </tr>
        `);
      });

      document.getElementById('t_qty').textContent = String(tQty);
      document.getElementById('t_amt').textContent = money.format(tAmt);

      // CSV
      document.getElementById('btnCsv').onclick = () => exportCsv(items);
    })
    .catch(e=>{
      console.error(e);
      document.querySelector('#lines tbody').innerHTML = '<tr><td colspan="7" class="txt-ctr" style="padding:12px;color:#b00">Server error.</td></tr>';
    });
});

</script>
</body>
</html>
