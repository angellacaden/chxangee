<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$admin_id     = $_SESSION['id'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// CHANGE PASSWORD
if (isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass     = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM admins WHERE id=?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($current_pass !== $admin['password']) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Current password is incorrect.'];
    } elseif ($new_pass !== $confirm_pass) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'New passwords do not match.'];
    } elseif (strlen($new_pass) < 6) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Password must be at least 6 characters.'];
    } else {
        $stmt = $conn->prepare("UPDATE admins SET password=? WHERE id=?");
        $stmt->bind_param("si", $new_pass, $admin_id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Password changed successfully.'];
    }
    header("Location: settings.php");
    exit();
}

// CHANGE PROFILE PICTURE
if (isset($_POST['change_photo'])) {
    $file    = $_FILES['profile_pic'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($ext, $allowed)) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Only JPG, PNG, GIF allowed.'];
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'File too large. Max 2MB.'];
    } elseif ($file['error'] !== 0) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Upload error. Try again.'];
    } else {
        // Auto-create the upload folder if it doesn't exist
        $upload_dir = '../uploads/profile_pics/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $new_filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
        $full_path    = $upload_dir . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $full_path)) {
            $db_path = 'profile_pics/' . $new_filename;

            $stmt = $conn->prepare("UPDATE admins SET profile_pic=? WHERE id=?");
            $stmt->bind_param("si", $db_path, $admin_id);
            $stmt->execute();

            $_SESSION['profile_pic'] = $db_path;
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Profile photo updated successfully.'];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Failed to upload. Check folder permissions.'];
        }
    }
    header("Location: settings.php");
    exit();
}

$profile_pic = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - OLSHCO</title>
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
    <h2>Settings</h2>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

        <!-- CHANGE PASSWORD -->
        <div class="panel">
            <div class="panel-title">Change Password</div>
            <form method="POST">
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div>
                        <label>Current Password</label>
                        <input type="password" name="current_password" required placeholder="Enter current password">
                    </div>
                    <div>
                        <label>New Password</label>
                        <input type="password" name="new_password" required placeholder="Enter new password">
                    </div>
                    <div>
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required placeholder="Confirm new password">
                    </div>
                    <button type="submit" name="change_password">Update Password</button>
                </div>
            </form>
        </div>

        <!-- CHANGE PROFILE PHOTO -->
        <div class="panel">
            <div class="panel-title">Profile Photo</div>
            <div style="text-align:center;margin-bottom:20px;">
                <img id="preview"
                     src="/GRADE_HUNTER/uploads/<?= htmlspecialchars($profile_pic) ?>"
                     alt="Profile"
                     onerror="this.src='/GRADE_HUNTER/uploads/profile_pics/default.jpg'"
                     style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid #8B0000;">
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div>
                        <label>Upload New Photo</label>
                        <input type="file" name="profile_pic" accept="image/*" required
                               onchange="previewPhoto(this)">
                        <small style="color:var(--text-muted);font-size:12px;">JPG, PNG, GIF - max 2MB</small>
                    </div>
                    <button type="submit" name="change_photo">Update Photo</button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('preview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>