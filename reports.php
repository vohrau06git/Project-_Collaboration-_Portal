<?php
include 'config.php';
require_login();
$uid = $_SESSION['user_id'];

// Admin sees all projects, user sees own + member projects
if (is_admin()) {
    $projects = get_rows($conn, "SELECT p.*, u.name AS owner_name FROM projects p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC");
} else {
    $sql = "SELECT p.*, u.name AS owner_name FROM projects p JOIN users u ON u.id = p.user_id
            WHERE p.user_id = ? OR p.id IN (SELECT t.project_id FROM teams t JOIN team_members tm ON tm.team_id = t.id WHERE tm.user_id = ?)
            ORDER BY p.created_at DESC";
    $projects = get_rows($conn, $sql, "ii", [$uid, $uid]);
}

// Productivity report: tasks per person (only in the projects shown above)
$ids = [0];
foreach ($projects as $p) { $ids[] = (int)$p['id']; }
$id_list = implode(",", $ids);   // safe because all values are integers
$today = date('Y-m-d');
$people = get_rows($conn, "SELECT u.name, COUNT(t.id) AS total,
            SUM(t.status = 'Completed') AS done,
            SUM(t.status != 'Completed' AND t.deadline IS NOT NULL AND t.deadline < ?) AS overdue
            FROM tasks t JOIN users u ON u.id = t.assigned_to
            WHERE t.project_id IN ($id_list) GROUP BY u.id ORDER BY done DESC", "s", [$today]);

$page_title = "Reports";
include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center">
    <h3 class="page-title">Reports &amp; Productivity Dashboard</h3>
    <button onclick="window.print()" class="btn btn-primary mb-3 no-print"><i class="bi bi-printer"></i> Print Report</button>
</div>
<p class="text-muted">Report date: <?php echo date('d M Y'); ?></p>

<div class="card mb-4">
    <div class="card-header">Project Summary Report</div>
    <div class="card-body table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Project</th><th>Owner</th><th>Status</th><th>Total</th><th>Done</th><th>Pending</th><th>Overdue</th><th>Progress</th><th>Health</th></tr></thead>
            <tbody>
            <?php if (count($projects) == 0) { echo '<tr><td colspan="9" class="text-muted">No projects found.</td></tr>'; } ?>
            <?php foreach ($projects as $p) {
                $c = get_task_counts($conn, $p['id']);
                $score = get_health_score($c);
                $label = health_label($score);
                $pending = $c['total'] - $c['completed'];
            ?>
            <tr>
                <td><a href="project_view.php?id=<?php echo $p['id']; ?>"><?php echo e($p['title']); ?></a></td>
                <td><?php echo e($p['owner_name']); ?></td>
                <td><span class="badge bg-<?php echo status_badge($p['status']); ?>"><?php echo e($p['status']); ?></span></td>
                <td><?php echo $c['total']; ?></td>
                <td><?php echo $c['completed']; ?></td>
                <td><?php echo $pending; ?></td>
                <td class="<?php if ($c['overdue'] > 0) echo 'text-danger fw-bold'; ?>"><?php echo $c['overdue']; ?></td>
                <td><?php echo progress_percent($c); ?>%</td>
                <td><span class="badge bg-<?php echo $label[1]; ?>"><?php echo $label[0]; ?></span></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">Team Productivity Report</div>
    <div class="card-body table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Member</th><th>Tasks Assigned</th><th>Completed</th><th>Overdue</th><th>Completion Rate</th></tr></thead>
            <tbody>
            <?php if (count($people) == 0) { echo '<tr><td colspan="5" class="text-muted">No assigned tasks yet.</td></tr>'; } ?>
            <?php foreach ($people as $p) {
                $rate = round($p['done'] * 100 / $p['total']);
            ?>
            <tr>
                <td><?php echo e($p['name']); ?></td>
                <td><?php echo $p['total']; ?></td>
                <td><?php echo (int)$p['done']; ?></td>
                <td><?php echo (int)$p['overdue']; ?></td>
                <td style="min-width:150px;"><div class="progress"><div class="progress-bar bg-success" style="width:<?php echo $rate; ?>%"><?php echo $rate; ?>%</div></div></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
