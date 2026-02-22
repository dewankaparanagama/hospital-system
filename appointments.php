<?php

// Initialize the session to track user state

session_start();

// Check if the user is logged in and has the 'admin' role

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
    header("Location: ../login.php"); 
    exit(); 
}

// Database connection configuration

$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "dpm_system";

$conn = new mysqli($servername, $username, $password, $dbname);

// ==========================================
// 1. APPOINTMENT STATUS UPDATE LOGIC
// ==========================================

// Check if an action to update the status was submitted via POST

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $app_id = (int)$_POST['appointment_id'];
    $new_status = $_POST['new_status'];
    
    // Update the appointment status in the database


    $conn->query("UPDATE appointments SET status = '$new_status' WHERE id = $app_id");
    
    // Redirect back to the same page with the current filters applied

    header("Location: appointments.php?status=" . $_POST['current_status'] . "&date=" . $_POST['current_date']);
    exit();
}

// ==========================================
// FETCH ADMIN DETAILS & NOTIFICATIONS
// ==========================================

$admin_id = $_SESSION['user_id'];
$sql_admin = "SELECT email FROM users WHERE id = $admin_id";
$admin_email = $conn->query($sql_admin)->fetch_assoc()['email'] ?? 'admin@healthcare.com';

// Extract the first part of the email to use as the admin's name

$admin_name = ucfirst(explode('@', $admin_email)[0]); 

// Fetch the 5 most recent pending appointments for the notification dropdown

$result_notif = $conn->query("SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.status = 'Pending' ORDER BY a.id DESC LIMIT 5");
$pending_count = $result_notif ? $result_notif->num_rows : 0;

// ==========================================
// 2. DATE AND STATUS FILTERS
// ==========================================
// Set up variables to handle date navigation and status tab filtering

$current_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$current_status = isset($_GET['status']) ? $_GET['status'] : 'Upcoming';
$prev_date = date('Y-m-d', strtotime($current_date . ' -1 day'));
$next_date = date('Y-m-d', strtotime($current_date . ' +1 day'));

// ==========================================
// 3. FETCH APPOINTMENT DATA
// ==========================================
// Retrieve appointments matching the selected date and status, joining patient and doctor details

$sql_app = "SELECT a.id, a.appointment_date, a.status, p.name as p_name, p.phone, d.name as d_name 
            FROM appointments a 
            JOIN patients p ON a.patient_id = p.id 
            JOIN doctor d ON a.doctor_id = d.id 
            WHERE DATE(a.appointment_date) = '$current_date' AND a.status = '$current_status' 
            ORDER BY a.appointment_date ASC";
