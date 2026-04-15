<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = (int) ($_GET['id'] ?? 0);
if (!$id) { header("Location: certificates.php"); exit(); }

// FETCH REQUEST + STUDENT INFO + GRADES
$stmt = $conn->prepare("
    SELECT cr.*, s.name AS student_name, s.course, s.email
    FROM certificate_requests cr
    JOIN students s ON cr.student_id = s.id
    WHERE cr.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();

if (!$req) { header("Location: certificates.php"); exit(); }

// FETCH GRADES for that student and semester
$stmt2 = $conn->prepare("
    SELECT * FROM grades 
    WHERE student_id = ? AND semester LIKE ?
    ORDER BY subject_code ASC
");
$semester_filter = '%' . $req['semester'] . '%';
$stmt2->bind_param("is", $req['student_id'], $semester_filter);
$stmt2->execute();
$grades = $stmt2->get_result();

$date_today = date('F d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate of Grades – <?= htmlspecialchars($req['student_name']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=EB+Garamond:wght@400;500&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'EB Garamond', serif;
            background: #e8e0d0;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px 20px;
            min-height: 100vh;
        }

        .print-btn {
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
        }

        .print-btn button, .print-btn a {
            padding: 10px 28px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-family: 'EB Garamond', serif;
        }

        .btn-print { background: #8B0000; color: white; }
        .btn-back  { background: #555; color: white; }

        .certificate {
            width: 850px;
            background: #fff;
            border: 12px solid #8B0000;
            padding: 0;
            box-shadow: 0 8px 40px rgba(0,0,0,0.2);
            position: relative;
        }

        .cert-inner {
            border: 3px solid #c8a96e;
            margin: 10px;
            padding: 40px 50px;
        }

        /* HEADER */
        .cert-header {
            display: flex;
            align-items: center;
            gap: 20px;
            border-bottom: 2px solid #8B0000;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }

        .cert-header img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
        }

        .cert-header-text { flex: 1; text-align: center; }
        .cert-header-text h1 {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            color: #8B0000;
            letter-spacing: 0.5px;
            line-height: 1.4;
        }
        .cert-header-text p {
            font-size: 12px;
            color: #666;
            margin-top: 3px;
        }

        /* TITLE */
        .cert-title {
            text-align: center;
            margin-bottom: 28px;
        }
        .cert-title h2 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            color: #8B0000;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .cert-title p {
            font-size: 13px;
            color: #888;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* STUDENT INFO */
        .student-info {
            background: #fdf7f0;
            border: 1px solid #e8d5b0;
            border-radius: 8px;
            padding: 16px 24px;
            margin-bottom: 28px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 30px;
        }

        .info-row { font-size: 14px; }
        .info-row span { color: #888; font-size: 12px; display: block; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; }
        .info-row strong { color: #1a1a1a; font-size: 15px; }

        /* GRADES TABLE */
        .grades-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            color: #8B0000;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            border-bottom: 1px solid #e0c9a6;
            padding-bottom: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            margin-bottom: 28px;
        }

        thead tr { background: #8B0000; color: white; }
        thead th { padding: 10px 14px; text-align: left; font-size: 12px; letter-spacing: 0.5px; font-weight: 600; }

        tbody tr { border-bottom: 1px solid #f0e8d8; }
        tbody tr:hover { background: #fdf7f0; }
        tbody td { padding: 10px 14px; color: #333; }

        .no-grades {
            text-align: center;
            padding: 24px;
            color: #aaa;
            font-style: italic;
            font-size: 14px;
        }

        /* FOOTER */
        .cert-footer {
            border-top: 1px solid #e0c9a6;
            padding-top: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .signature-block { text-align: center; }
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 40px auto 6px;
        }
        .signature-block p { font-size: 13px; color: #555; }
        .signature-block strong { font-size: 14px; color: #1a1a1a; display: block; }

        .cert-date {
            font-size: 13px;
            color: #888;
            text-align: right;
        }

        /* WATERMARK */
        .watermark {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            font-family: 'Playfair Display', serif;
            font-size: 90px;
            color: rgba(139,0,0,0.04);
            font-weight: 700;
            pointer-events: none;
            white-space: nowrap;
            z-index: 0;
        }

        @media print {
            body { background: white; padding: 0; }
            .print-btn { display: none; }
            .certificate { box-shadow: none; border-color: #8B0000; }
        }
    </style>
</head>
<body>

<div class="print-btn">
    <a href="certificates.php" class="btn-back">← Back</a>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="certificate">
    <div class="watermark">OLSHCO</div>
    <div class="cert-inner">

        <!-- HEADER -->
        <div class="cert-header">
            <img src="../images/olshco_logo.jpg" alt="Logo">
            <div class="cert-header-text">
                <h1>Our Lady of the Sacred Heart College of Guimba<br>Guimba, Nueva Ecija</h1>
                <p>Certificate of Grades Management System</p>
            </div>
            <img src="../images/olshco_logo.jpg" alt="Logo">
        </div>

        <!-- TITLE -->
        <div class="cert-title">
            <h2>Certificate of Grades</h2>
            <p>Official Academic Record</p>
        </div>

        <!-- STUDENT INFO -->
        <div class="student-info">
            <div class="info-row">
                <span>Student Name</span>
                <strong><?= htmlspecialchars($req['student_name']) ?></strong>
            </div>
            <div class="info-row">
                <span>Course</span>
                <strong><?= htmlspecialchars($req['course']) ?></strong>
            </div>
            <div class="info-row">
                <span>Semester Requested</span>
                <strong><?= htmlspecialchars($req['semester']) ?> Semester</strong>
            </div>
            <div class="info-row">
                <span>Date Issued</span>
                <strong><?= $date_today ?></strong>
            </div>
        </div>

        <!-- GRADES -->
        <div class="grades-section">
            <h3>Academic Grades</h3>
            <?php if ($grades->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Description</th>
                        <th>Final Grade</th>
                        <th>Semester / SY</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($g = $grades->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($g['subject_code']) ?></td>
                    <td><?= htmlspecialchars($g['subject']) ?></td>
                    <td style="font-weight:700;color:#8B0000"><?= htmlspecialchars($g['grade']) ?></td>
                    <td><?= htmlspecialchars($g['semester']) ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-grades">No grade records found for this semester.</div>
            <?php endif; ?>
        </div>

        <!-- FOOTER / SIGNATURES -->
        <div class="cert-footer">
            <div class="signature-block">
                <div class="signature-line"></div>
                <strong>Registrar</strong>
                <p>Office of the Registrar</p>
            </div>
            <div class="cert-date">
                <p>Issued on: <strong><?= $date_today ?></strong></p>
                <p style="margin-top:4px;font-size:12px;color:#aaa">This is an official document of OLSHCO</p>
            </div>
            <div class="signature-block">
                <div class="signature-line"></div>
                <strong>School Principal</strong>
                <p>Office of the Principal</p>
            </div>
        </div>

    </div>
</div>

</body>
</html>