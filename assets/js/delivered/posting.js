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
document.addEventListener('DOMContentLoaded', function () {
    loadCategoryValues();
});

const barcodeInput = get('#barcode');
const deliveryDateInput = get('#delivery_date');
const statusInput = get('#status');
const deliveryByInput = get('#delivered_by');
const deliveryTruckInput = get('#delivery_truck');
const addDeliveryBarcode = get('#add-delivery-barcode');


function uploadBarcodeFile(barcode, viewPdf = 0) {
    openModal('upload-barcode-file');
    document.getElementById('upload-barcode-file-header').textContent = barcode;
    document.getElementById('barcodeId-upload').value = barcode;

    if (viewPdf === 1) {
        document.getElementById("uploadBtn").setAttribute("onclick", "submitUploadForm(1)");
    } else {
        document.getElementById("uploadBtn").setAttribute("onclick", "submitUploadForm()");
    }
}

// Attach form submit listener ONCE
document.getElementById('update-item-form').addEventListener('submit', function (e) {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);

    fetch('../modules/delivery/updateItemInfo.php', {
        method: 'POST',
        body: formData
    })
        .then(response => {
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const barcode = document.getElementById('barcode').value;
                fetchBarcodeItem(barcode);
                alert('Updated successfully!');
            } else {
                alert('❌ Error: ' + data.message);
            }
        })
        .catch(error => { });
});
document.getElementById('barcode').addEventListener('keydown', function (event) {
    if (event.key === 'Enter') {
        event.preventDefault(); // Prevent form submission if inside a form
        const barcode = this.value.trim();
        if (barcode) {
            fetchBarcodeItem(barcode);
        }
    }
});