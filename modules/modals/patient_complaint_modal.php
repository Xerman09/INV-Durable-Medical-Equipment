<div id="patient-complaint" class="modal">
    <div class="modal-content" style="top: -8rem;">
        <div class="modal-header">
            <p>COMPLAINT | <span id="patient_name_notes"></span></p>
        </div>
        <div class="modal-body">
            <div class="grid cols-2" style="margin:0 0 0.5rem">
                <div>
                    <?= input_2('barcode', 'Barcode: ', 'number', '', 'complaint-barcode') ?>
                    <div class="grid cols-2" style="margin: 0 0.5rem 0 9rem;">
                        <?= submit_button('find-complaint-barcode-button', 'FIND') ?>
                        <?= submit_button('new-complaint-barcode', 'NEW') ?>
                    </div>
                </div>
                <div class="flex-right" style="gap: 1rem;" id="complaint-buttons">
                    <button type="button" class="submit-button" style="width: 6rem;" id="complaint-preview-button"
                        onclick="openComplaintPreview()">
                        PREVIEW
                    </button>
                </div>
            </div>
            <div class="complaint-form" id="complaint-form" style="display: none;">
                <div class="grid cols-3">
                    <?= input_4('response_date', 'RESPONSE DATE TO PATIENT', 'date') ?>
                    <?= input_4('response_time', 'RESPONSE TIME TO PATIENT', 'time') ?>
                    <?= input_4('written_notif_date', 'DATE OF WRITTEN NOTIF TO PATIENT', 'date') ?>
                </div>
                <?= textarea_4('complaint_description', 'Describe Complaint or Concern', 'style="height: 7.5rem;"') ?>
                <?= textarea_4('admin_action', 'Describe Complaint or Concern', 'style="height: 7.5rem;"') ?>
            </div>
        </div>
        <div class="modal-footer">
            <div class="two-button">
                <?= submit_button('cancel-edit-complaint', 'CANCEL', "closeModal('patient-complaint')") ?>
                <?= submit_button('save-patient-complaint', 'SAVE', "saveComplaint()") ?>
            </div>
        </div>
    </div>
</div>

