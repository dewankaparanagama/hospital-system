<?php
session_start();

// Database Connection
$conn = mysqli_connect("localhost", "root", "", "dpm_system");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$error = "";

if (isset($_POST['login'])) {

    $email = $_POST['email'];
    $password = $_POST['password'];

    // Check if email exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $row['password'])) {

            $current_user_id = $row['id'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['user_id'] = $current_user_id;

            // Admin Redirect
            if ($row['role'] === 'admin') {
                header("Location: admin/dashboard.php");
                exit();

            // Doctor Redirect + Auto-insert
            } elseif ($row['role'] === 'doctor') {

                $doc_email = $row['email'];
                $doc_stmt = $conn->prepare("SELECT id FROM doctor WHERE email=?");
                $doc_stmt->bind_param("s", $doc_email);
                $doc_stmt->execute();
                $doc_res = $doc_stmt->get_result();

                if ($doc_res->num_rows === 1) {
                    $doc_data = $doc_res->fetch_assoc();
                    $_SESSION['doctor_id'] = $doc_data['id'];
                } else {
                    $temp_name = explode('@', $doc_email)[0];
                    $default_specialization = "General Doctor";

                    $insert_stmt = $conn->prepare("INSERT INTO doctor (name, specialization, email) VALUES (?, ?, ?)");
                    $insert_stmt->bind_param("sss", $temp_name, $default_specialization, $doc_email);
                    $insert_stmt->execute();

                    $_SESSION['doctor_id'] = $conn->insert_id;
                }

                header("Location: doctor/dashboard.php");
                exit();

            // Patient Redirect + Auto-insert
            } else {

                $pat_stmt = $conn->prepare("SELECT id FROM patients WHERE user_id=?");
                $pat_stmt->bind_param("i", $current_user_id);
                $pat_stmt->execute();
                $pat_res = $pat_stmt->get_result();

                if ($pat_res->num_rows === 1) {
                    $pat_data = $pat_res->fetch_assoc();
                    $_SESSION['patient_id'] = $pat_data['id'];
                } else {
                    $temp_pat_name = explode('@', $row['email'])[0];
                    $default_phone = "0000000000";

                    $insert_pat_stmt = $conn->prepare("INSERT INTO patients (user_id, name, phone) VALUES (?, ?, ?)");
                    $insert_pat_stmt->bind_param("iss", $current_user_id, $temp_pat_name, $default_phone);
                    $insert_pat_stmt->execute();

                    $_SESSION['patient_id'] = $conn->insert_id;
                }

                header("Location: patient/dashboard.php");
                exit();
            }

        } else {
            $error = "Wrong password!";
        }

    } else {
        $error = "Email not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthCare - Login</title>
    <link rel="stylesheet" href="assets/logingstyle.css">
</head>
<body>
    <div class="ui-wrapper">
        <div class="glass-bubble bubble-top-right"></div>
        <div class="glass-bubble bubble-bottom-left"></div>

        <div class="glass-card">
            <h1>Welcome to HealthCare!</h1>

            <div class="profile-container">
                <div class="profile-ring">
                    <div class="profile-icon">
                        <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="sub-text">Log in to Get Started!</div>

            <form class="input-group" method="POST" action="">
                <div class="input-container">
                    <input type="email" name="email" class="glass-input" placeholder="Enter Your Email" required>
                </div>

                <div class="input-container">
                    <input type="password" name="password" class="glass-input" placeholder="Enter Your Password" required>
                </div>

                <button type="submit" name="login" class="submit-btn">Login</button>
            </form>

            <?php if($error): ?>
                <p style="color:red; margin-top:15px; text-align:center;"><?php echo $error; ?></p>
            <?php endif; ?>

            <div class="footer">
                <a href="register.php">Create a New Account</a> to Register
            </div>
        </div>
    </div>

    <script src="assets/logingscript.js"></script>
    <script>
        // Ensure Enter key triggers login
        document.querySelector('.input-group').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.querySelector('button[name="login"]').click();
            }
        });
    </script>
</body>
</html>