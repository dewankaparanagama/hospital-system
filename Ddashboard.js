/**
 * ==========================================
 * SIDEBAR TAB NAVIGATION
 * ==========================================
 */
// Function to handle active tab switching in the sidebar menu
function changeTab(clickedElement) {
    // Select all navigation items
    let navItems = document.querySelectorAll('.nav-item');
    
    // Loop through each item and remove the 'active' class
    navItems.forEach(item => {
        item.classList.remove('active');
    });
    
    // Add the 'active' class to the newly clicked element to highlight it
    clickedElement.classList.add('active');
}

/**
 * ==========================================
 * DROPDOWN MENU LOGIC
 * ==========================================
 */
// Function to toggle the visibility of the Notification Dropdown
function toggleNotifications(event) {
    // Prevent the click event from bubbling up to the global window listener
    event.stopPropagation(); 
    
    let notifMenu = document.getElementById("notifDropdown");
    let profMenu = document.getElementById("profMenu");

    // Toggle the 'show-dropdown' class to show/hide the notifications menu
    notifMenu.classList.toggle("show-dropdown");
    
    // If the profile menu is currently open, close it to prevent overlap
    if (profMenu && profMenu.classList.contains("show-dropdown")) {
        profMenu.classList.remove("show-dropdown");
    }
}

// Function to toggle the visibility of the Profile Dropdown
function toggleProfileMenu(event) {
    // Prevent the click event from bubbling up to the global window listener
    event.stopPropagation(); 
    
    let profMenu = document.getElementById("profMenu");
    let notifMenu = document.getElementById("notifDropdown");

    // Toggle the 'show-dropdown' class to show/hide the profile menu
    profMenu.classList.toggle("show-dropdown");

    // If the notifications menu is currently open, close it to prevent overlap
    if (notifMenu && notifMenu.classList.contains("show-dropdown")) {
        notifMenu.classList.remove("show-dropdown");
    }
}

/**
 * ==========================================
 * GLOBAL CLICK LISTENER
 * ==========================================
 */
// Close the dropdown menus if the user clicks anywhere else on the screen
window.onclick = function(event) {
    // Check if the click occurred outside of both the notification and profile wrappers
    if (!event.target.closest('.notification-wrapper') && !event.target.closest('.profile-dropdown-wrapper')) {
        
        let notifMenu = document.getElementById("notifDropdown");
        let profMenu = document.getElementById("profMenu");
        
        // Hide the notification menu if it is currently visible
        if (notifMenu && notifMenu.classList.contains('show-dropdown')) {
            notifMenu.classList.remove('show-dropdown');
        }
        
        // Hide the profile menu if it is currently visible
        if (profMenu && profMenu.classList.contains('show-dropdown')) {
            profMenu.classList.remove('show-dropdown');
        }
    }
}