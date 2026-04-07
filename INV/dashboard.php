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
    <title>INVENTORY</title>
    <style>
        #inventory-form {
            display: none;
        }
    </style>
</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('dashboard') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">INVENTORY</h1>
            </div>
            <div>
                <?= input_4('barcode', 'Scan Ticket Barcode:', '', 'Required'); ?>
            </div>
            <div id="inventory-form">
                <div class="grid cols-2">
                    <div>
                        <br>
                        <div class="grid cols-2">
                            <div>
                                <p><b>PATIENT NAME:</b><span id="patient-name"></span></p>
                                <p><b>ADDRESS:</b><span id="patient-address"></span></p>
                            </div>
                            <?= submit_button('add-notes-btn', 'ADD NOTES', 'openAddNotesModal()'); ?>
                        </div>
                        <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                            id="list-of-notes">
                            <thead>
                                <tr style="background: #f4f6fa;">
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Created By</th>
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Notes</th>
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Created Date</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-wrapper">
                        <br>
                        DELIVERY DETAILS
                        <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                            id="list-of-items">
                            <thead>
                                <tr style="background: #f4f6fa;">
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Code</th>
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Description</th>
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Qty</th>
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Date Encode</th>
                                    <th style="border:1px solid #ccc; padding:5px 8px;">Date Delivered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="12"
                                        style="border:1px solid #ccc; padding:10px 8px; text-align: center; font-size: 1.25rem;">
                                        Please Input Barcode</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="grid cols-5">
                    <?= input_4('product-barcode', 'Barcode:', '', 'Required'); ?>
                    <div style="padding-top: 1.25rem;">
                        <button class="submit-button" style="width: 100%;" id='add-product-btn' onclick="addProduct()">
                            ADD
                        </button>
                    </div>
                    <div style="padding-top: 1.25rem;">
                        <button class="submit-button" style="width: 100%;" id='add-product-btn'
                            onclick="openModal('search-product-modal')">
                            SEARCH PRODUCT
                        </button>
                    </div>
                    <a href="add_product.php" style="padding-top: 1.25rem;">
                        <button class="submit-button" style="width: 100%; ">
                            ADD NEW PRODUCT
                        </button>
                    </a>
                </div>
                <div class="table-wrapper">
                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                        id="list-of-product-items">
                        <thead>
                            <tr style="background: #f4f6fa;">
                                <th style="border:1px solid #ccc; padding:5px 8px;">Barcode</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Code</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Description</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Qty</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Date Encode</th>
                                <th style="border:1px solid #ccc; padding:5px 8px;">Date Delivered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="12"
                                    style="border:1px solid #ccc; padding:10px 8px; text-align: center; font-size: 1.25rem;">
                                    Please Input Barcode</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="barcode-product-items-footer"></div>

            </div>
            <div class="txt-ctr" id="no-barcode-found" style="display: none;">
                NO BARCODE FOUND
            </div>

        </main>
    </div>

    <!-- ADD PRODUCT TO BARCODE (kept for other flows, but not used for scan) -->
    <div id="add-prod-to-barcode-modal" class="modal">
        <div class="modal-content" style="top: -8rem;">
            <div class="modal-header">
                <p>ADD PRODUCT <span id="prod-id"></span> <span id="prod-desc"></span></p>
                <span class="close" onclick="closeModal('add-prod-to-barcode-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <?= input_4('qty', 'QTY', '', '', '', '1') ?>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('add-prod-to-barcode-modal')") ?>
                    <?= submit_button('save-prod-to-barcode', 'SAVE', "saveDelivery()") ?>
                </div>
            </div>
        </div>
    </div>

    <!-- NO EXISTING PRODUCT -->
    <div id="no-existing-product-modal" class="modal">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header">
                <p>NO PRODUCT EXIST<span id="patient_name_notes"></span></p>
                <span class="close" onclick="closeModal('no-existing-product-modal')">&times;</span>
            </div>
            <div class="modal-body">
                Do you want to add <span id="no-existing-barcode"></span>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('no-existing-product-modal')") ?>
                    <a href="" id="add-new-product">
                        <?= submit_button('save-patient-swo', 'ADD', "") ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ADD NOTES MODAL -->
    <div id="add-notes-modal" class="modal">
        <div class="modal-content" style="width: 30rem;">
            <div class="modal-header">
                <p>ADD NOTES<span id="patient_name_notes"></span></p>
                <span class="close" onclick="closeModal('add-notes-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <?= textarea_4('notes', 'NOTES:', 'style="height: 10rem;"') ?>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('add-notes-modal')") ?>
                    <?= submit_button('save-patient-swo', 'SAVE', "saveDelivery()") ?>
                </div>
            </div>
        </div>
    </div>

    <!-- SEARCH PRODUCT -->
    <div id="search-product-modal" class="modal">
        <div class="modal-content" style="top: -8rem;">
            <div class="modal-header">
                <p>SEARCH PRODUCT</p>
                <span class="close" onclick="closeModal('search-product-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid cols-2">
                    <div class="grid cols-2">
                        <?= select_4_sameval('product-brand', 'PRODUCT BRAND', []) ?>
                        <?= select_4_sameval('product-type', 'PRODUCT TYPE', []) ?>
                    </div>
                    <div class="search-container" style="padding-top: 1.1rem;">
                        <input type="text" class="search-input" id="searchBar"
                            placeholder="Search for a product's information..." onkeyup="filterPatients()">
                    </div>
                </div>
                <div class="res-table">
                    <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-products">
                        <thead>
                            <tr>
                                <th style="border:1px solid #ccc; padding:8px;">BARCODE</th>
                                <th style="border:1px solid #ccc; padding:8px;">CODE</th>
                                <th style="border:1px solid #ccc; padding:8px;">DESCRIPTION</th>
                                <th style="border:1px solid #ccc; padding:8px;">BRAND</th>
                                <th style="border:1px solid #ccc; padding:8px;">PRODUCT TYPE</th>
                                <th style="border:1px solid #ccc; padding:8px;">ADD</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
            </div>
        </div>
    </div>

    <!-- EDIT PRODUCT INFO -->
    <div id="edit-product-info-modal" class="modal">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header">
                <p>EDIT PRODUCT INFO</p>
                <span class="close" onclick="closeModal('edit-product-info-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <input class="hidden" name="product-id" id="product-id">
                <?= input_4('edit-code', 'CODE:') ?>
                <?= input_4('edit-desc', 'DESCRIPTION') ?>
                <?= input_4('edit-qty', 'QTY', 'number') ?>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('edit-product-info-modal')") ?>
                    <?= submit_button('save-patient-swo', 'SAVE', "saveProductOrderInfo()") ?>
                </div>
            </div>
        </div>
    </div>

    <!-- DELETE PRODUCT INFO -->
    <div id="delete-product-item-modal" class="modal">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header del-header">
                DELETE PATIENT
                <span class="close" onclick="closeModal('delete-product-item-modal')">&times;</span>
            </div>

            <style>
                .two-button {
                    display: grid;
                    grid-template-columns: 50% 50%;
                }

                .two-button input,
                .two-button button {
                    padding: 0.5rem 1rem;
                    border: 1px solid var(--primary);
                    width: 5rem;
                    margin: auto;
                }

                .modal-footer {
                    padding-bottom: 1rem;
                }

                .msg-1 {
                    text-align: center;
                }

                .msg-1 span {
                    color: darkred;
                    font-weight: 700;
                }
            </style>

            <div class="modal-body">
                <div class="msg-1">
                    Are you sure you want to this <span id="delete-product-barcode"></span> from the list of
                    patients?
                </div>
                <input type="hidden" name="product-barcode" id="del-prod-barcode-btn" value="">
            </div>

            <div class="modal-footer">
                <div class="two-button">
                    <button type="button" onclick="closeModal('delete-product-item-modal')">CANCEL</button>
                    <input type="submit" name="delete" onclick="confirmDelete()" value="DELETE">
                </div>
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <!-- ====== PRODUCT BARCODE AUTO-FOCUS CONTROLLER ====== -->
    <script>
        /** Treat a loaded parent barcode as an "open scan session" */
        function isScanSessionActive() {
            const parentInput = document.getElementById('barcode');
            return !!parentInput && parentInput.readOnly && !!(parentInput.value || '').trim();
        }
        /** Don’t steal focus while a modal is open */
        function isAnyModalOpen() {
            return Array.from(document.querySelectorAll('.modal')).some(m => {
                const cs = window.getComputedStyle(m);
                return cs.display !== 'none' && cs.visibility !== 'hidden' && cs.opacity !== '0';
            });
        }

        function focusProductBarcodeIfSafe() {
            if (!isScanSessionActive()) return;
            if (isAnyModalOpen()) return;
            const ae = document.activeElement;
            if (ae && (ae.matches('input, textarea, select') || ae.isContentEditable)) return;
            const prod = document.getElementById('product-barcode');
            if (prod && !prod.readOnly && !prod.disabled) {
                prod.focus();
                prod.select?.();
            }
        }
        (function installScanFocusHandlers() {
            if (window.__scanFocusHandlersInstalled) return;
            window.__scanFocusHandlersInstalled = true;

            document.addEventListener('focusout', () => setTimeout(focusProductBarcodeIfSafe, 0), true);
            document.addEventListener('mousedown', (e) => {
                if (e.target.closest('input, textarea, select, .modal')) return;
                setTimeout(focusProductBarcodeIfSafe, 0);
            });
            const mo = new MutationObserver(() => setTimeout(focusProductBarcodeIfSafe, 0));
            mo.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });
            window.addEventListener('load', () => setTimeout(focusProductBarcodeIfSafe, 0));
        })();
    </script>

    <!-- ====== PARENT BARCODE FETCH & SHOW ====== -->
    <script>
        const tbody = document.querySelector("#list-of-items tbody");
        const barcodeInput = document.getElementById('barcode');

        barcodeInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                const barcode = this.value.trim();
                if (barcode) fetchBarcodeItem(barcode);
            }
        });

        async function fetchBarcodeItem(barcode) {
            const url = `../modules/delivery/getDeliveryDetails.php?barcode=${encodeURIComponent(barcode)}`;
            try {
                const response = await fetch(url);
                const rawText = await response.clone().text(); // debug if needed
                const data = await response.json();

                if (data.success && data.data.patient) {
                    document.getElementById('no-barcode-found').style.display = 'none';
                    barcodeInput.readOnly = true;
                    displayItem(barcode, data.data.delivery, data.data.items.data, data.data.patient);
                    document.getElementById('inventory-form').style.display = 'block';
                    const patientInfo = data.data.patient;
                    barcodeInput.value = barcode;
                    document.getElementById('patient-name').textContent =
                        `${data.data.patient.last_name}, ${data.data.patient.first_name} ${data.data.patient.middle_name || ''}`;
                    document.getElementById('patient-address').textContent = `${patientInfo.address || ''} ${patientInfo.city || ''} ${patientInfo.state || ''} ${patientInfo.zip || ''}`;

                    // focus product barcode for scanning
                    setTimeout(() => {
                        const prod = document.getElementById('product-barcode');
                        if (prod) {
                            prod.focus();
                            prod.select?.();
                        }
                    }, 50);

                } else {
                    document.getElementById('no-barcode-found').style.display = 'block';
                    barcodeInput.value = barcode;
                    tbody.innerHTML = `
        <tr>
          <td colspan="12" style="border:1px solid #ccc; padding:10px 8px; color: darkred; text-align: center; font-size: 1.25rem;">
            Barcode not found. Please check and try again.
          </td>
        </tr>`;
                }
            } catch (error) {
                console.error("Error fetching patient data:", error);
            }
        }

        function displayItem(barcode, delivery, items, patient) {
            tbody.innerHTML = '';
            if (!items || items.length === 0) {
                const row = document.createElement("tr");
                row.innerHTML = `
      <td colspan="12" style="text-align:center; padding:8px; border:1px solid #ccc;">
        No items available
      </td>`;
                tbody.appendChild(row);
            } else {
                items.forEach(item => {
                    const row = document.createElement("tr");
                    row.addEventListener("click", function() {
                        document.querySelectorAll("#list-of-items tbody tr").forEach(tr => tr.style.background = "#fff");
                        document.getElementById('item-add-details').style.display = 'block';
                        document.getElementById('lot').value = item.lot || '';
                        document.getElementById('serial_number').value = item.serial_number || '';
                        document.getElementById('exp_date').value = item.exp_date || '';
                        row.style.background = '#ccc';
                        const saveButton = document.getElementById('update-item-info');
                        saveButton.onclick = () => updateItemInfo(item.id);
                    });
                    row.innerHTML = `
        <td style="border:1px solid #ccc; padding:2px 8px;">${item.hcpc}</td>
        <td style="border:1px solid #ccc; padding:2px 8px;">${item.description}</td>
        <td style="border:1px solid #ccc; padding:2px 8px;">${item.qty}</td>
        <td style="border:1px solid #ccc; padding:2px 8px;">${formatDateOnly(delivery?.created_date)}</td>
        <td style="border:1px solid #ccc; padding:2px 8px;">${formatDateOnly(delivery?.deliver_date)}</td>`;
                    tbody.appendChild(row);
                });
            }
        }
    </script>

    <!-- ====== NOTES (unchanged) ====== -->
    <script>
        function escapeHtml(str) {
            return String(str).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#39;');
        }

        function notify(msg, type = 'info') {
            console[type === 'error' ? 'error' : 'log'](msg);
            const banner = document.getElementById('notes-msg');
            if (banner) {
                banner.textContent = msg;
                banner.style.color = type === 'error' ? '#d10000' : '#0a7a0a';
                banner.style.marginTop = '8px';
            }
        }

        function setSavingState(isSaving) {
            const btn = document.getElementById('save-patient-swo');
            if (!btn) return;
            btn.disabled = isSaving;
            btn.dataset._origText = btn.dataset._origText || btn.textContent;
            btn.textContent = isSaving ? 'Saving…' : btn.dataset._origText;
        }

        function prependNoteRow(note) {
            const tbody = document.querySelector('#list-of-notes tbody');
            if (!tbody) return;
            const placeholders = Array.from(tbody.querySelectorAll('tr'));
            if (placeholders.length === 1) {
                const onlyCell = placeholders[0].querySelector('td');
                if (onlyCell && onlyCell.colSpan === 3) tbody.innerHTML = '';
            }
            let createdDate = note?.created_date || '';
            let displayDate = createdDate;
            try {
                if (createdDate) {
                    const d = new Date(createdDate.replace(' ', 'T'));
                    displayDate = isNaN(d.getTime()) ? createdDate : d.toLocaleString();
                } else {
                    displayDate = new Date().toLocaleString();
                }
            } catch (_) {}
            const tr = document.createElement('tr');
            tr.innerHTML = `
    <td style="border:1px solid #ccc; padding:5px 8px;"><?= $_SESSION['username']?></td>
    <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(note?.note ?? '')}</td>
    <td style="border:1px solid #ccc; padding:5px 8px; white-space:nowrap;">${escapeHtml(displayDate)}</td>`;
            tbody.firstChild ? tbody.insertBefore(tr, tbody.firstChild) : tbody.appendChild(tr);
        }
        async function saveDelivery() {
            const barcodeEl = document.getElementById('barcode');
            const notesEl = document.getElementById('notes');
            const barcode = (barcodeEl?.value || '').trim();
            const notes = (notesEl?.value || '').trim();
            if (!barcode) {
                notify('Please scan or enter a barcode first.', 'error');
                barcodeEl?.focus();
                return;
            }
            if (!notes) {
                notify('Please enter a note.', 'error');
                notesEl?.focus();
                return;
            }
            setSavingState(true);
            try {
                const endpoint = '../modules/inventory/addInvBarcodeNotes.php';
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json'
                    },
                    body: new URLSearchParams({
                        barcode,
                        notes
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data?.success) throw new Error(data?.message || 'Failed to save note.');
                prependNoteRow({
                    id: data.data?.id,
                    barcode,
                    note: notes,
                    created_by: data.data?.created_by,
                    created_date: data.data?.created_date
                });
                notesEl.value = '';
                if (typeof closeModal === 'function') closeModal('add-notes-modal');
                notify('Note added successfully.');
            } catch (err) {
                notify(err.message || 'Something went wrong while saving the note.', 'error');
            } finally {
                setSavingState(false);
            }
        }
        async function reloadNotesForBarcode(explicitBarcode) {
            const barcodeEl = document.getElementById('barcode');
            const barcode = (explicitBarcode ?? barcodeEl?.value ?? '').trim();
            const tbody = document.querySelector('#list-of-notes tbody');
            if (!tbody) return;
            tbody.innerHTML = `<tr><td colspan="3" style="border:1px solid #ccc; padding:5px 8px; text-align:center;">Loading…</td></tr>`;
            if (!barcode) {
                tbody.innerHTML = `<tr><td colspan="3" style="border:1px solid #ccc; padding:5px 8px; text-align:center;">Scan/enter a barcode to see notes.</td></tr>`;
                return;
            }
            try {
                const res = await fetch(`../modules/inventory/getInvBarcodeNotes.php?barcode=${encodeURIComponent(barcode)}&limit=200`);
                const data = await res.json();
                if (!res.ok || !data?.success) throw new Error(data?.message || 'Failed to load notes.');
                const rows = data.data || [];
                if (!rows.length) {
                    tbody.innerHTML = `<tr><td colspan="3" style="border:1px solid #ccc; padding:5px 8px; text-align:center;">No notes found.</td></tr>`;
                    return;
                }
                const fmtDate = (s) => {
                    if (!s) return '';
                    const d = new Date(s.replace(' ', 'T'));
                    return isNaN(d.getTime()) ? s : d.toLocaleString();
                };
                tbody.innerHTML = rows.map(r => `
      <tr>
        <td style="border:1px solid #ccc; padding:5px 8px;">${r.creator_username}</td>
        <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(r.note)}</td>
        <td style="border:1px solid #ccc; padding:5px 8px; white-space:nowrap;">${fmtDate(r.created_date)}</td>
      </tr>`).join('');
            } catch (err) {
                tbody.innerHTML = `<tr><td colspan="3" style="border:1px solid #ccc; padding:5px 8px; color:#d10000; text-align:center;">${err.message || 'Error loading notes.'}</td></tr>`;
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            const barcodeEl = document.getElementById('barcode');
            if (barcodeEl) {
                barcodeEl.addEventListener('change', () => reloadNotesForBarcode());
                barcodeEl.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') reloadNotesForBarcode();
                });
            }
            reloadNotesForBarcode();
        });

        function openAddNotesModal() {
            document.getElementById('add-notes-modal').style.display = 'block';
            document.getElementById('notes').value = '';
        }
        const fmtDate = (s) => {
            if (!s) return '';
            const d = new Date(s.replace(' ', 'T'));
            return isNaN(d.getTime()) ? s : d.toLocaleString();
        };
    </script>

    <!-- ====== PRODUCT ORDERS TABLE (SERVER PAGINATION) ====== -->
    <script>
        let currentBarcode = '';
        let pageState = {
            page: 1,
            per_page: 5,
            total_pages: 1
        };

        function escapeHtml(v) {
            return String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
        }

        function fmt(dt) {
            if (!dt) return '';
            return String(dt).replace('T', ' ').substring(0, 19);
        }

        async function loadProductOrders(page = 1) {
            const tbody = document.querySelector('#list-of-product-items tbody');
            if (!currentBarcode) {
                tbody.innerHTML = `
      <tr>
        <td colspan="12" style="border:1px solid #ccc; padding:10px 8px; text-align:center; font-size:1.25rem;">
          Please Input Barcode
        </td>
      </tr>`;
                renderPagination(1, 1, 0);
                return;
            }

            try {
                const params = new URLSearchParams({
                    barcode: currentBarcode,
                    page: String(page),
                    per_page: '5'
                });
                const res = await fetch('../modules/inventory/getProductOrderInBarcode.php?' + params.toString(), {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (!data.success) {
                    tbody.innerHTML = `<tr><td colspan="12" style="padding:10px 8px; text-align:center;">${escapeHtml(data.error || 'Failed to load records.')}</td></tr>`;
                    renderPagination(1, 1, 0);
                    return;
                }
                const list = data.data || [];
                if (!list.length) {
                    tbody.innerHTML = `
        <tr>
          <td colspan="12" style="padding:10px 8px; text-align:center;">
            No items found for barcode <b>${escapeHtml(currentBarcode)}</b>.
          </td>
        </tr>`;
                } else {
                    tbody.innerHTML = list.map(item => `
        <tr data-id="${Number(item.id)}" data-pbarcode="${escapeHtml(item.product_barcode)}">
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.product_barcode)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.code)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.description)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px; text-align:right;">${Number(item.qty ?? 0)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${fmtDate(item.date_encode)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.date_delivered ?? '')}</td>
          <td style="border:1px solid #ccc; padding:5px 8px; text-align:center; white-space:nowrap;">
            <button class="btn-icon"
              title="Edit"
              data-id="${Number(item.id)}"
              data-product_barcode="${encodeURIComponent(item.product_barcode ?? '')}"
              data-code="${encodeURIComponent(item.code ?? '')}"
              data-description="${encodeURIComponent(item.description ?? '')}"
              data-qty="${Number(item.qty ?? 0)}"
              data-date_encode="${encodeURIComponent(item.date_encode ?? '')}"
              data-date_delivered="${encodeURIComponent(item.date_delivered ?? '')}"
              onclick="onEditOrder(this)">
              <i class="fa-solid fa-pen-to-square"></i>
            </button>
            <button class="btn-icon"
              title="Delete"
              data-id="${Number(item.id)}"
              onclick="onDeleteOrder(this)">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </td>
        </tr>`).join('');
                }
                pageState = data.pagination || {
                    page: 1,
                    per_page: 5,
                    total_pages: 1
                };
                renderPagination(pageState.page, pageState.total_pages, pageState.total || list.length);
            } catch (e) {
                console.error(e);
                tbody.innerHTML = `<tr><td colspan="12" style="padding:10px 8px; text-align:center;">Network error.</td></tr>`;
                renderPagination(1, 1, 0);
            }
        }

        function renderPagination(page, totalPages, total) {
            let footer = document.querySelector('.barcode-product-items-footer');
            if (!footer) {
                footer = document.createElement('div');
                footer.className = 'barcode-product-items-footer';
                document.getElementById('list-of-product-items')?.after(footer);
            }
            footer.innerHTML = `
    <div class="grid cols-3 table-footer-page" style="display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:8px; padding-top:8px;">
      <div></div>
      <div style="text-align:center;">
        <div class="paging" style="display:inline-flex; gap:6px; align-items:center;">
          <button type="button" onclick="loadProductOrders(1)" ${page <= 1 ? 'disabled' : ''} title="First">⏮</button>
          <button type="button" onclick="loadProductOrders(${page - 1})" ${page <= 1 ? 'disabled' : ''} title="Prev">◀</button>
          <button type="button" onclick="loadProductOrders(${page + 1})" ${page >= totalPages ? 'disabled' : ''} title="Next">▶</button>
          <button type="button" onclick="loadProductOrders(${totalPages})" ${page >= totalPages ? 'disabled' : ''} title="Last">⏭</button>
        </div>
      </div>
      <div style="text-align:right; white-space:nowrap;">
        page <input type="number" min="1" max="${totalPages}" value="${page}" style="width:50px; text-align:center;" onchange="loadProductOrders(this.value)">
        of ${totalPages} (total ${total ?? 0} items)
      </div>
    </div>`;
        }
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('barcode');
            if (input) {
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        currentBarcode = input.value.trim();
                        loadProductOrders(1);
                    }
                });
            }
        });
    </script>

    <!-- ====== PRODUCT SEARCH (unchanged) ====== -->
    <script>
        const CATEGORY_TO_SELECT_ID = {
            brand: 'product-brand',
            type: 'product-type'
        };

        function setOptions(selectId, list, placeholderText = '-- Select --') {
            const sel = document.getElementById(selectId);
            if (!sel) return;
            sel.innerHTML = '';
            const opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = placeholderText;
            sel.appendChild(opt0);
            (list || []).forEach(v => {
                const o = document.createElement('option');
                o.value = String(v ?? '');
                o.textContent = String(v ?? '');
                sel.appendChild(o);
            });
        }
        async function loadProductInfoCategories() {
            const categories = Object.keys(CATEGORY_TO_SELECT_ID);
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
                for (const cat of categories) {
                    const selectId = CATEGORY_TO_SELECT_ID[cat];
                    const list = Array.isArray(map[cat]) ? map[cat] : [];
                    const label = cat.replace(/_/g, ' ').toUpperCase();
                    setOptions(selectId, list, `-- Select ${label} --`);
                }
            } catch (e) {
                console.error('Network error loading categories:', e);
            }
        }
        let allProducts = [];
        let filteredProducts = [];
        let currentPage = 1;
        const productsPerPage = 10;

        async function fetchAllProducts() {
            try {
                const query = new URLSearchParams({
                    all: 'true'
                });
                const res = await fetch('../modules/inventory/getAllProduct.php?' + query.toString(), {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (!data.success) {
                    alert(data.error || 'Failed to load products.');
                    return;
                }
                allProducts = data.data || [];
                filteredProducts = [...allProducts];
                renderPaginatedProducts(1);
            } catch (err) {
                console.error('fetchAllProducts error:', err);
                alert('Network error while loading products.');
            }
        }

        function filterProducts() {
            const search = (document.getElementById('searchBar')?.value || '').trim().toUpperCase();
            const brand = (document.getElementById('product-brand')?.value || '').trim();
            const type = (document.getElementById('product-type')?.value || '').trim();
            filteredProducts = allProducts.filter(p => {
                if (brand && String(p.brand || '') !== brand) return false;
                if (type && String(p.type || '') !== type) return false;
                if (search) {
                    const vals = [p.barcode, p.code, p.description, p.brand, p.type].map(v => String(v ?? '').toUpperCase());
                    if (!vals.some(v => v.includes(search))) return false;
                }
                return true;
            });
            renderPaginatedProducts(1);
        }

        function renderPaginatedProducts(page) {
            currentPage = Number(page) || 1;
            const start = (currentPage - 1) * productsPerPage;
            const end = start + productsPerPage;
            const pageList = filteredProducts.slice(start, end);
            renderProductTable(pageList);
            renderProductPagination(currentPage, Math.max(1, Math.ceil(filteredProducts.length / productsPerPage)), filteredProducts.length);
        }

        function renderProductTable(list) {
            const tbody = document.querySelector('#list-of-products tbody');
            if (!tbody) return;
            tbody.innerHTML = '';
            if (!list.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:12px;">No products found.</td></tr>';
                return;
            }
            list.forEach(p => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
      <td style="border:1px solid #ccc; padding: 0 0.25rem ;">${escapeHtml(p.barcode)}</td>
      <td style="border:1px solid #ccc; padding:0 0.25rem;">${escapeHtml(p.code)}</td>
      <td style="border:1px solid #ccc; padding:0 0.25rem;">${escapeHtml(String(p.description || '').toUpperCase())}</td>
      <td style="border:1px solid #ccc; padding:0 0.25rem;">${escapeHtml(p.brand)}</td>
      <td style="border:1px solid #ccc; padding:0 0.25rem;">${escapeHtml(p.type)}</td>
      <td style="border:1px solid #ccc; padding:0 0.25rem; text-align:center;">
        <button
          type="button"
          class="btn-add"
          data-id="${encodeURIComponent(p.id)}"
          data-code="${encodeURIComponent(p.code || '')}"
          data-desc="${encodeURIComponent(p.description || '')}"
          data-pbarcode="${encodeURIComponent(p.barcode || '')}"
          onclick="addProductToBarcodeFromBtn(this)">
          Add
        </button>
      </td>`;
                tbody.appendChild(tr);
            });
        }

        function renderProductPagination(page, totalPages, total) {
            let footer = document.querySelector('.container-footer');
            if (!footer) {
                footer = document.createElement('div');
                footer.className = 'container-footer';
                document.getElementById('list-of-products')?.after(footer);
            }
            footer.innerHTML = `
    <div class="grid cols-3 table-footer-page" style="display:grid; grid-template-columns: 1fr auto 1fr; align-items:center; gap:8px; padding-top:8px;">
      <div class="flex-left"></div>
      <div class="flex-center" style="text-align:center;">
        <div class="paging" style="display:inline-flex; gap:6px; align-items:center;">
          <button type="button" onclick="renderPaginatedProducts(1)" ${page == 1 ? 'disabled' : ''} title="First Page">⏮</button>
          <button type="button" onclick="renderPaginatedProducts(${page - 1})" ${page == 1 ? 'disabled' : ''} title="Previous Page">◀</button>
          <button type="button" onclick="renderPaginatedProducts(${page + 1})" ${page == totalPages ? 'disabled' : ''} title="Next Page">▶</button>
          <button type="button" onclick="renderPaginatedProducts(${totalPages})" ${page == totalPages ? 'disabled' : ''} title="Last Page">⏭</button>
        </div>
      </div>
      <div class="flex-right" style="text-align:right; white-space:nowrap;">
        page <input type="number" min="1" max="${totalPages}" value="${page}" style="width:50px; text-align:center;"
          onchange="renderPaginatedProducts(this.value)">
        of ${totalPages} (total ${total} products)
      </div>
    </div>`;
        }
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('product-brand')?.addEventListener('change', filterProducts);
            document.getElementById('product-type')?.addEventListener('change', filterProducts);
            document.getElementById('searchBar')?.addEventListener('input', filterProducts);
            loadProductInfoCategories().finally(fetchAllProducts);
        });
    </script>

    <!-- ====== ADD/SCAN PRODUCT: INCREMENT OR ADD (NO QTY PROMPT) ====== -->
    <script>
        (function() {
            const parentInput = document.getElementById('barcode'); // parent barcode
            const scanInput = document.getElementById('product-barcode'); // product barcode/code input
            if (!scanInput) return;

            // Debounce repeated triggers
            let _justHandled = false;
            let _lastValue = '';

            function guard(val) {
                const v = String(val || '').trim();
                if (!v) return false;
                if (_justHandled && v === _lastValue) return false;
                _lastValue = v;
                _justHandled = true;
                setTimeout(() => {
                    _justHandled = false;
                }, 200);
                return true;
            }

            scanInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleScanOrAdd();
                }
            });
            scanInput.addEventListener('blur', handleScanOrAdd);

            async function handleScanOrAdd() {
                const parentBarcode = (parentInput?.value || '').trim();
                const typed = (scanInput?.value || '').trim();
                if (!parentBarcode) {
                    alert('Please input the parent barcode first.');
                    parentInput?.focus();
                    return;
                }
                if (!typed) return;
                if (!guard(typed)) return;

                // 1) Find product by barcode or code (local or server)
                const prod = await findProductByBarcodeOrCode(typed);
                if (!prod) {
                    openNoExistingProductModal(typed);
                    return;
                }

                // 2) If already exists in table, increment qty by 1 via update endpoint
                const existed = await incrementIfExists(prod);
                if (!existed) {
                    // 3) Otherwise add as a new row with qty=1
                    await createNewRow(prod);
                }

                // 4) Clear and refocus scanner input
                scanInput.value = '';
                setTimeout(() => {
                    scanInput.focus();
                    scanInput.select?.();
                }, 10);
            }

            async function findProductByBarcodeOrCode(value) {
                const key = String(value || '').trim().toUpperCase();
                const local = (window.allProducts || []).find(p =>
                    String(p.barcode ?? '').trim().toUpperCase() === key ||
                    String(p.code ?? '').trim().toUpperCase() === key
                );
                if (local) return local;

                try {
                    const res = await fetch('../modules/inventory/getProductByBarcode.php?barcode=' + encodeURIComponent(value), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data?.success && data.data) return data.data;
                } catch (e) {
                    console.error('lookup error', e);
                }
                return null;
            }

            function findRowByProductBarcode(pbarcode) {
                const tb = document.querySelector('#list-of-product-items tbody');
                if (!tb) return null;
                const rows = Array.from(tb.querySelectorAll('tr[data-pbarcode]'));
                return rows.find(r => String(r.dataset.pbarcode || '').trim().toUpperCase() === String(pbarcode || '').trim().toUpperCase()) || null;
            }

            async function incrementIfExists(prod) {
                const row = findRowByProductBarcode(prod.barcode);
                if (!row) return false;

                const id = row.dataset.id;
                const tds = row.querySelectorAll('td');
                const curCode = tds[1]?.textContent?.trim() ?? '';
                const curDesc = tds[2]?.textContent?.trim() ?? '';
                const curQty = Number((tds[3]?.textContent ?? '0').replace(/[^\d.-]/g, '')) || 0;
                const newQty = curQty + 1;

                try {
                    const payload = {
                        id,
                        code: curCode,
                        description: curDesc,
                        qty: newQty
                    };
                    const res = await fetch('../modules/inventory/updateProductOrder.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok || !data?.success) {
                        console.error('Increment failed:', data);
                        alert(data?.error || 'Failed to update quantity.');
                        return true; // prevent falling into "create new"
                    }
                    // Update DOM qty
                    tds[3].textContent = String(newQty);
                    return true;
                } catch (e) {
                    console.error('Increment error:', e);
                    alert('Network error updating quantity.');
                    return true; // treat as handled
                }
            }

            async function createNewRow(prod) {
                const parentBarcode = (parentInput?.value || '').trim();
                const payload = {
                    barcode: parentBarcode,
                    product_barcode: String(prod.barcode || ''),
                    code: String(prod.code || ''),
                    description: String(prod.description || ''),
                    qty: 1
                };
                try {
                    const res = await fetch('../modules/inventory/addProductToBarcode.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data?.success) {
                        console.error('Add failed:', data);
                        alert(data?.error || 'Failed to add product.');
                        return;
                    }
                    const item = data.data || payload;
                    prependOrderRow({
                        id: item.id,
                        product_barcode: item.product_barcode || payload.product_barcode,
                        code: item.code || payload.code,
                        description: item.description || payload.description,
                        qty: Number(item.qty || payload.qty || 1),
                        date_encode: item.date_encode || new Date().toISOString()
                    });
                } catch (e) {
                    console.error('Add error:', e);
                    alert('Network error adding product.');
                }
            }

            function prependOrderRow({
                id,
                product_barcode,
                code,
                description,
                qty,
                date_encode
            }) {
                const tbody = document.querySelector('#list-of-product-items tbody');
                if (!tbody) return;

                if (tbody.children.length === 1 && tbody.children[0].querySelector('[colspan]')) tbody.innerHTML = '';

                const tr = document.createElement('tr');
                tr.setAttribute('data-id', id ?? '');
                tr.setAttribute('data-pbarcode', product_barcode ?? '');
                tr.innerHTML = `
      <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(product_barcode)}</td>
      <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(code)}</td>
      <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(String(description || ''))}</td>
      <td style="border:1px solid #ccc; padding:5px 8px; text-align:right;">${Number(qty || 1)}</td>
      <td style="border:1px solid #ccc; padding:5px 8px;">${fmtDate(date_encode)}</td>
      <td style="border:1px solid #ccc; padding:5px 8px;"></td>
      <td style="border:1px solid #ccc; padding:5px 8px; text-align:center; white-space:nowrap;">
        <button class="btn-icon"
          title="Edit"
          data-id="${Number(id)}"
          data-product_barcode="${encodeURIComponent(product_barcode ?? '')}"
          data-code="${encodeURIComponent(code ?? '')}"
          data-description="${encodeURIComponent(description ?? '')}"
          data-qty="${Number(qty ?? 1)}"
          data-date_encode="${encodeURIComponent(date_encode ?? '')}"
          data-date_delivered=""
          onclick="onEditOrder(this)">
          <i class="fa-solid fa-pen-to-square"></i>
        </button>
        <button class="btn-icon"
          title="Delete"
          data-id="${Number(id)}"
          onclick="onDeleteOrder(this)">
          <i class="fa-solid fa-trash-can"></i>
        </button>
      </td>`;
                tbody.prepend(tr);
            }
        })();
    </script>

    <!-- ====== ADD VIA BUTTON (SAME LOGIC AS SCAN) ====== -->
    <script>
        function addProductToBarcodeFromBtn(btn) {
            const productId = Number(btn.dataset.id || 0);
            const code = decodeURIComponent(btn.dataset.code || '');
            const description = decodeURIComponent(btn.dataset.desc || '');
            const product_barcode = decodeURIComponent(btn.dataset.pbarcode || '');
            addProductWithIncrement({
                id: productId,
                code,
                description,
                product_barcode
            });
        }

        async function addProductWithIncrement({
            id,
            code,
            description,
            product_barcode
        }) {
            const parentEl = document.getElementById('barcode');
            const parentBarcode = parentEl ? parentEl.value.trim() : '';
            if (!parentBarcode) {
                alert('Please input a barcode first.');
                parentEl?.focus();
                return;
            }

            // If row exists, increment; else create
            const row = (function() {
                const tb = document.querySelector('#list-of-product-items tbody');
                if (!tb) return null;
                return Array.from(tb.querySelectorAll('tr[data-pbarcode]'))
                    .find(r => String(r.dataset.pbarcode || '').trim().toUpperCase() === String(product_barcode || '').trim().toUpperCase()) || null;
            })();

            if (row) {
                const idRow = row.dataset.id;
                const tds = row.querySelectorAll('td');
                const curCode = tds[1]?.textContent?.trim() ?? code;
                const curDesc = tds[2]?.textContent?.trim() ?? description;
                const curQty = Number((tds[3]?.textContent ?? '0').replace(/[^\d.-]/g, '')) || 0;
                const newQty = curQty + 1;

                try {
                    const payload = {
                        id: idRow,
                        code: curCode,
                        description: curDesc,
                        qty: newQty
                    };
                    const res = await fetch('../modules/inventory/updateProductOrder.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok || !data?.success) {
                        alert(data?.error || 'Failed to update quantity.');
                        return;
                    }
                    tds[3].textContent = String(newQty);
                } catch (e) {
                    console.error(e);
                    alert('Network error updating quantity.');
                }
                return;
            }

            try {
                const payload = {
                    barcode: parentBarcode,
                    product_barcode,
                    code,
                    description,
                    qty: 1
                };
                const res = await fetch('../modules/inventory/addProductToBarcode.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data?.success) {
                    alert(data?.error || 'Failed to add product.');
                    return;
                }
                const item = data.data || payload;
                // Reuse prepend from scan block if available
                (function prepend() {
                    const tbody = document.querySelector('#list-of-product-items tbody');
                    if (!tbody) return;
                    if (tbody.children.length === 1 && tbody.children[0].querySelector('[colspan]')) tbody.innerHTML = '';
                    const tr = document.createElement('tr');
                    tr.setAttribute('data-id', item.id ?? '');
                    tr.setAttribute('data-pbarcode', item.product_barcode ?? product_barcode);
                    tr.innerHTML = `
        <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.product_barcode ?? product_barcode)}</td>
        <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.code ?? code)}</td>
        <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.description ?? description)}</td>
        <td style="border:1px solid #ccc; padding:5px 8px; text-align:right;">${Number(item.qty ?? 1)}</td>
        <td style="border:1px solid #ccc; padding:5px 8px;">${fmtDate(item.date_encode || '')}</td>
        <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.date_delivered || '')}</td>
        <td style="border:1px solid #ccc; padding:5px 8px; text-align:center; white-space:nowrap;">
          <button class="btn-icon" title="Edit" data-id="${Number(item.id)}"
            data-product_barcode="${encodeURIComponent(item.product_barcode ?? '')}"
            data-code="${encodeURIComponent(item.code ?? '')}"
            data-description="${encodeURIComponent(item.description ?? '')}"
            data-qty="${Number(item.qty ?? 1)}"
            data-date_encode="${encodeURIComponent(item.date_encode ?? '')}"
            data-date_delivered=""
            onclick="onEditOrder(this)">
            <i class="fa-solid fa-pen-to-square"></i>
          </button>
          <button class="btn-icon" title="Delete" data-id="${Number(item.id)}" onclick="onDeleteOrder(this)">
            <i class="fa-solid fa-trash-can"></i>
          </button>
        </td>`;
                    tbody.prepend(tr);
                })();
            } catch (e) {
                console.error(e);
                alert('Network error adding product.');
            }
        }
    </script>

    <!-- ====== ADD BUTTON UNDER PRODUCT BARCODE FIELD (USES SAME LOGIC) ====== -->
    <script>
        async function addProduct() {
            const parentEl = document.getElementById('barcode');
            const prodBarEl = document.getElementById('product-barcode');
            const parentBarcode = parentEl ? parentEl.value.trim() : '';
            const productBarcode = prodBarEl ? prodBarEl.value.trim() : '';
            if (!parentBarcode) {
                alert('Please input the parent barcode first.');
                parentEl?.focus();
                return;
            }
            if (!productBarcode) {
                alert('Please input the product barcode.');
                prodBarEl?.focus();
                return;
            }

            // resolve product details
            const key = productBarcode.trim().toUpperCase();
            let product = (window.allProducts || []).find(p =>
                String((p.barcode ?? '')).trim().toUpperCase() === key ||
                String((p.code ?? '')).trim().toUpperCase() === key
            );
            if (!product) {
                try {
                    const res = await fetch('../modules/inventory/getProductByBarcode.php?barcode=' + encodeURIComponent(productBarcode), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data && data.success && data.data) product = data.data;
                } catch (e) {
                    console.error('lookup failed', e);
                }
            }
            if (!product) {
                alert('Product not found for: ' + productBarcode);
                return;
            }

            // Reuse the increment-or-add logic
            const row = (function() {
                const tb = document.querySelector('#list-of-product-items tbody');
                if (!tb) return null;
                return Array.from(tb.querySelectorAll('tr[data-pbarcode]'))
                    .find(r => String(r.dataset.pbarcode || '').trim().toUpperCase() === String(product.barcode || '').trim().toUpperCase()) || null;
            })();

            if (row) {
                const idRow = row.dataset.id;
                const tds = row.querySelectorAll('td');
                const curCode = tds[1]?.textContent?.trim() ?? (product.code || '');
                const curDesc = tds[2]?.textContent?.trim() ?? (product.description || '');
                const curQty = Number((tds[3]?.textContent ?? '0').replace(/[^\d.-]/g, '')) || 0;
                const newQty = curQty + 1;

                try {
                    const payload = {
                        id: idRow,
                        code: curCode,
                        description: curDesc,
                        qty: newQty
                    };
                    const res = await fetch('../modules/inventory/updateProductOrder.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok || !data?.success) {
                        alert(data?.error || 'Failed to update quantity.');
                        return;
                    }
                    tds[3].textContent = String(newQty);
                } catch (e) {
                    console.error(e);
                    alert('Network error updating quantity.');
                }
            } else {
                try {
                    const payload = {
                        barcode: parentBarcode,
                        product_barcode: String(product.barcode || ''),
                        code: String(product.code || ''),
                        description: String(product.description || ''),
                        qty: 1
                    };
                    const res = await fetch('../modules/inventory/addProductToBarcode.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok || !data?.success) {
                        alert(data?.error || 'Failed to add product.');
                        return;
                    }
                    const item = data.data || payload;
                    // Add new row at top
                    const tbody = document.querySelector('#list-of-product-items tbody');
                    if (tbody) {
                        if (tbody.children.length === 1 && tbody.children[0].querySelector('[colspan]')) tbody.innerHTML = '';
                        const tr = document.createElement('tr');
                        tr.setAttribute('data-id', item.id ?? '');
                        tr.setAttribute('data-pbarcode', item.product_barcode ?? product.barcode);
                        tr.innerHTML = `
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.product_barcode ?? product.barcode)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.code ?? product.code)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.description ?? product.description)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px; text-align:right;">${Number(item.qty ?? 1)}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${fmtDate(item.date_encode || '')}</td>
          <td style="border:1px solid #ccc; padding:5px 8px;">${escapeHtml(item.date_delivered || '')}</td>
          <td style="border:1px solid #ccc; padding:5px 8px; text-align:center; white-space:nowrap;">
            <button class="btn-icon" title="Edit" data-id="${Number(item.id)}"
              data-product_barcode="${encodeURIComponent(item.product_barcode ?? '')}"
              data-code="${encodeURIComponent(item.code ?? '')}"
              data-description="${encodeURIComponent(item.description ?? '')}"
              data-qty="${Number(item.qty ?? 1)}"
              data-date_encode="${encodeURIComponent(item.date_encode ?? '')}"
              data-date_delivered=""
              onclick="onEditOrder(this)">
              <i class="fa-solid fa-pen-to-square"></i>
            </button>
            <button class="btn-icon" title="Delete" data-id="${Number(item.id)}" onclick="onDeleteOrder(this)">
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </td>`;
                        tbody.prepend(tr);
                    }
                } catch (e) {
                    console.error(e);
                    alert('Network error adding product.');
                }
            }

            // clear & refocus scanner
            prodBarEl.value = '';
            setTimeout(() => {
                prodBarEl.focus();
                prodBarEl.select?.();
            }, 10);
        }
    </script>

    <!-- ====== EDIT/DELETE (unchanged) ====== -->
    <script>
        function onEditOrder(btn) {
            const id = btn.dataset.id;
            if (!id) return;
            document.getElementById('product-id').value = id;
            document.getElementById('edit-code').value = decodeURIComponent(btn.dataset.code || '');
            document.getElementById('edit-desc').value = decodeURIComponent(btn.dataset.description || '');
            document.getElementById('edit-qty').value = btn.dataset.qty || 0;
            openModal('edit-product-info-modal');
        }
        async function saveProductOrderInfo() {
            const id = document.getElementById('product-id').value;
            const code = document.getElementById('edit-code').value.trim();
            const desc = document.getElementById('edit-desc').value.trim();
            const qty = Number(document.getElementById('edit-qty').value.trim());
            if (!id) {
                alert('Missing product id');
                return;
            }
            try {
                const res = await fetch('../modules/inventory/updateProductOrder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        id,
                        code,
                        description: desc,
                        qty
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    alert(data.error || 'Failed to update product.');
                    return;
                }
                closeModal('edit-product-info-modal');
                const updated = data.data;
                const row = document.querySelector(`tr[data-id="${id}"]`);
                if (row) {
                    const tds = row.querySelectorAll('td');
                    tds[0].innerHTML = escapeHtml(updated.product_barcode ?? '');
                    tds[1].innerHTML = escapeHtml(updated.code ?? '');
                    tds[2].innerHTML = escapeHtml(updated.description ?? '');
                    tds[3].innerHTML = Number(updated.qty ?? 0);
                    tds[4].innerHTML = escapeHtml(updated.date_encode ?? '');
                    tds[5].innerHTML = escapeHtml(updated.date_delivered ?? '');
                }
            } catch (e) {
                console.error('Update error:', e);
                alert('Network error updating product.');
            }
        }

        function onDeleteOrder(btn) {
            const id = btn.dataset.id;
            if (!id) return;
            const row = btn.closest('tr');
            const prodBarcode = row ? row.querySelector('td')?.textContent : '';
            document.getElementById('delete-product-barcode').textContent = prodBarcode;
            document.getElementById('del-prod-barcode-btn').value = id;
            openModal('delete-product-item-modal');
        }
        async function confirmDelete() {
            const id = document.getElementById('del-prod-barcode-btn').value;
            if (!id) return;
            try {
                const res = await fetch('../modules/inventory/deleteProductOrder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        id
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    alert(data.error || 'Failed to delete product.');
                    return;
                }
                closeModal('delete-product-item-modal');
                const row = document.querySelector(`tr[data-id="${id}"]`);
                if (row) row.remove();
            } catch (e) {
                console.error('Delete error:', e);
                alert('Network error deleting product.');
            }
        }
    </script>
    <script>
        // If a scanned/typed product isn’t found, ask to add it.
        // Uses your existing #no-existing-product-modal markup.
        function openNoExistingProductModal(scanned) {
            const span = document.getElementById('no-existing-barcode');
            const link = document.getElementById('add-new-product');

            if (span) span.textContent = scanned;
            if (link) {
                link.href = 'add_product.php?barcode=' + encodeURIComponent(scanned);
                link.target = '_blank'; // ✅ open in new tab
            }

            // Your project already provides openModal() via script_list()
            openModal('no-existing-product-modal');
            document.getElementById('product-barcode').value = '';
        }

        // (Optional safety) If the modal markup ever isn’t present, create a minimal one on the fly.
        function ensureNoExistingModal() {
            if (document.getElementById('no-existing-product-modal')) return;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = `
      <div id="no-existing-product-modal" class="modal" style="display:none;">
        <div class="modal-content" style="width: 25rem;">
          <div class="modal-header">
            <p>NO PRODUCT EXIST</p>
            <span class="close" onclick="closeModal('no-existing-product-modal')">&times;</span>
          </div>
          <div class="modal-body">
            Do you want to add <span id="no-existing-barcode"></span>?
          </div>
          <div class="modal-footer">
            <div class="two-button">
              <button type="button" class="submit-button" onclick="closeModal('no-existing-product-modal')">CANCEL</button>
              <a id="add-new-product" href="#"><button type="button" class="submit-button">ADD</button></a>
            </div>
          </div>
        </div>
      </div>`;
            document.body.appendChild(wrapper.firstElementChild);
        }

        // Call this once on load (harmless if your modal already exists)
        document.addEventListener('DOMContentLoaded', ensureNoExistingModal);
    </script>

</body>

</html>