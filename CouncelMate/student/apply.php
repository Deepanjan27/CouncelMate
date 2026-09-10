<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id   = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];

$success = "";
$error   = "";

// 1. Get student info
$res     = mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id");
$student = mysqli_fetch_assoc($res);

// 2. Document gate: check required docs (Must be defined before the POST check)
$required_doc_types = ['marksheet_10', 'marksheet_12', 'id_proof'];
$uploaded_docs = [];
$docs_res = mysqli_query($conn, "SELECT doc_type, verified_status FROM student_documents WHERE student_id=$student_id");
while ($dr = mysqli_fetch_assoc($docs_res)) {
    $uploaded_docs[$dr['doc_type']] = $dr;
}
$docs_missing = array_filter($required_doc_types, fn($t) => !isset($uploaded_docs[$t]));
$docs_all_uploaded = empty($docs_missing);

// 3. Check if application already exists
$app         = mysqli_query($conn, "SELECT * FROM application WHERE student_id=$student_id");
$application = mysqli_fetch_assoc($app);

// 4. Submit application logic
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$application) {
    if (!$docs_all_uploaded) {
        $error = "❌ Please upload all required documents before submitting your application.";
    } else {
        $date = date('Y-m-d');
        $sql  = "INSERT INTO application (student_id, submission_date, is_locked) VALUES ($student_id, '$date', 0)";
        if (mysqli_query($conn, $sql)) {
            // Update student status
            mysqli_query($conn, "UPDATE student SET application_status='Submitted' WHERE student_id=$student_id");
            $success = "✅ Application submitted successfully!";
            
            // Refresh application data for the UI
            $app         = mysqli_query($conn, "SELECT * FROM application WHERE student_id=$student_id");
            $application = mysqli_fetch_assoc($app);
        } else {
            $error = "❌ Something went wrong. Please try again.";
        }
    }
} // Corrected: Added closing brace for the 'else' and 'if'
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – My Application</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%), radial-gradient(ellipse 50% 40% at 10% 80%, rgba(240,165,0,0.08) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; transition: color 0.2s; }
        .nav-link:hover { color: var(--gold); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 680px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 40px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .app-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden; margin-bottom: 24px; }
        .app-card-header { padding: 24px 32px; border-bottom: 1px solid rgba(255,255,255,0.07); display: flex; justify-content: space-between; align-items: center; }
        .app-card-header h2 { font-family: 'Playfair Display', serif; font-size: 20px; }
        .status-badge { padding: 6px 16px; border-radius: 100px; font-size: 12px; font-weight: 600; }
        .status-submitted { background: rgba(0,200,83,0.15); color: var(--success); border: 1px solid rgba(0,200,83,0.3); }
        .status-not { background: rgba(255,152,0,0.15); color: #ff9800; border: 1px solid rgba(255,152,0,0.3); }
        .app-card-body { padding: 32px; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 28px; }
        .info-item label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); display: block; margin-bottom: 6px; }
        .info-item span { font-size: 15px; font-weight: 500; }
        .divider { height: 1px; background: rgba(255,255,255,0.07); margin: 24px 0; }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 12px 30px rgba(240,165,0,0.25); }
        .submitted-box { text-align: center; padding: 20px; }
        .submitted-icon { font-size: 52px; margin-bottom: 16px; }
        .submitted-box h3 { font-family: 'Playfair Display', serif; font-size: 22px; margin-bottom: 8px; color: var(--success); }
        .submitted-box p { color: var(--gray); font-size: 14px; margin-bottom: 24px; }
        .app-id-box { background: rgba(0,200,83,0.06); border: 1px solid rgba(0,200,83,0.2); border-radius: 12px; padding: 16px 24px; display: inline-block; margin-bottom: 24px; }
        .app-id-box label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); display: block; margin-bottom: 4px; }
        .app-id-box span { font-size: 22px; font-weight: 700; color: var(--success); font-family: 'Playfair Display', serif; }
        .btn-next { display: inline-block; padding: 14px 32px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border-radius: 10px; text-decoration: none; transition: all 0.2s; }
        .btn-next:hover { background: var(--gold-light); transform: translateY(-2px); }
        .note-box { background: rgba(240,165,0,0.06); border: 1px solid rgba(240,165,0,0.2); border-radius: 12px; padding: 16px 20px; font-size: 13px; color: rgba(255,255,255,0.6); line-height: 1.6; }
        .note-box strong { color: var(--gold); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } .info-grid { grid-template-columns: 1fr; } .app-card-body { padding: 20px; } }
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
    <h1 class="page-title">My <span>Application</span></h1>
    <p class="page-sub">Submit your application to participate in the counselling process</p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>

    <div class="app-card">
        <div class="app-card-header">
            <h2>📋 Application Form</h2>
            <?php if ($application): ?>
                <span class="status-badge status-submitted">✓ Submitted</span>
            <?php else: ?>
                <span class="status-badge status-not">Not Submitted</span>
            <?php endif; ?>
        </div>

        <div class="app-card-body">
            <?php if ($application): ?>
                <div class="submitted-box">
                    <div class="submitted-icon">🎉</div>
                    <h3>Application Submitted!</h3>
                    <p>Your application has been recorded successfully. You can now select your course preferences.</p>
                    <div class="app-id-box">
                        <label>Application ID</label>
                        <span>#<?= str_pad($application['application_id'], 5, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <br>
                    <div class="info-grid" style="text-align:left; margin-bottom:24px;">
                        <div class="info-item">
                            <label>Submission Date</label>
                            <span><?= date('d M Y', strtotime($application['submission_date'])) ?></span>
                        </div>
                        <div class="info-item">
                            <label>Status</label>
                            <span style="color:var(--success);">Active</span>
                        </div>
                    </div>
                    <a href="choices.php" class="btn-next">🎯 Select Course Preferences →</a>
                </div>

            <?php else: ?>
                <p style="color:var(--gray); font-size:14px; margin-bottom:24px;">Please verify your details below before submitting your application.</p>

                <div class="info-grid">
                    <div class="info-item">
                        <label>Full Name</label>
                        <span><?= htmlspecialchars($student['name']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Email</label>
                        <span><?= htmlspecialchars($student['email']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Phone</label>
                        <span><?= htmlspecialchars($student['phone']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Date of Birth</label>
                        <span><?= date('d M Y', strtotime($student['dob'])) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Percentage</label>
                        <span><?= htmlspecialchars($student['percentage']) ?>%</span>
                    </div>
                    <div class="info-item">
                        <label>Stream</label>
                        <span><?= htmlspecialchars($student['stream']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Category</label>
                        <span><?= htmlspecialchars($student['category']) ?></span>
                    </div>
                </div>

                <div class="divider"></div>

                <?php if (!$docs_all_uploaded): ?>
                <div class="msg error" style="margin-bottom:16px;">
                    ⚠️ You must upload all required documents before applying.
                    <a href="upload_docs.php" style="color:var(--gold); font-weight:700; margin-left:8px;">📎 Upload Documents →</a>
                </div>
                <?php endif; ?>
                
                <div class="note-box" style="margin-bottom:20px;">
                    <strong>⚠ Note:</strong> Once submitted, your application cannot be edited. Please make sure all your details are correct.
                </div>

                <form method="POST" action="">
                    <button type="submit" class="btn-submit" <?= !$docs_all_uploaded ? 'disabled style="opacity:0.4;cursor:not-allowed;"' : '' ?>>📋 Submit My Application</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<script>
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