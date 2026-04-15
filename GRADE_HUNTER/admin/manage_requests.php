<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// UPDATE STATUS
if (isset($_POST['update_status'])) {
    $req_id = (int) $_POST['req_id'];
    $status = trim($_POST['status']);
    $allowed = ['Pending', 'Approved', 'Released', 'Rejected'];
    if (in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE certificate_requests SET status=? WHERE id=?");
        $stmt->bind_param("si", $status, $req_id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Request status updated successfully.'];
    }
    header("Location: manage_requests.php");
    exit();
}

// FETCH REQUESTS
$stmt = $conn->prepare("
    SELECT cr.*, s.name AS student_name, s.email
    FROM certificate_requests cr
    JOIN students s ON cr.student_id = s.id
    WHERE cr.course = ?
    ORDER BY cr.id DESC
");
$stmt->bind_param("s", $admin_course);
$stmt->execute();
$requests = $stmt->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Requests – OLSHCO</title>
    <link rel="stylesheet" href="style_admin.css">
</head>
<body>

<div class="sidebar">
    <a href="admin_dashboard.php"  <?= $current=='admin_dashboard.php'  ? 'class="active"':'' ?>>Dashboard</a>
    <a href="manage_students.php"  <?= $current=='manage_students.php'  ? 'class="active"':'' ?>>Students</a>
    <a href="grade_input.php"      <?= $current=='grade_input.php'      ? 'class="active"':'' ?>>Grades</a>
    <a href="manage_requests.php"  <?= $current=='manage_requests.php'  ? 'class="active"':'' ?>>Requests</a>
    <a href="certificates.php"     <?= $current=='certificates.php'     ? 'class="active"':'' ?>>Certificates</a>
    <a href="announcements.php"    <?= $current=='announcements.php'    ? 'class="active"':'' ?>>Announcements</a>
    <a href="reports.php"          <?= $current=='reports.php'          ? 'class="active"':'' ?>>Reports</a>
    <a href="settings.php"         <?= $current=='settings.php'         ? 'class="active"':'' ?>>Settings</a>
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
    <h2>Certificate Requests</h2>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-title">
            All Requests — <?= strtoupper($admin_course) ?>
            <span style="float:right;font-weight:400;color:var(--text-muted);font-size:13px;">
                Total: <?= $requests->num_rows ?>
            </span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Semester</th>
                        <th>Purpose</th>
                        <th>Date Filed</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($requests->num_rows > 0): $i = 1;
                    while ($row = $requests->fetch_assoc()):
                        $currentStatus = trim($row['status']);
                        $badge = match(strtolower($currentStatus)) {
                            'pending'  => 'badge-pending',
                            'approved' => 'badge-approved',
                            'released' => 'badge-released',
                            'rejected' => 'badge-danger',
                            default    => ''
                        };
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= htmlspecialchars($row['student_name']) ?></strong></td>
                    <td><?= htmlspecialchars($row['semester']) ?></td>
                    <td><?= htmlspecialchars($row['purpose'] ?? '—') ?></td>
                    <td><?= !empty($row['request_date']) ? date('M d, Y', strtotime($row['request_date'])) : '—' ?></td>
                    <td><span class="badge <?= $badge ?>"><?= htmlspecialchars(ucfirst(strtolower($currentStatus))) ?></span></td>
                    <td>
                        <form method="POST" style="display:flex;gap:8px;align-items:center;">
                            <input type="hidden" name="req_id" value="<?= $row['id'] ?>">
                            <select name="status" style="width:auto;">
                                <option value="Pending"  <?= $currentStatus === 'Pending'  ? 'selected' : '' ?>>Pending</option>
                                <option value="Approved" <?= $currentStatus === 'Approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="Released" <?= $currentStatus === 'Released' ? 'selected' : '' ?>>Released</option>
                                <option value="Rejected" <?= $currentStatus === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-sm">Save</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state"><p>No requests found for this course.</p></div>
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