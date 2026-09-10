<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error   = "";

// Add College
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_college'])) {
    $college_name = trim($_POST['college_name'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $password     = $_POST['password'] ?? '';

    if (empty($college_name) || empty($email) || empty($password)) {
        $error = "❌ Please fill all required college fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Please enter a valid email address.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT college_id FROM college WHERE email=?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $check = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($check) > 0) {
            $error = "❌ A college with this email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins_stmt = mysqli_prepare($conn, "INSERT INTO college (college_name, address, email, phone, password) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins_stmt, "sssss", $college_name, $address, $email, $phone, $hashed);
            if (mysqli_stmt_execute($ins_stmt)) {
                $success = "✅ College '" . htmlspecialchars($college_name) . "' added successfully!";
            } else {
                $error = "❌ Something went wrong.";
            }
        }
    }
}

// Run Normal Allotment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['run_allotment'])) {
    $students = mysqli_query($conn, "
        SELECT s.* FROM student s
        JOIN application a ON s.student_id = a.student_id
        WHERE s.student_id NOT IN (SELECT student_id FROM allotment)
        AND s.student_id NOT IN (SELECT student_id FROM student_documents WHERE verified_status = 'Rejected')
        ORDER BY s.percentage DESC
    ");

    $allotted = 0;
    $valid_categories = ['general', 'obc', 'sc', 'st'];

    while ($student = mysqli_fetch_assoc($students)) {
        $sid      = intval($student['student_id']);
        $raw_cat  = trim($student['category'] ?? '');
        $category = strtolower($raw_cat);
        if (!in_array($category, $valid_categories)) {
            $category = 'general';
        }

        $choices = mysqli_query($conn, "
            SELECT c.* FROM choice ch
            JOIN course c ON ch.course_id = c.course_id
            WHERE ch.student_id = $sid
            ORDER BY ch.preference_no ASC
        ");

        while ($course = mysqli_fetch_assoc($choices)) {
            $cid = intval($course['course_id']);

            if ($student['percentage'] < $course['eligibility_perc']) continue;
            if ($student['stream'] != $course['eligibility_stream']) continue;
            if ($course['total_seats'] <= 0) continue;

            $seat_field = $category . '_seats';
            if (isset($course[$seat_field]) && $course[$seat_field] > 0) {
                $date = date('Y-m-d');
                $cat_name = htmlspecialchars($student['category']);
                mysqli_query($conn, "INSERT INTO allotment (student_id, course_id, category_allocated, allotment_type, allotment_date, status)
                    VALUES ($sid, $cid, '$cat_name', 'Normal', '$date', 'Pending')");
                mysqli_query($conn, "UPDATE course SET $seat_field = $seat_field - 1, total_seats = total_seats - 1 WHERE course_id = $cid");
                $allotted++;
                break;
            } elseif ($category != 'general' && $course['general_seats'] > 0) {
                $date = date('Y-m-d');
                mysqli_query($conn, "INSERT INTO allotment (student_id, course_id, category_allocated, allotment_type, allotment_date, status)
                    VALUES ($sid, $cid, 'General', 'Normal', '$date', 'Pending')");
                mysqli_query($conn, "UPDATE course SET general_seats = general_seats - 1, total_seats = total_seats - 1 WHERE course_id = $cid");
                $allotted++;
                break;
            }
        }
    }
    $success = "✅ Allotment completed! $allotted student(s) were allotted seats.";
}

// Stats
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student"))['c'];
$total_colleges = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM college"))['c'];
$total_apps     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM application"))['c'];
$total_allotted = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM allotment"))['c'];

// All students
$students_list = mysqli_query($conn, "
    SELECT s.*, a.application_id, al.allotment_id, al.allotment_type, c.course_name
    FROM student s
    LEFT JOIN application a ON s.student_id = a.student_id
    LEFT JOIN allotment al ON s.student_id = al.student_id
    LEFT JOIN course c ON al.course_id = c.course_id
    ORDER BY s.percentage DESC
");

// All colleges
$colleges_list = mysqli_query($conn, "SELECT * FROM college ORDER BY college_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --warning: #ff9800; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; align-items: center; gap: 16px; }
        .admin-badge { background: rgba(240,165,0,0.15); border: 1px solid rgba(240,165,0,0.3); color: var(--gold); padding: 6px 14px; border-radius: 100px; font-size: 12px; font-weight: 600; }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 1100px; margin: 0 auto; padding: 40px 24px 80px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; margin-bottom: 6px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 14px; margin-bottom: 36px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 36px; }
        .stat-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 22px; }
        .stat-icon { font-size: 26px; margin-bottom: 10px; }
        .stat-num { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 900; color: var(--gold); }
        .stat-label { font-size: 12px; color: var(--gray); margin-top: 4px; }
        .tabs { display: flex; gap: 4px; margin-bottom: 28px; background: rgba(255,255,255,0.04); border-radius: 12px; padding: 6px; border: 1px solid rgba(255,255,255,0.08); width: fit-content; flex-wrap: wrap; }
        .tab { padding: 10px 22px; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; background: transparent; color: var(--gray); transition: all 0.2s; }
        .tab.active { background: var(--gold); color: var(--navy); font-weight: 700; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .allotment-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 32px; margin-bottom: 24px; }
        .allotment-card h3 { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 10px; }
        .allotment-card p { color: var(--gray); font-size: 14px; margin-bottom: 24px; line-height: 1.6; }
        .btn-allot { padding: 14px 32px; background: var(--success); color: white; font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-allot:hover { background: #00a844; transform: translateY(-2px); }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 32px; margin-bottom: 24px; }
        .form-card h3 { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 20px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 13px; color: rgba(255,255,255,0.6); margin-bottom: 6px; }
        input { width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none; transition: all 0.2s; }
        input:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        .btn-submit { padding: 12px 28px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; border: none; border-radius: 8px; cursor: pointer; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); }
        .table-wrap { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        thead { background: rgba(255,255,255,0.05); }
        th { padding: 14px 16px; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); text-align: left; font-weight: 600; }
        td { padding: 14px 16px; font-size: 14px; border-top: 1px solid rgba(255,255,255,0.05); }
        tr:hover td { background: rgba(255,255,255,0.02); }
        .badge { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }
        .badge-yes { background: rgba(0,200,83,0.15); color: var(--success); }
        .badge-no { background: rgba(255,152,0,0.15); color: var(--warning); }
        .badge-allot { background: rgba(240,165,0,0.15); color: var(--gold); }
        .badge-none { background: rgba(255,255,255,0.08); color: var(--gray); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate { animation: fadeUp 0.6s ease both; }
        @media (max-width: 768px) { nav { padding: 16px 20px; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .form-row { grid-template-columns: 1fr; } }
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
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="container animate">
    <h1 class="page-title">Admin <span>Panel</span></h1>
    <p class="page-sub">Manage colleges, monitor students, and run the allotment process</p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon">🎓</div><div class="stat-num"><?= $total_students ?></div><div class="stat-label">Total Students</div></div>
        <div class="stat-card"><div class="stat-icon">🏫</div><div class="stat-num"><?= $total_colleges ?></div><div class="stat-label">Total Colleges</div></div>
        <div class="stat-card"><div class="stat-icon">📋</div><div class="stat-num"><?= $total_apps ?></div><div class="stat-label">Applications</div></div>
        <div class="stat-card"><div class="stat-icon">🏆</div><div class="stat-num"><?= $total_allotted ?></div><div class="stat-label">Seats Allotted</div></div>
    </div>

    <!-- TABS -->
    <div class="tabs">
        <button class="tab active" onclick="showTab('allotment', this)">🏆 Run Allotment</button>
        <button class="tab" onclick="showTab('colleges', this)">🏫 Colleges</button>
        <button class="tab" onclick="showTab('students', this)">🎓 Students</button>
        <button class="tab" onclick="showTab('notices', this)">📢 Notices</button>
        <button class="tab" onclick="showTab('docs', this)">📎 Documents</button>
    </div>

    <!-- ALLOTMENT TAB -->
    <div class="tab-content active" id="tab-allotment">
        <div class="allotment-card">
            <h3>🏆 Run Normal Allotment</h3>
            <p>This will process all pending student applications and allot seats based on merit (percentage), category quotas, and course preferences. Students who already have an allotment will be skipped.</p>
            <form method="POST" onsubmit="return confirm('Are you sure you want to run the allotment process?');">
                <button type="submit" name="run_allotment" class="btn-allot">⚡ Run Allotment Now</button>
            </form>
        </div>
        <div class="allotment-card" style="border-color:rgba(206,147,216,0.2);">
            <h3 style="color:#ce93d8;">🎯 Spot Round Admissions</h3>
            <p>Spot round admissions are conducted directly at the institutional level by each college using their reserved spot seats for unallotted or rejected candidates.</p>
            <button type="button" class="btn-submit" style="background:#ce93d8;color:var(--navy);width:auto;display:inline-block;" onclick="showTab('colleges', document.querySelectorAll('.tab')[1])">🏫 View Registered Colleges →</button>
        </div>
    </div>

    <!-- COLLEGES TAB -->
    <div class="tab-content" id="tab-colleges">
        <div class="form-card">
            <h3>➕ Add New College</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>College Name *</label>
                        <input type="text" name="college_name" placeholder="e.g. City Engineering College" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" placeholder="college@email.com" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" placeholder="10-digit number">
                    </div>
                    <div class="form-group">
                        <label>Password (for college login) *</label>
                        <input type="password" name="password" placeholder="Set a password" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address" placeholder="College address">
                </div>
                <button type="submit" name="add_college" class="btn-submit">➕ Add College</button>
            </form>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>College Name</th><th>Email</th><th>Phone</th><th>Address</th></tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($col = mysqli_fetch_assoc($colleges_list)): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($col['college_name']) ?></strong></td>
                        <td><?= htmlspecialchars($col['email']) ?></td>
                        <td><?= htmlspecialchars($col['phone']) ?></td>
                        <td><?= htmlspecialchars($col['address']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($i == 1): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--gray);padding:24px;">No colleges added yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- STUDENTS TAB -->
    <div class="tab-content" id="tab-students">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Name</th><th>Email</th><th>%</th><th>Stream</th><th>Category</th><th>Application</th><th>Allotment</th></tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($stu = mysqli_fetch_assoc($students_list)): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($stu['name']) ?></strong></td>
                        <td><?= htmlspecialchars($stu['email']) ?></td>
                        <td><?= htmlspecialchars($stu['percentage']) ?>%</td>
                        <td><?= htmlspecialchars($stu['stream']) ?></td>
                        <td><?= htmlspecialchars($stu['category']) ?></td>
                        <td><?= $stu['application_id'] ? "<span class='badge badge-yes'>✓ Submitted</span>" : "<span class='badge badge-no'>Pending</span>" ?></td>
                        <td><?= $stu['allotment_id'] ? "<span class='badge badge-allot'>".htmlspecialchars($stu['course_name'])."</span>" : "<span class='badge badge-none'>Not Allotted</span>" ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($i == 1): ?>
                    <tr><td colspan="8" style="text-align:center;color:var(--gray);padding:24px;">No students registered yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- NOTICES TAB -->
    <div class="tab-content" id="tab-docs">
            <h3 style="font-family:'Playfair Display',serif;font-size:20px;margin-bottom:8px;">📎 Document Verification</h3>
            <p style="color:var(--gray);font-size:14px;margin-bottom:20px;">Review documents uploaded by students (marksheets, ID proof, category certificate). Verify or reject each document with a remark.</p>
            <a href="verify_docs.php" style="display:inline-block;padding:14px 28px;background:var(--gold);color:var(--navy);font-weight:700;border-radius:10px;text-decoration:none;font-family:'DM Sans',sans-serif;">📎 Verify Documents →</a>
    </div>
    <div class="tab-content" id="tab-notices">
        <div class="allotment-card">
            <h3>📢 Notice Management</h3>
            <p>Post notices for students and colleges. Upload PDF attachments and manage all existing notices.</p>
            <a href="notices.php" style="display:inline-block;padding:14px 28px;background:var(--gold);color:var(--navy);font-weight:700;border-radius:10px;text-decoration:none;font-family:'DM Sans',sans-serif;margin-right:12px;">📢 Manage All Notices →</a>
            <a href="tools.php" style="display:inline-block;padding:14px 28px;background:#64b5f6;color:var(--navy);font-weight:700;border-radius:10px;text-decoration:none;font-family:'DM Sans',sans-serif;">🛠️ Admin Tools →</a>
        </div>
    </div>
</div>

<script>
function showTab(name, el) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    el.classList.add('active');
}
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