$result_app = $conn->query($sql_app);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare - Appointments</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/adminstyle.css?v=1.3">
    
    <style>
        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; }
        .dropdown-menu.show { display: block; }
        .notif-item { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #475569; }
        .notif-item i { color: #3b82f6; margin-right: 8px; }
        .profile-details p { margin: 8px 0; font-size: 13px; color: #64748b; }
        .profile-details strong { color: #0f172a; font-weight: 600; }
        .action-wrapper { position: relative; cursor: pointer; }
        .tab-btn { padding: 8px 20px; border-radius: 20px; border: 1px solid #cbd5e1; background: transparent; cursor: pointer; color: #64748b; font-weight: 500; text-decoration: none; display: inline-block; }
        .tab-btn.active { background: #0ea5e9; color: white; border: none; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        
        <aside class="sidebar">
            <div class="brand-title">HEALTHCARE</div>
            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-chart-pie nav-icon"></i> Dashboard</a>
                <a href="patients.php" class="nav-item"><i class="fa-solid fa-user-group nav-icon"></i> Patients</a>
                <a href="appointments.php" class="nav-item active"><i class="fa-solid fa-calendar-days nav-icon"></i> Appointment</a>
                <a href="medirecord.php" class="nav-item"><i class="fa-solid fa-folder-open nav-icon"></i> Records</a>
                <a href="doctor.php" class="nav-item"><i class="fa-solid fa-user-doctor nav-icon"></i> Doctors</a>
            </nav>
            <a href="../logout.php" style="text-decoration: none; width: 100%; margin-top: auto;"><button class="btn-settings" style="background: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></a>
        </aside>

        <main class="main-content">
            
            <header class="content-header">
                <h1 class="page-title">Appointments Dashboard</h1> 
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
                </div>
            </header>

            <div class="filter-row" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; background: white; padding: 15px 25px; border-radius: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                
                <div class="tab-group" style="display: flex; gap: 12px;">
                    <a href="?date=<?php echo $current_date; ?>&status=Pending" class="tab-btn <?php echo ($current_status=='Pending')?'active':''; ?>">Pending</a>
                    <a href="?date=<?php echo $current_date; ?>&status=Upcoming" class="tab-btn <?php echo ($current_status=='Upcoming')?'active':''; ?>">Upcoming</a>
                    <a href="?date=<?php echo $current_date; ?>&status=Completed" class="tab-btn <?php echo ($current_status=='Completed')?'active':''; ?>">Completed</a>
                    <a href="?date=<?php echo $current_date; ?>&status=Canceled" class="tab-btn <?php echo ($current_status=='Canceled')?'active':''; ?>">Cancelled</a>
                </div>

                <div class="date-control" style="font-weight: 500; color: #1e293b; display: flex; align-items: center; gap: 15px;">
                    <div><i class="fa-regular fa-calendar" style="color: #0ea5e9;"></i> <?php echo $current_date; ?></div>
                    <div style="display: flex; gap: 10px;">
                        <a href="?date=<?php echo $prev_date; ?>&status=<?php echo $current_status; ?>" style="width: 30px; height: 30px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; cursor: pointer; color: black; text-decoration: none;"><i class="fa-solid fa-chevron-left" style="font-size: 12px;"></i></a>
                        <a href="?date=<?php echo $next_date; ?>&status=<?php echo $current_status; ?>" style="width: 30px; height: 30px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; cursor: pointer; color: black; text-decoration: none;"><i class="fa-solid fa-chevron-right" style="font-size: 12px;"></i></a>
                    </div>
                </div>
            </div>

            <div class="appointment-list" style="display: flex; flex-direction: column; gap: 15px;">
                <?php

                // Check if there are appointments for the selected filters

                if ($result_app && $result_app->num_rows > 0) {

                    // Loop through and render each appointment card

                    while($row = $result_app->fetch_assoc()) {
                        $time = date("h:i A", strtotime($row['appointment_date']));
                        echo '
                        <div class="appt-card" style="display: flex; align-items: center; justify-content: space-between; background: white; padding: 18px 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border-left: 5px solid #0ea5e9;">
                            
                            <div style="display: flex; align-items: center; gap: 15px; width: 30%;">
                                <div style="width: 45px; height: 45px; background: #e0e7ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1e3a8a; font-size: 18px;"><i class="fa-solid fa-user"></i></div> 
                                <div>
                                    <div style="font-weight: 600; color: #1e293b; font-size: 15px;">' . htmlspecialchars($row['p_name']) . '</div>
                                    <div style="font-size: 12px; color: #64748b;">Dr. ' . htmlspecialchars($row['d_name']) . '</div>
                                </div>
                            </div>
                            
                            <div style="font-weight: 600; color: #0ea5e9; background: #f0f9ff; padding: 8px 15px; border-radius: 10px; font-size: 14px;"><i class="fa-regular fa-clock"></i> ' . $time . '</div>
                            
                            <div style="color: #475569; font-size: 14px; display: flex; gap: 20px; align-items: center;">
                                <span><i class="fa-solid fa-phone" style="color: #94a3b8;"></i> ' . htmlspecialchars($row['phone']) . '</span>
                                <div style="display: flex; gap: 10px;">';
                                
                                // Display action buttons dynamically based on the current status

                                if($current_status == 'Pending' || $current_status == 'Upcoming'){

                                    // Determine the positive action status based on current state

                                    $accept_status = ($current_status == 'Pending') ? 'Upcoming' : 'Completed';
                                    echo '
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="'.$row['id'].'">
                                        <input type="hidden" name="new_status" value="'.$accept_status.'">
                                        <input type="hidden" name="current_date" value="'.$current_date.'">
                                        <input type="hidden" name="current_status" value="'.$current_status.'">
                                        <button type="submit" style="border: none; background: #10b981; color: white; width: 35px; height: 35px; border-radius: 50%; cursor: pointer;"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                    
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="'.$row['id'].'">
                                        <input type="hidden" name="new_status" value="Canceled">
                                        <input type="hidden" name="current_date" value="'.$current_date.'">
                                        <input type="hidden" name="current_status" value="'.$current_status.'">
                                        <button type="submit" style="border: none; background: #ef4444; color: white; width: 35px; height: 35px; border-radius: 50%; cursor: pointer;"><i class="fa-solid fa-xmark"></i></button>
                                    </form>';
                                } else {

                                    // Just show the status text for Completed or Canceled items

                                    echo '<span style="font-weight:bold; font-size:12px;">'.$current_status.'</span>';
                                }
                                
                        echo '  </div>
                            </div>
                        </div>';
                    }
                } else {
                    
                    // Message to display if the list is empty

                    echo "<div style='text-align: center; color: #888;'>No appointments found for this category and date.</div>";
                }
                ?>
            </div>
        </main>
    </div>

    <script>
        /**
         * Toggles the visibility of dropdown menus (e.g., Notifications).
         */

        function toggleDropdown(id, event) {

            // Stop click event from propagating to the document listener

            event.stopPropagation();
            
            // Close any other open menus

            document.querySelectorAll('.dropdown-menu').forEach(menu => { 
                if(menu.id !== id) menu.classList.remove('show'); 
            });
            
            // Toggle the requested menu

            document.getElementById(id).classList.toggle('show');
        }
        
        /**
         * Closes all dropdowns when clicking outside of them.
         */
        
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
        });
    </script>
</body>
</html>