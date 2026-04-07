<?php

$parent = '../'; // Adjust the path as needed

$delivered_by = ['', 'LF', 'RD', 'SK', 'WL'];
$deliver_truck = ['', 'ASTRO', 'FORD', 'HONDA', 'WALK IN'];

require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
require_login();

// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

$error = $success = [];
if (isset($_GET['error']) and isset($_GET['code'])) {
    if ($_GET['error'] == 'duplicate') {
        $code = $_GET['code'];
        array_push($error, "Procedure Code <strong>$code</strong> is already used!");
    }
}
$hashed = password_hash('admin@dm3system.com_delivery_posting', PASSWORD_DEFAULT);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?= link_list() ?>
    <title>DELIVERY LIST</title>
    <Style>
        .alert {
            padding: 20px;
            background-color: #f44336;
            color: white;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .closebtn {
            margin-left: 15px;
            color: white;
            font-weight: bold;
            float: right;
            font-size: 22px;
            line-height: 20px;
            cursor: pointer;
            transition: 0.3s;
        }

        .closebtn:hover {
            color: black;
        }
    </Style>
    <style>
        .cols {
            grid-template-columns: 8rem auto;
        }

        #upload-delivery-barcode,
        #new-delivery-barcode,
        #view-delivery-barcode {
            display: none;
        }

        .submit-button {
            width: 7rem;
        }
    </style>
    <style>
        input[type="date"] {
            padding: 0.25rem;
            margin-top: 0.25rem;
            margin-bottom: 0.5rem;
            width: 8rem;
        }
    </style>
    <style>
        button {
            cursor: pointer;
            padding: 0.25rem 0.5rem;
            font-size: 0.9rem;
        }
    </style>
    <style>
        .delivery-filter {
            display: grid;
            grid-template-columns: 13.3% 13.3% 31% 31% 5%;
            gap: 1%
        }

        select {
            margin: 0.25rem 0;
        }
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
                <div>
                    <div class="search-container">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" id="searchDelivery"
                            placeholder="Search for a delivery's information..." onkeyup="filterDiagnosis()">
                    </div>
                </div>
                <div class="delivery-filter" style="padding: 1rem 0;">
                    <?= select_4_sameval('route-1', 'ROUTE 1', []); ?>
                    <?= select_4_sameval('route-2', 'ROUTE 2', []); ?>
                    <div>
                        <div class="grid cols-2">
                            <?= input_4('createdFrom', 'Created Date From:', 'date', '', 'createdFrom') ?>
                            <?= input_4('createdTo', 'To:', 'date', '', 'createdTo') ?>
                        </div>
                    </div>
                    <div>
                        <div class="grid cols-2">
                            <?= input_4('deliveryFrom', 'Delivered Date From:', 'date', '', 'deliveryFrom') ?>
                            <?= input_4('deliveryTo', 'To:', 'date', '', 'deliveryTo') ?>
                        </div>
                    </div>
                    <div style="padding: 0.5rem 0 0;">
                        <button onclick="resetAllFilters()" class="button-right-1"
                            style="padding: 0.5rem 1rem; margin-top: 1.5rem;">Reset</button>
                    </div>
                </div>
                <div class="res-table">
                    <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-delivery">
                        <thead>
                            <tr>
                                <th data-column="barcode" style="border:1px solid #ccc; padding:8px;">Barcode</th>
                                <th data-column="patient_name" style="border:1px solid #ccc; padding:8px;">Patient Name
                                </th>
                                <th data-column="delivered_by" style="border:1px solid #ccc; padding:8px;">Delivered By
                                </th>
                                <th data-column="delivery_truck" style="border:1px solid #ccc; padding:8px;">Delivery
                                    Truck</th>
                                <th data-column="status" style="border:1px solid #ccc; padding:8px;">Status</th>
                                <th data-column="route" style="border:1px solid #ccc; padding:8px;">Route</th>
                                <th data-column="created_date" style="border:1px solid #ccc; padding:8px;">Created Date
                                </th>
                                <th data-column="deliver_date" style="border:1px solid #ccc; padding:8px;">Deliver Date
                                </th>
                                <?php if (canAccess(['admin', 'superadmin'])) { ?>
                                    <th style="border:1px solid #ccc; padding:8px;"></th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will load here -->
                        </tbody>
                    </table>
                </div>


                <div class="container-footer">

                </div>
            </div>
        </main>
    </div>

    <div id="delete-delivery-ticket" class="modal">
        <div class="modal-content" style="top: 5rem;width: 25rem;">
            <div class="modal-header del-header">
                <p>DELETE DELIVERY TICKET | <span id="delete_delivery_ticket"></span></p>
                <span class="close" onclick="closeModal('delete-delivery-ticket')">&times;</span>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this ticket?
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('', 'CANCEL', "closeModal('delete-delivery-ticket')") ?>
                    <?= submit_button('btn-del-delivery', 'DELETE', '', '') ?>
                </div>
            </div>
        </div>
    </div>
    <!-- LIST OF SCRIPT -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <?= script_list() ?>
    <script src="<?= $parent ?>/assets/js/others/select.js?key=<?= time(); ?>"></script>
    <script>
        const user_role = `<?= $_SESSION['role'] ?>`;
        let currentSort = {
            column: '',
            ascending: true
        };

        // Attach click listeners once DOM is ready
        document.querySelectorAll('th[data-column]').forEach(th => {
            th.addEventListener('click', () => {
                const column = th.getAttribute('data-column');
                sortTableBy(column);
                updateSortIndicators();
            });
        });

        function sortTableBy(column) {
            if (currentSort.column === column) {
                currentSort.ascending = !currentSort.ascending;
            } else {
                currentSort.column = column;
                currentSort.ascending = true;
            }

            filteredDeliveries.sort((a, b) => {
                let valA = a[column] || '';
                let valB = b[column] || '';

                if (column.includes('date')) {
                    valA = formatSortableDate(valA);
                    valB = formatSortableDate(valB);
                }

                if (!isNaN(valA) && !isNaN(valB)) {
                    valA = parseFloat(valA);
                    valB = parseFloat(valB);
                }

                if (valA < valB) return currentSort.ascending ? -1 : 1;
                if (valA > valB) return currentSort.ascending ? 1 : -1;
                return 0;
            });

            renderPaginatedDeliveries(1);
        }

        // Formats date for sorting
        function formatSortableDate(dateStr) {
            if (!dateStr) return '';
            const parts = dateStr.split('/');
            if (parts.length === 3) {
                const [day, month, year] = parts.map(p => p.padStart(2, '0'));
                return `${year}-${month}-${day}`;
            }
            return dateStr;
        }

        // Show arrow on active sorted column
        function updateSortIndicators() {
            document.querySelectorAll('th[data-column]').forEach(th => {
                th.textContent = th.textContent.replace(/[\u25B2\u25BC]/g, '').trim(); // remove any arrows
                const col = th.getAttribute('data-column');
                if (col === currentSort.column) {
                    th.textContent += currentSort.ascending ? ' ▲' : ' ▼';
                }
            });
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('searchDelivery').addEventListener('input', filterDeliveries);
            document.getElementById('route-1').addEventListener('change', filterDeliveries);
            document.getElementById('route-2').addEventListener('change', filterDeliveries);
            document.getElementById('status').addEventListener('change', filterDeliveries);
            document.getElementById('createdFrom').addEventListener('change', filterDeliveries);
            document.getElementById('createdTo').addEventListener('change', filterDeliveries);
            document.getElementById('deliveryFrom').addEventListener('change', filterDeliveries);
            document.getElementById('deliveryTo').addEventListener('change', filterDeliveries);
            fetchAllDeliveries(); // Initial fetch
        });
    </script>
    <script>
        let allDeliveries = []; // All delivery records
        let filteredDeliveries = []; // Filtered for search
        let currentPage = 1;
        const deliveriesPerPage = 10;

        function fetchAllDeliveries() {
            fetch('../modules/delivery/getListOfDelivery.php')
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'success') {
                        alert(data.message || 'Error fetching data.');
                        return;
                    }
                    allDeliveries = data.data;
                    filteredDeliveries = [...allDeliveries];
                    renderPaginatedDeliveries(1);
                })
                .catch(err => console.error('Fetch error:', err));
        }

        function filterDeliveries() {
            const search = document.getElementById("searchDelivery").value.trim().toUpperCase();
            const selectedStatus = document.getElementById("status").value.toUpperCase();
            const createdFrom = document.getElementById("createdFrom").value;
            const createdTo = document.getElementById("createdTo").value;
            const deliveryFrom = document.getElementById("deliveryFrom").value;
            const deliveryTo = document.getElementById("deliveryTo").value;
            const selectedRoute1 = document.getElementById("route-1").value.toUpperCase();
            const selectedRoute2 = document.getElementById("route-2").value.toUpperCase();

            filteredDeliveries = allDeliveries.filter(item => {
                const searchMatch = [item.barcode, item.category, item.patient_name, item.delivered_by, item.delivery_truck, item.status, item.route, item.created_date, item.deliver_date, item.r1, item.r2]
                    .some(val => String(val || '').toUpperCase().includes(search));

                const statusMatch = selectedStatus === "ALL" || (item.status || '').toUpperCase() === selectedStatus;
                const route1Match = selectedRoute1 === "ALL" || (item.r1 || '').toUpperCase() === selectedRoute1;
                const route2Match = selectedRoute2 === "ALL" || (item.r2 || '').toUpperCase() === selectedRoute2;

                let createdMatch = true;
                if (createdFrom || createdTo) {
                    const createdDate = item.created_date ? item.created_date.substring(0, 10) : '';
                    if (createdFrom && createdDate < createdFrom) createdMatch = false;
                    if (createdTo && createdDate > createdTo) createdMatch = false;
                }

                let deliveryMatch = true;
                if (deliveryFrom || deliveryTo) {
                    const deliveryDate = item.deliver_date ? item.deliver_date.substring(0, 10) : '';
                    if (deliveryFrom && deliveryDate < deliveryFrom) deliveryMatch = false;
                    if (deliveryTo && deliveryDate > deliveryTo) deliveryMatch = false;
                }

                return searchMatch && statusMatch && route1Match && route2Match && createdMatch && deliveryMatch;
            });

            renderPaginatedDeliveries(1);
        }

        function resetAllFilters() {
            document.getElementById("searchDelivery").value = '';
            document.getElementById("status").value = 'ALL';
            document.getElementById("route-1").value = 'ALL';
            document.getElementById("route-2").value = 'ALL';
            document.getElementById("createdFrom").value = '';
            document.getElementById("createdTo").value = '';
            document.getElementById("deliveryFrom").value = '';
            document.getElementById("deliveryTo").value = '';
            filterDeliveries();
        }

        function renderPaginatedDeliveries(page) {
            currentPage = page;
            const start = (page - 1) * deliveriesPerPage;
            const end = start + deliveriesPerPage;
            const pageDeliveries = filteredDeliveries.slice(start, end);

            renderDeliveryTable(pageDeliveries);
            renderDeliveryPagination(page, Math.ceil(filteredDeliveries.length / deliveriesPerPage), filteredDeliveries.length);
        }

        function renderDeliveryTable(list) {
            console.log(list);
            const tbody = document.querySelector('#list-of-delivery tbody');
            tbody.innerHTML = '';

            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No delivery records found.</td></tr>';
                return;
            }

            list.forEach(item => {
                const route = item.r1 ? `${item.r1}${item.r2 ? ' - ' + item.r2 : ''}` : '';
                tbody.innerHTML += `
            <tr>
                <td style="border:1px solid #ccc; padding:6px;" class="txt-ctr">
                    <a href="delivery_posting.php?id=<?= $hashed ?>&iid=${item.barcode}" target="blank">
                        ${item.barcode}
                    </a>
                </td>
                <td style="border:1px solid #ccc; padding:6px;">${item.patient_name || ''}</td>
                <td style="border:1px solid #ccc; padding:6px;" class="txt-ctr">${item.delivered_by || ''}</td>
                <td style="border:1px solid #ccc; padding:6px;" class="txt-ctr">${item.delivery_truck || ''}</td>
                <td style="border:1px solid #ccc; padding:6px;" class="txt-ctr">${item.status.toUpperCase() || ''}</td>
                <td style="border:1px solid #ccc; padding:6px;">${route || ''}</td>
                <td style="border:1px solid #ccc; padding:6px;" class="txt-ctr">${formatDateOnly(item.created_date) || ''}</td>
                <td style="border:1px solid #ccc; padding:6px;" class="txt-ctr"></td>
                ${(user_role === "admin" || user_role === "superadmin")
                        ? `
                        <td>
                            <i class="fa-regular fa-trash-can clr-drkred txt-ctr" onclick="deleteDeliveryTicket('${item.barcode}')"></i>
                        </td>`
                        : ""
                    }
                </tr>
        `;
            });
        }

        function renderDeliveryPagination(page, totalPages, total) {
            const footer = document.querySelector('.container-footer');
            footer.innerHTML = `
        <div class="grid cols-3 table-footer-page" style="display:flex; justify-content:space-between; align-items:center;">
            <div></div>
            <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                <button onclick="renderPaginatedDeliveries(1)" ${page == 1 ? 'disabled' : ''}>⏮</button>
                <button onclick="renderPaginatedDeliveries(${page - 1})" ${page == 1 ? 'disabled' : ''}>◀</button>
                <span>Page ${page} of ${totalPages}</span>
                <button onclick="renderPaginatedDeliveries(${page + 1})" ${page == totalPages ? 'disabled' : ''}>▶</button>
                <button onclick="renderPaginatedDeliveries(${totalPages})" ${page == totalPages ? 'disabled' : ''}>⏭</button>
            </div>
            <div>
                Total: ${total} deliveries
            </div>
        </div>
    `;
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('searchDelivery').addEventListener('input', filterDeliveries);
            fetchAllDeliveries(); // Initial fetch
        });

        /*
        async function loadBundleOptions() {
            try {
                const res = await fetch('../modules/delivery/getBundleOptions.php');
                const response = await res.json();
                if (response.success && Array.isArray(response.data)) {
                    bundleOptions = buildHierarchy(response.data);
                    populateSelect(selects[0], bundleOptions);
                } else {
                    console.error('Error:', response.message);
                }
            } catch (error) {
                console.error('Fetch error:', error);
            }
        }
            */
        function loadCategoryValues() {
            fetch('../modules/delivery/getCategoryValue.php')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const categories = data.data;
                        // Populate Status select
                        populateSelect('status', categories.status);
                    } else {
                        console.error('Error:', data.message);
                    }
                })
                .catch(error => console.error('Fetch error:', error));
        }

        function populateSelect(selectId, optionsArray) {
            const select = document.getElementById(selectId);
            if (!select) return;

            // Clear existing options
            select.innerHTML = '';

            // Add blank option as the first
            const allOption = document.createElement('option');
            allOption.value = 'ALL';
            allOption.textContent = 'ALL';
            select.appendChild(allOption);

            const pendingOption = document.createElement('option');
            pendingOption.value = 'PENDING';
            pendingOption.textContent = 'PENDING';
            select.appendChild(pendingOption);

            // Add dynamic options
            optionsArray.forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                select.appendChild(option);
            });
        }

        fetch('../modules/getAllRoute.php')
            .then(response => response.json())
            .then(data => {
                const routes = data || [];
                const route1Options = [...new Set(routes.map(route => route.r1))];
                const route2Options = [...new Set(routes.map(route => route.r2).filter(r => r))];

                populateRoute('route-1', route1Options);
                populateRoute('route-2', route2Options);

            })
            .catch(error => {
                console.error('Error fetching routes:', error);
            });

        function populateRoute(selectId, optionsArray) {
            const select = document.getElementById(selectId);
            if (!select) return;

            select.innerHTML = '';

            const allOption = document.createElement('option');
            allOption.value = 'ALL';
            allOption.textContent = 'ALL';
            select.appendChild(allOption);

            optionsArray.forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                select.appendChild(option);
            });
        }

        loadCategoryValues();
    </script>
    <!-- STATUS FILTERING -->
    <script>
        document.getElementById('status').addEventListener('change', function() {
            const selectedStatus = this.value.toLowerCase();
            const table = document.getElementById('list-of-delivery');
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const statusCell = row.cells[4]; // 5th column (index 4)
                const cellValue = statusCell.textContent.trim().toLowerCase();

                if (selectedStatus === 'all' || cellValue === selectedStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
    <script>
        function applyDateFilters() {
            const createdFrom = document.getElementById("createdFrom").value;
            const createdTo = document.getElementById("createdTo").value;
            const deliveryFrom = document.getElementById("deliveryFrom").value;
            const deliveryTo = document.getElementById("deliveryTo").value;

            filteredDeliveries = allDeliveries.filter(item => {
                let createdMatch = true;
                let deliveryMatch = true;

                if (createdFrom || createdTo) {
                    const createdDate = item.created_date ? item.created_date.substring(0, 10) : '';
                    if (createdFrom && createdDate < createdFrom) createdMatch = false;
                    if (createdTo && createdDate > createdTo) createdMatch = false;
                }

                if (deliveryFrom || deliveryTo) {
                    const deliveryDate = item.deliver_date ? item.deliver_date.substring(0, 10) : '';
                    if (deliveryFrom && deliveryDate < deliveryFrom) deliveryMatch = false;
                    if (deliveryTo && deliveryDate > deliveryTo) deliveryMatch = false;
                }

                return createdMatch && deliveryMatch;
            });

            renderPaginatedDeliveries(1);
        }
    </script>
    <script>
        function confirmDeleteDelivery(barcode, patientAcc) {
            if (!barcode) {
                alert("No barcode provided.");
                return;
            }

            try {
                const formData = new FormData();
                formData.append("barcode", barcode);

                fetch("../modules/delivery/deleteDelivery.php", {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert(result.message);
                            fetchAllDeliveries();
                            closeModal('delete-delivery-ticket')
                        } else {
                            alert("Error: " + result.message);
                        }
                    })
                    .catch(error => {
                        console.error("Request failed:", error);
                        alert("Something went wrong while deleting the delivery.");
                    });

            } catch (error) {
                console.error("Request failed:", error);
                alert("Something went wrong while deleting the delivery.");
            }
        }

        function deleteDeliveryTicket(barcode, patientAcc) {
            const delTicketHeader = get('#delete_delivery_ticket');
            const confirmDeleteLabel = get('#confirm-delete-delivery'); // ✅ renamed variable

            delTicketHeader.innerText = barcode;

            openModal('delete-delivery-ticket');

            const btnDelDelivery = get('#btn-del-delivery');
            btnDelDelivery.onclick = function() {
                confirmDeleteDelivery(barcode, patientAcc); // ✅ now correctly calls the function
            }
        }
    </script>
</body>

</html>