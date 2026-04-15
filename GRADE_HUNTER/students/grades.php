<?php
session_start();
require '../config/db.php';

if(!isset($_SESSION['user']) || $_SESSION['role'] != 'student'){
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['id'];
$student_name = $_SESSION['user'];
$profile_pic = $_SESSION['profile_pic'] ?? 'default.jpg';
$course = $_SESSION['course'] ?? 'N/A';
$semester = isset($_GET['semester']) ? $_GET['semester'] : '1st';

$sql = "SELECT subject_code, subject, grade FROM grades WHERE student_id=? AND course=? AND semester=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $student_id, $course, $semester);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Grades — OLSHCO</title>
    <link rel="stylesheet" href="student_style.css">
    <style>
        .main { align-items: flex-start; padding: 40px 20px; }
        .page-top { display: flex; align-items: flex-end; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .page-top h2 { text-align: left; font-size: 26px; margin-bottom: 4px; }
        .meta-badges { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
        .meta-badge { display: inline-flex; align-items: center; gap: 5px; background: rgba(139,0,0,0.07); border: 1px solid rgba(139,0,0,0.18); color: #8B0000; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 20px; }
        .filter-row { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .filter-label { font-size: 12px; font-weight: 700; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        .sem-btn { padding: 7px 20px; border-radius: 7px; border: 1.5px solid #ddd; background: white; font-family: 'DM Sans', Arial, sans-serif; font-size: 13px; font-weight: 500; color: #666; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .sem-btn:hover { border-color: #8B0000; color: #8B0000; }
        .sem-btn.active { background: #8B0000; color: white; border-color: #8B0000; }
        .subject-code { font-weight: 600; color: #1e5bb8; font-size: 13px; }
        .grade-pill { display: inline-block; font-weight: 700; font-size: 15px; color: #8B0000; background: rgba(139,0,0,0.07); border: 1.5px solid rgba(139,0,0,0.2); border-radius: 7px; padding: 3px 16px; min-width: 55px; text-align: center; }
        tbody tr { animation: fadeIn 0.3s ease both; }
        @keyframes fadeIn { from { opacity:0; transform: translateY(6px); } to { opacity:1; transform: translateY(0); } }
        .empty-state { text-align: center; padding: 50px 20px; color: #aaa; }
        .empty-state .icon { font-size: 36px; display: block; margin-bottom: 10px; opacity: 0.4; }
    </style>
</head>
<body>
<header class="header">
    <div class="logo-area">
        <img src="../images/olshco_logo.jpg" class="logo">
        <span class="brand">OLSHCO</span>
    </div>
    <nav class="nav-links">
        <a href="student_dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="grades.php" class="active">Grades</a>
        <a href="request_certificate.php">Request</a>
        <a href="request_status.php">Status</a>
        <a href="notification.php">Notifications</a>
    </nav>
    <div class="user-area">
        <span class="welcome">Hi, <?= htmlspecialchars($student_name) ?></span>
        <img src="../uploads/profile_pics/<?= htmlspecialchars($profile_pic) ?>?t=<?= time() ?>" class="avatar">
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>
</header>
<main class="main">
    <div class="grades-container">
        <div class="page-top">
            <div>
                <h2>Academic Grades</h2>
                <div class="meta-badges">
                    <span class="meta-badge"><?= htmlspecialchars($course) ?></span>
                    <span class="meta-badge"><?= htmlspecialchars($semester) ?> Semester</span>
                </div>
            </div>
        </div>
        <div class="filter-row">
            <span class="filter-label">Semester</span>
            <a href="?semester=1st" class="sem-btn <?= $semester=='1st'?'active':'' ?>">1st Semester</a>
            <a href="?semester=2nd" class="sem-btn <?= $semester=='2nd'?'active':'' ?>">2nd Semester</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th style="text-align:center;">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><span class="subject-code"><?= htmlspecialchars($row['subject_code']) ?></span></td>
                            <td><?= htmlspecialchars($row['subject']) ?></td>
                            <td style="text-align:center;"><span class="grade-pill"><?= htmlspecialchars($row['grade']) ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3"><div class="empty-state"><span class="icon"></span>No grades available for this semester.</div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>