
let swoBundleOptions = {};
let swoCurrentAddLevel = null;
let swoAllBundleItems = []; // Stores all bundle items from DB
let swoEditItemId = null;


function openSelectSwoBundle() {
    // ✅ Reset all level selects to default
    for (let i = 1; i <= 5; i++) {
        const swoSelect = document.getElementById(`swo-level${i}`);
        if (swoSelect) {
            swoSelect.value = "";
            if (i > 1) {
                // Optional: Reset dependent selects
                swoSelect.innerHTML = '<option value="">Select...</option>';
            }
        }
    }
    // ✅ Reset bundle items table
    const bundleTableBody = document.querySelector("#list-of-swo-bundle-items tbody");
    if (bundleTableBody) {
        bundleTableBody.innerHTML = `
            <tr>
                <td colspan="8" style="text-align:center;">Select a bundle to view items</td>
            </tr>
        `;
    }

    openModal('select-swo-bundle');
    // Example: Show modal if needed
    // openModal('bundle-select-modal');
}

const swoSelects = [
    document.getElementById('swo-level1'),
    document.getElementById('swo-level2'),
    document.getElementById('swo-level3'),
    document.getElementById('swo-level4'),
    document.getElementById('swo-level5')
];

// ✅ Load Bundle Options
async function loadSwoBundleOptions() {
    try {
        const res = await fetch('../modules/delivery/getSwoBundleOption.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            swoBundleOptions = buildSwoHierarchy(response.data);
            populateSelectSwoBundle(swoSelects[0], swoBundleOptions);
        } else {
            console.error('Error:', response.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
}

function buildSwoHierarchy(data) {
    const tree = {};
    data.forEach(item => {
        const parts = item.id.split('.');
        let current = tree;
        for (let i = 0; i < parts.length; i++) {
            if (!current[parts[i]]) {
                current[parts[i]] = {
                    _desc: (i === parts.length - 1) ? item.desc : null
                };
            }
            current = current[parts[i]];
        }
    });
    return tree;
}

function populateSelectSwoBundle(select, options) {
    select.innerHTML = '<option value="">Select...</option>';
    for (let key in options) {
        if (key !== '_desc') {
            const opt = document.createElement('option');
            opt.value = key;
            opt.textContent = options[key]._desc ? options[key]._desc : key;
            select.appendChild(opt);
        }
    }
}

function handleSwoChange(level) {
    let currentData = swoBundleOptions;

    for (let i = 0; i <= level; i++) {
        const value = swoSelects[i].value;
        if (value && currentData[value]) {
            currentData = currentData[value];
        } else {
            currentData = null;
            break;
        }
    }

    for (let i = level + 1; i < swoSelects.length; i++) {
        swoSelects[i].innerHTML = '<option value="">Select...</option>';
    }

    if (currentData && swoSelects[level + 1]) {
        populateSelectSwoBundle(swoSelects[level + 1], currentData);
    }

    // ✅ Clear table and render items for the new selection
    renderSWOBundleItems(getSelectedSwoBundleId());
}

// ✅ Modal Functions
function openSwoAddModal(level) {
    swoCurrentAddLevel = level;
    document.getElementById('newSwoOptionInput').value = '';
    document.getElementById('addSwoModal').style.display = 'block';
}

async function saveNewSwoOption() {
    const newDesc = document.getElementById('newSwoOptionInput').value.trim();
    if (!newDesc) {
        alert('Please enter a valid name');
        return;
    }

    closeModal('addSwoModal');

    // Build parent id parts from the currently selected levels
    const idParts = [];
    for (let i = 0; i < swoCurrentAddLevel; i++) {
        if (!swoSelects[i].value) {
            alert('Please select the parent option first.');
            return;
        }
        idParts.push(swoSelects[i].value);
    }

    // Traverse swoBundleOptions to reach the correct parent node
    let currentNode = swoBundleOptions;
    for (let i = 0; i < idParts.length; i++) {
        if (!currentNode || !currentNode[idParts[i]]) {
            alert('Invalid parent path. Please reselect the parent.');
            return;
        }
        currentNode = currentNode[idParts[i]];
    }

    // Compute the next numeric suffix based on existing child keys (excluding _desc)
    const childKeys = Object.keys(currentNode || {}).filter(k => k !== '_desc');
    let newSuffix;
    if (childKeys.length === 0) {
        newSuffix = '1';
    } else {
        childKeys.sort((a, b) => {
            const aNum = parseInt(a.split('.').pop(), 10);
            const bNum = parseInt(b.split('.').pop(), 10);
            return aNum - bNum;
        });
        const lastNum = parseInt(childKeys[childKeys.length - 1].split('.').pop(), 10);
        newSuffix = String(lastNum + 1);
    }

    const newId = idParts.length > 0 ? idParts.join('.') + '.' + newSuffix : newSuffix;

    try {
        const res = await fetch('../modules/swo/addSwoBundleOption.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: newId, desc: newDesc })
        });
        const result = await res.json();

        if (result.success) {
            // Update local tree
            currentNode[newSuffix] = { _desc: newDesc };

            // Update UI
            const option = document.createElement('option');
            option.value = newSuffix;
            option.textContent = newDesc;
            swoSelects[swoCurrentAddLevel].appendChild(option);
            swoSelects[swoCurrentAddLevel].value = newSuffix;

            handleSwoChange(swoCurrentAddLevel);
        } else {
            alert(result.message || 'Failed to add option.');
        }
    } catch (error) {
        console.error('Add error:', error);
        alert('An error occurred while adding the option.');
    }
}


// ✅ Get Selected Bundle ID
function getSelectedSwoBundleId() {
    const idParts = [];
    swoSelects.forEach(select => {
        if (select.value) idParts.push(select.value);
    });
    return idParts.join('.');
}
// ✅ Event Listeners
swoSelects.forEach((select, index) => {
    select.addEventListener('change', () => handleSwoChange(index));
});
// ✅ Initial Load
loadSwoBundleOptions();
loadSwoBundleItems();

// ✅ Load all swo bundle items
async function loadSwoBundleItems() {
    try {
        const res = await fetch('../modules/swo/getSwoBundleItem.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            swoAllBundleItems = response.data;
        } else {
            console.error('Error loading SWO bundle items:', response.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
}


async function addSwoBundleItem() {
    const code = document.getElementById('swo-bundle-code').value.trim();
    const desc = document.getElementById('swo-bundle-desc').value.trim();
    const option = document.getElementById('swo-bundle-option').value;
    const bundleId = getSelectedSwoBundleId(); // Make sure this function returns the selected ID

    if (!bundleId) {
        alert('Please select a bundle ID first.');
        return;
    }

    try {
        const res = await fetch('../modules/swo/addSwoBundleItem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                bundle_id: bundleId,
                code,
                desc,
                option,
                criteria_1: '',
                criteria_2: ''
            })
        });

        const result = await res.json();

        if (result.success) {
            alert('SWO item added successfully');
            if (result.data) {
                swoAllBundleItems.push(result.data); // Optional if you're keeping local state
            }
            renderSWOBundleItems(bundleId);
            get('#swo-bundle-code').value = '';
            get('#swo-bundle-desc').value = '';
            get('#swo-bundle-option').value = '';
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Error adding swo item:', error);
    }
}
// ✅ Render SWO bundle items in table
function renderSWOBundleItems(bundleId) {
    const tbody = document.querySelector('#list-of-swo-bundle-items tbody');
    tbody.innerHTML = '';

    if (!bundleId) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Select a bundle to view items</td></tr>`;
        return;
    }

    const filteredItems = swoAllBundleItems.filter(item => item.bundle_id === bundleId);

    if (filteredItems.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">No items found</td></tr>`;
        return;
    }

    filteredItems.forEach(item => {
        const row = document.createElement('tr');
        let actionButtons = '';

        if (canEditSWOBundleItem) {
            actionButtons = `
                <td>
                    <i class="bx bx-edit" onclick="openEditSWOModal(${item.id})"></i>
                    <i class="bx bx-trash" onclick="openSwoDeleteModal(${item.id})"></i>
                </td>
            `;
        } else {
            actionButtons = '<td></td>';
        }
        console.log('Rendering SWO item:', item);
        row.innerHTML = `
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.code || ''}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.desc || ''}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.option || ''}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_1 || ''}</td>
            <td style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_2 || ''}</td>
            ${actionButtons}
        `;

        tbody.appendChild(row);
    });
}
function openEditSWOModal(id) {
    const item = swoAllBundleItems.find(i => i.id == id);
    if (!item) return;

    editSwoItemId = id;
    document.getElementById('editSwoItemId').value = id;
    document.getElementById('editSwoCode').value = item.code;
    document.getElementById('editSwoDesc').value = item.desc;
    document.getElementById('editSwoOption').value = item.option;
    document.getElementById('editSwoCriteria1').value = item.criteria_1;
    document.getElementById('editSwoCriteria2').value = item.criteria_2;

    document.getElementById('editSwoItemModal').style.display = 'block';
}
async function updateSwoItem() {
    const hcpc = document.getElementById('editSwoCode').value.trim();
    const desc = document.getElementById('editSwoDesc').value.trim();
    const option = document.getElementById('editSwoOption').value;
    const criteria1 = document.getElementById('editSwoCriteria1').value.trim();
    const criteria2 = document.getElementById('editSwoCriteria2').value.trim();

    try {
        const res = await fetch('../modules/swo/updateSwoBundleItem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: editSwoItemId,
                code: hcpc,
                desc: desc,
                option: option,
                criteria_1: criteria1,
                criteria_2: criteria2
            })
        });
        const result = await res.json();

        if (result.success) {
            const index = swoAllBundleItems.findIndex(i => i.id == editSwoItemId);
            if (index !== -1) {
                swoAllBundleItems[index] = {
                    ...swoAllBundleItems[index],
                    code: hcpc,
                    desc: desc,
                    option: option,
                    criteria_1: criteria1,
                    criteria_2: criteria2
                };
            }
            renderSWOBundleItems(getSelectedSwoBundleId());
            closeModal('editSwoItemModal');
            alert('SWO item updated successfully');
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Update error:', error);
    }
}

