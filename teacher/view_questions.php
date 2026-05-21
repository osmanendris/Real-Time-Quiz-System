<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

// Fetch all questions with quiz titles
$questions = $conn->query("
    SELECT q.*, qu.title as quiz_title 
    FROM questions q 
    JOIN quizzes qu ON q.quiz_id = qu.id 
    ORDER BY q.id DESC
")->fetchAll();

// Handle delete
if (isset($_GET['delete'])) {
    $question_id = (int)$_GET['delete'];
    $conn->prepare("DELETE FROM questions WHERE id = ?")->execute([$question_id]);
    header("Location: view_questions.php?msg=Question deleted");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Questions - Teacher</title>
    <style>
        body{font:Arial;background:#f8fafc;margin:0;padding:20px;}
        .container{max-width:1200px;margin:auto;}
        .header{margin-bottom:30px;}
        h1{color:#333;margin-bottom:10px;}
        .subtitle{color:#666;}
        .alert{padding:12px;border-radius:8px;margin-bottom:20px;}
        .success{background:#d1fae5;color:#065f46;}
        .actions{display:flex;gap:15px;margin-bottom:25px;flex-wrap:wrap;}
        .search{flex:1;max-width:400px;position:relative;}
        .search input{width:100%;padding:12px 40px;border:1px solid #ddd;border-radius:8px;}
        .search i{position:absolute;left:15px;top:14px;color:#999;}
        .btn{padding:12px 20px;border:none;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-block;}
        .btn-primary{background:#3b82f6;color:white;}
        .btn-outline{background:white;border:2px solid #3b82f6;color:#3b82f6;}
        table{width:100%;border-collapse:collapse;background:white;border-radius:10px;overflow:hidden;box-shadow:0 3px 10px #0001;}
        th{background:#f1f5f9;padding:15px;text-align:left;font-weight:600;}
        td{padding:15px;border-bottom:1px solid #e2e8f0;}
        tr:hover{background:#f8fafc;}
        .question{max-width:300px;overflow:hidden;text-overflow:ellipsis;}
        .correct{background:#d1fae5;color:#065f46;padding:4px 10px;border-radius:4px;font-weight:bold;}
        .actions-cell{display:flex;gap:5px;}
        .btn-sm{padding:6px 12px;font-size:14px;}
        .btn-edit{background:#10b981;color:white;}
        .btn-delete{background:#ef4444;color:white;}
        .empty{padding:50px;text-align:center;color:#666;}
        @media(max-width:768px){.actions{flex-direction:column;} .search{max-width:100%;} table{font-size:14px;} .question{max-width:150px;}}
    </style>
</head>
<body>

<div class="container">
    <!-- Header -->
    <div class="header">
        <h1>📝 View All Questions</h1>
        <p class="subtitle">Manage questions from all quizzes</p>
    </div>
    
    <!-- Messages -->
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert success">✅ <?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>
    
    <!-- Actions -->
    <div class="actions">
        <div class="search">
            <i>🔍</i>
            <input type="text" id="search" placeholder="Search questions...">
        </div>
        <a href="add_questions.php" class="btn btn-primary">➕ Add Question</a>
        <a href="dashboard.php" class="btn btn-outline">← Dashboard</a>
    </div>
    
    <!-- Questions Table -->
    <?php if($questions): ?>
        <table id="questionsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Question</th>
                    <th>Quiz</th>
                    <th>Options</th>
                    <th>Correct</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($questions as $q): ?>
                    <tr>
                        <td>#<?= $q['id'] ?></td>
                        <td class="question" title="<?= htmlspecialchars($q['question']) ?>">
                            <?= htmlspecialchars(substr($q['question'], 0, 50)) ?>
                            <?= strlen($q['question']) > 50 ? '...' : '' ?>
                        </td>
                        <td><?= htmlspecialchars($q['quiz_title']) ?></td>
                        <td>
                            <small style="color:#666">
                                A: <?= htmlspecialchars(substr($q['option_a'], 0, 15)) ?>...
                            </small>
                        </td>
                        <td><span class="correct"><?= $q['correct_option'] ?></span></td>
                        <td class="actions-cell">
                            <a href="edit_question.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-edit">✏️ Edit</a>
                            <a href="?delete=<?= $q['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Delete this question?')">🗑️ Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty">
            <p style="font-size:48px;margin:20px">❓</p>
            <h3>No questions found</h3>
            <p>Add your first question to get started</p>
            <a href="add_questions.php" class="btn btn-primary" style="margin-top:15px">➕ Add Question</a>
        </div>
    <?php endif; ?>
</div>

<script>
    // Search functionality
    document.getElementById('search').addEventListener('input', function() {
        const search = this.value.toLowerCase();
        const rows = document.querySelectorAll('#questionsTable tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(search) ? '' : 'none';
        });
    });
    
    // Focus on search field
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('search').focus();
    });
</script>

</body>
</html>