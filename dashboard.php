<?php
/**
 * dashboard.php - live security awareness overview.
 * Every number on this page comes from a SQL query against phishing_db.
 */
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$active     = 'dashboard';
$adminName  = $_SESSION['admin_name'] ?? 'Administrator';
$adminEmail = $_SESSION['admin_email'] ?? 'admin@mastercard.com';
$adminInit  = mc_initials($adminName);

/* ---------------- Live statistics ---------------- */
$navEmployees = (int) db_scalar("SELECT COUNT(*) FROM employees");
$navCampaigns = (int) db_scalar("SELECT COUNT(*) FROM campaigns");

$totalEmployees = $navEmployees;
$totalSent      = (int) db_scalar("SELECT COUNT(*) FROM results");
$totalClicked   = (int) db_scalar("SELECT COUNT(*) FROM results WHERE clicked_at IS NOT NULL");
$totalPhished   = (int) db_scalar("SELECT COUNT(DISTINCT employee_id) FROM results WHERE submitted_password IS NOT NULL AND submitted_password <> ''");
$totalReported  = (int) db_scalar("SELECT COUNT(*) FROM employees WHERE status = 'Reported'");
$totalOpened    = (int) db_scalar("SELECT COUNT(*) FROM results WHERE opened_at IS NOT NULL");

$clickRate   = $totalSent > 0 ? round(($totalClicked / $totalSent) * 100, 1) : 0;
$phishRate   = $totalSent > 0 ? round(($totalPhished / $totalSent) * 100, 1) : 0;
$reportRate  = $totalSent > 0 ? round(($totalReported / $totalSent) * 100, 1) : 0;
$ignored     = max(0, $totalEmployees - $totalClicked - $totalReported);

/* ---------------- Team statistics ---------------- */
$teamOrder = array('HR', 'Marketing', 'IT', 'Engineering');
$teamData  = array();
foreach ($teamOrder as $team) {
    $teamData[$team] = array('total' => 0, 'phished' => 0, 'clicked' => 0, 'reported' => 0, 'rate' => 0);
}

$teamSql = "SELECT team,
                   COUNT(*) AS total,
                   SUM(status = 'Phished') AS phished,
                   SUM(status IN ('Phished','Clicked')) AS clicked,
                   SUM(status = 'Reported') AS reported
            FROM employees
            GROUP BY team";
$teamResult = mysqli_query($conn, $teamSql);
if ($teamResult) {
    while ($row = mysqli_fetch_assoc($teamResult)) {
        $team = $row['team'];
        if (!isset($teamData[$team])) {
            $teamData[$team] = array('total' => 0, 'phished' => 0, 'clicked' => 0, 'reported' => 0, 'rate' => 0);
        }
        $teamData[$team]['total']    = (int) $row['total'];
        $teamData[$team]['phished']  = (int) $row['phished'];
        $teamData[$team]['clicked']  = (int) $row['clicked'];
        $teamData[$team]['reported'] = (int) $row['reported'];
        $teamData[$team]['rate']     = $teamData[$team]['total'] > 0
            ? round(($teamData[$team]['phished'] / $teamData[$team]['total']) * 100, 1)
            : 0;
    }
    mysqli_free_result($teamResult);
}

$teamLabels   = array();
$teamRates    = array();
$teamBench    = array('HR' => 75, 'Marketing' => 38, 'IT' => 18, 'Engineering' => 12);
$benchmarkSet = array();
foreach ($teamOrder as $team) {
    $teamLabels[]   = $team;
    $teamRates[]    = $teamData[$team]['rate'];
    $benchmarkSet[] = $teamBench[$team];
}

/* ---------------- Recent simulation activity ---------------- */
$recentSql = "SELECT r.id, r.opened_at, r.clicked_at, r.submitted_password,
                     e.name, e.email, e.team, e.status,
                     c.title AS campaign_title
              FROM results r
              JOIN employees e ON e.id = r.employee_id
              LEFT JOIN campaigns c ON c.id = r.campaign_id
              ORDER BY r.id DESC
              LIMIT 6";
$recent = mysqli_query($conn, $recentSql);

