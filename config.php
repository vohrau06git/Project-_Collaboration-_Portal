<?php
// config.php - database connection + common functions
// This file is included in every page.

session_start();
date_default_timezone_set('Asia/Kolkata');

// ---------- Database connection ----------
$conn = mysqli_connect("localhost", "root", "", "project_portal");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

// ---------- Optional AI API settings ----------
// If you have a Claude API key, paste it below. If it is empty,
// the portal uses its built-in smart (rule based) AI engine.
define('AI_API_KEY', '');
define('AI_MODEL', 'claude-sonnet-4-6');

// ---------- Database helper functions ----------
// Runs a prepared statement (safe from SQL injection)
function run_query($conn, $sql, $types = "", $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($types != "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// Returns all rows of a SELECT query
function get_rows($conn, $sql, $types = "", $params = []) {
    $stmt = run_query($conn, $sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

// Returns only one row (or null)
function get_one($conn, $sql, $types = "", $params = []) {
    $rows = get_rows($conn, $sql, $types, $params);
    if (count($rows) > 0) {
        return $rows[0];
    }
    return null;
}

// ---------- General helper functions ----------
// Safe output (prevents XSS)
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function set_message($type, $text) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_text'] = $text;
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function require_admin() {
    require_login();
    if ($_SESSION['role'] != 'admin') {
        header("Location: dashboard.php");
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Returns project row only if the logged in user can open it
// (owner, team member or admin). Otherwise returns null.
function get_project($conn, $project_id) {
    $uid = $_SESSION['user_id'];
    if (is_admin()) {
        return get_one($conn, "SELECT * FROM projects WHERE id = ?", "i", [$project_id]);
    }
    $sql = "SELECT * FROM projects WHERE id = ? AND (user_id = ? OR id IN
            (SELECT t.project_id FROM teams t JOIN team_members tm ON tm.team_id = t.id
             WHERE tm.user_id = ?))";
    return get_one($conn, $sql, "iii", [$project_id, $uid, $uid]);
}

// Only the owner (or admin) can manage a project
function is_manager($project) {
    return is_admin() || $project['user_id'] == $_SESSION['user_id'];
}

// Owner + all team members of a project (used for task assignment)
function get_project_members($conn, $project_id) {
    $sql = "SELECT id, name FROM users WHERE id = (SELECT user_id FROM projects WHERE id = ?)
            OR id IN (SELECT tm.user_id FROM team_members tm JOIN teams t ON t.id = tm.team_id
                      WHERE t.project_id = ?)
            ORDER BY name";
    return get_rows($conn, $sql, "ii", [$project_id, $project_id]);
}

function add_notification($conn, $user_id, $message) {
    run_query($conn, "INSERT INTO notifications (user_id, message) VALUES (?, ?)", "is", [$user_id, $message]);
}

function add_log($conn, $project_id, $action) {
    run_query($conn, "INSERT INTO activity_logs (project_id, user_id, action) VALUES (?, ?, ?)",
              "iis", [$project_id, $_SESSION['user_id'], $action]);
}

// ---------- Project Health Score ----------
// Formula: (Completed x 100 + In Progress x 50 - Overdue x 50) / Total tasks
// Result is kept between 0 and 100.
function get_task_counts($conn, $project_id) {
    $today = date('Y-m-d');
    $sql = "SELECT COUNT(*) AS total,
            SUM(status = 'Completed') AS completed,
            SUM(status = 'In Progress') AS in_progress,
            SUM(status = 'To Do') AS todo,
            SUM(status != 'Completed' AND deadline IS NOT NULL AND deadline < ?) AS overdue
            FROM tasks WHERE project_id = ?";
    $row = get_one($conn, $sql, "si", [$today, $project_id]);
    return [
        'total' => (int)$row['total'],
        'completed' => (int)$row['completed'],
        'in_progress' => (int)$row['in_progress'],
        'todo' => (int)$row['todo'],
        'overdue' => (int)$row['overdue']
    ];
}

function get_health_score($counts) {
    if ($counts['total'] == 0) {
        return -1;   // -1 means no tasks yet
    }
    $score = ($counts['completed'] * 100 + $counts['in_progress'] * 50 - $counts['overdue'] * 50) / $counts['total'];
    if ($score < 0) { $score = 0; }
    if ($score > 100) { $score = 100; }
    return round($score);
}

function health_label($score) {
    if ($score < 0) { return ['No Tasks', 'secondary']; }
    if ($score >= 70) { return ['Healthy', 'success']; }
    if ($score >= 40) { return ['At Risk', 'warning']; }
    return ['Critical', 'danger'];
}

function progress_percent($counts) {
    if ($counts['total'] == 0) { return 0; }
    return round($counts['completed'] * 100 / $counts['total']);
}

function status_badge($status) {
    if ($status == 'Completed') { return 'success'; }
    if ($status == 'In Progress') { return 'primary'; }
    return 'secondary';
}

function priority_badge($priority) {
    if ($priority == 'High') { return 'danger'; }
    if ($priority == 'Medium') { return 'warning'; }
    return 'info';
}
?>
