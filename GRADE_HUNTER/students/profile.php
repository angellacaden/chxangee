<?php
session_start();
require '../config/db.php';

if(!isset($_SESSION['user'])){
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['id'];
$query = mysqli_query($conn, "SELECT * FROM students WHERE id='$user_id'");
$user = mysqli_fetch_assoc($query);

$success_msg = '';
$error_msg = '';

if(isset($_GET['success'])) $success_msg = "Profile updated successfully!";

if(isset($_POST['update'])){
    $name  = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $img   = $user['profile_pic']; // keep old pic by default

    // ── UPLOAD HANDLING ──
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK){

        $allowed_types = ['image/jpeg','image/jpg','image/png','image/gif','image/webp'];
        $file_type     = mime_content_type($_FILES['profile_pic']['tmp_name']);

        if(!in_array($file_type, $allowed_types)){
            $error_msg = "Only JPG, PNG, GIF, or WEBP images are allowed.";
        } else {
            // Build absolute path to uploads folder
            $upload_dir = dirname(__DIR__) . '/uploads/profile_pics/';

            // Create folder if it doesn't exist
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0755, true);
            }

            // Generate unique filename keeping original extension
            $ext      = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $new_name = uniqid('pic_', true) . '.' . $ext;
            $dest     = $upload_dir . $new_name;

            if(move_uploaded_file($_FILES['profile_pic']['tmp_name'], $dest)){
                // Delete old pic if not default
                if(!empty($user['profile_pic']) && $user['profile_pic'] !== 'default.jpg'){
                    $old = $upload_dir . $user['profile_pic'];
                    if(file_exists($old)) unlink($old);
                }
                $img = $new_name;
            } else {
                $error_msg = "Upload failed. Check folder permissions for: uploads/profile_pics/";
            }
        }
    }

    // Only update DB if no upload error
    if(empty($error_msg)){
        $update = mysqli_query($conn,
            "UPDATE students SET name='$name', email='$email', profile_pic='$img' WHERE id='$user_id'"
        );

        if($update){
            $_SESSION['user']        = $name;
            $_SESSION['profile_pic'] = $img;
            header("Location: profile.php?success=1");
            exit();
        } else {
            $error_msg = "Database update failed: " . mysqli_error($conn);
        }
    }

    // Refresh user data after failed attempt so form still shows correctly
    $query = mysqli_query($conn, "SELECT * FROM students WHERE id='$user_id'");
    $user  = mysqli_fetch_assoc($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile — OLSHCO</title>
    <link rel="stylesheet" href="student_style.css">
    <style>
        .main { align-items: flex-start; padding: 50px 20px; }

        .p-card {
            background: white;
            border-radius: 18px;
            width: 420px;
            max-width: 100%;
            margin: auto;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.22);
            animation: cardIn 0.4s ease both;
        }

        @keyframes cardIn { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

        .card-top {
            background: #8B0000;
            padding: 32px;
            text-align: center;
            position: relative;
        }

        .card-top::after {
            content: '';
            position: absolute;
            bottom: -1px; left: 0; right: 0;
            height: 28px;
            background: white;
            border-radius: 28px 28px 0 0;
        }

        .avatar-wrap {
            position: relative;
            display: inline-block;
            cursor: pointer;
        }

        .p-img {
            width: 96px; height: 96px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,0.6);
            display: block;
            background: rgba(255,255,255,0.15);
        }

        .avatar-overlay {
            position: absolute; inset: 0;
            border-radius: 50%;
            background: rgba(0,0,0,0.45);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.2s;
            font-size: 20px;
        }

        .avatar-wrap:hover .avatar-overlay { opacity: 1; }

        .card-name {
            font-family: 'Playfair Display', serif;
            color: white; font-size: 20px;
            margin-top: 12px;
        }

        .card-sub {
            color: rgba(255,255,255,0.65);
            font-size: 12px; letter-spacing: 1px;
            text-transform: uppercase; margin-top: 4px;
        }

        .card-body { padding: 28px 32px 36px; }

        .alert {
            display: flex; align-items: flex-start; gap: 8px;
            padding: 10px 14px; border-radius: 8px;
            font-size: 13px; margin-bottom: 20px;
            line-height: 1.5;
        }

        .alert-success { background: #d4edda; color: #155724; border-left: 3px solid #28a745; }
        .alert-error   { background: #f8d7da; color: #721c24; border-left: 3px solid #dc3545; }

        .f-group { margin-bottom: 18px; }

        .f-group label {
            display: block; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: #999; margin-bottom: 6px;
        }

        .f-group input {
            width: 100%; padding: 11px 14px;
            border: 1.5px solid #e0e0e0; border-radius: 8px;
            font-family: 'DM Sans', Arial, sans-serif;
            font-size: 14px; color: #333;
            outline: none; transition: border-color 0.2s;
        }

        .f-group input:focus { border-color: #8B0000; }

        .file-label {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; border: 1.5px dashed #ccc;
            border-radius: 8px; cursor: pointer;
            font-size: 13px; color: #999;
            transition: all 0.2s;
        }

        .file-label:hover { border-color: #8B0000; color: #8B0000; }

        #photo-input { display: none; }

        .selected-file {
            font-size: 12px; color: #28a745;
            margin-top: 5px; padding-left: 4px;
            display: none;
        }

        .divider { height: 1px; background: #f0f0f0; margin: 18px 0; }

        .upd-btn {
            width: 100%; padding: 13px;
            background: #8B0000; color: white;
            border: none; border-radius: 8px;
            font-family: 'DM Sans', Arial, sans-serif;
            font-size: 14px; font-weight: 600;
            cursor: pointer; transition: background 0.2s, transform 0.1s;
        }

        .upd-btn:hover  { background: #a50000; }
        .upd-btn:active { transform: scale(0.98); }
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
        <a href="profile.php" class="active">Profile</a>
        <a href="grades.php">Grades</a>
        <a href="request_certificate.php">Request</a>
        <a href="request_status.php">Status</a>
        <a href="notification.php">Notifications</a>
    </nav>
    <div class="user-area">
        <span class="welcome">Hi, <?= htmlspecialchars($_SESSION['user']) ?></span>
        <img src="../uploads/profile_pics/<?= htmlspecialchars($_SESSION['profile_pic'] ?? 'default.jpg') ?>?t=<?= time() ?>" class="avatar">
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<main class="main">
    <div class="p-card">

        <div class="card-top">
            <div class="avatar-wrap" onclick="document.getElementById('photo-input').click()">
                <img src="../uploads/profile_pics/<?= htmlspecialchars($user['profile_pic'] ?: 'default.jpg') ?>?t=<?= time() ?>"
                     class="p-img" id="preview-img"
                     onerror="this.src='../uploads/profile_pics/default.jpg'">
            </div>
            <div class="card-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="card-sub"><?= htmlspecialchars($_SESSION['course'] ?? 'Student') ?></div>
        </div>

        <div class="card-body">

            <?php if($success_msg): ?>
                <div class="alert alert-success">✓ <?= $success_msg ?></div>
            <?php endif; ?>

            <?php if($error_msg): ?>
                <div class="alert alert-error">✕ <?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input type="file" name="profile_pic" id="photo-input"
                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                       onchange="previewPhoto(this)">

                <div class="f-group">
                    <label>Change Photo</label>
                    <label for="photo-input" class="file-label">
                        🖼 Click to upload a new photo
                    </label>
                    <div class="selected-file" id="file-name-display"></div>
                </div>

                <div class="divider"></div>

                <div class="f-group">
                    <label>Full Name</label>
                    <input type="text" name="name"
                           value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <div class="f-group">
                    <label>Email Address</label>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <button type="submit" name="update" class="upd-btn">Update Profile</button>

            </form>
        </div>
    </div>
</main>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];

        // Show filename
        const display = document.getElementById('file-name-display');
        display.textContent = '✓ ' + file.name;
        display.style.display = 'block';

        // Show preview
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('preview-img').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}
</script>
</body>
</html>