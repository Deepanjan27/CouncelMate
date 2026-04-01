<?php
include '../db_connect.php';
$email = 'admin@counselmate.in';
$password = 'admin123';
$result = mysqli_query($conn, "SELECT * FROM admin WHERE email='$email'");
if (!$result) {
    echo "Query Error: " . mysqli_error($conn) . "\n";
} else {
    echo "Num rows: " . mysqli_num_rows($result) . "\n";
    $admin = mysqli_fetch_assoc($result);
    var_dump($admin);
    echo "Verify: " . (password_verify($password, $admin['password']) ? 'Yes' : 'No') . "\n";
}
?>
