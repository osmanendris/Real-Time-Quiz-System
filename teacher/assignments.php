<?php
include("../config/db.php");

// Protect page
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

// Handle form submission
if (isset($_POST['create'])) {
    $stmt = $conn->prepare("INSERT INTO assignments (title, description, deadline) VALUES (?, ?, ?)");
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['deadline']
    ]);
    $msg = "Assignment Created Successfully!";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Assignment</title>
    <style>
        /* ===== RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
            position: fixed;
            left: 0;
            top: 0;
            padding: 30px 0;
            color: white;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .sidebar a {
            display: block;
            color: rgba(255, 255, 255, 0.8);
            padding: 14px 25px;
            text-decoration: none;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #60a5fa;
            padding-left: 30px;
        }

        /* ===== TOGGLE BUTTON ===== */
        .toggle-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            background: #3b82f6;
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.5rem;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        /* ===== MAIN CONTENT ===== */
        .content {
            margin-left: 260px;
            padding: 40px;
            min-height: 100vh;
        }

        .content h1 {
            color: #1e293b;
            margin-bottom: 30px;
            font-size: 2.2rem;
            position: relative;
            padding-bottom: 15px;
        }

        .content h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100px;
            height: 4px;
            background: #3b82f6;
            border-radius: 2px;
        }

        /* ===== CARD & FORM STYLES ===== */
        .card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin: 0 auto;
        }

        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #10b981;
            font-weight: 500;
        }

        /* ===== FORM ELEMENTS ===== */
        label {
            display: block;
            margin: 20px 0 8px;
            font-weight: 600;
            color: #1e293b;
            font-size: 1rem;
        }

        input[type="text"],
        input[type="date"],
        textarea {
            width: 100%;
            padding: 14px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        input[type="text"]:focus,
        input[type="date"]:focus,
        textarea:focus {
            outline: none;
            border-color: #3b82f6;
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        /* ===== BUTTON ===== */
        button[type="submit"] {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 16px 30px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 30px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        button[type="submit"]:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }

        button[type="submit"]:active {
            transform: translateY(0);
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .content {
                margin-left: 0;
                padding: 25px;
                padding-top: 80px;
            }
            
            .toggle-btn {
                display: block;
            }
            
            .card {
                padding: 25px;
            }
            
            .content h1 {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 480px) {
            .content {
                padding: 20px;
                padding-top: 70px;
            }
            
            .card {
                padding: 20px;
            }
            
            button[type="submit"] {
                padding: 14px 20px;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Teacher Panel</h2>
    <a href="assignments.php" class="active">📚 Assignments</a>
    <a href="../auth/logout.php">🚪 Logout</a>
</div>

<div class="toggle-btn" onclick="toggleSidebar()">☰</div>

<div class="content">
    <h1>Create New Assignment</h1>

    <?php if(isset($msg)): ?>
        <div class="success-message">
            ✅ <?= $msg ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="post">
            <label>Assignment Title</label>
            <input type="text" name="title" placeholder="Enter assignment title" required>

            <label>Description</label>
            <textarea name="description" placeholder="Enter assignment description" required></textarea>

            <label>Deadline</label>
            <input type="date" name="deadline" required>

            <button type="submit" name="create">
                📝 Create Assignment
            </button>
        </form>
    </div>
</div>

<script>
    // Toggle Sidebar Function
    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const toggleBtn = document.querySelector('.toggle-btn');
        
        sidebar.classList.toggle('active');
        
        if (sidebar.classList.contains('active')) {
            toggleBtn.textContent = '✕';
            toggleBtn.style.background = '#dc3545';
        } else {
            toggleBtn.textContent = '☰';
            toggleBtn.style.background = '#3b82f6';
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

    // Set minimum date to today
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        document.querySelector('input[type="date"]').min = today;
        
        // Focus on first input
        document.querySelector('input[type="text"]').focus();
    });

    // Close sidebar with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar.classList.contains('active')) {
                toggleSidebar();
            }
        }
    });
</script>

</body>
</html>