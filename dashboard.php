<?php
header('location: INV/dashboard.php');
require_once __DIR__ . '/modules/auth.php';
include __DIR__ . '/modules/function.php';

$parent = './'; // Adjust the path as needed
// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

require_login();
$hashed_barcode = password_hash('admin@dm3system.com_delivery_posting', PASSWORD_DEFAULT);
$hashed_swo = password_hash('admin@dm3syste.com_swo_posting', PASSWORD_DEFAULT);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?= link_list() ?>
    <link href="<?= $parent ?>assets/css/dashboard.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <title>DM3 DASHBOARD</title>
    <style>
        .dashboard-filter {
            display: grid;
            grid-template-columns: 28% 28% 28% 16%;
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
                <h1 class="page-title">WELCOME BACK! <?= $_SESSION['username'] ?></h1>
            </div>
            <div class="main-dashboard">
                <div class="dash-row-1">
                    <div>
                        <div class="dashboard-card announcement-card">
                            <div class="announcement">
                                <div class="title">ANNOUNCEMENT</div>
                                <div id="announcementContainer">
                                </div>
                            </div>
                        </div>
                    </div>
                    <style>

                    </style>
                    <div class="stats-1">
                        <div class="dashboard-card child">
                            <div class="stats-content">
                                <div class="number" id="patientsCount">

                                </div>
                                <div class="title">
                                    TOTAL PATIENT
                                </div>
                            </div>
                        </div>
                        <div class="dashboard-card child">
                            <div class="stats-content">
                                <div class="number" id="doctorsCount">
                                </div>
                                <div class="title">
                                    TOTAL DOCTORS
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid cols-2">
                    <div class="delivery">
                        <div class="dashboard-card">
                            <div class="grid cols-p8-p2 title ">
                                <div>PENDING DELIVERY</div>
                                <span class="flex-right clr-drkred" id="pendingDeliveryCount"></span></p>
                            </div>
                            <div class="grid dashboard-filter">
                                <p>CREATION DATE:</p>
                                <?= input_no_label('delivery-to', '', 'date', '', 'delivery-to'); ?>
                                <?= input_no_label('delivery-from', '', 'date', '', 'delivery-from'); ?>
                                <div class="input-container">
                                    <button type="button" id="resetFilter" class="submit-button" style="width: auto;"><i
                                            class="fa-solid fa-rotate-right"></i></button>
                                </div>
                            </div>
                            <div class="h-min-13rem">
                                <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                    id="pendingDeliveryTable" border="1" cellspacing="0" cellpadding="5"
                                    style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>Barcode</th>
                                            <th>Patient Name</th>
                                            <th>Created Date</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <div id="pendingDeliveryPagination" style="margin-top:10px; text-align:center;">
                            </div>
                        </div>
                        <div class="dashboard-card">
                            <div class="grid cols-p8-p2 title pb-1rem ">
                                <div>DELIVERY STATUS</div>
                                <span class="flex-right clr-drkred" id="totalDelivery"></span></p>

                            </div>
                            <div class="grid cols-3-nr">
                                <?= dashboard_stat('delivery-pending', 'PENDING', 'p-1rem-0_5rem pending') ?>
                                <?= dashboard_stat('delivery-delivered', 'DELIVERED', 'p-1rem-0_5rem success') ?>
                                <?= dashboard_stat('delivery-others', 'OTHERS', 'p-1rem-0_5rem default') ?>
                            </div>
                        </div>
                    </div>
                    <div class="swo">
                        <div class="dashboard-card">
                            <div class="grid cols-p8-p2 title">
                                <div>PENDING SWO</div>
                                <span class="flex-right clr-drkred" id="pendingSwoCount"></span></p>
                            </div>
                            <div class="grid dashboard-filter">
                                <p>CREATION DATE:</p>
                                <?= input_no_label('swo-to', '', 'date', '', 'swo-to'); ?>
                                <?= input_no_label('swo-from', '', 'date', '', 'swo-from'); ?>
                                <div class="input-container">
                                    <button type="button" id="resetSwoFilter" class="submit-button"
                                        style="width: auto;"><i class="fa-solid fa-rotate-right"></i></button>
                                </div>
                            </div>
                            <div class="h-min-13rem">
                                <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                    id="pendingSwoTable" border="1" cellspacing="0" cellpadding="5"
                                    style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>Barcode</th>
                                            <th>Patient Name</th>
                                            <th>Created Date</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <div id="pendingSwoPagination" style="margin-top:10px; text-align:center;"></div>
                        </div>
                        <div class="dashboard-card">
                            <div class="grid cols-p8-p2 title pb-1rem ">
                                <div>SWO STATUS</div>
                                <span class="flex-right clr-drkred" id="totalSwo"></span></p>
                            </div>
                            <div class="grid cols-4-nr">
                                <?= dashboard_stat('swo-pending', 'PENDING', 'p-1rem-0_5rem pending') ?>
                                <?= dashboard_stat('swo-signed', 'SIGNED', 'p-1rem-0_5rem success') ?>
                                <?= dashboard_stat('swo-unsigned', 'UNSIGNED', 'p-1rem-0_5rem failed') ?>
                                <?= dashboard_stat('swo-others', 'OTHERS', 'p-1rem-0_5rem default') ?>
                            </div>
                        </div>

                    </div>
                </div>

                <style>
                    .total-data {
                        border: 1px solid var(--primary);
                        box-shadow: var(--box-shadow);
                        padding: 1rem;
                    }
                </style>

                <div class="dashboard">
                    <?php
                    cardContainer(
                        './list/patients.php',
                        'patients',
                        'PATIENTS'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './list/doctors.php',
                        'doctor',
                        'DOCTORS'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './delivery/dashboard.php',
                        'delivery',
                        'DELIVERY'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './swo/dashboard.php',
                        'swo',
                        'SWO'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './report/dashboard.php',
                        'report',
                        'REPORT'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './complaint/list.php',
                        'complaint',
                        'COMPLAINT'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './file_management/insurance.php',
                        'file-management',
                        'FILE MANAGEMENT'
                    );
                    ?>
                    <?php
                    cardContainer(
                        './list_form/forms.php',
                        'forms',
                        'FORMS'
                    );
                    ?>
                </div>
                <div class="container-footer">
                </div>
            </div>
        </main>
    </div>
    <?php if (isset($_SESSION['change_business']) && $_SESSION['change_business'] === 'confirm_') { ?>
        <div id="change-business-modal" class="modal" style="display: block;">
            <div class="modal-content" style="width: 35rem;">
                <div class="modal-header">
                    SUCCESSFULLY CHANGE BUSINESS ACCESS
                    <span class="close" onclick="closeModal('change-business-modal')">&times;</span>
                </div>
                <div class="modal-body">
                    <p>You successfully change your business access to <b><?= $_SESSION['business_info']['name'] ?></b></p>
                </div>
                <div class="modal-footer"></div>
            </div>
        </div>
        <?php unset($_SESSION['change_business']); ?>
    <?php } ?>
    <?= script_list() ?>
    <!-- ANNOUNCEMENT -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('announcementContainer');
            if (!container) return;

            fetch('modules/dashboard/getAnnouncement.php')
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'success') {
                        container.innerHTML = `<p>Error loading announcements: ${data.message || 'Unknown error'}</p>`;
                        return;
                    }

                    if (!data.announcements || data.announcements.length === 0) {
                        container.innerHTML = `
                        <div class="no-announcement">
                            <p>No announcements available.</p>
                        </div>`;
                        return;
                    }

                    console.log(data);
                    // Create HTML for announcements
                    const html = data.announcements.map(ann => {
                        const postingDate = new Date(ann.posting_date).toLocaleDateString();
                        return `
                        <div class="announcement-item announcement-type-${ann.type.toLowerCase()}">
                        <span class="announcement-close-btn" onclick="this.parentElement.style.display='none';" title="Close">&times;</span>
                        <h4>${ann.title}</h4>
                        <p>${ann.content}</p>
                        </div>
                    `;
                    }).join('');

                    container.innerHTML = html;
                })
                .catch(err => {
                    container.innerHTML = `<p>Failed to fetch announcements: ${err.message}</p>`;
                });
        });
        document.addEventListener('DOMContentLoaded', () => {
            const tableBody = document.querySelector('#pendingDeliveryTable tbody');
            const paginationDiv = document.getElementById('pendingDeliveryPagination');

            let allDeliveries = [];
            let currentPage = 1;
            const itemsPerPage = 5;

            async function fetchPendingDeliveries() {
                try {
                    const res = await fetch('modules/dashboard/getPendingDelivery.php');
                    const data = await res.json();

                    if (data.status !== 'success') {
                        tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center; color:red;">Error: ${data.message || 'Unknown error'}</td></tr>`;
                        return;
                    }

                    allDeliveries = data.pendingDeliveries;
                    renderPage(1);
                    renderPagination();
                } catch (error) {
                    tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center; color:red;">Failed to fetch data: ${error.message}</td></tr>`;
                }
            }

            function renderPage(page) {
                currentPage = page;
                const start = (page - 1) * itemsPerPage;
                const end = start + itemsPerPage;
                const pageItems = allDeliveries.slice(start, end);

                if (pageItems.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No pending deliveries found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = pageItems.map(item => {
                    console.log(item);
                    const createdDate = new Date(item.created_date).toLocaleString();
                    const deliverDate = item.deliver_date ? new Date(item.deliver_date).toLocaleString() : '-';
                    return `
                <tr>
                    <td>${item.barcode}</td>
                    <td>${item.patient_full_name}</td>
                    <td>${createdDate}</td>
                </tr>
            `;
                }).join('');
            }

            function renderPagination() {
                const totalPages = Math.ceil(allDeliveries.length / itemsPerPage);
                if (totalPages <= 1) {
                    paginationDiv.innerHTML = '';
                    return;
                }

                paginationDiv.innerHTML = `
        <div class="grid cols-3 table-footer-page">
            <div class="flex-left">
            </div>
            <div class="flex-center">
                <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                    <button type="button" onclick="changePage(1)" ${currentPage === 1 ? 'disabled' : ''} title="First Page">
                        <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                            <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z"/>
                        </svg>
                    </button>
                    <button type="button" onclick="changePage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} title="Previous Page">
                        <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                            <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z"/>
                        </svg>
                    </button>

                    <button type="button" onclick="changePage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} title="Next Page">
                        <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                            <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/>
                        </svg>
                    </button>
                    <button type="button" onclick="changePage(${totalPages})" ${currentPage === totalPages ? 'disabled' : ''} title="Last Page">
                        <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                            <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="flex-right"> 
                &nbsp; page 
                <input type="number" min="1" max="${totalPages}" value="${currentPage}" style="width:40px;text-align:center;" onchange="changePage(this.value)">
                of ${totalPages}
            </div>
        </div>
    `;
            }

            window.changePage = function (page) {
                if (page < 1 || page > Math.ceil(allDeliveries.length / itemsPerPage)) return;
                renderPage(page);
                renderPagination();
            };

            fetchPendingDeliveries();
        });

    </script>
    <!-- DELIVERY -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tableBody = document.querySelector('#pendingDeliveryTable tbody');
            const paginationDiv = document.getElementById('pendingDeliveryPagination');
            const toInput = document.getElementById('delivery-to');
            const fromInput = document.getElementById('delivery-from');
            const resetBtn = document.getElementById('resetFilter');

            let allDeliveries = [];
            let filteredDeliveries = [];
            let currentPage = 1;
            const itemsPerPage = 5;

            async function fetchPendingDeliveries() {
                try {
                    const res = await fetch('modules/dashboard/getPendingDelivery.php');
                    const data = await res.json();

                    if (data.status !== 'success') {
                        tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center; color:red;">Error: ${data.message || 'Unknown error'}</td></tr>`;
                        return;
                    }

                    // remove null/invalid created_date right away
                    allDeliveries = data.pendingDeliveries.filter(item => {
                        const d = new Date(item.created_date);
                        return item.created_date && !isNaN(d.getTime());
                    });

                    filteredDeliveries = [...allDeliveries]; // default: no filter
                    renderPage(1);
                    renderPagination();
                } catch (error) {
                    tableBody.innerHTML = `<tr><td colspan="8" style="text-align:center; color:red;">Failed to fetch data: ${error.message}</td></tr>`;
                }
            }

            function applyFilter() {
                const toDate = toInput.value ? new Date(toInput.value) : null;
                const fromDate = fromInput.value ? new Date(fromInput.value) : null;

                if (toDate && fromDate) {
                    // Normalize to cover whole days
                    toDate.setHours(0, 0, 0, 0);
                    fromDate.setHours(23, 59, 59, 999);

                    filteredDeliveries = allDeliveries.filter(item => {
                        const created = new Date(item.created_date);
                        if (isNaN(created.getTime())) return false;
                        return created >= toDate && created <= fromDate;
                    });
                } else {
                    // If only one date is provided, still apply correctly
                    filteredDeliveries = allDeliveries.filter(item => {
                        const created = new Date(item.created_date);
                        if (isNaN(created.getTime())) return false;
                        if (toDate && created < toDate) return false;
                        if (fromDate && created > fromDate) return false;
                        return true;
                    });
                }

                renderPage(1);
                renderPagination();
            }

            function renderPage(page) {
                currentPage = page;
                const start = (page - 1) * itemsPerPage;
                const end = start + itemsPerPage;
                const pageItems = filteredDeliveries.slice(start, end);

                if (pageItems.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No pending deliveries found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = pageItems.map(item => {
                    const createdDate = new Date(item.created_date).toLocaleString();
                    return `
                <tr>
                    <td>
                        <a class="a-link" href="delivery/delivery_posting.php?id=<?= $hashed_barcode ?>&iid=${item.barcode}" target="blank">
                            ${item.barcode}
                        </a>
                    </td>
                    <td>${item.patient_full_name}</td>
                    <td>${createdDate}</td>
                </tr>
            `;
                }).join('');
            }

            function renderPagination() {
                const totalPending = filteredDeliveries.length;
                document.querySelector('#pendingDeliveryCount').innerText = totalPending;
                const totalPages = Math.ceil(totalPending / itemsPerPage);
                if (totalPages <= 1) {
                    paginationDiv.innerHTML = '';
                    return;
                }

                paginationDiv.innerHTML = `
        <div class="grid cols-3 table-footer-page">
            <div class="flex-left"></div>
            <div class="flex-center">
                <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                    <button type="button" onclick="changePage(1)" ${currentPage === 1 ? 'disabled' : ''} title="First Page">⏮</button>
                    <button type="button" onclick="changePage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} title="Previous Page">◀</button>
                    <button type="button" onclick="changePage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} title="Next Page">▶</button>
                    <button type="button" onclick="changePage(${totalPages})" ${currentPage === totalPages ? 'disabled' : ''} title="Last Page">⏭</button>
                </div>
            </div>
            <div class="flex-right">
                &nbsp; page 
                <input type="number" min="1" max="${totalPages}" value="${currentPage}" 
                       style="width:40px;text-align:center;" onchange="changePage(this.value)">
                of ${totalPages}
            </div>
        </div>
        `;
            }

            window.changePage = function (page) {
                if (page < 1 || page > Math.ceil(filteredDeliveries.length / itemsPerPage)) return;
                renderPage(page);
                renderPagination();
            };

            // Event listeners for filtering + disable invalid ranges
            toInput.addEventListener('change', () => {
                if (toInput.value) {
                    fromInput.min = toInput.value; // "from" must be >= "to"
                } else {
                    fromInput.removeAttribute('min');
                }
                applyFilter();
            });

            fromInput.addEventListener('change', () => {
                if (fromInput.value) {
                    toInput.max = fromInput.value; // "to" must be <= "from"
                } else {
                    toInput.removeAttribute('max');
                }
                applyFilter();
            });

            resetBtn.addEventListener('click', () => {
                toInput.value = '';
                fromInput.value = '';
                toInput.removeAttribute('max');
                fromInput.removeAttribute('min');

                filteredDeliveries = [...allDeliveries];
                renderPage(1);
                renderPagination();
            });

            fetchPendingDeliveries();
        });
    </script>


    <!-- SWO TABLE -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tableBody = document.querySelector('#pendingSwoTable tbody');
            const paginationDiv = document.getElementById('pendingSwoPagination');
            const toInput = document.getElementById('swo-to');
            const fromInput = document.getElementById('swo-from');
            const resetBtn = document.getElementById('resetSwoFilter');

            let allSwos = [];
            let filteredSwos = [];
            let currentPage = 1;
            const itemsPerPage = 5;

            async function fetchPendingSwos() {
                try {
                    const res = await fetch('modules/dashboard/getPendingSwo.php');
                    const data = await res.json();

                    if (data.status !== 'success') {
                        tableBody.innerHTML = `<tr><td colspan="10" style="text-align:center; color:red;">Error: ${data.message || 'Unknown error'}</td></tr>`;
                        return;
                    }

                    // remove null/invalid created_date
                    allSwos = data.pendingSwos.filter(item => {
                        const d = new Date(item.created_date);
                        return item.created_date && !isNaN(d.getTime());
                    });

                    filteredSwos = [...allSwos];
                    renderPage(1);
                    renderPagination();
                } catch (error) {
                    tableBody.innerHTML = `<tr><td colspan="10" style="text-align:center; color:red;">Failed to fetch data: ${error.message}</td></tr>`;
                }
            }

            function applyFilter() {
                const toDate = toInput.value ? new Date(toInput.value) : null;
                const fromDate = fromInput.value ? new Date(fromInput.value) : null;

                if (toDate && fromDate) {
                    toDate.setHours(0, 0, 0, 0);
                    fromDate.setHours(23, 59, 59, 999);

                    filteredSwos = allSwos.filter(item => {
                        const created = new Date(item.created_date);
                        if (isNaN(created.getTime())) return false;
                        return created >= toDate && created <= fromDate;
                    });
                } else {
                    filteredSwos = allSwos.filter(item => {
                        const created = new Date(item.created_date);
                        if (isNaN(created.getTime())) return false;
                        if (toDate && created < toDate) return false;
                        if (fromDate && created > fromDate) return false;
                        return true;
                    });
                }

                renderPage(1);
                renderPagination();
            }

            function renderPage(page) {
                currentPage = page;
                const start = (page - 1) * itemsPerPage;
                const end = start + itemsPerPage;
                const pageItems = filteredSwos.slice(start, end);

                if (pageItems.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="10" style="text-align:center;">No pending SWO records found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = pageItems.map(item => {
                    const createdDate = new Date(item.created_date).toLocaleString();
                    const deliverDate = item.deliver_date ? new Date(item.deliver_date).toLocaleDateString() : '-';
                    return `
                        <tr>
                            <td>
                                <a class="a-link "href="swo/swo_posting.php?id=<?= $hashed_swo ?>&iid=${item.barcode}" target="blank">
                                    ${item.barcode}
                                </a>
                            </td>
                            <td>${item.patient_full_name || '-'}</td>
                            <td>${createdDate}</td>
                        </tr>
            `;
                }).join('');
            }

            function renderPagination() {
                const totalPending = filteredSwos.length;
                document.querySelector('#pendingSwoCount').innerText = totalPending;
                const totalPages = Math.ceil(totalPending / itemsPerPage);
                if (totalPages <= 1) {
                    paginationDiv.innerHTML = '';
                    return;
                }

                paginationDiv.innerHTML = `
        <div class="grid cols-3 table-footer-page">
            <div class="flex-left"></div>
            <div class="flex-center">
                <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                    <button type="button" onclick="changeSwoPage(1)" ${currentPage === 1 ? 'disabled' : ''} title="First Page">⏮</button>
                    <button type="button" onclick="changeSwoPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} title="Previous Page">◀</button>
                    <button type="button" onclick="changeSwoPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} title="Next Page">▶</button>
                    <button type="button" onclick="changeSwoPage(${totalPages})" ${currentPage === totalPages ? 'disabled' : ''} title="Last Page">⏭</button>
                </div>
            </div>
            <div class="flex-right"> 
                &nbsp; page 
                <input type="number" min="1" max="${totalPages}" value="${currentPage}" style="width:40px;text-align:center;" onchange="changeSwoPage(this.value)">
                of ${totalPages}
            </div>
        </div>
        `;
            }

            window.changeSwoPage = function (page) {
                const totalPages = Math.ceil(filteredSwos.length / itemsPerPage);
                page = Number(page);
                if (page < 1 || page > totalPages) return;
                renderPage(page);
                renderPagination();
            };

            // Event listeners for filtering + disable invalid ranges
            toInput.addEventListener('change', () => {
                if (toInput.value) {
                    fromInput.min = toInput.value;
                } else {
                    fromInput.removeAttribute('min');
                }
                applyFilter();
            });

            fromInput.addEventListener('change', () => {
                if (fromInput.value) {
                    toInput.max = fromInput.value;
                } else {
                    toInput.removeAttribute('max');
                }
                applyFilter();
            });

            resetBtn.addEventListener('click', () => {
                toInput.value = '';
                fromInput.value = '';
                toInput.removeAttribute('max');
                fromInput.removeAttribute('min');

                filteredSwos = [...allSwos];
                renderPage(1);
                renderPagination();
            });

            fetchPendingSwos();
        });
    </script>

    <!-- SUMMARY -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const patientsCountEl = document.getElementById('patientsCount');
            const doctorsCountEl = document.getElementById('doctorsCount');

            // DELIVERY
            const delivery_pending = document.getElementById('delivery-pending');
            const delivery_delivered = get('#delivery-delivered');
            const delivery_others = get('#delivery-others');

            //SWO
            const swo_pending = get('#swo-pending');
            const swo_signed = get('#swo-signed');
            const swo_unsigned = get('#swo-unsigned');
            const swo_others = get('#swo-others');

            //TOTAL COUNT
            const delivery_totalCount = get('#totalDelivery');
            const swo_totalCount = get('#totalSwo');
            async function fetchCounts() {
                try {
                    const res = await fetch('modules/dashboard/getSummaryData.php');
                    const data = await res.json();

                    console.log(data);
                    if (data.status === 'success') {
                        const delivery = data.delivery;
                        const totalDelivery =
                            Number(delivery.delivery_pending || 0) +
                            Number(delivery.delivery_delivered || 0) +
                            Number(delivery.delivery_others || 0);

                        const swo = data.swo;
                        const totalSwo =
                            Number(swo.swo_pending || 0) +
                            Number(swo.swo_signed || 0) +
                            Number(swo.swo_unsigned || 0) +
                            Number(swo.swo_others || 0);

                        patientsCountEl.textContent = data.total_patients;
                        doctorsCountEl.textContent = data.total_doctors;

                        //DELIVERY
                        delivery_pending.textContent = data.delivery.delivery_pending || 0;
                        delivery_delivered.textContent = data.delivery.delivery_delivered || 0;
                        delivery_others.textContent = data.delivery.delivery_others || 0;

                        //SWO
                        swo_pending.textContent = data.swo.swo_pending || 0;
                        swo_signed.textContent = data.swo.swo_signed || 0;
                        swo_unsigned.textContent = data.swo.swo_unsigned || 0;
                        swo_others.textContent = data.swo.swo_others || 0;

                        delivery_totalCount.textContent = totalDelivery;
                        swo_totalCount.textContent = totalSwo;
                    } else {
                        console.error('Error fetching counts:', data.message);
                        patientsCountEl.textContent = 'Error';
                        doctorsCountEl.textContent = 'Error';
                    }
                } catch (err) {
                    console.error('Request failed:', err);
                    patientsCountEl.textContent = 'Error';
                    doctorsCountEl.textContent = 'Error';
                }
            }

            fetchCounts();
        });

    </script>
</body>

</html>