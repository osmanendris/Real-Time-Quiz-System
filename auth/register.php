<?php 
session_start();
include("../config/db.php");

// If already logged in, redirect to dashboard
if (isset($_SESSION['user'])) {
    header("Location: ../" . $_SESSION['user']['role'] . "/dashboard.php");
    exit;
}

$error = '';
$success = '';

if (isset($_POST['reg'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        
        if ($check->fetch()) {
            $error = "Email already registered";
        } else {
            // Create user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            try {
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password, $role]);
                
                // Get the new user ID
                $user_id = $conn->lastInsertId();
                
                // Set session immediately
                $_SESSION['user'] = [
                    'id'    => $user_id,
                    'name'  => $name,
                    'email' => $email,
                    'role'  => $role
                ];
                
                // Redirect immediately (no delay)
                if ($role === 'student') {
                    header("Location: ../student/dashboard.php");
                } elseif ($role === 'teacher') {
                    header("Location: ../teacher/dashboard.php");
                }
                exit;
                
            } catch (PDOException $e) {
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Quiz Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for register page */
        .password-strength-container {
            margin-top: 5px;
        }
        
        .role-selection {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 25px;
        }
        
        .role-option {
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .role-option:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        
        .role-option.selected {
            border-color: #667eea;
            background: #f0f3ff;
        }
        
        .role-option i {
            font-size: 1.5rem;
            margin-bottom: 8px;
            display: block;
        }
        
        .role-option.teacher i { color: #667eea; }
        .role-option.student i { color: #764ba2; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <!-- Logo -->
            <div class="auth-logo">
                <h1><i class="fas fa-graduation-cap"></i> QuizSys</h1>
                <p>Create your account to get started</p>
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

            <!-- Registration Form -->
            <form method="POST" class="auth-form" id="registerForm">
                <div class="form-group">
                    <label for="name"><i class="fas fa-user"></i> Full Name</label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           class="form-input" 
                           placeholder="Enter your full name" 
                           required
                           value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                </div>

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

                <!-- Role Selection -->
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Account Type</label>
                    <div class="role-selection">
                        <div class="role-option teacher <?= (isset($_POST['role']) && $_POST['role'] === 'teacher') ? 'selected' : '' ?>" 
                             onclick="selectRole('teacher')">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <div>Teacher</div>
                            <small>Create quizzes & assignments</small>
                        </div>
                        <div class="role-option student <?= (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : '' ?>" 
                             onclick="selectRole('student')">
                            <i class="fas fa-user-graduate"></i>
                            <div>Student</div>
                            <small>Take quizzes & submit work</small>
                        </div>
                    </div>
                    <input type="hidden" name="role" id="role" value="<?= isset($_POST['role']) ? $_POST['role'] : 'student' ?>" required>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-input" 
                           placeholder="Create a password" 
                           required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Confirm Password</label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           class="form-input" 
                           placeholder="Confirm your password" 
                           required>
                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <!-- Terms Agreement -->
                <div class="remember-me" style="margin-bottom: 25px;">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">I agree to the <a href="#" style="color: #667eea;">Terms of Service</a></label>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="reg" class="btn" id="submitBtn">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>

            <!-- Login Link -->
            <div class="form-footer">
                <p>Already have an account? <a href="login.php">Sign in here</a></p>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const toggleButton = passwordInput.nextElementSibling.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleButton.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleButton.className = 'fas fa-eye';
            }
        }

        // Select role
        function selectRole(role) {
            document.getElementById('role').value = role;
            
            // Update UI
            document.querySelectorAll('.role-option').forEach(option => {
                option.classList.remove('selected');
            });
            document.querySelector(`.role-option.${role}`).classList.add('selected');
        }

        // Handle Enter key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('submitBtn').click();
            }
        });

        // Focus on name field on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('name').focus();
            
            // Initialize role selection if coming from POST
            const selectedRole = document.getElementById('role').value;
            if (selectedRole) {
                selectRole(selectedRole);
            }
        });
    </script>
</body>
</html>