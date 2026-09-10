<?php
session_start();
include 'db_connect.php';

// Determine which portal is using this
$portal = isset($_SESSION['fp_portal']) ? $_SESSION['fp_portal'] : (isset($_GET['portal']) ? $_GET['portal'] : 'student');
$success = ""; $error = "";

// STEP 1: Enter email
// STEP 2: Answer security question (DOB / phone last 4 digits)
// STEP 3: Set new password

$step = isset($_SESSION['fp_step']) ? intval($_SESSION['fp_step']) : 1;
if ($step > 1 && empty($_SESSION['fp_email'])) {
    $step = 1;
    $_SESSION['fp_step'] = 1;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // STEP 1 — verify email exists
    if (isset($_POST['check_email'])) {
        $email = trim($_POST['email'] ?? '');
        if ($portal == 'student') {
            $stmt = mysqli_prepare($conn, "SELECT * FROM student WHERE email=?");
        } else {
            $stmt = mysqli_prepare($conn, "SELECT * FROM college WHERE email=?");
        }
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $res = mysqli_fetch_assoc($result);

        if (!$res) {
            $error = "❌ No account found with this email address.";
        } else {
            $_SESSION['fp_email']  = $email;
            $_SESSION['fp_portal'] = $portal;
            $_SESSION['fp_step']   = 2;
            $step = 2;
        }
    }

    // STEP 2 — verify identity
    elseif (isset($_POST['verify_identity']) && !empty($_SESSION['fp_email'])) {
        $email  = $_SESSION['fp_email'];
        $portal = $_SESSION['fp_portal'] ?? 'student';
        if ($portal == 'student') {
            $stmt = mysqli_prepare($conn, "SELECT * FROM student WHERE email=?");
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            $input_dob = $_POST['dob'] ?? '';
            if ($res && $res['dob'] == $input_dob) {
                $_SESSION['fp_step'] = 3;
                $step = 3;
            } else {
                $error = "❌ Date of birth does not match our records.";
                $step = 2;
            }
        } else {
            $stmt = mysqli_prepare($conn, "SELECT * FROM college WHERE email=?");
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            $input_phone = trim($_POST['phone_last4'] ?? '');
            $actual_last4 = $res ? substr(preg_replace('/\D/', '', $res['phone']), -4) : '';
            if ($res && $input_phone !== '' && $input_phone === $actual_last4) {
                $_SESSION['fp_step'] = 3;
                $step = 3;
            } else {
                $error = "❌ Last 4 digits of phone do not match.";
                $step = 2;
            }
        }
    }

    // STEP 3 — set new password
    elseif (isset($_POST['reset_password']) && !empty($_SESSION['fp_email'])) {
        $email    = $_SESSION['fp_email'];
        $portal   = $_SESSION['fp_portal'] ?? 'student';
        $new_pass = $_POST['new_password'] ?? '';
        $con_pass = $_POST['confirm_password'] ?? '';

        if (strlen($new_pass) < 6) {
            $error = "❌ Password must be at least 6 characters.";
            $step = 3;
        } elseif ($new_pass !== $con_pass) {
            $error = "❌ Passwords do not match.";
            $step = 3;
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            if ($portal == 'student') {
                $stmt = mysqli_prepare($conn, "UPDATE student SET password=? WHERE email=?");
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE college SET password=? WHERE email=?");
            }
            mysqli_stmt_bind_param($stmt, "ss", $hashed, $email);
            mysqli_stmt_execute($stmt);
            // Clear session
            unset($_SESSION['fp_step'], $_SESSION['fp_email'], $_SESSION['fp_portal']);
            $step = 4; // success
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 30% 20%, rgba(26,58,107,0.7) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        .box { position: relative; z-index: 5; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.09); border-radius: 20px; padding: 44px 40px; width: 420px; max-width: 95vw; animation: fadeUp 0.7s ease both; }
        .logo { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 900; text-decoration: none; color: var(--white); margin-bottom: 28px; display: block; }
        .logo span { color: var(--gold); }
        h2 { font-family: 'Playfair Display', serif; font-size: 22px; margin-bottom: 8px; }
        .sub { color: var(--gray); font-size: 14px; margin-bottom: 24px; line-height: 1.6; }
        /* STEPS */
        .steps { display: flex; gap: 0; margin-bottom: 28px; }
        .step-dot { flex: 1; text-align: center; font-size: 12px; color: var(--gray); position: relative; }
        .step-dot::before { content: attr(data-num); width: 28px; height: 28px; border-radius: 50%; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; margin: 0 auto 6px; font-size: 12px; font-weight: 700; }
        .step-dot.active::before { background: var(--gold); color: var(--navy); border-color: var(--gold); }
        .step-dot.done::before { background: rgba(0,200,83,0.2); color: #00c853; border-color: #00c853; }
        /* FORM */
        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 13px; color: rgba(255,255,255,0.65); margin-bottom: 7px; }
        input { width: 100%; padding: 13px 15px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 9px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; outline: none; transition: all 0.2s; }
        input:focus { border-color: var(--gold); }
        .btn { width: 100%; padding: 14px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; margin-top: 4px; }
        .btn:hover { background: var(--gold-light); }
        .msg { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13px; font-weight: 500; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .back-link { display: block; text-align: center; margin-top: 16px; color: var(--gray); font-size: 13px; text-decoration: none; }
        .back-link:hover { color: var(--gold); }
        .success-icon { font-size: 52px; text-align: center; margin-bottom: 16px; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
<div class="bg-pattern"></div>
<div class="grid-overlay"></div>
<div class="box">
    <a href="index.php" class="logo">Counsel<span>Mate</span></a>

    <!-- STEP INDICATORS -->
    <?php if ($step < 4): ?>
    <div class="steps">
        <div class="step-dot <?php echo $step==1?'active':($step>1?'done':''); ?>" data-num="1">Email</div>
        <div class="step-dot <?php echo $step==2?'active':($step>2?'done':''); ?>" data-num="2">Verify</div>
        <div class="step-dot <?php echo $step==3?'active':''; ?>" data-num="3">Reset</div>
    </div>
    <?php endif; ?>

    <?php if ($error) echo "<div class='msg'>$error</div>"; ?>

    <?php if ($step == 1): ?>
        <h2>Forgot Password</h2>
        <p class="sub">Enter your registered email address to begin the reset process.</p>
        <form method="POST" action="?portal=<?php echo $portal; ?>">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="your@email.com" required autofocus>
            </div>
            <button type="submit" name="check_email" class="btn">Continue →</button>
        </form>

    <?php elseif ($step == 2): ?>
        <h2>Verify Identity</h2>
        <p class="sub">
            <?php echo $portal == 'student' ? "Enter your date of birth to verify your identity." : "Enter the last 4 digits of your registered phone number."; ?>
        </p>
        <form method="POST">
            <?php if ($portal == 'student'): ?>
            <div class="form-group">
                <label>Date of Birth</label>
                <input type="date" name="dob" required autofocus>
            </div>
            <?php else: ?>
            <div class="form-group">
                <label>Last 4 Digits of Phone</label>
                <input type="text" name="phone_last4" maxlength="4" placeholder="e.g. 7890" required autofocus>
            </div>
            <?php endif; ?>
            <button type="submit" name="verify_identity" class="btn">Verify →</button>
        </form>

    <?php elseif ($step == 3): ?>
        <h2>Set New Password</h2>
        <p class="sub">Choose a strong new password for your account.</p>
        <form method="POST">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" placeholder="Min 6 characters" required autofocus>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Repeat new password" required>
            </div>
            <button type="submit" name="reset_password" class="btn">🔒 Reset Password</button>
        </form>

    <?php elseif ($step == 4): ?>
        <div class="success-icon">✅</div>
        <h2 style="text-align:center;">Password Reset!</h2>
        <p class="sub" style="text-align:center;">Your password has been successfully updated. You can now login with your new password.</p>
        <a href="<?php echo $portal; ?>/login.php" class="btn" style="display:block; text-align:center; text-decoration:none; padding:14px;">Go to Login →</a>
    <?php endif; ?>

    <?php if ($step < 4): ?>
    <a href="<?php echo $portal; ?>/login.php" class="back-link">← Back to Login</a>
    <?php endif; ?>
</div>
</body>
</html>