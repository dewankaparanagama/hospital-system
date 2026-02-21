<?php

// Initialize the session to manage user login state

session_start();

// Include the database connection configuration

include __DIR__ . '/../config/database.php'; 

// ==========================================
// AUTHENTICATION CHECK
// ==========================================
// Redirect to the login page if the user is not logged in

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Store the logged-in doctor's ID

$doctor_id = $_SESSION['doctor_id'];

// ==========================================
// 1. SAVE NEW MEDICAL RECORD TO DATABASE
// ==========================================
// Check if the form has been submitted via POST request

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_record'])) {
    $p_id = $_POST['patient_id'];
    $r_type = $_POST['report_type'];
    $r_notes = $_POST['notes'];
    $r_date = date('Y-m-d'); // Current date

    // Prepare and execute the SQL query to insert the new record

    $stmt_insert = $conn->prepare("INSERT INTO medical_reports (patient_id, doctor_id, report_type, notes, report_date) VALUES (?, ?, ?, ?, ?)");
    $stmt_insert->bind_param("iisss", $p_id, $doctor_id, $r_type, $r_notes, $r_date);
    
    // If successful, show an alert and refresh the page\

    if ($stmt_insert->execute()) {
        echo "<script>alert('Medical Record Added Successfully!'); window.location.href='add_medical_report.php?patient_id=".$p_id."';</script>";
        exit();
    }
}

// ==========================================
// 2. FETCH DOCTOR DETAILS (NAME, ROLE, EMAIL)
// ==========================================

$stmt_doc = $conn->prepare("SELECT name, specialization, email FROM doctor WHERE id = ?");
$stmt_doc->bind_param("i", $doctor_id);
$stmt_doc->execute();
$doctor_data = $stmt_doc->get_result()->fetch_assoc();

// Assign fetched data or default values if empty

$doctor_name = $doctor_data['name'] ?? "Unknown";
$doctor_specialization = $doctor_data['specialization'] ?? "Doctor";
$doctor_email = $doctor_data['email'] ?? "N/A";

// ==========================================
// 3. FETCH NOTIFICATIONS
// ==========================================
// Get the latest 5 pending appointment requests for this doctor

$sql_notif = "SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.doctor_id = ? AND a.status = 'Pending' ORDER BY a.id DESC LIMIT 5";
$stmt_notif = $conn->prepare($sql_notif);
$stmt_notif->bind_param("i", $doctor_id);
$stmt_notif->execute();
$res_notif = $stmt_notif->get_result();
$pending_count = $res_notif->num_rows; 

// ==========================================
// 4. FETCH PATIENT LIST FOR DROPDOWN
// ==========================================
// Get unique patients who have booked appointments with this doctor

$sql_plist = "SELECT DISTINCT p.id, p.name FROM patients p JOIN appointments a ON p.id = a.patient_id WHERE a.doctor_id = ?";
$stmt_plist = $conn->prepare($sql_plist);
$stmt_plist->bind_param("i", $doctor_id);
$stmt_plist->execute();
$result_plist = $stmt_plist->get_result();

// ==========================================
// 5. FETCH SELECTED PATIENT DETAILS
// ==========================================
// Check if a specific patient was selected from the dropdown

$selected_p_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : null;
$p_name = "N/A"; 
$p_contact = "N/A"; 

