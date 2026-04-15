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

// POST ANNOUNCEMENT
if (isset($_POST['post_announcement'])) {
    $title   = trim($_POST['title']);
    $message = trim($_POST['message']);
    if ($title && $message) {
        $stmt = $conn->prepare("INSERT INTO announcements (course, title, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sss", $admin_course, $title, $message);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Announcement posted successfully.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Title and message are required.'];
    }
    header("Location: announcements.php");
    exit();
}

// DELETE ANNOUNCEMENT
if (isset($_GET['delete_id'])) {
    $del_id = (int) $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id=? AND course=?");
    $stmt->bind_param("is", $del_id, $admin_course);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Announcement deleted.'];
    header("Location: announcements.php");
    exit();
}

// FETCH ANNOUNCEMENTS
$stmt = $conn->prepare("SELECT * FROM announcements WHERE course=? ORDER BY created_at DESC");
$stmt->bind_param("s", $admin_course);
$stmt->execute();
$announcements = $stmt->get_result();

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - OLSHCO</title>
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
    <h2>Announcements</h2>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- POST FORM -->
    <div class="panel">
        <div class="panel-title">Post New Announcement</div>
        <form method="POST">
            <div class="form-grid" style="grid-template-columns:1fr;">
                <div>
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" placeholder="e.g. Enrollment Schedule" required>
                </div>
                <div>
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="4" required
                        style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:inherit;font-size:14px;resize:vertical;background:var(--surface2);outline:none;"
                        placeholder="Write your announcement here..."></textarea>
                </div>
            </div>
            <button type="submit" name="post_announcement">Post Announcement</button>
        </form>
    </div>

    <!-- ANNOUNCEMENTS LIST -->
    <div class="panel">
        <div class="panel-title">
            Posted Announcements
            <span style="float:right;font-weight:400;color:var(--text-muted);font-size:13px;">
                Total: <?= $announcements->num_rows ?>
            </span>
        </div>
        <?php if ($announcements->num_rows > 0):
            while ($a = $announcements->fetch_assoc()): ?>
        <div style="border:1px solid var(--border);border-radius:10px;padding:18px 20px;margin-bottom:14px;background:var(--surface2);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                <div>
                    <h4 style="font-size:15px;font-weight:700;color:var(--primary);margin-bottom:6px;">
                        <?= htmlspecialchars($a['title']) ?>
                    </h4>
                    <p style="font-size:14px;color:var(--text);line-height:1.6;">
                        <?= nl2br(htmlspecialchars($a['message'])) ?>
                    </p>
                    <small style="color:var(--text-muted);font-size:12px;margin-top:8px;display:block;">
                        <?= date('F d, Y h:i A', strtotime($a['created_at'])) ?>
                    </small>
                </div>
                <a href="announcements.php?delete_id=<?= $a['id'] ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Delete this announcement?')"
                   style="white-space:nowrap;">Delete</a>
            </div>
        </div>
        <?php endwhile; else: ?>
        <div class="empty-state"><p>No announcements posted yet.</p></div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
