<?php
/**
 * employees.php - full CRUD for simulation targets.
 * Add, list, edit and delete employees. Every action writes to MySQL.
 */
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$active     = 'employees';
$adminName  = $_SESSION['admin_name'] ?? 'Administrator';
$adminEmail = $_SESSION['admin_email'] ?? 'admin@mastercard.com';
$adminInit  = mc_initials($adminName);

$navEmployees = (int) db_scalar("SELECT COUNT(*) FROM employees");
$navCampaigns = (int) db_scalar("SELECT COUNT(*) FROM campaigns");

$allowedTeams    = array('HR', 'Marketing', 'IT', 'Engineering');
$allowedStatuses = array('Not Sent', 'Sent', 'Opened', 'Clicked', 'Phished', 'Reported');

/* ------------------------------------------------------------
   Handle form submissions (PRG pattern)
   ------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $id         = (int) ($_POST['id'] ?? 0);
        $name       = trim($_POST['name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $team       = $_POST['team'] ?? '';
        $department = trim($_POST['department'] ?? '');
        $status     = $_POST['status'] ?? 'Not Sent';

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'Not Sent';
        }

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($team, $allowedTeams, true)) {
            header('Location: employees.php?msg=invalid');
            exit;
        }

        $safeName = db_escape($name);
        $safeMail = db_escape($email);
        $safeTeam = db_escape($team);
        $safeDept = db_escape($department);
        $safeStat = db_escape($status);

        // Email must stay unique.
        $dupeSql = "SELECT id FROM employees WHERE email = '$safeMail'" . ($id > 0 ? " AND id <> $id" : '') . " LIMIT 1";
        if ((int) db_scalar($dupeSql) > 0) {
            header('Location: employees.php?msg=duplicate');
            exit;
        }

        if ($id > 0) {
            $ok = mysqli_query($conn, "UPDATE employees
                                       SET name = '$safeName', email = '$safeMail', team = '$safeTeam',
                                           department = '$safeDept', status = '$safeStat'
                                       WHERE id = $id");
            header('Location: employees.php?msg=' . ($ok ? 'updated' : 'error'));
        } else {
            $ok = mysqli_query($conn, "INSERT INTO employees (name, email, team, department, status)
                                       VALUES ('$safeName', '$safeMail', '$safeTeam', '$safeDept', '$safeStat')");
            header('Location: employees.php?msg=' . ($ok ? 'added' : 'error'));
        }
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            // results rows are removed by the ON DELETE CASCADE foreign key
            mysqli_query($conn, "DELETE FROM employees WHERE id = $id");
            header('Location: employees.php?msg=deleted');
            exit;
        }
        header('Location: employees.php?msg=error');
        exit;
    }
}

/* ------------------------------------------------------------
   Filters
   ------------------------------------------------------------ */
$search     = trim($_GET['q'] ?? '');
$teamFilter = $_GET['team'] ?? '';
if (!in_array($teamFilter, $allowedTeams, true)) {
    $teamFilter = '';
}

$where = array();
if ($search !== '') {
    $s       = db_escape($search);
    $where[] = "(name LIKE '%$s%' OR email LIKE '%$s%' OR team LIKE '%$s%' OR department LIKE '%$s%')";
}
if ($teamFilter !== '') {
    $t       = db_escape($teamFilter);
    $where[] = "team = '$t'";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$listSql = "SELECT * FROM employees $whereSql
            ORDER BY FIELD(team, 'HR', 'Marketing', 'IT', 'Engineering'), name ASC";
$list    = mysqli_query($conn, $listSql);
$shown   = $list ? mysqli_num_rows($list) : 0;

/* ------------------------------------------------------------
   Edit mode
   ------------------------------------------------------------ */
$editEmployee = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $res    = mysqli_query($conn, "SELECT * FROM employees WHERE id = $editId LIMIT 1");
    $editEmployee = $res ? mysqli_fetch_assoc($res) : null;
}

$form = $editEmployee ?: array(
    'id' => 0, 'name' => '', 'email' => '', 'team' => 'HR', 'department' => '', 'status' => 'Not Sent',
);

$messages = array(
    'added'     => array('Employee added successfully.', 'success'),
    'updated'   => array('Employee details updated.', 'success'),
    'deleted'   => array('Employee deleted. Related simulation results were removed too.', 'success'),
    'duplicate' => array('That email address already belongs to another employee.', 'danger'),
    'invalid'   => array('Please fill in a name, a valid email address and a team.', 'danger'),
    'error'     => array('Something went wrong while saving. Please try again.', 'danger'),
);
$flash     = $messages[$_GET['msg'] ?? ''] ?? null;

