<?php
/**
 * login.php - administrator sign in.
 * Demo credentials: admin@mastercard.com / admin123
 */
session_start();
require_once 'db_connect.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$notice  = '';
$email   = '';

if (isset($_GET['logged_out'])) {
    $notice = 'You have been signed out successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and your password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'That email address does not look valid.';
    } else {
        $safeEmail = db_escape($email);
        $query     = mysqli_query($conn, "SELECT id, name, email, password FROM admins WHERE email = '$safeEmail' LIMIT 1");
        $admin     = $query ? mysqli_fetch_assoc($query) : null;
        $isValid   = false;

        if ($admin) {
            // Stored value is a bcrypt hash. Plain text fallback keeps an
            // edited database.sql (admin123 as text) working too.
            if (password_verify($password, $admin['password'])) {
                $isValid = true;
            } elseif (hash_equals((string) $admin['password'], $password)) {
                $isValid = true;
            }
        }

        if ($isValid) {
            session_regenerate_id(true);
            $_SESSION['admin_id']    = (int) $admin['id'];
            $_SESSION['admin_name']  = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Invalid email or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Mastercard Security Awareness</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="auth-page">

<div class="auth-visual">
    <div class="auth-visual-glow"></div>

    <div class="auth-brand">
        <span class="mc-logo lg">
            <span class="mc-circle mc-red"></span>
            <span class="mc-circle mc-orange"></span>
        </span>
        <span class="auth-brand-text">mastercard<small>Security Awareness</small></span>
    </div>

    <div class="auth-hero">
        <span class="pill-label"><i class="bi bi-shield-lock-fill"></i> Phishing Simulation Control Center</span>
        <h1>Train your people.<br>Protect the business.</h1>
        <p>Run realistic phishing simulations across every team, measure who clicks, and turn every mistake into a five-minute lesson.</p>

        <ul class="auth-points">
            <li><i class="bi bi-check-circle-fill"></i> Department-level click and report rates</li>
            <li><i class="bi bi-check-circle-fill"></i> Ready-to-send email templates</li>
            <li><i class="bi bi-check-circle-fill"></i> Instant training page for anyone who takes the bait</li>
        </ul>
    </div>

    <p class="auth-foot"><i class="bi bi-info-circle"></i> Simulation environment &mdash; internal security training only.</p>
</div>

<div class="auth-form-wrap">
    <div class="auth-card">
        <span class="auth-eyebrow">Admin access</span>
        <h2>Welcome back</h2>
        <p class="auth-sub">Sign in to manage employees, campaigns and results.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger auth-alert" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if ($notice !== ''): ?>
            <div class="alert alert-success auth-alert" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <span><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <div class="mb-3">
                <label class="form-label" for="email">Work email</label>
                <div class="input-icon">
                    <i class="bi bi-envelope"></i>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="admin@mastercard.com"
                           value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-2">
                <label class="form-label" for="password">Password</label>
                <div class="input-icon">
                    <i class="bi bi-lock"></i>
                    <input type="password" class="form-control pe-5" id="password" name="password"
                           placeholder="Enter your password" required>
                    <button type="button" class="pwd-toggle" id="pwdToggle" aria-label="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3 auth-row">
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" checked disabled>
                    <span class="form-check-label">Secure session</span>
                </label>
                <span class="auth-link-muted"><i class="bi bi-shield-check"></i> AES encrypted</span>
            </div>

            <button type="submit" class="btn btn-mc w-100 btn-lg-mc">
                Sign in <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <div class="demo-cred">
            <i class="bi bi-key-fill"></i>
            <div>
                <strong>Demo credentials</strong>
                <span>admin@mastercard.com &nbsp;/&nbsp; admin123</span>
            </div>
        </div>
    </div>
</div>

<script>
    var toggle = document.getElementById('pwdToggle');
    var pwd    = document.getElementById('password');
    toggle.addEventListener('click', function () {
        var show = pwd.type === 'password';
        pwd.type = show ? 'text' : 'password';
        toggle.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
</script>
</body>
</html>
