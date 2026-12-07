<?php
include 'config.php';
require_admin();

// Broadcast notification to all users
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $message = trim($_POST['message']);
    if ($message != "") {
        $users = get_rows($conn, "SELECT id FROM users");
        foreach ($users as $u) {
            add_notification($conn, $u['id'], "[Admin] " . $message);
        }
        set_message("success", "Notification sent to " . count($users) . " users.");
    } else {
        set_message("danger", "Please write a message.");
    }
    header("Location: admin.php");
    exit;
}

$total_users = get_one($conn, "SELECT COUNT(*) AS c FROM users")['c'];
$total_projects = get_one($conn, "SELECT COUNT(*) AS c FROM projects")['c'];
$total_tasks = get_one($conn, "SELECT COUNT(*) AS c FROM tasks")['c'];
$total_files = get_one($conn, "SELECT COUNT(*) AS c FROM files")['c'];

$projects = get_rows($conn, "SELECT p.*, u.name AS owner_name FROM projects p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC");

$page_title = "Admin Panel";
include 'includes/header.php';
?>
<h3 class="page-title">Admin Dashboard</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6"><div class="stat-box bg-grad1 d-flex justify-content-between align-items-center">
        <div><small>Total Users</small><h2><?php echo $total_users; ?></h2></div><i class="bi bi-people"></i></div></div>
    <div class="col-md-3 col-6"><div class="stat-box bg-grad2 d-flex justify-content-between align-items-center">
        <div><small>Projects</small><h2><?php echo $total_projects; ?></h2></div><i class="bi bi-folder2-open"></i></div></div>
    <div class="col-md-3 col-6"><div class="stat-box bg-grad3 d-flex justify-content-between align-items-center">
        <div><small>Tasks</small><h2><?php echo $total_tasks; ?></h2></div><i class="bi bi-list-check"></i></div></div>
    <div class="col-md-3 col-6"><div class="stat-box bg-grad4 d-flex justify-content-between align-items-center">
        <div><small>Files</small><h2><?php echo $total_files; ?></h2></div><i class="bi bi-file-earmark"></i></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100"><div class="card-header">Manage Users</div>
        <div class="card-body">
            <p>View all users, change roles or delete users.</p>
            <a href="admin_users.php" class="btn btn-primary"><i class="bi bi-people"></i> Open User Management</a>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card h-100"><div class="card-header">Broadcast Notification</div>
        <div class="card-body">
            <form method="post">
                <textarea name="message" rows="2" class="form-control mb-2" placeholder="Message for all users..." required></textarea>
                <button class="btn btn-primary"><i class="bi bi-megaphone"></i> Send to All</button>
            </form>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header">Monitor All Projects</div>
    <div class="card-body table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Project</th><th>Owner</th><th>Status</th><th>Health</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (count($projects) == 0) { echo '<tr><td colspan="5" class="text-muted">No projects yet.</td></tr>'; } ?>
            <?php foreach ($projects as $p) {
                $score = get_health_score(get_task_counts($conn, $p['id']));
                $label = health_label($score);
            ?>
            <tr>
                <td><?php echo e($p['title']); ?></td>
                <td><?php echo e($p['owner_name']); ?></td>
                <td><span class="badge bg-<?php echo status_badge($p['status']); ?>"><?php echo e($p['status']); ?></span></td>
                <td><span class="badge bg-<?php echo $label[1]; ?>"><?php echo $label[0]; ?></span></td>
                <td>
                    <a href="project_view.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm">View</a>
                    <a href="project_edit.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                    <form action="project_delete.php" method="post" class="d-inline" onsubmit="return confirmDelete('Delete this project?');">
                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                        <button class="btn btn-outline-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
