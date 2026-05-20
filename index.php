<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if (is_post()) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        set_flash('error', 'Please enter your email and password.');
        redirect('index.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        set_flash('error', 'Invalid login credentials.');
        redirect('index.php');
    }

    login_user($user);
    set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= is_dark_mode() ? 'dark' : 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> - Login</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-shell">
        <div class="login-hero">
            <span class="hero-chip">JHS • Grade 7-10 • School Portal</span>
            <h1>Learner Tracker System</h1>
            <p>Modern learner monitoring for schools, coordinators, teacher advisers, and official document tracking.</p>

            <div class="hero-visual">
                <div class="orbit-ring ring-one"></div>
                <div class="orbit-ring ring-two"></div>
                <div class="id-card">
                    <div class="id-title">LMS ID</div>
                    <div class="id-subtitle">Secure School Access</div>
                </div>
                <div class="scan-line"></div>
            </div>
        </div>

        <div class="login-panel">
            <div class="login-card">
                <h2>Access Portal</h2>
                <p class="muted">Use your registered school account.</p>
                <?php flash(); ?>
                <form method="POST" class="stack-form">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="admin@school.local" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="password-wrap">
                            <input type="password" name="password" id="passwordField" placeholder="Enter password" required>
                            <button type="button" class="eye-btn" id="togglePassword">👁</button>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Access Portal</button>
                </form>

                <div class="demo-box">
                    <h3>Demo Accounts</h3>
                    <p><strong>Admin:</strong> admin@school.local / password</p>
                    <p><strong>Teacher:</strong> teacher1@school.local / password</p>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
