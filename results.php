<?php
/**
 * results.php - campaign results, per-team success rate and captured responses.
 * Every figure on this page comes from a live SQL query.
 */
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$active     = 'results';
$adminName  = $_SESSION['admin_name'] ?? 'Administrator';
$adminEmail = $_SESSION['admin_email'] ?? 'admin@mastercard.com';
$adminInit  = mc_initials($adminName);

$navEmployees = (int) db_scalar("SELECT COUNT(*) FROM employees");
$navCampaigns = (int) db_scalar("SELECT COUNT(*) FROM campaigns");

/* ---------------- Campaign filter ---------------- */
$campaignFilter = isset($_GET['campaign']) ? (int) $_GET['campaign'] : 0;
$campaignList   = mysqli_query($conn, "SELECT id, title FROM campaigns ORDER BY created_at DESC, id DESC");

$campaignWhere = $campaignFilter > 0 ? " AND r.campaign_id = $campaignFilter" : '';

$filterTitle = 'All campaigns';
if ($campaignFilter > 0) {
    $titleRes = mysqli_query($conn, "SELECT title FROM campaigns WHERE id = $campaignFilter LIMIT 1");
    if ($titleRes && mysqli_num_rows($titleRes) > 0) {
        $titleRow    = mysqli_fetch_assoc($titleRes);
        $filterTitle = $titleRow['title'];
    } else {
        $campaignFilter = 0;
        $campaignWhere  = '';
    }
}

