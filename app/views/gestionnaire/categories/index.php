<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'categories';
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
            <header>
                <div>
                    <p class="sur-titre">Organisation du menu</p>
                    <h1>Catégories</h1>
                </div>
                <a class="btn" href="<?= $baseUrl ?>gestionnaire/categories/nouvelle">Ajouter une catégorie</a>
            </header>

            <p class="note-maquette">Maquette front-end : les actions ne sont pas encore reliées au backend.</p>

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
                            <tr>
                                <td><strong>Plats principaux</strong></td>
                                <td>2 plats</td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/categories/modifier?id=1">Modifier</a>
                                    <button class="btn danger petit" type="button">Supprimer</button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Desserts</strong></td>
                                <td>1 plat</td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/categories/modifier?id=2">Modifier</a>
                                    <button class="btn danger petit" type="button">Supprimer</button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Boissons</strong></td>
                                <td>0 plat</td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/categories/modifier?id=3">Modifier</a>
                                    <button class="btn danger petit" type="button">Supprimer</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
