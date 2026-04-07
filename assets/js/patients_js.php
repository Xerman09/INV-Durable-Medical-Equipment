<?php function patient_js(){ 
    global $parent, $markup;?>
<script>
    /** STATE MANAGEMENT **/
    let allProcedures = [];
    let allFilteredProcedures = [];
    const tablesConfig = {
        procedures: {
            all: [],
            filtered: [],
            currentPage: 1,
            rowsPerPage: 10,
            tableId: 'list-of-procedures',
            paginationId: 'prod-paging',
            searchInputId: 'searchBarProd',
            allowAddToBundle: false // main table does NOT allow adding
        },
        bundle: {
            all: [],
            filtered: [],
            currentPage: 1,
            rowsPerPage: 10,
            tableId: 'list-of-procedures-bundle',
            paginationId: 'bundle-paging',
            searchInputId: 'searchBarBundle',
            allowAddToBundle: true // bundle search table allows adding
        },
        swo: {
            all: [],
            filtered: [],
            currentPage: 1,
            rowsPerPage: 10,
            tableId: 'list-of-swo-procedures',
            paginationId: 'swo-prod-paging',
            searchInputId: 'searchSwoBarBundle',
            allowAddToBundle: true // bundle search table allows adding
        },
        swo_bundle: {
            all: [],
            filtered: [],
            currentPage: 1,
            rowsPerPage: 10,
            tableId: 'list-of-swo-procedures-bundle',
            paginationId: 'swo-prod-bundle-paging',
            searchInputId: 'searchSwoBarBundleProcedures',
            allowAddToBundle: true // bundle search table allows adding
        }
    };

    /** FETCH DATA **/
    function fetchProcedures(configKey, apiUrl) {
        const config = tablesConfig[configKey];
        config.all = allProcedures;
        config.filtered = allFilteredProcedures;
        renderPaginatedProcedures(configKey, 1);
    }

    /** FETCH DATA **/
    function fetchProcedure() {
        return fetch('<?= $parent ?>modules/getProcedures.php?all=true')
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }

                if (Array.isArray(data.procedures)) {
                    allProcedures = data.procedures;
                    allFilteredProcedures = [...data.procedures];
                } else if (data.procedures && Array.isArray(data.procedures.all)) {
                    allProcedures = data.procedures.all;
                    allFilteredProcedures = [...data.procedures.all];
                } else {
                    console.error('Unexpected data format:', data);
                    alert('Failed to load procedures: Invalid response format.');
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('An error occurred while fetching procedures.');
            });
    }

    /** FILTER **/
    function filterProcedures(configKey) {
        const config = tablesConfig[configKey];
        const search = document.getElementById(config.searchInputId).value.trim().toUpperCase();

        config.filtered = config.all.filter(proc => {
            const values = [proc.description, proc.code, proc.purchase_price];
            return values.some(val => String(val || '').toUpperCase().includes(search));
        });

        renderPaginatedProcedures(configKey, 1);
    }

    /** PAGINATION + RENDER **/
    function renderPaginatedProcedures(configKey, page) {
        const config = tablesConfig[configKey];
        config.currentPage = page;

        const start = (page - 1) * config.rowsPerPage;
        const end = start + config.rowsPerPage;
        const pageData = config.filtered.slice(start, end);

        renderProceduresTable(configKey, pageData);
        renderProceduresPagination(configKey);
    }

    /** RENDER TABLE **/
    function renderProceduresTable(configKey, procList) {
        const config = tablesConfig[configKey];
        const tbody = document.querySelector(`#${config.tableId} tbody`);
        tbody.innerHTML = '';

        if (!procList || procList.length === 0) {
            tbody.innerHTML = '<tr><td colspan="14" style="text-align:center;">No procedure records found.</td></tr>';
            return;
        }

        const markupValue = <?= $markup ?>;
        const rows = procList.map(proc => {
            const numericPrice = parseFloat(proc.purchase_price) || 0;
            const reducedPrice = (numericPrice + (numericPrice * (markupValue / 100))).toFixed(2);
            const escapedDescription = proc.description.replace(/'/g, "\\'");

            let addButton = '';
            if (configKey === 'procedures') {
                addButton = `<td style="border:1px solid #ccc; padding:8px; text-align:center;">
                            <button class="add-button" onclick="addItemFromSearch('${proc.code}', '${escapedDescription}', '${reducedPrice}')">
                                <i class='bx bx-plus'></i>
                            </button>
                         </td>`;
            } else if (configKey === 'bundle') {
                addButton = `<td style="border:1px solid #ccc; padding:8px; text-align:center;">
                            <button class="add-button" onclick="addItemToBundle('${proc.code}', '${escapedDescription}', '${reducedPrice}')">
                                <i class='bx bx-plus'></i>
                            </button>
                         </td>`;
            } else if (configKey === 'swo') {
                addButton = `<td style="border:1px solid #ccc; padding:8px; text-align:center;">
                            <button class="add-button" onclick="addToSwo('${proc.code}', '${escapedDescription}', '${reducedPrice}')">
                                <i class='bx bx-plus'></i>
                            </button>
                         </td>`;
            } else if (configKey === 'swo_bundle') {
                addButton = `<td style="border:1px solid #ccc; padding:8px; text-align:center;">
                            <button class="add-button" onclick="addToSwoBundle('${proc.code}', '${escapedDescription}', '${reducedPrice}')">
                                <i class='bx bx-plus'></i>
                            </button>
                         </td>`;
            }

            return `
            <tr>
                <td style="border:1px solid #ccc; padding:8px;">${proc.code}</td>
                <td style="border:1px solid #ccc; padding:8px;">${proc.description}</td>
                <td style="border:1px solid #ccc; padding:8px;" class="txt-ctr">${reducedPrice && reducedPrice != 0 ? `$${reducedPrice}` : ''}</td>
                ${addButton}
            </tr>
        `;
        }).join('');

        tbody.innerHTML = rows;
    }


    /** RENDER PAGINATION **/
    function renderProceduresPagination(configKey) {
        const config = tablesConfig[configKey];
        const totalPages = Math.ceil(config.filtered.length / config.rowsPerPage);
        const page = config.currentPage;

        const footer = document.getElementById(config.paginationId);
        footer.innerHTML = `
        <div class="grid cols-3 table-footer-page">
            <div class="flex-center">
                <div class="paging" style="display:inline-flex; gap:4px; align-items:center;">
                    <button onclick="renderPaginatedProcedures('${configKey}', 1)" ${page == 1 ? 'disabled' : ''}>&laquo;</button>
                    <button onclick="renderPaginatedProcedures('${configKey}', ${page - 1})" ${page == 1 ? 'disabled' : ''}>&lt;</button>
                    <button onclick="renderPaginatedProcedures('${configKey}', ${page + 1})" ${page == totalPages ? 'disabled' : ''}>&gt;</button>
                    <button onclick="renderPaginatedProcedures('${configKey}', ${totalPages})" ${page == totalPages ? 'disabled' : ''}>&raquo;</button>
                </div>
            </div>
            <div class="flex-right">
                page <input type="number" min="1" max="${totalPages}" value="${page}" onchange="renderPaginatedProcedures('${configKey}', this.value)">
                of ${totalPages} (total ${config.filtered.length} records)
            </div>
        </div>`;
    }

    /** ADD ITEM TO BUNDLE **/

    /** INIT **/
    /** INIT **/
    document.addEventListener('DOMContentLoaded', async () => {

        Object.keys(tablesConfig).forEach(key => {
            const config = tablesConfig[key];
            document.getElementById(config.searchInputId)?.addEventListener('input', () => filterProcedures(key));
        });

        // Wait until allProcedures is fetched
        await fetchProcedure();

        // Now call the dependent fetches
        fetchProcedures('procedures', '<?= $parent ?>modules/getProcedures.php?all=true');
        fetchProcedures('bundle', '<?= $parent ?>modules/getProcedures.php?all=true');
        fetchProcedures('swo', '<?= $parent ?>modules/getProcedures.php?all=true');
        fetchProcedures('swo_bundle', '<?= $parent ?>modules/getProcedures.php?all=true');
    });

</script>
<?php } ?>