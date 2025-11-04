
<?php
// ------------------------------------------
// DATABASE CONNECTION FILE
// ------------------------------------------

// Database credentials
$host = "localhost";       // Database host (usually localhost)
$user = "root";            // Your MySQL username
$pass = "";                // Your MySQL password (blank by default on XAMPP)
$dbname = "student_portal"; // Your database name

// Create connection
$conn = mysqli_connect($host, $user, $pass, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Optional: uncomment this line for debugging successful connection
// echo "Database connected successfully!";
?>
