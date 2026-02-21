/**
 * ==========================================
 * UI CONTROL FUNCTIONS
 * ==========================================
 */

// Function to toggle the visibility of the Settings section
function showSettings() {
    var section = document.getElementById("settings-section");
    
    // Check if the section is hidden and toggle its display property
    if (section.style.display === "none") {
        section.style.display = "block"; // Show section
    } else {
        section.style.display = "none";  // Hide section
    }
}

/**
 * ==========================================
 * FORM VALIDATION LOGIC
 * ==========================================
 */

// Main function to validate profile settings form data before submission
function validateForm() {
    // Retrieve input values and remove leading/trailing whitespace
    var name = document.getElementById("name").value.trim();
    var email = document.getElementById("email").value.trim();
    var phone = document.getElementById("phone").value.trim();

    // Get references to error message display elements
    var nameError = document.getElementById("nameError");
    var emailError = document.getElementById("emailError");
    var phoneError = document.getElementById("phoneError");

    var isValid = true;

    // Reset/Clear all previous error messages
    nameError.innerHTML = "";
    emailError.innerHTML = "";
    phoneError.innerHTML = "";

    // 1. Name Validation: Check if the field is empty
    if (name === "") {
        nameError.innerHTML = "Name is required.";
        isValid = false;
    }

    // 2. Email Validation: Check if empty or fails the Regular Expression pattern
    var emailPattern = /^[^ ]+@[^ ]+\.[a-z]{2,3}$/;
    if (email === "") {
        emailError.innerHTML = "Email is required.";
        isValid = false;
    } else if (!email.match(emailPattern)) {
        emailError.innerHTML = "Please enter a valid email address.";
        isValid = false;
    }

    // 3. Phone Validation: Check if empty or if it's not exactly 10 digits
    var phonePattern = /^[0-9]{10}$/;
    if (phone === "") {
        phoneError.innerHTML = "Phone number is required.";
        isValid = false;
    } else if (!phone.match(phonePattern)) {
        phoneError.innerHTML = "Please enter a valid 10-digit phone number.";
        isValid = false;
    }

    // Return true to allow form submission, or false to block it
    return isValid; 
}