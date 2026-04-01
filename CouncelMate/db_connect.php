<?php
$host     = "localhost";
$user     = "root";
$password = "";
$database = "college_counselling";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    // FIX: Never expose raw mysqli_connect_error() to the browser — it leaks server details
    error_log("DB connection failed: " . mysqli_connect_error());
    die("Service temporarily unavailable. Please try again later.");
}

// FIX: Set charset to utf8mb4 to handle all Unicode characters and prevent encoding-based SQL injection bypasses
mysqli_set_charset($conn, "utf8mb4");
?>