<?php function patient_bundle_modal(){
    global $delivery_option?>
    <!-- LOOK UP BUNDLE MODAL -->
    <div id="select-bundle" class="modal" >
        <div class="modal-content" style="top: -8rem;">
            <div class="modal-header">
                SELECT BUNDLE
                <span class="close" onclick="closeModal('select-bundle')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid cols-2">
                    <div>
                        <?= select_no_label_with_add_button('', 'level1', 'openAddModal(0)') ?>
                        <?= select_no_label_with_add_button('', 'level2', 'openAddModal(1)') ?>
                        <?= select_no_label_with_add_button('', 'level3', 'openAddModal(2)') ?>
                        <?= select_no_label_with_add_button('', 'level4', 'openAddModal(3)') ?>
                        <?= select_no_label_with_add_button('', 'level5', 'openAddModal(4)') ?>
                    </div>
                    <div>
                        <button type="button" class="submit-button" id="delivery-search-button" onclick="openModal('delivery-search-proc-bundle')">
                            SELECT PROCEDURE
                        </button>
                    </div>
                </div>
                <div>
                    <div class="grid" style="grid-template-columns: 10% 10% 44% 20% 10%; margin-bottom: 0.5rem;">
                        <?= input_4('qty', 'QTY:', 'number', '', 'bundle-qty') ?>
                        <?= input_4('code', 'HCPC:', '', '',  'bundle-code') ?>
                        <?= input_4('desc', 'Description', '', 'required',  'bundle-desc') ?>
                        <?= select_1_sameval('bundle-option', 'Option:', $delivery_option) ?>
                        <button type="button" onclick="addBundleItem()">ADD</button>
                    </div>
                    <div class="table-wrapper">
                        <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-bundle-items">
                            <thead>
                                <tr>
                                    <th>Qty</th>
                                    <th>Code</th>
                                    <th>Description</th>
                                    <th>Option</th>
                                    <th>Billed</th>
                                    <th>Tax</th>
                                    <th>Amount</th>
                                    <?php if (canAccess(['admin', 'superadmin'])) { ?>
                                        <th>Actions</th>
                                    <?php }?>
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
                <button type="button" class="submit-button" onclick="addBundleToBarcode()">ADD BUNDLE</button>
            </div>
        </div>
    </div>
    <!-- SELECT PROD IN BUNDLE-->
    <div id="delivery-search-proc-bundle" class="modal">
        <div class="modal-content" style="top: -5rem;">
            <div class="modal-header">
                SEARCH PROCEDURE for bundle
                <span class="close" onclick="closeModal('delivery-search-proc-bundle')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid">
                    <div class="search">
                        <input type="text" id="searchBarBundle" class="search-bar"
                            placeholder="Search for a procedure's information..." onkeyup="filterProcedures()" />
                        <button type="submit" class="searchButton">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </div>
                <br>
                <style>

                </style>
                <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-procedures-bundle">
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
                    <div id="bundle-paging" style="margin-top: 10px;"></div>
                </div>
            </div>
        </div>
    </div>
    <!-- ✅ Modal -->
    <div id="addModal" class="modal" style="display: none;">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header">
                ADD NEW BUNDLE OPTION
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            <div class="modal-body">
                <?= input_4('option_name', 'Option Name', 'required', '', 'newOptionInput') ?>
                <br>
                <div class="grid cols-2">
                    <?= submit_button('cancel', 'CANCEL', "closeModal('addModal')") ?>
                    <?= submit_button('save', 'SAVE', "saveNewOption()") ?>
                </div>
            </div>
            <div class="modal-footer">

            </div>
        </div>
    </div>
    <!-- Edit Item Modal -->
    <div id="editItemModal" class="modal">
        <div class="modal-content" style="max-width:400px;">
            <div class="modal-header">
                EDIT ITEM
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editItemId">
                <div>
                    <label>Qty:</label>
                    <input type="number" id="editQty" style="width:100%; margin-bottom:10px;">
                </div>
                <div>
                    <label>Code:</label>
                    <input type="text" id="editCode" style="width:100%; margin-bottom:10px;">
                </div>
                <div>
                    <label>Description:</label>
                    <input type="text" id="editDesc" style="width:100%; margin-bottom:10px;">
                </div>
                <div>
                    <label>Option:</label>
                    <select id="editOption" style="width:100%; margin-bottom:10px;">
                        <option value="PURCHASE">PURCHASE</option>
                        <option value="RENT">RENT</option>
                        <option value="RETURN">RETURN</option>
                        <option value="MAINTENANCE">MAINTENANCE</option>
                    </select>
                </div>
                <div>
                    <label>Billed:</label>
                    <input type="number" id="editBilled" step="0.01" style="width:100%; margin-bottom:10px;">
                </div>
                <div style="text-align:right;">
                    <button onclick="closeEditModal()">Cancel</button>
                    <button onclick="updateItem()">Update</button>
                </div>
            </div>
        </div>
    </div>
    <!-- ✅ Delete Confirmation Modal -->
    <div id="deleteItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                Confirm Delete
                <span class="close" onclick="closeDeleteModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this item?</p>
                <div style="text-align:right;">
                    <button onclick="closeDeleteModal()">Cancel</button>
                    <button onclick="confirmDeleteItem()">Delete</button>
                </div>
            </div>
        </div>
    </div>
    <!-- ✅ Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                Success
                <span class="close" onclick="closeSuccessModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p id="successMessage"></p>
                <div style="text-align:right;">
                    <button onclick="closeSuccessModal()">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        async function addBundleToBarcode() {
            const bundleId = getSelectedBundleId(); // implement this
            const barcode = document.getElementById('barcode').value.trim();

            if (!bundleId) {
                alert('Please select a bundle first.');
                return;
            }
            if (!barcode) {
                alert('Please provide a barcode.');
                return;
            }

            try {
                const response = await fetch('../modules/delivery/addBundleToBarcode.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        bundle_id: bundleId,
                        barcode
                    })
                });

                const result = await response.json();

                if (result.success) {
                    //renderListOfItems(result.items); // ✅ update table
                    fetchAndDisplayItems(barcode);
                    closeModal('select-bundle'); // ✅ close modal after success
                } else {
                    alert(result.message || 'Failed to add bundle.');
                }
            } catch (error) {
                console.error('Error adding bundle:', error);
            }
        }

        function renderListOfItems(items) {
            const tbody = document.querySelector('#list-of-items tbody');
            tbody.innerHTML = '';

            if (!items || items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No items found.</td></tr>';
                return;
            }

            tbody.innerHTML = items.map(item => `
        <tr>
            <td>${item.qty}</td>
            <td>${item.hcpc}</td>
            <td>${item.description}</td>
            <td>${item.item_option}</td>
            <td>$${parseFloat(item.billed || 0).toFixed(2)}</td>
            <td>${parseFloat(item.tax || 0).toFixed(2)}</td>
            <td>${parseFloat(item.amount || 0).toFixed(2)}</td>
        </tr>
    `).join('');
        }

        function openSelectBundle() {
            // ✅ Reset all level selects to default
            for (let i = 1; i <= 5; i++) {
                const select = document.getElementById(`level${i}`);
                if (select) {
                    select.value = "";
                    if (i > 1) {
                        // Optional: Reset dependent selects
                        select.innerHTML = '<option value="">Select...</option>';
                    }
                }
            }
            // ✅ Reset bundle items table
            const bundleTableBody = document.querySelector("#list-of-bundle-items tbody");
            if (bundleTableBody) {
                bundleTableBody.innerHTML = `
            <tr>
                <td colspan="8" style="text-align:center;">Select a bundle to view items</td>
            </tr>
        `;
            }

            openModal('select-bundle');
            // Example: Show modal if needed
            // openModal('bundle-select-modal');
        }
    </script>
    <?php }?>