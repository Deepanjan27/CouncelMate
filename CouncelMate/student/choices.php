<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

$app         = mysqli_query($conn, "SELECT * FROM application WHERE student_id=$student_id");
$application = mysqli_fetch_assoc($app);
if (!$application) {
    header("Location: apply.php");
    exit();
}

$is_locked = intval($application['is_locked'] ?? 0);

$res     = mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id");
$student = mysqli_fetch_assoc($res);

$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($is_locked == 1) {
        $error = "🔒 Applications are locked by administration. You cannot modify your preferences.";
    } else {
        $courses = $_POST['courses'] ?? [];
        if (empty($courses)) {
            $error = "❌ Please select at least one course.";
        } elseif (count($courses) > 5) {
            $error = "❌ You can select maximum 5 course preferences.";
        } else {
            mysqli_query($conn, "DELETE FROM choice WHERE student_id=$student_id");
            $pref = 1;
            foreach ($courses as $course_id) {
                $course_id = intval($course_id);
                mysqli_query($conn, "INSERT INTO choice (student_id, course_id, preference_no) VALUES ($student_id, $course_id, $pref)");
                $pref++;
            }
            $success = "✅ Your course preferences have been saved successfully!";
        }
    }
}

// FIX: escape stream before using in query
$stream     = mysqli_real_escape_string($conn, $student['stream']);
$percentage = floatval($student['percentage']);

