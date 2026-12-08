<?php
/** @var string|null $erreur */
/** @var string|null $email */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Connexion - HOTELINTSIKA</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="styleAuth.css">
</head>

<body>
    <main class="auth">
        <div class="carte">
            <a class="logo" href="./">HOTELINTSIKA</a>
            <h1>Connexion</h1>
            <p class="aide">Accédez à vos commandes et à votre historique.</p>
            <?php if (!empty($erreur)): ?>
            <div class="erreur" role="alert">
                <?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </div>
            <?php endif; ?>
            <form method="post" action="login">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required autocomplete="email"
                    value="<?= htmlspecialchars($email ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label for="mdp">Mot de passe</label>
                <input id="mdp" name="mdp" type="password" required autocomplete="current-password">
                <button class="btn" type="submit">Se connecter</button>
            </form>
            <p class="pied">Pas encore de compte ? <a href="inscription">Créer un compte</a></p>
        </div>
    </main>
</body>

</html>