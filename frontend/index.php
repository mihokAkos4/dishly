<?php
require_once __DIR__ . '/../backend/config/db.php';

$categories = ['Reggeli', 'Leves', 'Főétel', 'Desszert', 'Snack'];

$editRecipe = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM recipes WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRecipe = $stmt->fetch();
}

$filterCat = $_GET['category'] ?? '';
if ($filterCat !== '') {
    $stmt = $pdo->prepare("SELECT * FROM recipes WHERE category = ? ORDER BY created_at DESC");
    $stmt->execute([$filterCat]);
} else {
    $stmt = $pdo->query("SELECT * FROM recipes ORDER BY created_at DESC");
}
$recipes = $stmt->fetchAll();

$msgMap = [
    'created' => 'Recept elmentve.',
    'updated' => 'Recept frissítve.',
    'deleted' => 'Recept törölve.'
];
$notice = $msgMap[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly — Receptek</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">dishly</a>
        <nav class="nav">
            <a href="index.php" class="active">Receptek</a>
            <a href="ingredients.php">Hozzávalók &amp; Lista</a>
            <a href="stats.php">Statisztika</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <?php if ($notice): ?>
        <div class="notice"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>

    <div class="layout-2">
        <section class="panel">
            <h2><?= $editRecipe ? 'Recept szerkesztése' : 'Új recept' ?></h2>
            <form method="POST" action="../backend/actions/recipe_action.php">
                <input type="hidden" name="id" value="<?= (int)($editRecipe['id'] ?? 0) ?>">

                <div class="field">
                    <label for="title">Megnevezés</label>
                    <input type="text" id="title" name="title" required
                           value="<?= htmlspecialchars($editRecipe['title'] ?? '') ?>" placeholder="pl. Paradicsomleves">
                </div>

                <div class="field">
                    <label for="category">Kategória</label>
                    <select id="category" name="category">
                        <?php $selCat = $editRecipe['category'] ?? 'Főétel'; ?>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?= $selCat === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="prep_time">Idő (perc)</label>
                    <input type="number" id="prep_time" name="prep_time" min="1" max="600"
                           value="<?= (int)($editRecipe['prep_time'] ?? 20) ?>">
                </div>

                <div class="field">
                    <label for="servings">Adag</label>
                    <input type="number" id="servings" name="servings" min="1" max="50"
                           value="<?= (int)($editRecipe['servings'] ?? 2) ?>">
                </div>

                <div class="field">
                    <label for="instructions">Elkészítés</label>
                    <textarea id="instructions" name="instructions" rows="3"
                              placeholder="Rövid leírás..."><?= htmlspecialchars($editRecipe['instructions'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-dark">
                    <?= $editRecipe ? 'Mentés' : 'Hozzáadás' ?>
                </button>
                <?php if ($editRecipe): ?>
                    <a href="index.php" class="btn">Mégse</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="panel">
            <div class="row-between" style="margin-bottom: 0.75rem;">
                <h2>Receptek (<?= count($recipes) ?>)</h2>
                <form method="GET" action="index.php">
                    <select name="category" onchange="this.form.submit()">
                        <option value="">Összes kategória</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?= $filterCat === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if (!$recipes): ?>
                <p class="sub">Nincs megjeleníthető recept.</p>
            <?php else: ?>
                <?php foreach ($recipes as $r): ?>
                    <article class="item-row">
                        <div class="row-between">
                            <h3><?= htmlspecialchars($r['title']) ?></h3>
                            <span class="tag"><?= htmlspecialchars($r['category']) ?></span>
                        </div>
                        <p class="sub"><?= (int)$r['prep_time'] ?> perc · <?= (int)$r['servings'] ?> adag</p>
                        <p><?= nl2br(htmlspecialchars($r['instructions'])) ?></p>
                        <div class="actions">
                            <a href="ingredients.php?recipe_id=<?= (int)$r['id'] ?>" class="btn btn-sm">Hozzávalók</a>
                            <a href="index.php?edit=<?= (int)$r['id'] ?>" class="btn btn-sm">Szerkeszt</a>
                            <a href="../backend/actions/recipe_action.php?delete=<?= (int)$r['id'] ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Törlöd a receptet?')">Töröl</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</main>
</body>
</html>