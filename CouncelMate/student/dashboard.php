<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id   = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];

// Get student details
$result  = mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id");
$student = mysqli_fetch_assoc($result);

// Check if application exists
$app         = mysqli_query($conn, "SELECT * FROM application WHERE student_id=$student_id");
$application = mysqli_fetch_assoc($app);

// Count choices made
$choices      = mysqli_query($conn, "SELECT COUNT(*) as total FROM choice WHERE student_id=$student_id");
$choice_count = mysqli_fetch_assoc($choices)['total'];

// Check allotment
$allot     = mysqli_query($conn, "SELECT * FROM allotment WHERE student_id=$student_id");
$allotment = mysqli_fetch_assoc($allot);

// Count unread notices
$notice_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM notice"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Student Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --blue: #1a3a6b; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --warning: #ff9800; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%), radial-gradient(ellipse 50% 40% at 10% 80%, rgba(240,165,0,0.08) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; align-items: center; gap: 20px; }
        .nav-name { font-size: 14px; color: var(--gray); }
        .nav-name strong { color: var(--white); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.2s; }
        .btn-logout:hover { background: rgba(255,77,77,0.2); }
        .container { position: relative; z-index: 5; max-width: 1000px; margin: 0 auto; padding: 48px 24px 80px; }
        .welcome-bar { margin-bottom: 40px; animation: fadeUp 0.6s ease both; }
        .welcome-bar h1 { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 900; }
        .welcome-bar h1 span { color: var(--gold); }
        .welcome-bar p { color: var(--gray); font-size: 15px; margin-top: 6px; }
        .steps { display: flex; align-items: center; gap: 0; margin-bottom: 48px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07); border-radius: 16px; padding: 24px 32px; animation: fadeUp 0.6s ease 0.1s both; }
        .step { flex: 1; text-align: center; position: relative; }
        .step:not(:last-child)::after { content: '→'; position: absolute; right: -8px; top: 50%; transform: translateY(-50%); color: var(--gray); font-size: 18px; }
        .step-num { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; margin: 0 auto 8px; }
        .step-num.done { background: var(--success); color: white; }
        .step-num.active { background: var(--gold); color: var(--navy); }
        .step-num.pending { background: rgba(255,255,255,0.08); color: var(--gray); }
        .step-label { font-size: 12px; color: var(--gray); }
        .step-label.done { color: var(--success); }
        .step-label.active { color: var(--gold); font-weight: 600; }
        .cards-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 32px; animation: fadeUp 0.6s ease 0.2s both; }
        .card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 28px; text-decoration: none; color: inherit; display: block; transition: all 0.3s; }
        .card:hover { background: rgba(255,255,255,0.07); border-color: rgba(240,165,0,0.3); transform: translateY(-3px); }
        .card-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
        .card-icon { font-size: 28px; }
        .card-badge { font-size: 11px; padding: 4px 10px; border-radius: 100px; font-weight: 600; }
        .badge-done { background: rgba(0,200,83,0.15); color: var(--success); border: 1px solid rgba(0,200,83,0.3); }
        .badge-pending { background: rgba(255,152,0,0.15); color: var(--warning); border: 1px solid rgba(255,152,0,0.3); }
        .badge-new { background: rgba(240,165,0,0.15); color: var(--gold); border: 1px solid rgba(240,165,0,0.3); }
        .card h3 { font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 700; margin-bottom: 6px; }
        .card p { font-size: 13px; color: var(--gray); line-height: 1.5; margin-bottom: 16px; }
        .card-link { font-size: 13px; font-weight: 600; color: var(--gold); }
        .profile-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 28px; animation: fadeUp 0.6s ease 0.3s both; }
        .profile-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 20px; }
        .profile-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .profile-item label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); display: block; margin-bottom: 4px; }
        .profile-item span { font-size: 15px; font-weight: 500; }
        .category-tag { display: inline-block; padding: 3px 12px; border-radius: 100px; font-size: 12px; font-weight: 600; background: rgba(240,165,0,0.15); color: var(--gold); border: 1px solid rgba(240,165,0,0.3); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } .cards-grid { grid-template-columns: 1fr; } .profile-grid { grid-template-columns: repeat(2, 1fr); } .steps { flex-direction: column; gap: 12px; } .step:not(:last-child)::after { display: none; } }
    </style>
    <link rel="stylesheet" href="../ui.css">
    <link rel="stylesheet" href="../mobile.css">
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
        <div class="nav-name">Welcome, <strong><?= htmlspecialchars($student_name) ?></strong></div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="welcome-bar">
        <h1>Hello, <span><?= htmlspecialchars(explode(' ', $student_name)[0]) ?></span> 👋</h1>
        <p>Here's your counselling progress. Complete all steps to get your seat allotted.</p>
    </div>

    <!-- PROGRESS STEPS -->
    <div class="steps">
        <div class="step">
            <div class="step-num done">✓</div>
            <div class="step-label done">Registered</div>
        </div>
        <div class="step">
            <div class="step-num <?= $application ? 'done' : 'active' ?>"><?= $application ? '✓' : '2' ?></div>
            <div class="step-label <?= $application ? 'done' : 'active' ?>">Application</div>
        </div>
        <div class="step">
            <div class="step-num <?= $choice_count > 0 ? 'done' : 'pending' ?>"><?= $choice_count > 0 ? '✓' : '3' ?></div>
            <div class="step-label <?= $choice_count > 0 ? 'done' : 'pending' ?>">Choices</div>
        </div>
        <div class="step">
            <div class="step-num <?= $allotment ? 'done' : 'pending' ?>"><?= $allotment ? '✓' : '4' ?></div>
            <div class="step-label <?= $allotment ? 'done' : 'pending' ?>">Allotment</div>
        </div>
    </div>

    <!-- ACTION CARDS -->
    <div class="cards-grid">

        <a href="apply.php" class="card">
            <div class="card-top">
                <div class="card-icon">📋</div>
                <?php if ($application): ?>
                    <span class="card-badge badge-done">Submitted</span>
                <?php else: ?>
                    <span class="card-badge badge-new">Action Needed</span>
                <?php endif; ?>
            </div>
            <h3>My Application</h3>
            <p><?= $application ? 'Your application has been submitted successfully.' : 'Submit your application to begin the counselling process.' ?></p>
            <div class="card-link"><?= $application ? 'View Application →' : 'Submit Now →' ?></div>
        </a>

        <a href="choices.php" class="card">
            <div class="card-top">
                <div class="card-icon">🎯</div>
                <?php if ($choice_count > 0): ?>
                    <span class="card-badge badge-done"><?= $choice_count ?> Selected</span>
                <?php else: ?>
                    <span class="card-badge badge-pending">Pending</span>
                <?php endif; ?>
            </div>
            <h3>Course Preferences</h3>
            <p><?= $choice_count > 0 ? "You have selected $choice_count course preference(s)." : 'Choose your preferred courses in order of priority.' ?></p>
            <div class="card-link"><?= $choice_count > 0 ? 'Edit Choices →' : 'Select Courses →' ?></div>
        </a>

        <a href="result.php" class="card">
            <div class="card-top">
                <div class="card-icon">🏆</div>
                <?php if ($allotment): ?>
                    <span class="card-badge badge-done"><?= htmlspecialchars($allotment['status']) ?></span>
                <?php else: ?>
                    <span class="card-badge badge-pending">Awaited</span>
                <?php endif; ?>
            </div>
            <h3>Allotment Result</h3>
            <p><?= $allotment ? 'Your seat has been allotted. View details and respond.' : 'Results will appear here after the admin runs allotment.' ?></p>
            <div class="card-link">View Result →</div>
        </a>

        <div class="card" style="cursor:default;">
            <div class="card-top">
                <div class="card-icon">📊</div>
                <span class="card-badge badge-new">Info</span>
            </div>
            <h3>My Stats</h3>
            <p>
                Percentage: <strong><?= htmlspecialchars($student['percentage']) ?>%</strong><br>
                Stream: <strong><?= htmlspecialchars($student['stream']) ?></strong><br>
                Category: <strong><?= htmlspecialchars($student['category']) ?></strong>
            </p>
            <div class="card-link" style="color:var(--gray);">Your Academic Profile</div>
        </div>

        <a href="notices.php" class="card">
            <div class="card-top">
                <div class="card-icon">📢</div>
                <span class="card-badge badge-new"><?= $notice_count > 0 ? $notice_count.' Notices' : 'Board' ?></span>
            </div>
            <h3>Notice Board</h3>
            <p>View important announcements from colleges and administration.</p>
            <div class="card-link">View Notices →</div>
        </a>

        <a href="edit_profile.php" class="card">
            <div class="card-top">
                <div class="card-icon">✏️</div>
                <span class="card-badge badge-new">Settings</span>
            </div>
            <h3>Edit Profile</h3>
            <p>Update your contact details or change your account password.</p>
            <div class="card-link">Edit Profile →</div>
        </a>

        <?php if ($allotment && $allotment['status'] == 'Accepted'): ?>
        <a href="print_letter.php" class="card">
            <div class="card-top">
                <div class="card-icon">🖨️</div>
                <span class="card-badge badge-done">Ready</span>
            </div>
            <h3>Print Allotment Letter</h3>
            <p>Download or print your official seat allotment letter.</p>
            <div class="card-link">Print Letter →</div>
        </a>
        <?php endif; ?>

    </div>

    <!-- PROFILE SUMMARY -->
    <div class="profile-card">
        <h3>👤 My Profile</h3>
        <div class="profile-grid">
            <div class="profile-item">
                <label>Full Name</label>
                <span><?= htmlspecialchars($student['name']) ?></span>
            </div>
            <div class="profile-item">
                <label>Email</label>
                <span><?= htmlspecialchars($student['email']) ?></span>
            </div>
            <div class="profile-item">
                <label>Phone</label>
                <span><?= htmlspecialchars($student['phone']) ?></span>
            </div>
            <div class="profile-item">
                <label>Date of Birth</label>
                <span><?= htmlspecialchars($student['dob']) ?></span>
            </div>
            <div class="profile-item">
                <label>Percentage</label>
                <span><?= htmlspecialchars($student['percentage']) ?>%</span>
            </div>
            <div class="profile-item">
                <label>Category</label>
                <span class="category-tag"><?= htmlspecialchars($student['category']) ?></span>
            </div>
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