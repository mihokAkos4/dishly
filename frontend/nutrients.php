<?php
require_once __DIR__ . '/../backend/config/db.php';

// Read dish IDs and preserve the selected meal and taste for return navigation.
$ids = $pdo->query("SELECT id FROM dishes ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
$requestedDishId = $_GET['id'] ?? null;
$dishId = is_scalar($requestedDishId) ? (int)$requestedDishId : (int)($ids[0] ?? 0);

$returnUrl = '/index.php';
$navigationContext = '';
$returnMeal = $_GET['meal'] ?? '';
$returnTaste = $_GET['taste'] ?? '';
$allowedMeals = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedTastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];
if (is_string($returnMeal) && in_array($returnMeal, $allowedMeals, true)) {
    $returnUrl .= '?meal=' . urlencode($returnMeal);
    $navigationContext = '&meal=' . urlencode($returnMeal);
    if (is_string($returnTaste) && in_array($returnTaste, $allowedTastes, true)) {
        $returnUrl .= '&taste=' . urlencode($returnTaste);
        $navigationContext .= '&taste=' . urlencode($returnTaste);
    }
}

$prevId = null;
$nextId = null;
// Find adjacent dishes while keeping the current list filter in their URLs.
if (!empty($ids) && $dishId > 0) {
    $pos = array_search($dishId, $ids, true);
    if ($pos !== false) {
        $prevId = $ids[($pos - 1 + count($ids)) % count($ids)];
        $nextId = $ids[($pos + 1) % count($ids)];
    }
}

$dish = null;
$steps = [];
// Load the selected dish and its ordered recipe steps with prepared statements.
if ($dishId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM dishes WHERE id = ?");
    $stmt->execute([$dishId]);
    $dish = $stmt->fetch();

    if ($dish) {
        $sStmt = $pdo->prepare("SELECT * FROM recipe_items WHERE dish_id = ? ORDER BY id ASC");
        $sStmt->execute([$dishId]);
        $steps = $sStmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nutrients</title>
    <link rel="stylesheet" href="/frontend/css/base.css?v=4">
    <link rel="stylesheet" href="/frontend/css/glass.css?v=4">
    <link rel="stylesheet" href="/frontend/css/animations.css?v=4">
    <link rel="stylesheet" href="/frontend/css/components.css?v=11">
</head>
<body class="pure-black-canvas">
<a href="/index.php" class="home-dot-btn" aria-label="Home" title="Home">•</a>
<div class="page-shell">
    <!-- Return to the filtered dish list or move between dish details. -->
    <div class="hover-nav-arrows">
        <div class="hover-arrow-zone">
            <a href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="circle-hover-arrow" title="Back" aria-label="Back"><span class="short-back-arrow">←</span></a>
        </div>

        <div class="hover-arrow-zone">
            <?php if ($prevId): ?>
                <a href="/nutrients.php?id=<?= $prevId ?><?= $navigationContext ?>" class="circle-hover-arrow" title="Previous">‹</a>
            <?php endif; ?>
            <?php if ($nextId): ?>
                <a href="/nutrients.php?id=<?= $nextId ?><?= $navigationContext ?>" class="circle-hover-arrow" title="Next">›</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($dish): ?>
        <section class="nutrient-panel liquid-glass pop-in" style="--stagger: 1;">
            <h1 class="hero-title" style="font-size:2rem; margin-bottom:1.5rem;"><?= htmlspecialchars($dish['name']) ?></h1>

            <?php
            // Convert the stored nutrition values into the rows shown below.
            $macros = [
                'Carbohydrates' => (int)$dish['carb_pct'],
                'Protein'       => (int)$dish['protein_pct'],
                'Fat'           => (int)$dish['fat_pct'],
                'Salt'          => (int)$dish['salt_pct'],
            ];
            $idx = 0;
            foreach ($macros as $label => $pct): $idx++;
            ?>
                <div class="bar-row">
                    <div class="bar-head">
                        <span><?= $label ?></span>
                        <strong><?= $pct ?>%</strong>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="--target-w: <?= $pct ?>%; --stagger: <?= $idx ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="nutrient-panel liquid-glass pop-in" style="--stagger: 2;">
            <!-- Render the recipe steps in their stored order. -->
            <ul class="dot-recipe">
                <?php foreach ($steps as $st): ?>
                    <li><?= htmlspecialchars($st['step_text']) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
</body>
</html>