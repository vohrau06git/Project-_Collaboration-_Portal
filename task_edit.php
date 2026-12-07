<?php
include 'config.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$task = get_one($conn, "SELECT * FROM tasks WHERE id = ?", "i", [$id]);
$project = $task ? get_project($conn, $task['project_id']) : null;
if (!$task || !$project) {
    set_message("danger", "Task not found or access denied.");
    header("Location: projects.php");
    exit;
}
$members = get_project_members($conn, $task['project_id']);
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $assigned_to = $_POST['assigned_to'];
    $priority = $_POST['priority'];
    $deadline = $_POST['deadline'];
    $status = $_POST['status'];

    if ($title == "") {
        $error = "Task title is required.";
    } else {
        $assign = ($assigned_to == "") ? null : (int)$assigned_to;
        $dl = ($deadline == "") ? null : $deadline;
        run_query($conn, "UPDATE tasks SET title = ?, description = ?, assigned_to = ?, priority = ?, deadline = ?, status = ? WHERE id = ?",
                  "ssisssi", [$title, $description, $assign, $priority, $dl, $status, $id]);
        add_log($conn, $task['project_id'], "updated task: " . $title);
        // notify only if the task was given to a new person
        if ($assign && $assign != $task['assigned_to'] && $assign != $_SESSION['user_id']) {
            add_notification($conn, $assign, "You were assigned the task '" . $title . "' in project '" . $project['title'] . "'");
        }
        set_message("success", "Task updated successfully.");
        header("Location: project_view.php?id=" . $task['project_id']);
        exit;
    }
    $task['title'] = $title;
    $task['description'] = $description;
    $task['assigned_to'] = $assigned_to;
    $task['priority'] = $priority;
    $task['deadline'] = $deadline;
    $task['status'] = $status;
}

$page_title = "Edit Task";
include 'includes/header.php';
?>
<h3 class="page-title">Edit Task</h3>
<div class="card"><div class="card-body">
    <?php if ($error != "") { echo '<div class="alert alert-danger">' . e($error) . '</div>'; } ?>
    <form method="post">
        <div class="mb-3"><label class="form-label">Task Title *</label>
            <input type="text" name="title" class="form-control" value="<?php echo e($task['title']); ?>" required></div>
        <div class="mb-3"><label class="form-label">Description</label>
            <textarea name="description" rows="3" class="form-control"><?php echo e($task['description']); ?></textarea></div>
        <div class="row">
            <div class="col-md-3 mb-3"><label class="form-label">Assign To</label>
                <select name="assigned_to" class="form-select">
                    <option value="">-- Unassigned --</option>
                    <?php foreach ($members as $m) { ?>
                        <option value="<?php echo $m['id']; ?>" <?php if ($task['assigned_to'] == $m['id']) echo 'selected'; ?>><?php echo e($m['name']); ?></option>
                    <?php } ?>
                </select></div>
            <div class="col-md-3 mb-3"><label class="form-label">Priority</label>
                <select name="priority" class="form-select">
                    <?php foreach (['Low', 'Medium', 'High'] as $p) { ?>
                        <option <?php if ($task['priority'] == $p) echo 'selected'; ?>><?php echo $p; ?></option>
                    <?php } ?>
                </select></div>
            <div class="col-md-3 mb-3"><label class="form-label">Deadline</label>
                <input type="date" name="deadline" class="form-control" value="<?php echo e($task['deadline']); ?>"></div>
            <div class="col-md-3 mb-3"><label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['To Do', 'In Progress', 'Completed'] as $s) { ?>
                        <option <?php if ($task['status'] == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                    <?php } ?>
                </select></div>
        </div>
        <button class="btn btn-primary">Update Task</button>
        <a href="project_view.php?id=<?php echo $task['project_id']; ?>" class="btn btn-light">Cancel</a>
    </form>
</div></div>
<?php include 'includes/footer.php'; ?>
