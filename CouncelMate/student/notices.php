<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id   = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];

$notices_res = mysqli_query($conn, "
    SELECT n.*,
           CASE
               WHEN n.uploaded_by = 'admin' THEN 'Admin'
               WHEN n.uploaded_by = 'college' THEN (SELECT college_name FROM college WHERE college_id = n.uploaded_by_id)
           END as sender_name
    FROM notice n
    WHERE n.visible_to = 'students' OR n.visible_to = 'all'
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
    <title>CounselMate – Notices</title>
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
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 36px; gap: 16px; flex-wrap: wrap; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-top: 6px; }
        .notice-count { background: rgba(240,165,0,0.12); border: 1px solid rgba(240,165,0,0.25); color: var(--gold); padding: 8px 18px; border-radius: 100px; font-size: 13px; font-weight: 600; white-space: nowrap; margin-top: 8px; }
        .notice-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 28px; margin-bottom: 16px; transition: all 0.3s; }
        .notice-card:hover { border-color: rgba(240,165,0,0.3); background: rgba(255,255,255,0.06); transform: translateY(-2px); }
        .notice-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; gap: 16px; }
        .notice-title { font-family: 'Playfair Display', serif; font-size: 19px; font-weight: 700; line-height: 1.3; }
        .sender-badge { padding: 4px 12px; border-radius: 100px; font-size: 11px; font-weight: 600; white-space: nowrap; flex-shrink: 0; }
        .badge-admin { background: rgba(240,165,0,0.15); color: var(--gold); border: 1px solid rgba(240,165,0,0.3); }
        .badge-college { background: rgba(100,181,246,0.15); color: #64b5f6; border: 1px solid rgba(100,181,246,0.3); }
        .notice-desc { font-size: 14px; color: rgba(255,255,255,0.6); line-height: 1.7; margin-bottom: 16px; }
        .notice-footer { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .notice-meta { font-size: 12px; color: var(--gray); }
        .notice-meta span { margin-right: 16px; }
        .btn-pdf { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; background: rgba(240,165,0,0.1); border: 1px solid rgba(240,165,0,0.3); color: var(--gold); border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.2s; }
        .btn-pdf:hover { background: rgba(240,165,0,0.2); transform: translateY(-1px); }
        .empty-state { background: rgba(255,255,255,0.03); border: 1px dashed rgba(255,255,255,0.1); border-radius: 16px; padding: 60px; text-align: center; }
        .empty-icon { font-size: 52px; margin-bottom: 16px; }
        .empty-state h3 { font-family: 'Playfair Display', serif; font-size: 20px; margin-bottom: 8px; }
        .empty-state p { color: var(--gray); font-size: 14px; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 600px) { nav { padding: 16px 20px; } .notice-top { flex-direction: column; } }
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
    <div class="page-header">
        <div>
            <h1 class="page-title">📢 Notice <span>Board</span></h1>
            <p class="page-sub">Important announcements from colleges and administration</p>
        </div>
        <div class="notice-count"><?= count($notices) ?> Notices</div>
    </div>
    <?php if (empty($notices)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <h3>No Notices Yet</h3>
            <p>There are no notices posted at the moment. Check back later!</p>
        </div>
    <?php else: ?>
        <?php foreach ($notices as $i => $notice): ?>
        <div class="notice-card">
            <div class="notice-top">
                <div class="notice-title"><?= htmlspecialchars($notice['title']) ?></div>
                <span class="sender-badge <?= $notice['uploaded_by'] == 'admin' ? 'badge-admin' : 'badge-college' ?>">
                    <?= $notice['uploaded_by'] == 'admin' ? '⚙️ Admin' : '🏫 ' . htmlspecialchars($notice['sender_name']) ?>
                </span>
            </div>
            <?php if (!empty($notice['description'])): ?>
                <div class="notice-desc"><?= nl2br(htmlspecialchars($notice['description'])) ?></div>
            <?php endif; ?>
            <div class="notice-footer">
                <div class="notice-meta">
                    <span>📅 <?= date('d M Y, h:i A', strtotime($notice['upload_date'])) ?></span>
                    <span>👤 <?= htmlspecialchars($notice['sender_name']) ?></span>
                </div>
                <?php if (!empty($notice['file_name'])): ?>
                    <a href="../uploads/notices/<?= htmlspecialchars($notice['file_name']) ?>" target="_blank" class="btn-pdf">📄 View PDF</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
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