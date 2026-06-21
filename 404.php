<?php
// ============================================
// 404 - PAGE NOT FOUND
// ============================================
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - ExamPortal</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-box" style="text-align:center;">
            <h2 style="font-size:48px;margin-bottom:8px;">404</h2>
            <p class="auth-subtitle">Oops! The page you're looking for doesn't exist.</p>
            <a href="index.php" class="btn btn-primary btn-block" style="margin-top:16px;">
                <span class="icon">🏠</span> Back to Home
            </a>
        </div>
    </div>
</body>
</html>
