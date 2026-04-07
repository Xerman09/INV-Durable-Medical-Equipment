    <!-- VIEW FILE -->
    <div id="file-preview-modal" class="modal">
        <div class="modal-content" style="height: 90vh; top: -8rem;">
            <div class="modal-header">
                VIEW PDF
                <span class="close" onclick="closeModal('file-preview-modal')">&times;</span>
            </div>
            <div class="modal-body" style="height: 600px;">
                <p><b>BARCODE: </b><span id="barcode-view"></span></p>
                <p><b>PATIENT NAME:</b><span id="patient_name_notes"></span></p>
                <br>
                <div>
                    <div id="filePreviewContainer" style="text-align:center;"></div>
                </div>
            </div>
            <div class="modal-footer flex-right">
                <?= submit_button('edit-file', 'EDIT FILE'); ?>
            </div>
        </div>
    </div>

    <div id="upload-barcode-file" class="modal">
        <div class="modal-content" style="width: 30rem;">
            <!-- Modal Header -->
            <div class="modal-header">
                <p>UPLOAD FILE TO <span id="upload-barcode-file-header" style="font-weight:bold;"></span></p>
                <span class="close" onclick="closeUploadModal('upload-barcode-file')">&times;</span>
            </div>

            <!-- Modal Body -->
            <div class="modal-body">
                <form id="uploadBarcodeForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="barcodeFile">Choose PDF/Image file:</label>
                        <input type="file" id="barcodeFile" name="barcodeFile" accept="application/pdf,image/jpeg,image/png" required>
                    </div>
                    <input type="hidden" id="barcodeId-upload" name="barcode">
                </form>
                <div id="upload-status" style="display:none; text-align:center; margin-top:10px;">
                    <div class="spinner"></div>
                    <p>Uploading... Please wait</p>
                </div>
                <div id="success-message" class="success-message" style="display:none;">File uploaded successfully!</div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer">
                <div class="two-button">
                    <?= submit_button('', 'CANCEL', "closeModal('upload-barcode-file')") ?>
                    <?= submit_button('uploadBtn', 'UPLOAD', "") ?>
                </div>
            </div>
        </div>
    </div>