$totalPhished = (int) db_scalar("SELECT COUNT(*) FROM employees WHERE status = 'Phished'");
$totalReports = (int) db_scalar("SELECT COUNT(*) FROM employees WHERE status = 'Reported'");
$totalUnsent  = (int) db_scalar("SELECT COUNT(*) FROM employees WHERE status = 'Not Sent'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employees | Mastercard Security Awareness</title>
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
            <a class="nav-link active" href="employees.php"><i class="bi bi-people-fill"></i> Employees <span class="nav-count"><?= $navEmployees ?></span></a>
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
        <header class="topbar">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
            <form class="topbar-search" method="GET" action="employees.php">
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search employees, teams, departments..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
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
                    <span class="page-eyebrow"><i class="bi bi-people-fill"></i> Directory</span>
                    <h1 class="page-title">Employees</h1>
                    <p class="page-sub">Manage the people who receive your phishing simulations.</p>
                </div>
                <div class="btn-row">
                    <span class="badge-status st-phished">Phished <?= $totalPhished ?></span>
                    <span class="badge-status st-reported">Reported <?= $totalReports ?></span>
                    <span class="badge-status st-notsent">Not Sent <?= $totalUnsent ?></span>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash[1] ?> mb-3" role="alert">
                    <i class="bi <?= $flash[1] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill' ?>"></i>
                    <span><?= htmlspecialchars($flash[0], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <div class="row g-3">
                <!-- Add / edit form -->
                <div class="col-lg-4">
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title"><?= $editEmployee ? 'Edit employee' : 'Add employee' ?></h2>
                                <p class="panel-sub"><?= $editEmployee ? 'Update the record and save.' : 'Create a new simulation target.' ?></p>
                            </div>
                            <span class="stat-icon <?= $editEmployee ? 'orange' : 'red' ?>" style="width:38px;height:38px;font-size:1rem;border-radius:11px">
                                <i class="bi <?= $editEmployee ? 'bi-pencil-square' : 'bi-person-plus-fill' ?>"></i>
                            </span>
                        </div>

                        <form method="POST" action="employees.php">
                            <input type="hidden" name="action" value="<?= $editEmployee ? 'update' : 'add' ?>">
                            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                            <div class="mb-3">
                                <label class="form-label" for="name">Full name</label>
                                <input type="text" class="form-control" id="name" name="name"
                                       placeholder="e.g. Ayesha Khan"
                                       value="<?= htmlspecialchars($form['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="email">Work email</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       placeholder="name@mastercard-demo.com"
                                       value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="team">Team</label>
                                <select class="form-select" id="team" name="team" required>
                                    <?php foreach ($allowedTeams as $team): ?>
                                        <option value="<?= $team ?>" <?= $form['team'] === $team ? 'selected' : '' ?>><?= $team ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="department">Department</label>
                                <input type="text" class="form-control" id="department" name="department"
                                       placeholder="e.g. People & Culture"
                                       value="<?= htmlspecialchars((string) $form['department'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <?php foreach ($allowedStatuses as $status): ?>
                                        <option value="<?= $status ?>" <?= $form['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="field-hint">Simulation results update this automatically.</span>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-mc flex-fill">
                                    <i class="bi <?= $editEmployee ? 'bi-check2-circle' : 'bi-plus-lg' ?> me-1"></i>
                                    <?= $editEmployee ? 'Save changes' : 'Add employee' ?>
                                </button>
                                <?php if ($editEmployee): ?>
                                    <a class="btn btn-outline-mc" href="employees.php">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Employee table -->
                <div class="col-lg-8">
                    <div class="panel tight">
                        <div class="panel-head">
                            <div>
                                <h2 class="panel-title">All employees <span class="text-muted-sm">(<?= $shown ?>)</span></h2>
                                <p class="panel-sub"><?= $search !== '' ? 'Filtered by "' . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . '"' : 'Everyone enrolled in awareness training' ?></p>
                            </div>
                            <form method="GET" action="employees.php" class="d-flex gap-2">
                                <?php if ($search !== ''): ?>
                                    <input type="hidden" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endif; ?>
                                <select class="form-select form-select-sm" name="team" onchange="this.form.submit()" style="min-width:150px">
                                    <option value="">All teams</option>
                                    <?php foreach ($allowedTeams as $team): ?>
                                        <option value="<?= $team ?>" <?= $teamFilter === $team ? 'selected' : '' ?>><?= $team ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>

                        <div class="table-wrap">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Team</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($shown > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($list)): ?>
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
                                            <td class="text-muted-sm"><?= htmlspecialchars((string) $row['department'], ENT_QUOTES, 'UTF-8') ?: '&mdash;' ?></td>
                                            <td><span class="badge-status <?= status_class($row['status']) ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td>
                                                <div class="btn-row justify-content-end">
                                                    <a class="btn-icon" href="employees.php?edit=<?= (int) $row['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                                                    <form method="POST" action="employees.php" onsubmit="return confirm('Delete <?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>? Their simulation history will be deleted too.');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                        <button type="submit" class="btn-icon danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5">
                                            <div class="empty-state">
                                                <i class="bi bi-person-x"></i>
                                                <strong>No employees found</strong>
                                                <?= ($search !== '' || $teamFilter !== '') ? 'Try a different search or team filter.' : 'Use the form to add your first employee.' ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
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
