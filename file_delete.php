<?php
include 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $file_id = (int)$_POST['file_id'];
    $file = get_one($conn, "SELECT * FROM files WHERE id = ?", "i", [$file_id]);
    $project = $file ? get_project($conn, $file['project_id']) : null;

    // owner/admin or the person who uploaded can delete
    if ($file && $project && (is_manager($project) || $file['user_id'] == $_SESSION['user_id'])) {
        if (file_exists("uploads/" . $file['file_path'])) {
            unlink("uploads/" . $file['file_path']);
        }
        run_query($conn, "DELETE FROM files WHERE id = ?", "i", [$file_id]);
        add_log($conn, $file['project_id'], "deleted file " . $file['file_name']);
        set_message("success", "File deleted.");
        header("Location: project_view.php?id=" . $file['project_id']);
        exit;
    }
}
header("Location: projects.php");
exit;
?>
