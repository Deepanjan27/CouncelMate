<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name         = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $phone        = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $email        = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $dob          = mysqli_real_escape_string($conn, $_POST['dob']);
    $new_pass     = $_POST['new_password'];
    $cur_pass     = $_POST['current_password'];
    $confirm_pass = $_POST['confirm_password'];

    $stu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id"));

    if (empty($name) || empty($email)) {
        $error = "❌ Name and email are required.";
    } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Please enter a valid email address.";
    } else {
        $email_check = mysqli_query($conn, "SELECT student_id FROM student WHERE email='$email' AND student_id != $student_id");
        if (mysqli_num_rows($email_check) > 0) {
            $error = "❌ This email is already used by another student.";
        } elseif (!empty($new_pass)) {
            if (!password_verify($cur_pass, $stu['password'])) {
                $error = "❌ Current password is incorrect.";
            } elseif ($new_pass !== $confirm_pass) {
                $error = "❌ New passwords do not match.";
            } elseif (strlen($new_pass) < 6) {
                $error = "❌ New password must be at least 6 characters.";
            } else {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE student SET name='$name', phone='$phone', email='$email', dob='$dob', password='$hashed' WHERE student_id=$student_id");
                $_SESSION['student_name'] = $name;
                $success = "✅ Profile and password updated successfully!";
            }
        } else {
            mysqli_query($conn, "UPDATE student SET name='$name', phone='$phone', email='$email', dob='$dob' WHERE student_id=$student_id");
            $_SESSION['student_name'] = $name;
            $success = "✅ Profile updated successfully!";
        }
    }
}

$stu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Edit Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .nav-link:hover { color: var(--gold); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 680px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 36px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 36px; margin-bottom: 24px; }
        .form-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 24px; color: var(--gold); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; }
        input { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; outline: none; transition: all 0.2s; }
        input:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        input:disabled { opacity: 0.4; cursor: not-allowed; }
        .readonly-note { font-size: 11px; color: var(--gray); margin-top: 5px; }
        .divider { font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--gray); margin: 8px 0 20px; display: flex; align-items: center; gap: 12px; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.08); }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); }
        .btn-back { display: block; text-align: center; padding: 14px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: var(--white); text-decoration: none; border-radius: 10px; font-size: 14px; margin-top: 14px; }
        #matchMsg { font-size: 13px; margin-top: -10px; margin-bottom: 16px; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } nav { padding: 16px 20px; } .form-card { padding: 24px 16px; } }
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
    <h1 class="page-title">Edit <span>Profile</span></h1>
    <p class="page-sub">Update your personal information and password</p>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <form method="POST">
        <div class="form-card">
            <h3>👤 Personal Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($stu['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" value="<?= htmlspecialchars($stu['dob']) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($stu['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($stu['phone']) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Percentage (%)</label>
                    <input type="text" value="<?= htmlspecialchars($stu['percentage']) ?>%" disabled>
                    <div class="readonly-note">⚠ Cannot be changed after registration</div>
                </div>
                <div class="form-group">
                    <label>Stream</label>
                    <input type="text" value="<?= htmlspecialchars($stu['stream']) ?>" disabled>
                    <div class="readonly-note">⚠ Cannot be changed after registration</div>
                </div>
            </div>
        </div>
        <div class="form-card">
            <h3>🔒 Change Password</h3>
            <p style="color:var(--gray); font-size:13px; margin-bottom:20px;">Leave blank if you don't want to change your password.</p>
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" placeholder="Enter current password">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Min 6 characters" id="newPass">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat new password" id="confirmPass" oninput="checkMatch()">
                </div>
            </div>
            <div id="matchMsg"></div>
        </div>
        <button type="submit" class="btn-submit">💾 Save Changes</button>
    </form>
    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
</div>
<script>
function checkMatch() {
    const np = document.getElementById('newPass').value;
    const cp = document.getElementById('confirmPass').value;
    const msg = document.getElementById('matchMsg');
    if (!cp.length) { msg.textContent = ''; return; }
    msg.textContent = np === cp ? '✅ Passwords match' : '❌ Passwords do not match';
    msg.style.color = np === cp ? '#00c853' : '#ff6b6b';
}
function toggleNav() {
    const el = document.getElementById('navLinks');
    const btn = document.getElementById('hamburger');
    if(el) el.classList.toggle('open');
    if(btn) btn.classList.toggle('open');
}
</script>
<script src="../ui.js"></script>
</body>
</html>