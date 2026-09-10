<?php
session_start();
include '../db_connect.php';
if (!isset($_SESSION['college_id'])) { header("Location: login.php"); exit(); }
$college_id   = $_SESSION['college_id'];
$college_name = $_SESSION['college_name'];
$success = ""; $error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['run_spot'])) {
    $student_id = intval($_POST['student_id']);
    $course_id  = intval($_POST['course_id']);

    $crs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$course_id AND college_id=$college_id"));
    $stu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id"));

    if (!$crs) {
        $error = "❌ This course does not belong to your college.";
    } elseif (!$stu) {
        $error = "❌ Student not found.";
    } elseif ($crs['spot_seats'] <= 0) {
        $error = "❌ No spot seats available for this course.";
    } elseif ($stu['percentage'] < $crs['eligibility_perc']) {
        $error = "❌ Student does not meet minimum percentage ({$crs['eligibility_perc']}%).";
    } elseif ($stu['stream'] != $crs['eligibility_stream']) {
        $error = "❌ Student stream ({$stu['stream']}) does not match course requirement ({$crs['eligibility_stream']}).";
    } else {
        $existing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM allotment WHERE student_id=$student_id"));
        if ($existing && $existing['status'] != 'Rejected') {
            $error = "❌ Student already has an active allotment.";
        } else {
            if ($existing) mysqli_query($conn, "DELETE FROM allotment WHERE student_id=$student_id");
            $date     = date('Y-m-d');
            $category = $stu['category'];
            $ins = mysqli_prepare($conn, "INSERT INTO allotment (student_id, course_id, category_allocated, allotment_type, allotment_date, status) VALUES (?, ?, ?, 'Spot', ?, 'Pending')");
            mysqli_stmt_bind_param($ins, "iiss", $student_id, $course_id, $category, $date);
            if (mysqli_stmt_execute($ins)) {
                mysqli_query($conn, "UPDATE course SET spot_seats = spot_seats - 1 WHERE course_id=$course_id");
                $success = "✅ Spot admission granted to <strong>" . htmlspecialchars($stu['name']) . "</strong> for <strong>" . htmlspecialchars($crs['course_name']) . "</strong>!";
            } else {
                $error = "❌ Failed to grant spot admission. Please try again.";
            }
        }
    }
}

$courses_res = mysqli_query($conn, "SELECT * FROM course WHERE college_id=$college_id AND spot_seats > 0 ORDER BY course_name");
$courses = [];
while ($row = mysqli_fetch_assoc($courses_res)) $courses[] = $row;

$all_courses_res = mysqli_query($conn, "SELECT * FROM course WHERE college_id=$college_id ORDER BY course_name");
$all_courses = [];
while ($row = mysqli_fetch_assoc($all_courses_res)) $all_courses[] = $row;

