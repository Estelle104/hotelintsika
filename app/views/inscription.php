<?php /* Variables attendues : $erreurs (array), $nom, $email (string|null) */
$base = Flight::request()->base; ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Créer un compte - HOTELINTSIKA</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>styleAuth.css">
</head>

<body>
    <main class="auth">
        <div class="carte">
            <a class="logo" href="<?= $base ?>/">HOTELINTSIKA</a>
            <h1>Créer un compte</h1>
            <p class="aide">Commandez et payez en ligne, et retrouvez votre historique.</p>
            <?php if (!empty($erreurs)): ?>
            <div class="erreur" role="alert">
                <ul>
                    <?php foreach ($erreurs as $e): ?>
                    <li>
                        <?= htmlspecialchars($e) ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            <form method="post" action="<?= $base ?>/inscription">
                <label for="nom">Nom</label>
                <input id="nom" name="nom" required maxlength="100" autocomplete="name"
                    value="<?= htmlspecialchars($nom ?? '') ?>">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required maxlength="150" autocomplete="email"
                    value="<?= htmlspecialchars($email ?? '') ?>">
                <label for="mdp">Mot de passe</label>
                <input id="mdp" name="mot_de_passe" type="password" required minlength="8" autocomplete="new-password">
                <p class="champ-aide">8 caractères minimum.</p>
                <label for="mdp2">Confirmer le mot de passe</label>
                <input id="mdp2" name="confirmation" type="password" required minlength="8" autocomplete="new-password">
                <button class="btn" type="submit">Créer mon compte</button>
            </form>
            <p class="pied">Déjà inscrit ? <a href="<?= $base ?>/connexion">Se connecter</a></p>
        </div>
    </main>
</body>

</html>