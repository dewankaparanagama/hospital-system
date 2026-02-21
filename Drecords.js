/**
 * ==========================================
 * PAGE INITIALIZATION
 * ==========================================
 */
document.addEventListener("DOMContentLoaded", () => {
    // Confirms that the script has loaded once the DOM is fully ready
    console.log("Records Page Loaded Successfully!");
});

/**
 * ==========================================
 * DROPDOWN MENU LOGIC
 * ==========================================
 */

// Function to show/hide the Notifications Dropdown
function toggleNotifications(event) {
    // Stops the click from bubbling up to the window listener immediately
    event.stopPropagation(); 
    
    let notifMenu = document.getElementById("notifDropdown");
    let profMenu = document.getElementById("profMenu");

    // Toggle the visibility class for Notifications
    notifMenu.classList.toggle("show-dropdown");
    
    // Ensure the Profile Menu is closed if it was open
    if (profMenu && profMenu.classList.contains("show-dropdown")) {
        profMenu.classList.remove("show-dropdown");
    }
}

// Function to show/hide the User Profile Menu
function toggleProfileMenu(event) {
    // Stops the click from bubbling up to the window listener immediately
    event.stopPropagation(); 
    
    let profMenu = document.getElementById("profMenu");
    let notifMenu = document.getElementById("notifDropdown");

    // Toggle the visibility class for Profile Menu
    profMenu.classList.toggle("show-dropdown");

    // Ensure the Notifications Menu is closed if it was open
    if (notifMenu && notifMenu.classList.contains("show-dropdown")) {
        notifMenu.classList.remove("show-dropdown");
    }
}

/**
 * ==========================================
 * GLOBAL CLICK LISTENER
 * ==========================================
 */

// Closes any open dropdowns if the user clicks anywhere else on the screen
window.onclick = function(event) {
    // Check if the click occurred outside of both the notification and profile wrappers
    if (!event.target.closest('.notification-wrapper') && !event.target.closest('.profile-dropdown-wrapper')) {
        
        let notifMenu = document.getElementById("notifDropdown");
        let profMenu = document.getElementById("profMenu");
        
        // Remove the visibility class if the menus are currently open
        if (notifMenu && notifMenu.classList.contains('show-dropdown')) {
            notifMenu.classList.remove('show-dropdown');
        }
        if (profMenu && profMenu.classList.contains('show-dropdown')) {
            profMenu.classList.remove('show-dropdown');
        }
    }
}