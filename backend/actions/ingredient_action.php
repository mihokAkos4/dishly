<?php
require_once __DIR__ . '/../config/db.php';

$recipeId = isset($_REQUEST['recipe_id']) ? (int)$_REQUEST['recipe_id'] : 0;

if (isset($_POST['add_ingredient']) && $recipeId > 0) {
    $name = trim($_POST['name'] ?? '');
    $amount = (float)($_POST['amount'] ?? 1);
    $unit = trim($_POST['unit'] ?? 'db');

    if ($name !== '') {
        $stmt = $pdo->prepare("INSERT INTO ingredients (recipe_id, name, amount, unit) VALUES (?, ?, ?, ?)");
        $stmt->execute([$recipeId, $name, $amount, $unit]);
    }
    header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
    exit;
}

if (isset($_GET['del_ing'])) {
    $stmt = $pdo->prepare("DELETE FROM ingredients WHERE id = ?");
    $stmt->execute([(int)$_GET['del_ing']]);
    header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
    exit;
}

if (isset($_POST['send_to_list']) && $recipeId > 0) {
    $stmt = $pdo->prepare("SELECT name, amount, unit FROM ingredients WHERE recipe_id = ?");
    $stmt->execute([$recipeId]);
    $items = $stmt->fetchAll();

    $insert = $pdo->prepare("INSERT INTO shopping_list (item_name, amount, unit, is_bought) VALUES (?, ?, ?, 0)");
    foreach ($items as $item) {
        $insert->execute([$item['name'], $item['amount'], $item['unit']]);
    }
    header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId . "&msg=sent");
    exit;
}

header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
exit;