$greeting = 'Good morning';
$hour     = (int) date('G');
if ($hour >= 12 && $hour < 18) {
    $greeting = 'Good afternoon';
} elseif ($hour >= 18) {
    $greeting = 'Good evening';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Mastercard Security Awareness</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">

    <!-- Sidebar -->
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
            <a class="nav-link active" href="dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a class="nav-link" href="employees.php"><i class="bi bi-people-fill"></i> Employees <span class="nav-count"><?= $navEmployees ?></span></a>
            <a class="nav-link" href="campaigns.php"><i class="bi bi-envelope-paper-fill"></i> Campaigns <span class="nav-count"><?= $navCampaigns ?></span></a>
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
        <!-- Top navbar -->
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
                    <span class="page-eyebrow"><i class="bi bi-shield-lock-fill"></i> Admin overview</span>
                    <h1 class="page-title"><?= $greeting ?>, <?= htmlspecialchars(explode(' ', $adminName)[0], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub">Here is how your organisation is performing against phishing simulations.</p>
                </div>
                <div class="btn-row">
                    <a class="btn btn-outline-mc" href="employees.php"><i class="bi bi-person-plus me-1"></i> Add employee</a>
                    <a class="btn btn-mc" href="campaigns.php"><i class="bi bi-megaphone me-1"></i> New campaign</a>
                </div>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Total Employees</p>
                            <h3 class="stat-value"><?= $totalEmployees ?></h3>
                            <span class="stat-note">Across 4 departments</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon orange"><i class="bi bi-envelope-paper-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Emails Sent</p>
                            <h3 class="stat-value"><?= $totalSent ?></h3>
                            <span class="stat-note"><?= $totalOpened ?> opened so far</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon red"><i class="bi bi-cursor-fill"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Click Rate</p>
                            <h3 class="stat-value"><?= $clickRate ?>%</h3>
                            <span class="stat-note"><span class="down"><?= $totalClicked ?></span> of <?= $totalSent ?> clicked a link</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="bi bi-shield-exclamation"></i></div>
                        <div class="stat-body">
                            <p class="stat-label">Phishing Success</p>
                            <h3 class="stat-value"><?= $phishRate ?>%</h3>
                            <span class="stat-note"><span class="down"><?= $totalPhished ?></span> submitted credentials</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row g-3 mb-3">
                <div class="col-xl-8">
                    <div class="panel h-100">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Team-wise success rate</h2>
                                <p class="panel-sub">Share of each team that submitted credentials, live from the database</p>
                            </div>
                            <a class="btn btn-soft btn-sm" href="results.php"><i class="bi bi-bar-chart-line me-1"></i> Full breakdown</a>
                        </div>
                        <div class="chart-box"><canvas id="teamChart"></canvas></div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="panel h-100">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Response breakdown</h2>
                                <p class="panel-sub">Clicked vs reported vs ignored</p>
                            </div>
                        </div>
                        <div class="chart-box sm"><canvas id="responseChart"></canvas></div>
                        <div class="chart-legend">
                            <span><span class="legend-dot" style="background:#EB001B"></span>Clicked <?= $totalClicked ?></span>
                            <span><span class="legend-dot" style="background:#12B886"></span>Reported <?= $totalReported ?></span>
                            <span><span class="legend-dot" style="background:#cbd5e1"></span>Ignored <?= $ignored ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent activity + team rates -->
            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="panel tight h-100">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Recent simulation activity</h2>
                                <p class="panel-sub">Latest employee responses</p>
                            </div>
                            <a class="btn btn-soft btn-sm" href="results.php">View all</a>
                        </div>
                        <div class="table-wrap">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Team</th>
                                        <th>Status</th>
                                        <th>Last action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($recent)): ?>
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
                                            <td><span class="badge-status <?= status_class($row['status']) ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td class="text-muted-sm">
                                                <?= $row['clicked_at'] ? 'Clicked &middot; ' . fmt_date($row['clicked_at'], 'd M, H:i') : ($row['opened_at'] ? 'Opened &middot; ' . fmt_date($row['opened_at'], 'd M, H:i') : 'Delivered') ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <strong>No simulations yet</strong>
                                                Launch a campaign to start collecting results.
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="panel h-100">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">Team vulnerability</h2>
                                <p class="panel-sub">Phished employees per team</p>
                            </div>
                            <span class="badge-status st-reported">Report rate <?= $reportRate ?>%</span>
                        </div>

                        <?php foreach ($teamOrder as $team): ?>
                            <?php
                            $teamRow   = $teamData[$team];
                            $fillClass = $teamRow['rate'] >= 50 ? '' : ($teamRow['rate'] >= 25 ? 'mid' : 'low');
                            ?>
                            <div class="mb-3">
                                <div class="rate-top">
                                    <span><strong><?= htmlspecialchars($team, ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span class="text-muted-sm">&middot; <?= $teamRow['phished'] ?>/<?= $teamRow['total'] ?> phished</span>
                                    </span>
                                    <span><?= $teamRow['rate'] ?>%</span>
                                </div>
                                <div class="rate-bar">
                                    <div class="rate-fill <?= $fillClass ?>" style="width: <?= min(100, $teamRow['rate']) ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="danger-hint mt-3">
                            <i class="bi bi-lightbulb"></i>
                            <span>Teams above 50% need a refresher on the 3-Second Rule: check the sender, think, then click.</span>
                        </div>
                    </div>
                </div>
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

    // Bar chart - team wise success rate (live + benchmark)
    new Chart(document.getElementById('teamChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($teamLabels) ?>,
            datasets: [
                {
                    label: 'Live success rate',
                    data: <?= json_encode($teamRates) ?>,
                    backgroundColor: '#EB001B',
                    borderRadius: 8,
                    maxBarThickness: 38
                },
                {
                    label: 'Industry benchmark (Forage)',
                    data: <?= json_encode($benchmarkSet) ?>,
                    backgroundColor: 'rgba(10, 25, 49, 0.14)',
                    borderRadius: 8,
                    maxBarThickness: 38
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, boxWidth: 8, padding: 16, font: { family: 'Poppins', size: 11 } }
                },
                tooltip: {
                    callbacks: {
                        label: function (ctx) { return ctx.dataset.label + ': ' + ctx.parsed.y + '%'; }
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
                    ticks: { color: '#4a5a72', font: { size: 12, family: 'Poppins', weight: '500' } },
                    grid: { display: false },
                    border: { display: false }
                }
            }
        }
    });

    // Doughnut - clicked / reported / ignored
    new Chart(document.getElementById('responseChart'), {
        type: 'doughnut',
        data: {
            labels: ['Clicked', 'Reported', 'Ignored'],
            datasets: [{
                data: [<?= $totalClicked ?>, <?= $totalReported ?>, <?= $ignored ?>],
                backgroundColor: ['#EB001B', '#12B886', '#cbd5e1'],
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                            var pct = total ? Math.round((ctx.parsed / total) * 100) : 0;
                            return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
</script>
</body>
</html>
