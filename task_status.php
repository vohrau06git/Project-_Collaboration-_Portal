<?php
// Changes task status (called from the Kanban board dropdown)
include 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $task_id = (int)$_POST['task_id'];
    $status = $_POST['status'];
    $task = get_one($conn, "SELECT * FROM tasks WHERE id = ?", "i", [$task_id]);
    $project = $task ? get_project($conn, $task['project_id']) : null;

    if ($task && $project && in_array($status, ['To Do', 'In Progress', 'Completed'])) {
        run_query($conn, "UPDATE tasks SET status = ? WHERE id = ?", "si", [$status, $task_id]);
        add_log($conn, $task['project_id'], "moved task '" . $task['title'] . "' to " . $status);
        // tell the project owner when a task is completed
        if ($status == 'Completed' && $project['user_id'] != $_SESSION['user_id']) {
            add_notification($conn, $project['user_id'], $_SESSION['name'] . " completed the task '" . $task['title'] . "'");
        }
        set_message("success", "Task moved to " . $status . ".");
        header("Location: project_view.php?id=" . $task['project_id']);
        exit;
    }
}
header("Location: projects.php");
exit;
?>
