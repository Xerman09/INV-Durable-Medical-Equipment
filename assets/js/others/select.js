function populateSelect(selectId, optionsArray) {
    const select = document.getElementById(selectId);
    if (!select) return;

    // Clear existing options
    select.innerHTML = '';

    // Add blank option as the first
    const blankOption = document.createElement('option');
    blankOption.value = '';
    blankOption.textContent = '';
    select.appendChild(blankOption);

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