<?php

// Initialize the session to track user state

session_start();

// ==========================================
// AUTHENTICATION CHECK
// ==========================================
// Verify if the user is logged in and has the 'admin' role

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
    header("Location: ../login.php"); 
    exit(); 
}

// ==========================================
// DATABASE CONNECTION
// ==========================================

$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "dpm_system";

$conn = new mysqli($servername, $username, $password, $dbname);

// ==========================================
// FETCH ADMIN DETAILS
// ==========================================

$admin_id = $_SESSION['user_id'];

// Retrieve the admin's email to generate a display name

$admin_email = $conn->query("SELECT email FROM users WHERE id = $admin_id")->fetch_assoc()['email'] ?? 'admin@hc.com';

// Extract the first part of the email (before '@') and capitalize it for the display name

$admin_name = ucfirst(explode('@', $admin_email)[0]); 

// ==========================================
// FETCH NOTIFICATIONS
// ==========================================
// Retrieve pending appointments for the notification bell

$result_notif = $conn->query("SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.status = 'Pending'");
$pending_count = $result_notif ? $result_notif->num_rows : 0;

// ==========================================
// FETCH APPOINTMENT STATISTICS
// ==========================================
// Get the total number of all appointments

$tot_app = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'] ?? 0;

// Get the total number of currently pending appointments

$pend_app = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE status='Pending'")->fetch_assoc()['c'] ?? 0;

// ==========================================
// FETCH DOCTOR SPECIALIZATIONS
// ==========================================
// Group doctors by their specialization and count how many doctors are in each category

$sql_specs = "SELECT specialization, COUNT(*) as doc_count FROM doctor GROUP BY specialization";
$res_specs = $conn->query($sql_specs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare - Doctors</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/adminstyle.css?v=1.3">
    
    <style>
        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; }
        .dropdown-menu.show { display: block; }
        .notif-item { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .action-wrapper { position: relative; cursor: pointer; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        
        <aside class="sidebar">
            <div class="brand-title">HEALTHCARE</div>
            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-chart-pie nav-icon"></i> Dashboard</a>
                <a href="patients.php" class="nav-item"><i class="fa-solid fa-user-group nav-icon"></i> Patients</a>
                <a href="appointments.php" class="nav-item"><i class="fa-solid fa-calendar-days nav-icon"></i> Appointment</a>
                <a href="medirecord.php" class="nav-item"><i class="fa-solid fa-folder-open nav-icon"></i> Records</a>
                <a href="doctor.php" class="nav-item active"><i class="fa-solid fa-user-doctor nav-icon"></i> Doctors</a>
            </nav>
            <a href="../logout.php" style="text-decoration: none; width: 100%; margin-top: auto;"><button class="btn-settings" style="background: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></a>
        </aside>

        <main class="main-content">
            
            <header class="content-header">
                <h1 class="page-title">Doctors Dashboard</h1> 
                <div class="header-actions">
                    
                    <div class="action-wrapper">
                        <button class="notification-btn" onclick="toggleDropdown('notifDropdown', event)">
                            <i class="fa-regular fa-bell"></i>
                            <?php if($pending_count > 0): ?>
                                <span class="notify-badge" style="background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; position: absolute; top: -5px; right: -5px;"><?php echo $pending_count; ?></span>
                            <?php endif; ?>
                        </button>
                        
                        <div id="notifDropdown" class="dropdown-menu">
                            <h4 style="margin-bottom: 10px; color: #0f172a; font-size: 14px;">Recent Notifications</h4>
                            <?php
                            if ($pending_count > 0) {

                                // Loop through and display recent pending requests

                                while($n_row = $result_notif->fetch_assoc()) {
                                    echo "<div class='notif-item'><i class='fa-solid fa-circle-exclamation'></i> New request: " . htmlspecialchars($n_row['name']) . "</div>";
                                }
                            } else {
                                echo "<div class='notif-item'>No new notifications.</div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </header>

            <div class="section-wrapper">
                <div class="section-header">
                    <h2 class="section-title">Specialist Categories</h2>
                </div>
                
                <div class="cards-grid-3">
                    <?php

                    // Check if there are any specializations available

                    if ($res_specs && $res_specs->num_rows > 0) {

                        // Array of colors for styling the category icons dynamically

                        $colors = ['#0ea5e9', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6'];
                        $i = 0;
                        
                        // Loop through each specialization and render a card

                        while($row = $res_specs->fetch_assoc()) {

                            // Cycle through the colors array

                            $color = $colors[$i % count($colors)];
                            echo '
                            <div class="info-card">
                                <i class="fa-solid fa-stethoscope" style="font-size: 32px; color: '.$color.'; margin-bottom: 15px; display: block;"></i>
                                <span class="card-label">' . htmlspecialchars($row['specialization']) . '</span>
                                <div style="font-size: 12px; color: #64748b; margin-top: 5px;">Doctors: ' . $row['doc_count'] . '</div>
                            </div>';
                            $i++;
                        }
                    } else {

                        // Message to display if no doctors are registered

                        echo "<div style='color: #888;'>No doctors registered yet.</div>";
                    }
                    ?>
                </div>
            </div>

            <div class="section-wrapper">
                <div class="section-header">
                    <h2 class="section-title">Appointments Overview</h2>
                    <a href="appointments.php" class="btn-add-new" style="text-decoration:none;"><i class="fa-solid fa-list"></i> View All</a>
                </div>
                
                <div class="cards-grid-2">
                    <div class="info-card" style="display: flex; flex-direction: column; justify-content: center;">
                        <span class="card-label" style="font-size: 16px;">Total Appointments</span>
                        <h2 style="font-size: 36px; color: #1e293b; margin-top: 10px;"><?php echo $tot_app; ?></h2>
                    </div>
                    
                    <div class="info-card" style="display: flex; flex-direction: column; justify-content: center;">
                        <span class="card-label" style="font-size: 16px;">Pending Appointments</span>
                        <h2 style="font-size: 36px; color: #0ea5e9; margin-top: 10px;"><?php echo $pend_app; ?></h2>
                    </div>
                </div>
            </div>

        </main>
    </div>
    
    <script>

        /**
         * Toggles the visibility of a specified dropdown menu (e.g., Notifications).
         */

        function toggleDropdown(id, event) {

            // Prevent the click event from triggering the document listener immediately

            event.stopPropagation();
            
            // Close any other open dropdown menus

            document.querySelectorAll('.dropdown-menu').forEach(menu => { 
                if(menu.id !== id) menu.classList.remove('show'); 
            });
            
            // Toggle the targeted dropdown menu

            document.getElementById(id).classList.toggle('show');
        }
        
        /**
         * Closes all dropdown menus if the user clicks anywhere else on the document.
         */
        
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
        });
    </script>
</body>
</html>