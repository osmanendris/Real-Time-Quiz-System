<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit;
}

$student_name = htmlspecialchars($_SESSION['user']['name']);

// Fetch available quizzes
$quizzes = $conn->query("SELECT * FROM quizzes ORDER BY id DESC")->fetchAll();

// Check which quizzes student has already taken
$student_id = $_SESSION['user']['id'];
$taken_quizzes = $conn->query("SELECT quiz_id FROM results WHERE student_id = $student_id")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Quizzes</title>
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Header */
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #3b82f6;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        /* Stats */
        .stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            min-width: 150px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #3b82f6;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Quizzes Grid */
        .quizzes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        /* Quiz Card */
        .quiz-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .quiz-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        
        .quiz-header {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            padding: 20px;
        }
        
        .quiz-title {
            font-size: 1.4rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .quiz-body {
            padding: 25px;
        }
        
        .quiz-desc {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .quiz-meta {
            display: flex;
            justify-content: space-between;
            color: #888;
            font-size: 0.9rem;
            margin-bottom: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        /* Status Badge */
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-new {
            background: #10b981;
            color: white;
        }
        
        .status-taken {
            background: #f59e0b;
            color: white;
        }
        
        /* Buttons */
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            width: 100%;
            text-align: center;
        }
        
        .btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        
        .btn-taken {
            background: #6b7280;
        }
        
        .btn-taken:hover {
            background: #4b5563;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-top: 30px;
        }
        
        .empty-icon {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        .empty-state h2 {
            color: #64748b;
            margin-bottom: 10px;
        }
        
        /* Navigation */
        .nav {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .nav-btn {
            padding: 12px 25px;
            background: white;
            border: 2px solid #3b82f6;
            color: #3b82f6;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .nav-btn:hover {
            background: #3b82f6;
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .quizzes-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .stats {
                flex-direction: column;
                align-items: center;
            }
            
            .stat-card {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Navigation -->
    <div class="nav">
        <a href="dashboard.php" class="nav-btn">← Dashboard</a>
        <a href="results.php" class="nav-btn">📊 My Results</a>
    </div>
    
    <!-- Header -->
    <div class="header">
        <h1>📚 Available Quizzes</h1>
        <p>Welcome, <?= $student_name ?>! Test your knowledge with these quizzes</p>
    </div>
    
    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?= count($quizzes) ?></div>
            <div class="stat-label">Total Quizzes</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= count($taken_quizzes) ?></div>
            <div class="stat-label">Quizzes Taken</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= count($quizzes) - count($taken_quizzes) ?></div>
            <div class="stat-label">Available</div>
        </div>
    </div>
    
    <!-- Quizzes Grid -->
    <?php if ($quizzes): ?>
        <div class="quizzes-grid">
            <?php foreach ($quizzes as $quiz): ?>
                <?php 
                $is_taken = in_array($quiz['id'], $taken_quizzes);
                $questions_count = $conn->query("SELECT COUNT(*) FROM questions WHERE quiz_id = " . $quiz['id'])->fetchColumn();
                ?>
                
                <div class="quiz-card">
                    <!-- Status Badge -->
                    <div class="status-badge <?= $is_taken ? 'status-taken' : 'status-new' ?>">
                        <?= $is_taken ? '✓ Taken' : '🆕 New' ?>
                    </div>
                    
                    <!-- Quiz Header -->
                    <div class="quiz-header">
                        <div class="quiz-title"><?= htmlspecialchars($quiz['title']) ?></div>
                    </div>
                    
                    <!-- Quiz Body -->
                    <div class="quiz-body">
                        <?php if (!empty($quiz['description'])): ?>
                            <p class="quiz-desc"><?= htmlspecialchars($quiz['description']) ?></p>
                        <?php endif; ?>
                        
                        <div class="quiz-meta">
                            <span>📝 <?= $questions_count ?> Questions</span>
                            <?php if ($quiz['time_limit']): ?>
                                <span>⏱️ <?= $quiz['time_limit'] ?> min</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($is_taken): ?>
                            <a href="results.php" class="btn btn-taken">✓ View Result</a>
                        <?php else: ?>
                            <a href="take_quiz.php?id=<?= $quiz['id'] ?>" class="btn">▶️ Start Quiz</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <h2>No Quizzes Available</h2>
            <p style="color: #64748b; margin-bottom: 25px;">
                Check back later for new quizzes!
            </p>
            <a href="dashboard.php" class="btn" style="width: auto; display: inline-block;">
                ← Back to Dashboard
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
    // Add hover effects
    document.querySelectorAll('.quiz-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Filter taken/new quizzes
    function filterQuizzes(type) {
        const cards = document.querySelectorAll('.quiz-card');
        cards.forEach(card => {
            const isTaken = card.querySelector('.status-taken');
            
            if (type === 'all') {
                card.style.display = 'block';
            } else if (type === 'new' && !isTaken) {
                card.style.display = 'block';
            } else if (type === 'new' && isTaken) {
                card.style.display = 'none';
            } else if (type === 'taken' && isTaken) {
                card.style.display = 'block';
            } else if (type === 'taken' && !isTaken) {
                card.style.display = 'none';
            }
        });
    }
</script>

</body>
</html>