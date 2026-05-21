<?php
include("../config/db.php");
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$results = $conn->query("
    SELECT r.*, q.title as quiz_title, u.name as student_name 
    FROM results r 
    JOIN quizzes q ON r.quiz_id = q.id 
    JOIN users u ON r.student_id = u.id 
    WHERE q.teacher_id = $teacher_id
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<!-- Table showing quiz results with filtering options -->