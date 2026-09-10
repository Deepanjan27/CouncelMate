<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error   = "";

// Upload notice
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title       = trim(mysqli_real_escape_string($conn, $_POST['title']));
    $description = trim(mysqli_real_escape_string($conn, $_POST['description']));
    $visible_to  = mysqli_real_escape_string($conn, $_POST['visible_to']);
    $file_name   = "";

    if (empty($title)) {
        $error = "❌ Please enter a notice title.";
    } else {
        if (!empty($_FILES['pdf_file']['name'])) {
            $original = $_FILES['pdf_file']['name'];
            $ext      = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                $error = "❌ Only PDF files are allowed.";
            } elseif ($_FILES['pdf_file']['size'] > 5 * 1024 * 1024) {
                $error = "❌ File size must be less than 5MB.";
            } else {
                $upload_dir = '../uploads/notices/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $file_name   = 'notice_admin_' . time() . '.pdf';
                $upload_path = $upload_dir . $file_name;
                if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $upload_path)) {
                    $error     = "❌ Failed to upload file. Check folder permissions.";
                    $file_name = "";
                }
            }
        }

        if (empty($error)) {
            $sql = "INSERT INTO notice (title, description, file_name, uploaded_by, uploaded_by_id, visible_to)
                    VALUES ('$title', '$description', '$file_name', 'admin', 0, '$visible_to')";
            if (mysqli_query($conn, $sql)) {
                $success = "✅ Notice posted successfully!";
            } else {
                $error = "❌ Something went wrong.";
            }
        }
    }
}

// Delete notice
if (isset($_GET['delete'])) {
    $del_id   = intval($_GET['delete']);
    $get_file = mysqli_fetch_assoc(mysqli_query($conn, "SELECT file_name FROM notice WHERE notice_id=$del_id"));
    if ($get_file) {
        if (!empty($get_file['file_name']) && file_exists('../uploads/notices/' . $get_file['file_name'])) {
            @unlink('../uploads/notices/' . $get_file['file_name']);
        }
        mysqli_query($conn, "DELETE FROM notice WHERE notice_id=$del_id");
        $success = "✅ Notice deleted successfully.";
    }
}

