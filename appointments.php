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
// 1. APPOINTMENT STATUS UPDATE
// ==========================================
// Handle form submissions to update appointment statuses (Accept, Cancel, Complete)

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $app_id = (int)$_POST['appointment_id'];
    $new_status = $_POST['new_status'];
    $curr_date = $_POST['current_date'];
    
    // Prepare and execute the update query

    $stmt_update = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt_update->bind_param("si", $new_status, $app_id);
    
    if ($stmt_update->execute()) {

        // Refresh the page with the updated status filter to show the result

        header("Location: appointments.php?date=" . $curr_date . "&status=" . $new_status);
        exit();
    } else {
        echo "<script>alert('Error updating status!');</script>";
    }
}

// ==========================================
// 2. DATE & STATUS NAVIGATION (Filters)
// ==========================================
// Set up variables for navigating between dates and appointment statuses

$current_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$prev_date = date('Y-m-d', strtotime($current_date . ' -1 day'));
$next_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
$current_status = isset($_GET['status']) ? $_GET['status'] : 'Pending';

// ==========================================
// 3. FETCH NOTIFICATIONS
// ==========================================
// Retrieve the 5 most recent pending appointment requests

$sql_notif = "SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.doctor_id = ? AND a.status = 'Pending' ORDER BY a.id DESC LIMIT 5";
$stmt_notif = $conn->prepare($sql_notif);
$stmt_notif->bind_param("i", $doctor_id);
$stmt_notif->execute();
$res_notif = $stmt_notif->get_result();
$pending_count = $res_notif->num_rows; 

// ==========================================
// 4. FETCH DOCTOR DETAILS (Name & Email)
// ==========================================

$sql_doc = "SELECT name, specialization, email FROM doctor WHERE id = ?";
$stmt_doc = $conn->prepare($sql_doc);
$stmt_doc->bind_param("i", $doctor_id);
$stmt_doc->execute();
$result_doc = $stmt_doc->get_result();

if ($result_doc->num_rows > 0) {
    $doctor_data = $result_doc->fetch_assoc();
    $doctor_name = $doctor_data['name'];
    $doctor_specialization = $doctor_data['specialization'];
    $doctor_email = $doctor_data['email'] ?? "N/A";
} else {

    // Fallback values if doctor data is missing

    $doctor_name = "Unknown";
    $doctor_specialization = "Doctor";
    $doctor_email = "N/A";
}

// ==========================================
// 5. FETCH APPOINTMENTS
// ==========================================
// Retrieve appointments based on the logged-in doctor, selected date, and selected status

$sql_app = "SELECT a.id as app_id, a.appointment_date, a.status, p.name as patient_name, p.phone as patient_phone 
            FROM appointments a 
            LEFT JOIN patients p ON a.patient_id = p.id 
            WHERE a.doctor_id = ? AND DATE(a.appointment_date) = ? AND a.status = ?
            ORDER BY a.appointment_date ASC";

