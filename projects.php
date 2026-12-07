<?php
include 'config.php';
require_login();
$uid = $_SESSION['user_id'];

// Search + filter (Advanced Search)
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$status = isset($_GET['status']) ? $_GET['status'] : "";

$sql = "SELECT p.*, u.name AS owner_name FROM projects p JOIN users u ON u.id = p.user_id WHERE ";
$types = "";
$params = [];

if (is_admin()) {
    $sql .= "1=1";
} else {
    $sql .= "(p.user_id = ? OR p.id IN (SELECT t.project_id FROM teams t JOIN team_members tm ON tm.team_id = t.id WHERE tm.user_id = ?))";
    $types .= "ii";
    $params[] = $uid;
    $params[] = $uid;
}
if ($search != "") {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $types .= "ss";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}
if ($status != "") {
    $sql .= " AND p.status = ?";
    $types .= "s";
    $params[] = $status;
}
$sql .= " ORDER BY p.created_at DESC";
$projects = get_rows($conn, $sql, $types, $params);

$page_title = "Projects";
include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center">
    <h3 class="page-title">All Projects</h3>
    <a href="project_add.php" class="btn btn-primary mb-3"><i class="bi bi-plus-lg"></i> New Project</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-6"><input type="text" name="search" class="form-control" placeholder="Search by title or description..." value="<?php echo e($search); ?>"></div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <?php foreach (['Planning', 'In Progress', 'Completed'] as $s) { ?>
                        <option value="<?php echo $s; ?>" <?php if ($status == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Search</button></div>
        </form>
    </div>
</div>

<div class="row g-3">
<?php if (count($projects) == 0) { echo '<p class="text-muted">No projects found.</p>'; } ?>
<?php foreach ($projects as $p) {
    $counts = get_task_counts($conn, $p['id']);
    $score = get_health_score($counts);
    $label = health_label($score);
?>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <h5 class="card-title"><?php echo e($p['title']); ?></h5>
                    <span class="badge bg-<?php echo status_badge($p['status']); ?> align-self-start"><?php echo e($p['status']); ?></span>
                </div>
                <p class="text-muted small"><?php echo e(substr($p['description'], 0, 90)); ?><?php if (strlen($p['description']) > 90) echo '...'; ?></p>
                <p class="small mb-1"><i class="bi bi-person"></i> Owner: <?php echo e($p['owner_name']); ?></p>
                <p class="small mb-1"><i class="bi bi-calendar-event"></i> Deadline: <?php echo $p['deadline'] ? e($p['deadline']) : '-'; ?></p>
                <p class="small mb-3"><i class="bi bi-heart-pulse"></i> Health: <span class="badge bg-<?php echo $label[1]; ?>"><?php echo $label[0]; ?></span></p>
                <a href="project_view.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm">Open</a>
                <?php if (is_manager($p)) { ?>
                    <a href="project_edit.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                <?php } ?>
            </div>
        </div>
    </div>
<?php } ?>
</div>
<?php include 'includes/footer.php'; ?>
