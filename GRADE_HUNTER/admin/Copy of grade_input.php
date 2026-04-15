<?php
session_start();
include('../config/db.php');

// SECURITY
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$profile_pic = $_SESSION['profile_pic'] ?? 'images/profile/default.jpg';

// FETCH STUDENTS
$stmt = $conn->prepare("SELECT * FROM students WHERE course=?");
$stmt->bind_param("s", $admin_course);
$stmt->execute();
$students = $stmt->get_result();

// GET SELECTED STUDENT
$selected_student = $_GET['student_id'] ?? '';

// EDIT MODE
$edit_data = null;
if(isset($_GET['edit_id'])){
    $stmt = $conn->prepare("SELECT * FROM grades WHERE id=?");
    $stmt->bind_param("i", $_GET['edit_id']);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Grades</title>
<link rel="stylesheet" href="style_admin.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="#">Students</a>
    <a href="grade_input.php">Grades</a>
    <a href="#">Requests</a>
    <a href="#">Certificates</a>
    <a href="#">Announcements</a>
    <a href="#">Reports</a>
    <a href="#">Settings</a>
</div>

<!-- HEADER -->
<div class="header">
    <div class="logo">
        <img src="../images/olshco_logo.jpg">
        <div class="logo-text">
            <span>OLSHCO</span>
            <p>Admin</p>
        </div>
    </div>

    <div class="admin-info">
        <img src="<?= '/certificate_grade/'.$profile_pic ?>" class="profile-pic">
        <?= strtoupper($admin_course) ?> Admin
        <a href="../logout.php" class="logout">Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <h2>Grades Management</h2>

    <!-- SELECT STUDENT -->
    <form method="GET">
        <select name="student_id" onchange="this.form.submit()" required style="padding:8px;">
            <option value="">-- Select Student --</option>
            <?php while($s = $students->fetch_assoc()): ?>
                <option value="<?= $s['id'] ?>" <?= $selected_student == $s['id'] ? 'selected' : '' ?>>
                    <?= $s['name'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </form>

    <?php if($selected_student): ?>

    <!-- FORM -->
    <div style="margin-top:20px;">
        <form action="save_grade.php" method="POST">
            <input type="hidden" name="student_id" value="<?= $selected_student ?>">
            <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?? '' ?>">

            <input type="text" name="subject_code" placeholder="Subject Code"
                value="<?= $edit_data['subject_code'] ?? '' ?>" required>

            <input type="text" name="subject" placeholder="Subject"
                value="<?= $edit_data['subject'] ?? '' ?>" required>

            <input type="text" name="grade" placeholder="Grade"
                value="<?= $edit_data['grade'] ?? '' ?>" required>

            <input type="text" name="semester" placeholder="Semester"
                value="<?= $edit_data['semester'] ?? '' ?>" required>

            <button type="submit">
                <?= $edit_data ? 'Update Grade' : 'Save Grade' ?>
            </button>
        </form>
    </div>

    <!-- TABLE -->
    <div style="margin-top:30px;">
        <table border="1" width="100%" cellpadding="10">
            <tr>
                <th>Code</th>
                <th>Subject</th>
                <th>Grade</th>
                <th>Semester</th>
                <th>Action</th>
            </tr>

            <?php
            $stmt = $conn->prepare("SELECT * FROM grades WHERE student_id=?");
            $stmt->bind_param("i", $selected_student);
            $stmt->execute();
            $grades = $stmt->get_result();

            while($g = $grades->fetch_assoc()):
            ?>
            <tr>
                <td><?= $g['subject_code'] ?></td>
                <td><?= $g['subject'] ?></td>
                <td><?= $g['grade'] ?></td>
                <td><?= $g['semester'] ?></td>
                <td>
                    <a href="grade_input.php?student_id=<?= $selected_student ?>&edit_id=<?= $g['id'] ?>">
                        Edit
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <?php endif; ?>

</div>
</body>
</html>