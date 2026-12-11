<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$commande = is_array($commande ?? null) ? $commande : [];
$lignes = is_array($lignes ?? null) ? $lignes : [];
$historique = is_array($historique ?? null) ? $historique : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Commande #<?= (int) ($commande['id'] ?? 0) ?> - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/_navigation.php'; ?>
    <main class="wrap">
        <nav class="fil-ariane" aria-label="Fil d’Ariane">
            <a href="<?= $baseUrl ?>accueil/client">Accueil</a><span aria-hidden="true">›</span>
            <a href="<?= $baseUrl ?>client/commandes">Mes commandes</a><span aria-hidden="true">›</span>
            <span>Commande #<?= (int) ($commande['id'] ?? 0) ?></span>
        </nav>
        <div class="hero">
            <h1>Commande #<?= (int) ($commande['id'] ?? 0) ?></h1>
            <p>Statut : <span class="badge att"><?= htmlspecialchars((string) ($statutAffiche ?? ''), ENT_QUOTES, 'UTF-8') ?></span></p>
        </div>
        <p><a class="btn sec" href="<?= $baseUrl ?>client/commandes">Retour à mes commandes</a></p>
        <section class="deux">
            <article class="carte">
                <h2>Informations</h2>
                <p><strong>Date :</strong> <?= htmlspecialchars((string) ($commande['date_commande'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Réception :</strong> <?= htmlspecialchars((string) ($modeAffiche ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <?php if ((string) ($commande['adresse_livraison'] ?? '') !== ''): ?>
                    <p><strong>Adresse :</strong> <?= htmlspecialchars((string) $commande['adresse_livraison'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <p><strong>Total :</strong> <?= number_format((int) ($commande['montant_total'] ?? 0), 0, ',', ' ') ?> Ar</p>
            </article>
            <article class="carte">
                <h2>Suivi</h2>
                <?php if ($historique === []): ?>
                    <p>Aucun changement de statut enregistré.</p>
                <?php else: ?>
                    <ol class="historique-commande">
                        <?php foreach ($historique as $evenement): ?>
                            <li>
                                <?php if (($evenement['ancien_statut_affiche'] ?? null) !== null): ?>
                                    <?= htmlspecialchars((string) $evenement['ancien_statut_affiche'], ENT_QUOTES, 'UTF-8') ?> →
                                <?php endif; ?>
                                <strong><?= htmlspecialchars((string) $evenement['statut_affiche'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars((string) $evenement['daty'], ENT_QUOTES, 'UTF-8') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </article>
        </section>
        <section>
            <h2>Articles commandés</h2>
            <div class="carte tableau">
                <table>
                    <thead><tr><th scope="col">Plat</th><th scope="col">Prix unitaire</th><th scope="col">Quantité</th><th scope="col">Sous-total</th></tr></thead>
                    <tbody>
                        <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $ligne['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= number_format((int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                                <td><?= (int) $ligne['quantite'] ?></td>
                                <td><?= number_format((int) $ligne['sous_total'], 0, ',', ' ') ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
