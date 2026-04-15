<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['user']) || $_SESSION['role'] != 'student') {
    header("Location: ../login.php"); exit();
}

$student_id  = $_SESSION['id'];
$student_name = $_SESSION['user'];
$profile_pic = $_SESSION['profile_pic'] ?? 'default.jpg';

// DELETE REQUEST — only if Pending
if (isset($_GET['delete_id'])) {
    $del_id = (int) $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM certificate_requests WHERE id=? AND student_id=? AND status='Pending'");
    $stmt->bind_param("ii", $del_id, $student_id);
    $stmt->execute();
    header("Location: request_status.php?deleted=1");
    exit();
}

// FETCH REQUESTS
$stmt = $conn->prepare("SELECT * FROM certificate_requests WHERE student_id=? ORDER BY id DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$requests = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Status — OLSHCO</title>
    <link rel="stylesheet" href="student_style.css">
    <style>
        .main { align-items: flex-start; padding: 40px 20px; }

        .status-card {
            background: white;
            border-radius: 18px;
            width: 820px; max-width: 100%;
            margin: auto;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.22);
        }

        .card-banner {
            background: #8B0000;
            padding: 24px 32px;
        }
        .card-banner h2 { font-family: 'Playfair Display', serif; color: white; font-size: 22px; margin-bottom: 4px; }
        .card-banner p  { color: rgba(255,255,255,0.65); font-size: 13px; }

        .card-body { padding: 0; }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }

        thead tr { background: #f7f0f0; }
        thead th {
            padding: 14px 20px; text-align: left;
            font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.8px;
            color: #888; border-bottom: 1px solid #eee;
        }

        tbody tr { border-bottom: 1px solid #f5f5f5; transition: background 0.12s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: #fff5f5; }
        tbody td { padding: 16px 20px; color: #333; vertical-align: middle; }

        .badge {
            display: inline-block; padding: 4px 12px;
            border-radius: 20px; font-size: 11px;
            font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .badge-pending  { background: #fff3cd; color: #856404; border: 1px solid #ffc107; }
        .badge-approved { background: #d1e7dd; color: #0f5132; }
        .badge-released { background: #dce8fb; color: #1e5bb8; }
        .badge-rejected   { background: #f8d7da; color: #842029; }
        .badge-processing { background: #cfe2ff; color: #084298; border: 1px solid #b6d4fe; }

        .delete-btn {
            background: #8B0000; color: white;
            border: none; padding: 6px 14px;
            border-radius: 6px; font-size: 12px;
            font-weight: 600; cursor: pointer;
            text-decoration: none; display: inline-block;
            transition: background 0.2s;
        }
        .delete-btn:hover { background: #a50000; }

        .no-delete {
            color: #ccc; font-size: 12px; font-style: italic;
        }

        .alert-success {
            background: #d4edda; color: #155724;
            border-left: 3px solid #28a745;
            padding: 12px 20px; font-size: 13px;
        }

        .empty-state {
            text-align: center; padding: 48px 20px;
            color: #aaa; font-size: 15px; font-weight: 600;
        }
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
        <a href="request_certificate.php">Request</a>
        <a href="request_status.php" class="active">Status</a>
        <a href="notification.php">Notifications</a>
    </nav>
    <div class="user-area">
        <span class="welcome">Hi, <?= htmlspecialchars($student_name) ?></span>
        <img src="../uploads/profile_pics/<?= htmlspecialchars($profile_pic) ?>?t=<?= time() ?>" class="avatar">
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<main class="main">
    <div class="status-card">
        <div class="card-banner">
            <h2>Certificate Request Status</h2>
            <p>Track the progress of your submitted certificate requests.</p>
        </div>
        <div class="card-body">

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert-success">✅ Request deleted successfully.</div>
            <?php endif; ?>

            <?php if ($requests->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date Filed</th>
                        <th>Semester</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $requests->fetch_assoc()):
                    $status_lower = strtolower($row['status']);
                    $badge = match($status_lower) {
                        'pending'  => 'badge-pending',
                        'approved' => 'badge-approved',
                        'released' => 'badge-released',
                        'rejected' => 'badge-rejected',
                        default    => ''
                    };
                ?>
                <tr>
                    <td><?= isset($row['request_date']) ? date('M d, Y', strtotime($row['request_date'])) : date('M d, Y') ?></td>
                    <td><strong style="color:#1e5bb8"><?= htmlspecialchars($row['semester']) ?> Sem</strong></td>
                    <td style="max-width:200px;color:#666"><?= htmlspecialchars($row['purpose'] ?? '—') ?></td>
                    <td><span class="badge <?= $badge ?>"><?= ucfirst($row['status']) ?></span></td>
                    <td>
                        <?php if (strtolower($row['status']) === 'pending'): ?>
                            <a href="request_status.php?delete_id=<?= $row['id'] ?>"
                               class="delete-btn"
                               onclick="return confirm('Cancel this request?')">🗑 Cancel</a>
                        <?php else: ?>
                            <span class="no-delete">Cannot cancel</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">No requests submitted yet.</div>
            <?php endif; ?>

        </div>
    </div>
</main>
</body>
</html>