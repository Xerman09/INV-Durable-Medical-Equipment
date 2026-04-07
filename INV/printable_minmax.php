<?php
session_start();

$parent = '../';
require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// Optional UI css includes
include_once $parent . 'assets/modules/link_list.php';

$business_info = $_SESSION['business_info'] ?? [];

// incoming filters
$q        = isset($_GET['q']) ? trim($_GET['q']) : '';
$status   = isset($_GET['status']) ? strtoupper(trim($_GET['status'])) : '';
$supplier = isset($_GET['supplier']) ? trim($_GET['supplier']) : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>MIN MAX REPORT — Preview</title>
  <style>
    /* ===== Print page and safe export width ===== */
    @page {
      size: Letter;
      margin: 0.25in;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      margin: 0;
      padding: 0;
      font-family: "Poppins", Arial, sans-serif;
      background: #f0f2f5;
    }

    /* Keep inner content strictly within printable area */
    .page {
      width: 7.7in;
      /* hard clamp to avoid right cut */
      min-height: 10.5in;
      padding: 0.2in 0.2in;
      background: #fff;
      margin: 0.25in auto;
      position: relative;
      overflow: visible;
    }

    .header {
      text-align: center;
      margin-bottom: .25in;
      position: relative;
    }

    .header h2 {
      margin: 0 0 2px 0;
      font-size: 16px;
    }

    .header p {
      margin: 2px 0;
      font-size: 11px;
      color: #333;
    }

    h1 {
      font-size: 16px;
      margin: 8px 0;
      text-align: center;
    }

    .meta {
      font-size: 11px;
      text-align: center;
      color: #444;
      margin-bottom: 6px;
    }

    .kv {
      display: grid;
      grid-template-columns: 1.15in auto 1.15in auto;
      gap: 6px 12px;
      font-size: 12px;
      margin: .2in 0 .1in 0;
    }

    .kv .label {
      color: #6b7280;
    }

    /* ===== Table sizing & anti-cut rules ===== */
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 6px;
      table-layout: fixed;
      /* wrap long cells, don't grow width */
      max-width: 100%;
    }

    thead {
      display: table-header-group;
    }

    /* repeat header on each page */
    tfoot {
      display: table-footer-group;
    }

    th,
    td {
      border: 1px solid #ccc;
      padding: 6px 8px;
      font-size: 11px;
      vertical-align: top;
      word-wrap: break-word;
      overflow-wrap: anywhere;
      max-width: 100%;
    }

    th {
      background: #f2f2f2;
    }

    tfoot th {
      background: #fafafa;
    }

    /* Prevent splitting rows across pages */
    tr,
    th,
    td {
      page-break-inside: avoid;
    }

    .ta-r {
      text-align: right;
    }

    .ta-c {
      text-align: center;
    }

    .pill {
      display: inline-block;
      padding: .05in .14in;
      border-radius: 999px;
      background: #f1f5f9;
      border: 1px solid #e2e8f0;
      font-size: 10px;
    }

    .pill.ok {
      background: #effdf5;
      border-color: #bbf7d0;
      color: #166534;
    }

    .pill.min {
      background: #eef2ff;
      border-color: #c7d2fe;
      color: #3730a3;
    }

    .pill.max {
      background: #ecfeff;
      border-color: #a5f3fc;
      color: #155e75;
    }

    .pill.over {
      background: #fff7ed;
      border-color: #fed7aa;
      color: #9a3412;
    }

    .pill.reorder {
      background: #fef2f2;
      border-color: #fecaca;
      color: #991b1b;
    }

    #pdfFrame {
      width: 100%;
      height: 90vh;
      border: none;
      display: block;
    }

    /* ===== Column widths for the requested layout ===== */
    .col-idx {
      width: .40in
    }

    .col-bc {
      width: 1.10in
    }

    .col-cbs {
      width: 3in
    }

    /* Code–Brand + Supplier (stacked) */
    .col-min {
      width: .60in
    }

    .col-max {
      width: .60in
    }

    .col-curr {
      width: .70in
    }

    .col-stat {
      width: 1.00in
    }

    /* ===== Two-line content inside the same cell ===== */
    .cbs-cell .line1 {
      font-weight: 600;
    }

    /* Code – Brand */
    .cbs-cell .line2 {
      font-size: 10px;
      color: #4b5563;
    }

    /* Supplier (muted) */

    /* Header two-line label look */
    .th-stack {
      line-height: 1.15;
    }

    .th-muted {
      display: block;
      font-weight: 500;
      color: #6b7280;
      font-size: 10px;
      margin-top: 2px;
    }

    @media print {

      html,
      body {
        background: #fff;
      }

      #pdfFrame {
        display: none;
      }

      .page {
        margin: 0;
      }
    }
  </style>
