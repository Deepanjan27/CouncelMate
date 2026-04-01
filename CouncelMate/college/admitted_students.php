<?php
session_start();
include '../db_connect.php';
if (!isset($_SESSION['college_id'])) { header("Location: login.php"); exit(); }
$college_id   = $_SESSION['college_id'];
$college_name = $_SESSION['college_name'];

$res = mysqli_query($conn, "
    SELECT s.name, s.email, s.phone, s.percentage, s.stream, s.category,
           al.allotment_type, al.status, al.allotment_date, al.category_allocated,
           c.course_name
    FROM allotment al
    JOIN student s ON al.student_id = s.student_id
    JOIN course c ON al.course_id = c.course_id
    WHERE c.college_id = $college_id
    ORDER BY c.course_name, s.percentage DESC
");
$students = [];
while ($row = mysqli_fetch_assoc($res)) $students[] = $row;

$total    = count($students);
$accepted = count(array_filter($students, fn($s) => $s['status'] == 'Accepted'));
$pending  = count(array_filter($students, fn($s) => $s['status'] == 'Pending'));
$rejected = count(array_filter($students, fn($s) => $s['status'] == 'Rejected'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Admitted Students</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --warning: #ff9800; }
        body { background: var(--navy); color: var(--white); font-family: 'DM Sans', sans-serif; min-height: 100vh; }
        .bg-pattern { position: fixed; inset: 0; background: radial-gradient(ellipse 80% 60% at 70% 20%, rgba(26,58,107,0.6) 0%, transparent 60%); pointer-events: none; z-index: 0; }
        .grid-overlay { position: fixed; inset: 0; background-image: linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 60px 60px; pointer-events: none; z-index: 0; }
        nav { position: relative; z-index: 10; display: flex; justify-content: space-between; align-items: center; padding: 20px 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
        .logo { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 900; text-decoration: none; color: var(--white); }
        .logo span { color: var(--gold); }
        .nav-right { display: flex; gap: 16px; align-items: center; }
        .nav-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .btn-logout { padding: 8px 20px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; border-radius: 8px; text-decoration: none; font-size: 13px; }
        .container { position: relative; z-index: 5; max-width: 1100px; margin: 0 auto; padding: 40px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 14px; margin-bottom: 32px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 28px; }
        .stat-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 18px; }
        .stat-num { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; color: var(--gold); }
        .stat-label { font-size: 12px; color: var(--gray); margin-top: 3px; }
        .table-wrap { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        thead { background: rgba(255,255,255,0.05); }
        th { padding: 13px 16px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); text-align: left; }
        td { padding: 13px 16px; font-size: 14px; border-top: 1px solid rgba(255,255,255,0.05); }
        tr:hover td { background: rgba(255,255,255,0.02); }
        .badge { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }
        .badge-accepted { background: rgba(0,200,83,0.15); color: var(--success); }
        .badge-pending { background: rgba(255,152,0,0.15); color: var(--warning); }
        .badge-rejected { background: rgba(255,77,77,0.15); color: #ff6b6b; }
        .badge-spot { background: rgba(206,147,216,0.15); color: #ce93d8; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 768px) { nav { padding: 16px 20px; } .stats-grid { grid-template-columns: repeat(2,1fr); } }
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
    <h1 class="page-title">Admitted <span>Students</span></h1>
    <p class="page-sub">All students allotted to <?= htmlspecialchars($college_name) ?></p>
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-num"><?= $total ?></div><div class="stat-label">Total Allotted</div></div>
        <div class="stat-card"><div class="stat-num" style="color:var(--success)"><?= $accepted ?></div><div class="stat-label">Accepted</div></div>
        <div class="stat-card"><div class="stat-num" style="color:var(--warning)"><?= $pending ?></div><div class="stat-label">Pending</div></div>
        <div class="stat-card"><div class="stat-num" style="color:#ff6b6b"><?= $rejected ?></div><div class="stat-label">Rejected</div></div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>%</th><th>Stream</th><th>Category</th><th>Course</th><th>Round</th><th>Status</th></tr></thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="10" style="text-align:center;color:var(--gray);padding:40px;">No students allotted yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $i => $s): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['phone']) ?></td>
                        <td><?= $s['percentage'] ?>%</td>
                        <td><?= htmlspecialchars($s['stream']) ?></td>
                        <td><?= htmlspecialchars($s['category_allocated']) ?></td>
                        <td><?= htmlspecialchars($s['course_name']) ?></td>
                        <td><span class="badge <?= $s['allotment_type']=='Spot'?'badge-spot':'' ?>"><?= htmlspecialchars($s['allotment_type']) ?></span></td>
                        <td><span class="badge badge-<?= strtolower($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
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