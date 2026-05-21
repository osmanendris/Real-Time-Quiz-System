<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit;
}

$success = '';
$error = '';

if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $assignment_id = (int) $_POST['aid'];
    $student_id = $_SESSION['user']['id'];

    // File upload
    $upload_dir = "../uploads/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $filename = time() . "_" . basename($_FILES['file']['name']);
    $file_path = "uploads/" . $filename;
    $full_path = "../" . $file_path;

    // Check file size (max 5MB)
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        $error = "File size too large (max 5MB)";
    } 
    // Check file type
    elseif (!in_array($_FILES['file']['type'], ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])) {
        $error = "Only PDF and Word files allowed";
    }
    // Upload file
    elseif (move_uploaded_file($_FILES['file']['tmp_name'], $full_path)) {
        // Database insert
        try {
            $stmt = $conn->prepare(
                "INSERT INTO submissions (assignment_id, student_id, file_path) VALUES (?, ?, ?)"
            );
            $stmt->execute([$assignment_id, $student_id, $file_path]);
            $success = "✅ Assignment submitted successfully!";
        } catch (Exception $e) {
            $error = "❌ Database error: " . $e->getMessage();
        }
    } else {
        $error = "❌ File upload failed";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Submit Assignment</title>
    <style>
        body{font:Arial;background:#f8fafc;margin:0;padding:20px;}
        .container{max-width:500px;margin:50px auto;}
        .card{background:white;border-radius:10px;padding:30px;box-shadow:0 5px 15px #0001;}
        h1{color:#333;margin-bottom:5px;}
        .subtitle{color:#666;margin-bottom:30px;}
        .message{padding:15px;border-radius:8px;margin-bottom:20px;}
        .success{background:#d1fae5;color:#065f46;}
        .error{background:#fee2e2;color:#991b1b;}
        .form-group{margin-bottom:20px;}
        label{display:block;margin-bottom:8px;font-weight:600;color:#333;}
        input[type="number"], input[type="file"]{width:100%;padding:12px;border:2px solid #e2e8f0;border-radius:8px;}
        input:focus{outline:none;border-color:#3b82f6;}
        .btn{background:#3b82f6;color:white;border:none;padding:14px;width:100%;border-radius:8px;font-size:16px;cursor:pointer;}
        .btn:hover{background:#2563eb;}
        .file-info{margin-top:5px;font-size:14px;color:#666;}
        .back-link{display:block;text-align:center;margin-top:20px;color:#3b82f6;}
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1>📤 Submit Assignment</h1>
        <p class="subtitle">Upload your assignment file</p>
        
        <?php if($success): ?>
            <div class="message success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="message error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Assignment ID</label>
                <input type="number" name="aid" placeholder="Enter assignment ID" required min="1">
            </div>
            
            <div class="form-group">
                <label>Choose File</label>
                <input type="file" name="file" required accept=".pdf,.doc,.docx">
                <div class="file-info">Allowed: PDF, DOC, DOCX (max 5MB)</div>
            </div>
            
            <button type="submit" name="submit" class="btn">
                📤 Upload Assignment
            </button>
        </form>
        
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>
</div>

<script>
    // File size validation
    document.querySelector('input[type="file"]').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file && file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            e.target.value = '';
        }
    });
    
    // Focus on first input
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelector('input[name="aid"]').focus();
    });
</script>

</body>
</html>