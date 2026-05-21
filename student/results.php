<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// Fetch student results with created_at
$stmt = $conn->prepare("
    SELECT r.score, r.created_at, q.title, 
           (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as total_questions
    FROM results r
    JOIN quizzes q ON r.quiz_id = q.id
    WHERE r.student_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$student_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_quizzes = count($results);
$total_score = 0;
$highest_score = 0;
$lowest_score = 100;

foreach ($results as $r) {
    $percentage = ($r['score'] / $r['total_questions']) * 100;
    $total_score += $percentage;
    if ($percentage > $highest_score) $highest_score = $percentage;
    if ($percentage < $lowest_score) $lowest_score = $percentage;
}

$average_score = $total_quizzes > 0 ? round($total_score / $total_quizzes, 1) : 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Your Results</title>
    <style>
        body{font:Arial;background:#f8fafc;margin:0;padding:20px;}
        .container{max-width:1000px;margin:auto;}
        h1{color:#333;margin-bottom:30px;}
        
        /* Stats Cards */
        .stats{display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:15px;margin-bottom:30px;}
        .stat-card{background:white;padding:20px;border-radius:10px;text-align:center;box-shadow:0 3px 10px #0001;}
        .stat-number{font-size:36px;font-weight:bold;color:#3b82f6;margin:10px 0;}
        .stat-label{color:#666;}
        
        /* Results Table */
        .results-box{background:white;border-radius:10px;padding:25px;box-shadow:0 5px 15px #0001;}
        table{width:100%;border-collapse:collapse;margin-top:10px;}
        th{background:#3b82f6;color:white;padding:15px;text-align:left;}
        td{padding:15px;border-bottom:1px solid #e2e8f0;}
        tr:hover{background:#f8fafc;}
        
        /* Score Badges */
        .score{display:inline-block;padding:6px 12px;border-radius:20px;font-weight:bold;min-width:60px;text-align:center;}
        .excellent{background:#d1fae5;color:#065f46;}
        .good{background:#fef3c7;color:#92400e;}
        .average{background:#fef3c7;color:#92400e;}
        .poor{background:#fee2e2;color:#991b1b;}
        
        /* Empty State */
        .empty{padding:50px;text-align:center;color:#666;}
        .btn{background:#3b82f6;color:white;padding:12px 25px;border:none;border-radius:6px;text-decoration:none;display:inline-block;margin-top:15px;}
        .btn:hover{background:#2563eb;}
        
        /* Back Link */
        .back-link{display:inline-block;margin-top:30px;color:#3b82f6;}
        
        @media(max-width:768px){.stats{grid-template-columns:1fr;} table{font-size:14px;} th,td{padding:10px;}}
    </style>
</head>
<body>

<div class="container">
    <h1>📊 Your Quiz Results</h1>
    
    <!-- Statistics -->
    <?php if($results): ?>
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= $total_quizzes ?></div>
                <div class="stat-label">Quizzes Taken</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $average_score ?>%</div>
                <div class="stat-label">Average Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= round($highest_score) ?>%</div>
                <div class="stat-label">Highest Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= round($lowest_score) ?>%</div>
                <div class="stat-label">Lowest Score</div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Results Table -->
    <div class="results-box">
        <h2 style="margin-top:0;">Quiz History</h2>
        
        <?php if($results): ?>
            <table>
                <thead>
                    <tr>
                        <th>Quiz</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($results as $r): 
                        $percentage = $r['total_questions'] > 0 ? round(($r['score'] / $r['total_questions']) * 100, 1) : 0;
                        $score_class = $percentage >= 80 ? 'excellent' : ($percentage >= 60 ? 'good' : ($percentage >= 40 ? 'average' : 'poor'));
                        $date = date('M d, Y', strtotime($r['created_at'] ?? 'now'));
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($r['title']) ?></td>
                            <td><?= $r['score'] ?>/<?= $r['total_questions'] ?></td>
                            <td>
                                <span class="score <?= $score_class ?>">
                                    <?= $percentage ?>%
                                </span>
                            </td>
                            <td><?= $date ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty">
                <p style="font-size:48px;margin:20px;">📊</p>
                <h3>No results yet</h3>
                <p>Take some quizzes to see your results here</p>
                <a href="quizzes.php" class="btn">Take a Quiz</a>
            </div>
        <?php endif; ?>
    </div>
    
    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
</div>

</body>
</html>