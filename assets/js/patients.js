let noteCurrentPage = 1;
const notesPerPage = 10;

function fetchAndDisplayNotes(patientId, page = 1) {
    fetch(`../modules/getPatientNotes.php?patient_id=${patientId}&page=${page}&limit=${notesPerPage}`)
        .then(res => res.json())
        .then(data => {
            const tbody = document.querySelector("#list-of-patients-notes tbody");
            const paginationDiv = document.getElementById("notesPagination");
            tbody.innerHTML = '';
            paginationDiv.innerHTML = '';

            const notes = data.notes || [];
            const totalPages = data.totalPages || 1;
            const total = data.total || 0;
            noteCurrentPage = data.page || 1;

            // Render table rows
            if (notes.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">No notes found.</td></tr>';
            } else {
                notes.forEach(note => {
                    const row = document.createElement("tr");
                    row.innerHTML = `
                        <td style="border:1px solid #ccc; padding:2px 8px;">${note.created}</td>
                        <td style="border:1px solid #ccc; padding:2px 8px;">${note.created_by.substring(0, 10)}</td>
                        <td style="border:1px solid #ccc; padding:2px 8px;">${note.notes}</td>
                    `;
                    tbody.appendChild(row);
                });
            }

            // Render pagination UI
            paginationDiv.innerHTML = `
                <div class="grid cols-3 table-footer-page">
                    <div class="flex-left">
                                <button type="button" class="submit-button" id="add-patient-note-button" onclick="addPatientNotes('add-notes')">ADD NOTES</button>

                    </div>
                    <div class="flex-center">
                        <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                            <button type="button" onclick="fetchAndDisplayNotes(${patientId}, 1)" ${noteCurrentPage == 1 ? 'disabled' : ''} title="First Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z"/>
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplayNotes(${patientId}, ${noteCurrentPage - 1})" ${noteCurrentPage == 1 ? 'disabled' : ''} title="Previous Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z"/>
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplayNotes(${patientId}, ${noteCurrentPage + 1})" ${noteCurrentPage == totalPages ? 'disabled' : ''} title="Next Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/>
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplayNotes(${patientId}, ${totalPages})" ${noteCurrentPage == totalPages ? 'disabled' : ''} title="Last Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex-right"> 
                        &nbsp; page <input type="number" min="1" max="${totalPages}" value="${noteCurrentPage}" style="width:40px;text-align:center;" onchange="fetchAndDisplayNotes(${patientId}, this.value)">
                        of ${totalPages}
                    </div>
                </div>
            `;
        })
        .catch(err => {
            console.error("Failed to load notes:", err);
        });
}
function deleteBarcodeItem(id, barcode) {
    if (!confirm("Are you sure you want to delete this item?")) return;

    fetch('../modules/delivery/deleteItem.php', {
        method: 'POST',
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `id=${encodeURIComponent(id)}`
    })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Find the table row containing this item
                const icon = document.querySelector(`i[onclick="deleteBarcodeItem(${id}, ${barcode})"]`);
                if (icon) {
                    const row = icon.closest('tr');
                    if (row) {
                        // Smooth fade-out before removal
                        row.style.transition = "opacity 0.4s ease";
                        row.style.opacity = "0";
                        setTimeout(() => row.remove(), 400);
                    }
                }
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert("Something went wrong while deleting.");
        });
}



