<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$plats = is_array($plats ?? null) ? $plats : [];
$activePage = 'menu';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Menu - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <?php require __DIR__ . '/_navigation.php'; ?>
    <main class="wrap">
        <nav class="fil-ariane" aria-label="Fil d’Ariane">
            <a href="<?= $baseUrl ?>accueil/client">Accueil</a><span aria-hidden="true">›</span><span>Menu</span>
        </nav>
        <div class="hero">
            <h1>Le menu</h1>
            <p>Choisissez vos plats et ajoutez-les à votre panier.</p>
        </div>
        <p data-feedback role="alert" hidden></p>
        <?php if ($plats === []): ?>
            <p class="carte">Aucun plat n’est disponible pour le moment.</p>
        <?php else: ?>
            <section class="grille" aria-label="Plats disponibles">
                <?php foreach ($plats as $plat): ?>
                    <article class="plat">
                        <?php
                        $photoUrl = (string) ($plat['photo_url'] ?? '');
                        $photoIsLocal = strpos($photoUrl, '/uploads/plats/') === 0;
                        ?>
                        <?php if ($photoIsLocal): ?>
                            <img class="vignette-image" src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                        <?php else: ?>
                            <div class="vignette" aria-hidden="true"><?= htmlspecialchars(substr((string) $plat['nom'], 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <div class="corps">
                            <span class="texte-secondaire"><?= htmlspecialchars((string) $plat['categorie'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h2><?= htmlspecialchars((string) $plat['nom'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <?php if ((string) ($plat['descriptions'] ?? '') !== ''): ?>
                                <p><?= htmlspecialchars((string) $plat['descriptions'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <span class="prix"><?= number_format((int) $plat['prix'], 0, ',', ' ') ?> Ar</span>
                            <form action="<?= $baseUrl ?>panier/lignes" method="post"
                                data-api-method="POST"
                                data-api-url="<?= $baseUrl ?>panier/lignes"
                                data-success-message="Plat ajouté au panier. Vous pouvez continuer à parcourir le menu.">
                                <input type="hidden" name="id_plat" value="<?= (int) $plat['id'] ?>">
                                <input type="hidden" name="quantite" value="1">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <button class="btn petit" type="submit">Ajouter au panier</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