$eligible_courses = mysqli_query($conn, "
    SELECT c.*, col.college_name
    FROM course c
    JOIN college col ON c.college_id = col.college_id
    WHERE c.eligibility_perc <= $percentage
    AND c.eligibility_stream = '$stream'
    ORDER BY col.college_name, c.course_name
");

$selected_query = mysqli_query($conn, "SELECT course_id, preference_no FROM choice WHERE student_id=$student_id ORDER BY preference_no");
$selected = [];
while ($row = mysqli_fetch_assoc($selected_query)) {
    $selected[$row['preference_no']] = $row['course_id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Course Preferences</title>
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
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .nav-link:hover { color: var(--gold); }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 800px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 40px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .info-bar { background: rgba(240,165,0,0.06); border: 1px solid rgba(240,165,0,0.2); border-radius: 12px; padding: 14px 20px; font-size: 13px; color: rgba(255,255,255,0.7); margin-bottom: 28px; display: flex; gap: 24px; flex-wrap: wrap; }
        .info-bar span strong { color: var(--gold); }
        .selected-section { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 24px; margin-bottom: 28px; }
        .selected-section h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 16px; }
        .selected-list { display: flex; flex-direction: column; gap: 10px; min-height: 48px; }
        .selected-item { display: flex; align-items: center; gap: 12px; background: rgba(240,165,0,0.08); border: 1px solid rgba(240,165,0,0.2); border-radius: 10px; padding: 12px 16px; }
        .pref-num { width: 28px; height: 28px; border-radius: 50%; background: var(--gold); color: var(--navy); font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .selected-item-name { flex: 1; font-size: 14px; font-weight: 500; }
        .selected-item-college { font-size: 12px; color: var(--gray); }
        .remove-btn { background: rgba(255,77,77,0.15); border: none; color: #ff6b6b; width: 26px; height: 26px; border-radius: 6px; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
        .remove-btn:hover { background: rgba(255,77,77,0.3); }
        .empty-hint { color: var(--gray); font-size: 13px; text-align: center; padding: 12px; }
        .courses-section { margin-bottom: 28px; }
        .courses-section h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 16px; }
        .no-courses { background: rgba(255,77,77,0.06); border: 1px solid rgba(255,77,77,0.2); border-radius: 12px; padding: 24px; text-align: center; color: #ff6b6b; font-size: 14px; }
        .college-group { margin-bottom: 20px; }
        .college-name { font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--gray); margin-bottom: 10px; padding-left: 4px; }
        .course-item { display: flex; align-items: center; justify-content: space-between; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 16px 20px; margin-bottom: 8px; transition: all 0.2s; }
        .course-item:hover { border-color: rgba(240,165,0,0.3); background: rgba(255,255,255,0.06); }
        .course-item.selected-course { border-color: rgba(240,165,0,0.4); background: rgba(240,165,0,0.06); }
        .course-info h4 { font-size: 15px; font-weight: 600; margin-bottom: 4px; }
        .course-meta { display: flex; gap: 16px; flex-wrap: wrap; }
        .course-meta span { font-size: 12px; color: var(--gray); }
        .course-meta span strong { color: rgba(255,255,255,0.7); }
        .add-btn { padding: 8px 18px; background: var(--gold); color: var(--navy); border: none; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s; white-space: nowrap; }
        .add-btn:hover { background: var(--gold-light); }
        .added-tag { font-size: 12px; color: var(--success); font-weight: 600; padding: 8px 16px; }
        .btn-save { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-save:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: 0 12px 30px rgba(240,165,0,0.25); }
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
        <a href="dashboard.php" class="nav-link">← Dashboard</a>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<div class="container">
    <h1 class="page-title">Course <span>Preferences</span></h1>
    <p class="page-sub">Select up to 5 courses in order of your preference</p>

    <?php if ($is_locked == 1): ?>
        <div class="msg" style="background:rgba(255,152,0,0.12); border:1px solid rgba(255,152,0,0.3); color:#ff9800;">
            🔒 <strong>Applications Locked:</strong> Applications are currently locked by the administrator. Course preferences cannot be modified.
        </div>
    <?php endif; ?>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <div class="info-bar">
        <span>Stream: <strong><?= htmlspecialchars($student['stream']) ?></strong></span>
        <span>Percentage: <strong><?= htmlspecialchars($student['percentage']) ?>%</strong></span>
        <span>Category: <strong><?= htmlspecialchars($student['category']) ?></strong></span>
        <span>Max Choices: <strong>5</strong></span>
        <span>Status: <strong><?= $is_locked == 1 ? '🔒 Locked' : '🔓 Open' ?></strong></span>
    </div>
    <form method="POST" action="" id="choiceForm">
        <div class="selected-section">
            <h3>🎯 Your Selected Preferences</h3>
            <div class="selected-list" id="selectedList">
                <?php if (empty($selected)): ?>
                    <div class="empty-hint" id="emptyHint">No courses selected yet. Add courses from the list below.</div>
                <?php else: ?>
                    <?php foreach ($selected as $pref_no => $cid):
                        $c = mysqli_fetch_assoc(mysqli_query($conn, "SELECT c.*, col.college_name FROM course c JOIN college col ON c.college_id=col.college_id WHERE c.course_id=".intval($cid)));
                    ?>
                    <div class="selected-item" id="sel_<?= $cid ?>">
                        <div class="pref-num"><?= $pref_no ?></div>
                        <div>
                            <div class="selected-item-name"><?= htmlspecialchars($c['course_name'] ?? '') ?></div>
                            <div class="selected-item-college"><?= htmlspecialchars($c['college_name'] ?? '') ?></div>
                        </div>
                        <input type="hidden" name="courses[]" value="<?= $cid ?>">
                        <?php if ($is_locked == 0): ?>
                            <button type="button" class="remove-btn" onclick="removeCourse(<?= $cid ?>)">✕</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="courses-section">
            <h3>📚 Available Courses <span style="color:var(--gray);font-size:14px;font-weight:400;">(Eligible for you)</span></h3>
            <?php
            $courses_arr = [];
            while ($course = mysqli_fetch_assoc($eligible_courses)) $courses_arr[] = $course;
            if (empty($courses_arr)): ?>
                <div class="no-courses">⚠ No eligible courses found matching your stream and percentage.<br><small style="margin-top:8px;display:block;">Contact admin if you think this is an error.</small></div>
            <?php else:
                $grouped = [];
                foreach ($courses_arr as $c) $grouped[$c['college_name']][] = $c;
                foreach ($grouped as $cname => $courses): ?>
                <div class="college-group">
                    <div class="college-name">🏫 <?= htmlspecialchars($cname) ?></div>
                    <?php foreach ($courses as $course):
                        $is_sel = in_array($course['course_id'], $selected);
                    ?>
                    <div class="course-item <?= $is_sel ? 'selected-course' : '' ?>" id="item_<?= $course['course_id'] ?>"
                         data-id="<?= $course['course_id'] ?>"
                         data-name="<?= htmlspecialchars($course['course_name'], ENT_QUOTES) ?>"
                         data-college="<?= htmlspecialchars($cname, ENT_QUOTES) ?>">
                        <div class="course-info">
                            <h4><?= htmlspecialchars($course['course_name']) ?></h4>
                            <div class="course-meta">
                                <span>Seats: <strong><?= $course['total_seats'] ?></strong></span>
                                <span>Min %: <strong><?= $course['eligibility_perc'] ?>%</strong></span>
                                <span>Stream: <strong><?= htmlspecialchars($course['eligibility_stream']) ?></strong></span>
                            </div>
                        </div>
                        <?php if ($is_sel): ?>
                            <span class="added-tag">✓ Added</span>
                        <?php elseif ($is_locked == 0): ?>
                            <button type="button" class="add-btn" id="btn_<?= $course['course_id'] ?>"
                                onclick="addCourse(<?= $course['course_id'] ?>)">+ Add</button>
                        <?php else: ?>
                            <span style="color:var(--gray);font-size:12px;">Locked</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <?php if ($is_locked == 0): ?>
            <button type="submit" class="btn-save">💾 Save My Preferences</button>
        <?php else: ?>
            <button type="button" class="btn-save" style="opacity:0.4;cursor:not-allowed;" disabled>🔒 Preferences Locked</button>
        <?php endif; ?>
    </form>
</div>
<script>
let selectedCount = <?= count($selected) ?>;
const maxChoices = 5;
const isLocked = <?= $is_locked ?>;

function updateNumbers() {
    document.querySelectorAll('#selectedList .selected-item').forEach((item, i) => {
        item.querySelector('.pref-num').textContent = i + 1;
    });
    selectedCount = document.querySelectorAll('#selectedList .selected-item').length;
    const hint = document.getElementById('emptyHint');
    if (hint) hint.style.display = selectedCount > 0 ? 'none' : 'block';
}

function addCourse(id) {
    if (isLocked) return;
    if (selectedCount >= maxChoices) { alert('Maximum 5 preferences allowed!'); return; }
    const item = document.getElementById('item_' + id);
    if (!item) return;
    const name = item.getAttribute('data-name');
    const college = item.getAttribute('data-college');

    const list = document.getElementById('selectedList');
    const hint = document.getElementById('emptyHint');
    if (hint) hint.style.display = 'none';

    const div = document.createElement('div');
    div.className = 'selected-item'; div.id = 'sel_' + id;
    div.innerHTML = `
        <div class="pref-num">${selectedCount+1}</div>
        <div>
            <div class="selected-item-name">${escapeHtml(name)}</div>
            <div class="selected-item-college">${escapeHtml(college)}</div>
        </div>
        <input type="hidden" name="courses[]" value="${id}">
        <button type="button" class="remove-btn" onclick="removeCourse(${id})">✕</button>
    `;
    list.appendChild(div);
    selectedCount++;

    item.classList.add('selected-course');
    const btn = document.getElementById('btn_' + id);
    if (btn) btn.outerHTML = `<span class="added-tag">✓ Added</span>`;
}

function removeCourse(id) {
    if (isLocked) return;
    const sel = document.getElementById('sel_' + id);
    if (sel) sel.remove();
    updateNumbers();
    const item = document.getElementById('item_' + id);
    if (item) {
        item.classList.remove('selected-course');
        const tag = item.querySelector('.added-tag');
        if (tag) {
            tag.outerHTML = `<button type="button" class="add-btn" id="btn_${id}" onclick="addCourse(${id})">+ Add</button>`;
        }
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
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