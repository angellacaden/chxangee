<?php
session_start();
require '../config/db.php';

if(!isset($_SESSION['user']) || $_SESSION['role'] != 'student'){
    header("Location: ../login.php");
    exit();
}

$student_name = $_SESSION['user'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'default.jpg';
$course       = $_SESSION['course'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — OLSHCO</title>
  <link rel="stylesheet" href="student_style.css">
  <style>
    .card-right h2 { margin-bottom: 8px; }

    .student-badge {
      display: inline-block;
      background: rgba(139,0,0,0.10);
      color: #8B0000;
      border: 1px solid rgba(139,0,0,0.2);
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.8px;
      text-transform: uppercase;
      padding: 3px 12px;
      border-radius: 20px;
      margin-bottom: 14px;
    }

    .card-right p {
      margin-bottom: 30px;
    }

    .btn { position: relative; overflow: hidden; }
  </style>
</head>
<body>

<header class="header">
  <div class="logo-area">
    <img src="../images/olshco_logo.jpg" class="logo" alt="OLSHCO">
    <span class="brand">OLSHCO</span>
  </div>
  <nav class="nav-links">
    <a href="student_dashboard.php" class="active">Dashboard</a>
    <a href="profile.php">Profile</a>
    <a href="grades.php">Grades</a>
    <a href="request_certificate.php">Request</a>
    <a href="request_status.php">Status</a>
    <a href="notification.php">Notifications</a>
  </nav>
  <div class="user-area">
    <span class="welcome">Hi, <?= htmlspecialchars($student_name) ?></span>
    <img src="../uploads/profile_pics/<?= htmlspecialchars($profile_pic) ?>?t=<?= time() ?>" class="avatar" alt="Profile">
    <a href="../logout.php" class="logout-btn">Logout</a>
  </div>
</header>

<main class="main">
  <div class="dashboard-card">

    <div class="card-left">
      <img src="../images/bg_cog.jpg" alt="OLSHCO Campus">
    </div>

    <div class="card-right">
      <span class="student-badge">Student Portal</span>
      <h2>Welcome back,<br><?= htmlspecialchars($student_name) ?>!</h2>
      <p>Manage your grades, certificate requests, and profile all in one place.</p>

      <div class="actions">
        <a href="grades.php"              class="btn blue">View Grades</a>
        <a href="request_certificate.php" class="btn yellow">Request Certificate</a>
        <a href="notification.php"        class="btn red">Notifications</a>
      </div>
    </div>

  </div>
</main>

</body>
</html>