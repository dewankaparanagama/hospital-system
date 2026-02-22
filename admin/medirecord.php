<?php

// Initialize the session to manage user login state
session_start();

// Redirect to the login page if the user is not logged in or lacks admin privileges
if (!isset($_SESSION['admin_user_id'])) { 
    header("Location: ../login.php"); 
    exit(); 
}

// Database connection
$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "dpm_system";

$conn = new mysqli($servername, $username, $password, $dbname);

// ==========================================
// 1. DELETE RECORD LOGIC
// ==========================================

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_record'])) {
    $del_id = (int)$_POST['record_id'];
    $conn->query("DELETE FROM medical_reports WHERE id = $del_id");
    header("Location: medirecord.php");
    exit();
}

// ==========================================
// 2. FETCH ADMIN DETAILS
// ==========================================

$admin_id = $_SESSION['admin_user_id']; // Updated Session
$sql_admin = "SELECT email FROM users WHERE id = $admin_id";
$admin_email = $conn->query($sql_admin)->fetch_assoc()['email'] ?? 'admin@test.com';
$admin_name = ucfirst(explode('@', $admin_email)[0]); 

// ==========================================
// 3. FETCH NOTIFICATIONS
// ==========================================

$result_notif = $conn->query("SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.status = 'Pending' LIMIT 5");
$pending_count = $result_notif ? $result_notif->num_rows : 0;

// ==========================================
// 4. FETCH MEDICAL RECORDS
// ==========================================

$sql_records = "SELECT mr.id, p.name as p_name, d.name as d_name 
                FROM medical_reports mr 
                LEFT JOIN patients p ON mr.patient_id = p.id 
                LEFT JOIN doctor d ON mr.doctor_id = d.id 
                ORDER BY mr.id DESC";
$res_records = $conn->query($sql_records);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare - Records</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/adminstyle.css?v=1.3">
    
    <style>
        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; }
        .dropdown-menu.show { display: block; }
        .notif-item { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #475569; }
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
                <a href="medirecord.php" class="nav-item active"><i class="fa-solid fa-folder-open nav-icon"></i> Records</a>
                <a href="doctor.php" class="nav-item"><i class="fa-solid fa-user-doctor nav-icon"></i> Doctors</a>
            </nav>
            <a href="../logout.php?role=admin" style="text-decoration: none; width: 100%; margin-top: auto;"><button class="btn-settings" style="background: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></a>
        </aside>

        <main class="main-content">
            
            <header class="content-header">
                <h1 class="page-title">Medical Records</h1> 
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

            <div class="records-list" style="display: flex; flex-direction: column; gap: 15px;">
                <?php
                if ($res_records && $res_records->num_rows > 0) {
                    while($row = $res_records->fetch_assoc()) {
                        $date = "N/A"; 
                        echo '
                        <div class="record-card" style="display: flex; align-items: center; justify-content: space-between; background: white; padding: 18px 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border-left: 5px solid #10b981;">
                            
                            <div style="display: flex; align-items: center; gap: 15px; width: 35%;">
                                <div style="width: 45px; height: 45px; background: #d1fae5; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #047857; font-size: 18px;"><i class="fa-solid fa-file-medical"></i></div> 
                                <div>
                                    <div style="font-weight: 600; color: #1e293b; font-size: 15px;">Medical Report #' . htmlspecialchars($row['id']) . '</div>
                                    <div style="font-size: 12px; color: #64748b;">Patient: ' . htmlspecialchars($row['p_name'] ?? 'Unknown') . '</div>
                                </div>
                            </div>
                            
                            <div style="font-weight: 500; color: #475569; font-size: 14px;"><i class="fa-solid fa-user-doctor" style="color: #94a3b8; margin-right: 5px;"></i> Dr. ' . htmlspecialchars($row['d_name'] ?? 'Doctor') . '</div>
                            
                            <div style="font-weight: 500; color: #64748b; font-size: 14px;"><i class="fa-regular fa-calendar-days" style="margin-right: 5px;"></i> ' . $date . '</div>
                            
                            <div>
                                <form method="POST" onsubmit="return confirm(\'Delete this record?\');">
                                    <input type="hidden" name="record_id" value="'.$row['id'].'">
                                    <button type="submit" name="delete_record" style="border: none; background: #ef4444; color: white; padding: 8px 15px; border-radius: 10px; cursor: pointer; font-size: 13px; font-weight: 500;"><i class="fa-solid fa-trash" style="margin-right: 5px;"></i> Delete</button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo "<div style='text-align: center; color: #888;'>No records found in the database.</div>";
                }
                ?>
            </div>
        </main>
    </div>

    <script>
        function toggleDropdown(id, event) {
            event.stopPropagation();
            document.querySelectorAll('.dropdown-menu').forEach(menu => { 
                if(menu.id !== id) menu.classList.remove('show'); 
            });
            document.getElementById(id).classList.toggle('show');
        }
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
        });
    </script>
</body>
</html>