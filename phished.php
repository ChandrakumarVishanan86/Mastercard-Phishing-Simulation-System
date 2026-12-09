<?php
/**
 * phished.php - the training page shown immediately after a simulated credential capture.
 */
session_start();
require_once 'db_connect.php';

$resultId = (int) ($_GET['rid'] ?? 0);
$row = null;

if ($resultId > 0) {
    $res = mysqli_query($conn, "SELECT r.id, r.submitted_password, e.name, e.team, c.title AS campaign_title
                                FROM results r
                                JOIN employees e ON e.id = r.employee_id
                                LEFT JOIN campaigns c ON c.id = r.campaign_id
                                WHERE r.id = $resultId
                                LIMIT 1");
    $row = $res ? mysqli_fetch_assoc($res) : null;
}

$firstName = 'there';
if ($row && trim($row['name']) !== '') {
    $parts     = preg_split('/\s+/', trim($row['name']));
    $firstName = $parts[0];
}
$backLink = isset($_SESSION['admin_id']) ? 'dashboard.php' : 'login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>You got phished | Security Awareness Training</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="phished-page">

<div class="phished-card">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <span class="phished-badge"><i class="bi bi-exclamation-triangle-fill"></i> Simulation complete</span>
        <span class="mc-logo">
            <span class="mc-circle mc-red"></span>
            <span class="mc-circle mc-orange"></span>
        </span>
    </div>

    <h1>YOU GOT <span>PHISHED!</span></h1>
    <p class="phished-lead">
        Sorry <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?> &mdash; this was a training exercise, not a real Mastercard page.
        The email you clicked was part of a simulated phishing campaign, and the password you typed was captured.
        Nothing was hacked and no real account was touched.
    </p>

    <div class="rule-grid" id="rule">
        <div class="rule-step">
            <div class="num">1</div>
            <h4>Check the sender</h4>
            <p>Hover the address. A real Mastercard email never comes from a lookalike domain.</p>
        </div>
        <div class="rule-step">
            <div class="num">2</div>
            <h4>Think</h4>
            <p>Urgency is the oldest trick in the book. "24 hours or your account closes" is a red flag.</p>
        </div>
        <div class="rule-step">
            <div class="num">3</div>
            <h4>Do not click</h4>
            <p>Open the site yourself instead of using the link, and report the email to security.</p>
        </div>
    </div>

    <?php if ($row): ?>
        <div class="p-3 mb-4" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:14px">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <span class="text-muted-sm" style="color:rgba(255,255,255,.45)">Employee</span>
                    <div style="font-size:.85rem"><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted-sm" style="color:rgba(255,255,255,.45)">Team</span>
                    <div style="font-size:.85rem"><?= htmlspecialchars($row['team'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted-sm" style="color:rgba(255,255,255,.45)">Campaign</span>
                    <div style="font-size:.85rem"><?= htmlspecialchars((string) $row['campaign_title'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted-sm" style="color:rgba(255,255,255,.45)">Password captured</span>
                    <div style="font-size:.85rem"><?= !empty($row['submitted_password']) ? str_repeat('&bull;', 8) : '&mdash;' ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <h2 class="h6 mb-3" style="color:rgba(255,255,255,.85)">What should have made you suspicious?</h2>
    <ul class="tell-list">
        <li><i class="bi bi-dot"></i><span>An urgent threat: "Your account will be closed in 24 hours".</span></li>
        <li><i class="bi bi-dot"></i><span>A link that does not lead to mastercard.com.</span></li>
        <li><i class="bi bi-dot"></i><span>A login form asking for your work password on an email link.</span></li>
        <li><i class="bi bi-dot"></i><span>A generic greeting rather than your real name and team.</span></li>
        <li><i class="bi bi-dot"></i><span>Pressure to act now, with no way to verify the request.</span></li>
        <li><i class="bi bi-dot"></i><span>No reference to a real card, statement or support case.</span></li>
    </ul>

    <div class="phished-actions">
        <a class="btn btn-light-mc" href="<?= $backLink ?>"><i class="bi bi-arrow-left me-1"></i> Back to the dashboard</a>
        <a class="btn btn-outline-mc" href="results.php" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.25)">
            <i class="bi bi-graph-up-arrow me-1"></i> See campaign results
        </a>
        <span class="phished-note">Remember the 3-Second Rule: check the sender, think, then click.</span>
    </div>
</div>

</body>
</html>
