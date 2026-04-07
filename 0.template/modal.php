<div id="id" class="modal display">
    <div class="modal-content" style="top: -8rem;">
        <div class="modal-header">
            <p>SWO | <span id="patient_name_notes"></span></p>
            <span class="close" onclick="closeModal('add-patient')">&times;</span>
        </div>
        <div class="modal-body">

        </div>
        <div class="modal-footer">
            <div class="two-button">
                <?= submit_button('cancel-edit-swo', 'CANCEL', "closeModal('patient-swo')") ?>
                <?= submit_button('save-patient-swo', 'SAVE', "saveDelivery()") ?>
            </div>
        </div>
    </div>
</div>