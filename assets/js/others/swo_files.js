function viewSwoPdf(fileName, clientAcc) {
    const container = document.getElementById('swoFilePreviewContainer');
    const modal = document.getElementById('swo-file-preview-modal');
    const editFileButton = document.getElementById('edit-swo-file');

    container.innerHTML = '';
    const filePath = `../uploads/swo_files/${fileName}`;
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
    document.getElementById('swo-barcode-view').textContent = barcode;

    editFileButton.onclick = function () {
        uploadSwoBarcodeFile(barcode, clientAcc); // You should define this function as needed
    };

    modal.style.display = 'flex';
}

function submitUploadSwoForm(client_id) {
    const form = document.getElementById('uploadSwoForm');
    const fileInput = document.getElementById('swoFile');
    const statusDiv = document.getElementById('swo-upload-status');
    const successMessage = document.getElementById('swo-success-message');
    const uploadBtn = document.getElementById('swo-upload-btn');
    const barcode = document.getElementById('swoBarcode-upload').value;

    statusDiv.style.display = 'block';
    uploadBtn.disabled = true;
    successMessage.style.display = 'none';

    const formData = new FormData(form);
    fetch('../modules/swo/uploadBarcodeFile.php', {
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

                viewSwoPdf(data.filename, client_id);

                if (typeof fetchAndDisplaySwo === 'function') {
                    fetchAndDisplaySwo(client_id);
                }

                if (typeof swoUploadButton !== 'undefined' && swoUploadButton) {
                    swoUploadButton.style.display = 'none';
                }

                if (typeof swoViewButton !== 'undefined' && swoViewButton) {
                    swoViewButton.style.display = 'block';
                    swoViewButton.onclick = function () {
                        viewSwoPdf(data.filename, client_id);
                    };
                }

                setTimeout(() => {
                    closeModal('upload-swo-file-modal');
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
function uploadSwoBarcodeFile(barcode, viewPdf = 0) {
    openModal('upload-swo-file-modal');
    document.getElementById('upload-swo-file-header').textContent = barcode;
    document.getElementById('swoBarcode-upload').value = barcode;

    if (viewPdf === 1) {
        document.getElementById("swo-upload-btn").setAttribute("onclick", "submitUploadSwoForm(1)");
    } else {
        document.getElementById("swo-upload-btn").setAttribute("onclick", `submitUploadSwoForm(${viewPdf})`);
    }
}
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

// Initialize the plugin when the modal opens
$(document).ready(function () {
    $('#swoFile').customFile();
});