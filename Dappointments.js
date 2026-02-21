/**
 * ==========================================
 * TAB NAVIGATION LOGIC
 * ==========================================
 */
// Function to switch the active state between tabs (e.g., Upcoming, Completed, Canceled)
function switchTab(clickedTab) {
    // Select all tab buttons on the page
    let tabs = document.querySelectorAll('.tab-btn');
    
    // Remove the 'active' class from all tabs
    tabs.forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Add the 'active' class only to the clicked tab
    clickedTab.classList.add('active');
}

/**
 * ==========================================
 * DROPDOWN MENU LOGIC (Notifications & Profile)
 * ==========================================
 */
// Function to toggle the Notifications Dropdown visibility
function toggleNotifications(event) {
    // Prevent the click event from bubbling up to the window listener
    event.stopPropagation(); 
    
    let notifMenu = document.getElementById("notifDropdown");
    let profMenu = document.getElementById("profMenu");

    // Toggle the 'show-dropdown' class for the notifications menu
    if (notifMenu) {
        notifMenu.classList.toggle("show-dropdown");
    }
    
    // If the profile menu is currently open, close it to avoid overlap
    if (profMenu && profMenu.classList.contains("show-dropdown")) {
        profMenu.classList.remove("show-dropdown");
    }
}

// Function to toggle the User Profile Menu visibility
function toggleProfileMenu(event) {
    // Prevent the click event from bubbling up to the window listener
    event.stopPropagation(); 
    
    let profMenu = document.getElementById("profMenu");
    let notifMenu = document.getElementById("notifDropdown");

    // Toggle the 'show-dropdown' class for the profile menu
    if (profMenu) {
        profMenu.classList.toggle("show-dropdown");
    }

    // If the notifications menu is currently open, close it to avoid overlap
    if (notifMenu && notifMenu.classList.contains("show-dropdown")) {
        notifMenu.classList.remove("show-dropdown");
    }
}

/**
 * ==========================================
 * GLOBAL CLICK LISTENER
 * ==========================================
 */
// Close any open dropdowns if the user clicks anywhere else on the screen
window.onclick = function(event) {
    // Check if the clicked target is NOT inside the notification or profile wrappers
    if (!event.target.closest('.notification-wrapper') && !event.target.closest('.profile-dropdown-wrapper')) {
        
        let notifMenu = document.getElementById("notifDropdown");
        let profMenu = document.getElementById("profMenu");
        
        // Hide the notification menu if it's open
        if (notifMenu && notifMenu.classList.contains('show-dropdown')) {
            notifMenu.classList.remove('show-dropdown');
        }
        
        // Hide the profile menu if it's open
        if (profMenu && profMenu.classList.contains('show-dropdown')) {
            profMenu.classList.remove('show-dropdown');
        }
    }
}