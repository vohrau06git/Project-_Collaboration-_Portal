<?php
include 'config.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$project = get_project($conn, $id);
if (!$project) {
    set_message("danger", "Project not found or access denied.");
    header("Location: projects.php");
    exit;
}
$manager = is_manager($project);
$today = date('Y-m-d');

$owner = get_one($conn, "SELECT name FROM users WHERE id = ?", "i", [$project['user_id']]);
$counts = get_task_counts($conn, $id);
$score = get_health_score($counts);
$label = health_label($score);
$percent = progress_percent($counts);

$tasks = get_rows($conn, "SELECT t.*, u.name AS assigned_name FROM tasks t LEFT JOIN users u ON u.id = t.assigned_to
                          WHERE t.project_id = ? ORDER BY FIELD(t.priority,'High','Medium','Low'), t.deadline", "i", [$id]);
$teams = get_rows($conn, "SELECT * FROM teams WHERE project_id = ?", "i", [$id]);
$files = get_rows($conn, "SELECT f.*, u.name FROM files f JOIN users u ON u.id = f.user_id WHERE f.project_id = ? ORDER BY f.uploaded_at DESC", "i", [$id]);
$comments = get_rows($conn, "SELECT c.*, u.name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.project_id = ? ORDER BY c.created_at DESC", "i", [$id]);
$logs = get_rows($conn, "SELECT l.*, u.name FROM activity_logs l JOIN users u ON u.id = l.user_id WHERE l.project_id = ? ORDER BY l.created_at DESC LIMIT 10", "i", [$id]);

// Group tasks by status for the Kanban board
$board = ['To Do' => [], 'In Progress' => [], 'Completed' => []];
foreach ($tasks as $t) {
    $board[$t['status']][] = $t;
}

$page_title = $project['title'];
include 'includes/header.php';
?>
<!-- Project heading -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3 class="mb-1"><?php echo e($project['title']); ?>
                    <span class="badge bg-<?php echo status_badge($project['status']); ?> fs-6"><?php echo e($project['status']); ?></span></h3>
                <p class="text-muted"><?php echo nl2br(e($project['description'])); ?></p>
                <p class="small mb-1"><i class="bi bi-person"></i> Owner: <b><?php echo e($owner['name']); ?></b> &nbsp;
                   <i class="bi bi-calendar-check"></i> Start: <b><?php echo $project['start_date'] ? e($project['start_date']) : '-'; ?></b> &nbsp;
                   <i class="bi bi-calendar-x"></i> Deadline: <b><?php echo $project['deadline'] ? e($project['deadline']) : '-'; ?></b></p>
                <div class="mt-3">
                    <a href="task_add.php?project_id=<?php echo $id; ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add Task</a>
                    <a href="teams.php?project_id=<?php echo $id; ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-people"></i> Teams</a>
                    <a href="ai_assistant.php?project_id=<?php echo $id; ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-robot"></i> AI Assistant</a>
                    <?php if ($manager) { ?>
                        <a href="project_edit.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                        <form action="project_delete.php" method="post" class="d-inline" onsubmit="return confirmDelete('Delete this project and all its data?');">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <button class="btn btn-outline-danger btn-sm">Delete</button>
                        </form>
                    <?php } ?>
                </div>
            </div>
            <div class="col-md-4 text-center mt-3 mt-md-0">
                <div class="health-circle health-<?php echo $label[1]; ?>"><?php echo $score >= 0 ? $score : '-'; ?></div>
                <p class="mt-2 mb-1 fw-semibold">Project Health: <?php echo $label[0]; ?></p>
                <div class="progress"><div class="progress-bar" style="width:<?php echo $percent; ?>%"><?php echo $percent; ?>%</div></div>
                <small class="text-muted"><?php echo $counts['completed']; ?>/<?php echo $counts['total']; ?> tasks done, <?php echo $counts['overdue']; ?> overdue</small>
            </div>
        </div>
    </div>
</div>

<!-- Kanban Board -->
<h4 class="page-title">Kanban Board</h4>
<div class="row g-3 mb-4">
<?php foreach ($board as $col_name => $col_tasks) { ?>
    <div class="col-md-4">
        <div class="kanban-col">
            <h6><?php echo $col_name; ?> <span class="badge bg-<?php echo status_badge($col_name); ?>"><?php echo count($col_tasks); ?></span></h6>
            <?php foreach ($col_tasks as $t) {
                $is_overdue = ($t['status'] != 'Completed' && $t['deadline'] && $t['deadline'] < $today);
            ?>
            <div class="task-card <?php if ($is_overdue) echo 'overdue'; ?>">
                <div class="task-title"><?php echo e($t['title']); ?></div>
                <div class="small text-muted mb-2"><?php echo e(substr($t['description'], 0, 60)); ?></div>
                <span class="badge bg-<?php echo priority_badge($t['priority']); ?>"><?php echo $t['priority']; ?></span>
                <?php if ($is_overdue) { echo '<span class="badge bg-danger">Overdue</span>'; } ?>
                <div class="small mt-2"><i class="bi bi-person"></i> <?php echo $t['assigned_name'] ? e($t['assigned_name']) : 'Unassigned'; ?><br>
                    <i class="bi bi-calendar"></i> <?php echo $t['deadline'] ? e($t['deadline']) : 'No deadline'; ?></div>
                <div class="d-flex gap-1 mt-2 align-items-center">
                    <form action="task_status.php" method="post" class="flex-grow-1">
                        <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach (['To Do', 'In Progress', 'Completed'] as $s) { ?>
                                <option <?php if ($t['status'] == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                            <?php } ?>
                        </select>
                    </form>
                    <a href="task_edit.php?id=<?php echo $t['id']; ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                    <?php if ($manager) { ?>
                    <form action="task_delete.php" method="post" onsubmit="return confirmDelete('Delete this task?');">
                        <input type="hidden" name="task_id" value="<?php echo $t['id']; ?>">
                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
<?php } ?>
</div>

<div class="row g-4">
    <!-- Files -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-paperclip"></i> Project Files</div>
            <div class="card-body">
                <form action="file_upload.php" method="post" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                    <input type="hidden" name="project_id" value="<?php echo $id; ?>">
                    <input type="file" name="file" class="form-control" required>
                    <button class="btn btn-primary">Upload</button>
                </form>
                <?php if (count($files) == 0) { echo '<p class="text-muted mb-0">No files uploaded yet.</p>'; } ?>
                <ul class="list-group">
                <?php foreach ($files as $f) { ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div><i class="bi bi-file-earmark"></i> <a href="uploads/<?php echo e($f['file_path']); ?>" download="<?php echo e($f['file_name']); ?>"><?php echo e($f['file_name']); ?></a><br>
                            <small class="text-muted">by <?php echo e($f['name']); ?> on <?php echo substr($f['uploaded_at'], 0, 10); ?></small></div>
                        <?php if ($manager || $f['user_id'] == $_SESSION['user_id']) { ?>
                        <form action="file_delete.php" method="post" onsubmit="return confirmDelete('Delete this file?');">
                            <input type="hidden" name="file_id" value="<?php echo $f['id']; ?>">
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php } ?>
                    </li>
                <?php } ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Teams -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-people"></i> Teams</span>
                <a href="teams.php?project_id=<?php echo $id; ?>" class="small">Manage</a></div>
            <div class="card-body">
                <?php if (count($teams) == 0) { echo '<p class="text-muted mb-0">No teams created yet.</p>'; } ?>
                <?php foreach ($teams as $tm) {
                    $members = get_rows($conn, "SELECT u.name, m.member_role FROM team_members m JOIN users u ON u.id = m.user_id WHERE m.team_id = ?", "i", [$tm['id']]);
                ?>
                    <h6 class="mb-1"><?php echo e($tm['team_name']); ?></h6>
                    <p class="small mb-3">
                    <?php foreach ($members as $m) { echo '<span class="badge bg-light text-dark border me-1">' . e($m['name']) . ' (' . e($m['member_role']) . ')</span>'; } ?>
                    <?php if (count($members) == 0) { echo '<span class="text-muted">No members</span>'; } ?>
                    </p>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Comments -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-chat-dots"></i> Comments</div>
            <div class="card-body">
                <form action="comment_add.php" method="post" class="mb-3">
                    <input type="hidden" name="project_id" value="<?php echo $id; ?>">
                    <textarea name="comment" rows="2" class="form-control mb-2" placeholder="Write a comment..." required></textarea>
                    <button class="btn btn-primary btn-sm">Post Comment</button>
                </form>
                <?php if (count($comments) == 0) { echo '<p class="text-muted mb-0">No comments yet.</p>'; } ?>
                <?php foreach ($comments as $c) { ?>
                    <div class="comment-box">
                        <b><?php echo e($c['name']); ?></b> <small class="text-muted"><?php echo $c['created_at']; ?></small>
                        <div><?php echo nl2br(e($c['comment'])); ?></div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- Activity timeline -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-clock-history"></i> Activity Timeline</div>
            <div class="card-body">
                <?php if (count($logs) == 0) { echo '<p class="text-muted mb-0">No activity yet.</p>'; } ?>
                <ul class="timeline">
                <?php foreach ($logs as $l) { ?>
                    <li><b><?php echo e($l['name']); ?></b> <?php echo e($l['action']); ?><br><small class="text-muted"><?php echo $l['created_at']; ?></small></li>
                <?php } ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
