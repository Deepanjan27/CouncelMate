<?php
session_start();
include '../db_connect.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }

$success = ""; $error = "";

// RESET ALLOTMENT
if (isset($_POST['reset_allotment'])) {
    $allotments = mysqli_query($conn, "SELECT * FROM allotment");
    while ($al = mysqli_fetch_assoc($allotments)) {
        $cid     = intval($al['course_id']);
        $cat     = strtolower(mysqli_real_escape_string($conn, $al['category_allocated']));
        $cat_col = $cat . '_seats';
        if ($al['allotment_type'] == 'Spot') {
            mysqli_query($conn, "UPDATE course SET spot_seats = spot_seats + 1 WHERE course_id=$cid");
        } else {
            mysqli_query($conn, "UPDATE course SET $cat_col = $cat_col + 1, total_seats = total_seats + 1 WHERE course_id=$cid");
        }
    }
    mysqli_query($conn, "DELETE FROM allotment");
    $success = "✅ All allotments have been reset. Seats restored to original counts.";
}

// LOCK / UNLOCK APPLICATIONS
if (isset($_POST['lock_apps'])) {
    mysqli_query($conn, "UPDATE application SET is_locked = 1");
    $success = "✅ All applications have been locked.";
}
if (isset($_POST['unlock_apps'])) {
    mysqli_query($conn, "UPDATE application SET is_locked = 0");
    $success = "✅ All applications have been unlocked.";
}