function fetchAndDisplayItems(barcode) {
    fetch(`../modules/getBarcodeItems.php?barcode=${barcode}`)
        .then(res => res.json())
        .then(data => {
            const tbody = document.querySelector("#list-of-items tbody");
            const costBillElement = document.getElementById("cost-bill");
            const totalBillElement = document.getElementById("total-bill");
            tbody.innerHTML = '';

            const items = data.items || [];
            const taxSelect = document.getElementById('tax');
            const taxRate = parseFloat(taxInput.value) / 100; // 9%

            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No items found.</td></tr>';
                costBillElement.textContent = '0.00';
                totalBillElement.textContent = '0.00';
            } else {
                items.forEach(item => {
                    const qty = parseFloat(item.qty) || 0;
                    const billed = parseFloat(item.billed) || 0;
                    const billAmount = billed;

                    const taxAmount = (taxSelect.value === '1') ? (billAmount * taxRate) : 0;
                    const totalAmount = qty * (billed + taxAmount);
                    const row = document.createElement("tr");
                    row.innerHTML = `
                        <td contenteditable="true" data-column="qty" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.qty}</td>
                        <td contenteditable="true" data-column="hcpc" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.hcpc}</td>
                        <td contenteditable="true" data-column="description" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.description}</td>
                        <td contenteditable="true" data-column="item_option" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.item_option}</td>
                        <td contenteditable="true" data-column="billed" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${item.billed}</td>
                        <td contenteditable="true" data-column="tax" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;" data-column="tax">${taxAmount.toFixed(2)}</td>
                        <td data-column="amount" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">${totalAmount.toFixed(2)}</td>
                        <td data-column="action" data-id="${item.id}" style="border:1px solid #ccc; padding:2px 8px;">
                        <i class="bx bx-trash" onclick="deleteBarcodeItem(${item.id}, ${barcode})"></i>
                        </td>
                        `;
                    tbody.appendChild(row);
                });

                updateTotals();
            }

            // ✅ Editable cell events
            const editableCells = document.querySelectorAll('#list-of-items td[contenteditable="true"]');
            editableCells.forEach(cell => {
                cell.addEventListener('blur', function () {
                    const id = this.dataset.id;
                    const column = this.dataset.column;
                    const value = this.innerText.trim();

                    if (column === 'qty' || column === 'billed') {
                        const row = this.closest('tr');
                        const qty = parseFloat(row.querySelector('[data-column="qty"]').innerText.trim()) || 0;
                        const billed = parseFloat(row.querySelector('[data-column="billed"]').innerText.trim()) || 0;
                        const billAmount = billed;

                        const taxAmount = (taxSelect.value === '1') ? (billAmount * taxRate) : 0;
                        const totalAmount = qty * (billed + taxAmount);
                        row.querySelector('[data-column="tax"]').innerText = taxAmount.toFixed(2);
                        row.querySelector('[data-column="amount"]').innerText = totalAmount.toFixed(2);

                        updateTotals();
                    }

                    updateDatabase(id, column, value);
                });

                cell.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.blur();
                    }
                });
            });

            function updateDatabase(id, column, value) {
                fetch('../modules/patients/updateItem.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, column, value })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.success) {
                            console.error('Update failed:', data.error || 'Unknown error');
                        }
                    })
                    .catch(err => console.error('Fetch error:', err));
            }

            function updateTotals() {
                let subtotal = 0;
                let totalTax = 0;

                document.querySelectorAll('#list-of-items tr').forEach(row => {
                    const qtyCell = row.querySelector('[data-column="qty"]');
                    const amountCell = row.querySelector('[data-column="billed"]');
                    const taxCell = row.querySelector('[data-column="tax"]');

                    if (amountCell) {
                        subtotal += parseFloat(amountCell.innerText.trim()) || 0;
                        subtotal = subtotal * qtyCell.innerText.trim() || 0;
                    }
                    if (taxCell) {
                        totalTax += parseFloat(taxCell.innerText.trim()) || 0;
                        totalTax = totalTax * qtyCell.innerText.trim() || 0;
                    }
                });

                const total = subtotal + totalTax;
                costBillElement.textContent = subtotal.toFixed(2);
                totalBillElement.textContent = total.toFixed(2);
            }
        })
        .catch(err => {
            console.error("Failed to load items:", err);
        });
}

function updateTaxStatus(barcode, taxValue) {
    return fetch('../modules/delivery/updateTax.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            barcode: barcode,
            tax: taxValue
        })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
            } else {
                console.error('❌ Failed to update tax:', data.error);
                throw new Error(data.error);
            }
        })
        .catch(err => {
            console.error('Fetch error:', err);
            throw err;
        });
}