</head>

<body>

  <div class="page" id="print_section">
    <div class="header">
      <h2><?= htmlspecialchars($business_info['name'] ?? ''); ?></h2>
      <p>
        <?= htmlspecialchars(trim(
          ($business_info['street_add'] ?? '') . ' ' .
            ($business_info['city'] ?? '') . ' ' .
            ($business_info['state'] ?? '') . ' ' .
            ($business_info['zip'] ?? '')
        )); ?>
      </p>
      <p>
        <?php
        $parts = [];
        if (!empty($business_info['email'])) $parts[] = 'Email: ' . htmlspecialchars($business_info['email']);
        if (!empty($business_info['phone'])) $parts[] = 'Phone: ' . htmlspecialchars($business_info['phone']);
        echo implode(' | ', $parts);
        ?>
      </p>
    </div>

    <h1>MIN MAX REPORT</h1>
    <div id="generated-at" class="meta"></div>

    <div class="kv">
      <div class="label">Filter</div>
      <div id="f_q">—</div>
      <div class="label">Status</div>
      <div id="f_status">—</div>
      <div class="label">Supplier</div>
      <div id="f_supplier">—</div>
      <div class="label">Items</div>
      <div id="f_count">—</div>
    </div>

    <table id="list">
      <thead>
        <tr>
          <th class="ta-c col-idx">#</th>
          <th class="col-bc">Barcode</th>
          <th class="col-cbs th-stack">Code – Brand<span class="th-muted">– Supplier</span></th>
          <th class="ta-r col-min">Min</th>
          <th class="ta-r col-max">Max</th>
          <th class="ta-r col-curr">Curr</th>
          <th class="ta-c col-stat">Status</th>
        </tr>
      </thead>
      <tbody id="tb">
        <tr>
          <td colspan="7" class="ta-c">Loading…</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="ta-r">Totals:</th>
          <th class="ta-r" id="t_min">0</th>
          <th class="ta-r" id="t_max">0</th>
          <th class="ta-r" id="t_curr">0</th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <iframe id="pdfFrame" title="PDF Preview"></iframe>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

  <script>
    (function() {
      const API_LIST = '../modules/inventory/productMinMaxReport.php';
      const $ = (s, el = document) => el.querySelector(s);

      const params = new URLSearchParams(window.location.search);
      const q = params.get('q') || '';
      const status = (params.get('status') || '').toUpperCase();
      const supplier = params.get('supplier') || '';

      const statusPill = (status) => {
        const s = (status || '').toUpperCase();
        const cls =
          s === 'REORDER' ? 'reorder' :
          s === 'MIN' ? 'min' :
          s === 'MAX' ? 'max' :
          s === 'OVER' ? 'over' : 'ok';
        return `<span class="pill ${cls}">${(s || 'OK')}</span>`;
      };

      function setGeneratedTime() {
        $('#generated-at').textContent = "Generated: " + new Date().toLocaleString();
      }

      function summarizeFilters(count) {
        $('#f_q').textContent = q || '—';
        $('#f_status').textContent = status || '—';
        $('#f_supplier').textContent = supplier || '—';
        $('#f_count').textContent = String(count ?? 0);
      }

      function num(n) {
        n = Number(n ?? 0);
        return Number.isFinite(n) ? n : 0;
      }

      async function fetchPage(page, limit) {
        const p = new URLSearchParams({
          page: String(page),
          limit: String(limit)
        });
        if (q) p.set('q', q);
        if (status) p.set('status', status);
        if (supplier) p.set('supplier', supplier);
        const res = await fetch(`${API_LIST}?${p.toString()}`, {
          headers: {
            'Accept': 'application/json'
          }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      }

      function applyClientFilters(list) {
        if (!status && !supplier) return list;
        return list.filter(p => {
          let ok = true;
          if (status) ok = ok && String(p.status || 'OK').toUpperCase() === status;
          if (supplier) {
            const name = String(p.supplier_name || '').toLowerCase();
            ok = ok && name.includes(supplier.toLowerCase());
          }
          return ok;
        });
      }

      function render(list) {
        const tb = $('#tb');
        if (!list.length) {
          tb.innerHTML = '<tr><td colspan="7" class="ta-c">No products found.</td></tr>';
          summarizeFilters(0);
          return;
        }
        let idx = 1,
          tMin = 0,
          tMax = 0,
          tCurr = 0;
        const rows = list.map(p => {
          const min = num(p.min_stock);
          const max = num(p.max_stock);
          const cur = num(p.current_stock ?? p.remaining);
          tMin += min;
          tMax += max;
          tCurr += cur;

          const code = (p.code ?? '').toString();
          const brand = (p.brand ?? p.brand_name ?? '').toString();
          const supp = (p.supplier_name ?? '').toString();

          return `
            <tr>
              <td class="ta-c col-idx">${idx++}</td>
              <td class="col-bc">${(p.barcode ?? '')}</td>
              <td class="col-cbs cbs-cell">
                <div class="line1">${[code, brand].filter(Boolean).join(' — ') || '&nbsp;'}</div>
                <div class="line2">${supp || '—'}</div>
              </td>
              <td class="ta-r col-min">${min}</td>
              <td class="ta-r col-max">${max}</td>
              <td class="ta-r col-curr">${cur}</td>
              <td class="ta-c col-stat">${statusPill(p.status)}</td>
            </tr>
          `;
        }).join('');
        tb.innerHTML = rows;

        $('#t_min').textContent = String(tMin);
        $('#t_max').textContent = String(tMax);
        $('#t_curr').textContent = String(tCurr);
        summarizeFilters(list.length);
      }

      async function makePdfBlob(el) {
        // PDF Letter in points (pt): 612 x 792
        const opt = {
          margin: 18, // 0.25in
          filename: `minmax_report.pdf`,
          image: {
            type: 'jpeg',
            quality: 0.98
          },
          html2canvas: {
            scale: 2,
            useCORS: true,
            logging: false,
            scrollX: 0,
            scrollY: 0
          },
          jsPDF: {
            unit: 'pt',
            format: 'letter',
            orientation: 'portrait'
          },
          pagebreak: {
            mode: ['css', 'legacy'],
            avoid: ['tr', 'td', 'th']
          }
        };
        const blob = await html2pdf().set(opt).from(el).toPdf().output('blob');
        return blob;
      }

      async function loadAllThenPreview() {
        setGeneratedTime();

        const pageLimit = 1000;
        let page = 1,
          got = 0,
          total = Infinity;
        const all = [];

        try {
          while (page <= 100 && got < total) {
            const j = await fetchPage(page, pageLimit);
            const list = Array.isArray(j.products) ? j.products : (Array.isArray(j.data) ? j.data : []);
            const thisCount = list.length;
            if (!thisCount) break;
            got += thisCount;
            total = Number.isFinite(Number(j.total)) ? Number(j.total) : Math.max(got, thisCount);
            all.push(...list);
            if (got >= total) break;
            page++;
          }

          const filtered = applyClientFilters(all);
          render(filtered);

          // Wait 2 frames so layout is final
          await new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)));

          const pdfBlob = await makePdfBlob(document.getElementById('print_section'));
          const url = URL.createObjectURL(pdfBlob);
          document.getElementById('pdfFrame').src = url;

          // Hide HTML after PDF is ready
          document.getElementById('print_section').style.display = 'none';
        } catch (e) {
          console.error('Printable error:', e);
          $('#tb').innerHTML = '<tr><td colspan="7" class="ta-c" style="color:#b00;">Error generating preview.</td></tr>';
        }
      }

      document.addEventListener('DOMContentLoaded', loadAllThenPreview);
    })();
  </script>

</body>

</html>