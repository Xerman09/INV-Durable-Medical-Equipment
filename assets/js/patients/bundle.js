let bundleOptions = {};
let currentAddLevel = null;
let allBundleItems = []; // Stores all bundle items from DB
let editItemId = null;
let deleteItemId = null;

const selects = [
    document.getElementById('level1'),
    document.getElementById('level2'),
    document.getElementById('level3'),
    document.getElementById('level4'),
    document.getElementById('level5')
];

// ✅ Load Bundle Options
async function loadBundleOptions() {
    try {
        const res = await fetch('../modules/delivery/getBundleOptions.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            bundleOptions = buildHierarchy(response.data);
            populateSelectBundle(selects[0], bundleOptions);
        } else {
            console.error('Error:', response.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
}

function buildHierarchy(data) {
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

function populateSelectBundle(select, options) {
    select.innerHTML = '<option value="">Select...</option>';

    const entries = [];

    for (let key in options) {
        if (key !== '_desc') {
            const label = options[key]._desc ? options[key]._desc : key;
            entries.push({ key, label });
        }
    }

    // Separate out "level5" if it exists
    const special = entries.filter(e => e.key === 'level5');
    const others = entries.filter(e => e.key !== 'level5');

    // Sort the rest alphabetically by label
    others.sort((a, b) => a.label.localeCompare(b.label));

    // Combine: level5 first, then the sorted rest
    const finalList = [...special, ...others];

    // Append to select
    finalList.forEach(e => {
        const opt = document.createElement('option');
        opt.value = e.key;
        opt.textContent = e.label;
        select.appendChild(opt);
    });
}


function handleChange(level) {
    let currentData = bundleOptions;

    for (let i = 0; i <= level; i++) {
        const value = selects[i].value;
        if (value && currentData[value]) {
            currentData = currentData[value];
        } else {
            currentData = null;
            break;
        }
    }

    for (let i = level + 1; i < selects.length; i++) {
        selects[i].innerHTML = '<option value="">Select...</option>';
    }

    if (currentData && selects[level + 1]) {
        populateSelectBundle(selects[level + 1], currentData);
    }

    // ✅ Clear table and render items for the new selection
    renderBundleItems(getSelectedBundleId());
}

// ✅ Modal Functions
function openAddModal(level) {
    currentAddLevel = level;
    document.getElementById('newOptionInput').value = '';
    document.getElementById('addModal').style.display = 'block';
}

async function saveNewOption() {
    const newDesc = document.getElementById('newOptionInput').value.trim();
    if (!newDesc) {
        alert('Please enter a valid name');
        return;
    }

    closeModal('addModal');

    let idParts = [];
    for (let i = 0; i < currentAddLevel; i++) {
        if (!selects[i].value) {
            alert('Please select the parent option first.');
            return;
        }
        idParts.push(selects[i].value);
    }

    // 🔹 Traverse bundleOptions to reach the correct parent node
    let currentNode = bundleOptions;
    for (let i = 0; i < idParts.length; i++) {
        currentNode = currentNode[idParts[i]];
    }

    // 🔹 Get last child id key from currentNode (excluding _desc)
    let childKeys = Object.keys(currentNode).filter(k => k !== "_desc");
    let newSuffix;
    if (childKeys.length === 0) {
        newSuffix = "1"; // first child
    } else {
        // sort numerically by last segment
        childKeys.sort((a, b) => {
            const aNum = parseInt(a.split('.').pop(), 10);
            const bNum = parseInt(b.split('.').pop(), 10);
            return aNum - bNum;
        });
        newSuffix = (parseInt(childKeys[childKeys.length - 1].split('.').pop(), 10) + 1).toString();
    }

    const newId = idParts.length > 0 ? idParts.join('.') + "." + newSuffix : newSuffix;

    try {
        const res = await fetch('../modules/delivery/addBundleOption.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: newId,
                desc: newDesc
            })
        });
        const result = await res.json();

        if (result.success) {
            currentNode[newSuffix] = { _desc: newDesc };

            const option = document.createElement('option');
            option.value = newSuffix;
            option.textContent = newDesc;
            selects[currentAddLevel].appendChild(option);
            selects[currentAddLevel].value = newSuffix;
            handleChange(currentAddLevel);
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Add error:', error);
    }
}

// ✅ Get Selected Bundle ID
function getSelectedBundleId() {
    const idParts = [];
    selects.forEach(select => {
        if (select.value) idParts.push(select.value);
    });
    return idParts.join('.');
}

// ✅ Load all bundle items
async function loadBundleItems() {
    try {
        const res = await fetch('../modules/delivery/getBundleItems.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            allBundleItems = response.data;
        } else {
            console.error('Error loading bundle items:', response.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
}

// ✅ Render bundle items in table
function renderBundleItems(bundleId) {
    const tbody = document.querySelector('#list-of-bundle-items tbody');
    tbody.innerHTML = '';

    if (!bundleId) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Select a bundle to view items</td></tr>`;
        return;
    }

    const filteredItems = allBundleItems.filter(item => item.bundle_id === bundleId);

    if (filteredItems.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">No items found</td></tr>`;
        return;
    }

    filteredItems.forEach(item => {
        const row = document.createElement('tr');
        let actionButtons = '';

        if (canEditBundleItem) {
            actionButtons = `
                <td>
                    <i class="bx bx-edit" onclick="openEditModal(${item.id})"/>
                    <i class="bx bx-trash" onclick="openDeleteModal(${item.id})"/>
                </td>
            `;
        }

        row.innerHTML = `
            <td>${item.qty}</td>
            <td>${item.hcpc || ''}</td>
            <td>${item.description || ''}</td>
            <td>${item.item_option || ''}</td>
            <td>${item.billed || '0.00'}</td>
            <td>${item.tax || '0.00'}</td>
            <td>${item.amount || '0.00'}</td>
            ${actionButtons}
        `;

        tbody.appendChild(row);
    });
}

// ✅ Add new item
async function addBundleItem() {
    const qty = document.getElementById('bundle-qty').value.trim();
    const hcpc = document.getElementById('bundle-code').value.trim();
    const desc = document.getElementById('bundle-desc').value.trim();
    const option = document.getElementById('bundle-option').value;
    const bundleId = getSelectedBundleId();
    if (!bundleId) {
        alert('Please select a bundle ID first.');
        return;
    }

    try {
        const res = await fetch('../modules/delivery/addBundleItem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                bundle_id: bundleId,
                qty: qty || 0,
                hcpc,
                description: desc,
                item_option: option
            })
        });
        const result = await res.json();

        if (result.success) {
            console.log(result);
            alert('Item added successfully');
            if (result.data) {
                allBundleItems.push(result.data);
            }

            console.log(allBundleItems);
            renderBundleItems(bundleId);
            document.getElementById('bundle-qty').value = '';
            document.getElementById('bundle-code').value = '';
            document.getElementById('bundle-desc').value = '';
            document.getElementById('bundle-option').value = '';
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Error adding item:', error);
    }
}

// ✅ Edit Modal Functions
function openEditModal(id) {
    const item = allBundleItems.find(i => i.id == id);
    if (!item) return;

    editItemId = id;
    document.getElementById('editItemId').value = id;
    document.getElementById('editQty').value = item.qty;
    document.getElementById('editCode').value = item.hcpc;
    document.getElementById('editDesc').value = item.description;
    document.getElementById('editOption').value = item.item_option;
    document.getElementById('editBilled').value = item.billed;

    document.getElementById('editItemModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editItemModal').style.display = 'none';
}

async function updateItem() {
    const qty = document.getElementById('editQty').value.trim();
    const hcpc = document.getElementById('editCode').value.trim();
    const desc = document.getElementById('editDesc').value.trim();
    const option = document.getElementById('editOption').value;
    const billed = document.getElementById('editBilled').value.trim();

    try {
        const res = await fetch('../modules/delivery/updateBundleItem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: editItemId,
                qty,
                hcpc,
                description: desc,
                item_option: option,
                billed
            })
        });
        const result = await res.json();

        if (result.success) {
            const index = allBundleItems.findIndex(i => i.id == editItemId);
            if (index !== -1) {
                allBundleItems[index] = {
                    ...allBundleItems[index],
                    qty,
                    hcpc,
                    description: desc,
                    item_option: option,
                    billed
                };
            }
            renderBundleItems(getSelectedBundleId());
            closeEditModal();
            alert('Item updated successfully');
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Update error:', error);
    }
}

