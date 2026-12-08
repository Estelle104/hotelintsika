<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'plats';
$isEdit = $isEdit ?? false;
$plat = is_array($plat ?? null) ? $plat : [];
$titre = $isEdit ? 'Modifier un plat' : 'Ajouter un plat';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?> - HOTELINTSIKA</title>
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
                    <h1><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
                <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/plats">Retour aux plats</a>
            </header>

            <p class="note-maquette">Maquette front-end : l’enregistrement sera connecté au backend dans une prochaine étape.</p>

            <section>
                <div class="carte formulaire-gestion">
                    <form action="#" method="post" enctype="multipart/form-data">
                        <div class="champs-formulaire">
                            <div>
                                <label for="nom">Nom du plat</label>
                                <input id="nom" name="nom" type="text" maxlength="100" required placeholder="Ex. Romazava"
                                    value="<?= htmlspecialchars((string) ($plat['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div>
                                <label for="prix">Prix (Ar)</label>
                                <input id="prix" name="prix" type="number" min="1" step="1" required placeholder="8000"
                                    value="<?= htmlspecialchars((string) ($plat['prix'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div>
                                <label for="categorie">Catégorie</label>
                                <select id="categorie" name="id_categorie" required>
                                    <option value="">Choisir une catégorie</option>
                                    <option value="1"<?= (int) ($plat['id_categorie'] ?? 0) === 1 ? ' selected' : '' ?>>Plats principaux</option>
                                    <option value="2"<?= (int) ($plat['id_categorie'] ?? 0) === 2 ? ' selected' : '' ?>>Desserts</option>
                                    <option value="3"<?= (int) ($plat['id_categorie'] ?? 0) === 3 ? ' selected' : '' ?>>Boissons</option>
                                </select>
                            </div>
                            <div>
                                <label for="disponible">Disponibilité</label>
                                <select id="disponible" name="disponible">
                                    <option value="1"<?= (int) ($plat['disponible'] ?? 1) === 1 ? ' selected' : '' ?>>Disponible</option>
                                    <option value="0"<?= (int) ($plat['disponible'] ?? 1) === 0 ? ' selected' : '' ?>>Indisponible</option>
                                </select>
                            </div>
                            <div class="champ-large">
                                <label for="description">Description</label>
                                <textarea id="description" name="descriptions" rows="4" maxlength="255" placeholder="Décrivez les ingrédients ou l’accompagnement."><?= htmlspecialchars((string) ($plat['descriptions'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="champ-large">
                                <label for="photo">Photo du plat</label>
                                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                                <p class="champ-aide">Formats acceptés : JPG, PNG ou WEBP. Taille maximale : 5 Mo.</p>
                            </div>
                        </div>
                        <div class="boutons-formulaire">
                            <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/plats">Annuler</a>
                            <button class="btn" type="button"><?= $isEdit ? 'Enregistrer les modifications' : 'Enregistrer le plat' ?></button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
