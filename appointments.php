<?php
session_start();

include __DIR__ . '/../config/database.php'; // // Include the database.php file

// Session check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
$user_id = $_SESSION['user_id']; 

//Get the exact patient ID and name
$patient_id = 0; 
$patient_name = "Unknown Patient";

$res1 = $conn->query("SELECT id, name FROM patients WHERE user_id = $user_id");
if ($res1 && $res1->num_rows > 0) {
    $row = $res1->fetch_assoc();
    $patient_id = $row['id'];
    $patient_name = $row['name'];
} else {
    $res2 = $conn->query("SELECT id, name FROM patients WHERE id = $user_id");
    if ($res2 && $res2->num_rows > 0) {
        $row = $res2->fetch_assoc();
        $patient_id = $row['id'];
        $patient_name = $row['name'];
    }
}

// Get the patient's email
$patient_email = "N/A";
$res_email = $conn->query("SELECT email FROM users WHERE id = $user_id");
if ($res_email && $res_email->num_rows > 0) {
    $patient_email = $res_email->fetch_assoc()['email'];
}

// 3.Get Notifications  (New Appointments Status)
$sql_notif = "SELECT d.name as doctor_name, a.status FROM appointments a JOIN doctor d ON a.doctor_id = d.id WHERE a.patient_id = $patient_id AND a.status IN ('Upcoming', 'Canceled') ORDER BY a.id DESC LIMIT 5";
$notif_result = $conn->query($sql_notif);
$notif_count = $notif_result ? $notif_result->num_rows : 0;

// Book New Appointment 
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $doctor_id = $_POST['doctor_id'];
    $app_date = $_POST['appDate'];
    $app_time = $_POST['appTime'];
    $status = "Pending"; 
    $appointment_datetime = $app_date . ' ' . $app_time . ':00';

    $stmt_insert = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, status) VALUES (?, ?, ?, ?)");
    $stmt_insert->bind_param("iiss", $patient_id, $doctor_id, $appointment_datetime, $status);
    if ($stmt_insert->execute()) {
        header("Location: appointments.php");
        exit();
    }
}
// 1. Fetch the list of all doctors (for the selection dropdown
$sql_doctors = "SELECT id, name, specialization FROM doctor";
$result_doctors = $conn->query($sql_doctors);
// 2. Fetch the appointment history for the logged-in patient, sorted by the latest date
$sql_appointments = "SELECT a.appointment_date, a.status, d.name as doctor_name 
                     FROM appointments a LEFT JOIN doctor d ON a.doctor_id = d.id 
                     WHERE a.patient_id = $patient_id ORDER BY a.appointment_date DESC";
$result_appointments = $conn->query($sql_appointments);
?>

<!-- HTML Code -->

