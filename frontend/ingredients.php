<?php
require_once __DIR__ . '/../backend/config/db.php';

$recipes = $pdo->query("SELECT id, title FROM recipes ORDER BY title ASC")->fetchAll();
$selectedId = isset($_GET['recipe_id']) ? (int)$_GET['recipe_id'] : ($recipes[0]['id'] ?? 0);

$ingredients = [];
if ($selectedId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY id ASC");
    $stmt->execute([$selectedId]);
    $ingredients = $stmt->fetchAll();
}

$shopping = $pdo->query("SELECT * FROM shopping_list ORDER BY is_bought ASC, id DESC")->fetchAll();
$notice = ($_GET['msg'] ?? '') === 'sent' ? 'Hozzávalók átküldve a bevásárlólistára.' : '';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly — Hozzávalók &amp; Lista</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">dishly</a>
        <nav class="nav">
            <a href="index.php">Receptek</a>
            <a href="ingredients.php" class="active">Hozzávalók &amp; Lista</a>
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
            <h2>Recept hozzávalói</h2>
            <form method="GET" action="ingredients.php" class="field">
                <label for="recipe_id">Recept</label>
                <select id="recipe_id" name="recipe_id" onchange="this.form.submit()">
                    <?php foreach ($recipes as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= $selectedId === (int)$r['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <?php if ($selectedId > 0): ?>
                <table>
                    <thead>
                        <tr><th>Tétel</th><th>Mennyiség</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ingredients as $ing): ?>
                            <tr>
                                <td><?= htmlspecialchars($ing['name']) ?></td>
                                <td><?= (float)$ing['amount'] . ' ' . htmlspecialchars($ing['unit']) ?></td>
                                <td>
                                    <a href="../backend/actions/ingredient_action.php?recipe_id=<?= $selectedId ?>&del_ing=<?= (int)$ing['id'] ?>"
                                       class="btn btn-sm btn-danger">×</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <form method="POST" action="../backend/actions/ingredient_action.php" style="margin-top: 0.75rem;">
                    <input type="hidden" name="recipe_id" value="<?= $selectedId ?>">
                    <button type="submit" name="send_to_list" class="btn btn-sm">Átküldés listára</button>
                </form>

                <form method="POST" action="../backend/actions/ingredient_action.php" style="margin-top: 1rem;">
                    <input type="hidden" name="recipe_id" value="<?= $selectedId ?>">
                    <div class="field">
                        <input type="text" name="name" placeholder="Új hozzávaló" required>
                    </div>
                    <div class="row-between" style="margin-bottom: 0.75rem;">
                        <input type="number" step="0.1" name="amount" value="1" required style="width: 48%;">
                        <input type="text" name="unit" value="db" required style="width: 48%;">
                    </div>
                    <button type="submit" name="add_ingredient" class="btn btn-dark btn-sm">Hozzáad</button>
                </form>
            <?php else: ?>
                <p class="sub">Nincs még recept.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <h2>Bevásárlólista</h2>
            <form method="POST" action="../backend/actions/shopping_action.php" class="row-between" style="margin-bottom: 1rem;">
                <input type="hidden" name="recipe_id" value="<?= $selectedId ?>">
                <input type="text" name="item_name" placeholder="Tétel neve" required style="flex: 2; min-width: 140px;">
                <input type="number" step="0.1" name="s_amount" value="1" required style="width: 75px;">
                <input type="text" name="s_unit" value="db" required style="width: 70px;">
                <button type="submit" name="add_shopping" class="btn btn-dark btn-sm">Felvesz</button>
            </form>

            <table>
                <thead>
                    <tr><th>Tétel</th><th>Mennyiség</th><th>Művelet</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($shopping as $item): ?>
                        <tr>
                            <td class="<?= $item['is_bought'] ? 'done' : '' ?>"><?= htmlspecialchars($item['item_name']) ?></td>
                            <td class="<?= $item['is_bought'] ? 'done' : '' ?>"><?= (float)$item['amount'] . ' ' . htmlspecialchars($item['unit']) ?></td>
                            <td>
                                <a href="../backend/actions/shopping_action.php?recipe_id=<?= $selectedId ?>&toggle=<?= (int)$item['id'] ?>"
                                   class="btn btn-sm"><?= $item['is_bought'] ? 'Vissza' : 'Kész' ?></a>
                                <a href="../backend/actions/shopping_action.php?recipe_id=<?= $selectedId ?>&delete=<?= (int)$item['id'] ?>"
                                   class="btn btn-sm btn-danger">Töröl</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</main>
</body>
</html>