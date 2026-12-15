<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'plats';
$isEdit = $isEdit ?? false;
$plat = is_array($plat ?? null) ? $plat : [];
$categories = is_array($categories ?? null) ? $categories : [];
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$erreur = (string) ($erreur ?? '');
$erreurs = is_array($erreurs ?? null) ? $erreurs : [];
$titre = $isEdit ? 'Modifier un plat' : 'Ajouter un plat';
$action = $isEdit
    ? $baseUrl . 'gestionnaire/plats/modifier/' . (int) ($plat['id'] ?? 0)
    : $baseUrl . 'gestionnaire/plats/nouveau';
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
            <nav class="fil-ariane" aria-label="Fil d’Ariane">
                <a href="<?= $baseUrl ?>accueil/gestionnaire">Tableau de bord</a><span aria-hidden="true">›</span>
                <a href="<?= $baseUrl ?>gestionnaire/plats">Plats</a><span aria-hidden="true">›</span>
                <span><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></span>
            </nav>
            <header>
                <div>
                    <p class="sur-titre">Gestion du menu</p>
                    <h1><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
                <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/plats">Retour aux plats</a>
            </header>

            <?php if ($erreur !== ''): ?>
                <p class="note-maquette" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section>
                <div class="carte formulaire-gestion">
                    <form action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <div class="champs-formulaire">
                            <div>
                                <label for="nom">Nom du plat</label>
                                <input id="nom" name="nom" type="text" maxlength="100" required placeholder="Ex. Romazava"
                                    value="<?= htmlspecialchars((string) ($plat['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    <?php if (!empty($erreurs['nom'])): ?>aria-invalid="true" aria-describedby="erreur-nom"<?php endif; ?>>
                                <?php if (!empty($erreurs['nom'])): ?>
                                    <p class="erreur-champ" id="erreur-nom" role="alert"><?= htmlspecialchars((string) $erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="prix">Prix (Ar)</label>
                                <input id="prix" name="prix" type="number" min="1" step="1" required placeholder="8000"
                                    value="<?= htmlspecialchars((string) ($plat['prix'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    <?php if (!empty($erreurs['prix'])): ?>aria-invalid="true" aria-describedby="erreur-prix"<?php endif; ?>>
                                <?php if (!empty($erreurs['prix'])): ?>
                                    <p class="erreur-champ" id="erreur-prix" role="alert"><?= htmlspecialchars((string) $erreurs['prix'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="categorie">Catégorie</label>
                                <select id="categorie" name="id_categorie" required
                                    <?php if (!empty($erreurs['id_categorie'])): ?>aria-invalid="true" aria-describedby="erreur-categorie"<?php endif; ?>>
                                    <option value="">Choisir une catégorie</option>
                                    <?php foreach ($categories as $categorie): ?>
                                        <option value="<?= (int) $categorie['id'] ?>"<?= (int) ($plat['id_categorie'] ?? 0) === (int) $categorie['id'] ? ' selected' : '' ?>>
                                            <?= htmlspecialchars((string) $categorie['libelle'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!empty($erreurs['id_categorie'])): ?>
                                    <p class="erreur-champ" id="erreur-categorie" role="alert"><?= htmlspecialchars((string) $erreurs['id_categorie'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="disponible">Disponibilité</label>
                                <select id="disponible" name="disponible"
                                    <?php if (!empty($erreurs['disponible'])): ?>aria-invalid="true" aria-describedby="erreur-disponible"<?php endif; ?>>
                                    <option value="1"<?= (int) ($plat['disponible'] ?? 1) === 1 ? ' selected' : '' ?>>Disponible</option>
                                    <option value="0"<?= (int) ($plat['disponible'] ?? 1) === 0 ? ' selected' : '' ?>>Indisponible</option>
                                </select>
                                <?php if (!empty($erreurs['disponible'])): ?>
                                    <p class="erreur-champ" id="erreur-disponible" role="alert"><?= htmlspecialchars((string) $erreurs['disponible'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="stock">Stock (vide = non suivi)</label>
                                <input id="stock" name="stock" type="number" min="0" step="1" placeholder="Ex. 20"
                                    value="<?= htmlspecialchars((string) ($plat['stock'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    <?php if (!empty($erreurs['stock'])): ?>aria-invalid="true" aria-describedby="erreur-stock"<?php endif; ?>>
                                <?php if (!empty($erreurs['stock'])): ?>
                                    <p class="erreur-champ" id="erreur-stock" role="alert"><?= htmlspecialchars((string) $erreurs['stock'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <p class="champ-aide">Alerte « stock bas » sur le tableau de bord si stock ≤ 5.</p>
                            </div>
                            <div class="champ-large">
                                <label for="description">Description</label>
                                <textarea id="description" name="descriptions" rows="4" maxlength="255" placeholder="Décrivez les ingrédients ou l’accompagnement."
                                    <?php if (!empty($erreurs['descriptions'])): ?>aria-invalid="true" aria-describedby="erreur-descriptions"<?php endif; ?>><?= htmlspecialchars((string) ($plat['descriptions'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                <?php if (!empty($erreurs['descriptions'])): ?>
                                    <p class="erreur-champ" id="erreur-descriptions" role="alert"><?= htmlspecialchars((string) $erreurs['descriptions'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="champ-large">
                                <label for="photo">Photo du plat</label>
                                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                                    <?php if (!empty($erreurs['photo'])): ?>aria-invalid="true" aria-describedby="erreur-photo"<?php endif; ?>>
                                <?php if (!empty($erreurs['photo'])): ?>
                                    <p class="erreur-champ" id="erreur-photo" role="alert"><?= htmlspecialchars((string) $erreurs['photo'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <p class="champ-aide">Formats acceptés : JPG, PNG ou WEBP. Taille maximale : 5 Mo.</p>
                            </div>
                        </div>
                        <div class="boutons-formulaire">
                            <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/plats">Annuler</a>
                            <button class="btn" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Enregistrer le plat' ?></button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</body>
</html>
