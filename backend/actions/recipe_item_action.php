<?php
require_once __DIR__ . '/../config/db.php';

$dishId = (int)($_REQUEST['dish_id'] ?? 0);

if (isset($_POST['add_step']) && $dishId > 0) {
    $text = trim($_POST['step_text'] ?? '');
    if ($text !== '') {
        $stmt = $pdo->prepare("INSERT INTO recipe_items (dish_id, step_text) VALUES (?, ?)");
        $stmt->execute([$dishId, $text]);
    }
    header("Location: ../../frontend/nutrients.php?id={$dishId}");
    exit;
}

if (isset($_GET['del_step']) && $dishId > 0) {
    $stepId = (int)$_GET['del_step'];
    $stmt = $pdo->prepare("DELETE FROM recipe_items WHERE id = ? AND dish_id = ?");
    $stmt->execute([$stepId, $dishId]);
    header("Location: ../../frontend/nutrients.php?id={$dishId}");
    exit;
}

header("Location: ../../frontend/index.php");
exit;