$stmt_app = $conn->prepare($sql_app);
$stmt_app->bind_param("iss", $doctor_id, $current_date, $current_status);
$stmt_app->execute();
$result_appointments = $stmt_app->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Appointments - <?php echo htmlspecialchars($doctor_name); ?></title>
    
    <link rel="stylesheet" href="../assets/Dappointments.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>

        /* Tab Navigation Styles */

        .tab-link { background: none; border: none; padding: 8px 25px; border-radius: 20px; font-size: 13px; font-weight: 500; color: #666; cursor: pointer; transition: 0.3s; text-decoration: none; display: inline-block; }
        .tab-link.active { background: #3fe0d0; color: white; }
        
        /* Action Button Styles */

        .appointment-actions { display: flex; gap: 8px; justify-content: flex-end; width: 25%; }
        .btn-action { padding: 6px 12px; border-radius: 6px; border: none; cursor: pointer; font-size: 11px; font-weight: bold; color: white; transition: 0.2s; }
        .btn-accept { background-color: #00d284; } .btn-accept:hover { background-color: #00b370; }
        .btn-cancel { background-color: #ff4b4b; } .btn-cancel:hover { background-color: #e03e3e; }
        .btn-complete { background-color: #34b3f1; } .btn-complete:hover { background-color: #229fdb; }
        
        /* List Item Layout */

        .patient-info { width: 35%; }
        .appointment-time { width: 20%; }
        .appointment-contact { width: 20%; }

        /* Inline CSS for Header Dropdowns (Notifications & Profile) */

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
                <li class="nav-item active" onclick="window.location.href='appointments.php'"><i class="fas fa-user-friends"></i> Appointment</li>
                <li class="nav-item" onclick="window.location.href='add_medical_report.php'"><i class="fas fa-folder-open"></i> Records</li>
            </ul>
            <div class="settings-btn" onclick="window.location.href='../logout.php'"><i class="fas fa-sign-out-alt"></i> Logout</div>
        </aside>

        <main class="content-area">
            
            <header style="display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid #eee; margin-bottom: 20px;">
                <div class="header-title"><h1 style="margin:0;">Appointment</h1></div>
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

            <div class="appointment-controls">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search patient...">
                </div>
            </div>

            <div class="filter-section">
                <div class="status-tabs">
                    <a href="?date=<?php echo $current_date; ?>&status=Pending" class="tab-link <?php echo ($current_status=='Pending')?'active':''; ?>">New Requests</a>
                    <a href="?date=<?php echo $current_date; ?>&status=Upcoming" class="tab-link <?php echo ($current_status=='Upcoming')?'active':''; ?>">Upcoming</a>
                    <a href="?date=<?php echo $current_date; ?>&status=Completed" class="tab-link <?php echo ($current_status=='Completed')?'active':''; ?>">Completed</a>
                    <a href="?date=<?php echo $current_date; ?>&status=Canceled" class="tab-link <?php echo ($current_status=='Canceled')?'active':''; ?>">Canceled</a>
                </div>
                
                <div class="date-selector">
                    <i class="far fa-calendar-alt"></i> 
                    <span style="margin-right: 15px;">
                        <?php echo ($current_date == date('Y-m-d')) ? "Today, " : ""; ?>
                        <?php echo htmlspecialchars($current_date); ?>
                    </span>
                    <a href="?date=<?php echo $prev_date; ?>&status=<?php echo $current_status; ?>" style="color: inherit; margin-right: 10px;"><i class="fas fa-arrow-left arrow"></i></a>
                    <a href="?date=<?php echo $next_date; ?>&status=<?php echo $current_status; ?>" style="color: inherit;"><i class="fas fa-arrow-right arrow"></i></a>
                </div>
            </div>

            <div class="appointments-list">
                <?php

                // Check if any appointments exist for the selected date and status

                if ($result_appointments->num_rows > 0) {

                    // Loop through and display each appointment

                    while($row = $result_appointments->fetch_assoc()) {
                        
                        // Format the appointment time

                        $datetime = strtotime($row['appointment_date']);
                        $app_time = date("h:i A", $datetime);
                        
                        // Handle empty values gracefully

                        $patient_name = $row['patient_name'] ? $row['patient_name'] : "Unknown Patient";
                        $patient_phone = $row['patient_phone'] ? $row['patient_phone'] : "N/A";
                        ?>
                        
                        <div class="list-item">
                            
                            <div class="patient-info">
                                <div class="patient-avatar"></div>
                                <div class="patient-details">
                                    <h4><?php echo htmlspecialchars($patient_name); ?></h4>
                                    <span>ID: <?php echo htmlspecialchars($row['app_id']); ?></span>
                                </div>
                            </div>
                            
                            <div class="appointment-time"><?php echo htmlspecialchars($app_time); ?></div>
                            <div class="appointment-contact"><?php echo htmlspecialchars($patient_phone); ?></div>
                            
                            <div class="appointment-actions">
                                
                                <?php if ($current_status == 'Pending'): ?>
                                    
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="<?php echo $row['app_id']; ?>">
                                        <input type="hidden" name="new_status" value="Upcoming">
                                        <input type="hidden" name="current_date" value="<?php echo $current_date; ?>">
                                        <button type="submit" class="btn-action btn-accept">Accept</button>
                                    </form>
                                    
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="<?php echo $row['app_id']; ?>">
                                        <input type="hidden" name="new_status" value="Canceled">
                                        <input type="hidden" name="current_date" value="<?php echo $current_date; ?>">
                                        <button type="submit" class="btn-action btn-cancel">Cancel</button>
                                    </form>
                                
                                <?php elseif ($current_status == 'Upcoming'): ?>
                                    
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="<?php echo $row['app_id']; ?>">
                                        <input type="hidden" name="new_status" value="Completed">
                                        <input type="hidden" name="current_date" value="<?php echo $current_date; ?>">
                                        <button type="submit" class="btn-action btn-complete">Complete</button>
                                    </form>
                                    
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="appointment_id" value="<?php echo $row['app_id']; ?>">
                                        <input type="hidden" name="new_status" value="Canceled">
                                        <input type="hidden" name="current_date" value="<?php echo $current_date; ?>">
                                        <button type="submit" class="btn-action btn-cancel">Cancel</button>
                                    </form>
                                
                                <?php else: ?>
                                    <span style="font-size: 12px; font-weight: bold; color: #555;"><?php echo htmlspecialchars($current_status); ?></span>
                                <?php endif; ?>
                            </div>

                        </div>
                        <?php
                    }
                } else {

                    // Fallback message if no appointments are found

                    echo "<div style='text-align:center; margin-top:50px; color:#555;'>No appointments found in this category.</div>";
                }
                ?>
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