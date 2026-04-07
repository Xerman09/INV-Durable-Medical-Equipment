<?php
$insurance_type = ['', 'OTHERS', 'POWER SCOOTER', 'POWER WHEELCHAIR', 'DIABETIC SHOES'];
$insurance_list = ['', 'Medicare', 'Medicaid', 'Others'];
function swo_patient_modal()
{
    global $insurance_list, $insurance_type, $delivery_option;
    ?>

    <!-- Confirmation Modal -->
    <div id="repeat-swo-order-modal"
        style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:1000;">
        <div style="background:#fff; width:400px; margin:150px auto; padding:20px; border-radius:8px; text-align:center;">
            <h3>Repeat Order</h3>
            <p>Are you sure you want to repeat this order?</p>
            <button id="confirm-repeat-swo"
                style="background:green;color:#fff;padding:8px 15px;border:none;cursor:pointer;">Yes</button>
            <button id="cancel-repeat" style="background:red;color:#fff;padding:8px 15px;border:none;cursor:pointer;"
                onclick="closeModal('repeat-swo-order-modal')">No</button>
        </div>
    </div>

    <div id="patient-swo" class="modal">
        <div class="modal-content" style="top: -8rem;">
            <div class="modal-header">
                <p>SWO | <span id="patient_name_notes"></span></p>
            </div>
            <div class="modal-body">
                <div class="grid cols-2" style="margin:0 0 0.5rem">
                    <div>
                        <?= input_2('barcode', 'Barcode: ', 'number', '', 'swo-barcode') ?>
                        <div class="grid cols-2" style="margin: 0 0.5rem 0 9rem;">
                            <?= submit_button('find-swo-barcode-button', 'FIND') ?>
                            <?= submit_button('new-swo-barcode', 'NEW') ?>
                        </div>
                    </div>
                    <div class="flex-right" style="gap: 1rem;" id="swo-buttons">
                        <button type="button" class="submit-button" style="width: 6rem;" id="swo-search-button"
                            onclick="openModal('swo-search-proc')">
                            SEARCH
                        </button>
                        <button type="button" class="submit-button" style="width: 6rem;" id="swo-search-button"
                            onclick="openSelectSwoBundle()">
                            BUNDLE
                        </button>
                        <button type="button" class="submit-button" style="width: 6rem;" id="swo-preview-button"
                            onclick="openSwoPreview()">
                            PREVIEW
                        </button>
                    </div>
                </div>
                <div class="swo-form" id="swo-form" style="display: block;">
                    <div>

                    </div>
                    <form id="addSwoItemForm">
                        <div class="grid" style="grid-template-columns: 10% 54% 22% 10%; margin-bottom: 0.5rem;">
                            <?= input_4('code', 'CODE:') ?>
                            <?= input_4('desc', 'Description') ?>
                            <?= select_4_sameval('option', 'Option:', $delivery_option) ?>
                            <button type="button" onclick="addSwoItem()">ADD</button>
                        </div>
                    </form>
                    <div class="table-wrapper" style="height: 200px;">
                        <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-swo-items">
                            <thead>
                                <tr>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Code</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Description</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Option</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Criteria 1</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Criteria 2</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    <br>
                    <div style="display: none;">
                        <div class="grid cols-3" style="gap: 2rem;">
                            <?= select_2_sameval('p_insurance', 'Pri. Insurance', $insurance_list) ?>
                            <?= select_2_sameval('s_insurance', 'Sec. Insurance', $insurance_list) ?>
                        </div>
                        <div class="grid cols-3">
                            <?= input_2_s('p-name', 'Name: ') ?>
                            <?= input_2_s('s-name', 'Name: ') ?>
                        </div>
                        <div class="grid cols-3">
                            <?= input_2_s('p-phone', 'Phone: ', 'tel') ?>
                            <?= input_2_s('s-phone', 'Phone: ', 'tel') ?>
                        </div>
                        <!--
                <div class="grid cols-3">
                    <?= input_2_s('p_mbi', 'MBI/Policy #:') ?>
                    <?= input_2_s('s_mbi', 'MBI/Policy #:') ?>
                </div>
                -->
                        <div class="grid cols-4">
                            <p>Supporting ICD-10 Codes:</p>
                            <?= input_4('icd-code', '', '', 'style="padding: 0.2rem;"') ?>
                        </div>
                        <div class="grid cols-2">
                            <?= select_2_sameval('swo-type', 'TYPE', $insurance_type) ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('patient-swo')") ?>
                    <?= submit_button('save-patient-swo', 'SAVE', "saveSwo()") ?>
                </div>
            </div>
        </div>
    </div>

    <!-- swo select procedure modal -->
    <div id="swo-search-proc" class="modal" style="display: none;">
        <div class="modal-content" style="top: -5rem;">
            <div class="modal-header">
                SEARCH PROCEDURE
                <span class="close" onclick="closeModal('swo-search-proc')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid">
                    <div class="search">
                        <input type="text" id="searchSwoBarBundle" class="search-bar"
                            placeholder="Search for a procedure's information..." onkeyup="filterProcedures()" />
                        <button type="submit" class="searchButton">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </div>
                <br>
                <style>

                </style>
                <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-swo-procedures">
                    <div class="table-header">
                        <thead>
                            <tr>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Description</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Code</th>
                                <th style="border:1px solid #ccc; padding:2px 8px;">Billed</th>
                            </tr>
                        </thead>
                    </div>
                    <div class="table-body">
                        <tbody>
                        </tbody>
                    </div>
                </table>
            </div>
            <div class="modal-footer">
                <div class="modal-footer">
                    <div id="swo-prod-paging" style="margin-top: 10px;"></div>
                </div>
            </div>
        </div>
    </div>


    <!-- LOOK UP BUNDLE MODAL -->
    <div id="select-swo-bundle" class="modal">
        <div class="modal-content" style="top: -8rem;">
            <div class="modal-header">
                SELECT BUNDLE
                <span class="close" onclick="closeModal('select-swo-bundle')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid cols-2">
                    <div>
                        <?= select_no_label_with_add_button('', 'swo-level1', 'openSwoAddModal(0)') ?>
                        <?= select_no_label_with_add_button('', 'swo-level2', 'openSwoAddModal(1)') ?>
                        <?= select_no_label_with_add_button('', 'swo-level3', 'openSwoAddModal(2)') ?>
                        <?= select_no_label_with_add_button('', 'swo-level4', 'openSwoAddModal(3)') ?>
                        <?= select_no_label_with_add_button('', 'swo-level5', 'openSwoAddModal(4)') ?>
                    </div>
                    <div>
                        <button type="button" class="submit-button" id="delivery-search-button"
                            onclick="openModal('swo-search-proc-bundle')">
                            SELECT PROCEDURE
                        </button>
                    </div>
                </div>
                <div>
                    <div class="grid" style="grid-template-columns: 10% 54% 22% 10%; margin-bottom: 0.5rem;">
                        <?= input_4('code', 'CODE:', '', '', 'swo-bundle-code') ?>
                        <?= input_4('desc', 'Description', '', '', 'swo-bundle-desc') ?>
                        <?= select_4_sameval('swo-bundle-option', 'Option:', $delivery_option) ?>
                        <button type="button" onclick="addSwoBundleItem()">ADD</button>
                    </div>
                    <div class="table-wrapper" style="height: 200px;">
                        <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-swo-bundle-items">
                            <thead>
                                <tr>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Code</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Description</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Option</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Criteria 1</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Criteria 2</th>
                                    <?php if (canAccess(['admin', 'superadmin'])) { ?>
                                        <th>Actions</th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="8" style="text-align:center;">Select a bundle to view items</td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                </div>
            </div>
            <div class="modal-footer grid cols-3">
                <div>
                </div>
                <div>
                </div>
                <button type="button" class="submit-button" onclick="addBundleToSwo()">ADD BUNDLE</button>
            </div>
        </div>
    </div>

    <!-- SWO SELECT BUNDLE PROCEDURE MODAL -->
    <div id="swo-search-proc-bundle" class="modal">
        <div class="modal-content" style="top: -5rem;">
            <div class="modal-header">
                SEARCH SWO PROCEDURE for bundle
                <span class="close" onclick="closeModal('swo-search-proc-bundle')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid">
                    <div class="search">
                        <input type="text" id="searchSwoBarBundleProcedures" class="search-bar"
                            placeholder="Search for a SWO procedure's information..." onkeyup="filterSwoProcedures()" />
                        <button type="submit" class="searchButton">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </div>
                <br>
                <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-swo-procedures-bundle">
                    <thead>
                        <tr>
                            <th style="border:1px solid #ccc; padding:2px 8px;">Description</th>
                            <th style="border:1px solid #ccc; padding:2px 8px;">Code</th>
                            <th style="border:1px solid #ccc; padding:2px 8px;">Billed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- rows inserted by JS -->
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <div id="swo-prod-bundle-paging" style="margin-top: 10px;"></div>
            </div>
        </div>
    </div>

    <!-- ADD SWO BUNDLE OPTION MODAL -->
    <div id="addSwoModal" class="modal" style="display: none;">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header">
                ADD NEW BUNDLE OPTION
                <span class="close" onclick="closeModal('addSwoModal')">&times;</span>
            </div>
            <div class="modal-body">
                <?= input_4('option_name', 'Option Name', 'required', '', 'newSwoOptionInput') ?>
                <br>
                <div class="grid cols-2">
                    <?= submit_button('cancel', 'CANCEL', "closeModal('addSwoModal')") ?>
                    <?= submit_button('save', 'SAVE', "saveNewSwoOption()") ?>
                </div>
            </div>
            <div class="modal-footer">

            </div>
        </div>
    </div>

    <!-- Edit SWO Bundle Item Modal -->
    <div id="editSwoItemModal" class="modal">
        <div class="modal-content" style="max-width:400px;">
            <div class="modal-header">
                EDIT SWO ITEM
                <span class="close" onclick="closeSwoEditModal()">&times;</span>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editSwoItemId">
                <div>
                    <label>Code:</label>
                    <input type="text" id="editSwoCode" style="width:100%; margin-bottom:10px;">
                </div>
                <div>
                    <label>Description:</label>
                    <input type="text" id="editSwoDesc" style="width:100%; margin-bottom:10px;">
                </div>
                <div>
                    <label>Option:</label>
                    <select id="editSwoOption" style="width:100%; margin-bottom:10px;">
                        <option value=""></option>
                        <option value="PURCHASE">PURCHASE</option>
                        <option value="RENT">RENT</option>
                        <option value="RETURN">RETURN</option>
                        <option value="MAINTENANCE">MAINTENANCE</option>
                    </select>
                </div>
                <div>
                    <label>Criteria 1:</label>
                    <input type="text" id="editSwoCriteria1" style="width:100%; margin-bottom:10px;">
                </div>
                <div>
                    <label>Criteria 2:</label>
                    <input type="text" id="editSwoCriteria2" style="width:100%; margin-bottom:10px;">
                </div>
                <div style="text-align:right;">
                    <button onclick="closeSwoEditModal()">Cancel</button>
                    <button onclick="updateSwoItem()">Update</button>
                </div>
            </div>
        </div>
    </div>
    <!-- ✅ Delete SWO Item Confirmation Modal -->
    <div id="deleteSwoItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                Confirm Delete
                <span class="close" onclick="closeModal('deleteSwoItemModal')">&times;</span>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this SWO item?</p>
                <div style="text-align:right;">
                    <button onclick="closeModal('deleteSwoItemModal')">Cancel</button>
                    <button onclick="confirmDeleteSwoItem()">Delete</button>
                </div>
            </div>
        </div>
    </div>


    <script>
        const repeatSwoOrderModal = document.getElementById('repeat-swo-order-modal');
        const repeatSwoOrderButon = document.getElementById('repeat-swo-order-button');
        const confirmRepeatSwoOrderButton = document.getElementById('confirm-repeat-swo');

        const addSwoModal = document.getElementById('patient-swo');
        const swoSearchProcModal = document.getElementById('swo-search-proc');
        const swoForm = document.getElementById('swo-form');
        const swoButtons = document.getElementById('swo-buttons');

        const swoBarcodeInput = document.getElementById('swo-barcode');
        const newSwoBarcodeButton = document.getElementById('new-swo-barcode');
        const findSwoBarcodeButton = document.getElementById('find-swo-barcode-button');

        const tableOfSwoItems_tbody = document.querySelector("#list-of-swo-items tbody");


        //repeat order
        document.getElementById('repeat-swo-order-button').addEventListener('click', function () {
            // Show confirmation modal
            document.getElementById('repeat-swo-order-modal').style.display = 'block';
        });

        function repeatSwoOrder(barcode, patientAcc) {
            // Hide modal
            document.getElementById('repeat-swo-order-modal').style.display = 'none';

            // ✅ Send request to backend
            fetch('../modules/swo/repeatSwoOrder.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ barcode, patientAcc })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Fetch the updated list and show the new SWO
                        fetchAndDisplaySwo(patientAcc);
                        viewSwoDetails(data.newBarcode, patientAcc); // Replace with your actual view function
                    } else {
                        console.warn(`❌ Failed to repeat SWO: ${data.error}`);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function openSwo() {
            addSwoModal.style.display = 'block';
            swoForm.style.display = 'none';
            swoButtons.style.display = 'none';
            swoBarcodeInput.value = '';
            swoBarcodeInput.readonly = false;
            enableButton([findSwoBarcodeButton, newSwoBarcodeButton]);
        }


        function addSwoBarcode(patientId) {
            fetch('../modules/swo/createSwoBarcode.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    patientAcc: patientId
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        swoBarcodeInput.value = data.barcode;
                        swoBarcodeInput.readOnly = true;
                        disableButton([findSwoBarcodeButton, newSwoBarcodeButton]);

                        swoForm.style.display = 'block'; // Assuming form ID
                        swoButtons.style.display = 'block'; // Show buttons after barcode creation
                        tableOfSwoItems_tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No items found.</td></tr>'; // Clear previous items
                        fetchAndDisplaySwo(patientId); // Optional: refresh or show related info
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(err => console.error('Request Error:', err));
        }

        function saveSwo() {
            const barcode = swoBarcodeInput.value;
            fetchAndDisplaySwoItemsSummary(barcode);
            updateSwoBarcodeInformation(barcode);
            closeModal('patient-swo');
        }
        function updateSwoBarcodeInformation(barcode) {
            const fields = {
                p_insurance: 'p_insurance',
                s_insurance: 's_insurance',
                p_name: 'p-name',
                s_name: 's-name',
                p_phone: 'p-phone',
                s_phone: 's-phone',
                icd_code: 'icd-code',
                type: 'swo-type'
            };

            const formData = new FormData();
            formData.append('barcode', barcode);

            for (const [key, selector] of Object.entries(fields)) {
                let value;
                if (selector.startsWith('.')) {
                    value = document.querySelector(selector)?.value || '';
                } else {
                    value = document.getElementById(selector)?.value || '';
                }
                formData.append(key, value);
            }

            fetch('../modules/swo/updateSwoInfo.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    alert(data.success ? "SWO information updated." : "Update failed: " + (data.message || "Unknown error"));
                })
                .catch(err => {
                    console.error('Update error:', err);
                    alert("Something went wrong.");
                });
        }

        function fetchAndDisplaySwo(patientAcc, page = 1) {
            fetch(`../modules/swo/getSwo.php?patient_acc=${patientAcc}&page=${page}&limit=${barcodePerPage}`)
                .then(res => res.json())
                .then(data => {
                    const tbody = document.querySelector("#list-of-swo tbody");
                    const paginationDiv = document.getElementById("swoPagination");
                    tbody.innerHTML = '';
                    paginationDiv.innerHTML = '';

                    const barcodes = data.data || [];
                    const totalPages = data.totalPages || 1;
                    const total = data.total || 0;
                    barcodeCurrentPage = data.page || 1;

                    if (barcodes.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No SWO records found.</td></tr>';
                    } else {
                        barcodes.forEach(item => {
                            const row = document.createElement("tr");
                            row.onclick = function () {
                                document.querySelectorAll("#list-of-swo tbody tr").forEach(tr => {
                                    tr.style.background = '';
                                });

                                fetchAndDisplaySwoItemsSummary(item.barcode);
                                this.style.background = '#ccc';
                                const viewSwoBarcodeDetials = document.getElementById('view-swo-barcode-details')
                                //enableButton([viewBarcodeButton, repeatOrderButton]);
                                viewSwoBarcodeDetials.onclick = function () {
                                    viewSwoDetails(item.barcode, patientAcc);
                                }
                                //repeat order function
                                confirmRepeatSwoOrderButton.onclick = function () {
                                    console.log('repeat swo order');
                                    repeatSwoOrder(item.barcode, patientAcc);
                                }

                            };

                            row.ondblclick = function () {
                                viewSwoDetails(item.barcode, patientAcc);
                            };

                            row.innerHTML = `
                            <td style="text-decoration: underline; cursor: pointer;" onclick="viewSwoDetails(${item.barcode}, ${patientAcc})">${item.barcode}</td>
                            <td>${item.created_date || ''}</td>
                            <td>${item.created_by_name.substring(0, 10) || ''}</td>
                            <td>${item.status && item.status.toLowerCase() === '' ? '<b style="color:green;">PENDING</b>' : '<b style="color:red;">' + item.status.toUpperCase() +'</b>'}</td>
                            ${item.file
                                ? `<td style="cursor: pointer;" onclick="viewSwoPdf('${item.file}','${patientAcc}')" title="View File for ${item.barcode}">
                                <i class='bx bx-file'></i> 
                           </td>`
                                : `<td style="cursor: pointer;" onclick="uploadSwoBarcodeFile(${item.barcode}, ${patientAcc})" title="Upload File for ${item.barcode}">
                                <i class='bx bx-link'></i> 
                           </td>`
                            }
                            ${(["admin", "superadmin"].includes((role || "").toLowerCase()))
                                ? `<td><i class="fa-solid fa-trash" onclick="deleteSwoTicket('${item.barcode}', '${patientAcc}')"></i></td>`
                                : ""
                            }

                        `;

                            tbody.appendChild(row);
                        });
                    }

                    paginationDiv.innerHTML = `
                <div class="grid cols-3 table-footer-page">
                    <div class="flex-left"></div>
                    <div class="flex-center">
                        <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                            <button type="button" onclick="fetchAndDisplaySwo(${patientAcc}, 1)" ${barcodeCurrentPage == 1 ? 'disabled' : ''} title="First Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z" />
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplaySwo(${patientAcc}, ${barcodeCurrentPage - 1})" ${barcodeCurrentPage == 1 ? 'disabled' : ''} title="Previous Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z" />
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplaySwo(${patientAcc}, ${barcodeCurrentPage + 1})" ${barcodeCurrentPage == totalPages ? 'disabled' : ''} title="Next Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z" />
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplaySwo(${patientAcc}, ${totalPages})" ${barcodeCurrentPage == totalPages ? 'disabled' : ''} title="Last Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;

                })
                .catch(err => {
                    console.error("Failed to load SWO barcodes:", err);
                });

        }

        let swoItemsCurrentPage = 1;
        const swoPerPage = 5; // Items per page

        function fetchAndDisplaySwoItemsSummary(swo_id, page = 1) {
            swoItemsCurrentPage = page;

            //const itemSumListLoading = document.getElementById("itemSumListLoading"); // Make sure you have this loading element
            itemSumListLoading.style.display = 'block';

            const tbody = document.querySelector("#list-of-swo-items-sum tbody");
            const paginationDiv = document.getElementById("swoItemPagination");
            tbody.innerHTML = '';
            paginationDiv.innerHTML = '';

            fetch(`../modules/swo/getSwoItems.php?barcode=${swo_id}&page=${page}&limit=${swoPerPage}`)
                .then(res => res.json())
                .then(data => {
                    const items = data.items || [];
                    const totalPages = data.totalPages || 1;
                    const total = data.total || 0;

                    if (items.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">No items found.</td></tr>';
                    } else {
                        items.forEach(item => {
                            const row = document.createElement("tr");
                            row.innerHTML = `
                        <td style="border:1px solid #ccc; padding:2px 8px;">${item.code}</td>
                        <td style="border:1px solid #ccc; padding:2px 8px;">${item.desc}</td>
                    `;
                            tbody.appendChild(row);
                        });
                    }

                    paginationDiv.innerHTML = `
                <div class="grid cols-3 table-footer-page">
                    <div class="flex-left"></div>
                    <div class="flex-center">
                        <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                            <button onclick="fetchAndDisplaySwoItemsSummary('${swo_id}', 1)" ${swoItemsCurrentPage == 1 ? 'disabled' : ''}>⏮</button>
                            <button onclick="fetchAndDisplaySwoItemsSummary('${swo_id}', ${swoItemsCurrentPage - 1})" ${swoItemsCurrentPage == 1 ? 'disabled' : ''}>◀</button>
                            <button onclick="fetchAndDisplaySwoItemsSummary('${swo_id}', ${swoItemsCurrentPage + 1})" ${swoItemsCurrentPage == totalPages ? 'disabled' : ''}>▶</button>
                            <button onclick="fetchAndDisplaySwoItemsSummary('${swo_id}', ${totalPages})" ${swoItemsCurrentPage == totalPages ? 'disabled' : ''}>⏭</button>
                        </div>
                    </div>
                </div>
            `;

                    itemSumListLoading.style.display = 'none';
                })
                .catch(err => {
                    console.error("Failed to load SWO items:", err);
                    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">No items found.</td></tr>';
                    itemSumListLoading.style.display = 'none';
                });
        }

        function viewSwoDetails(barcode, patientAcc) {
            addSwoModal.style.display = 'block';
            swoBarcodeInput.value = barcode;
            swoBarcodeInput.readOnly = true;
            tableOfSwoItems_tbody.innerHTML = '';

            findSwoBarcode(patientAcc);
        }

        function findSwoBarcode(patientId) {
            const barcode = swoBarcodeInput.value;
            disableButton([findSwoBarcodeButton, newSwoBarcodeButton]); // disable buttons
            document.getElementById('swo-buttons').style.display = 'block';
            document.getElementById("swo-form").style.display = 'block'; // show the swo form

            fetch(`../modules/swo/getSwoInfo.php?id=${barcode}&patient_acc=${patientId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        const swoBarcode = data.data.barcode;
                        fetchAndDisplaySwoItems(swoBarcode);
                        get('#p_insurance').value = data.data.p_insurance || '';
                        get('#s_insurance').value = data.data.s_insurance || '';
                        get('#p-name').value = data.data.p_name || '';
                        get('#s-name').value = data.data.s_name || '';
                        get('#p-phone').value = data.data.p_phone || '';
                        get('#s-phone').value = data.data.s_phone || '';
                        get('#icd-code').value = data.data.icd_code || '';
                        get('#swo-type').value = data.data.type || '';
                    } else {
                        // Show "No record found" message in swo item list
                        const tbody = document.querySelector("#swo-items-list tbody");
                        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No record found.</td></tr>';
                    }
                })
                .catch(err => {
                    console.error('Error fetching swo info:', err);
                    const tbody = document.querySelector("#swo-items-list tbody");
                    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:red;">Error loading data.</td></tr>';
                });
        }
        function deleteSwoItem(id, barcode) {
            if (!confirm("Are you sure you want to delete this SWO item?")) return;

            fetch('../modules/swo/deleteItem.php', {
                method: 'POST',
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `id=${encodeURIComponent(id)}`
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Find the table row containing this SWO item
                        const icon = document.querySelector(`i[onclick="deleteSwoItem(${id}, ${barcode})"]`);
                        if (icon) {
                            const row = icon.closest('tr');
                            if (row) {
                                // Smooth fade-out before removal
                                row.style.transition = "opacity 0.4s ease";
                                row.style.opacity = "0";
                                setTimeout(() => row.remove(), 400);
                            }
                        }
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("Something went wrong while deleting SWO item.");
                });
        }



        function fetchAndDisplaySwoItems(barcode) {
            fetch(`../modules/swo/getSwoItems.php?barcode=${barcode}`)
                .then(res => res.json())
                .then(data => {
                    const tbody = document.querySelector("#list-of-swo-items tbody");
                    tbody.innerHTML = '';

                    const items = data.items || [];

                    if (items.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No items found.</td></tr>';
                    } else {
                        items.forEach(item => {
                            const row = document.createElement("tr");
                            row.innerHTML = `
                                <td contenteditable="true" data-column="code" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.code || ''}</td>
                                <td contenteditable="true" data-column="desc" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.desc || ''}</td>
                                <td contenteditable="true" data-column="option" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.option || ''}</td>
                                <td contenteditable="true" data-column="criteria_1" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_1 || ''}</td>
                                <td contenteditable="true" data-column="criteria_2" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_2 || ''}</td>
                                <td data-column="action" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">
                                <i class="bx bx-trash" onclick="deleteSwoItem(${item.id}, ${barcode})"></i>
                                </td>
                                `;
                            tbody.appendChild(row);
                        });

                        addEditableEvents();
                    }

                    function addEditableEvents() {
                        const editableCells = document.querySelectorAll('#list-of-swo-items td[contenteditable="true"]');
                        editableCells.forEach(cell => {
                            cell.addEventListener('blur', function () {
                                const id = this.dataset.id;
                                const column = this.dataset.column;
                                const value = this.innerText.trim();
                                updateDatabase(id, column, value);
                            });

                            cell.addEventListener('keydown', function (e) {
                                if (e.key === 'Enter') {
                                    e.preventDefault();
                                    this.blur();
                                }
                            });
                        });
                    }


                    function updateDatabase(id, column, value) {
                        fetch('../modules/swo/updateSwoItem.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id, column, value })
                        })
                            .then(res => res.json())
                            .then(data => {
                                if (!data.success) {
                                    console.error('Update failed:', data.error || 'Unknown error');
                                }
                            })
                            .catch(err => console.error('Fetch error:', err));
                    }
                })
                .catch(err => {
                    console.error("Failed to load SWO items:", err);
                    const tbody = document.querySelector("#list-of-items tbody");
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:red;">Error loading data.</td></tr>';
                });
        }

        function addSwoItem() {
            const form = document.getElementById('addSwoItemForm');
            const formData = new FormData(form);

            currentBarcode = swoBarcodeInput.value; // Get current barcode from input
            currentUsername = '<?= $_SESSION['username'] ?? '' ?>'; // Get username from
            // Example: If you need to add hidden barcode and username fields manually:
            formData.append('barcode', currentBarcode); // You must define this in your JS
            formData.append('username', currentUsername); // Also define from session or page

            fetch('../modules/swo/addSwoItem.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        form.reset();
                        // Optional: reload item list
                        fetchAndDisplaySwoItems(currentBarcode);
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => {
                    console.error("Request failed:", err);
                    alert("Something went wrong.");
                });
        }
        function addToSwo(code, desc) {
            const barcode = swoBarcodeInput.value;

            fetch('../modules/swo/addSwoItem.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    barcode: barcode,
                    code: code,
                    desc: desc,
                    option: '',
                    criteria_1: '',
                    criteria_2: ''
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        console.log(data.message);
                        fetchAndDisplaySwoItems(barcode); // optional if you want to reload the list
                        swoSearchProcModal.style.display = 'none'; // close the modal after adding
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(err => console.error('Request Error:', err));
        }

        function openSwoPreview() {
            const barcode = document.getElementById('swo-barcode').value;
            if (barcode.trim() !== '') {
                const url = `swo_preview.php?barcode=${encodeURIComponent(barcode)}`;
                window.open(url, '_blank'); // Open in a new tab
            } else {
                alert('Please enter a barcode.');
            }
        }
    </script>
    <script>
        function closeSwoEditModal(){
            document.getElementById('')
        }
    </script>
<?php } ?>