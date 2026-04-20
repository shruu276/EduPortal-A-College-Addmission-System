<?php
require_once '../config/db.php';

if (isset($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Hardcoded admin for demonstration
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}

$pageTitle = "Admin Login";
$cssPath = "../styles.css";
include '../includes/header.php';
?>
<main class="main-content container center-screen">
    <div class="card" style="max-width: 400px; width: 100%;">
        <div class="text-center" style="margin-bottom: var(--space-4);">
            <div style="font-size: 3rem; color: var(--primary); margin-bottom: var(--space-2);">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <h2>Admin Login</h2>
            <p class="text-muted text-sm">Secure Portal Access</p>
        </div>

        <?php if ($error): ?>
            <div style="color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 5px; margin-bottom: 1rem; text-align: center;"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="flex flex-col">
            <div class="form-group">
                <label class="form-label">Username</label>
                <div style="position: relative;">
                    <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <input type="text" name="username" class="form-control" style="padding-left: 40px;" placeholder="admin" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div style="position: relative;">
                    <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted);">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" name="password" class="form-control" style="padding-left: 40px;" placeholder="admin123" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">
                Login to Dashboard <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
