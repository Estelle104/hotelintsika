<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$commande = is_array($commande ?? null) ? $commande : [];
$lignes = is_array($lignes ?? null) ? $lignes : [];
$historique = is_array($historique ?? null) ? $historique : [];
$statuts = is_array($statuts ?? null) ? $statuts : [];
$activePage = 'commandes';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Commande #<?= (int) ($commande['id'] ?? 0) ?> - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <div class="appli">
        <?php require dirname(__DIR__) . '/_navigation.php'; ?>
        <main class="principal">
            <nav class="fil-ariane" aria-label="Fil d’Ariane">
                <a href="<?= $baseUrl ?>accueil/gestionnaire">Tableau de bord</a><span aria-hidden="true">›</span>
                <a href="<?= $baseUrl ?>gestionnaire/commandes">Commandes</a><span aria-hidden="true">›</span>
                <span>Commande #<?= (int) ($commande['id'] ?? 0) ?></span>
            </nav>
            <header>
                <div><p class="sur-titre">Traitement des commandes</p><h1>Commande #<?= (int) ($commande['id'] ?? 0) ?></h1></div>
                <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/commandes">Retour aux commandes</a>
            </header>
            <p data-feedback role="alert" hidden></p>
            <?php if (($message ?? '') !== ''): ?>
                <p class="note-maquette" role="alert"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <section class="deux">
                <article class="carte">
                    <h2>Informations client</h2>
                    <p><strong>Nom :</strong> <?= htmlspecialchars((string) ($commande['nom_client'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <p><strong>Date :</strong> <?= htmlspecialchars((string) ($commande['date_commande'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <p><strong>Réception :</strong> <?= htmlspecialchars((string) ($modeAffiche ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if ((string) ($commande['adresse_livraison'] ?? '') !== ''): ?>
                        <p><strong>Adresse :</strong> <?= htmlspecialchars((string) $commande['adresse_livraison'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <p><strong>Total :</strong> <?= number_format((int) ($commande['montant_total'] ?? 0), 0, ',', ' ') ?> Ar</p>
                </article>
                <article class="carte">
                    <h2>Statut : <?= htmlspecialchars((string) ($statutAffiche ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if (($statuts ?? []) === []): ?>
                        <p>Cette commande est terminée : aucun changement de statut n’est possible.</p>
                    <?php else: ?>
                    <form action="<?= $baseUrl ?>commandes/<?= (int) ($commande['id'] ?? 0) ?>/statut" method="post"
                        data-api-method="PUT"
                        data-api-url="<?= $baseUrl ?>commandes/<?= (int) ($commande['id'] ?? 0) ?>/statut">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <label for="statut">Nouveau statut</label>
                        <select id="statut" name="libelle" required>
                            <option value="" selected disabled>Choisir un statut</option>
                            <?php foreach ($statuts as $statut): ?>
                                <option value="<?= htmlspecialchars((string) $statut, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(str_replace('_', ' ', (string) $statut), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="erreur-champ" data-erreur-pour="libelle" hidden></p>
                        <button class="btn" type="submit">Mettre à jour le statut</button>
                    </form>
                    <?php endif; ?>
                    <form action="<?= $baseUrl ?>gestionnaire/commandes/supprimer/<?= (int) ($commande['id'] ?? 0) ?>" method="post"
                        data-confirm="Supprimer cette commande ? Elle disparaitra des listes (suppression logique). Impossible si un paiement est enregistré.">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <button class="btn danger" type="submit">Supprimer la commande</button>
                    </form>
                    <?php if (!empty($estAdministrateur)): ?>
                    <form action="<?= $baseUrl ?>gestionnaire/commandes/supprimer-definitivement/<?= (int) ($commande['id'] ?? 0) ?>" method="post"
                        data-confirm="Supprimer définitivement cette commande, ses lignes et son historique ? Cette action est irréversible.">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <button class="btn danger" type="submit">Suppression définitive</button>
                    </form>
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
            <section>
                <h2>Historique des statuts</h2>
                <?php if ($historique === []): ?>
                    <p class="carte">Aucun historique disponible.</p>
                <?php else: ?>
                    <ol class="historique-commande">
                        <?php foreach ($historique as $evenement): ?>
                            <li>
                                <?php if (($evenement['ancien_statut_affiche'] ?? null) !== null): ?>
                                    <?= htmlspecialchars((string) $evenement['ancien_statut_affiche'], ENT_QUOTES, 'UTF-8') ?> →
                                <?php endif; ?>
                                <strong><?= htmlspecialchars((string) $evenement['statut_affiche'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars((string) $evenement['daty'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (($evenement['modifie_par'] ?? '') !== ''): ?>
                                    <span>par <?= htmlspecialchars((string) $evenement['modifie_par'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
