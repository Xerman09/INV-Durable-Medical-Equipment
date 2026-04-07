
let allDiagnosis = [];       // All diagnosis records
let filteredDiagnosis = [];  // Filtered records for search
let currentPage = 1;
const diagnosisPerPage = 10;

function fetchAllDiagnosis() {
    fetch('../modules/getDiagnosisCode.php?all=true')
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            allDiagnosis = data.diagnoses;
            filteredDiagnosis = [...allDiagnosis];
            renderPaginatedDiagnosis(1);
        });
}

function filterDiagnosis() {
    const search = document.getElementById("searchBar").value.trim().toUpperCase();
    filteredDiagnosis = allDiagnosis.filter(diag => {
        const values = [
            diag.code,
            diag.description,
            diag.effective_date,
            diag.termination_date,
            diag.hide_this_code == 1 ? 'Yes' : 'No'
        ];
        return values.some(val => String(val || '').toUpperCase().includes(search));
    });
    renderPaginatedDiagnosis(1);
}

function renderPaginatedDiagnosis(page) {
    currentPage = page;
    const start = (page - 1) * diagnosisPerPage;
    const end = start + diagnosisPerPage;
    const pageDiagnosis = filteredDiagnosis.slice(start, end);
    renderDiagnosisTable(pageDiagnosis);
    renderDiagnosisPagination(page, Math.ceil(filteredDiagnosis.length / diagnosisPerPage), filteredDiagnosis.length);
}

function renderDiagnosisTable(list) {
    const tbody = document.querySelector('#list-of-diagnosis tbody');
    tbody.innerHTML = '';

    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No diagnosis records found.</td></tr>';
        return;
    }

    list.forEach(diag => {
        tbody.innerHTML += `
                <tr>
                    <td class="txt-ctr" style="border:1px solid #ccc; padding:8px;">${diag.code}</td>
                    <td style="border:1px solid #ccc; padding:8px;">${diag.description.toUpperCase()}</td>
                </tr>
            `;
    });
}

function renderDiagnosisPagination(page, totalPages, total) {
    const footer = document.querySelector('.container-footer');
    footer.innerHTML = `
            <div class="grid cols-3 table-footer-page">
                <div class="flex-left">
                </div>
                <div class="flex-center">
                    <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                        <button type="button" onclick="renderPaginatedDiagnosis(1)" ${page == 1 ? 'disabled' : ''} title="First Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="renderPaginatedDiagnosis(${page - 1})" ${page == 1 ? 'disabled' : ''} title="Previous Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="renderPaginatedDiagnosis(${page + 1})" ${page == totalPages ? 'disabled' : ''} title="Next Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="renderPaginatedDiagnosis(${totalPages})" ${page == totalPages ? 'disabled' : ''} title="Last Page">
                            <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
                                <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="flex-right"> 
                        &nbsp; page <input type="number" min="1" max="${totalPages}" value="${page}" style="width:40px;text-align:center;" onchange="renderPaginatedDiagnosis(this.value)">
                        of ${totalPages} (total ${total} diagnosis record)
                </div>
            </div>
        `;
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('searchBar').addEventListener('input', filterDiagnosis);
    fetchAllDiagnosis(); // Initial fetch
});