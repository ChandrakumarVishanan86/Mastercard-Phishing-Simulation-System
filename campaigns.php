<?php
/**
 * campaigns.php - create phishing campaigns and list existing ones.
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

/* ---------------- Create campaign ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title   = trim($_POST['title'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body    = trim($_POST['body'] ?? '');

    if ($title === '' || $subject === '' || $body === '') {
        header('Location: campaigns.php?msg=invalid');
        exit;
    }

    $safeTitle   = db_escape($title);
    $safeSubject = db_escape($subject);
    $safeBody    = db_escape($body);

    $ok = mysqli_query($conn, "INSERT INTO campaigns (title, subject, body)
                               VALUES ('$safeTitle', '$safeSubject', '$safeBody')");

    header('Location: campaigns.php?msg=' . ($ok ? 'created' : 'error'));
    exit;
}

$messages = array(
    'created'  => array('Campaign created. Use Launch Simulation to send it.', 'success'),
    'invalid'  => array('Please provide a title, a subject and an email body.', 'danger'),
    'error'    => array('The campaign could not be saved. Please try again.', 'danger'),
    'notfound' => array('That campaign no longer exists.', 'danger'),
);
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

/* ---------------- Campaign list ---------------- */
$campaignSql = "SELECT c.*,
                       (SELECT COUNT(*) FROM results r WHERE r.campaign_id = c.id) AS sent_count,
                       (SELECT COUNT(*) FROM results r WHERE r.campaign_id = c.id AND r.clicked_at IS NOT NULL) AS clicked_count,
                       (SELECT COUNT(*) FROM results r WHERE r.campaign_id = c.id AND r.submitted_password IS NOT NULL AND r.submitted_password <> '') AS phished_count
                FROM campaigns c
                ORDER BY c.created_at DESC, c.id DESC";
$campaigns = mysqli_query($conn, $campaignSql);
$totalCampaigns = $campaigns ? mysqli_num_rows($campaigns) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Campaigns | Mastercard Security Awareness</title>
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
                    <span class="page-eyebrow"><i class="bi bi-envelope-paper-fill"></i> Campaigns</span>
                    <h1 class="page-title">Phishing campaigns</h1>
                    <p class="page-sub">Write a lure, then launch it against your teams to measure awareness.</p>
                </div>
                <a class="btn btn-outline-mc" href="results.php"><i class="bi bi-graph-up-arrow me-1"></i> View results</a>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash[1] ?> mb-3" role="alert">
                    <i class="bi <?= $flash[1] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill' ?>"></i>
                    <span><?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <!-- Create form -->
                <div class="col-lg-4">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Create campaign</h2>
                                <p class="panel-sub">Build the fake email your staff will see.</p>
                            </div>
                            <span class="stat-icon red" style="width:38px;height:38px;font-size:1rem;border-radius:11px"><i class="bi bi-megaphone-fill"></i></span>
                        </div>

                        <form method="POST" action="campaigns.php">
                            <input type="hidden" name="action" value="create">

                            <div class="mb-3">
                                <label class="form-label" for="title">Campaign title</label>
                                <input type="text" class="form-control" id="title" name="title"
                                       placeholder="e.g. Account Verification Alert" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="subject">Email subject</label>
                                <input type="text" class="form-control" id="subject" name="subject"
                                       placeholder="e.g. Urgent: Your Mastercard access is suspended" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="body">Email body</label>
                                <textarea class="form-control" id="body" name="body" required
                                          placeholder="Dear {{name}},&#10;&#10;We detected unusual activity..."></textarea>
                                <span class="field-hint"><span class="code-pill">{{name}}</span> and <span class="code-pill">{{date}}</span> are replaced per recipient.</span>
                            </div>

                            <button type="submit" class="btn btn-mc w-100">
                                <i class="bi bi-plus-lg me-1"></i> Save campaign
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Campaign list -->
                <div class="col-lg-8">
                    <div class="panel tight">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">All campaigns <span class="text-muted-sm">(<?= $totalCampaigns ?>)</span></h2>
                                <p class="panel-sub">Launch any campaign to open the fake email preview</p>
                            </div>
                        </div>

                        <div class="table-wrap">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Campaign</th>
                                        <th>Sent</th>
                                        <th>Clicked</th>
                                        <th>Phished</th>
                                        <th>Created</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($totalCampaigns > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($campaigns)): ?>
                                        <tr>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar a<?= (($row['id'] - 1) % 5) + 1 ?>"><i class="bi bi-envelope-paper"></i></span>
                                                    <span class="who">
                                                        <strong><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <span class="d-block text-truncate" style="max-width:280px"><?= htmlspecialchars($row['subject'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </span>
                                                </div>
                                            </td>
                                            <td><strong><?= (int) $row['sent_count'] ?></strong></td>
                                            <td><span class="badge-status st-clicked"><?= (int) $row['clicked_count'] ?></span></td>
                                            <td><span class="badge-status st-phished"><?= (int) $row['phished_count'] ?></span></td>
                                            <td class="text-muted-sm"><?= fmt_date($row['created_at'], 'd M Y') ?></td>
                                            <td class="text-end">
                                                <a class="btn btn-mc btn-sm" href="send_campaign.php?campaign_id=<?= (int) $row['id'] ?>">
                                                    <i class="bi bi-send-fill me-1"></i> Launch
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <i class="bi bi-envelope-open"></i>
                                                <strong>No campaigns yet</strong>
                                                Create your first campaign using the form on the left.
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="danger-hint mt-3">
                        <i class="bi bi-shield-exclamation"></i>
                        <span>Simulation only: credentials entered in the fake login page are stored as training evidence and never used to sign in anywhere.</span>
                    </div>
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
</script>
</body>
</html>
