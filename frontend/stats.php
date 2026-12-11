<?php
require_once __DIR__ . '/../backend/config/db.php';

$totalRecipes = (int)$pdo->query("SELECT COUNT(*) FROM recipes")->fetchColumn();
$avgTime = round((float)$pdo->query("SELECT AVG(prep_time) FROM recipes")->fetchColumn(), 1);
$toBuyCount = (int)$pdo->query("SELECT COUNT(*) FROM shopping_list WHERE is_bought = 0")->fetchColumn();

$byCategory = $pdo->query("
    SELECT category, COUNT(*) AS cnt, ROUND(AVG(prep_time), 0) AS avg_t
    FROM recipes
    GROUP BY category
    ORDER BY cnt DESC
")->fetchAll();

$maxTime = isset($_GET['max_time']) ? max(1, (int)$_GET['max_time']) : 40;
$stmt = $pdo->prepare("SELECT * FROM recipes WHERE prep_time <= ? ORDER BY RAND() LIMIT 1");
$stmt->execute([$maxTime]);
$pick = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishly — Statisztika</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">dishly</a>
        <nav class="nav">
            <a href="index.php">Receptek</a>
            <a href="ingredients.php">Hozzávalók &amp; Lista</a>
            <a href="stats.php" class="active">Statisztika</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <div class="stats-3">
        <div class="panel">
            <div class="kpi-val"><?= $totalRecipes ?></div>
            <div class="sub">Recept</div>
        </div>
        <div class="panel">
            <div class="kpi-val"><?= $avgTime ?> p</div>
            <div class="sub">Átlagos idő</div>
        </div>
        <div class="panel">
            <div class="kpi-val"><?= $toBuyCount ?></div>
            <div class="sub">Hátralévő tétel</div>
        </div>
    </div>

    <div class="layout-2">
        <section class="panel">
            <h2>Kategóriák</h2>
            <table>
                <thead>
                    <tr><th>Kategória</th><th>Db</th><th>Átlag</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($byCategory as $row): ?>
                        <tr>
                            <td><span class="tag"><?= htmlspecialchars($row['category']) ?></span></td>
                            <td><?= (int)$row['cnt'] ?></td>
                            <td><?= (int)$row['avg_t'] ?> p</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="panel">
            <h2>Mit főzzek ma?</h2>
            <form method="GET" action="stats.php" class="row-between" style="margin-bottom: 1rem;">
                <input type="number" name="max_time" min="1" max="600" value="<?= $maxTime ?>" style="width: 110px;">
                <button type="submit" class="btn btn-dark btn-sm">Ajánlás</button>
            </form>

            <?php if ($pick): ?>
                <div class="item-row" style="border-bottom: none; padding-top: 0;">
                    <div class="row-between">
                        <h3><?= htmlspecialchars($pick['title']) ?></h3>
                        <span class="tag"><?= htmlspecialchars($pick['category']) ?></span>
                    </div>
                    <p class="sub"><?= (int)$pick['prep_time'] ?> perc · <?= (int)$pick['servings'] ?> adag</p>
                    <p><?= nl2br(htmlspecialchars($pick['instructions'])) ?></p>
                </div>
            <?php else: ?>
                <p class="sub">Nincs recept <?= $maxTime ?> percen belül.</p>
            <?php endif; ?>
        </section>
    </div>
</main>
</body>
</html>