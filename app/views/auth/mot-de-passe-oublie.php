<?php
/** @var string|null $message */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mot de passe oublié - HOTELINTSIKA</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="styleAuth.css">
</head>
<body>
    <main class="auth">
        <div class="carte">
            <a class="logo" href="./">HOTELINTSIKA</a>
            <h1>Mot de passe oublié</h1>
            <p class="aide">Indiquez votre adresse e-mail : si un compte existe, vous recevrez un lien de réinitialisation valable 1 heure.</p>
            <?php if (!empty($message)): ?>
            <div class="erreur" role="status">
                <?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </div>
            <?php endif; ?>
            <form method="post" action="mot-de-passe-oublie">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required autocomplete="email">
                <button class="btn" type="submit">Recevoir le lien</button>
            </form>
            <p class="pied">Retour à la <a href="login">connexion</a></p>
        </div>
    </main>
</body>
</html>
