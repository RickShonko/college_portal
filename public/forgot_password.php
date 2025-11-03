<?php
date_default_timezone_set('Africa/Nairobi');
include '../config/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);

    // Check if user exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE student_id='$student_id'");
    $user = mysqli_fetch_assoc($check);

    if ($user) {
        // Generate reset token
        $token = bin2hex(random_bytes(16));
        $email = $user['email'];
        $expires_at = date("Y-m-d H:i:s", strtotime("+15 minutes"));

        // Delete old tokens
        mysqli_query($conn, "DELETE FROM password_resets WHERE email='$email'");

        // Insert new token
        $insert = "INSERT INTO password_resets (email, token, expires_at) VALUES ('$email', '$token', '$expires_at')";
        mysqli_query($conn, $insert);

        // Normally, you’d send the email here
        $reset_link = "http://localhost/college_portal/public/reset_password.php?token=$token";

        $message = "Password reset link (for testing): <br><a href='$reset_link'>$reset_link</a>";

    } else {
        $message = "No account found with that Student ID.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Forgot Password</h2>

    <?php if ($message) echo "<p>$message</p>"; ?>

    <form method="POST">
        <input type="text" name="student_id" placeholder="Enter your Student ID" required>
        <button type="submit">Send Reset Link</button>
    </form>

    <p><a href="login.php">Back to Login</a></p>
</div>
</body>
</html>
