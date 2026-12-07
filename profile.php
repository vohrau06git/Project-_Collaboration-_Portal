<?php
include 'config.php';
require_login();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Update name
    if ($_POST['action'] == 'update_profile') {
        $name = trim($_POST['name']);
        if ($name == "") {
            set_message("danger", "Name cannot be empty.");
        } else {
            run_query($conn, "UPDATE users SET name = ? WHERE id = ?", "si", [$name, $uid]);
            $_SESSION['name'] = $name;
            set_message("success", "Profile updated.");
        }
    }
    // Change password
    if ($_POST['action'] == 'change_password') {
        $user = get_one($conn, "SELECT password FROM users WHERE id = ?", "i", [$uid]);
        if (!password_verify($_POST['old_password'], $user['password'])) {
            set_message("danger", "Old password is incorrect.");
        } elseif (strlen($_POST['new_password']) < 6) {
            set_message("danger", "New password must be at least 6 characters.");
        } elseif ($_POST['new_password'] != $_POST['confirm_password']) {
            set_message("danger", "New password and confirm password do not match.");
        } else {
            $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            run_query($conn, "UPDATE users SET password = ? WHERE id = ?", "si", [$hash, $uid]);
            set_message("success", "Password changed successfully.");
        }
    }
    header("Location: profile.php");
    exit;
}

$user = get_one($conn, "SELECT * FROM users WHERE id = ?", "i", [$uid]);

$page_title = "My Profile";
include 'includes/header.php';
?>
<h3 class="page-title">My Profile</h3>
<div class="row g-4">
    <div class="col-md-6">
        <div class="card"><div class="card-header">Profile Information</div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3"><label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo e($user['name']); ?>" required></div>
                <div class="mb-3"><label class="form-label">Email (cannot be changed)</label>
                    <input type="text" class="form-control" value="<?php echo e($user['email']); ?>" disabled></div>
                <div class="mb-3"><label class="form-label">Role</label>
                    <input type="text" class="form-control" value="<?php echo e(ucfirst($user['role'])); ?>" disabled></div>
                <p class="small text-muted">Member since: <?php echo substr($user['created_at'], 0, 10); ?></p>
                <button class="btn btn-primary">Update Profile</button>
            </form>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card"><div class="card-header">Change Password</div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3"><label class="form-label">Old Password</label>
                    <input type="password" name="old_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required></div>
                <button class="btn btn-primary">Change Password</button>
            </form>
        </div></div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
