// Open the modal
// This function opens a modal by setting its display style to 'block'.
// It first checks if the element with the given ID exists before attempting to show it.
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'block';
    }
}

// Close the modal
// This function closes a modal by setting its display style to 'none'.
// It first checks if the element with the given ID exists before attempting to hide it.
// This helps avoid errors if the modal is not present on the current page.
function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'none';
    }
}


// Make modal movable
// This function makes the modal movable by allowing the user to drag it around the screen.
// It takes the modal's id as a parameter to identify which modal to make movable.
function makeModalMovable(modalIds) {
    // Convert single string to array for uniform handling
    const ids = Array.isArray(modalIds) ? modalIds : [modalIds];

    ids.forEach(id => {
        const modal = document.getElementById(id);
        if (!modal) return;

        const header = modal.querySelector('.modal-header');
        const content = modal.querySelector('.modal-content');
        if (!header || !content) return;

        let isDragging = false, offsetX = 0, offsetY = 0;

        header.style.cursor = 'move';

        header.onmousedown = function (e) {
            isDragging = true;
            const rect = content.getBoundingClientRect();
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;

            document.onmousemove = function (e) {
                if (isDragging) {
                    content.style.position = 'absolute';
                    content.style.left = (e.clientX - offsetX) + 'px';
                    content.style.top = (e.clientY - offsetY) + 'px';
                    content.style.margin = '0';
                }
            };

            document.onmouseup = function () {
                isDragging = false;
                document.onmousemove = null;
                document.onmouseup = null;
            };
        };
    });
}

function makeModalsMovableByClass(className) {
    const modals = document.querySelectorAll(`.${className}`);

    modals.forEach(modal => {
        const header = modal.querySelector('.modal-header');
        const content = modal.querySelector('.modal-content');
        if (!header || !content) return;

        let isDragging = false, offsetX = 0, offsetY = 0;

        header.style.cursor = 'move';

        header.onmousedown = function (e) {
            isDragging = true;
            const rect = content.getBoundingClientRect();
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;

            document.onmousemove = function (e) {
                if (isDragging) {
                    content.style.position = 'absolute';
                    content.style.left = (e.clientX - offsetX) + 'px';
                    content.style.top = (e.clientY - offsetY) + 'px';
                    content.style.margin = '0';
                }
            };

            document.onmouseup = function () {
                isDragging = false;
                document.onmousemove = null;
                document.onmouseup = null;
            };
        };
    });
}
makeModalsMovableByClass('modal');

// Show drop body
// This function is used to show the drop body when a user clicks on a dropdown.
// It takes an id as a parameter to identify which drop body to show.
function showDropBody(id) {
    // Get all elements with class 'drop-body'
    const allBodies = document.querySelectorAll('.drop-body');
    allBodies.forEach(body => {
        const triangle = document.getElementById('triangle-' + body.id);
        if (body.id === id) {
            body.classList.add('drop-active');
            if (triangle) triangle.innerHTML = '&#9660;'; // ▼
        } else {
            body.classList.remove('drop-active');
            if (triangle) triangle.innerHTML = '&#9654;'; // ▶
        }
    });
}

function windowCloseModal(modalIds = []) {
    window.onclick = function (event) {
        modalIds.forEach(id => {
            const modal = document.getElementById(id);
            if (modal && event.target === modal) {
                modal.style.display = 'none';
            }
        });
    };
}

// Auto-hide after 5 seconds the alert box
setTimeout(() => {
    document.querySelectorAll("#alertBox").forEach(alert => {
        alert.style.display = "none";
    });
}, 5000); // 5 seconds


// Remove all query parameters from the URL
/*
if (window.history.replaceState) {
    const urlWithoutParams = window.location.protocol + "//" + window.location.host + window.location.pathname;
    window.history.replaceState({}, document.title, urlWithoutParams);
}
    */
// Function to toggle the modal visibility
document.addEventListener('DOMContentLoaded', function () {
    const modalConfig = [
        {
            buttonId: 'option-modal-button',
            modalId: 'option-modal'
        },
        {
            buttonId: 'business-modal-button',
            modalId: 'businesses'
        }
    ];

    modalConfig.forEach(({ buttonId, modalId }) => {
        const button = document.getElementById(buttonId);
        const modal = document.getElementById(modalId);
        const modalContent = modal?.querySelector('.manageContainer');

        // Skip if modal does not exist
        if (!modal || !modalContent) return;

        // Hide modal initially if it's visible
        modal.style.display = 'none';

        // Only add toggle behavior if button exists
        if (button) {
            button.addEventListener('click', function (e) {
                e.stopPropagation();

                // Close all other modals first
                modalConfig.forEach(({ modalId: otherModalId }) => {
                    const otherModal = document.getElementById(otherModalId);
                    if (otherModal && otherModal !== modal) {
                        otherModal.style.display = 'none';
                    }
                });

                // Toggle current modal
                modal.style.display = (modal.style.display === 'block') ? 'none' : 'block';
            });
        }

        // Prevent closing when clicking inside the modal content
        modalContent.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        // Close modal when clicking outside
        document.addEventListener('click', function () {
            if (modal.style.display === 'block') {
                modal.style.display = 'none';
            }
        });

        // Close modal when pressing ESC key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.style.display === 'block') {
                modal.style.display = 'none';
            }
        });
    });
});

