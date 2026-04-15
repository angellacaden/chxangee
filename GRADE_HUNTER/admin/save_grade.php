<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_POST['student_id'];
$edit_id = $_POST['edit_id'] ?? '';

$subject_code = $_POST['subject_code'];
$subject = $_POST['subject'];
$grade = $_POST['grade'];
$semester = $_POST['semester'];

if($edit_id){
    // UPDATE
    $stmt = $conn->prepare("UPDATE grades SET subject_code=?, subject=?, grade=?, semester=? WHERE id=?");
    $stmt->bind_param("ssssi", $subject_code, $subject, $grade, $semester, $edit_id);
    $stmt->execute();
} else {
    // INSERT
    $stmt = $conn->prepare("INSERT INTO grades (student_id, course, subject_code, subject, grade, semester) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $student_id, $_SESSION['course'], $subject_code, $subject, $grade, $semester);
    $stmt->execute();
}

header("Location: grade_input.php?student_id=$student_id");
exit();