function updateTaxAndRefresh(barcode, taxValue) {
    updateTaxStatus(barcode, taxValue)
        .then(() => {
            fetchAndDisplayItems(barcode);
        })
        .catch(err => {
            console.error('❌ Error updating tax:', err);
        });
}

// update tax value
const taxInput = document.getElementById('tax_value');

// Function to update the tax value in the database
function updateTaxValue() {
    const taxValue = taxInput.value.trim();
    const barcode = barcodeInput.value;
    if (taxValue === '') return;

    fetch('../modules/delivery/updateTaxValue.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            barcode: barcode,
            tax_value: taxValue
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                fetchAndDisplayItems(barcode);
            } else {
                console.error('Update failed:', data.error);
            }
        })
        .catch(error => console.error('Error:', error));
}

// Trigger on Enter key
taxInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault(); // Prevent form submit if inside a form
        updateTaxValue();
    }
});

// Trigger on blur (when leaving the input field)
taxInput.addEventListener('blur', updateTaxValue);



document.getElementById('tax').addEventListener('change', function () {
    const taxValue = this.value; // 0 or 1
    const barcode = document.getElementById('barcode').value;

    // Open/close modal based on selection
    if (taxValue === '1') {
        openModal('tax_value_container');
    } else {
        closeModal('tax_value_container');
    }

    // Update DB and refresh data
    updateTaxAndRefresh(barcode, taxValue);
});

let barcodeCurrentPage = 1;
const barcodePerPage = 5; // Adjust rows per page


