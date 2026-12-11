<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$journal = is_array($journal ?? null) ? $journal : [];
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$action = htmlspecialchars((string) ($action ?? ''), ENT_QUOTES, 'UTF-8');
$utilisateur = htmlspecialchars((string) ($utilisateur ?? ''), ENT_QUOTES, 'UTF-8');
$date = htmlspecialchars((string) ($date ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Journal des actions - HOTELINTSIKA</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
<div class="appli">
    <?php require dirname(__DIR__) . '/gestionnaire/_navigation.php'; ?>
    <main class="principal">
        <header><div><p class="sur-titre">Administration</p><h1>Journal des actions</h1></div></header>
        <form class="carte filtres" method="get" action="<?= $baseUrl ?>admin/journal">
            <div><label for="action">Action</label><input id="action" name="action" value="<?= $action ?>"></div>
            <div><label for="utilisateur">ID utilisateur</label><input id="utilisateur" name="utilisateur" type="number" min="1" value="<?= $utilisateur ?>"></div>
            <div><label for="date">Date</label><input id="date" name="date" type="date" value="<?= $date ?>"></div>
            <button class="btn sec" type="submit">Filtrer</button>
        </form>
        <div class="carte tableau gestion-tableau">
            <table>
                <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Cible</th><th>Détails</th></tr></thead>
                <tbody>
                <?php if ($journal === []): ?><tr><td colspan="5">Aucune action enregistrée.</td></tr><?php endif; ?>
                <?php foreach ($journal as $ligne): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $ligne['cree_le'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($ligne['utilisateur'] ?? 'Système'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $ligne['action'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($ligne['cible_type'] ?? '') . ' #' . (string) ($ligne['cible_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($ligne['details'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination du journal">
                <?php for ($numero = 1; $numero <= $pages; $numero++): ?>
                    <a class="btn <?= $numero === $page ? '' : 'sec' ?> petit" href="<?= $baseUrl ?>admin/journal?page=<?= $numero ?>&action=<?= $action ?>&utilisateur=<?= $utilisateur ?>&date=<?= $date ?>"><?= $numero ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