// Get all notices
$notices_res = mysqli_query($conn, "
    SELECT n.*,
        CASE
            WHEN n.uploaded_by = 'admin' THEN 'Admin'
            ELSE (SELECT college_name FROM college WHERE college_id = n.uploaded_by_id)
        END as sender_name
    FROM notice n
    ORDER BY n.upload_date DESC
");
$notices = [];
while ($row = mysqli_fetch_assoc($notices_res)) $notices[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Admin Notices</title>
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
        .admin-badge { background: rgba(240,165,0,0.15); border: 1px solid rgba(240,165,0,0.3); color: var(--gold); padding: 6px 14px; border-radius: 100px; font-size: 12px; font-weight: 600; }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 900px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 36px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: #00c853; }
        .msg.error { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }
        .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 36px; margin-bottom: 40px; }
        .form-card h3 { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 24px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.7); margin-bottom: 8px; }
        input[type="text"], select, textarea { width: 100%; padding: 13px 16px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 15px; transition: all 0.2s; outline: none; }
        input[type="text"]:focus, select:focus, textarea:focus { border-color: var(--gold); background: rgba(240,165,0,0.05); }
        select option { background: var(--navy); }
        textarea { resize: vertical; min-height: 90px; }
        .file-upload-area { border: 2px dashed rgba(255,255,255,0.15); border-radius: 12px; padding: 28px; text-align: center; cursor: pointer; transition: all 0.2s; position: relative; }
        .file-upload-area:hover { border-color: rgba(240,165,0,0.4); background: rgba(240,165,0,0.03); }
        .file-upload-area input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; }
        .upload-icon { font-size: 30px; margin-bottom: 8px; }
        .upload-text { font-size: 13px; color: var(--gray); }
        .upload-text strong { color: var(--gold); }
        .btn-submit { width: 100%; padding: 16px; background: var(--gold); color: var(--navy); font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; border: none; border-radius: 10px; cursor: pointer; margin-top: 8px; transition: all 0.2s; }
        .btn-submit:hover { background: var(--gold-light); transform: translateY(-2px); }
        .section-title { font-family: 'Playfair Display', serif; font-size: 22px; margin-bottom: 20px; }
        .table-wrap { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        thead { background: rgba(255,255,255,0.05); }
        th { padding: 14px 16px; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); text-align: left; font-weight: 600; }
        td { padding: 14px 16px; font-size: 14px; border-top: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
        tr:hover td { background: rgba(255,255,255,0.02); }
        .badge { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }
        .badge-admin { background: rgba(240,165,0,0.15); color: var(--gold); border: 1px solid rgba(240,165,0,0.25); }
        .badge-college { background: rgba(100,181,246,0.15); color: #64b5f6; border: 1px solid rgba(100,181,246,0.25); }
        .badge-students { background: rgba(0,200,83,0.12); color: var(--success); }
        .badge-colleges { background: rgba(100,181,246,0.12); color: #64b5f6; }
        .badge-all { background: rgba(240,165,0,0.12); color: var(--gold); }
        .btn-pdf-sm { display: inline-flex; align-items: center; gap: 4px; padding: 5px 12px; background: rgba(240,165,0,0.1); border: 1px solid rgba(240,165,0,0.25); color: var(--gold); border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; }
        .btn-delete { display: inline-flex; align-items: center; padding: 5px 12px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.25); color: #ff6b6b; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; margin-left: 6px; }
        .btn-delete:hover { background: rgba(255,77,77,0.2); }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 700px) { nav { padding: 16px 20px; } .form-card { padding: 24px 16px; } .form-row { grid-template-columns: 1fr; } }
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
    <h1 class="page-title">📢 Manage <span>Notices</span></h1>
    <p class="page-sub">Post notices for colleges and students, and manage all existing notices</p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>

    <div class="form-card">
        <h3>➕ Post New Notice</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Notice Title *</label>
                <input type="text" name="title" placeholder="e.g. Counselling Schedule Announced" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Enter notice details..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Visible To</label>
                    <select name="visible_to">
                        <option value="all">Everyone (Students + Colleges)</option>
                        <option value="students">Students Only</option>
                        <option value="colleges">Colleges Only</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Attach PDF (Optional)</label>
                    <div class="file-upload-area">
                        <input type="file" name="pdf_file" accept=".pdf" onchange="showFileName(this)">
                        <div class="upload-icon">📄</div>
                        <div class="upload-text" id="uploadText">Click to upload <strong>PDF</strong><br><small>Max 5MB</small></div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn-submit">📢 Post Notice</button>
        </form>
    </div>

    <h2 class="section-title">📋 All Notices (<?= count($notices) ?>)</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Title</th><th>Posted By</th><th>Visible To</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($notices)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--gray);padding:32px;">No notices posted yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($notices as $i => $notice): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($notice['title']) ?></strong>
                            <?php if (!empty($notice['description'])): ?>
                                <div style="font-size:12px;color:var(--gray);margin-top:3px;"><?= htmlspecialchars(substr($notice['description'], 0, 60)) . (strlen($notice['description']) > 60 ? '...' : '') ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $notice['uploaded_by'] == 'admin' ? 'badge-admin' : 'badge-college' ?>"><?= $notice['uploaded_by'] == 'admin' ? '⚙️ Admin' : '🏫 ' . htmlspecialchars($notice['sender_name']) ?></span></td>
                        <td><span class="badge badge-<?= $notice['visible_to'] ?>"><?= $notice['visible_to'] == 'all' ? '👥 Everyone' : ($notice['visible_to'] == 'students' ? '🎓 Students' : '🏫 Colleges') ?></span></td>
                        <td style="font-size:13px;"><?= date('d M Y', strtotime($notice['upload_date'])) ?></td>
                        <td>
                            <?php if (!empty($notice['file_name'])): ?>
                                <a href="../uploads/notices/<?= htmlspecialchars($notice['file_name']) ?>" target="_blank" class="btn-pdf-sm">📄 PDF</a>
                            <?php endif; ?>
                            <?php if ($notice['uploaded_by'] == 'admin'): ?>
                                <a href="?delete=<?= $notice['notice_id'] ?>" class="btn-delete" onclick="return confirm('Delete this notice?')">🗑</a>
                            <?php endif; ?>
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
    const el = document.getElementById('navLinks');
    const btn = document.getElementById('hamburger');
    if(el) el.classList.toggle('open');
    if(btn) btn.classList.toggle('open');
}
function showFileName(input) {
    const text = document.getElementById('uploadText');
    if (input.files && input.files[0]) {
        text.innerHTML = '✅ <strong>' + input.files[0].name + '</strong>';
    }
}
</script>
<script src="../ui.js"></script>
</body>
</html>