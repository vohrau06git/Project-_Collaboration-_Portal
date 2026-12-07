<?php
// header.php - top part of every page (navbar)
if (!isset($page_title)) { $page_title = "Project Collaboration Portal"; }
$unread = 0;
if (isset($_SESSION['user_id'])) {
    $n = get_one($conn, "SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0", "i", [$_SESSION['user_id']]);
    $unread = $n['c'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($page_title); ?> | Project Collaboration Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark main-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?php echo isset($_SESSION['user_id']) ? 'dashboard.php' : 'index.php'; ?>">
            <i class="bi bi-kanban-fill"></i> Project Collaboration Portal
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
            <?php if (isset($_SESSION['user_id'])) { ?>
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="projects.php"><i class="bi bi-folder2-open"></i> Projects</a></li>
                <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-bar-chart-line"></i> Reports</a></li>
                <?php if (is_admin()) { ?>
                    <li class="nav-item"><a class="nav-link" href="admin.php"><i class="bi bi-shield-lock"></i> Admin</a></li>
                <?php } ?>
                <li class="nav-item">
                    <a class="nav-link" href="notifications.php"><i class="bi bi-bell"></i>
                        <?php if ($unread > 0) { ?><span class="badge bg-danger"><?php echo $unread; ?></span><?php } ?>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?php echo e($_SESSION['name']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </li>
            <?php } else { ?>
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                <li class="nav-item"><a class="btn btn-light btn-sm ms-lg-2" href="register.php">Register</a></li>
            <?php } ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4 page-content">
<?php
// Show flash message (success / error) if any
if (isset($_SESSION['flash_text'])) {
    echo '<div class="alert alert-' . e($_SESSION['flash_type']) . ' alert-dismissible fade show">'
         . e($_SESSION['flash_text'])
         . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['flash_text']);
    unset($_SESSION['flash_type']);
}
?>
