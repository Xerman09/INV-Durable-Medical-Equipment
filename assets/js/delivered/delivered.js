const uploadButton = document.getElementById('upload-delivery-barcode');
const viewButton = document.getElementById('view-delivery-barcode');
const tbody = document.querySelector("#list-of-items tbody");
const categoryInput = get('#category');
document.addEventListener('DOMContentLoaded', () => {
    const input_note = document.getElementById('barcode-note');

    function updateNote() {
        const note = input_note.value.trim();
        const barcode = document.getElementById('barcode').value; // optionally get a barcode ID if needed

        console.log(note);
        console.log(barcode);
        // Optional: prevent empty submissions
        if (note === '') return;

        fetch('../modules/delivery/updateBarcodeNote.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `note=${encodeURIComponent(note)}&barcode=${encodeURIComponent(barcode)}`
        })
            .then(res => res.text())
            .then(response => {
            })
            .catch(err => {
            });
    }

    // Trigger on Enter key
    input_note.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault(); // prevent form submission
            updateNote();
        }
    });

    // Trigger on losing focus
    input_note.addEventListener('blur', updateNote);
});

function loadCategoryValues() {
    fetch('../modules/delivery/getCategoryValue.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const categories = data.data;

                // Populate Status select
                populateSelect('status', categories.status);

                // Populate Delivered By select
                populateSelect('delivered_by', categories.delivered_by);

                // Populate Delivery Truck select
                populateSelect('delivery_truck', categories.delivery_truck);
            } else {
                console.error('Error:', data.message);
            }
        })
        .catch(error => console.error('Fetch error:', error));
}

// Helper function to populate select with blank first option
function populateSelect(selectId, optionsArray) {
    const select = document.getElementById(selectId);
    if (!select) return;

    // Add dynamic options
    optionsArray.forEach(value => {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = value;
        select.appendChild(option);
    });
}

function appendOption(selectId, value) {
    const select = document.getElementById(selectId);
    if (!select) return;

    // Create and append new option
    const option = document.createElement('option');
    option.value = value;
    option.textContent = value;
    select.appendChild(option);
}
function appendAndSelectOption(selectId, value) {
    const select = document.getElementById(selectId);
    if (!select) return;

    // Create and append new option
    const option = document.createElement('option');
    option.value = value;
    option.textContent = value;
    select.appendChild(option);

    // Set the new option as selected
    select.value = value;
}

function displayItem(barcode, delivery, items, patient) {
    displayDeliveryData(delivery, {
        status: statusInput,
        deliveryBy: deliveryByInput,
        deliveryTruck: deliveryTruckInput
    });
    tbody.innerHTML = '';

    document.getElementById('barcode-note').value = delivery.note;

    // Check if items exist
    // Update patient name notes
    const patient_full_name = `${patient.last_name}, ${patient.first_name} ${patient.middle_name || ''}`;
    const patient_address = `${patient.address}, ${patient.city}, ${patient.state}, ${patient.zip}`;
    get('#patient_name_notes').textContent = patient_full_name;
    get('#patient-name').textContent = patient_full_name;
    get('#patient-address').textContent = patient_address;
    get('#delivery-status').textContent = checkNull(delivery?.status);
    get('#barcode').readOnly = true;
    if (delivery.status == 'DELIVERED') {
        signature_pad.style.display = 'none';
        get('#delivered-by').textContent = checkNull(delivery?.delivered_by);
        get('#delivery-date').textContent = formatDateTimeToDDMMYYYY(delivery?.deliver_date);
    }
    if (!items || items.length === 0) {
        const row = document.createElement("tr");
        row.innerHTML = `
        <td colspan="12" style="text-align:center; padding:8px; border:1px solid #ccc;">
            No items available
        </td>
    `;
        tbody.appendChild(row);
    } else {
        items.forEach(item => {
            const qty = parseFloat(item.qty) || 0;
            const billed = parseFloat(item.billed) || 0;
            const billAmount = qty * billed;

            const row = document.createElement("tr");
            row.addEventListener("click", function () {
                // Reset all rows' background
                document.querySelectorAll("#list-of-items tbody tr").forEach(tr => {
                    tr.style.background = "#fff";
                });

                // Show details panel
                document.getElementById('item-add-details').style.display = 'block';
                document.getElementById('lot').value = item.lot || '';
                document.getElementById('serial_number').value = item.serial_number || '';
                document.getElementById('exp_date').value = item.exp_date || '';

                // Highlight selected row
                row.style.background = '#ccc';

                // Attach save button handler
                const saveButton = document.getElementById('update-item-info');
                saveButton.onclick = () => updateItemInfo(item.id);
            });

            row.innerHTML = `
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.hcpc}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.description}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.qty}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${formatDateOnly(item.updated_at)}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${formatDateOnly(delivery?.deliver_date)}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${checkNull(item.lot)}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${checkNull(item.exp_date)}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${checkNull(delivery?.delivered_by)}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${checkNull(delivery?.delivery_truck)}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${checkNull(item.serial_number)}</td>
        `;

            tbody.appendChild(row);


        });


    }
}

async function fetchBarcodeItem(barcode) {
    const url = `../modules/delivery/getDeliveryDetails.php?barcode=${encodeURIComponent(barcode)}`;

    try {
        const response = await fetch(url);

        // ✅ Clone the response to read the raw text without breaking json()
        const rawText = await response.clone().text();

        const data = await response.json();

        // ✅ Log passed parameters for debugging

        console.log(data);
        if (data.success && data.data.patient) {
            displayItem(barcode, data.data.delivery, data.data.items.data, data.data.patient);

            barcodeInput.value = barcode;
            console.log(data.data.delivery.status);
        } else {
            barcodeInput.value = barcode;
            tbody.innerHTML = '';
            tbody.innerHTML = '<td style="border:1px solid #ccc; padding:10px 8px; color: darkred; text-align: center; font-size: 1.25rem;" colspan="12">Barcode not found. Please check and try again.</div>';

        }
    } catch (error) {
        console.error("Error fetching patient data:", error);
    }

}

function updateItemInfo(id) {
    document.getElementById('item-id').value = id;
}

function displayDeliveryData(delivery, elements) {
    if (!delivery) {
        console.error('Delivery object is missing');
        return;
    }

    // Generic function to handle select dropdown updates
    function updateSelect(selectElement, value) {
        if (!selectElement || !value) return;

        const normalizedValue = value.toUpperCase();
        const optionExists = [...selectElement.options].some(opt => opt.value === normalizedValue);

        if (optionExists) {
            selectElement.value = normalizedValue;
        } else {
            const newOption = new Option(normalizedValue, normalizedValue);
            selectElement.add(newOption);
            selectElement.value = normalizedValue;
        }
    }

    // ✅ Update Status
    updateSelect(elements.status, delivery.status);

    // ✅ Update Delivery By
    updateSelect(elements.deliveryBy, delivery.delivered_by);

    // ✅ Update Delivery Truck
    updateSelect(elements.deliveryTruck, delivery.delivery_truck);
}


function closeUploadModal(id) {
    document.getElementById(id).style.display = 'none';
    document.getElementById('uploadBarcodeForm').reset();
    document.getElementById('upload-status').style.display = 'none';
    document.getElementById('success-message').style.display = 'none';
    document.getElementById('uploadBtn').disabled = false;
}

function addCategory(category) {
    get('#option').value = '';
    categoryInput.value = '';

    categoryInput.textContent = category.toUpperCase();
    get('#input-category').value = category;

    openModal('add-category');
}
