<?php
session_start();
require '../config/db.php';

if(!isset($_SESSION['user']) || $_SESSION['role'] != 'student'){
    header("Location: ../login.php"); exit();
}

$student_id = $_SESSION['id'];
$student_name = $_SESSION['user'];
$profile_pic = $_SESSION['profile_pic'] ?? 'default.jpg';

$query = mysqli_query($conn, "SELECT * FROM certificate_requests WHERE student_id='$student_id' ORDER BY id DESC");
$notif_count = mysqli_num_rows($query);
mysqli_data_seek($query, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications — OLSHCO</title>
    <link rel="stylesheet" href="student_style.css">
    <style>
        .main { align-items: flex-start; padding: 40px 20px; }

        .notif-wrap {
            width: 100%;
            max-width: 720px;
            margin: auto;
        }

        /* ── HEADER CARD ── */
        .notif-header {
            background: #8B0000;
            border-radius: 16px 16px 0 0;
            padding: 24px 28px 18px;
        }

        .notif-header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .notif-header h2 {
            font-family: 'Playfair Display', serif;
            color: #fff;
            font-size: 22px;
            font-weight: 700;
            margin: 0;
        }

        .notif-badge {
            background: rgba(255,255,255,0.18);
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            padding: 3px 12px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.28);
        }

        .notif-header p {
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            margin: 0;
        }

        /* ── FILTER TABS ── */
        .notif-tabs {
            background: #6e0000;
            display: flex;
            padding: 0 28px;
            gap: 0;
            border-bottom: 1px solid rgba(255,255,255,0.12);
        }

        .notif-tab {
            color: rgba(255,255,255,0.55);
            font-size: 13px;
            font-weight: 500;
            padding: 11px 16px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: color 0.15s, border-color 0.15s;
            user-select: none;
            text-decoration: none;
        }

        .notif-tab:hover { color: rgba(255,255,255,0.85); }
        .notif-tab.active { color: #fff; border-bottom-color: #fff; }

        /* ── BODY ── */
        .notif-body {
            background: #f0eeea;
            border-radius: 0 0 16px 16px;
            padding: 20px 24px 28px;
            border: 1px solid rgba(0,0,0,0.08);
            border-top: none;
            min-height: 200px;
        }

        /* ── NOTIFICATION CARD ── */
        .notif-card {
            background: #fff;
            border-radius: 12px;
            padding: 16px 18px;
            margin-bottom: 12px;
            border-left: 4px solid #8B0000;
            border: 1px solid rgba(0,0,0,0.07);
            border-left: 4px solid #8B0000;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: box-shadow 0.18s, transform 0.18s;
            animation: nIn 0.3s ease both;
        }

        .notif-card:last-child { margin-bottom: 0; }
        .notif-card:hover { box-shadow: 0 5px 18px rgba(0,0,0,0.10); transform: translateY(-2px); }

        .notif-card.status-approved { border-left-color: #28a745; }
        .notif-card.status-rejected { border-left-color: #dc3545; }
        .notif-card.status-pending  { border-left-color: #ffc107; }

        @keyframes nIn {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .notif-card:nth-child(1) { animation-delay: 0.04s; }
        .notif-card:nth-child(2) { animation-delay: 0.09s; }
        .notif-card:nth-child(3) { animation-delay: 0.14s; }
        .notif-card:nth-child(4) { animation-delay: 0.19s; }
        .notif-card:nth-child(5) { animation-delay: 0.24s; }

        /* ── CARD INNER ── */
        .card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }

        .card-icon-wrap { display: flex; align-items: flex-start; gap: 11px; }

        .card-icon {
            width: 38px; height: 38px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .icon-approved { background: #d4edda; }
        .icon-rejected { background: #f8d7da; }
        .icon-pending  { background: #fff3cd; }

        .card-text {}
        .card-msg { font-size: 14px; color: #222; line-height: 1.55; margin: 0 0 3px; }
        .card-msg strong { font-weight: 600; color: #8B0000; }
        .card-meta { font-size: 12px; color: #999; margin: 0; }

        /* ── STATUS PILL ── */
        .status-pill {
            flex-shrink: 0;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 20px;
            margin-top: 2px;
            white-space: nowrap;
        }

        .pill-approved { background: #d4edda; color: #155724; border: 1px solid #b0dbb8; }
        .pill-rejected { background: #f8d7da; color: #721c24; border: 1px solid #f0b8bd; }
        .pill-pending  { background: #fff3cd; color: #856404; border: 1px solid #ffe08a; }

        /* ── REMARKS ── */
        .card-remark {
            background: #f9f5f5;
            border-left: 3px solid #ddd;
            border-radius: 0;
            padding: 9px 13px;
            font-size: 13px;
            color: #555;
            margin-bottom: 10px;
            line-height: 1.55;
        }

        .card-remark strong { color: #333; font-weight: 600; }

        /* ── FOOTER ── */
        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-date { font-size: 12px; color: #bbb; }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 56px 20px;
        }

        .empty-ring {
            width: 60px; height: 60px;
            border-radius: 50%;
            border: 2px solid #ddd;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            font-size: 24px;
            opacity: 0.35;
        }

        .empty-state p { font-size: 15px; color: #aaa; margin: 0 0 4px; }
        .empty-state small { font-size: 13px; color: #ccc; }

        /* ── JS FILTER ── */
        .notif-card[data-hidden="true"] { display: none; }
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
        <a href="request_status.php">Status</a>
        <a href="notification.php" class="active">Notifications</a>
    </nav>
    <div class="user-area">
        <span class="welcome">Hi, <?= htmlspecialchars($student_name) ?></span>
        <img src="../uploads/profile_pics/<?= htmlspecialchars($profile_pic) ?>?t=<?= time() ?>" class="avatar">
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<main class="main">
    <div class="notif-wrap">

        <!-- Header -->
        <div class="notif-header">
            <div class="notif-header-top">
                <h2>Notifications</h2>
                <span class="notif-badge" id="badge-count">
                    <?= $notif_count ?> update<?= $notif_count != 1 ? 's' : '' ?>
                </span>
            </div>
            <p>Your certificate request updates will appear here.</p>
        </div>

        <!-- Filter Tabs -->
        <div class="notif-tabs">
            <span class="notif-tab active" onclick="filterNotif(this, 'all')">All</span>
            <span class="notif-tab" onclick="filterNotif(this, 'pending')">Pending</span>
            <span class="notif-tab" onclick="filterNotif(this, 'approved')">Approved</span>
            <span class="notif-tab" onclick="filterNotif(this, 'rejected')">Rejected</span>
        </div>

        <!-- Cards -->
        <div class="notif-body" id="notif-list">

            <?php if($notif_count > 0):
                mysqli_data_seek($query, 0);
                while($row = mysqli_fetch_assoc($query)):
                    $status = strtolower($row['status']);

                    $pill_class = match($status) {
                        'approved' => 'pill-approved',
                        'rejected' => 'pill-rejected',
                        default    => 'pill-pending',
                    };

                    $card_class = match($status) {
                        'approved' => 'status-approved',
                        'rejected' => 'status-rejected',
                        default    => 'status-pending',
                    };

                    $icon = match($status) {
                        'approved' => ['icon-approved', '✓'],
                        'rejected' => ['icon-rejected', '✕'],
                        default    => ['icon-pending',  '⏳'],
                    };
            ?>
            <div class="notif-card <?= $card_class ?>" data-status="<?= $status ?>">
                <div class="card-top">
                    <div class="card-icon-wrap">
                        <div class="card-icon <?= $icon[0] ?>"><?= $icon[1] ?></div>
                        <div class="card-text">
                            <p class="card-msg">
                                Your <strong><?= htmlspecialchars($row['semester']) ?> Sem</strong>
                                certificate request has been
                                <strong><?= htmlspecialchars($row['status']) ?></strong>.
                            </p>
                            <p class="card-meta">Certificate Request &middot; <?= htmlspecialchars($row['semester']) ?> Semester</p>
                        </div>
                    </div>
                    <span class="status-pill <?= $pill_class ?>"><?= htmlspecialchars($row['status']) ?></span>
                </div>

                <?php if(!empty($row['remarks'])): ?>
                    <div class="card-remark">
                        <strong>Admin Note:</strong> <?= htmlspecialchars($row['remarks']) ?>
                    </div>
                <?php endif; ?>

                <div class="card-footer">
                    <span class="card-date"><?= date('M d, Y', strtotime($row['request_date'])) ?></span>
                </div>
            </div>
            <?php endwhile; ?>

            <!-- Empty state (shown via JS when filter has no results) -->
            <div class="empty-state" id="empty-filter" style="display:none;">
                <div class="empty-ring">○</div>
                <p>No notifications here.</p>
                <small>Try a different filter.</small>
            </div>

            <?php else: ?>
            <div class="empty-state">
                <div class="empty-ring"</div>
                <p>No notifications yet.</p>
                <small>You'll see certificate request updates here.</small>
            </div>
            <?php endif; ?>

        </div><!-- /notif-body -->
    </div><!-- /notif-wrap -->
</main>

<script>
function filterNotif(el, status) {
    document.querySelectorAll('.notif-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');

    const cards = document.querySelectorAll('.notif-card');
    let visible = 0;

    cards.forEach(c => {
        const show = status === 'all' || c.dataset.status === status;
        c.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    const emptyEl = document.getElementById('empty-filter');
    if (emptyEl) emptyEl.style.display = visible === 0 ? 'block' : 'none';

    const badge = document.getElementById('badge-count');
    if (badge) badge.textContent = visible + (visible === 1 ? ' update' : ' updates');
}
</script>

</body>
</html>
