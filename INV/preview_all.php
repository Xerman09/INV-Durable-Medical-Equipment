<?php
$parent = '../';

require_once $parent . 'modules/auth.php';
include $parent . 'modules/navigationBar.php';
include $parent . 'modules/function.php';
require_login();

// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

$business_info = $_SESSION['business_info'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?= link_list() ?>
    <title>PRODUCT INVENTORY (PDF Preview)</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, Segoe UI, Roboto, Arial, sans-serif;
            margin: 0; padding: 0; background: #fff;
        }
        /* The specific section we’ll convert to PDF */
        .print-area {
            width: 8.27in;         /* A4 width */
            min-height: 11.69in;   /* A4 height (content can grow) */
            margin: 0 auto;
            padding: 0.5in;        /* internal padding inside PDF content */
            background: #fff;
            position: relative;
            overflow: hidden;
        }

        .header { position: relative; width: 100%; font-size: 0.8rem; margin-bottom: 10px; }
        .business-logo { position: absolute; width: 2in; height: 1.10in; left: 0; top: 0; }
        .business-logo img { width: 100%; height: 100%; object-fit: contain; }
        .description { width: 100%; text-align: center; }

        table.table-1 { width: 100%; border-collapse: collapse; }
        table.table-1 th, table.table-1 td { border: 1px solid #ccc; padding: 8px; font-size: 12px; }
        table.table-1 th { background: #f2f2f2; }

        /* Ensure the generated PDF has no extra page margins */
        @page { size: A4 portrait; margin: 0; }
    </style>
</head>
<body>

    <!-- The section to render into the PDF -->
    <div class="print-area" id="inventory_root">
        <div class="header">
            <div class="business-logo">
                <img
                    id="biz-logo"
                    src="../images/uploaded/business_image/<?= htmlspecialchars($business_info['image'] ?? '') ?>"
                    alt="Business Logo">
            </div>
            <div class="description" style="text-align: center;">
                <h3><?= htmlspecialchars($business_info['name'] ?? '') ?></h3>
                <p><?= htmlspecialchars(($business_info['street_add'] ?? '') . ' ' . ($business_info['city'] ?? '') . ' ' . ($business_info['state'] ?? '') . ' ' . ($business_info['zip'] ?? '')) ?></p>
                <p>Phone: <?= htmlspecialchars($business_info['phone'] ?? '') ?> &nbsp; Fax: <?= htmlspecialchars($business_info['fax'] ?? '') ?></p>
                <p>Email: <?= htmlspecialchars($business_info['email'] ?? '') ?></p>
                <p>Office Hours Monday to Friday 9AM to 5PM</p>
            </div>
        </div>

        <table class="table-1" id="list-of-product-type">
            <thead>
                <tr>
                    <th>PRODUCT TYPE</th>
                    <th style="text-align:right;">COUNT (Remaining)</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- Inline PDF viewer -->
    <iframe id="pdfFrame" style="width:100%; height:95vh; border:0; display:block;"></iframe>

    <!-- html2pdf.js (we’ll also dynamically load it if missing) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-YcsIP3w0jQh15wFzMN9Q3XoR0p5t8C9yx2K8vK2mL1vY6m5Jr5cY2kQ2b1KXfOTe4Jz7s3tWz6dTmQKMG4bS0w==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tbody    = document.querySelector('#list-of-product-type tbody');
            const root     = document.getElementById('inventory_root');
            const pdfFrame = document.getElementById('pdfFrame');

            const fmt = n => new Intl.NumberFormat().format(Number(n || 0));
            const esc = s => String(s ?? '')
                .replace(/&/g,'&amp;').replace(/</g,'&lt;')
                .replace(/>/g,'&gt;').replace(/"/g,'&quot;')
                .replace(/'/g,'&#039;');

            function setLoading(isLoading) {
                tbody.innerHTML = isLoading
                    ? `<tr><td colspan="2" style="padding:10px; text-align:center;">Loading…</td></tr>`
                    : '';
            }

            function renderTypes(types) {
                if (!Array.isArray(types) || types.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="2" style="padding:10px; text-align:center; color:#666;">No data found.</td></tr>`;
                    return;
                }
                tbody.innerHTML = types.map(t => {
                    const typeName  = t.type ?? t.type_name ?? '';
                    const remaining = t.totals?.remaining ?? 0;
                    return `
                        <tr>
                            <td>${esc(typeName)}</td>
                            <td style="text-align:right;">${fmt(remaining)}</td>
                        </tr>`;
                }).join('');
            }

            // Ensure html2pdf is available (fallback: dynamic load)
            function ensureHtml2Pdf() {
                if (window.html2pdf) return Promise.resolve();
                return new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
                    s.onload = () => resolve();
                    s.onerror = () => reject(new Error('Failed to load html2pdf.js'));
                    document.head.appendChild(s);
                });
            }

            // Wait for all images inside root to load (logo!)
            function waitForImages(container) {
                const imgs = Array.from(container.querySelectorAll('img'))
                    .filter(img => img && !img.complete);
                if (imgs.length === 0) return Promise.resolve();
                return Promise.all(imgs.map(img => new Promise(res => {
                    img.onload = img.onerror = () => res();
                })));
            }

            async function loadReportAndShowPdf() {
                setLoading(true);
                try {
                    // Resolve API path robustly from current URL
                    const apiUrl = new URL('../modules/inventory/getReportInventory.php', window.location.href).toString();

                    const res = await fetch(apiUrl, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) {
                        const txt = await res.text();
                        throw new Error(`HTTP ${res.status} — ${txt}`);
                    }
                    const data = await res.json();
                    if (data?.error) throw new Error(data.message || 'Server error');

                    renderTypes(data.types || []);

                    // Make sure html2pdf is present and all images are loaded
                    await ensureHtml2Pdf();
                    await waitForImages(root);

                    // Small pause to ensure fonts/images/watermark are painted
                    await new Promise(r => setTimeout(r, 120));

                    const opt = {
                        margin: 0,
                        filename: 'inventory_all_types.pdf',
                        image: { type: 'jpeg', quality: 0.98 },
                        html2canvas: { scale: 2, useCORS: true },
                        jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
                    };

                    window.html2pdf()
                        .set(opt)
                        .from(root)
                        .outputPdf('blob')
                        .then((pdfBlob) => {
                            const url = URL.createObjectURL(pdfBlob);
                            pdfFrame.src = url;
                            // Hide the original HTML after generating the PDF
                            root.style.display = 'none';
                        })
                        .catch(err => {
                            console.error('PDF generation failed:', err);
                            tbody.insertAdjacentHTML('beforebegin',
                              `<div style="padding:10px;color:#b00;">Failed to generate PDF preview: ${esc(err.message || err)}</div>`);
                        });

                } catch (e) {
                    console.error(e);
                    tbody.innerHTML =
                        `<tr><td colspan="2" style="padding:10px; text-align:center; color:#b00;">
                            Failed to load report: ${esc(e.message || e)}
                         </td></tr>`;
                }
            }

            loadReportAndShowPdf();
        });
    </script>
</body>
</html>
