<?php
$delivery_option = [
    '',
    'PURCHASE',
    'RENT',
    'RETURN',
    'MAINTENANCE'
];
?>
<?php function delivery_modal()
{
    global $delivery_option; ?>

    <div id="patient-delivery" class="modal">
        <div class="modal-content" style="top: -8rem;">
            <div class="modal-header">
                <p>DELIVERY | <span id="patient_name_notes"></span></p>
            </div>
            <div class="modal-body">
                <div class="grid cols-2" style="margin:0 0 0.5rem">
                    <div>
                        <?= input_2('barcode', 'Barcode: ', 'number', '') ?>
                        <div class="grid cols-2" style="margin: 0 0.5rem 0 9rem;">
                            <?= submit_button('find-barcode-button', 'FIND') ?>
                            <?= submit_button('new-barcode', 'NEW') ?>
                        </div>
                    </div>
                    <div id="portal-number" class="hidden">
                        <?= input_2('note', 'Portal Number:', '', '', 'barcode-note'); ?>
                    </div>
                </div>
                <div class="delivery-form" id="delivery-form" style="display: none;">
                    <div>
                        <button type="button" class="submit-button" id="delivery-search-button"
                            onclick="openModal('delivery-search-proc')">
                            SEARCH
                        </button>
                        <button type="button" class="submit-button" id="delivery-search-button"
                            onclick="openSelectBundle()">
                            BUNDLE
                        </button>
                        <button type="button" class="submit-button" id="delivery-preview-button"
                            onclick="openDeliveryPreview()">
                            PREVIEW
                        </button>
                    </div>

                    <div class="grid" style="grid-template-columns: 10% 10% 44% 20% 10%;">
                        <?= input_4('qty', 'QTY:', 'number') ?>
                        <?= input_4('code', 'HCPC:') ?>
                        <?= input_4('desc', 'Description') ?>
                        <?= select_1_sameval('option', 'Option:', $delivery_option) ?>
                        <button type="button" onclick="addItem()">ADD</button>
                    </div>
                    <div class="table-wrapper">
                        <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-items">
                            <thead>
                                <tr>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Qty</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Code</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Description</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Option</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Billed</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Tax</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;">Amount</th>
                                    <th style="border:1px solid #ccc; padding:2px 8px;"></th>
                                </tr>

                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    <br>
                    <div class="grid cols-3">
                        <div>
                            <?= select_1('tax', 'TAX', ['Without Tax', 'With Tax'], '', ["closeModal('tax_value')", "openModal('tax_value')"]) ?>
                            <?= input_2('tax_value', 'TAX VALUE', '', '', '', '', '', '', 'tax_value_container') ?>
                        </div>
                        <div>
                            <p>COST: <span style="color: darkred;" id='cost-bill'></span></p>
                            <p>TOTAL COST: <span style="color: darkred;" id='total-bill'></span></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('cancel-edit-delivery', 'CANCEL', "closeModal('patient-delivery')") ?>
                    <?= submit_button('save-patient-delivery', 'SAVE', "saveDelivery()") ?>
                </div>
            </div>
        </div>
    </div>
    <div id="delivery-search-proc" class="modal" style="display: none;">
        <div class="modal-content" style="top: -5rem;">
            <div class="modal-header">
                SEARCH PROCEDURE
                <span class="close" onclick="closeModal('delivery-search-proc')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="grid">
                    <div class="search">
                        <input type="text" id="searchBarProd" class="search-bar"
                            placeholder="Search for a procedure's information..." onkeyup="filterProcedures()" />
                        <button type="submit" class="searchButton">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </div>
                <br>
                <style>

                </style>
                <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-procedures">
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
                    <div id="prod-paging" style="margin-top: 10px;"></div>
                </div>
            </div>
        </div>
    </div>
<?php } ?>


