<?php
include 'config.php';
include 'ai.php';
require_login();

$project_id = isset($_REQUEST['project_id']) ? (int)$_REQUEST['project_id'] : 0;
$project = get_project($conn, $project_id);
if (!$project) {
    set_message("danger", "Project not found or access denied.");
    header("Location: projects.php");
    exit;
}

// ---------- Add the selected AI suggested tasks into the project ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['selected'])) {
    $count = 0;
    foreach ($_POST['selected'] as $i) {
        $title = $_POST['title'][$i];
        $priority = $_POST['priority'][$i];
        $deadline = $_POST['deadline'][$i];
        if (!in_array($priority, ['High', 'Medium', 'Low'])) { $priority = 'Medium'; }
        run_query($conn, "INSERT INTO tasks (project_id, title, priority, deadline, assigned_to) VALUES (?, ?, ?, ?, NULL)",
                  "isss", [$project_id, $title, $priority, $deadline]);
        $count++;
    }
    add_log($conn, $project_id, "added $count AI suggested task(s)");
    set_message("success", "$count AI suggested task(s) added to the project.");
    header("Location: project_view.php?id=" . $project_id);
    exit;
}

$suggestion = ai_suggest_tasks($project);
$insights = ai_analyze_project($conn, $project);
$counts = get_task_counts($conn, $project_id);
$score = get_health_score($counts);
$label = health_label($score);

$page_title = "AI Assistant";
include 'includes/header.php';
?>
<h3 class="page-title"><i class="bi bi-robot"></i> AI Assistant - <?php echo e($project['title']); ?></h3>
<a href="project_view.php?id=<?php echo $project_id; ?>" class="btn btn-light mb-3"><i class="bi bi-arrow-left"></i> Back to Project</a>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">AI Project Analysis</div>
            <div class="card-body">
                <div class="ai-box mb-3 text-center">
                    <div class="health-circle health-<?php echo $label[1]; ?>"><?php echo $score >= 0 ? $score : '-'; ?></div>
                    <p class="mt-2 mb-0 fw-semibold">Health Score: <?php echo $label[0]; ?></p>
                </div>
                <?php foreach ($insights as $in) { ?>
                    <div class="insight"><span class="badge bg-<?php echo $in['type']; ?> me-1"><?php echo ucfirst($in['type']); ?></span> <?php echo e($in['text']); ?></div>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>AI Task Suggestions</span>
                <small class="text-muted">Source: <?php echo e($suggestion['source']); ?></small>
            </div>
            <div class="card-body">
                <p class="text-muted small">AI read your project title and description and created this task plan with priorities and smart deadlines. Select the tasks you want and click "Add Selected Tasks".</p>
                <form method="post">
                    <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" id="all" onclick="toggleAll(this)" checked>
                        <label class="form-check-label fw-semibold" for="all">Select All</label>
                    </div>
                    <?php foreach ($suggestion['tasks'] as $i => $t) { ?>
                    <div class="insight d-flex align-items-center justify-content-between">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input task-check" name="selected[]" value="<?php echo $i; ?>" id="t<?php echo $i; ?>" checked>
                            <label class="form-check-label" for="t<?php echo $i; ?>"><?php echo e($t['title']); ?></label>
                            <input type="hidden" name="title[<?php echo $i; ?>]" value="<?php echo e($t['title']); ?>">
                            <input type="hidden" name="priority[<?php echo $i; ?>]" value="<?php echo e($t['priority']); ?>">
                            <input type="hidden" name="deadline[<?php echo $i; ?>]" value="<?php echo e($t['deadline']); ?>">
                        </div>
                        <div class="text-end">
                            <span class="badge bg-<?php echo priority_badge($t['priority']); ?>"><?php echo e($t['priority']); ?></span>
                            <small class="text-muted d-block"><?php echo e($t['deadline']); ?></small>
                        </div>
                    </div>
                    <?php } ?>
                    <button class="btn btn-primary mt-2"><i class="bi bi-plus-circle"></i> Add Selected Tasks</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
