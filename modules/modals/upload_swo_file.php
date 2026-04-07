<!-- VIEW SWO FILE -->
<?php function upload_swo_file() {?>
<div id="swo-file-preview-modal" class="modal">
    <div class="modal-content" style="height: 90vh; top: -8rem;">
        <div class="modal-header">
            VIEW SWO FILE
            <span class="close" onclick="closeModal('swo-file-preview-modal')">&times;</span>
        </div>
        <div class="modal-body" style="height: 600px;">
            <p><b>BARCODE: </b><span id="swo-barcode-view"></span></p>
            <p><b>CLIENT NAME:</b><span id="patient_name_notes"></span></p>
            <br>
            <div>
                <div id="swoFilePreviewContainer" style="text-align:center;"></div>
            </div>
        </div>
        <div class="modal-footer flex-right">
            <?= submit_button('edit-swo-file', 'EDIT FILE'); ?>
        </div>
    </div>
</div>

<!-- UPLOAD SWO FILE -->
<div id="upload-swo-file-modal" class="modal">
    <div class="modal-content" style="width: 30rem;">
        <div class="modal-header">
            <p>UPLOAD SWO FILE TO <span id="upload-swo-file-header" style="font-weight:bold;"></span></p>
            <span class="close" onclick="closeModal('upload-swo-file-modal')">&times;</span>
        </div>

        <div class="modal-body">
            <form id="uploadSwoForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="swoFile">Choose PDF/Image file:</label>
                    <input type="file" id="swoFile" name="swoFile" accept="application/pdf,image/jpeg,image/png" required>
                </div>
                <input type="hidden" id="swoBarcode-upload" name="barcode">
            </form>
            <div id="swo-upload-status" style="display:none; text-align:center; margin-top:10px;">
                <div class="spinner"></div>
                <p>Uploading... Please wait</p>
            </div>
            <div id="swo-success-message" class="success-message" style="display:none;">File uploaded successfully!</div>
        </div>

        <div class="modal-footer">
            <div class="two-button">
                <?= submit_button('', 'CANCEL', "closeModal('upload-swo-file-modal')") ?>
                <?= submit_button('swo-upload-btn', 'UPLOAD', "") ?>
            </div>
        </div>
    </div>
</div>
<?php } ?>