function fetchAndDisplayBarcodes(patientAcc, page = 1) {
    fetch(`../modules/patients/getBarcode.php?patient_acc=${patientAcc}&page=${page}&limit=${barcodePerPage}`)
        .then(res => res.json())
        .then(data => {
            const tbody = document.querySelector("#list-of-deliver tbody");
            const paginationDiv = document.getElementById("barcodePagination");
            tbody.innerHTML = '';
            paginationDiv.innerHTML = '';

            const barcodes = data.barcodes || [];
            const totalPages = data.totalPages || 1;
            const total = data.total || 0;
            barcodeCurrentPage = data.page || 1;

            // Render table rows
            if (barcodes.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No barcodes found.</td></tr>';
            } else {
                barcodes.forEach(item => {
                    const row = document.createElement("tr");
                    row.onclick = function () {
                        // ✅ Reset all rows to default
                        document.querySelectorAll("#list-of-deliver tbody tr").forEach(tr => {
                            tr.style.background = '';
                        });

                        // ✅ Fetch summary for this barcode
                        fetchAndDisplayItemsSummary(item.barcode);

                        // ✅ Highlight the selected row
                        this.style.background = '#ccc';

                        const viewBarcodeButton = document.getElementById('view-barcode-details')
                        enableButton([viewBarcodeButton, repeatOrderButton]);
                        viewBarcodeButton.onclick = function () {
                            viewDeliveryDetails(item.barcode, patientAcc, item.tax, item.tax_value);
                        }

                        //repeat order function
                        confirmRepeatOrderButton.onclick = function () {
                            repeatOrder(item.barcode, patientAcc);

                        }

                    };

                    row.ondblclick = function () {
                        viewDeliveryDetails(item.barcode, '', item.tax, item.tax_value);
                    }
                    // Render row
                    row.innerHTML = `
                    <td style="text-decoration: underline; cursor: pointer;" onclick="viewDeliveryDetails(${item.barcode}, '', ${item.tax}, ${item.tax_value})">${item.barcode}</td>
                    <td style="font-size: 0.9rem;">${item.updated || '-'}</td>
                    <td style="font-size: 0.9rem;">${item.deliver_date || ''}</td>
                    <td>
                        ${item.status && item.status.toLowerCase() === 'delivered'
                            ? '<span style="color:darkgreen;"><b>DELIVERED</b></span>'
                            : '<span style="color:darkred;"><b>PENDING</b></span>'
                        }
                    </td>
                    <td>${item.order_taken_by_name ? item.order_taken_by_name.substring(0, 7) : ''}</td>
                    <td>${item.last_update_by_name ? item.last_update_by_name.substring(0, 7) : ''}</td>
                    ${item.file
                            ? `<td style="cursor: pointer;" onclick="viewPdf('${item.file}','${patientAcc}')" title="View File for ${item.barcode}">
                                <i class='bx bx-file'></i> 
                           </td>`
                            : `<td style="cursor: pointer;" onclick="uploadBarcodeFile(${item.barcode}, ${patientAcc})" title="Upload File for ${item.barcode}">
                                <i class='bx bx-link'></i> 
                           </td>`
                        }
                        ${((role || "").toLowerCase() === "admin" || (role || "").toLowerCase() === "superadmin")
                            ? `<td><i class="fa-solid fa-trash" onclick="deleteDeliveryTicket('${item.barcode}', '${patientAcc}')"></i></td>`
                            : ""
                        }

                `;


                    // ✅ Get dropdown inside this row
                    const statusDropdown = row.querySelector('.status-dropdown');

                    // ✅ Attach event listener ONLY if dropdown exists (status is Pending)
                    if (statusDropdown) {
                        statusDropdown.addEventListener('change', () => {
                            const newStatus = statusDropdown.value;

                            if (newStatus.toLowerCase() === 'delivered') {
                                showConfirmModal(() => {
                                    // ✅ User confirmed
                                    const statusCell = statusDropdown.parentElement;
                                    statusCell.innerHTML = '<span style="color:blue;">Updating...</span>';

                                    updateStatusToDelivered(item.barcode)
                                        .then(response => {
                                            if (response.success) {
                                                statusCell.innerHTML = '<span style="color:green;">Delivered</span>';
                                                row.querySelector('td:nth-child(3)').innerText = response.deliver_date;
                                                showAlert('Status updated to Delivered!', 'success');
                                            } else {
                                                showAlert('Failed: ' + response.error, 'error');
                                                revertToPending(statusCell);
                                            }
                                        })
                                        .catch(() => {
                                            showAlert('Server error while updating status.', 'error');
                                            revertToPending(statusCell);
                                        });

                                }, () => {
                                    // ❌ If user cancels
                                    statusDropdown.value = 'Pending';
                                });
                            } else {
                                statusDropdown.value = 'Pending'; // Block other status changes
                            }
                        });
                    }

                    tbody.appendChild(row);

                });
            }
            barcodeListLoading.style.display = 'none';

            // Render pagination UI
            paginationDiv.innerHTML = `
                <div class="grid cols-3 table-footer-page">
                    <div class="flex-left"></div>
                    <div class="flex-center">
                        <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                            <button type="button" onclick="fetchAndDisplayBarcodes(${patientAcc}, 1)" ${barcodeCurrentPage == 1 ? 'disabled' : ''} title="First Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z" />
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplayBarcodes(${patientAcc}, ${barcodeCurrentPage - 1})" ${barcodeCurrentPage == 1 ? 'disabled' : ''} title="Previous Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z" />
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplayBarcodes(${patientAcc}, ${barcodeCurrentPage + 1})" ${barcodeCurrentPage == totalPages ? 'disabled' : ''} title="Next Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z" />
                                </svg>
                            </button>
                            <button type="button" onclick="fetchAndDisplayBarcodes(${patientAcc}, ${totalPages})" ${barcodeCurrentPage == totalPages ? 'disabled' : ''} title="Last Page">
                                <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                    <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <!--
                    <div class="flex-right"> 
                        &nbsp; page <input type="number" min="1" max="${totalPages}" value="${barcodeCurrentPage}" style="width:40px;text-align:center;" onchange="fetchAndDisplayBarcodes(${patientAcc}, this.value)">
                        of ${totalPages} (total ${total} barcodes)
                    </div>
                    -->
                </div>
            `;
        })
        .catch(err => {
            console.error("Failed to load barcodes:", err);
        });

}

