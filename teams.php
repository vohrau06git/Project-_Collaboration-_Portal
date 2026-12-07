<?php
include 'config.php';
require_login();

$project_id = isset($_REQUEST['project_id']) ? (int)$_REQUEST['project_id'] : 0;
$project = get_project($conn, $project_id);
if (!$project) {
    set_message("danger", "Project not found or access denied.");
    header("Location: projects.php");
    exit;
}
$manager = is_manager($project);

// ---------- Handle forms (only owner/admin can change teams) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $manager) {
    $action = $_POST['action'];

    if ($action == 'create_team') {
        $team_name = trim($_POST['team_name']);
        if ($team_name != "") {
            run_query($conn, "INSERT INTO teams (project_id, team_name) VALUES (?, ?)", "is", [$project_id, $team_name]);
            add_log($conn, $project_id, "created team " . $team_name);
            set_message("success", "Team created.");
        } else {
            set_message("danger", "Team name is required.");
        }
    }

    if ($action == 'add_member') {
        $team_id = (int)$_POST['team_id'];
        $email = trim($_POST['email']);
        $role = trim($_POST['member_role']);
        if ($role == "") { $role = "Member"; }

        $team = get_one($conn, "SELECT * FROM teams WHERE id = ? AND project_id = ?", "ii", [$team_id, $project_id]);
        $user = get_one($conn, "SELECT id, name FROM users WHERE email = ?", "s", [$email]);
        if (!$team) {
            set_message("danger", "Team not found.");
        } elseif (!$user) {
            set_message("danger", "No registered user found with this email.");
        } else {
            $exists = get_one($conn, "SELECT id FROM team_members WHERE team_id = ? AND user_id = ?", "ii", [$team_id, $user['id']]);
            if ($exists) {
                set_message("warning", $user['name'] . " is already in this team.");
            } else {
                run_query($conn, "INSERT INTO team_members (team_id, user_id, member_role) VALUES (?, ?, ?)", "iis", [$team_id, $user['id'], $role]);
                add_log($conn, $project_id, "added " . $user['name'] . " to team " . $team['team_name']);
                add_notification($conn, $user['id'], "You were added to team '" . $team['team_name'] . "' in project '" . $project['title'] . "'");
                set_message("success", $user['name'] . " added to the team.");
            }
        }
    }

    if ($action == 'remove_member') {
        $member_id = (int)$_POST['member_id'];
        run_query($conn, "DELETE FROM team_members WHERE id = ?", "i", [$member_id]);
        set_message("success", "Member removed.");
    }

    if ($action == 'delete_team') {
        $team_id = (int)$_POST['team_id'];
        run_query($conn, "DELETE FROM teams WHERE id = ? AND project_id = ?", "ii", [$team_id, $project_id]);
        set_message("success", "Team deleted.");
    }

    header("Location: teams.php?project_id=" . $project_id);
    exit;
}

$teams = get_rows($conn, "SELECT * FROM teams WHERE project_id = ?", "i", [$project_id]);

$page_title = "Teams";
include 'includes/header.php';
?>
<h3 class="page-title">Teams - <?php echo e($project['title']); ?></h3>
<a href="project_view.php?id=<?php echo $project_id; ?>" class="btn btn-light mb-3"><i class="bi bi-arrow-left"></i> Back to Project</a>

<?php if ($manager) { ?>
<div class="card mb-4">
    <div class="card-header">Create New Team</div>
    <div class="card-body">
        <form method="post" class="row g-2">
            <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
            <input type="hidden" name="action" value="create_team">
            <div class="col-md-9"><input type="text" name="team_name" class="form-control" placeholder="Team name (e.g. Development Team)" required></div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Create Team</button></div>
        </form>
    </div>
</div>
<?php } ?>

<?php if (count($teams) == 0) { echo '<p class="text-muted">No teams created for this project yet.</p>'; } ?>
<?php foreach ($teams as $team) {
    $members = get_rows($conn, "SELECT m.id, m.member_role, u.name, u.email FROM team_members m JOIN users u ON u.id = m.user_id WHERE m.team_id = ?", "i", [$team['id']]);
?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people"></i> <?php echo e($team['team_name']); ?></span>
        <?php if ($manager) { ?>
        <form method="post" onsubmit="return confirmDelete('Delete this team?');">
            <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
            <input type="hidden" name="action" value="delete_team">
            <input type="hidden" name="team_id" value="<?php echo $team['id']; ?>">
            <button class="btn btn-outline-danger btn-sm">Delete Team</button>
        </form>
        <?php } ?>
    </div>
    <div class="card-body">
        <table class="table table-sm align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><?php if ($manager) echo '<th></th>'; ?></tr></thead>
            <tbody>
            <?php foreach ($members as $m) { ?>
                <tr>
                    <td><?php echo e($m['name']); ?></td>
                    <td><?php echo e($m['email']); ?></td>
                    <td><?php echo e($m['member_role']); ?></td>
                    <?php if ($manager) { ?>
                    <td class="text-end">
                        <form method="post" onsubmit="return confirmDelete('Remove this member?');">
                            <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
                            <input type="hidden" name="action" value="remove_member">
                            <input type="hidden" name="member_id" value="<?php echo $m['id']; ?>">
                            <button class="btn btn-outline-danger btn-sm">Remove</button>
                        </form>
                    </td>
                    <?php } ?>
                </tr>
            <?php } ?>
            <?php if (count($members) == 0) { echo '<tr><td colspan="4" class="text-muted">No members yet.</td></tr>'; } ?>
            </tbody>
        </table>
        <?php if ($manager) { ?>
        <form method="post" class="row g-2">
            <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
            <input type="hidden" name="action" value="add_member">
            <input type="hidden" name="team_id" value="<?php echo $team['id']; ?>">
            <div class="col-md-5"><input type="email" name="email" class="form-control" placeholder="Member's registered email" required></div>
            <div class="col-md-4"><input type="text" name="member_role" class="form-control" placeholder="Role (e.g. Developer)"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Add Member</button></div>
        </form>
        <?php } ?>
    </div>
</div>
<?php } ?>
<?php include 'includes/footer.php'; ?>
