<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'categories';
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
    <title>Catégories - HOTELINTSIKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>style.css">
</head>
<body>
    <div class="appli">
        <?php require dirname(__DIR__) . '/_navigation.php'; ?>
        <main class="principal">
            <nav class="fil-ariane" aria-label="Fil d’Ariane">
                <a href="<?= $baseUrl ?>accueil/gestionnaire">Tableau de bord</a><span aria-hidden="true">›</span><span>Catégories</span>
            </nav>
            <header>
                <div>
                    <p class="sur-titre">Organisation du menu</p>
                    <h1>Catégories</h1>
                </div>
                <a class="btn" href="<?= $baseUrl ?>gestionnaire/categories/nouvelle">Ajouter une catégorie</a>
            </header>

            <?php if (($message ?? '') !== ''): ?>
                <p class="note-maquette" role="status"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section aria-labelledby="liste-categories-title">
                <h2 id="liste-categories-title">Toutes les catégories</h2>
                <div class="carte tableau gestion-tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Nom</th>
                                <th scope="col">Nombre de plats</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($categories === []): ?>
                                <tr><td colspan="3">Aucune catégorie enregistrée.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($categories as $categorie): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars((string) $categorie['libelle'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= (int) $categorie['nombre_plats'] ?> plat<?= (int) $categorie['nombre_plats'] === 1 ? '' : 's' ?></td>
                                    <td class="actions-tableau">
                                        <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/categories/modifier/<?= (int) $categorie['id'] ?>">Modifier</a>
                                        <form action="<?= $baseUrl ?>gestionnaire/categories/supprimer/<?= (int) $categorie['id'] ?>" method="post"
                                            data-confirm="Supprimer cette catégorie ? Elle sera masquée des listes.">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <button class="btn danger petit" type="submit">Supprimer</button>
                                        </form>
                                        <?php if ($estAdministrateur): ?>
                                        <form action="<?= $baseUrl ?>gestionnaire/categories/supprimer-definitivement/<?= (int) $categorie['id'] ?>" method="post"
                                            data-confirm="Supprimer définitivement cette catégorie ? Cette action est irréversible.">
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
