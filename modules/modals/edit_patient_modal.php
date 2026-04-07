<?php

function edit_patient_modal()
{
    global $gender;
    ?>

    <form id="editPatientForm" method="POST" action="../modules/editPatient.php">
        <div id="edit-patient" class="modal ">
            <div class="modal-content" style="top: -8rem; min-width: 60rem; width: 85rem;">
                <div class="modal-header">
                    PATIENT INFORMATION
                    <span class="close" onclick="closeModal('edit-patient')">&times;</span>
                </div>
                <div class="modal-body">
                    <!-- Patient Details Section -->
                    <div class="grid cols-2">
                        <div>
                            Account No: <input name="acc-no" id="patient-id" readonly>
                        </div>
                        <div class="grid cols-2">
                            <div class="flex-right">
                                <?= checkbox_1('status', 'PATIENT INACTIVE', '', 'patient-status') ?>
                            </div>
                            <?= select_no_label_with_add_button('status_2', 'status_2', '', 'status2-add-button') ?>
                        </div>
                    </div>

                    <style>
                        .body-1 input {}
                    </style>
                    <div class="grid cols-2">
                        <div class="drop-body-1">
                            <div class="input-name gap-2">
                                <?= input_1('last-name', 'Last Name:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required') ?>
                                <?= input_1('first-name', 'First Name:', 'text', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required') ?>
                                <?= input_1('middle-name', 'MI:', 'text', '') ?>
                            </div>
                            <div class="grid cols-4">
                                <?= input_1('birthdate', 'Birth Date:', 'date', 'style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();" required') ?>
                                <?= select_1('gender', 'Gender:', $gender) ?>
                                <?= input_1('height', 'Height:', 'text') ?>
                                <?= input_1('weight', 'Weight:', 'text') ?>
                            </div>
                            <div class="grid cols-2 pb-1rem">
                                <?= input_1('mc', 'Medicare:') ?>
                                <?= input_1('pa', 'Public Aide:') ?>
                            </div>
                            <div class="grid cols-2">
                                <?= input_autocomplete_with_add('mco', 'MCOs:', 'edit-mcoInput', 'edit-mcoSelectedId', 'edit-mcoSuggestions', 'Search for a Manage Care Ogranization...', "openModal('add-insurance'); formContext.insurance = 'edit';") ?>
                                <?= input_1('mco_no', 'MCOs No:') ?>
                            </div>
                            <div class="grid cols-3">
                                <?= input_1('phone', 'Phone Number:', '', 'required', '', '', 'phone-format') ?>
                                <?= input_1('alt_phone', 'Alt Phone Number', '', '', '', '', 'phone-format') ?>
                                <?= input_1('email', 'Email:', 'email') ?>
                            </div>
                            <div class="grid cols-1" style="margin-top: 0.5rem;">
                                Emergency Contact:
                            </div>
                            <div class="grid cols-3">
                                <?= input_1('emergency_name', 'Name:', '', 'required') ?>
                                <?= input_1('emergency_rel', 'Relationship', '', 'required') ?>
                                <?= input_1('emergency_no', 'Number:', '', 'requiired'); ?>
                            </div>
                            <div>
                            </div>
                            <div class="line-3 gap-2 pb-1rem" style="grid-template-columns: 40% 20% 14% 20%;">
                                <?= input_1('street-add', 'Street Address:', 'text'); ?>
                                <?= input_1('city', 'City:', 'text') ?>
                                <?= input_1('state', 'State:', 'text') ?>
                                <?= input_1('zip', 'Zip', 'text') ?>
                            </div>
                            <div class="grid cols-2 pb-1rem">
                                <?= input_autocomplete_with_add('ref_by', 'Ref By:', 'edit-refByInput', 'edit-refBySelectedId', 'edit-refBySuggestions', 'Search for a ref by...', "openModal('add-ref'); formContext.ref = 'edit';", '', 'required') ?>
                                <?= input_autocomplete_with_add('referring-dr', 'Doctor:', 'edit-refDoctorInput', 'edit-refSelectedDoctorId', 'edit-refDoctorSuggestions', 'Search for a doctor...', "openModal('add-doctor'); formContext.doctor = 'edit';", '', 'required') ?>
                            </div>
                            <div>
                                <?= input_autocomplete_with_add('route', 'Route:', 'edit-routeInput', 'edit-routeSelectedId', 'edit-routeSuggestions', 'Search for a route...', "openModal('add-route'); formContext.route = 'edit';", '', 'required') ?>
                            </div>
                            <div class="" style="padding-top: 0.3rem; font-size: 0.75rem;">
                                <p>Created: <span id="created_date" style="margin-right: 3rem;"></span>
                                    Modified:<span id="modified_date" style="margin-right: 1rem;"></span><span
                                        id="modified_by"></span></p>
                            </div>
                        </div>
                        <div class="drop-body-1" style="width: 100%;">
                            <div class="controller">
                                <div class="controller-header">
                                    <div class="buttons active" onclick="openController('delivery')">DELIVERY</div>
                                    <div class="buttons" onclick="openController('swo')">SWO</div>
                                    <div class="buttons" onclick="openController('other-swo')">OTHER SWO</div>
                                    <div class="buttons" onclick="openController('complaint')">COMPLAINT</div>
                                    <div class="buttons" onclick="openController('notes')">NOTE</div>
                                    <div class="buttons" onclick="openController('forms')">FORMS</div>
                                </div>
                                <!-- Delivery Section -->
                                <div class="controller-body" id="delivery" style="display: block;">
                                    <div class="grid cols-2">
                                        <div class="title">LIST OF DELIVERIES</div>
                                        <div class="grid cols-3" style="margin-bottom: 0.5rem;">
                                            <button type="button" class="submit-button"
                                                onclick="openDelivery()">DELIVERY</button>
                                            <button type="button" class="submit-button" id="view-barcode-details"
                                                onclick="">
                                                VIEW
                                            </button>
                                            <?= submit_button('repeat-order-button', 'REPEAT ORDER') ?>
                                        </div>
                                    </div>
                                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                        id="list-of-deliver">
                                        <thead>
                                            <tr>
                                                <th style="border:1px solid #ccc; padding:8px;">Barcode</th>
                                                <th style="border:1px solid #ccc; padding:8px;">Updated</th>
                                                <th style="border:1px solid #ccc; padding:8px;">Delivered</th>
                                                <th style="border:1px solid #ccc; padding:8px;">STATUS</th>
                                                <th style="border:1px solid #ccc; padding:8px;"></th>
                                                <th style="border:1px solid #ccc; padding:8px;"></th>
                                                <th style="border:1px solid #ccc; padding:8px;"></th>
                                                <?php if (canAccess(['admin', 'superadmin'])) { ?>
                                                    <th style="border:1px solid #ccc; padding:8px;"></th>
                                                <?php } ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                    <?= loading('loading-barcode-list') ?>
                                    <div id="barcodePagination" style="margin-top: 10px;"></div>
                                    <div class="table-wrapper" style="height: 150px;">
                                        <table class="table-1"
                                            style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                            id="list-of-deliver-item">
                                            <thead>
                                                <tr>
                                                    <th style="border:1px solid #ccc; padding:8px;">Code</th>
                                                    <th style="border:1px solid #ccc; padding:8px;">Description</th>
                                                    <th style="border:1px solid #ccc; padding:8px;">QTY</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            </tbody>
                                        </table>
                                        <?= loading('loading-item-sum-list') ?>
                                    </div>
                                    <div id="summaryItemPagination" style="margin-top: 10px;"></div>

                                </div>
                                <!-- SWO Section -->
                                <div class="controller-body" id="swo" style="display: none;">
                                    <div class="grid cols-2">
                                        <div class="title">LIST OF SWO</div>
                                        <div class="grid cols-3" style="margin-bottom: 0.5rem;">
                                            <button type="button" class="submit-button" onclick="openSwo()">SWO</button>
                                            <button type="button" class="submit-button" id="view-swo-barcode-details"
                                                onclick="">
                                                VIEW
                                            </button>
                                            <?= submit_button('repeat-swo-order-button', 'REPEAT SWO') ?>
                                        </div>
                                    </div>
                                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                        id="list-of-swo">
                                        <thead>
                                            <tr>
                                                <th style="border:1px solid #ccc; padding:8px;">Barcode</th>
                                                <th style="border:1px solid #ccc; padding:8px;">Created Date</th>
                                                <th style="border:1px solid #ccc; padding:8px;">Created By</th>
                                                <th style="border:1px solid #ccc; padding:8px;">STATUS</th>
                                                <?php if (canAccess(['admin', 'superadmin'])) { ?>
                                                    <th style="border:1px solid #ccc; padding:8px;"></th>
                                                <?php } ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                    <?= loading('loading-swo-list') ?>
                                    <div id="swoPagination" style="margin-top: 10px;"></div>
                                    <div class="table-wrapper" style="height: 150px;">
                                        <table class="table-1"
                                            style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                            id="list-of-swo-items-sum">
                                            <thead>
                                                <tr>
                                                    <th style="border:1px solid #ccc; padding:8px;">Code</th>
                                                    <th style="border:1px solid #ccc; padding:8px;">Description</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            </tbody>
                                        </table>
                                        <?= loading('loading-item-sum-list') ?>
                                    </div>
                                    <div id="swoItemPagination" style="margin-top: 10px;"></div>
                                </div>
                                <!-- Other SWO Section -->
                                <div class="controller-body" id="other-swo" style="display: none;">
                                </div>
                                <!-- COMPLAINT -->
                                <div class="controller-body" id="complaint" style="display: none;">
                                    <div class="grid cols-2">
                                        <div class="title">LIST OF COMPLAINT</div>
                                        <div class="grid cols-3" style="margin-bottom: 0.5rem;">
                                            <button type="button" class="submit-button"
                                                onclick="openComplaint()">CREATE</button>
                                            <button type="button" class="submit-button" id="view-complaint-barcode-details"
                                                onclick="">
                                                VIEW
                                            </button>
                                        </div>
                                    </div>
                                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                        id="list-of-complaints">
                                        <thead>
                                            <tr>
                                                <th style="border:1px solid #ccc; padding:8px;">Barcode</th>
                                                <th style="border:1px solid #ccc; padding:8px;">Created Date</th>
                                                <th style="border:1px solid #ccc; padding:8px;">Created By</th>
                                                <th style="border:1px solid #ccc; padding:8px;">STATUS</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                    <div id="complaintPagination" style="margin-top: 10px;"></div>

                                </div>
                                <!-- Notes Section -->
                                <div class="controller-body" id="notes" style="display: none;">
                                    <div class="grid cols-2">
                                        <div class="title">LIST OF NOTES</div>
                                        <div class="flex-right" style="margin-bottom: 0.5rem;">
                                            <button type="button" class="submit-button" id="add-patient-note-button"
                                                onclick="addPatientNotes('add-notes')">ADD NOTES</button>
                                        </div>
                                    </div>
                                    <table class="table-1" style="width:100%; border-collapse:collapse;"
                                        id="list-of-patients-notes">
                                        <thead>
                                            <tr>
                                                <th colspan='2' style="border:1px solid #ccc; padding:2px 8px; ">Created
                                                </th>
                                                <th rowspan='2' style="border:1px solid #ccc; padding:2px 8px;">Notes
                                                </th>
                                            </tr>
                                            <tr>
                                                <th width="20%" style="border:1px solid #ccc; padding:8px; width: 12.5rem;">
                                                    Date and
                                                    Time
                                                </th>
                                                <th width="10%" style="border:1px solid #ccc; padding:8px;">By</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                    <div id="notesPagination" style="margin-top: 10px;"></div>
                                </div>
                                <!-- Forms Section -->
                                <div class="controller-body" id="forms" style="display: none;">
                                    <table class="table-1" style="width:100%; border-collapse:collapse; font-size: 1rem;"
                                        id="list-of-forms">
                                        <thead>
                                            <tr>
                                                <th style="border:1px solid #ccc; padding:8px;">Description</th>
                                                <th style="width: 5rem; border:1px solid #ccc; padding:8px;">PDF</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>HOME ASSESSMENT EVALUATION</td>
                                                <td style="text-align: center;"><a href="" target="blank"
                                                        id="preview-home-assessment"><i
                                                            class="fa-solid fa-file-pdf"></i></a></td>
                                            </tr>
                                            <tr>
                                                <td>CUSTOMER ACKNOWLEDGEMENT</td>
                                                <td style="text-align: center;"><a href="" target="blank"
                                                        id="customer-acknowledgement"><i
                                                            class="fa-solid fa-file-pdf"></i></a></td>
                                            </tr>
                                            <tr>
                                                <td>REFERRAL /INTAKE FORM</td>
                                                <td style="text-align: center;"><a href="" target="blank"
                                                        id="referral-intake-form"><i class="fa-solid fa-file-pdf"></i></a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>


                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="flex-right">
                        <a href="" id="emr-button" target="_blank">
                            <button type="button" class="submit-button" style="margin-right: 1rem;">EMR</button>
                        </a>
                        <button type="button" class="submit-button" style="margin-right: 1rem;"
                            onclick="closeModal('edit-patient')">CANCEL</button>
                        <input type="submit" name='submit' class="submit-button" value="SAVE">
                    </div>
                </div>
            </div>
        </div>
    </form>
    <div id="add-status2-category" class="modal">
        <div class="modal-content" style="width: 35rem;">
            <div class="modal-header">
                <p> ADD <span id="status2-category"></span></p>
                <span class="close" onclick="closeModal('add-category')">&times;</span>
            </div>
            <div class="modal-body">
                <input class="hidden" name="category" id="status2-input-category">
                <?= input_4('status2-option', 'NEW ADDED OPTION', '', 'required') ?>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-category-button', 'CANCEL', "closeModal('add-status2-category')") ?>
                    <?= submit_button('add-status2-category-button', 'ADD') ?>
                </div>
            </div>
        </div>
    </div>
    <script>

        function addCategory(category) {
            categoryInput = document.getElementById('status2-category');
            get('#status2-option').value = '';
            categoryInput.value = '';

            categoryInput.textContent = `${category.toUpperCase()} STATUS`;
            get('#status2-input-category').value = category;

            openModal('add-status2-category');
        }
        document.getElementById('add-status2-category-button').addEventListener('click', function () {
            const category = document.getElementById('status2-input-category').value.trim();
            const option = document.getElementById('status2-option').value.trim();

            if (!category || !option) {
                alert('Both fields are required.');
                return;
            }

            const formData = new FormData();
            formData.append('category', category);
            formData.append('option', option);

            fetch('../modules/patients/addCategoryValue.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        document.getElementById('option').value = ''; // Clear input
                        closeModal('add-status2-category'); // Close modal
                        if (category == 'inactive') {
                            inactiveStatus.push(option);
                            appendAndSelectOptionStatus('status_2', option, 'inactive');

                        } else {
                            activeStatus.push(option);
                            appendAndSelectOptionStatus('status_2', option, 'active');
                        }
                        // Optionally refresh dropdown here
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        });



        // Wait until DOM is fully loaded
        document.addEventListener('DOMContentLoaded', function () {
            const checkbox = document.getElementById('patient-status');
            const status2AddButton = document.getElementById('status2-add-button');

            checkbox.addEventListener('change', () => {
                const isChecked = checkbox.checked;
                const newStatus = isChecked ? 'inactive' : 'active';
                const sourceList = isChecked ? inactiveStatus : activeStatus;

                status2AddButton.onclick = function () {
                    addCategory(newStatus);
                };
                populateSelectStatus('status_2', sourceList, newStatus);
            });

            // Optional: trigger initial setup
            checkbox.dispatchEvent(new Event('change'));
        });


        function appendAndSelectOptionStatus(selectId, value) {
            const select = document.getElementById('status_2');
            if (!select) return;

            // Create and append new option
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            select.appendChild(option);

            // Set the new option as selected
            select.value = value;
        }

        function populateSelectStatus(selectId, optionsArray, category) {
            const select = document.getElementById(selectId);
            if (!select) return;

            select.innerHTML = ''; // Clear existing options
            // Add blank option as the first
            const blankOption = document.createElement('option');
            blankOption.value = category.toUpperCase();
            blankOption.textContent = category.toUpperCase();
            select.appendChild(blankOption);

            // Add dynamic options
            optionsArray.forEach(value => {
                const option = document.createElement('option');
                option.value = value.toUpperCase();
                option.textContent = value.toUpperCase();
                select.appendChild(option);
            });
        }

    </script>
<?php } ?>