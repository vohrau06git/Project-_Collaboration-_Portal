<?php
// ai.php - AI functions of the portal
// 1) ai_suggest_tasks()    -> suggests tasks for a project (with priority and deadline)
// 2) ai_analyze_project()  -> gives risk analysis and advice from project data
// If AI_API_KEY is set in config.php, task suggestions come from the Claude API.
// If not (or if the API fails), the built-in smart engine below is used.

// ---------- Optional: real AI using Claude API ----------
function ai_suggest_with_api($title, $description) {
    if (AI_API_KEY == "" || !function_exists('curl_init')) {
        return false;
    }
    $prompt = "Suggest 6 to 8 tasks for this college project. Reply ONLY with a JSON array like "
            . "[{\"title\":\"Task name\",\"priority\":\"High\"}]. Priority must be High, Medium or Low. "
            . "Project title: " . $title . ". Description: " . $description;
    $data = [
        "model" => AI_MODEL,
        "max_tokens" => 800,
        "messages" => [["role" => "user", "content" => $prompt]]
    ];
    $ch = curl_init("https://api.anthropic.com/v1/messages");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "x-api-key: " . AI_API_KEY,
        "anthropic-version: 2023-06-01"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    $response = curl_exec($ch);
    curl_close($ch);
    if (!$response) { return false; }

    $json = json_decode($response, true);
    $text = isset($json['content'][0]['text']) ? $json['content'][0]['text'] : "";
    $text = trim(str_replace(["```json", "```"], "", $text));
    $list = json_decode($text, true);
    if (!is_array($list)) { return false; }

    $result = [];
    foreach ($list as $item) {
        if (isset($item['title'])) {
            $p = isset($item['priority']) ? $item['priority'] : "Medium";
            if (!in_array($p, ['High', 'Medium', 'Low'])) { $p = "Medium"; }
            $result[] = ['title' => $item['title'], 'priority' => $p];
        }
    }
    return count($result) > 0 ? $result : false;
}

// ---------- Built-in smart engine (keyword based) ----------
function ai_suggest_tasks($project) {
    $text = strtolower($project['title'] . " " . $project['description']);

    // 1. Try the real AI first
    $api_list = ai_suggest_with_api($project['title'], $project['description']);
    if ($api_list !== false) {
        $list = $api_list;
        $source = "Claude AI (API)";
    } else {
        $source = "Built-in Smart AI Engine";
        // 2. Keyword based suggestions
        $list = [['title' => 'Requirement analysis and project planning', 'priority' => 'High']];

        if (preg_match('/web|website|portal|php|html|online|management system/', $text)) {
            $list[] = ['title' => 'Design database tables and ER diagram', 'priority' => 'High'];
            $list[] = ['title' => 'Design user interface (HTML, CSS)', 'priority' => 'Medium'];
            $list[] = ['title' => 'Develop login and registration module', 'priority' => 'High'];
            $list[] = ['title' => 'Develop backend and CRUD operations', 'priority' => 'High'];
        }
        if (preg_match('/android|mobile|\bapp\b/', $text)) {
            $list[] = ['title' => 'Design app screens and navigation', 'priority' => 'Medium'];
            $list[] = ['title' => 'Develop main app features', 'priority' => 'High'];
            $list[] = ['title' => 'Test app on different devices', 'priority' => 'Medium'];
        }
        if (preg_match('/machine learning|\bml\b|\bai\b|dataset|prediction|neural/', $text)) {
            $list[] = ['title' => 'Collect and clean the dataset', 'priority' => 'High'];
            $list[] = ['title' => 'Train the model and check accuracy', 'priority' => 'High'];
            $list[] = ['title' => 'Visualize results with charts', 'priority' => 'Medium'];
        }
        if (preg_match('/shop|store|ecommerce|e-commerce|cart|payment/', $text)) {
            $list[] = ['title' => 'Create product catalog module', 'priority' => 'High'];
            $list[] = ['title' => 'Develop cart and order module', 'priority' => 'High'];
        }
        if (preg_match('/research|survey|paper|study/', $text)) {
            $list[] = ['title' => 'Collect research papers and references', 'priority' => 'Medium'];
            $list[] = ['title' => 'Prepare survey / questionnaire', 'priority' => 'Medium'];
        }
        if (count($list) == 1) {
            // nothing matched - give general tasks
            $list[] = ['title' => 'Divide work among team members', 'priority' => 'High'];
            $list[] = ['title' => 'Complete the main development work', 'priority' => 'High'];
        }
        $list[] = ['title' => 'Testing and bug fixing', 'priority' => 'High'];
        $list[] = ['title' => 'Prepare project documentation', 'priority' => 'Medium'];
        $list[] = ['title' => 'Prepare final presentation / viva', 'priority' => 'Medium'];
    }

    // 3. Smart scheduling: spread the deadlines between start and project deadline
    $start = strtotime(date('Y-m-d'));
    if ($project['start_date'] && strtotime($project['start_date']) > $start) {
        $start = strtotime($project['start_date']);
    }
    $end = $project['deadline'] ? strtotime($project['deadline']) : strtotime('+30 days');
    if ($end <= $start) { $end = strtotime('+7 days', $start); }

    $total = count($list);
    for ($i = 0; $i < $total; $i++) {
        $day = $start + ($end - $start) * ($i + 1) / $total;
        $list[$i]['deadline'] = date('Y-m-d', $day);
    }
    return ['source' => $source, 'tasks' => $list];
}

