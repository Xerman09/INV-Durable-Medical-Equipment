<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

$parent = '../';
require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// Optional UI css includes
include_once $parent . 'assets/modules/link_list.php';

$business_info = $_SESSION['business_info'] ?? [];
$invNo = isset($_GET['no']) ? trim($_GET['no']) : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>RECEIVING INVOICE — Preview <?= htmlspecialchars($invNo) ?></title>
  <style>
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

    /* Printable page (US Letter) */
    .page {
      width: 8in;
      height: 11in;
      padding: 0.35in 0.45in;
      background: #fff;
      margin: 0 auto;
      position: relative;
      overflow: hidden;
    }

    .wm-layer {
      position: absolute;
      inset: 0;
      z-index: 0;
      opacity: .08;
      pointer-events: none;
      background-size: 600px 300px;
      background-repeat: repeat;
    }

    .page> :not(.wm-layer) {
      position: relative;
      z-index: 1;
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

    /* Top-right boxed barcode */
    .barcode-card {
      position: absolute;
      top: 0;
      right: 0;
      width: 2in;
      padding: 0 .12in .10in;
      background: #fff;
      text-align: center;
      height: 1in;
    }

    .barcode-card svg {
      width: 80%;
      height: 40px;
    }

    .barcode-card .num {
      font: 600 14px monospace;
      margin-top: 2px;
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
      grid-template-columns: 1.0in auto 1.0in auto;
      gap: 6px 12px;
      font-size: 12px;
      margin: .15in 0 .2in 0;
    }

    .kv .label {
      color: #6b7280
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 6px;
    }

    th,
    td {
      border: 1px solid #ccc;
      padding: 6px 8px;
      font-size: 11px;
      vertical-align: top;
    }

    th {
      background: #f2f2f2;
    }

    tfoot th {
      background: #fafafa;
    }

    .ta-r {
      text-align: right;
    }

    .ta-c {
      text-align: center;
    }

    /* Live PDF preview */
    #pdfFrame {
      width: 100%;
      height: 90vh;
      border: none;
      display: block;
    }
  </style>
</head>

