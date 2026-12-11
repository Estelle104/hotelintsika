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
            <nav class="fil-ariane" aria-label="Fil d’Ariane">
                <a href="<?= $baseUrl ?>accueil/gestionnaire">Tableau de bord</a><span aria-hidden="true">›</span><span>Commandes</span>
            </nav>
            <header><div><p class="sur-titre">Service</p><h1>Commandes</h1></div></header>
            <?php if (($message ?? '') !== ''): ?>
                <p class="note-maquette" role="status"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php $filtres = is_array($filtres ?? null) ? $filtres : []; ?>
            <form class="carte filtres" action="<?= $baseUrl ?>gestionnaire/commandes" method="get">
                <div>
                    <label for="filtre-statut">Statut</label>
                    <select id="filtre-statut" name="statut">
                        <option value="">Tous</option>
                        <?php foreach (($filtres['statuts'] ?? []) as $statutOption): ?>
                            <option value="<?= htmlspecialchars((string) $statutOption, ENT_QUOTES, 'UTF-8') ?>"<?= ($filtres['statut'] ?? '') === $statutOption ? ' selected' : '' ?>><?= htmlspecialchars(str_replace('_', ' ', (string) $statutOption), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="filtre-du">Du</label>
                    <input id="filtre-du" name="du" type="date" value="<?= htmlspecialchars((string) ($filtres['du'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label for="filtre-au">Au</label>
                    <input id="filtre-au" name="au" type="date" value="<?= htmlspecialchars((string) ($filtres['au'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label for="filtre-q">Client</label>
                    <input id="filtre-q" name="q" type="search" value="<?= htmlspecialchars((string) ($filtres['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button class="btn sec" type="submit">Filtrer</button>
            </form>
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
