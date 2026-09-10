<?php
session_start();
include '../db_connect.php';
if (!isset($_SESSION['college_id'])) { header("Location: login.php"); exit(); }
$college_id   = $_SESSION['college_id'];
$college_name = $_SESSION['college_name'];
$success = ""; $error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title       = trim(mysqli_real_escape_string($conn, $_POST['title']));
    $description = trim(mysqli_real_escape_string($conn, $_POST['description']));
    $visible_to  = mysqli_real_escape_string($conn, $_POST['visible_to']);
    $file_name   = "";

    if (empty($title)) {
        $error = "❌ Please enter a notice title.";
    } else {
        if (!empty($_FILES['pdf_file']['name'])) {
            $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                $error = "❌ Only PDF files are allowed.";
            } elseif ($_FILES['pdf_file']['size'] > 5 * 1024 * 1024) {
                $error = "❌ File size must be less than 5MB.";
            } else {
                $upload_dir = '../uploads/notices/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $file_name = 'notice_' . time() . '_' . $college_id . '.pdf';
                if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $upload_dir . $file_name)) {
                    $error = "❌ Failed to upload file. Check folder permissions.";
                    $file_name = "";
                }
            }
        }
        if (empty($error)) {
            $stmt = mysqli_prepare($conn, "INSERT INTO notice (title, description, file_name, uploaded_by, uploaded_by_id, visible_to) VALUES (?, ?, ?, 'college', ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssis", $title, $description, $file_name, $college_id, $visible_to);
            if (mysqli_stmt_execute($stmt)) {
                $success = "✅ Notice posted successfully!";
            } else {
                $error = "❌ Something went wrong. Please try again.";
            }
        }
    }
}

$my_notices_res = mysqli_query($conn, "SELECT * FROM notice WHERE uploaded_by='college' AND uploaded_by_id=$college_id ORDER BY upload_date DESC");
$my_notices = [];
while ($row = mysqli_fetch_assoc($my_notices_res)) $my_notices[] = $row;

