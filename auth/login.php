<?php
session_start();
include("../config/db.php");

if (isset($_SESSION['user'])) {
    // Redirect based on role
    if ($_SESSION['user']['role'] === 'student') {
        header("Location: ../student/dashboard.php");
    } elseif ($_SESSION['user']['role'] === 'teacher') {
        header("Location: ../teacher/dashboard.php");
    }
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'role'  => $user['role'],
            'email' => $user['email']
        ];

        // Remember me functionality (OPTIONAL - Comment out if you don't want it)
        if ($remember) {
            // First check if remember_token column exists
            try {
                // Try to update remember_token if column exists
                $token = bin2hex(random_bytes(32));
                $expires = time() + (30 * 24 * 60 * 60); // 30 days
                setcookie('remember_token', $token, $expires, '/');
                
                // Check if column exists before trying to update
                $check_column = $conn->query("SHOW COLUMNS FROM users LIKE 'remember_token'")->fetch();
                if ($check_column) {
                    $update = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                    $update->execute([$token, $user['id']]);
                }
            } catch (Exception $e) {
                // Silently fail if column doesn't exist
                error_log("Remember me feature not available: " . $e->getMessage());
            }
        }

        // Redirect based on role
        if ($user['role'] === 'student') {
            header("Location: ../student/dashboard.php");
        } elseif ($user['role'] === 'teacher') {
            header("Location: ../teacher/dashboard.php");
        }
        exit;
    } else {
        $error = "Invalid email or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Quiz Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for login page */
        .social-login {
            margin: 25px 0;
            text-align: center;
        }
        
        .social-login p {
            color: #666;
            margin-bottom: 15px;
            position: relative;
        }
        
        .social-login p::before,
        .social-login p::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 30%;
            height: 1px;
            background: #859bb2ff;
        }
        
        .social-login p::before {
            left: 0;
        }
        
        .social-login p::after {
            right: 0;
        }
        
        .social-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .social-btn {
            flex: 1;
            max-width: 120px;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            background: white;
            color: #333;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .social-btn:hover {
            transform: translateY(-2px);
            border-color: #667eea;
        }
        
        .social-btn.google { color: #DB4437; }
        .social-btn.microsoft { color: #00A4EF; }
        
        .auth-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <!-- Logo -->
            <div class="auth-logo">
                <h1><i class="fas fa-graduation-cap"></i> QuizSys</h1>
                <p>Welcome back! Please sign in to continue</p>
            </div>

            <!-- Error Message -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-input" 
                           placeholder="Enter your email" 
                           required
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-input" 
                           placeholder="Enter your password" 
                           required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <!-- Options -->
                <div class="auth-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Remember me</label>
                    </div>
                    <div class="forgot-password">
                        <a href="forgot_password.php">Forgot password?</a>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="login" class="btn">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>

                <!-- Alternative login (optional) -->
                <div class="social-login">
                    <p>Or sign in with</p>
                    <div class="social-buttons">
                        <button type="button" class="social-btn google" onclick="socialLogin('google')">
                            <i class="fab fa-google"></i> Google
                        </button>
                        <button type="button" class="social-btn microsoft" onclick="socialLogin('microsoft')">
                            <i class="fab fa-microsoft"></i> Microsoft
                        </button>
                    </div>
                </div>
            </form>

            <!-- Sign Up Link -->
            <div class="form-footer">
                <p>Don't have an account? <a href="register.php">Create an account</a></p>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.querySelector('.password-toggle i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleButton.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleButton.className = 'fas fa-eye';
            }
        }

        // Handle Enter key to submit form
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.target.matches('textarea, [type="button"], [type="submit"]')) {
                const form = document.querySelector('.auth-form');
                const submitButton = form.querySelector('[type="submit"]');
                if (submitButton) {
                    submitButton.click();
                }
            }
        });

        // Focus on email field on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('email').focus();
        });

        // Social login placeholder
        function socialLogin(provider) {
            alert(`${provider} login would be implemented here. For now, use the form above.`);
        }
    </script>
</body>
</html>