<?php
session_start();
include '../db_connect.php';

if (isset($_SESSION['college_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "❌ Please enter your email and password.";
    } else {
        $result = mysqli_query($conn, "SELECT * FROM college WHERE email='$email'");
        if (mysqli_num_rows($result) == 1) {
            $college = mysqli_fetch_assoc($result);
            if (password_verify($password, $college['password'])) {
                $_SESSION['college_id']   = $college['college_id'];
                $_SESSION['college_name'] = $college['college_name'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "❌ Incorrect password. Please try again.";
            }
        } else {
            $error = "❌ No college account found with this email.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – College Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; display: flex; flex-direction: column; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 30% 20%, rgba(26,58,107,0.7) 0%, transparent 60%), radial-gradient(ellipse 50% 40% at 90% 80%, rgba(240,165,0,0.08) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 24px 60px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .nav-link:hover { color: var(--gold); }
        .center-wrap { position: relative; z-index: 5; flex: 1; display: flex; align-items: center; justify-content: center; padding: 40px 24px; }
        .login-box { width: 100%; max-width: 440px; animation: fadeUp 0.8s ease both; }
        .login-icon { width: 64px; height: 64px; background: rgba(26,58,107,0.5); border: 1px solid rgba(26,58,107,0.9); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 24px; }
        h1 { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        h1 span { color: var(--gold); }
        .subtitle { color: var(--gray); font-size: 15px; margin-bottom: 36px; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 36px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; }
        input { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; transition: all 0.2s; outline: none; }
        input:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; margin-top: 8px; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 12px 30px rgba(240,165,0,0.25); }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .note-box { background: rgba(240,165,0,0.06); border: 1px solid rgba(240,165,0,0.15); border-radius: 10px; padding: 12px 16px; font-size: 12px; color: rgba(255,255,255,0.5); margin-top: 16px; text-align: center; }
        .note-box strong { color: var(--gold); }
        .bottom-links { text-align: center; margin-top: 16px; font-size: 14px; color: var(--gray); }
        .bottom-links a { color: var(--gold); text-decoration: none; font-weight: 500; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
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
    <div class="nav-right">
        <button class="theme-toggle" title="Toggle theme"></button>
        <a href="../student/login.php" class="nav-link">Student Login →</a>
    </div>
</nav>
<div class="center-wrap">
    <div class="login-box">
        <div class="login-icon">🏫</div>
        <h1>College <span>Portal</span></h1>
        <p class="subtitle">Login to manage your courses and seat allotments</p>
        <?php if ($error) echo "<div class='msg error'>$error</div>"; ?>
        <div class="form-card">
            <form method="POST" action="">
                <div class="form-group">
                    <label>College Email</label>
                    <input type="email" name="email" placeholder="college@email.com" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn-submit">🏫 Login to College Portal</button>
                <div style="text-align:center; margin-top:16px;">
                    <a href="../forgot_password.php?portal=college" style="color:#8892a4; font-size:13px; text-decoration:none;">Forgot Password?</a>
                </div>
            </form>
            <div class="note-box"><strong>Note:</strong> College accounts are created by the Admin. Contact admin if you don't have an account.</div>
            <div class="bottom-links"><a href="../index.php">← Back to Home</a></div>
        </div>
    </div>
</div>
<script src="../ui.js"></script>
</body>
</html>