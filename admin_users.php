<?php
include 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = (int)$_POST['user_id'];

    if ($user_id == $_SESSION['user_id']) {
        set_message("danger", "You cannot change or delete your own account here.");
    } elseif ($_POST['action'] == 'change_role') {
        $role = ($_POST['role'] == 'admin') ? 'admin' : 'user';
        run_query($conn, "UPDATE users SET role = ? WHERE id = ?", "si", [$role, $user_id]);
        set_message("success", "User role updated.");
    } elseif ($_POST['action'] == 'delete_user') {
        // delete uploaded files of this user's projects first
        $files = get_rows($conn, "SELECT f.file_path FROM files f JOIN projects p ON p.id = f.project_id WHERE p.user_id = ?", "i", [$user_id]);
        foreach ($files as $f) {
            if (file_exists("uploads/" . $f['file_path'])) { unlink("uploads/" . $f['file_path']); }
        }
        run_query($conn, "DELETE FROM users WHERE id = ?", "i", [$user_id]);
        set_message("success", "User deleted.");
    }
    header("Location: admin_users.php");
    exit;
}

$users = get_rows($conn, "SELECT * FROM users ORDER BY created_at DESC");

$page_title = "Manage Users";
include 'includes/header.php';
?>
<h3 class="page-title">Manage Users</h3>
<a href="admin.php" class="btn btn-light mb-3"><i class="bi bi-arrow-left"></i> Back to Admin</a>
<div class="card"><div class="card-body table-responsive">
    <table class="table align-middle">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u) { ?>
        <tr>
            <td><?php echo $u['id']; ?></td>
            <td><?php echo e($u['name']); ?></td>
            <td><?php echo e($u['email']); ?></td>
            <td><span class="badge bg-<?php echo $u['role'] == 'admin' ? 'danger' : 'primary'; ?>"><?php echo ucfirst($u['role']); ?></span></td>
            <td><?php echo substr($u['created_at'], 0, 10); ?></td>
            <td>
                <?php if ($u['id'] != $_SESSION['user_id']) { ?>
                <form method="post" class="d-inline-flex gap-1">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <input type="hidden" name="action" value="change_role">
                    <select name="role" class="form-select form-select-sm">
                        <option value="user" <?php if ($u['role'] == 'user') echo 'selected'; ?>>User</option>
                        <option value="admin" <?php if ($u['role'] == 'admin') echo 'selected'; ?>>Admin</option>
                    </select>
                    <button class="btn btn-outline-primary btn-sm">Save</button>
                </form>
                <form method="post" class="d-inline" onsubmit="return confirmDelete('Delete this user and all his projects?');">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <input type="hidden" name="action" value="delete_user">
                    <button class="btn btn-outline-danger btn-sm">Delete</button>
                </form>
                <?php } else { echo '<span class="text-muted small">(You)</span>'; } ?>
            </td>
        </tr>
        <?php } ?>
        </tbody>
    </table>
</div></div>
<?php include 'includes/footer.php'; ?>
