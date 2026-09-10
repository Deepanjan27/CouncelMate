<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['college_id'])) {
    header("Location: login.php");
    exit();
}

$college_id = $_SESSION['college_id'];
$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $course_name        = trim($_POST['course_name'] ?? '');
    $total_seats        = intval($_POST['total_seats'] ?? 0);
    $general_seats      = max(0, intval($_POST['general_seats'] ?? 0));
    $obc_seats          = max(0, intval($_POST['obc_seats'] ?? 0));
    $sc_seats           = max(0, intval($_POST['sc_seats'] ?? 0));
    $st_seats           = max(0, intval($_POST['st_seats'] ?? 0));
    $spot_seats         = max(0, intval($_POST['spot_seats'] ?? 0));
    $eligibility_perc   = floatval($_POST['eligibility_perc'] ?? 0);
    $eligibility_stream = trim($_POST['eligibility_stream'] ?? '');

    $dup_stmt = mysqli_prepare($conn, "SELECT course_id FROM course WHERE college_id=? AND course_name=?");
    mysqli_stmt_bind_param($dup_stmt, "is", $college_id, $course_name);
    mysqli_stmt_execute($dup_stmt);
    $dup_check = mysqli_stmt_get_result($dup_stmt);

    if (empty($course_name) || empty($eligibility_stream)) {
        $error = "❌ Please fill in all required fields.";
    } elseif ($total_seats <= 0) {
        $error = "❌ Total seats must be greater than 0.";
    } elseif ($general_seats + $obc_seats + $sc_seats + $st_seats > $total_seats) {
        $error = "❌ Sum of category seats cannot exceed total seats.";
    } elseif ($eligibility_perc < 0 || $eligibility_perc > 100) {
        $error = "❌ Minimum percentage must be between 0 and 100%.";
    } elseif (mysqli_num_rows($dup_check) > 0) {
        $error = "❌ A course with this name already exists in your college.";
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO course (college_id, course_name, total_seats, general_seats, obc_seats, sc_seats, st_seats, spot_seats, eligibility_perc, eligibility_stream) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "isiiiiiids", $college_id, $course_name, $total_seats, $general_seats, $obc_seats, $sc_seats, $st_seats, $spot_seats, $eligibility_perc, $eligibility_stream);
        if (mysqli_stmt_execute($ins)) {
            $success = "✅ Course '" . htmlspecialchars($course_name) . "' added successfully!";
        } else {
            $error = "❌ Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Add Course</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%), radial-gradient(ellipse 50% 40% at 10% 80%, rgba(240,165,0,0.08) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .nav-link:hover { color: var(--gold); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 680px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 40px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 40px; }
        .form-group { margin-bottom: 22px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; letter-spacing: 0.3px; }
        input, select { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; transition: all 0.2s; outline: none; }
        input:focus, select:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        select option { background: var(--navy); color: var(--white); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .divider { font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--gray); margin: 28px 0 22px; display: flex; align-items: center; gap: 12px; }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.08); }
        .seat-counter { background: rgba(240,165,0,0.06); border: 1px solid rgba(240,165,0,0.15); border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; display: flex; justify-content: space-between; align-items: center; }
        .seat-counter label { font-size: 13px; color: var(--gray); margin: 0; }
        .seat-counter span { font-size: 18px; font-weight: 700; color: var(--gold); }
        .seat-counter span.over { color: #ff6b6b; }
        .seat-note { font-size: 12px; color: var(--gray); margin-top: 8px; }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; margin-top: 8px; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 12px 30px rgba(240,165,0,0.25); }
        .btn-back { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 24px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; border-radius: 10px; text-decoration: none; margin-top: 16px; transition: all 0.2s; width: 100%; }
        .btn-back:hover { background: rgba(255,255,255,0.1); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } .form-card { padding: 24px 16px; } .form-row { grid-template-columns: 1fr; } }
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
    <h1 class="page-title">Add New <span>Course</span></h1>
    <p class="page-sub">Define course details, seat distribution and eligibility criteria</p>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <div class="form-card">
        <form method="POST" action="">
            <div class="divider">Course Information</div>
            <div class="form-group">
                <label>Course Name *</label>
                <input type="text" name="course_name" placeholder="e.g. Bachelor of Computer Applications" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Eligibility Stream *</label>
                    <select name="eligibility_stream" required>
                        <option value="" disabled selected>Select Stream</option>
                        <option value="Science">Science</option>
                        <option value="Commerce">Commerce</option>
                        <option value="Arts">Arts</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Minimum Percentage (%)</label>
                    <input type="number" name="eligibility_perc" placeholder="e.g. 50" min="0" max="100" step="0.01" required>
                </div>
            </div>
            <div class="divider">Seat Distribution</div>
            <div class="form-group">
                <label>Total Seats *</label>
                <input type="number" name="total_seats" id="total_seats" placeholder="e.g. 60" min="1" required oninput="updateCounter()">
            </div>
            <div class="seat-counter">
                <label>Category seats used out of total:</label>
                <span id="seatUsed">0</span>
            </div>
            <div class="form-row">
                <div class="form-group"><label>General Seats</label><input type="number" name="general_seats" id="general_seats" placeholder="e.g. 30" min="0" value="0" oninput="updateCounter()"></div>
                <div class="form-group"><label>OBC Seats</label><input type="number" name="obc_seats" id="obc_seats" placeholder="e.g. 15" min="0" value="0" oninput="updateCounter()"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>SC Seats</label><input type="number" name="sc_seats" id="sc_seats" placeholder="e.g. 10" min="0" value="0" oninput="updateCounter()"></div>
                <div class="form-group"><label>ST Seats</label><input type="number" name="st_seats" id="st_seats" placeholder="e.g. 5" min="0" value="0" oninput="updateCounter()"></div>
            </div>
            <div class="form-group">
                <label>Spot Round Seats</label>
                <input type="number" name="spot_seats" placeholder="e.g. 5" min="0" value="0">
                <div class="seat-note">Spot seats are for walk-in admissions after normal allotment.</div>
            </div>
            <button type="submit" class="btn-submit">📚 Add Course</button>
        </form>
        <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
    </div>
</div>
<script>
function toggleNav() {
    const el = document.getElementById('navLinks');
    const btn = document.getElementById('hamburger');
    if(el) el.classList.toggle('open');
    if(btn) btn.classList.toggle('open');
}
function updateCounter() {
    const total   = parseInt(document.getElementById('total_seats').value) || 0;
    const general = parseInt(document.getElementById('general_seats').value) || 0;
    const obc     = parseInt(document.getElementById('obc_seats').value) || 0;
    const sc      = parseInt(document.getElementById('sc_seats').value) || 0;
    const st      = parseInt(document.getElementById('st_seats').value) || 0;
    const used    = general + obc + sc + st;
    const el      = document.getElementById('seatUsed');
    el.textContent = used + ' / ' + total;
    el.className = used > total ? 'over' : '';
}
</script>
<script src="../ui.js"></script>
</body>
</html>