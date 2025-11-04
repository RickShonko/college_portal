
<?php
// Start session
session_start();

// Include database connection
include('../config/config.php');

// Variable to hold feedback messages
$message = "";

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize input
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // Validate inputs
    if (empty($email) || empty($password)) {
        $message = "All fields are required!";
    } else {
        // Fetch user record based on email
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        // Check if the user exists
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify the hashed password
            if (password_verify($password, $user["password"])) {
                // Store user data in session variables
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_name"] = $user["full_name"];

                // Redirect to dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $message = "Invalid password!";
            }
        } else {
            $message = "No account found with that email!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Student Portal</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="container">
    <h2>Login</h2>

    <!-- Display success message from registration -->
    <?php 
      if (isset($_SESSION['success'])) {
          echo "<p style='color:green;'>".$_SESSION['success']."</p>";
          unset($_SESSION['success']);
      }

      // Display any login error messages
      if ($message) echo "<p style='color:red;'>$message</p>"; 
    ?>

    <!-- Login Form -->
    <form method="POST" action="">
      <input type="email" name="email" placeholder="Email" required><br>
      <input type="password" name="password" placeholder="Password" required><br>
      <button type="submit">Login</button>
      
        <p class="links">
            Don’t have an account? <a href="register.php">Register here</a><br>
            <a href="forgot_password.php">Forgot Password?</a>
        </p>
    </form>

  </div>
</body>
</html>
