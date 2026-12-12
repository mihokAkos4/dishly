<?php
require_once __DIR__ . '/../config/db.php';

$allowedMeals = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedTastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];

// TÖRLÉS (DELETE)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM dishes WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: ../../frontend/index.php?msg=deleted");
    exit;
}

// LÉTREHOZÁS ÉS MÓDOSÍTÁS (CREATE & UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $meal = $_POST['meal_type'] ?? 'breakfast';
    $desc = trim($_POST['description'] ?? '');
    $rawTastes = $_POST['tastes'] ?? [];

    if (!in_array($meal, $allowedMeals, true)) {
        $meal = 'breakfast';
    }

    // Ízek szűrése + Spicy & Sweet kizárása
    $tastes = array_values(array_intersect($allowedTastes, (array)$rawTastes));
    if (in_array('spicy', $tastes, true) && in_array('sweet', $tastes, true)) {
        $tastes = array_values(array_diff($tastes, ['sweet']));
    }
    if (empty($tastes)) {
        $tastes = ['fit'];
    }
    $tasteStr = implode(',', $tastes);

    $carb = max(0, min(100, (int)($_POST['carb_pct'] ?? 40)));
    $protein = max(0, min(100, (int)($_POST['protein_pct'] ?? 30)));
    $fat = max(0, min(100, (int)($_POST['fat_pct'] ?? 20)));
    $salt = max(0, min(100, (int)($_POST['salt_pct'] ?? 10)));

    $redirectTaste = $tastes[0];

    if ($name !== '' && $desc !== '') {
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE dishes
                SET name = ?, meal_type = ?, tastes = ?, description = ?,
                    carb_pct = ?, protein_pct = ?, fat_pct = ?, salt_pct = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $meal, $tasteStr, $desc, $carb, $protein, $fat, $salt, $id]);
            header("Location: ../../frontend/nutrients.php?id={$id}&msg=updated");
            exit;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO dishes (name, meal_type, tastes, description, carb_pct, protein_pct, fat_pct, salt_pct)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $meal, $tasteStr, $desc, $carb, $protein, $fat, $salt]);
            $newId = (int)$pdo->lastInsertId();

            // Opcionális első recept-pont mentése
            $firstStep = trim($_POST['first_step'] ?? '');
            if ($firstStep !== '') {
                $s = $pdo->prepare("INSERT INTO recipe_items (dish_id, step_text) VALUES (?, ?)");
                $s->execute([$newId, $firstStep]);
            }

            header("Location: ../../frontend/index.php?meal={$meal}&taste={$redirectTaste}&msg=created");
            exit;
        }
    }
}

header("Location: ../../frontend/index.php");
exit;