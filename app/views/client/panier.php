<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$lignes = is_array($lignes ?? null) ? $lignes : [];
$montantTotal = (int) ($montantTotal ?? 0);
$activePage = 'panier';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <title>Mon panier - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</head>
<body>
    <?php require __DIR__ . '/_navigation.php'; ?>
    <main class="wrap">
        <nav class="fil-ariane" aria-label="Fil d’Ariane">
            <a href="<?= $baseUrl ?>accueil/client">Accueil</a><span aria-hidden="true">›</span><span>Mon panier</span>
        </nav>
        <div class="hero">
            <h1>Mon panier</h1>
            <p>Vérifiez les quantités avant de confirmer votre commande.</p>
        </div>
        <p data-feedback role="alert" hidden></p>
        <?php if (($status ?? '') === 'added'): ?>
            <p class="note-maquette" role="status">Le plat a été ajouté à votre panier.</p>
        <?php endif; ?>

        <?php if ($lignes === []): ?>
            <section class="carte">
                <h2>Votre panier est vide</h2>
                <p>Parcourez le menu pour choisir vos plats.</p>
                <a class="btn" href="<?= $baseUrl ?>client/menu">Voir le menu</a>
            </section>
        <?php else: ?>
            <section>
                <div class="carte tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Plat</th>
                                <th scope="col">Prix unitaire</th>
                                <th scope="col">Quantité</th>
                                <th scope="col">Sous-total</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lignes as $ligne): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars((string) $ligne['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ((int) $ligne['disponible'] !== 1): ?>
                                            <span class="badge ko">Indisponible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format((int) $ligne['prix'], 0, ',', ' ') ?> Ar</td>
                                    <td>
                                        <form action="<?= $baseUrl ?>panier/lignes/<?= (int) $ligne['id_plat'] ?>" method="post"
                                            data-api-method="POST"
                                            data-api-url="<?= $baseUrl ?>panier/lignes/<?= (int) $ligne['id_plat'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <label class="sr-only" for="quantite-<?= (int) $ligne['id_plat'] ?>">Quantité de <?= htmlspecialchars((string) $ligne['nom'], ENT_QUOTES, 'UTF-8') ?></label>
                                            <input id="quantite-<?= (int) $ligne['id_plat'] ?>" class="quantite-panier" name="quantite" type="number" min="1" max="1000" value="<?= (int) $ligne['quantite'] ?>" required>
                                            <p class="erreur-champ" data-erreur-pour="quantite" hidden></p>
                                            <button class="btn sec petit" type="submit">Mettre à jour</button>
                                        </form>
                                    </td>
                                    <td><?= number_format((int) $ligne['sous_total'], 0, ',', ' ') ?> Ar</td>
                                    <td>
                                        <form action="<?= $baseUrl ?>panier/lignes/<?= (int) $ligne['id_plat'] ?>" method="post"
                                            data-api-method="DELETE"
                                            data-api-url="<?= $baseUrl ?>panier/lignes/<?= (int) $ligne['id_plat'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <button class="btn danger petit" type="submit">Retirer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="carte resume-panier">
                    <h2>Total : <?= number_format((int) $montantTotal, 0, ',', ' ') ?> Ar</h2>
                    <form action="<?= $baseUrl ?>commandes" method="post"
                        data-api-method="POST"
                        data-api-url="<?= $baseUrl ?>commandes"
                        data-success-prefix="<?= $baseUrl ?>client/commandes/">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <label for="mode-livraison">Mode de réception</label>
                        <select id="mode-livraison" name="mode_livraison" required>
                            <option value="">Choisir un mode</option>
                            <option value="SUR_PLACE">Sur place</option>
                            <option value="A_EMPORTER">À emporter</option>
                            <option value="LIVRAISON">Livraison</option>
                        </select>
                        <p class="erreur-champ" data-erreur-pour="mode_livraison" hidden></p>
                        <label for="adresse-livraison">Adresse de livraison (obligatoire pour une livraison)</label>
                        <input id="adresse-livraison" name="adresse_livraison" type="text" maxlength="255">
                        <p class="erreur-champ" data-erreur-pour="adresse_livraison" hidden></p>
                        <button class="btn" type="submit">Confirmer la commande</button>
                    </form>
                    <form action="<?= $baseUrl ?>panier" method="post"
                        data-confirm="Vider votre panier ?"
                        data-api-method="DELETE"
                        data-api-url="<?= $baseUrl ?>panier">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <button class="btn sec" type="submit">Vider le panier</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
