<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id         = (int) ($_GET['id'] ?? 0);
$student_id = (int) ($_GET['student_id'] ?? 0);

if ($id) {
    $stmt = $conn->prepare("DELETE FROM grades WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Grade record deleted.'];
}

header("Location: grade_input.php?student_id=$student_id");
exit();
