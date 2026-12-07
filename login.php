<?php
include 'config.php';
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $user = get_one($conn, "SELECT * FROM users WHERE email = ?", "s", [$email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        if ($user['role'] == 'admin') {
            header("Location: admin.php");
        } else {
            header("Location: dashboard.php");
        }
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}

$page_title = "Login";
include 'includes/header.php';
?>
<div class="card auth-card">
    <div class="card-body">
        <h3 class="text-center page-title" style="border:none;padding:0;">Login</h3>
        <?php if ($error != "") { echo '<div class="alert alert-danger">' . e($error) . '</div>'; } ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
        <p class="text-center mt-3 mb-0">New user? <a href="register.php">Register here</a></p>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
