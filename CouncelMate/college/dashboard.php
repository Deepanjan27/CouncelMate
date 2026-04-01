<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['college_id'])) {
    header("Location: login.php");
    exit();
}

$college_id   = $_SESSION['college_id'];
$college_name = $_SESSION['college_name'];

$res     = mysqli_query($conn, "SELECT * FROM college WHERE college_id=$college_id");
$college = mysqli_fetch_assoc($res);

$courses_res = mysqli_query($conn, "SELECT * FROM course WHERE college_id=$college_id");
$courses     = [];
while ($row = mysqli_fetch_assoc($courses_res)) $courses[] = $row;

$total_courses = count($courses);
$total_seats   = array_sum(array_column($courses, 'total_seats'));

$allot_res   = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM allotment a JOIN course c ON a.course_id=c.course_id WHERE c.college_id=$college_id");
$total_allot = mysqli_fetch_assoc($allot_res)['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – College Dashboard</title>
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
        .nav-right { display: flex; align-items: center; gap: 16px; }
        .nav-name { font-size: 14px; color: var(--gray); }
        .nav-name strong { color: var(--white); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 1000px; margin: 0 auto; padding: 48px 24px 80px; }
        .welcome-bar { margin-bottom: 36px; animation: fadeUp 0.6s ease both; }
        .welcome-bar h1 { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; }
        .welcome-bar h1 span { color: var(--gold); }
        .welcome-bar p { color: var(--gray); font-size: 15px; margin-top: 6px; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 36px; animation: fadeUp 0.6s ease 0.1s both; }
        .stat-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 24px; }
        .stat-icon { font-size: 28px; margin-bottom: 12px; }
        .stat-num { font-family: 'Playfair Display', serif; font-size: 36px; font-weight: 900; color: var(--gold); }
        .stat-label { font-size: 13px; color: var(--gray); margin-top: 4px; }
        .action-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 36px; animation: fadeUp 0.6s ease 0.2s both; }
        .action-btn { display: flex; align-items: center; gap: 10px; padding: 16px 20px; border-radius: 12px; text-decoration: none; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; transition: all 0.2s; border: 1px solid; }
        .action-btn:hover { transform: translateY(-2px); }
        .action-btn .icon { font-size: 20px; }
        .btn-gold { background: var(--gold); color: var(--navy); border-color: var(--gold); }
        .btn-gold:hover { background: var(--gold-light); }
        .btn-outline-white { background: rgba(255,255,255,0.06); color: var(--white); border-color: rgba(255,255,255,0.12); }
        .btn-outline-white:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); }
        .btn-green { background: rgba(0,200,83,0.1); color: #00c853; border-color: rgba(0,200,83,0.3); }
        .btn-green:hover { background: rgba(0,200,83,0.18); }
        .btn-purple { background: rgba(206,147,216,0.12); color: #ce93d8; border-color: rgba(206,147,216,0.3); }
        .btn-purple:hover { background: rgba(206,147,216,0.2); }
        .btn-blue { background: rgba(100,181,246,0.1); color: #64b5f6; border-color: rgba(100,181,246,0.3); }
        .btn-blue:hover { background: rgba(100,181,246,0.18); }
        .section-title { font-family: 'Playfair Display', serif; font-size: 22px; margin-bottom: 20px; }
        .courses-wrap { animation: fadeUp 0.6s ease 0.3s both; }
        .course-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 24px; margin-bottom: 14px; transition: all 0.2s; }
        .course-card:hover { border-color: rgba(240,165,0,0.3); background: rgba(255,255,255,0.06); }
        .course-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 8px; }
        .course-name { font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 700; }
        .eligibility-tag { font-size: 12px; padding: 4px 12px; border-radius: 100px; background: rgba(240,165,0,0.12); color: var(--gold); border: 1px solid rgba(240,165,0,0.25); }
        .seats-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; }
        .seat-box { background: rgba(255,255,255,0.04); border-radius: 8px; padding: 10px; text-align: center; }
        .seat-box label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; color: var(--gray); display: block; margin-bottom: 4px; }
        .seat-box span { font-size: 18px; font-weight: 700; }
        .seat-total { color: var(--gold); } .seat-gen { color: #64b5f6; } .seat-obc { color: #81c784; }
        .seat-sc { color: #ffb74d; } .seat-st { color: #f06292; } .seat-spot { color: #ce93d8; }
        .no-courses { background: rgba(255,255,255,0.03); border: 1px dashed rgba(255,255,255,0.1); border-radius: 14px; padding: 48px; text-align: center; color: var(--gray); }
        .no-courses .icon { font-size: 48px; margin-bottom: 16px; }
        .info-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 24px; margin-top: 28px; animation: fadeUp 0.6s ease 0.4s both; }
        .info-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 16px; }
        .info-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .info-item label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); display: block; margin-bottom: 4px; }
        .info-item span { font-size: 15px; font-weight: 500; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 700px) { nav { padding: 16px 20px; } .stats-grid { grid-template-columns: repeat(2,1fr); } .action-grid { grid-template-columns: repeat(2,1fr); } .seats-grid { grid-template-columns: repeat(3,1fr); } .info-grid { grid-template-columns: repeat(2,1fr); } }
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
        <div class="nav-name">🏫 <strong><?= htmlspecialchars($college_name) ?></strong></div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="container">
    <div class="welcome-bar">
        <h1>College <span>Dashboard</span></h1>
        <p>Manage your courses and seat distribution for counselling</p>
    </div>
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-num"><?= $total_courses ?></div><div class="stat-label">Total Courses</div></div>
        <div class="stat-card"><div class="stat-icon">💺</div><div class="stat-num"><?= $total_seats ?></div><div class="stat-label">Total Seats</div></div>
        <div class="stat-card"><div class="stat-icon">🏆</div><div class="stat-num"><?= $total_allot ?></div><div class="stat-label">Seats Allotted</div></div>
    </div>
    <div class="action-grid">
        <a href="add_course.php" class="action-btn btn-gold"><span class="icon">➕</span> Add Course</a>
        <a href="edit_course.php" class="action-btn btn-outline-white"><span class="icon">✏️</span> Edit Courses</a>
        <a href="admitted_students.php" class="action-btn btn-green"><span class="icon">🎓</span> Admitted Students</a>
        <a href="spot_admission.php" class="action-btn btn-purple"><span class="icon">🎯</span> Spot Admission</a>
        <a href="notices.php" class="action-btn btn-outline-white"><span class="icon">📢</span> Post Notice</a>
        <a href="edit_profile.php" class="action-btn btn-blue"><span class="icon">⚙️</span> College Profile</a>
    </div>
    <h2 class="section-title">📚 My Courses</h2>
    <div class="courses-wrap">
        <?php if (empty($courses)): ?>
            <div class="no-courses">
                <div class="icon">📭</div>
                <p>No courses added yet. Add your first course to start the counselling process.</p>
                <a href="add_course.php" style="display:inline-block;margin-top:12px;padding:12px 24px;background:var(--gold);color:var(--navy);font-weight:700;border-radius:10px;text-decoration:none;">+ Add First Course</a>
            </div>
        <?php else: ?>
            <?php foreach ($courses as $course): ?>
            <div class="course-card">
                <div class="course-top">
                    <div class="course-name"><?= htmlspecialchars($course['course_name']) ?></div>
                    <span class="eligibility-tag">Min <?= $course['eligibility_perc'] ?>% | <?= htmlspecialchars($course['eligibility_stream']) ?></span>
                </div>
                <div class="seats-grid">
                    <div class="seat-box"><label>Total</label><span class="seat-total"><?= $course['total_seats'] ?></span></div>
                    <div class="seat-box"><label>General</label><span class="seat-gen"><?= $course['general_seats'] ?></span></div>
                    <div class="seat-box"><label>OBC</label><span class="seat-obc"><?= $course['obc_seats'] ?></span></div>
                    <div class="seat-box"><label>SC</label><span class="seat-sc"><?= $course['sc_seats'] ?></span></div>
                    <div class="seat-box"><label>ST</label><span class="seat-st"><?= $course['st_seats'] ?></span></div>
                    <div class="seat-box"><label>Spot</label><span class="seat-spot"><?= $course['spot_seats'] ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <div class="info-card">
        <h3>🏫 College Information</h3>
        <div class="info-grid">
            <div class="info-item"><label>College Name</label><span><?= htmlspecialchars($college['college_name']) ?></span></div>
            <div class="info-item"><label>Email</label><span><?= htmlspecialchars($college['email']) ?></span></div>
            <div class="info-item"><label>Phone</label><span><?= htmlspecialchars($college['phone']) ?></span></div>
            <div class="info-item" style="grid-column:span 3;"><label>Address</label><span><?= htmlspecialchars($college['address']) ?></span></div>
        </div>
    </div>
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