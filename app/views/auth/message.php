<?php
/** @var string $titre */
/** @var string $texte */
/** @var string|null $baseUrl */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($titre ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> - HOTELINTSIKA</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="<?= htmlspecialchars((string) ($baseUrl ?? '/'), ENT_QUOTES, 'UTF-8') ?>styleAuth.css">
</head>
<body>
    <main class="auth">
        <div class="carte">
            <a class="logo" href="<?= htmlspecialchars((string) ($baseUrl ?? '/'), ENT_QUOTES, 'UTF-8') ?>login">HOTELINTSIKA</a>
            <h1><?= htmlspecialchars($titre ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
            <p class="aide"><?= htmlspecialchars($texte ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p class="pied"><a href="<?= htmlspecialchars((string) ($baseUrl ?? '/'), ENT_QUOTES, 'UTF-8') ?>login">Aller à la connexion</a></p>
        </div>
    </main>
</body>
</html>
