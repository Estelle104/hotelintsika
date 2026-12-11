<?php
/** @var string|null $erreur */
/** @var string|null $nom */
/** @var string|null $prenom */
/** @var string|null $email */
/** @var array<string,string> $erreurs */
$erreurs = is_array($erreurs ?? null) ? $erreurs : [];
$cspNonce = htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Créer un compte - HOTELINTSIKA</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="styleAuth.css">
</head>

<body>
    <main class="auth">
        <div class="carte">
            <a class="logo" href="./">HOTELINTSIKA</a>
            <h1>Créer un compte</h1>
            <p class="aide">Commandez et payez en ligne, et retrouvez votre historique.</p>
            <?php if (!empty($erreur)): ?>
            <div class="erreur" role="alert">
                <?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </div>
            <?php endif; ?>
            <form method="post" action="inscription">
                <label for="nom">Nom</label>
                <input id="nom" name="nom" required maxlength="100" autocomplete="name"
                    value="<?= htmlspecialchars($nom ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    <?php if (!empty($erreurs['nom'])): ?>aria-invalid="true" aria-describedby="erreur-nom"<?php endif; ?>>
                <?php if (!empty($erreurs['nom'])): ?>
                <p class="erreur-champ" id="erreur-nom" role="alert"><?= htmlspecialchars($erreurs['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <label for="prenom">Prénom</label>
                <input id="prenom" name="prenom" required maxlength="100" autocomplete="given-name"
                    value="<?= htmlspecialchars($prenom ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    <?php if (!empty($erreurs['prenom'])): ?>aria-invalid="true" aria-describedby="erreur-prenom"<?php endif; ?>>
                <?php if (!empty($erreurs['prenom'])): ?>
                <p class="erreur-champ" id="erreur-prenom" role="alert"><?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required maxlength="150" autocomplete="email"
                    value="<?= htmlspecialchars($email ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    <?php if (!empty($erreurs['email'])): ?>aria-invalid="true" aria-describedby="erreur-email"<?php endif; ?>>
                <?php if (!empty($erreurs['email'])): ?>
                <p class="erreur-champ" id="erreur-email" role="alert"><?= htmlspecialchars($erreurs['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <label for="mdp">Mot de passe</label>
                <input id="mdp" name="mdp" type="password" required minlength="8" autocomplete="new-password"
                    <?php if (!empty($erreurs['mdp'])): ?>aria-invalid="true" aria-describedby="erreur-mdp"<?php endif; ?>>
                <?php if (!empty($erreurs['mdp'])): ?>
                <p class="erreur-champ" id="erreur-mdp" role="alert"><?= htmlspecialchars($erreurs['mdp'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <p class="champ-aide">8 caractères minimum. Le mot de passe n'est jamais conservé après une erreur.</p>
                <button class="btn" type="submit">Créer mon compte</button>
            </form>
            <p class="pied">Déjà inscrit ? <a href="login">Se connecter</a></p>
        </div>
    </main>
    <script src="catalogue.js" nonce="<?= $cspNonce ?>" defer></script>
</body>

</html>