if ($selected_p_id) {

    // Fetch details for the selected patient

    $stmt_p = $conn->prepare("SELECT name, phone FROM patients WHERE id = ?");
    $stmt_p->bind_param("i", $selected_p_id);
    $stmt_p->execute();
    $res_p = $stmt_p->get_result();
    
    if ($res_p->num_rows > 0) {
        $row_p = $res_p->fetch_assoc();
        $p_name = $row_p['name'];
        $p_contact = $row_p['phone'] ? $row_p['phone'] : "N/A";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Records - <?php echo htmlspecialchars($doctor_name); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/Drecords.css">
    
    <style>
        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; text-align: left; }
        .dropdown-menu.show { display: block; }
        .action-wrapper { position: relative; cursor: pointer; display: inline-block; margin-left: 15px; }
        .user-profile { display: flex; align-items: center; justify-content: flex-end; }
        .notification-btn { background: white; border: 1px solid #e2e8f0; padding: 8px 12px; border-radius: 50%; font-size: 18px; color: #64748b; cursor: pointer; position: relative; }
        .badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; font-weight: bold; }
        .user-pill { display: flex; align-items: center; background: white; border: 1px solid #e2e8f0; padding: 5px 15px; border-radius: 30px; gap: 10px; cursor: pointer; }
        .notif-item { padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #333; }
        .notif-item:last-child { border-bottom: none; }
    </style>
</head>
<body>
    <div class="main-container">
        
        <aside class="sidebar">
            <div class="logo"><h2>HEALTHCARE</h2></div>
            <ul class="nav-menu">
                <li class="nav-item" onclick="window.location.href='dashboard.php'"><i class="fas fa-chart-pie"></i> Dashboard</li>
                <li class="nav-item" onclick="window.location.href='appointments.php'"><i class="fas fa-user-friends"></i> Appointment</li>
                <li class="nav-item active" onclick="window.location.href='add_medical_report.php'"><i class="fas fa-folder-open"></i> Records</li>
            </ul>
            <div class="settings-btn" onclick="window.location.href='../logout.php'"><i class="fas fa-sign-out-alt"></i> Logout</div>
        </aside>

        <main class="content-area">
            
            <header style="display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid #eee; margin-bottom: 20px;">
                <div class="header-title"><h1 style="margin:0;">Manage Medical Records</h1></div>
                <div class="user-profile">
                    
                    <div class="action-wrapper">
                        <div class="notification-btn" onclick="toggleDropdown('notifDropdown', event)">
                            <i class="fas fa-bell"></i>
                            <?php if($pending_count > 0): ?><span class="badge"><?php echo $pending_count; ?></span><?php endif; ?>
                        </div>
                        
                        <div id="notifDropdown" class="dropdown-menu">
                            <h4 style="margin:0 0 10px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Notifications</h4>
                            <?php
                            if ($pending_count > 0) {

                                // Loop through notifications and display them

                                while($n_row = $res_notif->fetch_assoc()) {
                                    echo "<div class='notif-item'><i class='fas fa-exclamation-circle' style='color:#3fe0d0; margin-right:5px;'></i> Request from: " . htmlspecialchars($n_row['name']) . "</div>";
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
                                <span style="display:block; font-weight:bold; font-size:14px; color:#333;"><?php echo htmlspecialchars($doctor_name); ?></span>
                                <span style="font-size:11px; color:#888;"><?php echo htmlspecialchars($doctor_specialization); ?></span>
                            </div>
                            <i class="fas fa-user-circle avatar" style="font-size: 28px; color: #cbd5e1;"></i>
                            <i class="fas fa-chevron-down" style="font-size: 12px; color: #64748b;"></i>
                        </div>
                        
                        <div id="profDropdown" class="dropdown-menu">
                            <h4 style="margin:0 0 10px 0; border-bottom:1px solid #eee; padding-bottom:10px;">My Profile</h4>
                            <p style="margin:5px 0; font-size:13px;"><strong>System ID:</strong> #<?php echo $doctor_id; ?></p>
                            <p style="margin:5px 0; font-size:13px;"><strong>Name:</strong> Dr. <?php echo htmlspecialchars($doctor_name); ?></p>
                            <p style="margin:5px 0; font-size:13px;"><strong>Email:</strong> <?php echo htmlspecialchars($doctor_email); ?></p>
                            <p style="margin:5px 0 15px 0; font-size:13px;"><strong>Role:</strong> <?php echo htmlspecialchars($doctor_specialization); ?></p>
                            <button onclick="window.location.href='../logout.php'" style="width:100%; padding:8px; background:#ef4444; color:white; border:none; border-radius:6px; cursor:pointer;"><i class="fas fa-sign-out-alt"></i> Logout</button>
                        </div>
                    </div>

                </div>
            </header>

            <div class="records-layout" style="display:flex; gap:20px;">
                
                <div class="right-panel" style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3 style="margin: 0;">Select Patient</h3>
                        
                        <form method="GET" action="" style="display: flex; gap: 5px;">
                            <select name="patient_id" onchange="this.form.submit()" style="padding: 8px 12px; border-radius: 8px; border: 1px solid #ccc; outline: none; font-size: 14px; cursor: pointer;">
                                <option value="">-- Choose Patient --</option>
                                <?php

                                // Populate the dropdown list dynamically

                                if ($result_plist->num_rows > 0) {
                                    while($pat = $result_plist->fetch_assoc()) {

                                        // Keep the selected patient highlighted after page reload

                                        $selected = ($selected_p_id == $pat['id']) ? "selected" : "";
                                        echo "<option value='" . $pat['id'] . "' $selected>" . htmlspecialchars($pat['name']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </form>
                    </div>

                    <?php if($selected_p_id): ?>
                    <div class="patient-details-card" style="background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
                        <div style="display:flex; align-items:center; gap:15px; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                            <div style="width: 50px; height: 50px; background: #e0f2fe; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #0284c7; font-size: 20px;"><i class="far fa-user"></i></div>
                            <div>
                                <h4 style="margin:0; font-size:18px;"><?php echo htmlspecialchars($p_name); ?></h4>
                                <small style="color:#666;">Patient ID: #<?php echo htmlspecialchars($selected_p_id); ?></small>
                            </div>
                        </div>
                        <p><strong>Contact:</strong> <?php echo htmlspecialchars($p_contact); ?></p>
                    </div>
                    <?php else: ?>
                    <div style="background: white; padding: 40px; border-radius: 15px; text-align:center; color:#888;">Please select a patient from the dropdown to view details and add records.</div>
                    <?php endif; ?>
                </div>

                <div class="left-panel" style="flex: 1.2;">
                    <?php if($selected_p_id): ?>
                    <div style="background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid #3fe0d0;">
                        <h3 style="margin-top:0; margin-bottom: 20px;">Add New Medical Record</h3>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="patient_id" value="<?php echo $selected_p_id; ?>">
                            
                            <div style="margin-bottom: 15px;">
                                <label style="display:block; font-weight:bold; margin-bottom:5px; font-size:14px;">Report Type:</label>
                                <select name="report_type" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
                                    <option value="General Prescription">General Prescription</option>
                                    <option value="Blood Test Report">Blood Test Report</option>
                                    <option value="X-Ray Scan">X-Ray Scan</option>
                                    <option value="MRI Scan">MRI Scan</option>
                                    <option value="Diagnosis Note">Diagnosis Note</option>
                                </select>
                            </div>

                            <div style="margin-bottom: 20px;">
                                <label style="display:block; font-weight:bold; margin-bottom:5px; font-size:14px;">Medical Notes / Description:</label>
                                <textarea name="notes" rows="4" required placeholder="Type the prescription or diagnosis details here..." style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc; font-family: 'Poppins'; resize:vertical;"></textarea>
                            </div>

                            <button type="submit" name="submit_record" style="width:100%; background: #3fe0d0; color: white; border: none; padding: 12px; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;"><i class="fas fa-save"></i> Save Record to Patient Profile</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>

    <script>

        /**
         * Toggles the visibility of a specified dropdown menu (e.g., Notifications or Profile).
         * Prevents the click event from bubbling up to the document listener.
         */

        function toggleDropdown(id, event) {
            event.stopPropagation();
            
            // Close any other open dropdown menus

            document.querySelectorAll('.dropdown-menu').forEach(menu => { 
                if(menu.id !== id) menu.classList.remove('show'); 
            });
            
            // Toggle the targeted dropdown
            
            document.getElementById(id).classList.toggle('show');
        }
        
        /**
         * Closes all dropdown menus if the user clicks anywhere else on the page.
         */
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
        });
    </script>
</body>
</html>