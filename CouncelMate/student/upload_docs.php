<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id   = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];

$success = "";
$error   = "";

// Document labels & rules
$doc_config = [
    'marksheet_10'         => ['label' => '10th Marksheet',         'icon' => '📄', 'required' => true,  'hint' => 'Upload your Class 10 mark sheet (PDF or image)'],
    'marksheet_12'         => ['label' => '12th Marksheet',         'icon' => '📄', 'required' => true,  'hint' => 'Upload your Class 12 / HSC mark sheet (PDF or image)'],
    'id_proof'             => ['label' => 'ID Proof',               'icon' => '🪪', 'required' => true,  'hint' => 'Aadhaar card, Voter ID, or Passport (PDF or image)'],
    'category_certificate' => ['label' => 'Category Certificate',   'icon' => '📋', 'required' => false, 'hint' => 'Required for OBC / SC / ST students only. General students may skip.'],
];

$allowed_ext   = ['jpg', 'jpeg', 'png', 'pdf'];
$allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
$max_size      = 2 * 1024 * 1024; // 2 MB
$upload_dir    = '../uploads/docs/';

// Handle upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['doc_type'])) {
    $doc_type = $_POST['doc_type'];

    if (!array_key_exists($doc_type, $doc_config)) {
        $error = "❌ Invalid document type.";
    } elseif (empty($_FILES['doc_file']['name'])) {
        $error = "❌ Please select a file to upload.";
    } else {
        $file      = $_FILES['doc_file'];
        $orig_name = basename($file['name']);
        $ext       = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $mime      = mime_content_type($file['tmp_name']);

        if (!in_array($ext, $allowed_ext)) {
            $error = "❌ Only JPG, PNG, and PDF files are allowed.";
        } elseif (!in_array($mime, $allowed_types)) {
            $error = "❌ File type not allowed. Please upload a real image or PDF.";
        } elseif ($file['size'] > $max_size) {
            $error = "❌ File size must be under 2MB. Your file is " . round($file['size']/1024/1024, 1) . "MB.";
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "❌ Upload error. Please try again.";
        } else {
            // Delete old file if re-uploading
            $del_stmt = mysqli_prepare($conn, "SELECT file_name FROM student_documents WHERE student_id = ? AND doc_type = ?");
            mysqli_stmt_bind_param($del_stmt, "is", $student_id, $doc_type);
            mysqli_stmt_execute($del_stmt);
            $existing_res = mysqli_stmt_get_result($del_stmt);
            $existing = mysqli_fetch_assoc($existing_res);
            mysqli_stmt_close($del_stmt);

            if ($existing && !empty($existing['file_name']) && file_exists($upload_dir . $existing['file_name'])) {
                @unlink($upload_dir . $existing['file_name']);
            }

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Save new file with safe name
            $new_name = 'doc_' . $student_id . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $doc_type) . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_name)) {
                $ins_stmt = mysqli_prepare($conn, "
                    INSERT INTO student_documents (student_id, doc_type, file_name, original_name, verified_status)
                    VALUES (?, ?, ?, ?, 'Pending')
                    ON DUPLICATE KEY UPDATE
                        file_name = VALUES(file_name),
                        original_name = VALUES(original_name),
                        verified_status = 'Pending',
                        admin_remark = NULL,
                        upload_date = NOW(),
                        verified_on = NULL
                ");
                mysqli_stmt_bind_param($ins_stmt, "isss", $student_id, $doc_type, $new_name, $orig_name);
                mysqli_stmt_execute($ins_stmt);
                mysqli_stmt_close($ins_stmt);
                $success = "✅ " . $doc_config[$doc_type]['label'] . " uploaded successfully!";
            } else {
                $error = "❌ Failed to save file. Please check that the uploads/docs/ folder exists and is writable.";
            }
        }
    }
}

// Get student info
$student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM student WHERE student_id=$student_id"));

