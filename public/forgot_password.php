<?php
include '../config/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];

    // Check if student exists
    $sql = "SELECT * FROM students WHERE student_id='$student_id'";
    $result = mysqli_query($conn, $sql);
    $user = mysqli_fetch_assoc($result);

    if ($user) {
        // In a real app,  send an email with a reset link
        // For now, simulate it
        $message = "A password reset link has been sent to your registered email.";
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
<div class="form-container">
    <h2>Forgot Password</h2>
    <?php if (!empty($message)) echo "<p class='info'>$message</p>"; ?>

    <form method="POST">
        <label>Enter your Student ID:</label>
        <input type="text" name="student_id" required><br>
        <button type="submit">Send Reset Link</button>
        <p class="links"><a href="login.php">Back to Login</a></p>
    </form>
</div>
</body>
</html>
