<?php
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$student_name = htmlspecialchars($_SESSION['user']['name']);

// Fetch student stats
$taken_quizzes = $conn->query("SELECT COUNT(DISTINCT quiz_id) as count FROM results WHERE student_id = $student_id")->fetch()['count'];
$total_quizzes = $conn->query("SELECT COUNT(*) as count FROM quizzes")->fetch()['count'];
$pending_quizzes = $total_quizzes - $taken_quizzes;

$avg_score_result = $conn->query("SELECT AVG(score) as avg FROM results WHERE student_id = $student_id")->fetch();
$avg_score = $avg_score_result['avg'] ? round($avg_score_result['avg'], 1) : 0;

$assignments = $conn->query("SELECT COUNT(*) as count FROM submissions WHERE student_id = $student_id")->fetch()['count'];

// Recent quizzes
$recent_quizzes = $conn->query("
    SELECT q.*, r.score 
    FROM quizzes q
    LEFT JOIN results r ON q.id = r.quiz_id AND r.student_id = $student_id
    ORDER BY q.id DESC 
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Quiz System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --warning: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 8px 24px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s ease;
        }
        
        /* Student-specific sidebar */
        .student-sidebar {
            background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
        }
        
        .student-sidebar .sidebar-header h2 {
            color: white;
        }
        
        .student-sidebar .sidebar-header p {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .student-sidebar .sidebar-nav a {
            color: rgba(255, 255, 255, 0.8);
            border-left: 3px solid transparent;
        }
        
        .student-sidebar .sidebar-nav a:hover,
        .student-sidebar .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #60a5fa;
            padding-left: 25px;
        }
        
        .logout-btn {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #f8d7da;
        }
        
        .logout-btn:hover {
            background: rgba(220, 53, 69, 0.2);
            color: white;
        }
        
        /* Dashboard Styles */
        .welcome-student {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            padding: 30px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }
        
        .welcome-student::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
            background-size: 20px 20px;
            opacity: 0.3;
        }
        
        .welcome-student h1 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .welcome-student p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            cursor: pointer;
            border-top: 4px solid;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        
        .stat-card:nth-child(1) { border-color: #3b82f6; }
        .stat-card:nth-child(2) { border-color: #10b981; }
        .stat-card:nth-child(3) { border-color: #f59e0b; }
        .stat-card:nth-child(4) { border-color: #8b5cf6; }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 20px;
            color: white;
        }
        
        .stat-card:nth-child(1) .stat-icon { background: linear-gradient(135deg, #3b82f6, #60a5fa); }
        .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, #10b981, #34d399); }
        .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .stat-card:nth-child(4) .stat-icon { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            line-height: 1;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        /* Action Grid */
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .action-card {
            background: white;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-decoration: none;
            color: var(--dark);
            display: block;
            position: relative;
            overflow: hidden;
            border-left: 4px solid;
        }
        
        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }
        
        .action-card:nth-child(1) { border-left-color: #3b82f6; }
        .action-card:nth-child(2) { border-left-color: #10b981; }
        .action-card:nth-child(3) { border-left-color: #f59e0b; }
        .action-card:nth-child(4) { border-left-color: #8b5cf6; }
        
        .action-card::after {
            content: '→';
            position: absolute;
            right: 25px;
            top: 30px;
            font-size: 1.5rem;
            color: var(--primary);
            opacity: 0;
            transition: var(--transition);
        }
        
        .action-card:hover::after {
            opacity: 1;
            transform: translateX(5px);
        }
        
        .action-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 20px;
            color: white;
        }
        
        .action-card:nth-child(1) .action-icon { background: linear-gradient(135deg, #3b82f6, #60a5fa); }
        .action-card:nth-child(2) .action-icon { background: linear-gradient(135deg, #10b981, #34d399); }
        .action-card:nth-child(3) .action-icon { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .action-card:nth-child(4) .action-icon { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }
        
        .action-card h3 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .action-card p {
            color: var(--gray);
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        /* Content Sections */
        .content-section {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 30px;
            transition: var(--transition);
        }
        
        .content-section:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .section-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-header h2 i {
            color: var(--primary);
        }
        
        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            transition: var(--transition);
        }
        
        .view-all:hover {
            color: var(--secondary);
        }
        
        /* Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table thead {
            background: var(--gray-light);
        }
        
        .data-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        .data-table td {
            padding: 15px;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .data-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        /* Badges */
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-completed {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--gray-light);
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: var(--gray);
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .welcome-student h1 {
                font-size: 1.8rem;
            }
            
            .stats-grid,
            .action-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card,
            .action-card,
            .content-section {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<div class="sidebar student-sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-user-graduate"></i> Student Panel</h2>
        <p><?= $student_name ?></p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="active">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="take_quiz.php">
            <i class="fas fa-pencil-alt"></i>
            <span>Take Quiz</span>
        </a>
        <a href="quizzes.php">
            <i class="fas fa-list"></i>
            <span>Available Quizzes</span>
        </a>
        <a href="results.php">
            <i class="fas fa-chart-bar"></i>
            <span>View Results</span>
        </a>
        <a href="submit_assignment.php">
            <i class="fas fa-tasks"></i>
            <span>Submit Assignment</span>
        </a>
        <a href="../auth/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>

<!-- ===== TOGGLE BUTTON ===== -->
<button class="toggle-btn" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">
    <div class="container">
        <!-- Welcome Banner -->
        <div class="welcome-student">
            <h1>Welcome back, <?= $student_name ?>! 👋</h1>
            <p>Track your learning progress and take quizzes to improve your skills</p>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card" onclick="window.location='results.php'">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= $taken_quizzes ?></div>
                <div class="stat-label">Quizzes Completed</div>
            </div>
            
            <div class="stat-card" onclick="window.location='results.php'">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-number"><?= $avg_score ?></div>
                <div class="stat-label">Average Score</div>
            </div>
            
            <div class="stat-card" onclick="window.location='quizzes.php'">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?= $pending_quizzes ?></div>
                <div class="stat-label">Pending Quizzes</div>
            </div>
            
            <div class="stat-card" onclick="window.location='submit_assignment.php'">
                <div class="stat-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-number"><?= $assignments ?></div>
                <div class="stat-label">Assignments</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="section-header">
            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
        </div>
        
        <div class="action-grid">
            <a href="take_quiz.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-pencil-alt"></i>
                </div>
                <h3>Take a Quiz</h3>
                <p>Start a new quiz and test your knowledge with timed questions.</p>
            </a>
            
            <a href="quizzes.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-list"></i>
                </div>
                <h3>Available Quizzes</h3>
                <p>Browse all available quizzes and choose what to take next.</p>
            </a>
            
            <a href="results.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <h3>View Results</h3>
                <p>Check your previous quiz scores and track your progress.</p>
            </a>
            
            <a href="submit_assignment.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <h3>Submit Assignment</h3>
                <p>Upload your assignment files before the deadline.</p>
            </a>
        </div>
        
        <!-- Recent Activity -->
        <div class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-history"></i> Recent Quizzes</h2>
                <a href="quizzes.php" class="view-all">View All →</a>
            </div>
            
            <?php if ($recent_quizzes): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Quiz Title</th>
                                <th>Status</th>
                                <th>Your Score</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_quizzes as $quiz): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($quiz['title']) ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($quiz['score'] !== null): ?>
                                            <span class="badge badge-completed">Completed</span>
                                        <?php else: ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($quiz['score'] !== null): ?>
                                            <span style="font-weight: 600; color: var(--primary);"><?= $quiz['score'] ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--gray);">--</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($quiz['score'] !== null): ?>
                                            <a href="results.php" style="color: var(--primary); text-decoration: none;">
                                                <i class="fas fa-eye"></i> View Details
                                            </a>
                                        <?php else: ?>
                                            <a href="take_quiz.php?id=<?= $quiz['id'] ?>" style="color: var(--primary); text-decoration: none;">
                                                <i class="fas fa-play"></i> Start Quiz
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt"></i>
                    <h3>No quizzes available</h3>
                    <p>Check back later for available quizzes.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Links -->
        <div class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-link"></i> Quick Links</h2>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <!-- <a href="profile.php" class="btn" style="background: linear-gradient(135deg, #3b82f6, #60a5fa);">
                    <i class="fas fa-user"></i> My Profile
                </a>
                <a href="settings.php" class="btn" style="background: linear-gradient(135deg, #10b981, #34d399);">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <a href="help.php" class="btn" style="background: linear-gradient(135deg, #f59e0b, #fbbf24);">
                    <i class="fas fa-question-circle"></i> Help Center
                </a> -->
                <a href="../auth/logout.php" class="btn" style="background: linear-gradient(135deg, #ef4444, #dcbe26dc);">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Toggle Sidebar
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.toggle-btn');
    const icon = toggleBtn.querySelector('i');
    
    sidebar.classList.toggle('active');
    
    if (sidebar.classList.contains('active')) {
        icon.className = 'fas fa-times';
        toggleBtn.style.background = 'linear-gradient(135deg, #ef4444, #dc2626)';
    } else {
        icon.className = 'fas fa-bars';
        toggleBtn.style.background = 'linear-gradient(135deg, #3b82f6, #8b5cf6)';
    }
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.toggle-btn');
    
    if (window.innerWidth <= 768 && 
        !sidebar.contains(event.target) && 
        !toggleBtn.contains(event.target) && 
        sidebar.classList.contains('active')) {
        toggleSidebar();
    }
});

// Add active class to current page link
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.sidebar-nav a');
    
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage || (currentPage === '' && href === 'dashboard.php')) {
            link.classList.add('active');
        }
    });
});

// Smooth scrolling
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
</script>

</body>
</html>