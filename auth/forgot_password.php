<?php
session_start();
include("../config/db.php");

if (isset($_SESSION['user'])) {
    header("Location: ../" . $_SESSION['user']['role'] . "/dashboard.php");
    exit;
}

$error = '';
$success = '';

if (isset($_POST['reset'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = "Please enter your email address";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // In a real application, you would:
            // 1. Generate a reset token
            // 2. Send email with reset link
            // 3. Store token in database with expiration
            
            $success = "If an account exists with that email, we've sent password reset instructions.";
            
            // For demo purposes, just show success message
            // In production, implement email sending here
            
        } else {
            // Still show success message (security best practice)
            $success = "If an account exists with that email, we've sent password reset instructions.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Quiz Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <!-- Logo -->
            <div class="auth-logo">
                <h1><i class="fas fa-graduation-cap"></i> QuizSys</h1>
                <p>Reset your password</p>
            </div>

            <!-- Messages -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <!-- Password Reset Form -->
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-input" 
                           placeholder="Enter your email address" 
                           required
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <p style="color: #666; margin-bottom: 25px; font-size: 0.95rem;">
                    <i class="fas fa-info-circle"></i> Enter your email address and we'll send you instructions to reset your password.
                </p>

                <!-- Submit Button -->
                <button type="submit" name="reset" class="btn">
                    <i class="fas fa-paper-plane"></i> Send Reset Instructions
                </button>
            </form>

            <!-- Links -->
            <div class="form-footer" style="display: flex; flex-direction: column; gap: 10px;">
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
                <a href="register.php">
                    <i class="fas fa-user-plus"></i> Create New Account
                </a>
            </div>
        </div>
    </div>

    <script>
        // Focus on email field on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('email').focus();
        });

        // Handle Enter key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.querySelector('[name="reset"]').click();
            }
        });
    </script>
</body>
</html>