// EXPORT CSV
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    header('Content-Type: text/csv');

    if ($type == 'students') {
        header('Content-Disposition: attachment; filename="students_' . date('Y-m-d') . '.csv"');
        $res = mysqli_query($conn, "
            SELECT s.student_id, s.name, s.email, s.phone, s.dob, s.percentage, s.stream, s.category,
                   IFNULL(a.application_id,'No Application') as application,
                   IFNULL(al.allotment_type,'Not Allotted') as allotment_type,
                   IFNULL(c.course_name,'—') as course,
                   IFNULL(col.college_name,'—') as college,
                   IFNULL(al.status,'—') as allotment_status
            FROM student s
            LEFT JOIN application a ON s.student_id = a.student_id
            LEFT JOIN allotment al ON s.student_id = al.student_id
            LEFT JOIN course c ON al.course_id = c.course_id
            LEFT JOIN college col ON c.college_id = col.college_id
            ORDER BY s.percentage DESC
        ");
        echo "ID,Name,Email,Phone,DOB,Percentage,Stream,Category,Application,Allotment Type,Course,College,Status\n";
        while ($row = mysqli_fetch_assoc($res)) {
            echo implode(',', array_map(fn($v) => '"'.str_replace('"','""', $v ?? '').'"', $row)) . "\n";
        }
    } elseif ($type == 'allotments') {
        header('Content-Disposition: attachment; filename="allotments_' . date('Y-m-d') . '.csv"');
        $res = mysqli_query($conn, "
            SELECT al.allotment_id, s.name, s.email, s.percentage, s.stream, s.category,
                   al.category_allocated, c.course_name, col.college_name,
                   al.allotment_type, al.allotment_date, al.status
            FROM allotment al
            JOIN student s ON al.student_id = s.student_id
            JOIN course c ON al.course_id = c.course_id
            JOIN college col ON c.college_id = col.college_id
            ORDER BY al.allotment_date DESC
        ");
        echo "Allotment ID,Student Name,Email,Percentage,Stream,Category,Category Allocated,Course,College,Type,Date,Status\n";
        while ($row = mysqli_fetch_assoc($res)) {
            echo implode(',', array_map(fn($v) => '"'.str_replace('"','""', $v ?? '').'"', $row)) . "\n";
        }
    }
    exit();
}

$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student"))['c'];
$total_allotted = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM allotment"))['c'];
$locked_apps    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM application WHERE is_locked=1"))['c'];
$total_apps     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM application"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Admin Tools</title>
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
        .admin-badge { background: rgba(240,165,0,0.15); border: 1px solid rgba(240,165,0,0.3); color: var(--gold); padding: 6px 14px; border-radius: 100px; font-size: 12px; font-weight: 600; }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 900px; margin: 0 auto; padding: 40px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 14px; margin-bottom: 32px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .tool-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 28px; margin-bottom: 20px; }
        .tool-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 8px; }
        .tool-card p { font-size: 14px; color: var(--gray); line-height: 1.6; margin-bottom: 20px; }
        .tool-actions { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-danger { padding: 12px 24px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-danger:hover { background: rgba(255,77,77,0.2); }
        .btn-success-btn { padding: 12px 24px; background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: var(--success); font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-success-btn:hover { background: rgba(0,200,83,0.2); }
        .btn-gold { padding: 12px 24px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; }
        .btn-gold:hover { background: var(--gold-light); transform: translateY(-2px); }
        .btn-outline { padding: 12px 24px; background: transparent; border: 1px solid rgba(255,255,255,0.2); color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; border-radius: 10px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; }
        .btn-outline:hover { border-color: var(--gold); color: var(--gold); }
        .warning-box { background: rgba(255,77,77,0.06); border: 1px solid rgba(255,77,77,0.2); border-radius: 10px; padding: 12px 16px; font-size: 13px; color: #ff9999; margin-bottom: 16px; }
        .info-row { display: flex; gap: 24px; margin-bottom: 16px; flex-wrap: wrap; }
        .info-item { font-size: 13px; color: var(--gray); }
        .info-item strong { color: var(--white); }
        .lock-status { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 100px; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
        .lock-status.locked { background: rgba(255,77,77,0.1); color: #ff6b6b; border: 1px solid rgba(255,77,77,0.3); }
        .lock-status.unlocked { background: rgba(0,200,83,0.1); color: var(--success); border: 1px solid rgba(0,200,83,0.3); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } }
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
        <span class="admin-badge">⚙️ Admin</span>
        <a href="dashboard.php" class="nav-link">← Dashboard</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="container">
    <h1 class="page-title">Admin <span>Tools</span></h1>
    <p class="page-sub">Reset allotment, export data, and manage application access</p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>

    <div class="tool-card" style="border-color:rgba(255,77,77,0.2);">
        <h3>🔄 Reset Allotment</h3>
        <div class="info-row">
            <div class="info-item">Total Allotments: <strong><?= $total_allotted ?></strong></div>
            <div class="info-item">Total Students: <strong><?= $total_students ?></strong></div>
        </div>
        <p>This will delete ALL allotment records and restore all seat counts. Use this to re-run the allotment from scratch.</p>
        <div class="warning-box">⚠️ <strong>Warning:</strong> This action cannot be undone. All allotment data will be permanently deleted.</div>
        <form method="POST" onsubmit="return confirm('Are you absolutely sure? This cannot be undone!');">
            <button type="submit" name="reset_allotment" class="btn-danger">🔄 Reset All Allotments</button>
        </form>
    </div>

    <div class="tool-card" style="border-color:rgba(255,152,0,0.2);">
        <h3>🔒 Lock / Unlock Applications</h3>
        <div class="lock-status <?= $locked_apps > 0 ? 'locked' : 'unlocked' ?>">
            <?= $locked_apps > 0 ? "🔒 $locked_apps Applications Locked" : "🔓 All Applications Unlocked" ?>
        </div>
        <p>Locking prevents students from editing choices. Total applications: <strong><?= $total_apps ?></strong></p>
        <div class="tool-actions">
            <form method="POST" style="display:inline;">
                <button type="submit" name="lock_apps" class="btn-danger" onclick="return confirm('Lock all applications?')">🔒 Lock All</button>
            </form>
            <form method="POST" style="display:inline;">
                <button type="submit" name="unlock_apps" class="btn-success-btn" onclick="return confirm('Unlock all applications?')">🔓 Unlock All</button>
            </form>
        </div>
    </div>

    <div class="tool-card" style="border-color:rgba(240,165,0,0.2);">
        <h3>📥 Export Data as CSV</h3>
        <p>Download student data or allotment records as CSV. Open in Excel or Google Sheets for analysis.</p>
        <div class="tool-actions">
            <a href="?export=students" class="btn-gold">📥 Export All Students</a>
            <a href="?export=allotments" class="btn-outline">📥 Export Allotments</a>
        </div>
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