<?php function patient_modal()
{ ?>
    <!-- PATIENT NOTE -->
    <div id="patient-note" class="modal">
        <div class="modal-content" style="top: -3rem;">
            <div class="modal-header">
                PATIENT NOTE
                <span class="close" onclick="closeModal('patient-note')">&times;</span>
            </div>
            <div class="modal-body">
                <table class="table-1" style="width:100%; border-collapse:collapse;" id="list-of-patients-notes">
                    <div class="grid cols-2" style="padding: 2rem 0;">
                        <div>
                            <p>Patient Name: <span id="patient_name_notes"></span></p>
                        </div>
                        <div>
                            <button type="button" class="button-right-1" id="add-patient-note-button"
                                onclick="addPatientNotes('add-notes')">ADD NOTES</button>
                        </div>
                    </div>

                    <thead>
                        <tr>
                            <th colspan='2' style="border:1px solid #ccc; padding:2px 8px;">Created
                            </th>
                            <th rowspan='2' style="border:1px solid #ccc; padding:2px 8px;">Notes
                            </th>
                        </tr>
                        <tr>
                            <th width="20%" style="border:1px solid #ccc; padding:8px;">Date and
                                Time
                            </th>
                            <th width="10%" style="border:1px solid #ccc; padding:8px;">By</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <div id="notesPagination" style="margin-top: 10px;"></div>
            </div>
        </div>
    </div>

    <!-- ADD PATIENT NOTES MODAL -->
    <form id="addNotesForm">
        <input type="hidden" name="patient_id" id="note_patient_id">
        <div id="add-notes" class="modal">
            <div class="modal-content" style="width: 25rem;">
                <div class="modal-header">
                    ADD PATIENT NOTES
                    <span class="close" onclick="closeModal('add-notes')">&times;</span>
                </div>
                <div class="modal-body">
                    <?= textarea_1('notes', "Patient's Note", 'text', 'required') ?>
                </div>
                <div class="modal-footer">
                    <div class="two-button">
                        <button type="button" onclick="closeModal('add-notes')">CANCEL</button>
                        <input type="submit" name="add-notes" value="ADD">
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- ADD DOCTOR -->
    <style>
        .gap-2 {
            gap: 2%;
        }

        .line-1 {
            display: grid;
            grid-template-columns: 35% 30% 10% 19%;
        }

        .line-3 {
            display: grid;
            grid-template-columns: 50% 10% 25%;
        }

        .line-4 {
            display: grid;
            grid-template-columns: 30% 30% 30%;
        }

        .line-5 {
            display: grid;
            grid-template-columns: 30% 20% 45%;
        }

        .line-6 {
            display: grid;
            grid-template-columns: 30% 30% 30%;

        }

        .line-7 {
            display: grid;
            grid-template-columns: 30% 50% 15%;
        }

        .line-8 {
            display: grid;
            grid-template-columns: 30% 50%;
            padding: 0.5rem 0;
            font-size: 0.75rem;
        }
    </style>
    <form id="addDoctorForm" method="POST">
        <div id="add-doctor" class="modal" style="display: none;">
            <div class="modal-content" style="top: -3rem;">
                <div class="modal-header">
                    ADD DOCTOR
                    <span class="close" onclick="closeModal('add-doctor')">&times;</span>
                </div>
                <style>
                    .doctor-information {
                        display: grid;
                        grid-template-columns: 59% 39%;
                        gap: 2%;
                    }

                    .information-box {
                        padding: 0rem 1rem;
                    }
                </style>
                <div class="modal-body">
                    <?= add_doctor_modal() ?>
                </div>
                <div class="modal-footer">
                    <div class="patient-info-footer">
                        <button type="button" class="button-right-1" onclick="closeModal('add-doctor')">CANCEL</button>
                        <input type="submit" class="button-right-1" name="submit" value="SUBMIT">
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- ADD INSURANCE -->
    <form id="addInsuranceForm" method="POST">
        <div id="add-insurance" class="modal" style="display: none;">
            <div class="modal-content" style="top: -3rem;">
                <div class="modal-header">
                    ADD INSURANCE
                    <span class="close" onclick="closeModal('add-insurance')">&times;</span>
                </div>
                <div class="modal-body">
                    <?= add_insurance_modal() ?>
                </div>
                <div class="modal-footer">
                    <div class="patient-info-footer">
                        <button type="button" class="button-right-1" onclick="closeModal('add-insurance')">CANCEL</button>
                        <input type="submit" class="button-right-1" name="submit" value="SUBMIT">
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- ADD REF BY -->
    <form id="addRefByForm" method="POST">
        <div id="add-ref" class="modal" style="display: none;">
            <div class="modal-content" style="width: 30rem;">
                <div class="modal-header">
                    ADD REF BY:
                    <span class="close" onclick="closeModal('add-ref')">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="alert alert-refby" id="alertBox" style="display: none;">
                        <span class="closebtn" onclick="this.parentElement.style.display='none';">×</span>
                        Ref by already exists
                    </div>
                    <?= input_1('ref_by', 'Ref By:', 'text', 'required') ?>
                </div>
                <div class="modal-footer">
                    <div class="patient-info-footer">
                        <button type="button" class="button-right-1" onclick="closeModal('add-ref')">CANCEL</button>
                        <input type="submit" class="button-right-1" name="submit" value="SUBMIT">
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- ADD ROUTE -->
    <form id="addRouteForm" method="POST">
        <div id="add-route" class="modal" style="display: none;">
            <div class="modal-content" style="width: 30rem;">
                <div class="modal-header">
                    ADD ROUTE
                    <span class="close" onclick="closeModal('add-route')">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="grid cols-2">
                        <?= input_1('r1', 'Route 1', '', 'required') ?>
                        <?= input_1('r2', 'Route 2') ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="patient-info-footer">
                        <button type="button" class="button-right-1" onclick="closeModal('add-route')">CANCEL</button>
                        <input type="submit" class="button-right-1" name="submit" value="SUBMIT">
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- DELETE PATIENT MODAL -->
    <form id="deletePatientForm" method="POST" action="../modules/deletePatient.php">
        <div id="delete-patient" class="modal">
            <div class="modal-content" style="width: 25rem;">
                <div class="modal-header del-header">
                    DELETE PATIENT
                    <span class="close" onclick="closeModal('delete-patient')">&times;</span>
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
                        Are you sure you want to delete <span id="delete-patient-name"></span> from the list of
                        patients?
                    </div>
                    <input type="hidden" name="id" id="patient_id" value="">
                </div>

                <div class="modal-footer">
                    <div class="two-button">
                        <button type="button" onclick="closeModal('delete-patient')">CANCEL</button>
                        <input type="submit" name="delete" value="DELETE">
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- view barcode file -->

    <?php include_once 'upload_barcode_files.php'; ?>

    <script>
        function submitUploadForm(patient_id) {
            const form = document.getElementById('uploadBarcodeForm');
            const fileInput = document.getElementById('barcodeFile');
            const statusDiv = document.getElementById('upload-status');
            const successMessage = document.getElementById('success-message');
            const uploadBtn = document.getElementById('uploadBtn');

            const barcode = document.getElementById('barcodeId-upload').value;

            // Show spinner and disable button
            statusDiv.style.display = 'block';
            uploadBtn.disabled = true;
            successMessage.style.display = 'none';

            const formData = new FormData(form);
            fetch('../modules/delivery/uploadBarcodeFile.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    statusDiv.style.display = 'none';
                    uploadBtn.disabled = false;

                    if (data.success) {
                        successMessage.style.display = 'block';
                        form.reset();

                        viewPdf(data.filename, patient_id);
                        fetchAndDisplayBarcodes(patient_id);
                        // Optionally refresh the table or show uploaded file list
                        setTimeout(() => {
                            closeModal('upload-barcode-file');
                            successMessage.style.display = 'none';
                        }, 1500);
                    } else {
                        alert('Upload failed: ' + data.error);
                    }
                })
                .catch(error => {
                    statusDiv.style.display = 'none';
                    uploadBtn.disabled = false;
                    console.error('Error:', error);
                    alert('An error occurred while uploading.');
                });
        }

        function closeUploadModal(id) {
            document.getElementById(id).style.display = 'none';
            document.getElementById('uploadBarcodeForm').reset();
            document.getElementById('upload-status').style.display = 'none';
            document.getElementById('success-message').style.display = 'none';
            document.getElementById('uploadBtn').disabled = false;
        }
    </script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        (function ($) {
            $.fn.customFile = function () {
                return this.each(function () {
                    var $file = $(this).addClass('custom-file-upload-hidden'),
                        $wrap = $('<div class="file-upload-wrapper">'),
                        $input = $('<input type="text" class="file-upload-input" placeholder="No file chosen" readonly />'),
                        $button = $('<button type="button" class="file-upload-button">Select File</button>');

                    // Hide original input
                    $file.css({
                        position: 'absolute',
                        left: '-9999px'
                    });

                    // Build structure
                    $wrap.insertAfter($file).append($file, $input, $button);

                    // Open file dialog on button click
                    $button.click(function () {
                        $file.click();
                    });

                    // Update input on file select
                    $file.change(function () {
                        var filename = $file.val().split('\\').pop();
                        $input.val(filename).attr('title', filename);
                    });
                });
            };
        })(jQuery);

        // Initialize for the modal input
        $(document).ready(function () {
            $('#barcodeFile').customFile();
        });
    </script>
<?php } ?>