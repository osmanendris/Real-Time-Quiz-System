<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_POST['create'])) {
    $title = $_POST['title'];
    $description = $_POST['description'] ?? '';
    $time = $_POST['time'] ?? 30;
    $teacher_id = $_SESSION['user']['id'];
    
    // Fix: Check table structure first
    try {
        // Check if description column exists
        $check = $conn->query("SHOW COLUMNS FROM quizzes LIKE 'description'")->fetch();
        
        if ($check) {
            // Table has description column
            $stmt = $conn->prepare("INSERT INTO quizzes (title, description, time_limit, teacher_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $description, $time, $teacher_id]);
        } else {
            // Table doesn't have description column
            $stmt = $conn->prepare("INSERT INTO quizzes (title, time_limit, teacher_id) VALUES (?, ?, ?)");
            $stmt->execute([$title, $time, $teacher_id]);
        }
        
        $quiz_id = $conn->lastInsertId();
        header("Location: add_questions.php?quiz_id=" . $quiz_id);
        exit;
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Quiz</title>
    <style>
        body{font-family:Arial;background:#f5f7fa;margin:0;padding:20px;}
        .container{max-width:600px;margin:40px auto;background:white;padding:30px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.1);}
        h1{color:#3b82f6;margin-bottom:25px;padding-bottom:15px;border-bottom:2px solid #e2e8f0;}
        .form-group{margin-bottom:20px;}
        label{display:block;margin-bottom:8px;font-weight:600;color:#1e293b;}
        input,textarea{width:100%;padding:12px;border:2px solid #e2e8f0;border-radius:8px;font-size:16px;}
        input:focus,textarea:focus{outline:none;border-color:#3b82f6;}
        textarea{height:100px;resize:vertical;}
        .btn{background:#3b82f6;color:white;border:none;padding:14px 28px;border-radius:8px;font-size:16px;cursor:pointer;width:100%;}
        .btn:hover{background:#2563eb;}
        .error{background:#fee;color:#c00;padding:12px;border-radius:6px;margin-bottom:20px;}
    </style>
</head>
<body>

<div class="container">
    <h1><i class="fas fa-plus-circle"></i> Create New Quiz</h1>
    
    <?php if(isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label>Quiz Title</label>
            <input type="text" name="title" placeholder="Enter quiz title" required>
        </div>
        
        <div class="form-group">
            <label>Description (Optional)</label>
            <textarea name="description" placeholder="Describe the quiz..."></textarea>
        </div>
        
        <div class="form-group">
            <label>Time Limit (minutes)</label>
            <input type="number" name="time" value="30" min="1" max="300">
        </div>
        
        <button type="submit" name="create" class="btn">
            <i class="fas fa-save"></i> Create Quiz
        </button>
    </form>
</div>

<script>
    // Focus on title field
    document.querySelector('input[name="title"]').focus();
</script>

</body>
</html>