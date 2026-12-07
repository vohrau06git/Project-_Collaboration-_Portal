<?php
include 'config.php';
require_login();

$error = "";
$title = $description = $start_date = $deadline = "";
$status = "Planning";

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
        // empty dates are saved as NULL
        $sd = ($start_date == "") ? null : $start_date;
        $dl = ($deadline == "") ? null : $deadline;
        $stmt = run_query($conn, "INSERT INTO projects (user_id, title, description, start_date, deadline, status) VALUES (?, ?, ?, ?, ?, ?)",
                          "isssss", [$_SESSION['user_id'], $title, $description, $sd, $dl, $status]);
        $new_id = mysqli_insert_id($conn);
        add_log($conn, $new_id, "Created the project");
        set_message("success", "Project created successfully.");
        header("Location: project_view.php?id=" . $new_id);
        exit;
    }
}

$page_title = "New Project";
include 'includes/header.php';
?>
<h3 class="page-title">Create New Project</h3>
<div class="card">
    <div class="card-body">
        <?php if ($error != "") { echo '<div class="alert alert-danger">' . e($error) . '</div>'; } ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Project Title *</label>
                <input type="text" name="title" class="form-control" value="<?php echo e($title); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control"><?php echo e($description); ?></textarea>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo e($start_date); ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Deadline</label>
                    <input type="date" name="deadline" class="form-control" value="<?php echo e($deadline); ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (['Planning', 'In Progress', 'Completed'] as $s) { ?>
                            <option <?php if ($status == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                        <?php } ?>
                    </select></div>
            </div>
            <button class="btn btn-primary">Save Project</button>
            <a href="projects.php" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
