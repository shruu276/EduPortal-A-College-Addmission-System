<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'College Admission Portal' ?></title>
    <link rel="stylesheet" href="<?= isset($cssPath) ? htmlspecialchars($cssPath) : '../styles.css' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center;">
            <a href="#" class="nav-brand" style="text-decoration: none;">
                <i class="fa-solid fa-graduation-cap"></i> EduPortal
            </a>
            
            <div style="display: flex; gap: 1.5rem; align-items: center;">
                <?php if(isset($_SESSION['student_id'])): ?>
                    <a href="dashboard.php" style="color: white; text-decoration: none;"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
                    <a href="logout.php" style="color: white; text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                <?php elseif(isset($_SESSION['admin_logged_in'])): ?>
                    <a href="logout.php" style="color: white; text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
