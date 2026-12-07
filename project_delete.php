<?php
include 'config.php';
require_login();

// Delete only works with POST (from the delete button)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)$_POST['id'];
    $project = get_project($conn, $id);

    if ($project && is_manager($project)) {
        // delete uploaded files from the folder first
        $files = get_rows($conn, "SELECT file_path FROM files WHERE project_id = ?", "i", [$id]);
        foreach ($files as $f) {
            if (file_exists("uploads/" . $f['file_path'])) {
                unlink("uploads/" . $f['file_path']);
            }
        }
        // other tables are deleted automatically (ON DELETE CASCADE)
        run_query($conn, "DELETE FROM projects WHERE id = ?", "i", [$id]);
        set_message("success", "Project deleted successfully.");
    } else {
        set_message("danger", "You do not have permission to delete this project.");
    }
}
header("Location: projects.php");
exit;
?>
