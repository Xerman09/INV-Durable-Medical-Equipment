<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

$parent = '../';
require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// Optional UI css includes (safe to keep/remove)
include_once $parent . 'assets/modules/link_list.php';

$business_info = $_SESSION['business_info'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>INVENTORY — PDF Preview</title>
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: "Poppins", Arial, sans-serif; background:#f0f2f5; }

    /* Printable area */
    .page {
      width: 8in; height: 11in;        /* US Letter */
      padding: 0.35in 0.45in;
      background: #fff; margin: 0 auto;
      position: relative; overflow: hidden;
    }
    .wm-layer { position:absolute; inset:0; z-index:0; opacity:.08; pointer-events:none; background-size:600px 300px; background-repeat:repeat; }
    .page > :not(.wm-layer) { position:relative; z-index:1; }

    .header { text-align:center; margin-bottom: .25in; }
    .header h2 { margin:0 0 2px 0; font-size:16px; }
    .header p  { margin:2px 0; font-size:11px; color:#333; }

    h1 { font-size:16px; margin: 8px 0; text-align:center; }
    .meta { font-size:11px; text-align:center; color:#444; margin-bottom:6px; }
    .scope { font-size:13px; font-weight:600; margin: 6px 0; }

    table { width:100%; border-collapse: collapse; margin-top:6px; }
    th, td { border:1px solid #ccc; padding:6px 8px; font-size:11px; vertical-align:top; }
    th { background:#f2f2f2; }
    tfoot th { background:#fafafa; }

    /* Summary rows */
    .type-row th {
      background:#e2ecff;
      font-weight:700;
      text-align:left;
    }
    .brand-row td {
      background:#f9f9f9;
      font-weight:600;
    }
    .product-row td { background:#fff; }

    .ta-r { text-align:right; }
    .ta-c { text-align:center; }
    .fw-700 { font-weight:700; }

    /* Preview iframe */
    #pdfFrame { width:100%; height:90vh; border:none; display:block; }
  </style>
</head>
<body>

  <!-- PRINTABLE SECTION -->
  <div class="page" id="inventory_section">
    <?php if (($business_info['acc_no'] ?? null) == 1001): ?>
      <div id="wm" class="wm-layer"></div>
    <?php endif; ?>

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
      <p>Office Hours: 9AM - 5PM, Mon–Fri</p>
    </div>

    <h1>INVENTORY DETAILS</h1>
    <div id="generated-at" class="meta"></div>
    <div class="scope">Scope: <span id="scope-value">—</span></div>

    <table id="products-table">
      <thead>
        <tr>
          <th>BARCODE</th>
          <th>CODE</th>
          <th>DESCRIPTION</th>
          <th>BRAND</th>
          <th>STOCK</th>
        </tr>
      </thead>
      <tbody id="table-body">
        <tr><td colspan="5" class="ta-c">Loading…</td></tr>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="4" class="ta-r">TOTAL STOCK:</th>
          <th id="total-count" class="ta-r"></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- LIVE PREVIEW -->
  <iframe id="pdfFrame"></iframe>

  <!-- html2pdf -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script>
    (function() {
      const $ = (s, el = document) => el.querySelector(s);

      function getParam(name) {
        return new URLSearchParams(window.location.search).get(name) || '';
      }
      function n(x) { const v = Number(x); return Number.isFinite(v) ? v : 0; }
      function fmt(x) { return n(x).toLocaleString(); }
      function escapeHtml(str) {
        return String(str ?? '')
          .replace(/&/g,"&amp;").replace(/</g,"&lt;")
          .replace(/>/g,"&gt;").replace(/"/g,"&quot;")
          .replace(/'/g,"&#039;");
      }
      function setGeneratedTime() {
        const d = new Date();
        $('#generated-at').textContent = "Generated: " + d.toLocaleString();
      }

      async function fetchJSON(url) {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error(await res.text());
        return res.json();
      }

      /* -------------------- RENDERERS -------------------- */

      // CATEGORY → TYPE subtotal → BRAND subtotal (colspan from BARCODE to BRAND) → PRODUCTS
      async function renderCategory(categoryId) {
        const url = `../modules/inventory/getReportInventoryPerCategory.php?category_id=${encodeURIComponent(categoryId)}&include_products=1`;
        const data = await fetchJSON(url);

        const tbody = $('#table-body');
        tbody.innerHTML = '';
        $('#scope-value').textContent = data.category_name || String(categoryId);

        const types = Array.isArray(data.types) ? data.types : [];
        if (types.length === 0) {
          tbody.innerHTML = `<tr><td colspan="5" class="ta-c">No data found.</td></tr>`;
          $('#total-count').textContent = '';
          return;
        }

        let grand = 0;

        for (const t of types) {
          const typeName = t.type_name ?? t.value ?? '';
          const typeRemain = n(t?.totals?.remaining);
          grand += typeRemain;

          // TYPE subtotal row
          tbody.insertAdjacentHTML('beforeend',
            `<tr class="type-row"><th colspan="4">${escapeHtml(typeName)}</th><th class="ta-r">${fmt(typeRemain)}</th></tr>`
          );

          // Build brand → products map from type.products (present because include_products=1)
          const byBrand = new Map(); // brand => { subtotal, products[] }
          const prods = Array.isArray(t.products) ? t.products : [];

          for (const p of prods) {
            const brand = (p.brand ?? '').trim() || '(No Brand)';
            const remaining = n(p.remaining ?? p.stock_in); // prefer remaining
            if (!byBrand.has(brand)) byBrand.set(brand, { subtotal: 0, products: [] });
            const b = byBrand.get(brand);
            b.subtotal += remaining;
            b.products.push(p);
          }

          // If somehow products array is empty, fall back to brand totals list
          if (byBrand.size === 0 && Array.isArray(t.brands)) {
            for (const b of t.brands) {
              byBrand.set(b.brand, { subtotal: n(b.remaining), products: [] });
            }
          }

          // Sort brands by subtotal desc
          const brands = Array.from(byBrand.entries())
            .map(([name, info]) => ({ name, subtotal: info.subtotal, products: info.products }))
            .sort((a,b) => b.subtotal - a.subtotal);

          // Render brand subtotal row (colspan=4) then its products
          for (const br of brands) {
            tbody.insertAdjacentHTML('beforeend', `
              <tr class="brand-row">
                <td colspan="4">${escapeHtml(br.name)}</td>
                <td class="ta-r fw-700">${fmt(br.subtotal)}</td>
              </tr>
            `);

            for (const p of br.products) {
              const stock = n(p.remaining ?? p.stock_in);
              tbody.insertAdjacentHTML('beforeend', `
                <tr class="product-row">
                  <td>${escapeHtml(p.barcode ?? '')}</td>
                  <td>${escapeHtml(p.code ?? '')}</td>
                  <td>${escapeHtml(p.description ?? p.product_name ?? '')}</td>
                  <td>${escapeHtml(p.brand ?? '')}</td>
                  <td class="ta-r">${fmt(stock)}</td>
                </tr>
              `);
            }
          }
        }

        $('#total-count').textContent = fmt(grand);
      }

      // TYPE → products with stock
      async function renderType(typeName) {
        const url = `../modules/inventory/getReportInventoryPerType.php?type=${encodeURIComponent(typeName)}`;
        const data = await fetchJSON(url);

        const tbody = $('#table-body');
        tbody.innerHTML = '';
        $('#scope-value').textContent = typeName;

        const products = Array.isArray(data.products) ? data.products : [];
        if (products.length === 0) {
          tbody.innerHTML = `<tr><td colspan="5" class="ta-c">No data found.</td></tr>`;
          $('#total-count').textContent = '';
          return;
        }

        for (const p of products) {
          const stock = n(p.remaining ?? p.stock_in);
          tbody.insertAdjacentHTML('beforeend', `
            <tr class="product-row">
              <td>${escapeHtml(p.barcode ?? '')}</td>
              <td>${escapeHtml(p.code ?? '')}</td>
              <td>${escapeHtml(p.description ?? p.product_name ?? '')}</td>
              <td>${escapeHtml(p.brand ?? '')}</td>
              <td class="ta-r">${fmt(stock)}</td>
            </tr>
          `);
        }

        const total = n(data?.totals?.remaining);
        $('#total-count').textContent = fmt(total);
      }

      // BARCODE → single product row
      async function renderBarcode(barcode) {
        const url = `../modules/inventory/getReportInventoryByBarcode.php?barcode=${encodeURIComponent(barcode)}`;
        const data = await fetchJSON(url);

        const tbody = $('#table-body');
        tbody.innerHTML = '';
        $('#scope-value').textContent = barcode;

        const products = Array.isArray(data.products) ? data.products : (data.product ? [data.product] : []);
        if (products.length === 0) {
          tbody.innerHTML = `<tr><td colspan="5" class="ta-c">No product found for this barcode.</td></tr>`;
          $('#total-count').textContent = '0';
          return;
        }

        let total = 0;
        for (const p of products) {
          const stock = n(p.remaining ?? p.stock_in);
          total += stock;
          tbody.insertAdjacentHTML('beforeend', `
            <tr class="product-row">
              <td>${escapeHtml(p.barcode ?? '')}</td>
              <td>${escapeHtml(p.code ?? '')}</td>
              <td>${escapeHtml(p.description ?? p.product_name ?? '')}</td>
              <td>${escapeHtml(p.brand ?? '')}</td>
              <td class="ta-r">${fmt(stock)}</td>
            </tr>
          `);
        }

        $('#total-count').textContent = fmt(total);
      }

      /* -------------------- MAIN -------------------- */

      async function main() {
        setGeneratedTime();

        const cat = getParam('category') || getParam('category_id');
        const type = getParam('type');
        const barcode = getParam('barcode');

        try {
          if (cat)       { await renderCategory(cat); }
          else if (type) { await renderType(type); }
          else if (barcode) { await renderBarcode(barcode); }
          else {
            $('#table-body').innerHTML = `<tr><td colspan="5" class="ta-c">Please specify ?category=, ?type=, or ?barcode= in the URL.</td></tr>`;
            return;
          }

          // slight delay to ensure fonts/layout ready
          await new Promise(r => setTimeout(r, 150));

          const opt = {
            margin: 0,
            filename: 'inventory.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true },
            jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
          };
          const pdfBlob = await html2pdf().set(opt).from(document.getElementById('inventory_section')).outputPdf('blob');
          const pdfURL = URL.createObjectURL(pdfBlob);
          $('#pdfFrame').src = pdfURL;

          // hide source section after rendering
          $('#inventory_section').style.display = 'none';
        } catch (err) {
          console.error('Preview error:', err);
          $('#table-body').innerHTML = `<tr><td colspan="5" class="ta-c" style="color:#b00;">Error generating report.</td></tr>`;
        }
      }

      document.addEventListener('DOMContentLoaded', main);
    })();
  </script>
</body>
</html>
