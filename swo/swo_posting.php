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
include_once '../modules/modals/upload_swo_file.php';
$gender = ['Male', 'Female'];
if (isset($_POST['submit'])) {
    print_r($_POST);
}

$error = $success = [];
if (isset($_GET['error']) and isset($_GET['code'])) {
    if ($_GET['error'] == 'duplicate') {
        $code = $_GET['code'];
        array_push($error, "Procedure Code <strong>$code</strong> is already used!");
    }
}
if (isset($_GET['id']) and isset($_GET['iid'])) {
    $hashed_id = htmlspecialchars($_GET['id']);
    // Verify
    if (password_verify('admin@dm3syste.com_swo_posting', $hashed_id)) {
        $barcode = htmlspecialchars($_GET['iid']);
    } else {
        header('location: ../dashboard.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?= link_list() ?>
    <title>SWO POSTING</title>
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
</head>

<body>
    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('swo', 'swo-posting') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <?php !empty($error) && array_map('alert_error', $error); ?>
                <h1 class="page-title">SWO POSTING</h1>
            </div>
            <div>
                <form id="deliveryForm">
                    <div class="grid cols-6">
                        <?= input_4('barcode', 'Barcode:', '', 'Required'); ?>
                        <?= input_4('delivery_date', 'Posted Date:', 'date', 'required') ?>
                        <?= select_with_add_button('status', 'Status', 'status', "addCategory('status')", ['', 'SIGNED', 'UNSIGNED']) ?>
                        <div class="grid cols-3" style="padding: 1.7rem 0.5rem 1.3rem;">
                            <?= submit_button('add-delivery-barcode', 'ADD', '') ?>
                            <?= submit_button('upload-delivery-barcode', 'UPLOAD FILE', '') ?>
                            <?= submit_button('view-delivery-barcode', 'VIEW FILE', '') ?>
                            <a href="swo_posting.php" style="color: white; text-decoration: none;">
                                <button type="button" class="submit-button" id="new-delivery-barcode" onclick="">
                                    NEW
                                </button>
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-wrapper" style="height: 250px;">
                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                        id="list-of-items">
                        <thead>
                            <tr>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Last Name</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">First Name</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Code</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Description</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Criteria 1</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Criteria 2</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="6"
                                    style="border:1px solid #ccc; padding:10px 8px; text-align: center; font-size: 1.25rem;">
                                    Please Input Barcode</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="container-footer">

                </div>
            </div>
        </main>
    </div>

    <!-- ADD CATEGORY -->
    <div id="add-category" class="modal">
        <div class="modal-content" style="width: 35rem;">
            <div class="modal-header">
                <p> ADD <span id="category"></span></p>
                <span class="close" onclick="closeModal('add-category')">&times;</span>
            </div>
            <div class="modal-body">
                <input class="hidden" name="category" id="input-category">
                <?= input_4('option', 'NEW ADDED OPTION', '', 'required') ?>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-category-button', 'CANCEL', "closeModal('add-category')") ?>
                    <?= submit_button('add-category-button', 'ADD') ?>
                </div>
            </div>
        </div>
    </div>
    <?= upload_swo_file() ?>
    <!-- LIST OF SCRIPT -->
    <?= script_list() ?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?= $parent ?>/assets/js/others/swo_files.js?key=<?= time(); ?>"></script>

    <!-- LIST OF SCRIPT -->

    <script>
        const uploadButton = document.getElementById('upload-delivery-barcode');
        const viewButton = document.getElementById('view-delivery-barcode');
        const tbody = document.querySelector("#list-of-items tbody");
        const categoryInput = get('#category');
        document.getElementById('barcode').addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault(); // Prevent form submission if inside a form
                const barcode = this.value.trim();
                if (barcode) {
                    fetchBarcodeItem(barcode);
                }
            }
        });

        //fetchBarcodeItem(25000022);
        <?php if (!$barcode == '') { ?>
            fetchBarcodeItem('<?= $barcode ?>');
        <?php } ?>
        async function fetchBarcodeItem(barcode) {
            const url = `../modules/swo/getSwoDetails.php?barcode=${encodeURIComponent(barcode)}`;

            try {
                const response = await fetch(url);

                // ✅ Clone the response to read the raw text without breaking json()
                const rawText = await response.clone().text();

                const data = await response.json();

                // ✅ Log passed parameters for debugging

                console.log(data);
                if (data.success && data.data.patient) {
                    displayItem(barcode, data.data.swo, data.data.items, data.data.patient);
                    document.getElementById('new-delivery-barcode').style.display = 'block';
                    uploadButton.onclick = function () {
                        uploadSwoBarcodeFile(barcode);
                    }
                    barcodeInput.value = barcode;

                } else {
                    barcodeInput.value = barcode;
                    tbody.innerHTML = '';
                    tbody.innerHTML = '<td style="border:1px solid #ccc; padding:10px 8px; color: darkred; text-align: center; font-size: 1.25rem;" colspan="12">Barcode not found. Please check and try again.</div>';
                }
            } catch (error) {
                console.error("Error fetching patient data:", error);
            }

        }
        function displayDeliveryData(delivery, elements) {
            if (!delivery) {
                console.error('Delivery object is missing');
                return;
            }

            // Generic function to handle select dropdown updates
            function updateSelect(selectElement, value) {
                if (!selectElement || !value) return;

                const normalizedValue = value.toUpperCase();
                const optionExists = [...selectElement.options].some(opt => opt.value === normalizedValue);

                if (optionExists) {
                    selectElement.value = normalizedValue;
                } else {
                    const newOption = new Option(normalizedValue, normalizedValue);
                    selectElement.add(newOption);
                    selectElement.value = normalizedValue;
                }
            }

            // ✅ Update Status
            updateSelect(elements.status, delivery.status);
        }
        function displayItem(barcode, delivery, items, patient) {
            deliveryDateInput.value = delivery.deliver_date;

            displayDeliveryData(delivery, {
                status: statusInput,
            });
            tbody.innerHTML = '';


            if (delivery.file && delivery.file.trim() !== '') {
                // ✅ File exists → show View button
                viewButton.style.display = 'block';
                uploadButton.style.display = 'none';

                viewButton.onclick = function () {
                    viewSwoPdf(delivery.file);
                };
            } else {
                // ✅ No file → show Upload button
                uploadButton.style.display = 'block';
                viewButton.style.display = 'none';
            }
            if (!items || items.length === 0) {
                const row = document.createElement("tr");
                row.innerHTML = `
        <td colspan="6" style="text-align:center; padding:5px; border:1px solid #ccc;">
            No Item Available
        </td>
    `;
                tbody.appendChild(row);
            } else {
                items.forEach(item => {
                    const qty = parseFloat(item.qty) || 0;
                    const billed = parseFloat(item.billed) || 0;
                    const billAmount = qty * billed;

                    const row = document.createElement("tr");
                    row.onclick = function () {
                        // Reset all rows' background to white
                        document.querySelectorAll("#list-of-items tbody tr").forEach(tr => {
                            tr.style.background = "#fff";
                        });
                        row.style.background = '#ccc';
                    };
                    row.innerHTML = `
            <td style="border:1px solid #ccc; padding:2px 8px;">${patient.last_name}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${patient.first_name}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.code}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.desc}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_1}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_2}</td>
        `;
                    tbody.appendChild(row);

                    get('#patient_name_notes').textContent =
                        `${patient.last_name}, ${patient.first_name} ${patient.middle_name}`;
                });
            }
        }
        function updateItemInfo(id) {
            document.getElementById('item-id').value = id;
        }
        function loadCategoryValues() {
            fetch('../modules/swo/getCategoryValue.php')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const categories = data.data;

                        // Populate Status select
                        populateSelect('status', categories.status);

                        // Populate Delivered By select
                        populateSelect('delivered_by', categories.delivered_by);

                        // Populate Delivery Truck select
                        populateSelect('delivery_truck', categories.delivery_truck);
                    } else {
                        console.error('Error:', data.message);
                    }
                })
                .catch(error => console.error('Fetch error:', error));
        }
        // Helper function to populate select with blank first option
        function populateSelect(selectId, optionsArray) {
            const select = document.getElementById(selectId);
            if (!select) return;

            // Clear existing options
            //select.innerHTML = '';
            // Add dynamic options
            optionsArray.forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                select.appendChild(option);
            });
        }

        function appendOption(selectId, value) {
            const select = document.getElementById(selectId);
            if (!select) return;

            // Create and append new option
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            select.appendChild(option);
        }
        function appendAndSelectOption(selectId, value) {
            const select = document.getElementById(selectId);
            if (!select) return;

            // Create and append new option
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            select.appendChild(option);

            // Set the new option as selected
            select.value = value;
        }
        function addCategory(category) {
            get('#option').value = '';
            categoryInput.value = '';

            categoryInput.textContent = category.toUpperCase();
            get('#input-category').value = category;

            openModal('add-category');
        }
        document.getElementById('add-category-button').addEventListener('click', function () {
            const category = document.getElementById('input-category').value.trim();
            const option = document.getElementById('option').value.trim();

            if (!category || !option) {
                alert('Both fields are required.');
                return;
            }

            const formData = new FormData();
            formData.append('category', category);
            formData.append('option', option);

            fetch('../modules/swo/addCategoryValue.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        document.getElementById('option').value = ''; // Clear input
                        closeModal('add-category'); // Close modal
                        appendAndSelectOption(category, option);
                        // Optionally refresh dropdown here
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        });

        function uploadSwoBarcodeFile(barcode, viewPdf = 0) {
            openModal('upload-swo-file-modal');
            document.getElementById('upload-swo-file-header').textContent = barcode;
            document.getElementById('swoBarcode-upload').value = barcode;

            if (viewPdf === 1) {
                document.getElementById("swo-upload-btn").setAttribute("onclick", "submitUploadSwoForm(1)");
            } else {
                document.getElementById("swo-upload-btn").setAttribute("onclick", "submitUploadSwoForm()");
            }
        }


    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            loadCategoryValues();
        });
    </script>
    <script>
        const barcodeInput = get('#barcode');
        const deliveryDateInput = get('#delivery_date');
        const statusInput = get('#status');
        const addDeliveryBarcode = get('#add-delivery-barcode');
        addDeliveryBarcode.addEventListener('click', function () {
            const formData = new FormData();
            formData.append('barcode', barcodeInput.value.trim());
            formData.append('deliver_date', deliveryDateInput.value.trim());
            formData.append('status', statusInput.value.trim());

            fetch('../modules/swo/updateSwoDeliveryInfo.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const barcode = document.getElementById('barcode').value;
                        addDeliveryBarcode.style.display = 'none';
                        fetchBarcodeItem(barcode);
                        setReadOnlyFields(['barcode', 'delivery_date', 'status']);
                    } else {
                        alert('❌ Update failed: ' + data.error);
                    }
                })
                .catch(error => console.error('Fetch error:', error));
        });


    </script>

</body>

</html>

<!-- 
Lot Number:
Serial Number:
Expiration Date:

-->