<?php

// Initialize the session to track user state

session_start();

// ==========================================
// AUTHENTICATION CHECK
// ==========================================
// Check if the user is logged in and has the 'admin' role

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

// Check if there are any errors during the connection process

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$admin_id = $_SESSION['user_id'];

// ==========================================
// 1. FETCH ADMIN DETAILS
// ==========================================

$sql_admin = "SELECT email, role FROM users WHERE id = ?";
$stmt_admin = $conn->prepare($sql_admin);
$stmt_admin->bind_param("i", $admin_id);
$stmt_admin->execute();
$result_admin = $stmt_admin->get_result();

// Set default fallback values

$admin_email = "admin@healthcare.com";
$admin_name = "Admin User";

if ($result_admin->num_rows > 0) {
    $row_admin = $result_admin->fetch_assoc();
    $admin_email = $row_admin['email'];
    
    // Extract the part of the email before the '@' symbol to use as the admin's display name

    $admin_name = ucfirst(explode('@', $admin_email)[0]); 
}

// ==========================================
// 2. FETCH NOTIFICATIONS (Latest Pending Appointments)
// ==========================================

$sql_notif = "SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.status = 'Pending' ORDER BY a.id DESC LIMIT 5";
$result_notif = $conn->query($sql_notif);
$pending_count = $result_notif ? $result_notif->num_rows : 0;

// ==========================================
// 3. FETCH DASHBOARD STATISTICS (Actual Counts)
// ==========================================

$tot_patients = 0; 
$tot_doctors = 0;

// Get the total number of registered patients

$res_pats = $conn->query("SELECT COUNT(*) as count FROM patients");
if($res_pats) $tot_patients = $res_pats->fetch_assoc()['count'];

// Get the total number of registered doctors

$res_docs = $conn->query("SELECT COUNT(*) as count FROM doctor");
if($res_docs) $tot_doctors = $res_docs->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare - Admin Dashboard</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/adminstyle.css?v=1.2">

    <style>
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 10px;
            background: white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-radius: 12px;
            width: 260px;
            padding: 15px;
            z-index: 1000;
            border: 1px solid #e2e8f0;
        }
        .dropdown-menu.show { display: block; }
        
        .notif-item { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #475569; }
        .notif-item:last-child { border-bottom: none; }
        .notif-item i { color: #3b82f6; margin-right: 8px; }

        .profile-details { text-align: left; }
        .profile-details p { margin: 8px 0; font-size: 13px; color: #64748b; }
        .profile-details strong { color: #0f172a; font-weight: 600; }
        
        .header-actions { display: flex; gap: 20px; align-items: center; }
        .action-wrapper { position: relative; cursor: pointer; }
    </style>
</head>
<body>

    <div class="dashboard-container">
        
        <aside class="sidebar">
            <div class="brand-title">HEALTHCARE</div>

            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item active"><i class="fa-solid fa-chart-pie nav-icon"></i> Dashboard</a>
                <a href="patients.php" class="nav-item"><i class="fa-solid fa-user-group nav-icon"></i> Patients</a>
                <a href="appointments.php" class="nav-item"><i class="fa-solid fa-calendar-days nav-icon"></i> Appointment</a>
                <a href="medirecord.php" class="nav-item"><i class="fa-solid fa-folder-open nav-icon"></i> Records</a>
                <a href="doctor.php" class="nav-item"><i class="fa-solid fa-user-doctor nav-icon"></i> Doctors</a>
            </nav>

            <a href="../logout.php" style="text-decoration: none; width: 100%; margin-top: auto;">
                <button class="btn-settings" style="background: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </a>
        </aside>

        <main class="main-content">
            
            <header class="content-header">
                <h1 class="page-title">Dashboard Overview</h1> 
                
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
                                
                                // Loop through and display notifications

                                while($n_row = $result_notif->fetch_assoc()) {
                                    echo "<div class='notif-item'><i class='fa-solid fa-circle-exclamation'></i> New request: " . htmlspecialchars($n_row['name']) . "</div>";
                                }
                            } else {
                                echo "<div class='notif-item'>No new notifications.</div>";
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="action-wrapper">
                        <div class="user-pill" onclick="toggleDropdown('profDropdown', event)">
                            <div class="u-info">
                                <span class="u-name"><?php echo htmlspecialchars($admin_name); ?></span> 
                                <span class="u-role">Administrator</span>
                            </div>
                            <div class="u-avatar"><i class="fa-solid fa-user"></i></div>
                            <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                        </div>
                        
                        <div id="profDropdown" class="dropdown-menu">
                            <h4 style="margin-bottom: 10px; color: #0f172a; font-size: 14px; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;">My Profile</h4>
                            <div class="profile-details">
                                <p><strong>System ID:</strong> #<?php echo htmlspecialchars($admin_id); ?></p>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($admin_name); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($admin_email); ?></p>
                                <p><strong>Role:</strong> Administrator</p>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="stats-grid">
                
                <div class="stat-card">
                    <div>
                        <div class="card-title">Total Patients</div>
                        <h2><?php echo $tot_patients; ?></h2>
                    </div>
                    <i class="fa-solid fa-users card-icon"></i>
                </div>
                
                <div class="stat-card">
                    <div>
                        <div class="card-title">Total Doctors</div>
                        <h2><?php echo $tot_doctors; ?></h2>
                    </div>
                    <i class="fa-solid fa-user-doctor card-icon"></i>
                </div>
                
            </div>

        </main>
    </div>

    <script>

        /**
         * Toggles the visibility of a specified dropdown menu.
         */

        function toggleDropdown(id, event) {

            // Prevent event from bubbling to document click listener immediately

            event.stopPropagation();
            
            // Close any other open dropdown menus

            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                if(menu.id !== id) menu.classList.remove('show');
            });
            
            // Toggle the clicked dropdown menu

            document.getElementById(id).classList.toggle('show');
        }

        /**
         * Close all dropdowns when clicking outside of them (anywhere else on the document).
         */
        
        document.addEventListener('click', function(event) {
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.classList.remove('show');
            });
        });
    </script>
    
    <script src="adminscript.js"></script>
</body>
</html>