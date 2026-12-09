<?php
/**
 * send_campaign.php
 * Step 1: pick recipients and "send" the simulation (creates a results row each).
 * Step 2: show the fake email exactly as the employee receives it.
 */
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$active     = 'campaigns';
$adminName  = $_SESSION['admin_name'] ?? 'Administrator';
$adminEmail = $_SESSION['admin_email'] ?? 'admin@mastercard.com';
$adminInit  = mc_initials($adminName);

$navEmployees = (int) db_scalar("SELECT COUNT(*) FROM employees");
$navCampaigns = (int) db_scalar("SELECT COUNT(*) FROM campaigns");

/* ---------------- Load campaign ---------------- */
$campaignId = (int) ($_GET['campaign_id'] ?? $_POST['campaign_id'] ?? 0);
$campaignRes = $campaignId > 0
    ? mysqli_query($conn, "SELECT * FROM campaigns WHERE id = $campaignId LIMIT 1")
    : null;
$campaign = $campaignRes ? mysqli_fetch_assoc($campaignRes) : null;

if (!$campaign) {
    header('Location: campaigns.php?msg=notfound');
    exit;
}

$notice     = '';
$noticeType = 'success';

/* ---------------- Mark an employee as "Reported" ---------------- */
if (isset($_GET['report'])) {
    $resultId = (int) $_GET['report'];
    $ownerRes = mysqli_query($conn, "SELECT employee_id FROM results WHERE id = $resultId AND campaign_id = $campaignId LIMIT 1");
    $owner    = $ownerRes ? mysqli_fetch_assoc($ownerRes) : null;

    if ($owner) {
        $empId = (int) $owner['employee_id'];
        mysqli_query($conn, "UPDATE employees SET status = 'Reported' WHERE id = $empId");
    }
    header('Location: send_campaign.php?campaign_id=' . $campaignId . '&reported=1');
    exit;
}

if (isset($_GET['reported'])) {
    $notice = 'Phishing report recorded. That employee correctly flagged the email.';
}

