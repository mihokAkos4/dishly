<?php
require_once __DIR__ . '/../config/db.php';

$dishIdInput = $_POST['dish_id'] ?? $_GET['dish_id'] ?? 0;
$dishId = is_scalar($dishIdInput) ? (int)$dishIdInput : 0;

// Validate and store a new recipe step for the requested dish.
if (isset($_POST['add_step']) && $dishId > 0) {
    $textInput = $_POST['step_text'] ?? '';
    if (!is_string($textInput)) {
        http_response_code(400);
        exit('Invalid recipe step.');
    }

    $text = trim($textInput);
    if (mb_strlen($text, 'UTF-8') > 255) {
        http_response_code(400);
        exit('Recipe steps must be 255 characters or fewer.');
    }

    if ($text !== '') {
        $stmt = $pdo->prepare("INSERT INTO recipe_items (dish_id, step_text) VALUES (?, ?)");
        $stmt->execute([$dishId, $text]);
    }
    header("Location: /nutrients.php?id={$dishId}");
    exit;
}

// Delete only a recipe step that belongs to the requested dish.
if (isset($_GET['del_step']) && $dishId > 0) {
    $stepId = (int)$_GET['del_step'];
    $stmt = $pdo->prepare("DELETE FROM recipe_items WHERE id = ? AND dish_id = ?");
    $stmt->execute([$stepId, $dishId]);
    header("Location: /nutrients.php?id={$dishId}");
    exit;
}

header("Location: /index.php");
exit;