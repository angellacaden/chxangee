<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'images/profile/default.jpg';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// FETCH APPROVED REQUESTS ONLY
$stmt = $conn->prepare("
    SELECT r.*, s.name AS student_name, s.email
    FROM certificate_requests r
    JOIN students s ON r.student_id = s.id
    WHERE r.course = ? AND r.status = 'Approved'
    ORDER BY r.id DESC
");
$stmt->bind_param("s", $admin_course);
$stmt->execute();
$approved = $stmt->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificates – OLSHCO</title>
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
        <img src="<?= '/GRADE_HUNTER/' . $profile_pic ?>" alt="Profile" class="profile-pic">
        <?= strtoupper($admin_course) ?> Admin
        <a href="../logout.php" class="logout">Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <h2>Certificates</h2>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-title">
            Approved Requests — Ready for Certificate
            <span style="float:right;font-weight:400;color:var(--text-muted);font-size:13px;">
                Total: <?= $approved->num_rows ?>
            </span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Document Type</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($approved->num_rows > 0): $i = 1;
                    while ($row = $approved->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= htmlspecialchars($row['student_name']) ?></strong></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['document_type'] ?? '—') ?></td>
                    <td><span class="badge badge-approved">Approved</span></td>
                    <td style="display:flex;gap:6px;">
                        <a href="generate_certificate.php?id=<?= $row['id'] ?>" class="btn btn-sm" target="_blank">Generate</a>
                        <a href="release_certificate.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning"
                           onclick="return confirm('Mark as Released?')">Release</a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state"><p>No approved requests ready for certificate.</p></div>
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
