<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';

$stmt = $conn->prepare("SELECT name, email, course FROM students WHERE course = ? ORDER BY name ASC");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$students = $stmt->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students – OLSHCO</title>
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
    <h2>Student Masterlist</h2>
    <div class="panel">
        <div class="panel-title">
            <?= strtoupper($admin_course) ?> Students
            <span style="float:right;font-weight:400;color:var(--text-muted);font-size:13px;">Total: <?= $students->num_rows ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Student Name</th><th>Email Address</th><th>Course</th></tr>
                </thead>
                <tbody>
                <?php if($students->num_rows > 0): $i=1; while($row = $students->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><span class="badge badge-approved"><?= htmlspecialchars($row['course']) ?></span></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="4"><div class="empty-state"><p>No students found.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
