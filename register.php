<?php
session_start();
require_once __DIR__ . "/config/database.php";

$message = "";

if (isset($_POST['register'])) {
    $role = $_POST['role'];
 
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // secure hashing

    // Common fields
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $age = $_POST['age'] ?? null;
    $gender = $_POST['gender'] ?? null;

    // Doctor fields
    $medical_id = $_POST['medical_id'] ?? null;
    $specialization = $_POST['specialization'] ?? null;

    // Admin fields
    $staff_id = $_POST['staff_id'] ?? null;
    $access_code = $_POST['access_code'] ?? null;

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $message = "Email already registered!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users 
            (role, first_name, last_name, email, password, age, gender, medical_id, specialization, staff_id, access_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "sssssiissss",
            $role, $first_name, $last_name, $email, $password, $age, $gender, $medical_id, $specialization, $staff_id, $access_code
        );
        if ($stmt->execute()) {
            $message = "User registered successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HealthCare - Register</title>
    <link rel="stylesheet" href="assets/logingstyle.css">
</head>
<body>
<div class="ui-wrapper">
    <div class="glass-bubble bubble-top-right"></div>
    <div class="glass-bubble bubble-bottom-left"></div>

    <div class="glass-card">
        <h1>Create Account</h1>
        <div class="sub-text">Select your role to continue</div>

        <div class="role-selector">
            <button class="role-btn active" onclick="switchTab('patient')">Patient</button>
            <button class="role-btn" onclick="switchTab('doctor')">Doctor</button>
            <button class="role-btn" onclick="switchTab('admin')">Admin</button>
        </div>

        <div class="input-group">

            <!-- Patient Form -->
            <form id="patient-form" method="POST">
                <input type="hidden" name="role" value="patient">
                <input type="text" name="first_name" class="glass-input" placeholder="First Name" required>
                <input type="text" name="last_name" class="glass-input" placeholder="Last Name" required>
                <input type="number" name="age" class="glass-input" placeholder="Age" required>
                <select name="gender" class="glass-input" required>
                    <option value="" disabled selected>Select Gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
                <input type="email" name="email" class="glass-input" placeholder="Email" required>
                <input type="password" name="password" class="glass-input" placeholder="Password" required>
                <button type="submit" name="register" class="submit-btn">Register Patient</button>
            </form>

            <!-- Doctor Form -->
            <form id="doctor-form" style="display: none;" method="POST">
                <input type="hidden" name="role" value="doctor">
                <input type="text" name="first_name" class="glass-input" placeholder="Full Name" required>
                <input type="text" name="medical_id" class="glass-input" placeholder="Medical ID" required>
                <input type="text" name="specialization" class="glass-input" placeholder="Specialization" required>
                <input type="email" name="email" class="glass-input" placeholder="Email" required>
                <input type="password" name="password" class="glass-input" placeholder="Password" required>
                <button type="submit" name="register" class="submit-btn">Register Doctor</button>
            </form>

            <!-- Admin Form -->
            <form id="admin-form" style="display: none;" method="POST">
                <input type="hidden" name="role" value="admin">
                <input type="text" name="first_name" class="glass-input" placeholder="Full Name" required>
                <input type="text" name="staff_id" class="glass-input" placeholder="Staff ID" required>
                <input type="text" name="access_code" class="glass-input" placeholder="Access Code" required>
                <input type="email" name="email" class="glass-input" placeholder="Email" required>
                <input type="password" name="password" class="glass-input" placeholder="Password" required>
                <button type="submit" name="register" class="submit-btn">Initialize Admin</button>
            </form>

        </div>

        <?php if($message): ?>
            <p style="color: yellow; margin-top:15px;"><?php echo $message; ?></p>
        <?php endif; ?>

        <div class="footer">
            Already a member? <a href="login.php">Log in</a>
        </div>
    </div>
</div>

<script src="assets/logingscript.js"></script>
</body>
</html>