function showConfirmModal(onConfirm, onCancel) {
    // Create modal HTML
    const modal = document.createElement('div');
    modal.style.position = 'fixed';
    modal.style.top = '0';
    modal.style.left = '0';
    modal.style.width = '100%';
    modal.style.height = '100%';
    modal.style.background = 'rgba(0,0,0,0.5)';
    modal.style.display = 'flex';
    modal.style.justifyContent = 'center';
    modal.style.alignItems = 'center';
    modal.style.zIndex = '999999999'; // ✅ Apply to overlay

    modal.innerHTML = `
        <div style="background:#fff;padding:20px;border-radius:8px;text-align:center;min-width:250px;">
            <p>Are you sure you want to mark as Delivered?</p>
            <button id="confirmYes" style="margin-right:10px;">Yes</button>
            <button id="confirmNo">Cancel</button>
        </div>
    `;

    document.body.appendChild(modal);

    // ✅ Event handlers
    modal.querySelector('#confirmYes').addEventListener('click', () => {
        onConfirm();
        document.body.removeChild(modal);
    });
    modal.querySelector('#confirmNo').addEventListener('click', () => {
        onCancel();
        document.body.removeChild(modal);
    });
}

function updateStatusToDelivered(barcode) {
    return new Promise((resolve, reject) => {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000); // 10 sec timeout

        fetch('../modules/delivery/deliveredBarcode.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `barcode=${encodeURIComponent(barcode)}`,
            credentials: 'include', // ✅ if PHP session needed
            signal: controller.signal
        })
            .then(res => {
                clearTimeout(timeout);
                if (!res.ok) {
                    throw new Error(`HTTP error: ${res.status}`);
                }
                return res.json().catch(() => {
                    throw new Error('Invalid JSON response');
                });
            })
            .then(data => resolve(data))
            .catch(err => reject(err));
    });
}



// ✅ Helper: revert dropdown after error
function revertToPending(statusCell) {
    statusCell.innerHTML = `
        <select class="status-dropdown">
            <option value="Pending" selected>Pending</option>
            <option value="Delivered">Delivered</option>
        </select>`;
}
function showAlert(message, type = 'success') {
    const alertBox = document.createElement('div');
    alertBox.style.position = 'fixed';
    alertBox.style.top = '20px';
    alertBox.style.right = '20px';
    alertBox.style.padding = '10px 15px';
    alertBox.style.color = '#fff';
    alertBox.style.borderRadius = '5px';
    alertBox.style.zIndex = '999999';
    alertBox.style.fontFamily = 'Arial';
    alertBox.style.background = type === 'success' ? 'green' : 'red';
    alertBox.innerText = message;

    document.body.appendChild(alertBox);

    setTimeout(() => {
        document.body.removeChild(alertBox);
    }, 2000);
}


function viewDeliveryDetails(barcode, patientAcc, tax, tax_value = '') {
    document.getElementById('patient-delivery').style.display = 'block';
    barcodeInput.value = barcode;
    barcodeInput.readOnly = true;
    tableOfItems_tbody.innerHTML = '';
    taxInput.value = tax_value;

    findBarcode(patientAcc);

    const taxSelect = document.getElementById('tax');
    // ✅ Force select to show correct option
    if (String(tax) === '1') {
        taxSelect.value = '1'; // With Tax
        openModal('tax_value_container');
    } else {
        taxSelect.value = '0'; // Without Tax
        closeModal('tax_value_container');
    }

}




let summaryItemsCurrentPage = 1;
const summaryPerPage = 5; // Items per page

