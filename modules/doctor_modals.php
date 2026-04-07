<?php
// modules/doctor_modals.php
?>

<!-- ADD DOCTOR MODAL -->
<form id="addDoctorForm" method="POST" action="../modules/addDoctor.php">
    <div id="add-doctor" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                ADD DOCTOR
                <span class="close" onclick="closeModal('add-doctor')">&times;</span>
            </div>
            <div class="modal-body">
                <span>
                    <input type="checkbox" id="status" name="status" style="margin-right: 5px;">
                    <label for="status">Doctor Inactive</label>
                </span>
                <div class="doctor-information">
                    <div class="information-box">
                        <div class="line-1 gap-2">
                            <?= input_1('last-name', 'Last Name:', 'text', 'required') ?>
                            <?= input_1('first-name', 'First Name:', 'text', 'required') ?>
                            <?= input_1('middle-name', 'MI:', 'text', '') ?>
                            <?= input_1('taxonomy', 'Taxonomy:', 'text') ?>
                        </div>
                        <div class="line-2 gap-2">
                            <?= input_1('street_add', 'Street Address:', 'text') ?>
                        </div>
                        <div class="line-3 gap-2">
                            <?= input_1('city', 'City:', 'text') ?>
                            <?= input_1('state', 'State:', 'text') ?>
                            <?= input_1('zip', 'Zip:', 'text') ?>
                        </div>
                        <div class="line-4 gap-2">
                            <?= input_1('phone', 'Phone:', 'text', '','','','phone-format') ?>
                            <?= input_1('fax', 'Fax:', 'text', input_class: 'fax-format') ?>
                        </div>
                        <div class="line-5 gap-2">
                            <?= input_1('initials', 'Initials:', 'text') ?>
                            <?= input_1('type', 'Doctor Type:', 'text') ?>
                            <?= input_1('email', 'Email Address:', 'email') ?>
                        </div>
                        <div class="line-6 gap-2">
                            <?= input_1('upin', 'UPIN:', 'text') ?>
                            <?= input_1('medicaid', 'Medicaid #:', 'text') ?>
                            <?= input_1('npi', 'NPI:', 'text', 'required') ?>
                        </div>
                        <div class="line-7 gap-2">
                            <?= input_1('tax_id', 'Tax ID:', 'text') ?>
                            <?= input_1('other_id', 'Other ID:', 'text') ?>
                            <?= input_1('qual', 'Qual:', 'text') ?>
                        </div>
                    </div>
                    <div class="information-box">
                        <?= textarea_1('comments', 'Comments:', 'text', 'rows="10"') ?>
                    </div>
                </div>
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

<!-- EDIT DOCTOR MODAL -->
<form id="editDoctorForm" method="POST" action="../modules/editDoctor.php">
    <div id="edit-doctor" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                DOCTOR INFORMATION
                <span class="close" onclick="closeModal('edit-doctor')">&times;</span>
            </div>
            <div class="modal-body">
                <input class="hidden" type="text" name="id" id="doctor-id">
                <span>
                    <input type="checkbox" id="status" name="status" style="margin-right: 5px;">
                    <label for="status">Doctor Inactive</label>
                </span>
                <div class="doctor-information">
                    <div class="information-box">
                        <div class="line-1 gap-2">
                            <?= input_1('last-name', 'Last Name:', 'text', 'required') ?>
                            <?= input_1('first-name', 'First Name:', 'text', 'required') ?>
                            <?= input_1('middle-name', 'MI:', 'text') ?>
                            <?= input_1('taxonomy', 'Taxonomy:', 'text') ?>
                        </div>
                        <div class="line-2 gap-2">
                            <?= input_1('street_add', 'Street Address:', 'text') ?>
                        </div>
                        <div class="line-3 gap-2">
                            <?= input_1('city', 'City:', 'text') ?>
                            <?= input_1('state', 'State:', 'text') ?>
                            <?= input_1('zip', 'Zip:', 'text') ?>
                        </div>
                        <div class="line-4 gap-2">
                            <?= input_1('phone', 'Phone:', 'number', '', '', '', 'phone-format') ?>
                            <?= input_1('fax', 'Fax:', 'text', '', '', '', 'fax-format') ?>
                        </div>
                        <div class="line-5 gap-2">
                            <?= input_1('initials', 'Initials:', 'text') ?>
                            <?= input_1('type', 'Doctor Type:', 'text') ?>
                            <?= input_1('email', 'Email Address:', 'email') ?>
                        </div>
                        <div class="line-6 gap-2">
                            <?= input_1('upin', 'UPIN:', 'text') ?>
                            <?= input_1('medicaid', 'Medicaid #:', 'text') ?>
                            <?= input_1('npi', 'NPI:', 'text', 'required') ?>
                        </div>
                        <div class="line-7 gap-2">
                            <?= input_1('tax_id', 'Tax ID:', 'text') ?>
                            <?= input_1('other_id', 'Other ID:', 'text') ?>
                            <?= input_1('qual', 'Qual:', 'text') ?>
                        </div>
                        <div class="line-8 gap-2">
                            <div class="info">Created: <span id="created"></span></div>
                            <div class="info">Modified: <span id="modified_date"></span> <span id="modified_by"></span></div>
                        </div>
                    </div>
                    <div class="information-box">
                        <?= textarea_1('comments', 'Comments:', 'text', 'rows="10"') ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="patient-info-footer">
                    <button type="button" class="button-right-1" onclick="closeModal('edit-doctor')">CANCEL</button>
                    <input type="submit" class="button-right-1" name="save" value="SAVE">
                </div>
            </div>
        </div>
    </div>
</form>

<!-- DELETE DOCTOR MODAL -->
<form id="deleteDoctorForm" method="POST" action="../modules/deleteDoctor.php">
    <div id="delete-doctor" class="modal" style="display: none;">
        <div class="modal-content" style="width: 25rem;">
            <div class="modal-header del-header">
                DELETE DOCTOR
                <span class="close" onclick="closeModal('delete-doctor')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="msg-1">
                    Are you sure you want to delete <span id="delete-doctor"></span> from the list of doctors?
                </div>
                <input type="hidden" name="id" id="doctor_id" value="">
            </div>
            <div class="modal-footer">
                <div class="two-button">
                    <button type="button" onclick="closeModal('delete-doctor')">CANCEL</button>
                    <input type="submit" name="delete" value="DELETE">
                </div>
            </div>
        </div>
    </div>
</form>
