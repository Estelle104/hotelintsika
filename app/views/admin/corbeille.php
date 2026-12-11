<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8');
$elements = is_array($elements ?? null) ? $elements : [];
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Corbeille - HOTELINTSIKA</title><link rel="stylesheet" href="<?= $baseUrl ?>style.css"></head>
<body><div class="appli"><?php require dirname(__DIR__) . '/gestionnaire/_navigation.php'; ?><main class="principal"><header><div><p class="sur-titre">Administration</p><h1>Corbeille</h1></div></header><div class="carte tableau"><table><thead><tr><th>Type</th><th>Élément</th><th>Supprimé le</th><th>Action</th></tr></thead><tbody>
<?php if ($elements === []): ?><tr><td colspan="4">La corbeille est vide.</td></tr><?php endif; ?>
<?php foreach ($elements as $element): ?><tr><td><?= htmlspecialchars((string) $element['table'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) $element['nom'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) $element['date'], ENT_QUOTES, 'UTF-8') ?></td><td><form method="post" action="<?= $baseUrl ?>admin/corbeille/restaurer"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="table" value="<?= htmlspecialchars((string) $element['table'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="id" value="<?= (int) $element['id'] ?>"><button class="btn sec petit" type="submit">Restaurer</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></main></div></body></html>
