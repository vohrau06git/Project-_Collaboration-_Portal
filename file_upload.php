<?php
include 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $project_id = (int)$_POST['project_id'];
    $project = get_project($conn, $project_id);

    if (!$project) {
        set_message("danger", "Access denied.");
        header("Location: projects.php");
        exit;
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0) {
        set_message("danger", "File upload failed. Please try again.");
    } else {
        $original_name = basename($_FILES['file']['name']);
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'zip'];

        if (!in_array($extension, $allowed)) {
            set_message("danger", "This file type is not allowed.");
        } elseif ($_FILES['file']['size'] > 5 * 1024 * 1024) {
            set_message("danger", "File size must be less than 5 MB.");
        } else {
            // unique name so that files do not overwrite each other
            $new_name = time() . "_" . rand(1000, 9999) . "." . $extension;
            if (move_uploaded_file($_FILES['file']['tmp_name'], "uploads/" . $new_name)) {
                run_query($conn, "INSERT INTO files (project_id, user_id, file_name, file_path) VALUES (?, ?, ?, ?)",
                          "iiss", [$project_id, $_SESSION['user_id'], $original_name, $new_name]);
                add_log($conn, $project_id, "uploaded file " . $original_name);
                set_message("success", "File uploaded successfully.");
            } else {
                set_message("danger", "Could not save the file. Check the uploads folder.");
            }
        }
    }
    header("Location: project_view.php?id=" . $project_id);
    exit;
}
header("Location: projects.php");
exit;
?>
