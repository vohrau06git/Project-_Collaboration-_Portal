<?php
include 'config.php';
require_login();
$uid = $_SESSION['user_id'];

// Clear all notifications
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    run_query($conn, "DELETE FROM notifications WHERE user_id = ?", "i", [$uid]);
    set_message("success", "All notifications cleared.");
    header("Location: notifications.php");
    exit;
}

$notes = get_rows($conn, "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC", "i", [$uid]);
// mark all as read after loading them
run_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = ?", "i", [$uid]);

$page_title = "Notifications";
include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center">
    <h3 class="page-title">Notifications</h3>
    <?php if (count($notes) > 0) { ?>
    <form method="post" onsubmit="return confirmDelete('Clear all notifications?');">
        <button class="btn btn-outline-danger btn-sm mb-3">Clear All</button>
    </form>
    <?php } ?>
</div>
<div class="card">
    <ul class="list-group list-group-flush">
        <?php if (count($notes) == 0) { echo '<li class="list-group-item text-muted">No notifications.</li>'; } ?>
        <?php foreach ($notes as $n) { ?>
        <li class="list-group-item d-flex justify-content-between">
            <span><i class="bi bi-bell-fill text-primary"></i> <?php echo e($n['message']); ?>
                <?php if ($n['is_read'] == 0) { echo '<span class="badge bg-danger">New</span>'; } ?></span>
            <small class="text-muted"><?php echo $n['created_at']; ?></small>
        </li>
        <?php } ?>
    </ul>
</div>
<?php include 'includes/footer.php'; ?>
