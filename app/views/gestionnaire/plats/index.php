<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'plats';
$plats = is_array($plats ?? null) ? $plats : [];
$categories = is_array($categories ?? null) ? $categories : [];
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$estAdministrateur = !empty($estAdministrateur);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Plats et prix - HOTELINTSIKA</title>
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
                <a href="<?= $baseUrl ?>accueil/gestionnaire">Tableau de bord</a><span aria-hidden="true">›</span><span>Plats et prix</span>
            </nav>
            <header>
                <div>
                    <p class="sur-titre">Gestion du menu</p>
                    <h1>Plats et prix</h1>
                </div>
                <a class="btn" href="<?= $baseUrl ?>gestionnaire/plats/nouveau">Ajouter un plat</a>
            </header>

            <?php if (($message ?? '') !== ''): ?>
                <p class="note-maquette" role="status"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section aria-labelledby="liste-plats-title">
                <h2 id="liste-plats-title">Tous les plats</h2>
                <form class="carte filtres" action="<?= $baseUrl ?>gestionnaire/plats" method="get">
                    <div>
                        <label for="recherche-plat">Rechercher un plat</label>
                        <input id="recherche-plat" name="q" type="search" placeholder="Ex. Romazava"
                            value="<?= htmlspecialchars((string) ($recherche ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <label for="filtre-categorie">Catégorie</label>
                        <select id="filtre-categorie" name="id_categorie">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?= (int) $categorie['id'] ?>"<?= (int) ($idCategorie ?? 0) === (int) $categorie['id'] ? ' selected' : '' ?>>
                                    <?= htmlspecialchars((string) $categorie['libelle'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filtre-disponible">Disponibilité</label>
                        <select id="filtre-disponible" name="disponible">
                            <option value="">Toutes</option>
                            <option value="1"<?= (string) ($disponibleFiltre ?? '') === '1' ? ' selected' : '' ?>>Disponible</option>
                            <option value="0"<?= (string) ($disponibleFiltre ?? '') === '0' ? ' selected' : '' ?>>Indisponible</option>
                        </select>
                    </div>
                    <div>
                        <label for="filtre-stock">Stock bas (≤ 5)</label>
                        <select id="filtre-stock" name="stock_bas">
                            <option value="">Non</option>
                            <option value="1"<?= !empty($stockBasFiltre) ? ' selected' : '' ?>>Oui uniquement</option>
                        </select>
                    </div>
                    <button class="btn sec" type="submit">Rechercher</button>
                </form>

                <div class="carte tableau gestion-tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Plat</th>
                                <th scope="col">Catégorie</th>
                                <th scope="col">Prix</th>
                                <th scope="col">Stock</th>
                                <th scope="col">Disponibilité</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($plats === []): ?>
                                <tr><td colspan="6">Aucun plat trouvé.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($plats as $plat): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars((string) $plat['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ((string) ($plat['descriptions'] ?? '') !== ''): ?>
                                            <span class="texte-secondaire"><?= htmlspecialchars((string) $plat['descriptions'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars((string) $plat['categorie'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((int) $plat['prix'], 0, ',', ' ') ?> Ar</td>
                                    <td><?= array_key_exists('stock', $plat) ? (($plat['stock'] === null) ? '—' : (int) $plat['stock']) : '—' ?></td>
                                    <td>
                                        <?php if ((int) $plat['disponible'] === 1): ?>
                                            <span class="badge ok">Disponible</span>
                                        <?php else: ?>
                                            <span class="badge ko">Indisponible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions-tableau">
                                        <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/plats/modifier/<?= (int) $plat['id'] ?>">Modifier</a>
                                        <form action="<?= $baseUrl ?>gestionnaire/plats/supprimer/<?= (int) $plat['id'] ?>" method="post"
                                            data-confirm="Supprimer ce plat ? Il disparaitra des listes et des paniers, mais restera dans l’historique des commandes.">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <button class="btn danger petit" type="submit">Supprimer</button>
                                        </form>
                                        <?php if ($estAdministrateur): ?>
                                        <form action="<?= $baseUrl ?>gestionnaire/plats/supprimer-definitivement/<?= (int) $plat['id'] ?>" method="post"
                                            data-confirm="Supprimer définitivement ce plat ? Cette action est irréversible (impossible s’il figure dans une commande).">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <button class="btn danger petit" type="submit">Suppression définitive</button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</body>
</html>
