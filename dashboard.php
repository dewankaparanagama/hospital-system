<?php

// Initialize the session to track user state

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
// 1. FETCH DOCTOR DETAILS
// ==========================================
// Retrieve the doctor's name, specialization, and email

$sql = "SELECT name, specialization, email FROM doctor WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $doctor_data = $result->fetch_assoc();
    $doctor_name = $doctor_data['name'];
    $doctor_specialization = $doctor_data['specialization'];
    $doctor_email = $doctor_data['email'] ?? "N/A";
} else {

    // Fallback values if the doctor record is not found

    $doctor_name = "Unknown";
    $doctor_specialization = "Doctor";
    $doctor_email = "N/A";
}

// ==========================================
// 2. FETCH DASHBOARD STATISTICS
// ==========================================

$today = date('Y-m-d');

// Get total appointments for today

$tot_apps = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $doctor_id AND DATE(appointment_date) = '$today'")->fetch_assoc()['count'] ?? 0;

// Get all pending appointment requests

$pend_apps = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $doctor_id AND status = 'Pending'")->fetch_assoc()['count'] ?? 0;

// Get total unique patients who have booked with this doctor

$tot_pats = $conn->query("SELECT COUNT(DISTINCT patient_id) as count FROM appointments WHERE doctor_id = $doctor_id")->fetch_assoc()['count'] ?? 0;

// ==========================================
// 3. FETCH UPCOMING APPOINTMENTS
// ==========================================
// Retrieve up to 4 upcoming appointments scheduled for today

$sql_upcoming = "SELECT p.name AS patient_name, a.appointment_date 
                 FROM appointments a JOIN patients p ON a.patient_id = p.id 
                 WHERE a.doctor_id = $doctor_id AND a.status = 'Upcoming' AND DATE(a.appointment_date) = '$today' 
                 ORDER BY a.appointment_date ASC LIMIT 4";
$result_upcoming = $conn->query($sql_upcoming);

// ==========================================
// 4. FETCH RECENT MEDICAL RECORDS
// ==========================================
// Retrieve the 4 most recent medical records added by this doctor

$sql_med_rec = "SELECT mr.id, p.name AS patient_name 
                FROM medical_reports mr JOIN patients p ON mr.patient_id = p.id 
                WHERE mr.doctor_id = $doctor_id ORDER BY mr.id DESC LIMIT 4";
$result_med_rec = $conn->query($sql_med_rec);

// ==========================================
// 5. FETCH NOTIFICATIONS
// ==========================================
// Get the latest 5 pending appointment requests for the notification bell

$res_notif = $conn->query("SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.doctor_id = $doctor_id AND a.status = 'Pending' ORDER BY a.id DESC LIMIT 5");
$pending_count = $res_notif ? $res_notif->num_rows : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - <?php echo htmlspecialchars($doctor_name); ?></title>
    
    <link rel="stylesheet" href="../assets/Ddashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
                <li class="nav-item active" onclick="window.location.href='dashboard.php'"><i class="fas fa-chart-pie"></i> Dashboard</li>
                <li class="nav-item" onclick="window.location.href='appointments.php'"><i class="fas fa-user-friends"></i> Appointment</li>
                <li class="nav-item" onclick="window.location.href='add_medical_report.php'"><i class="fas fa-folder-open"></i> Records</li>
            </ul>
            <div class="settings-btn" onclick="window.location.href='../logout.php'"><i class="fas fa-sign-out-alt"></i> Logout</div>
        </aside>

        <main class="content-area">
            
            <header style="display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid #eee; margin-bottom: 20px;">
                <div class="header-title"><h1 style="margin:0;">Dashboard</h1></div>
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

                                // Loop through and display notifications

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

            <section class="welcome-section">
                <h2>Welcome back, Dr. <?php echo htmlspecialchars($doctor_name); ?></h2>
                <p>Your Welcome Dashboard today!</p>
            </section>

            <section class="stats-row">
                <div class="stat-card"><div class="stat-content"><i class="far fa-calendar-alt"></i><span>Total Appointments (<?php echo $tot_apps; ?>)</span></div></div>
                <div class="stat-card"><div class="stat-content"><i class="fas fa-redo"></i><span>Pending Appointments (<?php echo $pend_apps; ?>)</span></div></div>
                <div class="stat-card"><div class="stat-content"><i class="far fa-user"></i><span>Total Patients (<?php echo $tot_pats; ?>)</span></div></div>
            </section>

            <section class="bottom-grid">
                
                <div class="upcoming-appointments">
                    <h3>Upcoming Appointment <br><span class="subtitle">Today</span></h3>
                    <div class="appointment-list">
                        <?php

                        // Check if there are appointments today and display them

                        if ($result_upcoming && $result_upcoming->num_rows > 0) {
                            while($row = $result_upcoming->fetch_assoc()) {
                                $time = date("h:i A", strtotime($row['appointment_date']));
                                echo '<div class="appointment-item" style="display: flex; justify-content: space-between; align-items: center;">';
                                echo '  <div><div class="circle" style="display:inline-block; margin-right:8px;"></div> Patient: ' . htmlspecialchars($row['patient_name']) . '</div>';
                                echo '  <span style="font-size:12px; color:#555; font-weight:bold;">' . $time . '</span>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="appointment-item" style="justify-content:center; color:#888;">No upcoming appointments.</div>';
                        }
                        ?>
                    </div>
                    <a href="appointments.php" class="view-all">View All >></a>
                </div>

                <div class="medical-records">
                    <h3>Medical Records Overview <br><span class="subtitle">Recent Patients</span></h3>
                    <div class="records-grid">
                        <?php
                        
                        // Display recent medical records

                        if ($result_med_rec && $result_med_rec->num_rows > 0) {
                            while($m_row = $result_med_rec->fetch_assoc()) {
                                echo '<div class="record-card" style="font-size:13px; text-align:center;">Report #' . $m_row['id'] . '<br><small style="color:#666;">' . htmlspecialchars($m_row['patient_name']) . '</small></div>';
                            }
                        } else {
                            echo '<div style="grid-column: span 2; text-align:center; color:#888; font-size:14px; padding:20px;">No recent records found.</div>';
                        }
                        ?>
                    </div>
                    <a href="add_medical_report.php" class="view-all">View All >></a>
                </div>
            </section>
        </main>
    </div>

    <script>

        /**
         * Toggles the visibility of a specified dropdown menu.
         */

        function toggleDropdown(id, event) {

            // Prevent event from bubbling to document click listener immediately

            event.stopPropagation();
            
            // Close other open menus

            document.querySelectorAll('.dropdown-menu').forEach(menu => { 
                if(menu.id !== id) menu.classList.remove('show'); 
            });
            
            // Toggle the clicked menu

            document.getElementById(id).classList.toggle('show');
        }
        
        /**
         * Close all dropdowns if user clicks anywhere else on the screen.
         */
        
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
        });
    </script>
</body>
</html>