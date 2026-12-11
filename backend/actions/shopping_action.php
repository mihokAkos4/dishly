<?php
require_once __DIR__ . '/../config/db.php';

$recipeId = isset($_REQUEST['recipe_id']) ? (int)$_REQUEST['recipe_id'] : 0;

if (isset($_POST['add_shopping'])) {
    $itemName = trim($_POST['item_name'] ?? '');
    $amount = (float)($_POST['s_amount'] ?? 1);
    $unit = trim($_POST['s_unit'] ?? 'db');

    if ($itemName !== '') {
        $stmt = $pdo->prepare("INSERT INTO shopping_list (item_name, amount, unit, is_bought) VALUES (?, ?, ?, 0)");
        $stmt->execute([$itemName, $amount, $unit]);
    }
    header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
    exit;
}

if (isset($_GET['toggle'])) {
    $stmt = $pdo->prepare("UPDATE shopping_list SET is_bought = 1 - is_bought WHERE id = ?");
    $stmt->execute([(int)$_GET['toggle']]);
    header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM shopping_list WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
    exit;
}

header("Location: ../../frontend/ingredients.php?recipe_id=" . $recipeId);
exit;