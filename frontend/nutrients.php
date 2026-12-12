<?php
require_once __DIR__ . '/../backend/config/db.php';

$allDishes = $pdo->query("SELECT id, name, meal_type FROM dishes ORDER BY name ASC")->fetchAll();
$dishId = isset($_GET['id']) ? (int)$_GET['id'] : ($allDishes[0]['id'] ?? 0);

$dish = null;
$steps = [];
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

$tastes = ['sweet', 'salty', 'sour', 'spicy', 'fit'];
$activeTastes = $dish ? explode(',', $dish['tastes']) : [];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly — Nutrients &amp; Recipe</title>
    <link rel="stylesheet" href="css/base.css?v=3">
    <link rel="stylesheet" href="css/glass.css?v=3">
    <link rel="stylesheet" href="css/animations.css?v=3">
    <link rel="stylesheet" href="css/components.css?v=3">
</head>
<body>
<div class="page-shell">
    <header class="glass-nav liquid-glass pop-in" style="--stagger: 0;">
        <a href="index.php" class="brand-mark">dishly.</a>
        <nav class="nav-pills">
            <a href="index.php">Explore</a>
            <a href="nutrients.php" class="active">Nutrients &amp; Recipe</a>
            <a href="stats.php">Overview</a>
        </nav>
    </header>

    <?php if (($_GET['msg'] ?? '') === 'updated'): ?>
        <div class="toast-glass liquid-glass pop-in">Étel adatai frissítve.</div>
    <?php endif; ?>

    <!-- Választó + Vissza gomb -->
    <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;" class="pop-in">
        <a href="index.php<?= $dish ? '?meal=' . urlencode($dish['meal_type']) . '&taste=' . urlencode($activeTastes[0] ?? 'fit') : '' ?>" class="btn-ghost">← Back to grid</a>

        <form method="GET" action="nutrients.php">
            <select name="id" class="glass-input" onchange="this.form.submit()" style="min-width:230px;">
                <?php foreach ($allDishes as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" <?= $dishId === (int)$item['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item['name']) ?> (<?= ucfirst($item['meal_type']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($dish): ?>
        <!-- TÁPANYAGOK STATUS BAROKBAN -->
        <section class="nutrient-panel liquid-glass pop-in" style="--stagger: 1;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;">
                <div>
                    <p class="eyebrow"><?= ucfirst(htmlspecialchars($dish['meal_type'])) ?> · <?= htmlspecialchars($dish['tastes']) ?></p>
                    <h1 class="hero-title" style="font-size:2.1rem;"><?= htmlspecialchars($dish['name']) ?></h1>
                    <p class="muted" style="margin-top:0.4rem;"><?= htmlspecialchars($dish['description']) ?></p>
                </div>
                <div style="display:flex; gap:0.5rem;">
                    <button type="button" class="btn-ghost" id="openEditModal">Edit</button>
                    <button type="button" class="btn-ghost" id="openDeleteModal" style="border-color:rgba(255,120,120,0.4);">Delete</button>
                </div>
            </div>

            <h2 style="font-size:1rem; margin-bottom:1rem; letter-spacing:0.06em; text-transform:uppercase; color:var(--ink-muted);">Nutrients Breakdown</h2>

            <?php
            $macros = [
                'Carbohydrates' => (int)$dish['carb_pct'],
                'Protein'       => (int)$dish['protein_pct'],
                'Healthy Fats'  => (int)$dish['fat_pct'],
                'Salt'          => (int)$dish['salt_pct']
            ];
            $mIdx = 0;
            foreach ($macros as $label => $pct): $mIdx++;
            ?>
                <div class="bar-row">
                    <div class="bar-head">
                        <span><?= $label ?></span>
                        <strong><?= $pct ?>%</strong>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="--target-w: <?= $pct ?>%; --stagger: <?= $mIdx ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- RECEPT PONTOKKAL + HOZZÁADÁS/TÖRLÉS -->
        <section class="nutrient-panel liquid-glass pop-in" style="--stagger: 2;">
            <h2 style="font-size:1rem; letter-spacing:0.06em; text-transform:uppercase; color:var(--ink-muted);">Recipe &amp; Ingredients</h2>

            <?php if (empty($steps)): ?>
                <p class="muted" style="margin-top:0.8rem;">Még nincs rögzített hozzávaló ehhez az ételhez.</p>
            <?php else: ?>
                <ul class="dot-recipe">
                    <?php foreach ($steps as $st): ?>
                        <li style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                            <span><?= htmlspecialchars($st['step_text']) ?></span>
                            <a href="../backend/actions/recipe_item_action.php?dish_id=<?= $dishId ?>&del_step=<?= (int)$st['id'] ?>"
                               class="muted" style="text-decoration:none; font-size:0.85rem;">✕</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="POST" action="../backend/actions/recipe_item_action.php" style="display:flex; gap:0.6rem; margin-top:1.25rem;">
                <input type="hidden" name="dish_id" value="<?= $dishId ?>">
                <input type="text" name="step_text" class="glass-input" required placeholder="Új alapanyag vagy lépés hozzáadása...">
                <button type="submit" name="add_step" class="btn-white">Add</button>
            </form>
        </section>

        <!-- EDIT MODAL (UPDATE) -->
        <div class="modal-backdrop" id="editModal">
            <div class="modal-card liquid-glass">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <h2 style="font-size:1.2rem;">Edit Dish</h2>
                    <button type="button" class="btn-ghost" data-close="editModal" style="padding:0.35rem 0.75rem;">✕</button>
                </div>
                <form method="POST" action="../backend/actions/dish_action.php">
                    <input type="hidden" name="id" value="<?= $dishId ?>">
                    <div class="form-row">
                        <label>Name</label>
                        <input type="text" name="name" class="glass-input" required value="<?= htmlspecialchars($dish['name']) ?>">
                    </div>
                    <div class="form-row">
                        <label>Meal Type</label>
                        <select name="meal_type" class="glass-input">
                            <?php foreach (['breakfast', 'lunch', 'dinner', 'snack'] as $m): ?>
                                <option value="<?= $m ?>" <?= $dish['meal_type'] === $m ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label>Tastes (Spicy &amp; Sweet mutually exclusive)</label>
                        <div class="taste-checks" id="tasteCheckGroup">
                            <?php foreach ($tastes as $t): ?>
                                <label class="taste-check-pill">
                                    <input type="checkbox" name="tastes[]" value="<?= $t ?>" <?= in_array($t, $activeTastes, true) ? 'checked' : '' ?>>
                                    <span><?= ucfirst($t) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <label>Description</label>
                        <input type="text" name="description" class="glass-input" required value="<?= htmlspecialchars($dish['description']) ?>">
                    </div>
                    <div class="form-row">
                        <label>Carb / Protein / Fat / Salt (%)</label>
                        <div class="macro-inputs">
                            <input type="number" name="carb_pct" class="glass-input" value="<?= (int)$dish['carb_pct'] ?>" min="0" max="100">
                            <input type="number" name="protein_pct" class="glass-input" value="<?= (int)$dish['protein_pct'] ?>" min="0" max="100">
                            <input type="number" name="fat_pct" class="glass-input" value="<?= (int)$dish['fat_pct'] ?>" min="0" max="100">
                            <input type="number" name="salt_pct" class="glass-input" value="<?= (int)$dish['salt_pct'] ?>" min="0" max="100">
                        </div>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:0.6rem; margin-top:1rem;">
                        <button type="button" class="btn-ghost" data-close="editModal">Cancel</button>
                        <button type="submit" class="btn-white">Update</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- DELETE CONFIRMATION MODAL -->
        <div class="modal-backdrop" id="deleteModal">
            <div class="modal-card liquid-glass" style="max-width:400px; text-align:center;">
                <h2 style="font-size:1.2rem; margin-bottom:0.6rem;">Delete this dish?</h2>
                <p class="muted" style="margin-bottom:1.4rem;">A recept hozzávalói is véglegesen törlődnek.</p>
                <div style="display:flex; justify-content:center; gap:0.75rem;">
                    <button type="button" class="btn-ghost" data-close="deleteModal">Cancel</button>
                    <a href="../backend/actions/dish_action.php?delete=<?= $dishId ?>" class="btn-white">Delete</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="js/app.js?v=3"></script>
</body>
</html>