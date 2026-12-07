<?php
include 'config.php';
require_login();

$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$project = get_project($conn, $project_id);
if (!$project) {
    set_message("danger", "Project not found or access denied.");
    header("Location: projects.php");
    exit;
}
$members = get_project_members($conn, $project_id);
$error = "";
$title = $description = $deadline = "";
$priority = "Medium";
$assigned_to = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $assigned_to = $_POST['assigned_to'];
    $priority = $_POST['priority'];
    $deadline = $_POST['deadline'];

    if ($title == "") {
        $error = "Task title is required.";
    } else {
        $assign = ($assigned_to == "") ? null : (int)$assigned_to;
        $dl = ($deadline == "") ? null : $deadline;
        run_query($conn, "INSERT INTO tasks (project_id, title, description, assigned_to, priority, deadline) VALUES (?, ?, ?, ?, ?, ?)",
                  "ississ", [$project_id, $title, $description, $assign, $priority, $dl]);
        add_log($conn, $project_id, "added task: " . $title);
        if ($assign && $assign != $_SESSION['user_id']) {
            add_notification($conn, $assign, "You were assigned a new task '" . $title . "' in project '" . $project['title'] . "'");
        }
        set_message("success", "Task added successfully.");
        header("Location: project_view.php?id=" . $project_id);
        exit;
    }
}

$page_title = "Add Task";
include 'includes/header.php';
?>
<h3 class="page-title">Add Task - <?php echo e($project['title']); ?></h3>
<div class="card"><div class="card-body">
    <?php if ($error != "") { echo '<div class="alert alert-danger">' . e($error) . '</div>'; } ?>
    <form method="post">
        <div class="mb-3"><label class="form-label">Task Title *</label>
            <input type="text" name="title" class="form-control" value="<?php echo e($title); ?>" required></div>
        <div class="mb-3"><label class="form-label">Description</label>
            <textarea name="description" rows="3" class="form-control"><?php echo e($description); ?></textarea></div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">Assign To</label>
                <select name="assigned_to" class="form-select">
                    <option value="">-- Unassigned --</option>
                    <?php foreach ($members as $m) { ?>
                        <option value="<?php echo $m['id']; ?>" <?php if ($assigned_to == $m['id']) echo 'selected'; ?>><?php echo e($m['name']); ?></option>
                    <?php } ?>
                </select></div>
            <div class="col-md-4 mb-3"><label class="form-label">Priority</label>
                <select name="priority" class="form-select">
                    <?php foreach (['Low', 'Medium', 'High'] as $p) { ?>
                        <option <?php if ($priority == $p) echo 'selected'; ?>><?php echo $p; ?></option>
                    <?php } ?>
                </select></div>
            <div class="col-md-4 mb-3"><label class="form-label">Deadline</label>
                <input type="date" name="deadline" class="form-control" value="<?php echo e($deadline); ?>"></div>
        </div>
        <button class="btn btn-primary">Save Task</button>
        <a href="project_view.php?id=<?php echo $project_id; ?>" class="btn btn-light">Cancel</a>
    </form>
</div></div>
<?php include 'includes/footer.php'; ?>