// ---------- Project risk analysis ----------
// Returns a list of messages: ['type' => 'danger/warning/success/info', 'text' => '...']
function ai_analyze_project($conn, $project) {
    $id = $project['id'];
    $today = date('Y-m-d');
    $c = get_task_counts($conn, $id);
    $score = get_health_score($c);
    $insights = [];

    if ($c['total'] == 0) {
        $insights[] = ['type' => 'warning', 'text' => 'This project has no tasks yet. Use AI Task Suggestions to create a task plan.'];
        return $insights;
    }

    // overall health
    if ($score >= 70) {
        $insights[] = ['type' => 'success', 'text' => "Project health is good ($score/100). The team is on track."];
    } elseif ($score >= 40) {
        $insights[] = ['type' => 'warning', 'text' => "Project health is at risk ($score/100). Focus on finishing in-progress tasks."];
    } else {
        $insights[] = ['type' => 'danger', 'text' => "Project health is critical ($score/100). Immediate action is needed."];
    }

    // overdue tasks
    if ($c['overdue'] > 0) {
        $insights[] = ['type' => 'danger', 'text' => $c['overdue'] . " task(s) are overdue. Review their deadlines or reassign them."];
    }

    // tasks not started
    if ($c['todo'] > 0 && $c['completed'] == 0) {
        $insights[] = ['type' => 'warning', 'text' => "No task is completed yet and " . $c['todo'] . " task(s) are still in To Do. Start with the High priority tasks."];
    }

    // unassigned tasks
    $un = get_one($conn, "SELECT COUNT(*) AS c FROM tasks WHERE project_id = ? AND assigned_to IS NULL AND status != 'Completed'", "i", [$id]);
    if ($un['c'] > 0) {
        $insights[] = ['type' => 'warning', 'text' => $un['c'] . " pending task(s) are not assigned to anyone."];
    }

    // high priority pending
    $hp = get_one($conn, "SELECT COUNT(*) AS c FROM tasks WHERE project_id = ? AND priority = 'High' AND status != 'Completed'", "i", [$id]);
    if ($hp['c'] > 0) {
        $insights[] = ['type' => 'info', 'text' => $hp['c'] . " High priority task(s) are still pending."];
    }

    // workload of members
    $load = get_rows($conn, "SELECT u.name, COUNT(*) AS c FROM tasks t JOIN users u ON u.id = t.assigned_to
                             WHERE t.project_id = ? AND t.status != 'Completed' GROUP BY u.id ORDER BY c DESC", "i", [$id]);
    if (count($load) >= 2 && $load[0]['c'] >= 2 * $load[count($load) - 1]['c'] && $load[0]['c'] >= 3) {
        $insights[] = ['type' => 'info', 'text' => $load[0]['name'] . " has the highest workload (" . $load[0]['c'] . " pending tasks). Consider sharing work with " . $load[count($load) - 1]['name'] . "."];
    }

    // deadline prediction
    if ($project['deadline'] && $project['status'] != 'Completed') {
        $days_left = (strtotime($project['deadline']) - strtotime($today)) / 86400;
        $pending = $c['total'] - $c['completed'];
        if ($days_left < 0) {
            $insights[] = ['type' => 'danger', 'text' => "The project deadline has already passed and $pending task(s) are pending."];
        } elseif ($days_left <= 7 && $pending > 0) {
            $insights[] = ['type' => 'danger', 'text' => "Only " . floor($days_left) . " day(s) left and $pending task(s) are pending. High risk of missing the deadline."];
        } elseif ($pending > 0) {
            $per_day = round($pending / max($days_left, 1), 2);
            $insights[] = ['type' => 'info', 'text' => "$days_left day(s) left. The team must finish about $per_day task(s) per day to meet the deadline."];
        }
    }

    if ($c['total'] > 0 && $c['completed'] == $c['total']) {
        $insights[] = ['type' => 'success', 'text' => 'All tasks are completed. You can mark the project as Completed.'];
    }
    return $insights;
}
?>
