<?php
session_start();
include '../db_connect.php';
if (!isset($_SESSION['college_id'])) { header("Location: login.php"); exit(); }
$college_id = $_SESSION['college_id'];
$success = ""; $error = "";

// DELETE course
if (isset($_GET['delete'])) {
    $cid = intval($_GET['delete']);
    $allot_check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM allotment WHERE course_id=$cid"));
    if ($allot_check['c'] > 0) {
        $error = "❌ Cannot delete course — students have already been allotted to this course.";
    } else {
        mysqli_query($conn, "DELETE FROM choice WHERE course_id=$cid");
        mysqli_query($conn, "DELETE FROM course WHERE course_id=$cid AND college_id=$college_id");
        $success = "✅ Course deleted successfully.";
    }
}

// EDIT course - load data
$edit_course = null;
if (isset($_GET['edit'])) {
    $cid = intval($_GET['edit']);
    $edit_course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$cid AND college_id=$college_id"));
}

// SAVE edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_edit'])) {
    $cid                = intval($_POST['course_id'] ?? 0);
    $course_name        = trim($_POST['course_name'] ?? '');
    $total_seats        = intval($_POST['total_seats'] ?? 0);
    $general_seats      = max(0, intval($_POST['general_seats'] ?? 0));
    $obc_seats          = max(0, intval($_POST['obc_seats'] ?? 0));
    $sc_seats           = max(0, intval($_POST['sc_seats'] ?? 0));
    $st_seats           = max(0, intval($_POST['st_seats'] ?? 0));
    $spot_seats         = max(0, intval($_POST['spot_seats'] ?? 0));
    $eligibility_perc   = floatval($_POST['eligibility_perc'] ?? 0);
    $eligibility_stream = trim($_POST['eligibility_stream'] ?? '');

    if (empty($course_name) || empty($eligibility_stream)) {
        $error = "❌ Please fill in all required fields.";
        $edit_course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$cid AND college_id=$college_id"));
    } elseif ($total_seats <= 0) {
        $error = "❌ Total seats must be greater than 0.";
        $edit_course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$cid AND college_id=$college_id"));
    } elseif ($general_seats + $obc_seats + $sc_seats + $st_seats > $total_seats) {
        $error = "❌ Sum of category seats cannot exceed total seats.";
        $edit_course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$cid AND college_id=$college_id"));
    } elseif ($eligibility_perc < 0 || $eligibility_perc > 100) {
        $error = "❌ Minimum percentage must be between 0 and 100%.";
        $edit_course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$cid AND college_id=$college_id"));
    } else {
        $upd = mysqli_prepare($conn, "UPDATE course SET course_name=?, total_seats=?, general_seats=?, obc_seats=?, sc_seats=?, st_seats=?, spot_seats=?, eligibility_perc=?, eligibility_stream=? WHERE course_id=? AND college_id=?");
        mysqli_stmt_bind_param($upd, "siiiiiidsii", $course_name, $total_seats, $general_seats, $obc_seats, $sc_seats, $st_seats, $spot_seats, $eligibility_perc, $eligibility_stream, $cid, $college_id);
        if (mysqli_stmt_execute($upd)) {
            $success = "✅ Course updated successfully!";
            $edit_course = null;
        } else {
            $error = "❌ Something went wrong.";
            $edit_course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE course_id=$cid AND college_id=$college_id"));
        }
    }
}

