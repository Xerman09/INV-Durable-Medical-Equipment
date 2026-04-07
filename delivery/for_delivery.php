<?php
$parent = '../'; // Adjust the path as needed

require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

$error = $success = [];
if (isset($_GET['error']) && isset($_GET['code'])) {
    if ($_GET['error'] === 'duplicate') {
        $code = $_GET['code'];
        array_push($error, "Procedure Code <strong>$code</strong> is already used!");
    }
}
$hashed = password_hash('admin@dm3system.com_delivery_posting', PASSWORD_DEFAULT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <?= link_list() ?>
    <title>DELIVERY LIST</title>

    <style>
        .alert{padding:20px;background:#f44336;color:#fff;font-size:1rem;margin-bottom:1rem}
        .closebtn{margin-left:15px;color:#fff;font-weight:700;float:right;font-size:22px;line-height:20px;cursor:pointer;transition:.3s}
        .closebtn:hover{color:#000}
        .cols{grid-template-columns:8rem auto}
        #upload-delivery-barcode,#new-delivery-barcode,#view-delivery-barcode{display:none}
        .submit-button{width:7rem}
        input[type="date"]{padding:.25rem;margin-top:.25rem;margin-bottom:.5rem;width:8rem}
        button{cursor:pointer;padding:.25rem .5rem;font-size:.9rem}
        .delivery-filter{display:grid;grid-template-columns:13.3% 13.3% 31% 31% 5%;gap:1%}
        select{margin:.25rem 0}
        .table-1 th, .table-1 td { border:1px solid #ccc; padding:8px; }
        .txt-ctr { text-align:center; }
        .table-footer-page button[disabled]{opacity:.4;cursor:not-allowed}
        .checkbox-cell { width: 40px; text-align: center; }
        .barcode-link { font-weight: 600; text-decoration: none; }
        .barcode-link:hover { text-decoration: underline; }

        /* Rider action bar */
        .rider-bar {
            display:flex; gap:8px; align-items:center; margin: 12px 0 4px;
            padding: 8px; background:#f7f7f7; border:1px solid #e5e5e5; border-radius:6px;
        }
        .rider-bar .grow { flex: 1 1 auto; }
        .rider-bar select { min-width: 260px; }
        .btn-primary {
            padding: .5rem .9rem; border-radius:6px; border:1px solid #1677ff;
            background:#1677ff; color:#fff; font-weight:600;
        }
        .btn-primary:disabled { opacity:.6; cursor:not-allowed; }
    </style>
</head>
<body>
<div class="dashboard-container" id="dashboardContainer">
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?= sidebar('delivery', 'delivery-list') ?>
    <?= navbar() ?>

    <main class="main-content">
        <div class="page-header">
            <?php !empty($error) && array_map('alert_error', $error); ?>
            <h1 class="page-title">DELIVERY LIST</h1>
        </div>

        <div>
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-input" id="searchDelivery"
                       placeholder="Search (barcode, name, address, route)..." />
            </div>

            <!-- Rider action bar -->
            <div class="rider-bar">
                <div class="grow">
                    <label for="riderSelect" style="font-weight:600; margin-right:.5rem;">Assign Rider:</label>
                    <select id="riderSelect">
                        <option value="">-- Select a rider --</option>
                    </select>
                </div>
                <button id="btnConfirmDelivery" class="btn-primary" disabled>CONFIRM DELIVERY</button>
            </div>

            <!-- Filters -->
            <div class="delivery-filter" style="padding: 1rem 0;">
                <?= select_4_sameval('route-1', 'ROUTE 1', []); ?>
                <?= select_4_sameval('route-2', 'ROUTE 2', []); ?>

                <div>
                    <div class="grid cols-2">
                        <?= input_4('createdFrom', 'Created Date From:', 'date', '', 'createdFrom') ?>
                        <?= input_4('createdTo', 'To:', 'date', '', 'createdTo') ?>
                    </div>
                </div>

                <div></div> <!-- spacer for grid balance -->

                <div style="padding: 0.5rem 0 0;">
                    <button onclick="resetAllFilters()" class="button-right-1"
                            style="padding: 0.5rem 1rem; margin-top: 1.5rem;">Reset</button>
                </div>
            </div>

            <!-- Table -->
            <div class="res-table">
                <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-delivery">
                    <thead>
                    <tr>
                        <th class="checkbox-cell">
                            <input type="checkbox" id="selectAll" />
                        </th>
                        <th data-column="barcode">Barcode</th>
                        <th data-column="patient_name">Patient Name</th>
                        <th data-column="patient_address">Patient Address</th>
                        <th data-column="route">Route</th>
                        <th data-column="created_date">Creation Date</th>
                        <?php if (canAccess(['admin', 'superadmin'])) { ?>
                            <th class="txt-ctr">Action</th>
                        <?php } ?>
                    </tr>
                    </thead>
                    <tbody><!-- rows --></tbody>
                </table>
            </div>

            <div class="container-footer"></div>
        </div>
    </main>
</div>

<!-- Delete modal -->
<div id="delete-delivery-ticket" class="modal">
    <div class="modal-content" style="top:5rem;width:25rem;">
        <div class="modal-header del-header">
            <p>DELETE DELIVERY TICKET | <span id="delete_delivery_ticket"></span></p>
            <span class="close" onclick="closeModal('delete-delivery-ticket')">&times;</span>
        </div>
        <div class="modal-body">Are you sure you want to delete this ticket?</div>
        <div class="modal-footer">
            <div class="two-button">
                <?= submit_button('', 'CANCEL', "closeModal('delete-delivery-ticket')") ?>
                <?= submit_button('btn-del-delivery', 'DELETE', '', '') ?>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?= script_list() ?>
<script src="<?= $parent ?>/assets/js/others/select.js?key=<?= time(); ?>"></script>

<script>
    const user_role = `<?= $_SESSION['role'] ?>`;

    // --- State ---
    let allDeliveries = [];
    let filteredDeliveries = [];
    let currentPage = 1;
    const deliveriesPerPage = 10;

    // Riders cache
    let riders = [];

    // --- Sorting ---
    let currentSort = { column: '', ascending: true };

    function formatDateOnly(d) {
        if (!d) return '';
        if (/^\d{4}-\d{2}-\d{2}/.test(d)) return d.substring(0, 10);
        if (/^\d{2}\/\d{2}\/\d{4}$/.test(d)) {
            const [dd, mm, yyyy] = d.split('/');
            return `${yyyy}-${mm}-${dd}`;
        }
        const dt = new Date(d);
        if (!isNaN(dt.getTime())) {
            const y = dt.getFullYear();
            const m = String(dt.getMonth()+1).padStart(2,'0');
            const day = String(dt.getDate()).padStart(2,'0');
            return `${y}-${m}-${day}`;
        }
        return d;
    }

    function safeJoin(parts, sep = ', ') { return parts.filter(Boolean).join(sep); }

    function extractPatientName(item) {
        return item.patient_name || item.name || item.patient || '';
    }

    function extractPatientAddress(item) {
        return item.patient_address || item.address || safeJoin([item.street, item.brgy, item.city, item.province]) || '';
    }

    function extractRoute(item) {
        const r1 = item.r1 || item.route1 || item.route_1 || item.route || '';
        const r2 = item.r2 || item.route2 || item.route_2 || '';
        return r1 ? (r2 ? `${r1} - ${r2}` : r1) : (r2 || '');
    }

    function extractCreatedDate(item) {
        return formatDateOnly(item.created_date || item.creation_date || item.created_at || item.date || '');
    }

    // --- Fetch + initial wiring ---
    document.addEventListener('DOMContentLoaded', () => {
        // Click-to-sort
        document.querySelectorAll('#list-of-delivery thead th[data-column]').forEach(th => {
            th.addEventListener('click', () => {
                const column = th.getAttribute('data-column');
                sortTableBy(column);
                updateSortIndicators();
            });
        });

        // Select All
        document.getElementById('selectAll').addEventListener('change', (e) => {
            const checked = e.target.checked;
            document.querySelectorAll('.row-check').forEach(cb => cb.checked = checked);
            updateConfirmBtnState();
        });

        // Watch per-row checkbox changes to toggle button state
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('row-check')) updateConfirmBtnState();
        });

        // Filters
        document.getElementById('searchDelivery').addEventListener('input', filterDeliveries);
        const r1 = document.getElementById('route-1');
        const r2 = document.getElementById('route-2');
        const createdFrom = document.getElementById('createdFrom');
        const createdTo = document.getElementById('createdTo');
        [r1, r2, createdFrom, createdTo].forEach(el => el && el.addEventListener('change', filterDeliveries));

        // Rider select change
        document.getElementById('riderSelect').addEventListener('change', updateConfirmBtnState);
        // Confirm button
        document.getElementById('btnConfirmDelivery').addEventListener('click', handleConfirmDelivery);

        // Load selects (routes & riders)
        loadRoutes();
        loadRiders();

        // Fetch data
        fetchAllDeliveries();
    });

    function loadRiders() {
        fetch('../modules/delivery/getAllRider.php')
            .then(r => r.json())
            .then(data => {
                if (data.status !== 'success') throw new Error(data.message || 'Failed to load riders');
                riders = Array.isArray(data.data) ? data.data : [];
                const sel = document.getElementById('riderSelect');
                // preserve first placeholder option
                riders.forEach(r => {
                    const name = [r.last_name, r.first_name, r.middle_name].filter(Boolean).join(', ');
                    const label = name || r.username || r.email || `Rider #${r.id}`;
                    const opt = document.createElement('option');
                    opt.value = r.id;
                    opt.textContent = label;
                    sel.appendChild(opt);
                });
                updateConfirmBtnState();
            })
            .catch(err => {
                console.error(err);
                alert('Could not load riders.');
            });
    }

    function getSelectedBarcodes() {
        return Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.dataset.barcode);
    }

    function updateConfirmBtnState() {
        const btn = document.getElementById('btnConfirmDelivery');
        const riderId = document.getElementById('riderSelect').value;
        const hasRows = getSelectedBarcodes().length > 0;
        btn.disabled = !(riderId && hasRows);
    }

    function handleConfirmDelivery() {
        const riderId = document.getElementById('riderSelect').value;
        const barcodes = getSelectedBarcodes();

        if (!riderId) { alert('Please select a rider.'); return; }
        if (!barcodes.length) { alert('Please select at least one item.'); return; }

        if (!confirm(`Assign ${barcodes.length} selected item(s) to this rider?`)) return;

        fetch('../modules/delivery/confirmDelivery.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ rider_id: riderId, barcodes })
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message || 'Delivery confirmed.');
                // clear selections
                document.getElementById('selectAll').checked = false;
                document.querySelectorAll('.row-check').forEach(cb => cb.checked = false);
                updateConfirmBtnState();
                // refresh data
                fetchAllDeliveries();
            } else {
                alert(res.message || 'Failed to confirm delivery.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Server error confirming delivery.');
        });
    }

    function fetchAllDeliveries() {
        fetch('../modules/delivery/getListForDelivery.php')
            .then(res => res.json())
            .then(data => {
                if (data.status !== 'success') {
                    alert(data.message || 'Error fetching data.');
                    return;
                }
                allDeliveries = Array.isArray(data.data) ? data.data : [];
                filteredDeliveries = [...allDeliveries];
                renderPaginatedDeliveries(1);
            })
            .catch(err => console.error('Fetch error:', err));
    }

    // --- Filters ---
    function filterDeliveries() {
        const q = document.getElementById('searchDelivery').value.trim().toUpperCase();
        const selectedRoute1 = (document.getElementById('route-1')?.value || '').toUpperCase();
        const selectedRoute2 = (document.getElementById('route-2')?.value || '').toUpperCase();
        const createdFrom = document.getElementById('createdFrom')?.value || '';
        const createdTo = document.getElementById('createdTo')?.value || '';

        filteredDeliveries = allDeliveries.filter(item => {
            const name = (extractPatientName(item) || '').toUpperCase();
            const addr = (extractPatientAddress(item) || '').toUpperCase();
            const barcode = String(item.barcode ?? '').toUpperCase();
            const route = (extractRoute(item) || '').toUpperCase();

            const searchMatch = !q || [barcode, name, addr, route].some(v => v.includes(q));

            const r1 = (item.r1 || item.route1 || item.route_1 || item.route || '').toUpperCase();
            const r2 = (item.r2 || item.route2 || item.route_2 || '').toUpperCase();
            const route1Match = !selectedRoute1 || selectedRoute1 === 'ALL' || r1 === selectedRoute1;
            const route2Match = !selectedRoute2 || selectedRoute2 === 'ALL' || r2 === selectedRoute2;

            let createdMatch = true;
            if (createdFrom || createdTo) {
                const cDate = extractCreatedDate(item);
                if (createdFrom && cDate && cDate < createdFrom) createdMatch = false;
                if (createdTo && cDate && cDate > createdTo) createdMatch = false;
            }

            return searchMatch && route1Match && route2Match && createdMatch;
        });

        renderPaginatedDeliveries(1);
    }

    function resetAllFilters() {
        document.getElementById('searchDelivery').value = '';
        const ids = ['route-1','route-2','createdFrom','createdTo'];
        ids.forEach(id => { const el = document.getElementById(id); if (el) el.value = (id.includes('route') ? 'ALL' : ''); });
        filterDeliveries();
    }

    // --- Sorting ---
    function sortTableBy(column) {
        if (currentSort.column === column) {
            currentSort.ascending = !currentSort.ascending;
        } else {
            currentSort.column = column;
            currentSort.ascending = true;
        }

        filteredDeliveries.sort((a, b) => {
            let valA = '';
            let valB = '';
            switch (column) {
                case 'barcode':
                    valA = String(a.barcode ?? '');
                    valB = String(b.barcode ?? '');
                    break;
                case 'patient_name':
                    valA = extractPatientName(a);
                    valB = extractPatientName(b);
                    break;
                case 'patient_address':
                    valA = extractPatientAddress(a);
                    valB = extractPatientAddress(b);
                    break;
                case 'route':
                    valA = extractRoute(a);
                    valB = extractRoute(b);
                    break;
                case 'created_date':
                    valA = extractCreatedDate(a);
                    valB = extractCreatedDate(b);
                    break;
                default:
                    valA = '';
                    valB = '';
            }

            if (column !== 'created_date') {
                valA = (valA || '').toString().toUpperCase();
                valB = (valB || '').toString().toUpperCase();
            }

            if (valA < valB) return currentSort.ascending ? -1 : 1;
            if (valA > valB) return currentSort.ascending ? 1 : -1;
            return 0;
        });

        renderPaginatedDeliveries(1);
    }

    function updateSortIndicators() {
        document.querySelectorAll('#list-of-delivery thead th[data-column]').forEach(th => {
            th.textContent = th.textContent.replace(/[\u25B2\u25BC]/g,'').trim();
            const col = th.getAttribute('data-column');
            if (col === currentSort.column) {
                th.textContent += currentSort.ascending ? ' ▲' : ' ▼';
            }
        });
    }

    // --- Rendering ---
    function renderPaginatedDeliveries(page) {
        currentPage = page;
        const totalPages = Math.max(1, Math.ceil(filteredDeliveries.length / deliveriesPerPage));
        const start = (page - 1) * deliveriesPerPage;
        const end = start + deliveriesPerPage;
        renderDeliveryTable(filteredDeliveries.slice(start, end));
        renderDeliveryPagination(page, totalPages, filteredDeliveries.length);
    }

    function renderDeliveryTable(list) {
        const tbody = document.querySelector('#list-of-delivery tbody');
        tbody.innerHTML = '';

        if (!list.length) {
            const colspan = <?= canAccess(['admin','superadmin']) ? 7 : 6 ?>;
            tbody.innerHTML = `<tr><td colspan="${colspan}" class="txt-ctr">No delivery records found.</td></tr>`;
            return;
        }

        list.forEach(item => {
            const barcode = item.barcode ?? '';
            const name = extractPatientName(item);
            const addr = extractPatientAddress(item);
            const route = extractRoute(item);
            const created = extractCreatedDate(item);

            const actionCell = (user_role === 'admin' || user_role === 'superadmin')
                ? `<td class="txt-ctr">
                        <i class="fa-regular fa-trash-can clr-drkred"
                           title="Delete"
                           onclick="deleteDeliveryTicket('${barcode}')"></i>
                   </td>`
                : '';

            const row = `
                <tr>
                    <td class="checkbox-cell">
                        <input type="checkbox" class="row-check" data-barcode="${barcode}" />
                    </td>
                    <td class="txt-ctr">
                        <a class="barcode-link" href="delivery_posting.php?id=<?= $hashed ?>&iid=${barcode}" target="_blank">
                            ${barcode}
                        </a>
                    </td>
                    <td>${name}</td>
                    <td>${addr}</td>
                    <td>${route}</td>
                    <td class="txt-ctr">${created}</td>
                    ${actionCell}
                </tr>
            `;
            tbody.insertAdjacentHTML('beforeend', row);
        });
    }

    function renderDeliveryPagination(page, totalPages, total) {
        const footer = document.querySelector('.container-footer');
        footer.innerHTML = `
            <div class="grid cols-3 table-footer-page" style="display:flex; justify-content:space-between; align-items:center;">
                <div></div>
                <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                    <button onclick="renderPaginatedDeliveries(1)" ${page === 1 ? 'disabled' : ''}>⏮</button>
                    <button onclick="renderPaginatedDeliveries(${page - 1})" ${page === 1 ? 'disabled' : ''}>◀</button>
                    <span>Page ${page} of ${totalPages}</span>
                    <button onclick="renderPaginatedDeliveries(${page + 1})" ${page === totalPages ? 'disabled' : ''}>▶</button>
                    <button onclick="renderPaginatedDeliveries(${totalPages})" ${page === totalPages ? 'disabled' : ''}>⏭</button>
                </div>
                <div>Total: ${total} deliveries</div>
            </div>
        `;
    }

    // --- Routes select population ---
    function loadRoutes() {
        fetch('../modules/getAllRoute.php')
            .then(r => r.json())
            .then(data => {
                const routes = Array.isArray(data) ? data : [];
                const route1Options = [...new Set(routes.map(route => route.r1).filter(Boolean))];
                const route2Options = [...new Set(routes.map(route => route.r2).filter(Boolean))];

                populateRoute('route-1', route1Options);
                populateRoute('route-2', route2Options);
            })
            .catch(err => console.error('Error fetching routes:', err));
    }

    function populateRoute(selectId, optionsArray) {
        const select = document.getElementById(selectId);
        if (!select) return;
        select.innerHTML = '';
        const allOption = document.createElement('option');
        allOption.value = 'ALL';
        allOption.textContent = 'ALL';
        select.appendChild(allOption);
        optionsArray.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            select.appendChild(opt);
        });
    }

    // Kept for compatibility; safe no-op if your endpoint is not needed here.
    function loadCategoryValues() {
        fetch('../modules/delivery/getCategoryValue.php')
            .then(r => r.json())
            .then(() => {})
            .catch(() => {});
    }

    // --- Delete flow ---
    function confirmDeleteDelivery(barcode) {
        if (!barcode) { alert("No barcode provided."); return; }
        const formData = new FormData();
        formData.append("barcode", barcode);

        fetch("../modules/delivery/deleteDelivery.php", { method: "POST", body: formData })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    alert(result.message || 'Deleted');
                    fetchAllDeliveries();
                    closeModal('delete-delivery-ticket');
                } else {
                    alert("Error: " + (result.message || 'Unable to delete'));
                }
            })
            .catch(error => {
                console.error("Request failed:", error);
                alert("Something went wrong while deleting the delivery.");
            });
    }

    function deleteDeliveryTicket(barcode) {
        document.getElementById('delete_delivery_ticket').innerText = barcode;
        openModal('delete-delivery-ticket');
        const btnDelDelivery = document.getElementById('btn-del-delivery');
        btnDelDelivery.onclick = function() { confirmDeleteDelivery(barcode); };
    }
</script>
</body>
</html>
