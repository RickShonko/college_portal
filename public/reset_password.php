<?php
date_default_timezone_set('Africa/Nairobi');
include '../config/db.php';

$message = "";
$show_form = false;

// Check if token exists in URL
if (isset($_GET['token'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);
    $check = mysqli_query($conn, "SELECT * FROM password_resets WHERE token='$token' AND expires_at > NOW()");

    if (mysqli_num_rows($check) > 0) {
        $show_form = true;
        $row = mysqli_fetch_assoc($check);
        $email = $row['email'];
    } else {
        $message = "Invalid or expired token.";
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $token = mysqli_real_escape_string($conn, $_POST['token']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Re-check token validity
    $check = mysqli_query($conn, "SELECT * FROM password_resets WHERE token='$token' AND expires_at > NOW()");

    if (mysqli_num_rows($check) > 0) {
        $row = mysqli_fetch_assoc($check);
        $email = $row['email'];

        // Update password in users table
        mysqli_query($conn, "UPDATE users SET password='$password' WHERE email='$email'");

        // Delete used token
        mysqli_query($conn, "DELETE FROM password_resets WHERE token='$token'");

        $message = "Password has been reset successfully. <a href='login.php'>Login now</a>.";
        $show_form = false;
    } else {
        $message = "Invalid or expired token.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Reset Password</h2>

    <?php if ($message) echo "<p>$message</p>"; ?>

    <?php if ($show_form): ?>
    <form method="POST">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
        <input type="password" name="password" placeholder="Enter new password" required>
        <button type="submit">Reset Password</button>
    </form>
    <?php endif; ?>
</div>
</body>
</html>
