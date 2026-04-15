<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_name   = $_SESSION['user'];
$admin_course = $_SESSION['course'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM students WHERE course = ?");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM certificate_requests r JOIN students s ON r.student_id=s.id WHERE r.status='Pending' AND s.course=?");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM certificate_requests r JOIN students s ON r.student_id=s.id WHERE r.status='Approved' AND s.course=?");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$approved = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM certificate_requests r JOIN students s ON r.student_id=s.id WHERE r.status='Released' AND s.course=?");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$released = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT r.*, s.name AS student_name FROM certificate_requests r JOIN students s ON r.student_id=s.id WHERE r.course=? ORDER BY r.id DESC LIMIT 6");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$recent_requests = $stmt->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= strtoupper($admin_course) ?> Dashboard – OLSHCO</title>
    <link rel="stylesheet" href="style_admin.css">
</head>
<body>

<div class="sidebar">
    <a href="admin_dashboard.php"  <?= $current=='admin_dashboard.php'  ? 'class="active"':'' ?>> Dashboard</a>
    <a href="manage_students.php"  <?= $current=='manage_students.php'  ? 'class="active"':'' ?>> Students</a>
    <a href="grade_input.php"      <?= $current=='grade_input.php'      ? 'class="active"':'' ?>> Grades</a>
    <a href="manage_requests.php"  <?= $current=='manage_requests.php'  ? 'class="active"':'' ?>> Requests</a>
    <a href="certificates.php"     <?= $current=='certificates.php'     ? 'class="active"':'' ?>> Certificates</a>
    <a href="announcements.php"    <?= $current=='announcements.php'    ? 'class="active"':'' ?>> Announcements</a>
    <a href="reports.php"          <?= $current=='reports.php'          ? 'class="active"':'' ?>> Reports</a>
    <a href="settings.php"         <?= $current=='settings.php'         ? 'class="active"':'' ?>> Settings</a>
</div>

<div class="header">
    <div class="logo">
        <img src="../images/olshco_logo.jpg" alt="Logo">
        <div class="logo-text">
            <span>Our Lady of the Sacred Heart College of Guimba</span>
            <p>Administrator Portal</p>
        </div>
    </div>
    <div class="admin-info">
        <img src="/GRADE_HUNTER/<?= htmlspecialchars($profile_pic) ?>" alt="Profile" class="profile-pic"
             onerror="this.src='/GRADE_HUNTER/profile_pics/default.jpg'">
        <?= strtoupper($admin_course) ?> Admin
        <a href="../logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="main">
    <h2>Dashboard</h2>
    <div class="cards">
        <div class="card"><h3>Total Students</h3><p><?= $total_students ?></p></div>
        <div class="card"><h3>Pending Requests</h3><p><?= $pending ?></p></div>
        <div class="card"><h3>Approved Requests</h3><p><?= $approved ?></p></div>
        <div class="card"><h3>Released Certificates</h3><p><?= $released ?></p></div>
    </div>
    <div class="panel">
        <div class="panel-title">Recent Requests</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Student</th><th>Document Type</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php $i=1; if($recent_requests->num_rows > 0): while($r = $recent_requests->fetch_assoc()):
                    $badge = match($r['status']) { 'pending'=>'badge-pending','approved'=>'badge-approved','released'=>'badge-released',default=>'' }; ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($r['student_name']) ?></td>
                    <td><?= htmlspecialchars($r['document_type'] ?? '—') ?></td>
                    <td><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td><a href="manage_requests.php?id=<?= $r['id'] ?>" class="btn btn-sm">View</a></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="5"><div class="empty-state"><p>No requests yet.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