/* ---------------- Summary numbers ---------------- */
$totalSent    = (int) db_scalar("SELECT COUNT(*) FROM results r WHERE 1=1" . $campaignWhere);
$totalClicked = (int) db_scalar("SELECT COUNT(*) FROM results r WHERE r.clicked_at IS NOT NULL" . $campaignWhere);
$totalPhished = (int) db_scalar("SELECT COUNT(*) FROM results r WHERE r.submitted_password IS NOT NULL AND r.submitted_password <> ''" . $campaignWhere);
$totalReported = (int) db_scalar("SELECT COUNT(*) FROM employees e
                                  WHERE e.status = 'Reported'
                                  AND EXISTS (SELECT 1 FROM results r WHERE r.employee_id = e.id" . $campaignWhere . ")");

$clickRate = $totalSent > 0 ? round(($totalClicked / $totalSent) * 100, 1) : 0;
$phishRate = $totalSent > 0 ? round(($totalPhished / $totalSent) * 100, 1) : 0;
$safeCount = max(0, $totalSent - $totalPhished);

/* ---------------- Per-team success rate (SQL GROUP BY) ---------------- */
$teamOrder = array('HR', 'Marketing', 'IT', 'Engineering');
$teamData  = array();
foreach ($teamOrder as $team) {
    $teamData[$team] = array('sent' => 0, 'clicked' => 0, 'phished' => 0, 'rate' => 0);
}

$teamSql = "SELECT e.team,
                   COUNT(r.id) AS sent,
                   SUM(r.clicked_at IS NOT NULL) AS clicked,
                   SUM(r.submitted_password IS NOT NULL AND r.submitted_password <> '') AS phished
            FROM results r
            JOIN employees e ON e.id = r.employee_id
            WHERE 1=1" . $campaignWhere . "
            GROUP BY e.team";
$teamRes = mysqli_query($conn, $teamSql);
if ($teamRes) {
    while ($row = mysqli_fetch_assoc($teamRes)) {
        $team = $row['team'];
        if (!isset($teamData[$team])) {
            $teamData[$team] = array('sent' => 0, 'clicked' => 0, 'phished' => 0, 'rate' => 0);
        }
        $teamData[$team]['sent']    = (int) $row['sent'];
        $teamData[$team]['clicked'] = (int) $row['clicked'];
        $teamData[$team]['phished'] = (int) $row['phished'];
        $teamData[$team]['rate']    = $teamData[$team]['sent'] > 0
            ? round(($teamData[$team]['phished'] / $teamData[$team]['sent']) * 100, 1)
            : 0;
    }
    mysqli_free_result($teamRes);
}

/* ---------------- Detailed responses ---------------- */
$detailSql = "SELECT r.id, r.opened_at, r.clicked_at, r.submitted_password,
                     e.name, e.email, e.team, e.status,
                     c.title AS campaign_title
              FROM results r
              JOIN employees e ON e.id = r.employee_id
              LEFT JOIN campaigns c ON c.id = r.campaign_id
              WHERE 1=1" . $campaignWhere . "
              ORDER BY r.id DESC";
$details     = mysqli_query($conn, $detailSql);
$detailCount = $details ? mysqli_num_rows($details) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Results | Mastercard Security Awareness</title>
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
            <a class="nav-link" href="campaigns.php"><i class="bi bi-envelope-paper-fill"></i> Campaigns <span class="nav-count"><?= $navCampaigns ?></span></a>
            <a class="nav-link active" href="results.php"><i class="bi bi-graph-up-arrow"></i> Results</a>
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
                    <span class="page-eyebrow"><i class="bi bi-graph-up-arrow"></i> Analysis</span>
                    <h1 class="page-title">Campaign results</h1>
                    <p class="page-sub"><i class="bi bi-funnel me-1"></i><?= htmlspecialchars($filterTitle, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <form method="GET" action="results.php" class="btn-row align-items-center">
                    <select class="form-select" name="campaign" onchange="this.form.submit()" style="min-width:220px">
                        <option value="0">All campaigns</option>
                        <?php if ($campaignList): ?>
                            <?php while ($camp = mysqli_fetch_assoc($campaignList)): ?>
                                <option value="<?= (int) $camp['id'] ?>" <?= $campaignFilter === (int) $camp['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($camp['title'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    <a class="btn btn-outline-mc" href="campaigns.php"><i class="bi bi-send-fill me-1"></i> Launch</a>
                </form>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Recipients</p>
                            <h3 class="stat-value"><?= $totalSent ?></h3>
                            <span class="stat-note">simulation emails sent</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="bi bi-cursor-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Click rate</p>
                            <h3 class="stat-value"><?= $clickRate ?>%</h3>
                            <span class="stat-note"><span class="down"><?= $totalClicked ?></span> clicked the link</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="bi bi-shield-exclamation"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Phishing success</p>
                            <h3 class="stat-value"><?= $phishRate ?>%</h3>
                            <span class="stat-note"><span class="down"><?= $totalPhished ?></span> submitted credentials</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="bi bi-flag-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Reported</p>
                            <h3 class="stat-value"><?= $totalReported ?></h3>
                            <span class="stat-note"><?= $safeCount ?> did not submit a password</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Per-team table -->
                <div class="col-xl-7">
                    <div class="panel tight h-100">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Success rate by team</h2>
                                <p class="panel-sub">Grouped with SQL &mdash; phished recipients divided by recipients per team</p>
                            </div>
                            <span class="badge-status st-phished"><?= $phishRate ?>% overall</span>
                        </div>

                        <div class="table-wrap">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Team</th>
                                        <th>Sent</th>
                                        <th>Clicked</th>
                                        <th>Phished</th>
                                        <th style="min-width:170px">Success rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($teamOrder as $team): ?>
                                    <?php
                                    $row       = $teamData[$team];
                                    $fillClass = $row['rate'] >= 50 ? '' : ($row['rate'] >= 25 ? 'mid' : 'low');
                                    ?>
                                    <tr>
                                        <td><span class="team-chip"><?= htmlspecialchars($team, ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><strong><?= $row['sent'] ?></strong></td>
                                        <td class="text-muted-sm"><?= $row['clicked'] ?></td>
                                        <td><span class="badge-status st-phished"><?= $row['phished'] ?></span></td>
                                        <td>
                                            <div class="rate-cell">
                                                <div class="rate-top">
                                                    <span><?= $row['phished'] ?>/<?= $row['sent'] ?></span>
                                                    <strong><?= $row['rate'] ?>%</strong>
                                                </div>
                                                <div class="rate-bar">
                                                    <div class="rate-fill <?= $fillClass ?>" style="width: <?= min(100, $row['rate']) ?>%"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="panel-head" style="padding-bottom:16px">
                            <p class="panel-sub mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Rate = phished recipients / recipients in that team. A high rate means that team needs more training.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Chart -->
                <div class="col-xl-5">
                    <div class="panel h-100">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Team comparison</h2>
                                <p class="panel-sub">Live success rate per department</p>
                            </div>
                        </div>
                        <div class="chart-box sm"><canvas id="resultsChart"></canvas></div>
                        <div class="chart-legend">
                            <span><span class="legend-dot" style="background:#EB001B"></span>Phished</span>
                            <span><span class="legend-dot" style="background:#12B886"></span>Did not submit</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed responses -->
            <div class="panel tight mt-3">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title">Individual responses <span class="text-muted-sm">(<?= $detailCount ?>)</span></h2>
                        <p class="panel-sub">Passwords are hidden by default &mdash; click the eye to reveal a captured value</p>
                    </div>
                    <a class="btn btn-soft btn-sm" href="results.php"><i class="bi bi-arrow-clockwise me-1"></i> Refresh</a>
                </div>

                <div class="table-wrap">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Team</th>
                                <th>Campaign</th>
                                <th>Opened</th>
                                <th>Clicked</th>
                                <th>Captured password</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($detailCount > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($details)): ?>
                                <?php $hasPassword = ($row['submitted_password'] !== null && $row['submitted_password'] !== ''); ?>
                                <tr>
                                    <td>
                                        <div class="person">
                                            <span class="avatar a<?= (($row['id'] - 1) % 5) + 1 ?>"><?= htmlspecialchars(mc_initials($row['name']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="who">
                                                <strong><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </span>
                                        </div>
                                    </td>
                                    <td><span class="team-chip"><?= htmlspecialchars($row['team'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="text-muted-sm"><?= htmlspecialchars((string) $row['campaign_title'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-muted-sm"><?= fmt_date($row['opened_at'], 'd M, H:i') ?></td>
                                    <td class="text-muted-sm"><?= fmt_date($row['clicked_at'], 'd M, H:i') ?></td>
                                    <td>
                                        <?php if ($hasPassword): ?>
                                            <span class="pwd-cell">
                                                <span class="pwd-mask" data-pwd="<?= htmlspecialchars($row['submitted_password'], ENT_QUOTES, 'UTF-8') ?>">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                                                <button type="button" class="btn btn-icon pwd-toggle-btn" title="Show or hide password" aria-label="Show or hide password">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted-sm">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge-status <?= status_class($row['status']) ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <strong>No results for this filter</strong>
                                        <a href="campaigns.php">Launch a campaign</a> to collect responses.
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
                <span>Captured passwords are training evidence only. They are stored in your local <span class="code-pill">phishing_db</span> database and never used to sign in anywhere.</span>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // Sidebar (mobile)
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

    // Per-team chart
    new Chart(document.getElementById('resultsChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($teamOrder) ?>,
            datasets: [{
                label: 'Success rate',
                data: <?= json_encode(array_map(function ($t) use ($teamData) { return $teamData[$t]['rate']; }, $teamOrder)) ?>,
                backgroundColor: ['#EB001B', '#F79E1B', '#2F6FED', '#7A5AF8'],
                borderRadius: 8,
                maxBarThickness: 40
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) { return ctx.parsed.y + '% phished'; }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true, max: 100,
                    ticks: { callback: function (v) { return v + '%'; }, color: '#8593a8', font: { size: 11, family: 'Poppins' } },
                    grid: { color: '#eef2f8' },
                    border: { display: false }
                },
                x: {
                    ticks: { color: '#4a5a72', font: { size: 11, family: 'Poppins', weight: '500' } },
                    grid: { display: false },
                    border: { display: false }
                }
            }
        }
    });

    // Reveal / hide captured passwords
    document.querySelectorAll('.pwd-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mask = btn.parentElement.querySelector('.pwd-mask');
            var icon = btn.querySelector('i');
            var shown = mask.dataset.shown === '1';

            if (shown) {
                mask.textContent = '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022';
                mask.dataset.shown = '0';
                icon.className = 'bi bi-eye';
            } else {
                mask.textContent = mask.dataset.pwd;
                mask.dataset.shown = '1';
                icon.className = 'bi bi-eye-slash';
            }
        });
    });
</script>
</body>
</html>