$courses_res = mysqli_query($conn, "SELECT * FROM course WHERE college_id=$college_id ORDER BY course_name");
$courses = [];
while ($row = mysqli_fetch_assoc($courses_res)) $courses[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Edit Courses</title>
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
        .nav-link:hover { color: var(--gold); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 900px; margin: 0 auto; padding: 40px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 14px; margin-bottom: 32px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .edit-card { background: rgba(255,255,255,0.05); border: 1px solid rgba(240,165,0,0.3); border-radius: 16px; padding: 28px; margin-bottom: 32px; }
        .edit-card h3 { font-family: 'Playfair Display', serif; font-size: 18px; color: var(--gold); margin-bottom: 20px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 12px; font-weight: 500; color: rgba(255,255,255,0.6); margin-bottom: 6px; }
        input, select { width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none; transition: all 0.2s; }
        input:focus, select:focus { border-color: var(--gold); }
        select option { background: var(--navy); }
        .btn-save { padding: 12px 28px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; border: none; border-radius: 8px; cursor: pointer; transition: all 0.2s; }
        .btn-save:hover { background: var(--gold-light); }
        .btn-cancel { padding: 12px 20px; background: rgba(255,255,255,0.07); color: var(--white); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; text-decoration: none; font-size: 14px; margin-left: 10px; }
        .table-wrap { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        thead { background: rgba(255,255,255,0.05); }
        th { padding: 13px 16px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); text-align: left; font-weight: 600; }
        td { padding: 13px 16px; font-size: 14px; border-top: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        tr:hover td { background: rgba(255,255,255,0.02); }
        .seat-pill { display: inline-block; padding: 2px 8px; background: rgba(240,165,0,0.1); color: var(--gold); border-radius: 100px; font-size: 12px; font-weight: 700; }
        .btn-edit { padding: 6px 14px; background: rgba(240,165,0,0.1); border: 1px solid rgba(240,165,0,0.3); color: var(--gold); border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; }
        .btn-delete { padding: 6px 14px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.25); color: #ff6b6b; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; margin-left: 6px; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 700px) { nav { padding: 16px 20px; } .form-row, .form-row-3 { grid-template-columns: 1fr; } }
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
    <h1 class="page-title">Edit / Delete <span>Courses</span></h1>
    <p class="page-sub">Modify seat distribution or remove courses from counselling</p>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <?php if ($edit_course): ?>
    <div class="edit-card">
        <h3>✏️ Editing: <?= htmlspecialchars($edit_course['course_name']) ?></h3>
        <form method="POST">
            <input type="hidden" name="course_id" value="<?= $edit_course['course_id'] ?>">
            <div class="form-row">
                <div class="form-group"><label>Course Name</label><input type="text" name="course_name" value="<?= htmlspecialchars($edit_course['course_name']) ?>" required></div>
                <div class="form-group"><label>Total Seats</label><input type="number" name="total_seats" value="<?= $edit_course['total_seats'] ?>" required></div>
            </div>
            <div class="form-row-3">
                <div class="form-group"><label>General</label><input type="number" name="general_seats" value="<?= $edit_course['general_seats'] ?>"></div>
                <div class="form-group"><label>OBC</label><input type="number" name="obc_seats" value="<?= $edit_course['obc_seats'] ?>"></div>
                <div class="form-group"><label>SC</label><input type="number" name="sc_seats" value="<?= $edit_course['sc_seats'] ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>ST</label><input type="number" name="st_seats" value="<?= $edit_course['st_seats'] ?>"></div>
                <div class="form-group"><label>Spot</label><input type="number" name="spot_seats" value="<?= $edit_course['spot_seats'] ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Eligibility Stream</label>
                    <select name="eligibility_stream">
                        <option <?= $edit_course['eligibility_stream']=='Science'?'selected':'' ?> value="Science">Science</option>
                        <option <?= $edit_course['eligibility_stream']=='Commerce'?'selected':'' ?> value="Commerce">Commerce</option>
                        <option <?= $edit_course['eligibility_stream']=='Arts'?'selected':'' ?> value="Arts">Arts</option>
                    </select>
                </div>
                <div class="form-group"><label>Min Percentage (%)</label><input type="number" name="eligibility_perc" value="<?= $edit_course['eligibility_perc'] ?>" step="0.01"></div>
            </div>
            <button type="submit" name="save_edit" class="btn-save">💾 Save Changes</button>
            <a href="edit_course.php" class="btn-cancel">Cancel</a>
        </form>
    </div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Stream</th><th>Min %</th><th>Total</th><th>Gen</th><th>OBC</th><th>SC</th><th>ST</th><th>Spot</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($courses)): ?>
                    <tr><td colspan="10" style="text-align:center;color:var(--gray);padding:32px;">No courses added yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['course_name']) ?></strong></td>
                        <td><?= htmlspecialchars($c['eligibility_stream']) ?></td>
                        <td><?= $c['eligibility_perc'] ?>%</td>
                        <td><span class="seat-pill"><?= $c['total_seats'] ?></span></td>
                        <td><?= $c['general_seats'] ?></td>
                        <td><?= $c['obc_seats'] ?></td>
                        <td><?= $c['sc_seats'] ?></td>
                        <td><?= $c['st_seats'] ?></td>
                        <td><?= $c['spot_seats'] ?></td>
                        <td>
                            <a href="?edit=<?= $c['course_id'] ?>" class="btn-edit">✏️ Edit</a>
                            <a href="?delete=<?= $c['course_id'] ?>" class="btn-delete" onclick="return confirm('Delete this course?')">🗑 Delete</a>
                        </td>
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