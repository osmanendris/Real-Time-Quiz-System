<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$teacher_name = htmlspecialchars($_SESSION['user']['name']);

// Fetch statistics - CHECKING IF COLUMNS EXIST FIRST
try {
    // Check if teacher_id column exists in quizzes table
    $check_column = $conn->query("SHOW COLUMNS FROM quizzes LIKE 'teacher_id'")->fetch();
    
    if ($check_column) {
        // Column exists, use teacher_id in query
        $quiz_count = $conn->query("SELECT COUNT(*) as count FROM quizzes WHERE teacher_id = $teacher_id")->fetch()['count'];
        $question_count = $conn->query("
            SELECT COUNT(*) as count FROM questions q 
            JOIN quizzes qu ON q.quiz_id = qu.id 
            WHERE qu.teacher_id = $teacher_id
        ")->fetch()['count'];
        
        $recent_quizzes = $conn->query("
            SELECT q.*, COUNT(qu.id) as question_count
            FROM quizzes q
            LEFT JOIN questions qu ON q.id = qu.quiz_id
            WHERE q.teacher_id = $teacher_id
            GROUP BY q.id
            ORDER BY q.created_at DESC 
            LIMIT 5
        ")->fetchAll();
        
        $recent_results = $conn->query("
            SELECT r.*, u.name as student_name, q.title as quiz_title
            FROM results r
            JOIN users u ON r.student_id = u.id
            JOIN quizzes q ON r.quiz_id = q.id
            WHERE q.teacher_id = $teacher_id
            ORDER BY r.created_at DESC 
            LIMIT 5
        ")->fetchAll();
    } else {
        // Column doesn't exist, show all quizzes (or use user_id instead)
        $quiz_count = $conn->query("SELECT COUNT(*) as count FROM quizzes")->fetch()['count'];
        $question_count = $conn->query("SELECT COUNT(*) as count FROM questions")->fetch()['count'];
        
        $recent_quizzes = $conn->query("
            SELECT q.*, COUNT(qu.id) as question_count
            FROM quizzes q
            LEFT JOIN questions qu ON q.id = qu.quiz_id
            GROUP BY q.id
            ORDER BY q.id DESC 
            LIMIT 5
        ")->fetchAll();
        
        $recent_results = $conn->query("
            SELECT r.*, u.name as student_name, q.title as quiz_title
            FROM results r
            JOIN users u ON r.student_id = u.id
            JOIN quizzes q ON r.quiz_id = q.id
            ORDER BY r.id DESC 
            LIMIT 5
        ")->fetchAll();
    }
} catch (Exception $e) {
    // Fallback if any query fails
    $quiz_count = 0;
    $question_count = 0;
    $recent_quizzes = [];
    $recent_results = [];
}

// Always available counts
$student_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch()['count'];
$assignment_count = $conn->query("SELECT COUNT(*) as count FROM assignments")->fetch()['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Quiz System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="teacher-dashboard">

<!-- ===== SIDEBAR ===== -->
<div class="sidebar teacher-sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-chalkboard-teacher"></i> Teacher Panel</h2>
        <p><?= $teacher_name ?></p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="active">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="create_quiz.php">
            <i class="fas fa-plus-circle"></i>
            <span>Create Quiz</span>
        </a>
        <a href="view_quizzes.php">
            <i class="fas fa-list"></i>
            <span>View Quizzes</span>
        </a>
        <a href="view_questions.php">
            <i class="fas fa-question-circle"></i>
            <span>View Questions</span>
        </a>
        <a href="assignments.php">
            <i class="fas fa-tasks"></i>
            <span>Assignments</span>
        </a>
        <a href="view_results.php">
            <i class="fas fa-chart-bar"></i>
            <span>View Results</span>
        </a>
        <a href="students.php">
            <i class="fas fa-users"></i>
            <span>Students</span>
        </a>
    </nav>
    
    <!-- Applications Menu Button -->
    <button class="apps-menu-btn" id="appsMenuBtn">
        <i class="fas fa-th-large"></i>
        <span>Applications Menu</span>
        <i class="fas fa-chevron-down"></i>
    </button>
    
    <!-- Applications Menu -->
    <div class="apps-menu" id="appsMenu">
        <div class="apps-grid">
            <a href="create_quiz.php" class="app-item" title="Create New Quiz">
                <i class="fas fa-plus"></i>
                <span class="app-label">Create Quiz</span>
            </a>
            <a href="add_questions.php" class="app-item" title="Add Questions">
                <i class="fas fa-question"></i>
                <span class="app-label">Add Questions</span>
            </a>
            <a href="view_quizzes.php" class="app-item" title="View Quizzes">
                <i class="fas fa-list"></i>
                <span class="app-label">View Quizzes</span>
            </a>
            <a href="edit_quiz.php" class="app-item" title="Edit Quiz">
                <i class="fas fa-edit"></i>
                <span class="app-label">Edit Quiz</span>
            </a>
            <a href="assignments.php" class="app-item" title="Assignments">
                <i class="fas fa-book"></i>
                <span class="app-label">Assignments</span>
            </a>
            <a href="view_results.php" class="app-item" title="Results">
                <i class="fas fa-chart-line"></i>
                <span class="app-label">Results</span>
            </a>
            <a href="students.php" class="app-item" title="Students">
                <i class="fas fa-users"></i>
                <span class="app-label">Students</span>
            </a>
            <a href="analytics.php" class="app-item" title="Analytics">
                <i class="fas fa-chart-pie"></i>
                <span class="app-label">Analytics</span>
            </a>
        </div>
    </div>
    
    <!-- Logout -->
    <a href="../auth/logout.php" class="sidebar-nav logout-btn">
        <i class="fas fa-sign-out-alt"></i>
        <span>Logout</span>
    </a>
</div>

<!-- ===== TOGGLE BUTTON ===== -->
<button class="toggle-btn" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">
    <div class="container">
        <!-- Welcome Banner -->
        <div class="welcome-teacher">
            <h1>Welcome back, Professor <?= $teacher_name ?>! 👨‍🏫</h1>
            <p>Manage your classroom, create quizzes, and track student progress</p>
        </div>
        
        <!-- Stats Cards -->
        <div class="teacher-stats">
            <div class="teacher-stat-card" onclick="window.location='view_quizzes.php'">
                <div class="teacher-stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="teacher-stat-number"><?= $quiz_count ?></div>
                <div class="teacher-stat-label">Total Quizzes</div>
            </div>
            
            <div class="teacher-stat-card" onclick="window.location='view_questions.php'">
                <div class="teacher-stat-icon">
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="teacher-stat-number"><?= $question_count ?></div>
                <div class="teacher-stat-label">Questions</div>
            </div>
            
            <div class="teacher-stat-card" onclick="window.location='students.php'">
                <div class="teacher-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="teacher-stat-number"><?= $student_count ?></div>
                <div class="teacher-stat-label">Students</div>
            </div>
            
            <div class="teacher-stat-card" onclick="window.location='assignments.php'">
                <div class="teacher-stat-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="teacher-stat-number"><?= $assignment_count ?></div>
                <div class="teacher-stat-label">Assignments</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <h2 style="margin: 30px 0 20px; color: #1e293b; font-size: 1.8rem;">
            <i class="fas fa-bolt" style="color: #f59e0b;"></i> Quick Actions
        </h2>
        
        <div class="teacher-action-grid">
            <a href="create_quiz.php" class="teacher-action-card">
                <div class="teacher-action-icon">
                    <i class="fas fa-plus"></i>
                </div>
                <h3>Create New Quiz</h3>
                <p>Design a new quiz with multiple question types, time limits, and customizable settings.</p>
                <span class="action-arrow">→</span>
            </a>
            
            <a href="view_quizzes.php" class="teacher-action-card">
                <div class="teacher-action-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h3>View & Manage Quizzes</h3>
                <p>Browse all your quizzes, edit content, update settings, or duplicate existing quizzes.</p>
                <span class="action-arrow">→</span>
            </a>
            
            <a href="view_questions.php" class="teacher-action-card">
                <div class="teacher-action-icon">
                    <i class="fas fa-cogs"></i>
                </div>
                <h3>Manage Questions</h3>
                <p>Edit, update, or delete questions from your question bank. Organize by category.</p>
                <span class="action-arrow">→</span>
            </a>
            
            <a href="view_results.php" class="teacher-action-card">
                <div class="teacher-action-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>View Results & Analytics</h3>
                <p>Analyze student performance, generate reports, and track learning progress.</p>
                <span class="action-arrow">→</span>
            </a>
        </div>
        
        <!-- Recent Activity -->
        <div class="card" style="margin: 40px 0; border-left: 5px solid #3b82f6;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 style="color: #1e293b; font-size: 1.5rem;">
                    <i class="fas fa-clock" style="color: #3b82f6;"></i> Recent Quizzes
                </h2>
                <a href="view_quizzes.php" style="color: #3b82f6; text-decoration: none; font-weight: 500;">
                    View All →
                </a>
            </div>
            
            <div class="teacher-table">
                <thead>
                    <tr>
                        <th>Quiz Title</th>
                        <th>Questions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_quizzes): ?>
                        <?php foreach ($recent_quizzes as $quiz): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($quiz['title'] ?? 'Untitled Quiz') ?></strong>
                                </td>
                                <td>
                                    <span style="color: #3b82f6; font-weight: 600;"><?= $quiz['question_count'] ?? 0 ?></span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="edit_quiz.php?id=<?= $quiz['id'] ?>" class="teacher-btn teacher-btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="view_quiz.php?id=<?= $quiz['id'] ?>" class="teacher-btn teacher-btn-sm teacher-btn-outline">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 30px; color: #64748b;">
                                <i class="fas fa-file-alt" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                                No quizzes created yet. 
                                <a href="create_quiz.php" style="color: #3b82f6;">Create your first quiz</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </div>
        </div>
        
        <!-- Recent Results -->
        <div class="card" style="margin: 40px 0; border-left: 5px solid #10b981;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 style="color: #1e293b; font-size: 1.5rem;">
                    <i class="fas fa-chart-bar" style="color: #10b981;"></i> Recent Results
                </h2>
                <a href="view_results.php" style="color: #10b981; text-decoration: none; font-weight: 500;">
                    View All →
                </a>
            </div>
            
            <div class="teacher-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Quiz</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_results): ?>
                        <?php foreach ($recent_results as $result): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($result['student_name'] ?? 'Unknown Student') ?></strong>
                                </td>
                                <td><?= htmlspecialchars($result['quiz_title'] ?? 'Unknown Quiz') ?></td>
                                <td>
                                    <span style="background: #10b981; color: white; padding: 5px 10px; border-radius: 4px; font-weight: 600;">
                                        <?= $result['score'] ?? 0 ?>%
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 30px; color: #64748b;">
                                <i class="fas fa-chart-line" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                                No results yet. Students haven't taken any quizzes.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </div>
        </div>
        
        <!-- Quick Links -->
        <div class="card" style="margin: 40px 0; border-left: 5px solid #f59e0b;">
            <div style="margin-bottom: 25px;">
                <h2 style="color: #1e293b; font-size: 1.5rem;">
                    <i class="fas fa-link" style="color: #f59e0b;"></i> Quick Links
                </h2>
            </div>
            
            <div class="teacher-quick-links">
                <a href="create_quiz.php" class="teacher-quick-link">
                    <i class="fas fa-plus-circle"></i>
                    <div>New Quiz</div>
                </a>
                
                <a href="add_questions.php" class="teacher-quick-link">
                    <i class="fas fa-question-circle"></i>
                    <div>Add Questions</div>
                </a>
                
                <a href="assignments.php" class="teacher-quick-link">
                    <i class="fas fa-book"></i>
                    <div>Assignments</div>
                </a>
<!--                 
                <a href="students.php" class="teacher-quick-link">
                    <i class="fas fa-user-graduate"></i>
                    <div>Students</div>
                </a> -->
                
                <!-- <a href="settings.php" class="teacher-quick-link">
                    <i class="fas fa-cog"></i>
                    <div>Settings</div>
                </a> -->
                
                <!-- <a href="help.php" class="teacher-quick-link">
                    <i class="fas fa-question-circle"></i>
                    <div>Help Center</div>
                </a> -->
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Toggle Applications Menu
const appsMenuBtn = document.getElementById('appsMenuBtn');
const appsMenu = document.getElementById('appsMenu');

appsMenuBtn.addEventListener('click', function() {
    this.classList.toggle('active');
    appsMenu.classList.toggle('active');
    
    // Save state to localStorage
    localStorage.setItem('appsMenuOpen', appsMenu.classList.contains('active'));
});

// Load saved state
document.addEventListener('DOMContentLoaded', function() {
    const savedState = localStorage.getItem('appsMenuOpen');
    if (savedState === 'true') {
        appsMenuBtn.classList.add('active');
        appsMenu.classList.add('active');
    }
});

// Toggle Sidebar
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.toggle-btn');
    const icon = toggleBtn.querySelector('i');
    
    sidebar.classList.toggle('active');
    
    if (sidebar.classList.contains('active')) {
        icon.className = 'fas fa-times';
        toggleBtn.style.background = '#dc3545';
    } else {
        icon.className = 'fas fa-bars';
        toggleBtn.style.background = '#3b82f6';
    }
}
</script>

</body>
</html>