<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

// Fetch all results with student names and quiz titles
$results = $conn->query("
    SELECT r.*, u.name as student_name, u.email, q.title as quiz_title
    FROM results r
    JOIN users u ON r.student_id = u.id
    JOIN quizzes q ON r.quiz_id = q.id
    ORDER BY r.created_at DESC
")->fetchAll();

// Calculate statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch()['count'];
$total_quizzes = $conn->query("SELECT COUNT(*) as count FROM quizzes")->fetch()['count'];
$total_results = count($results);
$average_score = 0;

if ($total_results > 0) {
    $total_score = 0;
    foreach ($results as $r) {
        $total_score += $r['score'];
    }
    $average_score = round($total_score / $total_results, 1);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Results - Teacher</title>
    <style>
        body{font:Arial;background:#f8fafc;margin:0;padding:20px;}
        .container{max-width:1200px;margin:auto;}
        .header{margin-bottom:30px;}
        h1{color:#333;margin-bottom:10px;}
        .subtitle{color:#666;}
        
        /* Stats */
        .stats{display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:15px;margin-bottom:30px;}
        .stat-card{background:white;padding:20px;border-radius:10px;text-align:center;box-shadow:0 3px 10px #0001;}
        .stat-number{font-size:36px;font-weight:bold;color:#3b82f6;margin:10px 0;}
        .stat-label{color:#666;}
        
        /* Filters */
        .filters{background:white;padding:20px;border-radius:10px;margin-bottom:25px;box-shadow:0 3px 10px #0001;}
        .filter-row{display:flex;gap:15px;flex-wrap:wrap;}
        .filter-group{flex:1;}
        label{display:block;margin-bottom:8px;font-weight:600;color:#333;}
        select, input{padding:10px;width:100%;border:1px solid #ddd;border-radius:6px;}
        
        /* Results Table */
        table{width:100%;border-collapse:collapse;background:white;border-radius:10px;overflow:hidden;box-shadow:0 3px 10px #0001;}
        th{background:#f1f5f9;padding:15px;text-align:left;font-weight:600;}
        td{padding:15px;border-bottom:1px solid #e2e8f0;}
        tr:hover{background:#f8fafc;}
        
        /* Score Badges */
        .score{display:inline-block;padding:6px 12px;border-radius:20px;font-weight:bold;min-width:60px;text-align:center;}
        .high{background:#d1fae5;color:#065f46;}
        .medium{background:#fef3c7;color:#92400e;}
        .low{background:#fee2e2;color:#991b1b;}
        
        .empty{padding:50px;text-align:center;color:#666;}
        .btn{padding:12px 20px;border:none;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-block;}
        .btn-primary{background:#3b82f6;color:white;}
        .btn-outline{background:white;border:2px solid #3b82f6;color:#3b82f6;}
        
        @media(max-width:768px){.stats{grid-template-columns:1fr;} .filter-row{flex-direction:column;} table{font-size:14px;}}
    </style>
</head>
<body>

<div class="container">
    <!-- Header -->
    <div class="header">
        <h1>📊 Student Results</h1>
        <p class="subtitle">View all quiz results and performance analytics</p>
    </div>
    
    <!-- Statistics -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?= $total_results ?></div>
            <div class="stat-label">Total Attempts</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_students ?></div>
            <div class="stat-label">Students</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $average_score ?></div>
            <div class="stat-label">Avg Score</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_quizzes ?></div>
            <div class="stat-label">Quizzes</div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="filters">
        <h3 style="margin-top:0;">Filter Results</h3>
        <div class="filter-row">
            <div class="filter-group">
                <label>Search Student</label>
                <input type="text" id="searchStudent" placeholder="Search by student name...">
            </div>
            <div class="filter-group">
                <label>Search Quiz</label>
                <input type="text" id="searchQuiz" placeholder="Search by quiz title...">
            </div>
            <div class="filter-group">
                <label>Sort By</label>
                <select id="sortBy">
                    <option value="date">Date (Newest)</option>
                    <option value="score_high">Score (High to Low)</option>
                    <option value="score_low">Score (Low to High)</option>
                    <option value="name">Student Name</option>
                </select>
            </div>
        </div>
    </div>
    
    <!-- Results Table -->
    <?php if($results): ?>
        <table id="resultsTable">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($results as $r): 
                    $score_class = $r['score'] >= 8 ? 'high' : ($r['score'] >= 5 ? 'medium' : 'low');
                    $date = date('M d, Y h:i A', strtotime($r['created_at'] ?? 'now'));
                ?>
                    <tr>
                        <td><?= htmlspecialchars($r['student_name']) ?></td>
                        <td><?= htmlspecialchars($r['email']) ?></td>
                        <td><?= htmlspecialchars($r['quiz_title']) ?></td>
                        <td>
                            <span class="score <?= $score_class ?>">
                                <?= $r['score'] ?>
                            </span>
                        </td>
                        <td><?= $date ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty">
            <p style="font-size:48px;margin:20px">📊</p>
            <h3>No results yet</h3>
            <p>Students haven't taken any quizzes yet</p>
        </div>
    <?php endif; ?>
    
    <!-- Back Button -->
    <div style="margin-top:30px;">
        <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
    </div>
</div>

<script>
    // Filter functionality
    const searchStudent = document.getElementById('searchStudent');
    const searchQuiz = document.getElementById('searchQuiz');
    const sortBy = document.getElementById('sortBy');
    const rows = document.querySelectorAll('#resultsTable tbody tr');
    
    function filterResults() {
        const studentFilter = searchStudent.value.toLowerCase();
        const quizFilter = searchQuiz.value.toLowerCase();
        const sortValue = sortBy.value;
        
        let visibleRows = [];
        
        // Filter rows
        rows.forEach(row => {
            const studentName = row.cells[0].textContent.toLowerCase();
            const quizTitle = row.cells[2].textContent.toLowerCase();
            
            if (studentName.includes(studentFilter) && quizTitle.includes(quizFilter)) {
                row.style.display = '';
                visibleRows.push(row);
            } else {
                row.style.display = 'none';
            }
        });
        
        // Sort rows
        const tbody = document.querySelector('#resultsTable tbody');
        visibleRows.sort((a, b) => {
            switch(sortValue) {
                case 'date':
                    return 0; // Already sorted by date in PHP
                case 'score_high':
                    const scoreA = parseInt(a.cells[3].querySelector('.score').textContent);
                    const scoreB = parseInt(b.cells[3].querySelector('.score').textContent);
                    return scoreB - scoreA;
                case 'score_low':
                    const scoreC = parseInt(a.cells[3].querySelector('.score').textContent);
                    const scoreD = parseInt(b.cells[3].querySelector('.score').textContent);
                    return scoreC - scoreD;
                case 'name':
                    const nameA = a.cells[0].textContent.toLowerCase();
                    const nameB = b.cells[0].textContent.toLowerCase();
                    return nameA.localeCompare(nameB);
                default:
                    return 0;
            }
        });
        
        // Reorder rows
        visibleRows.forEach(row => tbody.appendChild(row));
    }
    
    // Add event listeners
    searchStudent.addEventListener('input', filterResults);
    searchQuiz.addEventListener('input', filterResults);
    sortBy.addEventListener('change', filterResults);
    
    // Focus on search field
    document.addEventListener('DOMContentLoaded', function() {
        searchStudent.focus();
    });
</script>

</body>
</html>