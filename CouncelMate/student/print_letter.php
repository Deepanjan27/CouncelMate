<?php
session_start();
include '../db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// FIX: Alias college phone/email explicitly to avoid column name collision with student table
$res = mysqli_query($conn, "
    SELECT s.name, s.dob, s.email AS student_email, s.phone AS student_phone,
           s.stream, s.percentage, s.category,
           al.allotment_id, al.allotment_type, al.allotment_date,
           al.status, al.category_allocated,
           c.course_name, c.eligibility_stream,
           col.college_name, col.address AS college_address,
           col.phone AS college_phone, col.email AS college_email
    FROM student s
    JOIN allotment al ON s.student_id = al.student_id
    JOIN course c ON al.course_id = c.course_id
    JOIN college col ON c.college_id = col.college_id
    WHERE s.student_id = $student_id
");

$data = mysqli_fetch_assoc($res);

if (!$data || $data['status'] != 'Accepted') {
    echo "<script>alert('Allotment letter is only available after accepting your seat.'); window.location='result.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Allotment Letter – <?= htmlspecialchars($data['name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f0f0f0; font-family: 'DM Sans', sans-serif; }
        .print-controls { background: #0a1628; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; }
        .print-controls span { color: #f8f9ff; font-size: 14px; }
        .btn-print { padding: 10px 28px; background: #f0a500; color: #0a1628; font-weight: 700; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn-back-link { color: rgba(255,255,255,0.6); text-decoration: none; font-size: 14px; }
        .btn-back-link:hover { color: #f0a500; }
        .letter { max-width: 800px; margin: 30px auto 60px; background: white; padding: 60px; box-shadow: 0 4px 30px rgba(0,0,0,0.15); }
        .letter-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; padding-bottom: 24px; border-bottom: 3px solid #0a1628; }
        .letter-logo { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 900; color: #0a1628; }
        .letter-logo span { color: #f0a500; }
        .letter-header-right { text-align: right; font-size: 13px; color: #666; }
        .letter-header-right strong { display: block; font-size: 15px; color: #0a1628; margin-bottom: 4px; }
        .letter-title { text-align: center; margin-bottom: 32px; }
        .letter-title h2 { font-family: 'Playfair Display', serif; font-size: 22px; color: #0a1628; margin-bottom: 6px; }
        .letter-title p { font-size: 13px; color: #888; }
        .allot-banner { background: #0a1628; color: white; padding: 16px 24px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; flex-wrap: wrap; gap: 12px; }
        .allot-banner .label { font-size: 12px; opacity: 0.6; text-transform: uppercase; letter-spacing: 1px; }
        .allot-banner .value { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 900; color: #f0a500; }
        .allot-banner .type { background: rgba(240,165,0,0.2); color: #f0a500; padding: 4px 12px; border-radius: 100px; font-size: 12px; font-weight: 700; border: 1px solid rgba(240,165,0,0.4); }
        .section-title { font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px; color: #888; margin-bottom: 14px; font-weight: 600; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0; margin-bottom: 28px; border: 1px solid #e0e0e0; border-radius: 10px; overflow: hidden; }
        .detail-item { padding: 14px 18px; border-bottom: 1px solid #e8e8e8; }
        .detail-item:nth-child(odd) { border-right: 1px solid #e8e8e8; }
        .detail-item:nth-last-child(-n+2) { border-bottom: none; }
        .detail-item label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #999; display: block; margin-bottom: 4px; }
        .detail-item span { font-size: 15px; font-weight: 600; color: #0a1628; }
        .college-box { background: #f8f9ff; border: 1px solid #dde; border-radius: 10px; padding: 20px 24px; margin-bottom: 28px; }
        .college-box h4 { font-family: 'Playfair Display', serif; font-size: 16px; color: #0a1628; margin-bottom: 12px; }
        .college-info-row { display: flex; gap: 32px; flex-wrap: wrap; }
        .ci { font-size: 13px; color: #555; }
        .ci strong { display: block; font-size: 12px; color: #999; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 2px; }
        .instructions { background: #fff8e1; border: 1px solid #ffe082; border-radius: 10px; padding: 20px 24px; margin-bottom: 32px; }
        .instructions h4 { font-size: 14px; font-weight: 700; color: #e65100; margin-bottom: 10px; }
        .instructions ol { padding-left: 18px; }
        .instructions li { font-size: 13px; color: #555; margin-bottom: 6px; line-height: 1.5; }
        .letter-footer { display: flex; justify-content: space-between; align-items: flex-end; padding-top: 32px; border-top: 1px solid #e0e0e0; flex-wrap: wrap; gap: 20px; }
        .signature-box { text-align: center; }
        .signature-line { width: 160px; border-bottom: 1px solid #333; margin-bottom: 6px; height: 40px; }
        .signature-box p { font-size: 12px; color: #666; }
        .watermark { font-family: 'Playfair Display', serif; font-size: 11px; color: #aaa; text-align: center; margin-top: 24px; }
        @media print { .print-controls { display: none !important; } body { background: white; } .letter { margin: 0; box-shadow: none; } }
    </style>
</head>
<body>
<div class="print-controls">
    <a href="result.php" class="btn-back-link">← Back to Result</a>
    <span>🖨️ Allotment Letter — <?= htmlspecialchars($data['name']) ?></span>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
</div>
<div class="letter">
    <div class="letter-header">
        <div class="letter-logo">Counsel<span>Mate</span></div>
        <div class="letter-header-right">
            <strong>Allotment Letter</strong>
            Date: <?= date('d M Y') ?><br>
            Ref: CM-<?= str_pad($data['allotment_id'], 5, '0', STR_PAD_LEFT) ?>
        </div>
    </div>
    <div class="letter-title">
        <h2>Seat Allotment Confirmation Letter</h2>
        <p>This letter confirms the seat allotment for the academic year <?= date('Y') . '-' . (date('Y')+1) ?></p>
    </div>
    <div class="allot-banner">
        <div>
            <div class="label">Allotment ID</div>
            <div class="value">CM-<?= str_pad($data['allotment_id'], 5, '0', STR_PAD_LEFT) ?></div>
        </div>
        <div>
            <div class="label">Course Allotted</div>
            <div class="value" style="font-size:16px;"><?= htmlspecialchars($data['course_name']) ?></div>
        </div>
        <span class="type"><?= htmlspecialchars($data['allotment_type']) ?> Round</span>
    </div>
    <div class="section-title">Student Details</div>
    <div class="details-grid">
        <div class="detail-item"><label>Full Name</label><span><?= htmlspecialchars($data['name']) ?></span></div>
        <div class="detail-item"><label>Date of Birth</label><span><?= date('d M Y', strtotime($data['dob'])) ?></span></div>
        <div class="detail-item"><label>Email</label><span><?= htmlspecialchars($data['student_email']) ?></span></div>
        <div class="detail-item"><label>Phone</label><span><?= htmlspecialchars($data['student_phone']) ?></span></div>
        <div class="detail-item"><label>Stream</label><span><?= htmlspecialchars($data['stream']) ?></span></div>
        <div class="detail-item"><label>Percentage</label><span><?= htmlspecialchars($data['percentage']) ?>%</span></div>
        <div class="detail-item"><label>Category</label><span><?= htmlspecialchars($data['category']) ?></span></div>
        <div class="detail-item"><label>Category Allocated Under</label><span><?= htmlspecialchars($data['category_allocated']) ?></span></div>
    </div>
    <div class="section-title">Allotted College</div>
    <div class="college-box">
        <h4>🏫 <?= htmlspecialchars($data['college_name']) ?></h4>
        <div class="college-info-row">
            <div class="ci"><strong>Course</strong><?= htmlspecialchars($data['course_name']) ?></div>
            <div class="ci"><strong>Phone</strong><?= htmlspecialchars($data['college_phone']) ?></div>
            <div class="ci"><strong>Email</strong><?= htmlspecialchars($data['college_email']) ?></div>
            <div class="ci"><strong>Address</strong><?= htmlspecialchars($data['college_address']) ?></div>
        </div>
    </div>
    <div class="instructions">
        <h4>⚠️ Important Instructions</h4>
        <ol>
            <li>Report to the college within <strong>7 days</strong> of receiving this letter.</li>
            <li>Carry original documents: 10th &amp; 12th marksheets, ID proof, category certificate (if applicable).</li>
            <li>This letter is valid only for the current academic year.</li>
            <li>Seat once accepted cannot be transferred to another student.</li>
            <li>Contact the college directly for fee payment and further admission procedures.</li>
        </ol>
    </div>
    <div class="letter-footer">
        <div class="signature-box">
            <div class="signature-line"></div>
            <p>Student Signature</p>
            <p style="margin-top:4px; color:#999;"><?= htmlspecialchars($data['name']) ?></p>
        </div>
        <div style="text-align:center;">
            <div style="font-size:12px; color:#999;">Allotment Date</div>
            <div style="font-size:15px; font-weight:700; color:#0a1628; margin-top:4px;"><?= date('d M Y', strtotime($data['allotment_date'])) ?></div>
        </div>
        <div class="signature-box">
            <div class="signature-line"></div>
            <p>Authorised Signature</p>
            <p style="margin-top:4px; color:#999;">CounselMate Admin</p>
        </div>
    </div>
    <div class="watermark">This is a computer-generated letter issued by CounselMate — College Counselling System. No physical signature required.</div>
</div>
</body>
</html>