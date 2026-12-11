<?php
$baseUrl = htmlspecialchars($baseUrl ?? '/', ENT_QUOTES, 'UTF-8');
$activePage = 'categories';
$isEdit = $isEdit ?? false;
$categorie = is_array($categorie ?? null) ? $categorie : [];
$titre = $isEdit ? 'Modifier une catégorie' : 'Ajouter une catégorie';
$csrfToken = htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8');
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
$erreur = (string) ($erreur ?? '');
$erreurs = is_array($erreurs ?? null) ? $erreurs : [];
$action = $isEdit
    ? $baseUrl . 'gestionnaire/categories/modifier/' . (int) ($categorie['id'] ?? 0)
    : $baseUrl . 'gestionnaire/categories/nouvelle';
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
                <a href="<?= $baseUrl ?>gestionnaire/categories">Catégories</a><span aria-hidden="true">›</span>
                <span><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></span>
            </nav>
            <header>
                <div>
                    <p class="sur-titre">Organisation du menu</p>
                    <h1><?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
                <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/categories">Retour aux catégories</a>
            </header>

            <?php if ($erreur !== ''): ?>
                <p class="note-maquette" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section>
                <div class="carte formulaire-gestion">
                    <form action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <label for="libelle">Nom de la catégorie</label>
                        <input id="libelle" name="libelle" type="text" maxlength="50" required placeholder="Ex. Plats principaux"
                            value="<?= htmlspecialchars((string) ($categorie['libelle'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            <?php if (!empty($erreurs['libelle'])): ?>aria-invalid="true" aria-describedby="erreur-libelle"<?php endif; ?>>
                        <?php if (!empty($erreurs['libelle'])): ?>
                            <p class="erreur-champ" id="erreur-libelle" role="alert"><?= htmlspecialchars((string) $erreurs['libelle'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="boutons-formulaire">
                            <a class="btn sec" href="<?= $baseUrl ?>gestionnaire/categories">Annuler</a>
                            <button class="btn" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Enregistrer la catégorie' ?></button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= $baseUrl ?>catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</body>
</html>
