<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error   = "";

$doc_labels = [
    'marksheet_10'         => '10th Marksheet',
    'marksheet_12'         => '12th Marksheet',
    'id_proof'             => 'ID Proof',
    'category_certificate' => 'Category Certificate',
];

// Handle verify / reject action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $doc_id = intval($_POST['doc_id']);
    $action = $_POST['action'];
    $remark = trim(mysqli_real_escape_string($conn, $_POST['remark'] ?? ''));

    if ($action == 'verify') {
        mysqli_query($conn, "UPDATE student_documents SET verified_status='Verified', admin_remark=NULL, verified_on=NOW() WHERE doc_id=$doc_id");
        $success = "✅ Document verified successfully.";
    } elseif ($action == 'reject') {
        if (empty($remark)) {
            $error = "❌ Please provide a reason for rejection.";
        } else {
            mysqli_query($conn, "UPDATE student_documents SET verified_status='Rejected', admin_remark='$remark', verified_on=NOW() WHERE doc_id=$doc_id");
            $success = "ℹ️ Document rejected. Student will be notified to re-upload.";
        }
    }
}

// Filter
$filter = $_GET['filter'] ?? 'all';
$search = trim(mysqli_real_escape_string($conn, $_GET['search'] ?? ''));

// Get all students with doc stats
$student_query = "
    SELECT s.student_id, s.name, s.email, s.category, s.stream, s.percentage,
           COUNT(sd.doc_id) as total_docs,
           SUM(CASE WHEN sd.verified_status='Verified' THEN 1 ELSE 0 END) as verified_docs,
           SUM(CASE WHEN sd.verified_status='Pending'  THEN 1 ELSE 0 END) as pending_docs,
           SUM(CASE WHEN sd.verified_status='Rejected' THEN 1 ELSE 0 END) as rejected_docs
    FROM student s
    LEFT JOIN student_documents sd ON s.student_id = sd.student_id
";
$where = [];
if ($search) $where[] = "(s.name LIKE '%$search%' OR s.email LIKE '%$search%')";
if ($filter == 'pending')  $where[] = "sd.verified_status = 'Pending'";
if ($filter == 'rejected') $where[] = "sd.verified_status = 'Rejected'";
if ($filter == 'verified') $where[] = "sd.verified_status = 'Verified'";
if ($filter == 'no_docs')  $where[] = "sd.doc_id IS NULL";
if ($where) $student_query .= " WHERE " . implode(' AND ', $where);
$student_query .= " GROUP BY s.student_id ORDER BY s.name ASC";

$students_res = mysqli_query($conn, $student_query);
$students = [];
while ($row = mysqli_fetch_assoc($students_res)) $students[] = $row;

// Overall stats
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN verified_status='Pending'  THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN verified_status='Verified' THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN verified_status='Rejected' THEN 1 ELSE 0 END) as rejected
    FROM student_documents
