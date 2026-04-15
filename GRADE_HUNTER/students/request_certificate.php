<?php
session_start();
require '../config/db.php';

if(!isset($_SESSION['user']) || $_SESSION['role'] != 'student'){
    header("Location: ../login.php"); exit();
}

$student_id = $_SESSION['id'];
$student_name = $_SESSION['user'];
$profile_pic = $_SESSION['profile_pic'] ?? 'default.jpg';
$course = $_SESSION['course'];
$success = "";
$error = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $semester = $_POST['semester'];
    $purpose = mysqli_real_escape_string($conn, $_POST['purpose']);
    $sql = "INSERT INTO certificate_requests (student_id, course, semester, purpose, status) VALUES (?, ?, ?, ?, 'Pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $student_id, $course, $semester, $purpose);
    if($stmt->execute()){ $success = "Request submitted successfully! We'll notify you once it's processed."; }
    else { $error = "Something went wrong. Please try again."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Certificate — OLSHCO</title>
    <link rel="stylesheet" href="student_style.css">
    <style>
        .main { align-items: flex-start; padding: 50px 20px; }

        .req-card {
            background: white;
            border-radius: 18px;
            width: 480px; max-width: 100%;
            margin: auto;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.22);
            animation: cardIn 0.4s ease both;
        }

        @keyframes cardIn { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

        .card-banner {
            background: #8B0000;
            padding: 28px 32px;
            position: relative;
        }

        .card-banner::before {
            content: '📄';
            position: absolute; right: 24px; top: 50%;
            transform: translateY(-50%);
            font-size: 48px; opacity: 0.15;
        }

        .card-banner h2 { font-family: 'Playfair Display', serif; color: white; font-size: 22px; margin-bottom: 4px; }
        .card-banner p  { color: rgba(255,255,255,0.6); font-size: 13px; }

        .card-body { padding: 28px 32px 36px; }

        .alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 22px; line-height: 1.5; }
        .alert-success { background: #d4edda; color: #155724; border-left: 3px solid #28a745; }
        .alert-error   { background: #f8d7da; color: #721c24; border-left: 3px solid #dc3545; }

        .info-box {
            background: rgba(30,91,184,0.06);
            border: 1px solid rgba(30,91,184,0.2);
            border-radius: 8px; padding: 12px 16px;
            font-size: 12.5px; color: #1e4090;
            margin-bottom: 22px; line-height: 1.6;
        }

        .f-group { margin-bottom: 20px; }
        .f-group label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #999; margin-bottom: 7px; }

        .f-group select,
        .f-group textarea {
            width: 100%; padding: 12px 14px;
            border: 1.5px solid #e0e0e0; border-radius: 8px;
            font-family: 'DM Sans', Arial, sans-serif; font-size: 14px; color: #333;
            outline: none; transition: border-color 0.2s;
            appearance: none; background: #fafafa;
        }
        .f-group select:focus, .f-group textarea:focus { border-color: #8B0000; background: white; }
        .f-group textarea { height: 120px; resize: vertical; line-height: 1.6; }

        .submit-btn {
            width: 100%; padding: 14px;
            background: #8B0000; color: white;
            border: none; border-radius: 8px;
            font-family: 'DM Sans', Arial, sans-serif;
            font-size: 14px; font-weight: 600;
            cursor: pointer; transition: background 0.2s, transform 0.1s;
        }
        .submit-btn:hover { background: #a50000; }
        .submit-btn:active { transform: scale(0.98); }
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
        <a href="grades.php">Grades</a>
        <a href="request_certificate.php" class="active">Request</a>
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
    <div class="req-card">
        <div class="card-banner">
            <h2>Request a Certificate</h2>
            <p>Fill out the form below to submit your request.</p>
        </div>
        <div class="card-body">
            <?php if($success): ?>
                <div class="alert alert-success">✅ <?= $success ?></div>
            <?php elseif($error): ?>
                <div class="alert alert-error">❌ <?= $error ?></div>
            <?php endif; ?>

            <div class="info-box">
                 Requests are typically processed within <strong>3–5 business days</strong>. You'll receive a notification once your certificate is ready.
            </div>

            <form method="POST">
                <div class="f-group">
                    <label>Semester</label>
                    <select name="semester" required>
                        <option value="1st">1st Semester</option>
                        <option value="2nd">2nd Semester</option>
                    </select>
                </div>
                <div class="f-group">
                    <label>Purpose / Reason</label>
                    <textarea name="purpose" required placeholder="e.g. For scholarship application, employment, or transfer..."></textarea>
                </div>
                <button type="submit" class="submit-btn">Submit Request</button>
            </form>
        </div>
    </div>
</main>
</body>
</html>