/* ---------------- Send the simulation ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send') {
    $selected = isset($_POST['recipients']) && is_array($_POST['recipients']) ? $_POST['recipients'] : array();
    $sent     = 0;

    foreach ($selected as $employeeId) {
        $empId = (int) $employeeId;
        if ($empId <= 0) {
            continue;
        }

        // Never send the same campaign to the same person twice.
        $already = (int) db_scalar("SELECT COUNT(*) FROM results WHERE campaign_id = $campaignId AND employee_id = $empId");
        if ($already > 0) {
            continue;
        }

        $inserted = mysqli_query($conn, "INSERT INTO results (employee_id, campaign_id) VALUES ($empId, $campaignId)");
        if ($inserted) {
            mysqli_query($conn, "UPDATE employees SET status = 'Sent' WHERE id = $empId AND status = 'Not Sent'");
            $sent++;
        }
    }

    header('Location: send_campaign.php?campaign_id=' . $campaignId . '&sent=' . $sent);
    exit;
}

if (isset($_GET['sent'])) {
    $sentNow = (int) $_GET['sent'];
    $notice  = $sentNow > 0
        ? $sentNow . ' simulation email' . ($sentNow === 1 ? '' : 's') . ' queued. Open a tracking link below to walk the employee journey.'
        : 'Nothing new to send — those employees already received this campaign.';
    $noticeType = $sentNow > 0 ? 'success' : 'info';
}

/* ---------------- Recipients + tracking data ---------------- */
$employees = mysqli_query($conn, "SELECT e.*, r.id AS result_id, r.opened_at, r.clicked_at, r.submitted_password
                                  FROM employees e
                                  LEFT JOIN results r ON r.employee_id = e.id AND r.campaign_id = $campaignId
                                  ORDER BY FIELD(e.team, 'HR', 'Marketing', 'IT', 'Engineering'), e.name ASC");

$recipients = array();
if ($employees) {
    while ($row = mysqli_fetch_assoc($employees)) {
        $recipients[] = $row;
    }
}

$sentCount    = (int) db_scalar("SELECT COUNT(*) FROM results WHERE campaign_id = $campaignId");
$clickedCount = (int) db_scalar("SELECT COUNT(*) FROM results WHERE campaign_id = $campaignId AND clicked_at IS NOT NULL");
$phishedCount = (int) db_scalar("SELECT COUNT(*) FROM results WHERE campaign_id = $campaignId AND submitted_password IS NOT NULL AND submitted_password <> ''");
$pending      = 0;
foreach ($recipients as $person) {
    if (empty($person['result_id'])) {
        $pending++;
    }
}

/* ---------------- Sample recipient for the preview ---------------- */
$sample = null;
$sampleRes = mysqli_query($conn, "SELECT r.id, e.name, e.email
                                  FROM results r
                                  JOIN employees e ON e.id = r.employee_id
                                  WHERE r.campaign_id = $campaignId
                                  ORDER BY r.id ASC
                                  LIMIT 1");
if ($sampleRes && mysqli_num_rows($sampleRes) > 0) {
    $sample = mysqli_fetch_assoc($sampleRes);
}

$previewName  = $sample ? $sample['name'] : 'Ayesha Khan';
$previewEmail = $sample ? $sample['email'] : 'ayesha.khan@mastercard-demo.com';

$rawBody     = $campaign['body'];
$renderBody  = (strpos($rawBody, '<') !== false) ? $rawBody : nl2br(htmlspecialchars($rawBody, ENT_QUOTES, 'UTF-8'));
$renderBody  = str_replace(
    array('{{name}}', '{{email}}', '{{date}}'),
    array(htmlspecialchars($previewName, ENT_QUOTES, 'UTF-8'), htmlspecialchars($previewEmail, ENT_QUOTES, 'UTF-8'), date('d M Y')),
    $renderBody
);

$simulateLink = $sample ? ('simulate.php?rid=' . (int) $sample['id']) : '';
$reportLink   = $sample ? ('send_campaign.php?campaign_id=' . $campaignId . '&report=' . (int) $sample['id']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Launch: <?= htmlspecialchars($campaign['title'], ENT_QUOTES, 'UTF-8') ?> | Mastercard Security Awareness</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="mc-logo">
                <span class="mc-circle mc-red"></span>
                <span class="mc-circle mc-orange"></span>
            </span>
            <div class="brand-text"><strong>mastercard</strong><small>Security Awareness</small></div>
        </div>

        <nav class="sidebar-nav">
            <span class="nav-section">Workspace</span>
            <a class="nav-link" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a class="nav-link" href="employees.php"><i class="bi bi-people-fill"></i> Employees <span class="nav-count"><?= $navEmployees ?></span></a>
            <a class="nav-link active" href="campaigns.php"><i class="bi bi-envelope-paper-fill"></i> Campaigns <span class="nav-count"><?= $navCampaigns ?></span></a>
            <a class="nav-link" href="results.php"><i class="bi bi-graph-up-arrow"></i> Results</a>
            <span class="nav-section">Simulation</span>
            <a class="nav-link" href="campaigns.php"><i class="bi bi-send-fill"></i> Launch Simulation</a>
        </nav>

        <div class="sidebar-cta">
            <strong><span class="dot"></span>Simulation engine live</strong>
            Local training environment &mdash; no real emails leave this server.
        </div>

        <div class="sidebar-footer">
            <a class="nav-link logout" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="backdrop"></div>

    <div class="main">
        <header class="topbar">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
            <form class="topbar-search" method="GET" action="employees.php">
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search employees, teams, departments...">
            </form>
            <div class="topbar-actions">
                <a class="icon-btn" href="results.php" title="Latest results"><i class="bi bi-bell"></i><span class="ping"></span></a>
                <a class="icon-btn" href="campaigns.php" title="New campaign"><i class="bi bi-plus-lg"></i></a>
                <div class="dropdown">
                    <button class="admin-chip" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= htmlspecialchars($adminInit, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="meta">
                            <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span>Administrator</span>
                        </span>
                        <i class="bi bi-chevron-down caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted"><?= htmlspecialchars($adminEmail, ENT_QUOTES, 'UTF-8') ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item" href="results.php"><i class="bi bi-table me-2"></i>All results</a></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="page-head">
                <div>
                    <span class="page-eyebrow"><i class="bi bi-send-fill"></i> Launch simulation</span>
                    <h1 class="page-title"><?= htmlspecialchars($campaign['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($campaign['subject'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="btn-row">
                    <a class="btn btn-outline-mc" href="campaigns.php"><i class="bi bi-arrow-left me-1"></i> Back to campaigns</a>
                    <a class="btn btn-outline-mc" href="results.php"><i class="bi bi-graph-up-arrow me-1"></i> Results</a>
                </div>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-<?= $noticeType ?> mb-3" role="alert">
                    <i class="bi bi-info-circle-fill"></i>
                    <span><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Recipients</p>
                            <h3 class="stat-value"><?= $sentCount ?></h3>
                            <span class="stat-note">of <?= count($recipients) ?> employees</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="bi bi-cursor-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Clicked</p>
                            <h3 class="stat-value"><?= $clickedCount ?></h3>
                            <span class="stat-note">opened the fake login</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="bi bi-shield-exclamation"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Phished</p>
                            <h3 class="stat-value"><?= $phishedCount ?></h3>
                            <span class="stat-note">submitted credentials</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="bi bi-hourglass-split"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Not sent yet</p>
                            <h3 class="stat-value"><?= $pending ?></h3>
                            <span class="stat-note">ready to receive</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Fake email preview -->
                <div class="col-xl-7">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Email preview</h2>
                                <p class="panel-sub">Exactly what the employee sees in their inbox</p>
                            </div>
                            <span class="badge-status st-clicked">Simulated email</span>
                        </div>

                        <div class="mail-shell">
                            <div class="mail-head">
                                <div class="row-line"><strong>From</strong> <span>Mastercard Security &lt;security@mastercard-alerts.com&gt;</span></div>
                                <div class="row-line"><strong>To</strong> <span><?= htmlspecialchars($previewName, ENT_QUOTES, 'UTF-8') ?> &lt;<?= htmlspecialchars($previewEmail, ENT_QUOTES, 'UTF-8') ?>&gt;</span></div>
                                <div class="row-line"><strong>Subject</strong> <span><?= htmlspecialchars($campaign['subject'], ENT_QUOTES, 'UTF-8') ?></span></div>
                            </div>

                            <div class="mail-body">
                                <?= $renderBody ?>

                                <?php if ($sample): ?>
                                    <div class="mail-cta">
                                        <a class="mail-btn" href="<?= htmlspecialchars($simulateLink, ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="bi bi-shield-lock"></i> Verify Account
                                        </a>
                                    </div>
                                    <div class="mt-3">
                                        <a href="<?= htmlspecialchars($reportLink, ENT_QUOTES, 'UTF-8') ?>" class="text-muted-sm">
                                            <i class="bi bi-flag"></i> Report this email as phishing
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info mt-4 mb-0">
                                        <i class="bi bi-info-circle-fill"></i>
                                        <span>Send the campaign first &mdash; then the trackable "Verify Account" link appears here.</span>
                                    </div>
                                <?php endif; ?>

                                <div class="mail-sig">
                                    <span class="mc-logo sm">
                                        <span class="mc-circle mc-red"></span>
                                        <span class="mc-circle mc-orange"></span>
                                    </span>
                                    <div>Mastercard Global Security<br>This mailbox is not monitored.</div>
                                </div>
                            </div>
                        </div>

                        <div class="danger-hint mt-3">
                            <i class="bi bi-link-45deg"></i>
                            <span>The button opens <span class="code-pill">simulate.php?rid=<?= $sample ? (int) $sample['id'] : 'ID' ?></span> &mdash; a fake login page used for training only.</span>
                        </div>
                    </div>
                </div>

                <!-- Recipients -->
                <div class="col-xl-5">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Choose recipients</h2>
                                <p class="panel-sub">Select who receives this simulation</p>
                            </div>
                            <span class="badge-status st-sent"><?= $pending ?> pending</span>
                        </div>

                        <form method="POST" action="send_campaign.php">
                            <input type="hidden" name="action" value="send">
                            <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-check d-flex align-items-center gap-2 text-muted-sm mb-0">
                                    <input class="form-check-input" type="checkbox" id="selectAll" checked>
                                    <span>Select all pending</span>
                                </label>
                                <span class="text-muted-sm"><?= count($recipients) ?> employees</span>
                            </div>

                            <div class="table-wrap" style="max-height:340px;overflow-y:auto;border:1px solid var(--border)">
                                <table class="table-modern">
                                    <tbody>
                                    <?php if (count($recipients) > 0): ?>
                                        <?php foreach ($recipients as $person): ?>
                                            <?php $alreadySent = !empty($person['result_id']); ?>
                                            <tr>
                                                <td style="width:42px">
                                                    <input class="form-check-input recipient-box" type="checkbox"
                                                           name="recipients[]" value="<?= (int) $person['id'] ?>"
                                                           <?= $alreadySent ? 'checked disabled' : 'checked' ?>>
                                                </td>
                                                <td>
                                                    <div class="person">
                                                        <span class="avatar a<?= (($person['id'] - 1) % 5) + 1 ?>"><?= htmlspecialchars(mc_initials($person['name']), ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="who">
                                                            <strong><?= htmlspecialchars($person['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <span><?= htmlspecialchars($person['team'], ENT_QUOTES, 'UTF-8') ?></span>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="text-end">
                                                    <?php if ($alreadySent): ?>
                                                        <span class="badge-status <?= status_class($person['status']) ?>"><?= htmlspecialchars($person['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <?php else: ?>
                                                        <span class="badge-status st-notsent">Ready</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3">
                                                <div class="empty-state">
                                                    <i class="bi bi-person-plus"></i>
                                                    <strong>No employees yet</strong>
                                                    <a href="employees.php">Add employees first</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <button type="submit" class="btn btn-mc w-100 mt-3" <?= $pending === 0 ? 'disabled' : '' ?>>
                                <i class="bi bi-send-fill me-1"></i> Send simulation to selected
                            </button>
                            <span class="field-hint text-center d-block mt-2">
                                <?= $pending > 0 ? 'No real email is sent — links are opened from this dashboard.' : 'Everyone already received this campaign.' ?>
                            </span>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tracking table -->
            <div class="panel tight mt-3">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title">Employee journey &amp; tracking links</h2>
                        <p class="panel-sub">Open a link to simulate that employee clicking the email</p>
                    </div>
                    <a class="btn btn-soft btn-sm" href="results.php?campaign=<?= $campaignId ?>"><i class="bi bi-table me-1"></i> Results</a>
                </div>

                <div class="table-wrap">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Team</th>
                                <th>Sent</th>
                                <th>Opened</th>
                                <th>Clicked</th>
                                <th>Status</th>
                                <th class="text-end">Tracking link</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (count($recipients) > 0): ?>
                            <?php foreach ($recipients as $person): ?>
                                <tr>
                                    <td>
                                        <div class="person">
                                            <span class="avatar a<?= (($person['id'] - 1) % 5) + 1 ?>"><?= htmlspecialchars(mc_initials($person['name']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="who">
                                                <strong><?= htmlspecialchars($person['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= htmlspecialchars($person['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </span>
                                        </div>
                                    </td>
                                    <td><span class="team-chip"><?= htmlspecialchars($person['team'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="text-muted-sm"><?= !empty($person['result_id']) ? '<span class="badge-status st-sent">Sent</span>' : '&mdash;' ?></td>
                                    <td class="text-muted-sm"><?= !empty($person['opened_at']) ? fmt_date($person['opened_at'], 'd M, H:i') : '&mdash;' ?></td>
                                    <td class="text-muted-sm"><?= !empty($person['clicked_at']) ? fmt_date($person['clicked_at'], 'd M, H:i') : '&mdash;' ?></td>
                                    <td><span class="badge-status <?= status_class($person['status']) ?>"><?= htmlspecialchars($person['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="text-end">
                                        <?php if (!empty($person['result_id'])): ?>
                                            <a class="btn btn-soft btn-sm" href="simulate.php?rid=<?= (int) $person['result_id'] ?>" target="_blank">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> Open
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted-sm">Not sent</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="bi bi-envelope-open"></i>
                                        <strong>No employees to track</strong>
                                        <a href="employees.php">Add employees</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('backdrop');
    document.getElementById('sidebarToggle').addEventListener('click', function () {
        sidebar.classList.toggle('open');
        backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', function () {
        sidebar.classList.remove('open');
        backdrop.classList.remove('show');
    });

    var selectAll = document.getElementById('selectAll');
    var boxes = document.querySelectorAll('.recipient-box:not(:disabled)');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            boxes.forEach(function (box) { box.checked = selectAll.checked; });
        });
    }
</script>
</body>
</html>