function disableButton(buttons, color = 'gray') {
    buttons.forEach(btn => {
        btn.disabled = true;
        btn.style.background = color;
        btn.style.cursor = 'not-allowed';
        btn.style.display = 'none';
    });
}

function enableButton(buttons, color = '') {
    buttons.forEach(btn => {
        btn.disabled = false;
        btn.style.background = color;
        btn.style.cursor = 'pointer';
        btn.style.display = 'block';

    });
}

function formatDateOnly(datetime) {
    // If datetime is null, undefined, or empty, return empty string
    if (!datetime) return '';

    // Regex: match YYYY-MM-DD or YYYY-MM-DD HH:MM:SS
    const regex = /^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?$/;

    if (regex.test(datetime)) {
        const [datePart] = datetime.split(' ');
        const [year, month, day] = datePart.split('-');
        return `${month}/${day}/${year}`;
    }

    // Invalid format
    return '';
}
function formatDateTimeToDDMMYYYY(dateTimeStr) {
    if (!dateTimeStr) return '';

    const date = new Date(dateTimeStr.replace(" ", "T")); // For ISO parsing
    if (isNaN(date)) return '';

    return String(date.getDate()).padStart(2, '0') + '/' +
        String(date.getMonth() + 1).padStart(2, '0') + '/' +
        date.getFullYear() + ' ' +
        String(date.getHours()).padStart(2, '0') + ':' +
        String(date.getMinutes()).padStart(2, '0') + ':' +
        String(date.getSeconds()).padStart(2, '0');
}

function splitDateTime(dateTime) {
    if (!dateTime) return ['', ''];
    return dateTime.split(' ');
}


function checkNull(value) {
    return (value === null || value === 'null' || value === undefined) ? '' : value;
}

/**
 * Lock inputs (readonly) and selects (disabled) with visual cue.
 * @param {Array} fieldIds - IDs of fields to lock/unlock
 * @param {boolean} lock - true to lock, false to unlock
 */
function setReadOnlyFields(fieldIds, lock = true) {
    if (!Array.isArray(fieldIds)) {
        console.error("Parameter must be an array");
        return;
    }

    fieldIds.forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            if (element.tagName === 'SELECT') {
                element.disabled = lock; // Disable select
            } else {
                element.readOnly = lock; // Readonly for input or textarea
            }

            // ✅ Apply styling for better UX
            if (lock) {
                element.style.backgroundColor = '#f0f0f0';
                element.style.pointerEvents = 'none'; // Extra safeguard
            } else {
                element.style.backgroundColor = '';
                element.style.pointerEvents = 'auto';
            }
        } else {
            console.warn(`Element with ID "${id}" not found`);
        }
    });
}


function get(selector) {
    if (!selector) return null;

    if (selector.startsWith('#')) {
        return document.getElementById(selector.slice(1));
    } else if (selector.startsWith('.')) {
        return document.getElementsByClassName(selector.slice(1));
    } else {
        return document.querySelector(selector);
    }
}

function openController(id) {
    // Remove 'active' from all buttons
    document.querySelectorAll('.controller .buttons').forEach(btn => {
        btn.classList.remove('active');
    });

    // Add 'active' to the clicked button
    const clickedButton = Array.from(document.querySelectorAll('.controller .buttons'))
        .find(btn => btn.getAttribute('onclick')?.includes(`'${id}'`));
    if (clickedButton) clickedButton.classList.add('active');

    // Hide all controller bodies
    document.querySelectorAll('.controller-body').forEach(body => {
        body.style.display = 'none';
    });

    // Show the selected controller body
    const target = document.getElementById(id);
    if (target) target.style.display = 'block';
}
function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}


// Generic formatter for US phone/fax numbers
function formatUSPhone(value) {
    let numbers = value.replace(/\D/g, ''); // remove non-digits
    let formatted = '';

    if (numbers.length > 0) {
        formatted = '(' + numbers.substring(0, 3);
    }
    if (numbers.length >= 4) {
        formatted += ') ' + numbers.substring(3, 6);
    }
    if (numbers.length >= 7) {
        formatted += '-' + numbers.substring(6, 10);
    }
    return formatted;
}

// Apply formatting to all phone and fax fields
function setupPhoneFaxFormatting() {
    document.querySelectorAll('.phone-format, .fax-format').forEach(input => {
        input.addEventListener('input', function () {
            let numbers = this.value.replace(/\D/g, '');

            // Format while typing
            this.value = formatUSPhone(this.value);

            // If more than 10 digits, trim
            if (numbers.length > 10) {
                this.value = formatUSPhone(numbers.substring(0, 10));
            }
        });

        // On losing focus, check if complete
        input.addEventListener('blur', function () {
            let numbers = this.value.replace(/\D/g, '');
            if (numbers.length !== 10) {
                this.value = ''; // Clear if incomplete
                alert("Please enter a complete 10-digit phone or fax number.");
            }
        });
    });
}

// Initialize after DOM loads
document.addEventListener('DOMContentLoaded', setupPhoneFaxFormatting);

// VARIABLES
