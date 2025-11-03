<?php
// Start or resume session
session_start();

// Include database connection
include('../config/config.php');

// Variable to store messages
$message = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize inputs
    $student_id = trim($_POST["student_id"]);
    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);

    // Basic validation
    if (empty($student_id) || empty($full_name) || empty($email) || empty($password)) {
        $message = "All fields are required!";
    } elseif (!preg_match("/^[A-Za-z0-9-]+$/", $student_id)) {
        $message = "Student ID can only contain letters, numbers, and dashes!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format!";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } else {
        // Check if student ID or email already exists
        $check = $conn->prepare("SELECT * FROM users WHERE email=? OR student_id=?");
        $check->bind_param("ss", $email, $student_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "Email or Student ID already exists!";
        } else {
            // Hash the password securely
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user into the database
            $stmt = $conn->prepare("INSERT INTO users (student_id, full_name, email, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $student_id, $full_name, $email, $hashed_password);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Registration successful. Please login.";
                header("Location: login.php");
                exit();
            } else {
                $message = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register | Student Portal</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="container">
    <h2>Create Account</h2>

    <!-- Show validation or success messages -->
    <?php if ($message) echo "<p style='color:red;'>$message</p>"; ?>

    <!-- Registration Form -->
    <form method="POST" action="">
      <input type="text" name="student_id" placeholder="Student ID (e.g. CIT-2025-034)" required><br>
      <input type="text" name="full_name" placeholder="Full Name" required><br>
      <input type="email" name="email" placeholder="Email" required><br>
      <input type="password" name="password" placeholder="Password" required><br>
      <input type="password" name="confirm_password" placeholder="Confirm Password" required><br>
      <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Login here</a></p>
  </div>
</body>
</html>