// Get existing docs
$docs_res = mysqli_query($conn, "SELECT * FROM student_documents WHERE student_id=$student_id");
$uploaded = [];
while ($row = mysqli_fetch_assoc($docs_res)) {
    $uploaded[$row['doc_type']] = $row;
}

// Count stats
$required_types   = array_keys(array_filter($doc_config, fn($d) => $d['required']));
$required_done    = count(array_filter($required_types, fn($t) => isset($uploaded[$t])));
$required_verified = count(array_filter($required_types, fn($t) => isset($uploaded[$t]) && $uploaded[$t]['verified_status'] == 'Verified'));
$all_required_uploaded = ($required_done == count($required_types));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CounselMate – Upload Documents</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --navy: #0a1628; --gold: #f0a500; --gold-light: #ffd166; --white: #f8f9ff; --gray: #8892a4; --success: #00c853; --danger: #ff4d4d; --warning: #ff9800; }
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
        .container { position: relative; z-index: 5; max-width: 760px; margin: 0 auto; padding: 48px 24px 80px; animation: fadeUp 0.7s ease both; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 900; margin-bottom: 8px; }
        .page-title span { color: var(--gold); }
        .page-sub { color: var(--gray); font-size: 15px; margin-bottom: 36px; }
        .msg { padding: 14px 18px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
        .msg.success { background: rgba(0,200,83,0.1); border: 1px solid rgba(0,200,83,0.3); color: var(--success); }
        .msg.error   { background: rgba(255,77,77,0.1); border: 1px solid rgba(255,77,77,0.3); color: #ff6b6b; }

        /* Progress summary */
        .summary-bar {
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px; padding: 24px 28px; margin-bottom: 32px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
        }
        .summary-left h3 { font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 4px; }
        .summary-left p { font-size: 13px; color: var(--gray); }
        .summary-stats { display: flex; gap: 24px; }
        .stat-pill { text-align: center; }
        .stat-pill .num { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 900; }
        .stat-pill .lbl { font-size: 11px; color: var(--gray); text-transform: uppercase; letter-spacing: 1px; margin-top: 2px; }
        .num.gold { color: var(--gold); }
        .num.green { color: var(--success); }
        .progress-track { height: 6px; background: rgba(255,255,255,0.08); border-radius: 100px; overflow: hidden; margin-top: 16px; }
        .progress-fill-bar { height: 100%; border-radius: 100px; background: linear-gradient(90deg, #f0a500, #ffd166); transition: width 1.2s cubic-bezier(0.4,0,0.2,1); }

        /* All-done banner */
        .all-done-banner {
            background: rgba(0,200,83,0.08); border: 1px solid rgba(0,200,83,0.25);
            border-radius: 12px; padding: 16px 20px; margin-bottom: 28px;
            display: flex; align-items: center; gap: 14px; font-size: 14px; color: var(--success);
        }
        .all-done-banner .icon { font-size: 28px; flex-shrink: 0; }

        /* Doc cards grid */
        .docs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .doc-card {
            background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px; overflow: hidden; transition: all 0.3s;
        }
        .doc-card:hover { border-color: rgba(240,165,0,0.25); }
        .doc-card.verified  { border-color: rgba(0,200,83,0.35); }
        .doc-card.rejected  { border-color: rgba(255,77,77,0.35); }
        .doc-card.pending   { border-color: rgba(255,152,0,0.25); }

        .doc-header { padding: 18px 20px 14px; display: flex; justify-content: space-between; align-items: flex-start; }
        .doc-header-left { display: flex; align-items: center; gap: 10px; }
        .doc-icon { font-size: 22px; }
        .doc-title { font-size: 15px; font-weight: 600; }
        .doc-hint  { font-size: 12px; color: var(--gray); margin-top: 3px; line-height: 1.4; }
        .doc-optional { font-size: 10px; color: var(--gray); background: rgba(255,255,255,0.07); padding: 2px 8px; border-radius: 100px; margin-top: 4px; display: inline-block; }
        .status-badge { padding: 4px 10px; border-radius: 100px; font-size: 11px; font-weight: 600; white-space: nowrap; flex-shrink: 0; }
        .badge-verified { background: rgba(0,200,83,0.15); color: var(--success); border: 1px solid rgba(0,200,83,0.3); }
        .badge-pending  { background: rgba(255,152,0,0.12); color: var(--warning); border: 1px solid rgba(255,152,0,0.3); }
        .badge-rejected { background: rgba(255,77,77,0.12); color: #ff6b6b; border: 1px solid rgba(255,77,77,0.3); }
        .badge-none     { background: rgba(255,255,255,0.06); color: var(--gray); border: 1px solid rgba(255,255,255,0.1); }

        /* Uploaded file info */
        .doc-file-info {
            margin: 0 20px 14px; padding: 12px 14px;
            background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);
            border-radius: 10px; display: flex; align-items: center; gap: 10px;
        }
        .doc-file-info .file-icon { font-size: 20px; flex-shrink: 0; }
        .doc-file-info .file-name { font-size: 12px; color: rgba(255,255,255,0.7); word-break: break-all; flex: 1; }
        .doc-file-info .file-date { font-size: 11px; color: var(--gray); white-space: nowrap; }
        .doc-view-btn {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 11px; color: var(--gold); text-decoration: none;
            padding: 4px 10px; border: 1px solid rgba(240,165,0,0.3);
            border-radius: 6px; transition: all 0.2s; white-space: nowrap;
        }
        .doc-view-btn:hover { background: rgba(240,165,0,0.1); }

        /* Remark box */
        .doc-remark {
            margin: 0 20px 14px; padding: 10px 14px;
            background: rgba(255,77,77,0.06); border: 1px solid rgba(255,77,77,0.2);
            border-radius: 8px; font-size: 12px; color: #ff9999; line-height: 1.5;
        }
        .doc-remark strong { color: #ff6b6b; }

        /* Upload area */
        .doc-upload { padding: 0 20px 20px; }
        .upload-zone {
            border: 2px dashed rgba(255,255,255,0.12); border-radius: 12px;
            padding: 20px; text-align: center; cursor: pointer;
            transition: all 0.2s; position: relative; overflow: hidden;
        }
        .upload-zone:hover { border-color: rgba(240,165,0,0.4); background: rgba(240,165,0,0.03); }
        .upload-zone.dragover { border-color: var(--gold); background: rgba(240,165,0,0.06); }
        .upload-zone input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .upload-icon-text { font-size: 24px; margin-bottom: 6px; }
        .upload-text { font-size: 12px; color: var(--gray); line-height: 1.5; }
        .upload-text strong { color: rgba(255,255,255,0.7); }
        .file-preview { font-size: 12px; color: var(--gold); margin-top: 8px; font-weight: 600; display: none; }
        .btn-upload {
            width: 100%; margin-top: 10px; padding: 11px;
            background: var(--gold); color: var(--navy);
            font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700;
            border: none; border-radius: 9px; cursor: pointer; transition: all 0.2s;
        }
        .btn-upload:hover { background: var(--gold-light); }
        .btn-reupload {
            width: 100%; padding: 10px;
            background: rgba(255,255,255,0.05); color: rgba(255,255,255,0.6);
            font-family: 'DM Sans', sans-serif; font-size: 13px;
            border: 1px solid rgba(255,255,255,0.1); border-radius: 9px;
            cursor: pointer; transition: all 0.2s; margin-top: 8px;
        }
        .btn-reupload:hover { background: rgba(255,255,255,0.08); color: var(--white); }
        .reupload-area { display: none; margin-top: 10px; }

        /* Tips */
        .tips-box {
            margin-top: 32px; background: rgba(240,165,0,0.05);
            border: 1px solid rgba(240,165,0,0.15); border-radius: 14px; padding: 20px 24px;
        }
        .tips-box h4 { font-size: 14px; font-weight: 600; color: var(--gold); margin-bottom: 12px; }
        .tips-list { list-style: none; }
        .tips-list li { font-size: 13px; color: rgba(255,255,255,0.6); padding: 4px 0; padding-left: 18px; position: relative; line-height: 1.5; }
        .tips-list li::before { content: '✓'; position: absolute; left: 0; color: var(--gold); font-weight: 700; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 680px) { .docs-grid { grid-template-columns: 1fr; } nav { padding: 16px 20px; } .summary-bar { flex-direction: column; } }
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
    <h1 class="page-title">Upload <span>Documents</span></h1>
    <p class="page-sub">Upload your academic documents for verification. Required before submitting your application.</p>

    <?php if ($success) echo "<div class='msg success'>$success</div>"; ?>
    <?php if ($error)   echo "<div class='msg error'>$error</div>"; ?>

    <!-- Summary bar -->
    <div class="summary-bar">
        <div class="summary-left">
            <h3>Document Status — <?= htmlspecialchars($student_name) ?></h3>
            <p><?= $required_done ?> of <?= count($required_types) ?> required documents uploaded &nbsp;·&nbsp; <?= $required_verified ?> verified</p>
            <div class="progress-track" style="width:260px;">
                <div class="progress-fill-bar" style="width:<?= count($required_types) > 0 ? round($required_done/count($required_types)*100) : 0 ?>%"></div>
            </div>
        </div>
        <div class="summary-stats">
            <div class="stat-pill"><div class="num gold"><?= $required_done ?></div><div class="lbl">Uploaded</div></div>
            <div class="stat-pill"><div class="num green"><?= $required_verified ?></div><div class="lbl">Verified</div></div>
            <div class="stat-pill"><div class="num" style="color:var(--gray)"><?= count($doc_config) - count($uploaded) ?></div><div class="lbl">Pending</div></div>
        </div>
    </div>

    <?php if ($all_required_uploaded): ?>
    <div class="all-done-banner">
        <span class="icon">🎉</span>
        <div><strong>All required documents uploaded!</strong> The admin will verify them shortly. You'll be able to apply once verification is complete.</div>
    </div>
    <?php endif; ?>

    <!-- Doc cards -->
    <div class="docs-grid">
    <?php foreach ($doc_config as $type => $cfg):
        $doc = $uploaded[$type] ?? null;
        $status = $doc ? $doc['verified_status'] : null;
        $card_class = $status ? strtolower($status) : '';
        $badge_class = match($status) { 'Verified' => 'badge-verified', 'Rejected' => 'badge-rejected', 'Pending' => 'badge-pending', default => 'badge-none' };
        $badge_text  = match($status) { 'Verified' => '✓ Verified', 'Rejected' => '✗ Rejected', 'Pending' => '⏳ Pending', default => 'Not Uploaded' };
        $card_id = 'card_' . $type;
    ?>
    <div class="doc-card <?= $card_class ?>" id="<?= $card_id ?>">
        <div class="doc-header">
            <div class="doc-header-left">
                <span class="doc-icon"><?= $cfg['icon'] ?></span>
                <div>
                    <div class="doc-title"><?= $cfg['label'] ?></div>
                    <div class="doc-hint"><?= $cfg['hint'] ?></div>
                    <?php if (!$cfg['required']): ?>
                        <span class="doc-optional">Optional</span>
                    <?php endif; ?>
                </div>
            </div>
            <span class="status-badge <?= $badge_class ?>"><?= $badge_text ?></span>
        </div>

        <?php if ($doc): ?>
        <div class="doc-file-info">
            <span class="file-icon"><?= str_ends_with($doc['file_name'], '.pdf') ? '📕' : '🖼️' ?></span>
            <div class="file-name"><?= htmlspecialchars($doc['original_name']) ?></div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
                <div class="file-date"><?= date('d M Y', strtotime($doc['upload_date'])) ?></div>
                <a href="../uploads/docs/<?= htmlspecialchars($doc['file_name']) ?>" target="_blank" class="doc-view-btn">👁 View</a>
            </div>
        </div>
        <?php if ($doc['verified_status'] == 'Rejected' && !empty($doc['admin_remark'])): ?>
        <div class="doc-remark"><strong>⚠ Admin Remark:</strong> <?= htmlspecialchars($doc['admin_remark']) ?></div>
        <?php endif; ?>
        <?php endif; ?>

        <div class="doc-upload">
            <?php if (!$doc || $doc['verified_status'] == 'Rejected'): ?>
            <!-- First upload or re-upload after rejection -->
            <form method="POST" enctype="multipart/form-data" class="upload-form">
                <input type="hidden" name="doc_type" value="<?= $type ?>">
                <div class="upload-zone" id="zone_<?= $type ?>">
                    <input type="file" name="doc_file" accept=".jpg,.jpeg,.png,.pdf"
                           onchange="previewFile(this, '<?= $type ?>')">
                    <div class="upload-icon-text">📎</div>
                    <div class="upload-text">
                        <strong>Click to browse</strong> or drag &amp; drop<br>
                        JPG, PNG or PDF — max 2MB
                    </div>
                    <div class="file-preview" id="preview_<?= $type ?>"></div>
                </div>
                <button type="submit" class="btn-upload">
                    <?= $doc ? '🔄 Re-upload Document' : '⬆ Upload Document' ?>
                </button>
            </form>
            <?php elseif ($doc['verified_status'] == 'Pending'): ?>
            <!-- Can replace while pending -->
            <button class="btn-reupload" onclick="toggleReupload('<?= $type ?>')">🔄 Replace Document</button>
            <div class="reupload-area" id="reupload_<?= $type ?>">
                <form method="POST" enctype="multipart/form-data" class="upload-form">
                    <input type="hidden" name="doc_type" value="<?= $type ?>">
                    <div class="upload-zone" id="zone_<?= $type ?>">
                        <input type="file" name="doc_file" accept=".jpg,.jpeg,.png,.pdf"
                               onchange="previewFile(this, '<?= $type ?>')">
                        <div class="upload-icon-text">📎</div>
                        <div class="upload-text"><strong>Click to browse</strong> or drag &amp; drop<br>JPG, PNG or PDF — max 2MB</div>
                        <div class="file-preview" id="preview_<?= $type ?>"></div>
                    </div>
                    <button type="submit" class="btn-upload">🔄 Replace Document</button>
                </form>
            </div>
            <?php else: ?>
            <!-- Verified — locked, no re-upload -->
            <div style="padding:12px; text-align:center; font-size:13px; color:var(--success);">
                ✅ Document verified. No changes allowed.
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

    <div class="tips-box">
        <h4>📌 Upload Guidelines</h4>
        <ul class="tips-list">
            <li>Accepted formats: JPG, PNG, PDF — maximum 2MB per file</li>
            <li>Make sure documents are clearly visible and not blurry</li>
            <li>Scanned copies or clear photographs are both acceptable</li>
            <li>Category certificate is required only for OBC / SC / ST students</li>
            <li>Once a document is verified by admin, you cannot re-upload it</li>
            <li>Rejected documents must be re-uploaded with correct files</li>
        </ul>
    </div>
</div>

<script>
function previewFile(input, type) {
    const preview = document.getElementById('preview_' + type);
    if (input.files && input.files[0]) {
        preview.textContent = '📎 ' + input.files[0].name;
        preview.style.display = 'block';
    }
}
function toggleReupload(type) {
    const area = document.getElementById('reupload_' + type);
    area.style.display = area.style.display === 'block' ? 'none' : 'block';
}
// Drag and drop
document.querySelectorAll('.upload-zone').forEach(zone => {
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.classList.remove('dragover');
        const input = zone.querySelector('input[type="file"]');
        if (input && e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            input.dispatchEvent(new Event('change'));
        }
    });
});
function toggleNav() {
    document.getElementById('navLinks')?.classList.toggle('open');
    document.getElementById('hamburger')?.classList.toggle('open');
}
</script>
<script src="../ui.js"></script>
</body>
</html>