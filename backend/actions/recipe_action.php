<?php
require_once __DIR__ . '/../config/db.php';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM recipes WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: ../../frontend/index.php?msg=deleted");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Főétel');
    $prep_time = max(1, (int)($_POST['prep_time'] ?? 15));
    $servings = max(1, (int)($_POST['servings'] ?? 2));
    $instructions = trim($_POST['instructions'] ?? '');

    if ($title !== '') {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE recipes SET title = ?, category = ?, prep_time = ?, servings = ?, instructions = ? WHERE id = ?");
            $stmt->execute([$title, $category, $prep_time, $servings, $instructions, $id]);
            header("Location: ../../frontend/index.php?msg=updated");
            exit;
        } else {
            $stmt = $pdo->prepare("INSERT INTO recipes (title, category, prep_time, servings, instructions) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $category, $prep_time, $servings, $instructions]);
            header("Location: ../../frontend/index.php?msg=created");
            exit;
        }
    }
}

header("Location: ../../frontend/index.php");
exit;