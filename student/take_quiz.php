<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch quiz title
$quiz_stmt = $conn->prepare("SELECT title FROM quizzes WHERE id = ?");
$quiz_stmt->execute([$id]);
$quiz = $quiz_stmt->fetch();
$quiz_title = $quiz ? $quiz['title'] : "Quiz";

// Fetch questions
$stmt = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$stmt->execute([$id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total time (30 seconds per question as default)
$time_limit = count($questions) * 30; // in seconds
?>

<!DOCTYPE html>
<html>
<head>
    <title>Take Quiz</title>
    <style>
        body{font:Arial;background:#f8fafc;margin:0;padding:20px;}
        .container{max-width:800px;margin:auto;}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;padding-bottom:15px;border-bottom:2px solid #e2e8f0;}
        h1{color:#333;margin:0;}
        .timer{background:#3b82f6;color:white;padding:10px 20px;border-radius:5px;font-weight:bold;font-size:20px;}
        .question{margin-bottom:25px;background:white;padding:20px;border-radius:10px;box-shadow:0 3px 10px #0001;}
        .question h3{color:#1e293b;margin-bottom:15px;}
        .options{margin-left:10px;}
        .option{margin:10px 0;padding:12px;border:2px solid #e2e8f0;border-radius:8px;cursor:pointer;transition:all 0.3s;}
        .option:hover{background:#f1f5f9;}
        .option.selected{border-color:#3b82f6;background:#dbeafe;}
        .option input{margin-right:10px;}
        .btn{background:#3b82f6;color:white;border:none;padding:15px 30px;border-radius:8px;font-size:16px;cursor:pointer;width:100%;margin-top:20px;}
        .btn:hover{background:#2563eb;}
        .result{text-align:center;padding:40px;background:white;border-radius:10px;margin-top:30px;box-shadow:0 5px 15px #0001;}
        .score{font-size:48px;color:#3b82f6;margin:20px 0;}
        .warning{background:#fef3c7;color:#92400e;padding:10px;border-radius:5px;margin:10px 0;}
        .empty{padding:50px;text-align:center;color:#666;}
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>📝 <?= htmlspecialchars($quiz_title) ?></h1>
        <div class="timer" id="timer"><?= floor($time_limit/60) ?>:<?= str_pad($time_limit%60, 2, '0', STR_PAD_LEFT) ?></div>
    </div>
    
    <?php if(empty($questions)): ?>
        <div class="empty">
            <h3>No questions in this quiz</h3>
            <p>This quiz doesn't have any questions yet.</p>
        </div>
    <?php else: ?>
        <form method="post" id="quizForm">
            <?php foreach($questions as $index => $q): ?>
                <div class="question">
                    <h3>Question <?= $index + 1 ?>: <?= htmlspecialchars($q['question']) ?></h3>
                    <div class="options">
                        <div class="option" onclick="selectOption(this, 'q<?= $q['id'] ?>', 'A')">
                            <input type="radio" name="q<?= $q['id'] ?>" value="A" id="q<?= $q['id'] ?>_A">
                            <label for="q<?= $q['id'] ?>_A">A: <?= htmlspecialchars($q['option_a']) ?></label>
                        </div>
                        <div class="option" onclick="selectOption(this, 'q<?= $q['id'] ?>', 'B')">
                            <input type="radio" name="q<?= $q['id'] ?>" value="B" id="q<?= $q['id'] ?>_B">
                            <label for="q<?= $q['id'] ?>_B">B: <?= htmlspecialchars($q['option_b']) ?></label>
                        </div>
                        <div class="option" onclick="selectOption(this, 'q<?= $q['id'] ?>', 'C')">
                            <input type="radio" name="q<?= $q['id'] ?>" value="C" id="q<?= $q['id'] ?>_C">
                            <label for="q<?= $q['id'] ?>_C">C: <?= htmlspecialchars($q['option_c']) ?></label>
                        </div>
                        <div class="option" onclick="selectOption(this, 'q<?= $q['id'] ?>', 'D')">
                            <input type="radio" name="q<?= $q['id'] ?>" value="D" id="q<?= $q['id'] ?>_D">
                            <label for="q<?= $q['id'] ?>_D">D: <?= htmlspecialchars($q['option_d']) ?></label>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <button type="submit" name="submit" class="btn">Submit Quiz</button>
        </form>
    <?php endif; ?>
</div>

<script>
    // Timer functionality
    let timeLeft = <?= $time_limit ?>;
    const timer = document.getElementById('timer');
    
    const countdown = setInterval(function() {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        timer.textContent = minutes + ":" + (seconds < 10 ? "0" : "") + seconds;
        
        // Change color when time is running out
        if (timeLeft <= 60) {
            timer.style.background = '#ef4444';
        }
        
        if (timeLeft <= 0) {
            clearInterval(countdown);
            alert('Time is up! Submitting quiz...');
            document.getElementById('quizForm').submit();
        }
        
        timeLeft--;
    }, 1000);
    
    // Option selection
    function selectOption(element, questionName, value) {
        // Remove selected class from all options in this question
        const options = element.parentElement.querySelectorAll('.option');
        options.forEach(opt => opt.classList.remove('selected'));
        
        // Add selected class to clicked option
        element.classList.add('selected');
        
        // Check the radio button
        document.querySelector(`input[name="${questionName}"][value="${value}"]`).checked = true;
    }
    
    // Form validation
    document.getElementById('quizForm').addEventListener('submit', function(e) {
        const totalQuestions = <?= count($questions) ?>;
        const answered = document.querySelectorAll('input[type="radio"]:checked').length;
        
        if (answered < totalQuestions) {
            e.preventDefault();
            const confirmSubmit = confirm(`You have answered ${answered} out of ${totalQuestions} questions. Submit anyway?`);
            if (!confirmSubmit) {
                return false;
            }
        }
    });
    
    // Auto-save answers
    document.querySelectorAll('input[type="radio"]').forEach(input => {
        input.addEventListener('change', function() {
            const answers = {};
            document.querySelectorAll('input[type="radio"]:checked').forEach(checked => {
                answers[checked.name] = checked.value;
            });
            localStorage.setItem('quiz_<?= $id ?>', JSON.stringify(answers));
        });
    });
    
    // Load saved answers
    document.addEventListener('DOMContentLoaded', function() {
        const saved = localStorage.getItem('quiz_<?= $id ?>');
        if (saved) {
            const answers = JSON.parse(saved);
            Object.keys(answers).forEach(name => {
                const input = document.querySelector(`input[name="${name}"][value="${answers[name]}"]`);
                if (input) {
                    input.checked = true;
                    input.closest('.option').classList.add('selected');
                }
            });
        }
    });
</script>

<?php
if (isset($_POST['submit'])) {
    $score = 0;
    $total = count($questions);
    
    foreach ($questions as $q) {
        $answer = $_POST['q' . $q['id']] ?? '';
        if ($answer === $q['correct_option']) {
            $score++;
        }
    }
    
    // Save result
    $insert = $conn->prepare(
        "INSERT INTO results (quiz_id, student_id, score) VALUES (?, ?, ?)"
    );
    $insert->execute([$id, $_SESSION['user']['id'], $score]);
    
    // Clear saved answers
    echo "<script>localStorage.removeItem('quiz_$id');</script>";
    
    // Show result
    $percentage = round(($score / $total) * 100, 1);
    echo '
    <div class="container">
        <div class="result">
            <h2>Quiz Completed! 🎉</h2>
            <div class="score">' . $score . '/' . $total . '</div>
            <h3>' . $percentage . '%</h3>
            <p>' . ($percentage >= 70 ? 'Excellent work! 👍' : ($percentage >= 50 ? 'Good job! 😊' : 'Keep practicing! 📚')) . '</p>
            <a href="results.php" style="display:inline-block;margin-top:20px;padding:10px 20px;background:#3b82f6;color:white;text-decoration:none;border-radius:5px;">View All Results</a>
        </div>
    </div>';
}
?>

</body>
</html>