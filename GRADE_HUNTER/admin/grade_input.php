<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$admin_course = $_SESSION['course'];
$profile_pic  = $_SESSION['profile_pic'] ?? 'profile_pics/default.jpg';

$stmt = $conn->prepare("SELECT * FROM students WHERE course = ? ORDER BY name ASC");
$stmt->bind_param("s", $admin_course); $stmt->execute();
$students = $stmt->get_result();

$selected_student = $_GET['student_id'] ?? '';

$edit_data = null;
if (isset($_GET['edit_id'])) {
    $stmt = $conn->prepare("SELECT * FROM grades WHERE id = ?");
    $stmt->bind_param("i", $_GET['edit_id']); $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$student_name = '';
if ($selected_student) {
    $stmt = $conn->prepare("SELECT name FROM students WHERE id = ?");
    $stmt->bind_param("i", $selected_student); $stmt->execute();
    $student_name = $stmt->get_result()->fetch_assoc()['name'] ?? '';
}

$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grades Management - OLSHCO</title>
    <link rel="stylesheet" href="style_admin.css">
    <style>
        .student-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fff5f5;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            padding: 8px 14px;
            margin-bottom: 20px;
        }
        .student-chip-avatar {
            width: 30px; height: 30px;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .student-chip-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--primary);
        }
        .student-chip-course {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 500;
        }
        .subject-code {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            font-weight: 500;
            background: #ffffff;
            color: #000000;
            padding: 3px 9px;
            border-radius: 5px;
        }
        .semester-tag {
            font-size: 12px;
            color: var(--text-muted);
            background: var(--bg);
            padding: 3px 10px;
            border-radius: 20px;
            border: 1px solid var(--border);
        }
        .grade-count {
            float: right;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--bg);
            padding: 2px 10px;
            border-radius: 20px;
            border: 1px solid var(--border);
            text-transform: none;
            letter-spacing: 0;
        }
    </style>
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
    <h2>Grades Management</h2>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- SELECT STUDENT -->
    <div class="panel">
        <div class="panel-title">Select Student</div>
        <form method="GET">
            <label for="student_id">Student Name</label>
            <select name="student_id" id="student_id" onchange="this.form.submit()">
                <option value="">-- Select Student --</option>
                <?php $students->data_seek(0); while ($s = $students->fetch_assoc()): ?>
                    <option value="<?= $s['id'] ?>" <?= $selected_student == $s['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>

    <?php if ($selected_student): ?>

    <!-- STUDENT CHIP -->
    <?php if ($student_name):
        $initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $student_name), 0, 2)));
    ?>
    <div class="student-chip">
        <div class="student-chip-avatar"><?= $initials ?></div>
        <div>
            <div class="student-chip-name"><?= htmlspecialchars($student_name) ?></div>
            <div class="student-chip-course"><?= strtoupper($admin_course) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ADD / EDIT FORM -->
    <div class="panel">
        <div class="panel-title">
            <?= $edit_data ? 'Edit Grade Record' : 'Add New Grade' ?>
            <?php if ($student_name): ?>
                &nbsp;&mdash;&nbsp;<span style="color:var(--primary);font-weight:700;text-transform:none;letter-spacing:0;"><?= htmlspecialchars($student_name) ?></span>
            <?php endif; ?>
        </div>
        <form action="save_grade.php" method="POST">
            <input type="hidden" name="student_id" value="<?= $selected_student ?>">
            <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?? '' ?>">
            <div class="form-grid">
                <div>
                    <label>Subject Code</label>
                    <input type="text" name="subject_code" placeholder="e.g. CS101"
                           value="<?= htmlspecialchars($edit_data['subject_code'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Subject Description</label>
                    <input type="text" name="subject" placeholder="e.g. Computer Programming"
                           value="<?= htmlspecialchars($edit_data['subject'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Final Grade</label>
                    <input type="text" name="grade" placeholder="e.g. 1.25"
                           value="<?= htmlspecialchars($edit_data['grade'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Semester &amp; School Year</label>
                    <input type="text" name="semester" placeholder="e.g. 1st Sem 2024-2025"
                           value="<?= htmlspecialchars($edit_data['semester'] ?? '') ?>" required>
                </div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit"><?= $edit_data ? 'Update Grade' : 'Save Grade' ?></button>
                <?php if ($edit_data): ?>
                    <a href="grade_input.php?student_id=<?= $selected_student ?>" class="btn btn-danger">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- GRADE RECORDS -->
    <?php
    $stmt = $conn->prepare("SELECT * FROM grades WHERE student_id = ? ORDER BY semester ASC, subject_code ASC");
    $stmt->bind_param("i", $selected_student); $stmt->execute();
    $grades = $stmt->get_result();
    ?>
    <div class="panel">
        <div class="panel-title">
            Grade Records
            <span class="grade-count"><?= $grades->num_rows ?> subject<?= $grades->num_rows != 1 ? 's' : '' ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Subject Code</th>
                        <th>Subject Description</th>
                        <th>Grade</th>
                        <th>Semester / SY</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php $row_n=1; if($grades->num_rows > 0): while($g = $grades->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--text-muted);font-size:13px;"><?= $row_n++ ?></td>
                    <td><span class="subject-code"><?= htmlspecialchars($g['subject_code']) ?></span></td>
                    <td><?= htmlspecialchars($g['subject']) ?></td>
                    <td><span class="grade-badge"><?= htmlspecialchars($g['grade']) ?></span></td>
                    <td><span class="semester-tag"><?= htmlspecialchars($g['semester']) ?></span></td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap;">
                        <a href="grade_input.php?student_id=<?= $selected_student ?>&edit_id=<?= $g['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="delete_grade.php?id=<?= $g['id'] ?>&student_id=<?= $selected_student ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this grade record?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="6"><div class="empty-state"><p>No grade records yet. Add one above.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>
</div>
</body>
</html>
