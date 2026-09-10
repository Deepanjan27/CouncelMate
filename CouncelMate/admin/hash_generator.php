<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$hash = "";
$password = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['password'])) {
    $password = $_POST['password'];
    $hash = password_hash($password, PASSWORD_DEFAULT);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Password Hash Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../mobile.css">
    <link rel="stylesheet" href="../ui.css">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #0a1628; color: #f8f9ff; font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: #f8f9ff; }
        .logo span { color: #f0a500; }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .container { position: relative; z-index: 5; max-width: 600px; margin: 50px auto; padding: 0 24px 80px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: #f0a500; }
        .page-sub { color: #8892a4; font-size: 14px; margin-bottom: 32px; }
        .card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 32px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; }
        input[type="text"] { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #f8f9ff; font-family: 'DM Sans', sans-serif; font-size: 15px; outline: none; }
        .btn-submit { width: 100%; padding: 14px; background: #f0a500; color: #0a1628; font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-submit:hover { background: #ffd166; }
        .hash-output { margin-top: 24px; padding: 16px; background: rgba(0,200,83,0.08); border: 1px solid rgba(0,200,83,0.25); border-radius: 10px; word-break: break-all; font-family: monospace; font-size: 13px; color: #00c853; }
        .btn-back { display: block; text-align: center; margin-top: 16px; color: #8892a4; font-size: 13px; text-decoration: none; }
    </style>
</head>
<body>
<div id="loading-screen"><div class="loader-logo">Counsel<span>Mate</span></div><div class="loader-bar-wrap"><div class="loader-bar"></div></div></div>
<div class="bg-pattern"></div>
<div class="grid-overlay"></div>
<nav>
    <a href="../index.php" class="logo">Counsel<span>Mate</span></a>
    <div class="nav-right">
        <button class="theme-toggle" title="Toggle theme"></button>
        <a href="dashboard.php" class="nav-link">← Dashboard</a>
    </div>
</nav>
<div class="container">
    <h1 class="page-title">Hash <span>Generator</span></h1>
    <p class="page-sub">Generate secure Bcrypt password hashes for admin/college accounts</p>
    <div class="card">
        <form method="POST">
            <div class="form-group">
                <label>Plaintext Password</label>
                <input type="text" name="password" placeholder="Enter password to hash..." value="<?= htmlspecialchars($password) ?>" required autofocus>
            </div>
            <button type="submit" class="btn-submit">🔒 Generate Hash</button>
        </form>
        <?php if ($hash): ?>
            <div class="hash-output">
                <strong>Generated Bcrypt Hash:</strong><br><br>
                <?= htmlspecialchars($hash) ?>
            </div>
        <?php endif; ?>
        <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
    </div>
</div>
<script src="../ui.js"></script>
</body>
</html>