"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Verify Documents</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --danger: #ff4d4d; --warning: #ff9800; }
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
        .container { position: relative; z-index: 5; max-width: 1100px; margin: 0 auto; padding: 40px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 14px; margin-bottom: 32px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: var(--success); }
        .msg.error   { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }

        /* Stats */
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
        .stat-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 20px 22px; }
        .stat-card .icon { font-size: 22px; margin-bottom: 8px; }
        .stat-card .num  { font-family: 'Playfair Display', serif; font-size: 30px; font-weight: 900; }
        .stat-card .lbl  { font-size: 12px; color: var(--gray); margin-top: 3px; }
        .num-gold  { color: var(--gold); }
        .num-green { color: var(--success); }
        .num-red   { color: #ff6b6b; }
        .num-warn  { color: var(--warning); }

        /* Search + filter bar */
        .filter-bar { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; align-items: center; }
        .search-box { flex: 1; min-width: 220px; display: flex; align-items: center; gap: 0; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; overflow: hidden; }
        .search-box input { flex: 1; padding: 11px 16px; background: transparent; border: none; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 14px; outline: none; }
        .search-box button { padding: 11px 16px; background: var(--gold); border: none; color: var(--navy); cursor: pointer; font-weight: 700; font-size: 14px; }
        .filter-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
        .filter-tab { padding: 8px 16px; border-radius: 8px; font-size: 13px; text-decoration: none; border: 1px solid rgba(255,255,255,0.1); color: var(--gray); transition: all 0.2s; }
        .filter-tab:hover { border-color: rgba(240,165,0,0.3); color: var(--gold); }
        .filter-tab.active { background: rgba(240,165,0,0.12); border-color: rgba(240,165,0,0.35); color: var(--gold); font-weight: 600; }

        /* Student list */
        .student-list { display: flex; flex-direction: column; gap: 16px; }
        .student-item { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; overflow: hidden; transition: all 0.2s; }
        .student-item:hover { border-color: rgba(240,165,0,0.2); }
        .student-header {
            padding: 18px 24px; display: flex; justify-content: space-between;
            align-items: center; cursor: pointer; gap: 16px; flex-wrap: wrap;
        }
        .student-info { display: flex; align-items: center; gap: 14px; }
        .student-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), #ffd166);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Playfair Display', serif; font-size: 16px; font-weight: 900;
            color: var(--navy); flex-shrink: 0;
        }
        .student-name { font-size: 15px; font-weight: 600; margin-bottom: 2px; }
        .student-meta { font-size: 12px; color: var(--gray); }
        .student-doc-pills { display: flex; gap: 6px; flex-wrap: wrap; }
        .doc-pill { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }
        .pill-v { background: rgba(0,200,83,0.12); color: var(--success); border: 1px solid rgba(0,200,83,0.25); }
        .pill-p { background: rgba(255,152,0,0.12); color: var(--warning); border: 1px solid rgba(255,152,0,0.25); }
        .pill-r { background: rgba(255,77,77,0.12); color: #ff6b6b; border: 1px solid rgba(255,77,77,0.25); }
        .pill-n { background: rgba(255,255,255,0.06); color: var(--gray); border: 1px solid rgba(255,255,255,0.1); }
        .toggle-icon { font-size: 18px; color: var(--gray); transition: transform 0.3s; flex-shrink: 0; }
        .student-item.open .toggle-icon { transform: rotate(180deg); }

        /* Docs panel */
        .docs-panel { display: none; border-top: 1px solid rgba(255,255,255,0.07); padding: 20px 24px; }
        .student-item.open .docs-panel { display: block; }
        .docs-table { width: 100%; border-collapse: collapse; }
        .docs-table th { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--gray); padding: 8px 12px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .docs-table td { padding: 12px 12px; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.04); vertical-align: middle; }
        .docs-table tr:last-child td { border-bottom: none; }
        .doc-status-badge { padding: 3px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; }
        .view-link { color: var(--gold); text-decoration: none; font-size: 12px; padding: 4px 10px; border: 1px solid rgba(240,165,0,0.3); border-radius: 6px; }
        .view-link:hover { background: rgba(240,165,0,0.1); }
        .not-uploaded { color: var(--gray); font-style: italic; font-size: 12px; }

        /* Action inline forms */
        .action-cell { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
        .btn-verify { padding: 6px 14px; background: rgba(0,200,83,0.15); border: 1px solid rgba(0,200,83,0.35); color: var(--success); font-size: 12px; font-weight: 600; border-radius: 7px; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.2s; }
        .btn-verify:hover { background: rgba(0,200,83,0.25); }
        .btn-reject-tog { padding: 6px 14px; background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; font-size: 12px; font-weight: 600; border-radius: 7px; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.2s; }
        .btn-reject-tog:hover { background: rgba(255,77,77,0.2); }
        .reject-form { margin-top: 8px; display: none; }
        .reject-form.open { display: flex; gap: 8px; align-items: flex-start; flex-wrap: wrap; }
        .reject-form input { flex: 1; min-width: 180px; padding: 8px 12px; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,77,77,0.3); border-radius: 8px; color: var(--white); font-family: 'DM Sans', sans-serif; font-size: 13px; outline: none; }
        .reject-form input:focus { border-color: #ff6b6b; }
        .reject-form button { padding: 8px 16px; background: #ff4d4d; color: white; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; font-family: 'DM Sans', sans-serif; }
        .no-docs-row { padding: 20px; text-align: center; color: var(--gray); font-size: 13px; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 700px) { .stats-row { grid-template-columns: repeat(2, 1fr); } nav { padding: 16px 20px; } }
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
    <h1 class="page-title">Verify <span>Documents</span></h1>
    <p class="page-sub">Review and verify student-submitted documents before allotment</p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>

    <div class="stats-row">
        <div class="stat-card"><div class="icon">📁</div><div class="num num-gold"><?= $stats['total'] ?? 0 ?></div><div class="lbl">Total Submitted</div></div>
        <div class="stat-card"><div class="icon">⏳</div><div class="num num-warn"><?= $stats['pending'] ?? 0 ?></div><div class="lbl">Awaiting Review</div></div>
        <div class="stat-card"><div class="icon">✅</div><div class="num num-green"><?= $stats['verified'] ?? 0 ?></div><div class="lbl">Verified</div></div>
        <div class="stat-card"><div class="icon">❌</div><div class="num num-red"><?= $stats['rejected'] ?? 0 ?></div><div class="lbl">Rejected</div></div>
    </div>

    <div class="filter-bar">
        <form method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search student name or email..." value="<?= htmlspecialchars($search) ?>">
            <?php if ($filter != 'all'): ?><input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"><?php endif; ?>
            <button type="submit">🔍</button>
        </form>
        <div class="filter-tabs">
            <?php foreach(['all'=>'All Students','pending'=>'⏳ Pending','rejected'=>'❌ Rejected','verified'=>'✅ Verified','no_docs'=>'📭 No Docs'] as $k=>$v): ?>
            <a href="?filter=<?= $k ?><?= $search ? '&search='.urlencode($search) : '' ?>"
               class="filter-tab <?= $filter==$k ? 'active' : '' ?>"><?= $v ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="student-list">
    <?php if (empty($students)): ?>
        <div style="text-align:center; padding:48px; color:var(--gray); background:rgba(255,255,255,0.02); border:1px dashed rgba(255,255,255,0.08); border-radius:16px;">
            <div style="font-size:40px; margin-bottom:14px;">📭</div>
            <p>No students found for this filter.</p>
        </div>
    <?php else: ?>
    <?php foreach ($students as $stu):
        $initials = strtoupper(substr($stu['name'], 0, 1));
        // Get this student's docs
        $sdocs_res = mysqli_query($conn, "SELECT * FROM student_documents WHERE student_id={$stu['student_id']} ORDER BY doc_type");
        $sdocs = [];
        while ($dr = mysqli_fetch_assoc($sdocs_res)) $sdocs[$dr['doc_type']] = $dr;
    ?>
    <div class="student-item" id="stu_<?= $stu['student_id'] ?>">
        <div class="student-header" onclick="toggleStudent(<?= $stu['student_id'] ?>)">
            <div class="student-info">
                <div class="student-avatar"><?= $initials ?></div>
                <div>
                    <div class="student-name"><?= htmlspecialchars($stu['name']) ?></div>
                    <div class="student-meta"><?= htmlspecialchars($stu['email']) ?> &nbsp;·&nbsp; <?= htmlspecialchars($stu['stream']) ?> &nbsp;·&nbsp; <?= $stu['percentage'] ?>% &nbsp;·&nbsp; <?= htmlspecialchars($stu['category']) ?></div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:12px;">
                <div class="student-doc-pills">
                    <?php if ($stu['verified_docs'] > 0): ?><span class="doc-pill pill-v">✓ <?= $stu['verified_docs'] ?> Verified</span><?php endif; ?>
                    <?php if ($stu['pending_docs'] > 0):  ?><span class="doc-pill pill-p">⏳ <?= $stu['pending_docs'] ?> Pending</span><?php endif; ?>
                    <?php if ($stu['rejected_docs'] > 0): ?><span class="doc-pill pill-r">✗ <?= $stu['rejected_docs'] ?> Rejected</span><?php endif; ?>
                    <?php if ($stu['total_docs'] == 0):   ?><span class="doc-pill pill-n">No documents</span><?php endif; ?>
                </div>
                <span class="toggle-icon">▼</span>
            </div>
        </div>
        <div class="docs-panel">
            <?php if (empty($sdocs)): ?>
                <div class="no-docs-row">📭 This student hasn't uploaded any documents yet.</div>
            <?php else: ?>
            <table class="docs-table">
                <thead><tr><th>Document</th><th>File</th><th>Uploaded</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($doc_labels as $dtype => $dlabel):
                    $d = $sdocs[$dtype] ?? null;
                    $is_pdf = $d && str_ends_with($d['file_name'], '.pdf');
                ?>
                <tr>
                    <td style="font-weight:500;"><?= $dlabel ?></td>
                    <td>
                        <?php if ($d): ?>
                            <a href="../uploads/docs/<?= htmlspecialchars($d['file_name']) ?>" target="_blank" class="view-link">
                                <?= $is_pdf ? '📕' : '🖼️' ?> View
                            </a>
                        <?php else: ?>
                            <span class="not-uploaded">Not uploaded</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--gray); font-size:12px;"><?= $d ? date('d M Y', strtotime($d['upload_date'])) : '—' ?></td>
                    <td>
                        <?php if ($d):
                            $sc = match($d['verified_status']) { 'Verified'=>'badge-verified','Rejected'=>'badge-rejected','Pending'=>'badge-pending', default=>'' };
                            $badge_class_map = ['Verified'=>'badge-verified','Rejected'=>'badge-rejected','Pending'=>'badge-pending'];
                            $bc = $badge_class_map[$d['verified_status']] ?? '';
                        ?>
                            <span class="doc-status-badge <?= $bc ?>" style="
                                <?= $d['verified_status']=='Verified' ? 'background:rgba(0,200,83,0.15);color:#00c853;border:1px solid rgba(0,200,83,0.3);' : '' ?>
                                <?= $d['verified_status']=='Pending'  ? 'background:rgba(255,152,0,0.12);color:#ff9800;border:1px solid rgba(255,152,0,0.3);' : '' ?>
                                <?= $d['verified_status']=='Rejected' ? 'background:rgba(255,77,77,0.12);color:#ff6b6b;border:1px solid rgba(255,77,77,0.3);' : '' ?>
                            "><?= $d['verified_status'] ?></span>
                            <?php if ($d['admin_remark']): ?>
                                <div style="font-size:11px; color:var(--gray); margin-top:4px;">Remark: <?= htmlspecialchars($d['admin_remark']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:var(--gray); font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($d && $d['verified_status'] != 'Verified'): ?>
                        <div class="action-cell">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="doc_id" value="<?= $d['doc_id'] ?>">
                                <input type="hidden" name="action" value="verify">
                                <button type="submit" class="btn-verify" onclick="return confirm('Mark this document as verified?')">✓ Verify</button>
                            </form>
                            <button class="btn-reject-tog" onclick="toggleRejectForm('rf_<?= $d['doc_id'] ?>')">✗ Reject</button>
                        </div>
                        <div class="reject-form" id="rf_<?= $d['doc_id'] ?>">
                            <form method="POST" style="display:flex; gap:8px; flex-wrap:wrap; width:100%;">
                                <input type="hidden" name="doc_id" value="<?= $d['doc_id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <input type="text" name="remark" placeholder="Reason for rejection (required)..." required style="flex:1; min-width:180px;">
                                <button type="submit">Send Rejection</button>
                            </form>
                        </div>
                        <?php elseif ($d && $d['verified_status'] == 'Verified'): ?>
                            <span style="color:var(--success); font-size:12px;">✅ Verified on <?= date('d M Y', strtotime($d['verified_on'])) ?></span>
                        <?php else: ?>
                            <span style="color:var(--gray); font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    </div>
</div>

<script>
function toggleStudent(id) {
    const el = document.getElementById('stu_' + id);
    el.classList.toggle('open');
}
function toggleRejectForm(id) {
    const el = document.getElementById(id);
    el.classList.toggle('open');
}
function toggleNav() {
    document.getElementById('navLinks')?.classList.toggle('open');
    document.getElementById('hamburger')?.classList.toggle('open');
}
// Auto-open if there are pending docs
document.querySelectorAll('.pill-p').forEach(pill => {
    const item = pill.closest('.student-item');
    if (item) item.classList.add('open');
});
</script>
<script src="../ui.js"></script>
</body>
</html>