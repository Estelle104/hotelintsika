<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$nomGestionnaire = htmlspecialchars((string) ($nomGestionnaire ?? ''), ENT_QUOTES, 'UTF-8');
$commandes = is_array($commandes ?? null) ? $commandes : [];
$plats = is_array($plats ?? null) ? $plats : [];
$commandesAujourdhui = (int) ($commandesAujourdhui ?? 0);
$ventesAujourdhui = (int) ($ventesAujourdhui ?? 0);
$nombrePlatsDisponibles = (int) ($nombrePlatsDisponibles ?? 0);
$chiffreAffairesPeriode = (int) ($chiffreAffairesPeriode ?? 0);
$commandesEnAttente = (int) ($commandesEnAttente ?? 0);
$periode = (string) ($periode ?? 'jour');
$evolution = is_array($evolution ?? null) ? $evolution : [];
$maximumEvolution = 0;
$stockBas = is_array($stockBas ?? null) ? $stockBas : [];
$commandesEnRetard = is_array($commandesEnRetard ?? null) ? $commandesEnRetard : [];
foreach ($evolution as $point) {
    $maximumEvolution = max($maximumEvolution, (int) $point['chiffre_affaires']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Tableau de bord - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <div class="appli">
        <?php $activePage = 'dashboard'; require __DIR__ . '/gestionnaire/_navigation.php'; ?>
        <main class="principal">
            <header>
                <div>
                    <p class="sur-titre">Espace gestionnaire</p>
                    <h1>Bonjour<?= $nomGestionnaire !== '' ? ', ' . $nomGestionnaire : '' ?></h1>
                </div>
                <a class="btn" href="<?= $baseUrl ?>gestionnaire/plats/nouveau">Ajouter un plat</a>
            </header>
            <p data-feedback role="alert" hidden></p>

            <form class="carte filtres tableau-periode" action="<?= $baseUrl ?>accueil/gestionnaire" method="get">
                <div>
                    <label for="periode">Période du tableau de bord</label>
                    <select id="periode" name="periode">
                        <option value="jour"<?= $periode === 'jour' ? ' selected' : '' ?>>Aujourd’hui</option>
                        <option value="7jours"<?= $periode === '7jours' ? ' selected' : '' ?>>7 derniers jours</option>
                        <option value="mois"<?= $periode === 'mois' ? ' selected' : '' ?>>Mois en cours</option>
                    </select>
                </div>
                <button class="btn sec" type="submit">Afficher</button>
            </form>

            <section class="kpis" aria-label="Activité du jour">
                <article class="carte kpi">
                    <strong><?= $commandesAujourdhui ?></strong>
                    <span>Commandes aujourd’hui</span>
                </article>
                <article class="carte kpi">
                    <strong><?= number_format($ventesAujourdhui, 0, ',', ' ') ?> Ar</strong>
                    <span>Montant commandé aujourd’hui</span>
                </article>
                <article class="carte kpi">
                    <strong><?= $commandesEnAttente ?></strong>
                    <span>Commandes en attente</span>
                </article>
                <article class="carte kpi">
                    <strong><?= number_format($chiffreAffairesPeriode, 0, ',', ' ') ?> Ar</strong>
                    <span>Chiffre d’affaires sur la période</span>
                </article>
                <article class="carte kpi">
                    <strong><?= $nombrePlatsDisponibles ?></strong>
                    <span>Plats disponibles</span>
                </article>
            </section>

            <?php if ($stockBas !== [] || $commandesEnRetard !== []): ?>
                <section class="carte" aria-labelledby="alertes-title">
                    <h2 id="alertes-title">⚠ Alertes</h2>
                    <?php if ($stockBas !== []): ?><p>⚠ Stock faible : <?= count($stockBas) ?> plat(s) concerné(s). <a href="<?= $baseUrl ?>gestionnaire/plats?stock_bas=1">Voir les plats en stock bas</a></p><?php endif; ?>
                    <?php if ($commandesEnRetard !== []): ?><p>⚠ Commandes en retard : <?= count($commandesEnRetard) ?>. <a href="<?= $baseUrl ?>gestionnaire/commandes?statut=EN_ATTENTE">Voir les commandes en attente</a></p><?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="carte graphique-evolution" aria-labelledby="titre-evolution">
                <div class="entete-section">
                    <div>
                        <h2 id="titre-evolution">Évolution du chiffre d’affaires</h2>
                        <p class="texte-secondaire">Graphique en barres adapté aux montants quotidiens.</p>
                    </div>
                </div>
                <?php if ($evolution === []): ?>
                    <p>Aucune donnée sur cette période.</p>
                <?php else: ?>
                    <div class="barres" role="img" aria-label="Évolution du chiffre d’affaires sur la période">
                        <?php foreach ($evolution as $point): ?>
                            <?php
                            $montant = (int) $point['chiffre_affaires'];
                            $hauteur = $maximumEvolution > 0 ? max(4, (int) round(($montant / $maximumEvolution) * 100)) : 4;
                            ?>
                            <div class="barre-colonne" title="<?= number_format($montant, 0, ',', ' ') ?> Ar">
                                <span class="barre-valeur"><?= number_format($montant, 0, ',', ' ') ?> Ar</span>
                                <span class="barre" style="height: <?= $hauteur ?>%"></span>
                                <span class="barre-date"><?= htmlspecialchars((string) $point['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section id="commandes">
                <header class="entete-section">
                    <h2>Commandes à traiter</h2>
                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/commandes">Voir toutes les commandes</a>
                </header>
                <?php if ($commandes === []): ?>
                    <p class="carte">Aucune commande en attente de traitement.</p>
                <?php else: ?>
                    <div class="carte tableau">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">N°</th>
                                    <th scope="col">Client</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Montant</th>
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
                                        <td><?= number_format((int) $commande['montant_total'], 0, ',', ' ') ?> Ar</td>
                                        <td><span class="badge att"><?= htmlspecialchars((string) $commande['statut_affiche'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/commandes/<?= (int) $commande['id'] ?>">Traiter</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section id="disponibilites">
                <header class="entete-section">
                    <h2>Disponibilité des plats</h2>
                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/plats">Gérer les plats et les prix</a>
                </header>
                <?php if ($plats === []): ?>
                    <p class="carte">Aucun plat n’est encore enregistré. Créez un plat pour le faire apparaître ici.</p>
                <?php else: ?>
                    <div class="carte tableau">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Plat</th>
                                    <th scope="col">Disponibilité actuelle</th>
                                    <th scope="col">Modifier</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($plats as $plat): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $plat['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="badge <?= (int) $plat['disponible'] === 1 ? 'ok' : 'ko' ?>">
                                                <?= (int) $plat['disponible'] === 1 ? 'Disponible' : 'Indisponible' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form action="<?= $baseUrl ?>plats/<?= (int) $plat['id'] ?>/disponibilite" method="post"
                                                data-api-method="PUT"
                                                data-api-url="<?= $baseUrl ?>plats/<?= (int) $plat['id'] ?>/disponibilite">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <label class="sr-only" for="disponible-<?= (int) $plat['id'] ?>">
                                                    Disponibilité de <?= htmlspecialchars((string) $plat['nom'], ENT_QUOTES, 'UTF-8') ?>
                                                </label>
                                                <select id="disponible-<?= (int) $plat['id'] ?>" name="disponible" required>
                                                    <option value="1"<?= (int) $plat['disponible'] === 1 ? ' selected' : '' ?>>Disponible</option>
                                                    <option value="0"<?= (int) $plat['disponible'] !== 1 ? ' selected' : '' ?>>Indisponible</option>
                                                </select>
                                                <p class="erreur-champ" data-erreur-pour="disponible" hidden></p>
                                                <button class="btn sec petit" type="submit">Enregistrer</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