$spot_students_res = mysqli_query($conn, "
    SELECT s.*, a.application_id, al.status as allot_status, al.allotment_type, al.allotment_id
    FROM student s
    JOIN application a ON s.student_id = a.student_id
    LEFT JOIN allotment al ON s.student_id = al.student_id
    WHERE al.student_id IS NULL OR al.status = 'Rejected'
    ORDER BY s.percentage DESC
");
$spot_students = [];
while ($row = mysqli_fetch_assoc($spot_students_res)) $spot_students[] = $row;

$spot_done_res = mysqli_query($conn, "
    SELECT al.*, s.name as student_name, s.percentage, s.category, s.stream, c.course_name
    FROM allotment al
    JOIN student s ON al.student_id = s.student_id
    JOIN course c ON al.course_id = c.course_id
    WHERE c.college_id = $college_id AND al.allotment_type = 'Spot'
    ORDER BY al.allotment_date DESC
");
$spot_done = [];
while ($row = mysqli_fetch_assoc($spot_done_res)) $spot_done[] = $row;

$total_spot_seats = array_sum(array_column($all_courses, 'spot_seats'));
$total_spot_done  = count($spot_done);
$total_eligible   = count($spot_students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Spot Admission</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --warning: #ff9800; --spot: #ce93d8; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%), radial-gradient(ellipse 50% 40% at 10% 80%, rgba(206,147,216,0.06) 0%, transparent 50%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-name { font-size: 14px; color: var(--gray); }
        .nav-name strong { color: var(--white); }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .nav-link:hover { color: var(--gold); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 1050px; margin: 0 auto; padding: 40px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; flex-wrap: wrap; gap: 12px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; }
        .page-title span { color: var(--spot); }
        .page-sub { color: var(--gray); font-size: 14px; margin-top: 6px; }
        .spot-badge { background: rgba(206,147,216,0.12); border: 1px solid rgba(206,147,216,0.3); color: var(--spot); padding: 8px 18px; border-radius: 100px; font-size: 13px; font-weight: 600; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .stats-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 22px; }
        .stat-icon { font-size: 26px; margin-bottom: 10px; }
        .stat-num { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; color: var(--spot); }
        .stat-label { font-size: 12px; color: var(--gray); margin-top: 4px; }
        .allot-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(206,147,216,0.25); border-radius: 16px; padding: 32px; margin-bottom: 36px; }
        .allot-card h3 { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 20px; color: var(--spot); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .form-group { margin-bottom: 0; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; }
        select { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none; transition: all 0.2s; }
        select:focus { border-color: var(--spot); }
        select option { background: var(--navy); }
        .btn-spot { width: 100%; padding: 14px; background: var(--spot); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-spot:hover { background: #e1bee7; transform: translateY(-2px); }
        .note-box { background: rgba(206,147,216,0.06); border: 1px solid rgba(206,147,216,0.2); border-radius: 10px; padding: 14px 18px; font-size: 13px; color: rgba(255,255,255,0.6); margin-top: 16px; line-height: 1.6; }
        .note-box strong { color: var(--spot); }
        .section-title { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 16px; }
        .table-wrap { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; overflow: hidden; overflow-x: auto; margin-bottom: 36px; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        thead { background: rgba(255,255,255,0.05); }
        th { padding: 13px 16px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); text-align: left; font-weight: 600; }
        td { padding: 13px 16px; font-size: 14px; border-top: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        tr:hover td { background: rgba(255,255,255,0.02); }
        .badge { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }
        .badge-rejected { background: rgba(255,77,77,0.15); color: #ff6b6b; }
        .badge-none { background: rgba(255,255,255,0.08); color: var(--gray); }
        .badge-spot { background: rgba(206,147,216,0.15); color: var(--spot); border: 1px solid rgba(206,147,216,0.3); }
        .badge-pending { background: rgba(255,152,0,0.15); color: var(--warning); }
        .badge-accepted { background: rgba(0,200,83,0.15); color: var(--success); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 700px) { nav { padding: 16px 20px; } .stats-grid { grid-template-columns: repeat(2,1fr); } .form-grid { grid-template-columns: 1fr; } }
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
        <a href="dashboard.php" class="nav-link">← Dashboard</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">🎯 Spot <span>Admission</span></h1>
            <p class="page-sub">Grant spot round seats to eligible students — first-come-first-serve</p>
        </div>
        <span class="spot-badge">Spot Round</span>
    </div>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon">💺</div><div class="stat-num"><?= $total_spot_seats ?></div><div class="stat-label">Spot Seats Remaining</div></div>
        <div class="stat-card"><div class="stat-icon">🎓</div><div class="stat-num"><?= $total_eligible ?></div><div class="stat-label">Students Eligible</div></div>
        <div class="stat-card"><div class="stat-icon">✅</div><div class="stat-num"><?= $total_spot_done ?></div><div class="stat-label">Spot Admissions Given</div></div>
    </div>
    <div class="allot-card">
        <h3>🎯 Grant Spot Admission</h3>
        <?php if (empty($courses)): ?>
            <div style="color:var(--gray);font-size:14px;">⚠️ No spot seats available in your courses right now.</div>
        <?php elseif (empty($spot_students)): ?>
            <div style="color:var(--gray);font-size:14px;">✅ All eligible students have been allotted.</div>
        <?php else: ?>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Select Student</label>
                    <select name="student_id" required>
                        <option value="" disabled selected>Choose student...</option>
                        <?php foreach ($spot_students as $stu): ?>
                        <option value="<?= $stu['student_id'] ?>">
                            <?= htmlspecialchars($stu['name']) ?> |
                            <?= $stu['percentage'] ?>% |
                            <?= htmlspecialchars($stu['stream']) ?> |
                            <?= htmlspecialchars($stu['category']) ?>
                            <?= $stu['allot_status'] == 'Rejected' ? ' [Rejected]' : ' [Not Allotted]' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Select Course (with spot seats)</label>
                    <select name="course_id" required>
                        <option value="" disabled selected>Choose course...</option>
                        <?php foreach ($courses as $crs): ?>
                        <option value="<?= $crs['course_id'] ?>">
                            <?= htmlspecialchars($crs['course_name']) ?>
                            (<?= $crs['spot_seats'] ?> left | Min <?= $crs['eligibility_perc'] ?>% | <?= htmlspecialchars($crs['eligibility_stream']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" name="run_spot" class="btn-spot" onclick="return confirm('Grant spot admission to this student?')">🎯 Grant Spot Admission</button>
        </form>
        <?php endif; ?>
        <div class="note-box"><strong>⚠ Rules:</strong> First-come-first-serve. Eligibility (stream & percentage) is verified automatically. Students with <strong>Rejected</strong> allotments are also eligible.</div>
    </div>
    <h2 class="section-title">✅ Spot Admissions Granted by Your College</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Student Name</th><th>Course</th><th>%</th><th>Category</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
                <?php if (empty($spot_done)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--gray);padding:28px;">No spot admissions granted yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($spot_done as $i => $row): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($row['student_name']) ?></strong></td>
                        <td><?= htmlspecialchars($row['course_name']) ?></td>
                        <td><?= $row['percentage'] ?>%</td>
                        <td><?= htmlspecialchars($row['category']) ?></td>
                        <td><?= date('d M Y', strtotime($row['allotment_date'])) ?></td>
                        <td><span class="badge badge-<?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <h2 class="section-title">🎓 Students Eligible for Spot Round</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>%</th><th>Stream</th><th>Category</th><th>Reason</th></tr></thead>
            <tbody>
                <?php if (empty($spot_students)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--gray);padding:28px;">No students eligible for spot round.</td></tr>
                <?php else: ?>
                    <?php foreach ($spot_students as $i => $stu): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($stu['name']) ?></strong></td>
                        <td><?= $stu['percentage'] ?>%</td>
                        <td><?= htmlspecialchars($stu['stream']) ?></td>
                        <td><?= htmlspecialchars($stu['category']) ?></td>
                        <td><span class="badge <?= $stu['allot_status']=='Rejected'?'badge-rejected':'badge-none' ?>"><?= $stu['allot_status']=='Rejected'?'Rejected Normal Allotment':'Not Allotted' ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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