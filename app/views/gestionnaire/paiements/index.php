<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$paiements = is_array($paiements ?? null) ? $paiements : [];
$commandesImpayees = is_array($commandesImpayees ?? null) ? $commandesImpayees : [];
$caisses = is_array($caisses ?? null) ? $caisses : [];
$filtres = is_array($filtres ?? null) ? $filtres : [];
$activePage = 'paiements';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Paiements - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <div class="appli">
        <?php require dirname(__DIR__) . '/_navigation.php'; ?>
        <main class="principal">
            <header>
                <div><p class="sur-titre">Finances</p><h1>Paiements</h1></div>
            </header>
            <p data-feedback role="alert" hidden></p>

            <section class="carte formulaire-gestion">
                <h2>Enregistrer un paiement</h2>
                <?php if ($commandesImpayees === []): ?>
                    <p>Toutes les commandes ont déjà un paiement actif.</p>
                <?php else: ?>
                <form action="<?= $baseUrl ?>paiements" method="post" data-api-method="POST" data-api-url="<?= $baseUrl ?>paiements">
                    <div class="champs-formulaire">
                        <div>
                            <label for="id_commande">Commande</label>
                            <select id="id_commande" name="id_commande" required>
                                <option value="" selected disabled>Choisir une commande impayée</option>
                                <?php foreach ($commandesImpayees as $commande): ?>
                                    <option value="<?= (int) $commande['id'] ?>">
                                        #<?= (int) $commande['id'] ?> — <?= htmlspecialchars((string) $commande['nom_client'], ENT_QUOTES, 'UTF-8') ?>
                                        — <?= number_format((int) $commande['montant_total'], 0, ',', ' ') ?> Ar
                                        (<?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="montant">Montant (Ar) — doit égaler le total de la commande</label>
                            <input id="montant" name="montant" type="number" min="1" step="1" required>
                        </div>
                        <div>
                            <label for="id_caisse">Caisse (optionnel)</label>
                            <select id="id_caisse" name="id_caisse">
                                <option value="">Aucune (pas de mouvement de caisse)</option>
                                <?php foreach ($caisses as $caisse): ?>
                                    <option value="<?= (int) $caisse['id'] ?>"><?= htmlspecialchars((string) $caisse['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="boutons-formulaire">
                        <button class="btn" type="submit">Enregistrer le paiement</button>
                    </div>
                </form>
                <?php endif; ?>
            </section>

            <form class="carte filtres" action="<?= $baseUrl ?>gestionnaire/paiements" method="get">
                <div>
                    <label for="filtre-statut">Statut</label>
                    <input id="filtre-statut" name="statut" type="text" placeholder="Ex. CONFIRMEE" value="<?= htmlspecialchars((string) ($filtres['statut'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label for="filtre-du">Du</label>
                    <input id="filtre-du" name="du" type="date" value="<?= htmlspecialchars((string) ($filtres['du'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label for="filtre-au">Au</label>
                    <input id="filtre-au" name="au" type="date" value="<?= htmlspecialchars((string) ($filtres['au'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button class="btn sec" type="submit">Filtrer</button>
            </form>

            <section>
                <h2>Historique des paiements</h2>
                <div class="carte tableau">
                    <table>
                        <thead><tr><th scope="col">N°</th><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Date</th><th scope="col">Montant</th><th scope="col">Payé par</th><th scope="col">Statut</th></tr></thead>
                        <tbody>
                            <?php if ($paiements === []): ?>
                                <tr><td colspan="7">Aucun paiement enregistré.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($paiements as $paiement): ?>
                                <tr>
                                    <td>#<?= (int) $paiement['id'] ?></td>
                                    <td><a href="<?= $baseUrl ?>gestionnaire/commandes/<?= (int) $paiement['id_commande'] ?>">#<?= (int) $paiement['id_commande'] ?></a></td>
                                    <td><?= htmlspecialchars((string) ($paiement['nom_client'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($paiement['cree_le'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((int) $paiement['montant'], 0, ',', ' ') ?> Ar</td>
                                    <td><?= htmlspecialchars((string) ($paiement['paye_par'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($paiement['statut'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
