<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$commandes = is_array($commandes ?? null) ? $commandes : [];
$activePage = 'commandes';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mes commandes - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/_navigation.php'; ?>
    <main class="wrap">
        <nav class="fil-ariane" aria-label="Fil d’Ariane">
            <a href="<?= $baseUrl ?>accueil/client">Accueil</a><span aria-hidden="true">›</span><span>Mes commandes</span>
        </nav>
        <div class="hero">
            <h1>Mes commandes</h1>
            <p>Retrouvez le statut et le détail de vos commandes précédentes.</p>
        </div>
        <?php if ($commandes === []): ?>
            <section class="carte">
                <h2>Pas encore de commande</h2>
                <p>Votre historique apparaîtra ici après votre première commande.</p>
                <a class="btn" href="<?= $baseUrl ?>client/menu">Découvrir le menu</a>
            </section>
        <?php else: ?>
            <section class="carte tableau">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Commande</th>
                            <th scope="col">Date</th>
                            <th scope="col">Réception</th>
                            <th scope="col">Total</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $commande): ?>
                            <tr>
                                <td>#<?= (int) $commande['id'] ?></td>
                                <td><?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $commande['mode_affiche'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= number_format((int) $commande['montant_total'], 0, ',', ' ') ?> Ar</td>
                                <td><span class="badge att"><?= htmlspecialchars((string) $commande['statut_affiche'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><a class="btn sec petit" href="<?= $baseUrl ?>client/commandes/<?= (int) $commande['id'] ?>">Voir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
