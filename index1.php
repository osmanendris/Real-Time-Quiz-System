<?php
session_start();
include("config/db.php");

if (!isset($_SESSION['user'])) {
    header("Location: auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/image.png">
    <title>QuizSys - University Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #d5d7e1ff 0%, #cac3d1ff 100%);
            min-height: 100vh;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Logo Styles */
        .logo-container {
            text-align: center;
            padding: 30px 0;
        }
        .logo-text {
            font-size: 48px;
            font-weight: 900;
            color: white;
            text-transform: uppercase;
            letter-spacing: 3px;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.3);
            background: linear-gradient(45deg, #FFD700, #FFA500);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
            padding: 10px 30px;
            border: 3px solid white;
            border-radius: 15px;
        }
        .logo-tagline {
            color: white;
            font-size: 18px;
            margin-top: 10px;
            opacity: 0.9;
        }
        
        /* Welcome Box */
        .welcome-box {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            margin-top: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
        }
        .user-info {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
        }
        .role-badge {
            display: inline-block;
            padding: 8px 20px;
            background: #4CAF50;
            color: white;
            border-radius: 50px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        /* Buttons */
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 10px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: #bac1e1ff;
            color: white;
        }
        .btn-primary:hover {
            background: #c7cceaff;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-secondary {
            background: #d8cde3ff;
            color: white;
        }
        
        /* Loading Animation */
        .loader {
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 2s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- QuizSys Logo -->
        <div class="logo-container">
            <div class="logo-text">QuizSys</div>
            <div class="logo-tagline">Wolda University Examination System</div>
        </div>
        
        <!-- Welcome Content -->
        <div class="welcome-box">
            <div class="user-info">
                Welcome, <strong><?php echo htmlspecialchars($_SESSION['user']['name']); ?></strong>
            </div>
            
            <div class="role-badge">
                <?php echo ucfirst($_SESSION['user']['role']); ?>
            </div>
            
            <?php 
            $redirect_url = '';
            $role = $_SESSION['user']['role'];
            
            if ($role === 'student') {
                $redirect_url = 'student/dashboard.php';
                echo '<p>Accessing Student Dashboard...</p>';
            } elseif ($role === 'teacher') {
                $redirect_url = 'teacher/create_quiz.php';
                echo '<p>Accessing Teacher Panel...</p>';
            }
            ?>
            
            <!-- Loading Animation -->
            <div class="loader"></div>
            
            <p style="margin: 30px 0;">Redirecting to your dashboard...</p>
            
            <!-- Manual Navigation -->
            <div style="margin-top: 30px;">
                <a href="<?php echo $redirect_url; ?>" class="btn btn-primary">
                    Go to Dashboard Now
                </a>
                <a href="auth/logout.php" class="btn btn-secondary">
                    Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Auto-redirect Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const role = "<?php echo $role; ?>";
            const redirectUrl = "<?php echo $redirect_url; ?>";
            
            console.log(`QuizSys: Redirecting ${role} to ${redirectUrl}`);
            
            // Redirect after 3 seconds
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 3000);
        });
    </script>
</body>
</html>
<?php exit(); ?>