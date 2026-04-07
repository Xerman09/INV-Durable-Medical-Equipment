// It close the modal if the user click outside the modal content
window.onclick = function (event) {
    const myModal = document.getElementById('myModal');
    const addModal = document.getElementById('add-doctor');
    if (event.target === myModal) {
        myModal.style.display = 'none';
    }
    if (event.target === addModal) {
        addModal.style.display = 'none';
    }
}
let allDoctors = [];     // All doctors
let filteredDoctors = []; // Filtered subset to show
let currentPage = 1;
const doctorsPerPage = 10;

function fetchAllDoctors() {
    fetch('../modules/getDoctor.php?all=true')
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            allDoctors = data.doctors;
            filteredDoctors = [...allDoctors];
            renderPaginatedDoctors(1);
        });
}

function filterDoctors() {
    const search = document.getElementById("searchBar").value.trim().toUpperCase();

    filteredDoctors = allDoctors.filter(d => {
        const values = [
            `${d.last_name}, ${d.first_name} ${d.middle_name}`,
            d.street_address,
            d.city,
            d.state,
            d.zip,
            d.upin || '',
            d.npi || '',
            d.status
        ];
        return values.some(val => val.toUpperCase().includes(search));
    });

    renderPaginatedDoctors(1);
}

function renderPaginatedDoctors(page) {
    currentPage = page;
    const start = (page - 1) * doctorsPerPage;
    const end = start + doctorsPerPage;
    const pageDoctors = filteredDoctors.slice(start, end);
    renderDoctor(pageDoctors);
    renderPagination(page, Math.ceil(filteredDoctors.length / doctorsPerPage), filteredDoctors.length);
}


function renderPagination(page, totalPages, total) {
    const footer = document.querySelector('.container-footer');
    footer.innerHTML = `

            <div class="grid cols-3 table-footer-page">
                <div class="flex-left">
                    <button class="submit-button" type="button" onclick="openModal('add-doctor')">Add New</button>
                </div>
                <div class="flex-center">
                    <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                        <button type="button" onclick="renderPaginatedDoctors(1)" ${page == 1 ? 'disabled' : ''} title="First Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="renderPaginatedDoctors(${page - 1})" ${page == 1 ? 'disabled' : ''} title="Previous Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="renderPaginatedDoctors(${page + 1})" ${page == totalPages ? 'disabled' : ''} title="Next Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="renderPaginatedDoctors(${totalPages})" ${page == totalPages ? 'disabled' : ''} title="Last Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="flex-right"> 
                        &nbsp; page <input type="number" min="1" max="${totalPages}" value="${page}" style="width:40px;text-align:center;" onchange="renderPaginatedDoctors(this.value)">
                        of ${totalPages} (total ${total} doctors)
                </div>
            </div>
        `;
}

// Bind search bar event
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('searchBar').addEventListener('input', filterDoctors);
    fetchAllDoctors(); // Initial fetch
});
function editDoctor(id) {
    const doctor = allDoctors.find(doc => doc.id == id);
    if (!doctor) return alert("Doctor not found");

    const editForm = document.getElementById("editDoctorForm");

    const fieldMap = {
        "id": doctor.id,
        "last-name": doctor.last_name,
        "first-name": doctor.first_name,
        "middle-name": doctor.middle_name,
        "taxonomy": doctor.taxonomy,
        "street_add": doctor.street_address,
        "city": doctor.city,
        "state": doctor.state,
        "zip": doctor.zip,
        "phone": doctor.phone,
        "fax": doctor.fax,
        "initials": doctor.initials,
        "type": doctor.doctor_type,
        "email": doctor.email_add,
        "upin": doctor.upin,
        "medicaid": doctor.medicaid_no,
        "npi": doctor.npi,
        "tax_id": doctor.tax_id,
        "other_id": doctor.other_id,
        "qual": doctor.qual,
        "comments": doctor.comments
    };

    for (const [name, value] of Object.entries(fieldMap)) {
        const input = editForm.querySelector(`[name="${name}"]`);
        if (input) input.value = value;
    }

    // ✅ Set checkbox state based on doctor.status
    const statusCheckbox = editForm.querySelector('[name="status"]');
    if (statusCheckbox) {
        statusCheckbox.checked = (doctor.status != 'active'); // checked = inactive
    }

    // Show the edit modal
    document.getElementById("edit-doctor").style.display = "block";

    document.getElementById("created").textContent = doctor.created_date || 'N/A';
    document.getElementById("modified_date").textContent = doctor.modified_date || 'N/A';
    document.getElementById("modified_by").textContent = doctor.modified_by || 'N/A';
}

function deleteDoctor(id) {
    document.getElementById("delete-doctor").style.display = "block";
    const doctor = allDoctors.find(doc => doc.id == id);
    if (!doctor) return alert("Doctor not found");
    document.getElementById("delete-doctor").querySelector("#delete-doctor").textContent = `'${doctor.id} | ${doctor.last_name}, ${doctor.first_name} ${doctor.middle_name}'`;
    document.getElementById("doctor_id").value = doctor.id;

}
function closeModal(id) {
    document.getElementById(id).style.display = "none";
}
