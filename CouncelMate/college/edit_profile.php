<?php
session_start();
include '../db_connect.php';
if (!isset($_SESSION['college_id'])) { header("Location: login.php"); exit(); }
$college_id = $_SESSION['college_id'];
$success = ""; $error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $college_name = trim(mysqli_real_escape_string($conn, $_POST['college_name']));
    $email        = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $phone        = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $address      = trim(mysqli_real_escape_string($conn, $_POST['address']));
    $new_pass     = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];
    $cur_pass     = $_POST['current_password'];

    $col         = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM college WHERE college_id=$college_id"));
    $email_check = mysqli_query($conn, "SELECT college_id FROM college WHERE email='$email' AND college_id != $college_id");

    if (empty($college_name) || empty($email)) {
        $error = "❌ College name and email are required.";
    } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Please enter a valid email address.";
    } elseif (mysqli_num_rows($email_check) > 0) {
        $error = "❌ This email is already used by another college.";
    } elseif (!empty($new_pass)) {
        if (!password_verify($cur_pass, $col['password'])) {
            $error = "❌ Current password is incorrect.";
        } elseif ($new_pass !== $confirm_pass) {
            $error = "❌ New passwords do not match.";
        } elseif (strlen($new_pass) < 6) {
            $error = "❌ New password must be at least 6 characters.";
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE college SET college_name='$college_name', email='$email', phone='$phone', address='$address', password='$hashed' WHERE college_id=$college_id");
            $_SESSION['college_name'] = $college_name;
            $success = "✅ Profile and password updated!";
        }
    } else {
        mysqli_query($conn, "UPDATE college SET college_name='$college_name', email='$email', phone='$phone', address='$address' WHERE college_id=$college_id");
        $_SESSION['college_name'] = $college_name;
        $success = "✅ Profile updated successfully!";
    }
}
$col = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM college WHERE college_id=$college_id"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – College Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 660px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 14px; margin-bottom: 32px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 32px; margin-bottom: 20px; }
        .form-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; color: var(--gold); margin-bottom: 20px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 13px; color: rgba(255,255,255,0.65); margin-bottom: 7px; }
        input, textarea { width: 100%; padding: 12px 15px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 9px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none; transition: all 0.2s; }
        input:focus, textarea:focus { border-color: var(--gold); }
        textarea { resize: vertical; min-height: 80px; }
        .btn-submit { width: 100%; padding: 15px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); }
        .btn-back { display: block; text-align: center; padding: 13px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: var(--white); text-decoration: none; border-radius: 10px; font-size: 14px; margin-top: 12px; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } nav { padding: 16px 20px; } }
    </style>
    <link rel="stylesheet" href="../mobile.css">
    <link rel="stylesheet" href="../ui.css">
</head>
<body>
<div id="loading-screen"><div class="loader-logo">Counsel<span>Mate</span></div><div class="loader-bar-wrap"><div class="loader-bar"></div></div></div>
<a href="#" id="back-to-top">↑</a>
<div class="bg-pattern"></div>
<div class="grid-overlay"></div>
<nav>
    <a href="../index.php" class="logo">Counsel<span>Mate</span></a>
    <button class="hamburger" id="hamburger" onclick="toggleNav()" aria-label="Menu"><span></span><span></span><span></span></button>
    <div class="nav-right" id="navLinks">
        <button class="theme-toggle" title="Toggle theme"></button>
        <a href="dashboard.php" class="nav-link">← Dashboard</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="container">
    <h1 class="page-title">College <span>Profile</span></h1>
    <p class="page-sub">Update your college information and login password</p>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <form method="POST">
        <div class="form-card">
            <h3>🏫 College Information</h3>
            <div class="form-group"><label>College Name *</label><input type="text" name="college_name" value="<?= htmlspecialchars($col['college_name']) ?>" required></div>
            <div class="form-row">
                <div class="form-group"><label>Email *</label><input type="email" name="email" value="<?= htmlspecialchars($col['email']) ?>" required></div>
                <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= htmlspecialchars($col['phone']) ?>"></div>
            </div>
            <div class="form-group"><label>Address</label><textarea name="address"><?= htmlspecialchars($col['address']) ?></textarea></div>
        </div>
        <div class="form-card">
            <h3>🔒 Change Password</h3>
            <p style="color:var(--gray);font-size:13px;margin-bottom:18px;">Leave blank to keep current password.</p>
            <div class="form-group"><label>Current Password</label><input type="password" name="current_password" placeholder="Enter current password"></div>
            <div class="form-row">
                <div class="form-group"><label>New Password</label><input type="password" name="new_password" placeholder="Min 6 characters"></div>
                <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" placeholder="Confirm new password"></div>
            </div>
        </div>
        <button type="submit" class="btn-submit">💾 Save Changes</button>
    </form>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</div>
<script>
function toggleNav() {
    document.getElementById('navLinks').classList.toggle('open');
    document.getElementById('hamburger').classList.toggle('open');
}
</script>
<script src="../ui.js"></script>
</body>
</html>