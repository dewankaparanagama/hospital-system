<?php

// Initialize the session to manage user login state
session_start();

// Redirect to the login page if the user is not logged in or lacks admin privileges
if (!isset($_SESSION['admin_user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Database Connection
$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "dpm_system";

$conn = new mysqli($servername, $username, $password, $dbname);

// ==========================================
// 1. DELETE PATIENT LOGIC
// ==========================================

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_patient'])) {
    $del_id = (int)$_POST['delete_id'];
    $conn->query("DELETE FROM patients WHERE id = $del_id");
    header("Location: patients.php");
    exit();
}

// ==========================================
// FETCH ADMIN DETAILS
// ==========================================

$admin_id = $_SESSION['admin_user_id']; // Updated Session
$sql_admin = "SELECT email FROM users WHERE id = ?";
$stmt_admin = $conn->prepare($sql_admin);
$stmt_admin->bind_param("i", $admin_id);
$stmt_admin->execute();
$admin_email = $stmt_admin->get_result()->fetch_assoc()['email'] ?? 'admin@healthcare.com';

$admin_name = ucfirst(explode('@', $admin_email)[0]); 

// ==========================================
// FETCH NOTIFICATIONS
// ==========================================

$sql_notif = "SELECT a.id, p.name FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.status = 'Pending' ORDER BY a.id DESC LIMIT 5";
$result_notif = $conn->query($sql_notif);
$pending_count = $result_notif ? $result_notif->num_rows : 0;

// ==========================================
// 2. FETCH PATIENTS DATA FROM DATABASE
// ==========================================

$search = isset($_GET['search']) ? $_GET['search'] : '';
$search_query = $search ? "WHERE p.name LIKE '%$search%' OR u.email LIKE '%$search%'" : "";

$sql_patients = "SELECT p.id, p.name, p.phone, u.email 
                 FROM patients p 
                 LEFT JOIN users u ON p.user_id = u.id 
                 $search_query 
                 ORDER BY p.id DESC";
$result_patients = $conn->query($sql_patients);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare - Patients Dashboard</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/adminstyle.css?v=1.2">
    
    <style>
        .dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 12px; width: 260px; padding: 15px; z-index: 1000; border: 1px solid #e2e8f0; }
        .dropdown-menu.show { display: block; }
        .notif-item { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #475569; }
        .notif-item i { color: #3b82f6; margin-right: 8px; }
        .profile-details p { margin: 8px 0; font-size: 13px; color: #64748b; }
        .profile-details strong { color: #0f172a; font-weight: 600; }
        .action-wrapper { position: relative; cursor: pointer; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        
        <aside class="sidebar">
            <div class="brand-title">HEALTHCARE</div>
            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-chart-pie nav-icon"></i> Dashboard</a>
                <a href="patients.php" class="nav-item active"><i class="fa-solid fa-user-group nav-icon"></i> Patients</a>
                <a href="appointments.php" class="nav-item"><i class="fa-solid fa-calendar-days nav-icon"></i> Appointment</a>
                <a href="medirecord.php" class="nav-item"><i class="fa-solid fa-folder-open nav-icon"></i> Records</a>
                <a href="doctor.php" class="nav-item"><i class="fa-solid fa-user-doctor nav-icon"></i> Doctors</a>
            </nav>
            <a href="../logout.php?role=admin" style="text-decoration: none; width: 100%; margin-top: auto;"><button class="btn-settings" style="background: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Logout</button></a>
        </aside>

        <main class="main-content">
            
            <header class="content-header">
                <h1 class="page-title">Patients Management</h1> 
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

            <form method="GET" action="" class="toolbar" style="margin-bottom: 20px;">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="search-input" placeholder="Search patient by name or email..." style="padding: 10px 15px; border-radius: 10px; border: 1px solid #ccc; width: 300px;">
                <button type="submit" style="padding: 10px 15px; background: #0ea5e9; color: white; border: none; border-radius: 8px; cursor: pointer; margin-left: 5px;">Search</button>
            </form>

            <div class="records-list">
                <?php
                if ($result_patients && $result_patients->num_rows > 0) {
                    while($row = $result_patients->fetch_assoc()) {
                        $email = $row['email'] ? $row['email'] : "No Email";
                        $phone = $row['phone'] ? $row['phone'] : "N/A";
                        
                        echo '
                        <div class="record-card" style="background: white; padding: 15px 20px; border-radius: 15px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 4px solid #0ea5e9;">
                            
                            <div style="width: 40%;">
                                <strong>' . htmlspecialchars($row['name']) . '</strong> <br> 
                                <small style="color: #64748b;">' . htmlspecialchars($email) . '</small>
                            </div>
                            
                            <div style="width: 30%; color: #475569;">
                                <i class="fa-solid fa-phone" style="font-size:12px; margin-right:5px;"></i> ' . htmlspecialchars($phone) . '
                            </div>
                            
                            <div>
                                <form method="POST" action="" onsubmit="return confirm(\'Are you sure you want to delete this patient?\');">
                                    <input type="hidden" name="delete_id" value="' . $row['id'] . '">
                                    <button type="submit" name="delete_patient" style="padding: 8px 15px; background: #ef4444; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 13px;"><i class="fa-solid fa-trash" style="margin-right: 5px;"></i> Delete</button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo "<div style='text-align: center; color: #888; padding: 20px;'>No patients found.</div>";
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