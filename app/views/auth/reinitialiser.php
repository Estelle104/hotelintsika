<?php
/** @var string|null $erreur */
/** @var string $jeton */
/** @var bool $jetonValide */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Nouveau mot de passe - HOTELINTSIKA</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="styleAuth.css">
</head>
<body>
    <main class="auth">
        <div class="carte">
            <a class="logo" href="./">HOTELINTSIKA</a>
            <h1>Nouveau mot de passe</h1>
            <?php if (!empty($erreur)): ?>
            <div class="erreur" role="alert">
                <?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($jetonValide)): ?>
            <form method="post" action="reinitialiser-mot-de-passe">
                <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label for="mdp">Nouveau mot de passe (8 caractères minimum)</label>
                <input id="mdp" name="mdp" type="password" required autocomplete="new-password" minlength="8">
                <label for="confirmation">Confirmer le mot de passe</label>
                <input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" minlength="8">
                <button class="btn" type="submit">Enregistrer le nouveau mot de passe</button>
            </form>
            <?php else: ?>
            <p class="pied"><a href="mot-de-passe-oublie">Refaire une demande</a></p>
            <?php endif; ?>
            <p class="pied">Retour à la <a href="login">connexion</a></p>
        </div>
    </main>
</body>
</html>
