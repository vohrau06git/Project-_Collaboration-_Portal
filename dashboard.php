<?php
include 'config.php';
require_login();
$uid = $_SESSION['user_id'];
$today = date('Y-m-d');

// Projects that the user owns or is a member of
$sql = "SELECT * FROM projects WHERE user_id = ? OR id IN
        (SELECT t.project_id FROM teams t JOIN team_members tm ON tm.team_id = t.id WHERE tm.user_id = ?)
        ORDER BY created_at DESC";
$projects = get_rows($conn, $sql, "ii", [$uid, $uid]);

// Task statistics of the logged in user
$my = get_one($conn, "SELECT COUNT(*) AS total,
        SUM(status = 'Completed') AS done,
        SUM(status != 'Completed' AND deadline IS NOT NULL AND deadline < ?) AS overdue
        FROM tasks WHERE assigned_to = ?", "si", [$today, $uid]);

// Smart deadline alerts: my pending tasks that are overdue or due in next 3 days
$limit = date('Y-m-d', strtotime('+3 days'));
$alerts = get_rows($conn, "SELECT t.*, p.title AS project_title FROM tasks t JOIN projects p ON p.id = t.project_id
        WHERE t.assigned_to = ? AND t.status != 'Completed' AND t.deadline IS NOT NULL AND t.deadline <= ?
        ORDER BY t.deadline", "is", [$uid, $limit]);

$page_title = "Dashboard";
include 'includes/header.php';
?>
<h3 class="page-title">Welcome, <?php echo e($_SESSION['name']); ?>!</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6"><div class="stat-box bg-grad1 d-flex justify-content-between align-items-center">
        <div><small>My Projects</small><h2><?php echo count($projects); ?></h2></div><i class="bi bi-folder2-open"></i></div></div>
    <div class="col-md-3 col-6"><div class="stat-box bg-grad2 d-flex justify-content-between align-items-center">
        <div><small>My Tasks</small><h2><?php echo (int)$my['total']; ?></h2></div><i class="bi bi-list-check"></i></div></div>
    <div class="col-md-3 col-6"><div class="stat-box bg-grad3 d-flex justify-content-between align-items-center">
        <div><small>Completed</small><h2><?php echo (int)$my['done']; ?></h2></div><i class="bi bi-check-circle"></i></div></div>
    <div class="col-md-3 col-6"><div class="stat-box bg-grad4 d-flex justify-content-between align-items-center">
        <div><small>Overdue</small><h2><?php echo (int)$my['overdue']; ?></h2></div><i class="bi bi-exclamation-triangle"></i></div></div>
</div>

<?php if (count($alerts) > 0) { ?>
<div class="card mb-4">
    <div class="card-header text-danger"><i class="bi bi-alarm"></i> Smart Deadline Alerts</div>
    <ul class="list-group list-group-flush">
        <?php foreach ($alerts as $a) {
            if ($a['deadline'] < $today) { $msg = "Overdue since " . $a['deadline']; $cls = "danger"; }
            elseif ($a['deadline'] == $today) { $msg = "Due today"; $cls = "warning"; }
            else { $msg = "Due on " . $a['deadline']; $cls = "info"; }
        ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <span><a href="project_view.php?id=<?php echo $a['project_id']; ?>"><?php echo e($a['title']); ?></a>
                <small class="text-muted">(<?php echo e($a['project_title']); ?>)</small></span>
            <span class="badge bg-<?php echo $cls; ?>"><?php echo $msg; ?></span>
        </li>
        <?php } ?>
    </ul>
</div>
<?php } ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>My Projects</span>
        <a href="project_add.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New Project</a>
    </div>
    <div class="card-body">
        <?php if (count($projects) == 0) { ?>
            <p class="text-muted mb-0">No projects yet. Click "New Project" to create your first project.</p>
        <?php } else { ?>
        <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Title</th><th>Deadline</th><th>Status</th><th>Progress</th><th>Health</th></tr></thead>
            <tbody>
            <?php foreach ($projects as $p) {
                $counts = get_task_counts($conn, $p['id']);
                $score = get_health_score($counts);
                $label = health_label($score);
                $percent = progress_percent($counts);
            ?>
            <tr>
                <td><a href="project_view.php?id=<?php echo $p['id']; ?>" class="fw-semibold"><?php echo e($p['title']); ?></a></td>
                <td><?php echo $p['deadline'] ? e($p['deadline']) : '-'; ?></td>
                <td><span class="badge bg-<?php echo status_badge($p['status']); ?>"><?php echo e($p['status']); ?></span></td>
                <td style="min-width:140px;">
                    <div class="progress"><div class="progress-bar" style="width:<?php echo $percent; ?>%"><?php echo $percent; ?>%</div></div>
                </td>
                <td><span class="badge bg-<?php echo $label[1]; ?>"><?php echo $label[0]; echo $score >= 0 ? " (" . $score . ")" : ""; ?></span></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
        </div>
        <?php } ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
