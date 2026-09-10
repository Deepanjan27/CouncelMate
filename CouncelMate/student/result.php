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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    $chk_stmt = mysqli_prepare($conn, "SELECT allotment_id, course_id, category_allocated, allotment_type, status FROM allotment WHERE student_id = ?");
    mysqli_stmt_bind_param($chk_stmt, "i", $student_id);
    mysqli_stmt_execute($chk_stmt);
    $chk_res = mysqli_stmt_get_result($chk_stmt);
    $curr_allotment = mysqli_fetch_assoc($chk_res);
    mysqli_stmt_close($chk_stmt);

    if ($curr_allotment && $curr_allotment['status'] == 'Pending') {
        if ($action == 'accept') {
            $upd_stmt = mysqli_prepare($conn, "UPDATE allotment SET status = 'Accepted' WHERE student_id = ?");
            mysqli_stmt_bind_param($upd_stmt, "i", $student_id);
            mysqli_stmt_execute($upd_stmt);
            mysqli_stmt_close($upd_stmt);
            $success = "✅ You have accepted the seat allotment. Congratulations!";
        } elseif ($action == 'reject') {
            $upd_stmt = mysqli_prepare($conn, "UPDATE allotment SET status = 'Rejected' WHERE student_id = ?");
            mysqli_stmt_bind_param($upd_stmt, "i", $student_id);
            mysqli_stmt_execute($upd_stmt);
            mysqli_stmt_close($upd_stmt);

            // Restore seat to course inventory
            $cid = (int)$curr_allotment['course_id'];
            if ($curr_allotment['allotment_type'] === 'Spot') {
                mysqli_query($conn, "UPDATE course SET spot_seats = spot_seats + 1 WHERE course_id = $cid");
            } else {
                $cat_name = strtolower(trim($curr_allotment['category_allocated']));
                $valid_cols = [
                    'general' => 'general_seats',
                    'obc'     => 'obc_seats',
                    'sc'      => 'sc_seats',
                    'st'      => 'st_seats'
                ];
                if (isset($valid_cols[$cat_name])) {
                    $cat_col = $valid_cols[$cat_name];
                    mysqli_query($conn, "UPDATE course SET $cat_col = $cat_col + 1, total_seats = total_seats + 1 WHERE course_id = $cid");
                } else {
                    mysqli_query($conn, "UPDATE course SET total_seats = total_seats + 1 WHERE course_id = $cid");
                }
            }
            $success = "ℹ️ You have rejected the allotment. You may be considered for spot round.";
        }
    }
}

