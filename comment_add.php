<?php
include 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $project_id = (int)$_POST['project_id'];
    $comment = trim($_POST['comment']);
    $project = get_project($conn, $project_id);

    if ($project && $comment != "") {
        run_query($conn, "INSERT INTO comments (project_id, user_id, comment) VALUES (?, ?, ?)", "iis", [$project_id, $_SESSION['user_id'], $comment]);
        add_log($conn, $project_id, "posted a comment");
        if ($project['user_id'] != $_SESSION['user_id']) {
            add_notification($conn, $project['user_id'], $_SESSION['name'] . " commented on '" . $project['title'] . "'");
        }
        set_message("success", "Comment posted.");
    }
    header("Location: project_view.php?id=" . $project_id);
    exit;
}
header("Location: projects.php");
exit;
?>
