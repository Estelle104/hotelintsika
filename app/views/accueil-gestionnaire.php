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
                    <strong><?= count($commandes) ?></strong>
                    <span>Commandes à traiter</span>
                </article>
                <article class="carte kpi">
                    <strong><?= $nombrePlatsDisponibles ?></strong>
                    <span>Plats disponibles</span>
                </article>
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
