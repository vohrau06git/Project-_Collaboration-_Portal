<?php
include 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $task_id = (int)$_POST['task_id'];
    $task = get_one($conn, "SELECT * FROM tasks WHERE id = ?", "i", [$task_id]);
    $project = $task ? get_project($conn, $task['project_id']) : null;

    if ($task && $project && is_manager($project)) {
        run_query($conn, "DELETE FROM tasks WHERE id = ?", "i", [$task_id]);
        add_log($conn, $task['project_id'], "deleted task: " . $task['title']);
        set_message("success", "Task deleted.");
        header("Location: project_view.php?id=" . $task['project_id']);
        exit;
    }
}
header("Location: projects.php");
exit;
?>
