<?php
include 'config.php';
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }

$error = "";
$name = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Validation
    if ($name == "" || $email == "" || $password == "") {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password != $confirm) {
        $error = "Password and confirm password do not match.";
    } else {
        $check = get_one($conn, "SELECT id FROM users WHERE email = ?", "s", [$email]);
        if ($check) {
            $error = "This email is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            run_query($conn, "INSERT INTO users (name, email, password) VALUES (?, ?, ?)", "sss", [$name, $email, $hash]);
            set_message("success", "Registration successful! Please login.");
            header("Location: login.php");
            exit;
        }
    }
}

$page_title = "Register";
include 'includes/header.php';
?>
<div class="card auth-card">
    <div class="card-body">
        <h3 class="text-center page-title" style="border:none;padding:0;">Create Account</h3>
        <?php if ($error != "") { echo '<div class="alert alert-danger">' . e($error) . '</div>'; } ?>
        <form method="post" onsubmit="return checkPasswords();">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo e($name); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>
        <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Login</a></p>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