// ✅ Event Listeners
selects.forEach((select, index) => {
    select.addEventListener('change', () => handleChange(index));
});

// ✅ Initial Load
loadBundleOptions();
loadBundleItems();

function openDeleteModal(id) {
    deleteItemId = id;
    document.getElementById('deleteItemModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteItemModal').style.display = 'none';
}

async function confirmDeleteItem() {
    try {
        const res = await fetch('../modules/delivery/deleteBundleItem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: deleteItemId
            })
        });
        const result = await res.json();

        if (result.success) {
            alert('Item deleted successfully');
            allBundleItems = allBundleItems.filter(i => i.id != deleteItemId);
            renderBundleItems(getSelectedBundleId());
            closeDeleteModal();
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Delete error:', error);
    }
}
/** ADD ITEM TO BUNDLE AND SAVE TO DB **/
function addItemToBundle(code, description, price) {
    const bundleId = getSelectedBundleId(); // This should retursn the selected bundle_id
    if (!bundleId) {
        alert("Please select a bundle first.");
        return;
    }

    const payload = {
        bundle_id: bundleId,
        qty: 1,
        hcpc: code,
        description: description,
        item_option: 'PURCHASE',
        billed: price
    };

    console.log(payload);
    // ✅ Send data to PHP via Fetch
    fetch('../modules/delivery/addBundleItem.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(response => {
            if (response.success) {
                // ✅ Add the item locally (optional if you re-fetch later)
                allBundleItems.push({
                    id: response.id,
                    bundle_id: bundleId,
                    qty: 1,
                    hcpc: code,
                    description: description,
                    item_option: 'PURCHASE',
                    billed: price || '0.00',
                    tax: '0.00',
                    amount: price || '0.00'
                });

                // ✅ Re-render bundle items list
                renderBundleItems(bundleId);

                // ✅ Close modal
                closeModal('delivery-search-proc-bundle');

            } else {
                alert(response.message || 'Failed to add item.');
            }
        })
        .catch(error => {
            console.error('Error adding item to bundle:', error);
            alert('An error occurred. Please try again.');
        });
}