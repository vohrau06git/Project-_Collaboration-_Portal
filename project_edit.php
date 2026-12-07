<?php
include 'config.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$project = get_project($conn, $id);
if (!$project || !is_manager($project)) {
    set_message("danger", "Project not found or you do not have permission.");
    header("Location: projects.php");
    exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $start_date = $_POST['start_date'];
    $deadline = $_POST['deadline'];
    $status = $_POST['status'];

    if ($title == "") {
        $error = "Project title is required.";
    } elseif ($start_date != "" && $deadline != "" && $deadline < $start_date) {
        $error = "Deadline cannot be before the start date.";
    } else {
        $sd = ($start_date == "") ? null : $start_date;
        $dl = ($deadline == "") ? null : $deadline;
        run_query($conn, "UPDATE projects SET title = ?, description = ?, start_date = ?, deadline = ?, status = ? WHERE id = ?",
                  "sssssi", [$title, $description, $sd, $dl, $status, $id]);
        add_log($conn, $id, "Updated project details");
        set_message("success", "Project updated successfully.");
        header("Location: project_view.php?id=" . $id);
        exit;
    }
    // keep typed values if there is an error
    $project['title'] = $title;
    $project['description'] = $description;
    $project['start_date'] = $start_date;
    $project['deadline'] = $deadline;
    $project['status'] = $status;
}

$page_title = "Edit Project";
include 'includes/header.php';
?>
<h3 class="page-title">Edit Project</h3>
<div class="card">
    <div class="card-body">
        <?php if ($error != "") { echo '<div class="alert alert-danger">' . e($error) . '</div>'; } ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Project Title *</label>
                <input type="text" name="title" class="form-control" value="<?php echo e($project['title']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control"><?php echo e($project['description']); ?></textarea>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo e($project['start_date']); ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Deadline</label>
                    <input type="date" name="deadline" class="form-control" value="<?php echo e($project['deadline']); ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['Planning', 'In Progress', 'Completed'] as $s) { ?>
                            <option <?php if ($project['status'] == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                        <?php } ?>
                    </select></div>
            </div>
            <button class="btn btn-primary">Update Project</button>
            <a href="project_view.php?id=<?php echo $id; ?>" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
