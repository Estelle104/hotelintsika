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
    <title>Commandes - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
    <div class="appli">
        <?php require dirname(__DIR__) . '/_navigation.php'; ?>
        <main class="principal">
            <header><div><p class="sur-titre">Service</p><h1>Commandes</h1></div></header>
            <?php if ($commandes === []): ?>
                <p class="carte">Aucune commande à traiter pour le moment.</p>
            <?php else: ?>
                <section class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">N°</th>
                                <th scope="col">Client</th>
                                <th scope="col">Date</th>
                                <th scope="col">Réception</th>
                                <th scope="col">Total</th>
                                <th scope="col">Statut</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $commande): ?>
                                <tr>
                                    <td>#<?= (int) $commande['id'] ?></td>
                                    <td><?= htmlspecialchars((string) $commande['nom_client'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $commande['mode_affiche'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((int) $commande['montant_total'], 0, ',', ' ') ?> Ar</td>
                                    <td><span class="badge att"><?= htmlspecialchars((string) $commande['statut_affiche'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/commandes/<?= (int) $commande['id'] ?>">Traiter</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
