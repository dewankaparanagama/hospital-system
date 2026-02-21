<?php

// Initialize the session to track user state

session_start();

// Include the database connection configuration

include __DIR__ . '/../config/database.php'; 

// ==========================================
// AUTHENTICATION CHECK
// ==========================================
// Verify if the user is logged in; if not, redirect to the login page

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Store the current user's ID

$user_id = $_SESSION['user_id']; 

// ==========================================
// 1. FETCH PATIENT DETAILS (ID & NAME)
// ==========================================

$patient_id = 0; 
$patient_name = "Unknown Patient";

// Attempt to fetch the patient using the user_id foreign key

$res1 = $conn->query("SELECT id, name FROM patients WHERE user_id = $user_id");
if ($res1 && $res1->num_rows > 0) {
    $row = $res1->fetch_assoc();
    $patient_id = $row['id'];
    $patient_name = $row['name'];
} else {

    // Fallback: Check if the user ID matches the patient ID directly

    $res2 = $conn->query("SELECT id, name FROM patients WHERE id = $user_id");
    if ($res2 && $res2->num_rows > 0) {
        $row = $res2->fetch_assoc();
        $patient_id = $row['id'];
        $patient_name = $row['name'];
    }
}

// ==========================================
// 2. FETCH PATIENT EMAIL
// ==========================================

$patient_email = "N/A";
$res_email = $conn->query("SELECT email FROM users WHERE id = $user_id");
if ($res_email && $res_email->num_rows > 0) {
    $patient_email = $res_email->fetch_assoc()['email'];
}

// ==========================================
// 3. FETCH NOTIFICATIONS
// ==========================================
// Retrieve the 5 most recent upcoming or canceled appointments

$sql_notif = "SELECT d.name as doctor_name, a.status 
              FROM appointments a 
              JOIN doctor d ON a.doctor_id = d.id 
              WHERE a.patient_id = $patient_id AND a.status IN ('Upcoming', 'Canceled') 
              ORDER BY a.id DESC LIMIT 5";
$notif_result = $conn->query($sql_notif);
$notif_count = $notif_result ? $notif_result->num_rows : 0;

// ==========================================
// 4. FETCH NEW MEDICAL RECORDS ADDED BY DOCTORS
// ==========================================
// Retrieve all medical reports belonging to the specific patient

$sql_records = "SELECT mr.*, d.name as doctor_name 
                FROM medical_reports mr 
                LEFT JOIN doctor d ON mr.doctor_id = d.id 
                WHERE mr.patient_id = $patient_id 
                ORDER BY mr.id DESC";
$result_records = $conn->query($sql_records);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Medical Records</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/Precords.css"> 
    
    <style>
        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; text-align: left; }
        .dropdown-menu.show { display: block; }
        .action-wrapper { position: relative; cursor: pointer; display: inline-block; margin-left: 15px; }
        .user-profile-header { display: flex; align-items: center; justify-content: flex-end; }
        .notification-btn { background: white; border: 1px solid #e2e8f0; border-radius: 50%; font-size: 18px; color: #64748b; cursor: pointer; position: relative; display: flex; align-items: center; justify-content: center; height: 40px; width: 40px; }
        .badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; font-weight: bold; }
        .user-pill { display: flex; align-items: center; background: white; border: 1px solid #e2e8f0; padding: 5px 15px; border-radius: 30px; gap: 10px; cursor: pointer; height: 40px; }
        .notif-item { padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #333; }
        .notif-item:last-child { border-bottom: none; }
    </style>
</head>
<body>
<div class="dashboard-container">
    
    <div class="sidebar">
        <h2>HEALTHCARE</h2>
        <ul class="nav-links">
          <li onclick="window.location.href='dashboard.php'">Dashboard</li>
          <li onclick="window.location.href='appointments.php'">My Appointments</li>
          <li class="active" onclick="window.location.href='medical_report.php'">Medical Records</li>
        </ul>
        <div class="spacer" style="flex-grow: 1;"></div>
        <button class="logout-btn" onclick="window.location.href='../logout.php'"><span>⚙️</span> Logout</button>
    </div>

    <div class="main-content">
        
        <header style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 20px;">
            <h1 style="margin: 0;">My Medical Records</h1>
            
            <div class="user-profile-header">
                
                <div class="action-wrapper">
                    <div class="notification-btn" onclick="toggleDropdown('notifDropdown', event)">
                        <i class="fas fa-bell"></i>
                        <?php if($notif_count > 0): ?><span class="badge"><?php echo $notif_count; ?></span><?php endif; ?>
                    </div>
                    
                    <div id="notifDropdown" class="dropdown-menu">
                        <h4 style="margin:0 0 10px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Notifications</h4>
                        <?php
                        if ($notif_count > 0) {

                            // Loop through notifications and display color-coded status icons

                            while($n_row = $notif_result->fetch_assoc()) {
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
        </header>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; padding: 20px;">
            <?php

            // Check if there are any medical records available

            if ($result_records && $result_records->num_rows > 0) {

                // Loop through and display each medical record as a card

                while($row = $result_records->fetch_assoc()) {
                    
                    // Set default values if fields are empty

                    $r_type = $row['report_type'] ? htmlspecialchars($row['report_type']) : "General Report";
                    $r_date = $row['report_date'] ? date("M d, Y", strtotime($row['report_date'])) : "N/A";
                    $notes = $row['notes'] ? htmlspecialchars($row['notes']) : "No description provided.";
                    
                    // Render the Medical Record 
                    
                    echo '
                    <div style="background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-left: 5px solid #34b3f1;">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
                            <h3 style="margin: 0; color: #1e293b; font-size: 16px;">📂 ' . $r_type . '</h3>
                            <span style="font-size: 12px; color: #888; font-weight: bold;">' . $r_date . '</span>
                        </div>
                        <p style="font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 15px;">' . $notes . '</p>
                        <div style="font-size: 12px; color: #34b3f1; font-weight: 600;">
                            👨‍⚕️ Prescribed by: Dr. ' . htmlspecialchars($row['doctor_name'] ?? 'Doctor') . '
                        </div>
                    </div>';
                }
            } else {

                // Display a fallback message if no records are found

                echo '<div style="grid-column: span 3; text-align: center; color: #888; padding: 50px; background: white; border-radius: 15px;">
                        <span style="font-size: 40px;">📂</span><br>
                        <h3 style="margin-top: 15px;">No Medical Records Found</h3>
                        <p style="font-size: 14px;">Your doctor hasn\'t added any records yet.</p>
                      </div>';
            }
            ?>
        </div>
    </div>
</div>

<script>

    /**
     * Toggles the visibility of a specified dropdown menu.
     * Prevents the event from propagating and triggering the document click listener immediately.
     */

    function toggleDropdown(id, event) {
        event.stopPropagation();
        
        // Hide all other dropdowns before showing the selected one

        document.querySelectorAll('.dropdown-menu').forEach(menu => { 
            if(menu.id !== id) menu.classList.remove('show'); 
        });
        
        // Toggle the specific dropdown

        document.getElementById(id).classList.toggle('show');
    }
    
    /**
     * Closes any open dropdown menus when the user clicks anywhere else on the document.
     */
    
    document.addEventListener('click', () => {
        document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
    });
</script>
</body>
</html>