function fetchAndDisplayItemsSummary(barcode, page = 1) {
    summaryItemsCurrentPage = page;

    itemSumListLoading.style.display = 'block';
    const tbody = document.querySelector("#list-of-deliver-item tbody");
    const paginationDiv = document.getElementById("summaryItemPagination");
    tbody.innerHTML = '';
    paginationDiv.innerHTML = '';

    fetch(`../modules/getBarcodeItems.php?barcode=${barcode}&page=${page}&limit=${summaryPerPage}`)
        .then(res => res.json())
        .then(data => {

            const items = data.items || [];
            const totalPages = data.totalPages || 1;
            const total = data.total || 0;

            // Render rows
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">No items found.</td></tr>';
            } else {
                items.forEach(item => {
                    const row = document.createElement("tr");
                    row.innerHTML = `
                        <td style="border:1px solid #ccc; padding:2px 8px;">${item.hcpc}</td>
                        <td style="border:1px solid #ccc; padding:2px 8px;">${item.description}</td>
                        <td style="border:1px solid #ccc; padding:2px 8px; text-align:center;">${item.qty}</td>
                    `;
                    tbody.appendChild(row);
                });
            }

            // Pagination UI
            paginationDiv.innerHTML = `
                <div class="grid cols-3 table-footer-page">
                    <div class="flex-left"></div>
                    <div class="flex-center">
                        <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                            <button onclick="fetchAndDisplayItemsSummary('${barcode}', 1)" ${summaryItemsCurrentPage == 1 ? 'disabled' : ''}>⏮</button>
                            <button onclick="fetchAndDisplayItemsSummary('${barcode}', ${summaryItemsCurrentPage - 1})" ${summaryItemsCurrentPage == 1 ? 'disabled' : ''}>◀</button>
                            <button onclick="fetchAndDisplayItemsSummary('${barcode}', ${summaryItemsCurrentPage + 1})" ${summaryItemsCurrentPage == totalPages ? 'disabled' : ''}>▶</button>
                            <button onclick="fetchAndDisplayItemsSummary('${barcode}', ${totalPages})" ${summaryItemsCurrentPage == totalPages ? 'disabled' : ''}>⏭</button>
                        </div>
                    </div>
                    <!--
                    <div class="flex-right"> 
                        &nbsp; page <input type="number" min="1" max="${totalPages}" value="${summaryItemsCurrentPage}" style="width:40px;text-align:center;" onchange="fetchAndDisplayItemsSummary('${barcode}', this.value)">
                        of ${totalPages} (total ${total} items)
                    </div>
                    -->
                </div>
            `;
            itemSumListLoading.style.display = 'none';

        })
        .catch(err => {
            console.error("Failed to load summary items:", err);
            tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">No items found.</td></tr>';
        });

}

function openDeliveryPreview() {
    const barcode = document.getElementById('barcode').value;
    if (barcode.trim() !== '') {
        const url = `preview.php?barcode=${encodeURIComponent(barcode)}`;
        window.open(url, '_blank'); // Open in a new tab
    } else {
        alert('Please enter a barcode.');
    }
}

