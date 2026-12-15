<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$commande = is_array($commande ?? null) ? $commande : [];
$lignes = is_array($lignes ?? null) ? $lignes : [];
$historique = is_array($historique ?? null) ? $historique : [];
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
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
        <p data-feedback role="alert" hidden></p>
        <p><a class="btn sec" href="<?= $baseUrl ?>client/commandes">Retour à mes commandes</a></p>
        <form action="<?= $baseUrl ?>commandes/<?= (int) ($commande['id'] ?? 0) ?>" method="post"
            data-confirm="Supprimer cette commande ? Elle disparaitra de vos listes. Impossible si un paiement est enregistré."
            data-api-method="DELETE"
            data-api-url="<?= $baseUrl ?>commandes/<?= (int) ($commande['id'] ?? 0) ?>"
            data-success-url="<?= $baseUrl ?>client/commandes">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <button class="btn danger" type="submit">Supprimer la commande</button>
        </form>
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
        <section class="carte">
            <h2>Paiement</h2>
            <p>Montant à payer : <?= number_format((int) ($commande['montant_total'] ?? 0), 0, ',', ' ') ?> Ar.
            Le paiement doit correspondre exactement à ce montant ; un seul paiement actif est accepté par commande.</p>
            <form action="<?= $baseUrl ?>paiements" method="post" data-api-method="POST" data-api-url="<?= $baseUrl ?>paiements">
                <input type="hidden" name="id_commande" value="<?= (int) ($commande['id'] ?? 0) ?>">
                <input type="hidden" name="montant" value="<?= (int) ($commande['montant_total'] ?? 0) ?>">
                <label for="id_caisse">Payer via la caisse (optionnel)</label>
                <select id="id_caisse" name="id_caisse">
                    <option value="">Aucune</option>
                    <?php foreach ((is_array($caisses ?? null) ? $caisses : []) as $caisse): ?>
                        <option value="<?= (int) $caisse['id'] ?>"><?= htmlspecialchars((string) $caisse['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn" type="submit">Payer maintenant</button>
            </form>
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