<!DOCTYPE html>
<html lang="en">
<head>

    <!-- Character Encoding -->

    <meta charset="UTF-8">
    <title>My Appointments</title>

    <!-- CSS LINK -->

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/Pappointments.css"> 

    <!-- Header Dropdown Styles (Notifications & User Profile) -->
    <style>
        /* The hidden dropdown box (floating card style) */

        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; text-align: left; }

        /* Class added via JavaScript to show the dropdown */

        .dropdown-menu.show { display: block; }

        /* Container to keep the dropdown positioned exactly under the button */

        .action-wrapper { position: relative; cursor: pointer; display: inline-block; margin-left: 15px; }

        /* Aligns the entire profile and notification section to the right */
        
        .user-profile-header { display: flex; align-items: center; justify-content: flex-end; }

        /* Circular notification button (Bell icon wrapper) */

        .notification-btn { background: white; border: 1px solid #e2e8f0; border-radius: 50%; font-size: 18px; color: #64748b; cursor: pointer; position: relative; display: flex; align-items: center; justify-content: center; height: 40px; width: 40px; }

        /* Red notification counter badge (e.g., number of new messages) */

        .badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; font-weight: bold; }

        /* Pill-shaped container for the user's name and avatar */

        .user-pill { display: flex; align-items: center; background: white; border: 1px solid #e2e8f0; padding: 5px 15px; border-radius: 30px; gap: 10px; cursor: pointer; height: 40px; }

        /* Individual items inside the notification list */

        .notif-item { padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #333; }

        /* Removes the border from the very last notification item */

        .notif-item:last-child { border-bottom: none; }
    </style>
</head>
<body>
<div class="dashboard-container">
    
    <div class="sidebar">
        <h2>HEALTHCARE</h2>
        <ul class="nav-links">
           <li onclick="window.location.href='dashboard.php'">Dashboard</li>
           <li class="active" onclick="window.location.href='appointments.php'">My Appointments</li>
           <li onclick="window.location.href='medical_report.php'">Medical Records</li>
        </ul>
        <div class="spacer" style="flex-grow: 1;"></div>
        <button class="logout-btn" onclick="window.location.href='../logout.php'"><span>⚙️</span> Logout</button>
    </div>

    <div class="main-content">
        
        <header style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 20px;">
            <h1 style="margin: 0;">My Appointments</h1>
            
            <div style="display: flex; gap: 15px; align-items: center;">
                <button class="book-btn" onclick="openBookingModal()">+ Book Appointment</button>
                
                <div class="user-profile-header">
                    
                    <div class="action-wrapper">
                        <div class="notification-btn" onclick="toggleDropdown('notifDropdown', event)">
                            <i class="fas fa-bell"></i>
                            <?php if($notif_count > 0): ?><span class="badge"><?php echo $notif_count; ?></span><?php endif; ?>
                        </div>
                        
                        <div id="notifDropdown" class="dropdown-menu">
                            <h4 style="margin:0 0 10px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Notifications</h4>
                            <?php

                            // Check if notifications exist and display them

                            if ($notif_count > 0) {
                                while($n_row = $notif_result->fetch_assoc()) {

                                    // Change icon color based on the status

                                    $icon = $n_row['status'] == 'Upcoming' ? '<i class="fas fa-check-circle" style="color:#10b981;"></i>' : '<i class="fas fa-times-circle" style="color:#ef4444;"></i>';
                                    echo "<div class='notif-item'>$icon Dr. " . htmlspecialchars($n_row['doctor_name']) . " - " . $n_row['status'] . "</div>";
                                }
                            } else {
                                echo "<div class='notif-item' style='color:#888;'>No new notifications.</div>";
                            }
                            ?>
                        </div>
                    </div>

                    <div class="action-wrapper">
                        <div class="user-pill" onclick="toggleDropdown('profDropdown', event)">
                            <div style="text-align: right;">
                                <span style="display:block; font-weight:bold; font-size:14px; color:#333;"><?php echo htmlspecialchars($patient_name); ?></span>
                                <span style="font-size:11px; color:#888;">Patient</span>
                            </div>
                            <i class="fas fa-user-circle avatar" style="font-size: 28px; color: #cbd5e1;"></i>
                            <i class="fas fa-chevron-down" style="font-size: 12px; color: #64748b;"></i>
                        </div>
                        
                        <div id="profDropdown" class="dropdown-menu">
                            <h4 style="margin:0 0 10px 0; border-bottom:1px solid #eee; padding-bottom:10px;">My Profile</h4>
                            <p style="margin:5px 0; font-size:13px;"><strong>System ID:</strong> #<?php echo $patient_id; ?></p>
                            <p style="margin:5px 0; font-size:13px;"><strong>Name:</strong> <?php echo htmlspecialchars($patient_name); ?></p>
                            <p style="margin:5px 0; font-size:13px;"><strong>Email:</strong> <?php echo htmlspecialchars($patient_email); ?></p>
                            <p style="margin:5px 0 15px 0; font-size:13px;"><strong>Role:</strong> Patient</p>
                            <button onclick="window.location.href='../logout.php'" style="width:100%; padding:8px; background:#ef4444; color:white; border:none; border-radius:6px; cursor:pointer;"><i class="fas fa-sign-out-alt"></i> Logout</button>
                        </div>
                    </div>
                </div>

            </div>
        </header>

        <div class="appointments-list-container">
            <?php

            // Check if there are any appointments for the patient

            if ($result_appointments && $result_appointments->num_rows > 0) {
                 
                // Loop through each appointment and display it

                while($row = $result_appointments->fetch_assoc()) {
                    
                    // Format the date and time for better readability

                    $datetime = strtotime($row['appointment_date']);
                    $disp_date = date("Y-m-d", $datetime);
                    $disp_time = date("h:i A", $datetime);
                    $doc_name = $row['doctor_name'] ? "Dr. " . $row['doctor_name'] : "Unknown Doctor";
                    
                    // Assign different colors based on the appointment status

                    $status_color = "#666"; // Default gray
                    if($row['status'] == 'Pending') $status_color = "#f59e0b"; // Yellow for Pending
                    elseif($row['status'] == 'Upcoming') $status_color = "#10b981"; // Green for Upcoming
                    elseif($row['status'] == 'Canceled') $status_color = "#ef4444"; // Red for Canceled
                    
                    // Render the appointment card

                    echo '
                    <div class="appointment-card-large">
                        <div class="circle-large" style="width: 40px; height: 40px; background-color: #34b3f1; border-radius: 50%; margin-right: 20px;"></div>
                        <div class="appointment-details">
                            <h3 style="margin-bottom: 5px;">' . htmlspecialchars($doc_name) . ' <span style="font-size: 12px; color: '.$status_color.'; font-weight: bold; margin-left: 10px;">(' . htmlspecialchars($row['status']) . ')</span></h3>
                            <p style="font-size: 13px; color: #555;">Date: <strong>' . $disp_date . '</strong> | Time: <strong>' . $disp_time . '</strong></p>
                        </div>
                    </div>';
                }
            } else {

                // Display this message if no appointments are found

                echo '<div class="appointment-card-large"><div class="appointment-details" style="text-align: center; width: 100%; padding: 30px;"><h3 style="color: #666;">No Appointments Yet</h3><p style="color: #888;">Book a new appointment to see details here.</p></div></div>';
            }
            ?>
        </div>

        <div id="bookingModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center;">
            <div class="modal-content" style="background: white; padding: 30px; border-radius: 15px; width: 400px; position: relative;">
                
                <span class="close" onclick="closeBookingModal()" style="position: absolute; right: 20px; top: 15px; font-size: 24px; cursor: pointer;">&times;</span>
                <h2 style="margin-bottom: 20px;">Book New Appointment</h2>
                
                <form id="appointmentForm" method="POST" action="">
                    
                    <div class="input-group" style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-size: 14px;">Select Doctor:</label>
                        <select name="doctor_id" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
                            <option value="">-- Choose a Doctor --</option>
                            <?php

                            // Populate dropdown with available doctors from the database

                            if ($result_doctors && $result_doctors->num_rows > 0) {
                                while($doc = $result_doctors->fetch_assoc()) echo "<option value='" . $doc['id'] . "'>Dr. " . htmlspecialchars($doc['name']) . " (" . htmlspecialchars($doc['specialization']) . ")</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="input-group" style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-size: 14px;">Date:</label>
                        <input type="date" name="appDate" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
                    </div>
                    
                    <div class="input-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px; font-size: 14px;">Time:</label>
                        <input type="time" name="appTime" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
                    </div>
                    
                    <button type="submit" name="book_appointment" class="submit-btn" style="width: 100%; padding: 12px; background: #34b3f1; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold;">Confirm Booking</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Functions to show and hide the Booking Modal

    function openBookingModal() { document.getElementById('bookingModal').style.display = 'flex'; }
    function closeBookingModal() { document.getElementById('bookingModal').style.display = 'none'; }
    
    // Function to toggle the visibility of specific dropdown menus (Notifications/Profile)

    function toggleDropdown(id, event) {

        // Prevent the click event from bubbling up to the document

        event.stopPropagation();
        
        // Hide all other dropdowns first

        document.querySelectorAll('.dropdown-menu').forEach(menu => { if(menu.id !== id) menu.classList.remove('show'); });
        
        // Toggle the 'show' class for the clicked dropdown

        document.getElementById(id).classList.toggle('show');
    }
    
    // Close any open dropdown if the user clicks anywhere else on the page
    
    document.addEventListener('click', () => {
        document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
    });
</script>
</body>
</html>