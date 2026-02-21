/**
 * ==========================================
 * RECORD VIEWING LOGIC
 * ==========================================
 * This function is triggered when a user clicks on a specific 
 * medical record card in the dashboard.
 */
function viewRecord(recordType) {
    /**
     * In a production environment, this function can be linked 
     * to open the specific PDF report or Image file.
     * * For example: 
     * window.location.href = 'view_report.php?type=' + recordType;
     */
    
    // Display a simple alert as a placeholder for the viewing action
    alert("Opening " + recordType + "...");
}