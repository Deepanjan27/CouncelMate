<?php
session_start();
include '../db_connect.php';

// Already logged in
if (isset($_SESSION['student_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error   = "";
$success = "";

// Retain form values
$val = ['name'=>'','dob'=>'','email'=>'','phone'=>'','percentage'=>'','stream'=>'','category'=>''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name       = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $dob        = mysqli_real_escape_string($conn, $_POST['dob']);
    $email      = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $phone      = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $password   = $_POST['password'];
    $confirm    = $_POST['confirm_password'];
    $percentage = floatval($_POST['percentage']);
    $stream     = mysqli_real_escape_string($conn, $_POST['stream']);
    $category   = mysqli_real_escape_string($conn, $_POST['category']);

    // Retain values for re-display
    $val = ['name'=>$name,'dob'=>$dob,'email'=>$email,'phone'=>$phone,'percentage'=>$percentage,'stream'=>$stream,'category'=>$category];

    if (empty($name) || empty($dob) || empty($email) || empty($phone) || empty($password) || empty($percentage) || empty($stream) || empty($category)) {
        $error = "❌ Please fill in all fields.";
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        $error = "❌ Phone number must be exactly 10 digits.";
    } elseif ($password !== $confirm) {
        $error = "❌ Passwords do not match.";
    } elseif ($percentage < 0 || $percentage > 100) {
        $error = "❌ Please enter a valid percentage (0–100).";
    } else {
        $check = mysqli_query($conn, "SELECT student_id FROM student WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "❌ This email is already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO student (name, dob, email, password, phone, percentage, stream, category)
                    VALUES ('$name', '$dob', '$email', '$hashed', '$phone', '$percentage', '$stream', '$category')";
            if (mysqli_query($conn, $sql)) {
                $success = "✅ Registration successful! You can now <a href='login.php' style='color:#f0a500;'>login here</a>.";
                $val = ['name'=>'','dob'=>'','email'=>'','phone'=>'','percentage'=>'','stream'=>'','category'=>''];
            } else {
                $error = "❌ Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Student Registration</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --blue: #1a3a6b; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%), radial-gradient(ellipse 50% 40% at 10% 80%, rgba(240,165,0,0.08) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 24px 60px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .nav-link:hover { color: var(--gold); }
        .container { position: relative; z-index: 5; max-width: 620px; margin: 50px auto; padding: 0 24px 80px; animation: fadeUp 0.8s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 36px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 40px; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 40px; }
        .form-group { margin-bottom: 22px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; letter-spacing: 0.3px; }
        input, select { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; transition: all 0.2s; outline: none; }
        input:focus, select:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        select option { background: var(--navy); color: var(--white); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .divider { font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--gray); margin: 28px 0 22px; display: flex; align-items: center; gap: 12px; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.08); }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; margin-top: 10px; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 12px 30px rgba(240,165,0,0.25); }
        .login-link { text-align: center; margin-top: 20px; font-size: 14px; color: var(--gray); }
        .login-link a { color: var(--gold); text-decoration: none; font-weight: 500; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 20px 24px; } .form-card { padding: 28px 20px; } .form-row { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="../mobile.css">
    <link rel="stylesheet" href="../ui.css">
</head>
<body>

<div id="loading-screen">
    <div class="loader-logo">Counsel<span>Mate</span></div>
    <div class="loader-bar-wrap"><div class="loader-bar"></div></div>
</div>
<a href="#" id="back-to-top">↑</a>

<div class="bg-pattern"></div>
<div class="grid-overlay"></div>

<nav>
    <a href="../index.php" class="logo">Counsel<span>Mate</span></a>
    <div style="display:flex;align-items:center;gap:16px;">
        <button class="theme-toggle" title="Toggle light/dark mode"></button>
        <a href="login.php" class="nav-link">Already registered? Login →</a>
    </div>
</nav>

<div class="container">
    <h1 class="page-title">Student <span>Registration</span></h1>
    <p class="page-sub">Create your account to start the counselling process</p>

    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>

    <div class="form-card">
        <form method="POST" action="">

            <div class="divider">Personal Information</div>

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="Enter your full name" value="<?= htmlspecialchars($val['name']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" value="<?= htmlspecialchars($val['dob']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="10-digit number" value="<?= htmlspecialchars($val['phone']) ?>" required>
                    <div class="field-msg"></div>
                </div>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($val['email']) ?>" required>
                <div class="field-msg"></div>
            </div>

            <div class="divider">Academic Details</div>

            <div class="form-row">
                <div class="form-group">
                    <label>Percentage (%)</label>
                    <input type="number" name="percentage" placeholder="e.g. 85.5" min="0" max="100" step="0.01" value="<?= htmlspecialchars($val['percentage']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Stream</label>
                    <select name="stream" required>
                        <option value="" disabled <?= empty($val['stream']) ? 'selected' : '' ?>>Select Stream</option>
                        <option value="Science"  <?= $val['stream']=='Science'  ? 'selected' : '' ?>>Science</option>
                        <option value="Commerce" <?= $val['stream']=='Commerce' ? 'selected' : '' ?>>Commerce</option>
                        <option value="Arts"     <?= $val['stream']=='Arts'     ? 'selected' : '' ?>>Arts</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Category</label>
                <select name="category" required>
                    <option value="" disabled <?= empty($val['category']) ? 'selected' : '' ?>>Select Category</option>
                    <option value="General" <?= $val['category']=='General' ? 'selected' : '' ?>>General</option>
                    <option value="OBC"     <?= $val['category']=='OBC'     ? 'selected' : '' ?>>OBC</option>
                    <option value="SC"      <?= $val['category']=='SC'      ? 'selected' : '' ?>>SC</option>
                    <option value="ST"      <?= $val['category']=='ST'      ? 'selected' : '' ?>>ST</option>
                </select>
            </div>

            <div class="divider">Set Password</div>

            <div class="form-row">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a password" required>
                    <div class="field-msg"></div>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat password" required>
                </div>
            </div>

            <button type="submit" class="btn-submit">🎓 Create My Account</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</div>

<script src="../ui.js"></script>
</body>
</html>