<script>
    // ====== DOM ELEMENTS ======
    const repeatComplaintOrderModal = document.getElementById('repeat-complaint-order-modal');
    const repeatComplaintOrderButton = document.getElementById('repeat-complaint-order-button');
    const confirmRepeatComplaintOrderButton = document.getElementById('confirm-repeat-complaint');

    const addComplaintModal = document.getElementById('patient-complaint');
    const complaintSearchProcModal = document.getElementById('complaint-search-proc');
    const complaintForm = document.getElementById('complaint-form');
    const complaintButtons = document.getElementById('complaint-buttons');

    const complaintBarcodeInput = document.getElementById('complaint-barcode');
    const newComplaintBarcodeButton = document.getElementById('new-complaint-barcode');
    const findComplaintBarcodeButton = document.getElementById('find-complaint-barcode-button');

    const tableOfComplaintItems_tbody = document.querySelector("#list-of-complaint-items tbody");

    const complaintsPerPage = 10;
    let complaintCurrentPage = 1;

    // ====== HELPER FUNCTIONS ======
    function enableButton(buttons) {
        buttons.forEach(btn => btn && (btn.disabled = false));
    }

    function disableButton(buttons) {
        buttons.forEach(btn => btn && (btn.disabled = true));
    }

    function formatDateTimeToDDMMYYYY(dateTime) {
        if (!dateTime) return '';
        const d = new Date(dateTime);
        if (isNaN(d)) return '';
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}/${month}/${year}`;
    }

    function splitDateTime(dateTime) {
        if (!dateTime) return ['', ''];
        return dateTime.split(' ');
    }

    function get(selector) {
        return document.querySelector(selector);
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.style.display = 'none';
    }

    // ====== CORE FUNCTIONS ======
    function openComplaint() {
        addComplaintModal.style.display = 'block';
        complaintForm.style.display = 'none';
        complaintButtons.style.display = 'none';
        complaintBarcodeInput.value = '';
        complaintBarcodeInput.readOnly = false;
        enableButton([findComplaintBarcodeButton, newComplaintBarcodeButton]);
    }

    function addComplaintBarcode(patientId) {
        fetch('../modules/complaint/createComplaintBarcode.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ patientAcc: patientId })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    complaintBarcodeInput.value = data.barcode;
                    complaintBarcodeInput.readOnly = true;
                    disableButton([findComplaintBarcodeButton, newComplaintBarcodeButton]);

                    complaintForm.style.display = 'block';
                    complaintButtons.style.display = 'block';
                    fetchAndDisplayComplaints(patientId);
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(err => console.error('Request Error:', err));
    }

    function saveComplaint() {
        const barcode = complaintBarcodeInput.value;
        updateComplaintInformation(barcode);
        closeModal('patient-complaint');
    }

    function updateComplaintInformation(barcode) {
        const fields = {
            datetime_response_to_patient_date: 'response_date',
            datetime_response_to_patient_time: 'response_time',
            date_written_notif: 'written_notif_date',
            complaint_desc: 'complaint_description',
            admin_action: 'admin_action'
        };

        const formData = new FormData();
        formData.append('barcode', barcode);

        const responseDate = get(`#${fields.datetime_response_to_patient_date}`)?.value || '';
        const responseTime = get(`#${fields.datetime_response_to_patient_time}`)?.value || '';
        const datetimeResponse = responseDate && responseTime ? `${responseDate} ${responseTime}` : '';
        formData.append('datetime_response_to_patient', datetimeResponse);

        formData.append('date_written_notif', get(`#${fields.date_written_notif}`)?.value || '');
        formData.append('complaint_desc', get(`#${fields.complaint_desc}`)?.value || '');
        formData.append('admin_action', get(`#${fields.admin_action}`)?.value || '');

        formData.append('status', 'Pending');

        fetch('../modules/complaint/updateComplaintInformation.php', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                alert(data.success ? "Complaint information updated." : "Update failed: " + (data.error || "Unknown error"));
            })
            .catch(err => {
                console.error('Update error:', err);
                alert("Something went wrong.");
            });
    }

    function fetchAndDisplayComplaints(patientId, page = 1) {
        fetch(`../modules/complaint/getComplaints.php?patient_id=${patientId}&page=${page}&limit=${complaintsPerPage}`)
            .then(res => res.json())
            .then(data => {
                const tbody = document.querySelector("#list-of-complaints tbody");
                const paginationDiv = document.getElementById("complaintPagination");
                tbody.innerHTML = '';
                paginationDiv.innerHTML = '';

                const complaints = data.data || [];
                const totalPages = data.totalPages || 1;
                complaintCurrentPage = data.page || 1;

                if (complaints.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No complaint records found.</td></tr>';
                } else {
                    complaints.forEach(item => {
                        const row = document.createElement("tr");

                        row.innerHTML = `
                            <td>${item.barcode}</td>
                            <td class="txt-ctr">${formatDateTimeToDDMMYYYY(item.datetime_received) || ''}</td>
                            <td>${item.employee_receiving_concern?.substring(0, 10) || ''}</td>
                            <td>${item.status?.toLowerCase() === 'resolved'
                                ? '<b style="color:green;">RESOLVED</b>'
                                : '<b style="color:red;">PENDING</b>'
                            }</td>
                        `;

                        row.onclick = function () {
                            document.querySelectorAll("#list-of-complaints tbody tr").forEach(tr => {
                                tr.style.background = '';
                            });
                            this.style.background = '#ccc';
                            viewComplaintDetails(item.barcode, patientId);
                        };

                        row.ondblclick = function () {
                            viewComplaintDetails(item.barcode, patientId);
                        };

                        tbody.appendChild(row);
                    });
                }

                paginationDiv.innerHTML = `
                    <div class="grid cols-3 table-footer-page">
                        <div class="flex-left"></div>
                        <div class="flex-center">
                            <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                                <button type="button" onclick="fetchAndDisplayComplaints(${patientId}, 1)" ${complaintCurrentPage == 1 ? 'disabled' : ''} title="First Page">⏮</button>
                                <button type="button" onclick="fetchAndDisplayComplaints(${patientId}, ${complaintCurrentPage - 1})" ${complaintCurrentPage == 1 ? 'disabled' : ''} title="Previous Page">◀</button>
                                <button type="button" onclick="fetchAndDisplayComplaints(${patientId}, ${complaintCurrentPage + 1})" ${complaintCurrentPage == totalPages ? 'disabled' : ''} title="Next Page">▶</button>
                                <button type="button" onclick="fetchAndDisplayComplaints(${patientId}, ${totalPages})" ${complaintCurrentPage == totalPages ? 'disabled' : ''} title="Last Page">⏭</button>
                            </div>
                        </div>
                    </div>
                `;
            })
            .catch(err => {
                console.error("Failed to load complaints:", err);
            });
    }

    function viewComplaintDetails(barcode, patientAcc) {
        addComplaintModal.style.display = 'block';
        complaintBarcodeInput.value = barcode;
        complaintBarcodeInput.readOnly = true;
        findComplaint(patientAcc);
    }

    function findComplaint(patientId) {
        const barcode = get('#complaint-barcode').value;
        disableButton([findComplaintBarcodeButton, newComplaintBarcodeButton]);

        get('#complaint-buttons').style.display = 'block';
        get("#complaint-form").style.display = 'block';

        fetch(`../modules/complaint/getComplaintInfo.php?patient_id=${patientId}&barcode=${barcode}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    const complaint = data.data;
                    console.log(complaint.datetime_response_to_patient);
                    const [response_date, response_time] = splitDateTime(complaint.datetime_response_to_patient);
                    console.log(response_date); // "2025-08-08"
                    console.log(response_time); // "10:15:17"
                    get('#complaint-barcode').value = complaint.barcode || '';
                    get('#response_date').value = response_date || '';
                    get('#response_time').value = response_time || '';
                    get('#written_notif_date').value = complaint.date_written_notif || '';
                    get('#complaint_description').value = complaint.complaint_desc || '';
                    get('#admin_action').value = complaint.admin_action || '';
                }
            })
            .catch(err => {
                console.error('Error fetching complaint info:', err);
            });
    }
    function openComplaintPreview() {
        const barcode = document.getElementById('complaint-barcode').value;
        if (barcode.trim() !== '') {
            const url = `complaint_preview.php?barcode=${encodeURIComponent(barcode)}`;
            window.open(url, '_blank'); // Open in a new tab
        } else {
            alert('Please enter a barcode.');
        }
    }
</script>