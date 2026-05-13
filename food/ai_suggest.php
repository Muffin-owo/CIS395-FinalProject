<?php
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../config/openai.php';

if (!isset($_SESSION['student_id']) || $_SESSION['role'] === 'buyer') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Only sellers can use AI suggestions.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required.']);
    exit;
}

$food_name = trim($_POST['food_name'] ?? '');
if ($food_name === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Enter a food name first.']);
    exit;
}

$tags_result = $conn->query("SELECT tag_id, tag_name FROM Tags ORDER BY tag_name");
$all_tags = $tags_result->fetch_all(MYSQLI_ASSOC);

$result = ai_food_details($food_name, $all_tags);
if (!$result['ok']) {
    http_response_code(502);
    echo json_encode($result);
    exit;
}

$tag_ids = [];
$selected_names = $result['data']['tags'] ?? [];
foreach ($all_tags as $tag) {
    if (in_array($tag['tag_name'], $selected_names, true)) {
        $tag_ids[] = (int)$tag['tag_id'];
    }
}

$result['data']['tag_ids'] = $tag_ids;
echo json_encode($result);