<body>

  <!-- PRINTABLE SECTION -->
  <div class="page" id="invoice_section">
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

      <!-- Barcode box -->
      <div class="barcode-card">
        <svg id="invoiceBarcode" role="img" aria-label="Invoice barcode"></svg>
        <div class="num" id="barcodeNumber"><?= htmlspecialchars($invNo) ?></div>
      </div>
    </div>

    <h1>RECEIVING INVOICE</h1>
    <div id="generated-at" class="meta"></div>

    <div class="kv">
      <div class="label">Supplier</div>
      <div id="h_supplier">—</div>
      <div class="label">Date</div>
      <div id="h_date">—</div>
      <div class="label">Created By</div>
      <div id="h_created">—</div>
      <div class="label">Account No</div>
      <div id="h_acc">—</div>
    </div>

    <table id="lines">
      <thead>
        <tr>
          <th class="ta-c" style="width:.4in">#</th>
          <th style="width:1.2in">BARCODE</th>
          <th>DESCRIPTION</th>
          <th class="ta-c" style="width:.5in">QTY</th>
          <th class="ta-r" style="width:.8in">UNIT COST</th>
          <th class="ta-r" style="width:.9in">LINE TOTAL</th>
          <th class="ta-c" style="width:1.3in">DATETIME</th>
        </tr>
      </thead>
      <tbody id="lines-body">
        <tr>
          <td colspan="7" class="ta-c">Loading…</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="ta-r">Totals:</th>
          <th class="ta-c" id="t_qty">0</th>
          <th></th>
          <th class="ta-r" id="t_amt">0.00</th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- LIVE PREVIEW -->
  <iframe id="pdfFrame"></iframe>

  <!-- libraries -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>

  <script>
    (function() {
      const $ = (s, el = document) => el.querySelector(s);
      const invNo = <?= json_encode($invNo) ?>;

      const dateFmt = new Intl.DateTimeFormat(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });
      const dtFmt = new Intl.DateTimeFormat(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit'
      });
      const money = new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });

      function toDate(v) {
        if (!v) return null;
        if (/^\d{4}-\d{2}-\d{2}($|\s)/.test(v)) {
          const t = v.trim().length > 10 ? v.replace(' ', 'T') : v + 'T00:00:00';
          const d = new Date(t);
          return isNaN(d) ? null : d;
        }
        const d = new Date(v);
        return isNaN(d) ? null : d;
      }
      const D = v => {
        const d = toDate(v);
        return d ? dateFmt.format(d) : (v || '');
      }
      const DT = v => {
        const d = toDate(v);
        return d ? dtFmt.format(d) : (v || '');
      }

      // ✅ decode %20 and any URL-encoded characters safely
      const decodeAll = (v) => {
        if (typeof v !== 'string') return v;
        try {
          return decodeURIComponent(v);
        } catch {
          return v.replaceAll('%20', ' ');
        }
      };
      const decodeObj = (obj) => {
        const out = {};
        for (const k in obj) out[k] = decodeAll(obj[k]);
        return out;
      };

      function setGeneratedTime() {
        $('#generated-at').textContent = "Generated: " + new Date().toLocaleString();
      }

      function drawBarcode(code) {
        if (!code) return;
        try {
          JsBarcode("#invoiceBarcode", String(code), {
            format: "CODE128",
            displayValue: false,
            lineColor: "#000",
            width: 2,
            height: 60,
            margin: 0
          });
        } catch (e) {
          console.warn('Barcode error:', e);
        }
      }

      function waitForBarcode() {
        const el = $('#invoiceBarcode');
        return new Promise(resolve => {
          const tick = () => (el && el.childNodes.length) ? resolve() : requestAnimationFrame(tick);
          tick();
        });
      }

      async function main() {
        setGeneratedTime();
        drawBarcode(invNo);
        $('#barcodeNumber').textContent = invNo || '';

        if (!invNo) {
          $('#lines-body').innerHTML = '<tr><td colspan="7" class="ta-c" style="color:#b00;">Missing invoice number.</td></tr>';
          return;
        }

        try {
          const res = await fetch(`../modules/receiving/getInvoiceDetails.php?no=${encodeURIComponent(invNo)}`);
          const j = await res.json();

          if (j.status !== 'success') {
            $('#lines-body').innerHTML = '<tr><td colspan="7" class="ta-c" style="color:#b00;">Invoice not found.</td></tr>';
            return;
          }

          // 🧩 decode header & lines
          const hRaw = j.header || {};
          const h = decodeObj(hRaw);
          const items = (Array.isArray(j.lines) ? j.lines : []).map(decodeObj);

          // header
          $('#h_supplier').textContent = h.supplier || '—';
          $('#h_date').textContent = D(h.date);
          $('#h_created').textContent = h.created_by || '—';
          $('#h_acc').textContent = h.acc_no ?? '—';

          // lines
          const tb = $('#lines-body');
          tb.innerHTML = '';
          let idx = 1,
            tQty = 0,
            tAmt = 0;
          for (const it of items) {
            const qty = Number(it.qty || 0);
            const uc = Number(it.unit_cost ?? 0);
            const line = qty * uc;
            tQty += qty;
            tAmt += line;

            tb.insertAdjacentHTML('beforeend', `
            <tr>
              <td class="ta-c">${idx++}</td>
              <td>${it.product_barcode || ''}</td>
              <td>${it.description || ''}</td>
              <td class="ta-c">${qty}</td>
              <td class="ta-r">${money.format(uc)}</td>
              <td class="ta-r">${money.format(line)}</td>
              <td class="ta-c">${DT(it.datetime || '')}</td>
            </tr>
          `);
          }
          $('#t_qty').textContent = String(tQty);
          $('#t_amt').textContent = money.format(tAmt);

          // render barcode then PDF, show live preview
          await waitForBarcode();
          await new Promise(r => setTimeout(r, 120));

          const opt = {
            margin: 0,
            filename: `invoice_${invNo}.pdf`,
            image: {
              type: 'jpeg',
              quality: 0.98
            },
            html2canvas: {
              scale: 2,
              useCORS: true
            },
            jsPDF: {
              unit: 'in',
              format: 'letter',
              orientation: 'portrait'
            }
          };
          const pdfBlob = await html2pdf().set(opt).from(document.getElementById('invoice_section')).outputPdf('blob');
          const url = URL.createObjectURL(pdfBlob);
          $('#pdfFrame').src = url;

          // hide the original DOM so only the preview shows
          $('#invoice_section').style.display = 'none';
        } catch (e) {
          console.error('Preview error:', e);
          $('#lines-body').innerHTML = '<tr><td colspan="7" class="ta-c" style="color:#b00;">Error generating preview.</td></tr>';
        }
      }

      document.addEventListener('DOMContentLoaded', main);
    })();
  </script>

</body>

</html>