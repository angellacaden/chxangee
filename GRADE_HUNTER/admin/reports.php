<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';

// TOTAL STUDENTS
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM students WHERE course=?");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total'];

// REQUESTS SUMMARY — case-insensitive using LOWER()
$stmt = $conn->prepare("SELECT LOWER(status) AS status, COUNT(*) AS total FROM certificate_requests WHERE course=? GROUP BY LOWER(status)");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$req_summary = $stmt->get_result();
$req_counts = ['pending'=>0,'approved'=>0,'released'=>0,'rejected'=>0];
while ($r = $req_summary->fetch_assoc()) {
    $key = strtolower($r['status']);
    if (isset($req_counts[$key])) {
        $req_counts[$key] = $r['total'];
    }
}

// STUDENTS WITH GRADES
$stmt = $conn->prepare("
    SELECT s.id AS student_id, s.name,
           COUNT(g.id) AS total_grades,
           AVG(CAST(g.grade AS DECIMAL(5,2))) AS avg_grade
    FROM students s
    LEFT JOIN grades g ON s.id = g.student_id
    WHERE s.course = ?
    GROUP BY s.id, s.name
    ORDER BY s.name ASC
");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$grade_report = $stmt->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - OLSHCO</title>
    <link rel="stylesheet" href="style_admin.css">
</head>
<body>

<!-- SIDEBAR -->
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

<!-- HEADER -->
<div class="header">
    <div class="logo">
        <img src="../images/olshco_logo.jpg" alt="Logo">
        <div class="logo-text">
            <span>Our Lady of the Sacred Heart College of Guimba</span>
            <p>Administrator Portal</p>
        </div>
    </div>
    <div class="admin-info">
        <img src="/GRADE_HUNTER/uploads/<?= htmlspecialchars($profile_pic) ?>"
             alt="Profile" class="profile-pic"
             onerror="this.src='/GRADE_HUNTER/uploads/profile_pics/default.jpg'">
        <?= strtoupper($admin_course) ?> Admin
        <a href="../logout.php" class="logout">Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <h2>Reports</h2>

    <!-- SUMMARY CARDS -->
    <div class="cards">
        <div class="card"><h3>Total Students</h3><p><?= $total_students ?></p></div>
        <div class="card"><h3>Pending Requests</h3><p><?= $req_counts['pending'] ?></p></div>
        <div class="card"><h3>Released Certificates</h3><p><?= $req_counts['released'] ?></p></div>
        <div class="card"><h3>Rejected Requests</h3><p><?= $req_counts['rejected'] ?></p></div>
    </div>

    <!-- GRADE REPORT TABLE -->
    <div class="panel">
        <div class="panel-title">Grade Summary per Student</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Total Subjects</th>
                        <th>Average Grade</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($grade_report->num_rows > 0): $i = 1;
                    while ($row = $grade_report->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                    <td><?= $row['total_grades'] ?></td>
                    <td>
                        <?php if ($row['avg_grade'] !== null && $row['total_grades'] > 0): ?>
                            <span class="grade-badge"><?= number_format((float)$row['avg_grade'], 2) ?></span>
                        <?php else: ?>
                            <span style="color:var(--text-muted)">No grades yet</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="grade_input.php?student_id=<?= $row['student_id'] ?>" class="btn btn-sm">View Grades</a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="5"><div class="empty-state"><p>No data found.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>