function setupAutocomplete({ inputId, hiddenId, suggestionsBoxId, dataList, labelFn, onSelectFn }) {
    const inputEl = document.getElementById(inputId);
    const suggestionsBox = document.getElementById(suggestionsBoxId);
    const hiddenInput = document.getElementById(hiddenId);

    let lastValidItem = null;

    // 🔁 Re-trigger dropdown when input is focused
    inputEl.addEventListener('focus', function () {
        showSuggestions('');
    });

    // 🔤 On input event (filtering)
    inputEl.addEventListener('input', function () {
        const query = this.value.toLowerCase().trim();
        showSuggestions(query);
    });

    function showSuggestions(query) {
        suggestionsBox.innerHTML = '';
        lastValidItem = null;

        let filtered = [];

        if (!query) {
            // Show all items in alphabetical order if query is empty
            filtered = [...dataList].sort((a, b) =>
                labelFn(a).localeCompare(labelFn(b))
            );
        } else {
            // Filter the items based on query
            filtered = dataList.filter(item =>
                labelFn(item).toLowerCase().includes(query)
            );
        }

        if (filtered.length === 0) {
            const noRecordDiv = document.createElement('div');
            noRecordDiv.classList.add('autocomplete-item');
            noRecordDiv.textContent = 'No record found';
            noRecordDiv.style.color = '#999';
            noRecordDiv.style.fontStyle = 'italic';
            suggestionsBox.appendChild(noRecordDiv);

            suggestionsBox.classList.remove('hidden');
            if (hiddenInput) hiddenInput.value = '';
            return;
        }

        filtered.forEach(item => {
            const div = document.createElement('div');
            div.classList.add('autocomplete-item');

            const label = document.createElement('div');
            label.style.fontSize = '0.75rem';
            label.textContent = labelFn(item);
            div.appendChild(label);

            div.onclick = function () {
                inputEl.value = labelFn(item);
                if (hiddenInput) hiddenInput.value = item.id;
                suggestionsBox.classList.add('hidden');
                lastValidItem = item;
                if (onSelectFn) onSelectFn(item);
            };

            suggestionsBox.appendChild(div);
        });

        suggestionsBox.classList.remove('hidden');
    }

    // 🔒 Clear invalid input
    inputEl.addEventListener('blur', function () {
        setTimeout(() => {
            const match = dataList.find(item => labelFn(item) === inputEl.value.trim());
            if (!match) {
                inputEl.value = '';
                if (hiddenInput) hiddenInput.value = '';
                lastValidItem = null;
            }
        }, 150);
    });

    // 🧼 Hide suggestions on outside click
    document.addEventListener('click', function (e) {
        if (!e.target.closest(`#${inputId}`) && !e.target.closest(`#${suggestionsBoxId}`)) {
            suggestionsBox.classList.add('hidden');
        }
    });
}


function setupDualAutocomplete({ baseId, dataList, labelFn, onSelectFn }) {
    setupAutocomplete({
        inputId: baseId,
        hiddenId: `${baseId}SelectedId`,
        suggestionsBoxId: `${baseId}Suggestions`,
        dataList,
        labelFn,
        onSelectFn
    });

    setupAutocomplete({
        inputId: `edit-${baseId}`,
        hiddenId: `edit-${baseId}SelectedId`,
        suggestionsBoxId: `edit-${baseId}Suggestions`,
        dataList,
        labelFn,
        onSelectFn
    });
}

function openDelivery() {
    document.getElementById('patient-delivery').style.display = 'block';
    document.getElementById('portal-number').style.display = 'none';
    delivery_form.style.display = 'none';
    barcodeInput.value = '';
    barcodeInput.readOnly = false;
    enableButton([findBarcodeButton, newBarcodeButton]);
    tableOfItems_tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No notes found.</td></tr>';
}


document.getElementById('repeat-order-button').addEventListener('click', function () {
    // Show confirmation modal
    document.getElementById('repeat-order-modal').style.display = 'block';
});

document.getElementById('cancel-repeat').addEventListener('click', function () {
    // Hide modal
    document.getElementById('repeat-order-modal').style.display = 'none';
});

function repeatOrder(barcode, patientAcc) {
    // Hide modal
    document.getElementById('repeat-order-modal').style.display = 'none';

    // ✅ Send request to backend
    fetch('../modules/delivery/repeatOrder.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ barcode, patientAcc })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                //alert(`✅ Order repeated successfully! New Barcode: ${data.newBarcode}`);
                fetchAndDisplayBarcodes(patientAcc);
                viewDeliveryDetails(data.newBarcode);

                // Optional: reload data or redirect
                // window.location.reload();
            } else {
                //alert(`❌ Failed to repeat order: ${data.error}`);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            //alert('An error occurred while repeating the order.');
        });

};

function saveDelivery() {
    const barcode = barcodeInput.value;
    fetchAndDisplayItemsSummary(barcode);
    closeModal('patient-delivery');
}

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
