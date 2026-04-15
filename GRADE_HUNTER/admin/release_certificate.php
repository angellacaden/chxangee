<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = (int) ($_GET['id'] ?? 0);
if ($id) {
    $stmt = $conn->prepare("UPDATE certificate_requests SET status='Released' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Certificate marked as Released.'];
}

header("Location: certificates.php");
exit();