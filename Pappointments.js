/**
 * ==========================================
 * MODAL CONTROL FUNCTIONS
 * ==========================================
 */

// Function to display the booking modal (popup)
function openBookingModal() {
    document.getElementById("bookingModal").style.display = "flex";
}

// Function to hide the booking modal
function closeBookingModal() {
    document.getElementById("bookingModal").style.display = "none";
}

/**
 * ==========================================
 * FORM VALIDATION LOGIC
 * ==========================================
 */

// Main function to validate appointment form data before submission
function validateAppointment() {
    let isValid = true;

    // Retrieve input field values and trim whitespace from strings
    let doctorName = document.getElementById("doctorName").value.trim();
    let appDate = document.getElementById("appDate").value;
    let appTime = document.getElementById("appTime").value;

    // Get references to error message display elements (spans)
    let docError = document.getElementById("docError");
    let dateError = document.getElementById("dateError");
    let timeError = document.getElementById("timeError");

    // Clear any previous error messages
    docError.innerHTML = "";
    dateError.innerHTML = "";
    timeError.innerHTML = "";

    // 1. Doctor Name Validation: Check if empty or too short
    if (doctorName === "") {
        docError.innerHTML = "Doctor name is required.";
        isValid = false;
    } else if (doctorName.length < 3) {
        docError.innerHTML = "Doctor name must be at least 3 characters.";
        isValid = false;
    }

    // 2. Date Validation: Check if empty or if it's a past date
    if (appDate === "") {
        dateError.innerHTML = "Please select a date.";
        isValid = false;
    } else {
        // Prevent users from selecting a date in the past
        let selectedDate = new Date(appDate);
        let today = new Date();
        today.setHours(0, 0, 0, 0); // Set time to midnight for an accurate date comparison

        if (selectedDate < today) {
            dateError.innerHTML = "You cannot select a past date.";
            isValid = false;
        }
    }

    // 3. Time Validation: Ensure a time has been selected
    if (appTime === "") {
        timeError.innerHTML = "Please select a time.";
        isValid = false;
    }

    // Returns true only if all fields pass validation; otherwise, submission is blocked
    return isValid; 
}