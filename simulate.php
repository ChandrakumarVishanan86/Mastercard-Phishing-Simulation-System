<?php
/**
 * simulate.php
 * The fake Mastercard sign-in page used inside the simulation.
 * Opening the link records an "opened" + "clicked" event.
 * Submitting the form records the password and marks the employee Phished.
 */
session_start();
require_once 'db_connect.php';

$resultId = (int) ($_GET['rid'] ?? $_POST['rid'] ?? 0);

$res = $resultId > 0
    ? mysqli_query($conn, "SELECT r.id, r.employee_id, r.opened_at, r.clicked_at,
                                  e.name, e.email, e.team, e.status,
                                  c.title AS campaign_title, c.subject AS campaign_subject
                           FROM results r
                           JOIN employees e ON e.id = r.employee_id
                           LEFT JOIN campaigns c ON c.id = r.campaign_id
                           WHERE r.id = $resultId
                           LIMIT 1")
    : null;
$row = $res ? mysqli_fetch_assoc($res) : null;

// Unknown tracking id: send the visitor to the normal admin sign in.
if (!$row) {
    header('Location: login.php');
    exit;
}

$employeeId = (int) $row['employee_id'];
$error      = '';

/* ---------------- GET: the employee opened the phishing link ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($row['opened_at'])) {
        mysqli_query($conn, "UPDATE results SET opened_at = NOW() WHERE id = $resultId");
    }
    if (empty($row['clicked_at'])) {
        mysqli_query($conn, "UPDATE results SET clicked_at = NOW() WHERE id = $resultId");
    }
    // Never downgrade a "Phished" or a "Reported" employee.
    if ($row['status'] !== 'Phished' && $row['status'] !== 'Reported') {
        mysqli_query($conn, "UPDATE employees SET status = 'Clicked' WHERE id = $employeeId");
    }
}

/* ---------------- POST: the employee typed a password ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        // Training evidence only: the value is stored, never used to sign in anywhere.
        $safePassword = db_escape(substr($password, 0, 100));
        $safeUsername = db_escape(substr($username, 0, 150));

        mysqli_query($conn, "UPDATE results
                             SET submitted_password = '$safePassword',
                                 opened_at = COALESCE(opened_at, NOW()),
                                 clicked_at = COALESCE(clicked_at, NOW())
                             WHERE id = $resultId");

        mysqli_query($conn, "UPDATE employees SET status = 'Phished' WHERE id = $employeeId");

        // Remember the typed username for the training page context.
        $_SESSION['sim_username'] = $safeUsername;

        header('Location: phished.php?rid=' . $resultId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in to Mastercard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="sim-page">

<header class="sim-top">
    <span class="sim-brand">
        <span class="mc-logo">
            <span class="mc-circle mc-red"></span>
            <span class="mc-circle mc-orange"></span>
        </span>
        mastercard
    </span>
    <span class="sim-secure"><i class="bi bi-shield-lock-fill"></i> Secure connection</span>
</header>

<main class="sim-main">
    <div class="sim-card">
        <div class="sim-logo-row">
            <span class="mc-logo lg">
                <span class="mc-circle mc-red"></span>
                <span class="mc-circle mc-orange"></span>
            </span>
        </div>

        <h1>Welcome back</h1>
        <p class="sim-sub">Sign in to your Mastercard online account</p>

        <div class="alert-urgent">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><strong>Your account will be closed in 24 hours!</strong><br>
                We detected unusual activity on <?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?>.
                Verify your identity immediately to keep your card and rewards active.</span>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="simulate.php">
            <input type="hidden" name="rid" value="<?= $resultId ?>">

            <div class="mb-3">
                <label class="form-label" for="username">Username (email address)</label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="yourname@example.com" required>
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <div class="input-icon">
                    <input type="password" class="form-control pe-5" id="password" name="password"
                           placeholder="Enter your password" required autofocus>
                    <button type="button" class="pwd-toggle" id="pwdToggle" aria-label="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="sim-btn">Verify Account</button>

            <div class="sim-links">
                <span class="text-muted-sm">Your session is encrypted.</span>
                <a href="#">Forgot password?</a>
            </div>
        </form>

        <div class="sim-note">
            <i class="bi bi-lock-fill"></i> 256-bit SSL secured &middot; Mastercard ID protection<br>
            Never share your password with anyone. Mastercard will never ask for it.
        </div>
    </div>
</main>

<footer class="sim-foot">
    &copy; <?= date('Y') ?> Mastercard. All rights reserved.<br>
    Internal security awareness simulation &mdash; not a real Mastercard page.
</footer>

<script>
    var toggle = document.getElementById('pwdToggle');
    var pwd = document.getElementById('password');
    toggle.addEventListener('click', function () {
        var show = pwd.type === 'password';
        pwd.type = show ? 'text' : 'password';
        toggle.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
</script>
</body>
</html>
