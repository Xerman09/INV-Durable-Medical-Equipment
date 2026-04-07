// Toggle sidebar
const menuToggle = document.getElementById('menuToggle');
const dashboardContainer = document.getElementById('dashboardContainer');
const sidebar = document.getElementById('sidebar');
const mobileOverlay = document.getElementById('mobileOverlay');

menuToggle.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
        // Mobile behavior
        sidebar.classList.toggle('mobile-open');
        mobileOverlay.classList.toggle('active');
    } else {
        // Desktop behavior
        dashboardContainer.classList.toggle('sidebar-collapsed');
    }
});

// Close mobile sidebar when clicking overlay
mobileOverlay.addEventListener('click', () => {
    sidebar.classList.remove('mobile-open');
    mobileOverlay.classList.remove('active');
});

// Handle window resize
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
        sidebar.classList.remove('mobile-open');
        mobileOverlay.classList.remove('active');
    }
});

// Active navigation highlighting
const navItems = document.querySelectorAll('.nav-item');

const userProfile = document.getElementById('userProfile');
const userDropdown = document.getElementById('userDropdown');

const businessProfile = document.getElementById('businessProfile');
const businessDropdown = document.getElementById('businessDropDown'); // fixed ID casing here

// Toggle user dropdown visibility
userProfile.addEventListener('click', (e) => {
  e.stopPropagation();
  userDropdown.style.display = (userDropdown.style.display === 'flex') ? 'none' : 'flex';

  // Hide business dropdown if open
  if (businessDropdown.style.display === 'flex') {
    businessDropdown.style.display = 'none';
  }
});

// Toggle business dropdown visibility
businessProfile.addEventListener('click', (e) => {
  e.stopPropagation();
  businessDropdown.style.display = (businessDropdown.style.display === 'flex') ? 'none' : 'flex';

  // Hide user dropdown if open
  if (userDropdown.style.display === 'flex') {
    userDropdown.style.display = 'none';
  }
});

// Close dropdowns if clicking outside
document.addEventListener('click', () => {
  if (userDropdown.style.display === 'flex') {
    userDropdown.style.display = 'none';
  }
  if (businessDropdown.style.display === 'flex') {
    businessDropdown.style.display = 'none';
  }
});

// Close dropdown when clicking outside
document.addEventListener('click', () => {
    userDropdown.style.display = 'none';
});

document.querySelectorAll('.has-submenu').forEach(item => {
    item.addEventListener('click', () => {
        const submenu = item.nextElementSibling;
        if (submenu.style.display === 'flex') {
            submenu.style.display = 'none';
        } else {
            submenu.style.display = 'flex';
        }
    });
});