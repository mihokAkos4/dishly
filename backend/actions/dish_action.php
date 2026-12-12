<?php
require_once __DIR__ . '/../config/db.php';

$allowedMeals = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedTastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];

// TÖRLÉS (DELETE)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $meal = $_GET['meal'] ?? 'breakfast';
    $taste = $_GET['taste'] ?? 'fit';
    $stmt = $pdo->prepare("DELETE FROM dishes WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: ../../frontend/index.php?meal=" . urlencode($meal) . "&taste=" . urlencode($taste) . "&edit=1");
    exit;
}

/**
 * Alapanyag-szöveg alapján becsült tápanyag-arányok (Carb, Protein, Fat, Salt %)
 * Százalékos eloszlás (összege 100%).
 */
function estimateMacrosFromIngredients(string $ingredientsText, array $tastes): array
{
    $txt = mb_strtolower($ingredientsText, 'UTF-8');

    $carbScore = 35;
    $proteinScore = 25;
    $fatScore = 25;
    $saltScore = 15;

    // Fehérje források
    $proteinKeywords = [
        'csirke', 'chicken', 'tojás', 'egg', 'hal', 'lazac', 'salmon', 'tőkehal',
        'marha', 'steak', 'tofu', 'fehérje', 'protein', 'joghurt', 'túró', 'sajt',
        'bab', 'csicseriborsó', 'lencse', 'pulyka', 'tonhal'
    ];
    foreach ($proteinKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $proteinScore += 14;
            $carbScore -= 5;
        }
    }

    // Szénhidrát források
    $carbKeywords = [
        'zab', 'oat', 'rizs', 'rice', 'kenyér', 'pirítós', 'toast', 'tészta',
        'pasta', 'burgonya', 'krumpli', 'banán', 'alma', 'méz', 'cukor', 'liszt',
        'quinoa', 'chia', 'briós', 'kifli', 'zsemle'
    ];
    foreach ($carbKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $carbScore += 14;
            $fatScore -= 4;
        }
    }

    // Zsír források
    $fatKeywords = [
        'vaj', 'butter', 'olaj', 'oil', 'olíva', 'avokádó', 'avocado', 'dió',
        'mandula', 'mogyoró', 'csoki', 'csokoládé', 'tejszín', 'mag', 'szalonna'
    ];
    foreach ($fatKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $fatScore += 13;
            $carbScore -= 4;
        }
    }

    // Só / sós összetevők
    $saltKeywords = ['só', 'salt', 'szója', 'soy', 'bacon', 'szalonna', 'feta', 'olívabogyó', 'sós'];
    foreach ($saltKeywords as $kw) {
        if (mb_strpos($txt, $kw) !== false) {
            $saltScore += 10;
        }
    }

    if (in_array('fit', $tastes, true)) {
        $proteinScore += 8;
        $fatScore -= 6;
    }
    if (in_array('sweet', $tastes, true)) {
        $carbScore += 10;
        $saltScore -= 4;
    }
    if (in_array('salty', $tastes, true)) {
        $saltScore += 8;
    }

    $c = max(5, $carbScore);
    $p = max(5, $proteinScore);
    $f = max(5, $fatScore);
    $s = max(2, $saltScore);

    $sum = $c + $p + $f + $s;
    $carbPct = (int)round(($c / $sum) * 100);
    $proteinPct = (int)round(($p / $sum) * 100);
    $fatPct = (int)round(($f / $sum) * 100);
    $saltPct = max(0, 100 - ($carbPct + $proteinPct + $fatPct));

    return [
        'carb'    => $carbPct,
        'protein' => $proteinPct,
        'fat'     => $fatPct,
        'salt'    => $saltPct,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $meal = $_POST['meal_type'] ?? 'breakfast';
    $desc = trim($_POST['description'] ?? '');
    $ingredientsRaw = trim($_POST['ingredients_text'] ?? '');
    $rawTastes = $_POST['tastes'] ?? [];

    if (!in_array($meal, $allowedMeals, true)) {
        $meal = 'breakfast';
    }

    $tastes = array_values(array_intersect($allowedTastes, (array)$rawTastes));
    if (in_array('spicy', $tastes, true) && in_array('sweet', $tastes, true)) {
        $tastes = array_values(array_diff($tastes, ['sweet']));
    }
    if (empty($tastes)) {
        $tastes = ['fit'];
    }
    $tasteStr = implode(',', $tastes);
    $firstTaste = $tastes[0];

    if ($name !== '') {
        if ($desc === '') {
            $desc = $ingredientsRaw !== '' ? $ingredientsRaw : ucfirst($meal) . ' · ' . $tasteStr;
        }

        $macros = estimateMacrosFromIngredients($ingredientsRaw . ' ' . $name . ' ' . $desc, $tastes);

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE dishes
                SET name = ?, meal_type = ?, tastes = ?, description = ?,
                    carb_pct = ?, protein_pct = ?, fat_pct = ?, salt_pct = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $name, $meal, $tasteStr, $desc,
                $macros['carb'], $macros['protein'], $macros['fat'], $macros['salt'],
                $id
            ]);
            header("Location: ../../frontend/index.php?meal=" . urlencode($meal) . "&taste=" . urlencode($firstTaste));
            exit;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO dishes (name, meal_type, tastes, description, carb_pct, protein_pct, fat_pct, salt_pct)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $name, $meal, $tasteStr, $desc,
                $macros['carb'], $macros['protein'], $macros['fat'], $macros['salt']
            ]);
            $newId = (int)$pdo->lastInsertId();

            if ($ingredientsRaw !== '') {
                $lines = preg_split('/[\r\n,;]+/', $ingredientsRaw);
                $insStep = $pdo->prepare("INSERT INTO recipe_items (dish_id, step_text) VALUES (?, ?)");
                foreach ($lines as $line) {
                    $clean = trim($line);
                    if ($clean !== '') {
                        $insStep->execute([$newId, $clean]);
                    }
                }
            }

            header("Location: ../../frontend/index.php?meal=" . urlencode($meal) . "&taste=" . urlencode($firstTaste) . "&edit=1");
            exit;
        }
    }
}

header("Location: ../../frontend/index.php");
exit;