$allot_stmt = mysqli_prepare($conn, "
    SELECT al.*, c.course_name, c.total_seats, c.eligibility_stream,
           col.college_name, col.address, col.phone, col.email
    FROM allotment al
    JOIN course c ON al.course_id = c.course_id
    JOIN college col ON c.college_id = col.college_id
    WHERE al.student_id = ?
");
mysqli_stmt_bind_param($allot_stmt, "i", $student_id);
mysqli_stmt_execute($allot_stmt);
$allot_res = mysqli_stmt_get_result($allot_stmt);
$allotment = mysqli_fetch_assoc($allot_res);
mysqli_stmt_close($allot_stmt);

$stu_res = mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id");
$student = mysqli_fetch_assoc($stu_res);

$choices_res = mysqli_query($conn, "
    SELECT ch.preference_no, c.course_name, col.college_name
    FROM choice ch
    JOIN course c ON ch.course_id = c.course_id
    JOIN college col ON c.college_id = col.college_id
    WHERE ch.student_id = $student_id
    ORDER BY ch.preference_no ASC
");
$choices = [];
while ($row = mysqli_fetch_assoc($choices_res)) $choices[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Allotment Result</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --warning: #ff9800; }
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
        .container { position: relative; z-index: 5; max-width: 720px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 36px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .waiting-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 48px; text-align: center; }
        .waiting-icon { font-size: 60px; margin-bottom: 20px; }
        .waiting-card h2 { font-family: 'Playfair Display', serif; font-size: 24px; margin-bottom: 10px; }
        .waiting-card p { color: var(--gray); font-size: 15px; line-height: 1.7; margin-bottom: 24px; }
        .result-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden; margin-bottom: 24px; }
        .result-header { padding: 28px 32px; background: linear-gradient(135deg, rgba(240,165,0,0.15), rgba(26,58,107,0.3)); border-bottom: 1px solid rgba(255,255,255,0.07); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .result-header h2 { font-family: 'Playfair Display', serif; font-size: 22px; }
        .status-badge { padding: 8px 18px; border-radius: 100px; font-size: 13px; font-weight: 700; }
        .status-pending  { background: rgba(255,152,0,0.2); color: var(--warning); border: 1px solid rgba(255,152,0,0.4); }
        .status-accepted { background: rgba(0,200,83,0.2); color: var(--success); border: 1px solid rgba(0,200,83,0.4); }
        .status-rejected { background: rgba(255,77,77,0.2); color: #ff6b6b; border: 1px solid rgba(255,77,77,0.4); }
        .result-body { padding: 32px; }
        .allot-main { text-align: center; padding: 24px 0 32px; border-bottom: 1px solid rgba(255,255,255,0.07); margin-bottom: 28px; }
        .allot-icon { font-size: 56px; margin-bottom: 16px; }
        .allot-course { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 900; color: var(--gold); margin-bottom: 6px; }
        .allot-college { font-size: 16px; color: rgba(255,255,255,0.7); }
        .details-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 28px; }
        .detail-item label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); display: block; margin-bottom: 5px; }
        .detail-item span { font-size: 15px; font-weight: 500; }
        .college-info { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07); border-radius: 12px; padding: 20px; margin-bottom: 28px; }
        .college-info h4 { font-size: 14px; color: var(--gray); margin-bottom: 12px; text-transform: uppercase; letter-spacing: 1px; }
        .college-info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .ci-item label { font-size: 11px; color: var(--gray); display: block; margin-bottom: 3px; }
        .ci-item span { font-size: 14px; }
        .action-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .action-buttons form { margin: 0; }
        .btn-accept { width: 100%; padding: 15px; background: var(--success); color: white; font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-accept:hover { background: #00a844; transform: translateY(-2px); }
        .btn-reject { width: 100%; padding: 15px; background: rgba(255,77,77,0.1); color: #ff6b6b; font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: 1px solid rgba(255,77,77,0.3); border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-reject:hover { background: rgba(255,77,77,0.2); transform: translateY(-2px); }
        .choices-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 24px; }
        .choices-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 16px; }
        .choice-item { display: flex; align-items: center; gap: 14px; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .choice-item:last-child { border-bottom: none; }
        .pref-num { width: 30px; height: 30px; border-radius: 50%; background: rgba(240,165,0,0.15); color: var(--gold); font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid rgba(240,165,0,0.3); }
        .choice-name { font-size: 14px; font-weight: 500; }
        .choice-college { font-size: 12px; color: var(--gray); }
        .btn-dashboard { display: block; text-align: center; padding: 14px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); color: var(--white); text-decoration: none; border-radius: 10px; font-size: 14px; font-weight: 500; margin-top: 16px; transition: all 0.2s; }
        .btn-dashboard:hover { background: rgba(255,255,255,0.1); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } .details-grid, .college-info-grid, .action-buttons { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="../ui.css">
    <link rel="stylesheet" href="../mobile.css">
</head>
<body>
<div id="loading-screen"><div class="loader-logo">Counsel<span>Mate</span></div><div class="loader-bar-wrap"><div class="loader-bar"></div></div></div>
<a href="#" id="back-to-top">↑</a>
<div class="bg-pattern"></div>
<div class="grid-overlay"></div>

<!-- FIX: theme-toggle moved inside nav-right (was placed outside between logo and hamburger) -->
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
    <h1 class="page-title">Allotment <span>Result</span></h1>
    <p class="page-sub">Your seat allotment status for <?= htmlspecialchars($student_name) ?></p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>

    <?php if (!$allotment): ?>
        <div class="waiting-card">
            <div class="waiting-icon">⏳</div>
            <h2>Allotment Pending</h2>
            <p>Your application is under review. The admin will run the allotment process soon. Please check back later.</p>
            <?php if (empty($choices)): ?>
                <p style="color:#ff9800;">⚠️ You haven't selected any course preferences yet!</p>
                <a href="choices.php" style="display:inline-block; margin-top:16px; padding:12px 28px; background:var(--gold); color:var(--navy); font-weight:700; border-radius:10px; text-decoration:none;">🎯 Select Courses Now</a>
            <?php else: ?>
                <p style="color:var(--success);">✅ You have selected <?= count($choices) ?> course preference(s). Wait for allotment.</p>
                <a href="dashboard.php" class="btn-dashboard" style="display:inline-block; margin-top:16px;">← Back to Dashboard</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="result-card">
            <div class="result-header">
                <h2>🏆 Seat Allotted!</h2>
                <?php
                $status = $allotment['status'];
                $badge_class = $status == 'Accepted' ? 'status-accepted' : ($status == 'Rejected' ? 'status-rejected' : 'status-pending');
                ?>
                <span class="status-badge <?= $badge_class ?>"><?= htmlspecialchars($status) ?></span>
            </div>
            <div class="result-body">
                <div class="allot-main">
                    <div class="allot-icon">🎓</div>
                    <div class="allot-course"><?= htmlspecialchars($allotment['course_name']) ?></div>
                    <div class="allot-college"><?= htmlspecialchars($allotment['college_name']) ?></div>
                </div>
                <div class="details-grid">
                    <div class="detail-item"><label>Allotment Type</label><span><?= htmlspecialchars($allotment['allotment_type']) ?> Round</span></div>
                    <div class="detail-item"><label>Category Allocated</label><span><?= htmlspecialchars($allotment['category_allocated']) ?></span></div>
                    <div class="detail-item"><label>Allotment Date</label><span><?= date('d M Y', strtotime($allotment['allotment_date'])) ?></span></div>
                    <div class="detail-item"><label>Student Category</label><span><?= htmlspecialchars($student['category']) ?></span></div>
                </div>
                <div class="college-info">
                    <h4>🏫 College Details</h4>
                    <div class="college-info-grid">
                        <div class="ci-item"><label>College Name</label><span><?= htmlspecialchars($allotment['college_name']) ?></span></div>
                        <div class="ci-item"><label>Phone</label><span><?= htmlspecialchars($allotment['phone']) ?></span></div>
                        <div class="ci-item"><label>Email</label><span><?= htmlspecialchars($allotment['email']) ?></span></div>
                        <div class="ci-item"><label>Address</label><span><?= htmlspecialchars($allotment['address']) ?></span></div>
                    </div>
                </div>
                <?php if ($allotment['status'] == 'Pending'): ?>
                <div class="action-buttons">
                    <form method="POST"><input type="hidden" name="action" value="accept"><button type="submit" class="btn-accept" onclick="return confirm('Accept this seat allotment?')">✅ Accept Seat</button></form>
                    <form method="POST"><input type="hidden" name="action" value="reject"><button type="submit" class="btn-reject" onclick="return confirm('Are you sure you want to reject this allotment?')">❌ Reject Allotment</button></form>
                </div>
                <?php elseif ($allotment['status'] == 'Accepted'): ?>
                    <div style="background:rgba(0,200,83,0.08); border:1px solid rgba(0,200,83,0.2); border-radius:10px; padding:16px; text-align:center; color:var(--success); font-weight:600;">🎉 Congratulations! You have accepted this seat. Report to the college with required documents.</div>
                    <a href="print_letter.php" style="display:block; text-align:center; margin-top:12px; padding:13px; background:var(--gold); color:var(--navy); font-weight:700; border-radius:10px; text-decoration:none;">🖨️ Print Allotment Letter</a>
                <?php elseif ($allotment['status'] == 'Rejected'): ?>
                    <div style="background:rgba(255,77,77,0.08); border:1px solid rgba(255,77,77,0.2); border-radius:10px; padding:16px; text-align:center; color:#ff6b6b; font-weight:500;">You have rejected this allotment. You may be considered for spot round seats.</div>
                <?php endif; ?>
                <a href="dashboard.php" class="btn-dashboard">← Back to Dashboard</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($choices)): ?>
    <div class="choices-card">
        <h3>🎯 Your Course Preferences</h3>
        <?php foreach ($choices as $ch): ?>
        <div class="choice-item">
            <div class="pref-num"><?= $ch['preference_no'] ?></div>
            <div>
                <div class="choice-name"><?= htmlspecialchars($ch['course_name']) ?></div>
                <div class="choice-college"><?= htmlspecialchars($ch['college_name']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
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