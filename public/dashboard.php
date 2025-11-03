<?php
session_start();
include('../config/config.php');

// Redirect if not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Fetch student details from DB
$user_id = $_SESSION["user_id"];
$result = $conn->query("SELECT student_id, full_name FROM users WHERE id = $user_id");
$user = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
  <title>Dashboard</title>
</head>
<body>
  <h2>Welcome, <?php echo $user["full_name"]; ?> 🎓</h2>
  <p>Your Student ID: <strong><?php echo $user["student_id"]; ?></strong></p>
  <a href="logout.php">Logout</a>
</body>
</html>
