<?php 
session_start();
include("../config/db.php");

// Protect page - only teachers can add questions
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quiz'])) {
    $quiz_id = $_POST['quiz'];
    $question = $_POST['q'];
    $option_a = $_POST['a'];
    $option_b = $_POST['b'];
    $option_c = $_POST['c'];
    $option_d = $_POST['d'];
    $correct = strtoupper($_POST['correct']); // Convert to uppercase
    
    // Validate input
    if (empty($quiz_id) || empty($question) || empty($option_a) || empty($option_b) || 
        empty($option_c) || empty($option_d) || empty($correct)) {
        $error = "All fields are required!";
    } elseif (!in_array($correct, ['A', 'B', 'C', 'D'])) {
        $error = "Correct answer must be A, B, C, or D!";
    } else {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO questions 
                (quiz_id, question, option_a, option_b, option_c, option_d, correct_option)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$quiz_id, $question, $option_a, $option_b, $option_c, $option_d, $correct]);
            $success = "✅ Question added successfully!";
            
            // Clear form fields except quiz ID
            $_POST['q'] = $_POST['a'] = $_POST['b'] = $_POST['c'] = $_POST['d'] = $_POST['correct'] = '';
        } catch (Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }
}

// Fetch available quizzes for reference
$quizzes = $conn->query("SELECT id, title FROM quizzes ORDER BY id DESC LIMIT 10")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Questions</title>
    <style>
        /* Base Styles */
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
        
        /* Container */
        .container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 16px;
        }
        
        /* Messages */
        .message {
            padding: 15px 25px;
            margin: 20px;
            border-radius: 10px;
            font-weight: 500;
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        /* Form Container */
        .form-container {
            padding: 30px;
        }
        
        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        /* Form Groups */
        .form-group {
            margin-bottom: 20px;
        }
        
        .full-width {
            grid-column: span 2;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 15px;
        }
        
        .label-icon {
            color: #667eea;
            margin-right: 8px;
        }
        
        /* Inputs */
        input, select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f9fafb;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        /* Options Container */
        .options-container {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            border: 2px dashed #e2e8f0;
        }
        
        .option-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .option-label {
            background: #667eea;
            color: white;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        /* Button */
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 16px 30px;
            border-radius: 10px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        
        /* Quizzes List */
        .quizzes-box {
            background: #f0f9ff;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
            border-left: 4px solid #3b82f6;
        }
        
        .quizzes-box h3 {
            color: #1e40af;
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .quiz-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .quiz-item {
            background: white;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #dbeafe;
            font-size: 14px;
        }
        
        .quiz-id {
            font-weight: bold;
            color: #3b82f6;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .full-width {
                grid-column: span 1;
            }
            
            .container {
                margin: 10px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Header -->
    <div class="header">
        <h1>➕ Add Questions</h1>
        <p>Add multiple choice questions to your quiz</p>
    </div>
    
    <!-- Messages -->
    <?php if($success): ?>
        <div class="message success">
            <?= $success ?>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="message error">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <!-- Form -->
    <div class="form-container">
        <form method="post">
            <div class="form-grid">
                <!-- Quiz ID -->
                <div class="form-group">
                    <label>
                        <span class="label-icon">📝</span> Quiz ID
                    </label>
                    <input type="number" 
                           name="quiz" 
                           placeholder="Enter Quiz ID" 
                           value="<?= isset($_POST['quiz']) ? htmlspecialchars($_POST['quiz']) : '' ?>"
                           required
                           min="1">
                </div>
                
                <!-- Question -->
                <div class="form-group full-width">
                    <label>
                        <span class="label-icon">❓</span> Question
                    </label>
                    <input type="text" 
                           name="q" 
                           placeholder="Enter the question" 
                           value="<?= isset($_POST['q']) ? htmlspecialchars($_POST['q']) : '' ?>"
                           required>
                </div>
                
                <!-- Options -->
                <div class="form-group full-width">
                    <div class="options-container">
                        <label style="margin-bottom: 15px; color: #4b5563;">
                            <span class="label-icon">🔘</span> Options
                        </label>
                        
                        <div class="option-row">
                            <div class="option-label">A</div>
                            <input type="text" 
                                   name="a" 
                                   placeholder="Option A" 
                                   value="<?= isset($_POST['a']) ? htmlspecialchars($_POST['a']) : '' ?>"
                                   required>
                        </div>
                        
                        <div class="option-row">
                            <div class="option-label">B</div>
                            <input type="text" 
                                   name="b" 
                                   placeholder="Option B" 
                                   value="<?= isset($_POST['b']) ? htmlspecialchars($_POST['b']) : '' ?>"
                                   required>
                        </div>
                        
                        <div class="option-row">
                            <div class="option-label">C</div>
                            <input type="text" 
                                   name="c" 
                                   placeholder="Option C" 
                                   value="<?= isset($_POST['c']) ? htmlspecialchars($_POST['c']) : '' ?>"
                                   required>
                        </div>
                        
                        <div class="option-row">
                            <div class="option-label">D</div>
                            <input type="text" 
                                   name="d" 
                                   placeholder="Option D" 
                                   value="<?= isset($_POST['d']) ? htmlspecialchars($_POST['d']) : '' ?>"
                                   required>
                        </div>
                    </div>
                </div>
                
                <!-- Correct Answer -->
                <div class="form-group">
                    <label>
                        <span class="label-icon">✅</span> Correct Answer
                    </label>
                    <select name="correct" required>
                        <option value="">Select correct option</option>
                        <option value="A" <?= (isset($_POST['correct']) && $_POST['correct'] == 'A') ? 'selected' : '' ?>>A</option>
                        <option value="B" <?= (isset($_POST['correct']) && $_POST['correct'] == 'B') ? 'selected' : '' ?>>B</option>
                        <option value="C" <?= (isset($_POST['correct']) && $_POST['correct'] == 'C') ? 'selected' : '' ?>>C</option>
                        <option value="D" <?= (isset($_POST['correct']) && $_POST['correct'] == 'D') ? 'selected' : '' ?>>D</option>
                    </select>
                </div>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn">
                <span>➕</span> Add Question
            </button>
        </form>
    </div>
    
    <!-- Available Quizzes -->
    <?php if($quizzes): ?>
        <div class="quizzes-box">
            <h3>📋 Available Quizzes (Recent 10)</h3>
            <div class="quiz-list">
                <?php foreach($quizzes as $quiz): ?>
                    <div class="quiz-item">
                        <span class="quiz-id">ID: <?= $quiz['id'] ?></span> - 
                        <?= htmlspecialchars(substr($quiz['title'], 0, 30)) ?>
                        <?= strlen($quiz['title']) > 30 ? '...' : '' ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="margin-top: 10px; font-size: 14px; color: #6b7280;">
                ℹ️ Use the Quiz ID from above when adding questions
            </p>
        </div>
    <?php endif; ?>
</div>

<script>
    // Focus on first input
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelector('input[name="quiz"]').focus();
    });
    
    // Form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const correct = document.querySelector('select[name="correct"]').value;
        const validAnswers = ['A', 'B', 'C', 'D'];
        
        if (!validAnswers.includes(correct)) {
            e.preventDefault();
            alert('Please select a valid correct answer (A, B, C, or D)');
            return false;
        }
    });
</script>

</body>
</html>