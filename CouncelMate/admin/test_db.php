<?php
session_start();
if (!isset($_SESSION['admin'])) {
    http_response_code(403);
    die("Access Denied.");
}
include '../db_connect.php';
header("Content-Type: text/plain");
echo "DB Status: Connected successfully.\n";
$email = 'admin@counselmate.in';
$stmt = mysqli_prepare($conn, "SELECT admin_id, name, email FROM admin WHERE email=?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($admin = mysqli_fetch_assoc($result)) {
    echo "Admin record verified: " . htmlspecialchars($admin['email']) . " (ID: " . $admin['admin_id'] . ")\n";
} else {
    echo "Admin account not found.\n";
}