let deleteSwoItemId = null;

function openSwoDeleteModal(id) {
    deleteSwoItemId = id;
    document.getElementById('deleteSwoItemModal').style.display = 'block';
}


async function confirmDeleteSwoItem() {
    try {
        const res = await fetch('../modules/swo/deleteSwoBundleItem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: deleteSwoItemId })
        });

        const result = await res.json();

        if (result.success) {
            alert('SWO item deleted successfully');
            swoAllBundleItems = swoAllBundleItems.filter(item => item.id != deleteSwoItemId);
            renderSWOBundleItems(getSelectedSwoBundleId()); // Make sure this function exists
            closeModal('deleteSwoItemModal');
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('SWO Delete error:', error);
        alert('An error occurred while deleting the item.');
    }
}
function addToSwoBundle(code, desc) {
    const bundleId = getSelectedSwoBundleId(); // This should return the selected bundle_id
    if (!bundleId) {
        alert("Please select a SWO bundle first.");
        return;
    }

    const payload = {
        bundle_id: bundleId,
        code: code,
        desc: desc,
        option: '',     // Default value
        criteria_1: '',         // Adjust if needed
        criteria_2: ''          // Adjust if needed
    };

    console.log("Sending to SWO:", payload);

    fetch('../modules/swo/addSwoBundleItem.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(response => {
            if (response.success) {
                // ✅ Optional: add locally if you have a list
                const data = response.data;
                swoAllBundleItems.push({
                    id: data.id,
                    bundle_id: data.bundle_id,
                    code: data.code,
                    desc: data.desc,
                    option: data.option,
                    criteria_1: data.criteria_1,
                    criteria_2: data.criteria_2
                });
                renderSWOBundleItems(bundleId); // Custom function to refresh UI

                closeModal('swo-search-proc-bundle'); // Adjust modal ID if different

            } else {
                alert(response.message || 'Failed to add item to SWO bundle.');
            }
        })
        .catch(err => {
            console.error('Error adding to SWO bundle:', err);
            alert('An error occurred while adding the item.');
        });
}
async function addBundleToSwo() {
    const bundleId = getSelectedSwoBundleId(); // ✅ Implement or reuse this function
    const barcode = document.getElementById('swo-barcode').value.trim();

    if (!bundleId) {
        alert('Please select a SWO bundle first.');
        return;
    }
    if (!barcode) {
        alert('Please provide a barcode.');
        return;
    }

    try {
        const response = await fetch('../modules/swo/addBundleToSwo.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                bundle_id: bundleId,
                barcode: barcode
            })
        });

        const result = await response.json();

        if (result.success) {
            // Optional: update table or UI with result.items if available
            fetchAndDisplaySwoItems(barcode); // ✅ Call to refresh item list
            closeModal('select-swo-bundle');   // ✅ Close modal after success
        } else {
            alert(result.message || 'Failed to add SWO bundle.');
        }
    } catch (error) {
        console.error('Error adding SWO bundle:', error);
    }
}
