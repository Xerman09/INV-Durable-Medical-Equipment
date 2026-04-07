function viewPdf(fileName, patientAcc) {
    const container = document.getElementById('filePreviewContainer');
    const modal = document.getElementById('file-preview-modal');
    const editFileButton = document.getElementById('edit-file');

    container.innerHTML = ''; // Clear previous preview
    const filePath = `../uploads/barcode_files/${fileName}`; // Adjust your path
    const fileExtension = fileName.split('.').pop().toLowerCase();

    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExtension)) {
        const img = document.createElement('img');
        img.src = filePath;
        img.alt = 'Image Preview';
        container.appendChild(img);
    } else if (fileExtension === 'pdf') {
        const iframe = document.createElement('iframe');
        iframe.src = filePath;
        container.appendChild(iframe);
    } else {
        container.textContent = 'Unsupported file type.';
    }

    const barcode = fileName.split('_')[0];
    document.getElementById('barcode-view').textContent = barcode;
    editFileButton.onclick = function() {
        uploadBarcodeFile(barcode, patientAcc);
    }
    modal.style.display = 'flex';
}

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
                if (typeof fetchAndDisplayBarcodes === 'function') {
                    fetchAndDisplayBarcodes(patient_id);
                }
                if (typeof uploadButton !== 'undefined' && uploadButton) {
                    uploadButton.style.display = 'none'; 
                }
                if (typeof viewButton !== 'undefined' && viewButton) {
                    viewButton.style.display = 'block'; 
                    viewButton.onclick = function() {
                        viewPdf(data.filename, patient_id);
                    }
                }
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