$admin_notices_res = mysqli_query($conn, "SELECT * FROM notice WHERE uploaded_by='admin' AND (visible_to='colleges' OR visible_to='all') ORDER BY upload_date DESC");
$admin_notices = [];
while ($row = mysqli_fetch_assoc($admin_notices_res)) $admin_notices[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Post Notice</title>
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
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 36px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 36px; margin-bottom: 40px; }
        .form-card h3 { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 24px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; }
        input[type="text"], select, textarea { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; transition: all 0.2s; outline: none; }
        input[type="text"]:focus, select:focus, textarea:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        select option { background: var(--navy); }
        textarea { resize: vertical; min-height: 100px; }
        .file-upload-area { border: 2px dashed rgba(255,255,255,0.15); border-radius: 12px; padding: 32px; text-align: center; cursor: pointer; transition: all 0.2s; position: relative; }
        .file-upload-area:hover { border-color: rgba(240,165,0,0.4); background: rgba(240,165,0,0.03); }
        .file-upload-area input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; }
        .upload-icon { font-size: 36px; margin-bottom: 10px; }
        .upload-text { font-size: 14px; color: var(--gray); }
        .upload-text strong { color: var(--gold); }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; margin-top: 8px; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); }
        .section-title { font-family: 'Playfair Display', serif; font-size: 22px; margin-bottom: 20px; }
        .notice-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 22px; margin-bottom: 14px; transition: all 0.2s; }
        .notice-card:hover { border-color: rgba(240,165,0,0.25); }
        .notice-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; gap: 12px; }
        .notice-title { font-size: 16px; font-weight: 600; }
        .visible-badge { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .vis-students { background: rgba(0,200,83,0.12); color: var(--success); border: 1px solid rgba(0,200,83,0.25); }
        .vis-all { background: rgba(240,165,0,0.12); color: var(--gold); border: 1px solid rgba(240,165,0,0.25); }
        .notice-desc { font-size: 13px; color: var(--gray); margin-bottom: 12px; line-height: 1.6; }
        .notice-footer { display: flex; justify-content: space-between; align-items: center; }
        .notice-date { font-size: 12px; color: var(--gray); }
        .btn-pdf { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: rgba(240,165,0,0.1); border: 1px solid rgba(240,165,0,0.3); color: var(--gold); border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration: none; }
        .empty-state { text-align: center; padding: 40px; color: var(--gray); background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.08); border-radius: 14px; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } .form-card { padding: 24px 16px; } }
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
    <h1 class="page-title">📢 Post <span>Notice</span></h1>
    <p class="page-sub">Upload notices and announcements for students</p>
    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>
    <div class="form-card">
        <h3>➕ Create New Notice</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group"><label>Notice Title *</label><input type="text" name="title" placeholder="e.g. Important: Document Submission Deadline" required></div>
            <div class="form-group"><label>Description</label><textarea name="description" placeholder="Write notice details here..."></textarea></div>
            <div class="form-group">
                <label>Visible To</label>
                <select name="visible_to">
                    <option value="students">Students Only</option>
                    <option value="all">Everyone</option>
                </select>
            </div>
            <div class="form-group">
                <label>Attach PDF (Optional)</label>
                <div class="file-upload-area">
                    <input type="file" name="pdf_file" accept=".pdf" onchange="showFileName(this)">
                    <div class="upload-icon">📄</div>
                    <div class="upload-text" id="uploadText">Click to upload or drag & drop<br><strong>PDF files only — Max 5MB</strong></div>
                </div>
            </div>
            <button type="submit" class="btn-submit">📢 Post Notice</button>
        </form>
    </div>
    <h2 class="section-title">📣 Notices from Admin</h2>
    <?php if (empty($admin_notices)): ?>
        <div class="empty-state" style="margin-bottom:32px;"><p>No notices from admin yet.</p></div>
    <?php else: ?>
        <?php foreach ($admin_notices as $notice): ?>
        <div class="notice-card" style="border-color:rgba(240,165,0,0.2);">
            <div class="notice-top">
                <div class="notice-title"><?= htmlspecialchars($notice['title']) ?></div>
                <span class="visible-badge vis-all">⚙️ Admin</span>
            </div>
            <?php if (!empty($notice['description'])): ?>
                <div class="notice-desc"><?= nl2br(htmlspecialchars($notice['description'])) ?></div>
            <?php endif; ?>
            <div class="notice-footer">
                <div class="notice-date">📅 <?= date('d M Y, h:i A', strtotime($notice['upload_date'])) ?></div>
                <?php if (!empty($notice['file_name'])): ?>
                    <a href="../uploads/notices/<?= htmlspecialchars($notice['file_name']) ?>" target="_blank" class="btn-pdf">📄 View PDF</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <h2 class="section-title" style="margin-top:40px;">📋 My Posted Notices</h2>
    <?php if (empty($my_notices)): ?>
        <div class="empty-state"><p>You haven't posted any notices yet.</p></div>
    <?php else: ?>
        <?php foreach ($my_notices as $notice): ?>
        <div class="notice-card">
            <div class="notice-top">
                <div class="notice-title"><?= htmlspecialchars($notice['title']) ?></div>
                <span class="visible-badge <?= $notice['visible_to']=='all'?'vis-all':'vis-students' ?>">
                    <?= $notice['visible_to']=='all'?'👥 Everyone':'🎓 Students' ?>
                </span>
            </div>
            <?php if (!empty($notice['description'])): ?>
                <div class="notice-desc"><?= nl2br(htmlspecialchars($notice['description'])) ?></div>
            <?php endif; ?>
            <div class="notice-footer">
                <div class="notice-date">📅 <?= date('d M Y, h:i A', strtotime($notice['upload_date'])) ?></div>
                <?php if (!empty($notice['file_name'])): ?>
                    <a href="../uploads/notices/<?= htmlspecialchars($notice['file_name']) ?>" target="_blank" class="btn-pdf">📄 View PDF</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<script>
function showFileName(input) {
    const text = document.getElementById('uploadText');
    if (input.files && input.files[0]) text.innerHTML = '✅ <strong>' + input.files[0].name + '</strong> selected';
}
function toggleNav() {
    document.getElementById('navLinks').classList.toggle('open');
    document.getElementById('hamburger').classList.toggle('open');
}
</script>
<script src="../ui.js"></script>
</body>
</html>