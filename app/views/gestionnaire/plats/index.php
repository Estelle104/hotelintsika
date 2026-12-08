<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'plats';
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
</head>
<body>
    <div class="appli">
        <?php require dirname(__DIR__) . '/_navigation.php'; ?>
        <main class="principal">
            <header>
                <div>
                    <p class="sur-titre">Gestion du menu</p>
                    <h1>Plats et prix</h1>
                </div>
                <a class="btn" href="<?= $baseUrl ?>gestionnaire/plats/nouveau">Ajouter un plat</a>
            </header>

            <p class="note-maquette">Maquette front-end : les actions ne sont pas encore reliées au backend.</p>

            <section aria-labelledby="liste-plats-title">
                <h2 id="liste-plats-title">Tous les plats</h2>
                <div class="carte filtres">
                    <div>
                        <label for="recherche-plat">Rechercher un plat</label>
                        <input id="recherche-plat" type="search" placeholder="Ex. Romazava">
                    </div>
                    <div>
                        <label for="filtre-categorie">Catégorie</label>
                        <select id="filtre-categorie">
                            <option value="">Toutes les catégories</option>
                            <option>Plats principaux</option>
                            <option>Desserts</option>
                            <option>Boissons</option>
                        </select>
                    </div>
                    <button class="btn sec" type="button">Rechercher</button>
                </div>

                <div class="carte tableau gestion-tableau">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Plat</th>
                                <th scope="col">Catégorie</th>
                                <th scope="col">Prix</th>
                                <th scope="col">Disponibilité</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Romazava</strong><span class="texte-secondaire">Bouillon de zébu et brèdes, riz blanc</span></td>
                                <td>Plats principaux</td>
                                <td>8 000 Ar</td>
                                <td><span class="badge ok">Disponible</span></td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/plats/modifier?id=1">Modifier</a>
                                    <button class="btn danger petit" type="button">Supprimer</button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Ravitoto sy henakisoa</strong><span class="texte-secondaire">Feuilles de manioc pilées et porc, riz</span></td>
                                <td>Plats principaux</td>
                                <td>9 000 Ar</td>
                                <td><span class="badge ok">Disponible</span></td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/plats/modifier?id=2">Modifier</a>
                                    <button class="btn danger petit" type="button">Supprimer</button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Koba</strong><span class="texte-secondaire">Gâteau de riz, arachide et sucre</span></td>
                                <td>Desserts</td>
                                <td>1 500 Ar</td>
                                <td><span class="badge att">Bientôt épuisé</span></td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/plats/modifier?id=3">Modifier</a>
                                    <button class="btn danger petit" type="button">Supprimer</button>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Tilapia frit</strong><span class="texte-secondaire">Poisson frit, riz et salade</span></td>
                                <td>Plats principaux</td>
                                <td>10 000 Ar</td>
                                <td><span class="badge ko">Indisponible</span></td>
                                <td class="actions-tableau">
                                    <a class="btn sec petit" href="<?= $baseUrl ?>gestionnaire/plats/modifier?id=4">Modifier</a>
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
