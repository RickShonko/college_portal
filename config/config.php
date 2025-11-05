<?php
$host = "localhost";
$user = "root"; // change if needed
$pass = "";
$dbname = "student_portal";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
   die("Connection failed: " . $conn->connect_error);
}
//$host = "sql100.infinityfree.com";  // Use  real host name
//$user = "if0_40333461";        // Found in  cPanel
//$pass = "KCBmScg3Ssc";   // The one  created
//$dbname = "if0_40333461_student_portal"; //  DB name

//$conn = new mysqli($host, $user, $pass, $dbname);

//if ($conn->connect_error) {
//    die("Connection failed: " . $conn->connect_error);
//}

?>
