<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$nomClient = htmlspecialchars((string) ($nomClient ?? ''), ENT_QUOTES, 'UTF-8');
$plats = is_array($plats ?? null) ? $plats : [];
$commandesRecentes = is_array($commandesRecentes ?? null) ? $commandesRecentes : [];
$panierResume = is_array($panierResume ?? null) ? $panierResume : ['nombre_articles' => 0, 'montant_total' => 0];
$commandeEnCours = is_array($commandeEnCours ?? null) ? $commandeEnCours : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Mon espace - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <?php $activePage = 'dashboard'; require __DIR__ . '/client/_navigation.php'; ?>
    <main class="wrap">
        <div class="hero">
            <h1>Bonjour, <?= $nomClient ?></h1>
            <p>Consultez le menu, suivez vos commandes et retrouvez votre panier.</p>
        </div>
        <p data-feedback role="alert" hidden></p>

        <section class="deux" aria-label="Résumé du compte">
            <article class="carte">
                <h2>Mon panier</h2>
                <p><?= (int) $panierResume['nombre_articles'] ?> article(s) ·
                    <?= number_format((int) $panierResume['montant_total'], 0, ',', ' ') ?> Ar</p>
                <a class="btn sec" href="<?= $baseUrl ?>client/panier">Voir mon panier</a>
            </article>
            <article class="carte">
                <h2>Commande en cours</h2>
                <?php if ($commandeEnCours === null): ?>
                    <p>Vous n’avez aucune commande en cours.</p>
                <?php else: ?>
                    <p>
                        Commande #<?= (int) $commandeEnCours['id'] ?> ·
                        <?= htmlspecialchars((string) $commandeEnCours['statut_affiche'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <p><?= number_format((int) $commandeEnCours['montant_total'], 0, ',', ' ') ?> Ar</p>
                    <a href="<?= $baseUrl ?>client/commandes/<?= (int) $commandeEnCours['id'] ?>">Suivre la commande</a>
                <?php endif; ?>
            </article>
        </section>

        <section>
            <header class="entete-section">
                <h2>Menu disponible</h2>
                <a class="btn sec petit" href="<?= $baseUrl ?>client/menu">Voir tout le menu</a>
            </header>
            <?php if ($plats === []): ?>
                <p class="carte">Aucun plat n’est disponible pour le moment.</p>
            <?php else: ?>
                <div class="grille">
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
                                <h3><?= htmlspecialchars((string) $plat['nom'], ENT_QUOTES, 'UTF-8') ?></h3>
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
                </div>
            <?php endif; ?>
        </section>

        <section>
            <h2>Commandes récentes</h2>
            <?php if ($commandesRecentes === []): ?>
                <div class="carte">
                    <p>Votre historique de commandes est vide.</p>
                    <a href="<?= $baseUrl ?>client/menu">Découvrir le menu</a>
                </div>
            <?php else: ?>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr><th scope="col">Commande</th><th scope="col">Date</th><th scope="col">Total</th><th scope="col">Statut</th><th scope="col">Détail</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandesRecentes as $commande): ?>
                                <tr>
                                    <td>#<?= (int) $commande['id'] ?></td>
                                    <td><?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((int) $commande['montant_total'], 0, ',', ' ') ?> Ar</td>
                                    <td><span class="badge att"><?= htmlspecialchars((string) $commande['statut_affiche'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><a href="<?= $baseUrl ?>client/commandes/<?= (int) $commande['id'] ?>">Voir</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
